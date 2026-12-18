# Units per Package Shortcode

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%2B-96588A?logo=woocommerce&logoColor=white)](README.md#requirements)

A shortcode for **product cards** (shop page, category archives, search results) that prints the number of units in a package next to the price, so it's clear the price on the card is for the whole package:

```text
522 Kč / 6 pcs
```

Made for page builders (Bricks, Elementor, …), where the product card is a template: put `[wcsnip_package_units]` right after the price element.

## What it does

1. Reads the number from the **units per package** attribute, the same one the [Unit price to package price](../Unit%20price%20to%20package%20price/) and [Stock quantity per package display](../Stock%20quantity%20per%20package%20display/) snippets use.
2. Prints `/ 6 pcs`, or `/ 1 pc` for products without a package size. Both texts can be changed and translated.
3. **Products excluded from package pricing** by SKU still show their package size. Their price is already per package, so it's still worth showing.
4. Optionally prints nothing for single units in chosen categories, e.g. gift sets that are sold as one piece anyway.

## Requirements

- WooCommerce
- A global product attribute that stores units per package (default: `pa_units-per-package`). See [Setting up the "units per package" attribute](../Unit%20price%20to%20package%20price/README.md#setting-up-the-units-per-package-attribute).

It works alone, or next to the package pricing snippets.

## Installation

**Option A: plain PHP**
Copy [`units-per-package-shortcode.php`](units-per-package-shortcode.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`units-per-package-shortcode.code-snippets.json`](units-per-package-shortcode.code-snippets.json).

Then put `[wcsnip_package_units]` in your product card template. In Bricks, use a **Shortcode** element (or a *Basic text* element with the shortcode) inside the products query loop.

**Before deactivating**, remove the shortcode from your templates, or it will show up as plain text.

## Usage

| Attribute | Default | Purpose |
|---|---|---|
| `id` | current product | Product ID, e.g. `[wcsnip_package_units id="123"]`. |

Output: `<span class="wcsnip-package-units">/ 6 pcs</span>`

## Configuration

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_PACKAGE_UNITS_FORMAT` | `'/ %d pcs'` | Text for packages of 2 or more. `%d` = units. A string, or a `locale => text` array. |
| `WCSNIP_PACKAGE_UNITS_FORMAT_SINGLE` | `'/ %d pc'` | Text for single units. `''` = print nothing for single units. |
| `WCSNIP_PACKAGE_UNITS_HIDE_SINGLE_IN` | `''` | Comma-separated product category IDs or slugs where single units print nothing, e.g. `'sets, gift-boxes'`. |
| `WCSNIP_PACKAGE_ATTRIBUTE` | `'pa_units-per-package'` | Attribute slug, shared with the other package snippets. |
| `WCSNIP_PACKAGE_UNITS_SHORTCODE` | `'wcsnip_package_units'` | The shortcode tag. |

The texts are plain text (escaped). Example for a Czech and English store:

```php
define( 'WCSNIP_PACKAGE_UNITS_FORMAT', array( 'cs' => '/ %d ks', 'default' => '/ %d pcs' ) );
define( 'WCSNIP_PACKAGE_UNITS_FORMAT_SINGLE', array( 'cs' => '/ %d ks', 'default' => '/ %d pc' ) );
```

An array picks the exact locale (`cs_CZ`), then the language only (`cs`), then `default`.

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_package_attribute` | `$attribute, $product` | Change which attribute is read (shared with the other package snippets). |
| `wcsnip_package_units_hide` | `$hide, $units, $product` | Print nothing for a product. |
| `wcsnip_package_units_html` | `$html, $units, $product` | Replace the output. |

## Notes

- For variations, the category check uses the parent product, because variations have no categories of their own.
- The number is read from the attribute directly. The `wcsnip_package_units` filter of the pricing snippets doesn't apply here, because it also returns 1 for SKU-excluded products.
