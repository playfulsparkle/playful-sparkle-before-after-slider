<?php

use PHPUnit\Framework\TestCase;

/**
 * PHPUnit coverage for block numeric validation and clamping.
 *
 * @package playful-sparkle-before-after-slider
 */
final class ClampNumberTest extends TestCase {
	/**
	 * Verify values are clamped to the configured supported range.
	 *
	 * @return void
	 */
	public function test_clamps_numeric_values_to_supported_range(): void {
		$this->assertSame( 0.0, playfulsparkle_before_after_slider_clamp_number( -20, 0, 100, 50 ) );
		$this->assertSame( 100.0, playfulsparkle_before_after_slider_clamp_number( 120, 0, 100, 50 ) );
		$this->assertSame( 35.0, playfulsparkle_before_after_slider_clamp_number( 35, 0, 100, 50 ) );
	}

	/**
	 * Verify invalid and non-finite values use the supplied fallback.
	 *
	 * @return void
	 */
	public function test_returns_fallback_for_invalid_values(): void {
		$this->assertSame( 50.0, playfulsparkle_before_after_slider_clamp_number( null, 0, 100, 50 ) );
		$this->assertSame( 50.0, playfulsparkle_before_after_slider_clamp_number( 'invalid', 0, 100, 50 ) );
		$this->assertSame( 50.0, playfulsparkle_before_after_slider_clamp_number( NAN, 0, 100, 50 ) );
	}

	/**
	 * Verify custom ranges and defaults are applied consistently.
	 *
	 * @return void
	 */
	public function test_supports_custom_minimum_and_maximum(): void {
		$this->assertSame( 24.0, playfulsparkle_before_after_slider_clamp_number( 1, 24, 96, 44 ) );
		$this->assertSame( 96.0, playfulsparkle_before_after_slider_clamp_number( 120, 24, 96, 44 ) );
	}

	/**
	 * Verify positive IDs and allow-listed choices use explicit fallbacks.
	 *
	 * @return void
	 */
	public function test_normalizes_reusable_block_choices(): void {
		$this->assertSame( 101, playfulsparkle_before_after_slider_positive_id( '101' ) );
		$this->assertSame( 0, playfulsparkle_before_after_slider_positive_id( '-1' ) );
		$this->assertSame( 'vertical', playfulsparkle_before_after_slider_sanitize_choice( 'vertical', array( 'horizontal', 'vertical' ), 'horizontal' ) );
		$this->assertSame( 'horizontal', playfulsparkle_before_after_slider_sanitize_choice( 'diagonal', array( 'horizontal', 'vertical' ), 'horizontal' ) );
		$this->assertTrue( playfulsparkle_before_after_slider_parse_boolean( 'yes', false ) );
		$this->assertFalse( playfulsparkle_before_after_slider_parse_boolean( 'off', true ) );
		$this->assertTrue( playfulsparkle_before_after_slider_parse_boolean( null, true ) );
	}

	/**
	 * Verify aspect-ratio and CSS-number formatting remain compact and allow-listed.
	 *
	 * @return void
	 */
	public function test_formats_aspect_ratio_and_css_numbers(): void {
		$this->assertSame( '16 / 9', playfulsparkle_before_after_slider_aspect_ratio_css( '16:9' ) );
		$this->assertSame( '', playfulsparkle_before_after_slider_aspect_ratio_css( '21:9' ) );
		$this->assertSame( '50', playfulsparkle_before_after_slider_format_number( 50 ) );
		$this->assertSame( '33.25', playfulsparkle_before_after_slider_format_number( 33.2500 ) );
	}
}
