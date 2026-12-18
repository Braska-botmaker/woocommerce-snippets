<?php
/**
 * Snippet: Bricks Archive Filters — Available Options Only
 *
 * On WooCommerce product archive pages (product category, product tag,
 * attribute archives and any custom product taxonomy), makes the Bricks
 * Builder "Products filter" element offer only the options that at least one
 * product in the current archive actually has — so visitors never pick a
 * filter that leads to "No products found".
 *
 * What it does:
 *   1. Taxonomy-term options (categories, tags, attributes, custom product
 *      taxonomies) are kept only if a product in the current archive
 *      (including its child terms) uses that term.
 *   2. Stock-status options (in stock, out of stock, on backorder, low stock)
 *      are kept only if a product in the archive has that status. "Low
 *      stock" counts as "in stock".
 *   3. Options without an ID (e.g. an "All" option) are always kept.
 *   4. The main shop page and search results are left untouched — there,
 *      every option makes sense.
 *   5. Products hidden from the catalog (and out-of-stock products, when
 *      WooCommerce is set to hide them) are ignored, so the options match
 *      what the archive actually lists.
 *   6. The result is cached per term + language in a transient that
 *      WooCommerce invalidates automatically whenever products change.
 *
 * Requirements:
 *   - WooCommerce
 *   - Bricks Builder (the "Products filter" WooCommerce element)
 *   - Optional: WPML or Polylang (the cache is kept per language)
 *
 * Configuration:
 *   Works out of the box. Edit the constants below, or use the filters from
 *   your theme/plugin instead of editing this file directly.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * How long the per-archive result is cached, in seconds. The cache is also
 * invalidated automatically whenever WooCommerce changes products, so this
 * is only an upper bound. 0 = no transient (computed on every page load,
 * once per request).
 */
if ( ! defined( 'WCSNIP_ARCHIVE_FILTERS_CACHE_TTL' ) ) {
	define( 'WCSNIP_ARCHIVE_FILTERS_CACHE_TTL', DAY_IN_SECONDS );
}

/**
 * Whether products in child terms count for the current archive (e.g. a
 * parent category also "contains" the products of its subcategories). Keep
 * true if your archives list products from subcategories (WooCommerce's
 * default).
 */
if ( ! defined( 'WCSNIP_ARCHIVE_FILTERS_INCLUDE_CHILDREN' ) ) {
	define( 'WCSNIP_ARCHIVE_FILTERS_INCLUDE_CHILDREN', true );
}

/**
 * Whether to ignore products hidden from the catalog ("Catalog visibility:
 * Search results only / Hidden") and, when "Hide out of stock items from the
 * catalog" is enabled in WooCommerce, out-of-stock products.
 */
if ( ! defined( 'WCSNIP_ARCHIVE_FILTERS_RESPECT_VISIBILITY' ) ) {
	define( 'WCSNIP_ARCHIVE_FILTERS_RESPECT_VISIBILITY', true );
}

add_filter( 'bricks/woocommerce/products_filters/options', 'wcsnip_archive_filters_options', 10, 2 );

/**
 * Remove filter options that no product in the current archive has.
 *
 * @param array $options  Options of one Bricks "Products filter" control.
 * @param array $settings The filter element's settings.
 * @return array
 */
function wcsnip_archive_filters_options( $options, $settings ) {
	$enabled = ! is_admin()
		&& function_exists( 'is_product_taxonomy' )
		&& is_product_taxonomy();

	/**
	 * Turn the snippet on/off per request or per filter element, e.g. to skip
	 * one filter, or to skip some taxonomies.
	 *
	 * @param bool  $enabled  Default: true on product taxonomy archives.
	 * @param array $settings The filter element's settings.
	 */
	if ( ! apply_filters( 'wcsnip_archive_filters_enabled', $enabled, $settings ) ) {
		return $options;
	}

	if ( ! is_array( $options ) || empty( $options ) ) {
		return $options;
	}

	$context = wcsnip_archive_filters_context();
	if ( empty( $context ) || empty( $context['terms'] ) ) {
		return $options; // Empty archive or no term — leave the filter as it is.
	}

	$result = array();
	foreach ( $options as $option ) {
		$id = isset( $option['id'] ) ? $option['id'] : null;

		if ( null === $id || '' === $id ) {
			// Option without an ID (e.g. "All") — always keep.
			$result[] = $option;
		} elseif ( is_numeric( $id ) ) {
			// Taxonomy term: category, tag, attribute, custom taxonomy.
			if ( isset( $context['terms'][ (int) $id ] ) ) {
				$result[] = $option;
			}
		} else {
			// Stock status: instock, outofstock, onbackorder, lowstock
			// (low stock is a subset of in stock).
			$status = ( 'lowstock' === $id ) ? 'instock' : (string) $id;
			if ( isset( $context['stock'][ $status ] ) ) {
				$result[] = $option;
			}
		}
	}

	/**
	 * Final say over the remaining options.
	 *
	 * @param array $result   Filtered options.
	 * @param array $options  Original options.
	 * @param array $settings The filter element's settings.
	 */
	return (array) apply_filters( 'wcsnip_archive_filters_result', $result, $options, $settings );
}

/**
 * Term IDs and stock statuses used by the products of the current archive.
 * Computed once per request (every filter on the page needs the same data)
 * and cached in a transient keyed by term, language and WooCommerce's
 * product transient version.
 *
 * @return array{terms?: array<int,bool>, stock?: array<string,bool>}
 */
function wcsnip_archive_filters_context() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}

	$term = get_queried_object();
	if ( ! ( $term instanceof WP_Term ) ) {
		$cache = array();
		return $cache;
	}

	$language = (string) apply_filters( 'wpml_current_language', '' );
	if ( '' === $language && function_exists( 'pll_current_language' ) ) {
		$language = (string) pll_current_language();
	}

	$version = class_exists( 'WC_Cache_Helper' ) ? WC_Cache_Helper::get_transient_version( 'product' ) : '1';
	$key     = 'wcsnip_af_' . md5(
		implode(
			'|',
			array(
				$term->taxonomy,
				$term->term_id,
				$language,
				$version,
				(int) WCSNIP_ARCHIVE_FILTERS_INCLUDE_CHILDREN,
				(int) WCSNIP_ARCHIVE_FILTERS_RESPECT_VISIBILITY,
			)
		)
	);
	$ttl = (int) WCSNIP_ARCHIVE_FILTERS_CACHE_TTL;

	if ( $ttl > 0 ) {
		$stored = get_transient( $key );
		if ( is_array( $stored ) ) {
			$cache = $stored;
			return $cache;
		}
	}

	$tax_query = array(
		array(
			'taxonomy'         => $term->taxonomy,
			'field'            => 'term_id',
			'terms'            => $term->term_id,
			'include_children' => (bool) WCSNIP_ARCHIVE_FILTERS_INCLUDE_CHILDREN,
		),
	);

	if ( WCSNIP_ARCHIVE_FILTERS_RESPECT_VISIBILITY && function_exists( 'wc_get_product_visibility_term_ids' ) ) {
		$visibility = wc_get_product_visibility_term_ids();
		$hidden     = array();

		if ( ! empty( $visibility['exclude-from-catalog'] ) ) {
			$hidden[] = (int) $visibility['exclude-from-catalog'];
		}
		if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) && ! empty( $visibility['outofstock'] ) ) {
			$hidden[] = (int) $visibility['outofstock'];
		}

		if ( $hidden ) {
			$tax_query['relation'] = 'AND';
			$tax_query[]           = array(
				'taxonomy' => 'product_visibility',
				'field'    => 'term_taxonomy_id',
				'terms'    => $hidden,
				'operator' => 'NOT IN',
			);
		}
	}

	// All published products of the current term, in the current language
	// (suppress_filters => false lets WPML/Polylang filter the query).
	$ids = get_posts(
		array(
			'post_type'        => 'product',
			'post_status'      => 'publish',
			'fields'           => 'ids',
			'posts_per_page'   => -1,
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'tax_query'        => $tax_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		)
	);

	/**
	 * Adjust the product IDs the available options are computed from.
	 *
	 * @param int[]   $ids  Product IDs in the current archive.
	 * @param WP_Term $term The archive's term.
	 */
	$ids = array_filter( array_map( 'intval', (array) apply_filters( 'wcsnip_archive_filters_product_ids', $ids, $term ) ) );

	$data = array(
		'terms' => array(),
		'stock' => array(),
	);

	if ( $ids ) {
		// Every term of every product taxonomy these products use.
		$term_ids = wp_get_object_terms( $ids, get_object_taxonomies( 'product' ), array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $term_ids ) ) {
			foreach ( $term_ids as $term_id ) {
				$data['terms'][ (int) $term_id ] = true;
			}
		}

		// Stock statuses that occur among these products.
		global $wpdb;
		$id_list  = implode( ',', $ids ); // Already cast to int above.
		$statuses = $wpdb->get_col( "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_stock_status' AND post_id IN ( $id_list )" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery
		foreach ( (array) $statuses as $status ) {
			$data['stock'][ (string) $status ] = true;
		}
	}

	if ( $ttl > 0 ) {
		set_transient( $key, $data, $ttl );
	}

	$cache = $data;
	return $cache;
}
