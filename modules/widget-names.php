<?php
/**
 * Names of the widgets of modules/more-widgets.php, which the settings also need
 * while it is switched off.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Names of the widgets, for the settings.
 *
 * @return array<string, string>
 */
function pknife_more_widgets_names() {
	return array(
		'about'       => __( 'About me', 'pocket-knife' ),
		'authors'     => __( 'Authors', 'pocket-knife' ),
		'on-this-day' => __( 'On this day', 'pocket-knife' ),
		'tabs'        => __( 'Popular, latest and commented, in tabs', 'pocket-knife' ),
		'mosaic'      => __( 'Mosaic of images', 'pocket-knife' ),
		'archive'     => __( 'Archive by year', 'pocket-knife' ),
		'figures'     => __( 'The site in figures', 'pocket-knife' ),
		'countdown'   => __( 'Countdown', 'pocket-knife' ),
		'comments'    => __( 'Latest comments with picture', 'pocket-knife' ),
		'commenters'  => __( 'Readers who comment the most', 'pocket-knife' ),
		'phrase'      => __( 'Random phrase', 'pocket-knife' ),
		'feed'        => __( 'Headlines from another site', 'pocket-knife' ),
		'links'       => __( 'Recommended links', 'pocket-knife' ),
	);
}
