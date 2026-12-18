<?php
/**
 * Snippet: Units per Package Shortcode
 *
 * A shortcode for product cards (shop, archives, search results) that
 * prints the number of units in a package next to the price, e.g.
 * "/ 6 pcs", so it's clear the price on the card is for the whole package.
 * Made for page builders (Bricks, Elementor, ...) where the product card is
 * a template: put `[wcsnip_package_units]` right after the price.
 *
 * The number comes straight from the "units per package" attribute — the
 * same one the "Unit price to package price" snippet uses — including
 * products excluded from package pricing by SKU: their price is already
 * per package, so the package size is still worth showing.
 *
 * Shortcode attributes:
 *   id="123" — product ID (default: the current product in the loop)
 *
 * Requirements:
 *   - WooCommerce
 *   - A product attribute that stores the number of units per package
 *     (default: `pa_units-per-package`, see the "Unit price to package
 *     price" snippet's README for how to set it up)
 *
 * Configuration:
 *   Works out of the box. Edit the constants below, or use the filters from
 *   your theme/plugin.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Attribute (taxonomy) slug that stores units per package. Shared with the
 * other package snippets; the `wcsnip_package_attribute` filter applies too.
 */
if ( ! defined( 'WCSNIP_PACKAGE_ATTRIBUTE' ) ) {
	define( 'WCSNIP_PACKAGE_ATTRIBUTE', 'pa_units-per-package' );
}

/**
 * Output for packages of 2 or more; %d = units. A plain string, or a
 * `locale => text` array (exact locale, then language only, then
 * `default`), e.g. array( 'cs_CZ' => '/ %d ks', 'default' => '/ %d pcs' ).
 */
if ( ! defined( 'WCSNIP_PACKAGE_UNITS_FORMAT' ) ) {
	define( 'WCSNIP_PACKAGE_UNITS_FORMAT', '/ %d pcs' );
}

/**
 * Output for single units (no attribute, or a value of 1). Same format
 * rules. '' = print nothing for single units.
 */
if ( ! defined( 'WCSNIP_PACKAGE_UNITS_FORMAT_SINGLE' ) ) {
	define( 'WCSNIP_PACKAGE_UNITS_FORMAT_SINGLE', '/ %d pc' );
}

/**
 * Comma-separated product category IDs or slugs where single units print
 * nothing (e.g. sets, which are sold as one piece anyway).
 */
if ( ! defined( 'WCSNIP_PACKAGE_UNITS_HIDE_SINGLE_IN' ) ) {
	define( 'WCSNIP_PACKAGE_UNITS_HIDE_SINGLE_IN', '' );
}

/**
 * Shortcode tag.
 */
if ( ! defined( 'WCSNIP_PACKAGE_UNITS_SHORTCODE' ) ) {
	define( 'WCSNIP_PACKAGE_UNITS_SHORTCODE', 'wcsnip_package_units' );
}

/**
 * Units per package straight from the attribute (minimum 1), ignoring the
 * SKU exclusion of the pricing snippet.
 *
 * @param WC_Product $product Product.
 * @return int
 */
function wcsnip_package_units_from_attribute( $product ) {
	$attribute = apply_filters( 'wcsnip_package_attribute', WCSNIP_PACKAGE_ATTRIBUTE, $product );
	$value     = $product->get_attribute( $attribute );
	$units     = 0;

	if ( is_string( $value ) && '' !== $value ) {
		if ( preg_match( '/\d+/', $value, $matches ) ) {
			$units = (int) $matches[0];
		}
	} else {
		$units = (int) $value;
	}

	return max( 1, $units );
}

/**
 * Pick the entry for the current locale from a `locale => text` map.
 *
 * @param string|array $value String or map.
 * @return string
 */
function wcsnip_package_units_pick_locale( $value ) {
	if ( ! is_array( $value ) ) {
		return (string) $value;
	}

	$locale = get_locale();
	foreach ( array( $locale, substr( $locale, 0, 2 ), 'default', '' ) as $key ) {
		if ( isset( $value[ $key ] ) && '' !== trim( (string) $value[ $key ] ) ) {
			return (string) $value[ $key ];
		}
	}

	return '';
}

add_shortcode( WCSNIP_PACKAGE_UNITS_SHORTCODE, 'wcsnip_package_units_shortcode' );

/**
 * Render the shortcode.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string
 */
function wcsnip_package_units_shortcode( $atts = array() ) {
	$atts = shortcode_atts( array( 'id' => 0 ), $atts, WCSNIP_PACKAGE_UNITS_SHORTCODE );
	$id   = (int) $atts['id'] ? (int) $atts['id'] : (int) get_the_ID();

	if ( ! $id || ! function_exists( 'wc_get_product' ) ) {
		return '';
	}

	$product = wc_get_product( $id );
	if ( ! $product ) {
		return '';
	}

	$units  = wcsnip_package_units_from_attribute( $product );
	$format = wcsnip_package_units_pick_locale( 1 === $units ? WCSNIP_PACKAGE_UNITS_FORMAT_SINGLE : WCSNIP_PACKAGE_UNITS_FORMAT );

	$hide_in = array_filter( array_map( 'trim', explode( ',', (string) WCSNIP_PACKAGE_UNITS_HIDE_SINGLE_IN ) ) );
	$hide_in = array_map( function ( $term ) {
		return ctype_digit( $term ) ? (int) $term : $term;
	}, $hide_in );

	// Variations have no categories of their own: check the parent product.
	$category_owner = $product->get_parent_id() ? $product->get_parent_id() : $id;
	$hide           = '' === trim( $format ) || ( 1 === $units && $hide_in && has_term( $hide_in, 'product_cat', $category_owner ) );

	/**
	 * Whether to print nothing for this product.
	 *
	 * @param bool       $hide    Default from the constants.
	 * @param int        $units   Units per package.
	 * @param WC_Product $product The product.
	 */
	if ( apply_filters( 'wcsnip_package_units_hide', $hide, $units, $product ) ) {
		return '';
	}

	$html = '<span class="wcsnip-package-units">' . esc_html( sprintf( $format, $units ) ) . '</span>';

	/**
	 * Replace the shortcode's HTML.
	 *
	 * @param string     $html    Rendered output.
	 * @param int        $units   Units per package.
	 * @param WC_Product $product The product.
	 */
	return (string) apply_filters( 'wcsnip_package_units_html', $html, $units, $product );
}
