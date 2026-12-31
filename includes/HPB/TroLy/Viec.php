<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Hàng đợi việc. Trạng thái: cho, dang_lam, cho_duyet, xong, bo, loi.
 */
class Viec {

	const LOAI = 'hpb_tl_viec';

	/**
	 * @param array $v tieu_de, tu_khoa, ly_do, loai (viet|lam_moi), bai, uu_tien.
	 * @return int|\WP_Error
	 */
	public static function them( array $v ) {
		$tieu_de = trim( wp_strip_all_tags( isset( $v['tieu_de'] ) ? $v['tieu_de'] : '' ) );
		if ( '' === $tieu_de ) {
			return new \WP_Error( 'hpb_tl_thieu_tieu_de', 'Thiếu tiêu đề bài.' );
		}
		$loai = isset( $v['loai'] ) && 'lam_moi' === $v['loai'] ? 'lam_moi' : 'viet';
		if ( 'viet' === $loai ) {
			$trung = self::bai_trung( $tieu_de );
			if ( $trung ) {
				return new \WP_Error( 'hpb_tl_trung', 'Đã có bài hoặc việc gần giống: "' . $trung . '".' );
			}
		}
		$id = wp_insert_post(
			array(
				'post_type'   => self::LOAI,
				'post_status' => 'publish',
				'post_title'  => wp_slash( $tieu_de ),
				'menu_order'  => isset( $v['uu_tien'] ) ? (int) $v['uu_tien'] : 5,
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		self::dat(
			$id,
			array(
				'tt'      => 'cho',
				'loai'    => $loai,
				'tu_khoa' => sanitize_text_field( isset( $v['tu_khoa'] ) ? $v['tu_khoa'] : '' ),
				'ly_do'   => sanitize_text_field( isset( $v['ly_do'] ) ? $v['ly_do'] : '' ),
				'bai'     => isset( $v['bai'] ) ? (int) $v['bai'] : 0,
			)
		);
		return $id;
	}

	public static function dat( $id, array $meta ) {
		foreach ( $meta as $k => $v ) {
			update_post_meta( $id, '_' . $k, wp_slash( $v ) );
		}
	}

	public static function doc( $id ) {
		$p = get_post( $id );
		if ( ! $p || self::LOAI !== $p->post_type ) {
			return null;
		}
		$ra = array( 'id' => $p->ID, 'tieu_de' => $p->post_title );
		foreach ( array( 'tt', 'loai', 'tu_khoa', 'ly_do', 'bai', 'diem', 'kiem', 'de_xuat', 'loi', 'thu', 'truoc', 'xong_luc', 'nguon', 'anh', 'anh_san', 'che_do', 'dich' ) as $k ) {
			$ra[ $k ] = get_post_meta( $p->ID, '_' . $k, true );
		}
		return $ra;
	}

	public static function ds( $tt, $so = 20, $loai = '' ) {
		$mq = array( array( 'key' => '_tt', 'value' => (array) $tt, 'compare' => 'IN' ) );
		if ( $loai ) {
			$mq[] = array( 'key' => '_loai', 'value' => $loai );
		}
		$ids = get_posts(
			array(
				'post_type'      => self::LOAI,
				'posts_per_page' => $so,
				'fields'         => 'ids',
				'orderby'        => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
				'meta_query'     => $mq, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
			)
		);
		return array_values( array_filter( array_map( array( __CLASS__, 'doc' ), $ids ) ) );
	}

	/**
	 * Chuẩn hoá để so sánh: bỏ dấu, thường, bỏ ký tự lạ.
	 */
	public static function chuan( $chu ) {
		return trim( preg_replace( '/[^a-z0-9]+/', ' ', strtolower( remove_accents( html_entity_decode( wp_strip_all_tags( $chu ), ENT_QUOTES, 'UTF-8' ) ) ) ) );
	}

	/**
	 * Tìm bài đã có hoặc việc đang chờ có tiêu đề gần giống (>= 82%).
	 *
	 * @return string Tiêu đề bị trùng, rỗng nếu không trùng.
	 */
	public static function bai_trung( $tieu_de, $tru_bai = 0, $tru_viec = 0 ) {
		global $wpdb;
		$can  = self::chuan( $tieu_de );
		$hang = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->prepare(
				"SELECT p.ID, p.post_title, p.post_type FROM {$wpdb->posts} p
				LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_tt'
				WHERE ( p.post_type = 'post' AND p.post_status IN ('publish','draft','pending','future') )
				OR ( p.post_type = %s AND m.meta_value IN ('cho','dang_lam') )
				ORDER BY p.ID DESC LIMIT 3000",
				self::LOAI
			)
		);
		foreach ( $hang as $h ) {
			if ( (int) $h->ID === (int) $tru_bai || (int) $h->ID === (int) $tru_viec ) {
				continue;
			}
			similar_text( $can, self::chuan( $h->post_title ), $phan_tram );
			if ( $phan_tram >= 82 ) {
				return $h->post_title;
			}
		}
		return '';
	}
}
