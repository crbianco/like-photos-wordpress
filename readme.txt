=== Like Photos – Client Proofing Galleries ===
Contributors: likephotos
Tags: photography, proofing, client gallery, photo selection, photographer
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show your like.photos client galleries on your own site and see which photos each client picked. Photos stay on like.photos.

== Description ==

Like Photos connects your WordPress site to [like.photos](https://like.photos/), a hosted service where clients pick the photos they want from a shoot.

You upload a shoot to like.photos and send the client a link. The client marks the photos. This plugin puts your galleries on your own domain and shows you the results in the WordPress admin.

= What you can do =

* Connect your account in about a minute: get a personal key on like.photos, paste it, press "Verify".
* See all active galleries in the admin with the cover, the number of photos, how many clients have finished and how many photos are selected.
* Open the results of a gallery and copy the file names each client picked. Paste the list into the search box of your photo software to find the photos.
* Add a client galleries page to your site with the "Like Photos: Client Galleries" block or the `[like_photos_galleries]` shortcode.
* Choose which galleries appear on that page. Nothing is shown until you tick it, so a private shoot never ends up on your site by accident.
* Show one gallery as a card with the "Like Photos: Single Gallery" block or the `[like_photos_gallery id="..."]` shortcode.

= Good to know =

* Photos are stored on like.photos. Nothing is uploaded to your WordPress hosting.
* The plugin is free and has no paid or locked features of its own. Limits on photos and galleries come from your like.photos plan.
* Gallery cards use the fonts and colors of your theme.
* Your key stays on your server. It is never sent to the browser.
* Galleries are created and filled with photos on like.photos, not in WordPress.

You need a like.photos account. There is a free plan.

== External services ==

This plugin cannot work without like.photos, a hosted photo selection service run by the authors of the plugin. Your galleries and photos live there. The plugin reads them and shows them on your site.

= What is sent, and when =

**From your web server to `https://like.photos/functions/wpApi`:**

* your personal like.photos key,
* the name of the request ("account", "galleries" or "results"),
* for results, the ID of the gallery,
* the plugin version (in the User-Agent header).

Your server's IP address is visible to like.photos, as with any web request.

These requests happen when:

* you press "Verify" on the settings screen,
* you open the plugin's screens in the admin or press "Refresh",
* you add or edit a Like Photos block in the editor,
* somebody opens a page that has a Like Photos block or shortcode and the saved copy is older than five minutes.

The plugin does not send any data about your visitors in these requests.

**From a visitor's browser to like.photos:**

* Gallery cover images are loaded from like.photos and its file storage. Like any image on the web, this shows the visitor's IP address and browser details to that server. Covers are only loaded on pages where you placed a Like Photos block or shortcode.
* When a visitor clicks a gallery card, the gallery opens on like.photos in a new tab.

**From your own browser:**

* The "Get your key" button opens `https://like.photos/wordpress-connect?utm_source=wordpress` in a new tab. The `utm_source` part tells like.photos that you came from the WordPress plugin.

The plugin has no tracking and no analytics, and it loads no scripts or fonts from other servers.

= Terms and privacy =

* Terms of use: [https://like.photos/Terms](https://like.photos/Terms)
* Privacy policy: [https://like.photos/Privacy](https://like.photos/Privacy)

== Installation ==

1. In your WordPress admin open Plugins, Add New, and search for "Like Photos". Press "Install Now", then "Activate". You can also upload the zip file there.
2. Open Like Photos, Settings.
3. Press "Get your key". like.photos opens in a new tab. Sign in or create an account and copy your key.
4. Paste the key into the field and press "Verify".
5. Open Like Photos, Galleries to see your galleries.
6. Tick the galleries you want on your site in the "On your site" column and press "Save changes".
7. Add the "Like Photos: Client Galleries" block to a page, or paste the `[like_photos_galleries]` shortcode.

== Frequently Asked Questions ==

= Do I need a like.photos account? =

Yes. The plugin shows galleries that you create on like.photos. There is a free plan.

= Where are my photos stored? =

On like.photos. The plugin never copies photos to your WordPress hosting. It only shows covers and links.

= Is anything in the plugin paid? =

No. The plugin has no paid or locked features. How many photos and galleries you can have depends on your like.photos plan.

= Which galleries appear on my site? =

Only the ones you tick. Open Like Photos, Galleries, tick the galleries in the "On your site" column and press "Save changes". A new gallery stays off your site until you tick it. If all your shoots are public anyway, tick "Show new galleries on my site automatically" and you do not have to come back for each new gallery.

A gallery you place on a page by itself, with the "Like Photos: Single Gallery" block or the `[like_photos_gallery id="..."]` shortcode, is always shown. Placing it is already your decision.

= Who can see the galleries page? =

Everyone who can open the page. They see the names and covers of the galleries you ticked. If only some people should see the list, set the page visibility to "Password protected" in the editor.

= A gallery does not appear on my site. Why? =

Check four things. It has to be ticked in the "On your site" column on the Galleries screen. The gallery has to be active on like.photos. It needs a public link (the plugin tells you on the Galleries screen when it has none). And the site keeps a copy of the list for five minutes, so a new gallery can take that long to show up on the Galleries screen. Press "Refresh" there to update the list at once.

= How do I find the selected photos in my photo software? =

Open Like Photos, Galleries, then the results of a gallery. Press "Copy file names" next to the client. Paste the list into the search box of your photo software. You can choose commas, spaces or one name per line, and you can drop the file extension if you search among RAW files.

= Can I create galleries or upload photos from WordPress? =

Not yet. For now you do that on like.photos.

= What happens to my site if like.photos is down? =

Your site keeps working. Visitors see the last saved list of galleries for up to twelve hours. If there is no saved list, they see a short "no galleries" message and never an error.

= What does the plugin keep on my site? =

Your key, your choice of which galleries appear on the site, and a temporary copy of what like.photos returned: your account details, the list of galleries, and the results you opened (client emails, their messages and the file names they picked). The copy is refreshed after five minutes and is deleted after twelve hours at the latest. Photos are never stored on your site.

= What is removed when I delete the plugin? =

Your key, your choice of galleries for the site and everything the plugin cached. Your galleries and photos on like.photos are not touched.

= Which languages are included? =

English and Ukrainian.

= Where is the source code of the block editor script? =

In the `src` folder of the plugin. The file in `build` is made from it with `@wordpress/scripts` (`npm install`, then `npm run build`).

== Changelog ==

= 0.1.0 =
* First version.
* Connect a like.photos account with a personal key.
* Galleries list and selection results in the admin, with "Copy file names".
* Client galleries grid and single gallery card as blocks and shortcodes.
* You choose which galleries appear in the grid. Nothing is shown until you tick it.
* Ukrainian translation.
