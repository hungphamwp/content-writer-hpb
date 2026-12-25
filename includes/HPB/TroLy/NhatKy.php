<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Nhật ký việc Trợ lý đã làm, kèm ảnh chụp nội dung cũ để hoàn tác.
 */
class NhatKy {

	const LOAI = 'hpb_tl_nk';

	/** Các trường SEO được chụp lại trước khi sửa. */
	const SEO = array( '_aicw_seo', 'rank_math_title', 'rank_math_description', 'rank_math_focus_keyword', '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw', '_seopress_titles_title', '_seopress_titles_desc', '_seopress_analysis_target_kw' );

	public static function ghi( $chu, $loai = 'tin', $bai = 0, $chup = null ) {
		$id = wp_insert_post(
			array(
				'post_type'   => self::LOAI,
				'post_status' => 'publish',
				'post_title'  => wp_slash( wp_strip_all_tags( $chu ) ),
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		update_post_meta( $id, '_loai', $loai );
		if ( $bai ) {
			update_post_meta( $id, '_bai', (int) $bai );
		}
		if ( $chup ) {
			$chup['sua_luc'] = get_post_field( 'post_modified_gmt', $bai );
			update_post_meta( $id, '_chup', wp_slash( $chup ) );
		}
		return $id;
	}

	/**
	 * Chụp trạng thái hiện tại của bài.
	 */
	public static function chup( $bai ) {
		$p = get_post( $bai );
		if ( ! $p ) {
			return null;
		}
		$ra = array(
			'post_title'   => $p->post_title,
			'post_content' => $p->post_content,
			'post_excerpt' => $p->post_excerpt,
			'post_status'  => $p->post_status,
			'meta'         => array(),
		);
		foreach ( self::SEO as $k ) {
			$ra['meta'][ $k ] = metadata_exists( 'post', $bai, $k ) ? get_post_meta( $bai, $k, true ) : null;
		}
		return $ra;
	}

	/**
	 * @return true|\WP_Error
	 */
	public static function hoan_tac( $id ) {
		$chup = get_post_type( $id ) === self::LOAI ? get_post_meta( $id, '_chup', true ) : null;
		$bai  = (int) get_post_meta( $id, '_bai', true );
		if ( ! $chup || ! get_post( $bai ) ) {
			return new \WP_Error( 'hpb_tl_khong_hoan_tac', 'Việc này không hoàn tác được.' );
		}
		if ( ! empty( $chup['sua_luc'] ) && get_post_field( 'post_modified_gmt', $bai ) !== $chup['sua_luc'] ) {
			return new \WP_Error( 'hpb_tl_da_sua_sau', 'Bài đã được sửa thêm sau việc này. Mở bài và dùng phần Bản sửa đổi của WordPress để không mất phần sửa mới.' );
		}
		$kq = wp_update_post(
			wp_slash(
				array(
					'ID'           => $bai,
					'post_title'   => $chup['post_title'],
					'post_content' => $chup['post_content'],
					'post_excerpt' => $chup['post_excerpt'],
					'post_status'  => $chup['post_status'],
				)
			),
			true
		);
		if ( is_wp_error( $kq ) ) {
			return $kq;
		}
		foreach ( (array) $chup['meta'] as $k => $v ) {
			null === $v ? delete_post_meta( $bai, $k ) : update_post_meta( $bai, $k, wp_slash( $v ) );
		}
		delete_post_meta( $id, '_chup' );
		self::ghi( 'Đã hoàn tác: ' . get_the_title( $id ), 'hoan_tac', $bai );
		return true;
	}

	public static function moi_nhat( $so = 30 ) {
		$ra = array();
		foreach ( get_posts( array( 'post_type' => self::LOAI, 'posts_per_page' => $so, 'orderby' => 'ID', 'order' => 'DESC' ) ) as $p ) {
			$ra[] = array(
				'id'       => $p->ID,
				'chu'      => $p->post_title,
				'loai'     => get_post_meta( $p->ID, '_loai', true ),
				'bai'      => (int) get_post_meta( $p->ID, '_bai', true ),
				'luc'      => get_post_time( 'U', true, $p ),
				'hoan_tac' => (bool) get_post_meta( $p->ID, '_chup', true ),
			);
		}
		return $ra;
	}

	/**
	 * Xoá nhật ký cũ hơn 180 ngày.
	 */
	public static function don() {
		$cu = get_posts( array( 'post_type' => self::LOAI, 'posts_per_page' => 100, 'fields' => 'ids', 'date_query' => array( array( 'before' => '180 days ago' ) ) ) );
		foreach ( $cu as $id ) {
			wp_delete_post( $id, true );
		}
	}
}
