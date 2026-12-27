<?php
/**
 * Plugin Name:       Playful Sparkle Before/After Slider
 * Description:       An accessible before/after image comparison block with mouse, touch, pen and keyboard controls.
 * Version:           1.0.1
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Playful Sparkle
 * Author URI:        https://playfulsparkle.com/
 * Plugin URI:        https://github.com/playfulsparkle/playful-sparkle-before-after-slider
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       playful-sparkle-before-after-slider
 * Domain Path:       /languages
 *
 * @package playful-sparkle-before-after-slider
 */

defined( 'ABSPATH' ) || exit;

/**
 * Load bundled PHP translations as a fallback on WordPress 6.6 and 6.7.
 *
 * WordPress.org language packs take precedence. WordPress 6.8 and later use
 * the Text Domain and Domain Path headers for just-in-time loading, so this
 * fallback is only needed on older supported versions when a standalone
 * package includes a local MO file and no site language pack is installed.
 *
 * @return void
 */
function playfulsparkle_before_after_load_local_textdomain() {
	if ( version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) || is_textdomain_loaded( 'playful-sparkle-before-after-slider' ) ) {
		return;
	}

	$playfulsparkle_before_after_locale = preg_replace( '/[^A-Za-z0-9_-]/', '', determine_locale() );
	$playfulsparkle_before_after_filename = 'playful-sparkle-before-after-slider-' . $playfulsparkle_before_after_locale . '.mo';
	$playfulsparkle_before_after_wp_language_file = trailingslashit( WP_LANG_DIR ) . 'plugins/' . $playfulsparkle_before_after_filename;

	if ( is_readable( $playfulsparkle_before_after_wp_language_file ) ) {
		return;
	}

	$playfulsparkle_before_after_local_language_file = plugin_dir_path( __FILE__ ) . 'languages/' . $playfulsparkle_before_after_filename;

	if ( is_readable( $playfulsparkle_before_after_local_language_file ) ) {
		load_textdomain( 'playful-sparkle-before-after-slider', $playfulsparkle_before_after_local_language_file );
	}
}
add_action( 'init', 'playfulsparkle_before_after_load_local_textdomain', 0 );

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
		$local_translation_path . '/playful-sparkle-before-after-slider-' . $locale . '-*.json'
	);

	if ( empty( $local_translation_files ) ) {
		return;
	}

	foreach ( $block_type->editor_script_handles as $script_handle ) {
		wp_set_script_translations( $script_handle, 'playful-sparkle-before-after-slider', $local_translation_path );
	}
}
add_action( 'init', 'playfulsparkle_before_after_register_block', 10 );
