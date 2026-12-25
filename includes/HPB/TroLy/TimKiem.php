<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Google Search Console qua service account (chỉ quyền đọc).
 */
class TimKiem {

	const KHO = 'hpb_tl_gsc';

	public static function da_noi() {
		return '' !== CaiDat::lay( 'gsc_json' ) && '' !== CaiDat::lay( 'gsc_site' );
	}

	private static function b64( $x ) {
		return rtrim( strtr( base64_encode( $x ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * @return string|\WP_Error
	 */
	private static function the( $json ) {
		$k = json_decode( $json, true );
		if ( empty( $k['client_email'] ) || empty( $k['private_key'] ) ) {
			return new \WP_Error( 'hpb_tl_gsc', 'Tệp JSON không đúng loại service account (thiếu client_email hoặc private_key).' );
		}
		$luu = get_transient( 'hpb_tl_gsc_the' );
		if ( is_array( $luu ) && md5( $json ) === $luu['ma'] ) {
			return $luu['the'];
		}
		$gio = time();
		$dau = self::b64( wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) ) . '.' . self::b64(
			wp_json_encode(
				array(
					'iss'   => $k['client_email'],
					'scope' => 'https://www.googleapis.com/auth/webmasters.readonly',
					'aud'   => 'https://oauth2.googleapis.com/token',
					'iat'   => $gio,
					'exp'   => $gio + 3600,
				)
			)
		);
		$ky = '';
		if ( ! function_exists( 'openssl_sign' ) || ! @openssl_sign( $dau, $ky, $k['private_key'], OPENSSL_ALGO_SHA256 ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors
			return new \WP_Error( 'hpb_tl_gsc', 'Không ký được bằng khoá trong tệp JSON. Kiểm tra tệp hoặc phần mở rộng OpenSSL của PHP.' );
		}
		$r = wp_remote_post( 'https://oauth2.googleapis.com/token', array( 'timeout' => 20, 'body' => array( 'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $dau . '.' . self::b64( $ky ) ) ) );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$d = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( empty( $d['access_token'] ) ) {
			return new \WP_Error( 'hpb_tl_gsc', 'Google từ chối khoá: ' . ( isset( $d['error_description'] ) ? $d['error_description'] : 'không rõ lý do' ) );
		}
		set_transient( 'hpb_tl_gsc_the', array( 'ma' => md5( $json ), 'the' => $d['access_token'] ), 50 * MINUTE_IN_SECONDS );
		return $d['access_token'];
	}

	private static function goi( $json, $duong, $than = null ) {
		$the = self::the( $json );
		if ( is_wp_error( $the ) ) {
			return $the;
		}
		$a = array( 'timeout' => 30, 'method' => $than ? 'POST' : 'GET', 'headers' => array( 'Authorization' => 'Bearer ' . $the, 'Content-Type' => 'application/json' ) );
		if ( $than ) {
			$a['body'] = wp_json_encode( $than );
		}
		$r = wp_remote_request( 'https://www.googleapis.com/webmasters/v3/' . $duong, $a );
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		$d = json_decode( wp_remote_retrieve_body( $r ), true );
		if ( 200 !== wp_remote_retrieve_response_code( $r ) ) {
			return new \WP_Error( 'hpb_tl_gsc', 'Search Console báo lỗi: ' . ( isset( $d['error']['message'] ) ? $d['error']['message'] : wp_remote_retrieve_response_code( $r ) ) );
		}
		return (array) $d;
	}

	/**
	 * Kiểm khoá, tự tìm đúng web trong Search Console rồi lưu.
	 *
	 * @return string|\WP_Error Tên thuộc tính đã nối.
	 */
	public static function noi( $json ) {
		$ds = self::goi( $json, 'sites' );
		if ( is_wp_error( $ds ) ) {
			return $ds;
		}
		$nha = preg_replace( '/^www\./', '', wp_parse_url( home_url(), PHP_URL_HOST ) );
		$hop = '';
		foreach ( isset( $ds['siteEntry'] ) ? $ds['siteEntry'] : array() as $s ) {
			$u    = $s['siteUrl'];
			$mien = 0 === strpos( $u, 'sc-domain:' ) ? substr( $u, 10 ) : preg_replace( '/^www\./', '', (string) wp_parse_url( $u, PHP_URL_HOST ) );
			if ( $mien === $nha || ( 0 === strpos( $u, 'sc-domain:' ) && substr( $nha, -strlen( '.' . $mien ) ) === '.' . $mien ) ) {
				$hop = $u;
				if ( 0 === strpos( $u, 'sc-domain:' ) ) {
					break;
				}
			}
		}
		if ( ! $hop ) {
			$k = json_decode( $json, true );
			return new \WP_Error( 'hpb_tl_gsc', 'Khoá đúng nhưng chưa được cấp quyền xem web này. Vào Search Console, Cài đặt, Người dùng và quyền, thêm email: ' . $k['client_email'] );
		}
		CaiDat::luu( array( 'gsc_json' => $json, 'gsc_site' => $hop ) );
		return $hop;
	}

	/**
	 * Tải số liệu 28 ngày và 28 ngày trước đó. Google trễ khoảng 3 ngày.
	 *
	 * @return array|\WP_Error
	 */
	public static function tai() {
		if ( ! self::da_noi() ) {
			return new \WP_Error( 'hpb_tl_gsc', 'Chưa nối Search Console.' );
		}
		$json  = CaiDat::lay( 'gsc_json' );
		$duong = 'sites/' . rawurlencode( CaiDat::lay( 'gsc_site' ) ) . '/searchAnalytics/query';
		$ngay  = static function ( $n ) {
			return gmdate( 'Y-m-d', time() - $n * DAY_IN_SECONDS );
		};
		$hoi = static function ( $tu, $den, $chieu, $so ) use ( $json, $duong, $ngay ) {
			$r = self::goi( $json, $duong, array( 'startDate' => $ngay( $tu ), 'endDate' => $ngay( $den ), 'dimensions' => $chieu, 'rowLimit' => $so ) );
			return is_wp_error( $r ) ? $r : ( isset( $r['rows'] ) ? $r['rows'] : array() );
		};
		$nay   = $hoi( 30, 3, array(), 1 );
		$truoc = $hoi( 58, 31, array(), 1 );
		$trang = $hoi( 30, 3, array( 'page' ), 500 );
		$tu    = $hoi( 30, 3, array( 'page', 'query' ), 2000 );
		foreach ( array( $nay, $truoc, $trang, $tu ) as $x ) {
			if ( is_wp_error( $x ) ) {
				return $x;
			}
		}
		$rut = static function ( $h ) {
			return array( 'click' => (int) $h['clicks'], 'hien' => (int) $h['impressions'], 'vt' => round( $h['position'], 1 ) );
		};
		$khong = array( 'click' => 0, 'hien' => 0, 'vt' => 0 );
		$ra    = array( 'luc' => time(), 'nay' => $nay ? $rut( $nay[0] ) : $khong, 'truoc' => $truoc ? $rut( $truoc[0] ) : $khong, 'trang' => array(), 'tu' => array() );
		foreach ( $trang as $h ) {
			$ra['trang'][ $h['keys'][0] ] = $rut( $h );
		}
		foreach ( $tu as $h ) {
			$ra['tu'][] = array( 'trang' => $h['keys'][0], 'tu' => $h['keys'][1] ) + $rut( $h );
		}
		update_option( self::KHO, $ra, false );
		return $ra;
	}

	public static function so_lieu() {
		return self::da_noi() ? (array) get_option( self::KHO, array() ) : array();
	}

	/**
	 * Từ khoá có người tìm mà web đang ở vị trí 5 đến 30: dễ kéo lên nhất.
	 */
	public static function co_hoi( $so = 25 ) {
		$d  = self::so_lieu();
		$ra = array();
		foreach ( isset( $d['tu'] ) ? $d['tu'] : array() as $h ) {
			if ( $h['vt'] >= 5 && $h['vt'] <= 30 && $h['hien'] >= 10 ) {
				$ra[] = $h;
			}
		}
		usort(
			$ra,
			static function ( $a, $b ) {
				return $b['hien'] - $a['hien'];
			}
		);
		return array_slice( $ra, 0, $so );
	}

	public static function cua_trang( $url ) {
		$d  = self::so_lieu();
		$ra = isset( $d['trang'][ $url ] ) ? $d['trang'][ $url ] : array( 'click' => 0, 'hien' => 0, 'vt' => 0 );
		$ra['tu'] = array();
		foreach ( isset( $d['tu'] ) ? $d['tu'] : array() as $h ) {
			if ( $h['trang'] === $url ) {
				$ra['tu'][] = $h;
			}
		}
		$ra['tu'] = array_slice( $ra['tu'], 0, 20 );
		return $ra;
	}
}
