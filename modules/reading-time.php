<?php
/**
 * Reading time: shortcode [pknife_reading_time] and pknife_reading_time() for themes.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Minutes it takes to read a post.
 *
 * @param int|null $post_id Post ID, defaults to the current one.
 */
function pknife_reading_time( $post_id = null ) {
	$text  = wp_strip_all_tags( strip_shortcodes( (string) get_post_field( 'post_content', $post_id ?: get_the_ID() ) ) );
	$words = preg_match_all( '/[\p{L}\p{N}]+(?:[\'’.,-][\p{L}\p{N}]+)*/u', $text );
	return max( 1, (int) ceil( (int) $words / pknife_get( 'reading-time', 'speed' ) ) );
}

add_shortcode(
	'pknife_reading_time',
	function () {
		$minutes = pknife_reading_time();
		/* translators: %s: number of minutes. */
		return '<span class="pknife-reading-time">' . esc_html( sprintf( _n( '%s minute read', '%s minutes read', $minutes, 'pocket-knife' ), number_format_i18n( $minutes ) ) ) . '</span>';
	}
);
