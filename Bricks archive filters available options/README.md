# Bricks Archive Filters — Available Options Only

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%2B-96588A?logo=woocommerce&logoColor=white)](README.md#requirements)
[![Bricks](https://img.shields.io/badge/Bricks-required-212121)](README.md#requirements)

On WooCommerce product archive pages (a product category, a tag, an attribute archive, or any custom product taxonomy), the [Bricks Builder](https://bricksbuilder.io/) **Products filter** element lists every term of the taxonomy it filters by, including terms no product in that archive uses. A visitor picks one and gets *"No products found"*.

This snippet makes the filter offer **only the options that at least one product in the current archive actually has**.

## What it does

1. **Taxonomy-term options** (categories, tags, attributes, custom product taxonomies) are kept only if a product in the current archive uses that term. Products in child terms count too, e.g. a parent category "contains" its subcategories' products.
2. **Stock-status options** (*In stock*, *Out of stock*, *On backorder*, *Low stock*) are kept only if a product in the archive has that status. *Low stock* counts as *in stock*.
3. **Options without an ID** (e.g. an *All* option) are always kept.
4. **The shop page and search results are not touched**: there, every option makes sense.
5. **Hidden products are ignored**: products with *Catalog visibility* set to *Search results only* or *Hidden* are skipped, and so are out-of-stock products when *WooCommerce → Settings → Products → Inventory → Hide out of stock items from the catalog* is on. The options then match what the archive actually lists.
6. **Cached**: the set of used terms and statuses is computed once per request and stored in a transient per term and language. WooCommerce invalidates it automatically whenever a product changes, because the key includes WooCommerce's `product` transient version.

## Requirements

- WooCommerce
- Bricks Builder, using the WooCommerce **Products filter** element on product archive templates
- Optional: WPML or Polylang. The cache is kept per language, and the product query is filtered by the current language.

## Installation

**Option A: plain PHP**
Copy [`bricks-archive-filters-available-options.php`](bricks-archive-filters-available-options.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`bricks-archive-filters-available-options.code-snippets.json`](bricks-archive-filters-available-options.code-snippets.json). It runs on the front end only.

## Configuration

It works out of the box. Optional constants:

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_ARCHIVE_FILTERS_CACHE_TTL` | `DAY_IN_SECONDS` | Maximum transient lifetime, in seconds. It is also invalidated on every product change. `0` turns the transient off, so the data is computed on every page load (once per request). |
| `WCSNIP_ARCHIVE_FILTERS_INCLUDE_CHILDREN` | `true` | Whether products in child terms count for the current archive. Keep `true` if your archives list subcategory products (WooCommerce's default). |
| `WCSNIP_ARCHIVE_FILTERS_RESPECT_VISIBILITY` | `true` | Ignore products hidden from the catalog, and out-of-stock products when WooCommerce hides them. |

Filters:

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_archive_filters_enabled` | `$enabled, $settings` | Turn the snippet on or off per request or per filter element. `$settings` are the Bricks element's settings. |
| `wcsnip_archive_filters_product_ids` | `$ids, $term` | Adjust the product IDs the available options are computed from. |
| `wcsnip_archive_filters_result` | `$result, $options, $settings` | Final say over the options that remain. |

Example: leave one specific filter element untouched:

```php
add_filter( 'wcsnip_archive_filters_enabled', function ( $enabled, $settings ) {
    // e.g. a filter by the "pa_color" attribute keeps all its options
    if ( isset( $settings['filterTaxonomy'] ) && 'pa_color' === $settings['filterTaxonomy'] ) {
        return false;
    }
    return $enabled;
}, 10, 2 );
```

(The settings key names depend on your Bricks version. Use `error_log( print_r( $settings, true ) );` to check them.)

## Notes

- It hooks into Bricks' `bricks/woocommerce/products_filters/options` filter. Other filter plugins (FiboSearch, FacetWP, WOOF, …) are not affected.
- The options are narrowed against the **whole archive**, not against filters the visitor has already applied. Picking several filters one after another can still lead to an empty result.
- Stock statuses are read from the `_stock_status` product meta. A variable product's status is the one WooCommerce stores on the parent.
- On very large archives (thousands of products), the first uncached load runs one query for all the product IDs. Later loads are served from the transient.
