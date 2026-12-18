# Bricks + WPML Builder Page Language

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![Bricks](https://img.shields.io/badge/Bricks-required-212121)](README.md#requirements)
[![WPML](https://img.shields.io/badge/WPML-required-3B5998)](README.md#requirements)

Fixes the [Bricks](https://bricksbuilder.io/) builder **saving a page into the wrong WPML language** on two pages whose ID comes from a setting:

- the **WooCommerce shop page** (*WooCommerce → Settings → Products → Shop page*),
- the **posts page** (*Settings → Reading → Posts page*, e.g. a "Blog" or "News" page).

## The problem

You open the default-language shop page in Bricks, edit it and save. The default-language page doesn't change, but the **English translation is overwritten** with your content.

The cause: Bricks gets the ID of these pages from the setting (`wc_get_page_id( 'shop' )`, `page_for_posts`), and WPML translates that ID into the *current* language. Inside the builder, WPML switches the current language (e.g. to English) after the page has been resolved, even though the URL is the default-language one. The builder loads the right content but saves it under the translated page's ID.

## What it does

Only **inside the builder**, and only **on the shop page and the posts page**, it re-resolves the page ID from the **language of the URL** instead of WPML's current language. Visitors, wp-admin and every other page are not affected.

## Requirements

- Bricks Builder
- WPML
- WooCommerce, for the shop page part only

## Installation

**Option A: plain PHP**
Copy [`bricks-wpml-builder-page-language.php`](bricks-wpml-builder-page-language.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`bricks-wpml-builder-page-language.code-snippets.json`](bricks-wpml-builder-page-language.code-snippets.json).

To undo, deactivate the snippet.

## Configuration

It works out of the box.

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_bricks_wpml_fix_page` | `$applies, $post_id` | Whether to fix the ID on the current builder request. Return `true` for other pages whose ID WPML translates by the current language. |

Example: also fix the WooCommerce cart page:

```php
add_filter( 'wcsnip_bricks_wpml_fix_page', function ( $applies ) {
    return $applies || ( function_exists( 'is_cart' ) && is_cart() );
} );
```

## Notes

- It hooks into Bricks' `bricks/builder/data_post_id` filter and uses WPML's `$sitepress->get_language_from_url()`.
- If a page has no translation in the URL's language, the original ID is kept.
- **Check your translations** if you edited these pages before installing the snippet: a translation may already contain default-language content.
