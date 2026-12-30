<?php
/**
 * Plugin Name:       Playful Sparkle Before/After Slider
 * Description:       An accessible before/after image comparison block with mouse, touch, pen and keyboard controls.
 * Version:           1.0.5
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

require_once __DIR__ . '/src/image-resolver.php';

/**
 * Register the block from the compiled build directory.
 * block.json wires up the editor script, front-end view script, styles,
 * server-side render.php, and automatic editor-script translation support.
 *
 * Hooked to the {@see 'init'} action. If the build metadata or the
 * WP_Block_Type registration is unavailable, registration is skipped.
 *
 * @since 1.0.0
 *
 * @return void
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

/**
 * Render the Before/After Slider through a shortcode.
 *
 * This provides a page-builder-independent integration path for Elementor,
 * Divi, WPBakery, Bricks, Beaver Builder, and other editors that accept
 * WordPress shortcodes.
 *
 * Hooked to the `playful-sparkle-before-after-slider` shortcode.
 * Input values are sanitized and converted into block attributes before
 * WordPress renders the dynamic block through `render_block()`.
 *
 * @since 1.0.0
 *
 * @param array<string, mixed> $attributes Shortcode attributes.
 * @return string Rendered slider markup.
 */
function playfulsparkle_before_after_slider_shortcode( $attributes ) {
	$attributes = is_array( $attributes ) ? $attributes : array();

	$before_id = array_key_exists( 'before_image', $attributes )
		? playfulsparkle_before_after_slider_resolve_image( $attributes['before_image'] )
		: 0;
	$after_id = array_key_exists( 'after_image', $attributes )
		? playfulsparkle_before_after_slider_resolve_image( $attributes['after_image'] )
		: 0;

	/**
	 * Parse shortcode boolean values while retaining a caller-supplied default.
	 *
	 * @param mixed $value   Raw shortcode value, or null when omitted.
	 * @param bool  $default Value returned for omitted or non-string booleans.
	 * @return bool Parsed boolean value.
	 */
	$boolean_attribute = static function ( $value, $default ) {
		if ( null === $value ) {
			return $default;
		}
		if ( is_bool( $value ) ) {
			return $value;
		}

		return in_array( strtolower( trim( (string) $value ) ), array( '1', 'true', 'yes', 'on' ), true );
	};

	$block_attributes = array(
		'beforeId'     => $before_id,
		'afterId'      => $after_id,
		'alt'          => sanitize_text_field( $attributes['alt'] ?? '' ),
		'caption'      => sanitize_text_field( $attributes['caption'] ?? '' ),
		'sizeSlug'     => sanitize_key( $attributes['size_slug'] ?? 'large' ),
		'lazyLoad'     => $boolean_attribute( $attributes['lazy_load'] ?? null, true ),
		'introAnimation' => $boolean_attribute( $attributes['intro_animation'] ?? null, false ),
		'orientation'  => sanitize_key( $attributes['orientation'] ?? 'horizontal' ),
		'position'     => is_numeric( $attributes['position'] ?? null ) ? (float) $attributes['position'] : 50,
		'borderRadius' => is_numeric( $attributes['border_radius'] ?? null ) ? (float) $attributes['border_radius'] : 0,
		'thumbSize'    => is_numeric( $attributes['thumb_size'] ?? null ) ? (float) $attributes['thumb_size'] : 44,
		'dividerWidth' => is_numeric( $attributes['divider_width'] ?? null ) ? (float) $attributes['divider_width'] : 3,
		'handleColor'  => sanitize_hex_color( $attributes['handle_color'] ?? '' ) ?: '#ffffff',
		'iconColor'    => sanitize_hex_color( $attributes['icon_color'] ?? '' ) ?: '#1e1e1e',
		'beforeSizeSlug'       => sanitize_key( $attributes['before_size_slug'] ?? '' ),
		'afterSizeSlug'        => sanitize_key( $attributes['after_size_slug'] ?? '' ),
		'aspectRatio'          => sanitize_text_field( $attributes['aspect_ratio'] ?? '' ),
		'beforeScale'          => sanitize_key( $attributes['before_scale'] ?? 'cover' ),
		'afterScale'           => sanitize_key( $attributes['after_scale'] ?? 'cover' ),
		'beforeFocalLeft'      => is_numeric( $attributes['before_focal_left'] ?? null ) ? (float) $attributes['before_focal_left'] : 50,
		'beforeFocalTop'       => is_numeric( $attributes['before_focal_top'] ?? null ) ? (float) $attributes['before_focal_top'] : 50,
		'afterFocalLeft'       => is_numeric( $attributes['after_focal_left'] ?? null ) ? (float) $attributes['after_focal_left'] : 50,
		'afterFocalTop'        => is_numeric( $attributes['after_focal_top'] ?? null ) ? (float) $attributes['after_focal_top'] : 50,
		'labelsEnabled'       => $boolean_attribute( $attributes['labels_enabled'] ?? null, false ),
		'beforeLabel'         => sanitize_text_field( $attributes['before_label'] ?? '' ),
		'afterLabel'          => sanitize_text_field( $attributes['after_label'] ?? '' ),
		'beforeLabelPosition' => sanitize_key( $attributes['before_label_position'] ?? 'top' ),
		'afterLabelPosition'  => sanitize_key( $attributes['after_label_position'] ?? 'top' ),
		'labelTextColor'      => sanitize_hex_color( $attributes['label_text_color'] ?? '' ) ?: '#ffffff',
		'labelBackgroundColor' => sanitize_hex_color( $attributes['label_background_color'] ?? '' ) ?: '#000000',
	);

	return render_block(
		array(
			'blockName'     => 'playfulsparkle/before-after-slider',
			'attrs'         => $block_attributes,
			'innerBlocks'   => array(),
			'innerHTML'     => '',
			'innerContent'  => array(),
		)
	);
}
add_shortcode( 'playful-sparkle-before-after-slider', 'playfulsparkle_before_after_slider_shortcode' );
