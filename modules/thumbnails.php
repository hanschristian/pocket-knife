<?php
/**
 * Regenerates the sizes of the images already uploaded, in batches of a few
 * seconds. The page moves on to the next batch by itself, without JavaScript.
 */

defined( 'ABSPATH' ) || exit;

const PKNIFE_THUMBNAILS_SECONDS = 8;

/**
 * Creates the sizes of an image.
 *
 * @param int  $id      Attachment ID.
 * @param bool $missing Only the sizes that do not exist yet.
 * @return true|WP_Error
 */
function pknife_regenerate( $id, $missing ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$file = get_attached_file( $id );
	if ( ! $file || ! file_exists( $file ) ) {
		return new WP_Error( 'pknife_missing_file', __( 'The file does not exist.', 'pocket-knife' ) );
	}
	$old = wp_get_attachment_metadata( $id );
	if ( $missing && $old ) {
		// WordPress does not ask here, as it does on upload, which sizes the site has discarded.
		$wanted = fn( $sizes ) => array_intersect_key( $sizes, apply_filters( 'intermediate_image_sizes_advanced', $sizes, $old, $id ) ); // phpcs:ignore WordPress.NamingConventions
		add_filter( 'wp_get_missing_image_subsizes', $wanted, 999 );
		$new = wp_get_missing_image_subsizes( $id ) ? wp_update_image_subsizes( $id ) : true;
		remove_filter( 'wp_get_missing_image_subsizes', $wanted, 999 );
		return is_wp_error( $new ) ? $new : true;
	}
	// An image edited in WordPress has to be made from the edited file, not from the first one.
	$original = get_post_meta( $id, '_wp_attachment_backup_sizes', true ) ? '' : (string) wp_get_original_image_path( $id );
	$scaled   = ! empty( $old['original_image'] ) && '' !== $original && file_exists( $original );
	if ( $scaled ) {
		$new = wp_create_image_subsizes( $original, $id );
	} else {
		// The address of the full image must not change, however large it is.
		add_filter( 'big_image_size_threshold', '__return_false', 999 );
		$new = wp_create_image_subsizes( $file, $id );
		remove_filter( 'big_image_size_threshold', '__return_false', 999 );
	}
	if ( is_wp_error( $new ) ) {
		return $new;
	}
	if ( ! $new ) {
		return new WP_Error( 'pknife_not_image', __( 'The image could not be read.', 'pocket-knife' ) );
	}
	// Sizes no longer in use may still appear in old entries: keep them listed, so they are deleted with the image.
	if ( ! empty( $old['sizes'] ) ) {
		$new['sizes'] = ( $new['sizes'] ?? array() ) + $old['sizes'];
		wp_update_attachment_metadata( $id, $new );
	}
	return true;
}

/**
 * IDs of the images after one, in order.
 *
 * @param int $after Last ID done.
 * @return int[]
 */
function pknife_thumbnails_next( $after ) {
	global $wpdb;
	return array_map( 'intval', $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE %s AND post_mime_type <> 'image/svg+xml' AND ID > %d ORDER BY ID LIMIT 200", 'image/%', $after ) ) ); // phpcs:ignore WordPress.DB
}

/**
 * Does one batch and saves where it got to.
 */
function pknife_thumbnails_batch() {
	$state = get_option( 'pknife_thumbnails' );
	if ( ! is_array( $state ) || 'running' !== $state['status'] ) {
		return;
	}
	$end = microtime( true ) + PKNIFE_THUMBNAILS_SECONDS;
	$ids = pknife_thumbnails_next( $state['last'] );
	foreach ( $ids as $id ) {
		// Saved before each image: one that exhausts the memory is not tried for ever.
		$state['last'] = $id;
		++$state['done'];
		update_option( 'pknife_thumbnails', $state, false );
		$result = pknife_regenerate( $id, $state['missing'] );
		if ( is_wp_error( $result ) && count( $state['failed'] ) < 200 ) {
			$state['failed'][ $id ] = $result->get_error_message();
		}
		if ( microtime( true ) > $end ) {
			break;
		}
	}
	if ( ! $ids ) {
		$state['status'] = 'finished';
	}
	// "Stop" may have been pressed meanwhile.
	wp_cache_delete( 'pknife_thumbnails', 'options' );
	$now = get_option( 'pknife_thumbnails' );
	if ( is_array( $now ) && 'running' !== $now['status'] ) {
		$state['status'] = $now['status'];
	}
	update_option( 'pknife_thumbnails', $state, false );
}

add_action(
	'admin_post_pknife_thumbnails',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'pocket-knife' ), 403 );
		}
		check_admin_referer( 'pknife_thumbnails' );
		$step = sanitize_key( $_REQUEST['step'] ?? '' );
		if ( 'start' === $step ) {
			global $wpdb;
			$total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%' AND post_mime_type <> 'image/svg+xml'" ); // phpcs:ignore WordPress.DB
			update_option( 'pknife_thumbnails', array( 'status' => 'running', 'last' => 0, 'done' => 0, 'total' => $total, 'missing' => 'all' !== ( $_POST['which'] ?? '' ), 'failed' => array() ), false );
		} elseif ( in_array( $step, array( 'stop', 'resume' ), true ) ) {
			$state = get_option( 'pknife_thumbnails' );
			if ( is_array( $state ) && 'finished' !== $state['status'] ) {
				$state['status'] = 'stop' === $step ? 'stopped' : 'running';
				update_option( 'pknife_thumbnails', $state, false );
			}
		} elseif ( 'next' === $step ) {
			pknife_thumbnails_batch();
		}
		wp_safe_redirect( pknife_url( 'thumbnails' ) );
		exit;
	}
);

// While it is working, the page asks for the next batch.
add_action(
	'admin_head-settings_page_pocket-knife',
	function () {
		$state = get_option( 'pknife_thumbnails' );
		if ( 'thumbnails' === pknife_tab() && is_array( $state ) && 'running' === $state['status'] ) {
			$next = add_query_arg( array( 'action' => 'pknife_thumbnails', 'step' => 'next', '_wpnonce' => wp_create_nonce( 'pknife_thumbnails' ) ), admin_url( 'admin-post.php' ) );
			echo '<meta http-equiv="refresh" content="1;url=' . esc_url( $next ) . '">';
		}
	}
);

/**
 * Button that sends one step.
 *
 * @param string $step  Step.
 * @param string $label Text.
 * @param string $title What it does.
 */
function pknife_thumbnails_button( $step, $label, $title ) {
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="pknife_thumbnails"><input type="hidden" name="step" value="' . esc_attr( $step ) . '">';
	wp_nonce_field( 'pknife_thumbnails', '_wpnonce', false );
	echo '<p><button type="submit" class="button" title="' . esc_attr( $title ) . '">' . esc_html( $label ) . '</button></p></form>';
}

/**
 * Prints the tab.
 */
function pknife_thumbnails_page() {
	$state = get_option( 'pknife_thumbnails' );
	$state = is_array( $state ) ? $state : null;
	echo '<h2>' . esc_html__( 'Regenerate thumbnails', 'pocket-knife' ) . '</h2>';
	if ( $state ) {
		/* translators: 1: images done, 2: total of images. */
		$text = sprintf( __( '%1$s of %2$s images', 'pocket-knife' ), number_format_i18n( min( $state['done'], $state['total'] ) ), number_format_i18n( $state['total'] ) );
		if ( 'running' === $state['status'] ) {
			echo '<p>' . esc_html__( 'Working. Keep this page open: it moves on by itself. If you close it, you can continue later.', 'pocket-knife' ) . '</p>';
		} elseif ( 'stopped' === $state['status'] ) {
			echo '<p>' . esc_html__( 'Stopped. You can continue where it was.', 'pocket-knife' ) . '</p>';
		} else {
			echo '<div class="notice notice-success inline"><p>' . esc_html__( 'Finished.', 'pocket-knife' ) . '</p></div>';
		}
		echo '<p><label for="pknife-thumbnails-progress">' . esc_html( $text ) . '</label><br><progress id="pknife-thumbnails-progress" max="' . (int) max( 1, $state['total'] ) . '" value="' . (int) min( $state['done'], $state['total'] ) . '"></progress></p>';
		if ( $state['failed'] ) {
			echo '<details><summary>' . esc_html( sprintf( /* translators: %s: number of images. */ _n( '%s image could not be done', '%s images could not be done', count( $state['failed'] ), 'pocket-knife' ), number_format_i18n( count( $state['failed'] ) ) ) ) . '</summary><ul>';
			foreach ( $state['failed'] as $id => $error ) {
				echo '<li><a href="' . esc_url( admin_url( "post.php?post=$id&action=edit" ) ) . '">' . esc_html( get_the_title( $id ) ?: "#$id" ) . '</a>: ' . esc_html( $error ) . '</li>';
			}
			echo '</ul></details>';
		}
		if ( 'running' === $state['status'] ) {
			pknife_thumbnails_button( 'stop', __( 'Stop', 'pocket-knife' ), __( 'Stop after the images being done now', 'pocket-knife' ) );
			return;
		}
		if ( 'stopped' === $state['status'] ) {
			pknife_thumbnails_button( 'resume', __( 'Continue', 'pocket-knife' ), __( 'Continue with the next image', 'pocket-knife' ) );
		}
	}
	echo '<p>' . esc_html__( 'Creates again the sizes of your images, for example after changing the theme. Your original images are not touched.', 'pocket-knife' ) . '</p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="pknife_thumbnails"><input type="hidden" name="step" value="start">';
	wp_nonce_field( 'pknife_thumbnails', '_wpnonce', false );
	echo '<fieldset><legend>' . esc_html__( 'What to do', 'pocket-knife' ) . '</legend><p><label><input type="radio" name="which" value="missing" checked> ' . esc_html__( 'Create only the sizes that are missing (faster)', 'pocket-knife' ) . '</label></p>'
		. '<p><label><input type="radio" name="which" value="all"> ' . esc_html__( 'Create all the sizes again', 'pocket-knife' ) . '</label></p></fieldset>';
	submit_button( __( 'Start', 'pocket-knife' ) );
	echo '</form><p>' . esc_html__( 'To do only some images, select them in the list of the media library and choose “Regenerate thumbnails” in the bulk actions.', 'pocket-knife' ) . ' <a href="' . esc_url( admin_url( 'upload.php?mode=list' ) ) . '">' . esc_html__( 'Go to the media library', 'pocket-knife' ) . '</a></p>';
}

// Bulk action in the media library.
add_filter( 'bulk_actions-upload', fn( $actions ) => $actions + ( current_user_can( 'manage_options' ) ? array( 'pknife_regenerate' => __( 'Regenerate thumbnails', 'pocket-knife' ) ) : array() ) );
add_filter(
	'handle_bulk_actions-upload',
	function ( $url, $action, $ids ) {
		if ( 'pknife_regenerate' !== $action || ! current_user_can( 'manage_options' ) ) {
			return $url;
		}
		$done = 0;
		foreach ( $ids as $id ) {
			$done += wp_attachment_is_image( $id ) && 'image/svg+xml' !== get_post_mime_type( $id ) && true === pknife_regenerate( (int) $id, false ) ? 1 : 0;
		}
		return add_query_arg( array( 'pknife_done' => $done, 'pknife_failed' => count( $ids ) - $done ), $url );
	},
	10,
	3
);
add_action(
	'admin_notices',
	function () {
		// phpcs:disable WordPress.Security.NonceVerification
		if ( ! isset( $_GET['pknife_done'], $_GET['pknife_failed'] ) || 'upload' !== get_current_screen()->id ) {
			return;
		}
		/* translators: 1: number of images done, 2: number of images that failed. */
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( sprintf( __( 'Images regenerated: %1$d. Not possible: %2$d.', 'pocket-knife' ), absint( $_GET['pknife_done'] ), absint( $_GET['pknife_failed'] ) ) ) . '</p></div>';
		// phpcs:enable
	}
);
add_filter( 'removable_query_args', fn( $args ) => array_merge( $args, array( 'pknife_done', 'pknife_failed' ) ) );
