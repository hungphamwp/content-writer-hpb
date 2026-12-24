<?php

namespace AIContentWriter\Services\SEO;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Contract for SEO plugin adapters.
 *
 * An adapter writes the AI-generated SEO fields (meta title, meta description,
 * focus keyword) into the storage of a specific SEO plugin so the data shows
 * up natively in that plugin's UI and frontend output.
 *
 * Register additional adapters through the `aicw_seo_adapters` filter and
 * resolve the active one with aicw_get_active_seo_adapter().
 *
 * @since 2.4.0
 * @package AIContentWriter\Services\SEO
 */
interface AdapterInterface {

	/**
	 * Get the unique adapter slug (e.g. `yoast`, `rank-math`).
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_slug(): string;

	/**
	 * Get the human-readable plugin label.
	 *
	 * @since 2.4.0
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * Whether the SEO plugin this adapter targets is active on the site.
	 *
	 * @since 2.4.0
	 * @return bool
	 */
	public function is_active(): bool;

	/**
	 * Write the SEO fields for a post.
	 *
	 * @param int   $post_id The post ID.
	 * @param array $seo     SEO data: `meta_title`, `meta_description`, `focus_keyword`.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function apply( int $post_id, array $seo ): void;
}
