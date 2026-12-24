<?php
/**
 * API Settings View.
 *
 * @since 1.0.0
 * @package AIContentWriter\Admin\Views
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
?>
<div class="field-group field-section">
	<h3><?php esc_html_e( 'Gemini API', 'ai-content-writer' ); ?></h3>
	<p><?php esc_html_e( 'Configure the Gemini API settings to generation AI content using Google\'s Gemini.', 'ai-content-writer' ); ?></p>
</div>
<div class="field-group">
	<div class="field-label">
		<label for="aicw_gemini_api_key"><strong><?php esc_html_e( 'Gemini API Key:', 'ai-content-writer' ); ?></strong></label>
	</div>
	<div class="field">
		<input type="text" name="aicw_gemini_api_key" id="aicw_gemini_api_key" class="regular-text" value="<?php echo esc_attr( aicw_mask_api_key( get_option( 'aicw_gemini_api_key' ) ) ); ?>" autocomplete="off" />
		<button type="button" class="button aicw-test-connection" data-provider="gemini"><?php esc_html_e( 'Test Connection', 'ai-content-writer' ); ?></button>
		<p class="description"><?php esc_html_e( 'Enter your Gemini API key. For security, only the last characters of the saved key are shown — paste a new key to replace it.', 'ai-content-writer' ); ?></p>
	</div>
</div>
<div class="field-group">
	<div class="field-label">
		<label for="aicw_gemini_ai_model"><strong><?php esc_html_e( 'Gemini AI Model:', 'ai-content-writer' ); ?></strong></label>
	</div>
	<div class="field">
		<select name="aicw_gemini_ai_model" id="aicw_gemini_ai_model" class="regular-text">
			<?php foreach ( get_option( 'aicw_gemini_models', array() ) as $key => $value ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( get_option( 'aicw_gemini_ai_model' ), $key ); ?>><?php echo esc_html( $value ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Select the Gemini AI model. Make sure the API key saved above is valid to load the models.', 'ai-content-writer' ); ?></p>
	</div>
</div>

<div class="field-group field-section">
	<h3><?php esc_html_e( 'ChatGPT API', 'ai-content-writer' ); ?></h3>
	<p><?php esc_html_e( 'Configure the ChatGPT API settings to generation AI content using OpenAI\'s ChatGPT.', 'ai-content-writer' ); ?></p>
</div>
<div class="field-group">
	<div class="field-label">
		<label for="aicw_chatgpt_api_secret_key"><strong><?php esc_html_e( 'ChatGPT API Secret Key:', 'ai-content-writer' ); ?></strong></label>
	</div>
	<div class="field">
		<input type="text" name="aicw_chatgpt_api_secret_key" id="aicw_chatgpt_api_secret_key" class="regular-text" value="<?php echo esc_attr( aicw_mask_api_key( get_option( 'aicw_chatgpt_api_secret_key' ) ) ); ?>" autocomplete="off" />
		<button type="button" class="button aicw-test-connection" data-provider="chatgpt"><?php esc_html_e( 'Test Connection', 'ai-content-writer' ); ?></button>
		<p class="description"><?php esc_html_e( 'Enter your ChatGPT API secret key. For security, only the last characters of the saved key are shown — paste a new key to replace it.', 'ai-content-writer' ); ?></p>
	</div>
</div>
<div class="field-group">
	<div class="field-label">
		<label for="aicw_chatgpt_ai_model"><strong><?php esc_html_e( 'ChatGPT AI Model:', 'ai-content-writer' ); ?></strong></label>
	</div>
	<div class="field">
		<select name="aicw_chatgpt_ai_model" id="aicw_chatgpt_ai_model" class="regular-text">
			<?php foreach ( get_option( 'aicw_chatgpt_models', array() ) as $key => $value ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( get_option( 'aicw_chatgpt_ai_model' ), $key ); ?>><?php echo esc_html( $value ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Select the ChatGPT AI model to generate content. Make sure the API key saved above is valid to load the models.', 'ai-content-writer' ); ?></p>
	</div>
</div>
<div class="field-group field-section">
	<h3><?php esc_html_e( 'Image Settings', 'ai-content-writer' ); ?></h3>
	<p><?php esc_html_e( 'The following options are the image settings for the Content Writer HPB plugin.', 'ai-content-writer' ); ?></p>
</div>
<div class="field-group">
	<div class="field-label">
		<label for="aicw_image_source"><strong><?php esc_html_e( 'Image Source:', 'ai-content-writer' ); ?></strong></label>
	</div>
	<div class="field">
		<select name="aicw_image_source" id="aicw_image_source" class="regular-text">
			<?php foreach ( aicw_get_image_sources() as $aicw_source_slug => $aicw_source_label ) : ?>
				<option value="<?php echo esc_attr( $aicw_source_slug ); ?>" <?php selected( get_option( 'aicw_image_source', 'pexels' ), $aicw_source_slug ); ?>><?php echo esc_html( $aicw_source_label ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Select the stock photo service used for featured images. Add the matching API key below.', 'ai-content-writer' ); ?></p>
	</div>
</div>
<div class="field-group">
	<div class="field-label">
		<label for="aicw_pexels_api_key"><strong><?php esc_html_e( 'Pexels API Key:', 'ai-content-writer' ); ?></strong></label>
	</div>
	<div class="field">
		<input type="text" name="aicw_pexels_api_key" id="aicw_pexels_api_key" class="regular-text" value="<?php echo esc_attr( aicw_mask_api_key( get_option( 'aicw_pexels_api_key' ) ) ); ?>" autocomplete="off"/>
		<button type="button" class="button aicw-test-connection" data-provider="pexels"><?php esc_html_e( 'Test Connection', 'ai-content-writer' ); ?></button>
		<p class="description"><?php esc_html_e( 'Enter your Pexels API key. This key is required to generate thumbnails images for the AI generated content.', 'ai-content-writer' ); ?></p>
	</div>
</div>
<div class="field-group">
	<div class="field-label">
		<label for="aicw_unsplash_api_key"><strong><?php esc_html_e( 'Unsplash Access Key:', 'ai-content-writer' ); ?></strong></label>
	</div>
	<div class="field">
		<input type="text" name="aicw_unsplash_api_key" id="aicw_unsplash_api_key" class="regular-text" value="<?php echo esc_attr( aicw_mask_api_key( get_option( 'aicw_unsplash_api_key' ) ) ); ?>" autocomplete="off"/>
		<button type="button" class="button aicw-test-connection" data-provider="unsplash"><?php esc_html_e( 'Test Connection', 'ai-content-writer' ); ?></button>
		<p class="description"><?php esc_html_e( 'Enter your Unsplash access key to use Unsplash as the image source.', 'ai-content-writer' ); ?></p>
	</div>
</div>
<div class="field-group">
	<div class="field-label">
		<label for="aicw_pixabay_api_key"><strong><?php esc_html_e( 'Pixabay API Key:', 'ai-content-writer' ); ?></strong></label>
	</div>
	<div class="field">
		<input type="text" name="aicw_pixabay_api_key" id="aicw_pixabay_api_key" class="regular-text" value="<?php echo esc_attr( aicw_mask_api_key( get_option( 'aicw_pixabay_api_key' ) ) ); ?>" autocomplete="off"/>
		<button type="button" class="button aicw-test-connection" data-provider="pixabay"><?php esc_html_e( 'Test Connection', 'ai-content-writer' ); ?></button>
		<p class="description"><?php esc_html_e( 'Enter your Pixabay API key to use Pixabay as the image source.', 'ai-content-writer' ); ?></p>
	</div>
</div>
