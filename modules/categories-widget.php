<?php
/**
 * Featured categories widget and the image of each category.
 */

defined( 'ABSPATH' ) || exit;

const PKNIFE_CATEGORY_IMAGE = 'pknife_category_image';

/**
 * Featured categories widget.
 */
class Pknife_Categories_Widget extends WP_Widget {

	const DEFAULTS = array(
		'title'      => null,
		'layout'     => 'vertical-list',
		'filter_ids' => '',
		'orderby'    => 'name',
		'order'      => 'ASC',
		'maximum'    => 0,
		'number'     => 1,
	);
	/**
	 * Designs offered.
	 */
	private static function layouts() {
		return array(
			'vertical-list' => __( 'List', 'pocket-knife' ),
			'tiles'         => __( 'Tiles', 'pocket-knife' ),
		);
	}

	/**
	 * Orders offered.
	 */
	private static function orders() {
		return array(
			'name'    => __( 'Name', 'pocket-knife' ),
			'count'   => __( 'Number of posts', 'pocket-knife' ),
			'include' => __( 'The order in which I have written them', 'pocket-knife' ),
		);
	}

	/**
	 * Settings of a widget, with the default title translated.
	 *
	 * @param array $instance Saved settings.
	 */
	private static function settings( $instance ) {
		$params          = array_merge( self::DEFAULTS, $instance );
		$params['title'] = $params['title'] ?? __( 'Sections', 'pocket-knife' );
		return $params;
	}

	public function __construct() {
		parent::__construct(
			'pknife_categories',
			__( 'Featured categories', 'pocket-knife' ),
			array(
				'classname'   => 'pknife_categories',
				'description' => __( 'The categories with their image.', 'pocket-knife' ),
			)
		);
	}

	public function widget( $args, $instance ) {
		$params     = self::settings( $instance );
		$categories = get_terms(
			array(
				'taxonomy'   => 'category',
				'include'    => wp_parse_id_list( $params['filter_ids'] ),
				'orderby'    => $params['orderby'],
				'order'      => 'DESC' === $params['order'] ? 'DESC' : 'ASC',
				'number'     => absint( $params['maximum'] ) ?: '',
				'hide_empty' => true,
			)
		);
		if ( ! $categories || is_wp_error( $categories ) ) {
			return;
		}
		$items = '';
		foreach ( $categories as $category ) {
			$image  = wp_get_attachment_image( (int) get_term_meta( $category->term_id, PKNIFE_CATEGORY_IMAGE, true ), 'large', false, array( 'alt' => '', 'loading' => 'lazy' ) );
			$items .= '<div class="pknife-featured-item">' . ( $image ? '<div class="pknife-featured-image">' . $image . '</div>' : '' )
				. '<div class="pknife-featured-content"><div class="pknife-featured-inner"><div class="pknife-featured-name">' . esc_html( $category->name ) . '</div>'
				. ( $params['number'] ? '<div class="pknife-featured-count"><span class="pknife-featured-number">' . (int) $category->count . '</span> <span class="pknife-featured-label">' . esc_html__( 'posts', 'pocket-knife' ) . '</span></div>' : '' )
				. '</div></div><a class="pknife-featured-link" href="' . esc_url( get_term_link( $category ) ) . '"><span class="screen-reader-text">' . esc_html( $category->name ) . '</span></a></div>';
		}
		$title = apply_filters( 'widget_title', $params['title'], $instance, $this->id_base ); // phpcs:ignore WordPress.NamingConventions
		// phpcs:ignore WordPress.Security.EscapeOutput
		echo $args['before_widget'] . ( $title ? $args['before_title'] . esc_html( $title ) . $args['after_title'] : '' ) . '<div class="widget-body"><div class="pknife-featured-categories pknife-featured-categories-' . esc_attr( isset( self::layouts()[ $params['layout'] ] ) ? $params['layout'] : 'vertical-list' ) . "\">$items</div></div>" . $args['after_widget'];
	}

	public function update( $new_instance, $old_instance ) {
		$layout  = $new_instance['layout'] ?? '';
		$orderby = $new_instance['orderby'] ?? '';
		return array_merge(
			$old_instance,
			array(
				'title'      => sanitize_text_field( $new_instance['title'] ?? '' ),
				'layout'     => isset( self::layouts()[ $layout ] ) ? $layout : 'vertical-list',
				'filter_ids' => implode( ', ', array_filter( wp_parse_id_list( $new_instance['filter_ids'] ?? '' ) ) ),
				'orderby'    => isset( self::orders()[ $orderby ] ) ? $orderby : 'name',
				'order'      => 'DESC' === ( $new_instance['order'] ?? '' ) ? 'DESC' : 'ASC',
				'maximum'    => absint( $new_instance['maximum'] ?? 0 ),
				'number'     => empty( $new_instance['number'] ) ? 0 : 1,
			)
		);
	}

	public function form( $instance ) {
		$params = self::settings( $instance );
		pknife_widget_text( $this, 'title', __( 'Title', 'pocket-knife' ), $params['title'] );
		pknife_widget_select( $this, 'layout', __( 'Design', 'pocket-knife' ), $params['layout'], self::layouts() );
		pknife_widget_text( $this, 'filter_ids', __( 'Only these categories (their IDs, separated by commas)', 'pocket-knife' ), $params['filter_ids'] );
		pknife_widget_select( $this, 'orderby', __( 'Sort by', 'pocket-knife' ), $params['orderby'], self::orders() );
		pknife_widget_select( $this, 'order', __( 'Direction', 'pocket-knife' ), $params['order'], array( 'ASC' => __( 'Ascending', 'pocket-knife' ), 'DESC' => __( 'Descending', 'pocket-knife' ) ) );
		pknife_widget_number( $this, 'maximum', __( 'Maximum number of categories (0: all)', 'pocket-knife' ), $params['maximum'], 0, 100 );
		pknife_widget_check( $this, 'number', __( 'Show the number of posts', 'pocket-knife' ), $params['number'] );
	}
}
add_action( 'widgets_init', fn() => register_widget( 'Pknife_Categories_Widget' ) );

/*
 * Image of the category, in its add and edit forms.
 */
add_action(
	'category_add_form_fields',
	function () {
		wp_nonce_field( 'pknife_category_image', 'pknife_category_nonce' );
		echo '<div class="form-field"><label for="pknife-category-image">' . esc_html__( 'Category image', 'pocket-knife' ) . '</label>' . pknife_media_field( PKNIFE_CATEGORY_IMAGE, 'pknife-category-image', 0 ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
add_action(
	'category_edit_form_fields',
	function ( $term ) {
		wp_nonce_field( 'pknife_category_image', 'pknife_category_nonce' );
		echo '<tr class="form-field"><th scope="row"><label for="pknife-category-image">' . esc_html__( 'Category image', 'pocket-knife' ) . '</label></th><td>' . pknife_media_field( PKNIFE_CATEGORY_IMAGE, 'pknife-category-image', (int) get_term_meta( $term->term_id, PKNIFE_CATEGORY_IMAGE, true ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		$screen = get_current_screen();
		if ( in_array( $hook, array( 'edit-tags.php', 'term.php' ), true ) && $screen && 'category' === $screen->taxonomy ) {
			pknife_media_field_assets();
		}
	}
);

/**
 * Saves the image. WordPress has already checked who can edit categories.
 *
 * @param int $term_id Category ID.
 */
function pknife_save_category_image( $term_id ) {
	if ( ! isset( $_POST[ PKNIFE_CATEGORY_IMAGE ], $_POST['pknife_category_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['pknife_category_nonce'] ), 'pknife_category_image' ) ) {
		return;
	}
	$image = absint( $_POST[ PKNIFE_CATEGORY_IMAGE ] );
	if ( $image ) {
		update_term_meta( $term_id, PKNIFE_CATEGORY_IMAGE, $image );
	} else {
		delete_term_meta( $term_id, PKNIFE_CATEGORY_IMAGE );
	}
}
add_action( 'created_category', 'pknife_save_category_image' );
add_action( 'edited_category', 'pknife_save_category_image' );
