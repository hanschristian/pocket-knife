<?php
/**
 * List of buttons for the editor, needed by the settings page too.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Buttons offered: name => label, and the TinyMCE plugin that makes them.
 *
 * @return array<string, string[]>
 */
function pknife_editor_buttons() {
	return array(
		'table'          => array( __( 'Tables', 'pocket-knife' ), 'table' ),
		'fontselect'     => array( __( 'Font', 'pocket-knife' ), '' ),
		'fontsizeselect' => array( __( 'Font size', 'pocket-knife' ), '' ),
		'backcolor'      => array( __( 'Background color of the text', 'pocket-knife' ), '' ),
		'underline'      => array( __( 'Underline', 'pocket-knife' ), '' ),
		'alignjustify'   => array( __( 'Justify', 'pocket-knife' ), '' ),
		'superscript'    => array( __( 'Superscript', 'pocket-knife' ), '' ),
		'subscript'      => array( __( 'Subscript', 'pocket-knife' ), '' ),
		'searchreplace'  => array( __( 'Find and replace', 'pocket-knife' ), 'searchreplace' ),
		'anchor'         => array( __( 'Anchors, to link to a point of the page', 'pocket-knife' ), 'anchor' ),
		'nonbreaking'    => array( __( 'Space that does not break the line', 'pocket-knife' ), 'nonbreaking' ),
		'insertdatetime' => array( __( 'Date and time', 'pocket-knife' ), 'insertdatetime' ),
		'visualblocks'   => array( __( 'Show the blocks', 'pocket-knife' ), 'visualblocks' ),
		'code'           => array( __( 'Source code', 'pocket-knife' ), 'code' ),
	);
}
