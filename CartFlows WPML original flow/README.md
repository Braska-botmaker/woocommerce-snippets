# CartFlows + WPML Original Flow

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![CartFlows](https://img.shields.io/badge/CartFlows-required-F16334)](README.md#requirements)
[![WPML](https://img.shields.io/badge/WPML-required-3B5998)](README.md#requirements)

Makes every [CartFlows](https://cartflows.com/) step (checkout, thank-you page, …) belong to the **original flow**, even when WPML has created a translation of that flow.

## The problem

When WPML is set to translate CartFlows' **Flows** and **Steps** post types (a CartFlows update can switch this on and lock it), WPML's automatic translation creates a **translated flow** and rewrites the translated steps' `wcf-flow-id` to it. CartFlows then doesn't recognise the translated checkout as part of your **Store Checkout** flow. The cart is emptied on the translated checkout with *"No product is selected"*.

## What it does

Whenever CartFlows reads a step's `wcf-flow-id`, a translated flow ID is replaced with its **original** (default-language) flow. The translated step pages themselves stay, so their content can still be translated.

- The translation is looked up directly in WPML's `icl_translations` table, because the `wpml_original_element_id` filter doesn't work for logged-out visitors here. Each flow is looked up once per request.
- **Nothing is written to the database.** The stored meta stays as it is, so deactivating the snippet restores the previous behaviour.

## When to use it

Use it when **one flow should serve every language**, typically a single Store Checkout flow whose step pages are translated. If you deliberately run **separate flows per language**, don't use it, or exclude those flows with the filter below.

## Requirements

- CartFlows
- WPML

## Installation

**Option A: plain PHP**
Copy [`cartflows-wpml-original-flow.php`](cartflows-wpml-original-flow.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`cartflows-wpml-original-flow.code-snippets.json`](cartflows-wpml-original-flow.code-snippets.json). Keep the scope *Run everywhere*, because the checkout's AJAX requests need it too.

## Configuration

It works out of the box.

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_cartflows_original_flow_id` | `$original, $flow_id, $step_id` | The flow ID to use for a step. Return `$flow_id` to keep a translated flow. |

Example: keep the translated flow 123 as a separate flow:

```php
add_filter( 'wcsnip_cartflows_original_flow_id', function ( $original, $flow_id ) {
    return 123 === $flow_id ? $flow_id : $original;
}, 10, 2 );
```

## Notes

- It hooks into `get_post_metadata` for the `wcf-flow-id` key of `cartflows_step` posts only, at the latest priority (`PHP_INT_MAX`), so other code reading the same meta also gets the original flow.
- A cleaner long-term setup is to set CartFlows' Flows to *Not translatable* in *WPML → Settings → Post Types Translation*, when CartFlows lets you.
