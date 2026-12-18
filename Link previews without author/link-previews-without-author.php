<?php
/**
 * Snippet: Link Previews Without Author
 *
 * Removes the author from WordPress oEmbed responses, so link previews in
 * Discord, Slack, Microsoft Teams and similar apps no longer show the
 * WordPress username of whoever published the page.
 *
 * WordPress advertises an oEmbed endpoint on every post/page, and its
 * response contains `author_name` and `author_url` — the author's display
 * name (often the login name) and their author-archive URL. Discord prints
 * that name above the preview title. This snippet strips both fields.
 *
 * Requirements:
 *   - WordPress (no WooCommerce needed)
 *
 * Configuration:
 *   Works out of the box. Change the fields that are removed with the
 *   constant below or the `wcsnip_oembed_hidden_fields` filter.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Comma-separated list of oEmbed response fields to remove.
 */
if ( ! defined( 'WCSNIP_OEMBED_HIDDEN_FIELDS' ) ) {
	define( 'WCSNIP_OEMBED_HIDDEN_FIELDS', 'author_name, author_url' );
}

add_filter( 'oembed_response_data', 'wcsnip_oembed_hide_author', 20, 2 );

/**
 * Strip the configured fields from the oEmbed response.
 *
 * @param array   $data The oEmbed response data.
 * @param WP_Post $post The post being embedded.
 * @return array
 */
function wcsnip_oembed_hide_author( $data, $post = null ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}

	$fields = array_filter( array_map( 'trim', explode( ',', (string) WCSNIP_OEMBED_HIDDEN_FIELDS ) ) );

	/**
	 * Fields to remove from this post's oEmbed response. Return an empty
	 * array to keep the author for a given post or post type.
	 *
	 * @param string[] $fields Field names.
	 * @param WP_Post  $post   The post being embedded.
	 */
	$fields = (array) apply_filters( 'wcsnip_oembed_hidden_fields', array_values( $fields ), $post );

	foreach ( $fields as $field ) {
		unset( $data[ $field ] );
	}

	return $data;
}
