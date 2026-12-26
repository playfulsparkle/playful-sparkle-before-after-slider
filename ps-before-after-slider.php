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
 * Domain Path:       /languages
 *
 * @package ps-before-after-slider
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the plugin language directory on WordPress versions before 6.8.
 *
 * WordPress 6.8 and later use the Text Domain and Domain Path plugin headers
 * for just-in-time translation loading. This fallback keeps bundled PHP
 * translations available on WordPress 6.6 and 6.7 as well.
 */
function playfulsparkle_before_after_load_textdomain() {
	if ( version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) ) {
		return;
	}

	load_plugin_textdomain(
		'ps-before-after-slider',
		false,
		dirname( plugin_basename( __FILE__ ) ) . '/languages'
	);
}
add_action( 'init', 'playfulsparkle_before_after_load_textdomain', 0 );

/**
 * Register the block from the compiled build directory.
 * block.json wires up the editor script, front-end view script, styles,
 * server-side render.php, and automatic editor-script translation support.
 */
function playfulsparkle_before_after_register_block() {
	if ( ! file_exists( __DIR__ . '/build/block.json' ) ) {
		return;
	}

	$block_type = register_block_type( __DIR__ . '/build' );

	if (
		! ( $block_type instanceof WP_Block_Type ) ||
		empty( $block_type->editor_script_handles )
	) {
		return;
	}

	/*
	 * WordPress.org language packs are resolved automatically by WordPress.
	 * For a standalone package, use a matching JSON file bundled in /languages
	 * when one exists. Avoid setting a custom path when it does not, so the
	 * normal WordPress.org language-pack lookup remains available.
	 */
	$locale                 = preg_replace( '/[^A-Za-z0-9_-]/', '', determine_locale() );
	$local_translation_path = __DIR__ . '/languages';
	$local_translation_files = glob(
		$local_translation_path . '/ps-before-after-slider-' . $locale . '-*.json'
	);

	if ( empty( $local_translation_files ) ) {
		return;
	}

	foreach ( $block_type->editor_script_handles as $script_handle ) {
		wp_set_script_translations( $script_handle, 'ps-before-after-slider', $local_translation_path );
	}
}
add_action( 'init', 'playfulsparkle_before_after_register_block', 10 );
