<?php
/**
 * Random phrases: a list in the settings, one phrase per line, and one of them
 * at random wherever it is wanted.
 */

defined( 'ABSPATH' ) || exit;

/**
 * One of the phrases, at random. For templates:
 * <?php if ( function_exists( 'pknife_random_phrase' ) ) { echo wp_kses_post( pknife_random_phrase() ); } ?>
 */
function pknife_random_phrase() {
	$phrases = array_values( array_filter( array_map( 'trim', explode( "\n", (string) pknife_get( 'phrases', 'items' ) ) ), 'strlen' ) );
	return $phrases ? wp_kses_post( $phrases[ array_rand( $phrases ) ] ) : '';
}

// [pocket_random_phrase]
add_shortcode(
	'pocket_random_phrase',
	function () {
		$phrase = pknife_random_phrase();
		return '' === $phrase ? '' : '<span class="pknife-phrase">' . $phrase . '</span>';
	}
);
