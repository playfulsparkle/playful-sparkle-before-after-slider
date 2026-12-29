<?php

use PHPUnit\Framework\TestCase;

final class ImageResolverTest extends TestCase {
	public function test_classifies_strict_numeric_attachment_ids(): void {
		$this->assertSame( 'attachment_id', playfulsparkle_before_after_slider_classify_image_input( '123' ) );
		$this->assertSame( 'attachment_id', playfulsparkle_before_after_slider_classify_image_input( '00123' ) );
		$this->assertSame( 'invalid', playfulsparkle_before_after_slider_classify_image_input( '123abc' ) );
	}

	public function test_classifies_urls_and_uploads_paths(): void {
		$this->assertSame( 'url', playfulsparkle_before_after_slider_classify_image_input( 'https://example.com/wp-content/uploads/2026/12/before.webp' ) );
		$this->assertSame( 'url', playfulsparkle_before_after_slider_classify_image_input( 'http://example.com/uploads/before.webp' ) );
		$this->assertSame( 'relative_path', playfulsparkle_before_after_slider_classify_image_input( '2026/12/before.webp' ) );
		$this->assertSame( 'relative_path', playfulsparkle_before_after_slider_classify_image_input( '/2026/12/before.webp' ) );
		$this->assertSame( 'invalid', playfulsparkle_before_after_slider_classify_image_input( 'before.webp' ) );
	}

	public function test_rejects_invalid_relative_paths(): void {
		$this->assertSame( 0, playfulsparkle_before_after_slider_resolve_relative_path( '../before.webp' ) );
		$this->assertSame( 0, playfulsparkle_before_after_slider_resolve_relative_path( '2026/%2e%2e/before.webp' ) );
		$this->assertSame( 0, playfulsparkle_before_after_slider_resolve_relative_path( '//2026/before.webp' ) );
		$this->assertSame( 0, playfulsparkle_before_after_slider_resolve_relative_path( 'C:\\uploads\\before.webp' ) );
	}

	public function test_normalizes_uploads_paths_without_assuming_the_base_directory(): void {
		$normalize = 'playfulsparkle_before_after_slider_normalize_upload_path';
		$this->assertSame( '2026/12/before.webp', $normalize( '/wp-content/uploads/2026/12/before.webp', '/wp-content/uploads' ) );
		$this->assertSame( '2026/12/before.webp', $normalize( '/media/custom/2026/12/before.webp', '/media/custom' ) );
		$this->assertSame( '2026/12/before.webp', $normalize( '/2026/12/before.webp', '/media/custom' ) );
		$this->assertSame( '2026/12/before.webp', $normalize( '2026/12/before.webp', '/media/custom' ) );
		$this->assertSame( 'media/customized/before.webp', $normalize( '/media/customized/before.webp', '/media/custom' ) );
		$this->assertFalse( $normalize( '/media/custom/%2e%2e/before.webp', '/media/custom' ) );
	}

	/**
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_resolves_root_relative_paths_against_attachment_metadata(): void {
		function wp_get_upload_dir() {
			return array( 'baseurl' => 'https://example.test/wp-content/uploads' );
		}
		function wp_parse_url( $url, $component ) {
			return parse_url( $url, $component );
		}
		function get_post_stati() {
			return array( 'inherit' );
		}
		function get_posts( $args ) {
			$paths = array(
				'2026/12/old-design.jpg' => 101,
				'2026/12/new-design.jpg' => 102,
			);
			$path = $args['meta_query'][0]['value'];
			return isset( $paths[ $path ] ) ? array( $paths[ $path ] ) : array();
		}
		function get_post( $id ) {
			return (object) array( 'ID' => $id );
		}
		function get_post_type( $post ) {
			return 'attachment';
		}
		function get_post_status( $post ) {
			return 'inherit';
		}
		function wp_attachment_is_image( $id ) {
			return true;
		}

		$this->assertSame( 101, playfulsparkle_before_after_slider_resolve_image( '/wp-content/uploads/2026/12/old-design.jpg' ) );
		$this->assertSame( 102, playfulsparkle_before_after_slider_resolve_image( '/wp-content/uploads/2026/12/new-design.jpg' ) );
		$this->assertSame( 101, playfulsparkle_before_after_slider_resolve_image( '2026/12/old-design.jpg' ) );
		$this->assertSame( 0, playfulsparkle_before_after_slider_resolve_image( '/wp-content/uploads/2026/12/missing.jpg' ) );
	}

	public function test_rejects_external_and_malformed_urls(): void {
		$this->assertSame( 0, playfulsparkle_before_after_slider_resolve_media_url( 'ftp://example.com/uploads/before.webp' ) );
		$this->assertSame( 0, playfulsparkle_before_after_slider_resolve_media_url( 'https://user:pass@example.com/uploads/before.webp' ) );
		$this->assertSame( 0, playfulsparkle_before_after_slider_resolve_media_url( 'https://example.com/uploads/%2e%2e/before.webp' ) );
		$this->assertSame( 0, playfulsparkle_before_after_slider_resolve_media_url( 'https://example.com/uploads/before.webp?download=1' ) );
	}
}
