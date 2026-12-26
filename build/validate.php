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
 * @param mixed $value Raw value.
 * @param float $minimum Minimum accepted value.
 * @param float $maximum Maximum accepted value.
 * @param float $fallback Default for invalid input.
 * @return float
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
