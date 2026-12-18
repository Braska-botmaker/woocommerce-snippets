# Link Previews Without Author

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)

Removes the author from WordPress **oEmbed** responses, so link previews in **Discord, Slack, Microsoft Teams** and similar apps stop showing the WordPress username of whoever published the page.

## Why

WordPress advertises an oEmbed endpoint on every post and page (`<link rel="alternate" type="application/json+oembed" …>`). Its response includes `author_name` and `author_url`, the author's display name (often just their login name) and their author-archive URL. Discord prints that name above the preview title. That looks odd on a shop page and gives away a username.

## What it does

Hooks into `oembed_response_data` and removes `author_name` and `author_url` from the response. Everything else (title, thumbnail, site name, the embed HTML) stays.

## Requirements

- WordPress (no WooCommerce needed)

## Installation

**Option A: plain PHP**
Copy [`link-previews-without-author.php`](link-previews-without-author.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`link-previews-without-author.code-snippets.json`](link-previews-without-author.code-snippets.json). Keep the scope *Run everywhere*, because the oEmbed endpoint is a REST API request.

## Configuration

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_OEMBED_HIDDEN_FIELDS` | `'author_name, author_url'` | Comma-separated oEmbed response fields to remove. |

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_oembed_hidden_fields` | `$fields (array), $post` | Fields to remove for this post. Return `array()` to keep the author for some posts. |

Example: keep the author on blog posts, hide it everywhere else:

```php
add_filter( 'wcsnip_oembed_hidden_fields', function ( $fields, $post ) {
    return ( $post && 'post' === $post->post_type ) ? array() : $fields;
}, 10, 2 );
```

## Notes

- **Previews are cached.** Discord, Slack etc. keep a fetched preview for a while. To see the change, test a URL that hasn't been shared yet, e.g. add `?v=2`.
- SEO plugins (Yoast, Rank Math, …) can add their own author tags (`article:author`, Twitter `label1`/`data1` "Written by"). Slack in particular shows those. Turn them off in the SEO plugin's settings if they show up.
- It doesn't hide author archives or the REST `users` endpoint. It only changes what goes into oEmbed link previews.
