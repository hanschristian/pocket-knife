<?php
/**
 * Fields shared by the forms of this plugin's widgets.
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput -- IDs and names come from WP_Widget and are escaped below.

function pknife_widget_text( $widget, $field, $label, $value ) {
	printf( '<p><label for="%1$s">%2$s</label><input class="widefat" type="text" id="%1$s" name="%3$s" value="%4$s"></p>', esc_attr( $widget->get_field_id( $field ) ), esc_html( $label ), esc_attr( $widget->get_field_name( $field ) ), esc_attr( $value ) );
}

function pknife_widget_number( $widget, $field, $label, $value, $min, $max ) {
	printf( '<p><label for="%1$s">%2$s</label> <input class="small-text" type="number" id="%1$s" name="%3$s" value="%4$d" min="%5$d" max="%6$d"></p>', esc_attr( $widget->get_field_id( $field ) ), esc_html( $label ), esc_attr( $widget->get_field_name( $field ) ), (int) $value, (int) $min, (int) $max );
}

function pknife_widget_check( $widget, $field, $label, $value ) {
	printf( '<p><label><input type="checkbox" name="%s" value="1"%s> %s</label></p>', esc_attr( $widget->get_field_name( $field ) ), checked( (bool) $value, true, false ), esc_html( $label ) );
}

function pknife_widget_select( $widget, $field, $label, $value, $options ) {
	$html = '';
	foreach ( $options as $option => $text ) {
		$html .= '<option value="' . esc_attr( $option ) . '"' . selected( (string) $value, (string) $option, false ) . '>' . esc_html( $text ) . '</option>';
	}
	printf( '<p><label for="%1$s">%2$s</label><select class="widefat" id="%1$s" name="%3$s">%4$s</select></p>', esc_attr( $widget->get_field_id( $field ) ), esc_html( $label ), esc_attr( $widget->get_field_name( $field ) ), $html );
}
