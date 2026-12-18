<?php
/**
 * Snippet: Order Email Language by Country
 *
 * Sends WooCommerce order emails in a fallback language (English by
 * default) to customers from countries other than the ones you list — on a
 * WPML + WooCommerce Multilingual store.
 *
 * WooCommerce Multilingual sends order emails in the language stored on the
 * order (the `wpml_language` order meta), which is the language of the page
 * the order was placed on. So a foreign customer who checks out on your
 * local-language site gets emails they may not understand. This snippet
 * rewrites the order's language from the customer's billing country right
 * after the order is created — before payment and before any email is sent.
 *
 * Example: WCSNIP_ORDER_LANG_KEEP_COUNTRIES = 'CZ, SK' and fallback 'en' →
 * Czech and Slovak customers keep the language they ordered in, everybody
 * else gets English emails.
 *
 * Requirements:
 *   - WooCommerce
 *   - WPML + WooCommerce Multilingual & Multicurrency, with the fallback
 *     language active in WPML
 *
 * Configuration:
 *   WCSNIP_ORDER_LANG_KEEP_COUNTRIES is EMPTY by default on purpose — the
 *   snippet changes nothing until you list the countries that keep their
 *   order language. Edit the constants below, or use the
 *   `wcsnip_order_lang_for_country` filter for a per-country mapping.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Comma-separated ISO country codes whose orders keep the language they were
 * placed in, e.g. 'CZ, SK'. Orders from every other country get
 * WCSNIP_ORDER_LANG_FALLBACK. Empty by default = the snippet does nothing.
 */
if ( ! defined( 'WCSNIP_ORDER_LANG_KEEP_COUNTRIES' ) ) {
	define( 'WCSNIP_ORDER_LANG_KEEP_COUNTRIES', '' );
}

/**
 * WPML language code used for all other countries. Must be an active WPML
 * language, otherwise the order is left untouched.
 */
if ( ! defined( 'WCSNIP_ORDER_LANG_FALLBACK' ) ) {
	define( 'WCSNIP_ORDER_LANG_FALLBACK', 'en' );
}

/**
 * Which address decides: 'billing' (default) or 'shipping'. With
 * 'shipping', orders without a shipping country fall back to billing.
 */
if ( ! defined( 'WCSNIP_ORDER_LANG_ADDRESS' ) ) {
	define( 'WCSNIP_ORDER_LANG_ADDRESS', 'billing' );
}

/**
 * Set the order's WPML language from the customer's country.
 *
 * @param WC_Order $order The newly created order.
 */
function wcsnip_order_lang_by_country( $order ) {
	if ( ! $order instanceof WC_Order ) {
		return;
	}

	// WPML must be active, and we need its list of languages.
	$active = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) );
	if ( ! is_array( $active ) || empty( $active ) ) {
		return;
	}

	$country = '';
	if ( 'shipping' === strtolower( trim( (string) WCSNIP_ORDER_LANG_ADDRESS ) ) ) {
		$country = (string) $order->get_shipping_country();
	}
	if ( '' === $country ) {
		$country = (string) $order->get_billing_country();
	}
	$country = strtoupper( $country );

	$keep = array_filter( array_map( 'strtoupper', array_map( 'trim', explode( ',', (string) WCSNIP_ORDER_LANG_KEEP_COUNTRIES ) ) ) );

	// Not configured, unknown country, or a "keep" country → no change.
	$language = ( $keep && '' !== $country && ! in_array( $country, $keep, true ) )
		? (string) WCSNIP_ORDER_LANG_FALLBACK
		: '';

	/**
	 * Language code to set on the order, or '' to keep its language. Use it
	 * for a per-country mapping, e.g. DE/AT → 'de', everything else → 'en'.
	 *
	 * @param string   $language Language from the constants ('' = keep).
	 * @param string   $country  The customer's country code ('' if unknown).
	 * @param WC_Order $order    The order.
	 */
	$language = (string) apply_filters( 'wcsnip_order_lang_for_country', $language, $country, $order );

	if ( '' === $language || ! isset( $active[ $language ] ) ) {
		return; // Nothing to do, or that language isn't active in WPML.
	}

	if ( $language !== $order->get_meta( 'wpml_language' ) ) {
		$order->update_meta_data( 'wpml_language', $language );
		$order->save();
	}
}

// Classic (shortcode) checkout, including CartFlows and similar: right after
// the order is created, before payment and emails.
add_action( 'woocommerce_checkout_order_created', 'wcsnip_order_lang_by_country', 20 );

// Block checkout (Store API).
add_action( 'woocommerce_store_api_checkout_order_processed', 'wcsnip_order_lang_by_country', 20 );
