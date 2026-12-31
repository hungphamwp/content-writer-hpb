<?php

namespace AIContentWriter\Services;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * Gemini Service Class.
 *
 * Handles requests to the Google Gemini API.
 *
 * @since 1.0.0
 * @package AIContentWriter\Services
 */
class Gemini extends AbstractProvider {

	/**
	 * Gemini Base API Endpoint.
	 *
	 * @var string
	 */
	protected string $api_url = 'https://generativelanguage.googleapis.com/v1beta/';

	/**
	 * Get the provider slug.
	 *
	 * @since 2.3.0
	 * @return string
	 */
	public function get_slug(): string {
		return 'gemini';
	}

	/**
	 * Get the provider label.
	 *
	 * @since 2.3.0
	 * @return string
	 */
	public function get_label(): string {
		return __( 'Gemini', 'ai-content-writer' );
	}

	/**
	 * Option name that stores the API key.
	 *
	 * @since 2.3.0
	 * @return string
	 */
	protected function get_api_key_option(): string {
		return 'aicw_gemini_api_key';
	}

	/**
	 * Option name that stores the selected model.
	 *
	 * @since 2.3.0
	 * @return string
	 */
	protected function get_model_option(): string {
		return 'aicw_gemini_ai_model';
	}

	/**
	 * Model used when no model option is saved.
	 *
	 * @since 2.3.0
	 * @return string
	 */
	protected function get_fallback_model(): string {
		$co = self::chon_model( array_keys( (array) get_option( 'aicw_gemini_models', array() ) ) );
		return $co ? $co[0] : 'models/gemini-flash-latest';
	}

	/**
	 * HPB: xếp model theo thứ tự nên dùng, Flash mới nhất trước, rồi Flash-Lite. Bản Pro không có mức miễn phí nên không tự chọn.
	 *
	 * @param string[] $ten Tên model khoá này dùng được.
	 * @return string[]
	 */
	public static function chon_model( array $ten ): array {
		$ten = array_filter( $ten, static function ( $t ) {
			return preg_match( '#^models/gemini-\d+(\.\d+)?-flash(-lite)?$#', (string) $t );
		} );
		usort( $ten, static function ( $a, $b ) {
			$nhe = (int) ( false !== strpos( $a, '-lite' ) ) - (int) ( false !== strpos( $b, '-lite' ) );
			return $nhe ? $nhe : version_compare( preg_replace( '/[^\d.]/', '', $b ), preg_replace( '/[^\d.]/', '', $a ) );
		} );
		return $ten;
	}

	/**
	 * Request headers carrying the provider credentials.
	 *
	 * @since 2.3.0
	 * @return array
	 */
	protected function get_auth_headers(): array {
		return array( 'x-goog-api-key' => $this->api_key );
	}

	/**
	 * Fetch available Gemini models dynamically.
	 *
	 * @param bool $force Bypass the cached model list.
	 *
	 * @since 1.0.0
	 * @return array|\WP_Error List of models.
	 */
	public function get_models( bool $force = false ) {
		$cache_key = 'aicw_gemini_models_' . md5( $this->api_key );
		$cached    = $force ? false : get_transient( $cache_key );

		if ( false !== $cached ) {
			return $cached;
		}

		$response = $this->get_request( 'models' );

		if ( isset( $response['error'] ) ) {
			return new \WP_Error(
				'aicw_gemini_api_error',
				$this->get_response_error( $response, esc_html__( 'API key not valid. Please pass a valid API key.', 'ai-content-writer' ) )
			);
		}

		if ( empty( $response['models'] ) ) {
			return new \WP_Error(
				'aicw_gemini_no_models',
				esc_html__( 'No models found or API key not valid. Please pass a valid API key.', 'ai-content-writer' )
			);
		}

		$models         = array();

		foreach ( $response['models'] as $model ) {
			if ( ! isset( $model['name'] ) ) {
				continue;
			}

			// HPB: nhận theo mẫu tên để bản Gemini mới ra là dùng được ngay, không phải sửa plugin.
			if ( ! preg_match( '#^models/gemini-(\d+(\.\d+)?-(flash|flash-lite|pro)|(flash|flash-lite|pro)-latest)$#', $model['name'] ) ) {
				continue;
			}

			$model_id     = sanitize_text_field( $model['name'] );
			$display_name = $model['displayName'] ?? $model_id;

			$models[ $model_id ] = esc_html( $display_name );
		}

		// Update the option to store the models for the settings page.
		update_option( 'aicw_gemini_models', $models );

		// Cache for 24 hours.
		set_transient( $cache_key, $models, DAY_IN_SECONDS );

		return $models;
	}

	/**
	 * Generate text for a prompt and return the plain text output.
	 *
	 * @param string $prompt The user prompt.
	 * @param array  $args   Optional. `model`, `system`, `timeout`, `json` (bool — force a JSON object response).
	 *
	 * @since 2.3.0
	 * @return string|\WP_Error The generated text or WP_Error on failure.
	 */
	public function generate( string $prompt, array $args = array() ) {
		if ( ! $this->is_configured() ) {
			return $this->not_configured_error();
		}

		$model = ! empty( $args['model'] ) ? (string) $args['model'] : $this->get_default_model();

		// The API expects the fully-qualified model name.
		if ( 0 !== strpos( $model, 'models/' ) ) {
			$model = 'models/' . $model;
		}

		$data = array(
			'contents' => array(
				array(
					'role'  => 'user',
					'parts' => array(
						array( 'text' => $prompt ),
					),
				),
			),
		);

		if ( ! empty( $args['system'] ) ) {
			$data['systemInstruction'] = array(
				'parts' => array(
					array( 'text' => (string) $args['system'] ),
				),
			);
		}

		// Enforce a JSON object response at the API level.
		if ( ! empty( $args['json'] ) ) {
			$data['generationConfig']['responseMimeType'] = 'application/json';
		}

		$timeout  = ! empty( $args['timeout'] ) ? absint( $args['timeout'] ) : 300;
		// HPB: model hết hạn mức, quá tải hoặc đã bị Google ngừng thì tự đổi sang model khác, người dùng không phải làm gì.
		$khac = array_diff( self::chon_model( array_keys( (array) get_option( 'aicw_gemini_models', array() ) ) ), array( $model ) );
		$lite = array_values( preg_grep( '/-lite$/', $khac ) );
		$thu  = array_unique( array_merge( array( $model ), array_slice( $khac, 0, 1 ), array_slice( $lite, 0, 1 ), array( 'models/gemini-flash-latest' ) ) );
		foreach ( $thu as $ten ) {
			$response = $this->post_request( $ten . ':generateContent', $data, $timeout );
			$chu      = '';
			foreach ( $response['candidates'][0]['content']['parts'] ?? array() as $phan ) {
				$chu .= empty( $phan['thought'] ) ? (string) ( $phan['text'] ?? '' ) : '';
			}
			if ( '' !== $chu ) {
				return $chu;
			}
			$ma = is_array( $response['error'] ?? null ) ? (int) ( $response['error']['code'] ?? 0 ) : 0;
			if ( ! in_array( $ma, array( 404, 429, 500, 503 ), true ) ) {
				break;
			}
		}

		return new \WP_Error( 'aicw_gemini_generate_error', $this->get_response_error( $response ) );
	}

	/**
	 * Generate text using a Gemini model and return the raw API response.
	 *
	 * @param string $model  The model ID (e.g., models/gemini-2.5-flash).
	 * @param string $prompt The user prompt.
	 *
	 * @since  1.0.0
	 * @return array|\WP_Error Response or WP_Error.
	 */
	public function generate_text( string $model, string $prompt ) {
		if ( empty( $model ) ) {
			return new \WP_Error( 'aicw_gemini_invalid_model', 'Model ID is required.' );
		}

		$data = array(
			'contents' => array(
				array(
					'parts' => array(
						array( 'text' => $prompt ),
					),
				),
			),
		);

		$response = $this->post_request( $model . ':generateContent', $data );

		if ( isset( $response['error'] ) && is_string( $response['error'] ) ) {
			return new \WP_Error( 'aicw_gemini_generate_error', $response['error'] );
		}

		return $response;
	}
}
