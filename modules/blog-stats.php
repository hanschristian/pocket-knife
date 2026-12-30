<?php
/**
 * Shortcodes that write up-to-date data: figures of the site, the site itself,
 * dates, the entry they are in, and lists. Their descriptions are in
 * modules/shortcode-list.php.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Wraps a number, so that it can be styled.
 *
 * @param string $key   Name used in the class.
 * @param int    $count The number.
 */
function pknife_count_wrap( $key, $count ) {
	return '<span class="pknife-count-' . esc_attr( $key ) . '">' . ( pknife_get( 'blog-stats', 'separator' ) ? esc_html( number_format_i18n( (int) $count ) ) : (int) $count ) . '</span>';
}

/**
 * Public post types among the ones written, separated by commas.
 *
 * @param string $list Written list.
 * @return string[]
 */
function pknife_data_types( $list ) {
	return array_values( array_filter( array_map( 'sanitize_key', explode( ',', (string) $list ) ), 'is_post_type_viewable' ) );
}

/**
 * Taxonomy by its identifier or, if it is a custom one, by its address.
 *
 * @param string $tax Written name.
 */
function pknife_data_taxonomy( $tax ) {
	$tax = sanitize_key( $tax );
	return taxonomy_exists( $tax ) ? $tax : ( array_column( pknife_get( 'taxonomies', 'items' ), 'key', 'slug' )[ $tax ] ?? $tax );
}

/**
 * A date with its machine-readable version.
 *
 * @param int    $time   Unix time.
 * @param string $format PHP date format; empty for the one of the site.
 * @param string $class  Extra classes.
 */
function pknife_data_time( $time, $format = '', $class = '' ) {
	return $time ? '<time class="' . esc_attr( trim( 'pknife-date ' . $class ) ) . '" datetime="' . esc_attr( wp_date( 'c', $time ) ) . '">' . esc_html( wp_date( '' !== $format ? $format : get_option( 'date_format' ), $time ) ) . '</time>' : '';
}

/**
 * The published entry a shortcode talks about: the one written or the current one.
 *
 * @param array $atts Attributes with "id".
 * @return WP_Post|null
 */
function pknife_data_post( $atts ) {
	$post = get_post( absint( $atts['id'] ) ?: null );
	return $post && ( ! absint( $atts['id'] ) || ( 'publish' === $post->post_status && is_post_type_viewable( $post->post_type ) ) ) ? $post : null;
}

/**
 * List of links to entries.
 *
 * @param array $args WP_Query arguments.
 */
function pknife_data_list( $args ) {
	$items = '';
	foreach ( get_posts( $args + array( 'post_status' => 'publish', 'suppress_filters' => false ) ) as $post ) {
		$items .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '">' . wp_kses_post( get_the_title( $post ) ) . '</a></li>';
	}
	return $items ? '<ul class="pknife-list">' . $items . '</ul>' : '';
}

/*
 * Tag => attributes with their default value, and what it writes.
 */
$pknife_data = array(
	// Figures.
	'count_posts'       => array(
		array( 'type' => 'post' ),
		fn( $a ) => pknife_count_wrap( 'posts', array_sum( array_map( fn( $type ) => wp_count_posts( $type )->publish ?? 0, pknife_data_types( $a['type'] ) ) ) ),
	),
	'count_users'       => array( array(), fn() => pknife_count_wrap( 'users', count_users()['total_users'] ) ),
	'count_authors'     => array(
		array(),
		fn() => pknife_count_wrap( 'authors', count( get_users( array( 'has_published_posts' => array( 'post' ), 'fields' => 'ID' ) ) ) ),
	),
	'count_comments'    => array( array(), fn() => pknife_count_wrap( 'comments', wp_count_comments()->total_comments ) ),
	'count_cats'        => array(
		array(),
		fn() => pknife_count_wrap( 'cats', wp_count_terms( array( 'taxonomy' => 'category', 'hide_empty' => true ) ) ),
	),
	'count_tax'         => array(
		array( 'tax' => 'post_tag', 'empty' => 'yes' ),
		function ( $a ) {
			$count = wp_count_terms( array( 'taxonomy' => pknife_data_taxonomy( $a['tax'] ), 'hide_empty' => 'no' === $a['empty'] ) );
			return is_wp_error( $count ) ? '' : pknife_count_wrap( 'tax', $count );
		},
	),
	'count_term'        => array(
		array( 'term' => '', 'tax' => 'category' ),
		function ( $a ) {
			$tax  = pknife_data_taxonomy( $a['tax'] );
			$term = get_term_by( 'slug', sanitize_title( $a['term'] ), $tax ) ?: get_term_by( 'name', $a['term'], $tax );
			return $term ? pknife_count_wrap( 'term', $term->count ) : '';
		},
	),
	'count_media'       => array(
		array( 'type' => 'image' ),
		function ( $a ) {
			$counts = (array) wp_count_attachments( 'all' === $a['type'] ? '' : sanitize_key( $a['type'] ) );
			unset( $counts['trash'] );
			return pknife_count_wrap( 'media', array_sum( $counts ) );
		},
	),

	// The site.
	'site_name'         => array( array(), fn() => esc_html( get_bloginfo( 'name', 'raw' ) ) ),
	'site_description'  => array( array(), fn() => esc_html( get_bloginfo( 'description', 'raw' ) ) ),
	'site_link'         => array(
		array( 'text' => '' ),
		fn( $a ) => '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html( '' !== $a['text'] ? $a['text'] : get_bloginfo( 'name', 'raw' ) ) . '</a>',
	),
	'email'             => array(
		array( 'address' => '', 'text' => '' ),
		function ( $a ) {
			$email = sanitize_email( $a['address'] );
			return $email ? '<a href="' . esc_attr( 'mailto:' ) . antispambot( $email, 1 ) . '">' . ( '' !== $a['text'] ? esc_html( $a['text'] ) : antispambot( $email ) ) . '</a>' : '';
		},
	),
	'search'            => array( array(), fn() => get_search_form( array( 'echo' => false ) ) ),
	'menu'              => array(
		array( 'name' => '' ),
		fn( $a ) => '' !== $a['name'] && wp_get_nav_menu_object( $a['name'] ) ? (string) wp_nav_menu( array( 'menu' => $a['name'], 'echo' => false, 'container' => 'nav', 'fallback_cb' => false ) ) : '',
	),

	// Dates.
	'last_update'       => array(
		array( 'format' => '', 'type' => '', 'drafts' => 'no', 'class' => '' ),
		function ( $a ) {
			$types = '' !== $a['type'] ? pknife_data_types( $a['type'] ) : array_keys( pknife_types() );
			$last  = $types ? get_posts(
				array(
					'post_type'   => $types,
					'post_status' => 'yes' === $a['drafts'] ? array( 'publish', 'draft', 'pending', 'future', 'private' ) : 'publish',
					'numberposts' => 1,
					'orderby'     => 'modified',
				)
			) : array();
			$format = '' !== $a['format'] ? $a['format'] : get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
			return $last ? pknife_data_time( (int) get_post_timestamp( $last[0], 'modified' ), $format, 'pknife-last-update ' . $a['class'] ) : '';
		},
	),
	'today'             => array( array( 'format' => '' ), fn( $a ) => pknife_data_time( time(), $a['format'] ) ),
	'year'              => array( array(), fn() => esc_html( wp_date( 'Y' ) ) ),
	'first_post_date'   => array(
		array( 'format' => '' ),
		function ( $a ) {
			$first = get_posts( array( 'numberposts' => 1, 'order' => 'ASC' ) );
			return $first ? pknife_data_time( (int) get_post_timestamp( $first[0] ), $a['format'] ) : '';
		},
	),
	'years_since'       => array(
		array( 'date' => '' ),
		function ( $a ) {
			$start = '' !== $a['date'] ? date_create_immutable( $a['date'], wp_timezone() ) : false;
			if ( '' === $a['date'] ) {
				$first = get_posts( array( 'numberposts' => 1, 'order' => 'ASC' ) );
				$start = $first ? get_post_datetime( $first[0] ) : false;
			}
			return $start ? pknife_count_wrap( 'years', $start->diff( current_datetime() )->y ) : '';
		},
	),

	// The entry.
	'post_title'        => array(
		array( 'id' => 0, 'link' => 'no' ),
		function ( $a ) {
			$post  = pknife_data_post( $a );
			$title = $post ? wp_kses_post( get_the_title( $post ) ) : '';
			return $title && 'yes' === $a['link'] ? '<a href="' . esc_url( get_permalink( $post ) ) . '">' . $title . '</a>' : $title;
		},
	),
	'post_date'         => array(
		array( 'id' => 0, 'format' => '' ),
		function ( $a ) {
			$post = pknife_data_post( $a );
			return $post ? pknife_data_time( (int) get_post_timestamp( $post ), $a['format'] ) : '';
		},
	),
	'post_modified'     => array(
		array( 'id' => 0, 'format' => '' ),
		function ( $a ) {
			$post = pknife_data_post( $a );
			return $post ? pknife_data_time( (int) get_post_timestamp( $post, 'modified' ), $a['format'] ) : '';
		},
	),
	'post_author'       => array(
		array( 'id' => 0, 'link' => 'yes' ),
		function ( $a ) {
			$post = pknife_data_post( $a );
			$name = $post ? esc_html( get_the_author_meta( 'display_name', (int) $post->post_author ) ) : '';
			return $name && 'yes' === $a['link'] ? '<a href="' . esc_url( get_author_posts_url( (int) $post->post_author ) ) . '">' . $name . '</a>' : $name;
		},
	),
	'post_terms'        => array(
		array( 'id' => 0, 'tax' => 'category' ),
		function ( $a ) {
			$post = pknife_data_post( $a );
			$list = $post ? get_the_term_list( $post->ID, pknife_data_taxonomy( $a['tax'] ), '', ', ' ) : '';
			return is_string( $list ) ? $list : '';
		},
	),
	'post_comments'     => array(
		array( 'id' => 0 ),
		function ( $a ) {
			$post = pknife_data_post( $a );
			return $post ? pknife_count_wrap( 'post-comments', $post->comment_count ) : '';
		},
	),

	// Lists.
	'latest_posts'      => array(
		array( 'number' => 5 ),
		fn( $a ) => pknife_data_list( array( 'numberposts' => min( 50, max( 1, absint( $a['number'] ) ) ) ) ),
	),
	'updated_posts'     => array(
		array( 'number' => 5 ),
		fn( $a ) => pknife_data_list( array( 'numberposts' => min( 50, max( 1, absint( $a['number'] ) ) ), 'orderby' => 'modified' ) ),
	),
	'random_posts'      => array(
		array( 'number' => 1 ),
		fn( $a ) => pknife_data_list( array( 'numberposts' => min( 50, max( 1, absint( $a['number'] ) ) ), 'orderby' => 'rand' ) ),
	),
	'terms'             => array(
		array( 'tax' => 'category', 'number' => 20, 'order' => 'count', 'counts' => 'no' ),
		function ( $a ) {
			$tax = pknife_data_taxonomy( $a['tax'] );
			if ( ! is_taxonomy_viewable( $tax ) ) {
				return '';
			}
			$terms = get_terms( array( 'taxonomy' => $tax, 'number' => absint( $a['number'] ), 'orderby' => 'name' === $a['order'] ? 'name' : 'count', 'order' => 'name' === $a['order'] ? 'ASC' : 'DESC' ) );
			$items = '';
			foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
				$items .= '<li><a href="' . esc_url( get_term_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>' . ( 'yes' === $a['counts'] ? ' (' . esc_html( number_format_i18n( $term->count ) ) . ')' : '' ) . '</li>';
			}
			return $items ? '<ul class="pknife-list">' . $items . '</ul>' : '';
		},
	),
	'archives'          => array(
		array( 'by' => 'monthly', 'number' => '' ),
		fn( $a ) => '<ul class="pknife-list">' . wp_get_archives( array( 'type' => 'yearly' === $a['by'] ? 'yearly' : 'monthly', 'limit' => absint( $a['number'] ) ?: '', 'show_post_count' => true, 'echo' => false ) ) . '</ul>',
	),
);

foreach ( $pknife_data as $pknife_tag => list( $pknife_defaults, $pknife_write ) ) {
	add_shortcode( "pknife_$pknife_tag", fn( $atts ) => $pknife_write( shortcode_atts( $pknife_defaults, $atts, "pknife_$pknife_tag" ) ) );
}
unset( $pknife_data, $pknife_tag, $pknife_defaults, $pknife_write );
