<?php
/**
 * Headlines from other sites, for the shortcode and the widget.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Latest headlines of a feed. WordPress keeps the feed for twelve hours.
 *
 * @param string $url    Address of the feed.
 * @param int    $number How many.
 * @return SimplePie_Item[]|WP_Error
 */
function pknife_feed_items( $url, $number ) {
	$url = esc_url_raw( trim( wp_specialchars_decode( $url ) ) );
	if ( '' === $url ) {
		return new WP_Error( 'pknife_feed', __( 'Write the address of the feed.', 'pocket-knife' ) );
	}
	// Some sites refuse whatever presents itself as WordPress. This says what it is: a feed reader.
	$name = fn( $feed ) => $feed->set_useragent( 'PocketKnife/' . PKNIFE_VERSION . ' (feed reader)' );
	add_action( 'wp_feed_options', $name );
	$feed = fetch_feed( $url );
	remove_action( 'wp_feed_options', $name );
	return is_wp_error( $feed ) ? $feed : $feed->get_items( 0, max( 1, $number ) );
}

/**
 * List of links with the headlines. Who can edit sees why it fails; readers see nothing.
 *
 * @param string $url    Address of the feed.
 * @param int    $number How many.
 * @param bool   $date   Whether the date is shown.
 * @param string $class  Extra classes.
 */
function pknife_feed_list( $url, $number, $date = false, $class = '' ) {
	$items = pknife_feed_items( $url, $number );
	if ( is_wp_error( $items ) ) {
		/* translators: %s: error message. */
		return current_user_can( 'edit_posts' ) ? '<p>' . esc_html( sprintf( __( 'The feed cannot be read (only you see this notice): %s', 'pocket-knife' ), implode( ' ', array_map( fn( $message ) => is_array( $message ) ? implode( ' ', $message ) : $message, $items->get_error_messages() ) ) ) ) . '</p>' : '';
	}
	$html = '';
	foreach ( $items as $item ) {
		$time  = $date ? (int) $item->get_date( 'U' ) : 0;
		$title = wp_strip_all_tags( html_entity_decode( (string) $item->get_title(), ENT_QUOTES, 'UTF-8' ) );
		$html .= '<li><a href="' . esc_url( $item->get_permalink() ) . '">' . esc_html( '' !== $title ? $title : $item->get_permalink() ) . '</a>'
			. ( $time ? ' <time class="pknife-posts-meta" datetime="' . esc_attr( wp_date( 'c', $time ) ) . '">' . esc_html( wp_date( get_option( 'date_format' ), $time ) ) . '</time>' : '' ) . '</li>';
	}
	return $html ? '<ul class="' . esc_attr( trim( 'pknife-feed ' . $class ) ) . '">' . $html . '</ul>' : '';
}
