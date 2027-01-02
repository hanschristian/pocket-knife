<?php
/**
 * Widget with a list of posts and their image: most viewed (ever or lately),
 * latest, most commented or random.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Orders offered. "views-N" adds up the views of the last N months.
 *
 * @return array<string, string>
 */
function pknife_posts_orders() {
	return array(
		'views'    => __( 'Most viewed of all time', 'pocket-knife' ),
		'views-12' => __( 'Most viewed of the last year', 'pocket-knife' ),
		'views-2'  => __( 'Most viewed of this month and the previous one', 'pocket-knife' ),
		'votes'    => __( 'Most voted', 'pocket-knife' ),
		'date'     => __( 'Latest', 'pocket-knife' ),
		'comments' => __( 'Most commented', 'pocket-knife' ),
		'random'   => __( 'Random', 'pocket-knife' ),
	);
}

/**
 * Designs offered.
 *
 * @return array<string, string>
 */
function pknife_posts_layouts() {
	return array(
		'list'     => __( 'List with small image', 'pocket-knife' ),
		'numbered' => __( 'Numbered list with small image', 'pocket-knife' ),
		'large'    => __( 'Large image', 'pocket-knife' ),
	);
}

/**
 * IDs of the most viewed posts of the last months, best first.
 *
 * @param int $months Months to add up, counting the current one.
 * @return int[]
 */
function pknife_posts_recent_views( $months ) {
	global $wpdb;
	$from = (int) current_datetime()->modify( 'first day of this month' )->modify( '-' . ( $months - 1 ) . ' months' )->format( 'Ym' );
	$key  = "pknife_top_$from";
	$ids  = get_transient( $key );
	if ( false === $ids ) {
		$ids = array_map(
			'intval',
			$wpdb->get_col( // phpcs:ignore WordPress.DB
				$wpdb->prepare(
					'SELECT v.post_id FROM ' . pknife_views_table() . " v INNER JOIN {$wpdb->posts} p ON p.ID = v.post_id AND p.post_type = 'post' AND p.post_status = 'publish' WHERE v.source IN ('own', 'pvc', 'iawp') AND v.period >= %d GROUP BY v.post_id ORDER BY SUM(v.count) DESC, v.post_id DESC LIMIT 500", // phpcs:ignore WordPress.DB
					$from
				)
			)
		);
		set_transient( $key, $ids, HOUR_IN_SECONDS );
	}
	return $ids;
}

/**
 * Posts widget.
 */
class Pknife_Posts_Widget extends WP_Widget {

	const DEFAULTS = array(
		'title'         => null,
		'number'        => 5,
		'order'         => 'views',
		'category'      => 0,
		'layout'        => 'list',
		'show_date'     => 0,
		'show_views'    => 0,
		'show_votes'    => 0,
		'show_category' => 0,
	);

	/**
	 * Settings of a widget, with the default title translated.
	 *
	 * @param array $instance Saved settings.
	 */
	private static function settings( $instance ) {
		$params          = array_merge( self::DEFAULTS, $instance );
		$params['title'] = $params['title'] ?? __( 'Most viewed', 'pocket-knife' );
		return $params;
	}

	public function __construct() {
		parent::__construct(
			'pknife_posts',
			__( 'Posts with image', 'pocket-knife' ),
			array(
				'classname'   => 'pknife-posts-widget',
				'description' => __( 'The most viewed, the most voted, the latest or the most commented posts.', 'pocket-knife' ),
			)
		);
	}

	/**
	 * Posts to show.
	 *
	 * @param array $params Widget settings.
	 * @return WP_Post[]
	 */
	private function posts( $params ) {
		$query = array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'has_password'        => false,
			'posts_per_page'      => $params['number'],
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'cat'                 => $params['category'],
			// The post being read is not offered again.
			'post__not_in'        => is_single() ? array( get_queried_object_id() ) : array(),
		);
		$views = str_starts_with( $params['order'], 'views' ) && function_exists( 'pknife_views_table' );
		if ( $views && 'views' !== $params['order'] ) {
			// post__in and post__not_in cannot be used together.
			$query['post__in']     = array_diff( pknife_posts_recent_views( (int) substr( $params['order'], 6 ) ), $query['post__not_in'] );
			$query['post__not_in'] = array();
			$query['orderby']      = 'post__in';
			if ( ! $query['post__in'] ) {
				return array();
			}
		} elseif ( 'votes' === $params['order'] && function_exists( 'pknife_votes_query' ) ) {
			$query = array_merge( $query, pknife_votes_query() );
		} else {
			$orders           = array(
				'comments' => 'comment_count',
				'random'   => 'rand',
			);
			$query['orderby'] = $views ? 'post_views' : ( $orders[ $params['order'] ] ?? 'date' );
		}
		return ( new WP_Query( $query ) )->posts;
	}

	public function widget( $args, $instance ) {
		$params = self::settings( $instance );
		$posts  = $this->posts( $params );
		if ( ! $posts ) {
			return;
		}
		$large = 'large' === $params['layout'];
		$items = '';
		foreach ( $posts as $post ) {
			$meta = array();
			if ( $params['show_category'] ) {
				$categories = get_the_category( $post->ID );
				$meta[]     = $categories ? esc_html( $categories[0]->name ) : '';
			}
			if ( $params['show_date'] ) {
				$meta[] = '<time datetime="' . esc_attr( get_the_date( 'c', $post ) ) . '">' . esc_html( get_the_date( '', $post ) ) . '</time>';
			}
			if ( $params['show_views'] && function_exists( 'pknife_get_post_views' ) ) {
				$views  = pknife_get_post_views( $post );
				$meta[] = esc_html( sprintf( /* translators: %s: number of views. */ _n( '%s view', '%s views', $views, 'pocket-knife' ), number_format_i18n( $views ) ) );
			}
			if ( $params['show_votes'] && function_exists( 'pknife_votes_query' ) ) {
				$votes  = (int) get_post_meta( $post->ID, '_pknife_score', true );
				$meta[] = esc_html( sprintf( /* translators: %s: number of votes. */ _n( '%s vote', '%s votes', $votes, 'pocket-knife' ), number_format_i18n( $votes ) ) );
			}
			$meta   = array_filter( $meta );
			$items .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '"><span class="pknife-posts-image">' . get_the_post_thumbnail( $post, $large ? 'medium_large' : 'thumbnail', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => $large ? '(max-width: 600px) 100vw, 360px' : '80px' ) ) . '</span>'
				. '<span class="pknife-posts-text"><span class="pknife-posts-title">' . wp_kses_post( get_the_title( $post ) ) . '</span>'
				. ( $meta ? '<span class="pknife-posts-meta">' . implode( ' · ', $meta ) . '</span>' : '' ) . '</span></a></li>';
		}
		$title = apply_filters( 'widget_title', $params['title'], $instance, $this->id_base ); // phpcs:ignore WordPress.NamingConventions
		$tag   = 'numbered' === $params['layout'] ? 'ol' : 'ul';
		// phpcs:ignore WordPress.Security.EscapeOutput
		echo $args['before_widget'] . ( $title ? $args['before_title'] . esc_html( $title ) . $args['after_title'] : '' ) . "<$tag class=\"pknife-posts pknife-posts-" . esc_attr( $params['layout'] ) . "\">$items</$tag>" . $args['after_widget'];
	}

	public function update( $new_instance, $old_instance ) {
		$order  = $new_instance['order'] ?? '';
		$layout = $new_instance['layout'] ?? '';
		return array_merge(
			$old_instance,
			array(
				'title'         => sanitize_text_field( $new_instance['title'] ?? '' ),
				'number'        => min( 20, max( 1, absint( $new_instance['number'] ?? 5 ) ) ),
				'order'         => isset( pknife_posts_orders()[ $order ] ) ? $order : 'views',
				'category'      => absint( $new_instance['category'] ?? 0 ),
				'layout'        => isset( pknife_posts_layouts()[ $layout ] ) ? $layout : 'list',
				'show_date'     => empty( $new_instance['show_date'] ) ? 0 : 1,
				'show_views'    => empty( $new_instance['show_views'] ) ? 0 : 1,
				'show_votes'    => empty( $new_instance['show_votes'] ) ? 0 : 1,
				'show_category' => empty( $new_instance['show_category'] ) ? 0 : 1,
			)
		);
	}

	public function form( $instance ) {
		$params     = self::settings( $instance );
		$categories = array( 0 => __( 'All', 'pocket-knife' ) ) + wp_list_pluck( get_categories( array( 'hide_empty' => false ) ), 'name', 'term_id' );
		pknife_widget_text( $this, 'title', __( 'Title', 'pocket-knife' ), $params['title'] );
		pknife_widget_select( $this, 'order', __( 'Which posts', 'pocket-knife' ), $params['order'], pknife_posts_orders() );
		if ( ! function_exists( 'pknife_views_table' ) ) {
			echo '<p class="description">' . esc_html__( 'The view counter is switched off: the latest posts will be shown instead of the most viewed.', 'pocket-knife' ) . '</p>';
		}
		if ( ! function_exists( 'pknife_votes_query' ) ) {
			echo '<p class="description">' . esc_html__( 'The votes on entries are switched off: the latest posts will be shown instead of the most voted.', 'pocket-knife' ) . '</p>';
		}
		pknife_widget_number( $this, 'number', __( 'Number of posts', 'pocket-knife' ), $params['number'], 1, 20 );
		pknife_widget_select( $this, 'category', __( 'Category', 'pocket-knife' ), $params['category'], $categories );
		pknife_widget_select( $this, 'layout', __( 'Design', 'pocket-knife' ), $params['layout'], pknife_posts_layouts() );
		pknife_widget_check( $this, 'show_category', __( 'Show the category', 'pocket-knife' ), $params['show_category'] );
		pknife_widget_check( $this, 'show_date', __( 'Show the date', 'pocket-knife' ), $params['show_date'] );
		pknife_widget_check( $this, 'show_views', __( 'Show the views', 'pocket-knife' ), $params['show_views'] );
		pknife_widget_check( $this, 'show_votes', __( 'Show the votes', 'pocket-knife' ), $params['show_votes'] );
	}
}
add_action( 'widgets_init', fn() => register_widget( 'Pknife_Posts_Widget' ) );
