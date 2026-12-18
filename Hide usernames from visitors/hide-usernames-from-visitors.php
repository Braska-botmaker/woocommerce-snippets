<?php
/**
 * Snippet: Hide Usernames from Visitors
 *
 * Stops WordPress from handing out usernames to anyone who isn't logged in.
 * Usernames are half of a login, so leaking them makes password guessing
 * (brute-force / credential stuffing) easier.
 *
 * What it does:
 *   1. REST API: `/wp-json/wp/v2/users` (and `/users/<id>`) return 404 to
 *      logged-out visitors. wp-admin, the block editor and anything else
 *      that is logged in keep working.
 *   2. `?author=N` URLs (which redirect to /author/<username>/) are sent to
 *      the home page instead, so they can't be used to enumerate usernames.
 *   3. Optional: author archives (/author/<username>/) are redirected too.
 *
 * Requirements:
 *   - WordPress (no WooCommerce needed)
 *
 * Configuration:
 *   Works out of the box. Edit the constants below to turn parts on/off.
 *   To undo, just deactivate the snippet.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remove the REST API users endpoints for logged-out visitors.
 */
if ( ! defined( 'WCSNIP_HIDE_USERS_REST' ) ) {
	define( 'WCSNIP_HIDE_USERS_REST', true );
}

/**
 * Redirect `?author=N` requests of logged-out visitors to the home page.
 */
if ( ! defined( 'WCSNIP_HIDE_USERS_AUTHOR_QUERY' ) ) {
	define( 'WCSNIP_HIDE_USERS_AUTHOR_QUERY', true );
}

/**
 * Also redirect author archives (/author/<username>/) to the home page.
 * Off by default: leave it off if your blog links to author pages.
 */
if ( ! defined( 'WCSNIP_HIDE_USERS_AUTHOR_ARCHIVES' ) ) {
	define( 'WCSNIP_HIDE_USERS_AUTHOR_ARCHIVES', false );
}

/**
 * 1) REST API: drop the /wp/v2/users routes for logged-out requests.
 */
add_filter( 'rest_endpoints', 'wcsnip_hide_users_rest_endpoints' );
function wcsnip_hide_users_rest_endpoints( $endpoints ) {
	if ( ! WCSNIP_HIDE_USERS_REST || is_user_logged_in() || ! is_array( $endpoints ) ) {
		return $endpoints;
	}

	foreach ( array_keys( $endpoints ) as $route ) {
		if ( 0 === strpos( $route, '/wp/v2/users' ) ) {
			unset( $endpoints[ $route ] );
		}
	}

	return $endpoints;
}

/**
 * 2) + 3) Redirect `?author=N` and, optionally, author archives.
 */
add_action( 'template_redirect', 'wcsnip_hide_users_redirect', 0 );
function wcsnip_hide_users_redirect() {
	if ( is_user_logged_in() ) {
		return;
	}

	$redirect = ( WCSNIP_HIDE_USERS_AUTHOR_QUERY && isset( $_GET['author'] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		|| ( WCSNIP_HIDE_USERS_AUTHOR_ARCHIVES && is_author() );

	if ( ! $redirect ) {
		return;
	}

	/**
	 * Where to send the visitor instead.
	 *
	 * @param string $url Default: the home page.
	 */
	wp_safe_redirect( apply_filters( 'wcsnip_hide_users_redirect_url', home_url( '/' ) ), 301 );
	exit;
}
