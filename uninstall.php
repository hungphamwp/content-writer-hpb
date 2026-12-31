<?php
/**
 * Gỡ plugin: xoá khoá bí mật, cài đặt, lịch chạy của Trợ lý. Bài viết và số liệu được giữ lại.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

foreach ( array( 'hpb_tl_cai_dat', 'hpb_tl_gsc', 'hpb_tl_moc', 'hpb_tl_dem_ai', 'hpb_tl_khoa', 'hpb_tl_buoc', 'hpb_tl_yeu_cau' ) as $hpb_ten ) {
	delete_option( $hpb_ten );
}
// Các khoá này dùng chung tên với plugin gốc: còn plugin gốc trên web thì để lại cho nó.
if ( ! is_dir( WP_PLUGIN_DIR . '/ai-content-writer' ) ) {
	foreach ( array( 'aicw_gemini_api_key', 'aicw_chatgpt_api_secret_key', 'aicw_pexels_api_key', 'aicw_unsplash_api_key', 'aicw_pixabay_api_key' ) as $hpb_ten ) {
		delete_option( $hpb_ten );
	}
}
delete_transient( 'hpb_tl_gsc_the' );
wp_unschedule_hook( 'hpb_tl_nhip' );
wp_unschedule_hook( 'hpb_tl_lam_ngay' );
wp_unschedule_hook( 'hpb_tl_yc' );
wp_unschedule_hook( 'hpb_tl_anh_bu' );
