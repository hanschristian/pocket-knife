<?php
/**
 * The notice page itself, and its preview for administrators.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'template_redirect',
	function () {
		if ( isset( $_GET['pknife_notice_preview'] ) && current_user_can( 'manage_options' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			pknife_coming_soon_page( true );
		}
	},
	-20
);

/**
 * Prints the page and ends the request.
 *
 * @param bool $preview Whether an administrator is only looking at it.
 */
function pknife_coming_soon_page( $preview = false ) {
	$get         = fn( $field ) => pknife_get( 'coming-soon', $field );
	$maintenance = 'maintenance' === $get( 'mode' );
	$date        = $get( 'date' ) ? date_create_immutable( $get( 'date' ), wp_timezone() ) : false;
	$future      = $date && $date->getTimestamp() > time();

	defined( 'DONOTCACHEPAGE' ) || define( 'DONOTCACHEPAGE', true );
	do_action( 'litespeed_control_set_nocache', 'pknife coming soon' ); // phpcs:ignore WordPress.NamingConventions
	nocache_headers();
	header( 'Content-Type: text/html; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex' );
	status_header( $maintenance && ! $preview ? 503 : 200 );
	if ( $maintenance && ! $preview ) {
		header( 'Retry-After: ' . ( $future ? $date->getTimestamp() - time() : HOUR_IN_SECONDS ) );
	}

	$name  = get_bloginfo( 'name' );
	$image = $get( 'image' ) ?: (int) ( get_theme_mod( 'custom_logo' ) ?: get_theme_mod( 'logo' ) );
	$image = $image ? wp_get_attachment_image( $image, 'large', false, array( 'alt' => $name, 'loading' => 'eager' ) ) : '';
	$color = $get( 'color' );
	// Text in black or white, whichever reads better on the chosen background.
	$channels = array_map( fn( $part ) => ( $value = hexdec( $part ) / 255 ) <= .03928 ? $value / 12.92 : ( ( $value + .055 ) / 1.055 ) ** 2.4, str_split( 4 === strlen( $color ) ? preg_replace( '/([^#])/', '$1$1', substr( $color, 1 ) ) : substr( $color, 1 ), 2 ) );
	$text     = .2126 * $channels[0] + .7152 * $channels[1] + .0722 * $channels[2] > .179 ? '#121416' : '#ffffff';
	$title    = $get( 'title' );
	$body     = wpautop( $get( 'message' ) );
	$page     = $get( 'page' ) ? get_post( (int) $get( 'page' ) ) : null;
	if ( $page && 'page' === $page->post_type && in_array( $page->post_status, array( 'publish', 'draft', 'private' ), true ) && '' === $page->post_password ) {
		$title = wptexturize( $page->post_title );
		$image = ! $get( 'image' ) && has_post_thumbnail( $page ) ? get_the_post_thumbnail( $page, 'large', array( 'alt' => $name, 'loading' => 'eager' ) ) : $image;
		setup_postdata( $GLOBALS['post'] = $page ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$body = apply_filters( 'the_content', $page->post_content ); // phpcs:ignore WordPress.NamingConventions
		// This page has no cookie notice, so what would wait for permission leaves a link.
		$body = function_exists( 'pknife_consent_block' ) ? pknife_consent_block( $body ) : $body;
	} else {
		$page = null;
		$body = wp_kses_post( $body );
	}
	?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( wp_strip_all_tags( '' !== $title ? "$title · $name" : $name ) ); ?></title>
	<?php
	if ( $page ) {
		wp_enqueue_style( 'pocket-knife', PKNIFE_URL . 'assets/front.css', array(), PKNIFE_VERSION );
		wp_enqueue_style( 'pknife-shortcodes', PKNIFE_URL . 'assets/shortcodes.css', array(), PKNIFE_VERSION );
		wp_print_styles( array( 'pocket-knife', 'pknife-shortcodes' ) );
	}
	?>
<style>
body { display: grid; place-content: center; min-height: 100vh; min-height: 100svh; margin: 0; padding: 2rem; box-sizing: border-box; background: <?php echo esc_html( $color ); ?>; color: <?php echo esc_html( $text ); ?>; font: 1.125rem/1.6 system-ui, sans-serif; text-align: center; }
main { max-width: <?php echo $page ? '48rem' : '38rem'; ?>; }
ul, ol, table, details, figure { text-align: start; }
img { max-width: min(100%, 22rem); max-height: 40vh; width: auto; height: auto; }
h1 { margin: 2rem 0 1rem; font-size: clamp(1.75rem, 6vw, 2.75rem); line-height: 1.15; text-wrap: balance; }
p { margin: 0 0 1rem; }
a { color: inherit; }
</style>
</head>
<body>
<main>
	<?php
	echo $image ?: '<p>' . esc_html( $name ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '' !== $title ? '<h1>' . wp_kses_post( $title ) . '</h1>' : '';
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput -- the content of a page, or cleaned above.
	if ( $future ) {
		echo '<p>' . esc_html( $maintenance ? __( 'Back on:', 'pocket-knife' ) : __( 'Opening on:', 'pocket-knife' ) ) . ' <strong>' . esc_html( wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), $date->getTimestamp() ) ) . '</strong></p>';
	}
	?>
</main>
</body>
</html>
	<?php
	exit;
}
