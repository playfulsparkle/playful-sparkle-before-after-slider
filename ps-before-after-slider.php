<?php
/**
 * Plugin Name:       Playful Sparkle Before/After Slider
 * Description:       An accessible before/after image comparison block with mouse, touch, pen and keyboard controls.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Playful Sparkle
 * Author URI:        https://playfulsparkle.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ps-before-after-slider
 *
 * @package ps-before-after-slider
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the block from the compiled build directory.
 * block.json inside /build wires up the editor script, the front-end view
 * script, the styles and the server-side render.php.
 */
function playfulsparkle_before_after_register_block() {
	if ( ! file_exists( __DIR__ . '/build/block.json' ) ) {
		return;
	}

	register_block_type( __DIR__ . '/build' );
}
add_action( 'init', 'playfulsparkle_before_after_register_block' );
