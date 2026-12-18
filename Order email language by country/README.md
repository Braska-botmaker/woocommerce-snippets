# Order Email Language by Country

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%2B-96588A?logo=woocommerce&logoColor=white)](README.md#requirements)
[![WPML](https://img.shields.io/badge/WPML%20%2B%20WCML-required-3B5998)](README.md#requirements)

On a **WPML + WooCommerce Multilingual** store, sends order emails in a fallback language (English by default) to customers from countries **other than the ones you list**.

## The problem

WooCommerce Multilingual sends order emails in the language **stored on the order** (the `wpml_language` order meta). That is the language of the page the order was placed on. A customer from Spain who checks out on the Czech version of your site therefore gets every order email in Czech.

## What it does

Right after the order is created, before payment and before any email is sent, the snippet looks at the customer's **billing country**:

- If it is one of `WCSNIP_ORDER_LANG_KEEP_COUNTRIES`, the order keeps the language it was placed in.
- Otherwise, the order's language is set to `WCSNIP_ORDER_LANG_FALLBACK` (`en`), so every email for that order (processing, completed, invoice, notes, …) is sent in English.

Example: `'CZ, SK'` plus the fallback `'en'` means Czech and Slovak customers get emails in the language they ordered in, and everybody else gets English.

Orders with no country, and stores where WPML isn't active, are left untouched. So is any order whose target language isn't active in WPML.

## Requirements

- WooCommerce
- WPML + **WooCommerce Multilingual & Multicurrency**, with the fallback language active in WPML and translated WooCommerce emails/strings for it

## Installation

**Option A: plain PHP**
Copy [`order-email-language-by-country.php`](order-email-language-by-country.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`order-email-language-by-country.code-snippets.json`](order-email-language-by-country.code-snippets.json).

## Configuration

**`WCSNIP_ORDER_LANG_KEEP_COUNTRIES` is empty by default, on purpose.** Until you fill it in, the snippet changes nothing.

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_ORDER_LANG_KEEP_COUNTRIES` | `''` (empty) | Comma-separated ISO country codes whose orders keep their language, e.g. `'CZ, SK'`. Empty = no change. |
| `WCSNIP_ORDER_LANG_FALLBACK` | `'en'` | WPML language code for every other country. |
| `WCSNIP_ORDER_LANG_ADDRESS` | `'billing'` | Which address decides: `'billing'` or `'shipping'`. If an order has no shipping country, the billing country is used. |

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_order_lang_for_country` | `$language, $country, $order` | The language to set on the order, or `''` to keep its language. It runs even when the constant is empty, so you can use it for your own mapping. |

Example: German for Germany and Austria, English for everybody outside CZ/SK:

```php
define( 'WCSNIP_ORDER_LANG_KEEP_COUNTRIES', 'CZ, SK' );

add_filter( 'wcsnip_order_lang_for_country', function ( $language, $country ) {
    return in_array( $country, array( 'DE', 'AT' ), true ) ? 'de' : $language;
}, 10, 2 );
```

## Notes

- Hooks: `woocommerce_checkout_order_created` (the classic checkout, including CartFlows and similar funnels) and `woocommerce_store_api_checkout_order_processed` (the block checkout). Orders created manually in wp-admin are not changed.
- The language is changed **on the order itself**. In wp-admin, the order then shows the new language, and later emails (completed, refunded, notes, invoices) use it too.
- It only affects emails sent by WooCommerce Multilingual. The thank-you page and My Account stay in the language the customer is browsing in.
