=== Pocket Knife ===
Contributors: hanschristian
Tags: custom taxonomies, post views, related posts, table of contents, widgets
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.10.1
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

The functions a blog needs in a single, light plugin. Switch on only what you use.

== Description ==

Pocket Knife brings together the functions many blogs add with a plugin for each one. Every function has its own switch and its own options, and all of them start switched off.

* **Writing:** classic editor and more buttons for it, custom taxonomies, duplicate entries, video thumbnails, video player, random phrases, and shortcodes for design and for data of the site, with a window to choose them.
* **Entries:** view counter, votes on entries and comments, share buttons, related posts, table of contents and reading time.
* **Images:** regenerate thumbnails, SVG images, enlarged images, slider and mosaic galleries, and six kinds of slider.
* **Widgets:** visibility rules, posts with image (most viewed, most voted, latest), most voted comments, featured categories, and thirteen more: about me, authors, on this day, tabs, mosaic, archive by year, figures, countdown, comments with picture, top commenters, random phrase, headlines and recommended links.
* **Site:** cookie notice, coming soon and maintenance page (with the content of any page, if you want), and custom code.

On the public side of the site, Pocket Knife loads JavaScript only in three cases, always small and its own: the votes, so that the page does not reload (they also work without it), the before and after slider, and the cookie notice.

Available in English and Spanish.

= Coming from other plugins =

* The view counter imports the history of Post Views Counter and Independent Analytics.
* The visibility rules of Conditional Widgets keep working.
* To recover a taxonomy created with another plugin, add it in Custom taxonomies with the same identifier.

== External services ==

* **Video thumbnails** (off by default): when an entry has a YouTube, Vimeo or Dailymotion video and no featured image, your server requests the image of the video from that service, sending the identifier of the video. Terms and privacy: [YouTube](https://www.youtube.com/t/terms) and [Google](https://policies.google.com/privacy), [Vimeo](https://vimeo.com/terms) and [its privacy policy](https://vimeo.com/privacy), [Dailymotion](https://legal.dailymotion.com/en/terms-of-use/) and [its privacy policy](https://legal.dailymotion.com/en/privacy-policy/).
* **Share buttons** (off by default): nothing is loaded from the social networks. When a reader presses a button, the address and the title of the post are sent to the network chosen: Facebook, X, WhatsApp or Telegram.
* **Headlines from another site**, the shortcode `[pocket_feed]` and the widget: your server requests the feed whose address you write, identifying itself as Pocket Knife.
* **Video player**, `[pocket_video]` (off by default): if you write the address of a video of another site, the browser of the reader loads the player of that site, which receives the IP address of the reader and may use cookies, under its own terms and privacy policy. It recognises the addresses of YouTube, TMZ, TikTok, Instagram, Facebook, Vimeo, Dailymotion, Twitch, Kick, Streamable, Odysee, BitChute, Loom, Wistia, TED, Internet Archive, RTVE, Google Drive, Bilibili, Niconico, VK, OK, Rutube, Coub and PeerTube. With any other address, your server reads that page to find the player it offers to other sites. Only the sites whose videos you use are contacted. The cookie notice can hold these players until the reader accepts.

== Frequently Asked Questions ==

= Does the view counter store personal data? =

No. A cookie of your own site remembers which entries a browser has seen, so they are not counted twice. No IP addresses are stored.

= Do the votes store personal data? =

A cookie of your own site remembers what each browser voted. IP addresses are not stored: a hash that changes every day prevents repeated votes and is deleted after 24 hours.

= How does the cookie notice work? =

Analytics, ads, videos and posts from other sites are not loaded until the reader accepts. Rejecting is as easy as accepting, the choice can be changed at any time with a button at the end of every page, and the Global Privacy Control signal of the browser counts as a rejection. You decide which services are blocked. It helps you comply with rules such as the GDPR and the CCPA, but no plugin can guarantee compliance: check it against the services your site uses.

= What happens if I switch off a function? =

Its data is kept. If you switch it on again, everything is as you left it.

= Is it safe to allow SVG images? =

Each file is cleaned when it is uploaded with the svg-sanitize library, by Daryll Doyle (GPL-2.0-or-later), and those that cannot be cleaned are refused. By default only administrators can upload them.

= Where is the source code of the editor buttons? =

The tables, find and replace and other buttons use the official plugins of TinyMCE 4.9 (LGPL 2.1), the version WordPress includes. The readable source (`plugin.js`) is next to each minified file, in `vendor/tinymce`.

== Changelog ==

= 0.10.1 =
* One shortcode for every list of entries, `[pocket_posts]`, which replaces the simple ones (latest, updated, random, most viewed and most voted).
* The designs of the lists and of the sliders are chosen with a drawing of each one.
* The video player finds the video inside a piece of news.
* Fix: a shortcode with chosen terms was not inserted.

= 0.10.0 =
* The shortcodes now start with `pocket_`.
* New window to insert shortcodes, with icons.
* Videos of TMZ, TikTok, Instagram, Facebook, Twitch and many other sites.
* Six kinds of slider and nine designs for the lists of entries, which choose the terms by name.
* Votes without reloading the page.
* Thirteen more widgets.
* The coming soon page can show the content of any page.
* The random phrases are put in alphabetical order.
* New look of the settings.
* Fix: some sites, such as TMZ, refused to give their feeds.

= 0.9.0 =
* Votes on entries and comments, and widgets with the most voted.
* Duplicate entries and pages.
* Regenerate thumbnails.
* More buttons in the classic editor.
* Random phrases.
* Cookie notice.

= 0.8.3 =
* Fixes from the automated review of WordPress.org.

= 0.8.2 =
* The settings are now under the Settings menu.

= 0.8.1 =
* The plugin is now called Pocket Knife.

= 0.8.0 =
* SVG images and video player.
* More options in the custom taxonomies.
* More shortcodes with data of the site, a page that lists them and a button to insert them.

= 0.7.0 =
* New name, with its own shortcodes.

= 0.6.0 =
* Custom taxonomies.
* English and Spanish.
* Every function starts switched off.
