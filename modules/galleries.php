<?php
/**
 * Two more designs for the [gallery] shortcode, without JavaScript:
 * type="slider" and type="justified".
 */

defined( 'ABSPATH' ) || exit;

/**
 * Designs offered.
 *
 * @return array<string, string>
 */
function pknife_gallery_types() {
	return array(
		'slider'    => __( 'Slider', 'pocket-knife' ),
		'justified' => __( 'Mosaic', 'pocket-knife' ),
	);
}

// After Powerkit (10), which empties the galleries whose type it does not know.
add_filter(
	'post_gallery',
	function ( $output, $attr, $instance ) {
		$type = $attr['type'] ?? $attr['layout'] ?? '';
		if ( ! is_string( $type ) || ! in_array( $type, array( 'slider', 'justified' ), true ) || is_feed() ) {
			return in_array( $type, array( 'slider', 'justified' ), true ) ? '' : $output;
		}
		$atts  = shortcode_atts(
			array(
				'order'   => 'ASC',
				'orderby' => 'menu_order ID',
				'id'      => get_the_ID(),
				'size'    => 'large',
				'include' => '',
				'exclude' => '',
				'link'    => '',
			),
			$attr,
			'gallery'
		);
		$query = array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'order'          => 'DESC' === strtoupper( $atts['order'] ) ? 'DESC' : 'ASC',
			'orderby'        => $atts['orderby'],
			'numberposts'    => -1,
		);
		if ( $atts['include'] ) {
			$query['include'] = wp_parse_id_list( $atts['include'] );
		} else {
			$query['post_parent'] = absint( $atts['id'] );
			$query['exclude']     = wp_parse_id_list( $atts['exclude'] );
		}
		$images = get_posts( $query );
		if ( ! $images ) {
			return '';
		}

		$items = '';
		$total = count( $images );
		foreach ( $images as $index => $image ) {
			// Mosaic rows are taller than a thumbnail, and its square crops would hide part of the image.
			$size    = 'justified' === $type && 'thumbnail' === $atts['size'] ? 'medium' : $atts['size'];
			$picture = wp_get_attachment_image( $image->ID, $size );
			if ( ! $picture ) {
				continue;
			}
			if ( 'none' !== $atts['link'] ) {
				$url     = 'file' === $atts['link'] ? wp_get_attachment_url( $image->ID ) : get_attachment_link( $image->ID );
				$picture = '<a href="' . esc_url( $url ) . '">' . $picture . '</a>';
			}
			$caption = pknife_get( 'galleries', 'captions' ) ? trim( $image->post_excerpt ) : '';
			$style   = '';
			if ( 'justified' === $type ) {
				$meta  = wp_get_attachment_metadata( $image->ID );
				$ratio = ! empty( $meta['width'] ) && ! empty( $meta['height'] ) ? round( $meta['width'] / $meta['height'], 3 ) : 1.5;
				$style = ' style="--ratio:' . esc_attr( str_replace( ',', '.', (string) $ratio ) ) . '"';
			} else {
				$caption = '<span class="pknife-gallery-count">' . /* translators: 1: number of the image, 2: number of images. */ esc_html( sprintf( __( '%1$d of %2$d', 'pocket-knife' ), $index + 1, $total ) ) . '</span> ' . wptexturize( $caption );
			}
			$items .= "<figure class=\"pknife-gallery-item\"$style>$picture" . ( '' !== $caption ? '<figcaption class="wp-caption-text">' . wp_kses_post( $caption ) . '</figcaption>' : '' ) . '</figure>';
		}
		$style = 'justified' === $type ? ' style="--row:' . (int) pknife_get( 'galleries', 'height' ) . 'px;--gap:' . (int) pknife_get( 'galleries', 'gap' ) . 'px"' : ' tabindex="0" role="region" aria-label="' . esc_attr__( 'Image gallery', 'pocket-knife' ) . '"';
		return '<div id="gallery-' . (int) $instance . '" class="pknife-gallery pknife-gallery-' . $type . '"' . $style . '>' . $items . '</div>';
	},
	20,
	3
);

// "Type" in the gallery settings of the media library: Powerkit's list while it is active, ours otherwise.
add_filter( 'powerkit_gallery_types', fn( $types ) => array_merge( (array) $types, pknife_gallery_types() ) );
add_action(
	'print_media_templates',
	function () {
		if ( class_exists( 'Powerkit_Gallery' ) ) {
			return;
		}
		$options = '<option value="default">' . esc_html__( 'Normal', 'pocket-knife' ) . '</option>';
		foreach ( pknife_gallery_types() as $value => $label ) {
			$options .= '<option value="' . esc_attr( $value ) . '">' . esc_html( $label ) . '</option>';
		}
		// The media library is written in JavaScript, so its form can only be extended with it.
		?>
		<script type="text/html" id="tmpl-pknife-gallery-settings">
			<span class="setting"><label for="pknife-gallery-type" class="name"><?php esc_html_e( 'Type', 'pocket-knife' ); ?></label><select id="pknife-gallery-type" data-setting="type"><?php echo $options; // phpcs:ignore WordPress.Security.EscapeOutput ?></select></span>
		</script>
		<script>
		document.addEventListener( 'DOMContentLoaded', () => {
			if ( ! window.wp?.media?.gallery || ! wp.media.view?.Settings?.Gallery ) {
				return;
			}
			wp.media.gallery.defaults.type = 'default';
			const template = wp.media.view.Settings.Gallery.prototype.template;
			wp.media.view.Settings.Gallery = wp.media.view.Settings.Gallery.extend( {
				template( view ) {
					const base = 'function' === typeof template ? template : wp.media.template( 'gallery-settings' );
					return base( view ) + wp.media.template( 'pknife-gallery-settings' )( view );
				},
			} );
		} );
		</script>
		<?php
	}
);
