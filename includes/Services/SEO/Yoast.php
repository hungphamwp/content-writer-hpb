<?php

namespace AIContentWriter\Services\SEO;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Yoast SEO adapter.
 *
 * @since 2.4.0
 * @package AIContentWriter\Services\SEO
 */
class Yoast implements AdapterInterface {

	/**
	 * Get the adapter slug.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_slug(): string {
		return 'yoast';
	}

	/**
	 * Get the plugin label.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_label(): string {
		return __( 'Yoast SEO', 'ai-content-writer' );
	}

	/**
	 * Whether Yoast SEO is active.
	 *
	 * @since 2.4.0
	 * @return bool
	 */
	public function is_active(): bool {
		return defined( 'WPSEO_VERSION' );
	}

	/**
	 * Write the SEO fields into Yoast's post meta.
	 *
	 * @param int   $post_id The post ID.
	 * @param array $seo     SEO data.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function apply( int $post_id, array $seo ): void {
		if ( ! empty( $seo['meta_title'] ) ) {
			update_post_meta( $post_id, '_yoast_wpseo_title', sanitize_text_field( $seo['meta_title'] ) );
		}

		if ( ! empty( $seo['meta_description'] ) ) {
			update_post_meta( $post_id, '_yoast_wpseo_metadesc', sanitize_text_field( $seo['meta_description'] ) );
		}

		if ( ! empty( $seo['focus_keyword'] ) ) {
			update_post_meta( $post_id, '_yoast_wpseo_focuskw', sanitize_text_field( $seo['focus_keyword'] ) );
		}
	}
}
