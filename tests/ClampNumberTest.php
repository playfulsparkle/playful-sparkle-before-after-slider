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
}
