<?php
/**
 * Cookie notice. One rule for everyone, the strictest: nothing from other
 * companies is loaded until the reader accepts (GDPR and ePrivacy), rejecting
 * is as easy as accepting, the choice can be changed at any time, and the
 * "Global Privacy Control" signal of the browser counts as a rejection (CCPA).
 *
 * The page is always sent with those services blocked, so it can be cached,
 * and assets/consent.js starts them for whoever accepted. Without JavaScript
 * they simply never load, and each blocked frame leaves a link to its content.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Services to block.
 *
 * @return string[]
 */
function pknife_consent_hosts() {
	return array_values( array_unique( array_filter( array_map( fn( $line ) => preg_replace( '~^(?:https?:)?//|/.*$|^www\.~', '', strtolower( trim( $line ) ) ), explode( "\n", pknife_get( 'consent', 'hosts' ) ) ) ) ) );
}

/**
 * Whether an address belongs to one of the services.
 *
 * @param string   $url   Address.
 * @param string[] $hosts Services.
 */
function pknife_consent_listed( $url, $hosts ) {
	$host = strtolower( (string) wp_parse_url( trim( html_entity_decode( $url ) ), PHP_URL_HOST ) );
	foreach ( $hosts as $listed ) {
		if ( $host === $listed || str_ends_with( $host, ".$listed" ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Value of an attribute.
 *
 * @param string $attributes Attributes of a tag.
 * @param string $name       Name, as a regular expression.
 */
function pknife_consent_attribute( $attributes, $name ) {
	return preg_match( '~(?:^|\s)(?:' . $name . ')\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'>]+))~i', $attributes, $match ) ? end( $match ) : '';
}

/**
 * Whether a script or a frame has to wait.
 *
 * @param string   $tag        "script" or "iframe".
 * @param string   $attributes Its attributes.
 * @param string   $code       What it contains.
 * @param string[] $hosts      Services.
 */
function pknife_consent_waits( $tag, $attributes, $code, $hosts ) {
	if ( 'iframe' === $tag ) {
		$url  = pknife_consent_attribute( $attributes, 'src|data-src|data-lazy-src' );
		$host = wp_parse_url( trim( html_entity_decode( $url ) ), PHP_URL_HOST );
		return $host && ( pknife_consent_listed( $url, $hosts ) || ( pknife_get( 'consent', 'embeds' ) && strtolower( $host ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) );
	}
	// Data such as JSON-LD is not code.
	if ( ! in_array( strtolower( pknife_consent_attribute( $attributes, 'type' ) ), array( '', 'module', 'text/javascript', 'application/javascript' ), true ) ) {
		return false;
	}
	$url = pknife_consent_attribute( $attributes, 'src' );
	if ( '' !== $url ) {
		return pknife_consent_listed( $url, $hosts );
	}
	// Code that loads one of the services, not the one that only mentions its address.
	return preg_match( '~createElement|insertBefore|document\.write|import\s*\(|new\s+Image|sendBeacon~', $code )
		&& preg_match( '~(?<![\w-])(?:' . implode( '|', array_map( fn( $host ) => preg_quote( $host, '~' ), $hosts ) ) . ')(?![\w-])~i', $code );
}

/**
 * What is seen instead of a blocked frame.
 *
 * @param string $html       The frame.
 * @param string $attributes Its attributes.
 */
function pknife_consent_frame( $html, $attributes ) {
	$url  = html_entity_decode( pknife_consent_attribute( $attributes, 'src|data-src|data-lazy-src' ) );
	$host = preg_replace( '~^www\.~', '', (string) wp_parse_url( $url, PHP_URL_HOST ) );
	// The page of a video, instead of its player.
	$url  = preg_replace( array( '~^(?:https?:)?//(?:www\.)?youtube(?:-nocookie)?\.com/embed/([\w-]{11}).*~', '~^(?:https?:)?//player\.vimeo\.com/video/(\d+).*~' ), array( 'https://www.youtube.com/watch?v=$1', 'https://vimeo.com/$1' ), $url );
	/* translators: %s: address of another site, such as youtube.com. */
	$text = sprintf( __( 'This content is from %s, which may use cookies.', 'pocket-knife' ), $host );
	/* translators: %s: address of another site, such as youtube.com. */
	$open = sprintf( __( 'See it on %s', 'pocket-knife' ), $host );
	return '<span class="pknife-consent-frame" data-pknife-frame="' . esc_attr( $html ) . '"><span>' . esc_html( $text ) . '</span> '
		. '<button type="button" data-pknife-consent="yes" title="' . esc_attr__( 'Accept the cookies and load it here', 'pocket-knife' ) . '" hidden>' . esc_html__( 'Accept and see it here', 'pocket-knife' ) . '</button> '
		. '<a href="' . esc_url( $url ) . '" title="' . esc_attr( $open ) . '">' . esc_html( $open ) . '</a></span>';
}

/**
 * Blocks the services in a whole page.
 *
 * @param string $html Page.
 */
function pknife_consent_block( $html ) {
	$hosts = pknife_consent_hosts();
	if ( ! $hosts && ! pknife_get( 'consent', 'embeds' ) ) {
		return $html;
	}
	$new = preg_replace_callback(
		'~<!--.*?-->|<(script|iframe|noscript|textarea)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>(.*?)</\1\s*>~is',
		function ( $match ) use ( $hosts ) {
			$tag = strtolower( $match[1] ?? '' );
			if ( 'noscript' === $tag ) {
				// Pixels and frames for those without JavaScript, who cannot give permission.
				preg_match_all( '~<(img|iframe)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>~i', $match[3], $inside, PREG_SET_ORDER );
				foreach ( $inside as $item ) {
					if ( pknife_consent_listed( pknife_consent_attribute( $item[2], 'src' ), $hosts ) || ( 'iframe' === strtolower( $item[1] ) && pknife_consent_waits( 'iframe', $item[2], '', $hosts ) ) ) {
						return '';
					}
				}
				return $match[0];
			}
			if ( ! in_array( $tag, array( 'script', 'iframe' ), true ) || ! pknife_consent_waits( $tag, $match[2], $match[3], $hosts ) ) {
				return $match[0];
			}
			if ( 'iframe' === $tag ) {
				return pknife_consent_frame( $match[0], $match[2] );
			}
			$type  = pknife_consent_attribute( $match[2], 'type' );
			$other = preg_replace( '~(?:^|\s)type\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'>]+)~i', '', $match[2] );
			return '<script type="text/plain" data-pknife-script="' . esc_attr( $type ) . '"' . $other . '>' . $match[3] . '</script>';
		},
		$html
	);
	return $new ?? $html;
}

// The whole page goes through it, whichever theme or plugin adds the code.
add_action(
	'template_redirect',
	function () {
		if ( ! is_feed() && ! is_robots() && ! is_customize_preview() && ! is_embed() ) {
			ob_start( 'pknife_consent_block' );
		}
	},
	1
);

add_action( 'wp_enqueue_scripts', fn() => wp_enqueue_script( 'pknife-consent', PKNIFE_URL . 'assets/consent.js', array(), PKNIFE_VERSION, array( 'strategy' => 'defer' ) ) );

/**
 * Button that shows the notice again. Without JavaScript there is nothing to change, so it stays hidden.
 */
function pknife_consent_button() {
	return '<button type="button" class="pknife-consent-open" data-pknife-consent="open" title="' . esc_attr__( 'Accept or reject the cookies of other companies', 'pocket-knife' ) . '" hidden>' . esc_html( pknife_get( 'consent', 'link' ) ) . '</button>';
}
add_shortcode( 'pocket_privacy_choices', 'pknife_consent_button' );

add_action(
	'wp_footer',
	function () {
		if ( is_customize_preview() ) {
			return;
		}
		// Changing the services asks everyone again.
		$version = substr( md5( implode( ',', pknife_consent_hosts() ) . pknife_get( 'consent', 'embeds' ) ), 0, 8 );
		$policy  = get_the_privacy_policy_link();
		echo '<p class="pknife-consent-again">' . pknife_consent_button() . '</p>' // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
			. '<section class="pknife-consent" id="pknife-consent" tabindex="-1" aria-label="' . esc_attr__( 'Cookies', 'pocket-knife' ) . '" data-version="' . esc_attr( $version ) . '" data-months="' . (int) pknife_get( 'consent', 'months' ) . '" data-path="' . esc_attr( COOKIEPATH ? COOKIEPATH : '/' ) . '" hidden>'
			. '<p>' . wp_kses_post( pknife_get( 'consent', 'text' ) ) . ( $policy ? ' ' . wp_kses_post( $policy ) : '' ) . '</p>'
			. '<p class="pknife-consent-buttons"><button type="button" data-pknife-consent="no" title="' . esc_attr__( 'Only the cookies this site needs', 'pocket-knife' ) . '">' . esc_html__( 'Reject', 'pocket-knife' ) . '</button> '
			. '<button type="button" data-pknife-consent="yes" title="' . esc_attr__( 'Also the content and cookies of other companies', 'pocket-knife' ) . '">' . esc_html__( 'Accept', 'pocket-knife' ) . '</button></p></section>';
	},
	5
);
