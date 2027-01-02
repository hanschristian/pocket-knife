<?php
/**
 * Table of contents: anchors in the headings, a widget and a shortcode.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds an ID to every heading and returns the list of headings.
 *
 * @param string $content Post content, by reference.
 * @return array<int, array{level:int, id:string, text:string}>
 */
function pknife_toc_headings( &$content ) {
	$headings = array();
	$used     = array();
	$content  = preg_replace_callback(
		'~<h([1-6])\b([^>]*)>(.*?)</h\1>~is',
		function ( $match ) use ( &$headings, &$used ) {
			$text = trim( wp_strip_all_tags( $match[3] ) );
			if ( '' === $text ) {
				return $match[0];
			}
			$own = preg_match( '/\sid\s*=\s*(["\'])(.*?)\1/i', $match[2], $attr ) ? $attr[2] : '';
			$id  = '' !== $own ? $own : ( sanitize_title( $text ) ?: 'section' );
			if ( '' === $own ) {
				$used[ $id ] = ( $used[ $id ] ?? 0 ) + 1;
				$id         .= $used[ $id ] > 1 ? '-' . $used[ $id ] : '';
			}
			$headings[] = array(
				'level' => (int) $match[1],
				'id'    => $id,
				'text'  => $text,
			);
			return '' !== $own ? $match[0] : '<h' . $match[1] . ' id="' . esc_attr( $id ) . '"' . $match[2] . '>' . $match[3] . '</h' . $match[1] . '>';
		},
		$content
	) ?? $content;
	return $headings;
}

/**
 * Headings and length of the post being read. Kept from the main content when
 * it has been printed already; otherwise the content is rendered for this.
 *
 * @param array|null $set Data to keep.
 * @return array{headings: array, length: int}
 */
function pknife_toc_data( $set = null ) {
	static $data = null;
	if ( null !== $set ) {
		$data = $set;
	}
	if ( null === $data ) {
		$data = array( 'headings' => array(), 'length' => 0 );
		$post = is_singular() ? get_queried_object() : null;
		if ( $post instanceof WP_Post && ! post_password_required( $post ) && preg_match( '/<h[1-6]/i', $post->post_content ) ) {
			$content = apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions
			$data    = array( 'headings' => pknife_toc_headings( $content ), 'length' => mb_strlen( wp_strip_all_tags( $content ) ) );
		}
	}
	return $data;
}

// Before the blocks this plugin adds at the end of the post (50), which are not part of it.
add_filter(
	'the_content',
	function ( $content ) {
		if ( ! pknife_is_main_content( array( 'post', 'page' ) ) ) {
			return $content;
		}
		$headings = pknife_toc_headings( $content );
		pknife_toc_data( array( 'headings' => $headings, 'length' => mb_strlen( wp_strip_all_tags( $content ) ) ) );
		if ( ! str_contains( $content, '<!--pknife-toc-->' ) ) {
			return pknife_get( 'toc', 'auto' ) && is_singular( 'post' ) ? pknife_toc_html( pknife_toc_defaults() ) . $content : $content;
		}
		return preg_replace_callback( '~(?:<p>\s*)?<!--pknife-toc-->(?:\s*</p>)?~', fn() => pknife_toc_html( pknife_toc_defaults() ), $content );
	},
	45
);

// The list is only known once the whole post is rendered, so a mark holds its place.
add_shortcode( 'pocket_toc', fn() => '<!--pknife-toc-->' );

/**
 * Options set in the plugin's page.
 */
function pknife_toc_defaults() {
	return array(
		'title'          => pknife_get( 'toc', 'title' ),
		'depth'          => pknife_get( 'toc', 'depth' ),
		'min_count'      => pknife_get( 'toc', 'count' ),
		'min_characters' => pknife_get( 'toc', 'characters' ),
		'btn_hide'       => false,
		'default_state'  => 'expanded',
	);
}

/**
 * Nested list. Each level takes the deeper headings that follow an item.
 *
 * @param array $items Headings left, by reference.
 * @param int   $level Level of this list.
 */
function pknife_toc_list( &$items, $level ) {
	$html = '<ol>';
	while ( $items && $items[0]['level'] >= $level ) {
		$item  = array_shift( $items );
		$html .= '<li><a href="#' . esc_attr( $item['id'] ) . '">' . esc_html( html_entity_decode( $item['text'], ENT_QUOTES, 'UTF-8' ) ) . '</a>';
		if ( $items && $items[0]['level'] > $level ) {
			$html .= pknife_toc_list( $items, $items[0]['level'] );
			// A level in between, such as an h3 after an h4.
			while ( $items && $items[0]['level'] > $level ) {
				$html .= pknife_toc_list( $items, $items[0]['level'] );
			}
		}
		$html .= '</li>';
	}
	return $html . '</ol>';
}

/**
 * The table, or nothing when the post is too short for it.
 *
 * @param array $params Options.
 */
function pknife_toc_html( $params ) {
	$data = pknife_toc_data();
	if ( ! $data['headings'] || count( $data['headings'] ) < (int) $params['min_count'] || $data['length'] < (int) $params['min_characters'] ) {
		return '';
	}
	$top   = min( array_column( $data['headings'], 'level' ) );
	$items = array_values( array_filter( $data['headings'], fn( $item ) => $item['level'] < $top + max( 1, (int) $params['depth'] ) ) );
	$list  = pknife_toc_list( $items, $top );
	$title = trim( (string) $params['title'] );
	if ( filter_var( $params['btn_hide'], FILTER_VALIDATE_BOOLEAN ) ) {
		return '<details class="pknife-toc"' . ( 'collapsed' === $params['default_state'] ? '' : ' open' ) . '><summary class="pknife-toc-title">' . esc_html( '' !== $title ? $title : __( 'Contents', 'pocket-knife' ) ) . '</summary>' . $list . '</details>';
	}
	return '<nav class="pknife-toc" aria-label="' . esc_attr( '' !== $title ? $title : __( 'Contents', 'pocket-knife' ) ) . '">' . ( '' !== $title ? '<h5 class="pknife-toc-title">' . esc_html( $title ) . '</h5>' : '' ) . $list . '</nav>';
}

/**
 * Table of contents widget.
 */
class Pknife_Toc_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'pknife_toc',
			__( 'Table of contents', 'pocket-knife' ),
			array(
				'classname'   => 'pknife_toc',
				'description' => __( 'A list with the headings of the entry.', 'pocket-knife' ),
			)
		);
	}

	public function widget( $args, $instance ) {
		$html = is_singular() ? pknife_toc_html( array_merge( pknife_toc_defaults(), $instance ) ) : '';
		if ( $html ) {
			echo $args['before_widget'] . $html . $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	public function update( $new_instance, $old_instance ) {
		return array_merge(
			$old_instance,
			array(
				'title'          => sanitize_text_field( $new_instance['title'] ?? '' ),
				'depth'          => min( 6, max( 1, absint( $new_instance['depth'] ?? 2 ) ) ),
				'min_count'      => max( 1, absint( $new_instance['min_count'] ?? 4 ) ),
				'min_characters' => absint( $new_instance['min_characters'] ?? 1000 ),
				'btn_hide'       => ! empty( $new_instance['btn_hide'] ),
				'default_state'  => empty( $new_instance['collapsed'] ) ? 'expanded' : 'collapsed',
			)
		);
	}

	public function form( $instance ) {
		$params = array_merge( pknife_toc_defaults(), $instance );
		pknife_widget_text( $this, 'title', __( 'Title', 'pocket-knife' ), $params['title'] );
		pknife_widget_number( $this, 'depth', __( 'Heading levels', 'pocket-knife' ), $params['depth'], 1, 6 );
		pknife_widget_number( $this, 'min_count', __( 'Minimum number of headings to show it', 'pocket-knife' ), $params['min_count'], 1, 50 );
		pknife_widget_number( $this, 'min_characters', __( 'Minimum number of characters in the entry', 'pocket-knife' ), $params['min_characters'], 0, 100000 );
		pknife_widget_check( $this, 'btn_hide', __( 'It can be collapsed', 'pocket-knife' ), $params['btn_hide'] );
		pknife_widget_check( $this, 'collapsed', __( 'Show it collapsed at first', 'pocket-knife' ), 'collapsed' === $params['default_state'] );
	}
}
add_action( 'widgets_init', fn() => register_widget( 'Pknife_Toc_Widget' ) );
