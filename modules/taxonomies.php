<?php
/**
 * Custom taxonomies: ways to classify the entries besides categories and tags.
 * Each one is defined in the settings page.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'init', 'pknife_register_taxonomies', 0 );

/**
 * Registers every taxonomy of the settings.
 */
function pknife_register_taxonomies() {
	foreach ( pknife_get( 'taxonomies', 'items' ) as $item ) {
		$item += PKNIFE_TAXONOMY;
		if ( taxonomy_exists( $item['key'] ) ) {
			continue;
		}
		$editor = $item['writers'] ? 'edit_posts' : 'manage_categories';
		$public = (bool) $item['public'];
		register_taxonomy(
			$item['key'],
			$item['types'],
			array(
				'labels'             => $item['labels'] + pknife_taxonomy_labels( $item ),
				'description'        => $item['description'],
				'public'             => $public,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_nav_menus'  => $public && $item['menus'],
				'show_tagcloud'      => $public && $item['cloud'],
				'show_in_quick_edit' => (bool) $item['quick'],
				'show_admin_column'  => (bool) $item['column'],
				'show_in_rest'       => (bool) $item['rest'],
				'hierarchical'       => (bool) $item['hierarchical'],
				'capabilities'       => array(
					'manage_terms' => $editor,
					'edit_terms'   => $editor,
					'delete_terms' => $editor,
					'assign_terms' => $item['assign'] ? 'edit_posts' : $editor,
				),
				'rewrite'            => $public ? array(
					'slug'         => $item['slug'],
					'with_front'   => (bool) $item['front'],
					'hierarchical' => (bool) $item['nested'],
				) : false,
			) + ( '' !== $item['fallback'] ? array( 'default_term' => $item['fallback'] ) : array() )
		);
	}
}

/**
 * Labels made from the names, for those that are not written by hand.
 *
 * @param array $item Taxonomy.
 */
function pknife_taxonomy_labels( $item ) {
	$plural   = $item['plural'];
	$singular = $item['singular'];
	$many     = mb_strtolower( $plural );
	$one      = mb_strtolower( $singular );
	return array(
		'name'                       => $plural,
		'singular_name'              => $singular,
		'menu_name'                  => $plural,
		/* translators: %s: name of the taxonomy, plural. */
		'search_items'               => sprintf( __( 'Search %s', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, plural. */
		'popular_items'              => sprintf( __( 'Popular: %s', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, plural. */
		'all_items'                  => sprintf( __( 'All: %s', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, singular. */
		'parent_item'                => sprintf( __( 'Parent %s', 'pocket-knife' ), $one ),
		/* translators: %s: name of the taxonomy, singular. */
		'parent_item_colon'          => sprintf( __( 'Parent %s:', 'pocket-knife' ), $one ),
		/* translators: %s: name of the taxonomy, singular. */
		'edit_item'                  => sprintf( __( 'Edit %s', 'pocket-knife' ), $one ),
		/* translators: %s: name of the taxonomy, singular. */
		'view_item'                  => sprintf( __( 'View %s', 'pocket-knife' ), $one ),
		/* translators: %s: name of the taxonomy, singular. */
		'update_item'                => sprintf( __( 'Update %s', 'pocket-knife' ), $one ),
		/* translators: %s: name of the taxonomy, singular. */
		'add_new_item'               => sprintf( __( 'Add %s', 'pocket-knife' ), $one ),
		/* translators: %s: name of the taxonomy, singular. */
		'new_item_name'              => sprintf( __( 'Name of the new %s', 'pocket-knife' ), $one ),
		/* translators: %s: name of the taxonomy, plural. */
		'separate_items_with_commas' => sprintf( __( 'Separate %s with commas', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, plural. */
		'add_or_remove_items'        => sprintf( __( 'Add or remove %s', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, plural. */
		'choose_from_most_used'      => sprintf( __( 'Most used: %s', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, plural. */
		'not_found'                  => sprintf( __( 'No %s found.', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, plural. */
		'no_terms'                   => sprintf( __( 'No %s', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, plural. */
		'items_list_navigation'      => sprintf( __( 'List navigation: %s', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, plural. */
		'items_list'                 => sprintf( __( 'List: %s', 'pocket-knife' ), $many ),
		/* translators: %s: name of the taxonomy, plural. */
		'back_to_items'              => sprintf( __( '← Back to %s', 'pocket-knife' ), $many ),
	);
}

// Order and number of entries in the pages of each term.
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() || ! $query->is_tax() ) {
			return;
		}
		foreach ( pknife_get( 'taxonomies', 'items' ) as $item ) {
			$item += PKNIFE_TAXONOMY;
			if ( ! $query->is_tax( $item['key'] ) ) {
				continue;
			}
			if ( $item['number'] && ! $query->is_feed() ) {
				$query->set( 'posts_per_page', $item['number'] );
			}
			if ( 'date' !== $item['order'] ) {
				$query->set( 'orderby', array( 'oldest' => 'date', 'views' => 'post_views' )[ $item['order'] ] ?? $item['order'] );
				$query->set( 'order', in_array( $item['order'], array( 'title', 'oldest' ), true ) ? 'ASC' : 'DESC' );
			}
		}
	}
);

// Filter by term above the lists of entries.
add_action(
	'restrict_manage_posts',
	function ( $type ) {
		foreach ( pknife_get( 'taxonomies', 'items' ) as $item ) {
			$item  += PKNIFE_TAXONOMY;
			$object = get_taxonomy( $item['key'] );
			if ( ! $item['filter'] || ! $object || ! $object->query_var || ! is_object_in_taxonomy( $type, $item['key'] ) ) {
				continue;
			}
			$id = 'pknife-filter-' . $item['key'];
			echo '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html( $item['plural'] ) . '</label>';
			wp_dropdown_categories(
				array(
					'taxonomy'        => $item['key'],
					'name'            => $object->query_var,
					'id'              => $id,
					'value_field'     => 'slug',
					/* translators: %s: name of the taxonomy, plural. */
					'show_option_all' => sprintf( __( 'All: %s', 'pocket-knife' ), mb_strtolower( $item['plural'] ) ),
					'selected'        => sanitize_title( wp_unslash( $_GET[ $object->query_var ] ?? '' ) ), // phpcs:ignore WordPress.Security.NonceVerification
					'hierarchical'    => $object->hierarchical,
					'orderby'         => 'name',
					'show_count'      => true,
					'hide_if_empty'   => true,
				)
			);
		}
	}
);
