<?php
/**
 * Snippet: WCML Currency by Checkout Country
 *
 * Makes WooCommerce Multilingual & Multicurrency (WCML) pick the currency
 * from the country the customer enters at checkout, instead of from their IP
 * address alone.
 *
 * In "Client location" currency mode, WCML determines the currency of
 * guests from their IP on every page load. With iCloud Private Relay, VPNs,
 * mobile networks etc. that IP changes during a single visit, so the currency
 * can jump back and forth (checkout says EUR, the next page says CZK). This
 * snippet lets the country the customer actually typed in win:
 *
 *   1. the country just submitted from the checkout form (the
 *      `update_order_review` and `checkout` AJAX requests),
 *   2. the shipping country stored in the customer's WooCommerce session,
 *   3. the billing country stored in the session,
 *   4. otherwise WCML's own result (a logged-in customer's billing address,
 *      or the IP geolocation).
 *
 * With WCSNIP_WCML_COUNTRY_ADDRESS set to 'billing', the billing country is
 * preferred over the shipping country in steps 1–3.
 *
 * Requirements:
 *   - WooCommerce
 *   - WooCommerce Multilingual & Multicurrency 4.11+ with multi-currency
 *     enabled and currencies assigned by "Client location"
 *
 * Configuration:
 *   Works out of the box; global WPML/WCML settings are not changed. To go
 *   back to IP-only behaviour, just deactivate the snippet.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Which address decides the currency first: 'shipping' (default) or
 * 'billing'. The other one is used as a fallback.
 */
if ( ! defined( 'WCSNIP_WCML_COUNTRY_ADDRESS' ) ) {
	define( 'WCSNIP_WCML_COUNTRY_ADDRESS', 'shipping' );
}

/**
 * Normalize a country code to two upper-case letters, or '' if invalid.
 *
 * @param mixed $code Raw value.
 * @return string
 */
function wcsnip_wcml_country_sanitize( $code ) {
	$code = strtoupper( trim( sanitize_text_field( (string) $code ) ) );

	return preg_match( '/^[A-Z]{2}$/', $code ) ? $code : '';
}

/**
 * The country the customer entered, or '' if none is known yet.
 *
 * @return string
 */
function wcsnip_wcml_entered_country() {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only: only decides the displayed currency.
	$prefer_billing = 'billing' === strtolower( trim( (string) WCSNIP_WCML_COUNTRY_ADDRESS ) );
	$action         = isset( $_GET['wc-ajax'] ) ? sanitize_key( wp_unslash( $_GET['wc-ajax'] ) ) : '';
	$fields         = array();

	// 1) The checkout form that is being submitted right now.
	if ( 'update_order_review' === $action ) {
		// WooCommerce posts `country` (billing) and `s_country` (shipping;
		// a copy of billing unless "Ship to a different address" is ticked).
		$fields = $prefer_billing ? array( 'country', 's_country' ) : array( 's_country', 'country' );
	} elseif ( 'checkout' === $action ) {
		$ships_elsewhere = ! empty( $_POST['ship_to_different_address'] );
		$fields          = ( $prefer_billing || ! $ships_elsewhere )
			? array( 'billing_country' )
			: array( 'shipping_country', 'billing_country' );
	}

	foreach ( $fields as $field ) {
		if ( ! empty( $_POST[ $field ] ) ) {
			$code = wcsnip_wcml_country_sanitize( wp_unslash( $_POST[ $field ] ) );
			if ( $code ) {
				return $code;
			}
		}
	}
	// phpcs:enable

	// 2) and 3) Countries stored in the customer's session.
	if ( function_exists( 'WC' ) && WC()->session ) {
		$customer = WC()->session->get( 'customer' );
		if ( is_array( $customer ) ) {
			// In the session, `country` is the billing country.
			$keys = $prefer_billing ? array( 'country', 'shipping_country' ) : array( 'shipping_country', 'country' );
			foreach ( $keys as $key ) {
				if ( ! empty( $customer[ $key ] ) ) {
					$code = wcsnip_wcml_country_sanitize( $customer[ $key ] );
					if ( $code ) {
						return $code;
					}
				}
			}
		}
	}

	return '';
}

add_filter( 'wcml_geolocation_get_user_country', 'wcsnip_wcml_checkout_country', 10, 2 );

/**
 * Override WCML's detected country with the one entered at checkout.
 *
 * @param string $country       Country detected by WCML.
 * @param array  $all_countries All countries WCML found for the user.
 * @return string
 */
function wcsnip_wcml_checkout_country( $country, $all_countries = array() ) {
	$entered = wcsnip_wcml_entered_country();

	/**
	 * Final say over the country WCML uses to pick the currency.
	 *
	 * @param string $result        Entered country, or WCML's country if none.
	 * @param string $country       Country detected by WCML (IP / account).
	 * @param array  $all_countries All countries WCML found for the user.
	 */
	return (string) apply_filters( 'wcsnip_wcml_currency_country', $entered ? $entered : $country, $country, $all_countries );
}
