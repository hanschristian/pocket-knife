<?php
/**
 * The list of custom taxonomies in the settings page: form and cleaning.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Names WordPress keeps for itself, which would break its addresses.
 */
const PKNIFE_TAXONOMY_RESERVED = array( 'action', 'author', 'cat', 'category', 'custom', 'day', 'error', 'exact', 'feed', 'fields', 'hour', 'link_category', 'minute', 'monthnum', 'more', 'name', 'nav_menu', 'order', 'orderby', 'p', 'page', 'paged', 'post', 'post_format', 'post_tag', 'post_type', 'posts', 'preview', 's', 'search', 'second', 'status', 'tag', 'tax', 'taxonomy', 'term', 'terms', 'theme', 'title', 'type', 'types', 'w', 'withcomments', 'year' );

/**
 * Options a taxonomy may not have saved, because they were added later.
 */
const PKNIFE_TAXONOMY = array(
	'description' => '',
	'public'      => 1,
	'nested'      => 1,
	'front'       => 0,
	'order'       => 'date',
	'number'      => 0,
	'menus'       => 1,
	'cloud'       => 1,
	'quick'       => 1,
	'rest'        => 1,
	'filter'      => 0,
	'assign'      => 1,
	'fallback'    => '',
	'labels'      => array(),
);

/**
 * Labels that can be written by hand: name => what it is for.
 *
 * @return array<string, string>
 */
function pknife_taxonomy_label_names() {
	return array(
		'menu_name'                  => __( 'Name in the menu', 'pocket-knife' ),
		'all_items'                  => __( 'See all', 'pocket-knife' ),
		'search_items'               => __( 'Search', 'pocket-knife' ),
		'edit_item'                  => __( 'Edit', 'pocket-knife' ),
		'view_item'                  => __( 'View', 'pocket-knife' ),
		'update_item'                => __( 'Update', 'pocket-knife' ),
		'add_new_item'               => __( 'Add', 'pocket-knife' ),
		'new_item_name'              => __( 'Name of the new one', 'pocket-knife' ),
		'parent_item'                => __( 'Parent', 'pocket-knife' ),
		'separate_items_with_commas' => __( 'Separate with commas', 'pocket-knife' ),
		'choose_from_most_used'      => __( 'Most used', 'pocket-knife' ),
		'not_found'                  => __( 'None found', 'pocket-knife' ),
	);
}

/**
 * Orders for the entries in the page of a term.
 *
 * @return array<string, string>
 */
function pknife_taxonomy_orders() {
	return array(
		'date'     => __( 'Newest first', 'pocket-knife' ),
		'oldest'   => __( 'Oldest first', 'pocket-knife' ),
		'modified' => __( 'Last updated first', 'pocket-knife' ),
		'title'    => __( 'By title', 'pocket-knife' ),
	) + ( pknife_on( 'post-views' ) ? array( 'views' => __( 'Most viewed first', 'pocket-knife' ) ) : array() );
}

/**
 * Cleans the submitted list. An entry without names is ignored: that is the
 * empty form used to add one.
 *
 * @param mixed   $rows    Submitted entries.
 * @param array[] $current Taxonomies in use now.
 * @return array[]
 */
function pknife_clean_taxonomies( $rows, $current ) {
	$known = array_column( $current, 'key' );
	$clean = array();
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$text     = fn( $field ) => sanitize_text_field( is_scalar( $row[ $field ] ?? '' ) ? (string) ( $row[ $field ] ?? '' ) : '' );
		$plural   = $text( 'plural' );
		$singular = $text( 'singular' );
		if ( ! is_array( $row ) || ! empty( $row['remove'] ) || ( '' === $plural && '' === $singular ) ) {
			continue;
		}
		$plural   = '' !== $plural ? $plural : $singular;
		$singular = '' !== $singular ? $singular : $plural;
		$key      = sanitize_key( $text( 'key' ) );
		$key      = substr( '' !== $key ? $key : str_replace( '-', '_', sanitize_key( remove_accents( str_replace( ' ', '_', $singular ) ) ) ), 0, 32 );
		$taken    = ! in_array( $key, $known, true ) && taxonomy_exists( $key );
		if ( '' === $key || $taken || isset( $clean[ $key ] ) || in_array( $key, PKNIFE_TAXONOMY_RESERVED, true ) || post_type_exists( $key ) ) {
			/* translators: %s: name of the taxonomy. */
			add_settings_error( 'pknife_settings', 'pknife_taxonomy', sprintf( __( '“%s” has not been added: its identifier is already in use or reserved by WordPress. Choose another identifier.', 'pocket-knife' ), $plural ) );
			continue;
		}
		$types         = array_values( array_intersect( array_keys( pknife_types() ), (array) ( $row['types'] ?? array() ) ) );
		$clean[ $key ] = array(
			'key'          => $key,
			'plural'       => $plural,
			'singular'     => $singular,
			'slug'         => sanitize_title( $text( 'slug' ) ) ?: sanitize_title( $plural ),
			'types'        => $types ? $types : array( 'post' ),
			'hierarchical' => empty( $row['hierarchical'] ) ? 0 : 1,
			'column'       => empty( $row['column'] ) ? 0 : 1,
			'writers'      => empty( $row['writers'] ) ? 0 : 1,
			'description'  => $text( 'description' ),
			'order'        => isset( pknife_taxonomy_orders()[ $text( 'order' ) ] ) ? $text( 'order' ) : 'date',
			'number'       => min( 200, absint( $text( 'number' ) ) ),
			'fallback'     => $text( 'fallback' ),
			'labels'       => array_filter( array_map( 'sanitize_text_field', array_intersect_key( array_filter( (array) ( $row['labels'] ?? array() ), 'is_string' ), pknife_taxonomy_label_names() ) ), 'strlen' ),
		);
		foreach ( array( 'public', 'nested', 'front', 'menus', 'cloud', 'quick', 'rest', 'filter', 'assign' ) as $option ) {
			$clean[ $key ][ $option ] = empty( $row[ $option ] ) ? 0 : 1;
		}
	}
	return array_values( $clean );
}

/**
 * Form with every taxonomy and an empty one to add another.
 *
 * @param string  $name  Field name.
 * @param array[] $items Taxonomies in use now.
 */
function pknife_taxonomies_control( $name, $items ) {
	$blank   = array(
		'key'          => '',
		'plural'       => '',
		'singular'     => '',
		'slug'         => '',
		'types'        => array( 'post' ),
		'hierarchical' => 0,
		'column'       => 1,
		'writers'      => 0,
	);
	$items[] = $blank;
	$html    = '';
	foreach ( $items as $index => $item ) {
		$item += PKNIFE_TAXONOMY;
		$new   = '' === $item['key'];
		$base  = $name . '[' . $index . ']';
		$id    = 'pknife-taxonomy-' . $index;
		$input = function ( $field, $label, $help = '' ) use ( $base, $id, $item ) {
			$help_id = "$id-$field-help";
			return '<div class="pknife-field"><label class="pknife-label" for="' . esc_attr( "$id-$field" ) . '">' . esc_html( $label ) . '</label><input type="text" class="regular-text" id="' . esc_attr( "$id-$field" ) . '" name="' . esc_attr( "{$base}[$field]" ) . '" value="' . esc_attr( $item[ $field ] ) . '"' . ( $help ? ' aria-describedby="' . esc_attr( $help_id ) . '"' : '' ) . '>'
				. ( $help ? '<p class="description" id="' . esc_attr( $help_id ) . '">' . esc_html( $help ) . '</p>' : '' ) . '</div>';
		};
		$check = fn( $field, $label, $checked, $value = 1 ) => '<label class="pknife-option"><input type="checkbox" name="' . esc_attr( $base . $field ) . '" value="' . esc_attr( $value ) . '"' . checked( (bool) $checked, true, false ) . '> ' . esc_html( $label ) . '</label>';

		$body  = $input( 'plural', __( 'Plural name', 'pocket-knife' ), $new ? __( 'For example: Brands', 'pocket-knife' ) : '' );
		$body .= $input( 'singular', __( 'Singular name', 'pocket-knife' ), $new ? __( 'For example: Brand', 'pocket-knife' ) : '' );
		$body .= $input( 'slug', __( 'Address on the site', 'pocket-knife' ), $new ? __( 'If you leave it empty, the plural name is used.', 'pocket-knife' ) : __( 'If you change it, the current addresses stop working.', 'pocket-knife' ) );
		$body .= $new
			? $input( 'key', __( 'Identifier', 'pocket-knife' ), __( 'Optional. It cannot be changed later. To recover a taxonomy created with another plugin, write its identifier here.', 'pocket-knife' ) )
			: '<input type="hidden" name="' . esc_attr( "{$base}[key]" ) . '" value="' . esc_attr( $item['key'] ) . '">';
		$types = '';
		foreach ( pknife_types() as $type => $label ) {
			$types .= $check( '[types][]', $label, in_array( $type, $item['types'], true ), $type );
		}
		$body .= '<fieldset class="pknife-field"><legend>' . esc_html__( 'Use it in', 'pocket-knife' ) . '</legend>' . $types . '</fieldset>';
		$body .= '<div class="pknife-field">' . $check( '[hierarchical]', __( 'It can have levels, like categories', 'pocket-knife' ), $item['hierarchical'] )
			. $check( '[column]', __( 'Show a column in the lists of entries', 'pocket-knife' ), $item['column'] )
			. $check( '[writers]', __( 'Everyone who writes on the site can create, edit and delete its terms', 'pocket-knife' ), $item['writers'] ) . '</div>';

		$orders = '';
		foreach ( pknife_taxonomy_orders() as $order => $label ) {
			$orders .= '<option value="' . esc_attr( $order ) . '"' . selected( $item['order'], $order, false ) . '>' . esc_html( $label ) . '</option>';
		}
		$body .= '<details><summary>' . esc_html__( 'Pages on the site', 'pocket-knife' ) . '</summary><div class="pknife-field">'
			. $check( '[public]', __( 'Each term has its own page, visible to everyone', 'pocket-knife' ), $item['public'] )
			. $check( '[nested]', __( 'Include the upper level in the address, if it has levels', 'pocket-knife' ), $item['nested'] )
			. $check( '[front]', __( 'Put before it the fixed part of the permalinks, if there is one', 'pocket-knife' ), $item['front'] )
			. $check( '[menus]', __( 'Its terms can be added to the menus', 'pocket-knife' ), $item['menus'] )
			. $check( '[cloud]', __( 'It can be used in the tag cloud', 'pocket-knife' ), $item['cloud'] ) . '</div>'
			. '<div class="pknife-field"><label class="pknife-label" for="' . esc_attr( "$id-order" ) . '">' . esc_html__( 'Order of the entries', 'pocket-knife' ) . '</label><select id="' . esc_attr( "$id-order" ) . '" name="' . esc_attr( "{$base}[order]" ) . '">' . $orders . '</select></div>'
			. '<div class="pknife-field"><label class="pknife-label" for="' . esc_attr( "$id-number" ) . '">' . esc_html__( 'Entries per page', 'pocket-knife' ) . '</label><input type="number" class="small-text" min="0" max="200" id="' . esc_attr( "$id-number" ) . '" name="' . esc_attr( "{$base}[number]" ) . '" value="' . (int) $item['number'] . '"><p class="description">' . esc_html__( '0 to use the number of the reading settings.', 'pocket-knife' ) . '</p></div></details>';
		$body .= '<details><summary>' . esc_html__( 'Use in the admin area', 'pocket-knife' ) . '</summary>'
			. $input( 'description', __( 'Description', 'pocket-knife' ), __( 'Optional. Some themes show it.', 'pocket-knife' ) )
			. $input( 'fallback', __( 'Default term', 'pocket-knife' ), __( 'Optional. Entries saved without any term get this one, as happens with “Uncategorized”.', 'pocket-knife' ) )
			. '<div class="pknife-field">' . $check( '[filter]', __( 'Filter the lists of entries by its terms', 'pocket-knife' ), $item['filter'] )
			. $check( '[quick]', __( 'Show it in quick edit', 'pocket-knife' ), $item['quick'] )
			. $check( '[rest]', __( 'Available in the block editor and for other applications', 'pocket-knife' ), $item['rest'] )
			. $check( '[assign]', __( 'Everyone who writes on the site can assign its terms to their entries', 'pocket-knife' ), $item['assign'] ) . '</div></details>';
		$labels = '';
		$auto   = $new || ! function_exists( 'pknife_taxonomy_labels' ) ? array() : pknife_taxonomy_labels( $item );
		foreach ( pknife_taxonomy_label_names() as $label => $title ) {
			$labels .= '<div class="pknife-field"><label class="pknife-label" for="' . esc_attr( "$id-label-$label" ) . '">' . esc_html( $title ) . '</label><input type="text" class="regular-text" id="' . esc_attr( "$id-label-$label" ) . '" name="' . esc_attr( "{$base}[labels][$label]" ) . '" value="' . esc_attr( $item['labels'][ $label ] ?? '' ) . '" placeholder="' . esc_attr( $auto[ $label ] ?? '' ) . '"></div>';
		}
		$body .= '<details><summary>' . esc_html__( 'Texts', 'pocket-knife' ) . '</summary><p class="description">' . esc_html__( 'They are made from the names. Write only those you want to change.', 'pocket-knife' ) . '</p>' . $labels . '</details>';

		if ( ! $new ) {
			$body .= '<div class="pknife-field">' . $check( '[remove]', __( 'Remove this taxonomy from the site when saving (its terms are kept in the database)', 'pocket-knife' ), false ) . '</div>';
			if ( taxonomy_exists( $item['key'] ) ) {
				$body .= '<p><a href="' . esc_url( admin_url( 'edit-tags.php?taxonomy=' . $item['key'] ) ) . '">' . esc_html__( 'See its terms', 'pocket-knife' ) . '</a></p>';
			}
		}
		$html .= '<details class="pknife-taxonomy"' . ( $new && 1 === count( $items ) ? ' open' : '' ) . '><summary>' . esc_html( $new ? __( 'Add a taxonomy', 'pocket-knife' ) : $item['plural'] ) . '</summary>' . $body . '</details>';
	}
	return $html;
}
