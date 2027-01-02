<?php
/**
 * Validation helpers for block attributes.
 *
 * @package playful-sparkle-before-after-slider
 */

defined( 'ABSPATH' ) || exit;

/**
 * Clamp a numeric block setting.
 *
 * Invalid values, including NaN and infinite numbers, use the supplied
 * fallback. Valid numeric strings are accepted and converted to floats.
 *
 * @param mixed $value Raw value.
 * @param int|float $minimum Minimum accepted value.
 * @param int|float $maximum Maximum accepted value.
 * @param int|float $fallback Default for invalid input.
 * @return float Clamped value or the float fallback.
 */
function playfulsparkle_before_after_slider_clamp_number( $value, $minimum, $maximum, $fallback ) {
	if ( ! is_int( $value ) && ! is_float( $value ) && ! ( is_string( $value ) && '' !== trim( $value ) ) ) {
		return (float) $fallback;
	}

	if ( ! is_numeric( $value ) ) {
		return (float) $fallback;
	}

	$number = (float) $value;
	if ( ! is_finite( $number ) ) {
		return (float) $fallback;
	}

	return max( (float) $minimum, min( (float) $maximum, $number ) );
}

/**
 * Return a positive attachment ID from a scalar numeric value.
 *
 * @param mixed $value Raw attachment ID.
 * @return int Positive attachment ID, or zero.
 */
function playfulsparkle_before_after_slider_positive_id( $value ) {
	return is_scalar( $value ) && is_numeric( $value ) && (float) $value > 0
		? (int) $value
		: 0;
}

/**
 * Return a sanitized allow-listed choice or a supplied fallback.
 *
 * @param mixed    $value   Raw choice.
 * @param string[] $allowed Allowed choices.
 * @param string   $fallback Fallback choice.
 * @return string Sanitized choice.
 */
function playfulsparkle_before_after_slider_sanitize_choice( $value, $allowed, $fallback ) {
	if ( ! is_string( $value ) ) {
		return $fallback;
	}

	$choice = function_exists( 'sanitize_key' )
		? sanitize_key( $value )
		: strtolower( preg_replace( '/[^a-z0-9_-]/', '', $value ) );
	return in_array( $choice, $allowed, true ) ? $choice : $fallback;
}

/**
 * Parse a shortcode-style boolean while retaining an omitted-value default.
 *
 * @param mixed $value   Raw value.
 * @param bool  $fallback Default for null or omitted values.
 * @return bool Parsed boolean value.
 */
function playfulsparkle_before_after_slider_parse_boolean( $value, $fallback ) {
	if ( null === $value ) {
		return $fallback;
	}
	if ( is_bool( $value ) ) {
		return $value;
	}

	return in_array(
		strtolower( trim( (string) $value ) ),
		array( '1', 'true', 'yes', 'on' ),
		true
	);
}

/**
 * Convert a supported aspect-ratio attribute into a CSS aspect-ratio value.
 *
 * @param mixed $value Raw aspect-ratio setting.
 * @return string CSS value using slash-separated dimensions, or an empty string.
 */
function playfulsparkle_before_after_slider_aspect_ratio_css( $value ) {
	$allowed = array( '1:1', '4:3', '3:4', '2:3', '16:9', '9:16' );
	if ( ! is_string( $value ) ) {
		return '';
	}

	$key = str_replace( ':', '-', $value );
	$key = function_exists( 'sanitize_key' )
		? sanitize_key( $key )
		: strtolower( preg_replace( '/[^a-z0-9_-]/', '-', $key ) );
	$allowed_keys = array();
	foreach ( $allowed as $ratio ) {
		$allowed_keys[] = str_replace( ':', '-', $ratio );
	}

	return in_array( $key, $allowed_keys, true )
		? str_replace( '-', ' / ', $key )
		: '';
}

/**
 * Format a percentage or pixel setting for stable CSS output.
 *
 * @param int|float $value Raw value.
 * @param int       $decimals Decimal precision.
 * @return string Compact decimal value.
 */
function playfulsparkle_before_after_slider_format_number( $value, $decimals = 2 ) {
	return rtrim(
		rtrim( number_format( (float) $value, $decimals, '.', '' ), '0' ),
		'.'
	);
}
