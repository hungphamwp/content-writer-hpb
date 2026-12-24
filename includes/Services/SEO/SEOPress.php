<?php

namespace AIContentWriter\Services\SEO;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * SEOPress adapter.
 *
 * @since 2.4.0
 * @package AIContentWriter\Services\SEO
 */
class SEOPress implements AdapterInterface {

	/**
	 * Get the adapter slug.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_slug(): string {
		return 'seopress';
	}

	/**
	 * Get the plugin label.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_label(): string {
		return __( 'SEOPress', 'ai-content-writer' );
	}

	/**
	 * Whether SEOPress is active.
	 *
	 * @since 2.4.0
	 * @return bool
	 */
	public function is_active(): bool {
		return defined( 'SEOPRESS_VERSION' );
	}

	/**
	 * Write the SEO fields into SEOPress's post meta.
	 *
	 * @param int   $post_id The post ID.
	 * @param array $seo     SEO data.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function apply( int $post_id, array $seo ): void {
		if ( ! empty( $seo['meta_title'] ) ) {
			update_post_meta( $post_id, '_seopress_titles_title', sanitize_text_field( $seo['meta_title'] ) );
		}

		if ( ! empty( $seo['meta_description'] ) ) {
			update_post_meta( $post_id, '_seopress_titles_desc', sanitize_text_field( $seo['meta_description'] ) );
		}

		if ( ! empty( $seo['focus_keyword'] ) ) {
			update_post_meta( $post_id, '_seopress_analysis_target_kw', sanitize_text_field( $seo['focus_keyword'] ) );
		}
	}
}
