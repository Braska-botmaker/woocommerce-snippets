<div align="left">

# WooCommerce Snippets

**A curated library of small, focused WordPress & WooCommerce snippets** — hooks, filters and functions, each self-contained, configurable, and ready to drop into any site.

[![Release](https://img.shields.io/github/v/release/Braska-botmaker/woocommerce-snippets?label=release&color=2f81f7)](https://github.com/Braska-botmaker/woocommerce-snippets/releases/latest)
[![CI](https://img.shields.io/github/actions/workflow/status/Braska-botmaker/woocommerce-snippets/lint.yml?branch=main&label=CI)](https://github.com/Braska-botmaker/woocommerce-snippets/actions/workflows/lint.yml)
[![License](https://img.shields.io/badge/License-MIT-2f81f7)](LICENSE)
[![Issues](https://img.shields.io/github/issues/Braska-botmaker/woocommerce-snippets?label=issues&color=3fb950)](https://github.com/Braska-botmaker/woocommerce-snippets/issues)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)

</div>

---

Every snippet here started life on a real, live WordPress/WooCommerce store, then got generalized: store-specific values (addresses, attribute slugs, SKU rules, text) were pulled out into constants and filters so the same file works on any site, not just the one it was written for.

## Table of Contents

- [Snippets](#snippets)
- [What's in each folder](#whats-in-each-folder)
- [Installation](#installation)
- [Releases and packages](#releases-and-packages)
- [Conventions](#conventions-used-across-snippets)
- [Requirements](#requirements)
- [Contributing](#contributing)
- [Security](#security)
- [Changelog](#changelog)
- [License](#license)
- [Author](#author)

## Snippets

Snippets are grouped into **packages** by topic. Each package can be downloaded from the [latest release](https://github.com/Braska-botmaker/woocommerce-snippets/releases/latest) as one Code Snippets import file, or you can take any single snippet from its folder — see [Installation](#installation).

### Package selling

Sell products by the package while stock and prices stay in units: package prices, stock in packages, and the package size on product cards.

Package: `package-selling`

| Snippet | Description |
| --- | --- |
| [Unit price to package price](Unit%20price%20to%20package%20price/) | Displays and charges prices per package instead of per unit, based on a "units per package" product attribute. |
| [Stock quantity per package display](Stock%20quantity%20per%20package%20display/) | Shows stock as a number of packages on the frontend while keeping stock stored in units in the database. |
| [Units per package shortcode](Units%20per%20package%20shortcode/) | `[wcsnip_package_units]` prints the package size (e.g. `/ 6 pcs`) next to the price on product cards, for page builder templates. |

### Multilingual (WPML / WCML)

Fixes and helpers for multilingual and multi-currency stores: order email language, currency by checkout country, a language switcher, and WPML fixes for CartFlows and Bricks.

Package: `multilingual`

| Snippet | Description |
| --- | --- |
| [Order email language by country](Order%20email%20language%20by%20country/) | WPML + WooCommerce Multilingual: sends order emails in a fallback language (English by default) to customers outside the countries you list. |
| [WCML currency by checkout country](WCML%20currency%20by%20checkout%20country/) | WooCommerce Multilingual: picks the currency from the country entered at checkout instead of the IP address alone, so it doesn't jump between pages. |
| [Language switcher shortcode](Language%20switcher%20shortcode/) | `[wcsnip_language_switcher]` prints a minimal text switcher (e.g. `CZ \| EN`) for WPML or Polylang, styled by your theme or page builder. |
| [CartFlows WPML original flow](CartFlows%20WPML%20original%20flow/) | CartFlows steps always belong to the original flow, so a WPML-translated checkout doesn't empty the cart. |
| [Bricks WPML builder page language](Bricks%20WPML%20builder%20page%20language/) | Stops the Bricks builder from saving the shop page or the posts page into the wrong WPML language. |

### Checkout & emails

Extra information at checkout and in customer order emails.

Package: `checkout-and-emails`

| Snippet | Description |
| --- | --- |
| [Custom pickup point checkout note](Custom%20pickup%20point%20checkout%20note/) | Adds a short note under the selected Local Pickup shipping option at checkout, and full pickup details in order emails. |
| [Custom order email notice](Custom%20order%20email%20notice/) | Adds a short custom message (e.g. a temporary dispatch-delay announcement) to WooCommerce customer order emails — the "Processing order" email by default, with optional per-language text. |

### Catalog & product page

Cleaner shop archives and product pages: filters without dead ends, recommendations that can be bought, custom taxonomies in the attributes table, and clean attribute imports.

Package: `catalog-and-product-page`

| Snippet | Description |
| --- | --- |
| [Bricks archive filters available options](Bricks%20archive%20filters%20available%20options/) | Bricks "Products filter" on product archives offers only the options that at least one product in the current archive has. |
| [Recommendations only in stock](Recommendations%20only%20in%20stock/) | Related products, upsells and cart cross-sells offer only products that can be bought, without hiding sold-out products from the catalog. |
| [Product taxonomy rows in attributes table](Product%20taxonomy%20rows%20in%20attributes%20table/) | Adds rows for custom product taxonomies (brand, collection, …) with links to their archives to the product page's attributes table. |
| [WP All Import create missing attribute terms](WP%20All%20Import%20create%20missing%20attribute%20terms/) | Creates missing attribute values before WP All Import assigns them, so a number like `223` can't be matched to another term by its ID. |

### Security & performance

Keep bots out of the cart and usernames out of public view.

Package: `security-and-performance`

| Snippet | Description |
| --- | --- |
| [Block bots from cart actions](Block%20bots%20from%20cart%20actions/) | Bots and crawlers following `?add-to-cart=` / `?remove_item=` / `?undo_item=` links get a 403 before WooCommerce touches the cart. |
| [Hide usernames from visitors](Hide%20usernames%20from%20visitors/) | Logged-out visitors can't list usernames via the REST API or `?author=N` URLs. |
| [Link previews without author](Link%20previews%20without%20author/) | Removes the author from WordPress oEmbed responses, so Discord, Slack and Teams link previews don't show the WordPress username. |

Not every snippet here touches WooCommerce — some are plain WordPress (e.g. *Link previews without author*, *Language switcher shortcode*), and some need a specific plugin such as WPML / WooCommerce Multilingual, Polylang, Bricks Builder, CartFlows or WP All Import. Each one lists its own requirements in its folder's `README.md`.

## What's in each folder

Every snippet is one self-contained folder:

```text
Snippet Name/
├── snippet-name.php                  # plain PHP version
├── snippet-name.code-snippets.json   # Code Snippets plugin export
└── README.md                         # what it does, requirements, configuration
```

- **`*.php`** — ready to paste into `functions.php` or a site-specific plugin.
- **`*.code-snippets.json`** — the same snippet in [Code Snippets](https://wordpress.org/plugins/code-snippets/) plugin export format, for one-click import via **Snippets → Import** in wp-admin.
- **`README.md`** — description, requirements, installation, and every configuration option (constants/filters) it exposes.

## Installation

Pick whichever fits your workflow:

1. **A whole package (Code Snippets plugin)** — download `<package>.code-snippets.json` from the [latest release](https://github.com/Braska-botmaker/woocommerce-snippets/releases/latest) (or `all-snippets.code-snippets.json` for everything), then in wp-admin go to **Snippets → Import** and upload it. Every snippet in a package file is imported **inactive** — read each one's README, configure it, and activate only the ones you need.
2. **A single snippet (Code Snippets plugin)** — upload the snippet's own `.code-snippets.json` file from its folder the same way. Review the imported snippet and activate it.
3. **Plain PHP** — copy the contents of the `.php` file into your child theme's `functions.php`, or into a small site-specific plugin. Most portable option, no extra plugin needed. The release also has a `<package>.zip` with all the package's folders.

Then open the snippet's own README for its configuration — store-specific values (attribute slugs, text, addresses, etc.) are exposed as constants and filters at the top of the file, so you shouldn't need to touch the hook logic itself.

## Releases and packages

The library has one version number for the whole repository ([Semantic Versioning](https://semver.org/), see [`CHANGELOG.md`](CHANGELOG.md)); each changelog entry says which package it belongs to. Every GitHub release carries the packages as downloads, built automatically from the snippet folders:

| File | Contents |
| --- | --- |
| `<package>.code-snippets.json` | All snippets of the package in one Code Snippets import file (imported inactive). |
| `<package>.zip` | The package's snippet folders (PHP, JSON, README) plus `LICENSE`. |
| `all-snippets.*` | The same for every snippet in the library. |

Which snippet belongs to which package is defined in [`packages.json`](packages.json). The files are built by [`tools/build_packages.py`](tools/build_packages.py) — run `python3 tools/build_packages.py` to build them into `dist/` locally — and attached to each published release by the [Release packages](.github/workflows/release.yml) workflow.

## Conventions used across snippets

- **Prefix** — functions, filters and constants use the `wcsnip_` / `WCSNIP_` prefix to avoid collisions with your theme or other plugins.
- **Configuration over editing** — store-specific values are exposed as `define()` constants and/or `apply_filters()` hooks near the top of each file, so you override them rather than editing the snippet's logic.
- **Safe to combine** — snippets that share helper functions or constants (e.g. the three "package" snippets) guard their declarations with `function_exists()` / `defined()`, so each one also works completely standalone.
- **No hard dependencies between snippets** — every snippet can be installed on its own.
- **No fake content on activation** — a snippet that needs store-specific text (an address, a note, etc.) ships with those fields empty and silently does nothing until you fill them in, instead of printing example/placeholder content on a live site.

## Requirements

- WordPress
- PHP 7.4+
- Some snippets additionally require [WooCommerce](https://woocommerce.com/), and a few need a specific plugin (WPML / WooCommerce Multilingual, Polylang, Bricks Builder, CartFlows, WP All Import) — check the individual snippet's `README.md`.

## Contributing

Bug reports, improvements and new snippets are welcome — see [`CONTRIBUTING.md`](CONTRIBUTING.md) for the ground rules snippets in this repo follow, and [`CODE_OF_CONDUCT.md`](CODE_OF_CONDUCT.md) for community expectations.

## Security

Please don't file public issues for security concerns — see [`SECURITY.md`](SECURITY.md) for how to report them privately.

## Changelog

See [`CHANGELOG.md`](CHANGELOG.md) for release history.

## License

Released under the [MIT License](LICENSE) — use, modify, and reuse freely, including in commercial projects.

## Author

<div align="center">

Maintained by **Matěj Horák** ([Horabrand](https://www.horakbrand.cz)) · [@Braska-botmaker](https://github.com/Braska-botmaker)

</div>
