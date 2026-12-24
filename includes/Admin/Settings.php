<?php

namespace AIContentWriter\Admin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

/**
 * The settings class.
 *
 * @since 1.0.0
 * @package AIContentWriter\Admin
 */
class Settings {

	/**
	 * Settings constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'aicw_general_settings', array( __CLASS__, 'general_settings' ) );
		add_action( 'aicw_api_settings', array( __CLASS__, 'api_settings' ) );
		add_action( 'aicw_image_settings', array( __CLASS__, 'image_settings_fields' ) );
		add_action( 'aicw_image_settings', array( __CLASS__, 'image_generator_install_notice' ) );
	}

	/**
	 * Add general settings.
	 *
	 * @since 1.0.0
	 */
	public static function general_settings() {
		include __DIR__ . '/views/general-settings.php';
	}

	/**
	 * Add API settings.
	 *
	 * @since 1.0.0
	 */
	public static function api_settings() {
		include __DIR__ . '/views/api-settings.php';
	}

	/**
	 * Add image settings fields.
	 *
	 * @since 2.2.2
	 */
	public static function image_settings_fields() {
		include __DIR__ . '/views/image-settings.php';
	}

	/**
	 * Add Image Generator installation notice.
	 *
	 * @since 2.2.2
	 * @return void
	 */
	public static function image_generator_install_notice() {
		$plugin_slug  = 'artificial-image-generator';
		$plugin_file  = $plugin_slug . '/' . $plugin_slug . '.php';
		$is_installed = file_exists( WP_PLUGIN_DIR . '/' . $plugin_file );
		$is_active    = is_plugin_active( $plugin_file );

		if ( $is_active ) {
			return;
		}

		if ( $is_installed ) {
			$action_url = wp_nonce_url(
				admin_url( 'plugins.php?action=activate&plugin=' . urlencode( $plugin_file ) ),
				'activate-plugin_' . $plugin_file
			);
			$button_label = __( 'Activate', 'ai-content-writer' );
		} else {
			$action_url = wp_nonce_url(
				admin_url( 'update.php?action=install-plugin&plugin=' . $plugin_slug ),
				'install-plugin_' . $plugin_slug
			);
			$button_label = __( 'Install', 'ai-content-writer' );
		}
		?>

		<div class="field-group">
			<div class="field">
				<div class="aicw-image-generator">
					<div class="aicw-image-generator__content">
						<img class="aicw-image-generator__icon" src="https://ps.w.org/artificial-image-generator/assets/icon-256x256.png?rev=3527189" alt="<?php esc_attr_e( 'Image Generator icon', 'ai-content-writer' ); ?>">
						<div>
							<h2><?php esc_html_e( 'Image Generator', 'ai-content-writer' ); ?></h2>
							<p><?php esc_html_e( 'AI featured image, thumbnail and automatic image creator.', 'ai-content-writer' ); ?></p>
						</div>
					</div>
					<a href="<?php echo esc_url( $action_url ); ?>" class="button button-secondary"><?php echo esc_html( $button_label ); ?></a>
				</div>
				<p class="description"><?php echo wp_kses_post( __( 'It looks like you haven\'t installed the <strong>Image Generator</strong> plugin yet. Please install it to use the Image Generator feature. The Image Generator plugin is developed by the same team and works seamlessly with the <strong>Content Writer HPB</strong> plugin to provide you with AI-generated featured images for your content.', 'ai-content-writer' ) ); ?></p>
			</div>
		</div>
		<?php
	}
}
