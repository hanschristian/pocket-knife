<?php
/**
 * Widget visibility rules. Replaces Conditional Widgets and reads and writes
 * the same cw_* keys inside each widget's settings, so existing rules keep
 * working and the original plugin can be switched back on at any time.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Checkbox rules that hide a widget on one kind of screen.
 *
 * @return array<string, string> Key => label.
 */
function pknife_cw_hide_on() {
	return array(
		'cw_posts_page_hide'     => __( 'Hide on the posts page', 'pocket-knife' ),
		'cw_404_hide'            => __( 'Hide on the 404 error page', 'pocket-knife' ),
		'cw_search_hide'         => __( 'Hide on the search results', 'pocket-knife' ),
		'cw_author_archive_hide' => __( 'Hide on the author archives', 'pocket-knife' ),
		'cw_date_archive_hide'   => __( 'Hide on the date archives', 'pocket-knife' ),
		'cw_tag_archive_hide'    => __( 'Hide on the tag archives', 'pocket-knife' ),
		'cw_mobile_hide'         => __( 'Hide on mobile devices (takes priority over the rest)', 'pocket-knife' ),
		'cw_desktop_hide'        => __( 'Hide on computers (takes priority over the rest)', 'pocket-knife' ),
	);
}

add_filter( 'widget_display_callback', 'pknife_cw_filter_widget' );
add_action( 'in_widget_form', 'pknife_cw_form', 10, 3 );
add_filter( 'widget_update_callback', 'pknife_cw_update', 10, 3 );

/**
 * Hides the widget when its rules say so.
 *
 * @param array|false $instance Widget settings.
 * @return array|false
 */
function pknife_cw_filter_widget( $instance ) {
	return is_array( $instance ) && ! pknife_cw_is_visible( $instance ) ? false : $instance;
}

/**
 * Applies the rules in the same order as Conditional Widgets: device, front
 * page, pages, single posts, categories, and then the other screens.
 *
 * @param array $instance Widget settings.
 */
function pknife_cw_is_visible( $instance ) {
	$on = fn( $key ) => ! empty( $instance[ $key ] );

	if ( $on( 'cw_mobile_hide' ) && wp_is_mobile() ) {
		return false;
	}
	if ( $on( 'cw_desktop_hide' ) && ! wp_is_mobile() ) {
		return false;
	}

	if ( $on( 'cw_home_enable_checkbox' ) ) {
		$mode = (int) ( $instance['cw_select_home_page'] ?? 0 ); // 0 hide, 1 show, 2 show only there.
		if ( is_front_page() ) {
			return 0 !== $mode;
		}
		if ( 2 === $mode ) {
			return false;
		}
	}

	if ( is_page() && $on( 'cw_pages_enable_checkbox' ) ) {
		$show = 1 === (int) ( $instance['cw_select_pages'] ?? 0 );
		if ( $on( 'cw_pages_all' ) ) {
			return $show;
		}
		$selected = array_map( 'intval', (array) ( $instance['cw_selected_pages'] ?? array() ) );
		$page_id  = get_queried_object_id();
		$match    = in_array( $page_id, $selected, true )
			|| ( $on( 'cw_pages_sub_checkbox' ) && array_intersect( get_post_ancestors( $page_id ), $selected ) );
		return $match ? $show : ! $show;
	}

	$rule = (array) ( $instance['cw_custom']['post']['category'] ?? array() );

	if ( is_single() ) {
		if ( 'post' !== get_post_type( get_queried_object_id() ) || empty( $rule['enable'] ) ) {
			return true;
		}
		$post_id = get_queried_object_id();
		return pknife_cw_category_rule( $rule, fn( $terms ) => true === is_object_in_term( $post_id, 'category', $terms ) );
	}

	if ( is_category() ) {
		if ( empty( $rule['enable'] ) ) {
			return true;
		}
		return pknife_cw_category_rule( $rule, fn( $terms ) => in_array( get_queried_object_id(), $terms, true ) );
	}

	return ! ( ( is_home() && $on( 'cw_posts_page_hide' ) )
		|| ( is_404() && $on( 'cw_404_hide' ) )
		|| ( is_search() && $on( 'cw_search_hide' ) )
		|| ( is_author() && $on( 'cw_author_archive_hide' ) )
		|| ( is_date() && $on( 'cw_date_archive_hide' ) )
		|| ( is_tag() && $on( 'cw_tag_archive_hide' ) ) );
}

/**
 * Evaluates an enabled category rule.
 *
 * @param array    $rule    Saved rule: select, all, sub, selected_ids.
 * @param callable $matches Receives the term IDs, tells whether the screen matches.
 */
function pknife_cw_category_rule( $rule, $matches ) {
	$show = 1 === (int) ( $rule['select'] ?? 0 );
	if ( ! empty( $rule['all'] ) ) {
		return $show;
	}
	$terms = array_filter( array_map( 'intval', (array) ( $rule['selected_ids'] ?? array() ) ) );
	if ( ! empty( $rule['sub'] ) ) {
		foreach ( $terms as $term ) {
			$children = get_term_children( $term, 'category' );
			$terms    = array_merge( $terms, is_wp_error( $children ) ? array() : $children );
		}
	}
	return $terms && $matches( $terms ) ? $show : ! $show;
}

/**
 * Prints the rules at the end of every widget form, folded with <details>.
 *
 * @param WP_Widget $widget    The widget.
 * @param null      $form      Unused.
 * @param array     $instance  Widget settings.
 */
function pknife_cw_form( $widget, $form, $instance ) {
	$instance = (array) $instance;
	$rule     = (array) ( $instance['cw_custom']['post']['category'] ?? array() );
	$active   = ! empty( $instance['cw_home_enable_checkbox'] ) || ! empty( $instance['cw_pages_enable_checkbox'] ) || ! empty( $rule['enable'] )
		|| array_filter( array_intersect_key( $instance, pknife_cw_hide_on() ) );

	$name     = fn( $key ) => esc_attr( $widget->get_field_name( 'pknife_cw' ) . $key );
	$checkbox = fn( $key, $label, $value, $checked ) => sprintf(
		'<label style="display:block;margin:.25em 0"><input type="checkbox" name="%s" value="%s"%s> %s</label>',
		$name( $key ),
		esc_attr( $value ),
		checked( (bool) $checked, true, false ),
		esc_html( $label )
	);
	$select   = function ( $key, $value, $options, $label ) use ( $name ) {
		$html = '<select name="' . $name( $key ) . '" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $options as $option => $text ) {
			$html .= '<option value="' . (int) $option . '"' . selected( (int) $value, $option, false ) . '>' . esc_html( $text ) . '</option>';
		}
		return $html . '</select>';
	};
	$show_hide = array(
		1 => __( 'Show', 'pocket-knife' ),
		0 => __( 'Hide', 'pocket-knife' ),
	);
	$list      = '<div style="max-height:12em;overflow:auto;border:1px solid #c3c4c7;padding:.25em .5em;margin:.25em 0">';

	// phpcs:disable WordPress.Security.EscapeOutput -- every value is escaped in the helpers above.
	echo '<details class="pknife-cw" style="margin:1em 0;border:1px solid #c3c4c7;padding:.5em .75em">';
	echo '<summary style="cursor:pointer;font-weight:600">' . esc_html( $active ? __( 'Visibility: with rules', 'pocket-knife' ) : __( 'Visibility: always visible', 'pocket-knife' ) ) . '</summary>';
	echo '<input type="hidden" name="' . $name( '[form]' ) . '" value="1">';

	echo '<p><strong>' . esc_html__( 'Front page', 'pocket-knife' ) . '</strong></p>';
	echo $checkbox( '[cw_home_enable_checkbox]', __( 'Enable the front page rule', 'pocket-knife' ), 1, $instance['cw_home_enable_checkbox'] ?? 0 );
	echo $select( '[cw_select_home_page]', $instance['cw_select_home_page'] ?? 1, $show_hide + array( 2 => __( 'Show only', 'pocket-knife' ) ), __( 'Front page rule', 'pocket-knife' ) ) . ' ' . esc_html__( 'on the front page', 'pocket-knife' );

	echo '<p><strong>' . esc_html__( 'Posts and categories', 'pocket-knife' ) . '</strong></p>';
	echo $checkbox( '[category][enable]', __( 'Enable the category rule', 'pocket-knife' ), 1, $rule['enable'] ?? 0 );
	echo $select( '[category][select]', $rule['select'] ?? 1, $show_hide, __( 'Category rule', 'pocket-knife' ) ) . ' ' . esc_html__( 'on these categories and their posts:', 'pocket-knife' );
	echo $checkbox( '[category][all]', __( 'All categories', 'pocket-knife' ), 1, $rule['all'] ?? 0 );
	echo $checkbox( '[category][sub]', __( 'Include the subcategories', 'pocket-knife' ), 1, $rule['sub'] ?? 0 );
	echo $list;
	$selected = array_map( 'intval', (array) ( $rule['selected_ids'] ?? array() ) );
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $category ) {
		echo $checkbox( '[category][selected_ids][]', $category->name, $category->term_id, in_array( $category->term_id, $selected, true ) );
	}
	echo '</div>';

	echo '<p><strong>' . esc_html__( 'Pages', 'pocket-knife' ) . '</strong></p>';
	echo $checkbox( '[cw_pages_enable_checkbox]', __( 'Enable the page rule', 'pocket-knife' ), 1, $instance['cw_pages_enable_checkbox'] ?? 0 );
	echo $select( '[cw_select_pages]', $instance['cw_select_pages'] ?? 1, $show_hide, __( 'Page rule', 'pocket-knife' ) ) . ' ' . esc_html__( 'on these pages:', 'pocket-knife' );
	echo $checkbox( '[cw_pages_all]', __( 'All pages', 'pocket-knife' ), 1, $instance['cw_pages_all'] ?? 0 );
	echo $checkbox( '[cw_pages_sub_checkbox]', __( 'Include the subpages', 'pocket-knife' ), 1, $instance['cw_pages_sub_checkbox'] ?? 0 );
	echo $list;
	$selected = array_map( 'intval', (array) ( $instance['cw_selected_pages'] ?? array() ) );
	foreach ( get_pages() as $page ) {
		echo $checkbox( '[cw_selected_pages][]', $page->post_title, $page->ID, in_array( $page->ID, $selected, true ) );
	}
	echo '</div>';

	echo '<p><strong>' . esc_html__( 'Other screens', 'pocket-knife' ) . '</strong></p>';
	foreach ( pknife_cw_hide_on() as $key => $label ) {
		echo $checkbox( "[$key]", $label, 1, $instance[ $key ] ?? 0 );
	}
	echo '</details>';
	// phpcs:enable
}

/**
 * Saves the rules. WordPress has already checked the nonce and capability.
 *
 * @param array|false $instance     Settings returned by the widget.
 * @param array       $new_instance Submitted settings.
 * @param array       $old_instance Previous settings.
 * @return array|false
 */
function pknife_cw_update( $instance, $new_instance, $old_instance ) {
	if ( ! is_array( $instance ) ) {
		return $instance;
	}
	$input = $new_instance['pknife_cw'] ?? null;
	unset( $instance['pknife_cw'] );

	// Saved without our form: keep the rules the widget already had.
	if ( empty( $input['form'] ) ) {
		foreach ( (array) $old_instance as $key => $value ) {
			if ( str_starts_with( (string) $key, 'cw_' ) && ! isset( $instance[ $key ] ) ) {
				$instance[ $key ] = $value;
			}
		}
		return $instance;
	}

	foreach ( array_merge( array( 'cw_home_enable_checkbox', 'cw_pages_enable_checkbox', 'cw_pages_all', 'cw_pages_sub_checkbox' ), array_keys( pknife_cw_hide_on() ) ) as $key ) {
		$instance[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
	}
	$instance['cw_select_home_page'] = (string) min( 2, absint( $input['cw_select_home_page'] ?? 1 ) );
	$instance['cw_select_pages']     = (string) min( 1, absint( $input['cw_select_pages'] ?? 1 ) );
	$instance['cw_selected_pages']   = array_map( 'absint', (array) ( $input['cw_selected_pages'] ?? array() ) );

	$instance['cw_custom']['post']['category'] = array(
		'enable'       => empty( $input['category']['enable'] ) ? 0 : 1,
		'all'          => empty( $input['category']['all'] ) ? 0 : 1,
		'sub'          => empty( $input['category']['sub'] ) ? 0 : 1,
		'select'       => (string) min( 1, absint( $input['category']['select'] ?? 1 ) ),
		'selected_ids' => array_map( 'absint', (array) ( $input['category']['selected_ids'] ?? array() ) ),
	);
	return $instance;
}
