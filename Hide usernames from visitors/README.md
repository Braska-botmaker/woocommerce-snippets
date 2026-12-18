# Hide Usernames from Visitors

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)](README.md#requirements)
[![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)](README.md#requirements)

Stops WordPress from giving usernames to anyone who isn't logged in. A username is half of a login, so leaking it makes password guessing (brute force, credential stuffing) easier.

## Why

Out of the box, WordPress gives away usernames in two places:

- **REST API**: `https://example.com/wp-json/wp/v2/users` lists every user who has published content, with their `slug`, which is usually the login name.
- **`?author=N`**: `https://example.com/?author=1` redirects to `/author/<username>/`. Bots go through `?author=1`, `?author=2`, … to collect the names.

## What it does

1. **REST API**: for logged-out visitors, the `/wp/v2/users` routes don't exist (404). wp-admin, the block editor and anything else that is logged in keep working, because those requests are authenticated.
2. **`?author=N`**: logged-out visitors are redirected (301) to the home page.
3. **Optional, author archives**: `/author/<username>/` can be redirected too.

## Requirements

- WordPress (no WooCommerce needed)

## Installation

**Option A: plain PHP**
Copy [`hide-usernames-from-visitors.php`](hide-usernames-from-visitors.php) into your child theme's `functions.php`, or into a small site-specific plugin.

**Option B: Code Snippets plugin**
In WordPress admin, go to **Snippets → Import** and upload [`hide-usernames-from-visitors.code-snippets.json`](hide-usernames-from-visitors.code-snippets.json). Keep the scope *Run everywhere*, because REST API requests are not "front end".

To undo, deactivate the snippet.

## Configuration

| Constant | Default | Purpose |
|---|---|---|
| `WCSNIP_HIDE_USERS_REST` | `true` | Remove the REST API users routes for logged-out visitors. |
| `WCSNIP_HIDE_USERS_AUTHOR_QUERY` | `true` | Redirect `?author=N` for logged-out visitors. |
| `WCSNIP_HIDE_USERS_AUTHOR_ARCHIVES` | `false` | Also redirect author archives (`/author/<username>/`). Leave it off if your blog links to author pages. |

| Filter | Arguments | Purpose |
|---|---|---|
| `wcsnip_hide_users_redirect_url` | `$url` | Where to send the visitor instead (default: the home page). |

## Notes

- **Other places still show usernames**: oEmbed link previews (`author_name`, covered by the [Link previews without author](../Link%20previews%20without%20author/) snippet), the author name in your theme's post meta, comment author links, and some SEO plugins' author sitemaps and schema. If your display name equals the login name, change *Users → Profile → Display name publicly as* to something else.
- This is a hardening step, not a replacement for strong passwords, two-factor login and login rate limiting.
- Headless or mobile apps that read `/wp/v2/users` without logging in stop getting it.
