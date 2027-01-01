# Manual test checklist

Use a real WordPress site (a staging copy is best) and a real like.photos account.
Tick each line. Anything that does not behave as written is a bug.

You need: an administrator login, one more user with the Editor role, and a like.photos
account with at least two galleries: one with a finished client and one without a
public link, if you can arrange that.

## 0. Install

- [ ] Upload `dist/like-photos.zip` under Plugins, Add New, Upload Plugin. It installs
      without warnings.
- [ ] Activate. No errors, no white screen.
- [ ] The Plugins screen shows a blue notice with a "Connect" link.
- [ ] The plugin row has a "Settings" link.
- [ ] A "Like Photos" item appears in the admin menu, right under "Media", with
      "Galleries" and "Settings" inside.

## 1. Connect (Part 1)

- [ ] Like Photos, Galleries shows "Connect your like.photos account first" and a
      "Connect" button that leads to Settings.
- [ ] Settings shows two steps: "Get your key" and a field with a "Verify" button.
- [ ] "Get your key" opens `https://like.photos/wordpress-connect?utm_source=wordpress`
      in a new tab.
- [ ] Type `hello` and press "Verify": a red message says it does not look like a key.
      Nothing is saved.
- [ ] Type `lkp_wrong_wrong_wrong_wrong` and press "Verify": a red message says
      like.photos did not accept this key. Nothing is saved.
- [ ] Paste the real key with a space before and after it. Press "Verify". The button
      changes to "Verifying…", then the screen shows "Connected to like.photos".
- [ ] Email, plan, photos and galleries usage match what like.photos shows.
- [ ] If your plan has no gallery limit, the Galleries line says "no limit".
- [ ] The key is shown as `lkp_••••••••` plus its last four characters, never in full.
- [ ] Open the page source (Ctrl+U) and search for your key: not found.
- [ ] Reload the page several times: it stays fast (the answer is cached).
- [ ] "Refresh" shows "Updated just now."
- [ ] No "Pro: $49 for the first year" notice is visible (the offer is off by default).
- [ ] "Disconnect" asks for confirmation. "Cancel" keeps the connection.
- [ ] "Disconnect", then "OK": the connect steps are back and a green notice confirms.
- [ ] Connect again for the next sections.

### Launch offer (only when you are ready to check it)

- [ ] Add `define( 'LKPH_SHOW_OFFER', true );` to `wp-config.php`. With a FREE account
      the Settings screen shows "Pro: $49 for the first year, then $79/year" with a link
      to `https://like.photos/Subscription?utm_source=wordpress`.
- [ ] With a PRO or STUDIO account the notice is not shown.
- [ ] Remove the line from `wp-config.php` again.

## 2. Galleries in the admin (Part 2)

- [ ] Like Photos, Galleries lists your active galleries, newest first.
- [ ] Every row has a cover (or a grey placeholder), the name, an "On your site"
      checkbox, the number of photos, "Clients finished: X of Y",
      "Selected photos: N", created and expiry dates.
- [ ] Numbers match like.photos.
- [ ] A gallery without a public link says so, and has only the "Results" action.
- [ ] "Open gallery" opens the gallery on like.photos in a new tab.
- [ ] "Copy link" and "Copy shortcode" put the right text on the clipboard. The button
      briefly says "Copied".
- [ ] "Refresh" shows "Updated just now." Create a gallery on like.photos, press
      "Refresh": it appears.
- [ ] More than 50 galleries (if you have them): all of them are listed.
- [ ] Narrow the browser window to phone width: the table is still usable.

## 2a. Which galleries are on the site

- [ ] Right after connecting, no gallery is ticked and the screen says
      "On your site now: 0 of N."
- [ ] A page with `[like_photos_galleries]`, viewed logged out, shows "There are no
      galleries to show right now." Logged in as administrator it also shows a note
      with a link to the Galleries screen.
- [ ] Tick two galleries. A yellow "You have changes that are not saved yet." appears.
      Press "Save changes": a green notice, and the counter says 2.
- [ ] The page now shows exactly those two galleries, logged out.
- [ ] Untick one, save: it is gone from the page.
- [ ] "Tick all", save: every gallery with a public link is on the page.
      "Untick all", save: the page is empty again.
- [ ] A gallery without a public link can be ticked, but does not appear until it
      gets a link.
- [ ] Leave "Show new galleries on my site automatically" off. Create a gallery on
      like.photos, press "Refresh": the new gallery is listed here, unticked, and is
      not on the site.
- [ ] Tick "Show new galleries on my site automatically", save. Create another
      gallery, "Refresh": it is ticked and on the site without further action.
- [ ] A page with a single gallery (`[like_photos_gallery id="…"]` or the "Single
      Gallery" block) shows that gallery even when it is not ticked.
- [ ] "Disconnect", then connect the same account again: the ticks are still there.
- [ ] Connect a different like.photos account: nothing is ticked.

## 3. Results

- [ ] Click a gallery name. The results screen shows its name, the photo count and one
      card per client.
- [ ] A client who finished: "Finished selecting", date and time, the message (if any),
      a box with file names and a "Copy file names" button.
- [ ] A client who has not finished: "Still selecting" and a note that file names
      appear later.
- [ ] "Copy file names" copies exactly what the box shows.
- [ ] Switch the format to spaces, then to one per line. Tick "without the file
      extension". The box changes each time and "Copy file names" copies the new text.
- [ ] Reload the page: the chosen format is remembered.
- [ ] Paste the list into the search box of your photo software (Lightroom, Capture One
      or what you use). It finds the selected photos.
- [ ] File names with spaces, brackets or non-Latin letters are copied unchanged.
- [ ] "Refresh" on this screen updates this gallery and stays on it.
- [ ] "All galleries" goes back to the list.

## 4. Galleries on the site: shortcodes

- [ ] Tick a few galleries on the Galleries screen first (section 2a).
- [ ] Create a page with `[like_photos_galleries]`. View it logged out (a private
      window): a grid of cards with cover and name, only for the ticked galleries.
- [ ] Galleries without a public link are not in the grid.
- [ ] A card opens the gallery on like.photos in a new tab.
- [ ] Fonts and colors of the cards match the rest of the page.
- [ ] On a phone the grid has two cards in a row and nothing sticks out to the side.
- [ ] Page source: your key is not there.
- [ ] On the Galleries screen use "Copy shortcode" and paste it into a page. Logged
      out, that page shows one card.
- [ ] A page without galleries does not load `frontend.css` from the plugin.
- [ ] Repeat the grid check with your own theme, and with one more theme if you can.

## 5. Galleries on the site: blocks

- [ ] In the block editor, search the inserter for "Like". Two blocks appear:
      "Like Photos: Client Galleries" and "Like Photos: Single Gallery".
- [ ] "Client Galleries" shows the real cards of the ticked galleries inside the
      editor. Clicking a card there does not leave the editor. With nothing ticked it
      shows a note that says where to tick.
- [ ] Try the "Wide width" alignment. Save. The page looks the same on the site.
- [ ] "Single Gallery" first asks to choose a gallery. The list has your gallery names.
      A gallery without a public link is greyed out.
- [ ] Choose a gallery: the card appears. The sidebar lets you change the gallery.
- [ ] Save and view the page: the chosen gallery is shown.
- [ ] Log in as the Editor user: both blocks work, the gallery list loads.

## 6. When something goes wrong

- [ ] Logged out, open a page with a single gallery whose ID does not exist, for
      example `[like_photos_gallery id="nope"]`: nothing is shown, and no error.
- [ ] Logged in as administrator, the same page shows a dashed note that explains the
      reason and says that only you can see it.
- [ ] On like.photos delete or replace the key. Within a few minutes (or after
      "Refresh") the Galleries screen says the key is no longer accepted, the Dashboard
      shows a red notice, and pages on the site show "There are no galleries to show
      right now." Never an error message.
- [ ] Settings explains that the saved key stopped working and offers the key field.
      Paste a valid key, "Verify": everything works again.
- [ ] Block `like.photos` for your server for a minute (for example with a firewall
      rule, or ask your host). Pages on the site still show the galleries from the
      saved copy. The Galleries screen shows a yellow message in plain language and
      says how old the saved copy is.
- [ ] Open `/wp-admin/admin.php?page=lkph-galleries&gallery=does-not-exist`: "This
      gallery was not found on like.photos."

## 7. Who can see what

- [ ] Logged in as the Editor user: there is no "Like Photos" menu.
- [ ] As Editor, open `/wp-admin/admin.php?page=lkph-galleries` directly: WordPress
      refuses.
- [ ] As Editor, view a page with galleries: notes (if any) have no link to the
      settings.
- [ ] Logged out, open `/wp-json/lkph/v1/galleries`: the answer is an error, not a list.

## 8. Ukrainian

- [ ] Settings, General, Site Language: Українська.
- [ ] The plugin screens are in Ukrainian: "Галереї", "Налаштування", "Відбір",
      "Обрані фото", "Копіювати назви файлів".
- [ ] In the block editor the blocks are called "Like Photos: галереї клієнтів" and
      "Like Photos: одна галерея", and the picker says "Виберіть галерею".
- [ ] Switch the language back.

## 9. Delete the plugin

- [ ] Plugins, Deactivate, Delete.
- [ ] In the database (phpMyAdmin, or `wp option list --search="*lkph*"`) no option
      with `lkph` in its name is left, including `lkph_site_galleries`.
- [ ] Your galleries on like.photos are untouched.

## Before sending the plugin to wordpress.org

- [ ] Put your real wordpress.org user name into `Contributors:` in `readme.txt`. It
      currently says `likephotos`, which is a placeholder.
- [ ] In the submission form ask for the slug `like-photos`. The text domain in the
      code is `like-photos` and the two must match.
- [ ] Decide the version. The code says 0.1.0 (`like-photos.php` twice, `readme.txt`
      "Stable tag", `package.json`).
- [ ] Check "Tested up to" in `readme.txt` against the current WordPress version.
- [ ] Run `npm run zip` and the Plugin Check plugin on the result.
- [ ] Prepare screenshots, an icon and a banner for the plugin page (they go into the
      `assets` folder of the wordpress.org SVN repository, not into the zip).

---

## What was checked automatically while building (2027-01-01)

This is what ran in the build session. It is not a replacement for the list above.

**Ran and passed**

- PHP syntax check of every file on PHP 8.3.6 and on PHP 7.4.29.
- WordPress coding standards and a PHP 7.4+ compatibility scan (`composer lint`):
  no errors, no warnings.
- JavaScript style check (`npm run lint:js`): clean.
- `npm run build` and `npm run zip`: `dist/like-photos.zip`, 28 files.
- The official Plugin Check plugin 2.2.0, all checks including the runtime ones, on
  the plugin installed from the zip: no errors, no warnings.
- A local WordPress 7.2 on PHP 8.3 with SQLite, with the plugin installed from the
  zip and the like.photos API replaced by a stand-in that follows `docs/API.md`.
  A real browser (Chromium) went through: connect, wrong and rejected keys, account
  card, refresh, disconnect, the galleries list with 53 galleries over two API pages,
  the "On your site" ticks (nothing shown by default, ticking, "Tick all", the
  automatic option, a gallery without a link, forged and cut-short forms, another
  account),
  results, copy buttons and formats, both shortcodes, both blocks in the editor,
  three themes (Ipsum, Twenty Twenty-Five, Twenty Twenty-One), phone width, every
  error from the API table (401, 404, 400, 429 with Retry-After, 503, a timeout, a
  reply that is not JSON), hostile gallery names and file names, permissions for
  Editor and Subscriber, forged form submissions, the launch offer on and off,
  Ukrainian, and uninstall.
- One call to the real API from WordPress with a made-up key: like.photos answered
  401 `INVALID_KEY` and the plugin showed the plain-language message.
- Every WordPress function the plugin calls exists in the WordPress 6.0 source, and
  the block editor packages it needs are present in 6.0.

**Not checked**

- A real key, a real account and real data. Happy-path answers came from the
  stand-in, written from `docs/API.md`.
- WordPress 6.0 to 7.1 at run time. Only 7.2 was run. The 6.0 claim rests on the
  static check above.
- PHP 7.4 at run time. Only the syntax check and the compatibility scan ran on 7.4.
- MySQL or MariaDB. The test site used SQLite.
- A real hosting setup: page cache plugins, persistent object cache, a firewall in
  front of outgoing requests, multisite.
- Real cover images (the test used local placeholders), so whether `cover_url` links
  stay valid for as long as the saved copy (up to twelve hours).
- Other themes and page builders.
- Screen readers. The markup has the labels, nobody listened to it.
