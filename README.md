# Like Photos – Client Proofing Galleries

A free WordPress plugin that connects a photographer's site to
[like.photos](https://like.photos/), a hosted photo selection service.

- Photos stay on like.photos. Nothing is uploaded to the WordPress host.
- The plugin has no paid or locked features. Limits come from the like.photos plan.
- Slug and text domain: `like-photos`. Prefix: `lkph_`. PHP 7.4+, WordPress 6.0+.

## What it does

1. **Connect.** Settings screen with "Get your key", a key field and "Verify".
2. **Galleries in the admin.** Cover, photos, selection progress, results per client
   with "Copy file names".
3. **Galleries on the site.** `[like_photos_galleries]` and
   `[like_photos_gallery id="…"]`, plus two blocks with the same output.
   The photographer ticks which galleries appear in the list. Nothing is shown
   until it is ticked.

| Connect | Galleries | Results |
| --- | --- | --- |
| ![Settings before connecting](docs/screenshots/1-settings-connect.jpg) | ![Galleries list](docs/screenshots/3-galleries.jpg) | ![Results of a gallery](docs/screenshots/4-results.jpg) |

| Connected | On the site | In the editor |
| --- | --- | --- |
| ![Settings when connected](docs/screenshots/2-settings-connected.jpg) | ![Galleries on a page](docs/screenshots/5-front-galleries.jpg) | ![Block in the editor](docs/screenshots/6-editor-block.jpg) |

The screenshots use made-up galleries and placeholder covers.

## Install a build

```bash
npm ci
```

```bash
npm run zip
```

This writes `dist/like-photos.zip`. Upload it in WordPress under Plugins, Add New,
Upload Plugin. The repository itself also works as a plugin folder, because the
compiled block script in `build/` is committed.

## Work on it

| Task | Command |
| --- | --- |
| Build the block editor script | `npm run build` |
| Check JavaScript style | `npm run lint:js` |
| Check PHP syntax | `npm run lint:php` |
| Coding standards and PHP 7.4 compatibility | `composer install`, then `composer lint` |
| Refresh translations (needs WP-CLI) | `bash bin/make-i18n.sh` |
| Build the zip | `npm run zip` |

## Documents

- [docs/API.md](docs/API.md): the like.photos API the plugin uses. Source of truth.
- [docs/PLAN.md](docs/PLAN.md): layout, decisions, order of work.
- [docs/TESTING.md](docs/TESTING.md): manual test checklist and what was already checked.
- [readme.txt](readme.txt): the wordpress.org readme, with the external service disclosure.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).
