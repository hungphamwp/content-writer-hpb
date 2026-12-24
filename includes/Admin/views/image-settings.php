<?php
/**
 * Image Generation Settings View.
 *
 * @since 2.2.2
 * @package AIContentWriter\Admin\Views
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
?>
<div class="field-group field-section">
	<h3><?php esc_html_e( 'Image Settings', 'ai-content-writer' ); ?></h3>
	<p><?php esc_html_e( 'The following options are the image generation settings for the Content Writer HPB.', 'ai-content-writer' ); ?></p>
</div>
<div class="field-group">
	<div class="field-label">
		<strong><?php esc_html_e( 'Enable:', 'ai-content-writer' ); ?></strong>
	</div>
	<div class="field">
		<label for="aicw_enable_img_generation">
			<input name="aicw_enable_img_generation" id="aicw_enable_img_generation" type="checkbox" value="yes" <?php checked( get_option( 'aicw_enable_img_generation' ), 'yes' ); ?> <?php disabled( ! defined( 'AIMG_VERSION' ), true ); ?> />
			<?php esc_html_e( 'Enable Image Generation', 'ai-content-writer' ); ?>
		</label>
		<p class="description"><?php esc_html_e( 'Enable to activate the thumbnail image generation feature. AI generated content will have a featured image. This feature may requires the "Image Generator" plugin.', 'ai-content-writer' ); ?></p>
	</div>
</div>
