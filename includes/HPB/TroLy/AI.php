<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Gọi AI có trần số lượt mỗi ngày để không phát sinh chi phí ngoài ý muốn.
 */
class AI {

	const DEM = 'hpb_tl_dem_ai';

	public static function san_sang() {
		$ai = aicw_get_ai_provider( get_option( 'aicw_provider', 'gemini' ) );
		return $ai && $ai->is_configured();
	}

	public static function da_dung() {
		$dem = get_option( self::DEM, array() );
		return isset( $dem['ngay'], $dem['so'] ) && wp_date( 'Y-m-d' ) === $dem['ngay'] ? (int) $dem['so'] : 0;
	}

	/**
	 * @return string|\WP_Error
	 */
	public static function goi( $lenh, $vai_tro = '', $toi_da = 8000, $nhiet = 0.6 ) {
		$ai = aicw_get_ai_provider( get_option( 'aicw_provider', 'gemini' ) );
		if ( ! $ai || ! $ai->is_configured() ) {
			return new \WP_Error( 'hpb_tl_chua_co_khoa', 'Chưa có khoá API AI. Thêm khoá trong Cài đặt, hoặc nối Claude qua MCP để Claude viết thay.' );
		}
		$da_dung = self::da_dung();
		if ( $da_dung >= (int) CaiDat::lay( 'tran_ai' ) ) {
			return new \WP_Error( 'hpb_tl_het_luot', 'Đã dùng hết số lượt gọi AI cho phép trong hôm nay. Trợ lý sẽ làm tiếp vào ngày mai.' );
		}
		update_option( self::DEM, array( 'ngay' => wp_date( 'Y-m-d' ), 'so' => $da_dung + 1 ), false );

		$ra = $ai->generate(
			$lenh,
			array(
				'system'      => $vai_tro ? $vai_tro : 'You are a careful content strategist and editor for a small business website. Never invent facts.',
				'max_tokens'  => $toi_da,
				'temperature' => $nhiet,
				'json'        => true,
			)
		);
		if ( ! is_wp_error( $ra ) && '' === trim( (string) $ra ) ) {
			return new \WP_Error( 'hpb_tl_ai_rong', 'AI trả về nội dung rỗng.' );
		}
		return $ra;
	}

	/**
	 * @return array|\WP_Error
	 */
	public static function goi_json( $lenh, $vai_tro = '', $toi_da = 8000, $nhiet = 0.4 ) {
		$ra = self::goi( $lenh, $vai_tro, $toi_da, $nhiet );
		if ( is_wp_error( $ra ) ) {
			return $ra;
		}
		$dau  = strpos( $ra, '{' );
		$cuoi = strrpos( $ra, '}' );
		$du   = false !== $dau && false !== $cuoi ? json_decode( substr( $ra, $dau, $cuoi - $dau + 1 ), true ) : null;
		return is_array( $du ) ? $du : new \WP_Error( 'hpb_tl_sai_json', 'AI trả về dữ liệu không đọc được. Trợ lý sẽ thử lại ở lượt sau.' );
	}

	/**
	 * Hồ sơ doanh nghiệp: nguồn sự thật duy nhất AI được phép dùng.
	 */
	public static function ho_so() {
		$c  = CaiDat::tat_ca();
		$ra = 'WEBSITE: ' . get_bloginfo( 'name' ) . ' - ' . home_url( '/' ) . "\n";
		$ra .= "BUSINESS FACTS (the only source for prices, addresses, numbers, policies):\n" . ( $c['ho_so'] ? $c['ho_so'] : '(owner has not provided facts - do not state any)' ) . "\n";
		if ( $c['khach'] ) {
			$ra .= "TARGET CUSTOMERS:\n" . $c['khach'] . "\n";
		}
		if ( $c['loi_moi'] ) {
			$ra .= "CALL TO ACTION to use at the end:\n" . $c['loi_moi'] . "\n";
		}
		return $ra;
	}
}
