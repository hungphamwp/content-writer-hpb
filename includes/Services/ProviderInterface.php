<?php

namespace AIContentWriter\Services;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Common contract for AI text-generation providers.
 *
 * Register additional providers through the `aicw_ai_providers` filter and
 * resolve instances with aicw_get_ai_provider().
 *
 * @since 2.3.0
 * @package AIContentWriter\Services
 */
interface ProviderInterface {

	/**
	 * Get the unique provider slug (e.g. `gemini`, `chatgpt`).
	 *
	 * @since 2.3.0
	 * @return string
	 */
	public function get_slug(): string;

	/**
	 * Get the human-readable provider label.
	 *
	 * @since 2.3.0
	 * @return string
	 */
	public function get_label(): string;

	/**
	 * Whether the provider has the credentials required to make API calls.
	 *
	 * @since 2.3.0
	 * @return bool
	 */
	public function is_configured(): bool;

	/**
	 * Get the model used when no explicit model is passed to generate().
	 *
	 * @since 2.3.0
	 * @return string
	 */
	public function get_default_model(): string;

	/**
	 * Fetch the list of selectable models.
	 *
	 * @param bool $force Bypass the cached model list.
	 *
	 * @since 2.3.0
	 * @return array|\WP_Error Model ID => label map, or WP_Error on failure.
	 */
	public function get_models( bool $force = false );

	/**
	 * Generate text for a prompt and return the plain text output.
	 *
	 * Supported $args keys (providers may ignore what they don't support):
	 * `model`, `system`, `max_tokens`, `temperature`, `timeout`.
	 *
	 * @param string $prompt The user prompt.
	 * @param array  $args   Optional generation arguments.
	 *
	 * @since 2.3.0
	 * @return string|\WP_Error The generated text or WP_Error on failure.
	 */
	public function generate( string $prompt, array $args = array() );
}
