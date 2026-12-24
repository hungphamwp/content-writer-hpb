<?php
/**
 * Plugin Name:       Content Writer HPB
 * Plugin URI:        https://github.com/hungphamwp/content-writer-hpb
 * Description:       Công cụ viết bài tự động bằng AI (ChatGPT, Gemini) do HPB Media tuỳ biến — tạo nội dung chuẩn SEO, tự đăng bài theo lịch.
 * Version:           2.4.10
 * Requires at least: 5.3
 * Requires PHP:      7.4
 * Tested up to:      7.1
 * Author:            HPB Media
 * Author URI:        https://hmarketing.vn/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       ai-content-writer
 * Domain Path:       /languages
 *
 * @package AIContentWriter
 *
 * Tuỳ biến từ AI Content Writer 2.4.9 của BeautifulPlugins (GPL v2 or later),
 * https://wordpress.org/plugins/ai-content-writer/ — HPB Media sửa đổi năm 2026, xem README.md.
 */

use AIContentWriter\Plugin;

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.

// HPB: giao diện plugin luôn dùng tiếng Việt, không phụ thuộc ngôn ngữ của site.
add_filter(
	'plugin_locale',
	function ( $locale, $domain ) {
		return 'ai-content-writer' === $domain ? 'vi' : $locale;
	},
	10,
	2
);
add_action(
	'init',
	function () {
		// Nạp thẳng bản dịch tiếng Việt vào ngôn ngữ hiện tại: từ WordPress 6.7, load_plugin_textdomain() không còn theo filter plugin_locale.
		load_textdomain( 'ai-content-writer', __DIR__ . '/languages/ai-content-writer-vi.mo', determine_locale() );
	},
	1
);
add_filter(
	'load_script_translation_file',
	function ( $file, $handle, $domain ) {
		if ( 'ai-content-writer' === $domain && 'aicw-block-editor' === $handle ) {
			return __DIR__ . '/languages/ai-content-writer-vi-' . md5( 'assets/js/block-editor.js' ) . '.json';
		}
		return $file;
	},
	10,
	3
);

// Autoload optimized classes.
require_once __DIR__ . '/vendor/autoload.php';

/**
 * Get the plugin instance.
 *
 * @since 1.0.0
 * @return Plugin The plugin instance.
 */
function ai_content_writer() {
	return Plugin::create( __FILE__, '2.4.10' );
}

// Initialize the plugin.
ai_content_writer();
