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
 * @package ps-before-after-slider
 */

defined( 'ABSPATH' ) || exit;
require_once dirname( __DIR__ ) . '/src/validate.php';

$before_id_raw = $attributes['beforeId'] ?? 0;
$after_id_raw  = $attributes['afterId'] ?? 0;
$before_id     = is_scalar( $before_id_raw ) && is_numeric( $before_id_raw ) && (float) $before_id_raw > 0
	? absint( $before_id_raw )
	: 0;
$after_id      = is_scalar( $after_id_raw ) && is_numeric( $after_id_raw ) && (float) $after_id_raw > 0
	? absint( $after_id_raw )
	: 0;

// Nothing to compare: render nothing on the front end.
if ( ! $before_id || ! $after_id || ! wp_attachment_is_image( $before_id ) || ! wp_attachment_is_image( $after_id ) ) {
	return;
}

// Image size: only accept registered sizes, otherwise fall back to "large".
$size_slug  = isset( $attributes['sizeSlug'] ) && is_string( $attributes['sizeSlug'] ) ? sanitize_key( $attributes['sizeSlug'] ) : 'large';
$valid_size = array_merge( get_intermediate_image_sizes(), array( 'full' ) );
if ( ! in_array( $size_slug, $valid_size, true ) ) {
	$size_slug = 'large';
}

// Numeric settings, clamped to the same ranges as the editor controls.
$position      = ps_before_after_slider_clamp_number( $attributes['position'] ?? null, 0, 100, 50 );
$orientation   = isset( $attributes['orientation'] ) && is_string( $attributes['orientation'] ) ? sanitize_key( $attributes['orientation'] ) : 'horizontal';
if ( ! in_array( $orientation, array( 'horizontal', 'vertical', 'diagonal' ), true ) ) {
	$orientation = 'horizontal';
}
$border_radius = ps_before_after_slider_clamp_number( $attributes['borderRadius'] ?? null, 0, 100, 0 );
$thumb_size    = ps_before_after_slider_clamp_number( $attributes['thumbSize'] ?? null, 24, 96, 44 );
$divider_width = ps_before_after_slider_clamp_number( $attributes['dividerWidth'] ?? null, 1, 12, 3 );

// Colours.
$handle_color_raw = $attributes['handleColor'] ?? '';
$icon_color_raw   = $attributes['iconColor'] ?? '';
$handle_color     = is_string( $handle_color_raw ) ? sanitize_hex_color( $handle_color_raw ) : false;
$icon_color       = is_string( $icon_color_raw ) ? sanitize_hex_color( $icon_color_raw ) : false;
$handle_color = $handle_color ? $handle_color : '#ffffff';
$icon_color   = $icon_color ? $icon_color : '#1e1e1e';

if ( 'vertical' === $orientation ) {
	$line_coordinates = array( 0, $position, 100, $position );
} elseif ( 'diagonal' === $orientation ) {
	$edge = 2 * $position;
	$line_coordinates = $position <= 50
		? array( $edge, 0, 0, $edge )
		: array( 100, $edge - 100, $edge - 100, 100 );
} else {
	$line_coordinates = array( $position, 0, $position, 100 );
}

$line_coordinates = array_map(
	static function ( $coordinate ) {
		return rtrim( rtrim( number_format( (float) $coordinate, 4, '.', '' ), '0' ), '.' );
	},
	$line_coordinates
);
$diagonal_clip = '';
if ( 'diagonal' === $orientation ) {
	$edge = 2 * $position;
	$diagonal_clip = $position <= 50
		? sprintf( 'clip-path: polygon(0 0, %1$s%% 0, 0 %1$s%%);', $edge )
		: sprintf(
			'clip-path: polygon(0 0, 100%% 0, 100%% %1$s%%, %1$s%% 100%%, 0 100%%);',
			$edge - 100
		);
}

// One alt text and one caption for the whole comparison.
$alt_raw     = $attributes['alt'] ?? '';
$caption_raw = $attributes['caption'] ?? '';
$alt         = is_string( $alt_raw ) ? trim( wp_strip_all_tags( $alt_raw ) ) : '';
$caption     = is_string( $caption_raw ) ? trim( wp_strip_all_tags( $caption_raw ) ) : '';

// Lazy loading applies to BOTH images. Turn it off for above-the-fold sliders.
$lazy = ! array_key_exists( 'lazyLoad', $attributes ) || rest_sanitize_boolean( $attributes['lazyLoad'] );

$image_attrs = array(
	'loading'   => $lazy ? 'lazy' : 'eager',
	'decoding'  => 'async',
	'draggable' => 'false',
);

// The "after" image sits in the normal flow and defines the height.
$after_img = wp_get_attachment_image(
	$after_id,
	$size_slug,
	false,
	array_merge(
		$image_attrs,
		array(
			'class' => 'ps-ba__img ps-ba__img--after',
			'alt'   => $alt,
		)
	)
);

// The "before" image is covered by the group alt text, so it is decorative.
$before_img = wp_get_attachment_image(
	$before_id,
	$size_slug,
	false,
	array_merge(
		$image_attrs,
		array(
			'class' => 'ps-ba__img ps-ba__img--before',
			'alt'   => '',
			'style' => $diagonal_clip,
		)
	)
);

if ( ! $after_img || ! $before_img ) {
	return;
}

$frame_style = sprintf(
	'--ps-ba-pos:%1$s%%;--ps-ba-radius:%2$dpx;--ps-ba-thumb:%3$dpx;--ps-ba-line:%4$dpx;--ps-ba-color:%5$s;--ps-ba-icon:%6$s;',
	rtrim( rtrim( number_format( $position, 2, '.', '' ), '0' ), '.' ),
	$border_radius,
	$thumb_size,
	$divider_width,
	$handle_color,
	$icon_color
);

$icon = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M9 6l-6 6 6 6M15 6l6 6-6 6"/></svg>';

$allowed_svg = array(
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
	'<figure %1$s><div class="ps-ba__frame" dir="ltr" data-ps-ba data-orientation="%2$s" data-position="%3$s" data-label="%4$s" data-valuetext="%5$s" style="%6$s">%7$s%8$s<svg class="ps-ba__line" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true" focusable="false"><line x1="%9$s" y1="%10$s" x2="%11$s" y2="%12$s"></line></svg><div class="ps-ba__handle" aria-hidden="true"><span class="ps-ba__thumb">%13$s</span></div></div>%14$s</figure>',
	get_block_wrapper_attributes(), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core.
	esc_attr( $orientation ),
	esc_attr( (string) $position ),
	esc_attr__( 'Image comparison slider', 'ps-before-after-slider' ),
	/* translators: {before} and {after} are replaced with percentages; keep them unchanged. */
	esc_attr__( 'Showing {before}% before, {after}% after', 'ps-before-after-slider' ),
	esc_attr( $frame_style ),
	$after_img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_get_attachment_image().
	$before_img, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by wp_get_attachment_image().
	esc_attr( $line_coordinates[0] ),
	esc_attr( $line_coordinates[1] ),
	esc_attr( $line_coordinates[2] ),
	esc_attr( $line_coordinates[3] ),
	wp_kses( $icon, $allowed_svg ),
	$caption ? '<figcaption class="ps-ba__caption">' . esc_html( $caption ) . '</figcaption>' : ''
);
