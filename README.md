# Pocket Knife

A WordPress plugin with the functions a blog needs, in a single, light plugin. Every function has its own switch and options, and all of them start switched off.

- **Writing:** classic editor and more buttons for it, custom taxonomies, duplicate entries, video thumbnails, video player, random phrases, and shortcodes for design and for data of the site, with a window to choose them.
- **Entries:** view counter, votes on entries and comments, share buttons, related posts, table of contents and reading time.
- **Images:** regenerate thumbnails, SVG images, enlarged images, slider and mosaic galleries, and six kinds of slider.
- **Widgets:** visibility rules, posts with image (most viewed, most voted, latest), most voted comments, featured categories, and thirteen more: about me, authors, on this day, tabs, mosaic, archive by year, figures, countdown, comments with picture, top commenters, random phrase, headlines and recommended links.
- **Site:** cookie notice, coming soon and maintenance page (with the content of any page, if you want), and custom code.

On the public side of the site, Pocket Knife loads JavaScript only in three cases, always small and its own: the votes, so that the page does not reload (they also work without it), the before and after slider, and the cookie notice. Available in English and Spanish.

## Requirements

WordPress 6.5 and PHP 8.1, or later.

## Installation

Put this repository in `wp-content/plugins/pocket-knife`, activate the plugin and open **Settings > Pocket Knife**.

The full description, the external services it can use and the changelog are in [readme.txt](readme.txt).

## License

[GPL-3.0-or-later](LICENSE). It includes [svg-sanitize](https://github.com/darylldoyle/svg-sanitizer), by Daryll Doyle (GPL-2.0-or-later). The editor buttons are the official plugins of [TinyMCE](https://github.com/tinymce/tinymce) 4.9 (LGPL-2.1).
