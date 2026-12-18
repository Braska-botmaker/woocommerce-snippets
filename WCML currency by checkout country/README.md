# WCML Currency by Checkout Country

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%2B-96588A?logo=woocommerce&logoColor=white)](README.md#requirements)
[![WCML](https://img.shields.io/badge/WCML-4.11%2B-3B5998)](README.md#requirements)

Makes **WooCommerce Multilingual & Multicurrency** (WCML) pick the currency from the **country the customer enters at checkout**, instead of from their IP address alone.

## The problem

In the *Client location* currency mode, WCML works out a guest's currency from their IP address **on every page load**. With iCloud Private Relay, VPNs, mobile networks etc. that IP can change during a single visit. The currency then jumps back and forth: the checkout shows EUR because the customer chose Germany, and the next page shows CZK again.

## What it does

The country the customer actually typed in wins, in this order:

1. The country **just submitted from the checkout form**, in WooCommerce's `update_order_review` and `checkout` AJAX requests.
2. The **shipping country** stored in the customer's WooCommerce session.
3. The **billing country** stored in the session.
4. Otherwise WCML's own result: the billing address of a logged-in customer, or the IP geolocation.

With `WCSNIP_WCML_COUNTRY_ADDRESS` set to `'billing'`, the billing country comes before the shipping country in steps 1–3.

Global WPML/WCML settings are not changed. To go back to the IP-only behaviour, deactivate the snippet.

## Requirements

- WooCommerce
- WooCommerce Multilingual & Multicurrency **4.11+**, with multi-currency enabled and currencies assigned by **Client location** (*WooCommerce → WooCommerce Multilingual & Multicurrency → Multi-currency*)

## Installation

**Option A: plain PHP**
Copy [`wcml-currency-by-checkout-country.php`](wcml-currency-by-checkout-country.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`wcml-currency-by-checkout-country.code-snippets.json`](wcml-currency-by-checkout-country.code-snippets.json). It runs on the front end only, which includes the checkout AJAX requests.

## Configuration

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_WCML_COUNTRY_ADDRESS` | `'shipping'` | Which address decides the currency first: `'shipping'` or `'billing'`. The other one is the fallback. |

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_wcml_currency_country` | `$result, $wcml_country, $all_countries` | Final say over the country WCML uses. `$result` is the entered country, or WCML's own country if none was entered. |

Example: ignore the entered country for logged-in wholesale customers:

```php
add_filter( 'wcsnip_wcml_currency_country', function ( $result, $wcml_country ) {
    return current_user_can( 'wholesale_customer' ) ? $wcml_country : $result;
}, 10, 2 );
```

## Notes

- It hooks into WCML's `wcml_geolocation_get_user_country` filter (WCML 4.11+), which only runs in the *Client location* mode. In the other modes the snippet has no effect.
- During `update_order_review`, WooCommerce sends the shipping country (`s_country`) even when *Ship to a different address* isn't ticked; it is a copy of the billing country then. On the final `checkout` request, the shipping country is used only when that box is ticked.
- Before the customer has entered an address, nothing changes: the IP decides, as before.
