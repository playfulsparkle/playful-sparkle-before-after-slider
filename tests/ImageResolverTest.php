<?php

use PHPUnit\Framework\TestCase;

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

		function get_current_blog_id() {
			return $GLOBALS['psba_test']['blog'];
		}
		function wp_get_upload_dir() {
			return array( 'baseurl' => 1 === get_current_blog_id() ? 'https://example.test/wp-content/uploads' : 'https://cdn.example.test/custom/media', 'error' => false );
		}
		function wp_upload_dir() {
			throw new RuntimeException( 'Directory creation must not be requested by the resolver.' );
		}
		function wp_remote_get( $url ) {
			throw new RuntimeException( 'Image URLs must not be fetched.' );
		}
		function wp_parse_url( $url ) {
			return parse_url( $url );
		}
		function get_post_stati() {
			return array( 'inherit', 'trash' );
		}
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
		function get_post( $id ) {
			$GLOBALS['psba_test']['validations']++;
			$post = $GLOBALS['psba_test']['posts'][ get_current_blog_id() ][ $id ] ?? null;
			return $post ? (object) array( 'ID' => $id, 'post_type' => 'attachment', 'post_status' => $post['status'], 'post_mime_type' => $post['mime'] ) : null;
		}
		function wp_attachment_is_image( $post ) {
			return 0 === strpos( $post->post_mime_type, 'image/' );
		}
		function add_action( ...$args ) {}
		function add_shortcode( ...$args ) {}
		function sanitize_text_field( $value ) {
			return $value;
		}
		function sanitize_key( $value ) {
			return $value;
		}
		function sanitize_hex_color( $value ) {
			return $value;
		}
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

		$query = $GLOBALS['psba_test']['last_query'];
		$this->assertSame( 2, $query['posts_per_page'] );
		$this->assertSame( 'ids', $query['fields'] );
		$this->assertFalse( $query['update_post_meta_cache'] );
		$this->assertFalse( $query['update_post_term_cache'] );
		$this->assertSame( '=', $query['meta_query'][0]['compare'] );
		$this->assertSame( 'BINARY', $query['meta_query'][0]['type'] );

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
