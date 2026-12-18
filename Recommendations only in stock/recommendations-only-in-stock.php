<?php
/**
 * Snippet: Recommendations Only in Stock
 *
 * Product recommendations offer only products a customer can actually buy
 * (in stock or available on backorder), without hiding out-of-stock
 * products from the rest of the catalog.
 *
 * What it does:
 *   1. Related products ("You may also like…" on the product page): the
 *      query skips out-of-stock products, and because WooCommerce caches
 *      related products for a day, the cached list is filtered again and
 *      topped up with other in-stock products from the same categories and
 *      tags, so the section keeps its usual number of products.
 *   2. Upsells on the product page: out-of-stock ones are left out.
 *   3. Cross-sells in the cart ("You may be interested in…"): out-of-stock
 *      ones are left out.
 *   4. WPML: upsell and cross-sell IDs are stored per product, and a
 *      translated product often still points to the default-language
 *      products — so the other language showed default-language names. On a
 *      non-default language they are mapped to their published translation;
 *      products without one are left out.
 *
 * The catalog, search, wp-admin and the REST API are not changed, and the
 * upsells/cross-sells saved on each product stay as they are — this only
 * filters what is displayed.
 *
 * Requirements:
 *   - WooCommerce
 *   - Optional: WPML (point 4)
 *
 * Configuration:
 *   Works out of the box. Edit the constants below to turn parts on/off.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Filter related products (point 1).
 */
if ( ! defined( 'WCSNIP_RECOMMEND_RELATED' ) ) {
	define( 'WCSNIP_RECOMMEND_RELATED', true );
}

/**
 * Filter upsells on the product page (point 2).
 */
if ( ! defined( 'WCSNIP_RECOMMEND_UPSELLS' ) ) {
	define( 'WCSNIP_RECOMMEND_UPSELLS', true );
}

/**
 * Filter cross-sells in the cart (point 3).
 */
if ( ! defined( 'WCSNIP_RECOMMEND_CROSS_SELLS' ) ) {
	define( 'WCSNIP_RECOMMEND_CROSS_SELLS', true );
}

/**
 * Map upsell/cross-sell IDs to the current WPML language (point 4).
 */
if ( ! defined( 'WCSNIP_RECOMMEND_TRANSLATE_IDS' ) ) {
	define( 'WCSNIP_RECOMMEND_TRANSLATE_IDS', true );
}

/**
 * Can this product be bought (in stock or on backorder)?
 *
 * @param int $id Product ID.
 * @return bool
 */
function wcsnip_recommend_is_available( $id ) {
	$product   = wc_get_product( $id );
	$available = $product && $product->is_in_stock();

	/**
	 * Whether a product may be recommended.
	 *
	 * @param bool            $available Default: in stock or on backorder.
	 * @param WC_Product|null $product   The product.
	 */
	return (bool) apply_filters( 'wcsnip_recommend_is_available', $available, $product );
}

/**
 * Keep available products only, mapped to the current WPML language.
 *
 * @param int[] $ids Product IDs.
 * @return int[]
 */
function wcsnip_recommend_filter_ids( $ids ) {
	$language = apply_filters( 'wpml_current_language', null );
	$default  = apply_filters( 'wpml_default_language', null );
	$map      = WCSNIP_RECOMMEND_TRANSLATE_IDS && $language && $default && $language !== $default;
	$result   = array();

	foreach ( (array) $ids as $id ) {
		$id = absint( $id );

		if ( $map ) {
			$translation = (int) apply_filters( 'wpml_object_id', $id, 'product', false, $language );
			if ( ! $translation || 'publish' !== get_post_status( $translation ) ) {
				continue;
			}
			$id = $translation;
		}

		if ( wcsnip_recommend_is_available( $id ) ) {
			$result[] = $id;
		}
	}

	return array_values( array_unique( $result ) );
}

/**
 * 1a) Related products query: skip out-of-stock products, the same way the
 * "Hide out of stock items from the catalog" setting would, but only here.
 */
add_filter( 'woocommerce_product_related_posts_query', 'wcsnip_recommend_related_query', 20, 2 );
function wcsnip_recommend_related_query( $query, $product_id ) {
	if ( ! WCSNIP_RECOMMEND_RELATED || ! isset( $query['where'] ) ) {
		return $query;
	}

	global $wpdb;
	$terms = wc_get_product_visibility_term_ids();
	$tt_id = isset( $terms['outofstock'] ) ? absint( $terms['outofstock'] ) : 0;

	if ( $tt_id ) {
		$query['where'] .= " AND p.ID NOT IN ( SELECT object_id FROM {$wpdb->term_relationships} WHERE term_taxonomy_id = {$tt_id} )";
	}

	return $query;
}

/**
 * 1b) Related products are cached for a day (transient), so a product may
 * have sold out since. Filter the result again and top it up.
 */
add_filter( 'woocommerce_related_products', 'wcsnip_recommend_related', 20, 3 );
function wcsnip_recommend_related( $ids, $product_id, $args ) {
	if ( ! WCSNIP_RECOMMEND_RELATED ) {
		return $ids;
	}

	$ids   = array_values( array_filter( array_map( 'absint', (array) $ids ), 'wcsnip_recommend_is_available' ) );
	$limit = isset( $args['limit'] ) ? (int) $args['limit'] : 4;

	if ( $limit > 0 && count( $ids ) < $limit ) {
		$cats = wc_get_product_term_ids( $product_id, 'product_cat' );
		$tags = wc_get_product_term_ids( $product_id, 'product_tag' );

		if ( $cats || $tags ) {
			$exclude = isset( $args['excluded_ids'] ) ? (array) $args['excluded_ids'] : array( $product_id );
			$exclude = array_map( 'absint', array_merge( $exclude, $ids ) );

			// Fresh, uncached query (1a already skips out-of-stock products).
			$extra = WC_Data_Store::load( 'product' )->get_related_products( $cats, $tags, $exclude, $limit, $product_id );
			$extra = array_filter( array_map( 'absint', (array) $extra ), 'wcsnip_recommend_is_available' );
			$ids   = array_values( array_unique( array_merge( $ids, $extra ) ) ); // WooCommerce shuffles and trims to $limit.
		}
	}

	return $ids;
}

/**
 * 2) Upsells on the product page.
 */
add_filter( 'woocommerce_product_get_upsell_ids', 'wcsnip_recommend_upsells', 20, 2 );
function wcsnip_recommend_upsells( $ids, $product ) {
	if ( ! WCSNIP_RECOMMEND_UPSELLS || empty( $ids ) || is_admin() || ! is_singular( 'product' ) ) {
		return $ids;
	}

	return wcsnip_recommend_filter_ids( $ids );
}

/**
 * 3) Cross-sells in the cart.
 */
add_filter( 'woocommerce_cart_crosssell_ids', 'wcsnip_recommend_cross_sells', 20, 2 );
function wcsnip_recommend_cross_sells( $ids, $cart = null ) {
	if ( ! WCSNIP_RECOMMEND_CROSS_SELLS || empty( $ids ) || is_admin() ) {
		return $ids;
	}

	return wcsnip_recommend_filter_ids( $ids );
}
