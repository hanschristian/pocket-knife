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
	'shortcodes'     => array( 'tags' => array( 'columns', 'box', 'quote', 'accordion', 'slider', 'posts', 'feed' ) ),
	'post-views'     => array(
		'types'  => array( 'post', 'page' ),
		'column' => 1,
	),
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
 * date, image, code, taxonomies.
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
	$write   = __( 'Writing', 'pocket-knife' );
	$entries = __( 'Entries', 'pocket-knife' );
	$images  = __( 'Images', 'pocket-knife' );
	$site    = __( 'Site', 'pocket-knife' );
	$list    = array(
		'classic-editor'    => array(
			'group'  => $write,
			'title'  => __( 'Classic editor', 'pocket-knife' ),
			'text'   => __( 'Uses the classic editor instead of the block editor.', 'pocket-knife' ),
			'fields' => array(
				'types'   => array( 'type' => 'checks', 'label' => __( 'Use it in', 'pocket-knife' ), 'options' => $types, 'default' => array( 'post', 'page' ) ),
				'widgets' => $yes( __( 'Also use the classic widgets screen', 'pocket-knife' ) ),
				'styles'  => $yes( __( 'Do not load the block editor styles on the site', 'pocket-knife' ), __( 'Leave it unchecked if any of your pages is made with blocks.', 'pocket-knife' ) ),
			),
		),
		'taxonomies'        => array(
			'group'  => $write,
			'title'  => __( 'Custom taxonomies', 'pocket-knife' ),
			'text'   => __( 'Your own ways to classify the entries, besides categories and tags: brands, places, people… If you switch it off, their pages disappear from the site, but the data is kept.', 'pocket-knife' ),
			'fields' => array(
				'items' => array( 'type' => 'taxonomies', 'label' => __( 'Taxonomies', 'pocket-knife' ), 'default' => array() ),
			),
		),
		'video-thumbnails'  => array(
			'group'  => $write,
			'title'  => __( 'Video thumbnails', 'pocket-knife' ),
			'text'   => __( 'Sets the image of the video as the featured image of the posts that have none. The image is requested from the video service and saved in your media library.', 'pocket-knife' ),
			'fields' => array(
				'auto'    => $yes( __( 'Do it automatically when publishing', 'pocket-knife' ), __( 'You can also do it by hand: select the posts in the list and choose “Set video image” in the bulk actions.', 'pocket-knife' ) ),
				'sources' => array( 'type' => 'checks', 'label' => __( 'Services', 'pocket-knife' ), 'options' => array( 'youtube' => 'YouTube', 'vimeo' => 'Vimeo', 'dailymotion' => 'Dailymotion' ), 'default' => array( 'youtube', 'vimeo', 'dailymotion' ) ),
			),
		),
		'video'             => array(
			'group'  => $write,
			'title'  => __( 'Video player', 'pocket-knife' ),
			'text'   => __( 'Puts videos in the entries with [pknife_video url="…"]. It uses the player of the browser, so it loads no JavaScript.', 'pocket-knife' ),
			'fields' => array(
				'preload'  => array( 'type' => 'select', 'label' => __( 'Before pressing play, load', 'pocket-knife' ), 'options' => array( 'none' => __( 'Nothing', 'pocket-knife' ), 'metadata' => __( 'Only the length and the first image', 'pocket-knife' ), 'auto' => __( 'Whatever the browser decides', 'pocket-knife' ) ), 'default' => 'metadata' ),
				'download' => $yes( __( 'Show the download option in the browsers that have it', 'pocket-knife' ) ),
			),
		),
		'shortcode-list'    => array(
			'group'  => $write,
			'title'  => __( 'Insert shortcodes', 'pocket-knife' ),
			'text'   => __( 'A button in the classic editor to insert the shortcodes of this plugin, and a page with all of them and their description.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => pknife_on( 'shortcode-list' ) ? array( 'options-general.php?page=pocket-knife&tab=shortcodes', __( 'See the shortcodes', 'pocket-knife' ) ) : null,
		),
		'shortcodes'        => array(
			'group'  => $write,
			'title'  => __( 'Design shortcodes', 'pocket-knife' ),
			'text'   => __( 'Pieces to compose the entries. If you switch one off, its content is still shown, but without the design.', 'pocket-knife' ),
			'fields' => array(
				'tags' => array(
					'type'    => 'checks',
					'label'   => __( 'Available', 'pocket-knife' ),
					'options' => array(
						'columns'   => __( 'Columns: [pknife_row] and [pknife_column]', 'pocket-knife' ),
						'box'       => __( 'Box with a title: [pknife_box]', 'pocket-knife' ),
						'quote'     => __( 'Quote: [pknife_quote]', 'pocket-knife' ),
						'accordion' => __( 'Collapsible texts: [pknife_accordion] and [pknife_spoiler]', 'pocket-knife' ),
						'slider'    => __( 'Image slider: [pknife_slider]', 'pocket-knife' ),
						'posts'     => __( 'List of entries: [pknife_posts]', 'pocket-knife' ),
						'feed'      => __( 'Headlines from another site: [pknife_feed]', 'pocket-knife' ),
					),
					'default' => PKNIFE_EARLY['shortcodes']['tags'],
				),
			),
		),
		'blog-stats'        => array(
			'group'  => $write,
			'title'  => __( 'Site data', 'pocket-knife' ),
			'text'   => __( 'Shortcodes that write up-to-date data in any text: name of the site, last update, number of entries, comments or terms, lists of posts and more. “Insert shortcodes” shows them all.', 'pocket-knife' ),
			'fields' => array(
				'separator' => $yes( __( 'Separate the thousands', 'pocket-knife' ) ),
			),
		),

		'post-views'        => array(
			'group'  => $entries,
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
			'title'  => __( 'Share buttons', 'pocket-knife' ),
			'text'   => __( 'Links to share each post, without code from the social networks.', 'pocket-knife' ),
			'fields' => array(
				'title'    => array( 'type' => 'text', 'label' => __( 'Title', 'pocket-knife' ), 'default' => __( 'Share', 'pocket-knife' ) ),
				'services' => array( 'type' => 'checks', 'label' => __( 'Buttons', 'pocket-knife' ), 'options' => array( 'fb' => 'Facebook', 'x' => 'X', 'wa' => 'WhatsApp', 'tg' => 'Telegram', 'm' => __( 'Email', 'pocket-knife' ) ), 'default' => array( 'fb', 'x', 'wa', 'tg', 'm' ) ),
				'position' => array( 'type' => 'select', 'label' => __( 'Position', 'pocket-knife' ), 'options' => array( 'after' => __( 'At the end of the post', 'pocket-knife' ), 'before' => __( 'At the beginning of the post', 'pocket-knife' ), 'both' => __( 'At the beginning and at the end', 'pocket-knife' ) ), 'default' => 'after' ),
			),
		),
		'related'           => array(
			'group'  => $entries,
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
			'title'  => __( 'Table of contents', 'pocket-knife' ),
			'text'   => __( 'A list with the headings of the entry. Use it as a widget, with the shortcode [pknife_toc] or automatically in every post.', 'pocket-knife' ),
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
			'title'  => __( 'Reading time', 'pocket-knife' ),
			'text'   => __( 'Calculates the minutes it takes to read each entry. Use the shortcode [pknife_reading_time], or let a compatible theme show it next to the date.', 'pocket-knife' ),
			'fields' => array(
				'speed' => array( 'type' => 'number', 'label' => __( 'Words per minute', 'pocket-knife' ), 'default' => 265, 'min' => 50, 'max' => 1000 ),
			),
		),

		'lightbox'          => array(
			'group'  => $images,
			'title'  => __( 'Enlarge images', 'pocket-knife' ),
			'text'   => __( 'When an image that links to its large version is clicked, it opens over the page.', 'pocket-knife' ),
			'fields' => array(
				'browse'   => $yes( __( 'Move to the previous or next image', 'pocket-knife' ) ),
				'captions' => $yes( __( 'Show the caption', 'pocket-knife' ) ),
			),
		),
		'galleries'         => array(
			'group'  => $images,
			'title'  => __( 'Special galleries', 'pocket-knife' ),
			'text'   => __( 'Two more designs for the galleries: slider and mosaic. Choose them in “Type” when you create the gallery in the classic editor.', 'pocket-knife' ),
			'fields' => array(
				'height'   => array( 'type' => 'number', 'label' => __( 'Height of the mosaic rows, in pixels', 'pocket-knife' ), 'default' => 160, 'min' => 60, 'max' => 600 ),
				'gap'      => array( 'type' => 'number', 'label' => __( 'Space between the mosaic images, in pixels', 'pocket-knife' ), 'default' => 10, 'min' => 0, 'max' => 60 ),
				'captions' => $yes( __( 'Show the captions', 'pocket-knife' ) ),
			),
		),
		'svg'               => array(
			'group'  => $images,
			'title'  => __( 'SVG images', 'pocket-knife' ),
			'text'   => __( 'Lets you upload SVG images to the media library. Each file is cleaned when it is uploaded, because an SVG can contain dangerous code. If you switch it off, the ones already uploaded are still shown.', 'pocket-knife' ),
			'fields' => array(
				'access' => array( 'type' => 'select', 'label' => __( 'Who can upload them', 'pocket-knife' ), 'options' => array( 'manage_options' => __( 'Only administrators', 'pocket-knife' ), 'edit_others_posts' => __( 'Administrators and editors', 'pocket-knife' ), 'upload_files' => __( 'Everyone who can upload files', 'pocket-knife' ) ), 'default' => 'manage_options' ),
			),
		),

		'widget-visibility' => array(
			'group'  => 'Widgets',
			'title'  => __( 'Widget visibility', 'pocket-knife' ),
			'text'   => __( 'Decide on which pages each widget appears, in the “Visibility” section of its form. If you switch it off, every widget appears everywhere.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => $widgets,
		),
		'posts-widget'      => array(
			'group'  => 'Widgets',
			'title'  => __( 'Posts with image', 'pocket-knife' ),
			'text'   => __( 'A widget with the most viewed, the latest or the most commented posts. The title, the number of posts and the design are chosen in each widget.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => $widgets,
		),
		'categories-widget' => array(
			'group'  => 'Widgets',
			'title'  => __( 'Featured categories', 'pocket-knife' ),
			'text'   => __( 'A widget with the categories and their image. The image is chosen when editing each category, and everything else in each widget.', 'pocket-knife' ),
			'fields' => array(),
			'link'   => array( 'edit-tags.php?taxonomy=category', __( 'See the categories', 'pocket-knife' ) ),
		),

		'coming-soon'       => array(
			'group'  => $site,
			'title'  => __( 'Coming soon and maintenance', 'pocket-knife' ),
			'text'   => __( 'Shows a notice page instead of the site. When you switch it on, visitors stop seeing the site.', 'pocket-knife' ),
			'fields' => array(
				'mode'    => array( 'type' => 'select', 'label' => __( 'Reason', 'pocket-knife' ), 'options' => array( 'maintenance' => __( 'Maintenance: the site will be back soon', 'pocket-knife' ), 'soon' => __( 'Coming soon: the site has not opened yet', 'pocket-knife' ) ), 'default' => 'maintenance', 'help' => __( 'In maintenance, search engines keep your pages and come back later. In “Coming soon”, they are asked not to store the notice page.', 'pocket-knife' ) ),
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
			return wp_kses_post( $text );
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
 * Tabs of the page: name => label and the function that prints it. The ones of
 * a function that is switched off are left out.
 *
 * @return array[]
 */
function pknife_tabs() {
	return array_filter(
		array(
			''           => array( __( 'Functions', 'pocket-knife' ), 'pknife_page' ),
			'views'      => array( __( 'Views', 'pocket-knife' ), 'pknife_views_page' ),
			'shortcodes' => array( 'Shortcodes', 'pknife_shortcode_page' ),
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
	echo '<div class="wrap"><h1>Pocket Knife</h1>';
	if ( count( $tabs ) > 1 ) {
		echo '<nav class="nav-tab-wrapper" aria-label="Pocket Knife">';
		foreach ( $tabs as $name => $tab ) {
			echo '<a class="nav-tab' . ( $name === $current ? ' nav-tab-active" aria-current="page' : '' ) . '" href="' . esc_url( pknife_url( $name ) ) . '">' . esc_html( $tab[0] ) . '</a>';
		}
		echo '</nav>';
	}
	$tabs[ $current ][1]();
	echo '</div>';
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'settings_page_pocket-knife' === $hook && '' === pknife_tab() ) {
			wp_enqueue_style( 'pknife-admin', PKNIFE_URL . 'assets/admin.css', array(), PKNIFE_VERSION );
			pknife_media_field_assets();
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
		case 'textarea':
			return "<textarea class=\"large-text\" rows=\"3\"$attrs>" . esc_textarea( $value ) . '</textarea>';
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
	echo '<p>' . esc_html__( 'Switch on only what you need. Changes are applied when you save.', 'pocket-knife' ) . '</p><form method="post" action="options.php">';
	settings_fields( 'pknife' );
	echo '<input type="hidden" name="pknife_settings[_form]" value="1">';
	foreach ( $groups as $group => $modules ) {
		echo '<h2>' . esc_html( $group ) . '</h2>';
		foreach ( $modules as $module => $definition ) {
			$original = PKNIFE_MODULES[ $module ][1] ?? '';
			$blocked  = $original && pknife_plugin_running( $original );
			echo '<section class="pknife-card"><label class="pknife-switch"><input type="checkbox" role="switch" name="' . esc_attr( "pknife_settings[$module][on]" ) . '" value="1"' . checked( pknife_on( $module ), true, false ) . ' aria-describedby="' . esc_attr( "pknife-$module-text" ) . '"><strong>' . esc_html( $definition['title'] ) . '</strong></label>';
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
	}
	echo '<div class="pknife-save">' . get_submit_button( __( 'Save changes', 'pocket-knife' ), 'primary', 'submit', false ) . '</div></form></div>';
	// phpcs:enable
}
