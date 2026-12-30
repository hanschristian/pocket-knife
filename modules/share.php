<?php
/**
 * Share links in each post, without JavaScript or third-party code.
 */

defined( 'ABSPATH' ) || exit;

// After the shortcodes (11) and every other usual content filter.
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! pknife_is_main_content( 'post' ) ) {
			return $content;
		}
		$links    = pknife_share_links( get_the_ID() );
		$position = pknife_get( 'share', 'position' );
		return ( 'after' !== $position ? $links : '' ) . $content . ( 'before' !== $position ? $links : '' );
	},
	50
);

/**
 * Address of each service, by the short code used in our own links.
 *
 * @param int $post_id Post ID.
 * @return array<string, string>
 */
function pknife_share_targets( $post_id ) {
	$url   = rawurlencode( get_permalink( $post_id ) );
	$title = rawurlencode( html_entity_decode( wp_strip_all_tags( get_the_title( $post_id ) ), ENT_QUOTES, 'UTF-8' ) );
	return array(
		'fb' => "https://www.facebook.com/sharer/sharer.php?u=$url",
		'x'  => "https://x.com/intent/tweet?url=$url&text=$title",
		'wa' => "https://wa.me/?text=$title%20$url",
		'tg' => "https://t.me/share/url?url=$url&text=$title",
		'm'  => "mailto:?subject=$title&body=$url",
	);
}

/*
 * Browsers with a content blocker hide links to social networks, so ours point
 * to this site (/?pknife_share=fb&pknife_id=123), which sends the reader on. Only the
 * services above and published posts are accepted.
 */
add_action(
	'template_redirect',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput
		if ( ! isset( $_GET['pknife_share'] ) ) {
			return;
		}
		$code = is_string( $_GET['pknife_share'] ) ? sanitize_key( wp_unslash( $_GET['pknife_share'] ) ) : '';
		$post = get_post( absint( $_GET['pknife_id'] ?? 0 ) ?: -1 );
		// phpcs:enable
		$targets = $post && 'post' === $post->post_type && 'publish' === $post->post_status && ! $post->post_password ? pknife_share_targets( $post->ID ) : array();
		unset( $targets['m'] );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );
		if ( isset( $targets[ $code ] ) ) {
			wp_redirect( $targets[ $code ], 302, 'Pocket Knife' ); // phpcs:ignore WordPress.Security.SafeRedirect
		} else {
			wp_safe_redirect( home_url( '/' ) );
		}
		exit;
	},
	0
);

/**
 * Share links.
 *
 * @param int $post_id Post ID.
 */
function pknife_share_links( $post_id ) {
	$targets = pknife_share_targets( $post_id );
	$items   = '';
	foreach ( pknife_get( 'share', 'services' ) as $code ) {
		$name = pknife_schema()['share']['fields']['services']['options'][ $code ];
		if ( 'm' === $code ) {
			$items .= '<li><a href="' . esc_url( $targets['m'], array( 'mailto' ) ) . '">' . esc_html( $name ) . '</a></li>';
			continue;
		}
		$link   = add_query_arg(
			array(
				'pknife_share' => $code,
				'pknife_id' => $post_id,
			),
			home_url( '/' )
		);
		$items .= '<li><a href="' . esc_url( $link ) . '" rel="nofollow noopener" target="_blank">' . esc_html( $name ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'pocket-knife' ) . '</span></a></li>';
	}
	$title = pknife_get( 'share', 'title' );
	return $items ? '<nav class="pknife-entry-links" aria-label="' . esc_attr__( 'Share this post', 'pocket-knife' ) . '">' . ( '' !== $title ? '<span class="pknife-entry-links-title">' . esc_html( $title ) . '</span>' : '' ) . '<ul>' . $items . '</ul></nav>' : '';
}
