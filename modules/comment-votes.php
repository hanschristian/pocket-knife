<?php
/**
 * Votes on comments.
 */

defined( 'ABSPATH' ) || exit;

require_once PKNIFE_DIR . 'modules/votes.php';

// The buttons go under each comment of the entry being read, not in lists, feeds or the dashboard.
add_filter(
	'wp_list_comments_args',
	function ( $args ) {
		add_filter( 'comment_text', 'pknife_comment_votes', 50, 2 );
		return $args;
	}
);
add_action( 'wp_footer', fn() => remove_filter( 'comment_text', 'pknife_comment_votes', 50 ), 0 );

/**
 * Adds the buttons after the text.
 *
 * @param string          $text    Comment.
 * @param WP_Comment|null $comment Comment object.
 */
function pknife_comment_votes( $text, $comment = null ) {
	return ! $comment || is_admin() || is_feed() || ! is_singular() ? $text : $text . pknife_votes_form( 'comment', (int) $comment->comment_ID );
}

// Block themes print the comments with blocks, not with the list above.
add_filter(
	'render_block_core/comment-content',
	fn( $html, $block, $instance ) => '' !== $html && ! empty( $instance->context['commentId'] ) ? $html . pknife_votes_form( 'comment', (int) $instance->context['commentId'] ) : $html,
	10,
	3
);
