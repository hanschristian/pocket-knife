<?php
/**
 * Votes on entries.
 */

defined( 'ABSPATH' ) || exit;

require_once PKNIFE_DIR . 'modules/votes.php';

// Before the share buttons (50).
add_filter(
	'the_content',
	function ( $content ) {
		$position = pknife_get( 'post-votes', 'position' );
		$types    = pknife_get( 'post-votes', 'types' );
		if ( 'none' === $position || ! $types || ! pknife_is_main_content( $types ) ) {
			return $content;
		}
		$form = pknife_votes_form( 'post', get_the_ID() );
		return 'before' === $position ? $form . $content : $content . $form;
	},
	45
);

// [pocket_vote] prints the buttons of the entry; [pocket_vote id="123"] those of another one.
add_shortcode(
	'pocket_vote',
	fn( $atts ) => pknife_votes_form( 'post', absint( shortcode_atts( array( 'id' => 0 ), $atts, 'pocket_vote' )['id'] ) ?: (int) get_the_ID() )
);

/**
 * Query arguments of the most voted entries, without those that have no votes in favor of them.
 */
function pknife_votes_query() {
	return array(
		'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery
			'pknife_score' => array(
				'key'     => '_pknife_score',
				'value'   => 0,
				'compare' => '>',
				'type'    => 'SIGNED',
			),
		),
		'orderby'    => array(
			'pknife_score' => 'DESC',
			'date'         => 'DESC',
		),
	);
}

// "Votes" column in the lists of the types that can be voted.
add_action(
	'admin_init',
	function () {
		foreach ( pknife_get( 'post-votes', 'column' ) ? pknife_get( 'post-votes', 'types' ) : array() as $type ) {
			add_filter( "manage_{$type}_posts_columns", fn( $columns ) => $columns + array( 'pknife_votes' => __( 'Votes', 'pocket-knife' ) ) );
			add_action(
				"manage_{$type}_posts_custom_column",
				function ( $column, $post_id ) {
					if ( 'pknife_votes' === $column ) {
						list( $up, $down ) = pknife_votes_get( 'post', $post_id );
						echo esc_html( 'both' === pknife_get( 'post-votes', 'style' ) ? "+$up / −$down" : number_format_i18n( $up ) );
					}
				},
				10,
				2
			);
		}
	}
);
add_action( 'admin_head-edit.php', fn() => print( '<style>.fixed .column-pknife_votes{width:6em}</style>' ) );
