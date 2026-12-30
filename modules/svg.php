<?php
/**
 * SVG images in the media library. Every file is cleaned when it is uploaded:
 * scripts, event handlers and references to other sites are removed, because
 * an SVG file can carry code. A file that cannot be cleaned is refused.
 *
 * The cleaning is done by svg-sanitize, by Daryll Doyle (GPL-2.0-or-later).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the current user can upload SVG files.
 */
function pknife_svg_allowed() {
	return current_user_can( 'upload_files' ) && current_user_can( pknife_get( 'svg', 'access' ) );
}

add_filter(
	'upload_mimes',
	function ( $mimes ) {
		unset( $mimes['svg'], $mimes['svgz'], $mimes['svg|svgz'] );
		return pknife_svg_allowed() ? $mimes + array( 'svg' => 'image/svg+xml' ) : $mimes;
	},
	20
);

// PHP often takes an SVG file for plain text or HTML, and WordPress refuses it.
add_filter(
	'wp_check_filetype_and_ext',
	function ( $data, $file, $filename, $mimes, $real_mime = '' ) {
		$svg = 'svg' === strtolower( pathinfo( (string) $filename, PATHINFO_EXTENSION ) );
		if ( $svg && empty( $data['type'] ) && pknife_svg_allowed() && in_array( $real_mime, array( 'image/svg+xml', 'image/svg', 'text/plain', 'text/html', 'text/xml', 'application/xml' ), true ) ) {
			$data['ext']  = 'svg';
			$data['type'] = 'image/svg+xml';
		}
		return $data;
	},
	10,
	5
);

/**
 * Returns the clean code of an SVG, or an empty string if it is not valid.
 *
 * @param string $code SVG code.
 */
function pknife_svg_clean( $code ) {
	if ( ! class_exists( 'enshrined\svgSanitize\Sanitizer' ) ) {
		$base = PKNIFE_DIR . 'vendor/svg-sanitize/';
		foreach ( array( 'data/AttributeInterface', 'data/TagInterface', 'data/AllowedAttributes', 'data/AllowedTags', 'data/XPath', 'ElementReference/Resolver', 'ElementReference/Subject', 'ElementReference/Usage', 'Exceptions/NestingException', 'Helper', 'Sanitizer' ) as $class ) {
			require_once $base . $class . '.php';
		}
	}
	$sanitizer = new enshrined\svgSanitize\Sanitizer();
	$sanitizer->removeRemoteReferences( true );
	$clean = $sanitizer->sanitize( $code );
	return is_string( $clean ) && false !== stripos( $clean, '<svg' ) ? $clean : '';
}

/**
 * Cleans an uploaded SVG before WordPress stores it.
 *
 * @param array $file Uploaded file.
 */
function pknife_svg_upload( $file ) {
	if ( 'svg' !== strtolower( pathinfo( (string) ( $file['name'] ?? '' ), PATHINFO_EXTENSION ) ) || ! empty( $file['error'] ) ) {
		return $file;
	}
	$clean = is_readable( $file['tmp_name'] ) ? pknife_svg_clean( (string) file_get_contents( $file['tmp_name'] ) ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( '' === $clean || false === file_put_contents( $file['tmp_name'], $clean ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
		$file['error'] = __( 'This SVG file cannot be cleaned, so it has not been uploaded.', 'pocket-knife' );
		return $file;
	}
	clearstatcache( true, $file['tmp_name'] );
	$file['size'] = filesize( $file['tmp_name'] );
	return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'pknife_svg_upload' );
add_filter( 'wp_handle_sideload_prefilter', 'pknife_svg_upload' );

/**
 * Size of an SVG, from its attributes or its view box.
 *
 * @param string $path File path.
 * @return int[] Width and height, or an empty array.
 */
function pknife_svg_size( $path ) {
	$head = is_readable( $path ) ? (string) file_get_contents( $path, false, null, 0, 20000 ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
	if ( ! preg_match( '/<svg\b[^>]*>/i', $head, $tag ) ) {
		return array();
	}
	$side = fn( $name ) => preg_match( '/\s' . $name . '\s*=\s*["\']\s*([\d.]+)(?:px)?\s*["\']/i', $tag[0], $match ) ? (float) $match[1] : 0;
	$size = array( $side( 'width' ), $side( 'height' ) );
	if ( ( ! $size[0] || ! $size[1] ) && preg_match( '/\sviewBox\s*=\s*["\']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i', $tag[0], $box ) ) {
		$size = array( (float) $box[1], (float) $box[2] );
	}
	return $size[0] && $size[1] ? array( max( 1, (int) round( $size[0] ) ), max( 1, (int) round( $size[1] ) ) ) : array();
}

add_filter(
	'wp_generate_attachment_metadata',
	function ( $data, $id ) {
		$path = 'image/svg+xml' === get_post_mime_type( $id ) ? get_attached_file( $id ) : '';
		$size = $path ? pknife_svg_size( $path ) : array();
		return $size ? array(
			'width'  => $size[0],
			'height' => $size[1],
			'file'   => _wp_relative_upload_path( $path ),
			'sizes'  => array(),
		) : $data;
	},
	10,
	2
);

// WordPress does not know the size of SVG files uploaded before, and prints them as 1x1.
add_filter(
	'wp_get_attachment_image_src',
	function ( $image, $id, $size ) {
		if ( ! $image || 'image/svg+xml' !== get_post_mime_type( $id ) ) {
			return $image;
		}
		static $known = array();
		$known[ $id ] = $known[ $id ] ?? pknife_svg_size( (string) get_attached_file( $id ) );
		if ( $known[ $id ] ) {
			list( $image[1], $image[2] ) = image_constrain_size_for_editor( $known[ $id ][0], $known[ $id ][1], $size );
		}
		return $image;
	},
	10,
	3
);

add_action( 'admin_head-upload.php', fn() => print( '<style>.media-icon img[src$=".svg"]{width:60px;height:auto}</style>' ) );
