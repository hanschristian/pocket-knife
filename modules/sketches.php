<?php
/**
 * Small drawings of the designs of [pocket_posts] and [pocket_slider], for the
 * buttons that choose them.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Drawing of a design, 120 x 72.
 *
 * @param string $name Design, as "slider-NAME" or "entries-NAME".
 */
function pknife_sketch( $name ) {
	$box    = fn( $class, $x, $y, $w, $h, $r = 1 ) => "<rect class=\"$class\" x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"$r\"/>";
	$image  = function ( $x, $y, $w, $h, $class = 'image' ) use ( $box ) {
		// A landscape: a sun and two mountains.
		$points = array( $x, $y + $h, $x + .3 * $w, $y + .5 * $h, $x + .5 * $w, $y + .75 * $h, $x + .7 * $w, $y + .4 * $h, $x + $w, $y + .85 * $h, $x + $w, $y + $h );
		return $box( $class, $x, $y, $w, $h ) . '<polygon class="land" points="' . implode( ' ', array_map( fn( $n ) => round( $n, 1 ), $points ) ) . '"/><circle class="sun" cx="' . round( $x + .25 * $w, 1 ) . '" cy="' . round( $y + .25 * $h, 1 ) . '" r="' . round( min( $w, $h ) / 10, 1 ) . '"/>';
	};
	$title  = fn( $x, $y, $w ) => $box( 'title', $x, $y, $w, 4 );
	$line   = fn( $x, $y, $w ) => $box( 'line', $x, $y, $w, 2.5 );
	$dots   = fn( $y ) => implode( '', array_map( fn( $n ) => '<circle class="' . ( $n ? 'line' : 'title' ) . '" cx="' . ( 48 + 8 * $n ) . "\" cy=\"$y\" r=\"2.2\"/>", range( 0, 3 ) ) );
	$arrows = '<circle class="title" cx="13" cy="31" r="6"/><circle class="title" cx="107" cy="31" r="6"/><path class="sign" d="M14.5 28l-3 3 3 3M105.5 28l3 3-3 3"/>';
	$rows   = fn( $count, $height, $row ) => implode( '', array_map( fn( $n ) => $row( 5 + $n * $height, $n ), range( 0, $count - 1 ) ) );

	switch ( $name ) {
		case 'slider-strip':
			$html = $image( 4, 6, 88, 50 ) . $image( 96, 6, 24, 50 ) . $box( 'line', 4, 63, 112, 3 ) . $box( 'title', 4, 63, 40, 3 );
			break;
		case 'slider-arrows':
			$html = $image( 4, 4, 112, 54 ) . $arrows . $dots( 65 );
			break;
		case 'slider-fade':
			$html = $image( 4, 4, 100, 48, 'image faded' ) . $image( 16, 10, 100, 48 ) . $dots( 65 );
			break;
		case 'slider-thumbs':
			$html = $image( 4, 3, 112, 46 ) . $image( 4, 52, 25, 17, 'image chosen' ) . $image( 33, 52, 25, 17 ) . $image( 62, 52, 25, 17 ) . $image( 91, 52, 25, 17 );
			break;
		case 'slider-cards':
			$html = '';
			foreach ( array( 4, 42, 80 ) as $x ) {
				$html .= $image( $x, 8, 34, 36 ) . $title( $x, 48, 26 );
			}
			$html .= $box( 'line', 4, 63, 112, 3 ) . $box( 'title', 4, 63, 50, 3 );
			break;
		case 'slider-compare':
			$html = $image( 4, 4, 56, 54 ) . $image( 60, 4, 56, 54, 'image faded' ) . $box( 'title', 59, 2, 2, 58 ) . $box( 'line', 4, 64, 112, 2.5 ) . '<circle class="title" cx="60" cy="65.2" r="4"/>';
			break;
		case 'entries-teaser':
			$html = $rows( 4, 16, fn( $y ) => $image( 6, $y, 14, 13 ) . $title( 25, $y + 4.5, 76 ) );
			break;
		case 'entries-default':
			$html = $rows( 2, 33, fn( $y ) => $image( 6, $y, 40, 28 ) . $title( 51, $y + 2, 58 ) . $line( 51, $y + 11, 62 ) . $line( 51, $y + 17, 62 ) . $line( 51, $y + 23, 40 ) );
			break;
		case 'entries-single':
			$html = $image( 6, 4, 108, 36 ) . $title( 6, 45, 76 ) . $line( 6, 54, 108 ) . $line( 6, 60, 100 ) . $line( 6, 66, 34 );
			break;
		case 'entries-cards':
			$html = '';
			foreach ( array( 5, 43, 81 ) as $x ) {
				$html .= $box( 'card', $x, 8, 34, 56, 2 ) . $image( $x, 8, 34, 28 ) . $title( $x + 4, 42, 26 ) . $title( $x + 4, 49, 18 ) . $line( $x + 4, 57, 14 );
			}
			break;
		case 'entries-tiles':
			$html = '';
			foreach ( array( 4, 62 ) as $x ) {
				foreach ( array( 3, 38 ) as $y ) {
					$html .= $image( $x, $y, 54, 31 ) . $box( 'title', $x, $y + 21, 54, 10 ) . $box( 'over', $x + 4, $y + 24, 36, 4 );
				}
			}
			break;
		case 'entries-magazine':
			$html = $image( 6, 3, 108, 28 ) . $title( 6, 35, 80 );
			foreach ( array( 6, 62 ) as $x ) {
				$html .= $image( $x, 47, 20, 20 ) . $title( $x + 24, 50, 27 ) . $line( $x + 24, 59, 16 );
			}
			break;
		case 'entries-links':
			$html = $rows( 5, 13, fn( $y, $n ) => '<circle class="title" cx="9" cy="' . ( $y + 4 ) . '" r="2"/>' . $title( 16, $y + 2, array( 88, 70, 92, 62, 80 )[ $n ] ) );
			break;
		case 'entries-list':
			$html = $rows( 4, 16, fn( $y, $n ) => $title( 6, $y + 1, array( 90, 72, 98, 80 )[ $n ] ) . $line( 6, $y + 8, 26 ) . $box( 'rule', 6, $y + 13, 108, .8, 0 ) );
			break;
		case 'entries-numbered':
			$html = $rows( 4, 16, fn( $y, $n ) => '<circle class="title" cx="13" cy="' . ( $y + 6.5 ) . '" r="6.5"/><text x="13" y="' . ( $y + 9.5 ) . '">' . ( $n + 1 ) . '</text>' . $title( 25, $y + 4.5, array( 80, 64, 86, 70 )[ $n ] ) );
			break;
		case 'entries-timeline':
			$html = $box( 'title', 9, 4, 1.5, 64 ) . $rows( 3, 22, fn( $y ) => '<circle class="title" cx="9.8" cy="' . ( $y + 3 ) . '" r="3.5"/>' . $line( 20, $y + 1, 22 ) . $title( 20, $y + 6, 74 ) . $line( 20, $y + 13, 92 ) );
			break;
		default:
			// A design of the theme: how it looks is not known.
			$html = $box( 'card', 5, 5, 110, 62, 3 ) . $box( 'title', 5, 5, 110, 10, 3 ) . $image( 11, 21, 40, 40 ) . $title( 57, 24, 50 ) . $line( 57, 34, 50 ) . $line( 57, 41, 50 ) . $line( 57, 48, 30 );
	}
	return '<svg class="pknife-sketch" viewBox="0 0 120 72" aria-hidden="true" focusable="false">' . $html . '</svg>';
}
