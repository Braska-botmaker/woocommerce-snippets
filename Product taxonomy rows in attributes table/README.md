# Product Taxonomy Rows in Attributes Table

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%2B-96588A?logo=woocommerce&logoColor=white)](README.md#requirements)

Adds a row for a **custom product taxonomy**, such as a brand, collection or decoration, to the product attributes table on the product page (the *Additional information* tab), with links to the term archives:

| | |
|---|---|
| **Decoration** | [Pantograph](#) |
| Weight | 0.3 kg |
| Dimensions | 8 × 8 × 22 cm |

WooCommerce's table only lists product attributes, weight and dimensions. Custom taxonomies registered for products (by CPT UI, ACF, a theme, …) don't show up there at all.

## What it does

1. For each configured taxonomy, adds a row with the product's terms, each linking to its archive page.
2. Products without a term in that taxonomy get no row.
3. The rows go at the top of the table by default, or at the bottom.
4. Labels come from the taxonomy's own singular name, or from your own text, which can be per language.

## Requirements

- WooCommerce
- A custom taxonomy registered for the `product` post type

## Installation

**Option A: plain PHP**
Copy [`product-taxonomy-rows-in-attributes-table.php`](product-taxonomy-rows-in-attributes-table.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`product-taxonomy-rows-in-attributes-table.code-snippets.json`](product-taxonomy-rows-in-attributes-table.code-snippets.json). It runs on the front end only.

## Configuration

**`WCSNIP_PRODUCT_TAX_ROWS` is empty by default, on purpose.** Until you list a taxonomy, the snippet adds nothing.

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_PRODUCT_TAX_ROWS` | `''` (empty) | Comma-separated taxonomy slugs, in display order, e.g. `'decoration'` or `'brand, collection'`. |
| `WCSNIP_PRODUCT_TAX_ROW_LABELS` | `array()` | Labels, `taxonomy => label`. A label can be a `locale => text` array. Taxonomies not listed use their singular name. |
| `WCSNIP_PRODUCT_TAX_ROWS_POSITION` | `'first'` | `'first'` (top of the table) or `'last'`. |
| `WCSNIP_PRODUCT_TAX_ROWS_LINK` | `true` | Link terms to their archives. This only applies to publicly queryable taxonomies. |

Example: a "Decoration" row, in Czech on the Czech site:

```php
define( 'WCSNIP_PRODUCT_TAX_ROWS', 'decoration' );
define( 'WCSNIP_PRODUCT_TAX_ROW_LABELS', array(
    'decoration' => array( 'cs_CZ' => 'Dekorace', 'default' => 'Decoration' ),
) );
```

A label array picks the exact locale (`cs_CZ`), then the language only (`cs`), then `default`.

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_product_tax_row_label` | `$label, $taxonomy` | Change a row's label. |
| `wcsnip_product_tax_rows` | `$rows, $product` | Change, add or remove rows before they are added. Each row is `key => array( 'label' => …, 'value' => HTML )`. |

## Notes

- It hooks into `woocommerce_display_product_attributes`, so it shows up wherever WooCommerce's product attributes table is rendered, including page builder elements that use it.
- The row keys are `wcsnip-tax-<taxonomy>`, and WooCommerce adds them as CSS classes (`woocommerce-product-attributes-item--wcsnip-tax-<taxonomy>`).
