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

$playfulsparkle_before_after_failures = array();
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
$playfulsparkle_before_after_test_dir = trailingslashit( $playfulsparkle_before_after_uploads['basedir'] ) . 'psba-integration-tests';
wp_mkdir_p( $playfulsparkle_before_after_test_dir );

$playfulsparkle_before_after_fixture = __DIR__ . '/fixtures/comparison-fixture.png';
$playfulsparkle_before_after_ids     = array();

foreach ( array( 'before', 'after' ) as $playfulsparkle_before_after_label ) {
	$playfulsparkle_before_after_file = trailingslashit( $playfulsparkle_before_after_test_dir ) . $playfulsparkle_before_after_label . '.png';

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

	$playfulsparkle_before_after_before_meta = get_post_meta( $playfulsparkle_before_after_ids[0], '_wp_attached_file', true );
	$playfulsparkle_before_after_after_meta  = get_post_meta( $playfulsparkle_before_after_ids[1], '_wp_attached_file', true );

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
		playfulsparkle_before_after_slider_resolve_image( '/' . $playfulsparkle_before_after_before_meta ) === $playfulsparkle_before_after_ids[0],
		'A leading-slash uploads-relative path is resolved.'
	);
	$playfulsparkle_before_after_assert(
		playfulsparkle_before_after_slider_find_attachment_by_meta_value( $playfulsparkle_before_after_before_meta ) === $playfulsparkle_before_after_ids[0],
		'An exact relative uploads path is resolved.'
	);
	$playfulsparkle_before_after_assert(
		is_string( $playfulsparkle_before_after_before_meta ) &&
		trailingslashit( $playfulsparkle_before_after_uploads['baseurl'] ) . $playfulsparkle_before_after_before_meta !== '',
		'A local uploads URL can be constructed from the configured uploads URL.'
	);
	$playfulsparkle_before_after_before_url = trailingslashit( $playfulsparkle_before_after_uploads['baseurl'] ) . $playfulsparkle_before_after_before_meta;
	$playfulsparkle_before_after_assert(
		playfulsparkle_before_after_slider_resolve_media_url( $playfulsparkle_before_after_before_url ) === $playfulsparkle_before_after_ids[0],
		'A configured local Media Library URL is resolved.'
	);
	$playfulsparkle_before_after_assert(
		0 === playfulsparkle_before_after_slider_resolve_media_url( 'https://example.com/remote/before.png' ),
		'An external domain is rejected.'
	);

	$playfulsparkle_before_after_query_count = (int) $wpdb->num_queries;
	playfulsparkle_before_after_slider_resolve_image( '/psba-cache/psba-cache-probe.webp' );
	$playfulsparkle_before_after_first_resolution_query_count = (int) $wpdb->num_queries;
	playfulsparkle_before_after_slider_resolve_image( '/psba-cache/psba-cache-probe.webp' );
	$playfulsparkle_before_after_assert(
		$playfulsparkle_before_after_first_resolution_query_count > $playfulsparkle_before_after_query_count &&
		$playfulsparkle_before_after_first_resolution_query_count === (int) $wpdb->num_queries,
		'Request-level path resolution caching avoids repeated database queries.'
	);

	$playfulsparkle_before_after_shortcode_output = do_shortcode(
		'[playful-sparkle-before-after-slider before_image="' . $playfulsparkle_before_after_ids[0] . '" after_image="' . $playfulsparkle_before_after_ids[1] . '"]'
	);
	$playfulsparkle_before_after_assert(
		false !== strpos( $playfulsparkle_before_after_shortcode_output, '<figure' ),
		'The before_image and after_image attachment-ID attributes render.'
	);

	$playfulsparkle_before_after_uploads_url_path = wp_parse_url( $playfulsparkle_before_after_uploads['baseurl'], PHP_URL_PATH );
	if ( is_string( $playfulsparkle_before_after_uploads_url_path ) ) {
		$playfulsparkle_before_after_path_output = do_shortcode(
			'[playful-sparkle-before-after-slider before_image="' . esc_attr( trailingslashit( $playfulsparkle_before_after_uploads_url_path ) . $playfulsparkle_before_after_before_meta ) .
			'" after_image="' . esc_attr( trailingslashit( $playfulsparkle_before_after_uploads_url_path ) . $playfulsparkle_before_after_after_meta ) .
			'" orientation="horizontal" position="50"]'
		);
		$playfulsparkle_before_after_assert(
			2 === substr_count( $playfulsparkle_before_after_path_output, '<img ' ),
			'Root-relative uploads URL paths render both shortcode images.'
		);
	} else {
		$playfulsparkle_before_after_failures[] = 'Could not obtain the configured uploads URL path.';
	}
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
