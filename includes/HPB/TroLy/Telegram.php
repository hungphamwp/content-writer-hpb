<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Duyệt bài và nhận báo cáo qua Telegram.
 */
class Telegram {

	public static function goi( $lenh, array $than = array(), $token = '' ) {
		$token = $token ? $token : CaiDat::lay( 'tg_token' );
		if ( ! $token ) {
			return new \WP_Error( 'hpb_tl_tg', 'Chưa nối Telegram.' );
		}
		$r = wp_remote_post( 'https://api.telegram.org/bot' . $token . '/' . $lenh, array( 'timeout' => 15, 'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( (object) $than ) ) );
		if ( is_wp_error( $r ) ) {
			// Không để lộ token nằm trong địa chỉ gọi.
			return new \WP_Error( 'hpb_tl_tg', 'Không gọi được Telegram: ' . str_replace( $token, '***', $r->get_error_message() ) );
		}
		$d = json_decode( wp_remote_retrieve_body( $r ), true );
		return ! empty( $d['ok'] ) ? $d['result'] : new \WP_Error( 'hpb_tl_tg', 'Telegram báo lỗi: ' . ( isset( $d['description'] ) ? $d['description'] : 'không rõ' ) );
	}

	/**
	 * Nối bot: kiểm token, đặt webhook, tạo mã để chủ web nhắn cho bot.
	 *
	 * @return array|\WP_Error bot, ma.
	 */
	public static function noi( $token ) {
		if ( ! preg_match( '/^\d{6,12}:[A-Za-z0-9_-]{30,50}$/', $token ) ) {
			return new \WP_Error( 'hpb_tl_tg', 'Token không đúng dạng. Lấy token ở @BotFather.' );
		}
		$bot = self::goi( 'getMe', array(), $token );
		if ( is_wp_error( $bot ) ) {
			return $bot;
		}
		$bi_mat = wp_generate_password( 40, false );
		$kq     = self::goi( 'setWebhook', array( 'url' => rest_url( 'hpb-tl/v1/telegram' ), 'secret_token' => $bi_mat, 'allowed_updates' => array( 'message', 'callback_query' ), 'drop_pending_updates' => true ), $token );
		if ( is_wp_error( $kq ) ) {
			return $kq;
		}
		$ma = strtoupper( wp_generate_password( 8, false ) );
		CaiDat::luu( array( 'tg_token' => $token, 'tg_bi_mat' => $bi_mat, 'tg_ma' => $ma, 'tg_chat' => '', 'tg_bot' => $bot['username'] ) );
		return array( 'bot' => $bot['username'], 'ma' => $ma );
	}

	public static function ngat() {
		self::goi( 'deleteWebhook' );
		CaiDat::luu( array( 'tg_token' => '', 'tg_bi_mat' => '', 'tg_ma' => '', 'tg_chat' => '', 'tg_bot' => '' ) );
	}

	public static function gui( $chu, array $nut = array() ) {
		$chat = CaiDat::lay( 'tg_chat' );
		if ( ! $chat || ! CaiDat::lay( 'tg_token' ) ) {
			return false;
		}
		$than = array( 'chat_id' => $chat, 'text' => mb_substr( $chu, 0, 4000 ), 'disable_web_page_preview' => true );
		if ( $nut ) {
			$than['reply_markup'] = array( 'inline_keyboard' => $nut );
		}
		return ! is_wp_error( self::goi( 'sendMessage', $than ) );
	}

	/**
	 * Gửi bài kèm nút Đăng / Viết lại / Bỏ.
	 */
	public static function xin_duyet( $viec_id ) {
		$v = Viec::doc( $viec_id );
		if ( ! $v || ! CaiDat::lay( 'tg_chat' ) ) {
			return;
		}
		$chan = is_array( $v['kiem'] ) && ! empty( $v['kiem']['chan'] ) ? "\n\nCần xem kỹ:\n- " . implode( "\n- ", $v['kiem']['chan'] ) : '';
		if ( 'lam_moi' === $v['loai'] ) {
			$de  = $v['de_xuat'];
			$chu = "LÀM MỚI BÀI CŨ\n" . $v['tieu_de'] . "\n\nVì sao: " . $v['ly_do'] . "\nTiêu đề tìm kiếm mới: " . $de['meta_title'] . "\n\nPhần thêm vào:\n" . mb_substr( wp_strip_all_tags( $de['them'] ), 0, 900 ) . $chan;
			$nut = array( array( array( 'text' => 'Áp dụng', 'callback_data' => 'dang:' . $viec_id ), array( 'text' => 'Bỏ qua', 'callback_data' => 'bo:' . $viec_id ) ) );
		} else {
			$chu = 'BÀI MỚI CHỜ DUYỆT, ' . (int) $v['diem'] . " ĐIỂM\n" . $v['tieu_de'] . "\n\n" . mb_substr( trim( preg_replace( '/\s+/u', ' ', html_entity_decode( wp_strip_all_tags( get_post_field( 'post_content', $v['bai'] ) ), ENT_QUOTES, 'UTF-8' ) ) ), 0, 700 ) . '...' . $chan;
			$nut = array(
				array( array( 'text' => 'Đăng', 'callback_data' => 'dang:' . $viec_id ), array( 'text' => 'Viết lại', 'callback_data' => 'lai:' . $viec_id ), array( 'text' => 'Bỏ', 'callback_data' => 'bo:' . $viec_id ) ),
				array( array( 'text' => 'Đọc và sửa trên web', 'url' => admin_url( 'post.php?action=edit&post=' . (int) $v['bai'] ) ) ),
			);
		}
		self::gui( $chu, $nut );
	}

	/**
	 * Webhook. Chỉ nhận khi đúng mã bí mật, chỉ nghe đúng 1 người đã nối.
	 */
	public static function nhan( \WP_REST_Request $r ) {
		$bi_mat = (string) CaiDat::lay( 'tg_bi_mat' );
		if ( '' === $bi_mat || ! hash_equals( $bi_mat, (string) $r->get_header( 'x_telegram_bot_api_secret_token' ) ) ) {
			return new \WP_REST_Response( null, 403 );
		}
		$d  = $r->get_json_params();
		$ok = new \WP_REST_Response( array( 'ok' => true ) );
		if ( ! empty( $d['callback_query'] ) ) {
			$q = $d['callback_query'];
			if ( ! isset( $q['from']['id'], $q['message']['chat']['id'] ) || (string) $q['message']['chat']['id'] !== (string) CaiDat::lay( 'tg_chat' ) ) {
				return $ok;
			}
			$kq = self::bam( isset( $q['data'] ) ? (string) $q['data'] : '' );
			self::goi( 'answerCallbackQuery', array( 'callback_query_id' => $q['id'], 'text' => mb_substr( $kq[1], 0, 190 ) ) );
			if ( $kq[0] ) {
				self::goi( 'editMessageReplyMarkup', array( 'chat_id' => $q['message']['chat']['id'], 'message_id' => $q['message']['message_id'], 'reply_markup' => array( 'inline_keyboard' => array() ) ) );
			}
			self::gui( $kq[1] );
			return $ok;
		}
		$m = isset( $d['message'] ) ? $d['message'] : array();
		if ( empty( $m['text'] ) || empty( $m['chat']['id'] ) || 'private' !== ( isset( $m['chat']['type'] ) ? $m['chat']['type'] : '' ) ) {
			return $ok;
		}
		$chu = trim( (string) $m['text'] );
		$ma  = (string) CaiDat::lay( 'tg_ma' );
		if ( '' !== $ma && preg_match( '/^(?:\/start\s+)?([A-Za-z0-9]{8})$/', $chu, $x ) && hash_equals( $ma, $x[1] ) ) {
			CaiDat::luu( array( 'tg_chat' => (string) $m['chat']['id'], 'tg_ma' => '' ) );
			self::gui( "Đã nối với " . home_url( '/' ) . ".\n\nLệnh dùng được:\n/baocao xem số liệu 7 ngày\n/viet <chủ đề> thêm bài vào đầu hàng đợi\n/hangdoi xem bài sắp viết\n/dung tạm dừng trợ lý\n/chay chạy lại" );
			return $ok;
		}
		if ( (string) $m['chat']['id'] === (string) CaiDat::lay( 'tg_chat' ) ) {
			self::gui( self::lenh( $chu ) );
		}
		return $ok;
	}

	private static function bam( $data ) {
		if ( ! preg_match( '/^(dang|lai|bo):(\d+)$/', $data, $m ) ) {
			return array( false, 'Nút không hợp lệ.' );
		}
		$id = (int) $m[2];
		if ( 'dang' === $m[1] ) {
			$kq  = Viet::dang( $id, 'duyệt qua Telegram' );
			$v   = Viec::doc( $id );
			$bao = 'Đã đăng: ' . ( $v && $v['bai'] ? get_permalink( $v['bai'] ) : '' );
		} elseif ( 'lai' === $m[1] ) {
			$kq  = Viet::viet_lai( $id );
			$bao = 'Đã xếp viết lại, bản mới sẽ được gửi khi xong.';
			if ( ! is_wp_error( $kq ) ) {
				Nhip::chay_som( $id );
			}
		} else {
			$kq  = Viet::bo( $id, 'qua Telegram' );
			$bao = 'Đã bỏ.';
		}
		return array( true, is_wp_error( $kq ) ? $kq->get_error_message() : $bao );
	}

	private static function lenh( $chu ) {
		$p    = preg_split( '/\s+/u', $chu, 2 );
		$them = isset( $p[1] ) ? trim( $p[1] ) : '';
		switch ( strtolower( preg_replace( '/@.*/', '', $p[0] ) ) ) {
			case '/baocao':
				return BaoCao::thanh_chu( BaoCao::du_lieu() );
			case '/viet':
				if ( ! $them ) {
					return 'Gõ thêm chủ đề, ví dụ: /viet cách chọn sữa rửa mặt cho da dầu';
				}
				$id = Viec::them( array( 'tieu_de' => mb_strtoupper( mb_substr( $them, 0, 1 ) ) . mb_substr( $them, 1 ), 'tu_khoa' => mb_substr( $them, 0, 60 ), 'ly_do' => 'Chủ web yêu cầu qua Telegram', 'uu_tien' => 0 ) );
				if ( is_wp_error( $id ) ) {
					return $id->get_error_message();
				}
				Nhip::chay_som( $id );
				return 'Đang viết, xong sẽ gửi lại đây.';
			case '/hangdoi':
				$ra = array();
				foreach ( Viec::ds( 'cho', 10 ) as $i => $v ) {
					$ra[] = ( $i + 1 ) . '. ' . $v['tieu_de'];
				}
				return $ra ? "Sắp viết:\n" . implode( "\n", $ra ) : 'Hàng đợi đang trống.';
			case '/dung':
				Nhip::bat( false );
				return 'Đã tạm dừng. Gõ /chay để chạy lại.';
			case '/chay':
				Nhip::bat( true );
				return 'Trợ lý đang chạy.';
		}
		return "Lệnh dùng được: /baocao, /viet <chủ đề>, /hangdoi, /dung, /chay";
	}
}
