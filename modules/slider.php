<?php
/**
 * Image sliders, [pocket_slider]. All of them work without JavaScript, except
 * the line of "compare", which shows both images side by side without it.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Designs offered.
 *
 * @return array<string, string>
 */
function pknife_slider_styles() {
	return array(
		'strip'   => __( 'Strip that scrolls sideways', 'pocket-knife' ),
		'arrows'  => __( 'One image at a time, with arrows', 'pocket-knife' ),
		'fade'    => __( 'One image at a time, fading into the next', 'pocket-knife' ),
		'thumbs'  => __( 'One large image, with thumbnails to choose', 'pocket-knife' ),
		'cards'   => __( 'Several images at once', 'pocket-knife' ),
		'compare' => __( 'Before and after: two images and a line to move', 'pocket-knife' ),
	);
}

function pknife_sc_slider( $atts ) {
	$atts = shortcode_atts(
		array(
			'source' => '',
			'style'  => 'strip',
			'width'  => '600',
			'height' => '300',
			'title'  => 'yes',
			'class'  => '',
		),
		$atts,
		'pocket_slider'
	);
	if ( ! preg_match( '/media:\s*([\d,\s]+)/', $atts['source'], $match ) ) {
		return '';
	}
	$style  = isset( pknife_slider_styles()[ $atts['style'] ] ) ? $atts['style'] : 'strip';
	$images = array();
	foreach ( wp_parse_id_list( $match[1] ) as $id ) {
		$title = trim( (string) get_the_title( $id ) );
		$alt   = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		$image = wp_get_attachment_image( $id, 'large', false, array( 'alt' => '' !== $alt ? $alt : $title ) );
		if ( $image ) {
			$images[] = array( $id, $image, 'yes' === $atts['title'] && '' !== $title ? '<figcaption class="pknife-slider-slide-title">' . esc_html( $title ) . '</figcaption>' : '' );
		}
	}
	$count = count( $images );
	if ( ! $count ) {
		return '';
	}
	// One image has nothing to move to, and the comparison needs two.
	if ( 1 === $count || ( 'compare' === $style && 2 !== $count ) ) {
		$style = 'strip';
	}
	$width  = max( 1, absint( $atts['width'] ) );
	$height = max( 1, absint( $atts['height'] ) );
	$open   = ' class="' . esc_attr( trim( "pknife-slider pknife-slider-$style " . $atts['class'] ) ) . '" role="group" aria-label="' . esc_attr__( 'Image gallery', 'pocket-knife' ) . '" style="--pknife-width:' . $width . 'px;--pknife-ratio:' . $width . '/' . $height;
	$html   = '';

	if ( 'compare' === $style ) {
		foreach ( $images as $image ) {
			$html .= '<figure class="pknife-slider-slide">' . $image[1] . $image[2] . '</figure>';
		}
		wp_enqueue_script( 'pknife-compare', PKNIFE_URL . 'assets/compare.js', array(), PKNIFE_VERSION, array( 'strategy' => 'defer', 'in_footer' => true ) );
		return "<div$open\">$html" . '<input type="range" min="0" max="100" value="50" aria-label="' . esc_attr__( 'How much of each image is seen', 'pocket-knife' ) . '" hidden></div>';
	}

	if ( ! in_array( $style, array( 'arrows', 'fade', 'thumbs' ), true ) ) {
		foreach ( $images as $image ) {
			$html .= '<figure class="pknife-slider-slide">' . $image[1] . $image[2] . '</figure>';
		}
		return "<div$open\" tabindex=\"0\">$html</div>";
	}

	// Each image goes with its own radio button, and the style sheet shows the chosen one.
	$name  = wp_unique_id( 'pknife-slider-' );
	$arrow = fn( $to, $class, $text, $sign ) => '<label class="pknife-slider-' . $class . '" for="' . $name . '-' . $to . '" title="' . esc_attr( $text ) . '"><span class="screen-reader-text">' . esc_html( $text ) . '</span><span aria-hidden="true">' . $sign . '</span></label>';
	foreach ( $images as $n => $image ) {
		/* translators: 1: number of the image, 2: number of images. */
		$label = sprintf( __( 'Image %1$d of %2$d', 'pocket-knife' ), $n + 1, $count );
		$html .= '<div class="pknife-slider-item"><figure class="pknife-slider-slide">' . $image[1] . $image[2]
			. $arrow( ( $n ?: $count ) - 1, 'prev', __( 'Previous image', 'pocket-knife' ), '‹' ) . $arrow( ( $n + 1 ) % $count, 'next', __( 'Next image', 'pocket-knife' ), '›' ) . '</figure>'
			. '<label class="pknife-slider-dot" title="' . esc_attr( $label ) . '"><input type="radio" name="' . $name . '" id="' . $name . '-' . $n . '" aria-label="' . esc_attr( $label ) . '"' . checked( $n, 0, false ) . '>'
			. ( 'thumbs' === $style ? wp_get_attachment_image( $image[0], 'thumbnail', false, array( 'alt' => '', 'loading' => 'lazy' ) ) : '' ) . '</label></div>';
	}
	return "<div$open;--pknife-dots:" . min( $count, 'thumbs' === $style ? 6 : 12 ) . "\">$html</div>";
}
