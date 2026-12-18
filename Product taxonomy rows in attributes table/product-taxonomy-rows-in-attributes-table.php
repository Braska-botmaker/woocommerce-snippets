<?php
/**
 * Snippet: Product Taxonomy Rows in Attributes Table
 *
 * Adds a row for a custom product taxonomy (e.g. a brand, collection or
 * decoration taxonomy) to the product attributes table on the product page
 * ("Additional information" tab), with links to the term archives —
 * e.g. "Decoration: Pantograph".
 *
 * WooCommerce's table only lists product attributes, weight and
 * dimensions. Custom taxonomies registered for products (by CPT UI, ACF, a
 * theme, ...) don't show up there at all.
 *
 * Requirements:
 *   - WooCommerce
 *   - A custom taxonomy registered for products
 *
 * Configuration:
 *   WCSNIP_PRODUCT_TAX_ROWS is EMPTY by default on purpose — the snippet adds
 *   nothing until you list the taxonomies. Edit the constants below, or use
 *   the filters from your theme/plugin.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Comma-separated taxonomy slugs to show as rows, in this order, e.g.
 * 'decoration' or 'brand, collection'. Empty = nothing is added.
 */
if ( ! defined( 'WCSNIP_PRODUCT_TAX_ROWS' ) ) {
	define( 'WCSNIP_PRODUCT_TAX_ROWS', '' );
}

/**
 * Row labels, `taxonomy => label`. A label can also be a `locale => text`
 * array (exact locale, then language only, then `default`). Taxonomies not
 * listed use the taxonomy's own singular name.
 *   array( 'decoration' => array( 'cs_CZ' => 'Dekorace', 'default' => 'Decoration' ) )
 */
if ( ! defined( 'WCSNIP_PRODUCT_TAX_ROW_LABELS' ) ) {
	define( 'WCSNIP_PRODUCT_TAX_ROW_LABELS', array() );
}

/**
 * Where the rows go: 'first' (top of the table) or 'last'.
 */
if ( ! defined( 'WCSNIP_PRODUCT_TAX_ROWS_POSITION' ) ) {
	define( 'WCSNIP_PRODUCT_TAX_ROWS_POSITION', 'first' );
}

/**
 * Link each term to its archive (only for publicly queryable taxonomies).
 */
if ( ! defined( 'WCSNIP_PRODUCT_TAX_ROWS_LINK' ) ) {
	define( 'WCSNIP_PRODUCT_TAX_ROWS_LINK', true );
}

/**
 * Label for a taxonomy's row.
 *
 * @param string $taxonomy Taxonomy slug.
 * @return string
 */
function wcsnip_product_tax_row_label( $taxonomy ) {
	$labels = (array) WCSNIP_PRODUCT_TAX_ROW_LABELS;
	$label  = '';

	if ( isset( $labels[ $taxonomy ] ) ) {
		$value = $labels[ $taxonomy ];

		if ( is_array( $value ) ) {
			$locale = get_locale();
			foreach ( array( $locale, substr( $locale, 0, 2 ), 'default', '' ) as $key ) {
				if ( isset( $value[ $key ] ) && '' !== trim( (string) $value[ $key ] ) ) {
					$label = (string) $value[ $key ];
					break;
				}
			}
		} else {
			$label = (string) $value;
		}
	}

	if ( '' === $label ) {
		$object = get_taxonomy( $taxonomy );
		$label  = $object ? (string) $object->labels->singular_name : $taxonomy;
	}

	/**
	 * Label of a taxonomy row.
	 *
	 * @param string $label    Label.
	 * @param string $taxonomy Taxonomy slug.
	 */
	return (string) apply_filters( 'wcsnip_product_tax_row_label', $label, $taxonomy );
}

add_filter( 'woocommerce_display_product_attributes', 'wcsnip_product_tax_rows', 10, 2 );

/**
 * Add the configured taxonomy rows to the product attributes table.
 *
 * @param array      $product_attributes Rows: key => array( 'label', 'value' ).
 * @param WC_Product $product            The product.
 * @return array
 */
function wcsnip_product_tax_rows( $product_attributes, $product ) {
	if ( ! $product || ! is_array( $product_attributes ) ) {
		return $product_attributes;
	}

	$taxonomies = array_filter( array_map( 'trim', explode( ',', (string) WCSNIP_PRODUCT_TAX_ROWS ) ) );
	$rows       = array();

	foreach ( $taxonomies as $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}

		$terms = get_the_terms( $product->get_id(), $taxonomy );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			continue; // No term = no row.
		}

		$object = get_taxonomy( $taxonomy );
		$link   = WCSNIP_PRODUCT_TAX_ROWS_LINK && $object && $object->publicly_queryable;
		$values = array();

		foreach ( $terms as $term ) {
			$url = $link ? get_term_link( $term ) : '';

			$values[] = ( $url && ! is_wp_error( $url ) )
				? '<a href="' . esc_url( $url ) . '" rel="tag">' . esc_html( $term->name ) . '</a>'
				: esc_html( $term->name );
		}

		$rows[ 'wcsnip-tax-' . $taxonomy ] = array(
			'label' => esc_html( wcsnip_product_tax_row_label( $taxonomy ) ),
			'value' => '<p>' . implode( ', ', $values ) . '</p>',
		);
	}

	/**
	 * The rows to add, `key => array( 'label' => ..., 'value' => HTML )`.
	 *
	 * @param array      $rows    Rows built from WCSNIP_PRODUCT_TAX_ROWS.
	 * @param WC_Product $product The product.
	 */
	$rows = (array) apply_filters( 'wcsnip_product_tax_rows', $rows, $product );

	if ( ! $rows ) {
		return $product_attributes;
	}

	return 'last' === strtolower( trim( (string) WCSNIP_PRODUCT_TAX_ROWS_POSITION ) )
		? $product_attributes + $rows
		: $rows + $product_attributes;
}
