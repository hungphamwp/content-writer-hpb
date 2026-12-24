<?php

namespace AIContentWriter;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Class Frontend.
 *
 * Minimal frontend output: a meta-description fallback for AI-generated posts
 * on sites that run no SEO plugin. Stays silent whenever a supported SEO
 * plugin is active (that plugin owns the head output) or the option is off.
 *
 * @since 2.4.0
 * @package AIContentWriter
 */
class Frontend {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'wp_head', array( $this, 'output_meta_description' ), 1 );
	}

	/**
	 * Print the meta description for singular AI-generated content.
	 *
	 * @since 2.4.0
	 * @return void
	 */
	public function output_meta_description() {
		if ( ! is_singular() ) {
			return;
		}

		if ( 'yes' !== get_option( 'aicw_output_meta_description', 'yes' ) ) {
			return;
		}

		// A dedicated SEO plugin owns the head output — never double-emit.
		if ( aicw_get_active_seo_adapter() ) {
			return;
		}

		$post_id = get_queried_object_id();
		$seo     = get_post_meta( $post_id, '_aicw_seo', true );

		$description = ! empty( $seo['meta_description'] ) ? $seo['meta_description'] : '';

		if ( '' === $description ) {
			$description = get_the_excerpt( $post_id );
		}

		if ( '' === trim( (string) $description ) ) {
			return;
		}

		printf( '<meta name="description" content="%s" />' . "\n", esc_attr( wp_strip_all_tags( $description ) ) );
	}
}
