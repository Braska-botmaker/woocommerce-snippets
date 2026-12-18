<?php
/**
 * Snippet: Block Bots from Cart Actions
 *
 * Stops crawlers and bots (e.g. `meta-externalagent`, scrapers, `curl`)
 * from adding items to, removing items from, or restoring items to the
 * WooCommerce cart by following `?add-to-cart=`, `?remove_item=` and
 * `?undo_item=` links. Each such bot request otherwise creates a cart
 * session, runs the full cart logic, and is uncacheable — wasted server time
 * and a bloated sessions table.
 *
 * What it does:
 *   1. On front-end requests that carry one of the cart URL parameters,
 *      checks the User-Agent against a bot pattern.
 *   2. Bots get an empty `403 Forbidden` response with `X-Robots-Tag:
 *      noindex, nofollow`, before WooCommerce touches the cart.
 *   3. Real visitors are unaffected. Facebook's and Instagram's in-app
 *      browsers (FBAN, FBAV, Instagram) are always allowed — they look a bit
 *      like bots but are real shoppers. Browser-side tracking (e.g. the Meta
 *      Pixel) isn't affected either.
 *
 * Requirements:
 *   - WooCommerce
 *
 * Configuration:
 *   Works out of the box. Edit the constants below, or use the
 *   `wcsnip_bot_cart_is_bot` filter for your own detection. To go back,
 *   just deactivate the snippet.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Comma-separated URL (GET) parameters that trigger the check.
 */
if ( ! defined( 'WCSNIP_BOT_CART_PARAMS' ) ) {
	define( 'WCSNIP_BOT_CART_PARAMS', 'add-to-cart, remove_item, undo_item' );
}

/**
 * Regular-expression alternatives (case-insensitive, no delimiters) that mark
 * a User-Agent as a bot.
 */
if ( ! defined( 'WCSNIP_BOT_CART_PATTERN' ) ) {
	define( 'WCSNIP_BOT_CART_PATTERN', 'bot|crawl|spider|slurp|externalagent|externalhit|facebot|python|curl|wget|httpclient|headless|scrapy' );
}

/**
 * Regular-expression alternatives (case-insensitive, no delimiters) that are
 * always allowed, even if they also match the bot pattern. Checked first.
 */
if ( ! defined( 'WCSNIP_BOT_CART_ALLOW_PATTERN' ) ) {
	define( 'WCSNIP_BOT_CART_ALLOW_PATTERN', 'fban|fbav|instagram' );
}

/**
 * Treat requests without any User-Agent as bots (real browsers always send
 * one).
 */
if ( ! defined( 'WCSNIP_BOT_CART_BLOCK_EMPTY_UA' ) ) {
	define( 'WCSNIP_BOT_CART_BLOCK_EMPTY_UA', true );
}

/**
 * Whether the given User-Agent is a bot according to the constants above.
 *
 * @param string $user_agent Raw User-Agent header ('' if missing).
 * @return bool
 */
function wcsnip_bot_cart_is_bot( $user_agent ) {
	$user_agent = (string) $user_agent;

	if ( '' === $user_agent ) {
		$is_bot = (bool) WCSNIP_BOT_CART_BLOCK_EMPTY_UA;
	} elseif ( '' !== WCSNIP_BOT_CART_ALLOW_PATTERN && preg_match( '~' . WCSNIP_BOT_CART_ALLOW_PATTERN . '~i', $user_agent ) ) {
		$is_bot = false;
	} else {
		$is_bot = '' !== WCSNIP_BOT_CART_PATTERN && (bool) preg_match( '~' . WCSNIP_BOT_CART_PATTERN . '~i', $user_agent );
	}

	/**
	 * Final say whether this request is from a bot.
	 *
	 * @param bool   $is_bot     Result of the built-in check.
	 * @param string $user_agent Raw User-Agent header ('' if missing).
	 */
	return (bool) apply_filters( 'wcsnip_bot_cart_is_bot', $is_bot, $user_agent );
}

// Priority 0 on `init` runs before WooCommerce handles these parameters
// (WC_Form_Handler, on `wp_loaded`).
add_action( 'init', 'wcsnip_bot_cart_block', 0 );

/**
 * Send bots a 403 when they request a cart action URL.
 */
function wcsnip_bot_cart_block() {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() ) {
		return;
	}

	$params    = array_filter( array_map( 'trim', explode( ',', (string) WCSNIP_BOT_CART_PARAMS ) ) );
	$has_param = false;
	foreach ( $params as $param ) {
		if ( isset( $_GET[ $param ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$has_param = true;
			break;
		}
	}
	if ( ! $has_param ) {
		return;
	}

	$user_agent = isset( $_SERVER['HTTP_USER_AGENT'] ) ? wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only matched against a pattern.
	if ( ! wcsnip_bot_cart_is_bot( $user_agent ) ) {
		return;
	}

	status_header( 403 );
	nocache_headers();
	header( 'X-Robots-Tag: noindex, nofollow' );
	exit;
}
