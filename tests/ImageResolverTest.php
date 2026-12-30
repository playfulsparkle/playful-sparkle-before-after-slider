<?php

use PHPUnit\Framework\TestCase;

/**
 * PHPUnit coverage for shortcode attachment resolution.
 *
 * Uses isolated WordPress API stand-ins so the tests exercise cache, validation,
 * uploads-path and cross-site behavior without a WordPress installation.
 *
 * @package playful-sparkle-before-after-slider
 */
final class ImageResolverTest extends TestCase {
	/**
	 * Exercise shortcode resolution with isolated WordPress API stand-ins.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_resolution_validation_and_request_cache(): void {
		$GLOBALS['psba_test'] = array(
			'blog'        => 1,
			'queries'     => 0,
			'validations' => 0,
			'last_query'  => array(),
			'posts'       => array(
				1 => array(
					101 => array( 'path' => '2025/03/start.jpg', 'mime' => 'image/jpeg', 'status' => 'inherit' ),
					102 => array( 'path' => '2025/03/end.jpg', 'mime' => 'image/jpeg', 'status' => 'inherit' ),
					103 => array( 'path' => '2025/03/document.pdf', 'mime' => 'application/pdf', 'status' => 'inherit' ),
					104 => array( 'path' => '2025/03/trash.jpg', 'mime' => 'image/jpeg', 'status' => 'trash' ),
					105 => array( 'path' => '2025/03/duplicate.jpg', 'mime' => 'image/jpeg', 'status' => 'inherit' ),
					106 => array( 'path' => '2025/03/duplicate.jpg', 'mime' => 'image/jpeg', 'status' => 'inherit' ),
					107 => array( 'path' => '2025/03/Start.jpg', 'mime' => 'image/jpeg', 'status' => 'inherit' ),
					108 => array( 'path' => '2025/03/with space.jpg', 'mime' => 'image/jpeg', 'status' => 'inherit' ),
				),
				2 => array(
					201 => array( 'path' => '2025/03/start.jpg', 'mime' => 'image/jpeg', 'status' => 'inherit' ),
				),
			),
		);

		/**
		 * Return the current stand-in WordPress site ID.
		 *
		 * @return int Current test blog ID.
		 */
		function get_current_blog_id() {
			return $GLOBALS['psba_test']['blog'];
		}
		/**
		 * Return the configured uploads directory for the stand-in site.
		 *
		 * @return array{baseurl: string, error: false} Uploads configuration.
		 */
		function wp_get_upload_dir() {
			return array( 'baseurl' => 1 === get_current_blog_id() ? 'https://example.test/wp-content/uploads' : 'https://cdn.example.test/custom/media', 'error' => false );
		}
		/** @return never */
		function wp_upload_dir() {
			throw new RuntimeException( 'Directory creation must not be requested by the resolver.' );
		}
		/**
		 * Reject attempts to download image URLs.
		 *
		 * @param string $url Requested URL.
		 * @return never
		 * @throws RuntimeException Always.
		 */
		function wp_remote_get( $url ) {
			throw new RuntimeException( 'Image URLs must not be fetched.' );
		}
		/**
		 * Parse a URL using PHP's standard parser.
		 *
		 * @param string $url URL to parse.
		 * @return array<string, mixed>|false Parsed URL or false.
		 */
		function wp_parse_url( $url ) {
			return parse_url( $url );
		}
		/** @return string[] Registered stand-in post statuses. */
		function get_post_stati() {
			return array( 'inherit', 'trash' );
		}
		/**
		 * Return attachment fixtures matching an exact metadata path.
		 *
		 * @param array<string, mixed> $args Resolver query arguments.
		 * @return int[] Matching attachment IDs.
		 */
		function get_posts( $args ) {
			$GLOBALS['psba_test']['queries']++;
			$GLOBALS['psba_test']['last_query'] = $args;
			$matches = array();
			$meta = $args['meta_query'][0];
			foreach ( $GLOBALS['psba_test']['posts'][ get_current_blog_id() ] as $id => $post ) {
				if ( 'trash' !== $post['status'] && 0 === strpos( $post['mime'], 'image/' ) && $post['path'] === $meta['value'] ) {
					$matches[] = $id;
				}
			}
			return array_slice( $matches, 0, $args['posts_per_page'] );
		}
		/**
		 * Return a stand-in attachment post object.
		 *
		 * @param int $id Attachment ID.
		 * @return object|null Stand-in post or null.
		 */
		function get_post( $id ) {
			$GLOBALS['psba_test']['validations']++;
			$post = $GLOBALS['psba_test']['posts'][ get_current_blog_id() ][ $id ] ?? null;
			return $post ? (object) array( 'ID' => $id, 'post_type' => 'attachment', 'post_status' => $post['status'], 'post_mime_type' => $post['mime'] ) : null;
		}
		/**
		 * Report whether a stand-in post has an image MIME type.
		 *
		 * @param object $post Stand-in attachment post.
		 * @return bool Whether its MIME type starts with `image/`.
		 */
		function wp_attachment_is_image( $post ) {
			return 0 === strpos( $post->post_mime_type, 'image/' );
		}
		/** @param mixed ...$args Ignored stand-in hook arguments. @return void */
		function add_action( ...$args ) {}
		/** @param mixed ...$args Ignored stand-in hook arguments. @return void */
		function add_shortcode( ...$args ) {}
		/**
		 * Pass a stand-in text field through without filtering.
		 *
		 * @param mixed $value Raw value.
		 * @return mixed Unchanged value.
		 */
		function sanitize_text_field( $value ) {
			return $value;
		}
		/**
		 * Pass a stand-in key through without filtering.
		 *
		 * @param mixed $value Raw value.
		 * @return mixed Unchanged value.
		 */
		function sanitize_key( $value ) {
			return $value;
		}
		/**
		 * Pass a stand-in color through without filtering.
		 *
		 * @param mixed $value Raw value.
		 * @return mixed Unchanged value.
		 */
		function sanitize_hex_color( $value ) {
			return $value;
		}
		/**
		 * Capture a block render request for assertions.
		 *
		 * @param array<string, mixed> $block Block render data.
		 * @return string Stand-in rendered output.
		 */
		function render_block( $block ) {
			$GLOBALS['psba_test']['block'] = $block;
			return 'rendered';
		}

		$resolve = 'playfulsparkle_before_after_slider_resolve_image';
		$this->assertSame( 101, $resolve( 101 ) );
		$this->assertSame( 101, $resolve( '00101' ) );
		foreach ( array( '0', '-1', '1.5', '123abc', ' 101 ', str_repeat( '9', 30 ), 103, 104, 999 ) as $invalid ) {
			$this->assertSame( 0, $resolve( $invalid ) );
		}

		$root_path = '/wp-content/uploads/2025/03/start.jpg';
		$url       = 'https://example.test/wp-content/uploads/2025/03/end.jpg';
		$this->assertSame( 101, $resolve( $root_path ) );
		$this->assertSame( 107, $resolve( '/wp-content/uploads/2025/03/Start.jpg' ) );
		$this->assertSame( 108, $resolve( '/wp-content/uploads/2025/03/with%20space.jpg' ) );
		$this->assertSame( 102, $resolve( $url ) );
		$this->assertSame( 102, $resolve( 'https://example.test:443/wp-content/uploads/2025/03/end.jpg' ) );

		$validations = $GLOBALS['psba_test']['validations'];
		$this->assertSame( 0, $resolve( '/wp-content/uploads/2025/03/duplicate.jpg' ) );
		$this->assertSame( $validations, $GLOBALS['psba_test']['validations'] );
		$this->assertSame( 0, $resolve( '/wp-content/uploads/2025/03/missing.jpg' ) );
		$queries = $GLOBALS['psba_test']['queries'];
		$this->assertSame( 101, $resolve( $root_path ) );
		$this->assertSame( 102, $resolve( $url ) );
		$this->assertSame( 0, $resolve( '/wp-content/uploads/2025/03/duplicate.jpg' ) );
		$this->assertSame( 0, $resolve( '/wp-content/uploads/2025/03/missing.jpg' ) );
		$this->assertSame( $queries, $GLOBALS['psba_test']['queries'] );

		foreach ( array(
			'start.jpg',
			'2025/03/start.jpg',
			'/2025/03/start.jpg',
			'//example.test/wp-content/uploads/2025/03/start.jpg',
			'https://evil.test/wp-content/uploads/2025/03/start.jpg',
			'http://example.test/wp-content/uploads/2025/03/start.jpg',
			'https://example.test:444/wp-content/uploads/2025/03/start.jpg',
			'https://user@example.test/wp-content/uploads/2025/03/start.jpg',
			'https://example.test/wp-content/uploads-other/2025/03/start.jpg',
			'https://example.test/wp-content/uploads/2025/03/start.jpg?download=1',
			'https://example.test/wp-content/uploads/2025/03/start.jpg#image',
			'ftp://example.test/wp-content/uploads/2025/03/start.jpg',
			'/wp-content/uploads/2025/../start.jpg',
			'/wp-content/uploads/2025/%2e%2e/start.jpg',
			'/wp-content/uploads/2025/%252e%252e/start.jpg',
			'/wp-content/uploads/2025%2f03/start.jpg',
			'/wp-content/uploads/2025/%00start.jpg',
			'/wp-content/uploads/2025/%zz/start.jpg',
			"/wp-content/uploads/2025/03/start.jpg\0",
			'C:\\uploads\\start.jpg',
		) as $invalid ) {
			$this->assertSame( 0, $resolve( $invalid ), $invalid );
		}
		$this->assertSame( $queries, $GLOBALS['psba_test']['queries'] );

		$GLOBALS['psba_test']['blog'] = 2;
		$this->assertSame( 201, $resolve( '/custom/media/2025/03/start.jpg' ) );
		$this->assertSame( 201, $resolve( 'https://cdn.example.test/custom/media/2025/03/start.jpg' ) );
		$this->assertSame( 0, $resolve( $root_path ) );

		$GLOBALS['psba_test']['blog'] = 1;
		require_once dirname( __DIR__ ) . '/playful-sparkle-before-after-slider.php';
		$this->assertSame(
			'rendered',
			playfulsparkle_before_after_slider_shortcode(
				array(
					'before_image' => $root_path,
					'after_image'     => $url,
					'orientation'     => 'vertical',
					'intro_animation' => 'true',
				)
			)
		);
		$this->assertSame( 'playfulsparkle/before-after-slider', $GLOBALS['psba_test']['block']['blockName'] );
		$this->assertSame( 101, $GLOBALS['psba_test']['block']['attrs']['beforeId'] );
		$this->assertSame( 102, $GLOBALS['psba_test']['block']['attrs']['afterId'] );
		$this->assertSame( 'vertical', $GLOBALS['psba_test']['block']['attrs']['orientation'] );
		$this->assertTrue( $GLOBALS['psba_test']['block']['attrs']['introAnimation'] );
	}
}
