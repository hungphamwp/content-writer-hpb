<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Chấm bài bằng quy tắc cố định (không hỏi AI), để cùng 1 bài luôn ra cùng 1 điểm.
 */
class ChamDiem {

	/**
	 * @param array $b tieu_de, noi_dung (HTML), tu_khoa, mo_ta, co_anh, bai (ID), viec (ID).
	 * @return array diem, muc[], chan[] (lý do không được tự đăng), dat.
	 */
	public static function cham( array $b ) {
		$html = wpautop( (string) $b['noi_dung'] );
		$chu  = trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( preg_replace( '#</(p|li|h\d|figcaption|td)>#i', '$0 ', $html ) ), ENT_QUOTES, 'UTF-8' ) ) );
		$tu   = '' === $chu ? array() : preg_split( '/\s+/u', $chu );
		$kh   = Viec::chuan( $b['tu_khoa'] );
		$co   = static function ( $trong ) use ( $kh ) {
			return '' !== $kh && false !== strpos( ' ' . Viec::chuan( $trong ) . ' ', ' ' . $kh . ' ' );
		};

		preg_match_all( '#<h2\b[^>]*>(.*?)</h2>#is', $html, $h2 );
		preg_match_all( '#<p\b[^>]*>(.*?)</p>#is', $html, $doan );
		$dai = 0;
		foreach ( $doan[1] as $d ) {
			if ( count( preg_split( '/\s+/u', trim( wp_strip_all_tags( $d ) ) ) ) > 130 ) {
				++$dai;
			}
		}
		$mo_ta = mb_strlen( (string) $b['mo_ta'] );
		$link  = self::link_trong_web( $html );
		$so_tu = count( $tu );
		$can   = post_type_exists( 'product' ) || wp_count_posts()->publish >= 2 ? 2 : 0;

		$muc = array(
			array( 'Độ dài từ 800 từ', 15, $so_tu >= 800 ? 1 : $so_tu / 800, "hiện có {$so_tu} từ" ),
			array( 'Từ khoá có trong tiêu đề', 15, $co( $b['tieu_de'] ) ? 1 : 0, 'đưa nguyên cụm "' . $b['tu_khoa'] . '" vào tiêu đề' ),
			array( 'Từ khoá có ở 150 từ đầu', 10, $co( implode( ' ', array_slice( $tu, 0, 150 ) ) ) ? 1 : 0, 'nhắc từ khoá sớm ở phần mở bài' ),
			array( 'Từ khoá có trong 1 tiêu đề phụ', 5, $co( implode( ' . ', $h2[1] ) ) ? 1 : 0, 'đưa từ khoá vào 1 tiêu đề H2' ),
			array( 'Có từ 3 tiêu đề phụ H2', 15, min( 1, count( $h2[1] ) / 3 ), 'hiện có ' . count( $h2[1] ) ),
			array( 'Mô tả SEO dài 80 đến 160 ký tự', 10, $mo_ta >= 80 && $mo_ta <= 160 ? 1 : 0, "hiện có {$mo_ta} ký tự" ),
			array( 'Có liên kết tới trang khác trong web', 10, $can ? min( 1, $link / $can ) : 1, "hiện có {$link} liên kết, cần {$can}" ),
			array( 'Đoạn văn ngắn, dễ đọc', 10, $dai ? max( 0, 1 - $dai / 4 ) : 1, "{$dai} đoạn dài quá 130 từ" ),
			array( 'Có ảnh', 10, ! empty( $b['co_anh'] ) || false !== stripos( $html, '<img' ) ? 1 : 0, 'thêm ảnh đại diện hoặc ảnh trong bài' ),
		);

		$diem = 0;
		$ra   = array();
		foreach ( $muc as $m ) {
			$diem += $m[1] * $m[2];
			$ra[]  = array( 'ten' => $m[0], 'dat' => $m[2] >= 1, 'goi_y' => $m[2] >= 1 ? '' : $m[3] );
		}

		$chan  = self::so_lieu_chua_kiem( $chu . ' ' . $b['tieu_de'] . ' ' . $b['mo_ta'], isset( $b['nguon'] ) ? (string) $b['nguon'] : '' );
		$trung = Viec::bai_trung( $b['tieu_de'], isset( $b['bai'] ) ? $b['bai'] : 0, isset( $b['viec'] ) ? $b['viec'] : 0 );
		if ( $trung ) {
			$chan[] = 'Tiêu đề gần giống bài đã có: "' . $trung . '"';
		}
		$diem = (int) round( $diem );
		return array(
			'diem' => $diem,
			'muc'  => $ra,
			'chan' => $chan,
			'dat'  => ! $chan && $diem >= (int) CaiDat::lay( 'diem_dat' ),
		);
	}

	/**
	 * Tìm giá tiền, phần trăm, số điện thoại không có trong hồ sơ doanh nghiệp.
	 *
	 * @param string $chu  Chữ cần dò.
	 * @param string $them Nguồn đáng tin thêm cho riêng bài này: lời chủ web, trang sản phẩm của web.
	 * @return string[]
	 */
	public static function so_lieu_chua_kiem( $chu, $them = '' ) {
		$tin   = CaiDat::lay( 'ho_so' ) . ' ' . CaiDat::lay( 'loi_moi' ) . ' ' . $them;
		$nguon = self::gon( $tin );
		$mau   = array(
			'Giá tiền'      => '/(?<![\d.,])\d[\d.,]*\s*(?:triệu|nghìn|ngàn|tỷ|vnđ|vnd|đồng|usd|đ(?!\p{L})|k(?![\p{L}\d]))/iu',
			'Phần trăm'     => '/(?<![\d.,])\d[\d.,]*\s*(?:%|phần trăm)/iu',
			'Số điện thoại' => '/(?<!\d)(?:\+84|0)[\d][\d .\-]{7,11}\d(?!\d)/u',
		);
		$ra = array();
		foreach ( $mau as $ten => $m ) {
			preg_match_all( $m, $chu, $gap );
			$la = array();
			foreach ( array_unique( array_map( 'trim', $gap[0] ) ) as $x ) {
				// Số điện thoại viết kiểu nào cũng được (dấu chấm, cách, gạch, +84), chỉ so các chữ số.
				if ( 'Số điện thoại' === $ten ) {
					if ( false === strpos( self::so_may( $nguon ), self::so_may( $x ) ) ) {
						$la[] = $x;
					}
					continue;
				}
				if ( 'Giá tiền' === $ten && in_array( self::gia_tri( $x ), self::cac_gia( $tin, $m ), true ) ) {
					continue;
				}
				if ( ! preg_match( '/(?<![\d.,])' . preg_quote( self::gon( $x ), '/' ) . '(?!\d)/u', $nguon ) ) {
					$la[] = $x;
				}
			}
			if ( $la ) {
				$ra[] = $ten . ' không có trong hồ sơ doanh nghiệp: ' . implode( ', ', array_slice( $la, 0, 6 ) );
			}
		}
		return $ra;
	}

	/** 500k, 500.000đ và 500000 VND là cùng 1 giá. */
	private static function gia_tri( $x ) {
		preg_match( '/^(\d[\d.,]*)\s*(\p{L}*)/u', mb_strtolower( trim( $x ) ), $m );
		$so  = rtrim( isset( $m[1] ) ? $m[1] : '', '.,' );
		$nhan = array( 'tỷ' => 1e9, 'triệu' => 1e6, 'nghìn' => 1e3, 'ngàn' => 1e3, 'k' => 1e3 );
		$don = isset( $m[2], $nhan[ $m[2] ] ) ? $nhan[ $m[2] ] : 1;
		$so  = $don > 1 && preg_match( '/^\d+[.,]\d{1,2}$/', $so ) ? (float) str_replace( ',', '.', $so ) : (float) preg_replace( '/\D/', '', $so );
		return (int) round( $so * $don );
	}

	private static function cac_gia( $tin, $mau ) {
		preg_match_all( $mau, $tin, $a );
		preg_match_all( '/price:\s*(\d+)/', $tin, $b );
		return array_map( array( __CLASS__, 'gia_tri' ), array_merge( $a[0], $b[1] ) );
	}

	/**
	 * Bỏ các câu có giá, phần trăm, số điện thoại AI tự thêm mà sửa 2 lần vẫn còn.
	 */
	public static function bo_so_la( $html, $them = '' ) {
		$ra = preg_replace_callback(
			'#<(p|li)\b([^>]*)>(.*?)</\1>#is',
			static function ( $m ) use ( $them ) {
				if ( ! self::so_lieu_chua_kiem( wp_strip_all_tags( $m[3] ), $them ) ) {
					return $m[0];
				}
				$con = self::bo_cau( $m[3], $them );
				return '' === trim( wp_strip_all_tags( $con ) ) ? '' : force_balance_tags( '<' . $m[1] . $m[2] . '>' . $con . '</' . $m[1] . '>' );
			},
			wpautop( $html )
		);
		return null === $ra ? $html : $ra;
	}

	public static function bo_cau( $chu, $them = '' ) {
		return implode(
			' ',
			array_filter(
				preg_split( '/(?<=[.!?…])\s+/u', $chu ),
				static function ( $c ) use ( $them ) {
					return ! self::so_lieu_chua_kiem( wp_strip_all_tags( $c ), $them );
				}
			)
		);
	}

	private static function so_may( $chu ) {
		return preg_replace( '/(?<!\d)\+?84(?=\d{9}(?!\d))/', '0', preg_replace( '/(?<=\d)[\s.\-]+(?=\d)/u', '', $chu ) );
	}

	private static function gon( $chu ) {
		return preg_replace( '/(?<=\d)[\s\-]+(?=\d)|(?<=\d)\s+(?=\D)/u', '', mb_strtolower( $chu ) );
	}

	public static function link_trong_web( $html ) {
		preg_match_all( '#<a\b[^>]*href=["\']([^"\'\#]+)["\']#i', $html, $m );
		$nha = wp_parse_url( home_url(), PHP_URL_HOST );
		$so  = 0;
		foreach ( array_unique( $m[1] ) as $u ) {
			if ( preg_match( '#^(?:tel|mailto|sms|javascript):#i', $u ) ) {
				continue;
			}
			$h = wp_parse_url( $u, PHP_URL_HOST );
			if ( ! $h || 0 === strcasecmp( $h, $nha ) ) {
				++$so;
			}
		}
		return $so;
	}
}
