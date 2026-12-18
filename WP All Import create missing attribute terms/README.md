# WP All Import — Create Missing Attribute Terms

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-7.0%2B-96588A?logo=woocommerce&logoColor=white)](README.md#requirements)
[![WP All Import](https://img.shields.io/badge/WP%20All%20Import-required-2C7BE5)](README.md#requirements)

Creates missing product attribute values (terms) **before** [WP All Import](https://www.wpallimport.com/) assigns them, so a **numeric value can't end up matched to the wrong term**.

## The problem

WP All Import finds an attribute value with `term_exists()`, which matches a term by **name, slug or ID**. When a value from your file doesn't exist yet as a term *name*, and it is a number that happens to equal the *ID* of another term in the same attribute, the product gets that other term.

Example: a glass with height **223** got the height **92**. "223" didn't exist as a height value yet, but 223 was the ID of the term "92".

When a term with the right *name* exists, the name wins and the right value is assigned. Creating missing values first is enough.

## What it does

1. Before each record of the imports you configure is processed (new and updated products), it checks the configured columns.
2. It creates every value that doesn't exist yet as a term of its attribute.
3. **WPML**: it also creates a same-name translation in every other active language and links it to the new term, so WooCommerce Multilingual can assign it to the translated products too.
4. **Log**: every created term is logged to *WooCommerce → Status → Logs*, source `wcsnip-wpai-terms`. If none of the configured columns is present in an import (e.g. after a column was renamed in the file), it writes a warning once per run.

It skips empty cells, multi-value cells (`a|b`) and values longer than 100 characters.

## Requirements

- WP All Import, with the WooCommerce add-on
- WooCommerce, for the log (the terms are created without it too)
- Optional: WPML (point 3)

## Installation

**Option A: plain PHP**
Copy [`wp-all-import-create-missing-attribute-terms.php`](wp-all-import-create-missing-attribute-terms.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`wp-all-import-create-missing-attribute-terms.code-snippets.json`](wp-all-import-create-missing-attribute-terms.code-snippets.json). Keep the scope *Run everywhere*, because imports run in wp-admin and from cron.

To undo, deactivate the snippet. The terms it created stay in the attribute lists, which is harmless.

## Configuration

**`WCSNIP_WPAI_TERMS_MAP` is empty by default, on purpose.** Until you map an import, the snippet does nothing.

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_WPAI_TERMS_MAP` | `array()` | Import ID ⇒ `array( column => attribute taxonomy )`. |
| `WCSNIP_WPAI_TERMS_TRANSLATE` | `true` | With WPML, also create translations of a new term in the other active languages. |

- **Import ID**: shown in *All Import → Manage Imports* (the `ID` column, or `id=` in the import's edit URL).
- **Column**: the element name WP All Import shows for your file, in lower case. A column used as `{height[1]}` in the template is `'height'`.
- **Attribute taxonomy**: `pa_` + the attribute's slug from *Products → Attributes*.

Example:

```php
define( 'WCSNIP_WPAI_TERMS_MAP', array(
    10 => array(
        'height'   => 'pa_height',
        'diameter' => 'pa_diameter',
        'volume'   => 'pa_volume',
        'pack_qty' => 'pa_units-per-package',
    ),
) );
```

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_wpai_terms_fields` | `$fields, $import_id` | Column ⇒ taxonomy map for an import, e.g. to build it in code. |

## Notes

- It hooks into `wp_all_import_is_post_to_create` and `wp_all_import_is_post_to_update`, and always returns their original value, so it never skips or forces a record.
- With WPML, new terms are created in the language WPML treats as current during the import, usually the import's language. The translations are created in the other active languages.
- It only protects **attribute taxonomies** that you map. Other numeric terms (e.g. tags) can have the same problem. Add them to the map if you import them.
