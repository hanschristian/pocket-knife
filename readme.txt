=== Pocket Knife ===
Contributors: hanschristian
Tags: custom taxonomies, post views, related posts, table of contents, widgets
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.8.3
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

The functions a blog needs in a single, light plugin. Switch on only what you use.

== Description ==

Pocket Knife brings together the functions many blogs add with a plugin for each one. Every function has its own switch and its own options, and all of them start switched off.

* **Writing:** classic editor, custom taxonomies, video thumbnails, video player, shortcodes for design and for data of the site, and a button to insert them.
* **Entries:** view counter, share buttons, related posts, table of contents and reading time.
* **Images:** SVG images, enlarged images, slider and mosaic galleries.
* **Widgets:** visibility rules, posts with image and featured categories.
* **Site:** coming soon and maintenance page, and custom code.

On the public side of the site, Pocket Knife loads no JavaScript of its own.

Available in English and Spanish.

= Coming from other plugins =

* The view counter imports the history of Post Views Counter and Independent Analytics.
* The visibility rules of Conditional Widgets keep working.
* To recover a taxonomy created with another plugin, add it in Custom taxonomies with the same identifier.

== External services ==

* **Video thumbnails** (off by default): when an entry has a YouTube, Vimeo or Dailymotion video and no featured image, your server requests the image of the video from that service, sending the identifier of the video. Terms and privacy: [YouTube](https://www.youtube.com/t/terms) and [Google](https://policies.google.com/privacy), [Vimeo](https://vimeo.com/terms) and [its privacy policy](https://vimeo.com/privacy), [Dailymotion](https://legal.dailymotion.com/en/terms-of-use/) and [its privacy policy](https://legal.dailymotion.com/en/privacy-policy/).
* **Share buttons** (off by default): nothing is loaded from the social networks. When a reader presses a button, the address and the title of the post are sent to the network chosen: Facebook, X, WhatsApp or Telegram.
* **Headlines from another site**, `[pknife_feed]`: your server requests the feed whose address you write.

== Frequently Asked Questions ==

= Does the view counter store personal data? =

No. A cookie of your own site remembers which entries a browser has seen, so they are not counted twice. No IP addresses are stored.

= What happens if I switch off a function? =

Its data is kept. If you switch it on again, everything is as you left it.

= Is it safe to allow SVG images? =

Each file is cleaned when it is uploaded with the svg-sanitize library, by Daryll Doyle (GPL-2.0-or-later), and those that cannot be cleaned are refused. By default only administrators can upload them.

== Changelog ==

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
