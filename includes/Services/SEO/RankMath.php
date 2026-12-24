<?php

namespace AIContentWriter\Services\SEO;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Rank Math adapter.
 *
 * @since 2.4.0
 * @package AIContentWriter\Services\SEO
 */
class RankMath implements AdapterInterface {

	/**
	 * Get the adapter slug.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_slug(): string {
		return 'rank-math';
	}

	/**
	 * Get the plugin label.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_label(): string {
		return __( 'Rank Math', 'ai-content-writer' );
	}

	/**
	 * Whether Rank Math is active.
	 *
	 * @since 2.4.0
	 * @return bool
	 */
	public function is_active(): bool {
		return defined( 'RANK_MATH_VERSION' ) || class_exists( '\RankMath' );
	}

	/**
	 * Write the SEO fields into Rank Math's post meta.
	 *
	 * @param int   $post_id The post ID.
	 * @param array $seo     SEO data.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function apply( int $post_id, array $seo ): void {
		if ( ! empty( $seo['meta_title'] ) ) {
			update_post_meta( $post_id, 'rank_math_title', sanitize_text_field( $seo['meta_title'] ) );
		}

		if ( ! empty( $seo['meta_description'] ) ) {
			update_post_meta( $post_id, 'rank_math_description', sanitize_text_field( $seo['meta_description'] ) );
		}

		if ( ! empty( $seo['focus_keyword'] ) ) {
			update_post_meta( $post_id, 'rank_math_focus_keyword', sanitize_text_field( $seo['focus_keyword'] ) );
		}
	}
}
