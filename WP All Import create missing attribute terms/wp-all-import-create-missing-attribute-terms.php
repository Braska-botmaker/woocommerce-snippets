<?php
/**
 * Snippet: WP All Import — Create Missing Attribute Terms
 *
 * Creates missing product attribute values (terms) BEFORE WP All Import
 * assigns them, so a numeric value can't be matched to the wrong term.
 *
 * The problem: WP All Import finds an attribute value with term_exists(),
 * which matches a term by name, slug OR ID. When the value from your file
 * doesn't exist yet as a term name and it happens to be a number that equals
 * the ID of another term in the same attribute, the product gets that other
 * term. Example: a glass with height "223" got the height term "92", because
 * "223" didn't exist as a name, but 223 was the ID of the term "92". When a
 * term with the right name exists, the name wins and the right value is
 * assigned — so creating it first is enough.
 *
 * What it does:
 *   1. Before each record of the imports you configure is processed (both
 *      new and updated products), checks the configured columns.
 *   2. Creates every value that doesn't exist yet as a term of its
 *      attribute.
 *   3. With WPML, also creates a same-name translation in every other active
 *      language, so WooCommerce Multilingual can assign it to the translated
 *      products too.
 *   4. Logs every created term to WooCommerce → Status → Logs (source
 *      `wcsnip-wpai-terms`), and warns once per run if none of the configured
 *      columns is present in the import (e.g. after a column was renamed).
 *
 * Requirements:
 *   - WP All Import (with the WooCommerce add-on)
 *   - WooCommerce (for the log; the term creation works without it)
 *   - Optional: WPML
 *
 * Configuration:
 *   WCSNIP_WPAI_TERMS_MAP is EMPTY by default on purpose — the snippet does
 *   nothing until you map an import's columns to attributes. To undo, just
 *   deactivate the snippet; the created terms stay, which is harmless.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Import ID => array( column => attribute taxonomy ). The column is the
 * element name WP All Import shows for your file (lower case, as in
 * `{height[1]}` → 'height'). Example:
 *   array(
 *       10 => array(
 *           'height'   => 'pa_height',
 *           'diameter' => 'pa_diameter',
 *           'volume'   => 'pa_volume',
 *       ),
 *   )
 * Empty = the snippet does nothing.
 */
if ( ! defined( 'WCSNIP_WPAI_TERMS_MAP' ) ) {
	define( 'WCSNIP_WPAI_TERMS_MAP', array() );
}

/**
 * With WPML, create the missing term's translations in the other active
 * languages too.
 */
if ( ! defined( 'WCSNIP_WPAI_TERMS_TRANSLATE' ) ) {
	define( 'WCSNIP_WPAI_TERMS_TRANSLATE', true );
}

add_filter( 'wp_all_import_is_post_to_update', 'wcsnip_wpai_terms_before_update', 10, 4 );
function wcsnip_wpai_terms_before_update( $continue, $post_id, $node, $import_id ) {
	wcsnip_wpai_terms_ensure( $node, $import_id );
	return $continue;
}

add_filter( 'wp_all_import_is_post_to_create', 'wcsnip_wpai_terms_before_create', 10, 3 );
function wcsnip_wpai_terms_before_create( $continue, $node, $import_id ) {
	wcsnip_wpai_terms_ensure( $node, $import_id );
	return $continue;
}

/**
 * Create the missing terms for one import record.
 *
 * @param array $node      The record, column => value.
 * @param int   $import_id WP All Import import ID.
 */
function wcsnip_wpai_terms_ensure( $node, $import_id ) {
	/**
	 * Column => taxonomy map for this import.
	 *
	 * @param array $fields    From WCSNIP_WPAI_TERMS_MAP.
	 * @param int   $import_id Import ID.
	 */
	$map    = (array) WCSNIP_WPAI_TERMS_MAP;
	$fields = (array) apply_filters( 'wcsnip_wpai_terms_fields', isset( $map[ (int) $import_id ] ) ? (array) $map[ (int) $import_id ] : array(), (int) $import_id );

	if ( ! $fields || ! is_array( $node ) ) {
		return;
	}

	// Once per run and import: warn if none of the configured columns is there.
	static $checked = array();
	if ( ! isset( $checked[ $import_id ] ) ) {
		$checked[ $import_id ] = true;
		if ( ! array_intersect_key( $fields, $node ) ) {
			wcsnip_wpai_terms_log(
				sprintf( 'Import %d: none of the columns %s is in the record, missing terms are not checked. Check the column names.', (int) $import_id, implode( ', ', array_keys( $fields ) ) ),
				'warning'
			);
		}
	}

	foreach ( $fields as $column => $taxonomy ) {
		if ( ! isset( $node[ $column ] ) || ! is_scalar( $node[ $column ] ) || ! taxonomy_exists( $taxonomy ) ) {
			continue;
		}

		$value = trim( (string) $node[ $column ] );

		// Skip empty values, multi-value cells ("a|b") and anything unreasonably long.
		if ( '' === $value || strlen( $value ) > 100 || false !== strpos( $value, '|' ) ) {
			continue;
		}
		if ( get_term_by( 'name', $value, $taxonomy ) ) {
			continue;
		}

		$created = wp_insert_term( $value, $taxonomy );
		if ( is_wp_error( $created ) ) {
			wcsnip_wpai_terms_log( sprintf( 'Could not create "%s" in %s: %s', $value, $taxonomy, $created->get_error_message() ), 'warning' );
			continue;
		}

		$translations = WCSNIP_WPAI_TERMS_TRANSLATE ? wcsnip_wpai_terms_translate( (int) $created['term_id'], $value, $taxonomy ) : array();

		wcsnip_wpai_terms_log(
			sprintf(
				'Created "%s" in %s (term %d%s).',
				$value,
				$taxonomy,
				(int) $created['term_id'],
				$translations ? ', translations: ' . implode( ', ', array_map( function ( $lang, $id ) {
					return $lang . ' ' . $id;
				}, array_keys( $translations ), $translations ) ) : ''
			)
		);
	}
}

/**
 * Create same-name translations of a new term in every other active WPML
 * language. Returns language => term ID of the translations created.
 *
 * @param int    $term_id  The new term.
 * @param string $name     Its name.
 * @param string $taxonomy Taxonomy.
 * @return array<string,int>
 */
function wcsnip_wpai_terms_translate( $term_id, $name, $taxonomy ) {
	if ( ! defined( 'ICL_SITEPRESS_VERSION' ) ) {
		return array();
	}

	$term = get_term( $term_id, $taxonomy );
	if ( ! $term || is_wp_error( $term ) ) {
		return array();
	}

	$type   = 'tax_' . $taxonomy;
	$tt_id  = (int) $term->term_taxonomy_id;
	$source = apply_filters( 'wpml_element_language_code', null, array( 'element_id' => $tt_id, 'element_type' => $taxonomy ) );
	$trid   = (int) apply_filters( 'wpml_element_trid', null, $tt_id, $type );
	if ( ! $source || ! $trid ) {
		return array();
	}

	$languages = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	if ( ! is_array( $languages ) ) {
		return array();
	}

	$existing = apply_filters( 'wpml_get_element_translations', null, $trid, $type );
	$current  = apply_filters( 'wpml_current_language', null );
	$created  = array();

	foreach ( array_keys( $languages ) as $language ) {
		if ( $language === $source || ( is_array( $existing ) && isset( $existing[ $language ] ) ) ) {
			continue;
		}

		do_action( 'wpml_switch_language', $language );
		$translation = wp_insert_term( $name, $taxonomy );
		do_action( 'wpml_switch_language', $current );

		if ( is_wp_error( $translation ) ) {
			wcsnip_wpai_terms_log( sprintf( 'Could not create the %s translation of "%s" in %s: %s', $language, $name, $taxonomy, $translation->get_error_message() ), 'warning' );
			continue;
		}

		do_action(
			'wpml_set_element_language_details',
			array(
				'element_id'           => (int) $translation['term_taxonomy_id'],
				'element_type'         => $type,
				'trid'                 => $trid,
				'language_code'        => $language,
				'source_language_code' => $source,
			)
		);

		$created[ $language ] = (int) $translation['term_id'];
	}

	return $created;
}

/**
 * Write to the WooCommerce log (WooCommerce → Status → Logs).
 *
 * @param string $message Message.
 * @param string $level   Log level.
 */
function wcsnip_wpai_terms_log( $message, $level = 'info' ) {
	if ( function_exists( 'wc_get_logger' ) ) {
		wc_get_logger()->log( $level, $message, array( 'source' => 'wcsnip-wpai-terms' ) );
	}
}
