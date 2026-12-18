# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.2.0] - 2026-12-18

### Added

- **Release packages** — snippets are grouped by topic into packages (Package selling, Multilingual, Checkout & emails, Catalog & product page, Security & performance), defined in `packages.json`. Every published GitHub release gets one Code Snippets import file and one `.zip` per package, plus `all-snippets`, built by `tools/build_packages.py` and attached by the new *Release packages* workflow. Package import files import every snippet inactive. CI now also checks that every snippet is in exactly one package and that each `.code-snippets.json` file's code matches its `.php` file.
- **Order email language by country** (Multilingual) — on WPML + WooCommerce Multilingual stores, sets the order language (`wpml_language` order meta) to a fallback language (`en` by default) for customers whose billing (or shipping) country isn't in `WCSNIP_ORDER_LANG_KEEP_COUNTRIES`, so their order emails aren't sent in the store's local language. Hooks into both the classic and the block checkout, skips languages that aren't active in WPML, and changes nothing until the country list is filled in. A `wcsnip_order_lang_for_country` filter allows per-country mappings.
- **WCML currency by checkout country** (Multilingual) — in WCML's *Client location* currency mode, the currency follows the country the customer entered at checkout (the submitted form first, then the session's shipping and billing country) instead of the IP alone, so it stops jumping between pages with iCloud Private Relay, VPNs etc. Shipping or billing preference is configurable.
- **Bricks archive filters available options** (Catalog & product page) — the Bricks "Products filter" element on product taxonomy archives offers only the term and stock-status options that at least one product in the current archive has. It respects catalog visibility and the "hide out of stock" setting, and is cached per term and language in a transient that WooCommerce invalidates automatically.
- **Block bots from cart actions** (Security & performance) — bots following `?add-to-cart=`, `?remove_item=` or `?undo_item=` links get an empty 403 before WooCommerce creates a cart session. Facebook and Instagram in-app browsers are always allowed, and the parameters, bot pattern and allow pattern are configurable.
- **Language switcher shortcode** (Multilingual) — `[wcsnip_language_switcher]` prints a minimal unstyled text switcher (current language as text, others linking to the translated page) for WPML or Polylang. Labels, separator, shortcode tag and the hiding of untranslated languages are configurable.
- **Link previews without author** (Security & performance) — removes `author_name` / `author_url` from WordPress oEmbed responses so link previews in Discord, Slack, Teams etc. don't show the WordPress username. The removed fields are configurable per post.
- **Units per package shortcode** (Package selling) — `[wcsnip_package_units]` prints the package size (e.g. `/ 6 pcs`) for product cards in page builder templates, from the same attribute as the package pricing snippets, including SKU-excluded products. Texts are configurable per language, and single units can be hidden in chosen categories.
- **Recommendations only in stock** (Catalog & product page) — related products, upsells and cart cross-sells offer only products that can be bought (in stock or on backorder). The cached related products are filtered again and topped up, and with WPML, upsell/cross-sell IDs are mapped to the current language's published translations. The catalog itself is unchanged.
- **Product taxonomy rows in attributes table** (Catalog & product page) — adds rows for configured custom product taxonomies, with links to their archives, to the product attributes table, first or last, with per-language labels. Does nothing until `WCSNIP_PRODUCT_TAX_ROWS` is set.
- **WP All Import create missing attribute terms** (Catalog & product page) — before WP All Import processes a record, it creates the missing values of the mapped attribute columns (plus WPML translations), so `term_exists()` can't match a numeric value to another term by its ID. Created terms are logged. Does nothing until `WCSNIP_WPAI_TERMS_MAP` is set.
- **CartFlows WPML original flow** (Multilingual) — a CartFlows step's `wcf-flow-id` resolves to the original flow when WPML created a translated flow, so the translated checkout no longer empties the cart ("No product is selected"). Read-only, filterable per flow.
- **Bricks WPML builder page language** (Multilingual) — inside the Bricks builder, the shop page and the posts page are resolved by the URL's language instead of WPML's switched current language, so saving no longer overwrites the translation. Other pages can be added with a filter.
- **Hide usernames from visitors** (Security & performance) — logged-out visitors get a 404 from the REST API users endpoints, and `?author=N` (optionally also author archives) redirects to the home page.

### Changed

- **Unit price to package price** (Package selling) — an optional "Pack of 6 · 87 Kč/pc" line under each package item's name on the cart page (`WCSNIP_PACKAGE_CART_LINE`, translatable via a `locale => format` array), and, with WCML multi-currency, a checkout safeguard (`WCSNIP_PACKAGE_PRICE_GUARD`). It refuses to create an order whose package price is more than 2× off the expected price in the order currency, logs the details, and asks the customer to reload the checkout.

### Fixed

- **Unit price to package price** (Package selling) — the cart page and mini cart now show the package price per line: they printed their lines before WooCommerce recalculated the totals, so a line showed the unit price while the total counted the package price. With WooCommerce Multilingual multi-currency, the cart price is now computed from the database price converted to the current currency on every calculation, instead of the price stored when the item was added. A currency switch mid-visit could otherwise charge the same number in the other currency (e.g. 19.08 EUR as 19.08 CZK).
- **Stock quantity per package display** (Package selling) — stock now stays correct in units outside the checkout too. Saving an order in wp-admin or via the REST API (*Update*, a status change, editing items) used to make WooCommerce compare the item quantity in packages with the stock already taken in units and put stock back by mistake (e.g. 5 units for a 1 × 6-pack line); for products sold by package, that adjustment is now done in units. Refunds with *Restock refunded items* now put units back in stock (packages × units per package) instead of the number of packages.
- **Custom order email notice**, **Custom pickup point checkout note** (Checkout & emails) — their `.code-snippets.json` exports were out of sync with the `.php` files (a leftover `ABSPATH` guard and Windows line endings; a missing `@link` line). Both were regenerated from the PHP; the code itself is unchanged.

## [1.1.0] - 2026-09-23

### Added

- **Custom order email notice** — adds a short custom message to WooCommerce customer order emails, targeted by email ID (the `customer_processing_order` "Processing order" email by default). Understated styling (optional heading + text, thin rule, no coloured box) so it suits any message, not just warnings. Multilingual two ways, no extra snippet: `WCSNIP_EMAIL_NOTICE_STRING_TRANSLATION` registers the message/heading for Polylang or WPML string translation, or the message constant can be a `locale => text` array. Message, heading, target emails and placement are configurable via constants/filters, and the snippet adds nothing to any email until the message is filled in.

## [1.0.0] - 2026-08-18

### Added

- Initial public release of the snippet library.
- **Unit price to package price** — displays and charges WooCommerce prices per package instead of per unit, based on a configurable "units per package" product attribute, with a configurable SKU-based exclusion rule.
- **Stock quantity per package display** — shows stock as a number of packages on the frontend while stock stays stored in units, and converts ordered package quantities back to units on stock reduction.
- **Custom pickup point checkout note** — short note under the selected Local Pickup shipping option at checkout, plus full pickup details in customer order emails.
- Per-snippet `.php` and `.code-snippets.json` (Code Snippets plugin export) versions.
- Per-snippet `README.md` with requirements, installation, and configuration reference, including step-by-step instructions for setting up the "units per package" global product attribute used by the two package-pricing snippets.
- Repository-level `README.md`, `LICENSE` (MIT), `CONTRIBUTING.md`, `CODE_OF_CONDUCT.md`, and `SECURITY.md`.
- `.github/` scaffolding: issue templates (bug report, feature request), pull request template, and a CI workflow that runs `php -l` on every `.php` file and validates every `.code-snippets.json` file.
- `.editorconfig` and `.gitignore` for consistent formatting and a clean working tree.

### Changed

- All snippets were generalized from their original store-specific implementations: hardcoded values (addresses, attribute slugs, SKU rules, text) were replaced with `define()` constants and `apply_filters()` hooks so each snippet can be configured without editing its logic.
- **Custom pickup point checkout note** now ships with all text fields (`WCSNIP_PICKUP_NOTE_SHORT`, `WCSNIP_PICKUP_ADDRESS`, `WCSNIP_PICKUP_PHONE`, `WCSNIP_PICKUP_HOURS`) empty by default instead of placeholder example text. Nothing is printed at checkout or in order emails until at least one field is filled in, and any field left empty is silently skipped rather than shown as a blank line.

[Unreleased]: https://github.com/Braska-botmaker/woocommerce-snippets/compare/v1.2.0...HEAD
[1.2.0]: https://github.com/Braska-botmaker/woocommerce-snippets/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Braska-botmaker/woocommerce-snippets/compare/v1.0.0...v1.1.0
[1.0.0]: https://github.com/Braska-botmaker/woocommerce-snippets/releases/tag/v1.0.0
