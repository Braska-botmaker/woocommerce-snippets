<?php
/**
 * Snippet: CartFlows + WPML Original Flow
 *
 * Makes every CartFlows step (checkout, thank-you, ...) belong to the
 * ORIGINAL flow, even when WPML has created a translation of that flow.
 *
 * The problem: when WPML is set to translate CartFlows "Flows" and "Steps"
 * (a CartFlows update can switch this on), WPML's automatic translation
 * creates a translated flow and rewrites the translated steps' `wcf-flow-id`
 * to it. CartFlows then no longer recognises the translated checkout as part
 * of your Store Checkout flow and empties the cart ("No product is
 * selected").
 *
 * The fix: whenever a step's `wcf-flow-id` is read, a translated flow ID is
 * replaced by its original. The translation is looked up directly in WPML's
 * `icl_translations` table, because the `wpml_original_element_id` filter
 * doesn't work for logged-out visitors here. Nothing is written to the
 * database — the stored meta stays as it is.
 *
 * Use it when one flow should serve every language (e.g. a single Store
 * Checkout flow whose steps are translated). If you deliberately run
 * separate flows per language, don't use this snippet.
 *
 * Requirements:
 *   - CartFlows
 *   - WPML
 *
 * Configuration:
 *   Works out of the box. Use the `wcsnip_cartflows_original_flow_id` filter
 *   to keep a translated flow for specific flows. To undo, just deactivate
 *   the snippet.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

add_filter( 'get_post_metadata', 'wcsnip_cartflows_original_flow', PHP_INT_MAX, 4 );

/**
 * Replace a translated flow ID in a step's `wcf-flow-id` meta with the
 * original flow's ID.
 *
 * @param mixed  $value     Short-circuit value (null = not filtered yet).
 * @param int    $object_id Post ID.
 * @param string $meta_key  Meta key.
 * @param bool   $single    Whether a single value was requested.
 * @return mixed
 */
function wcsnip_cartflows_original_flow( $value, $object_id, $meta_key, $single ) {
	static $running = false;
	static $map     = array();

	if ( $running || 'wcf-flow-id' !== $meta_key ) {
		return $value;
	}
	if ( 'cartflows_step' !== get_post_type( $object_id ) ) {
		return $value;
	}

	if ( null !== $value ) {
		$flow_id = is_array( $value ) ? reset( $value ) : $value;
	} else {
		$running = true; // Read the real value without re-entering this filter.
		$flow_id = get_post_meta( $object_id, 'wcf-flow-id', true );
		$running = false;
	}

	if ( empty( $flow_id ) || ! is_scalar( $flow_id ) ) {
		return $value;
	}
	$flow_id = (int) $flow_id;

	if ( ! isset( $map[ $flow_id ] ) ) {
		global $wpdb;
		$table = $wpdb->prefix . 'icl_translations';

		$map[ $flow_id ] = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT o.element_id FROM {$table} t JOIN {$table} o ON o.trid = t.trid AND o.source_language_code IS NULL WHERE t.element_type = 'post_cartflows_flow' AND t.element_id = %d LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$flow_id
			)
		);
	}

	/**
	 * The flow ID to use for this step. Return `$flow_id` to keep a
	 * translated flow.
	 *
	 * @param int $original Original flow ID (0 if not found).
	 * @param int $flow_id  Flow ID stored on the step.
	 * @param int $step_id  Step ID.
	 */
	$original = (int) apply_filters( 'wcsnip_cartflows_original_flow_id', $map[ $flow_id ], $flow_id, (int) $object_id );

	if ( empty( $original ) || $original === $flow_id ) {
		return $value;
	}

	return $single ? (string) $original : array( (string) $original );
}
