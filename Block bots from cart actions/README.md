# Block Bots from Cart Actions

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%2B-96588A?logo=woocommerce&logoColor=white)](README.md#requirements)

Stops crawlers and bots from adding items to, removing items from, or restoring items to the WooCommerce cart by following **`?add-to-cart=`**, **`?remove_item=`** and **`?undo_item=`** links. This is a performance snippet.

## The problem

WooCommerce product listings are full of `?add-to-cart=123` links. Crawlers such as `meta-externalagent`, SEO bots, scrapers, `curl`/`python` scripts and headless browsers follow them. Each request:

- creates a new cart session (a row in `wp_woocommerce_sessions`),
- runs the full cart logic (prices, stock, fees, shipping),
- can't be served from a page cache, because cart URLs are deliberately uncacheable.

On a busy catalogue that adds up to thousands of wasted PHP requests a day.

## What it does

1. On front-end requests that carry one of the cart URL parameters, it checks the `User-Agent` against a bot pattern.
2. Bots get an empty **`403 Forbidden`** with `X-Robots-Tag: noindex, nofollow` and no-cache headers, before WooCommerce touches the cart.
3. **Real visitors are not affected.** Facebook's and Instagram's in-app browsers (`FBAN`, `FBAV`, `Instagram`) are always allowed: they look a bit like bots, but they are real shoppers clicking an ad. Browser-side tracking such as the Meta Pixel isn't affected either.

Requests without any `User-Agent` are treated as bots too, because real browsers always send one.

## Requirements

- WooCommerce

## Installation

**Option A: plain PHP**
Copy [`block-bots-from-cart-actions.php`](block-bots-from-cart-actions.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`block-bots-from-cart-actions.code-snippets.json`](block-bots-from-cart-actions.code-snippets.json). It runs on the front end only.

To undo, deactivate the snippet.

## Configuration

It works out of the box. Patterns are regular-expression alternatives without delimiters, matched case-insensitively against the `User-Agent`.

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_BOT_CART_PARAMS` | `'add-to-cart, remove_item, undo_item'` | Comma-separated URL (GET) parameters that trigger the check. |
| `WCSNIP_BOT_CART_PATTERN` | `'bot\|crawl\|spider\|slurp\|externalagent\|externalhit\|facebot\|python\|curl\|wget\|httpclient\|headless\|scrapy'` | Marks a User-Agent as a bot. |
| `WCSNIP_BOT_CART_ALLOW_PATTERN` | `'fban\|fbav\|instagram'` | Always allowed, even if the bot pattern also matches. It is checked first. |
| `WCSNIP_BOT_CART_BLOCK_EMPTY_UA` | `true` | Treat requests without a User-Agent as bots. |

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_bot_cart_is_bot` | `$is_bot, $user_agent` | Final say on whether the request comes from a bot. |

Example: also allow a monitoring service that tests the add-to-cart flow:

```php
add_filter( 'wcsnip_bot_cart_is_bot', function ( $is_bot, $user_agent ) {
    return false !== stripos( $user_agent, 'MyUptimeChecker' ) ? false : $is_bot;
}, 10, 2 );
```

## Notes

- It runs on `init` at priority `0`, before WooCommerce processes these parameters in `WC_Form_Handler` on `wp_loaded`.
- It only checks **GET** parameters, which is how bots follow links. AJAX add to cart (`?wc-ajax=add_to_cart`), the Store API (block cart and checkout) and wp-admin are not affected.
- The pattern `bot` is deliberately broad. A few real devices have "bot" in their User-Agent, e.g. **Cubot** phones. If you see those in your logs, add `cubot` to `WCSNIP_BOT_CART_ALLOW_PATTERN`.
- This is not a security measure: a bot can fake a browser User-Agent. It is meant to stop the honest crawlers that cause most of this traffic.
- If a pattern contains `~`, escape it as `\~` (it is the regex delimiter).
