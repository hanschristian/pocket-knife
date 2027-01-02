<?php
/**
 * More widgets. Each one is a list of fields and a function that prints it; the
 * class below does the rest. The settings decide which ones are offered.
 */

defined( 'ABSPATH' ) || exit;

require_once PKNIFE_DIR . 'modules/feeds.php';

/**
 * Description, fields and function of each widget.
 *
 * @return array[]
 */
function pknife_more_widgets() {
	$number = fn( $label, $default, $max ) => array( 'type' => 'number', 'label' => $label, 'default' => $default, 'min' => 1, 'max' => $max );
	$check  = fn( $label, $default = 1 ) => array( 'type' => 'check', 'label' => $label, 'default' => $default );
	$text   = fn( $label, $help = '' ) => array( 'type' => 'text', 'label' => $label, 'default' => '', 'help' => $help );
	$posts  = __( 'Number of posts', 'pocket-knife' );
	return array(
		'about'       => array(
			__( 'Your photo, a few lines and a link.', 'pocket-knife' ),
			array(
				'image' => array( 'type' => 'image', 'label' => __( 'Image', 'pocket-knife' ), 'default' => 0 ),
				'round' => $check( __( 'Round image', 'pocket-knife' ) ),
				'name'  => $text( __( 'Name', 'pocket-knife' ) ),
				'text'  => array( 'type' => 'textarea', 'label' => __( 'Text', 'pocket-knife' ), 'default' => '' ),
				'url'   => $text( __( 'Address of the link', 'pocket-knife' ) ),
				'link'  => $text( __( 'Text of the link', 'pocket-knife' ) ),
			),
			'pknife_widget_about',
		),
		'authors'     => array(
			__( 'Who writes on the site, with their picture and number of posts.', 'pocket-knife' ),
			array( 'number' => $number( __( 'Number of authors', 'pocket-knife' ), 5, 50 ), 'latest' => $check( __( 'Show the latest post of each one', 'pocket-knife' ) ) ),
			'pknife_widget_authors',
		),
		'on-this-day' => array(
			__( 'What you published on a day like today in other years. It is hidden on the days without posts.', 'pocket-knife' ),
			array( 'number' => $number( $posts, 5, 20 ), 'images' => $check( __( 'Show the images', 'pocket-knife' ) ) ),
			'pknife_widget_on_this_day',
		),
		'tabs'        => array(
			__( 'Three lists in the space of one.', 'pocket-knife' ),
			array( 'number' => $number( $posts, 5, 20 ), 'images' => $check( __( 'Show the images', 'pocket-knife' ) ) ),
			'pknife_widget_tabs',
		),
		'mosaic'      => array(
			__( 'The images of your posts in a grid. Each one leads to its post.', 'pocket-knife' ),
			array(
				'number'  => $number( __( 'Number of images', 'pocket-knife' ), 9, 30 ),
				'columns' => $number( __( 'Columns', 'pocket-knife' ), 3, 6 ),
				'order'   => array( 'type' => 'select', 'label' => __( 'Which posts', 'pocket-knife' ), 'options' => array( 'date' => __( 'Latest', 'pocket-knife' ), 'rand' => __( 'Random', 'pocket-knife' ) ), 'default' => 'date' ),
			),
			'pknife_widget_mosaic',
		),
		'archive'     => array(
			__( 'The years of the site. Each one opens to show its months.', 'pocket-knife' ),
			array( 'counts' => $check( __( 'Show the number of posts', 'pocket-knife' ) ) ),
			'pknife_widget_archive',
		),
		'figures'     => array(
			__( 'Posts, comments, views and years online.', 'pocket-knife' ),
			array(
				'posts'    => $check( __( 'Posts', 'pocket-knife' ) ),
				'comments' => $check( __( 'Comments', 'pocket-knife' ) ),
				'views'    => $check( __( 'Views (it needs the view counter)', 'pocket-knife' ) ),
				'authors'  => $check( __( 'Authors', 'pocket-knife' ), 0 ),
				'years'    => $check( __( 'Years online', 'pocket-knife' ) ),
			),
			'pknife_widget_figures',
		),
		'countdown'   => array(
			__( 'The days left until a date or, once it has passed, the days since then.', 'pocket-knife' ),
			array( 'date' => array( 'type' => 'date', 'label' => __( 'Date', 'pocket-knife' ), 'default' => '' ), 'event' => $text( __( 'What happens that day', 'pocket-knife' ) ) ),
			'pknife_widget_countdown',
		),
		'comments'    => array(
			__( 'What your readers have just said, with their picture.', 'pocket-knife' ),
			array( 'number' => $number( __( 'Number of comments', 'pocket-knife' ), 5, 20 ), 'words' => $number( __( 'Words of each comment', 'pocket-knife' ), 15, 100 ) ),
			'pknife_widget_comments',
		),
		'commenters'  => array(
			__( 'The names that appear most in the comments, without counting those who write on the site.', 'pocket-knife' ),
			array( 'number' => $number( __( 'Number of readers', 'pocket-knife' ), 5, 20 ), 'months' => array( 'type' => 'number', 'label' => __( 'Only the last months (0: always)', 'pocket-knife' ), 'default' => 0, 'min' => 0, 'max' => 120 ), 'counts' => $check( __( 'Show the number of comments', 'pocket-knife' ) ) ),
			'pknife_widget_commenters',
		),
		'phrase'      => array(
			__( 'One of the phrases of your list, which is in “Random phrases”.', 'pocket-knife' ),
			array(),
			'pknife_widget_phrase',
		),
		'feed'        => array(
			__( 'The latest headlines of a feed (RSS).', 'pocket-knife' ),
			array( 'url' => $text( __( 'Address of the feed', 'pocket-knife' ) ), 'number' => $number( __( 'Number of headlines', 'pocket-knife' ), 5, 30 ), 'date' => $check( __( 'Show the date', 'pocket-knife' ), 0 ) ),
			fn( $params ) => '' === $params['url'] ? '' : pknife_feed_list( $params['url'], $params['number'], $params['date'] ),
		),
		'links'       => array(
			__( 'The list of sites you like, as blogs have always had.', 'pocket-knife' ),
			array( 'items' => array( 'type' => 'lines', 'label' => __( 'One per line: name | address', 'pocket-knife' ), 'default' => '' ) ),
			'pknife_widget_links',
		),
	);
}

/**
 * List of posts for these widgets.
 *
 * @param WP_Post[] $posts  Posts.
 * @param bool      $images Whether the images are shown.
 * @param callable  $meta   Text under the title, already escaped.
 */
function pknife_widget_posts( $posts, $images, $meta ) {
	$html = '';
	foreach ( $posts as $post ) {
		$under = $meta( $post );
		$html .= '<li><a href="' . esc_url( get_permalink( $post ) ) . '">'
			. ( $images ? '<span class="pknife-posts-image">' . get_the_post_thumbnail( $post, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '80px' ) ) . '</span>' : '' )
			. '<span class="pknife-posts-text"><span class="pknife-posts-title">' . wp_kses_post( get_the_title( $post ) ) . '</span>' . ( $under ? '<span class="pknife-posts-meta">' . $under . '</span>' : '' ) . '</span></a></li>';
	}
	return $html ? '<ul class="pknife-posts pknife-posts-list">' . $html . '</ul>' : '';
}

function pknife_widget_about( $params ) {
	$image = $params['image'] ? wp_get_attachment_image( $params['image'], 'medium', false, array( 'alt' => '', 'class' => $params['round'] ? 'pknife-about-round' : '' ) ) : '';
	$html  = $image . ( '' !== $params['name'] ? '<p class="pknife-about-name">' . esc_html( $params['name'] ) . '</p>' : '' ) . ( '' !== $params['text'] ? wpautop( wp_kses_post( $params['text'] ) ) : '' )
		. ( '' !== $params['url'] && '' !== $params['link'] ? '<p><a href="' . esc_url( $params['url'] ) . '">' . esc_html( $params['link'] ) . '</a></p>' : '' );
	return $html ? '<div class="pknife-about">' . $html . '</div>' : '';
}

function pknife_widget_authors( $params ) {
	$html = '';
	foreach ( get_users( array( 'has_published_posts' => array( 'post' ), 'orderby' => 'post_count', 'order' => 'DESC', 'number' => $params['number'] ) ) as $user ) {
		$count  = (int) count_user_posts( $user->ID, 'post', true );
		$latest = $params['latest'] ? get_posts( array( 'author' => $user->ID, 'numberposts' => 1 ) ) : array();
		$html  .= '<li>' . get_avatar( $user->ID, 48, '', '' ) . '<div><a class="pknife-person" href="' . esc_url( get_author_posts_url( $user->ID ) ) . '">' . esc_html( $user->display_name ) . '</a>'
			/* translators: %s: number of posts. */
			. '<span class="pknife-posts-meta">' . esc_html( sprintf( _n( '%s post', '%s posts', $count, 'pocket-knife' ), number_format_i18n( $count ) ) ) . '</span>'
			. ( $latest ? '<a href="' . esc_url( get_permalink( $latest[0] ) ) . '">' . wp_kses_post( get_the_title( $latest[0] ) ) . '</a>' : '' ) . '</div></li>';
	}
	return $html ? '<ul class="pknife-people">' . $html . '</ul>' : '';
}

function pknife_widget_on_this_day( $params ) {
	$today = current_datetime();
	$posts = get_posts(
		array(
			'numberposts'  => $params['number'],
			'has_password' => false,
			'date_query'   => array(
				array( 'month' => (int) $today->format( 'n' ), 'day' => (int) $today->format( 'j' ) ),
				array( 'before' => $today->format( 'Y-01-01 00:00:00' ) ),
			),
		)
	);
	return pknife_widget_posts( $posts, $params['images'], fn( $post ) => esc_html( get_the_date( 'Y', $post ) ) );
}

function pknife_widget_tabs( $params ) {
	$query = array( 'numberposts' => $params['number'], 'has_password' => false );
	$views = pknife_on( 'post-views' );
	$tabs  = array(
		array( $views ? __( 'Most viewed', 'pocket-knife' ) : '', $views ? get_posts( $query + array( 'orderby' => 'post_views', 'suppress_filters' => false ) ) : array() ),
		array( __( 'Latest', 'pocket-knife' ), get_posts( $query ) ),
		array( __( 'Most commented', 'pocket-knife' ), array_filter( get_posts( $query + array( 'orderby' => 'comment_count' ) ), fn( $post ) => $post->comment_count > 0 ) ),
	);
	$name  = wp_unique_id( 'pknife-tabs-' );
	$html  = '';
	foreach ( array_filter( $tabs, fn( $tab ) => $tab[1] ) as $tab ) {
		$html .= '<div class="pknife-tab"><label><input type="radio" name="' . $name . '"' . ( '' === $html ? ' checked' : '' ) . '> ' . esc_html( $tab[0] ) . '</label>' . pknife_widget_posts( $tab[1], $params['images'], fn( $post ) => esc_html( get_the_date( '', $post ) ) ) . '</div>';
	}
	return $html ? '<div class="pknife-tabs" role="group" aria-label="' . esc_attr__( 'Lists of posts', 'pocket-knife' ) . '">' . $html . '</div>' : '';
}

function pknife_widget_mosaic( $params ) {
	$html = '';
	foreach ( get_posts( array( 'numberposts' => $params['number'], 'orderby' => $params['order'], 'has_password' => false, 'meta_key' => '_thumbnail_id' ) ) as $post ) { // phpcs:ignore WordPress.DB.SlowDBQuery
		$title = wp_strip_all_tags( get_the_title( $post ) );
		$image = get_the_post_thumbnail( $post, 'thumbnail', array( 'alt' => $title, 'loading' => 'lazy' ) );
		$html .= $image ? '<li><a href="' . esc_url( get_permalink( $post ) ) . '" title="' . esc_attr( $title ) . '">' . $image . '</a></li>' : '';
	}
	return $html ? '<ul class="pknife-mosaic" style="--pknife-columns:' . (int) $params['columns'] . '">' . $html . '</ul>' : '';
}

function pknife_widget_archive( $params ) {
	global $wpdb, $wp_locale;
	$key  = 'pknife_archive_' . wp_cache_get_last_changed( 'posts' );
	$rows = wp_cache_get( $key, 'pknife' );
	if ( false === $rows ) {
		$rows = $wpdb->get_results( "SELECT YEAR(post_date) AS year, MONTH(post_date) AS month, COUNT(*) AS count FROM $wpdb->posts WHERE post_type = 'post' AND post_status = 'publish' GROUP BY year, month ORDER BY year DESC, month DESC" ); // phpcs:ignore WordPress.DB
		wp_cache_set( $key, $rows, 'pknife', DAY_IN_SECONDS );
	}
	$years = array();
	foreach ( $rows as $row ) {
		$years[ $row->year ][ $row->month ] = (int) $row->count;
	}
	$shown = is_date() || is_single() ? (int) get_the_date( 'Y', is_single() ? get_queried_object_id() : null ) : (int) array_key_first( $years );
	$count = fn( $number ) => $params['counts'] ? ' <span class="pknife-archive-count">(' . esc_html( number_format_i18n( $number ) ) . ')</span>' : '';
	$html  = '';
	foreach ( $years as $year => $months ) {
		$list = '';
		foreach ( $months as $month => $number ) {
			$list .= '<li><a href="' . esc_url( get_month_link( $year, $month ) ) . '">' . esc_html( $wp_locale->get_month( $month ) ) . '</a>' . $count( $number ) . '</li>';
		}
		$html .= '<details' . ( $year === $shown ? ' open' : '' ) . '><summary>' . (int) $year . $count( array_sum( $months ) ) . '</summary><ul>' . $list . '</ul></details>';
	}
	return $html ? '<div class="pknife-archive">' . $html . '</div>' : '';
}

function pknife_widget_figures( $params ) {
	$first = $params['years'] ? get_posts( array( 'numberposts' => 1, 'order' => 'ASC' ) ) : array();
	$rows  = array(
		__( 'Posts', 'pocket-knife' )        => $params['posts'] ? (int) wp_count_posts()->publish : 0,
		__( 'Comments', 'pocket-knife' )     => $params['comments'] ? (int) wp_count_comments()->approved : 0,
		__( 'Views', 'pocket-knife' )        => $params['views'] && function_exists( 'pknife_total_views' ) ? pknife_total_views() : 0,
		__( 'Authors', 'pocket-knife' )      => $params['authors'] ? count( get_users( array( 'has_published_posts' => array( 'post' ), 'fields' => 'ID' ) ) ) : 0,
		__( 'Years online', 'pocket-knife' ) => $first ? get_post_datetime( $first[0] )->diff( current_datetime() )->y : 0,
	);
	$html  = '';
	foreach ( array_filter( $rows ) as $label => $number ) {
		$html .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( number_format_i18n( $number ) ) . '</dd></div>';
	}
	return $html ? '<dl class="pknife-figures">' . $html . '</dl>' : '';
}

function pknife_widget_countdown( $params ) {
	$date = '' !== $params['date'] ? date_create_immutable( $params['date'], wp_timezone() ) : false;
	if ( ! $date ) {
		return '';
	}
	$days = (int) current_datetime()->setTime( 0, 0 )->diff( $date->setTime( 0, 0 ) )->format( '%r%a' );
	$far  = abs( $days );
	if ( 0 === $days ) {
		$text = '<strong class="pknife-countdown-number">' . esc_html__( 'Today', 'pocket-knife' ) . '</strong>';
	} else {
		/* translators: %s: number of days. */
		$text = $days > 0 ? _n( '%s day left', '%s days left', $far, 'pocket-knife' ) : _n( '%s day since then', '%s days since then', $far, 'pocket-knife' );
		$text = sprintf( esc_html( $text ), '<strong class="pknife-countdown-number">' . esc_html( number_format_i18n( $far ) ) . '</strong>' );
	}
	return '<div class="pknife-countdown">' . ( '' !== $params['event'] ? '<p class="pknife-countdown-event">' . esc_html( $params['event'] ) . '</p>' : '' ) . "<p>$text</p>"
		. '<p class="pknife-posts-meta"><time datetime="' . esc_attr( $date->format( 'c' ) ) . '">' . esc_html( wp_date( get_option( 'date_format' ), $date->getTimestamp() ) ) . '</time></p></div>';
}

function pknife_widget_comments( $params ) {
	$html = '';
	foreach ( get_comments( array( 'number' => $params['number'], 'status' => 'approve', 'type' => 'comment', 'post_status' => 'publish' ) ) as $comment ) {
		$post = (int) $comment->comment_post_ID;
		if ( '' === get_post_field( 'post_password', $post ) ) {
			$html .= '<li>' . get_avatar( $comment, 48, '', '' ) . '<div><span class="pknife-person">' . esc_html( get_comment_author( $comment ) ) . '</span> <a href="' . esc_url( get_comment_link( $comment ) ) . '"><q>' . esc_html( wp_trim_words( wp_strip_all_tags( $comment->comment_content ), $params['words'] ) ) . '</q></a>'
				. '<span class="pknife-posts-meta">' . wp_kses_post( get_the_title( $post ) ) . '</span></div></li>';
		}
	}
	return $html ? '<ul class="pknife-people">' . $html . '</ul>' : '';
}

function pknife_widget_commenters( $params ) {
	global $wpdb;
	$key  = 'pknife_commenters_' . md5( wp_json_encode( array( $params['number'], $params['months'] ) ) );
	$rows = get_transient( $key );
	if ( false === $rows ) {
		$staff = implode( ',', array_map( 'intval', get_users( array( 'capability' => 'edit_posts', 'fields' => 'ID' ) ) ) ) ?: '0';
		$from  = $params['months'] ? gmdate( 'Y-m-d H:i:s', strtotime( "-{$params['months']} months" ) ) : '1970-01-01 00:00:00';
		// The address only groups the comments of the same person: it is not kept nor shown.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT MAX(comment_author) AS name, COUNT(*) AS count FROM $wpdb->comments WHERE comment_approved = '1' AND comment_type IN ('', 'comment') AND comment_author <> '' AND comment_author_email <> '' AND user_id NOT IN ($staff) AND comment_date_gmt >= %s GROUP BY comment_author_email ORDER BY count DESC, name LIMIT %d", $from, $params['number'] ), ARRAY_A ); // phpcs:ignore WordPress.DB
		set_transient( $key, $rows, HOUR_IN_SECONDS );
	}
	$html = '';
	foreach ( $rows as $row ) {
		/* translators: %s: number of comments. */
		$html .= '<li><span class="pknife-person">' . esc_html( $row['name'] ) . '</span>' . ( $params['counts'] ? ' <span class="pknife-posts-meta">' . esc_html( sprintf( _n( '%s comment', '%s comments', (int) $row['count'], 'pocket-knife' ), number_format_i18n( (int) $row['count'] ) ) ) . '</span>' : '' ) . '</li>';
	}
	return $html ? '<ol class="pknife-commenters">' . $html . '</ol>' : '';
}

function pknife_widget_phrase() {
	$phrase = function_exists( 'pknife_random_phrase' ) ? pknife_random_phrase() : '';
	return '' === $phrase ? '' : '<p class="pknife-phrase pknife-phrase-widget">' . $phrase . '</p>';
}

function pknife_widget_links( $params ) {
	$html = '';
	foreach ( explode( "\n", $params['items'] ) as $line ) {
		list( $name, $url ) = array_map( 'trim', explode( '|', $line, 2 ) ) + array( '', '' );
		$url                = esc_url( '' !== $url ? $url : $name );
		$html              .= $url ? '<li><a href="' . $url . '">' . esc_html( $name ) . '</a></li>' : '';
	}
	return $html ? '<ul class="pknife-links">' . $html . '</ul>' : '';
}

/**
 * Any of the widgets above.
 */
class Pknife_Widget extends WP_Widget {

	/**
	 * Fields, with the title first.
	 *
	 * @var array[]
	 */
	private $fields;

	/**
	 * Function that returns the content.
	 *
	 * @var callable
	 */
	private $content;

	public function __construct( $name, $title, $definition ) {
		list( $text, $fields, $this->content ) = $definition;
		$this->fields = array( 'title' => array( 'type' => 'text', 'label' => __( 'Title', 'pocket-knife' ), 'default' => $title ) ) + $fields;
		parent::__construct( "pknife_$name", $title, array( 'classname' => "pknife-widget-$name", 'description' => $text ) );
	}

	private function params( $instance ) {
		return array_merge( wp_list_pluck( $this->fields, 'default' ), (array) $instance );
	}

	public function widget( $args, $instance ) {
		$params = $this->params( $instance );
		$html   = ( $this->content )( $params );
		if ( $html ) {
			$title = apply_filters( 'widget_title', $params['title'], $instance, $this->id_base ); // phpcs:ignore WordPress.NamingConventions
			echo $args['before_widget'] . ( $title ? $args['before_title'] . esc_html( $title ) . $args['after_title'] : '' ) . $html . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in each function.
		}
	}

	public function update( $new_instance, $old_instance ) {
		$clean = array();
		foreach ( $this->fields as $name => $field ) {
			$clean[ $name ] = pknife_clean( $field, $new_instance[ $name ] ?? null, $old_instance[ $name ] ?? '' );
		}
		return $clean;
	}

	public function form( $instance ) {
		$params = $this->params( $instance );
		foreach ( $this->fields as $name => $field ) {
			switch ( $field['type'] ) {
				case 'number':
					pknife_widget_number( $this, $name, $field['label'], $params[ $name ], $field['min'], $field['max'] );
					break;
				case 'check':
					pknife_widget_check( $this, $name, $field['label'], $params[ $name ] );
					break;
				case 'select':
					pknife_widget_select( $this, $name, $field['label'], $params[ $name ], $field['options'] );
					break;
				case 'image':
					echo '<div class="pknife-widget-image"><label for="' . esc_attr( $this->get_field_id( $name ) ) . '">' . esc_html( $field['label'] ) . '</label><br>' . pknife_media_field( $this->get_field_name( $name ), $this->get_field_id( $name ), (int) $params[ $name ] ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
					break;
				case 'lines':
				case 'textarea':
				case 'date':
					$attrs = ' class="widefat" id="' . esc_attr( $this->get_field_id( $name ) ) . '" name="' . esc_attr( $this->get_field_name( $name ) ) . '"';
					echo '<p><label for="' . esc_attr( $this->get_field_id( $name ) ) . '">' . esc_html( $field['label'] ) . '</label>'
						. ( 'date' === $field['type'] ? "<input type=\"datetime-local\"$attrs value=\"" . esc_attr( $params[ $name ] ) . '">' : "<textarea rows=\"6\"$attrs>" . esc_textarea( $params[ $name ] ) . '</textarea>' ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
					break;
				default:
					pknife_widget_text( $this, $name, $field['label'], $params[ $name ] );
			}
		}
	}
}

add_action(
	'widgets_init',
	function () {
		$names = pknife_more_widgets_names();
		foreach ( array_intersect_key( pknife_more_widgets(), array_flip( pknife_get( 'more-widgets', 'use' ) ) ) as $name => $definition ) {
			register_widget( new Pknife_Widget( $name, $names[ $name ], $definition ) );
		}
	}
);

// The image picker of "About me".
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'widgets.php' === $hook ) {
			pknife_media_field_assets();
		}
	}
);
add_action( 'customize_controls_enqueue_scripts', 'pknife_media_field_assets' );
