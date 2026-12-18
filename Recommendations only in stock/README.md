# Recommendations Only in Stock

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%2B-96588A?logo=woocommerce&logoColor=white)](README.md#requirements)

WooCommerce's product recommendations then offer only products a customer can **actually buy**: products **in stock or on backorder**. Out-of-stock products stay visible in the rest of the catalog.

WooCommerce's *Hide out of stock items from the catalog* setting is all or nothing. Many stores want sold-out products to stay findable (for SEO, or as "back soon"), but not to be recommended next to the product a customer is looking at.

## What it does

1. **Related products** ("Related products" / "You may also like…" on the product page): the query skips out-of-stock products. WooCommerce caches related products for a day, so a product may have sold out since. The cached list is filtered again and topped up with other in-stock products from the same categories and tags, so the section keeps its usual number of products.
2. **Upsells** on the product page: out-of-stock ones are left out.
3. **Cross-sells** in the cart ("You may be interested in…"): out-of-stock ones are left out.
4. **WPML**: upsell and cross-sell IDs are stored per product. A translated product often still points to the *default-language* products, so the other language showed default-language names and links. On a non-default language, the IDs are mapped to their **published translation**, and products without one are left out.

The catalog, search, wp-admin and the REST API are not changed. The upsells and cross-sells saved on each product stay as they are, because this only filters what is displayed.

## Requirements

- WooCommerce
- Optional: WPML (point 4)

## Installation

**Option A: plain PHP**
Copy [`recommendations-only-in-stock.php`](recommendations-only-in-stock.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`recommendations-only-in-stock.code-snippets.json`](recommendations-only-in-stock.code-snippets.json). It runs on the front end only.

## Configuration

It works out of the box.

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_RECOMMEND_RELATED` | `true` | Filter related products. |
| `WCSNIP_RECOMMEND_UPSELLS` | `true` | Filter upsells on the product page. |
| `WCSNIP_RECOMMEND_CROSS_SELLS` | `true` | Filter cross-sells in the cart. |
| `WCSNIP_RECOMMEND_TRANSLATE_IDS` | `true` | Map upsell/cross-sell IDs to the current WPML language. |

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_recommend_is_available` | `$available, $product` | Whether a product may be recommended. Default: `$product->is_in_stock()`, which is in stock or on backorder. |

Example: don't recommend backorder products either:

```php
add_filter( 'wcsnip_recommend_is_available', function ( $available, $product ) {
    return $available && $product && ! $product->is_on_backorder();
}, 10, 2 );
```

## Notes

- Related products are matched the WooCommerce way, by the same categories and tags. Page builders' "related products" elements (Bricks, Elementor, …) are affected too, as long as they use WooCommerce's related-products functions.
- Upsells are only filtered on single product pages, and cross-sells only outside wp-admin.
- Out-of-stock detection in the related query uses the `outofstock` term of WooCommerce's `product_visibility` taxonomy, the same one the "hide out of stock" setting uses.
