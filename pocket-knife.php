<?php
/**
 * Plugin Name:       Pocket Knife
 * Description:       The functions a blog needs in a single, light plugin: custom taxonomies, view counter, votes, share buttons, related posts, table of contents, galleries, widgets, cookie notice and more. Switch on only what you use.
 * Version:           0.10.1
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            hanschristian
 * Author URI:        https://profiles.wordpress.org/hanschristian/
 * Text Domain:       pocket-knife
 * Domain Path:       /languages
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 */

defined( 'ABSPATH' ) || exit;

define( 'PKNIFE_VERSION', '0.10.1' );
define( 'PKNIFE_DIR', plugin_dir_path( __FILE__ ) );
define( 'PKNIFE_URL', plugin_dir_url( __FILE__ ) );

// The translations that come with the plugin.
add_action( 'init', fn() => load_plugin_textdomain( 'pocket-knife', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' ), -10 );

/**
 * Whether a plugin is active and its files exist. The active list can still
 * name plugins whose folder was deleted by hand.
 *
 * @param string $plugin Plugin file relative to the plugins folder.
 */
function pknife_plugin_running( $plugin ) {
	return in_array( $plugin, (array) get_option( 'active_plugins', array() ), true )
		&& file_exists( WP_PLUGIN_DIR . '/' . $plugin );
}

/*
 * Module name => file, and the plugin it replaces. A module stays idle while
 * that plugin is still running, so the switch can be made one at a time.
 */
const PKNIFE_MODULES = array(
	'classic-editor'    => array( 'classic-editor', 'disable-gutenberg/disable-gutenberg.php' ),
	'taxonomies'        => array( 'taxonomies', 'custom-post-types/custom-post-types.php' ),
	'post-views'        => array( 'post-views', 'post-views-counter/post-views-counter.php' ),
	'shortcodes'        => array( 'shortcodes', '' ),
	'video-thumbnails'  => array( 'video-thumbnails', 'video-thumbnails/video-thumbnails.php' ),
	'widget-visibility' => array( 'widget-visibility', 'conditional-widgets/cets_conditional_widgets.php' ),
	'share'             => array( 'share', '' ),
	'related'           => array( 'related', '' ),
	'toc'               => array( 'toc', '' ),
	'reading-time'      => array( 'reading-time', '' ),
	'lightbox'          => array( 'lightbox', '' ),
	'galleries'         => array( 'galleries', '' ),
	'posts-widget'      => array( 'posts-widget', '' ),
	'categories-widget' => array( 'categories-widget', '' ),
	'coming-soon'       => array( 'coming-soon', '' ),
	'custom-code'       => array( 'custom-code', '' ),
	'svg'               => array( 'svg', 'svg-support/svg-support.php' ),
	'video'             => array( 'video', '' ),
	'editor'            => array( 'editor', 'tinymce-advanced/tinymce-advanced.php' ),
	'duplicate'         => array( 'duplicate', 'duplicate-page/duplicatepage.php' ),
	'phrases'           => array( 'phrases', '' ),
	'thumbnails'        => array( 'thumbnails', 'regenerate-thumbnails/regenerate-thumbnails.php' ),
	'post-votes'        => array( 'post-votes', '' ),
	'comment-votes'     => array( 'comment-votes', '' ),
	'comments-widget'   => array( 'comments-widget', '' ),
	'consent'           => array( 'consent', '' ),
	'more-widgets'      => array( 'more-widgets', '' ),
);

/*
 * Shortcodes of each function. While it is switched off, readers see their
 * text and not their code.
 */
const PKNIFE_SHORTCODES = array(
	'shortcodes'      => array( 'row', 'column', 'box', 'quote', 'accordion', 'spoiler', 'slider', 'posts', 'feed', 'count_posts', 'count_users', 'count_authors', 'count_comments', 'count_cats', 'count_tax', 'count_term', 'count_media', 'site_name', 'site_description', 'site_link', 'email', 'search', 'menu', 'last_update', 'today', 'year', 'first_post_date', 'years_since', 'post_title', 'post_date', 'post_modified', 'post_author', 'post_terms', 'post_comments', 'terms', 'archives' ),
	'phrases'         => array( 'random_phrase' ),
	'post-votes'      => array( 'vote' ),
	'comments-widget' => array( 'top_comments' ),
	'consent'         => array( 'privacy_choices' ),
	'video'           => array( 'video' ),
	'toc'             => array( 'toc' ),
	'reading-time'    => array( 'reading_time' ),
	'post-views'      => array( 'views', 'total_views' ),
);

require_once PKNIFE_DIR . 'modules/settings.php';
require_once PKNIFE_DIR . 'modules/taxonomies-field.php';
require_once PKNIFE_DIR . 'modules/widget-fields.php';
require_once PKNIFE_DIR . 'modules/editor-buttons.php';
require_once PKNIFE_DIR . 'modules/coming-soon-page.php';
require_once PKNIFE_DIR . 'modules/widget-names.php';

foreach ( PKNIFE_MODULES as $pknife_module => list( $pknife_file, $pknife_replaces ) ) {
	if ( $pknife_replaces && pknife_plugin_running( $pknife_replaces ) ) {
		continue;
	}
	if ( pknife_on( $pknife_module ) ) {
		require_once PKNIFE_DIR . "modules/$pknife_file.php";
	} else {
		pknife_plain_shortcodes( PKNIFE_SHORTCODES[ $pknife_module ] ?? array() );
	}
}
unset( $pknife_module, $pknife_file, $pknife_replaces );

/**
 * Registers shortcodes that are switched off: only their text is shown.
 *
 * @param string[] $tags Shortcode names, without "pocket_".
 */
function pknife_plain_shortcodes( $tags ) {
	foreach ( $tags as $tag ) {
		add_shortcode( "pocket_$tag", fn( $atts, $content = null ) => do_shortcode( (string) $content ) );
	}
}

// Styles of the public side, shared by every function that needs them.
add_action( 'wp_enqueue_scripts', fn() => wp_enqueue_style( 'pocket-knife', PKNIFE_URL . 'assets/front.css', array(), PKNIFE_VERSION ), 200 );

/*
 * Rewrite rules are rebuilt on the next request, once every module is loaded,
 * so the addresses of the taxonomies keep working whichever plugin is switched on or off.
 */
register_activation_hook(
	__FILE__,
	function () {
		delete_option( 'rewrite_rules' );
	}
);

/**
 * Whether the content being filtered is the post or page being read, and not
 * the excerpt or the content of another post shown inside it.
 *
 * @param string|string[] $types Post types.
 */
function pknife_is_main_content( $types ) {
	return is_singular( $types ) && in_the_loop() && is_main_query() && ! doing_filter( 'get_the_excerpt' )
		&& get_the_ID() === get_queried_object_id() && ! post_password_required();
}
