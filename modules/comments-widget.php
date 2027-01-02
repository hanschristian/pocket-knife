<?php
/**
 * Widget with the most voted comments.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Most voted comments of published entries.
 *
 * @param int $number How many.
 * @return WP_Comment[]
 */
function pknife_top_comments( $number ) {
	return pknife_on( 'comment-votes' ) ? get_comments(
		array(
			'number'      => $number,
			'status'      => 'approve',
			'type'        => 'comment',
			'post_status' => 'publish',
			'meta_query'  => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				'pknife_score' => array(
					'key'     => '_pknife_score',
					'value'   => 0,
					'compare' => '>',
					'type'    => 'SIGNED',
				),
			),
			'orderby'     => array( 'pknife_score' => 'DESC', 'comment_date_gmt' => 'DESC' ),
		)
	) : array();
}

/**
 * List of comments.
 *
 * @param array $params number, words, show_post and show_votes.
 */
function pknife_top_comments_list( $params ) {
	$items = '';
	foreach ( pknife_top_comments( $params['number'] ) as $comment ) {
		// The comments of protected entries are not shown.
		if ( post_password_required( (int) $comment->comment_post_ID ) ) {
			continue;
		}
		$meta = array( esc_html( get_comment_author( $comment ) ) );
		if ( $params['show_post'] ) {
			$meta[] = '<cite>' . wp_kses_post( get_the_title( (int) $comment->comment_post_ID ) ) . '</cite>';
		}
		if ( $params['show_votes'] ) {
			$votes  = (int) get_comment_meta( $comment->comment_ID, '_pknife_score', true );
			$meta[] = esc_html( sprintf( /* translators: %s: number of votes. */ _n( '%s vote', '%s votes', $votes, 'pocket-knife' ), number_format_i18n( $votes ) ) );
		}
		$items .= '<li><a href="' . esc_url( get_comment_link( $comment ) ) . '"><q class="pknife-top-comment">' . esc_html( wp_trim_words( wp_strip_all_tags( $comment->comment_content ), $params['words'] ) ) . '</q></a>'
			. '<span class="pknife-posts-meta">' . implode( ' · ', $meta ) . '</span></li>';
	}
	return $items ? '<ol class="pknife-top-comments">' . $items . '</ol>' : '';
}

/**
 * Comments widget.
 */
class Pknife_Comments_Widget extends WP_Widget {

	const DEFAULTS = array(
		'title'      => null,
		'number'     => 5,
		'words'      => 20,
		'show_post'  => 1,
		'show_votes' => 1,
	);

	private static function settings( $instance ) {
		$params          = array_merge( self::DEFAULTS, $instance );
		$params['title'] = $params['title'] ?? __( 'Most voted comments', 'pocket-knife' );
		return $params;
	}

	public function __construct() {
		parent::__construct(
			'pknife_comments',
			__( 'Most voted comments', 'pocket-knife' ),
			array(
				'classname'   => 'pknife-comments-widget',
				'description' => __( 'The comments your readers liked most.', 'pocket-knife' ),
			)
		);
	}

	public function widget( $args, $instance ) {
		$params = self::settings( $instance );
		$list   = pknife_top_comments_list( $params );
		if ( '' === $list ) {
			return;
		}
		$title = apply_filters( 'widget_title', $params['title'], $instance, $this->id_base ); // phpcs:ignore WordPress.NamingConventions
		echo $args['before_widget'] . ( $title ? $args['before_title'] . esc_html( $title ) . $args['after_title'] : '' ) . $list . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
	}

	public function update( $new_instance, $old_instance ) {
		return array_merge(
			$old_instance,
			array(
				'title'      => sanitize_text_field( $new_instance['title'] ?? '' ),
				'number'     => min( 20, max( 1, absint( $new_instance['number'] ?? 5 ) ) ),
				'words'      => min( 100, max( 5, absint( $new_instance['words'] ?? 20 ) ) ),
				'show_post'  => empty( $new_instance['show_post'] ) ? 0 : 1,
				'show_votes' => empty( $new_instance['show_votes'] ) ? 0 : 1,
			)
		);
	}

	public function form( $instance ) {
		$params = self::settings( $instance );
		pknife_widget_text( $this, 'title', __( 'Title', 'pocket-knife' ), $params['title'] );
		if ( ! pknife_on( 'comment-votes' ) ) {
			echo '<p class="description">' . esc_html__( 'The votes on comments are switched off, so this widget is not shown.', 'pocket-knife' ) . '</p>';
		}
		pknife_widget_number( $this, 'number', __( 'Number of comments', 'pocket-knife' ), $params['number'], 1, 20 );
		pknife_widget_number( $this, 'words', __( 'Words of each comment', 'pocket-knife' ), $params['words'], 5, 100 );
		pknife_widget_check( $this, 'show_post', __( 'Show the title of the entry', 'pocket-knife' ), $params['show_post'] );
		pknife_widget_check( $this, 'show_votes', __( 'Show the votes', 'pocket-knife' ), $params['show_votes'] );
	}
}
add_action( 'widgets_init', fn() => register_widget( 'Pknife_Comments_Widget' ) );

// [pocket_top_comments number="5"]
add_shortcode(
	'pocket_top_comments',
	fn( $atts ) => pknife_top_comments_list( array( 'number' => min( 50, max( 1, absint( shortcode_atts( array( 'number' => 5 ), $atts, 'pocket_top_comments' )['number'] ) ) ) ) + Pknife_Comments_Widget::DEFAULTS )
);
