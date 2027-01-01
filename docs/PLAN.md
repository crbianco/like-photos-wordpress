# Plan

Plugin: **Like Photos – Client Proofing Galleries**. Slug and text domain: `like-photos`.
Prefix: `lkph_`. PHP 7.4+, WordPress 6.0+. The API contract lives in [API.md](API.md).

This session covers Parts 1 and 2 only.

## Layout

```
like-photos.php          Plugin header, constants, includes
uninstall.php            Removes options and transients
readme.txt               wordpress.org readme, with the external service disclosure
includes/
  api.php                One function that talks to like.photos (wp_remote_post)
  data.php               Cached account, galleries and results, error messages
  visibility.php         Which galleries appear in the list on the site
  admin.php              Menu, assets, form handlers, notices
  admin-settings.php     Settings screen (connect, account, how to use)
  admin-galleries.php    Galleries list and the results view
  frontend.php           Shortcodes and the shared card markup
  blocks.php             Two blocks and a small REST route for the gallery picker
assets/                  Plain CSS and vanilla JS (no build step)
src/                     Block editor source (built with @wordpress/scripts)
build/                   Compiled block script (committed, so a clone is installable)
languages/               .pot, Ukrainian .po/.mo and the block editor .json
bin/build-zip.sh         Builds dist/like-photos.zip
docs/                    API.md, PLAN.md, TESTING.md
```

## Part 1. Connect

1. Settings screen with two steps: "Get your key" (opens like.photos in a new tab) and
   a field to paste the key with a "Verify" button.
2. "Verify" posts to `admin-post.php` (nonce + `manage_options`), calls `account`, and
   saves the key only if like.photos accepts it.
3. Connected state: email, plan, photos and galleries usage, masked key, "Refresh" and
   "Disconnect".
4. Key is stored in `lkph_api_key` with autoload off. It is never printed in full and
   never passed to JavaScript.
5. Launch offer notice for FREE accounts behind `LKPH_SHOW_OFFER` (false by default).

## Part 2. Galleries

1. Data layer: every call goes through PHP, results are cached in transients for five
   minutes. If a refresh fails, the last good copy is served for up to twelve hours and
   the API is left alone for a minute (or for `Retry-After`).
2. Admin list: cover, name, photos, selection progress, open link, results link,
   "Refresh".
3. Results view: one card per client with status, message, file names and a
   "Copy file names" button.
4. Shortcodes `[like_photos_galleries]` and `[like_photos_gallery id="…"]`.
   The list shows only the galleries that are ticked in the "On your site" column
   of the admin list. Nothing is ticked at first.
5. Blocks `like-photos/galleries` and `like-photos/gallery`, rendered by the same PHP.
6. Front end: grid of cards that inherits theme fonts and colors. Errors never reach
   visitors, they see an empty state.

## Order of work

1. Docs (API.md, PLAN.md).
2. Plugin skeleton, API client, data layer.
3. Settings screen (Part 1).
4. Galleries list and results view.
5. Shortcodes and front-end CSS.
6. Blocks.
7. Translations (.pot, Ukrainian).
8. readme.txt, uninstall, TESTING.md, build script, zip.
9. Checks: PHP lint, coding standards, whatever can be run without a hosted site.
10. Pull request.

## Decisions

- **One top-level menu "Like Photos"** with "Galleries" and "Settings". Photographers
  look for the plugin by name, not under "Settings".
- **Plain forms, no AJAX** for connect, disconnect and refresh. Fewer moving parts and
  nothing about the key ever reaches JavaScript.
- **Block editor script is written without JSX.** A JSX build depends on
  `react-jsx-runtime`, which WordPress only ships since 6.6. The plugin supports 6.0.
- **`build/` is committed** so a checkout of the repository works as a plugin.
- **Galleries are off the site until ticked.** The API has no "show on site" field,
  so the choice is stored in WordPress (`lkph_site_galleries`, autoload off). The
  default is hidden, because the other default would publish every new client shoot
  without anyone deciding it. One checkbox switches to "show new galleries
  automatically" for photographers whose work is all public. The choice controls the
  list only: a gallery placed on a page by itself is always shown. Choices belong to
  one like.photos account and start from scratch when another account is connected.
- **Invalid key is remembered.** After a 401 the plugin stops calling the API until a
  key is verified again, and the front end shows the empty state.
