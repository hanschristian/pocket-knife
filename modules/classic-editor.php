<?php
/**
 * Classic editor and classic widgets, without block styles on the front end.
 * Replaces Disable Gutenberg.
 */

defined( 'ABSPATH' ) || exit;

add_filter(
	'use_block_editor_for_post_type',
	fn( $use, $type ) => in_array( $type, pknife_get( 'classic-editor', 'types' ), true ) ? false : $use,
	100,
	2
);
add_filter(
	'use_block_editor_for_post',
	fn( $use, $post ) => in_array( $post->post_type, pknife_get( 'classic-editor', 'types' ), true ) ? false : $use,
	100,
	2
);
if ( pknife_get( 'classic-editor', 'widgets' ) ) {
	add_filter( 'use_widgets_block_editor', '__return_false', 100 );
	add_filter( 'gutenberg_use_widgets_block_editor', '__return_false', 100 );
}

if ( ! pknife_get( 'classic-editor', 'styles' ) ) {
	return;
}

add_action(
	'wp_enqueue_scripts',
	function () {
		foreach ( array( 'wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'core-block-supports' ) as $handle ) {
			wp_dequeue_style( $handle );
		}
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
		remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
		remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	},
	100
);

// WordPress queues this one again while it renders blocks.
add_action(
	'wp_footer',
	function () {
		wp_dequeue_style( 'core-block-supports' );
	},
	5
);
