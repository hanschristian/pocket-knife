<?php
/**
 * Related posts at the end of each post.
 */

defined( 'ABSPATH' ) || exit;

// After the share links, which use the same priority and load first.
add_filter( 'the_content', fn( $content ) => pknife_is_main_content( 'post' ) ? $content . pknife_related_posts( get_the_ID() ) : $content, 50 );

/**
 * IDs of the posts most related to one: those sharing custom taxonomies, then
 * tags, then categories. A term used in few posts says more than a common one.
 *
 * @param int $post_id Post ID.
 * @return int[]
 */
function pknife_related_ids( $post_id ) {
	global $wpdb;
	$taxonomies = pknife_get( 'related', 'by' );
	if ( ! $taxonomies ) {
		return array();
	}
	$in = "'" . implode( "','", array_map( 'esc_sql', $taxonomies ) ) . "'";
	return array_map(
		'intval',
		$wpdb->get_col( // phpcs:ignore WordPress.DB
			$wpdb->prepare(
				"SELECT p.ID
				FROM {$wpdb->term_relationships} mine
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = mine.term_taxonomy_id AND tt.taxonomy IN ($in)
				INNER JOIN {$wpdb->term_relationships} other ON other.term_taxonomy_id = mine.term_taxonomy_id AND other.object_id <> mine.object_id
				INNER JOIN {$wpdb->posts} p ON p.ID = other.object_id AND p.post_type = 'post' AND p.post_status = 'publish' AND p.post_password = ''
				WHERE mine.object_id = %d
				GROUP BY p.ID, p.post_date
				ORDER BY SUM((CASE tt.taxonomy WHEN 'category' THEN 1 WHEN 'post_tag' THEN 2 ELSE 3 END) / SQRT(GREATEST(tt.count, 1))) DESC, p.post_date DESC
				LIMIT %d",
				$post_id,
				pknife_get( 'related', 'number' )
			)
		)
	);
}

/**
 * Related posts section.
 *
 * @param int $post_id Post ID.
 */
function pknife_related_posts( $post_id ) {
	$ids = pknife_related_ids( $post_id );
	if ( ! $ids ) {
		return '';
	}
	_prime_post_caches( $ids );
	$items = '';
	foreach ( $ids as $id ) {
		$image  = get_the_post_thumbnail(
			$id,
			'medium',
			array(
				'alt'     => '',
				'loading' => 'lazy',
				'sizes'   => '(max-width: 599px) 100vw, 300px',
			)
		);
		$items .= '<li><a href="' . esc_url( get_permalink( $id ) ) . '"><span class="pknife-related-image">' . $image . '</span>'
			. '<span class="pknife-related-title">' . wp_kses_post( get_the_title( $id ) ) . '</span></a></li>';
	}
	$title = pknife_get( 'related', 'title' );
	return '<section class="pknife-related" aria-label="' . esc_attr( '' !== $title ? $title : __( 'Related posts', 'pocket-knife' ) ) . '">' . ( '' !== $title ? '<h2>' . esc_html( $title ) . '</h2>' : '' ) . '<ul>' . $items . '</ul></section>';
}
