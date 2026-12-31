<?php

namespace AIContentWriter\HPB\TroLy;

use AIContentWriter\HPB\Images;

defined( 'ABSPATH' ) || exit;

/**
 * Tìm ảnh đại diện: ảnh của web trước, thiếu thì lấy ảnh chụp thật miễn phí bản quyền, không cần khoá.
 */
class Anh {

	const BU = 'hpb_tl_anh_bu';

	/** Hôm nay kho ảnh hết lượt tìm. */
	private static $het_luot = false;

	public static function dat( $bai, array $v ) {
		if ( has_post_thumbnail( $bai ) ) {
			return;
		}
		if ( $v['anh_san'] && wp_attachment_is_image( (int) $v['anh_san'] ) ) {
			set_post_thumbnail( $bai, (int) $v['anh_san'] );
			return;
		}
		$ten = get_the_title( $bai );
		$tim = array_slice( array_filter( array_map( 'trim', explode( ',', preg_replace( '/[^a-z0-9 ,]+/', ' ', strtolower( (string) $v['anh'] ) ) ) ) ), 0, 3 );
		if ( $tim ) {
			$nguon = get_option( 'aicw_image_source', 'pexels' );
			$url   = array();
			if ( get_option( 'aicw_' . $nguon . '_api_key' ) ) {
				$ds = ai_content_writer()->generate_images( implode( ' ', array_slice( $tim, 0, 2 ) ), 15 );
				foreach ( is_wp_error( $ds ) ? array() : (array) $ds as $a ) {
					if ( ! empty( $a['src']['original'] ) ) {
						$url[] = $a['src']['original'];
					}
				}
			}
			$url = $url ? $url : self::kho_mo( $tim );
			shuffle( $url );
			$url = array_filter( $url, array( __CLASS__, 'chua_dung' ) );
			foreach ( array_slice( $url, 0, 2 ) as $u ) {
				$id = self::tai( $u, $bai, $ten );
				if ( $id ) {
					set_post_thumbnail( $bai, $id );
					return;
				}
			}
		}
		if ( ! Images::set_from_library( $bai ) && self::$het_luot && ! empty( $v['id'] ) ) {
			wp_schedule_single_event( time() + DAY_IN_SECONDS + HOUR_IN_SECONDS, self::BU, array( (int) $bai, (int) $v['id'] ) );
		}
	}

	/** Hôm qua hết lượt tìm ảnh thì hôm nay gắn bù. */
	public static function bu( $bai, $viec_id ) {
		$v = Viec::doc( $viec_id );
		if ( $v && in_array( get_post_status( $bai ), array( 'publish', 'draft' ), true ) ) {
			self::dat( $bai, $v );
		}
	}

	/** Ảnh giấy phép CC0 của StockSnap và WordPress, tìm và tải qua Openverse. Mỗi máy chủ chỉ được tìm 10 lượt/ngày nên nhớ kết quả 30 ngày. */
	private static function kho_mo( array $tim ) {
		// Kho này đòi khớp đủ mọi từ nên cụm dài hay ra 0 ảnh: chỉ tìm bằng 1 từ gọi tên nghề.
		foreach ( $tim as $q ) {
			$q   = ltrim( (string) strrchr( ' ' . $q, ' ' ) );
			$nho = 'hpb_tl_anh_' . md5( $q );
			$ra  = get_transient( $nho );
			if ( false === $ra ) {
				$r = wp_safe_remote_get( 'https://api.openverse.org/v1/images/?license=cc0&source=stocksnap,wordpress&page_size=20&q=' . rawurlencode( $q ), array( 'timeout' => 15 ) );
				$ma = (int) wp_remote_retrieve_response_code( $r );
				if ( 429 === $ma ) {
					self::$het_luot = true;
					return array();
				}
				if ( 200 !== $ma ) {
					continue; // Mạng chập chờn: thử từ kế tiếp.
				}
				$j  = json_decode( wp_remote_retrieve_body( $r ), true );
				$ra = array();
				foreach ( isset( $j['results'] ) ? (array) $j['results'] : array() as $a ) {
					if ( ! empty( $a['id'] ) && ! empty( $a['width'] ) && $a['width'] > $a['height'] ) {
						$ra[] = 'https://api.openverse.org/v1/images/' . rawurlencode( $a['id'] ) . '/thumb/?full_size=true&compressed=false';
					}
				}
				set_transient( $nho, $ra, 30 * DAY_IN_SECONDS );
			}
			if ( $ra ) {
				return $ra;
			}
		}
		return array();
	}

	/** Mỗi ảnh chỉ dùng cho 1 bài. */
	private static function chua_dung( $url ) {
		return ! get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'posts_per_page' => 1, 'fields' => 'ids', 'meta_key' => '_hpb_tl_anh_goc', 'meta_value' => md5( $url ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}

	private static function tai( $url, $bai, $ten ) {
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		$tep = download_url( $url, 40 );
		if ( is_wp_error( $tep ) ) {
			return 0;
		}
		$loai = wp_get_image_mime( $tep );
		$duoi = array( 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp' );
		$id   = isset( $duoi[ $loai ] ) ? media_handle_sideload( array( 'name' => mb_substr( sanitize_title( $ten ), 0, 60 ) . '.' . $duoi[ $loai ], 'tmp_name' => $tep ), $bai, $ten ) : new \WP_Error( 'x' );
		if ( is_wp_error( $id ) ) {
			wp_delete_file( $tep );
			return 0;
		}
		update_post_meta( $id, '_hpb_tl_anh_goc', md5( $url ) );
		update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $ten ) );
		return (int) $id;
	}
}
