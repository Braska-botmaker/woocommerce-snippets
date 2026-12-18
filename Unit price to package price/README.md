# Unit Price to Package Price

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%2B-96588A?logo=woocommerce&logoColor=white)](README.md#requirements)

Sells products by the package while keeping unit prices in the database. Displays the package price on the shop/product page and recalculates the real cart & checkout line price to match, so totals, taxes and order records stay correct.

## What it does

1. **Displayed price** (shop & single product page) = unit price × units per package.
2. **Cart/checkout price** is recalculated the same way, based on a base price stored on the cart item — stable even if totals are recalculated multiple times (coupons, shipping changes, etc.).
3. **Exclusions**: any product whose SKU ends with a configurable suffix (default `Q`) is left untouched and sold per unit, e.g. for products you already price per package.
4. **Cart page and mini cart**: both print their lines before WooCommerce recalculates the totals, so a line used to show the unit price (e.g. 87 Kč) while the total already counted the package price (522 Kč). The cart is recalculated right before they are printed. Under each package item's name on the cart page, an optional line shows the package size and the unit price, e.g. *Pack of 6 · 87 Kč/pc*.
5. **Multi-currency (WooCommerce Multilingual)**: with WCML multi-currency active, the unit price is re-read from the database and converted to the current currency on every cart calculation, instead of reusing the price stored when the item was added. Otherwise, a currency switch mid-visit (e.g. WCML's *Client location* mode with a changing IP) charged the same number in the other currency: 19.08 EUR became 19.08 CZK.
6. **Safeguard (WCML only)**: when an order is created at checkout, each package line is compared with the price from the database converted to the order currency. If it is off by more than 2× either way (a CZK/EUR mix-up is about 25×), the order is not created, the customer is asked to reload the checkout, and the details go to the WooCommerce log (*WooCommerce → Status → Logs*, source `wcsnip-package-price`).

## Requirements

- WooCommerce
- A global product attribute that stores the number of units per package (default expected taxonomy: `pa_units-per-package`) — see [Setting up the "units per package" attribute](#setting-up-the-units-per-package-attribute) below.
- Optional: WooCommerce Multilingual & Multicurrency — points 5 and 6 above only apply when its multi-currency is active.

## Setting up the "units per package" attribute

This snippet reads the package size from a **global WooCommerce product attribute** (the kind managed under Products → Attributes, as opposed to a per-product "custom attribute"). If you haven't used one before:

1. In wp-admin, go to **Products → Attributes** and click **Add new attribute**.
2. Set the **Name** to something like `Units per package`. WooCommerce turns this into a slug automatically (`units-per-package`) and, because it's a *global* attribute, stores it internally as the taxonomy `pa_units-per-package` — which is exactly the default this snippet expects. If you name it something else, either rename the slug to `units-per-package`, or point the snippet at your slug (see Configuration below).
3. Click **Configure terms** next to your new attribute and add the values you need, e.g. `6`, `12`, `24` — one term per package size you sell.
4. Open a product for editing, go to the **Attributes** tab, add your `Units per package` attribute, and select the term (e.g. `6`) that applies to it. Click **Save attributes**.
5. For variable products, you can instead set a value **per variation** in the Variations tab — the snippet reads whatever value WooCommerce resolves for that specific product/variation via `get_attribute()`.
6. Products that have no value set for this attribute (or a value of `0`/`1`) are treated as **not sold by package** — their price/stock is left untouched.

If your store already uses a differently-named attribute for this, you don't need to rename anything: point the snippet at it instead, either by changing the `WCSNIP_PACKAGE_ATTRIBUTE` constant to your taxonomy slug, or with the `wcsnip_package_attribute` filter (see Configuration below).

## Installation

**Option A — plain PHP**
Copy [`unit-price-to-package-price.php`](unit-price-to-package-price.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B — Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`unit-price-to-package-price.code-snippets.json`](unit-price-to-package-price.code-snippets.json).

## Configuration

Edit the constants at the top of the file, or hook into the filters from your theme/plugin instead:

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_PACKAGE_ATTRIBUTE` | `pa_units-per-package` | Attribute (taxonomy) slug that stores units per package. |
| `WCSNIP_PACKAGE_EXCLUDE_SKU_SUFFIX` | `Q` | SKU suffix that excludes a product from package pricing. Set to `''` to disable this rule. |
| `WCSNIP_PACKAGE_CART_LINE` | `'Pack of %1$d &middot; %2$s/pc'` | Line under the item name on the cart page. `%1$d` = units per package, `%2$s` = price per unit. A string, or a `locale => format` array (see below). `''` turns the line off. |
| `WCSNIP_PACKAGE_PRICE_GUARD` | `true` | The checkout safeguard against wrong package prices. Only runs with WCML multi-currency active. `false` turns it off. |
| `WCSNIP_PACKAGE_PRICE_GUARD_MESSAGE` | `'The prices in your cart have changed. …'` | Message shown when the safeguard blocks an order. A string, or a `locale => text` array. |

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_package_attribute` | `$attribute, $product` | Change which attribute is read per product. |
| `wcsnip_package_excluded_product` | `$excluded, $product` | Fully replace the exclusion logic (e.g. use a checkbox instead of an SKU suffix). |
| `wcsnip_package_units` | `$units, $product` | Override the final units-per-package value. |
| `wcsnip_package_cart_unit_price` | `$unit_price, $cart_item, $product` | The unit price the cart line's package price is computed from. |
| `wcsnip_package_cart_line_html` | `$html, $units, $unit_price, $cart_item` | Replace the line under the item name (`''` hides it). |
| `wcsnip_package_multicurrency_active` | `$active` | Force the multi-currency handling (points 5 and 6) on or off. Default: whether WCML's `wcml_raw_price_amount` filter exists. |
| `wcsnip_package_price_guard_range` | `array( $min, $max )` | Allowed ratio of actual / expected package price. Default `array( 0.5, 2.0 )`. |
| `wcsnip_package_price_guard_message` | `$message, $problems, $order` | Message shown when an order is blocked. |

### Translating the cart line and the safeguard message

Both constants take either a plain string or a `locale => text` array. The entry is picked from the current locale: exact locale (`cs_CZ`), then language only (`cs`), then a `default` key.

```php
define( 'WCSNIP_PACKAGE_CART_LINE', array(
    'cs_CZ'   => 'Balení %1$d&nbsp;ks &middot; %2$s/ks',
    'default' => 'Pack of %1$d &middot; %2$s/pc',
) );

define( 'WCSNIP_PACKAGE_PRICE_GUARD_MESSAGE', array(
    'cs_CZ'   => 'Ceny v košíku se změnily. Obnovte prosím stránku pokladny a před odesláním zkontrolujte souhrn objednávky.',
    'default' => 'The prices in your cart have changed. Please reload the checkout page and check the order summary before placing your order.',
) );
```

The cart line has the CSS class `wcsnip-package-line` for styling.

## Notes

- To show the package size next to the price on product cards (e.g. `522 Kč / 6 pcs`), add the [Units per package shortcode](../Units%20per%20package%20shortcode/) snippet.
- Shares its `wcsnip_package_*` helper functions with the [Stock quantity per package display](../Stock%20quantity%20per%20package%20display/) snippet (same attribute/exclusion convention). Both snippets guard their function declarations with `function_exists()`, so it's safe to use either one alone or both together.
- With WCML multi-currency, the cart price is the database price converted with WCML's **exchange rate**. Prices entered manually per currency (*custom prices* in WCML) are not used for package products. If you use them, return your own price from the `wcsnip_package_cart_unit_price` filter.
- The database price is the product's `_price` meta (the active price, including a running sale), read directly so WCML can't convert it beforehand. With WPML, the default-language product is read first.
- The safeguard hooks into `woocommerce_checkout_create_order`, i.e. the classic (shortcode) checkout, including CartFlows. It doesn't check the block checkout or orders created in wp-admin, and it never blocks an order because of a product it can't check (no database price, no exchange rate).
- Assumes displayed prices already include/exclude tax the way your store is configured (`wc_get_price_to_display()` is used, so it follows your WooCommerce tax display settings automatically).
