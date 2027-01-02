<?php
/**
 * Design shortcodes, without JavaScript: columns, box, quote, collapsible
 * texts, image slider, list of entries and headlines from another site.
 */

defined( 'ABSPATH' ) || exit;

require_once PKNIFE_DIR . 'modules/feeds.php';
require_once PKNIFE_DIR . 'modules/entries.php';
require_once PKNIFE_DIR . 'modules/slider.php';
require_once PKNIFE_DIR . 'modules/site-data.php';
require_once PKNIFE_DIR . 'modules/shortcode-list.php';

// After the theme styles.
add_action(
	'wp_enqueue_scripts',
	function () {
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && str_contains( $post->post_content, '[pocket_' ) ) {
			wp_enqueue_style( 'pknife-shortcodes', PKNIFE_URL . 'assets/shortcodes.css', array(), PKNIFE_VERSION );
		}
	},
	200
);

// Their content is texturized once, by pknife_sc_content().
add_filter(
	'no_texturize_shortcodes',
	fn( $tags ) => array_merge( $tags, array( 'pocket_row', 'pocket_column', 'pocket_box', 'pocket_quote', 'pocket_spoiler' ) )
);

foreach ( array( 'row', 'column', 'box', 'quote', 'accordion', 'spoiler', 'slider', 'posts', 'feed' ) as $pknife_sc_tag ) {
	add_shortcode( 'pocket_' . $pknife_sc_tag, 'pknife_sc_' . $pknife_sc_tag );
}
unset( $pknife_sc_tag );

/*
 * The editor wraps every line in paragraphs, also those that only hold a
 * shortcode. Without this, columns and boxes get empty paragraphs around.
 */
add_filter(
	'the_content',
	fn( $content ) => preg_replace(
		array(
			'~<p>(\[/?pocket_(?:row|column|box|quote|accordion|spoiler|slider|posts|feed)\b)~',
			'~(\[/?pocket_(?:row|column|box|quote|accordion|spoiler|slider|posts|feed)\b[^\]]*\])(?:</p>|<br />)~',
		),
		'$1',
		(string) $content
	) ?? $content
);

/**
 * Runs the shortcodes inside an enclosing shortcode.
 *
 * @param string|null $content Enclosed content.
 */
function pknife_sc_content( $content ) {
	return do_shortcode( wptexturize( (string) $content ) );
}

/**
 * Builds a class attribute value from fixed classes and the "class" attribute.
 *
 * @param string $base  Fixed classes.
 * @param string $extra Classes written in the shortcode.
 */
function pknife_sc_class( $base, $extra ) {
	return esc_attr( trim( $base . ' ' . trim( (string) $extra ) ) );
}

function pknife_sc_row( $atts, $content = null ) {
	$atts = shortcode_atts( array( 'class' => '' ), $atts, 'pocket_row' );
	return '<div class="' . pknife_sc_class( 'pknife-row', $atts['class'] ) . '">' . pknife_sc_content( $content ) . '</div>';
}

function pknife_sc_column( $atts, $content = null ) {
	$atts = shortcode_atts(
		array(
			'size'   => '1/2',
			'center' => 'no',
			'class'  => '',
		),
		$atts,
		'pocket_column'
	);
	$base = 'pknife-column pknife-column-size-' . str_replace( '/', '-', $atts['size'] ) . ( 'yes' === $atts['center'] ? ' pknife-column-centered' : '' );
	return '<div class="' . pknife_sc_class( $base, $atts['class'] ) . '"><div class="pknife-column-inner pknife-u-clearfix pknife-u-trim">' . pknife_sc_content( $content ) . '</div></div>';
}

function pknife_sc_box( $atts, $content = null ) {
	$atts   = shortcode_atts(
		array(
			'title'       => '',
			'box_color'   => '#333333',
			'title_color' => '#ffffff',
			'radius'      => '3',
			'class'       => '',
		),
		$atts,
		'pocket_box'
	);
	$color  = sanitize_hex_color( $atts['box_color'] ) ?: '#333333';
	$text   = sanitize_hex_color( $atts['title_color'] ) ?: '#ffffff';
	$radius = absint( $atts['radius'] );
	$style  = "--pknife-color:$color;--pknife-title:$text;--pknife-radius:{$radius}px;--pknife-inner:" . max( 0, $radius - 2 ) . 'px';
	return '<div class="' . pknife_sc_class( 'pknife-box pknife-box-style-default', $atts['class'] ) . '" style="' . esc_attr( $style ) . '">'
		. '<div class="pknife-box-title">' . wp_kses_post( $atts['title'] ) . '</div>'
		. '<div class="pknife-box-content pknife-u-clearfix pknife-u-trim">' . pknife_sc_content( $content ) . '</div></div>';
}

function pknife_sc_quote( $atts, $content = null ) {
	$atts = shortcode_atts(
		array(
			'cite'  => '',
			'url'   => '',
			'class' => '',
		),
		$atts,
		'pocket_quote'
	);
	$cite = wp_kses_post( $atts['cite'] );
	if ( '' !== $cite && $atts['url'] ) {
		$cite = '<a href="' . esc_url( $atts['url'] ) . '">' . $cite . '</a>';
	}
	return '<div class="' . pknife_sc_class( 'pknife-quote pknife-quote-style-default', $atts['class'] ) . '"><div class="pknife-quote-inner pknife-u-clearfix pknife-u-trim">'
		. pknife_sc_content( $content ) . ( '' !== $cite ? '<span class="pknife-quote-cite">' . $cite . '</span>' : '' ) . '</div></div>';
}

/**
 * Name shared by the spoilers of the accordion being rendered. Browsers keep
 * only one <details> open among those with the same name.
 *
 * @param string|null $set New value, or null to read it.
 */
function pknife_sc_accordion_name( $set = null ) {
	static $name = '';
	if ( null !== $set ) {
		$name = $set;
	}
	return $name;
}

function pknife_sc_accordion( $atts, $content = null ) {
	$atts     = shortcode_atts( array( 'class' => '' ), $atts, 'pocket_accordion' );
	$previous = pknife_sc_accordion_name();
	pknife_sc_accordion_name( wp_unique_id( 'pknife-accordion-' ) );
	$html = do_shortcode( (string) $content );
	pknife_sc_accordion_name( $previous );
	return '<div class="' . pknife_sc_class( 'pknife-accordion pknife-u-trim', $atts['class'] ) . '">' . $html . '</div>';
}

function pknife_sc_spoiler( $atts, $content = null ) {
	$atts   = shortcode_atts(
		array(
			'title'  => '',
			'open'   => 'no',
			'anchor' => '',
			'class'  => '',
		),
		$atts,
		'pocket_spoiler'
	);
	$name   = pknife_sc_accordion_name();
	$anchor = str_replace( array( ' ', '#' ), '', $atts['anchor'] );

	// Spoilers nested in this one are not part of the accordion.
	pknife_sc_accordion_name( '' );
	$body = pknife_sc_content( $content );
	pknife_sc_accordion_name( $name );

	return '<details class="' . pknife_sc_class( 'pknife-spoiler pknife-spoiler-style-default', $atts['class'] ) . '"'
		. ( $name ? ' name="' . esc_attr( $name ) . '"' : '' )
		. ( '' !== $anchor ? ' id="' . esc_attr( $anchor ) . '"' : '' )
		. ( 'yes' === $atts['open'] ? ' open' : '' ) . '>'
		. '<summary class="pknife-spoiler-title">' . wp_kses_post( $atts['title'] ) . '</summary>'
		. '<div class="pknife-spoiler-content pknife-u-clearfix pknife-u-trim">' . $body . '</div></details>';
}

/**
 * List of entries, with one of the designs of modules/entries.php.
 */
function pknife_sc_posts( $atts ) {
	$atts = shortcode_atts(
		array(
			'template'       => 'teaser',
			'posts_per_page' => get_option( 'posts_per_page' ),
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'taxonomy'       => 'category',
			'tax_term'       => '',
			'order'          => 'desc',
			'orderby'        => 'date',
			'class'          => '',
			'class_single'   => '',
		),
		$atts,
		'pocket_posts'
	);

	$args  = array(
		'post_type'      => array_map( 'sanitize_key', explode( ',', $atts['post_type'] ) ),
		'post_status'    => 'any' === $atts['post_status'] ? 'any' : 'publish',
		'posts_per_page' => (int) $atts['posts_per_page'],
		'order'          => 'asc' === strtolower( $atts['order'] ) ? 'ASC' : 'DESC',
		'orderby'        => sanitize_key( $atts['orderby'] ),
		'no_found_rows'  => true,
	);
	$terms = wp_parse_id_list( $atts['tax_term'] );
	if ( $terms ) {
		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
			array(
				'taxonomy' => sanitize_key( $atts['taxonomy'] ),
				'field'    => 'term_id',
				'terms'    => $terms,
			),
		);
	}

	if ( 'post_votes' === $args['orderby'] ) {
		$args = array_merge( $args, function_exists( 'pknife_votes_query' ) ? pknife_votes_query() : array( 'orderby' => 'date' ) );
	}

	return pknife_entries( new WP_Query( $args ), $atts );
}

function pknife_sc_feed( $atts ) {
	$atts = shortcode_atts(
		array(
			'url'   => '',
			'limit' => 3,
			'class' => '',
		),
		$atts,
		'pocket_feed'
	);
	return pknife_feed_list( $atts['url'], min( 50, absint( $atts['limit'] ) ), false, $atts['class'] );
}
