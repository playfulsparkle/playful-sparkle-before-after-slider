<?php
/**
 * Unified shortcode image resolution helpers.
 *
 * @package playful-sparkle-before-after-slider
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve an image input to a validated attachment ID.
 *
 * @param mixed $input Shortcode image input.
 * @return int Attachment ID, or zero when unresolved.
 */
function playfulsparkle_before_after_slider_resolve_image( $input ) {
	if ( ! is_string( $input ) && ! is_int( $input ) ) {
		return 0;
	}

	$input = trim( (string) $input );
	if ( '' === $input ) {
		return 0;
	}

	$type = playfulsparkle_before_after_slider_classify_image_input( $input );

	$blog_id = function_exists( 'get_current_blog_id' ) ? (int) get_current_blog_id() : 1;
	$cache_key = $blog_id . '|' . $type . '|' . hash( 'sha256', $input );

	static $resolution_cache = array();

	if ( array_key_exists( $cache_key, $resolution_cache ) ) {
		return $resolution_cache[ $cache_key ];
	}

	$result = 0;

	switch ( $type ) {
		case 'attachment_id':
			$result = playfulsparkle_before_after_slider_resolve_attachment_id( $input );
			break;
		case 'url':
			$result = playfulsparkle_before_after_slider_resolve_media_url( $input );
			break;
		case 'relative_path':
			$result = playfulsparkle_before_after_slider_resolve_relative_path( $input );
			break;
	}

	$resolution_cache[ $cache_key ] = $result;
	return $result;
}

/**
 * Classify an image input without accepting partial numeric IDs.
 *
 * @param string $input Raw input.
 * @return string Input type.
 */
function playfulsparkle_before_after_slider_classify_image_input( $input ) {
	if ( preg_match( '/^[0-9]+$/', $input ) ) {
		return 'attachment_id';
	}

	if ( preg_match( '#^https?://#i', $input ) ) {
		return 'url';
	}

	if ( false !== strpos( $input, '/' ) ) {
		return 'relative_path';
	}

	return 'invalid';
}

/**
 * Resolve a strictly numeric attachment ID.
 *
 * @param string $input Numeric input.
 * @return int Valid attachment ID, or zero.
 */
function playfulsparkle_before_after_slider_resolve_attachment_id( $input ) {
	if ( ! preg_match( '/^[0-9]+$/', $input ) ) {
		return 0;
	}

	$id = (int) $input;
	if ( $id <= 0 ) {
		return 0;
	}

	return playfulsparkle_before_after_slider_validate_attachment_id( $id );
}

/**
 * Validate that an attachment belongs to the current site and is an image.
 *
 * @param int $id Attachment ID.
 * @return int Valid attachment ID, or zero.
 */
function playfulsparkle_before_after_slider_validate_attachment_id( $id ) {
	$id = (int) $id;
	if ( $id <= 0 || ! function_exists( 'get_post' ) ) {
		return 0;
	}

	$post = get_post( $id );
	if ( ! $post || 'attachment' !== get_post_type( $post ) ) {
		return 0;
	}

	if ( 'trash' === get_post_status( $post ) ) {
		return 0;
	}

	if ( function_exists( 'wp_attachment_is_image' ) && ! wp_attachment_is_image( $id ) ) {
		return 0;
	}

	return $id;
}

/**
 * Reject traversal and malformed encoded path segments.
 *
 * @param string $path Path to validate.
 * @return bool True when safe.
 */
function playfulsparkle_before_after_slider_is_safe_relative_path( $path ) {
	if ( '' === $path || "\0" === substr( $path, 0, 1 ) || preg_match( '/[\x00-\x1F\x7F]/', $path ) ) {
		return false;
	}

	if ( preg_match( '/%(?![0-9A-Fa-f]{2})/', $path ) ) {
		return false;
	}

	if ( preg_match( '/%(?:2f|5c|2e)/i', $path ) ) {
		return false;
	}

	$path = rawurldecode( $path );
	if ( false !== strpos( $path, '%' ) ) {
		return false;
	}
	if ( false === strpos( $path, "\0" ) && false === strpos( $path, '\\' ) ) {
		$segments = preg_split( '#/+#', str_replace( '\\', '/', $path ) );
		foreach ( (array) $segments as $segment ) {
			if ( '' === $segment || '.' === $segment || '..' === $segment ) {
				return false;
			}
		}
		return true;
	}

	return false;
}

/**
 * Resolve an exact uploads-relative or root-relative uploads URL path.
 *
 * @param string $input Image path.
 * @return int Valid attachment ID, or zero.
 */
function playfulsparkle_before_after_slider_resolve_relative_path( $input ) {
	$normalized = playfulsparkle_before_after_slider_normalize_upload_path( $input, '' );
	if ( false === $normalized ) {
		return 0;
	}

	if ( '/' === substr( $input, 0, 1 ) ) {
		$uploads = wp_get_upload_dir();
		$path    = wp_parse_url( $uploads['baseurl'] ?? '', PHP_URL_PATH );
		if ( is_string( $path ) ) {
			$normalized = playfulsparkle_before_after_slider_normalize_upload_path( $input, $path );
		}
	}

	return playfulsparkle_before_after_slider_find_attachment_by_meta_value( $normalized );
}

/**
 * Normalize an uploads-relative or root-relative uploads URL path.
 *
 * @param string $input Image path.
 * @param string $base_path Path component of the configured uploads URL.
 * @return string|false Relative attachment path, or false if invalid.
 */
function playfulsparkle_before_after_slider_normalize_upload_path( $input, $base_path ) {
	if ( preg_match( '/^[A-Za-z]:[\\\\\/]/', $input ) || false !== strpos( $input, '\\' ) ) {
		return false;
	}

	$normalized = trim( $input );
	if ( '/' === substr( $normalized, 0, 1 ) ) {
		$normalized = substr( $normalized, 1 );
	}

	if ( false === playfulsparkle_before_after_slider_is_safe_relative_path( $normalized ) ) {
		return false;
	}

	$normalized = rawurldecode( $normalized );
	$base_path  = trim( rawurldecode( $base_path ), '/' );
	if ( '/' === substr( $input, 0, 1 ) && '' !== $base_path && 0 === strpos( $normalized, $base_path . '/' ) ) {
		$normalized = substr( $normalized, strlen( $base_path ) + 1 );
	}

	return $normalized;
}

/**
 * Find an attachment by an exact _wp_attached_file value.
 *
 * @param string $meta_value Relative uploads path.
 * @return int Valid unique attachment ID, or zero.
 */
function playfulsparkle_before_after_slider_find_attachment_by_meta_value( $meta_value ) {
	$attachments = get_posts(
		array(
			'post_type'              => 'attachment',
			'post_status'            => array_values( array_diff( get_post_stati(), array( 'trash', 'auto-draft' ) ) ),
			'post_mime_type'         => 'image',
			'posts_per_page'         => 2,
			'fields'                 => 'ids',
			'meta_query'             => array(
				array(
					'key'     => '_wp_attached_file',
					'value'   => $meta_value,
					'compare' => '=',
				),
			),
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	return playfulsparkle_before_after_slider_unique_valid_attachment( $attachments );
}

/**
 * Return a result only when exactly one candidate is a valid image.
 *
 * @param array $ids Candidate attachment IDs.
 * @return int Valid unique attachment ID, or zero.
 */
function playfulsparkle_before_after_slider_unique_valid_attachment( $ids ) {
	$valid = array();
	foreach ( (array) $ids as $id ) {
		$id = (int) $id;
		if ( $id <= 0 ) {
			continue;
		}
		$valid_id = playfulsparkle_before_after_slider_validate_attachment_id( $id );
		if ( $valid_id && ! in_array( $valid_id, $valid, true ) ) {
			$valid[] = $valid_id;
		}
	}

	return 1 === count( $valid ) ? $valid[0] : 0;
}

/**
 * Normalize an origin host and effective port.
 *
 * @param array $parts Parsed URL parts.
 * @return array|null Host and port pair.
 */
function playfulsparkle_before_after_slider_url_origin( $parts ) {
	if ( empty( $parts['host'] ) ) {
		return null;
	}

	$host = strtolower( trim( $parts['host'], '[]' ) );
	$port = isset( $parts['port'] ) ? (int) $parts['port'] : 0;
	if ( 0 === $port ) {
		$scheme = strtolower( $parts['scheme'] ?? '' );
		$port = 'https' === $scheme ? 443 : 80;
	}

	return array( strtolower( $parts['scheme'] ?? '' ), $host, $port );
}

/**
 * Resolve a configured local uploads URL.
 *
 * @param string $input Candidate URL.
 * @return int Valid attachment ID, or zero.
 */
function playfulsparkle_before_after_slider_resolve_media_url( $input ) {
	if (
		! preg_match( '#^https?://#i', $input ) ||
		false !== strpos( $input, '?' ) ||
		false !== strpos( $input, '#' )
	) {
		return 0;
	}

	$candidate = parse_url( $input );
	if ( false === $candidate || empty( $candidate['scheme'] ) || empty( $candidate['host'] ) || ! isset( $candidate['path'] ) ) {
		return 0;
	}

	$scheme = strtolower( $candidate['scheme'] );
	if ( 'http' !== $scheme && 'https' !== $scheme ) {
		return 0;
	}
	if ( isset( $candidate['user'] ) || isset( $candidate['pass'] ) ) {
		return 0;
	}

	if ( ! function_exists( 'wp_upload_dir' ) ) {
		return 0;
	}

	$uploads = wp_upload_dir();
	if ( empty( $uploads['baseurl'] ) || ! empty( $uploads['error'] ) ) {
		return 0;
	}

	$base = parse_url( $uploads['baseurl'] );
	if ( false === $base || empty( $base['scheme'] ) || empty( $base['host'] ) || ! isset( $base['path'] ) ) {
		return 0;
	}

	$candidate_origin = playfulsparkle_before_after_slider_url_origin( $candidate );
	$base_origin = playfulsparkle_before_after_slider_url_origin( $base );
	if ( null === $candidate_origin || null === $base_origin || $candidate_origin !== $base_origin ) {
		return 0;
	}

	$raw_candidate_path = $candidate['path'];
	$raw_base_path = rtrim( rawurldecode( $base['path'] ), '/' );
	if (
		false === playfulsparkle_before_after_slider_is_safe_relative_path( ltrim( $raw_candidate_path, '/' ) ) ||
		preg_match( '/%(?![0-9A-Fa-f]{2})/', $raw_candidate_path )
	) {
		return 0;
	}

	$candidate_path = rawurldecode( $raw_candidate_path );
	if ( '' === $candidate_path || 0 !== strpos( $candidate_path, $raw_base_path . '/' ) ) {
		return 0;
	}

	$relative = substr( $candidate_path, strlen( $raw_base_path ) + 1 );
	if (
		'' === $relative ||
		false === playfulsparkle_before_after_slider_is_safe_relative_path( $relative )
	) {
		return 0;
	}

	$id = 0;
	if ( function_exists( 'attachment_url_to_postid' ) ) {
		$id = (int) attachment_url_to_postid( $input );
	}

	if ( $id > 0 ) {
		$id = playfulsparkle_before_after_slider_validate_attachment_id( $id );
		if ( $id > 0 ) {
			$meta_value = get_post_meta( $id, '_wp_attached_file', true );
			if ( is_string( $meta_value ) && $meta_value === $relative ) {
				return $id;
			}
		}
	}

	return playfulsparkle_before_after_slider_find_attachment_by_meta_value( $relative );
}
