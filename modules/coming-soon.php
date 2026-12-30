<?php
/**
 * "Coming soon" and maintenance page shown instead of the site. The preview in
 * coming-soon-page.php uses the same page while this is switched off.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Whether the current visitor is kept out.
 */
function pknife_coming_soon_applies() {
	return ! current_user_can( pknife_get( 'coming-soon', 'access' ) );
}

add_action(
	'template_redirect',
	function () {
		if ( pknife_coming_soon_applies() && ! is_robots() && ! is_favicon() ) {
			pknife_coming_soon_page();
		}
	},
	-10
);

// The content is not offered through the REST API either.
add_filter(
	'rest_authentication_errors',
	fn( $result ) => is_wp_error( $result ) || ! pknife_coming_soon_applies() ? $result : new WP_Error( 'pknife_closed', __( 'The site is not available right now.', 'pocket-knife' ), array( 'status' => 503 ) ),
	200
);

add_action(
	'admin_notices',
	function () {
		if ( current_user_can( 'edit_posts' ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Visitors do not see the site, but the notice page.', 'pocket-knife' ) . ( current_user_can( 'manage_options' ) ? ' <a href="' . esc_url( pknife_url() ) . '">' . esc_html__( 'Change it in the settings', 'pocket-knife' ) . '</a>' : '' ) . '</p></div>';
		}
	}
);
