<?php
/**
 * Video player: [pknife_video url="..."]. It is the player of the browser, so
 * it needs no JavaScript.
 */

defined( 'ABSPATH' ) || exit;

add_shortcode( 'pknife_video', 'pknife_video' );

/**
 * Prints a video.
 *
 * @param array|string $atts Shortcode attributes.
 */
function pknife_video( $atts ) {
	$atts = shortcode_atts(
		array(
			'url'      => '',
			'webm'     => '',
			'ogv'      => '',
			'poster'   => '',
			'width'    => '',
			'controls' => 'true',
			'autoplay' => 'false',
			'loop'     => 'false',
			'muted'    => '',
			'preload'  => pknife_get( 'video', 'preload' ),
			'caption'  => '',
			'class'    => '',
		),
		$atts,
		'pknife_video'
	);
	$yes     = fn( $value ) => in_array( strtolower( (string) $value ), array( 'true', 'yes', '1' ), true );
	$sources = '';
	foreach ( array( 'webm', 'url', 'ogv' ) as $field ) {
		$url = esc_url( $atts[ $field ] );
		if ( $url ) {
			$path     = (string) wp_parse_url( $atts[ $field ], PHP_URL_PATH );
			$type     = array(
				'm3u8' => 'application/vnd.apple.mpegurl',
				'webm' => 'video/webm',
				'ogv'  => 'video/ogg',
				'mp4'  => 'video/mp4',
				'm4v'  => 'video/mp4',
			)[ strtolower( pathinfo( $path, PATHINFO_EXTENSION ) ) ] ?? '';
			$sources .= '<source src="' . $url . '"' . ( $type ? ' type="' . $type . '"' : '' ) . '>';
		}
	}
	if ( '' === $sources ) {
		return current_user_can( 'edit_posts' ) ? '<p>' . esc_html__( 'This video has no address.', 'pocket-knife' ) . '</p>' : '';
	}
	$autoplay = $yes( $atts['autoplay'] );
	// Browsers only start a video by themselves if it has no sound.
	$muted   = '' === $atts['muted'] ? $autoplay : $yes( $atts['muted'] );
	$preload = in_array( $atts['preload'], array( 'none', 'metadata', 'auto' ), true ) ? $atts['preload'] : 'metadata';
	$width   = absint( $atts['width'] );
	$html    = '<video class="' . esc_attr( trim( 'pknife-video ' . $atts['class'] ) ) . '" playsinline preload="' . $preload . '"'
		. ( $yes( $atts['controls'] ) ? ' controls' : '' )
		. ( $autoplay ? ' autoplay' : '' )
		. ( $yes( $atts['loop'] ) ? ' loop' : '' )
		. ( $muted ? ' muted' : '' )
		. ( pknife_get( 'video', 'download' ) ? '' : ' controlslist="nodownload"' )
		. ( $atts['poster'] ? ' poster="' . esc_url( $atts['poster'] ) . '"' : '' )
		. ' style="width:100%;height:auto' . ( $width ? ";max-width:{$width}px" : '' ) . '">' . $sources . '</video>';
	return '' === $atts['caption'] ? $html : '<figure class="pknife-video-figure">' . $html . '<figcaption class="wp-caption-text">' . wp_kses_post( $atts['caption'] ) . '</figcaption></figure>';
}
