<?php
/**
 * Snippet: Bricks + WPML Builder Page Language
 *
 * Fixes the Bricks builder saving a translated page into the wrong language
 * on WordPress "special" pages whose ID comes from a setting: the
 * WooCommerce shop page and the posts page (Settings → Reading → Posts
 * page).
 *
 * The cause: Bricks gets the ID of those pages from the setting
 * (wc_get_page_id( 'shop' ) / page_for_posts), and WPML translates that ID
 * into the *current* language. Inside the builder, WPML switches the current
 * language (e.g. to English) after the page is resolved, even though the URL
 * is the Czech one. The builder then loads the Czech content but saves it
 * under the English page's ID — overwriting the translation.
 *
 * The fix: only inside the builder, and only on those pages, the page ID is
 * re-resolved from the language of the URL instead of WPML's switched
 * language. Visitors and wp-admin are not affected.
 *
 * Requirements:
 *   - Bricks Builder
 *   - WPML
 *   - WooCommerce (only for the shop page part)
 *
 * Configuration:
 *   Works out of the box. Use the `wcsnip_bricks_wpml_fix_page` filter to
 *   add other pages. To undo, just deactivate the snippet.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'bricks/builder/data_post_id', 'wcsnip_bricks_wpml_page_id_from_url', 20 );

/**
 * Re-resolve the edited page's ID from the URL's language.
 *
 * @param int $post_id Post ID Bricks is about to edit.
 * @return int
 */
function wcsnip_bricks_wpml_page_id_from_url( $post_id ) {
	if ( ! function_exists( 'bricks_is_builder' ) || ! bricks_is_builder() ) {
		return $post_id;
	}
	if ( 'page' !== get_post_type( $post_id ) ) {
		return $post_id;
	}

	$applies = ( function_exists( 'is_shop' ) && is_shop() ) || is_home();

	/**
	 * Whether to fix the ID on the current builder request. Add your own
	 * conditions for other pages whose ID WPML translates by the current
	 * language.
	 *
	 * @param bool $applies Default: true on the shop page and the posts page.
	 * @param int  $post_id Post ID Bricks is about to edit.
	 */
	if ( ! apply_filters( 'wcsnip_bricks_wpml_fix_page', $applies, $post_id ) ) {
		return $post_id;
	}

	// Language from the URL (/shop/ = default, /en/shop/ = English, ...),
	// not from WPML's switched current language.
	global $sitepress;
	if ( ! $sitepress || ! method_exists( $sitepress, 'get_language_from_url' ) ) {
		return $post_id;
	}

	$url      = isset( $_SERVER['REQUEST_URI'] ) ? home_url( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only parsed for the language.
	$language = $sitepress->get_language_from_url( $url );
	if ( empty( $language ) ) {
		return $post_id;
	}

	// The page in the URL's language; keep the original ID if it has no translation.
	$id = (int) apply_filters( 'wpml_object_id', (int) $post_id, 'page', false, $language );

	return $id > 0 ? $id : $post_id;
}
