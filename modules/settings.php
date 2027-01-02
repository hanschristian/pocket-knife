<?php
/**
 * Settings of every function: definition, reading, the settings page
 * and saving. Each function has a switch ("on") and, if it needs them, fields.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Values needed while the plugin loads, before WordPress can translate text.
 */
const PKNIFE_EARLY = array(
	'classic-editor' => array(
		'widgets' => 1,
		'styles'  => 1,
	),
	'taxonomies'     => array( 'items' => array() ),
	'post-views'     => array(
		'types'  => array( 'post', 'page' ),
		'column' => 1,
	),
);

/**
 * Services that wait for permission in the cookie notice, unless the list is changed.
 */
const PKNIFE_CONSENT_HOSTS = array(
	'google-analytics.com',
	'googletagmanager.com',
	'googlesyndication.com',
	'googleadservices.com',
	'doubleclick.net',
	'clarity.ms',
	'hotjar.com',
	'facebook.net',
	'facebook.com',
	'instagram.com',
	'threads.net',
	'tiktok.com',
	'twitter.com',
	'x.com',
	'ads-twitter.com',
	'pinterest.com',
	'pinimg.com',
	'linkedin.com',
	'licdn.com',
	'snapchat.com',
	'youtube.com',
	'vimeo.com',
	'dailymotion.com',
	'spotify.com',
	'soundcloud.com',
	'disqus.com',
	'disquscdn.com',
	'amazon-adsystem.com',
	'taboola.com',
	'outbrain.com',
	'criteo.com',
	'criteo.net',
	'quantserve.com',
	'scorecardresearch.com',
	'stats.wp.com',
	'matomo.cloud',
	'addtoany.com',
	'sharethis.com',
);

/**
 * Public post types a function can be used in: name => label.
 *
 * @return array<string, string>
 */
function pknife_types() {
	$types = wp_list_pluck( get_post_types( array( 'public' => true ), 'objects' ), 'label', 'name' );
	unset( $types['attachment'] );
	return $types;
}

/**
 * Definition of every function and its fields. Every function starts switched
 * off, so installing the plugin changes nothing on the site.
 *
 * Field types: check, checks, text, slug, textarea, number, select, color,
 * date, image, code, lines, taxonomies.
 */
function pknife_schema() {
	static $schema = null;
	if ( null !== $schema ) {
		return $schema;
	}
	$yes     = fn( $label, $help = '', $default = 1 ) => array( 'type' => 'check', 'label' => $label, 'default' => $default, 'help' => $help );
	$types   = pknife_types();
	$classes = array_column( pknife_get( 'taxonomies', 'items' ), 'plural', 'key' ) + array( 'post_tag' => __( 'Tags', 'pocket-knife' ), 'category' => __( 'Categories', 'pocket-knife' ) );
	$widgets = array( 'widgets.php', __( 'Go to the widgets', 'pocket-knife' ) );
	$votes   = array( 'type' => 'select', 'label' => __( 'Votes', 'pocket-knife' ), 'options' => array( 'both' => __( 'In favor and against', 'pocket-knife' ), 'up' => __( 'Only in favor', 'pocket-knife' ) ), 'default' => 'both' );
	$write   = __( 'Writing', 'pocket-knife' );
	$entries = __( 'Entries', 'pocket-knife' );
	$images  = __( 'Images', 'pocket-knife' );
	$site    = __( 'Site', 'pocket-knife' );
	$pages   = array();
	// Only the settings page needs their names.
	foreach ( is_admin() && did_action( 'init' ) ? get_pages( array( 'post_status' => array( 'publish', 'draft', 'private' ) ) ) : array() as $page ) {
		$pages[ $page->ID ] = ( '' !== $page->post_title ? $page->post_title : "#$page->ID" ) . ( 'publish' === $page->post_status ? '' : ' (' . get_post_status_object( $page->post_status )->label . ')' );
	}
	$list    = array(
		'classic-editor'    => array(
			'group'  => $write,
			'icon'   => 'edit',
			'title'  => __( 'Classic editor', 'pocket-knife' ),
			'text'   => __( 'Uses the classic editor instead of the block editor.', 'pocket-knife' ),
			'fields' => array(
				'types'   => array( 'type' => 'checks', 'label' => __( 'Use it in', 'pocket-knife' ), 'options' => $types, 'default' => array( 'post', 'page' ) ),
				'widgets' => $yes( __( 'Also use the classic widgets screen', 'pocket-knife' ) ),
				'styles'  => $yes( __( 'Do not load the block editor styles on the site', 'pocket-knife' ), __( 'Leave it unchecked if any of your pages is made with blocks.', 'pocket-knife' ) ),
			),
		),
		'editor'            => array(
			'group'  => $write,
			'icon'   => 'editor-kitchensink',
			'title'  => __( 'More buttons in the classic editor', 'pocket-knife' ),
			'text'   => __( 'Tables, fonts, find and replace and more, in a third row of the classic editor.', 'pocket-knife' ),
			'fields' => array(
				'buttons' => array( 'type' => 'checks', 'label' => __( 'Buttons', 'pocket-knife' ), 'options' => array_map( fn( $button ) => $button[0], pknife_editor_buttons() ), 'default' => array( 'table', 'fontsizeselect', 'backcolor', 'superscript', 'subscript', 'searchreplace', 'anchor', 'code' ) ),
				'lists'   => $yes( __( 'Choose the type of numbers and bullets of the lists', 'pocket-knife' ) ),
				'rows'    => $yes( __( 'Always show all the rows of buttons', 'pocket-knife' ) ),
			),
		),
		'duplicate'         => array(
			'group'  => $write,
			'icon'   => 'admin-page',
			'title'  => __( 'Duplicate entries', 'pocket-knife' ),
			'text'   => __( 'A “Duplicate” link in the lists of entries and pages. The copy is a draft with the same content, image, categories and custom fields.', 'pocket-knife' ),
			'fields' => array(
				'types'  => array( 'type' => 'checks', 'label' => __( 'Use it in', 'pocket-knife' ), 'options' => $types, 'default' => array( 'post', 'page' ) ),
				'suffix' => array( 'type' => 'text', 'label' => __( 'Text added to the title', 'pocket-knife' ), 'default' => __( '(copy)', 'pocket-knife' ) ),
			),
		),
		'phrases'           => array(
			'group'  => $write,
			'icon'   => 'format-quote',
			'title'  => __( 'Random phrases', 'pocket-knife' ),
			'text'   => __( 'Shows one of your phrases at random with the shortcode [pocket_random_phrase], or in a template of the theme with the function pknife_random_phrase().', 'pocket-knife' ),
			'fields' => array(
				'items' => array( 'type' => 'textarea', 'sort' => true, 'rows' => 10, 'label' => __( 'Phrases, one per line', 'pocket-knife' ), 'default' => '', 'help' => __( 'They can have links and simple HTML. They are put in alphabetical order when you save. If your site uses a page cache, the phrase changes when the page is renewed.', 'pocket-knife' ) ),
			),
		),
		'taxonomies'        => array(
			'group'  => $write,
			'icon'   => 'tag',
			'title'  => __( 'Custom taxonomies', 'pocket-knife' ),
			'text'   => __( 'Your own ways to classify the entries, besides categories and tags: brands, places, people… If you switch it off, their pages disappear from the site, but the data is kept.', 'pocket-knife' ),
			'fields' => array(
				'items' => array( 'type' => 'taxonomies', 'label' => __( 'Taxonomies', 'pocket-knife' ), 'default' => array() ),
			),
		),
		'video-thumbnails'  => array(
			'group'  => $write,
			'icon'   => 'format-video',
			'title'  => __( 'Video thumbnails', 'pocket-knife' ),
			'text'   => __( 'Sets the image of the video as the featured image of the posts that have none. The image is requested from the video service and saved in your media library.', 'pocket-knife' ),
			'fields' => array(
				'auto'    => $yes( __( 'Do it automatically when publishing', 'pocket-knife' ), __( 'You can also do it by hand: select the posts in the list and choose “Set video image” in the bulk actions.', 'pocket-knife' ) ),
				'sources' => array( 'type' => 'checks', 'label' => __( 'Services', 'pocket-knife' ), 'options' => array( 'youtube' => 'YouTube', 'vimeo' => 'Vimeo', 'dailymotion' => 'Dailymotion' ), 'default' => array( 'youtube', 'vimeo', 'dailymotion' ) ),
			),
		),
		'video'             => array(
			'group'  => $write,
			'icon'   => 'video-alt3',
			'title'  => __( 'Video player', 'pocket-knife' ),
			'text'   => __( 'Puts videos in the entries with [pocket_video url="…"]: your own files, or the address of a video in another site, such as YouTube, Vimeo, TikTok, Instagram, Facebook, TMZ, Twitch or Dailymotion. It also works with any page that offers its video to other sites.', 'pocket-knife' ),
			'fields' => array(
				'preload'  => array( 'type' => 'select', 'label' => __( 'Before pressing play, load', 'pocket-knife' ), 'options' => array( 'none' => __( 'Nothing', 'pocket-knife' ), 'metadata' => __( 'Only the length and the first image', 'pocket-knife' ), 'auto' => __( 'Whatever the browser decides', 'pocket-knife' ) ), 'default' => 'metadata' ),
				'download' => $yes( __( 'Show the download option in the browsers that have it', 'pocket-knife' ) ),
			),
		),
		'shortcodes'        => array(
			'group'  => $write,
			'icon'   => 'shortcode',
			'title'  => __( 'Shortcodes', 'pocket-knife' ),
			'text'   => __( 'Columns, boxes, sliders, lists of entries, headlines, data of the site and more, with a button in the classic editor to insert them. If you switch it off, the ones you have already used show only their text.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => pknife_on( 'shortcodes' ) ? array( 'options-general.php?page=pocket-knife&tab=shortcodes', __( 'See the shortcodes', 'pocket-knife' ) ) : null,
		),

		'post-views'        => array(
			'group'  => $entries,
			'icon'   => 'visibility',
			'title'  => __( 'View counter', 'pocket-knife' ),
			'text'   => __( 'Counts the views without third-party cookies or personal data.', 'pocket-knife' ),
			'fields' => array(
				'types'   => array( 'type' => 'checks', 'label' => __( 'Count in', 'pocket-knife' ), 'options' => $types, 'default' => PKNIFE_EARLY['post-views']['types'] ),
				'hours'   => array( 'type' => 'number', 'label' => __( 'Hours until the same person is counted again', 'pocket-knife' ), 'default' => 24, 'min' => 1, 'max' => 720 ),
				'editors' => $yes( __( 'Do not count the views of those who write on the site', 'pocket-knife' ) ),
				'column'  => $yes( __( 'Show the “Views” column in the lists of entries', 'pocket-knife' ) ),
			),
			'link'   => array( 'options-general.php?page=pocket-knife&tab=views', __( 'See and import views', 'pocket-knife' ) ),
		),
		'share'             => array(
			'group'  => $entries,
			'icon'   => 'share',
			'title'  => __( 'Share buttons', 'pocket-knife' ),
			'text'   => __( 'Links to share each post, without code from the social networks.', 'pocket-knife' ),
			'fields' => array(
				'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'pocket-knife' ), 'default' => __( 'Share', 'pocket-knife' ) ),
				'services' => array( 'type' => 'checks', 'label' => __( 'Buttons', 'pocket-knife' ), 'options' => array( 'fb' => 'Facebook', 'x' => 'X', 'wa' => 'WhatsApp', 'tg' => 'Telegram', 'm' => __( 'Email', 'pocket-knife' ) ), 'default' => array( 'fb', 'x', 'wa', 'tg', 'm' ) ),
				'position' => array( 'type' => 'select', 'label' => __( 'Position', 'pocket-knife' ), 'options' => array( 'after' => __( 'At the end of the post', 'pocket-knife' ), 'before' => __( 'At the beginning of the post', 'pocket-knife' ), 'both' => __( 'At the beginning and at the end', 'pocket-knife' ) ), 'default' => 'after' ),
			),
		),
		'post-votes'        => array(
			'group'  => $entries,
			'icon'   => 'thumbs-up',
			'title'  => __( 'Votes on entries', 'pocket-knife' ),
			'text'   => __( 'Readers can vote each entry, once per person, and change or take back their vote. No account is needed.', 'pocket-knife' ),
			'fields' => array(
				'style'    => $votes,
				'types'    => array( 'type' => 'checks', 'label' => __( 'Use it in', 'pocket-knife' ), 'options' => $types, 'default' => array( 'post' ) ),
				'position' => array( 'type' => 'select', 'label' => __( 'Position', 'pocket-knife' ), 'options' => array( 'after' => __( 'At the end of the entry', 'pocket-knife' ), 'before' => __( 'At the beginning of the entry', 'pocket-knife' ), 'none' => __( 'Only where I write the shortcode [pocket_vote]', 'pocket-knife' ) ), 'default' => 'after' ),
				'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'pocket-knife' ), 'default' => __( 'What do you think?', 'pocket-knife' ) ),
				'column'   => $yes( __( 'Show the “Votes” column in the lists of entries', 'pocket-knife' ) ),
			),
		),
		'comment-votes'     => array(
			'group'  => $entries,
			'icon'   => 'admin-comments',
			'title'  => __( 'Votes on comments', 'pocket-knife' ),
			'text'   => __( 'Readers can vote each comment, once per person.', 'pocket-knife' ),
			'fields' => array( 'style' => $votes ),
		),
		'related'           => array(
			'group'  => $entries,
			'icon'   => 'networking',
			'title'  => __( 'Related posts', 'pocket-knife' ),
			'text'   => __( 'Similar posts at the end of each post.', 'pocket-knife' ),
			'fields' => array(
				'title'  => array( 'type' => 'text', 'label' => __( 'Title', 'pocket-knife' ), 'default' => __( 'You may also like', 'pocket-knife' ) ),
				'number' => array( 'type' => 'number', 'label' => __( 'Number of posts', 'pocket-knife' ), 'default' => 3, 'min' => 1, 'max' => 12 ),
				'by'     => array( 'type' => 'checks', 'label' => __( 'Find similar posts by', 'pocket-knife' ), 'options' => $classes, 'default' => array_keys( $classes ) ),
			),
		),
		'toc'               => array(
			'group'  => $entries,
			'icon'   => 'list-view',
			'title'  => __( 'Table of contents', 'pocket-knife' ),
			'text'   => __( 'A list with the headings of the entry. Use it as a widget, with the shortcode [pocket_toc] or automatically in every post.', 'pocket-knife' ),
			'fields' => array(
				'auto'       => $yes( __( 'Put it automatically at the beginning of each post', 'pocket-knife' ), '', 0 ),
				'title'      => array( 'type' => 'text', 'label' => __( 'Title', 'pocket-knife' ), 'default' => __( 'Contents', 'pocket-knife' ) ),
				'depth'      => array( 'type' => 'number', 'label' => __( 'Heading levels', 'pocket-knife' ), 'default' => 2, 'min' => 1, 'max' => 6 ),
				'count'      => array( 'type' => 'number', 'label' => __( 'Minimum number of headings to show it', 'pocket-knife' ), 'default' => 4, 'min' => 1, 'max' => 50 ),
				'characters' => array( 'type' => 'number', 'label' => __( 'Minimum number of characters in the entry', 'pocket-knife' ), 'default' => 1000, 'min' => 0, 'max' => 100000, 'help' => __( 'The widget has its own options.', 'pocket-knife' ) ),
			),
			'link'   => $widgets,
		),
		'reading-time'      => array(
			'group'  => $entries,
			'icon'   => 'clock',
			'title'  => __( 'Reading time', 'pocket-knife' ),
			'text'   => __( 'Calculates the minutes it takes to read each entry. Use the shortcode [pocket_reading_time], or let a compatible theme show it next to the date.', 'pocket-knife' ),
			'fields' => array(
				'speed' => array( 'type' => 'number', 'label' => __( 'Words per minute', 'pocket-knife' ), 'default' => 265, 'min' => 50, 'max' => 1000 ),
			),
		),

		'lightbox'          => array(
			'group'  => $images,
			'icon'   => 'search',
			'title'  => __( 'Enlarge images', 'pocket-knife' ),
			'text'   => __( 'When an image that links to its large version is clicked, it opens over the page.', 'pocket-knife' ),
			'fields' => array(
				'browse'   => $yes( __( 'Move to the previous or next image', 'pocket-knife' ) ),
				'captions' => $yes( __( 'Show the caption', 'pocket-knife' ) ),
			),
		),
		'galleries'         => array(
			'group'  => $images,
			'icon'   => 'format-gallery',
			'title'  => __( 'Special galleries', 'pocket-knife' ),
			'text'   => __( 'Two more designs for the galleries: slider and mosaic. Choose them in “Type” when you create the gallery in the classic editor.', 'pocket-knife' ),
			'fields' => array(
				'height'   => array( 'type' => 'number', 'label' => __( 'Height of the mosaic rows, in pixels', 'pocket-knife' ), 'default' => 160, 'min' => 60, 'max' => 600 ),
				'gap'      => array( 'type' => 'number', 'label' => __( 'Space between the mosaic images, in pixels', 'pocket-knife' ), 'default' => 10, 'min' => 0, 'max' => 60 ),
				'captions' => $yes( __( 'Show the captions', 'pocket-knife' ) ),
			),
		),
		'thumbnails'        => array(
			'group'  => $images,
			'icon'   => 'images-alt2',
			'title'  => __( 'Regenerate thumbnails', 'pocket-knife' ),
			'text'   => __( 'Creates again the sizes of the images already uploaded, for example after changing the theme.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => pknife_on( 'thumbnails' ) ? array( 'options-general.php?page=pocket-knife&tab=thumbnails', __( 'Regenerate the thumbnails', 'pocket-knife' ) ) : null,
		),
		'svg'               => array(
			'group'  => $images,
			'icon'   => 'art',
			'title'  => __( 'SVG images', 'pocket-knife' ),
			'text'   => __( 'Lets you upload SVG images to the media library. Each file is cleaned when it is uploaded, because an SVG can contain dangerous code. If you switch it off, the ones already uploaded are still shown.', 'pocket-knife' ),
			'fields' => array(
				'access' => array( 'type' => 'select', 'label' => __( 'Who can upload them', 'pocket-knife' ), 'options' => array( 'manage_options' => __( 'Only administrators', 'pocket-knife' ), 'edit_others_posts' => __( 'Administrators and editors', 'pocket-knife' ), 'upload_files' => __( 'Everyone who can upload files', 'pocket-knife' ) ), 'default' => 'manage_options' ),
			),
		),

		'widget-visibility' => array(
			'group'  => 'Widgets',
			'icon'   => 'hidden',
			'title'  => __( 'Widget visibility', 'pocket-knife' ),
			'text'   => __( 'Decide on which pages each widget appears, in the “Visibility” section of its form. If you switch it off, every widget appears everywhere.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => $widgets,
		),
		'posts-widget'      => array(
			'group'  => 'Widgets',
			'icon'   => 'grid-view',
			'title'  => __( 'Posts with image', 'pocket-knife' ),
			'text'   => __( 'A widget with the most viewed, the most voted, the latest or the most commented posts. The title, the number of posts and the design are chosen in each widget.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => $widgets,
		),
		'comments-widget'   => array(
			'group'  => 'Widgets',
			'icon'   => 'format-chat',
			'title'  => __( 'Most voted comments', 'pocket-knife' ),
			'text'   => __( 'A widget with the comments your readers liked most. It needs “Votes on comments”.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => $widgets,
		),
		'categories-widget' => array(
			'group'  => 'Widgets',
			'icon'   => 'category',
			'title'  => __( 'Featured categories', 'pocket-knife' ),
			'text'   => __( 'A widget with the categories and their image. The image is chosen when editing each category, and everything else in each widget.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => array( 'edit-tags.php?taxonomy=category', __( 'See the categories', 'pocket-knife' ) ),
		),

		'more-widgets'      => array(
			'group'  => 'Widgets',
			'icon'   => 'screenoptions',
			'title'  => __( 'More widgets', 'pocket-knife' ),
			'text'   => __( 'The classics every blog has had. Choose the ones you want to find in the widgets screen.', 'pocket-knife' ),
			'fields' => array(
				'use' => array( 'type' => 'checks', 'label' => __( 'Widgets', 'pocket-knife' ), 'options' => pknife_more_widgets_names(), 'default' => array_keys( pknife_more_widgets_names() ) ),
			),
			'link'   => $widgets,
		),

		'consent'           => array(
			'group'  => $site,
			'icon'   => 'shield',
			'title'  => __( 'Cookie notice', 'pocket-knife' ),
			'text'   => __( 'Asks for permission before loading analytics, ads, videos and posts from other sites. Nothing is loaded until the reader accepts.', 'pocket-knife' ),
			'fields' => array(
				'text'   => array( 'type' => 'textarea', 'label' => __( 'Text', 'pocket-knife' ), 'default' => __( 'This site uses its own cookies to work. With your permission, it also loads content from other companies, which use cookies to measure visits, show ads and play videos. If you reject them, your data is neither sold nor shared.', 'pocket-knife' ), 'help' => __( 'A link to your privacy policy is added if you have chosen that page in Settings > Privacy.', 'pocket-knife' ) ),
				'link'   => array( 'type' => 'text', 'label' => __( 'Text of the button to change the choice, at the end of every page', 'pocket-knife' ), 'default' => __( 'Your privacy choices', 'pocket-knife' ), 'required' => true ),
				'months' => array( 'type' => 'number', 'label' => __( 'Months until asking again', 'pocket-knife' ), 'default' => 6, 'min' => 1, 'max' => 12 ),
				'embeds' => $yes( __( 'Block also the videos, maps and other frames from any other site', 'pocket-knife' ) ),
				'hosts'  => array( 'type' => 'lines', 'rows' => 8, 'label' => __( 'Services to block, one per line', 'pocket-knife' ), 'default' => implode( "\n", PKNIFE_CONSENT_HOSTS ), 'help' => __( 'Any code of these addresses waits for permission, whichever plugin or theme adds it. If you change the list, everyone is asked again.', 'pocket-knife' ) ),
			),
		),
		'coming-soon'       => array(
			'group'  => $site,
			'icon'   => 'hammer',
			'title'  => __( 'Coming soon and maintenance', 'pocket-knife' ),
			'text'   => __( 'Shows a notice page instead of the site. When you switch it on, visitors stop seeing the site.', 'pocket-knife' ),
			'fields' => array(
				'mode'    => array( 'type' => 'select', 'label' => __( 'Reason', 'pocket-knife' ), 'options' => array( 'maintenance' => __( 'Maintenance: the site will be back soon', 'pocket-knife' ), 'soon' => __( 'Coming soon: the site has not opened yet', 'pocket-knife' ) ), 'default' => 'maintenance', 'help' => __( 'In maintenance, search engines keep your pages and come back later. In “Coming soon”, they are asked not to store the notice page.', 'pocket-knife' ) ),
				'page'    => array( 'type' => 'select', 'label' => __( 'Use the title and the content of a page', 'pocket-knife' ), 'options' => array( '' => __( 'None: the title and the message below', 'pocket-knife' ) ) + $pages, 'default' => '', 'help' => __( 'It can be published, private or a draft. Its featured image replaces the logo, unless you choose another image below.', 'pocket-knife' ) ),
				'title'   => array( 'type' => 'text', 'label' => __( 'Title', 'pocket-knife' ), 'default' => __( 'We will be right back', 'pocket-knife' ) ),
				'message' => array( 'type' => 'textarea', 'label' => __( 'Message', 'pocket-knife' ), 'default' => __( 'We are making changes to the site. Please visit us again in a while.', 'pocket-knife' ) ),
				'date'    => array( 'type' => 'date', 'label' => __( 'Return date', 'pocket-knife' ), 'default' => '', 'help' => __( 'Optional. It is shown under the message, but the site does not come back by itself.', 'pocket-knife' ) ),
				'image'   => array( 'type' => 'image', 'label' => __( 'Image', 'pocket-knife' ), 'default' => 0, 'help' => __( 'If you choose none, the logo of the site is used.', 'pocket-knife' ) ),
				'color'   => array( 'type' => 'color', 'label' => __( 'Background color', 'pocket-knife' ), 'default' => '#ffffff' ),
				'access'  => array( 'type' => 'select', 'label' => __( 'Who can still see the site', 'pocket-knife' ), 'options' => array( 'edit_posts' => __( 'Everyone who writes on it', 'pocket-knife' ), 'manage_options' => __( 'Only administrators', 'pocket-knife' ) ), 'default' => 'edit_posts' ),
			),
			'link'   => array( '?pknife_notice_preview=1', __( 'See how it looks', 'pocket-knife' ) ),
		),
		'custom-code'       => array(
			'group'  => $site,
			'icon'   => 'editor-code',
			'title'  => __( 'Custom code', 'pocket-knife' ),
			'text'   => __( 'Adds code to every page, for example to verify the site with a service.', 'pocket-knife' ),
			'fields' => array(
				'head'   => array( 'type' => 'code', 'label' => __( 'In the header', 'pocket-knife' ), 'default' => '' ),
				'footer' => array( 'type' => 'code', 'label' => __( 'At the end of the page', 'pocket-knife' ), 'default' => '' ),
			),
		),
	);
	// Before "init", other plugins may still have post types to register.
	if ( did_action( 'init' ) ) {
		$schema = $list;
	}
	return $list;
}

/**
 * Whether a function is switched on.
 *
 * @param string $module Module name.
 */
function pknife_on( $module ) {
	$saved = (array) get_option( 'pknife_settings', array() );
	return ! empty( $saved[ $module ]['on'] );
}

/**
 * Value of a field.
 *
 * @param string $module Module name.
 * @param string $field  Field name.
 * @return mixed
 */
function pknife_get( $module, $field ) {
	$saved = (array) get_option( 'pknife_settings', array() );
	return $saved[ $module ][ $field ] ?? PKNIFE_EARLY[ $module ][ $field ] ?? pknife_schema()[ $module ]['fields'][ $field ]['default'];
}

/**
 * Cleans one submitted value.
 *
 * @param array  $definition Field definition.
 * @param mixed  $value      Submitted value, null when it was not sent.
 * @param mixed  $current    Value in use now.
 * @return mixed
 */
function pknife_clean( $definition, $value, $current ) {
	$text = is_scalar( $value ) ? trim( (string) $value ) : '';
	switch ( $definition['type'] ) {
		case 'check':
			return empty( $value ) ? 0 : 1;
		case 'checks':
			return array_values( array_intersect( array_keys( $definition['options'] ), (array) $value ) );
		case 'select':
			return isset( $definition['options'][ $text ] ) ? $text : $definition['default'];
		case 'number':
			return is_numeric( $text ) ? min( $definition['max'], max( $definition['min'], (int) $text ) ) : $definition['default'];
		case 'image':
			return absint( $text );
		case 'color':
			return sanitize_hex_color( $text ) ?: $definition['default'];
		case 'date':
			return preg_match( '/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $text ) ? $text : '';
		case 'slug':
			return sanitize_title( $text ) ?: $definition['default'];
		case 'textarea':
			$text = wp_kses_post( $text );
			return empty( $definition['sort'] ) ? $text : pknife_sort_lines( $text );
		case 'lines':
			return sanitize_textarea_field( $text );
		case 'code':
			return current_user_can( 'unfiltered_html' ) ? $text : $current;
		case 'taxonomies':
			return pknife_clean_taxonomies( $value, $current );
		default:
			$text = sanitize_text_field( $text );
			return '' === $text && ! empty( $definition['required'] ) ? $definition['default'] : $text;
	}
}

/**
 * Puts lines in alphabetical order. Opening marks such as “¡” or “¿”, accents
 * and capitals do not count.
 *
 * @param string $text Lines.
 */
function pknife_sort_lines( $text ) {
	$keys = array();
	foreach ( array_filter( array_map( 'trim', explode( "\n", $text ) ), 'strlen' ) as $line ) {
		$plain  = html_entity_decode( wp_strip_all_tags( $line ), ENT_QUOTES, 'UTF-8' );
		$keys[] = array( preg_replace( '/^[^\p{L}\p{N}]+/u', '', $plain ), $line );
	}
	$collator = class_exists( 'Collator' ) ? new Collator( get_locale() ) : null;
	usort( $keys, fn( $a, $b ) => $collator ? $collator->compare( $a[0], $b[0] ) : strnatcasecmp( remove_accents( $a[0] ), remove_accents( $b[0] ) ) );
	return implode( "\n", array_column( $keys, 1 ) );
}

/**
 * Cleans the whole form.
 *
 * @param mixed $input Submitted settings.
 * @return array
 */
function pknife_sanitize( $input ) {
	$saved = (array) get_option( 'pknife_settings', array() );
	// Only our form sends this mark. Without it, a missing box does not mean "off".
	if ( ! is_array( $input ) || empty( $input['_form'] ) ) {
		return is_array( $input ) ? $input : $saved;
	}
	$clean = array();
	foreach ( pknife_schema() as $module => $definition ) {
		$sent             = (array) ( $input[ $module ] ?? array() );
		$clean[ $module ] = array( 'on' => empty( $sent['on'] ) ? 0 : 1 );
		foreach ( $definition['fields'] as $field => $field_definition ) {
			$clean[ $module ][ $field ] = pknife_clean( $field_definition, $sent[ $field ] ?? null, pknife_get( $module, $field ) );
			// A text left as it came is not saved, so that each reader sees it in the language of the site and not in the one of whoever saved.
			if ( in_array( $field_definition['type'], array( 'text', 'textarea' ), true ) && '' !== $field_definition['default'] && $clean[ $module ][ $field ] === $field_definition['default'] ) {
				unset( $clean[ $module ][ $field ] );
			}
		}
	}
	return $clean;
}

add_action(
	'admin_init',
	fn() => register_setting(
		'pknife',
		'pknife_settings',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'pknife_sanitize',
		)
	)
);

/**
 * After a change: rebuild the URLs and empty the page cache.
 */
function pknife_settings_changed() {
	delete_option( 'rewrite_rules' );
	do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions
}
add_action( 'add_option_pknife_settings', 'pknife_settings_changed' );
add_action( 'update_option_pknife_settings', 'pknife_settings_changed' );

add_action( 'admin_menu', fn() => add_options_page( 'Pocket Knife', 'Pocket Knife', 'manage_options', 'pocket-knife', 'pknife_screen' ) );

/**
 * Address of one of the tabs of the page.
 *
 * @param string $tab Tab name, empty for the settings.
 */
function pknife_url( $tab = '' ) {
	return admin_url( 'options-general.php?page=pocket-knife' . ( $tab ? "&tab=$tab" : '' ) );
}

/**
 * Tabs of the page: name => label, function that prints it, icon and description. The ones of
 * a function that is switched off are left out.
 *
 * @return array[]
 */
function pknife_tabs() {
	return array_filter(
		array(
			''           => array( __( 'Functions', 'pocket-knife' ), 'pknife_page', 'admin-settings', __( 'Switch the functions on and off, and configure them', 'pocket-knife' ) ),
			'views'      => array( __( 'Views', 'pocket-knife' ), 'pknife_views_page', 'visibility', __( 'See and import views', 'pocket-knife' ) ),
			'shortcodes' => array( __( 'Shortcodes', 'pocket-knife' ), 'pknife_shortcode_page', 'shortcode', __( 'See the shortcodes', 'pocket-knife' ) ),
			'thumbnails' => array( __( 'Thumbnails', 'pocket-knife' ), 'pknife_thumbnails_page', 'images-alt2', __( 'Regenerate the thumbnails', 'pocket-knife' ) ),
		),
		fn( $tab ) => function_exists( $tab[1] )
	);
}

/**
 * Name of the tab being seen.
 */
function pknife_tab() {
	$tab = sanitize_key( $_GET['tab'] ?? '' ); // phpcs:ignore WordPress.Security.NonceVerification
	return isset( pknife_tabs()[ $tab ] ) ? $tab : '';
}

/**
 * Prints the page with the current tab.
 */
function pknife_screen() {
	$tabs    = pknife_tabs();
	$current = pknife_tab();
	echo '<div class="pknife-screen"><header class="pknife-top"><h1>Pocket Knife</h1><span class="pknife-version">' . esc_html( PKNIFE_VERSION ) . '</span></header>';
	if ( count( $tabs ) > 1 ) {
		echo '<nav class="pknife-nav" aria-label="Pocket Knife"><ul>';
		foreach ( $tabs as $name => $tab ) {
			echo '<li><a' . ( $name === $current ? ' aria-current="page"' : '' ) . ' href="' . esc_url( pknife_url( $name ) ) . '" title="' . esc_attr( $tab[3] ) . '"><span class="dashicons dashicons-' . esc_attr( $tab[2] ) . '" aria-hidden="true"></span> ' . esc_html( $tab[0] ) . '</a></li>';
		}
		echo '</ul></nav>';
	}
	// WordPress moves the notices after this line.
	echo '<div class="pknife-body"><hr class="wp-header-end">';
	if ( '' === $current ) {
		pknife_page();
	} else {
		echo '<div class="pknife-panel pknife-panel-tab">';
		$tabs[ $current ][1]();
		echo '</div>';
	}
	echo '</div></div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'settings_page_pocket-knife' === $hook ) {
			wp_enqueue_style( 'pknife-admin', PKNIFE_URL . 'assets/admin.css', array(), PKNIFE_VERSION );
			if ( '' === pknife_tab() ) {
				pknife_media_field_assets();
			}
		}
	}
);

add_filter(
	'plugin_action_links_' . plugin_basename( PKNIFE_DIR . 'pocket-knife.php' ),
	function ( $links ) {
		array_unshift( $links, '<a href="' . esc_url( pknife_url() ) . '">' . esc_html__( 'Settings', 'pocket-knife' ) . '</a>' );
		return $links;
	}
);

/**
 * Loads the media library picker used by the image fields.
 */
function pknife_media_field_assets() {
	wp_enqueue_media();
	wp_enqueue_script( 'pknife-media-field', PKNIFE_URL . 'assets/media-field.js', array( 'media-editor' ), PKNIFE_VERSION, true );
	wp_localize_script( 'pknife-media-field', 'pknifeMediaField', array( 'title' => __( 'Choose image', 'pocket-knife' ), 'button' => __( 'Use this image', 'pocket-knife' ) ) );
}

/**
 * Image picker.
 *
 * @param string $name  Field name.
 * @param string $id    Field ID.
 * @param int    $value Attachment ID.
 */
function pknife_media_field( $name, $id, $value ) {
	$image = $value ? wp_get_attachment_image( $value, 'medium', false, array( 'style' => 'max-width:200px;height:auto' ) ) : '';
	return '<span class="pknife-media"><span class="pknife-media-preview" style="display:block">' . $image . '</span>'
		. '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . ( $value ? (int) $value : '' ) . '">'
		. '<button type="button" class="button pknife-media-pick" id="' . esc_attr( $id ) . '">' . esc_html__( 'Choose image', 'pocket-knife' ) . '</button> '
		. '<button type="button" class="button pknife-media-clear"' . ( $value ? '' : ' hidden' ) . '>' . esc_html__( 'Remove image', 'pocket-knife' ) . '</button></span>';
}

/**
 * Control of one field.
 *
 * @param string $module     Module name.
 * @param string $field      Field name.
 * @param array  $definition Field definition.
 */
function pknife_control( $module, $field, $definition ) {
	$value = pknife_get( $module, $field );
	$name  = "pknife_settings[$module][$field]";
	$id    = "pknife-$module-$field";
	$attrs = ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"';
	switch ( $definition['type'] ) {
		case 'checks':
			$html = '';
			foreach ( $definition['options'] as $option => $label ) {
				$html .= '<label class="pknife-option"><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $option ) . '"' . checked( in_array( $option, (array) $value, true ), true, false ) . '> ' . esc_html( $label ) . '</label>';
			}
			return $html;
		case 'select':
			$html = '';
			foreach ( $definition['options'] as $option => $label ) {
				$html .= '<option value="' . esc_attr( $option ) . '"' . selected( $value, $option, false ) . '>' . esc_html( $label ) . '</option>';
			}
			return "<select$attrs>$html</select>";
		case 'number':
			return "<input type=\"number\" class=\"small-text\"$attrs value=\"" . (int) $value . '" min="' . (int) $definition['min'] . '" max="' . (int) $definition['max'] . '">';
		case 'lines':
		case 'textarea':
			return '<textarea class="large-text" rows="' . (int) ( $definition['rows'] ?? 3 ) . "\"$attrs>" . esc_textarea( $value ) . '</textarea>';
		case 'code':
			return "<textarea class=\"large-text code\" rows=\"5\" spellcheck=\"false\"$attrs" . ( current_user_can( 'unfiltered_html' ) ? '' : ' disabled' ) . '>' . esc_textarea( $value ) . '</textarea>';
		case 'color':
			return "<input type=\"color\"$attrs value=\"" . esc_attr( $value ) . '">';
		case 'date':
			return "<input type=\"datetime-local\"$attrs value=\"" . esc_attr( $value ) . '">';
		case 'image':
			return pknife_media_field( $name, $id, (int) $value );
		default:
			return "<input type=\"text\" class=\"regular-text\"$attrs value=\"" . esc_attr( $value ) . '">';
	}
}

/**
 * Prints the page.
 */
function pknife_page() {
	$groups = array();
	foreach ( pknife_schema() as $module => $definition ) {
		$groups[ $definition['group'] ][ $module ] = $definition;
	}
	// phpcs:disable WordPress.Security.EscapeOutput -- escaped here and in pknife_control().
	echo '<div class="pknife-settings">';
	echo '<p class="pknife-intro">' . esc_html__( 'Switch on only what you need. Changes are applied when you save.', 'pocket-knife' ) . '</p><form method="post" action="options.php">';
	settings_fields( 'pknife' );
	echo '<input type="hidden" name="pknife_settings[_form]" value="1">';
	foreach ( $groups as $group => $modules ) {
		$on = count( array_filter( array_keys( $modules ), 'pknife_on' ) );
		/* translators: 1: number of functions switched on, 2: number of functions. */
		echo '<section class="pknife-panel"><h2>' . esc_html( $group ) . ' <span class="pknife-count">' . esc_html( sprintf( __( '%1$d of %2$d on', 'pocket-knife' ), $on, count( $modules ) ) ) . '</span></h2>';
		foreach ( $modules as $module => $definition ) {
			$original = PKNIFE_MODULES[ $module ][1] ?? '';
			$blocked  = $original && pknife_plugin_running( $original );
			echo '<section class="pknife-card"><span class="pknife-icon dashicons dashicons-' . esc_attr( $definition['icon'] ) . '" aria-hidden="true"></span><label class="pknife-switch"><strong>' . esc_html( $definition['title'] ) . '</strong> <input type="checkbox" role="switch" name="' . esc_attr( "pknife_settings[$module][on]" ) . '" value="1"' . checked( pknife_on( $module ), true, false ) . ' aria-describedby="' . esc_attr( "pknife-$module-text" ) . '"></label>';
			echo '<p id="' . esc_attr( "pknife-$module-text" ) . '">' . esc_html( $definition['text'] ) . '</p>';
			if ( $blocked ) {
				$data = get_file_data( WP_PLUGIN_DIR . '/' . $original, array( 'name' => 'Plugin Name' ) );
				/* translators: %s: name of another plugin. */
				echo '<p class="pknife-warning">' . esc_html( sprintf( __( 'To use this function, first deactivate the plugin “%s”, which does the same.', 'pocket-knife' ), $data['name'] ) ) . '</p>';
			}
			if ( $definition['fields'] ) {
				echo '<details><summary>' . esc_html__( 'Configure', 'pocket-knife' ) . '</summary>';
				foreach ( $definition['fields'] as $field => $field_definition ) {
					$help = empty( $field_definition['help'] ) ? '' : '<p class="description">' . esc_html( $field_definition['help'] ) . '</p>';
					if ( 'check' === $field_definition['type'] ) {
						echo '<div class="pknife-field"><label><input type="checkbox" name="' . esc_attr( "pknife_settings[$module][$field]" ) . '" value="1"' . checked( (bool) pknife_get( $module, $field ), true, false ) . '> ' . esc_html( $field_definition['label'] ) . '</label>' . $help . '</div>';
					} elseif ( 'taxonomies' === $field_definition['type'] ) {
						echo pknife_taxonomies_control( "pknife_settings[$module][$field]", pknife_get( $module, $field ) );
					} elseif ( 'checks' === $field_definition['type'] ) {
						echo '<fieldset class="pknife-field"><legend>' . esc_html( $field_definition['label'] ) . '</legend>' . pknife_control( $module, $field, $field_definition ) . $help . '</fieldset>';
					} else {
						echo '<div class="pknife-field"><label class="pknife-label" for="' . esc_attr( "pknife-$module-$field" ) . '">' . esc_html( $field_definition['label'] ) . '</label>' . pknife_control( $module, $field, $field_definition ) . $help . '</div>';
					}
				}
				echo '</details>';
			}
			if ( isset( $definition['link'] ) ) {
				$url = '?' === $definition['link'][0][0] ? home_url( '/' . $definition['link'][0] ) : admin_url( $definition['link'][0] );
				echo '<p class="pknife-link"><a href="' . esc_url( $url ) . '">' . esc_html( $definition['link'][1] ) . '</a></p>';
			}
			echo '</section>';
		}
		echo '</section>';
	}
	echo '<div class="pknife-save">' . get_submit_button( __( 'Save changes', 'pocket-knife' ), 'primary', 'submit', false ) . '</div></form></div>';
	// phpcs:enable
}
