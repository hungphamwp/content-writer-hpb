<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Đếm lượt đọc và lượt khách liên hệ theo từng bài. Không cookie, không lưu IP hay thông tin cá nhân.
 */
class SoLieu {

	public function __construct() {
		add_action( 'wp_footer', array( $this, 'ma_do' ), 99 );
	}

	public static function bang() {
		global $wpdb;
		return $wpdb->prefix . 'hpb_tl_so_lieu';
	}

	public static function tao_bang() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta(
			'CREATE TABLE ' . self::bang() . " (
			bai bigint(20) unsigned NOT NULL,
			ngay date NOT NULL,
			xem int(10) unsigned NOT NULL DEFAULT 0,
			lien_he int(10) unsigned NOT NULL DEFAULT 0,
			tu_ai int(10) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (bai,ngay),
			KEY ngay (ngay)
			) " . $wpdb->get_charset_collate() . ';'
		);
	}

	/** Chỉ đếm sau khi chủ web đã thiết lập Trợ lý hoặc nối MCP. */
	private static function duoc_dem() {
		return CaiDat::lay( 'do_luong' ) && ( CaiDat::lay( 'da_thiet_lap' ) || CaiDat::lay( 'mcp_hash' ) );
	}

	/**
	 * Mã đo ở trang ngoài. Khách đọc bài rồi sang trang khác mới liên hệ vẫn được tính cho bài đọc đầu tiên.
	 */
	public function ma_do() {
		if ( ! self::duoc_dem() || current_user_can( 'edit_posts' ) || is_preview() ) {
			return;
		}
		$bai = is_singular( 'post' ) ? get_queried_object_id() : 0;
		$url = rest_url( 'hpb-tl/v1/do' );
		?>
<script>
(function(){try{var b=<?php echo (int) $bai; ?>,u=<?php echo wp_json_encode( $url ); ?>,s=sessionStorage,g=function(l,p){var d=JSON.stringify({b:p,l:l,r:/chatgpt\.com|openai\.com|perplexity\.ai|gemini\.google|claude\.ai|copilot\.microsoft/.test(document.referrer)?1:0});if(!(navigator.sendBeacon&&navigator.sendBeacon(u,d)))fetch(u,{method:'POST',body:d,keepalive:true})};
if(b){if(!s.getItem('hpbtl_dau'))s.setItem('hpbtl_dau',b);if(!s.getItem('hpbtl_x'+b)){s.setItem('hpbtl_x'+b,1);g('x',b)}}
var lh=function(){var d=+s.getItem('hpbtl_dau');if(d&&!s.getItem('hpbtl_lh')){s.setItem('hpbtl_lh',1);g('l',d)}};
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('a[href]');if(a&&/^(tel:|sms:|mailto:)|\/\/(www\.)?(zalo\.me|m\.me|wa\.me|t\.me)\//i.test(a.getAttribute('href')))lh()},true);
document.addEventListener('wpcf7mailsent',lh);document.addEventListener('submit',function(e){var f=e.target;if(!f.closest('.wpcf7')&&f.querySelector('input[type=tel],input[type=email]')&&!f.querySelector('input[type=password]'))lh()},true)}catch(e){}})();
</script>
		<?php
	}

	/**
	 * Nhận lượt đo từ trình duyệt khách.
	 */
	public static function nhan( \WP_REST_Request $r ) {
		$d   = json_decode( $r->get_body(), true );
		$bai = isset( $d['b'] ) ? absint( $d['b'] ) : 0;
		$ok  = new \WP_REST_Response( null, 204 );
		$ua  = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( ! self::duoc_dem() || ! $bai || 'post' !== get_post_type( $bai ) || 'publish' !== get_post_status( $bai ) || '' === $ua || preg_match( '/bot|crawl|spider|slurp|headless|preview|curl|wget|python/i', $ua ) ) {
			return $ok;
		}
		// Chặn 1 máy bơm số: tối đa 40 lượt mỗi giờ. Chỉ giữ mã băm có muối, tự xoá sau 1 giờ.
		$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$khoa = 'hpbtl_' . substr( hash_hmac( 'sha256', $ip . gmdate( 'YmdH' ), wp_salt( 'nonce' ) ), 0, 20 );
		$lan  = (int) get_transient( $khoa );
		if ( $lan >= 40 ) {
			return $ok;
		}
		set_transient( $khoa, $lan + 1, HOUR_IN_SECONDS );
		$lh = isset( $d['l'] ) && 'l' === $d['l'];
		self::cong( $bai, $lh ? 0 : 1, $lh ? 1 : 0, ! $lh && ! empty( $d['r'] ) ? 1 : 0 );
		return $ok;
	}

	public static function cong( $bai, $xem, $lien_he, $tu_ai, $ngay = '' ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB
		$wpdb->query( $wpdb->prepare( 'INSERT INTO ' . self::bang() . ' (bai,ngay,xem,lien_he,tu_ai) VALUES (%d,%s,%d,%d,%d) ON DUPLICATE KEY UPDATE xem=xem+VALUES(xem), lien_he=lien_he+VALUES(lien_he), tu_ai=tu_ai+VALUES(tu_ai)', $bai, $ngay ? $ngay : wp_date( 'Y-m-d' ), $xem, $lien_he, $tu_ai ) );
	}

	private static function ngay_truoc( $n ) {
		return wp_date( 'Y-m-d', time() - $n * DAY_IN_SECONDS );
	}

	/**
	 * Tổng trong khoảng [từ, đến) tính bằng số ngày trước hôm nay.
	 */
	public static function tong( $tu, $den = -1, $bai = 0 ) {
		global $wpdb;
		$them = $bai ? $wpdb->prepare( ' AND bai=%d', $bai ) : '';
		// phpcs:ignore WordPress.DB
		$h = $wpdb->get_row( $wpdb->prepare( 'SELECT COALESCE(SUM(xem),0) xem, COALESCE(SUM(lien_he),0) lien_he, COALESCE(SUM(tu_ai),0) tu_ai FROM ' . self::bang() . ' WHERE ngay > %s AND ngay <= %s' . $them, self::ngay_truoc( $tu ), self::ngay_truoc( max( 0, $den ) ) ), ARRAY_A );
		return array_map( 'intval', $h ? $h : array( 'xem' => 0, 'lien_he' => 0, 'tu_ai' => 0 ) );
	}

	public static function theo_ngay( $so ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB
		$h  = $wpdb->get_results( $wpdb->prepare( 'SELECT ngay, SUM(xem) xem, SUM(lien_he) lien_he FROM ' . self::bang() . ' WHERE ngay > %s GROUP BY ngay', self::ngay_truoc( $so ) ), OBJECT_K );
		$ra = array();
		for ( $i = $so - 1; $i >= 0; $i-- ) {
			$n    = self::ngay_truoc( $i );
			$ra[] = array( 'ngay' => $n, 'xem' => isset( $h[ $n ] ) ? (int) $h[ $n ]->xem : 0, 'lien_he' => isset( $h[ $n ] ) ? (int) $h[ $n ]->lien_he : 0 );
		}
		return $ra;
	}

	/**
	 * Bài hiệu quả nhất: xếp theo khách liên hệ trước, lượt đọc sau.
	 */
	public static function bai_tot( $ngay = 28, $so = 10 ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB
		$h  = $wpdb->get_results( $wpdb->prepare( 'SELECT bai, SUM(xem) xem, SUM(lien_he) lien_he, SUM(tu_ai) tu_ai FROM ' . self::bang() . " s JOIN {$wpdb->posts} p ON p.ID=s.bai AND p.post_status='publish' WHERE ngay > %s GROUP BY bai ORDER BY lien_he DESC, xem DESC LIMIT %d", self::ngay_truoc( $ngay ), $so ) );
		$ra = array();
		foreach ( $h as $x ) {
			$ra[] = array( 'bai' => (int) $x->bai, 'tieu_de' => html_entity_decode( get_the_title( $x->bai ), ENT_QUOTES, 'UTF-8' ), 'link' => get_permalink( $x->bai ), 'xem' => (int) $x->xem, 'lien_he' => (int) $x->lien_he, 'tu_ai' => (int) $x->tu_ai );
		}
		return $ra;
	}
}
