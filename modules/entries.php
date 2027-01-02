<?php
/**
 * Designs of the list of entries, [pocket_posts]. A theme can add its own, or
 * replace one of these, with a file templates/NAME-loop.php, which receives
 * $posts (WP_Query) and $atts.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Designs: name => label, size of the image and parts of each entry, in order.
 *
 * @return array[]
 */
function pknife_entries_designs() {
	return array(
		'teaser'   => array( __( 'Small image and title', 'pocket-knife' ), 'thumbnail', array( 'image', 'title' ) ),
		'default'  => array( __( 'Image on one side, title and summary', 'pocket-knife' ), 'medium', array( 'image', 'title', 'date', 'excerpt' ) ),
		'single'   => array( __( 'Large image, title, summary, date and comments', 'pocket-knife' ), 'large', array( 'image', 'title', 'excerpt', 'date', 'comments' ) ),
		'cards'    => array( __( 'Cards in a grid', 'pocket-knife' ), 'medium_large', array( 'image', 'category', 'title', 'date' ) ),
		'tiles'    => array( __( 'Images in a grid, with the title over them', 'pocket-knife' ), 'medium_large', array( 'image', 'title' ) ),
		'magazine' => array( __( 'Magazine: the first one large, the rest small', 'pocket-knife' ), 'medium_large', array( 'image', 'title', 'date', 'excerpt' ) ),
		'links'    => array( __( 'Simple list of titles', 'pocket-knife' ), '', array( 'title' ) ),
		'list'     => array( __( 'Titles and dates, without images', 'pocket-knife' ), '', array( 'title', 'date' ) ),
		'numbered' => array( __( 'Numbered titles', 'pocket-knife' ), '', array( 'title' ) ),
		'timeline' => array( __( 'Timeline', 'pocket-knife' ), '', array( 'date', 'title', 'excerpt' ) ),
	);
}

/**
 * Name of a design from what is written: "cards", "cards-loop.php" or "templates/cards-loop.php".
 *
 * @param string $written Written value.
 */
function pknife_entries_name( $written ) {
	return preg_replace( '/-loop$/', '', sanitize_file_name( basename( (string) $written, '.php' ) ) );
}

/**
 * Designs to choose from: the ones above and the ones of the theme.
 *
 * @return array<string, string>
 */
function pknife_entries_options() {
	$options = array_map( fn( $design ) => $design[0], pknife_entries_designs() );
	foreach ( array_unique( array( get_stylesheet_directory(), get_template_directory() ) ) as $folder ) {
		foreach ( glob( $folder . '/templates/*-loop.php' ) ?: array() as $file ) {
			$name = pknife_entries_name( $file );
			/* translators: %s: name of a file. */
			$options[ $name ] = sprintf( __( 'From your theme: %s', 'pocket-knife' ), $name );
		}
	}
	return $options;
}

/**
 * The list.
 *
 * @param WP_Query $posts Entries.
 * @param array    $atts  Attributes of the shortcode.
 */
function pknife_entries( $posts, $atts ) {
	$name    = pknife_entries_name( $atts['template'] );
	$file    = $name ? locate_template( "templates/$name-loop.php" ) : '';
	$designs = pknife_entries_designs();
	if ( $file ) {
		ob_start();
		include $file;
		wp_reset_postdata();
		return ob_get_clean();
	}
	$name                = isset( $designs[ $name ] ) ? $name : 'teaser';
	list( , $size, $parts ) = $designs[ $name ];
	$html                = '';
	while ( $posts->have_posts() ) {
		$posts->the_post();
		$title = get_the_title() ?: __( 'Untitled', 'pocket-knife' );
		$terms = in_array( 'category', $parts, true ) ? get_the_category() : array();
		$print = array(
			'title'    => '<h2 class="pknife-entry-title"><a href="' . esc_url( get_permalink() ) . '">' . wp_kses_post( $title ) . '</a></h2>',
			'date'     => '<time class="pknife-entry-date" datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date() ) . '</time>',
			'category' => $terms ? '<span class="pknife-entry-category">' . esc_html( $terms[0]->name ) . '</span>' : '',
			'comments' => get_comments_number() ? '<a class="pknife-entry-comments" href="' . esc_url( get_comments_link() ) . '">' . esc_html( get_comments_number_text() ) . '</a>' : '',
			'excerpt'  => '',
			'image'    => '',
		);
		if ( in_array( 'excerpt', $parts, true ) ) {
			$excerpt          = wp_trim_words( get_the_excerpt(), 30 );
			$print['excerpt'] = $excerpt ? '<p class="pknife-entry-excerpt">' . esc_html( $excerpt ) . '</p>' : '';
		}
		if ( $size ) {
			// The title is already a link to the same place, so this one is left out of the keyboard and of screen readers.
			$image          = get_the_post_thumbnail( null, $size, array( 'alt' => '', 'loading' => 'lazy' ) );
			$print['image'] = $image || 'teaser' !== $name ? '<a class="pknife-entry-thumbnail" href="' . esc_url( get_permalink() ) . '" title="' . esc_attr( wp_strip_all_tags( $title ) ) . '" tabindex="-1" aria-hidden="true">' . $image . '</a>' : '';
		}
		$text  = implode( '', array_map( fn( $part ) => 'image' === $part ? '' : $print[ $part ], $parts ) );
		$html .= '<li class="' . esc_attr( trim( 'pknife-entry ' . $atts['class_single'] ) ) . '">' . $print['image'] . '<div class="pknife-entry-text">' . $text . '</div></li>';
	}
	wp_reset_postdata();
	if ( '' === $html ) {
		return '<p class="pknife-entries-not-found">' . esc_html__( 'No entries found.', 'pocket-knife' ) . '</p>';
	}
	$tag = in_array( $name, array( 'numbered', 'timeline' ), true ) ? 'ol' : 'ul';
	return "<$tag class=\"" . esc_attr( trim( "pknife-entries pknife-entries-$name " . $atts['class'] ) ) . "\">$html</$tag>";
}
