# Language Switcher Shortcode

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WPML / Polylang](https://img.shields.io/badge/WPML%20or%20Polylang-required-3B5998)](README.md#requirements)

A minimal text language switcher for a header or a menu, as a shortcode:

```text
[wcsnip_language_switcher]   →   CZ | EN
```

The current language is shown as plain text. Every other language is a link to the **translated version of the current page**. There are no flags, no dropdown and no CSS, so you style it in your theme or page builder (Bricks, Elementor, …), where the rest of the header is.

## What it does

1. Reads the active languages from **WPML** (`wpml_active_languages`) or **Polylang** (`pll_the_languages`). It only reads them and never changes any language settings.
2. Prints the current language as a `<span>` and the others as `<a>` links with `hreflang` and `lang` attributes.
3. Prints nothing when fewer than two languages would be shown.

Output:

```html
<span class="wcsnip-ls">
  <span class="wcsnip-ls__item wcsnip-ls__item--active" lang="cs">CZ</span>
  <span class="wcsnip-ls__sep" aria-hidden="true">|</span>
  <a class="wcsnip-ls__item" href="https://example.com/en/…" hreflang="en" lang="en">EN</a>
</span>
```

## Requirements

- WPML or Polylang (no WooCommerce needed)

## Installation

**Option A: plain PHP**
Copy [`language-switcher-shortcode.php`](language-switcher-shortcode.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`language-switcher-shortcode.code-snippets.json`](language-switcher-shortcode.code-snippets.json).

Then put `[wcsnip_language_switcher]` where you want the switcher. In Bricks, use the **Shortcode** element in your header template.

## Usage

| Attribute | Default | Purpose |
|---|---|---|
| `separator` | `\|` | Text between the items, e.g. `[wcsnip_language_switcher separator="/"]`. It is hidden from screen readers. |
| `hide_missing` | `0` | `1` hides languages the current page isn't translated into. By default they are shown and link to that language's home page. |

## Configuration

Labels default to the language code in upper case (`cs` → `CS`, `en` → `EN`).

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_LANG_SWITCHER_LABELS` | `array()` | Custom labels, `code => label`, e.g. `array( 'cs' => 'CZ' )` or `array( 'cs' => 'Čeština', 'en' => 'English' )`. |
| `WCSNIP_LANG_SWITCHER_SEPARATOR` | `'\|'` | Default separator. |
| `WCSNIP_LANG_SWITCHER_SHORTCODE` | `'wcsnip_language_switcher'` | The shortcode tag, if you want a shorter one. |

Example: show `CZ | EN` instead of `CS | EN`:

```php
define( 'WCSNIP_LANG_SWITCHER_LABELS', array( 'cs' => 'CZ' ) );
```

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_lang_switcher_labels` | `$labels` | Change labels in code, e.g. translated language names. |
| `wcsnip_lang_switcher_languages` | `$languages` | Reorder, add or remove languages, or change their URLs. Each item is `code => array( 'url' => …, 'active' => bool )`. |
| `wcsnip_lang_switcher_html` | `$html, $languages, $atts` | Replace the final HTML. |

## Styling example

```css
.wcsnip-ls { display: inline-flex; gap: .4em; align-items: center; font-weight: 600; }
.wcsnip-ls__item { color: inherit; text-decoration: none; opacity: .6; }
.wcsnip-ls__item:hover { opacity: 1; }
.wcsnip-ls__item--active { opacity: 1; }
.wcsnip-ls__sep { opacity: .4; }
```

## Notes

- With WPML, set *WPML → Languages → Language switcher options* to your liking for the other switchers. This shortcode ignores those options and always uses the language codes and URLs WPML reports.
- If a page builder caches the header, make sure the cache varies by language. WPML and Polylang usually take care of that.
