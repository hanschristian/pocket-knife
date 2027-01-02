<?php
/**
 * Every shortcode of the plugin with its description: a tab that lists them
 * and a button in the classic editor to insert them.
 */

defined( 'ABSPATH' ) || exit;

require_once PKNIFE_DIR . 'modules/sketches.php';

/**
 * Shortcodes that can be used now, by group.
 *
 * Each one: icon, tag, title, text, fields (name => definition), and "content" with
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
	$design = fn( $label, $kind, $options, $default, $help = '' ) => array( 'type' => 'design', 'label' => $label, 'kind' => $kind, 'options' => $options, 'default' => $default, 'help' => $help );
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

	$views   = pknife_on( 'post-views' );
	$half    = "[pocket_column size=\"1/2\"]{$here}[/pocket_column]";
	$third   = "[pocket_column size=\"1/3\"]{$here}[/pocket_column]";
	$folded  = '[pocket_spoiler title="' . __( 'Title', 'pocket-knife' ) . "\"]{$here}[/pocket_spoiler]";

	// Group => list of: usable, tag, title, text, fields, extra.
	$all = array(
		__( 'Design', 'pocket-knife' )      => array(
			array( true, 'pocket_row', __( 'Two columns', 'pocket-knife' ), __( 'A row with two equal columns.', 'pocket-knife' ), array(), array( 'code' => "[pocket_row]\n$half\n$half\n[/pocket_row]" ) ),
			array( true, 'pocket_row', __( 'Three columns', 'pocket-knife' ), __( 'A row with three equal columns.', 'pocket-knife' ), array(), array( 'icon' => 'schedule', 'code' => "[pocket_row]\n$third\n$third\n$third\n[/pocket_row]" ) ),
			array( true, 'pocket_column', __( 'One more column', 'pocket-knife' ), __( 'To add it inside a row.', 'pocket-knife' ), array( 'size' => $select( __( 'Width', 'pocket-knife' ), array_combine( array( '1/1', '1/2', '1/3', '2/3', '1/4', '3/4', '1/5', '2/5', '3/5', '4/5', '1/6', '5/6' ), array( '1/1', '1/2', '1/3', '2/3', '1/4', '3/4', '1/5', '2/5', '3/5', '4/5', '1/6', '5/6' ) ), '1/2' ), 'center' => $yes( __( 'Centered', 'pocket-knife' ) ), 'class' => $class ), array( 'content' => $here ) ),
			array( true, 'pocket_box', __( 'Box with a title', 'pocket-knife' ), __( 'Highlights a text in a colored box.', 'pocket-knife' ), array( 'title' => $text( __( 'Title', 'pocket-knife' ) ), 'box_color' => array( 'type' => 'color', 'label' => __( 'Color of the box', 'pocket-knife' ), 'default' => '#333333' ), 'title_color' => array( 'type' => 'color', 'label' => __( 'Color of the title', 'pocket-knife' ), 'default' => '#ffffff' ), 'radius' => $number( __( 'Rounded corners, in pixels', 'pocket-knife' ), '3' ), 'class' => $class ), array( 'content' => $here ) ),
			array( true, 'pocket_quote', __( 'Quote', 'pocket-knife' ), __( 'A quote with its author and a link.', 'pocket-knife' ), array( 'cite' => $text( __( 'Author', 'pocket-knife' ) ), 'url' => $text( __( 'Link of the author', 'pocket-knife' ) ), 'class' => $class ), array( 'content' => $here ) ),
			array( true, 'pocket_spoiler', __( 'Collapsible text', 'pocket-knife' ), __( 'A title that shows or hides its text when pressed.', 'pocket-knife' ), array( 'title' => $text( __( 'Title', 'pocket-knife' ) ), 'open' => $yes( __( 'Open from the start', 'pocket-knife' ) ), 'anchor' => $text( __( 'Anchor', 'pocket-knife' ), __( 'Optional, to link directly to it.', 'pocket-knife' ) ), 'class' => $class ), array( 'content' => $here ) ),
			array( true, 'pocket_accordion', __( 'Accordion', 'pocket-knife' ), __( 'Several collapsible texts. When one opens, the others close.', 'pocket-knife' ), array(), array( 'code' => "[pocket_accordion]\n$folded\n$folded\n$folded\n[/pocket_accordion]" ) ),
			array( true, 'pocket_slider', __( 'Image slider', 'pocket-knife' ), __( 'Your images in a strip, with arrows, with thumbnails, before and after…', 'pocket-knife' ), array( 'source' => $media( __( 'Images', 'pocket-knife' ), 'image', true ), 'style' => $design( __( 'Type', 'pocket-knife' ), 'slider', pknife_slider_styles(), 'strip', __( '“Before and after” needs exactly two images.', 'pocket-knife' ) ), 'width' => $number( __( 'Width, in pixels', 'pocket-knife' ), '600' ), 'height' => $number( __( 'Height, in pixels', 'pocket-knife' ), '300' ), 'title' => $yes( __( 'Show the titles', 'pocket-knife' ), 'yes' ), 'class' => $class ) ),
			array( true, 'pocket_posts', __( 'Show posts', 'pocket-knife' ), __( 'The entries you choose, in the order and with the design you prefer: the latest, the most viewed, those of a term of any taxonomy…', 'pocket-knife' ), array( 'posts_per_page' => $number( __( 'Number of entries', 'pocket-knife' ), '', __( 'If you leave it empty, the number of the reading settings is used.', 'pocket-knife' ) ), 'post_type' => array( 'label' => __( 'Content', 'pocket-knife' ) ) + $types, 'taxonomy' => $tax( 'category' ), 'tax_term' => array( 'type' => 'terms', 'label' => __( 'Only these terms', 'pocket-knife' ), 'default' => '', 'help' => __( 'Write part of a name and choose it from the list. You can add as many as you want. Empty for all.', 'pocket-knife' ) ), 'orderby' => $select( __( 'Order by', 'pocket-knife' ), array( 'date' => __( 'Date', 'pocket-knife' ), 'modified' => __( 'Last change', 'pocket-knife' ), 'title' => __( 'Title', 'pocket-knife' ), 'comment_count' => __( 'Comments', 'pocket-knife' ), 'rand' => __( 'Random', 'pocket-knife' ) ) + ( $views ? array( 'post_views' => __( 'Views', 'pocket-knife' ) ) : array() ) + ( pknife_on( 'post-votes' ) ? array( 'post_votes' => __( 'Votes', 'pocket-knife' ) ) : array() ), 'date' ), 'order' => $select( __( 'Direction', 'pocket-knife' ), array( 'desc' => __( 'From highest to lowest', 'pocket-knife' ), 'asc' => __( 'From lowest to highest', 'pocket-knife' ) ), 'desc' ), 'template' => $design( __( 'Template', 'pocket-knife' ), 'entries', pknife_entries_options(), 'teaser', __( 'You can add your own to your theme: a file templates/name-loop.php.', 'pocket-knife' ) ) ) ),
			array( true, 'pocket_feed', __( 'Headlines from another site', 'pocket-knife' ), __( 'The latest headlines of a feed (RSS).', 'pocket-knife' ), array( 'url' => $text( __( 'Address of the feed', 'pocket-knife' ) ), 'limit' => $number( __( 'Number of headlines', 'pocket-knife' ), '3' ), 'class' => $class ) ),
			array( pknife_on( 'video' ), 'pocket_video', __( 'Video', 'pocket-knife' ), __( 'A video of your media library, or of YouTube, TikTok, TMZ and many other sites.', 'pocket-knife' ), array( 'url' => $media( __( 'Video', 'pocket-knife' ), 'video', false, __( 'Choose a file, or paste the address of the page of the video.', 'pocket-knife' ) ), 'poster' => $media( __( 'Cover image', 'pocket-knife' ), 'image' ), 'caption' => $text( __( 'Caption', 'pocket-knife' ) ), 'width' => $number( __( 'Maximum width, in pixels', 'pocket-knife' ) ), 'shape' => $select( __( 'Shape', 'pocket-knife' ), array( '' => __( 'Automatic', 'pocket-knife' ), '16/9' => __( 'Wide (16:9)', 'pocket-knife' ), '4/3' => __( 'Classic (4:3)', 'pocket-knife' ), '1/1' => __( 'Square', 'pocket-knife' ), '9/16' => __( 'Vertical (9:16)', 'pocket-knife' ) ), '', __( 'Only for the videos of other sites.', 'pocket-knife' ) ), 'controls' => $truth( __( 'Show the controls', 'pocket-knife' ), 'true' ), 'autoplay' => $truth( __( 'Start by itself (without sound)', 'pocket-knife' ) ), 'loop' => $truth( __( 'Repeat', 'pocket-knife' ) ), 'class' => $class ) ),
			array( pknife_on( 'phrases' ), 'pocket_random_phrase', __( 'Random phrase', 'pocket-knife' ), __( 'One of the phrases of your list, which is in the settings.', 'pocket-knife' ), array() ),
			array( pknife_on( 'toc' ), 'pocket_toc', __( 'Table of contents', 'pocket-knife' ), __( 'The list of headings of the entry.', 'pocket-knife' ), array() ),
		),
		__( 'The site', 'pocket-knife' )    => array(
			array( true, 'pocket_site_name', __( 'Name of the site', 'pocket-knife' ), '', array() ),
			array( true, 'pocket_site_description', __( 'Description of the site', 'pocket-knife' ), '', array() ),
			array( true, 'pocket_site_link', __( 'Link to the home page', 'pocket-knife' ), '', array( 'text' => $text( __( 'Text', 'pocket-knife' ), __( 'If you leave it empty, the name of the site is used.', 'pocket-knife' ) ) ) ),
			array( true, 'pocket_email', __( 'Email address', 'pocket-knife' ), __( 'A link to write to you, disguised to make it harder for spam robots to collect.', 'pocket-knife' ), array( 'address' => $text( __( 'Address', 'pocket-knife' ) ), 'text' => $text( __( 'Text', 'pocket-knife' ), __( 'If you leave it empty, the address is shown.', 'pocket-knife' ) ) ) ),
			array( pknife_on( 'consent' ), 'pocket_privacy_choices', __( 'Button to change the cookie choice', 'pocket-knife' ), __( 'It is already at the end of every page. Use it, for example, in your privacy policy.', 'pocket-knife' ), array() ),
			array( true, 'pocket_search', __( 'Search box', 'pocket-knife' ), '', array() ),
			array( (bool) $menus, 'pocket_menu', __( 'Menu', 'pocket-knife' ), __( 'One of the menus of the site.', 'pocket-knife' ), array( 'name' => $select( __( 'Menu', 'pocket-knife' ), array( '' => __( 'Choose', 'pocket-knife' ) ) + $menus, '' ) ) ),
		),
		__( 'Dates', 'pocket-knife' )       => array(
			array( true, 'pocket_last_update', __( 'Last update of the site', 'pocket-knife' ), __( 'The date of the last change in any entry or page.', 'pocket-knife' ), array( 'format' => $format, 'type' => $select( __( 'Type', 'pocket-knife' ), array( '' => __( 'All', 'pocket-knife' ) ) + pknife_types(), '' ), 'drafts' => $yes( __( 'Count also drafts and private entries', 'pocket-knife' ) ), 'class' => $class ) ),
			array( true, 'pocket_today', __( 'Today’s date', 'pocket-knife' ), '', array( 'format' => $format ) ),
			array( true, 'pocket_year', __( 'Current year', 'pocket-knife' ), __( 'For example, for the copyright notice.', 'pocket-knife' ), array() ),
			array( true, 'pocket_first_post_date', __( 'Date of the first post', 'pocket-knife' ), '', array( 'format' => $format ) ),
			array( true, 'pocket_years_since', __( 'Years since a date', 'pocket-knife' ), __( 'For example, the years your site has been online.', 'pocket-knife' ), array( 'date' => array( 'type' => 'date', 'label' => __( 'Date', 'pocket-knife' ), 'default' => '', 'help' => __( 'If you leave it empty, the date of the first post is used.', 'pocket-knife' ) ) ) ),
		),
		__( 'Figures', 'pocket-knife' )     => array(
			array( true, 'pocket_count_posts', __( 'Number of entries', 'pocket-knife' ), __( 'The published ones.', 'pocket-knife' ), array( 'type' => $types ) ),
			array( true, 'pocket_count_tax', __( 'Number of terms in a taxonomy', 'pocket-knife' ), __( 'How many categories, tags or terms of your own taxonomies there are.', 'pocket-knife' ), array( 'tax' => $tax( 'post_tag' ), 'empty' => $yes( __( 'Count also those without entries', 'pocket-knife' ), 'yes' ) ) ),
			array( true, 'pocket_count_term', __( 'Number of entries of a term', 'pocket-knife' ), __( 'How many entries a category, a tag or another term has.', 'pocket-knife' ), array( 'tax' => $tax( 'category' ), 'term' => $text( __( 'Name of the term', 'pocket-knife' ) ) ) ),
			array( true, 'pocket_count_cats', __( 'Number of categories', 'pocket-knife' ), __( 'Those with entries.', 'pocket-knife' ), array() ),
			array( true, 'pocket_count_comments', __( 'Number of comments', 'pocket-knife' ), '', array() ),
			array( true, 'pocket_count_media', __( 'Number of files', 'pocket-knife' ), __( 'Files in the media library.', 'pocket-knife' ), array( 'type' => $select( __( 'Type', 'pocket-knife' ), array( 'image' => __( 'Images', 'pocket-knife' ), 'video' => __( 'Videos', 'pocket-knife' ), 'audio' => __( 'Audio', 'pocket-knife' ), 'all' => __( 'All', 'pocket-knife' ) ), 'image' ) ) ),
			array( true, 'pocket_count_authors', __( 'Number of authors', 'pocket-knife' ), __( 'People with at least one published post.', 'pocket-knife' ), array() ),
			array( true, 'pocket_count_users', __( 'Number of users', 'pocket-knife' ), __( 'Everyone with an account on the site.', 'pocket-knife' ), array() ),
			array( $views, 'pocket_total_views', __( 'Total views', 'pocket-knife' ), __( 'The views of all the entries together.', 'pocket-knife' ), array() ),
		),
		__( 'The entry', 'pocket-knife' )   => array(
			array( $views, 'pocket_views', __( 'Views of an entry', 'pocket-knife' ), '', array( 'id' => $id ) ),
			array( pknife_on( 'post-votes' ), 'pocket_vote', __( 'Buttons to vote an entry', 'pocket-knife' ), '', array( 'id' => $id ) ),
			array( pknife_on( 'reading-time' ), 'pocket_reading_time', __( 'Reading time', 'pocket-knife' ), '', array() ),
			array( true, 'pocket_post_title', __( 'Title of an entry', 'pocket-knife' ), '', array( 'id' => $id, 'link' => $yes( __( 'With a link', 'pocket-knife' ) ) ) ),
			array( true, 'pocket_post_date', __( 'Publication date', 'pocket-knife' ), '', array( 'id' => $id, 'format' => $format ) ),
			array( true, 'pocket_post_modified', __( 'Date of its last change', 'pocket-knife' ), '', array( 'id' => $id, 'format' => $format ) ),
			array( true, 'pocket_post_author', __( 'Author', 'pocket-knife' ), '', array( 'id' => $id, 'link' => $yes( __( 'With a link', 'pocket-knife' ), 'yes' ) ) ),
			array( true, 'pocket_post_terms', __( 'Categories, tags or other terms', 'pocket-knife' ), __( 'Those of the entry, with links.', 'pocket-knife' ), array( 'id' => $id, 'tax' => $tax( 'category' ) ) ),
			array( true, 'pocket_post_comments', __( 'Number of comments of an entry', 'pocket-knife' ), '', array( 'id' => $id ) ),
		),
		__( 'Lists', 'pocket-knife' )       => array(
			array( pknife_on( 'comments-widget' ) && pknife_on( 'comment-votes' ), 'pocket_top_comments', __( 'Most voted comments', 'pocket-knife' ), '', array( 'number' => $number( __( 'Number of comments', 'pocket-knife' ), '5' ) ) ),
			array( true, 'pocket_terms', __( 'Terms of a taxonomy', 'pocket-knife' ), __( 'Categories, tags or terms of your own taxonomies, with links.', 'pocket-knife' ), array( 'tax' => $tax( 'category' ), 'number' => $number( __( 'How many', 'pocket-knife' ), '20', __( '0 to show all.', 'pocket-knife' ) ), 'order' => $select( __( 'Order by', 'pocket-knife' ), array( 'count' => __( 'Most used', 'pocket-knife' ), 'name' => __( 'Name', 'pocket-knife' ) ), 'count' ), 'counts' => $yes( __( 'Show how many entries each one has', 'pocket-knife' ) ) ) ),
			array( true, 'pocket_archives', __( 'Archive by date', 'pocket-knife' ), __( 'Links to the posts of each month or year.', 'pocket-knife' ), array( 'by' => $select( __( 'By', 'pocket-knife' ), array( 'monthly' => __( 'Months', 'pocket-knife' ), 'yearly' => __( 'Years', 'pocket-knife' ) ), 'monthly' ), 'number' => $number( __( 'How many', 'pocket-knife' ), '', __( 'Empty to show all.', 'pocket-knife' ) ) ) ),
		),
	);

	$icons = array(
		'pocket_row'              => 'columns',
		'pocket_column'           => 'align-pull-left',
		'pocket_box'              => 'feedback',
		'pocket_quote'            => 'format-quote',
		'pocket_spoiler'          => 'arrow-down-alt2',
		'pocket_accordion'        => 'menu-alt3',
		'pocket_slider'           => 'slides',
		'pocket_posts'            => 'grid-view',
		'pocket_feed'             => 'rss',
		'pocket_video'            => 'video-alt3',
		'pocket_random_phrase'    => 'randomize',
		'pocket_toc'              => 'editor-ol',
		'pocket_site_name'        => 'admin-home',
		'pocket_site_description' => 'info-outline',
		'pocket_site_link'        => 'admin-links',
		'pocket_email'            => 'email',
		'pocket_privacy_choices'  => 'shield',
		'pocket_search'           => 'search',
		'pocket_menu'             => 'menu',
		'pocket_last_update'      => 'update',
		'pocket_today'            => 'calendar-alt',
		'pocket_year'             => 'calendar',
		'pocket_first_post_date'  => 'flag',
		'pocket_years_since'      => 'hourglass',
		'pocket_count_posts'      => 'admin-post',
		'pocket_count_tax'        => 'tag',
		'pocket_count_term'       => 'tagcloud',
		'pocket_count_cats'       => 'category',
		'pocket_count_comments'   => 'admin-comments',
		'pocket_count_media'      => 'admin-media',
		'pocket_count_authors'    => 'businessperson',
		'pocket_count_users'      => 'groups',
		'pocket_total_views'      => 'chart-bar',
		'pocket_views'            => 'visibility',
		'pocket_vote'             => 'thumbs-up',
		'pocket_reading_time'     => 'clock',
		'pocket_post_title'       => 'heading',
		'pocket_post_date'        => 'calendar-alt',
		'pocket_post_modified'    => 'edit',
		'pocket_post_author'      => 'admin-users',
		'pocket_post_terms'       => 'tag',
		'pocket_post_comments'    => 'admin-comments',
		'pocket_top_comments'     => 'format-chat',
		'pocket_terms'            => 'category',
		'pocket_archives'         => 'archive',
	);

	$list = array();
	foreach ( $all as $group => $items ) {
		foreach ( $items as $item ) {
			if ( $item[0] ) {
				$list[ $group ][] = ( $item[5] ?? array() ) + array( 'icon' => $icons[ $item[1] ] ?? 'shortcode', 'tag' => $item[1], 'title' => $item[2], 'text' => $item[3], 'fields' => $item[4] );
			}
		}
	}
	return $list;
}

/**
 * Control of one option.
 *
 * @param string $id    Field ID.
 * @param string $name  Option name.
 * @param array  $field Definition.
 */
function pknife_shortcode_control( $id, $name, $field ) {
	$data  = ' data-name="' . esc_attr( $name ) . '" data-default="' . esc_attr( $field['default'] ) . '"';
	$help  = ' id="' . $id . '"' . ( empty( $field['help'] ) ? '' : ' aria-describedby="' . $id . '-help"' );
	$value = ' value="' . esc_attr( $field['default'] ) . '"';
	switch ( $field['type'] ) {
		case 'select':
			$html = '';
			foreach ( $field['options'] as $option => $label ) {
				$html .= '<option value="' . esc_attr( $option ) . '"' . selected( (string) $field['default'], (string) $option, false ) . '>' . esc_html( $label ) . '</option>';
			}
			return "<select$data$help>$html</select>";
		case 'design':
			$html = '';
			foreach ( $field['options'] as $option => $label ) {
				$html .= '<label class="pknife-design"><input type="radio" name="' . $id . '" value="' . esc_attr( $option ) . '"' . $data . checked( $field['default'], $option, false ) . '>' . pknife_sketch( "$field[kind]-$option" ) . '<span>' . esc_html( $label ) . '</span></label>';
			}
			return "<div class=\"pknife-designs\">$html</div>";
		case 'media':
			return "<input type=\"text\" class=\"regular-text\"$data$help> " . '<button type="button" class="button pknife-sc-media" data-library="' . esc_attr( $field['library'] ) . '"' . ( $field['multiple'] ? ' data-multiple="1"' : '' ) . '>' . esc_html__( 'Choose', 'pocket-knife' ) . '</button>';
		case 'terms':
			return '<div class="pknife-terms"><input type="hidden"' . $data . '><ul class="pknife-terms-chosen"></ul>'
				. '<input type="text" class="regular-text" role="combobox" autocomplete="off" aria-autocomplete="list" aria-expanded="false" aria-controls="' . $id . '-list"' . $help . '><ul class="pknife-terms-list" id="' . $id . '-list" role="listbox" aria-label="' . esc_attr( $field['label'] ) . '" hidden></ul></div>';
		case 'number':
			return "<input type=\"number\" min=\"0\" class=\"small-text\"$data$help$value>";
		case 'text':
			return "<input type=\"text\" class=\"regular-text\"$data$help$value>";
		default:
			return '<input type="' . esc_attr( $field['type'] ) . "\"$data$help$value>";
	}
}

/**
 * The list: a button with an icon for each shortcode and, for the ones with
 * options, a view of their own.
 *
 * @param string $button Text of the button that uses the shortcode.
 */
function pknife_shortcode_cards( $button ) {
	$list    = '';
	$options = '';
	$n       = 0;
	foreach ( pknife_shortcode_list() as $group => $items ) {
		$list .= '<section class="pknife-sc-group"><h2>' . esc_html( $group ) . '</h2><ul>';
		foreach ( $items as $item ) {
			$id     = 'pknife-sc-' . ( ++$n );
			$list  .= '<li><button type="button" class="pknife-sc-tile" data-item="' . $id . '" title="' . esc_attr( '' !== $item['text'] ? $item['text'] : "[$item[tag]]" ) . '"><span class="dashicons dashicons-' . esc_attr( $item['icon'] ) . '" aria-hidden="true"></span> <strong>' . esc_html( $item['title'] ) . '</strong> <code>' . esc_html( $item['tag'] ) . '</code></button></li>';
			$fields = '';
			foreach ( $item['fields'] as $name => $field ) {
				$field_id = "$id-" . sanitize_html_class( $name );
				$help     = empty( $field['help'] ) ? '' : '<p class="description" id="' . $field_id . '-help">' . esc_html( $field['help'] ) . '</p>';
				$control  = pknife_shortcode_control( $field_id, $name, $field );
				$fields  .= 'design' === $field['type']
					? '<fieldset class="pknife-field"' . ( $help ? ' aria-describedby="' . $field_id . '-help"' : '' ) . '><legend>' . esc_html( $field['label'] ) . "</legend>$control$help</fieldset>"
					: '<div class="pknife-field"><label class="pknife-label" for="' . $field_id . '">' . esc_html( $field['label'] ) . "</label><div>$control$help</div></div>";
			}
			$options .= '<section class="pknife-sc" id="' . $id . '" data-tag="' . esc_attr( $item['tag'] ) . '"'
				. ( isset( $item['content'] ) ? ' data-content="' . esc_attr( $item['content'] ) . '"' : '' )
				. ( isset( $item['code'] ) ? ' data-code="' . esc_attr( $item['code'] ) . '"' : '' )
				. ( $fields ? ' data-options="1" aria-labelledby="' . $id . '-title"' : '' ) . ' hidden>'
				. ( $fields ? '<p><button type="button" class="button pknife-sc-back"><span aria-hidden="true">←</span> ' . esc_html__( 'Back to shortcodes', 'pocket-knife' ) . '</button></p>'
				. '<h2 id="' . $id . '-title" tabindex="-1"><span class="dashicons dashicons-' . esc_attr( $item['icon'] ) . '" aria-hidden="true"></span> ' . esc_html( $item['title'] ) . '</h2>'
				. ( '' !== $item['text'] ? '<p>' . esc_html( $item['text'] ) . '</p>' : '' )
				. $fields . '<p class="pknife-sc-end"><button type="button" class="button button-primary pknife-sc-use">' . esc_html( $button ) . '</button></p>' : '' ) . '</section>';
		}
		$list .= '</ul></section>';
	}
	return '<p class="pknife-sc-done" role="status"></p><div class="pknife-sc-all"><p class="pknife-sc-find"><label for="pknife-sc-search">' . esc_html__( 'Search', 'pocket-knife' ) . '</label> <input type="search" id="pknife-sc-search" class="regular-text"></p>'
		. $list . '<p class="pknife-sc-none" hidden>' . esc_html__( 'No shortcode matches your search.', 'pocket-knife' ) . '</p></div>' . $options;
}

/**
 * Loads the style and the script of the list.
 */
function pknife_shortcode_assets() {
	wp_enqueue_media();
	wp_enqueue_style( 'pknife-admin', PKNIFE_URL . 'assets/admin.css', array(), PKNIFE_VERSION );
	wp_enqueue_script( 'pknife-shortcode-list', PKNIFE_URL . 'assets/shortcode-list.js', array( 'media-editor' ), PKNIFE_VERSION, true );
	wp_localize_script( 'pknife-shortcode-list', 'pknifeShortcodes', array( 'choose' => __( 'Choose', 'pocket-knife' ), 'copied' => __( 'Copied:', 'pocket-knife' ), 'copy' => __( 'Copy it from here:', 'pocket-knife' ), 'remove' => __( 'Remove', 'pocket-knife' ), 'nothing' => __( 'Nothing found.', 'pocket-knife' ), 'terms' => admin_url( 'admin-ajax.php?action=pknife_terms&_wpnonce=' . wp_create_nonce( 'pknife_terms' ) ) ) );
}

add_action(
	'admin_enqueue_scripts',
	function ( $hook ) {
		if ( 'settings_page_pocket-knife' === $hook && 'shortcodes' === pknife_tab() ) {
			pknife_shortcode_assets();
		}
	}
);

// Terms whose name has what is being written, for the "Only these terms" option.
add_action(
	'wp_ajax_pknife_terms',
	function () {
		check_ajax_referer( 'pknife_terms' );
		$tax = sanitize_key( $_GET['tax'] ?? '' );
		if ( ! current_user_can( 'edit_posts' ) || ! is_taxonomy_viewable( $tax ) ) {
			wp_send_json( array(), 403 );
		}
		$terms = get_terms( array( 'taxonomy' => $tax, 'search' => sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ), 'number' => 12, 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => false ) );
		wp_send_json( array_map( fn( $term ) => array( 'id' => $term->term_id, 'name' => html_entity_decode( $term->name, ENT_QUOTES, 'UTF-8' ), 'count' => $term->count ), is_wp_error( $terms ) ? array() : $terms ) );
	}
);

/**
 * Prints the page.
 */
function pknife_shortcode_page() {
	echo '<div class="pknife-shortcodes" data-use="copy"><p>' . esc_html__( 'Press one to copy it, and paste it in any entry, page or text widget. In the classic editor, the “Insert shortcode” button writes it for you.', 'pocket-knife' ) . '</p>'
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
