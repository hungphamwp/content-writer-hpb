<?php

namespace AIContentWriter\Services\SEO;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * All in One SEO (v4) adapter.
 *
 * @since 2.4.0
 * @package AIContentWriter\Services\SEO
 */
class AIOSEO implements AdapterInterface {

	/**
	 * Get the adapter slug.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_slug(): string {
		return 'aioseo';
	}

	/**
	 * Get the plugin label.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_label(): string {
		return __( 'All in One SEO', 'ai-content-writer' );
	}

	/**
	 * Whether All in One SEO is active.
	 *
	 * @since 2.4.0
	 * @return bool
	 */
	public function is_active(): bool {
		return defined( 'AIOSEO_VERSION' ) || function_exists( 'aioseo' );
	}

	/**
	 * Write the SEO fields through AIOSEO's post model (its own DB table).
	 *
	 * Falls back to the `_aioseo_*` post meta keys, which AIOSEO imports.
	 *
	 * @param int   $post_id The post ID.
	 * @param array $seo     SEO data.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function apply( int $post_id, array $seo ): void {
		$data = array();

		if ( ! empty( $seo['meta_title'] ) ) {
			$data['title'] = sanitize_text_field( $seo['meta_title'] );
			update_post_meta( $post_id, '_aioseo_title', $data['title'] );
		}

		if ( ! empty( $seo['meta_description'] ) ) {
			$data['description'] = sanitize_text_field( $seo['meta_description'] );
			update_post_meta( $post_id, '_aioseo_description', $data['description'] );
		}

		if ( ! empty( $seo['focus_keyword'] ) ) {
			$data['keyphrases'] = wp_json_encode(
				array(
					'focus'      => array( 'keyphrase' => sanitize_text_field( $seo['focus_keyword'] ) ),
					'additional' => array(),
				)
			);
		}

		if ( empty( $data ) ) {
			return;
		}

		// Preferred path: AIOSEO v4 stores post SEO data in its own table.
		if ( class_exists( '\AIOSEO\Plugin\Common\Models\Post' ) && method_exists( '\AIOSEO\Plugin\Common\Models\Post', 'savePost' ) ) {
			try {
				\AIOSEO\Plugin\Common\Models\Post::savePost( $post_id, $data );
			} catch ( \Throwable $e ) {
				// The meta fallback written above still lets AIOSEO import the values.
				unset( $e );
			}
		}
	}
}
