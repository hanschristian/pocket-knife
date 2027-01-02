<?php
/**
 * Duplicates entries: a "Duplicate" link in the lists that creates a draft with
 * the same content, terms and custom fields.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Custom fields that belong to the original only.
 */
const PKNIFE_DUPLICATE_SKIP = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_wp_trash_meta_status', '_wp_trash_meta_time', '_wp_desired_post_slug', '_pingme', '_encloseme', 'views', '_pknife_up', '_pknife_down', '_pknife_score' );

/**
 * Whether the current user can duplicate an entry.
 *
 * @param WP_Post $post Entry.
 */
function pknife_can_duplicate( $post ) {
	$type = get_post_type_object( $post->post_type );
	return $type && 'trash' !== $post->post_status && in_array( $post->post_type, pknife_get( 'duplicate', 'types' ), true )
		&& current_user_can( $type->cap->create_posts ) && current_user_can( 'edit_post', $post->ID );
}

/**
 * Creates the copy.
 *
 * @param WP_Post $post Original.
 * @return int|WP_Error ID of the draft.
 */
function pknife_duplicate( $post ) {
	$copy = array( 'post_status' => 'draft', 'post_author' => get_current_user_id() );
	foreach ( array( 'post_type', 'post_title', 'post_content', 'post_excerpt', 'post_parent', 'post_password', 'menu_order', 'comment_status', 'ping_status' ) as $field ) {
		$copy[ $field ] = $post->$field;
	}
	$suffix = pknife_get( 'duplicate', 'suffix' );
	if ( '' !== $suffix ) {
		$copy['post_title'] .= " $suffix";
	}
	$id = wp_insert_post( wp_slash( $copy ), true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	foreach ( get_object_taxonomies( $post->post_type ) as $taxonomy ) {
		$terms = wp_get_object_terms( $post->ID, $taxonomy, array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $terms ) ) {
			wp_set_object_terms( $id, $terms, $taxonomy );
		}
	}
	foreach ( get_post_meta( $post->ID ) as $key => $values ) {
		if ( in_array( $key, PKNIFE_DUPLICATE_SKIP, true ) ) {
			continue;
		}
		// Saving the draft may have written some of its own.
		delete_post_meta( $id, $key );
		foreach ( $values as $value ) {
			add_post_meta( $id, $key, wp_slash( maybe_unserialize( $value ) ) );
		}
	}
	return $id;
}

/**
 * Adds the link to a row of the list.
 *
 * @param string[] $actions Links.
 * @param WP_Post  $post    Entry.
 */
function pknife_duplicate_link( $actions, $post ) {
	if ( pknife_can_duplicate( $post ) ) {
		$url = wp_nonce_url( admin_url( "admin-post.php?action=pknife_duplicate&post=$post->ID" ), "pknife_duplicate_$post->ID" );
		/* translators: %s: title of an entry. */
		$title                       = sprintf( __( 'Create a draft with a copy of “%s”', 'pocket-knife' ), wp_strip_all_tags( get_the_title( $post ) ) );
		$actions['pknife_duplicate'] = '<a href="' . esc_url( $url ) . '" title="' . esc_attr( $title ) . '">' . esc_html__( 'Duplicate', 'pocket-knife' ) . '</a>';
	}
	return $actions;
}
add_filter( 'post_row_actions', 'pknife_duplicate_link', 10, 2 );
add_filter( 'page_row_actions', 'pknife_duplicate_link', 10, 2 );

add_action(
	'admin_post_pknife_duplicate',
	function () {
		$post = get_post( absint( $_GET['post'] ?? 0 ) ?: -1 );
		check_admin_referer( 'pknife_duplicate_' . ( $post ? $post->ID : 0 ) );
		if ( ! $post || ! pknife_can_duplicate( $post ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'pocket-knife' ), 403 );
		}
		$id = pknife_duplicate( $post );
		if ( is_wp_error( $id ) ) {
			wp_die( esc_html( $id->get_error_message() ) );
		}
		wp_safe_redirect( get_edit_post_link( $id, 'raw' ) );
		exit;
	}
);
