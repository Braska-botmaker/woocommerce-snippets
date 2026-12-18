<?php
/**
 * Snippet: Language Switcher Shortcode
 *
 * A minimal text language switcher for a header or menu, as a shortcode:
 * `[wcsnip_language_switcher]` prints e.g. `CZ | EN` — the current language
 * as plain text, every other language as a link to the translated version
 * of the current page. No flags, no dropdown, no inline styles: style it
 * with your theme or page builder (Bricks, Elementor, ...).
 *
 * Works with WPML (`wpml_active_languages`) or Polylang
 * (`pll_the_languages`); language settings are only read, never changed.
 *
 * Output:
 *   <span class="wcsnip-ls">
 *     <span class="wcsnip-ls__item wcsnip-ls__item--active" lang="cs">CZ</span>
 *     <span class="wcsnip-ls__sep" aria-hidden="true">|</span>
 *     <a class="wcsnip-ls__item" href="…" hreflang="en" lang="en">EN</a>
 *   </span>
 *
 * Shortcode attributes:
 *   separator="/"    — text between the items (default: WCSNIP_LANG_SWITCHER_SEPARATOR)
 *   hide_missing="1" — hide languages the current page isn't translated into
 *                      (default: show them, linking to that language's home page)
 *
 * Requirements:
 *   - WPML or Polylang (no WooCommerce needed)
 *
 * Configuration:
 *   Works out of the box; labels default to the upper-case language code.
 *   Edit the constants below, or use the filters from your theme/plugin.
 *
 * @link https://github.com/Braska-botmaker/woocommerce-snippets
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode tag.
 */
if ( ! defined( 'WCSNIP_LANG_SWITCHER_SHORTCODE' ) ) {
	define( 'WCSNIP_LANG_SWITCHER_SHORTCODE', 'wcsnip_language_switcher' );
}

/**
 * Custom labels, `language code => label`. Languages not listed show their
 * code in upper case, e.g. array( 'cs' => 'CZ' ) turns "CS" into "CZ".
 */
if ( ! defined( 'WCSNIP_LANG_SWITCHER_LABELS' ) ) {
	define( 'WCSNIP_LANG_SWITCHER_LABELS', array() );
}

/**
 * Text between the items. Hidden from screen readers.
 */
if ( ! defined( 'WCSNIP_LANG_SWITCHER_SEPARATOR' ) ) {
	define( 'WCSNIP_LANG_SWITCHER_SEPARATOR', '|' );
}

/**
 * Active languages for the current page, normalized from WPML or Polylang.
 *
 * @param bool $hide_missing Skip languages without a translation of this page.
 * @return array<string, array{url: string, active: bool}> Keyed by language code.
 */
function wcsnip_lang_switcher_languages( $hide_missing = false ) {
	$languages = array();

	$wpml = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => $hide_missing ? 1 : 0 ) );

	if ( is_array( $wpml ) && $wpml ) {
		foreach ( $wpml as $code => $language ) {
			$languages[ (string) $code ] = array(
				'url'    => isset( $language['url'] ) ? (string) $language['url'] : '',
				'active' => ! empty( $language['active'] ),
			);
		}
	} elseif ( function_exists( 'pll_the_languages' ) ) {
		$polylang = pll_the_languages(
			array(
				'raw'                    => 1,
				'hide_if_empty'          => 0,
				'hide_if_no_translation' => $hide_missing ? 1 : 0,
			)
		);

		foreach ( (array) $polylang as $code => $language ) {
			$languages[ (string) $code ] = array(
				'url'    => isset( $language['url'] ) ? (string) $language['url'] : '',
				'active' => ! empty( $language['current_lang'] ),
			);
		}
	}

	/**
	 * Adjust the list (order, add/remove languages, change URLs).
	 *
	 * @param array $languages Language code => array( 'url' => ..., 'active' => bool ).
	 */
	return (array) apply_filters( 'wcsnip_lang_switcher_languages', $languages );
}

add_shortcode( WCSNIP_LANG_SWITCHER_SHORTCODE, 'wcsnip_lang_switcher_render' );

/**
 * Render the switcher.
 *
 * @param array|string $atts Shortcode attributes.
 * @return string HTML, or '' when there is fewer than two languages to show.
 */
function wcsnip_lang_switcher_render( $atts = array() ) {
	$atts = shortcode_atts(
		array(
			'separator'    => WCSNIP_LANG_SWITCHER_SEPARATOR,
			'hide_missing' => '0',
		),
		$atts,
		WCSNIP_LANG_SWITCHER_SHORTCODE
	);

	$hide_missing = in_array( strtolower( (string) $atts['hide_missing'] ), array( '1', 'yes', 'true' ), true );
	$languages    = wcsnip_lang_switcher_languages( $hide_missing );

	/**
	 * Labels, `language code => label`.
	 *
	 * @param array $labels Labels from WCSNIP_LANG_SWITCHER_LABELS.
	 */
	$labels = (array) apply_filters( 'wcsnip_lang_switcher_labels', (array) WCSNIP_LANG_SWITCHER_LABELS );

	$items = array();
	foreach ( $languages as $code => $language ) {
		$code  = (string) $code;
		$label = isset( $labels[ $code ] ) ? (string) $labels[ $code ] : strtoupper( $code );

		if ( ! empty( $language['active'] ) ) {
			$items[] = '<span class="wcsnip-ls__item wcsnip-ls__item--active" lang="' . esc_attr( $code ) . '">' . esc_html( $label ) . '</span>';
			continue;
		}

		if ( empty( $language['url'] ) ) {
			continue;
		}

		$items[] = '<a class="wcsnip-ls__item" href="' . esc_url( $language['url'] ) . '" hreflang="' . esc_attr( $code ) . '" lang="' . esc_attr( $code ) . '">' . esc_html( $label ) . '</a>';
	}

	if ( count( $items ) < 2 ) {
		return ''; // A switcher with a single language is pointless.
	}

	$separator = '<span class="wcsnip-ls__sep" aria-hidden="true">' . esc_html( $atts['separator'] ) . '</span>';
	$html      = '<span class="wcsnip-ls">' . implode( $separator, $items ) . '</span>';

	/**
	 * Replace the final HTML.
	 *
	 * @param string $html      Rendered switcher.
	 * @param array  $languages Languages shown.
	 * @param array  $atts      Shortcode attributes.
	 */
	return (string) apply_filters( 'wcsnip_lang_switcher_html', $html, $languages, $atts );
}
