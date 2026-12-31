<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Đọc các link chủ web dán vào ô yêu cầu.
 */
class DocLink {

	/**
	 * @return array|\WP_Error Danh sách url, ten, chu, nha (link của chính web này), anh (ID ảnh có sẵn).
	 */
	public static function tu_chu( $chu ) {
		preg_match_all( '#https?://[^\s<>"\']+#iu', $chu, $m );
		$ra  = array();
		$loi = null;
		foreach ( array_slice( array_unique( $m[0] ), 0, 3 ) as $u ) {
			$l = self::doc( rtrim( $u, '.,;)' ) );
			if ( is_wp_error( $l ) ) {
				$loi = $l;
			} else {
				$ra[] = $l;
			}
		}
		// Có gõ thêm chữ thì vẫn làm được theo phần chữ, chỉ dừng khi link là tất cả những gì có.
		if ( $loi && ! $ra && mb_strlen( trim( preg_replace( '#https?://\S+#u', '', $chu ) ) ) < 15 ) {
			return $loi;
		}
		return $ra;
	}

	private static function gon( $html, $dai ) {
		$html = preg_replace( '#<(script|style|noscript|nav|header|footer|aside|form|svg|iframe)\b.*?</\1>#is', ' ', $html );
		$html = preg_replace( '#</(p|li|h\d|div|td|tr)>|<br\s*/?>#i', "$0\n", (string) $html );
		$chu  = html_entity_decode( wp_strip_all_tags( strip_shortcodes( (string) $html ) ), ENT_QUOTES, 'UTF-8' );
		return mb_substr( trim( preg_replace( array( '/[ \t\x{00a0}]+/u', '/\s*\n\s*/u' ), array( ' ', "\n" ), $chu ) ), 0, $dai );
	}

	private static function doc( $u ) {
		$bo  = static function ( $h ) {
			return preg_replace( '/^www\./', '', strtolower( (string) $h ) );
		};
		$may = $bo( wp_parse_url( $u, PHP_URL_HOST ) );
		$nha = $may === $bo( wp_parse_url( home_url(), PHP_URL_HOST ) );
		$id  = $nha ? url_to_postid( $u ) : 0;
		if ( $id && 'publish' === get_post_status( $id ) ) {
			$gia = get_post_meta( $id, '_price', true );
			$chu = ( $gia ? 'price: ' . $gia . ' ' . get_option( 'woocommerce_currency', '' ) . "\n" : '' ) . get_post_field( 'post_excerpt', $id ) . "\n" . get_post_field( 'post_content', $id );
			return array( 'url' => $u, 'ten' => get_the_title( $id ), 'chu' => self::gon( $chu, 7000 ), 'nha' => true, 'anh' => (int) get_post_thumbnail_id( $id ) );
		}
		if ( $nha && '' === trim( (string) wp_parse_url( $u, PHP_URL_PATH ), '/' ) ) {
			return array( 'url' => $u, 'ten' => get_bloginfo( 'name' ), 'chu' => CaiDat::lay( 'ho_so' ), 'nha' => true, 'anh' => 0 );
		}
		if ( preg_match( '/(^|\.)(youtube\.com|youtu\.be|tiktok\.com)$/', $may ) ) {
			$goc = false !== strpos( $may, 'tiktok' ) ? 'https://www.tiktok.com/oembed?url=' : 'https://www.youtube.com/oembed?format=json&url=';
			$j   = json_decode( wp_remote_retrieve_body( wp_safe_remote_get( $goc . rawurlencode( $u ), array( 'timeout' => 15 ) ) ), true );
			if ( ! empty( $j['title'] ) ) {
				return array( 'url' => $u, 'ten' => sanitize_text_field( $j['title'] ), 'chu' => 'Video title: ' . sanitize_text_field( $j['title'] ), 'nha' => false, 'anh' => 0 );
			}
		}
		// wp_safe_remote_get chặn địa chỉ nội bộ của máy chủ.
		$goi = array( 'timeout' => 20, 'redirection' => 4, 'limit_response_size' => 2 * MB_IN_BYTES, 'user-agent' => 'Mozilla/5.0 (compatible; ContentWriterHPB/' . AICW_VERSION . ')', 'headers' => array( 'Accept' => 'text/html', 'Accept-Language' => 'vi,en;q=0.8' ) );
		$r   = wp_safe_remote_get( $u, $goi );
		$ma  = (int) wp_remote_retrieve_response_code( $r );
		// Mạng chập chờn thì tự đọc lại 1 lần.
		if ( is_wp_error( $r ) || $ma >= 500 ) {
			$r  = wp_safe_remote_get( $u, $goi );
			$ma = (int) wp_remote_retrieve_response_code( $r );
		}
		$loi = new \WP_Error( 'hpb_tl_link', 'Không đọc được link này' . ( is_wp_error( $r ) || $ma >= 500 ? ' vì trang không phản hồi' : ( 404 === $ma ? ' vì trang không tồn tại' : ', có thể trang bắt đăng nhập' ) ) . '. Bạn chép nội dung rồi dán thẳng vào ô, máy sẽ làm tiếp.' );
		if ( is_wp_error( $r ) || 200 !== $ma ) {
			return $loi;
		}
		$html = wp_remote_retrieve_body( $r );
		if ( preg_match( '/charset=["\']?([\w-]+)/i', wp_remote_retrieve_header( $r, 'content-type' ) . substr( $html, 0, 2000 ), $c ) && 'utf-8' !== strtolower( $c[1] ) && function_exists( 'mb_list_encodings' ) && in_array( strtolower( $c[1] ), array_map( 'strtolower', mb_list_encodings() ), true ) ) {
			$html = mb_convert_encoding( $html, 'UTF-8', $c[1] );
		}
		$html = wp_check_invalid_utf8( $html, true );
		$the  = static function ( $ten ) use ( $html ) {
			if ( preg_match( '#<meta\b(?=[^>]*(?:property|name)=["\']' . preg_quote( $ten, '#' ) . '["\'])[^>]*content=(["\'])(.*?)\1#is', $html, $x ) ) {
				return trim( html_entity_decode( $x[2], ENT_QUOTES, 'UTF-8' ) );
			}
			return '';
		};
		$ten  = $the( 'og:title' );
		if ( ! $ten && preg_match( '#<title[^>]*>(.*?)</title>#is', $html, $x ) ) {
			$ten = trim( html_entity_decode( wp_strip_all_tags( $x[1] ), ENT_QUOTES, 'UTF-8' ) );
		}
		$than = preg_match( '#<(article|main)\b.*</\1>#is', $html, $x ) && mb_strlen( wp_strip_all_tags( $x[0] ) ) > 600 ? $x[0] : $html;
		$chu  = trim( $the( 'og:description' ) . "\n" . self::gon( $than, 7000 ) );
		if ( mb_strlen( $chu ) < 200 || preg_match( '/(^|\.)(facebook\.com|fb\.com|instagram\.com|threads\.com)$/', $may ) && mb_strlen( $the( 'og:description' ) ) < 60 ) {
			return $loi;
		}
		return array( 'url' => $u, 'ten' => mb_substr( sanitize_text_field( $ten ), 0, 200 ), 'chu' => $chu, 'nha' => $nha, 'anh' => 0 );
	}
}
