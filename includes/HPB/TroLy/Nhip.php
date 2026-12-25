<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Nhịp chạy hằng giờ. Mỗi nhịp chỉ làm 1 việc nặng để không quá tải máy chủ.
 */
class Nhip {

	const HOOK = 'hpb_tl_nhip';
	const SOM  = 'hpb_tl_lam_ngay';
	const KHOA = 'hpb_tl_khoa';
	const MOC  = 'hpb_tl_moc';

	public function __construct() {
		add_action( self::HOOK, array( __CLASS__, 'chay' ) );
		add_action( self::SOM, array( __CLASS__, 'lam_ngay' ) );
		add_action( 'init', array( __CLASS__, 'giu_lich' ), 20 );
		add_action( 'init', array( __CLASS__, 'tep_khoa' ), 1 );
		add_action( 'transition_post_status', array( __CLASS__, 'bao_may_tim' ), 20, 3 );
	}

	public static function giu_lich() {
		$bat = CaiDat::lay( 'bat' );
		$co  = wp_next_scheduled( self::HOOK );
		if ( $bat && ! $co ) {
			wp_schedule_event( time() + 60, 'hourly', self::HOOK );
		} elseif ( ! $bat && $co ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	public static function bat( $bat ) {
		CaiDat::luu( array( 'bat' => $bat ? 1 : 0 ) );
		self::giu_lich();
		NhatKy::ghi( $bat ? 'Trợ lý bắt đầu chạy.' : 'Trợ lý tạm dừng.', 'bat_tat' );
	}

	/**
	 * Khoá nguyên tử: 2 tiến trình cron chạy cùng lúc thì chỉ 1 bên làm.
	 */
	private static function khoa() {
		global $wpdb;
		$cu = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", self::KHOA ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $cu && $cu < time() - 20 * MINUTE_IN_SECONDS ) {
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name=%s AND option_value=%s", self::KHOA, $cu ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			// Việc bị ngắt giữa chừng (máy chủ tắt, hết giờ chạy) được trả lại hàng đợi.
			foreach ( Viec::ds( 'dang_lam', 20 ) as $v ) {
				Viec::dat( $v['id'], array( 'tt' => (int) $v['thu'] >= 2 ? 'loi' : 'cho', 'thu' => (int) $v['thu'] + 1, 'loi' => 'Bị ngắt giữa chừng.' ) );
			}
		}
		return (bool) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name,option_value,autoload) VALUES (%s,%s,'no')", self::KHOA, time() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private static function mo() {
		global $wpdb;
		$wpdb->delete( $wpdb->options, array( 'option_name' => self::KHOA ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	public static function dang_ban() {
		global $wpdb;
		$cu = (int) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", self::KHOA ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return $cu > time() - 20 * MINUTE_IN_SECONDS;
	}

	private static function moc( $k, $dat = false ) {
		$m = (array) get_option( self::MOC, array() );
		if ( $dat ) {
			$m[ $k ] = time();
			update_option( self::MOC, $m, false );
		}
		return isset( $m[ $k ] ) ? (int) $m[ $k ] : 0;
	}

	/**
	 * Chạy 1 việc bất kỳ trong khoá.
	 *
	 * @return mixed|\WP_Error
	 */
	public static function trong_khoa( callable $viec ) {
		if ( ! self::khoa() ) {
			return new \WP_Error( 'hpb_tl_ban', 'Trợ lý đang làm việc khác, đợi vài phút rồi thử lại.' );
		}
		ignore_user_abort( true );
		if ( function_exists( 'set_time_limit' ) ) {
			set_time_limit( 600 ); // phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		}
		try {
			return $viec();
		} catch ( \Throwable $e ) {
			NhatKy::ghi( 'Lỗi: ' . $e->getMessage(), 'loi' );
			return new \WP_Error( 'hpb_tl_loi', $e->getMessage() );
		} finally {
			self::mo();
		}
	}

	/** Bài viết theo yêu cầu cũng tính vào lịch, để không viết dồn trong ngày. */
	public static function da_viet() {
		self::moc( 'viet', true );
	}

	public static function chay() {
		if ( ! CaiDat::lay( 'bat' ) ) {
			return;
		}
		self::trong_khoa( array( __CLASS__, 'mot_nhip' ) );
	}

	public static function mot_nhip() {
		$c   = CaiDat::tat_ca();
		$gio = (int) wp_date( 'G' );
		$nay = time();

		if ( TimKiem::da_noi() && $nay - self::moc( 'gsc' ) > DAY_IN_SECONDS ) {
			self::moc( 'gsc', true );
			$r = TimKiem::tai();
			if ( is_wp_error( $r ) ) {
				NhatKy::ghi( $r->get_error_message(), 'loi' );
			}
		}
		if ( $nay - self::moc( 'don' ) > DAY_IN_SECONDS ) {
			self::moc( 'don', true );
			NhatKy::don();
		}
		if ( $gio < (int) $c['gio'] ) {
			return 'cho_gio';
		}
		// Thứ hai: báo cáo tuần.
		if ( '1' === wp_date( 'N' ) && $nay - self::moc( 'bao_cao' ) > 2 * DAY_IN_SECONDS ) {
			self::moc( 'bao_cao', true );
			BaoCao::lap();
			return 'bao_cao';
		}
		if ( ! AI::san_sang() ) {
			return 'chua_co_khoa';
		}
		// Dừng viết khi chủ web chưa kịp duyệt, tránh dồn bài và tốn tiền AI.
		$ton = count( Viec::ds( 'cho_duyet', 20 ) );
		$den = $nay - self::moc( 'viet' ) >= 7 / max( 1, (int) $c['bai_tuan'] ) * DAY_IN_SECONDS - 2 * HOUR_IN_SECONDS;
		if ( $den && $ton < 5 ) {
			$ds = Viec::ds( 'cho', 1, 'viet' );
			if ( ! $ds ) {
				if ( $nay - self::moc( 'ke_hoach' ) < 20 * HOUR_IN_SECONDS ) {
					return 'cho_ke_hoach';
				}
				self::moc( 'ke_hoach', true );
				$r = KeHoach::tim_chu_de( max( 5, (int) $c['bai_tuan'] * 2 ) );
				if ( is_wp_error( $r ) ) {
					NhatKy::ghi( 'Chưa tìm được chủ đề: ' . $r->get_error_message(), 'loi' );
				}
				return 'ke_hoach';
			}
			$r = Viet::lam( $ds[0]['id'] );
			if ( ! is_wp_error( $r ) ) {
				self::moc( 'viet', true );
			}
			return 'viet';
		}
		if ( $c['lam_moi'] && $ton < 5 && $nay - self::moc( 'lam_moi' ) > 7 * DAY_IN_SECONDS ) {
			self::moc( 'lam_moi', true );
			LamMoi::lam();
			return 'lam_moi';
		}
		return 'nghi';
	}

	/**
	 * Lần viết kế tiếp (dự kiến).
	 */
	public static function lan_toi() {
		$c   = CaiDat::tat_ca();
		$luc = max( time(), self::moc( 'viet' ) + (int) ( 7 / max( 1, (int) $c['bai_tuan'] ) * DAY_IN_SECONDS ) - 2 * HOUR_IN_SECONDS );
		if ( (int) wp_date( 'G', $luc ) < (int) $c['gio'] ) {
			$luc = ( new \DateTime( wp_date( 'Y-m-d', $luc ) . sprintf( ' %02d:00', $c['gio'] ), wp_timezone() ) )->getTimestamp();
		}
		return $luc;
	}

	/**
	 * Xếp 1 việc chạy ngay ở nền.
	 */
	public static function chay_som( $viec_id ) {
		wp_schedule_single_event( time(), self::SOM, array( (int) $viec_id ) );
		spawn_cron();
	}

	public static function lam_ngay( $viec_id ) {
		$r = self::trong_khoa(
			static function () use ( $viec_id ) {
				$v = Viec::doc( $viec_id );
				return $v && 'cho' === $v['tt'] ? Viet::lam( $viec_id ) : null;
			}
		);
		if ( is_wp_error( $r ) && 'hpb_tl_ban' === $r->get_error_code() ) {
			wp_schedule_single_event( time() + 3 * MINUTE_IN_SECONDS, self::SOM, array( (int) $viec_id ) );
		}
	}

	/**
	 * Báo Bing và các máy tìm kiếm dùng chuẩn IndexNow khi có bài mới.
	 */
	public static function bao_may_tim( $moi, $cu, $p ) {
		if ( 'publish' !== $moi || 'post' !== $p->post_type || ! CaiDat::lay( 'indexnow' ) || ! get_post_meta( $p->ID, '_hpb_tl', true ) ) {
			return;
		}
		$khoa = self::khoa_indexnow();
		wp_remote_post( 'https://api.indexnow.org/indexnow', array( 'blocking' => false, 'timeout' => 5, 'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( array( 'host' => wp_parse_url( home_url(), PHP_URL_HOST ), 'key' => $khoa, 'keyLocation' => home_url( '/' . $khoa . '.txt' ), 'urlList' => array( get_permalink( $p ) ) ) ) ) );
	}

	/**
	 * Trả tệp khoá IndexNow ở thư mục gốc (chuẩn này yêu cầu khoá nằm ở gốc web).
	 */
	public static function tep_khoa() {
		$duong = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH ) : '';
		if ( '.txt' === substr( $duong, -4 ) && CaiDat::lay( 'indexnow' ) && basename( $duong, '.txt' ) === self::khoa_indexnow() ) {
			header( 'Content-Type: text/plain; charset=utf-8' );
			echo esc_html( self::khoa_indexnow() );
			exit;
		}
	}

	public static function khoa_indexnow() {
		return substr( hash_hmac( 'sha256', 'indexnow', wp_salt( 'auth' ) ), 0, 32 );
	}
}
