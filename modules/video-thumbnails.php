<?php
/**
 * Featured images from videos. Replaces Video Thumbnails.
 *
 * When a published post without a featured image contains a YouTube, Vimeo or
 * Dailymotion video, the video's image is saved in the media library and set
 * as the featured image. A bulk action in the posts list does the same for
 * older posts.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds the image URL of the first video in a text.
 *
 * @param string $content Post content.
 * @return string Empty when there is no video.
 */
function pknife_find_video_thumbnail_url( $content ) {
	$sources = pknife_get( 'video-thumbnails', 'sources' );
	if ( in_array( 'youtube', $sources, true ) && preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^\s"\'<]*?&(?:amp;|#038;)?)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $content, $match ) ) {
		foreach ( array( 'maxresdefault', 'hqdefault' ) as $size ) {
			$url = "https://i.ytimg.com/vi/{$match[1]}/{$size}.jpg";
			if ( 200 === wp_remote_retrieve_response_code( wp_remote_head( $url, array( 'timeout' => 5 ) ) ) ) {
				return $url;
			}
		}
	}

	$endpoint = '';
	if ( in_array( 'vimeo', $sources, true ) && preg_match( '~vimeo\.com/(?:video/)?(\d+)~', $content, $match ) ) {
		$endpoint = 'https://vimeo.com/api/oembed.json?url=' . rawurlencode( 'https://vimeo.com/' . $match[1] );
	} elseif ( in_array( 'dailymotion', $sources, true ) && preg_match( '~dailymotion\.com/(?:embed/|swf/)?video/([A-Za-z0-9]+)~', $content, $match ) ) {
		$endpoint = 'https://www.dailymotion.com/services/oembed?format=json&url=' . rawurlencode( 'https://www.dailymotion.com/video/' . $match[1] );
	}
	if ( $endpoint ) {
		$data = json_decode( wp_remote_retrieve_body( wp_remote_get( $endpoint, array( 'timeout' => 5 ) ) ), true );
		return esc_url_raw( $data['thumbnail_url'] ?? '' );
	}
	return '';
}

/**
 * Sets the video's image as featured image when the post has none.
 *
 * @param int $post_id Post ID.
 * @return bool True when an image was set.
 */
function pknife_set_video_thumbnail( $post_id ) {
	if ( has_post_thumbnail( $post_id ) ) {
		return false;
	}
	$url = pknife_find_video_thumbnail_url( (string) get_post_field( 'post_content', $post_id ) );
	if ( '' === $url ) {
		return false;
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$file = download_url( $url, 15 );
	if ( is_wp_error( $file ) ) {
		return false;
	}
	$extensions = array(
		'image/jpeg' => 'jpg',
		'image/png'  => 'png',
		'image/webp' => 'webp',
	);
	$extension  = $extensions[ wp_get_image_mime( $file ) ] ?? '';
	$slug       = sanitize_title( get_the_title( $post_id ) ) ?: 'video-' . $post_id;
	$attachment = $extension ? media_handle_sideload(
		array(
			'name'     => "$slug.$extension",
			'tmp_name' => $file,
		),
		$post_id,
		get_the_title( $post_id )
	) : new WP_Error( 'pknife_video_type' );
	if ( is_wp_error( $attachment ) ) {
		wp_delete_file( $file );
		return false;
	}
	set_post_thumbnail( $post_id, $attachment );
	update_post_meta( $post_id, '_video_thumbnail', wp_get_attachment_url( $attachment ) ); // Same key as Video Thumbnails.
	return true;
}

add_action(
	'save_post_post',
	function ( $post_id, $post ) {
		// A post that already got its image once is left alone, in case it was removed on purpose.
		if ( pknife_get( 'video-thumbnails', 'auto' ) && 'publish' === $post->post_status && ! wp_is_post_autosave( $post_id ) && ! get_post_meta( $post_id, '_video_thumbnail', true ) ) {
			pknife_set_video_thumbnail( $post_id );
		}
	},
	100,
	2
);

add_filter( 'bulk_actions-edit-post', fn( $actions ) => $actions + array( 'pknife_video_thumb' => __( 'Set video image', 'pocket-knife' ) ) );
add_filter(
	'handle_bulk_actions-edit-post',
	function ( $redirect, $action, $ids ) {
		if ( 'pknife_video_thumb' !== $action ) {
			return $redirect;
		}
		$done = 0;
		foreach ( $ids as $id ) {
			if ( current_user_can( 'edit_post', $id ) && pknife_set_video_thumbnail( $id ) ) {
				++$done;
			}
		}
		return add_query_arg( 'pknife_video_thumbs', $done, $redirect );
	},
	10,
	3
);
add_action(
	'admin_notices',
	function () {
		if ( isset( $_GET['pknife_video_thumbs'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			/* translators: %d: number of posts. */
			printf( '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Posts with a new image: %d.', 'pocket-knife' ) . '</p></div>', absint( $_GET['pknife_video_thumbs'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		}
	}
);
