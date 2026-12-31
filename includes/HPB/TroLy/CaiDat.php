<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Cài đặt của Trợ lý. Khoá bí mật (Telegram, Search Console) được mã hoá trước khi lưu.
 */
class CaiDat {

	const OPTION = 'hpb_tl_cai_dat';
	const BI_MAT = array( 'tg_token', 'gsc_json' );

	public static function mac_dinh() {
		return array(
			'bat'         => 0,
			'da_thiet_lap' => 0,
			'ho_so'       => '',
			'khach'       => '',
			'loi_moi'     => '',
			'ngon_ngu'    => 'Vietnamese',
			'bai_tuan'    => 3,
			'gio'         => 8,
			'che_do'      => 'duyet',
			'o_dang'      => '',
			'diem_dat'    => 80,
			'lam_moi'     => 1,
			'tran_ai'     => 20,
			'tac_gia'     => 0,
			'chuyen_muc'  => 0,
			'do_luong'    => 1,
			'indexnow'    => 0,
			'email'       => '',
			'tg_token'    => '',
			'tg_chat'     => '',
			'tg_bot'      => '',
			'tg_ma'       => '',
			'tg_bi_mat'   => '',
			'gsc_json'    => '',
			'gsc_site'    => '',
			'mcp_hash'    => '',
			'mcp_user'    => 0,
			'mcp_quyen'   => 'nhap',
		);
	}

	public static function tat_ca() {
		return wp_parse_args( (array) get_option( self::OPTION, array() ), self::mac_dinh() );
	}

	public static function lay( $khoa ) {
		$tat_ca  = self::tat_ca();
		$gia_tri = isset( $tat_ca[ $khoa ] ) ? $tat_ca[ $khoa ] : null;
		return in_array( $khoa, self::BI_MAT, true ) ? self::giai_ma( (string) $gia_tri ) : $gia_tri;
	}

	/**
	 * Lưu các khoá hợp lệ, bỏ qua khoá lạ.
	 */
	public static function luu( array $moi ) {
		$tat_ca = self::tat_ca();
		foreach ( $moi as $khoa => $gia_tri ) {
			if ( array_key_exists( $khoa, self::mac_dinh() ) ) {
				$tat_ca[ $khoa ] = in_array( $khoa, self::BI_MAT, true ) ? self::ma_hoa( (string) $gia_tri ) : $gia_tri;
			}
		}
		update_option( self::OPTION, $tat_ca, true );
	}

	/**
	 * Làm sạch dữ liệu người dùng nhập từ form.
	 */
	public static function lam_sach( array $vao ) {
		$ra = array();
		foreach ( array( 'ho_so', 'khach', 'loi_moi' ) as $k ) {
			if ( isset( $vao[ $k ] ) ) {
				$ra[ $k ] = mb_substr( sanitize_textarea_field( $vao[ $k ] ), 0, 6000 );
			}
		}
		$so = array(
			'bai_tuan' => array( 1, 7 ),
			'gio'      => array( 0, 23 ),
			'diem_dat' => array( 60, 95 ),
			'tran_ai'  => array( 3, 200 ),
		);
		foreach ( $so as $k => $khoang ) {
			if ( isset( $vao[ $k ] ) ) {
				$ra[ $k ] = max( $khoang[0], min( $khoang[1], (int) $vao[ $k ] ) );
			}
		}
		foreach ( array( 'lam_moi', 'do_luong', 'indexnow' ) as $k ) {
			if ( isset( $vao[ $k ] ) ) {
				$ra[ $k ] = empty( $vao[ $k ] ) ? 0 : 1;
			}
		}
		if ( isset( $vao['che_do'] ) ) {
			$ra['che_do'] = 'tu_dong' === $vao['che_do'] ? 'tu_dong' : 'duyet';
		}
		if ( isset( $vao['ngon_ngu'] ) && array_key_exists( $vao['ngon_ngu'], aicw_get_languages() ) ) {
			$ra['ngon_ngu'] = $vao['ngon_ngu'];
		}
		if ( isset( $vao['tac_gia'] ) ) {
			$ra['tac_gia'] = user_can( (int) $vao['tac_gia'], 'edit_posts' ) ? (int) $vao['tac_gia'] : 0;
		}
		if ( isset( $vao['chuyen_muc'] ) ) {
			$ra['chuyen_muc'] = term_exists( (int) $vao['chuyen_muc'], 'category' ) ? (int) $vao['chuyen_muc'] : 0;
		}
		if ( isset( $vao['email'] ) ) {
			$ra['email'] = sanitize_email( $vao['email'] );
		}
		return $ra;
	}

	private static function khoa() {
		return hash( 'sha256', wp_salt( 'auth' ) . 'hpb-tro-ly', true );
	}

	private static function ma_hoa( $chu ) {
		if ( '' === $chu || ! function_exists( 'openssl_encrypt' ) ) {
			return $chu;
		}
		$iv  = random_bytes( 12 );
		$the = '';
		$ma  = openssl_encrypt( $chu, 'aes-256-gcm', self::khoa(), OPENSSL_RAW_DATA, $iv, $the );
		return 'mh1:' . base64_encode( $iv . $the . $ma ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	private static function giai_ma( $chu ) {
		if ( 0 !== strpos( $chu, 'mh1:' ) ) {
			return $chu;
		}
		$tho = base64_decode( substr( $chu, 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( ! $tho || strlen( $tho ) < 29 ) {
			return '';
		}
		$ra = openssl_decrypt( substr( $tho, 28 ), 'aes-256-gcm', self::khoa(), OPENSSL_RAW_DATA, substr( $tho, 0, 12 ), substr( $tho, 12, 16 ) );
		return false === $ra ? '' : $ra;
	}
}
