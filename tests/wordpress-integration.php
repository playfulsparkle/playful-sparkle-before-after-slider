<?php
/**
 * WordPress integration smoke tests for the Before/After Slider block.
 * Run inside WordPress with WP-CLI: wp eval-file tests/wordpress-integration.php.
 *
 * @package playful-sparkle-before-after-slider
 */

if ( ! defined( 'ABSPATH' ) ) {
	fwrite( STDERR, "WordPress is not loaded.\n" );
	exit( 1 );
}

global $wpdb;

$playfulsparkle_before_after_failures = array();
/**
 * Record a failed integration assertion while continuing the smoke test.
 *
 * @param bool   $condition Result of the assertion.
 * @param string $message   Failure description.
 * @return void
 */
$playfulsparkle_before_after_assert  = static function ( $condition, $message ) use ( &$playfulsparkle_before_after_failures ) {
	if ( ! $condition ) {
		$playfulsparkle_before_after_failures[] = $message;
	}
};

$playfulsparkle_before_after_block_name = 'playfulsparkle/before-after-slider';
$playfulsparkle_before_after_block      = WP_Block_Type_Registry::get_instance()->get_registered( $playfulsparkle_before_after_block_name );

$playfulsparkle_before_after_assert(
	$playfulsparkle_before_after_block instanceof WP_Block_Type,
	'Block type is registered.'
);

if ( $playfulsparkle_before_after_block instanceof WP_Block_Type ) {
	$playfulsparkle_before_after_assert(
		is_callable( $playfulsparkle_before_after_block->render_callback ),
		'Server-side render callback is registered.'
	);
}

$playfulsparkle_before_after_empty_output = render_block(
	array(
		'blockName'    => $playfulsparkle_before_after_block_name,
		'attrs'        => array(
			'beforeId' => 0,
			'afterId'  => 0,
		),
		'innerBlocks' => array(),
		'innerHTML'   => '',
		'innerContent' => array(),
	)
);

$playfulsparkle_before_after_assert(
	'' === trim( $playfulsparkle_before_after_empty_output ),
	'Block renders no markup when the two required images are missing.'
);

$playfulsparkle_before_after_assert(
	shortcode_exists( 'playful-sparkle-before-after-slider' ),
	'The primary page-builder shortcode is registered.'
);

require_once ABSPATH . 'wp-admin/includes/image.php';

$playfulsparkle_before_after_uploads = wp_upload_dir();
$playfulsparkle_before_after_test_name = 'psba-integration-' . wp_generate_uuid4();
$playfulsparkle_before_after_test_dir = trailingslashit( $playfulsparkle_before_after_uploads['basedir'] ) . $playfulsparkle_before_after_test_name;
wp_mkdir_p( $playfulsparkle_before_after_test_dir );

$playfulsparkle_before_after_fixture = __DIR__ . '/fixtures/comparison-fixture.png';
$playfulsparkle_before_after_ids     = array();

foreach ( array( 'before', 'after' ) as $playfulsparkle_before_after_label ) {
	$playfulsparkle_before_after_file = trailingslashit( $playfulsparkle_before_after_test_dir ) . $playfulsparkle_before_after_label . '_' . $playfulsparkle_before_after_test_name . '.png';

	if ( ! copy( $playfulsparkle_before_after_fixture, $playfulsparkle_before_after_file ) ) {
		$playfulsparkle_before_after_failures[] = 'Could not copy the image fixture for ' . $playfulsparkle_before_after_label . '.';
		continue;
	}

	$playfulsparkle_before_after_attachment_id = wp_insert_attachment(
		array(
			'post_mime_type' => 'image/png',
			'post_title'     => 'Before/After integration ' . $playfulsparkle_before_after_label,
			'post_status'    => 'inherit',
		),
		$playfulsparkle_before_after_file,
		0,
		true
	);

	if ( is_wp_error( $playfulsparkle_before_after_attachment_id ) ) {
		$playfulsparkle_before_after_failures[] = 'Could not create the ' . $playfulsparkle_before_after_label . ' image attachment.';
		continue;
	}

	$playfulsparkle_before_after_metadata = wp_generate_attachment_metadata( $playfulsparkle_before_after_attachment_id, $playfulsparkle_before_after_file );
	wp_update_attachment_metadata( $playfulsparkle_before_after_attachment_id, $playfulsparkle_before_after_metadata );
	$playfulsparkle_before_after_ids[] = (int) $playfulsparkle_before_after_attachment_id;
}

if ( 2 === count( $playfulsparkle_before_after_ids ) ) {
	$playfulsparkle_before_after_output = render_block(
		array(
			'blockName'     => $playfulsparkle_before_after_block_name,
			'attrs'         => array(
				'beforeId'     => $playfulsparkle_before_after_ids[0],
				'afterId'      => $playfulsparkle_before_after_ids[1],
				'alt'          => 'A test description of the image comparison.',
				'caption'      => 'Integration test caption.',
				'sizeSlug'     => 'full',
				'beforeSizeSlug' => 'full',
				'afterSizeSlug'  => 'large',
				'aspectRatio'  => '16:9',
				'beforeScale'  => 'contain',
				'afterScale'   => 'cover',
				'beforeFocalLeft' => 25,
				'beforeFocalTop'  => 75,
				'afterFocalLeft'  => 60,
				'afterFocalTop'   => 40,
				'lazyLoad'     => true,
				'introAnimation' => true,
				'orientation'  => 'diagonal',
				'position'     => 35,
				'borderRadius' => 8,
				'thumbSize'    => 44,
				'dividerWidth' => 3,
				'handleColor'  => '#ffffff',
				'iconColor'    => '#1e1e1e',
				'labelsEnabled'       => true,
				'beforeLabel'         => 'Before',
				'afterLabel'          => 'After',
				'beforeLabelPosition' => 'bottom',
				'afterLabelPosition'  => 'top',
				'labelTextColor'      => '#ffffff',
				'labelBackgroundColor' => '#000000',
			),
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		)
	);

	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'data-orientation="diagonal"' ),
		'Diagonal orientation is rendered.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'clip-path: polygon(0 0, 70% 0, 0 70%)' ),
		'The diagonal image starts at its configured position without JavaScript.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'data-intro-animation="true"' ),
		'Enabled introductory animation is exposed to the frontend.'
	);
	$playfulsparkle_before_after_assert(
		2 === substr_count( $playfulsparkle_before_after_output, '<img ' ),
		'Both image elements are rendered.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'alt="A test description of the image comparison."' ),
		'Comparison alternative text is escaped and rendered.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'alt=""' ),
		'The decorative before image has an empty alternative text.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'srcset=' ),
		'Responsive image source sets are generated by WordPress.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'Integration test caption.' ),
		'The optional caption is rendered.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'ps-ba__label--before ps-ba__label--bottom' ) &&
		false !== strpos( $playfulsparkle_before_after_output, '>Before</span>' ),
		'The before label and bottom position are rendered.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'ps-ba__label--after ps-ba__label--top' ) &&
		false !== strpos( $playfulsparkle_before_after_output, '>After</span>' ),
		'The after label and top position are rendered.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'object-fit:contain' ) &&
		false !== strpos( $playfulsparkle_before_after_output, 'object-position:25% 75%' ),
		'Separate before-image display settings are rendered.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_output, 'ps-ba__instructions' ) &&
		false !== strpos( $playfulsparkle_before_after_output, 'Use the arrow keys, Page Up, Page Down, Home, or End to adjust the comparison.' ),
		'The slider has visually hidden keyboard instructions.'
	);

	$playfulsparkle_before_after_original_output = render_block(
		array(
			'blockName'     => $playfulsparkle_before_after_block_name,
			'attrs'         => array(
				'beforeId'       => $playfulsparkle_before_after_ids[0],
				'afterId'        => $playfulsparkle_before_after_ids[1],
				'aspectRatio'    => 'original',
				'beforeScale'    => 'contain',
				'afterScale'     => 'cover',
				'beforeFocalLeft' => 25,
				'beforeFocalTop'  => 75,
				'afterFocalLeft'  => 60,
				'afterFocalTop'   => 40,
			),
			'innerBlocks'   => array(),
			'innerHTML'     => '',
			'innerContent'  => array(),
		)
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_original_output, 'object-fit:contain' ) &&
		false !== strpos( $playfulsparkle_before_after_original_output, 'object-position:25% 75%' ) &&
		false !== strpos( $playfulsparkle_before_after_original_output, 'object-fit:cover' ) &&
		false !== strpos( $playfulsparkle_before_after_original_output, 'object-position:60% 40%' ),
		'Scale and focal point are rendered for both images when the aspect ratio is Original.'
	);

	$playfulsparkle_before_after_before_meta = get_post_meta( $playfulsparkle_before_after_ids[0], '_wp_attached_file', true );
	$playfulsparkle_before_after_after_meta  = get_post_meta( $playfulsparkle_before_after_ids[1], '_wp_attached_file', true );
	$playfulsparkle_before_after_uploads_url_path = wp_parse_url( $playfulsparkle_before_after_uploads['baseurl'], PHP_URL_PATH );
	$playfulsparkle_before_after_root = trailingslashit( is_string( $playfulsparkle_before_after_uploads_url_path ) ? $playfulsparkle_before_after_uploads_url_path : '' );
	$playfulsparkle_before_after_before_path = $playfulsparkle_before_after_root . $playfulsparkle_before_after_before_meta;
	$playfulsparkle_before_after_after_path = $playfulsparkle_before_after_root . $playfulsparkle_before_after_after_meta;

	$playfulsparkle_before_after_query_start = (int) $wpdb->num_queries;
	$playfulsparkle_before_after_first_id = playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_before_path );
	$playfulsparkle_before_after_second_id = playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_after_path );
	$playfulsparkle_before_after_first_queries = (int) $wpdb->num_queries - $playfulsparkle_before_after_query_start;
	$playfulsparkle_before_after_query_start = (int) $wpdb->num_queries;
	playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_before_path );
	playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_after_path );
	$playfulsparkle_before_after_repeated_queries = (int) $wpdb->num_queries - $playfulsparkle_before_after_query_start;
	$playfulsparkle_before_after_assert(
		$playfulsparkle_before_after_first_id === $playfulsparkle_before_after_ids[0] &&
		$playfulsparkle_before_after_second_id === $playfulsparkle_before_after_ids[1] &&
		0 === $playfulsparkle_before_after_repeated_queries,
		'Two root-relative uploads paths resolve and repeat without database queries.'
	);

	$playfulsparkle_before_after_assert(
		playfulsparkle_before_after_slider_resolve_image( (string) $playfulsparkle_before_after_ids[0] ) === $playfulsparkle_before_after_ids[0],
		'A valid numeric attachment ID is resolved.'
	);
	$playfulsparkle_before_after_assert(
		0 === playfulsparkle_before_after_slider_resolve_image( '123abc' ),
		'A non-numeric attachment ID string is not coerced to an ID.'
	);
	$playfulsparkle_before_after_assert(
		0 === playfulsparkle_before_after_slider_resolve_image( '999999999' ),
		'A missing attachment ID is rejected.'
	);
	$playfulsparkle_before_after_assert(
		0 === playfulsparkle_before_after_slider_resolve_image( basename( $playfulsparkle_before_after_before_meta ) ) &&
		0 === playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_before_meta ),
		'Inputs outside the supported path formats are rejected.'
	);
	$playfulsparkle_before_after_before_url = trailingslashit( $playfulsparkle_before_after_uploads['baseurl'] ) . $playfulsparkle_before_after_before_meta;
	$playfulsparkle_before_after_query_start = (int) $wpdb->num_queries;
	$playfulsparkle_before_after_url_id = playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_before_url );
	$playfulsparkle_before_after_url_queries = (int) $wpdb->num_queries - $playfulsparkle_before_after_query_start;
	$playfulsparkle_before_after_query_start = (int) $wpdb->num_queries;
	$playfulsparkle_before_after_repeated_url_id = playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_before_url );
	$playfulsparkle_before_after_repeated_url_queries = (int) $wpdb->num_queries - $playfulsparkle_before_after_query_start;
	$playfulsparkle_before_after_assert(
		$playfulsparkle_before_after_url_id === $playfulsparkle_before_after_ids[0] &&
		$playfulsparkle_before_after_repeated_url_id === $playfulsparkle_before_after_ids[0] &&
		0 === $playfulsparkle_before_after_repeated_url_queries,
		'A configured uploads URL resolves and repeats without database queries.'
	);
	$playfulsparkle_before_after_assert(
		0 === playfulsparkle_before_after_slider_resolve_image( 'https://example.com/remote/before.png' ),
		'An external domain is rejected.'
	);

	$playfulsparkle_before_after_http_requests = 0;
	/**
	 * Fail the integration test if image resolution performs an HTTP request.
	 *
	 * Hooked temporarily to `pre_http_request`.
	 *
	 * @param mixed ...$args Hook arguments.
	 * @return WP_Error Unexpected-request error.
	 */
	$playfulsparkle_before_after_block_http = static function () use ( &$playfulsparkle_before_after_http_requests ) {
		++$playfulsparkle_before_after_http_requests;
		return new WP_Error( 'unexpected_http_request', 'Unexpected HTTP request during image resolution.' );
	};
	add_filter( 'pre_http_request', $playfulsparkle_before_after_block_http );
	/**
	 * Override the uploads base URL for custom-directory resolution testing.
	 *
	 * Hooked temporarily to `upload_dir`.
	 *
	 * @param array<string, mixed> $uploads WordPress uploads directory data.
	 * @return array<string, mixed> Modified uploads directory data.
	 */
	$playfulsparkle_before_after_custom_uploads = static function ( $uploads ) {
		$uploads['baseurl'] = 'https://cdn.example.invalid/custom/media';
		return $uploads;
	};
	add_filter( 'upload_dir', $playfulsparkle_before_after_custom_uploads );
	$playfulsparkle_before_after_assert(
		$playfulsparkle_before_after_ids[1] === playfulsparkle_before_after_slider_resolve_image(
			'https://cdn.example.invalid/custom/media/' . $playfulsparkle_before_after_after_meta
		),
		'The configured custom uploads URL resolves from attachment metadata.'
	);
	remove_filter( 'upload_dir', $playfulsparkle_before_after_custom_uploads );
	$playfulsparkle_before_after_assert(
		0 === playfulsparkle_before_after_slider_resolve_image( 'ftp://example.invalid/image.png' ) &&
		0 === playfulsparkle_before_after_slider_resolve_image( '/wp-content/uploads/%2e%2e/image.png' ) &&
		0 === $playfulsparkle_before_after_http_requests,
		'Invalid inputs are rejected without making HTTP requests.'
	);
	remove_filter( 'pre_http_request', $playfulsparkle_before_after_block_http );

	$playfulsparkle_before_after_case_ids = array();
	foreach ( array( 'Case.png', 'case.png', 'case.png' ) as $playfulsparkle_before_after_case_name ) {
		$playfulsparkle_before_after_case_id = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/png',
				'post_title'     => 'Before/After exact path test',
				'post_status'    => 'inherit',
			),
			false,
			0,
			true
		);
		if ( is_wp_error( $playfulsparkle_before_after_case_id ) ) {
			$playfulsparkle_before_after_failures[] = 'Could not create an exact path test attachment.';
			continue;
		}
		$playfulsparkle_before_after_ids[] = (int) $playfulsparkle_before_after_case_id;
		$playfulsparkle_before_after_case_ids[] = (int) $playfulsparkle_before_after_case_id;
		update_post_meta(
			$playfulsparkle_before_after_case_id,
			'_wp_attached_file',
			$playfulsparkle_before_after_test_name . '/virtual/' . $playfulsparkle_before_after_case_name
		);
	}
	if ( 3 === count( $playfulsparkle_before_after_case_ids ) ) {
		$playfulsparkle_before_after_assert(
			$playfulsparkle_before_after_case_ids[0] === playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_root . $playfulsparkle_before_after_test_name . '/virtual/Case.png' ) &&
			0 === playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_root . $playfulsparkle_before_after_test_name . '/virtual/case.png' ),
			'Exact path matching distinguishes case and rejects duplicate metadata.'
		);
	}

	$playfulsparkle_before_after_document = wp_insert_attachment(
		array(
			'post_mime_type' => 'application/pdf',
			'post_title'     => 'Before/After non-image attachment test',
			'post_status'    => 'inherit',
		),
		false,
		0,
		true
	);
	if ( is_wp_error( $playfulsparkle_before_after_document ) ) {
		$playfulsparkle_before_after_failures[] = 'Could not create the non-image attachment.';
	} else {
		$playfulsparkle_before_after_ids[] = (int) $playfulsparkle_before_after_document;
		$playfulsparkle_before_after_assert(
			0 === playfulsparkle_before_after_slider_resolve_image( (string) $playfulsparkle_before_after_document ),
			'Non-image attachment IDs are rejected.'
		);
	}

	$playfulsparkle_before_after_query_count = (int) $wpdb->num_queries;
	playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_root . $playfulsparkle_before_after_test_name . '/missing.webp' );
	$playfulsparkle_before_after_first_resolution_query_count = (int) $wpdb->num_queries;
	playfulsparkle_before_after_slider_resolve_image( $playfulsparkle_before_after_root . $playfulsparkle_before_after_test_name . '/missing.webp' );
	$playfulsparkle_before_after_assert(
		$playfulsparkle_before_after_first_resolution_query_count > $playfulsparkle_before_after_query_count &&
		$playfulsparkle_before_after_first_resolution_query_count === (int) $wpdb->num_queries,
		'Request-level path resolution caching avoids repeated database queries.'
	);

	$playfulsparkle_before_after_shortcode_output = do_shortcode(
		'[playful-sparkle-before-after-slider before_image="' . $playfulsparkle_before_after_ids[0] . '" after_image="' . $playfulsparkle_before_after_ids[1] . '" intro_animation="true"]'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_shortcode_output, '<figure' ),
		'The before_image and after_image attachment-ID attributes render.'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_shortcode_output, 'data-intro-animation="true"' ),
		'The intro_animation shortcode attribute enables the introductory animation.'
	);
	$playfulsparkle_before_after_path_output = do_shortcode(
		'[playful-sparkle-before-after-slider before_image="' . esc_attr( $playfulsparkle_before_after_before_path ) .
		'" after_image="' . esc_attr( trailingslashit( $playfulsparkle_before_after_uploads['baseurl'] ) . $playfulsparkle_before_after_after_meta ) .
		'" orientation="horizontal" position="50"]'
	);
	$playfulsparkle_before_after_assert(
		2 === substr_count( $playfulsparkle_before_after_path_output, '<img ' ),
		'Root-relative paths and absolute uploads URLs render through the shortcode.'
	);

	echo 'Resolver database queries: two distinct paths=' . $playfulsparkle_before_after_first_queries .
		', repeated paths=' . $playfulsparkle_before_after_repeated_queries .
		', first uploads URL=' . $playfulsparkle_before_after_url_queries .
		', repeated uploads URL=' . $playfulsparkle_before_after_repeated_url_queries . PHP_EOL;
}

foreach ( $playfulsparkle_before_after_ids as $playfulsparkle_before_after_id ) {
	wp_delete_attachment( $playfulsparkle_before_after_id, true );
}

if ( is_dir( $playfulsparkle_before_after_test_dir ) ) {
	$playfulsparkle_before_after_remaining_files = glob( trailingslashit( $playfulsparkle_before_after_test_dir ) . '*' );
	if ( is_array( $playfulsparkle_before_after_remaining_files ) ) {
		foreach ( $playfulsparkle_before_after_remaining_files as $playfulsparkle_before_after_remaining_file ) {
			if ( is_file( $playfulsparkle_before_after_remaining_file ) ) {
				unlink( $playfulsparkle_before_after_remaining_file );
			}
		}
	}
	rmdir( $playfulsparkle_before_after_test_dir );
}

if ( $playfulsparkle_before_after_failures ) {
	fwrite( STDERR, implode( PHP_EOL, $playfulsparkle_before_after_failures ) . PHP_EOL );
	exit( 1 );
}

echo "WordPress integration checks passed.\n";
