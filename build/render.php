<?php
/**
 * Server-side render for the Before/After Slider block.
 *
 * Rendering on the server lets WordPress output real responsive images
 * (srcset, sizes, width/height) for both photos, which is what makes the
 * lazy loading and image weight behave properly.
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Inner content (unused).
 * @var WP_Block $block      Block instance.
 *
 * @package playful-sparkle-before-after-slider
 */

defined( 'ABSPATH' ) || exit;
require_once __DIR__ . '/validate.php';

$playfulsparkle_before_after_before_id_raw = $attributes['beforeId'] ?? 0;
$playfulsparkle_before_after_after_id_raw  = $attributes['afterId'] ?? 0;
$playfulsparkle_before_after_before_id     = is_scalar( $playfulsparkle_before_after_before_id_raw ) && is_numeric( $playfulsparkle_before_after_before_id_raw ) && (float) $playfulsparkle_before_after_before_id_raw > 0
	? absint( $playfulsparkle_before_after_before_id_raw )
	: 0;
$playfulsparkle_before_after_after_id      = is_scalar( $playfulsparkle_before_after_after_id_raw ) && is_numeric( $playfulsparkle_before_after_after_id_raw ) && (float) $playfulsparkle_before_after_after_id_raw > 0
	? absint( $playfulsparkle_before_after_after_id_raw )
	: 0;

// Nothing to compare: render nothing on the front end.
if ( ! $playfulsparkle_before_after_before_id || ! $playfulsparkle_before_after_after_id || ! wp_attachment_is_image( $playfulsparkle_before_after_before_id ) || ! wp_attachment_is_image( $playfulsparkle_before_after_after_id ) ) {
	return;
}

// Image size: only accept registered sizes, otherwise fall back to "large".
$playfulsparkle_before_after_size_slug  = isset( $attributes['sizeSlug'] ) && is_string( $attributes['sizeSlug'] ) ? sanitize_key( $attributes['sizeSlug'] ) : 'large';
$playfulsparkle_before_after_valid_size = array_merge( get_intermediate_image_sizes(), array( 'full' ) );
if ( ! in_array( $playfulsparkle_before_after_size_slug, $playfulsparkle_before_after_valid_size, true ) ) {
	$playfulsparkle_before_after_size_slug = 'large';
}

// Numeric settings, clamped to the same ranges as the editor controls.
$playfulsparkle_before_after_position      = playfulsparkle_before_after_slider_clamp_number( $attributes['position'] ?? null, 0, 100, 50 );
$playfulsparkle_before_after_orientation   = isset( $attributes['orientation'] ) && is_string( $attributes['orientation'] ) ? sanitize_key( $attributes['orientation'] ) : 'horizontal';
if ( ! in_array( $playfulsparkle_before_after_orientation, array( 'horizontal', 'vertical', 'diagonal' ), true ) ) {
	$playfulsparkle_before_after_orientation = 'horizontal';
}
$playfulsparkle_before_after_border_radius = playfulsparkle_before_after_slider_clamp_number( $attributes['borderRadius'] ?? null, 0, 100, 0 );
$playfulsparkle_before_after_thumb_size    = playfulsparkle_before_after_slider_clamp_number( $attributes['thumbSize'] ?? null, 24, 96, 44 );
$playfulsparkle_before_after_divider_width = playfulsparkle_before_after_slider_clamp_number( $attributes['dividerWidth'] ?? null, 1, 12, 3 );

// Colours.
$playfulsparkle_before_after_handle_color_raw = $attributes['handleColor'] ?? '';
$playfulsparkle_before_after_icon_color_raw   = $attributes['iconColor'] ?? '';
$playfulsparkle_before_after_handle_color     = is_string( $playfulsparkle_before_after_handle_color_raw ) ? sanitize_hex_color( $playfulsparkle_before_after_handle_color_raw ) : false;
$playfulsparkle_before_after_icon_color       = is_string( $playfulsparkle_before_after_icon_color_raw ) ? sanitize_hex_color( $playfulsparkle_before_after_icon_color_raw ) : false;
$playfulsparkle_before_after_handle_color = $playfulsparkle_before_after_handle_color ? $playfulsparkle_before_after_handle_color : '#ffffff';
$playfulsparkle_before_after_icon_color   = $playfulsparkle_before_after_icon_color ? $playfulsparkle_before_after_icon_color : '#1e1e1e';

if ( 'vertical' === $playfulsparkle_before_after_orientation ) {
	$playfulsparkle_before_after_line_coordinates = array( 0, $playfulsparkle_before_after_position, 100, $playfulsparkle_before_after_position );
} elseif ( 'diagonal' === $playfulsparkle_before_after_orientation ) {
	$playfulsparkle_before_after_edge = 2 * $playfulsparkle_before_after_position;
	$playfulsparkle_before_after_line_coordinates = $playfulsparkle_before_after_position <= 50
		? array( $playfulsparkle_before_after_edge, 0, 0, $playfulsparkle_before_after_edge )
		: array( 100, $playfulsparkle_before_after_edge - 100, $playfulsparkle_before_after_edge - 100, 100 );
} else {
	$playfulsparkle_before_after_line_coordinates = array( $playfulsparkle_before_after_position, 0, $playfulsparkle_before_after_position, 100 );
}

$playfulsparkle_before_after_line_coordinates = array_map(
	static function ( $coordinate ) {
		return rtrim( rtrim( number_format( (float) $coordinate, 4, '.', '' ), '0' ), '.' );
	},
	$playfulsparkle_before_after_line_coordinates
);
$playfulsparkle_before_after_diagonal_clip = '';
if ( 'diagonal' === $playfulsparkle_before_after_orientation ) {
	$playfulsparkle_before_after_edge = 2 * $playfulsparkle_before_after_position;
	$playfulsparkle_before_after_diagonal_clip = $playfulsparkle_before_after_position <= 50
		? sprintf( 'clip-path: polygon(0 0, %1$s%% 0, 0 %1$s%%);', $playfulsparkle_before_after_edge )
		: sprintf(
			'clip-path: polygon(0 0, 100%% 0, 100%% %1$s%%, %1$s%% 100%%, 0 100%%);',
			$playfulsparkle_before_after_edge - 100
		);
}

// One alt text and one caption for the whole comparison.
$playfulsparkle_before_after_alt_raw     = $attributes['alt'] ?? '';
$playfulsparkle_before_after_caption_raw = $attributes['caption'] ?? '';
$playfulsparkle_before_after_alt         = is_string( $playfulsparkle_before_after_alt_raw ) ? trim( wp_strip_all_tags( $playfulsparkle_before_after_alt_raw ) ) : '';
$playfulsparkle_before_after_caption     = is_string( $playfulsparkle_before_after_caption_raw ) ? trim( wp_strip_all_tags( $playfulsparkle_before_after_caption_raw ) ) : '';

// Lazy loading applies to BOTH images. Turn it off for above-the-fold sliders.
$playfulsparkle_before_after_lazy = ! array_key_exists( 'lazyLoad', $attributes ) || rest_sanitize_boolean( $attributes['lazyLoad'] );

$playfulsparkle_before_after_image_attrs = array(
	'loading'   => $playfulsparkle_before_after_lazy ? 'lazy' : 'eager',
	'decoding'  => 'async',
	'draggable' => 'false',
);

// The "after" image sits in the normal flow and defines the height.
$playfulsparkle_before_after_after_img = wp_get_attachment_image(
	$playfulsparkle_before_after_after_id,
	$playfulsparkle_before_after_size_slug,
	false,
	array_merge(
		$playfulsparkle_before_after_image_attrs,
		array(
			'class' => 'ps-ba__img ps-ba__img--after',
			'alt'   => $playfulsparkle_before_after_alt,
		)
	)
);

// The "before" image is covered by the group alt text, so it is decorative.
$playfulsparkle_before_after_before_img = wp_get_attachment_image(
	$playfulsparkle_before_after_before_id,
	$playfulsparkle_before_after_size_slug,
	false,
	array_merge(
		$playfulsparkle_before_after_image_attrs,
		array(
			'class' => 'ps-ba__img ps-ba__img--before',
			'alt'   => '',
			'style' => $playfulsparkle_before_after_diagonal_clip,
		)
	)
);

if ( ! $playfulsparkle_before_after_after_img || ! $playfulsparkle_before_after_before_img ) {
	return;
}

$playfulsparkle_before_after_frame_style = sprintf(
	'--ps-ba-pos:%1$s%%;--ps-ba-radius:%2$dpx;--ps-ba-thumb:%3$dpx;--ps-ba-line:%4$dpx;--ps-ba-color:%5$s;--ps-ba-icon:%6$s;',
	rtrim( rtrim( number_format( $playfulsparkle_before_after_position, 2, '.', '' ), '0' ), '.' ),
	$playfulsparkle_before_after_border_radius,
	$playfulsparkle_before_after_thumb_size,
	$playfulsparkle_before_after_divider_width,
	$playfulsparkle_before_after_handle_color,
	$playfulsparkle_before_after_icon_color
);

$playfulsparkle_before_after_icon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M9 6l-6 6 6 6M15 6l6 6-6 6"/></svg>';
$playfulsparkle_before_after_instructions_id = wp_unique_id( 'ps-ba-instructions-' );

$playfulsparkle_before_after_allowed_svg = array(
	'svg'  => array(
		'viewbox'     => true,
		'aria-hidden' => true,
		'focusable'   => true,
	),
	'path' => array(
		'fill'            => true,
		'stroke'          => true,
		'stroke-width'    => true,
		'stroke-linecap'  => true,
		'stroke-linejoin' => true,
		'd'               => true,
	),
);

printf(
	'<figure %1$s><div class="ps-ba__frame" dir="ltr" data-ps-ba data-orientation="%2$s" data-position="%3$s" data-label="%4$s" data-valuetext="%5$s" style="%6$s">%7$s%8$s<svg class="ps-ba__line" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false"><line x1="%9$s" y1="%10$s" x2="%11$s" y2="%12$s"></line></svg><div class="ps-ba__handle" aria-hidden="true"><span class="ps-ba__thumb">%13$s</span></div><p class="ps-ba__instructions" id="%14$s">%15$s</p></div>%16$s</figure>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
	esc_attr( $playfulsparkle_before_after_orientation ),
	esc_attr( (string) $playfulsparkle_before_after_position ),
	esc_attr__( 'Image comparison slider', 'playful-sparkle-before-after-slider' ),
	/* translators: {before} and {after} are replaced with percentages; keep them unchanged. */
	esc_attr__( 'Showing {before}% before, {after}% after', 'playful-sparkle-before-after-slider' ),
	esc_attr( $playfulsparkle_before_after_frame_style ),
	$playfulsparkle_before_after_after_img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_get_attachment_image().
	$playfulsparkle_before_after_before_img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_get_attachment_image().
	esc_attr( $playfulsparkle_before_after_line_coordinates[0] ),
	esc_attr( $playfulsparkle_before_after_line_coordinates[1] ),
	esc_attr( $playfulsparkle_before_after_line_coordinates[2] ),
	esc_attr( $playfulsparkle_before_after_line_coordinates[3] ),
	wp_kses( $playfulsparkle_before_after_icon, $playfulsparkle_before_after_allowed_svg ),
	esc_attr( $playfulsparkle_before_after_instructions_id ),
	/* translators: Screen-reader instructions for operating the comparison slider with a keyboard. */
	esc_html__( 'Use the arrow keys, Page Up, Page Down, Home, or End to adjust the comparison.', 'playful-sparkle-before-after-slider' ),
	$playfulsparkle_before_after_caption ? '<figcaption class="ps-ba__caption">' . esc_html( $playfulsparkle_before_after_caption ) . '</figcaption>' : ''
);
