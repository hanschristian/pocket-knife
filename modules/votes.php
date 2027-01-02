<?php
/**
 * Votes, shared by entries and comments. They are forms that work by themselves;
 * assets/votes.js only avoids loading the page again.
 *
 * Figures are kept in custom fields: _pknife_up, _pknife_down and _pknife_score
 * (the first minus the second). A cookie remembers what each browser voted, so
 * a vote can be changed or taken back. The IP address is never stored: a hash of
 * it that changes every day stops repeated votes, and is deleted after 24 hours.
 */

defined( 'ABSPATH' ) || exit;

const PKNIFE_VOTES_COOKIE = 'pknife_votes';

// New votes on the same item accepted each day from one connection, which several people may share.
const PKNIFE_VOTES_PER_DAY = 5;

/**
 * What this browser has voted: "p123" (entry) or "c45" (comment) => "u" or "d".
 *
 * @return array<string, string>
 */
function pknife_votes_mine() {
	preg_match_all( '/([pc]\d+)-([ud])/', (string) ( $_COOKIE[ PKNIFE_VOTES_COOKIE ] ?? '' ), $pairs ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	return array_combine( $pairs[1], $pairs[2] );
}

/**
 * Votes of an entry or a comment.
 *
 * @param string $kind "post" or "comment".
 * @param int    $id   ID.
 * @return int[] In favor and against.
 */
function pknife_votes_get( $kind, $id ) {
	return array( (int) get_metadata( $kind, $id, '_pknife_up', true ), (int) get_metadata( $kind, $id, '_pknife_down', true ) );
}

/**
 * Adds to a figure in one query, so that two votes at once are both counted.
 *
 * @param string $kind   "post" or "comment".
 * @param int    $id     ID.
 * @param string $key    Custom field.
 * @param int    $amount Amount to add, negative to subtract.
 */
function pknife_votes_add( $kind, $id, $key, $amount ) {
	global $wpdb;
	$table  = _get_meta_table( $kind );
	$column = "{$kind}_id";
	add_metadata( $kind, $id, $key, 0, true );
	$wpdb->query( $wpdb->prepare( "UPDATE $table SET meta_value = CAST(meta_value AS SIGNED) + %d WHERE $column = %d AND meta_key = %s", $amount, $id, $key ) ); // phpcs:ignore WordPress.DB
	wp_cache_delete( $id, "{$kind}_meta" );
}

/**
 * Whether an entry or a comment can be voted now.
 *
 * @param string $kind "post" or "comment".
 * @param int    $id   ID.
 */
function pknife_votes_open( $kind, $id ) {
	if ( 'comment' === $kind ) {
		$comment = pknife_on( 'comment-votes' ) ? get_comment( $id ) : null;
		return $comment && '1' === $comment->comment_approved && in_array( $comment->comment_type, array( '', 'comment' ), true ) && 'publish' === get_post_status( (int) $comment->comment_post_ID ) && ! post_password_required( (int) $comment->comment_post_ID );
	}
	$post = pknife_on( 'post-votes' ) ? get_post( $id ) : null;
	return $post && 'publish' === $post->post_status && in_array( $post->post_type, pknife_get( 'post-votes', 'types' ), true ) && ! post_password_required( $post );
}

/**
 * Counts, changes or takes back a vote.
 *
 * @param string $kind "post" or "comment".
 * @param int    $id   ID.
 * @param string $vote "u" or "d".
 * @param string $mine Vote this browser had, empty if none.
 * @return string Vote it has now.
 */
function pknife_votes_cast( $kind, $id, $vote, $mine ) {
	$keys   = array( 'u' => '_pknife_up', 'd' => '_pknife_down' );
	$values = array( 'u' => 1, 'd' => -1, '' => 0 );
	$now    = $vote === $mine ? '' : $vote;
	if ( '' !== $mine ) {
		pknife_votes_add( $kind, $id, $keys[ $mine ], -1 );
	}
	if ( '' !== $now ) {
		pknife_votes_add( $kind, $id, $keys[ $now ], 1 );
	}
	pknife_votes_add( $kind, $id, '_pknife_score', $values[ $now ] - $values[ $mine ] );
	return $now;
}

add_action(
	'wp_loaded',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification, WordPress.Security.ValidatedSanitizedInput -- a nonce would expire in cached pages; the origin is checked instead.
		if ( ! isset( $_POST['pknife_vote'], $_POST['pknife_way'] ) || ! is_string( $_POST['pknife_vote'] ) || ! preg_match( '/^([pc])(\d+)$/', $_POST['pknife_vote'], $item ) ) {
			return;
		}
		$vote   = 'down' === $_POST['pknife_way'] ? 'd' : 'u';
		// Old browsers do not send the first header.
		$own    = isset( $_SERVER['HTTP_SEC_FETCH_SITE'] ) ? 'same-origin' === $_SERVER['HTTP_SEC_FETCH_SITE']
			: wp_parse_url( (string) ( $_SERVER['HTTP_ORIGIN'] ?? $_SERVER['HTTP_REFERER'] ?? '' ), PHP_URL_HOST ) === wp_parse_url( home_url(), PHP_URL_HOST );
		// phpcs:enable
		$kind = 'c' === $item[1] ? 'comment' : 'post';
		$id   = (int) $item[2];
		$live = isset( $_POST['pknife_live'] ); // phpcs:ignore WordPress.Security.NonceVerification
		nocache_headers();
		if ( ! $own || ! pknife_votes_open( $kind, $id ) || ( 'd' === $vote && 'both' !== pknife_get( "$kind-votes", 'style' ) ) ) {
			if ( $live ) {
				wp_send_json( array( 'html' => pknife_votes_form( $kind, $id ) ), 403 );
			}
			wp_safe_redirect( home_url( '/' ), 303 );
			exit;
		}
		$all    = pknife_votes_mine();
		$mine   = $all[ $item[0] ] ?? '';
		$result = 'ok';
		if ( '' === $mine ) {
			$key   = 'pknife_vote_' . md5( wp_hash( ( $_SERVER['REMOTE_ADDR'] ?? '' ) . gmdate( 'Y-m-d' ) . $item[0] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$times = (int) get_transient( $key );
			if ( $times >= PKNIFE_VOTES_PER_DAY ) {
				$result = 'limit';
			} else {
				set_transient( $key, $times + 1, DAY_IN_SECONDS );
			}
		}
		if ( 'ok' === $result ) {
			$now = pknife_votes_cast( $kind, $id, $vote, $mine );
			unset( $all[ $item[0] ] );
			if ( '' !== $now ) {
				$all[ $item[0] ] = $now;
			}
			$all = array_slice( $all, -200, null, true );
			$cookie = implode( '_', array_map( fn( $name, $value ) => "$name-$value", array_keys( $all ), $all ) );
			// The buttons sent back already show the new vote.
			$_COOKIE[ PKNIFE_VOTES_COOKIE ] = $cookie;
			setcookie(
				PKNIFE_VOTES_COOKIE,
				$cookie,
				array(
					'expires'  => time() + YEAR_IN_SECONDS,
					'path'     => COOKIEPATH ? COOKIEPATH : '/',
					'domain'   => (string) COOKIE_DOMAIN,
					'secure'   => is_ssl(),
					'httponly' => true,
					'samesite' => 'Lax',
				)
			);
			$result = '' === $now ? 'none' : 'ok';
		}
		$post_id = 'comment' === $kind ? (int) get_comment( $id )->comment_post_ID : $id;
		// The page caches that listen to WordPress renew the page with the new figure.
		clean_post_cache( $post_id );
		do_action( 'litespeed_purge_post', $post_id ); // phpcs:ignore WordPress.NamingConventions
		if ( $live ) {
			wp_send_json( array( 'html' => pknife_votes_form( $kind, $id, $result ) ) );
		}
		$url = 'comment' === $kind ? get_comment_link( $id ) : get_permalink( $id );
		wp_safe_redirect( add_query_arg( array( 'pknife_voted' => $item[0], 'pknife_vote_result' => $result ), strtok( $url, '#' ) ) . "#pknife-vote-$item[0]", 303 );
		exit;
	}
);

add_action( 'wp_enqueue_scripts', fn() => wp_enqueue_script( 'pknife-votes', PKNIFE_URL . 'assets/votes.js', array(), PKNIFE_VERSION, array( 'strategy' => 'defer' ) ) );

// The address with the result is the same page, not another one to index.
add_filter(
	'wp_robots',
	fn( $robots ) => isset( $_GET['pknife_voted'] ) ? wp_robots_no_robots( $robots ) : $robots // phpcs:ignore WordPress.Security.NonceVerification
);

/**
 * Buttons to vote.
 *
 * @param string $kind   "post" or "comment".
 * @param int    $id     ID.
 * @param string $result What has just happened with the vote, if anything.
 */
function pknife_votes_form( $kind, $id, $result = '' ) {
	if ( ! pknife_votes_open( $kind, $id ) ) {
		return '';
	}
	$name              = ( 'comment' === $kind ? 'c' : 'p' ) . $id;
	$mine              = pknife_votes_mine()[ $name ] ?? '';
	list( $up, $down ) = pknife_votes_get( $kind, $id );
	$button            = function ( $way, $label, $title, $count, $mine ) {
		$path = 'up' === $way ? 'M2 9h3v9H2zM7 18h8.5l2.5-7V9h-6l1-5-2-2-4 7z' : 'M2 2h3v9H2zM7 2h8.5L18 9v2h-6l1 5-2 2-4-7z';
		return '<button type="submit" name="pknife_way" value="' . $way . '" title="' . esc_attr( $title ) . '" aria-pressed="' . ( $mine ? 'true' : 'false' ) . '"><svg viewBox="0 0 20 20" width="16" height="16" aria-hidden="true"><path fill="currentColor" d="' . $path . '"/></svg> <span class="pknife-vote-label">' . esc_html( $label ) . '</span> <span class="pknife-vote-count">' . esc_html( number_format_i18n( $count ) ) . '</span></button>';
	};
	$again             = __( 'Take back your vote', 'pocket-knife' );
	$html              = $button( 'up', __( 'I like it', 'pocket-knife' ), 'u' === $mine ? $again : __( 'Vote in favor', 'pocket-knife' ), $up, 'u' === $mine );
	if ( 'both' === pknife_get( "$kind-votes", 'style' ) ) {
		$html .= $button( 'down', __( 'I do not like it', 'pocket-knife' ), 'd' === $mine ? $again : __( 'Vote against', 'pocket-knife' ), $down, 'd' === $mine );
	}
	$status = '';
	// phpcs:disable WordPress.Security.NonceVerification
	if ( '' === $result && ( $_GET['pknife_voted'] ?? '' ) === $name ) {
		$result = sanitize_key( $_GET['pknife_vote_result'] ?? '' );
	}
	// phpcs:enable
	if ( '' !== $result ) {
		$messages = array(
			'ok'    => __( 'Thank you, your vote has been counted.', 'pocket-knife' ),
			'none'  => __( 'You have taken back your vote.', 'pocket-knife' ),
			'limit' => __( 'There have been too many votes from your connection today.', 'pocket-knife' ),
		);
		$status   = $messages[ $result ] ?? '';
	}
	$title = 'post' === $kind ? pknife_get( 'post-votes', 'title' ) : '';
	return '<form class="pknife-vote pknife-vote-' . $kind . '" id="pknife-vote-' . $name . '" method="post" action="' . esc_url( home_url( '/' ) ) . '">'
		. ( '' !== $title ? '<span class="pknife-vote-title">' . esc_html( $title ) . '</span>' : '' )
		. '<input type="hidden" name="pknife_vote" value="' . $name . '">' . $html
		. ( '' !== $status ? '<output class="pknife-vote-status">' . esc_html( $status ) . '</output>' : '' ) . '</form>';
}
