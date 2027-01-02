<?php
/**
 * More buttons for the classic editor (TinyMCE). The buttons that need code
 * WordPress does not bring use the official TinyMCE 4.9 plugins, in vendor/tinymce.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Buttons in use that the editor does not have yet.
 *
 * @return string[]
 */
function pknife_editor_chosen() {
	return array_values( array_intersect( array_keys( pknife_editor_buttons() ), pknife_get( 'editor', 'buttons' ) ) );
}

// The third row. In other small editors, such as the one of the text widget, nothing changes.
add_filter( 'mce_buttons_3', fn( $buttons ) => array_merge( $buttons, array_diff( pknife_editor_chosen(), $buttons ) ), 20 );

// WordPress already has these two in its second row in some versions: not twice.
add_filter( 'mce_buttons', fn( $buttons ) => array_values( array_diff( $buttons, array_intersect( pknife_editor_chosen(), array( 'alignjustify', 'underline' ) ) ) ), 20 );
add_filter( 'mce_buttons_2', fn( $buttons ) => array_values( array_diff( $buttons, array_intersect( pknife_editor_chosen(), array( 'alignjustify', 'underline' ) ) ) ), 20 );

add_filter(
	'mce_external_plugins',
	function ( $plugins ) {
		$buttons = pknife_editor_buttons();
		$needed  = array_filter( array_map( fn( $button ) => $buttons[ $button ][1], pknife_editor_chosen() ) );
		if ( pknife_get( 'editor', 'lists' ) ) {
			$needed[] = 'advlist';
		}
		foreach ( $needed as $plugin ) {
			$plugins += array( $plugin => PKNIFE_URL . "vendor/tinymce/$plugin/plugin.min.js" );
		}
		return $plugins;
	},
	20
);

add_filter(
	'tiny_mce_before_init',
	function ( $settings ) {
		$settings['fontsize_formats'] = '0.75em 0.875em 1em 1.125em 1.25em 1.5em 1.75em 2em 2.5em 3em';
		if ( pknife_get( 'editor', 'rows' ) ) {
			$settings['wordpress_adv_hidden'] = false;
		}
		if ( in_array( 'table', pknife_editor_chosen(), true ) ) {
			// Tables take their borders from the theme, not from attributes.
			$settings['table_default_attributes'] = '{}';
			$settings['table_default_styles']     = '{"width":"100%"}';
			$settings['table_toolbar']            = '';
		}
		return $settings;
	},
	20
);
