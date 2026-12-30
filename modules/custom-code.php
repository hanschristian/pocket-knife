<?php
/**
 * Code added to every page by an administrator.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput -- printing raw code is the purpose; only users with unfiltered_html can save it.
add_action( 'wp_head', fn() => print( pknife_get( 'custom-code', 'head' ) . "\n" ) );
add_action( 'wp_footer', fn() => print( pknife_get( 'custom-code', 'footer' ) . "\n" ) );
