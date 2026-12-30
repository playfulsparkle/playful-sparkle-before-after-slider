<?php
/**
 * Shortcode image attachment resolution.
 *
 * @package playful-sparkle-before-after-slider
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolve a shortcode image input to a validated attachment ID.
 *
 * Accepts a numeric attachment ID or an exact root-relative/absolute URL
 * beneath the current site's uploads directory. Successful resolutions are
 * cached in request memory, separately for each WordPress site and input.
 *
 * @param mixed $input Attachment ID, root-relative uploads path, or uploads URL.
 * @return int Attachment ID, or zero when unresolved.
 * @see playfulsparkle_before_after_slider_validate_attachment_id()
 * @see playfulsparkle_before_after_slider_resolve_upload_reference()
 */
function playfulsparkle_before_after_slider_resolve_image( $input ) {
	if ( ! is_string( $input ) && ! is_int( $input ) ) {
		return 0;
	}

	$input = (string) $input;
	if ( '' === $input || preg_match( '/[\x00-\x1F\x7F]/', $input ) ) {
		return 0;
	}

	static $cache = array();
	$key = get_current_blog_id() . '|' . hash( 'sha256', $input );
	if ( array_key_exists( $key, $cache ) ) {
		return $cache[ $key ];
	}

	$id = 0;
	if ( ctype_digit( $input ) ) {
		$digits = ltrim( $input, '0' );
		$max    = (string) PHP_INT_MAX;
		if ( '' !== $digits && ( strlen( $digits ) < strlen( $max ) || ( strlen( $digits ) === strlen( $max ) && strcmp( $digits, $max ) <= 0 ) ) ) {
			$id = playfulsparkle_before_after_slider_validate_attachment_id( (int) $digits );
		}
	} elseif ( '/' === $input[0] || preg_match( '#^https?://#i', $input ) ) {
		$id = playfulsparkle_before_after_slider_resolve_upload_reference( $input );
	}

	$cache[ $key ] = $id;
	return $id;
}

/**
 * Validate an image attachment on the current site.
 *
 * Checks the attachment post type, status, MIME prefix and WordPress image
 * attachment state. It does not create image metadata or perform a download.
 *
 * @param int $id Attachment ID.
 * @return int Valid attachment ID, or zero when it is not an eligible image.
 */
function playfulsparkle_before_after_slider_validate_attachment_id( $id ) {
	$post = get_post( $id );
	if (
		! $post ||
		'attachment' !== $post->post_type ||
		'trash' === $post->post_status ||
		0 !== strpos( $post->post_mime_type, 'image/' ) ||
		! wp_attachment_is_image( $post )
	) {
		return 0;
	}

	return $id;
}

/**
 * Resolve a root-relative path or absolute URL under the configured uploads URL.
 *
 * Parses and normalizes the input, restricts it to the active uploads base,
 * and performs an exact `_wp_attached_file` metadata query. A unique match is
 * required; ambiguous paths and all malformed or external references return zero.
 *
 * @param string $input Root-relative path or absolute URL.
 * @return int Valid unique attachment ID, or zero.
 */
function playfulsparkle_before_after_slider_resolve_upload_reference( $input ) {
	if ( false !== strpos( $input, '\\' ) || false !== strpos( $input, '?' ) || false !== strpos( $input, '#' ) ) {
		return 0;
	}

	$uploads = wp_get_upload_dir();
	if ( empty( $uploads['baseurl'] ) || ! empty( $uploads['error'] ) ) {
		return 0;
	}

	$base = wp_parse_url( $uploads['baseurl'] );
	if (
		! is_array( $base ) ||
		empty( $base['scheme'] ) ||
		empty( $base['host'] ) ||
		! in_array( strtolower( $base['scheme'] ), array( 'http', 'https' ), true ) ||
		isset( $base['user'] ) || isset( $base['pass'] ) ||
		isset( $base['query'] ) || isset( $base['fragment'] ) ||
		( isset( $base['port'] ) && 0 === $base['port'] )
	) {
		return 0;
	}

	if ( '/' === $input[0] ) {
		$path = $input;
	} else {
		$url = wp_parse_url( $input );
		if (
			! is_array( $url ) ||
			empty( $url['scheme'] ) || empty( $url['host'] ) || ! isset( $url['path'] ) ||
			isset( $url['user'] ) || isset( $url['pass'] ) ||
			strtolower( $url['scheme'] ) !== strtolower( $base['scheme'] ) ||
			strtolower( $url['host'] ) !== strtolower( $base['host'] )
		) {
			return 0;
		}

		$default_port = 'https' === strtolower( $base['scheme'] ) ? 443 : 80;
		if ( ( $url['port'] ?? $default_port ) !== ( $base['port'] ?? $default_port ) ) {
			return 0;
		}
		$path = $url['path'];
	}

	if (
		'' === $path || '/' !== $path[0] ||
		preg_match( '/%(?![0-9a-f]{2})|%(?:2f|5c)/i', $path )
	) {
		return 0;
	}

	$path = rawurldecode( $path );
	if ( preg_match( '/[\x00-\x1F\x7F\\\\]|%(?:2e|2f|5c|25)/i', $path ) ) {
		return 0;
	}
	foreach ( explode( '/', substr( $path, 1 ) ) as $segment ) {
		if ( '' === $segment || '.' === $segment || '..' === $segment ) {
			return 0;
		}
	}

	$base_path = rtrim( rawurldecode( $base['path'] ?? '' ), '/' );
	if ( 0 !== strpos( $path, $base_path . '/' ) ) {
		return 0;
	}
	$relative = substr( $path, strlen( $base_path ) + 1 );

	$attachments = get_posts(
		array(
			'post_type'              => 'attachment',
			'post_status'            => array_values( array_diff( get_post_stati(), array( 'trash' ) ) ),
			'post_mime_type'         => 'image',
			'posts_per_page'         => 2,
			'fields'                 => 'ids',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- An exact attachment metadata lookup is required and the result set is limited.
			'meta_query'             => array(
				array(
					'key'     => '_wp_attached_file',
					'value'   => $relative,
					'compare' => '=',
					'type'    => 'BINARY',
				),
			),
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	return 1 === count( $attachments )
		? playfulsparkle_before_after_slider_validate_attachment_id( (int) reset( $attachments ) )
		: 0;
}
