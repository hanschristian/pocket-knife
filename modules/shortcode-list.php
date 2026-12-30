<?php
/**
 * Every shortcode of the plugin with its description: a tab that lists them
 * and a button in the classic editor to insert them.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shortcodes that can be used now, by group.
 *
 * Each one: tag, title, text, fields (name => definition), and "content" with
 * the sample text of those that enclose something, or "code" when the whole
 * text to insert is fixed.
 *
 * @return array<string, array[]>
 */
function pknife_shortcode_list() {
	$text   = fn( $label, $help = '', $default = '' ) => array( 'type' => 'text', 'label' => $label, 'help' => $help, 'default' => $default );
	$number = fn( $label, $default = '', $help = '' ) => array( 'type' => 'number', 'label' => $label, 'help' => $help, 'default' => $default );
	$select = fn( $label, $options, $default, $help = '' ) => array( 'type' => 'select', 'label' => $label, 'options' => $options, 'default' => $default, 'help' => $help );
	$media  = fn( $label, $library, $multiple = false, $help = '' ) => array( 'type' => 'media', 'label' => $label, 'library' => $library, 'multiple' => $multiple, 'help' => $help, 'default' => '' );
	$yes    = fn( $label, $default = 'no' ) => $select( $label, array( 'yes' => __( 'Yes', 'pocket-knife' ), 'no' => __( 'No', 'pocket-knife' ) ), $default );
	$truth  = fn( $label, $default = 'false' ) => $select( $label, array( 'true' => __( 'Yes', 'pocket-knife' ), 'false' => __( 'No', 'pocket-knife' ) ), $default );

	$taxes = array();
	foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tax ) {
		if ( 'post_format' !== $tax->name ) {
			$taxes[ $tax->name ] = $tax->label;
		}
	}
	$menus  = wp_list_pluck( wp_get_nav_menus(), 'name', 'slug' );
	$tax    = fn( $default ) => $select( __( 'Taxonomy', 'pocket-knife' ), $taxes, $default );
	$types  = $select( __( 'Type', 'pocket-knife' ), pknife_types(), 'post' );
	$id     = $number( __( 'Entry ID', 'pocket-knife' ), '', __( 'Leave it empty to use the entry where you put it.', 'pocket-knife' ) );
	$format = $text( __( 'Date format', 'pocket-knife' ), __( 'For example: j F Y, H:i. If you leave it empty, the format of the site is used.', 'pocket-knife' ) );
	$class  = $text( __( 'CSS class', 'pocket-knife' ), __( 'Optional, to style it.', 'pocket-knife' ) );
	$here   = __( 'Write your text here', 'pocket-knife' );

	$design  = pknife_on( 'shortcodes' ) ? pknife_get( 'shortcodes', 'tags' ) : array();
	$uses    = fn( $piece ) => in_array( $piece, $design, true );
	$figures = pknife_on( 'blog-stats' );
	$views   = pknife_on( 'post-views' );
	$half    = "[pknife_column size=\"1/2\"]{$here}[/pknife_column]";
	$third   = "[pknife_column size=\"1/3\"]{$here}[/pknife_column]";
	$folded  = '[pknife_spoiler title="' . __( 'Title', 'pocket-knife' ) . "\"]{$here}[/pknife_spoiler]";

	// Group => list of: usable, tag, title, text, fields, extra.
	$all = array(
		__( 'Design', 'pocket-knife' )      => array(
			array( $uses( 'columns' ), 'pknife_row', __( 'Two columns', 'pocket-knife' ), __( 'A row with two equal columns.', 'pocket-knife' ), array(), array( 'code' => "[pknife_row]\n$half\n$half\n[/pknife_row]" ) ),
			array( $uses( 'columns' ), 'pknife_row', __( 'Three columns', 'pocket-knife' ), __( 'A row with three equal columns.', 'pocket-knife' ), array(), array( 'code' => "[pknife_row]\n$third\n$third\n$third\n[/pknife_row]" ) ),
			array( $uses( 'columns' ), 'pknife_column', __( 'One more column', 'pocket-knife' ), __( 'To add it inside a row.', 'pocket-knife' ), array( 'size' => $select( __( 'Width', 'pocket-knife' ), array_combine( array( '1/1', '1/2', '1/3', '2/3', '1/4', '3/4', '1/5', '2/5', '3/5', '4/5', '1/6', '5/6' ), array( '1/1', '1/2', '1/3', '2/3', '1/4', '3/4', '1/5', '2/5', '3/5', '4/5', '1/6', '5/6' ) ), '1/2' ), 'center' => $yes( __( 'Centered', 'pocket-knife' ) ), 'class' => $class ), array( 'content' => $here ) ),
			array( $uses( 'box' ), 'pknife_box', __( 'Box with a title', 'pocket-knife' ), __( 'Highlights a text in a colored box.', 'pocket-knife' ), array( 'title' => $text( __( 'Title', 'pocket-knife' ) ), 'box_color' => array( 'type' => 'color', 'label' => __( 'Color of the box', 'pocket-knife' ), 'default' => '#333333' ), 'title_color' => array( 'type' => 'color', 'label' => __( 'Color of the title', 'pocket-knife' ), 'default' => '#ffffff' ), 'radius' => $number( __( 'Rounded corners, in pixels', 'pocket-knife' ), '3' ), 'class' => $class ), array( 'content' => $here ) ),
			array( $uses( 'quote' ), 'pknife_quote', __( 'Quote', 'pocket-knife' ), __( 'A quote with its author and a link.', 'pocket-knife' ), array( 'cite' => $text( __( 'Author', 'pocket-knife' ) ), 'url' => $text( __( 'Link of the author', 'pocket-knife' ) ), 'class' => $class ), array( 'content' => $here ) ),
			array( $uses( 'accordion' ), 'pknife_spoiler', __( 'Collapsible text', 'pocket-knife' ), __( 'A title that shows or hides its text when pressed.', 'pocket-knife' ), array( 'title' => $text( __( 'Title', 'pocket-knife' ) ), 'open' => $yes( __( 'Open from the start', 'pocket-knife' ) ), 'anchor' => $text( __( 'Anchor', 'pocket-knife' ), __( 'Optional, to link directly to it.', 'pocket-knife' ) ), 'class' => $class ), array( 'content' => $here ) ),
			array( $uses( 'accordion' ), 'pknife_accordion', __( 'Accordion', 'pocket-knife' ), __( 'Several collapsible texts. When one opens, the others close.', 'pocket-knife' ), array(), array( 'code' => "[pknife_accordion]\n$folded\n$folded\n$folded\n[/pknife_accordion]" ) ),
			array( $uses( 'slider' ), 'pknife_slider', __( 'Image slider', 'pocket-knife' ), __( 'Several images in a strip, one at a time.', 'pocket-knife' ), array( 'source' => $media( __( 'Images', 'pocket-knife' ), 'image', true ), 'width' => $number( __( 'Width, in pixels', 'pocket-knife' ), '600' ), 'height' => $number( __( 'Height, in pixels', 'pocket-knife' ), '300' ), 'title' => $yes( __( 'Show the titles', 'pocket-knife' ), 'yes' ), 'class' => $class ) ),
			array( $uses( 'posts' ), 'pknife_posts', __( 'List of entries with image', 'pocket-knife' ), __( 'Entries of a category or another taxonomy, with image and summary.', 'pocket-knife' ), array( 'posts_per_page' => $number( __( 'Number of entries', 'pocket-knife' ), '', __( 'If you leave it empty, the number of the reading settings is used.', 'pocket-knife' ) ), 'post_type' => $types, 'taxonomy' => $tax( 'category' ), 'tax_term' => $text( __( 'Term IDs', 'pocket-knife' ), __( 'Separated by commas. Empty for all.', 'pocket-knife' ) ), 'orderby' => $select( __( 'Order by', 'pocket-knife' ), array( 'date' => __( 'Date', 'pocket-knife' ), 'modified' => __( 'Last change', 'pocket-knife' ), 'title' => __( 'Title', 'pocket-knife' ), 'comment_count' => __( 'Comments', 'pocket-knife' ), 'rand' => __( 'Random', 'pocket-knife' ) ) + ( $views ? array( 'post_views' => __( 'Views', 'pocket-knife' ) ) : array() ), 'date' ), 'order' => $select( __( 'Direction', 'pocket-knife' ), array( 'desc' => __( 'From highest to lowest', 'pocket-knife' ), 'asc' => __( 'From lowest to highest', 'pocket-knife' ) ), 'desc' ), 'template' => $text( __( 'Template', 'pocket-knife' ), __( 'Optional: a file of the “templates” folder of your theme.', 'pocket-knife' ) ) ) ),
			array( $uses( 'feed' ), 'pknife_feed', __( 'Headlines from another site', 'pocket-knife' ), __( 'The latest headlines of a feed (RSS).', 'pocket-knife' ), array( 'url' => $text( __( 'Address of the feed', 'pocket-knife' ) ), 'limit' => $number( __( 'Number of headlines', 'pocket-knife' ), '3' ), 'class' => $class ) ),
			array( pknife_on( 'video' ), 'pknife_video', __( 'Video', 'pocket-knife' ), __( 'A video of your media library or another address.', 'pocket-knife' ), array( 'url' => $media( __( 'Video', 'pocket-knife' ), 'video' ), 'poster' => $media( __( 'Cover image', 'pocket-knife' ), 'image' ), 'caption' => $text( __( 'Caption', 'pocket-knife' ) ), 'width' => $number( __( 'Maximum width, in pixels', 'pocket-knife' ) ), 'controls' => $truth( __( 'Show the controls', 'pocket-knife' ), 'true' ), 'autoplay' => $truth( __( 'Start by itself (without sound)', 'pocket-knife' ) ), 'loop' => $truth( __( 'Repeat', 'pocket-knife' ) ), 'class' => $class ) ),
			array( pknife_on( 'toc' ), 'pknife_toc', __( 'Table of contents', 'pocket-knife' ), __( 'The list of headings of the entry.', 'pocket-knife' ), array() ),
		),
		__( 'The site', 'pocket-knife' )    => array(
			array( $figures, 'pknife_site_name', __( 'Name of the site', 'pocket-knife' ), '', array() ),
			array( $figures, 'pknife_site_description', __( 'Description of the site', 'pocket-knife' ), '', array() ),
			array( $figures, 'pknife_site_link', __( 'Link to the home page', 'pocket-knife' ), '', array( 'text' => $text( __( 'Text', 'pocket-knife' ), __( 'If you leave it empty, the name of the site is used.', 'pocket-knife' ) ) ) ),
			array( $figures, 'pknife_email', __( 'Email address', 'pocket-knife' ), __( 'A link to write to you, disguised to make it harder for spam robots to collect.', 'pocket-knife' ), array( 'address' => $text( __( 'Address', 'pocket-knife' ) ), 'text' => $text( __( 'Text', 'pocket-knife' ), __( 'If you leave it empty, the address is shown.', 'pocket-knife' ) ) ) ),
			array( $figures, 'pknife_search', __( 'Search box', 'pocket-knife' ), '', array() ),
			array( $figures && $menus, 'pknife_menu', __( 'Menu', 'pocket-knife' ), __( 'One of the menus of the site.', 'pocket-knife' ), array( 'name' => $select( __( 'Menu', 'pocket-knife' ), array( '' => '—' ) + $menus, '' ) ) ),
		),
		__( 'Dates', 'pocket-knife' )       => array(
			array( $figures, 'pknife_last_update', __( 'Last update of the site', 'pocket-knife' ), __( 'The date of the last change in any entry or page.', 'pocket-knife' ), array( 'format' => $format, 'type' => $select( __( 'Type', 'pocket-knife' ), array( '' => __( 'All', 'pocket-knife' ) ) + pknife_types(), '' ), 'drafts' => $yes( __( 'Count also drafts and private entries', 'pocket-knife' ) ), 'class' => $class ) ),
			array( $figures, 'pknife_today', __( 'Today’s date', 'pocket-knife' ), '', array( 'format' => $format ) ),
			array( $figures, 'pknife_year', __( 'Current year', 'pocket-knife' ), __( 'For example, for the copyright notice.', 'pocket-knife' ), array() ),
			array( $figures, 'pknife_first_post_date', __( 'Date of the first post', 'pocket-knife' ), '', array( 'format' => $format ) ),
			array( $figures, 'pknife_years_since', __( 'Years since a date', 'pocket-knife' ), __( 'For example, the years your site has been online.', 'pocket-knife' ), array( 'date' => array( 'type' => 'date', 'label' => __( 'Date', 'pocket-knife' ), 'default' => '', 'help' => __( 'If you leave it empty, the date of the first post is used.', 'pocket-knife' ) ) ) ),
		),
		__( 'Figures', 'pocket-knife' )     => array(
			array( $figures, 'pknife_count_posts', __( 'Number of entries', 'pocket-knife' ), __( 'The published ones.', 'pocket-knife' ), array( 'type' => $types ) ),
			array( $figures, 'pknife_count_tax', __( 'Number of terms in a taxonomy', 'pocket-knife' ), __( 'How many categories, tags or terms of your own taxonomies there are.', 'pocket-knife' ), array( 'tax' => $tax( 'post_tag' ), 'empty' => $yes( __( 'Count also those without entries', 'pocket-knife' ), 'yes' ) ) ),
			array( $figures, 'pknife_count_term', __( 'Number of entries of a term', 'pocket-knife' ), __( 'How many entries a category, a tag or another term has.', 'pocket-knife' ), array( 'tax' => $tax( 'category' ), 'term' => $text( __( 'Name of the term', 'pocket-knife' ) ) ) ),
			array( $figures, 'pknife_count_cats', __( 'Number of categories', 'pocket-knife' ), __( 'Those with entries.', 'pocket-knife' ), array() ),
			array( $figures, 'pknife_count_comments', __( 'Number of comments', 'pocket-knife' ), '', array() ),
			array( $figures, 'pknife_count_media', __( 'Number of files', 'pocket-knife' ), __( 'Files in the media library.', 'pocket-knife' ), array( 'type' => $select( __( 'Type', 'pocket-knife' ), array( 'image' => __( 'Images', 'pocket-knife' ), 'video' => __( 'Videos', 'pocket-knife' ), 'audio' => __( 'Audio', 'pocket-knife' ), 'all' => __( 'All', 'pocket-knife' ) ), 'image' ) ) ),
			array( $figures, 'pknife_count_authors', __( 'Number of authors', 'pocket-knife' ), __( 'People with at least one published post.', 'pocket-knife' ), array() ),
			array( $figures, 'pknife_count_users', __( 'Number of users', 'pocket-knife' ), __( 'Everyone with an account on the site.', 'pocket-knife' ), array() ),
			array( $views, 'pknife_total_views', __( 'Total views', 'pocket-knife' ), __( 'The views of all the entries together.', 'pocket-knife' ), array() ),
		),
		__( 'The entry', 'pocket-knife' )   => array(
			array( $views, 'pknife_views', __( 'Views of an entry', 'pocket-knife' ), '', array( 'id' => $id ) ),
			array( pknife_on( 'reading-time' ), 'pknife_reading_time', __( 'Reading time', 'pocket-knife' ), '', array() ),
			array( $figures, 'pknife_post_title', __( 'Title of an entry', 'pocket-knife' ), '', array( 'id' => $id, 'link' => $yes( __( 'With a link', 'pocket-knife' ) ) ) ),
			array( $figures, 'pknife_post_date', __( 'Publication date', 'pocket-knife' ), '', array( 'id' => $id, 'format' => $format ) ),
			array( $figures, 'pknife_post_modified', __( 'Date of its last change', 'pocket-knife' ), '', array( 'id' => $id, 'format' => $format ) ),
			array( $figures, 'pknife_post_author', __( 'Author', 'pocket-knife' ), '', array( 'id' => $id, 'link' => $yes( __( 'With a link', 'pocket-knife' ), 'yes' ) ) ),
			array( $figures, 'pknife_post_terms', __( 'Categories, tags or other terms', 'pocket-knife' ), __( 'Those of the entry, with links.', 'pocket-knife' ), array( 'id' => $id, 'tax' => $tax( 'category' ) ) ),
			array( $figures, 'pknife_post_comments', __( 'Number of comments of an entry', 'pocket-knife' ), '', array( 'id' => $id ) ),
		),
		__( 'Lists', 'pocket-knife' )       => array(
			array( $figures, 'pknife_latest_posts', __( 'Latest posts', 'pocket-knife' ), __( 'A simple list of links.', 'pocket-knife' ), array( 'number' => $number( __( 'Number of posts', 'pocket-knife' ), '5' ) ) ),
			array( $figures, 'pknife_updated_posts', __( 'Recently updated posts', 'pocket-knife' ), __( 'A simple list of links.', 'pocket-knife' ), array( 'number' => $number( __( 'Number of posts', 'pocket-knife' ), '5' ) ) ),
			array( $views && $figures, 'pknife_most_viewed', __( 'Most viewed posts', 'pocket-knife' ), __( 'A simple list of links.', 'pocket-knife' ), array( 'number' => $number( __( 'Number of posts', 'pocket-knife' ), '5' ) ) ),
			array( $figures, 'pknife_random_posts', __( 'Random posts', 'pocket-knife' ), __( 'They change on each visit, unless the page is cached.', 'pocket-knife' ), array( 'number' => $number( __( 'Number of posts', 'pocket-knife' ), '1' ) ) ),
			array( $figures, 'pknife_terms', __( 'Terms of a taxonomy', 'pocket-knife' ), __( 'Categories, tags or terms of your own taxonomies, with links.', 'pocket-knife' ), array( 'tax' => $tax( 'category' ), 'number' => $number( __( 'How many', 'pocket-knife' ), '20', __( '0 to show all.', 'pocket-knife' ) ), 'order' => $select( __( 'Order by', 'pocket-knife' ), array( 'count' => __( 'Most used', 'pocket-knife' ), 'name' => __( 'Name', 'pocket-knife' ) ), 'count' ), 'counts' => $yes( __( 'Show how many entries each one has', 'pocket-knife' ) ) ) ),
			array( $figures, 'pknife_archives', __( 'Archive by date', 'pocket-knife' ), __( 'Links to the posts of each month or year.', 'pocket-knife' ), array( 'by' => $select( __( 'By', 'pocket-knife' ), array( 'monthly' => __( 'Months', 'pocket-knife' ), 'yearly' => __( 'Years', 'pocket-knife' ) ), 'monthly' ), 'number' => $number( __( 'How many', 'pocket-knife' ), '', __( 'Empty to show all.', 'pocket-knife' ) ) ) ),
		),
	);

	$list = array();
	foreach ( $all as $group => $items ) {
		foreach ( $items as $item ) {
			if ( $item[0] ) {
				$list[ $group ][] = array( 'tag' => $item[1], 'title' => $item[2], 'text' => $item[3], 'fields' => $item[4] ) + ( $item[5] ?? array() );
			}
		}
	}
	return $list;
}

/**
 * The list, with the options of each shortcode and its button.
 *
 * @param string $button Text of the button.
 */
function pknife_shortcode_cards( $button ) {
	$html = '<p><label for="pknife-sc-search">' . esc_html__( 'Search', 'pocket-knife' ) . '</label> <input type="search" id="pknife-sc-search" class="regular-text" autofocus></p>';
	$n    = 0;
	foreach ( pknife_shortcode_list() as $group => $items ) {
		$html .= '<section class="pknife-sc-group"><h2>' . esc_html( $group ) . '</h2>';
		foreach ( $items as $item ) {
			$fields = '';
			foreach ( $item['fields'] as $name => $field ) {
				$id    = 'pknife-sc-' . ( ++$n );
				$data  = ' id="' . $id . '" data-name="' . esc_attr( $name ) . '" data-default="' . esc_attr( $field['default'] ) . '"' . ( empty( $field['help'] ) ? '' : ' aria-describedby="' . $id . '-help"' );
				$value = ' value="' . esc_attr( $field['default'] ) . '"';
				if ( 'select' === $field['type'] ) {
					$control = '';
					foreach ( $field['options'] as $option => $label ) {
						$control .= '<option value="' . esc_attr( $option ) . '"' . selected( (string) $field['default'], (string) $option, false ) . '>' . esc_html( $label ) . '</option>';
					}
					$control = "<select$data>$control</select>";
				} elseif ( 'media' === $field['type'] ) {
					$control = "<input type=\"text\" class=\"regular-text\"$data> " . '<button type="button" class="button pknife-sc-media" data-library="' . esc_attr( $field['library'] ) . '"' . ( $field['multiple'] ? ' data-multiple="1"' : '' ) . '>' . esc_html__( 'Choose', 'pocket-knife' ) . '</button>';
				} else {
					$control = '<input type="' . esc_attr( $field['type'] ) . '"' . ( 'text' === $field['type'] ? ' class="regular-text"' : '' ) . ( 'number' === $field['type'] ? ' min="0" class="small-text"' : '' ) . "$data$value>";
				}
				$fields .= '<div class="pknife-field"><label class="pknife-label" for="' . $id . '">' . esc_html( $field['label'] ) . '</label>' . $control
					. ( empty( $field['help'] ) ? '' : '<p class="description" id="' . $id . '-help">' . esc_html( $field['help'] ) . '</p>' ) . '</div>';
			}
			$html .= '<details class="pknife-sc" name="pknife-sc" data-tag="' . esc_attr( $item['tag'] ) . '"'
				. ( isset( $item['content'] ) ? ' data-content="' . esc_attr( $item['content'] ) . '"' : '' )
				. ( isset( $item['code'] ) ? ' data-code="' . esc_attr( $item['code'] ) . '"' : '' ) . '>'
				. '<summary><strong>' . esc_html( $item['title'] ) . '</strong> <code>[' . esc_html( $item['tag'] ) . ']</code>'
				. ( $item['text'] ? '<span class="pknife-sc-text">' . esc_html( $item['text'] ) . '</span>' : '' ) . '</summary>'
				. $fields . '<p><button type="button" class="button button-primary pknife-sc-use">' . esc_html( $button ) . '</button> <span class="pknife-sc-done" role="status"></span></p></details>';
		}
		$html .= '</section>';
	}
	return $html . '<p class="pknife-sc-none" hidden>' . esc_html__( 'No shortcode matches your search.', 'pocket-knife' ) . '</p>';
}

/**
 * Loads the style and the script of the list.
 */
function pknife_shortcode_assets() {
	wp_enqueue_media();
	wp_enqueue_style( 'pknife-admin', PKNIFE_URL . 'assets/admin.css', array(), PKNIFE_VERSION );
	wp_enqueue_script( 'pknife-shortcode-list', PKNIFE_URL . 'assets/shortcode-list.js', array( 'media-editor' ), PKNIFE_VERSION, true );
	wp_localize_script( 'pknife-shortcode-list', 'pknifeShortcodes', array( 'choose' => __( 'Choose', 'pocket-knife' ), 'copied' => __( 'Copied', 'pocket-knife' ), 'copy' => __( 'Copy it from here:', 'pocket-knife' ) ) );
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'settings_page_pocket-knife' === $hook && 'shortcodes' === pknife_tab() ) {
			pknife_shortcode_assets();
		}
	}
);

/**
 * Prints the page.
 */
function pknife_shortcode_page() {
	echo '<div class="pknife-shortcodes" data-use="copy"><p>' . esc_html__( 'Choose one, adjust its options and copy it to paste it in any entry, page or text widget. In the classic editor, the “Insert shortcode” button does it for you.', 'pocket-knife' ) . '</p>'
		. pknife_shortcode_cards( __( 'Copy', 'pocket-knife' ) ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
}

// The button, next to "Add media".
add_action(
	'media_buttons',
	function ( $editor_id = 'content' ) {
		if ( ! is_admin() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		echo '<button type="button" class="button pknife-sc-open" data-editor="' . esc_attr( $editor_id ) . '" aria-haspopup="dialog"><span class="dashicons dashicons-shortcode" aria-hidden="true"></span> ' . esc_html__( 'Insert shortcode', 'pocket-knife' ) . '</button>';
		if ( ! has_action( 'admin_footer', 'pknife_shortcode_dialog' ) ) {
			pknife_shortcode_assets();
			add_action( 'admin_footer', 'pknife_shortcode_dialog' );
		}
	},
	20
);

/**
 * Prints the window with the list.
 */
function pknife_shortcode_dialog() {
	echo '<dialog class="pknife-shortcodes" id="pknife-sc-dialog" data-use="insert" aria-labelledby="pknife-sc-title"><div class="pknife-sc-head"><h1 id="pknife-sc-title">' . esc_html__( 'Insert shortcode', 'pocket-knife' ) . '</h1><button type="button" class="button pknife-sc-close">' . esc_html__( 'Close', 'pocket-knife' ) . '</button></div>'
		. pknife_shortcode_cards( __( 'Insert', 'pocket-knife' ) ) . '</dialog>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside.
}
