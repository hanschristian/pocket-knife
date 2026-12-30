<?php
/**
 * Plugin Name:       Pocket Knife
 * Description:       The functions a blog needs in a single, light plugin: custom taxonomies, view counter, share buttons, related posts, table of contents, galleries, widgets, maintenance page and more. Switch on only what you use.
 * Version:           0.8.2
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

define( 'PKNIFE_VERSION', '0.8.2' );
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
	'blog-stats'        => array( 'blog-stats', '' ),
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
	'shortcode-list'    => array( 'shortcode-list', '' ),
);

require_once PKNIFE_DIR . 'modules/settings.php';
require_once PKNIFE_DIR . 'modules/taxonomies-field.php';
require_once PKNIFE_DIR . 'modules/widget-fields.php';
require_once PKNIFE_DIR . 'modules/coming-soon-page.php';

foreach ( PKNIFE_MODULES as $pknife_module => list( $pknife_file, $pknife_replaces ) ) {
	if ( $pknife_replaces && pknife_plugin_running( $pknife_replaces ) ) {
		continue;
	}
	if ( pknife_on( $pknife_module ) ) {
		require_once PKNIFE_DIR . "modules/$pknife_file.php";
	} elseif ( 'shortcodes' === $pknife_module ) {
		pknife_plain_shortcodes( array( 'pknife_row', 'pknife_column', 'pknife_box', 'pknife_quote', 'pknife_accordion', 'pknife_spoiler', 'pknife_slider', 'pknife_posts', 'pknife_feed' ) );
	} elseif ( 'blog-stats' === $pknife_module ) {
		pknife_plain_shortcodes( array( 'pknife_count_posts', 'pknife_count_users', 'pknife_count_comments', 'pknife_count_cats', 'pknife_count_tax', 'pknife_count_media' ) );
	}
}
unset( $pknife_module, $pknife_file, $pknife_replaces );

/**
 * Registers shortcodes that are switched off, so that readers see their text
 * and not the code.
 *
 * @param string[] $tags Shortcode names.
 */
function pknife_plain_shortcodes( $tags ) {
	foreach ( $tags as $tag ) {
		add_shortcode( $tag, fn( $atts, $content = null ) => do_shortcode( (string) $content ) );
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
