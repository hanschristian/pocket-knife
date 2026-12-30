<?php
/**
 * Enlarged images without JavaScript. Each image linked to its large file gets
 * a panel at the end of the page, shown with CSS :target. The large files are
 * only downloaded when their panel is opened, and "back" closes it.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Panels to print in the footer.
 *
 * @param array|null $add Image to add: src, alt, caption.
 * @return array[]
 */
function pknife_lightbox_images( $add = null ) {
	static $images = array();
	if ( null !== $add ) {
		$images[] = $add;
	}
	return $images;
}

// After the shortcodes, so galleries are included.
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! pknife_is_main_content( array( 'post', 'page' ) ) ) {
			return $content;
		}
		return preg_replace_callback(
			'~<a\s([^>]*)>(\s*<img\b[^>]*>\s*(?:<br\s*/?>\s*)*)</a>(?=(?:\s*</?(?:div|dt|br|p)\b[^>]*>)*\s*<(figcaption|p|dd|div)\b[^>]*wp-caption-text[^>]*>(.*?)</\3>)?~is',
			function ( $match ) {
				if ( ! preg_match( '/\bhref\s*=\s*(["\'])([^"\']+\.(?:jpe?g|png|gif|webp|avif)(?:\?[^"\']*)?)\1/i', $match[1], $href ) ) {
					return $match[0];
				}
				preg_match( '/\balt\s*=\s*(["\'])(.*?)\1/is', $match[2], $alt );
				$number = count(
					pknife_lightbox_images(
						array(
							'src'     => html_entity_decode( $href[2], ENT_QUOTES, 'UTF-8' ),
							'alt'     => html_entity_decode( $alt[2] ?? '', ENT_QUOTES, 'UTF-8' ),
							'caption' => trim( wp_strip_all_tags( $match[4] ?? '' ) ),
						)
					)
				);
				$attributes = str_replace( $href[0], 'href="#pknife-image-' . $number . '"', $match[1] );
				$attributes = preg_replace( '/\s*\b(?:id|target|rel)\s*=\s*(["\']).*?\1/is', '', $attributes );
				$attributes = preg_match( '/\bclass\s*=\s*(["\'])/i', $attributes ) ? preg_replace( '/\bclass\s*=\s*(["\'])/i', '$0pknife-zoom ', $attributes, 1 ) : $attributes . ' class="pknife-zoom"';
				return '<a id="pknife-thumbnail-' . $number . '" ' . trim( $attributes ) . '>' . $match[2] . '</a>';
			},
			$content
		) ?? $content;
	},
	40
);

add_action(
	'wp_footer',
	function () {
		$images = pknife_lightbox_images();
		$total  = count( $images );
		foreach ( $images as $index => $image ) {
			$number = $index + 1;
			$close  = '#pknife-thumbnail-' . $number;
			$browse = $total > 1 && pknife_get( 'lightbox', 'browse' );
			echo '<div class="pknife-lightbox" id="pknife-image-' . (int) $number . '" role="dialog" aria-label="' . esc_attr__( 'Enlarged image', 'pocket-knife' ) . '">'
				. '<a class="pknife-lightbox-back" href="' . esc_attr( $close ) . '" tabindex="-1" aria-hidden="true"></a>'
				. '<figure><img loading="lazy" decoding="async" src="' . esc_url( $image['src'] ) . '" alt="' . esc_attr( $image['alt'] ) . '">'
				. ( '' !== $image['caption'] && pknife_get( 'lightbox', 'captions' ) ? '<figcaption>' . esc_html( html_entity_decode( $image['caption'], ENT_QUOTES, 'UTF-8' ) ) . '</figcaption>' : '' ) . '</figure>'
				. '<a class="pknife-lightbox-close" href="' . esc_attr( $close ) . '" aria-label="' . esc_attr__( 'Close', 'pocket-knife' ) . '">×</a>'
				. ( $browse && $number > 1 ? '<a class="pknife-lightbox-prev" href="#pknife-image-' . (int) ( $number - 1 ) . '" aria-label="' . esc_attr__( 'Previous image', 'pocket-knife' ) . '">‹</a>' : '' )
				. ( $browse && $number < $total ? '<a class="pknife-lightbox-next" href="#pknife-image-' . (int) ( $number + 1 ) . '" aria-label="' . esc_attr__( 'Next image', 'pocket-knife' ) . '">›</a>' : '' )
				. '</div>';
		}
	}
);
