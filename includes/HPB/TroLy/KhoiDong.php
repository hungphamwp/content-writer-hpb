<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Nối các phần của Trợ lý vào WordPress.
 */
class KhoiDong {

	const BAN_BANG = '1';

	public function __construct() {
		add_action( 'init', array( $this, 'dang_ky' ), 5 );
		add_action( 'rest_api_init', array( $this, 'duong_dan' ) );
		add_action( 'wp_abilities_api_categories_init', array( Mcp::class, 'nhom_abilities' ) );
		add_action( 'wp_abilities_api_init', array( Mcp::class, 'abilities' ) );
		new Nhip();
		new YeuCau();
		add_action( Anh::BU, array( Anh::class, 'bu' ), 10, 2 );
		new SoLieu();
		if ( is_admin() ) {
			new Trang();
		}
	}

	public function dang_ky() {
		foreach ( array( Viec::LOAI, NhatKy::LOAI ) as $loai ) {
			register_post_type( $loai, array( 'public' => false, 'show_ui' => false, 'show_in_rest' => false, 'supports' => array( 'title' ), 'can_export' => false ) );
		}
		if ( self::BAN_BANG !== get_option( 'hpb_tl_ban_bang' ) ) {
			SoLieu::tao_bang();
			update_option( 'hpb_tl_ban_bang', self::BAN_BANG );
		}
	}

	public function duong_dan() {
		// 3 địa chỉ này tự kiểm quyền bên trong: số liệu ẩn danh, mã bí mật Telegram, khoá MCP.
		$mo = array( 'permission_callback' => '__return_true' );
		register_rest_route( 'hpb-tl/v1', '/do', array( 'methods' => 'POST', 'callback' => array( SoLieu::class, 'nhan' ) ) + $mo );
		register_rest_route( 'hpb-tl/v1', '/telegram', array( 'methods' => 'POST', 'callback' => array( Telegram::class, 'nhan' ) ) + $mo );
		register_rest_route( 'hpb-tl/v1', '/mcp', array( 'methods' => array( 'GET', 'POST', 'DELETE' ), 'callback' => array( Mcp::class, 'nhan' ) ) + $mo );
	}
}
