<?php

namespace AIContentWriter\HPB\TroLy;

defined( 'ABSPATH' ) || exit;

/**
 * Trang quản trị "Trợ lý" và các lệnh AJAX của nó.
 */
class Trang {

	const SLUG = 'aicw-tro-ly';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'menu' ), 12 );
		add_action( 'admin_enqueue_scripts', array( $this, 'tep' ), 20 );
		add_action( 'admin_head', array( $this, 'gon_menu' ) );
		add_action( 'admin_init', array( $this, 'toi_thiet_lap' ) );
		add_action( 'wp_ajax_hpb_tl', array( $this, 'ajax' ) );
	}

	public function menu() {
		$cho = CaiDat::lay( 'da_thiet_lap' ) ? count( Viec::ds( 'cho_duyet', 20 ) ) : 0;
		add_submenu_page( 'ai-content-writer', 'Trợ lý', 'Trợ lý' . ( $cho ? ' <span class="awaiting-mod"><span>' . (int) $cho . '</span></span>' : '' ), 'manage_options', self::SLUG, array( $this, 've' ), 1 );
	}

	/** Thanh bên chỉ còn Trợ lý; các trang nâng cao vẫn mở được từ nút Nâng cao ở đầu trang. */
	public function gon_menu() {
		foreach ( array( 'ai-content-writer', 'aicw-campaigns', 'aicw-generate-content', 'aicw-logs', 'aicw-settings', 'aicw-help', 'aicw-seo-plan' ) as $s ) {
			remove_submenu_page( 'ai-content-writer', $s );
		}
	}

	public function toi_thiet_lap() {
		if ( ! get_transient( 'hpb_tl_vua_bat' ) || wp_doing_ajax() ) {
			return;
		}
		delete_transient( 'hpb_tl_vua_bat' );
		if ( isset( $_GET['activate-multi'] ) || is_network_admin() || ! current_user_can( 'manage_options' ) || self::da_xong() ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ) );
		exit;
	}

	private static function da_xong() {
		return CaiDat::lay( 'da_thiet_lap' ) || CaiDat::lay( 'mcp_hash' );
	}

	public function tep( $hook ) {
		if ( false === strpos( $hook, self::SLUG ) ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'hpb-tro-ly', AICW_ASSETS_URL . 'css/hpb-tro-ly.css', array( 'aicw-admin', 'dashicons' ), AICW_VERSION );
		wp_enqueue_script( 'hpb-tro-ly', AICW_ASSETS_URL . 'js/hpb-tro-ly.js', array(), AICW_VERSION, true );
		wp_localize_script( 'hpb-tro-ly', 'hpbTroLy', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'hpb_tl' ) ) );
	}

	private static function link( $tab ) {
		return admin_url( 'admin.php?page=' . self::SLUG . '&tab=' . $tab );
	}

	/* ---------- AJAX ---------- */

	public function ajax() {
		check_ajax_referer( 'hpb_tl', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'chu' => 'Bạn không có quyền làm việc này.' ), 403 );
		}
		$viec = isset( $_POST['viec'] ) ? sanitize_key( $_POST['viec'] ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- làm sạch theo từng trường ở dưới.
		$vao = isset( $_POST['d'] ) && is_array( $_POST['d'] ) ? wp_unslash( $_POST['d'] ) : array();
		$id  = isset( $vao['id'] ) ? absint( $vao['id'] ) : 0;
		$kq  = $this->lam( $viec, $vao, $id );
		if ( is_wp_error( $kq ) ) {
			wp_send_json_error( array( 'chu' => $kq->get_error_message() ) );
		}
		wp_send_json_success( is_array( $kq ) ? $kq : array( 'chu' => (string) $kq ) );
	}

	private function lam( $viec, array $vao, $id ) {
		switch ( $viec ) {
			case 'tinh_hinh':
				$v = $id ? Viec::doc( $id ) : null;
				return array( 'ban' => Nhip::dang_ban(), 'buoc' => (int) get_option( Viet::BUOC, 1 ), 'tt' => $v ? $v['tt'] : '', 'loi' => $v ? $v['loi'] : '', 'link' => $v && 'xong' === $v['tt'] ? get_permalink( $v['bai'] ) : '', 'tg' => (bool) CaiDat::lay( 'tg_chat' ) );
			case 'luu':
				CaiDat::luu( CaiDat::lam_sach( $vao ) );
				return 'Đã lưu.';
			case 'khoa_ai':
				return $this->khoa_ai( $vao );
			case 'doc_web':
				$r = KeHoach::doc_web();
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã đọc web. Kiểm lại từng dòng rồi sửa cho đúng.', 'dien' => $r );
			case 'bat_dau':
				CaiDat::luu( array( 'da_thiet_lap' => 1 ) );
				Nhip::bat( true );
				return array( 'chu' => 'Trợ lý đã chạy.', 'toi' => self::link( 'hom-nay' ) . ( $id ? '&viet=' . $id : '' ) );
			case 'ho_so':
				$sach = CaiDat::lam_sach( $vao );
				if ( empty( $sach['ho_so'] ) ) {
					return new \WP_Error( 'x', 'Ghi vài dòng về việc bạn bán gì đã nhé.' );
				}
				CaiDat::luu( $sach );
				if ( count( Viec::ds( 'cho', 3, 'viet' ) ) < 3 ) {
					$r = Nhip::trong_khoa(
						static function () {
							return KeHoach::tim_chu_de( 5 );
						}
					);
					if ( is_wp_error( $r ) ) {
						return $r;
					}
				}
				return array( 'chu' => 'Đã có chủ đề cho bạn chọn.', 'toi' => self::link( 'hom-nay' ) );
			case 'viet_moi':
				$chu = isset( $vao['chu'] ) ? trim( sanitize_text_field( $vao['chu'] ) ) : '';
				if ( mb_strlen( $chu ) < 4 ) {
					return new \WP_Error( 'x', 'Gõ chủ đề bạn muốn viết, ví dụ: cách chọn kem chống nắng.' );
				}
				$r = Viec::them( array( 'tieu_de' => mb_strtoupper( mb_substr( $chu, 0, 1 ) ) . mb_substr( $chu, 1, 140 ), 'tu_khoa' => mb_substr( $chu, 0, 60 ), 'ly_do' => 'Bạn yêu cầu', 'uu_tien' => 0 ) );
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Bắt đầu viết.', 'id' => $r );
			case 'luu_sua':
			case 'dat_anh':
			case 'dung_so':
				return $this->sua_nhap( $viec, $vao, $id );
			case 'bat':
			case 'dung':
				Nhip::bat( 'bat' === $viec );
				return array( 'chu' => 'bat' === $viec ? 'Trợ lý đang chạy.' : 'Đã tạm dừng.', 'nap' => 1 );
			case 'tim_chu_de':
				$g = isset( $vao['goi_y'] ) ? sanitize_text_field( $vao['goi_y'] ) : '';
				$r = Nhip::trong_khoa(
					static function () use ( $g ) {
						return KeHoach::tim_chu_de( 6, $g );
					}
				);
				return is_wp_error( $r ) ? $r : array( 'chu' => $r ? 'Đã thêm ' . $r . ' chủ đề.' : 'Chưa tìm được chủ đề mới không trùng bài cũ.', 'nap' => 1 );
			case 'viet':
				$r = Nhip::trong_khoa(
					static function () use ( $id ) {
						return Viet::lam( $id );
					}
				);
				if ( ! is_wp_error( $r ) ) {
					Nhip::da_viet();
				}
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Viết xong, ' . $r['diem'] . ' điểm.', 'nap' => 1 );
			case 'lam_moi':
				$r = Nhip::trong_khoa( array( LamMoi::class, 'lam' ) );
				return is_wp_error( $r ) ? $r : array( 'chu' => $r ? 'Đã soạn bản làm mới.' : 'Chưa có bài nào cần làm mới.', 'nap' => 1 );
			case 'bao_cao':
				$r = Nhip::trong_khoa(
					static function () {
						return BaoCao::lap( false );
					}
				);
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã lập báo cáo.', 'nap' => 1 );
			case 'dang':
				$r = Viet::dang( $id, 'bạn duyệt' );
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã đăng.', 'nap' => 1, 'link' => (string) get_permalink( (int) Viec::doc( $id )['bai'] ) );
			case 'bo':
				$r = Viet::bo( $id, 'bạn bỏ' );
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã bỏ.', 'nap' => 1 );
			case 'viet_lai':
				$r = Viet::viet_lai( $id, isset( $vao['gop_y'] ) ? $vao['gop_y'] : '' );
				if ( is_wp_error( $r ) ) {
					return $r;
				}
				return array( 'chu' => 'Đang viết lại.', 'id' => $id );
			case 'hoan_tac':
				$r = NhatKy::hoan_tac( $id );
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã hoàn tác.', 'nap' => 1 );
			case 'tg_noi':
				$r = Telegram::noi( isset( $vao['token'] ) ? trim( sanitize_text_field( $vao['token'] ) ) : '' );
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã nhận bot. Làm nốt bước nhắn mã.', 'nap' => 1 );
			case 'tg_ngat':
				Telegram::ngat();
				return array( 'chu' => 'Đã ngắt Telegram.', 'nap' => 1 );
			case 'gsc_noi':
				$j = isset( $vao['json'] ) ? trim( (string) $vao['json'] ) : '';
				$r = TimKiem::noi( $j );
				if ( ! is_wp_error( $r ) ) {
					$r = TimKiem::tai();
				}
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã nối Search Console.', 'nap' => 1 );
			case 'gsc_ngat':
				CaiDat::luu( array( 'gsc_json' => '', 'gsc_site' => '' ) );
				delete_option( TimKiem::KHO );
				delete_transient( 'hpb_tl_gsc_the' );
				return array( 'chu' => 'Đã ngắt Search Console.', 'nap' => 1 );
			case 'mcp_tao':
				return array( 'chu' => 'Đã tạo khoá. Chép lại ngay, khoá chỉ hiện 1 lần.', 'khoa' => Mcp::tao_khoa( isset( $vao['quyen'] ) ? sanitize_key( $vao['quyen'] ) : 'nhap' ) );
			case 'mcp_ngat':
				CaiDat::luu( array( 'mcp_hash' => '', 'mcp_user' => 0 ) );
				return array( 'chu' => 'Đã thu hồi khoá.', 'nap' => 1 );
		}
		return new \WP_Error( 'x', 'Không có lệnh này.' );
	}

	private function khoa_ai( array $vao ) {
		$khoa = isset( $vao['khoa'] ) ? trim( sanitize_text_field( $vao['khoa'] ) ) : '';
		// Nhận ra bên cấp khoá theo phần đầu, người dùng không phải chọn.
		$ten = 0 === strpos( $khoa, 'sk-' ) ? 'chatgpt' : 'gemini';
		if ( strlen( $khoa ) < 15 ) {
			return new \WP_Error( 'x', 'Khoá này thiếu ký tự. Bấm nút chép ở trang lấy khoá rồi dán lại nhé.' );
		}
		$lop = aicw_get_ai_providers()[ $ten ];
		$thu = ( new $lop( $khoa ) )->get_models( true );
		if ( is_wp_error( $thu ) ) {
			return new \WP_Error( 'x', 'Khoá chưa dùng được: ' . $thu->get_error_message() );
		}
		update_option( 'chatgpt' === $ten ? 'aicw_chatgpt_api_secret_key' : 'aicw_gemini_api_key', $khoa );
		update_option( 'aicw_provider', $ten );
		return array( 'chu' => 'Khoá dùng được, đã lưu.', 'nap' => 1 );
	}

	/** Sửa bài nháp ngay trong khung xem bài. */
	private function sua_nhap( $viec, array $vao, $id ) {
		$v = Viec::doc( $id );
		if ( ! $v || 'cho_duyet' !== $v['tt'] || 'viet' !== $v['loai'] || 'draft' !== get_post_status( $v['bai'] ) ) {
			return new \WP_Error( 'x', 'Bài này không còn là bản nháp.' );
		}
		$chu = 'Đã lưu.';
		if ( 'luu_sua' === $viec ) {
			$tieu_de = isset( $vao['tieu_de'] ) ? sanitize_text_field( $vao['tieu_de'] ) : '';
			$noi     = isset( $vao['noi_dung'] ) ? wp_kses_post( $vao['noi_dung'] ) : '';
			if ( '' === $tieu_de || '' === trim( wp_strip_all_tags( $noi ) ) ) {
				return new \WP_Error( 'x', 'Tiêu đề và nội dung không được để trống.' );
			}
			$r = wp_update_post( wp_slash( array( 'ID' => $v['bai'], 'post_title' => $tieu_de, 'post_content' => $noi ) ), true );
			if ( is_wp_error( $r ) ) {
				return $r;
			}
		} elseif ( 'dat_anh' === $viec ) {
			$anh = isset( $vao['anh'] ) ? absint( $vao['anh'] ) : 0;
			if ( ! wp_attachment_is_image( $anh ) ) {
				return new \WP_Error( 'x', 'Tệp này không phải ảnh.' );
			}
			set_post_thumbnail( $v['bai'], $anh );
			$chu = 'Đã đổi ảnh.';
		} else {
			$so = array();
			foreach ( isset( $v['kiem']['chan'] ) ? (array) $v['kiem']['chan'] : array() as $x ) {
				if ( preg_match( '/hồ sơ doanh nghiệp: (.+)$/u', $x, $m ) ) {
					$so[] = $m[1];
				}
			}
			if ( $so ) {
				CaiDat::luu( array( 'ho_so' => trim( CaiDat::lay( 'ho_so' ) ) . "\n" . $v['tieu_de'] . ': ' . implode( ', ', $so ) ) );
			}
			$chu = 'Đã ghi nhớ, lần sau không hỏi lại.';
		}
		Viet::cham_lai( $id );
		return array( 'chu' => $chu, 'nap' => 1, 'mo' => $id );
	}

	/* ---------- Giao diện ---------- */

	public function ve() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'hom-nay'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$ham = array( 'hom-nay' => 'hom_nay', 'ket-qua' => 'ket_qua', 'ket-noi' => 'ket_noi', 'cai-dat' => 'cai_dat' );
		$tab = isset( $ham[ $tab ] ) ? $tab : 'hom-nay';
		echo '<div class="wrap tl">';
		if ( ! self::da_xong() && 'ket-noi' !== $tab ) {
			$this->thiet_lap();
		} else {
			$this->{$ham[ $tab ]}();
		}
		echo '</div>';
	}

	private static function icon( $ten ) {
		return '<span class="dashicons dashicons-' . esc_attr( $ten ) . '" aria-hidden="true"></span>';
	}

	private function o_ho_so() {
		$c = CaiDat::tat_ca();
		?>
		<div class="tl-dong"><label for="tl-ho_so">Bạn bán gì, giá bao nhiêu?</label>
			<textarea id="tl-ho_so" name="ho_so" rows="6" placeholder="Mỗi ý 1 dòng, ví dụ:&#10;Spa chăm sóc da mụn ở Hà Nội&#10;Gói trị mụn 500.000đ&#10;Mở cửa 9 giờ đến 20 giờ"><?php echo esc_textarea( $c['ho_so'] ); ?></textarea>
			<small>AI chỉ được dùng giá và số điện thoại ghi ở đây.</small></div>
		<div class="tl-dong"><label for="tl-khach">Khách của bạn là ai, hay lo điều gì?</label>
			<textarea id="tl-khach" name="khach" rows="2" placeholder="Ví dụ: nữ 18 đến 30 tuổi, sợ da bị kích ứng"><?php echo esc_textarea( $c['khach'] ); ?></textarea></div>
		<div class="tl-dong"><label for="tl-loi_moi">Muốn khách liên hệ bằng cách nào?</label>
			<textarea id="tl-loi_moi" name="loi_moi" rows="2" placeholder="Ví dụ: nhắn Zalo 0901 234 567 để được tư vấn"><?php echo esc_textarea( $c['loi_moi'] ); ?></textarea></div>
		<?php
	}

	private function thiet_lap() {
		$co   = AI::san_sang();
		$xong = $co ? ( CaiDat::lay( 'ho_so' ) ? 3 : 2 ) : 1;
		$buoc = isset( $_GET['buoc'] ) ? max( 1, min( $xong, absint( $_GET['buoc'] ) ) ) : $xong; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="tl-tl"><ol class="tl-tien">';
		foreach ( array( 'Nối AI', 'Giới thiệu', 'Bài đầu tiên' ) as $i => $t ) {
			$n   = $i + 1;
			$chu = '<i>' . ( $n < $buoc ? self::icon( 'yes' ) : $n ) . '</i>' . esc_html( $t );
			echo '<li class="' . ( $n < $buoc ? 'xong' : ( $n === $buoc ? 'nay' : '' ) ) . '">' . ( $n < $buoc ? '<a href="' . esc_url( self::link( 'hom-nay' ) . '&buoc=' . $n ) . '">' . $chu . '</a>' : $chu ) . '</li>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- đã escape ở trên.
		}
		echo '</ol>';
		if ( 1 === $buoc ) :
			?>
			<h1>Nối AI để bắt đầu viết</h1>
			<p class="tl-phu">Làm 1 lần, khoảng 1 phút. Chỉ cần tài khoản Google.</p>
			<ol class="tl-cach3">
				<li><i>1</i><div><b>Mở trang lấy khoá</b><p>Đăng nhập bằng Gmail của bạn.</p><a class="tl-nut chinh" href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Mở trang của Google <?php echo self::icon( 'external' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></div></li>
				<li><i>2</i><div><b>Tạo khoá rồi chép</b><p>Bấm nút <kbd>Create API key</kbd>, sau đó bấm biểu tượng chép <?php echo self::icon( 'admin-page' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> cạnh khoá.</p></div></li>
				<li><i>3</i><div><label for="tl-khoa"><b>Dán khoá vào đây</b></label><p>Dán xong, plugin tự kiểm và chuyển bước.</p><input type="password" id="tl-khoa" placeholder="Bấm vào đây rồi dán" autocomplete="off" spellcheck="false"></div></li>
			</ol>
			<?php if ( $co ) : ?><p class="tl-bao tot">Đang có khoá dùng được. <a href="<?php echo esc_url( self::link( 'hom-nay' ) . '&buoc=2' ); ?>">Giữ khoá này, đi tiếp</a></p><?php endif; ?>
			<p class="tl-phu nho">Khoá của ChatGPT (OpenAI) cũng dán được vào ô trên. Google có mức dùng miễn phí, vượt mức thì tính tiền theo tài khoản của bạn.<br>Đang dùng Claude Code? <a href="<?php echo esc_url( self::link( 'ket-noi' ) ); ?>">Nối Claude, không cần khoá</a></p>
			<?php
		elseif ( 2 === $buoc ) :
			?>
			<h1>Cho AI biết bạn bán gì</h1>
			<div class="tl-doc" id="tl-doc" hidden><span class="tl-xoay"></span><div><b>AI đang đọc web của bạn</b><p>Khoảng 20 giây. Đọc xong sẽ tự điền vào bên dưới.</p></div></div>
			<p class="tl-phu">Bạn chỉ cần xem lại và sửa chỗ chưa đúng.</p>
			<form class="tl-the" data-viec="ho_so" <?php echo CaiDat::lay( 'ho_so' ) ? '' : 'data-tu-doc="1"'; ?>>
				<?php $this->o_ho_so(); ?>
				<div class="tl-nuts"><button class="tl-nut chinh to">Đúng rồi, đi tiếp</button><button type="button" class="tl-nut to" data-viec="doc_web">Đọc lại web</button></div>
			</form>
			<?php
		else :
			$ds = Viec::ds( 'cho', 5, 'viet' );
			?>
			<h1>Chọn bài đầu tiên</h1>
			<p class="tl-phu">AI gợi ý theo điều khách hay tìm trước khi mua. Bấm 1 bài để viết thử, xong bạn đọc rồi mới đăng.</p>
			<div class="tl-chon-bai">
			<?php foreach ( $ds as $v ) : ?>
				<button data-viec="bat_dau" data-id="<?php echo (int) $v['id']; ?>"><span><b><?php echo esc_html( $v['tieu_de'] ); ?></b><?php echo esc_html( $v['ly_do'] ); ?></span><em>Viết bài này</em></button>
			<?php endforeach; ?>
			</div>
			<p class="tl-phu nho">Sau bài này, AI tự viết 3 bài mỗi tuần và luôn chờ bạn duyệt. Đổi hoặc tắt lúc nào cũng được. <button class="tl-chu" data-viec="bat_dau">Vào trang chính, chưa viết vội</button></p>
			<?php
		endif;
		echo '</div>';
	}

	private static function so_dung( $v ) {
		return $v['kiem'] && ! empty( $v['kiem']['chan'] ) && preg_grep( '/hồ sơ doanh nghiệp: /u', $v['kiem']['chan'] );
	}

	private function kiem( $v ) {
		$k = is_array( $v['kiem'] ) ? $v['kiem'] : array();
		if ( ! empty( $k['chan'] ) ) {
			echo '<div class="tl-can"><b>Kiểm lại trước khi đăng</b><ul>';
			foreach ( $k['chan'] as $x ) {
				echo '<li>' . esc_html( str_replace( ' không có trong hồ sơ doanh nghiệp', ' AI tự thêm', $x ) ) . '</li>';
			}
			echo '</ul>';
			if ( self::so_dung( $v ) && 'viet' === $v['loai'] ) {
				echo '<button class="tl-nut" data-viec="dung_so" data-id="' . (int) $v['id'] . '">Các số này đúng, ghi nhớ</button>';
			}
			echo '</div>';
		}
	}

	private function khung_doc( $v ) {
		$moi = 'lam_moi' === $v['loai'];
		$p   = get_post( $v['bai'] );
		if ( ! $p ) {
			return;
		}
		$anh = get_the_post_thumbnail_url( $p, 'large' );
		$noi = $moi ? $v['de_xuat']['them'] : $p->post_content;
		$noi = has_blocks( $noi ) ? $noi : wpautop( $noi );
		?>
		<dialog class="tl-doc-bai" id="tl-bai-<?php echo (int) $v['id']; ?>" aria-label="Đọc bài">
			<header><span><?php echo $moi ? 'Phần sẽ thêm vào bài cũ' : 'Bấm vào chữ để sửa'; ?></span><button class="tl-dong-lai" data-dong aria-label="Đóng"><?php echo self::icon( 'no-alt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button></header>
			<div class="tl-cuon-doc">
				<?php $this->kiem( $v ); ?>
				<?php if ( ! $moi ) : ?>
					<div class="tl-anh"><?php echo $anh ? '<img src="' . esc_url( $anh ) . '" alt="">' : ''; ?><button class="tl-nut" data-anh="<?php echo (int) $v['id']; ?>"><?php echo $anh ? 'Đổi ảnh' : 'Thêm ảnh cho bài'; ?></button></div>
					<h1 contenteditable="plaintext-only" role="textbox" aria-label="Tiêu đề"><?php echo esc_html( $p->post_title ); ?></h1>
					<div class="tl-chu-bai" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Nội dung bài"><?php echo wp_kses_post( $noi ); ?></div>
				<?php else : ?>
					<h1><?php echo esc_html( $v['tieu_de'] ); ?></h1>
					<p><b>Tiêu đề mới trên Google:</b> <?php echo esc_html( $v['de_xuat']['meta_title'] ); ?></p>
					<div class="tl-chu-bai"><?php echo wp_kses_post( $noi ); ?></div>
				<?php endif; ?>
			</div>
			<footer>
				<div class="tl-nuts tl-thuong"><button class="tl-nut chinh" data-viec="dang" data-id="<?php echo (int) $v['id']; ?>"><?php echo $moi ? 'Thêm vào bài' : 'Đăng bài'; ?></button>
				<?php if ( ! $moi ) : ?><button class="tl-nut" data-lai>Viết lại</button><?php endif; ?>
				<button class="tl-nut nhat" data-viec="bo" data-id="<?php echo (int) $v['id']; ?>">Bỏ</button></div>
				<?php if ( ! $moi ) : ?>
				<div class="tl-nuts tl-sua" hidden><button class="tl-nut chinh" data-luu="<?php echo (int) $v['id']; ?>">Lưu chỗ vừa sửa</button><button class="tl-nut nhat" data-huy>Huỷ sửa</button></div>
				<form class="tl-lai" data-lai-id="<?php echo (int) $v['id']; ?>" hidden><b>Muốn bài khác đi thế nào?</b>
					<div class="tl-nuts"><?php foreach ( array( 'Ngắn gọn hơn', 'Thêm ví dụ thực tế', 'Giọng thân thiện hơn', 'Dễ hiểu hơn cho người mới' ) as $g ) { echo '<button type="button" class="tl-nut" data-gop>' . esc_html( $g ) . '</button>'; } ?></div>
					<div class="tl-hang"><input type="text" name="gop_y" placeholder="Hoặc gõ góp ý của bạn" aria-label="Góp ý"><button class="tl-nut chinh">Viết lại</button></div></form>
				<?php endif; ?>
			</footer>
		</dialog>
		<?php
	}

	private function hom_nay() {
		$co     = AI::san_sang();
		$duyet  = Viec::ds( 'cho_duyet', 20 );
		$cho    = Viec::ds( 'cho', 5, 'viet' );
		$loi    = Viec::ds( 'loi', 3 );
		$dang   = Nhip::dang_ban() ? Viec::ds( 'dang_lam', 1, 'viet' ) : array();
		$da     = array_reverse( Viec::ds( 'xong', 200, 'viet' ) );
		$bat    = CaiDat::lay( 'bat' );
		$so     = SoLieu::tong( 7 );
		$tu     = 'tu_dong' === CaiDat::lay( 'che_do' );
		$tre    = $bat ? wp_next_scheduled( Nhip::HOOK ) : 0;
		?>
		<section class="tl-viet" id="tl-viet" data-dang="<?php echo $dang ? (int) $dang[0]['id'] : 0; ?>">
			<div class="tl-hoi">
				<h1>Hôm nay viết về gì?</h1>
				<?php if ( $co ) : ?>
					<form class="tl-o-viet" id="tl-o-viet"><input type="text" name="chu" maxlength="140" placeholder="Ví dụ: cách chọn kem chống nắng cho da dầu" aria-label="Chủ đề" autocomplete="off"><button class="tl-nut chinh to">Viết bài</button></form>
					<?php if ( $cho ) : ?>
						<div class="tl-goi-y"><span>Hoặc bấm 1 gợi ý:</span>
						<?php foreach ( $cho as $v ) : ?><button data-viet="<?php echo (int) $v['id']; ?>" title="<?php echo esc_attr( $v['ly_do'] ); ?>"><?php echo esc_html( $v['tieu_de'] ); ?></button><?php endforeach; ?>
						<button class="tl-chu" data-viec="tim_chu_de">Gợi ý khác</button></div>
					<?php else : ?>
						<div class="tl-goi-y"><button class="tl-chu" data-viec="tim_chu_de">Chưa biết viết gì? Để AI gợi ý</button></div>
					<?php endif; ?>
				<?php else : ?>
					<p class="tl-phu">Web đang nối với Claude. Mở Claude và nhắn: "Viết 1 bài cho web của tôi". Muốn viết ngay tại đây thì <a href="<?php echo esc_url( admin_url( 'admin.php?page=aicw-settings' ) ); ?>">thêm khoá AI</a>.</p>
				<?php endif; ?>
			</div>
			<div class="tl-chay" hidden aria-live="polite"><h2 id="tl-ten-bai">AI đang viết bài</h2>
				<ol><li>Viết bài</li><li>Kiểm tra</li><li>Sửa chỗ chưa đạt</li><li>Thêm ảnh và SEO</li></ol>
				<p><span id="tl-giay">0 giây</span>. Thường mất 1 đến 2 phút. Bạn có thể đóng trang, bài vẫn được viết tiếp.</p></div>
		</section>
		<?php if ( $tre && $tre < time() - 3 * HOUR_IN_SECONDS ) : ?>
			<p class="tl-bao canh">Lịch tự viết đang trễ hơn 3 giờ vì web ít người vào. Nhờ bên quản lý hosting đặt cron gọi <code><?php echo esc_html( site_url( 'wp-cron.php' ) ); ?></code> mỗi 15 phút.</p>
		<?php endif; ?>
		<div class="tl-2cot"><div>
		<?php if ( $duyet ) : ?>
		<section><h2 class="tl-tieu">Chờ bạn duyệt <em><?php echo count( $duyet ); ?></em></h2><div class="tl-luoi-bai">
			<?php
			foreach ( $duyet as $v ) :
				$moi = 'lam_moi' === $v['loai'];
				$anh = get_the_post_thumbnail_url( (int) $v['bai'], 'medium_large' );
				$can = ! empty( $v['kiem']['chan'] );
				$tot = ! $can && ( $moi || (int) $v['diem'] >= (int) CaiDat::lay( 'diem_dat' ) );
				?>
				<article class="tl-bai">
					<button class="tl-bia" data-mo="<?php echo (int) $v['id']; ?>" aria-label="Đọc bài <?php echo esc_attr( $v['tieu_de'] ); ?>"><?php echo $anh ? '<img src="' . esc_url( $anh ) . '" alt="" loading="lazy">' : self::icon( $moi ? 'update' : 'format-image' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
					<div><span class="tl-nhan <?php echo $tot ? 'tot' : 'canh'; ?>"><?php echo esc_html( ( $moi ? 'Làm mới bài cũ' : ( $tot ? 'Sẵn sàng đăng' : 'Cần xem lại' ) ) . ( $moi ? '' : ', ' . (int) $v['diem'] . ' điểm' ) ); ?></span>
					<h3><?php echo esc_html( $v['tieu_de'] ); ?></h3>
					<p><?php echo esc_html( $moi ? $v['ly_do'] : wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_post_field( 'post_content', (int) $v['bai'] ) ) ), 26 ) ); ?></p>
					<div class="tl-nuts"><button class="tl-nut <?php echo $tot ? '' : 'chinh'; ?>" data-mo="<?php echo (int) $v['id']; ?>">Đọc bài</button><?php if ( $tot ) : ?><button class="tl-nut chinh" data-viec="dang" data-id="<?php echo (int) $v['id']; ?>"><?php echo $moi ? 'Thêm vào bài' : 'Đăng'; ?></button><?php endif; ?></div></div>
				</article>
				<?php $this->khung_doc( $v ); ?>
			<?php endforeach; ?>
		</div></section>
		<?php endif; ?>
		<?php foreach ( $loi as $v ) : ?>
			<p class="tl-bao canh tl-loi-viet"><span>Chưa viết được "<?php echo esc_html( $v['tieu_de'] ); ?>": <?php echo esc_html( $v['loi'] ); ?></span><span class="tl-nuts"><button class="tl-nut" data-viet="<?php echo (int) $v['id']; ?>">Thử lại</button><button class="tl-nut nhat" data-viec="bo" data-id="<?php echo (int) $v['id']; ?>">Bỏ</button></span></p>
		<?php endforeach; ?>
		<section class="tl-the"><h2>Đã đăng</h2>
			<?php if ( ! $da ) : ?><p class="tl-rong"><?php echo $duyet ? 'Bài bạn duyệt sẽ nằm ở đây, kèm số người đọc và số khách liên hệ.' : 'Chưa có bài nào. Gõ 1 chủ đề ở trên để viết bài đầu tiên.'; ?></p><?php endif; ?>
			<ul class="tl-ds">
			<?php
			foreach ( array_slice( $da, 0, 8 ) as $v ) :
				if ( 'publish' !== get_post_status( (int) $v['bai'] ) ) {
					continue;
				}
				$t = SoLieu::tong( 28, -1, (int) $v['bai'] );
				?>
				<li><div><a href="<?php echo esc_url( get_permalink( (int) $v['bai'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( get_the_title( (int) $v['bai'] ) ); ?></a><span><?php echo esc_html( get_the_date( 'd/m/Y', (int) $v['bai'] ) ); ?></span></div><div class="tl-dem"><span><b><?php echo (int) $t['xem']; ?></b> đọc</span><span><b><?php echo (int) $t['lien_he']; ?></b> liên hệ</span></div></li>
			<?php endforeach; ?>
			</ul>
		</section></div>
		<aside>
			<section class="tl-the tl-tu"><div class="tl-gat"><h2>Tự động viết</h2><button role="switch" aria-checked="<?php echo $bat ? 'true' : 'false'; ?>" aria-label="Tự động viết" data-viec="<?php echo $bat ? 'dung' : 'bat'; ?>"><i></i></button></div>
				<p><?php echo esc_html( ! $bat ? 'Đang tắt. Bật lên để AI tự viết bài đều mỗi tuần.' : CaiDat::lay( 'bai_tuan' ) . ' bài mỗi tuần, ' . ( $tu ? 'đạt điểm thì tự đăng.' : 'viết xong chờ bạn duyệt.' ) . ( $co ? ' Bài tới: ' . wp_date( 'H:i d/m', Nhip::lan_toi() ) . '.' : '' ) ); ?></p><a href="<?php echo esc_url( self::link( 'cai-dat' ) ); ?>">Đổi lịch</a></section>
			<section class="tl-the tl-7"><h2>7 ngày qua</h2><div><span><b><?php echo (int) $so['lien_he']; ?></b>khách liên hệ</span><span><b><?php echo (int) $so['xem']; ?></b>lượt đọc</span></div><a href="<?php echo esc_url( self::link( 'ket-qua' ) ); ?>">Xem bài nào ra khách</a></section>
			<?php if ( ! CaiDat::lay( 'tg_chat' ) ) : ?><section class="tl-the"><h2>Duyệt bài trên điện thoại</h2><p>Nối Telegram để nhận bài và bấm Đăng ngay trong tin nhắn.</p><a class="tl-nut" href="<?php echo esc_url( self::link( 'ket-noi' ) . '#telegram' ); ?>">Nối Telegram</a></section><?php endif; ?>
			<details class="tl-the tl-gap"><summary>Nhật ký và hoàn tác</summary><ul class="tl-nk">
			<?php foreach ( NhatKy::moi_nhat( 25 ) as $n ) : ?>
				<li class="<?php echo esc_attr( $n['loai'] ); ?>"><time><?php echo esc_html( wp_date( 'H:i d/m', $n['luc'] ) ); ?></time><p><?php echo esc_html( $n['chu'] ); ?></p>
				<?php if ( $n['hoan_tac'] ) : ?><button class="tl-chu" data-viec="hoan_tac" data-id="<?php echo (int) $n['id']; ?>" data-chac="Trả bài về như trước việc này?">Hoàn tác</button><?php endif; ?></li>
			<?php endforeach; ?>
			</ul></details>
		</aside></div>
		<?php
	}

	private function so( $ten, $nay, $truoc, $ghi = '' ) {
		$l = $nay - $truoc;
		echo '<div><span>' . esc_html( $ten ) . '</span><b>' . esc_html( number_format( $nay, 0, ',', '.' ) ) . '</b><small class="' . ( $l > 0 ? 'len' : ( $l < 0 ? 'xuong' : '' ) ) . '">' . esc_html( $ghi ? $ghi : ( $l ? ( $l > 0 ? 'Tăng ' : 'Giảm ' ) . number_format( abs( $l ), 0, ',', '.' ) . ' so với kỳ trước' : 'Bằng kỳ trước' ) ) . '</small></div>';
	}

	private function ket_qua() {
		$d    = BaoCao::du_lieu( 28 );
		$ngay = SoLieu::theo_ngay( 28 );
		$max  = max( 1, max( wp_list_pluck( $ngay, 'xem' ) ) );
		$bc   = (array) get_option( BaoCao::KHO, array() );
		?>
		<h1 class="tl-h1">Kết quả 28 ngày</h1>
		<section class="tl-the tl-so">
			<?php
			$this->so( 'Khách liên hệ từ bài viết', $d['nay']['lien_he'], $d['truoc']['lien_he'] );
			$this->so( 'Lượt đọc', $d['nay']['xem'], $d['truoc']['xem'] );
			$this->so( 'Đến từ ChatGPT, Gemini...', $d['nay']['tu_ai'], $d['truoc']['tu_ai'] );
			if ( $d['google'] ) {
				$this->so( 'Lượt bấm từ Google', $d['google']['nay']['click'], $d['google']['truoc']['click'] );
			} else {
				echo '<div><span>Lượt bấm từ Google</span><b>?</b><small><a href="' . esc_url( self::link( 'ket-noi' ) ) . '">Nối Search Console</a></small></div>';
			}
			?>
		</section>
		<section class="tl-the"><h2>Lượt đọc 28 ngày</h2>
			<div class="tl-cot-bd" role="img" aria-label="Biểu đồ lượt đọc theo ngày, cao nhất <?php echo (int) $max; ?> lượt">
			<?php foreach ( $ngay as $n ) : ?>
				<i style="height:<?php echo esc_attr( max( 2, round( $n['xem'] / $max * 100 ) ) ); ?>%" class="<?php echo $n['lien_he'] ? 'co' : ''; ?>" title="<?php echo esc_attr( wp_date( 'd/m', strtotime( $n['ngay'] . ' 12:00 UTC' ) ) . ': ' . $n['xem'] . ' lượt đọc, ' . $n['lien_he'] . ' khách liên hệ' ); ?>"></i>
			<?php endforeach; ?>
			</div>
			<p class="tl-chu-thich"><span><?php echo esc_html( wp_date( 'd/m', strtotime( $ngay[0]['ngay'] . ' 12:00 UTC' ) ) ); ?></span><span class="mau">Ngày có khách liên hệ</span><span>Hôm nay</span></p>
		</section>
		<section class="tl-the"><h2>Bài nào ra khách</h2>
			<?php if ( ! $d['bai_tot'] ) : ?><p class="tl-rong">Chưa có số liệu. Trợ lý bắt đầu đếm từ khi bật, không tính lượt của người đang đăng nhập.</p><?php else : ?>
			<div class="tl-cuon"><table class="tl-bang"><thead><tr><th>Bài</th><th>Khách liên hệ</th><th>Lượt đọc</th><th>Từ AI</th></tr></thead><tbody>
			<?php foreach ( SoLieu::bai_tot( 28, 10 ) as $b ) : ?>
				<tr><td><a href="<?php echo esc_url( $b['link'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $b['tieu_de'] ); ?></a></td><td><b><?php echo (int) $b['lien_he']; ?></b></td><td><?php echo (int) $b['xem']; ?></td><td><?php echo (int) $b['tu_ai']; ?></td></tr>
			<?php endforeach; ?></tbody></table></div><?php endif; ?>
			<small>Khách liên hệ là người đọc bài rồi bấm gọi, Zalo, Messenger, email hoặc gửi form, kể cả khi họ sang trang khác mới bấm.</small>
		</section>
		<?php if ( $d['sau_sua'] ) : ?>
		<section class="tl-the"><h2>Bài đã làm mới, trước và sau 28 ngày</h2><div class="tl-cuon"><table class="tl-bang"><thead><tr><th>Bài</th><th>Lượt đọc</th><th>Lượt bấm Google</th></tr></thead><tbody>
			<?php foreach ( $d['sau_sua'] as $s ) : ?><tr><td><?php echo esc_html( $s['tieu_de'] ); ?></td><td><?php echo (int) $s['xem_truoc'] . ' → ' . (int) $s['xem_nay']; ?></td><td><?php echo (int) $s['click_truoc'] . ' → ' . (int) $s['click_nay']; ?></td></tr><?php endforeach; ?>
		</tbody></table></div></section>
		<?php endif; ?>
		<section class="tl-the"><h2>Báo cáo tuần</h2>
			<p><button class="tl-nut" data-viec="bao_cao">Lập báo cáo ngay</button> <button class="tl-nut" data-viec="lam_moi" <?php disabled( ! AI::san_sang() ); ?>>Tìm bài cũ cần làm mới</button></p>
			<?php if ( ! $bc ) : ?><p class="tl-rong">Báo cáo đầu tiên có vào sáng thứ hai.</p><?php endif; ?>
			<?php foreach ( $bc as $i => $b ) : ?>
				<details class="tl-bc" <?php echo $i ? '' : 'open'; ?>><summary><?php echo esc_html( wp_date( 'd/m/Y', $b['luc'] ) ); ?></summary><pre><?php echo esc_html( BaoCao::thanh_chu( $b ) ); ?></pre></details>
			<?php endforeach; ?>
		</section>
		<?php
	}

	private function muc_noi( $id, $icon, $ten, $mo_ta, $noi, $mo = false ) {
		echo '<details class="tl-the tl-noi-muc" id="' . esc_attr( $id ) . '"' . ( $mo ? ' open' : '' ) . '><summary>' . self::icon( $icon ) . '<span><b>' . esc_html( $ten ) . '</b>' . esc_html( $mo_ta ) . '</span><em class="' . ( $noi ? 'tot' : '' ) . '">' . ( $noi ? 'Đã nối' : 'Nối' ) . '</em></summary><div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- đã escape từng phần.
	}

	private function ket_noi() {
		$c   = CaiDat::tat_ca();
		$url = rest_url( 'hpb-tl/v1/mcp' );
		if ( ! self::da_xong() ) {
			echo '<p><a href="' . esc_url( self::link( 'hom-nay' ) ) . '">Quay lại thiết lập</a></p>';
		}
		?>
		<h1 class="tl-h1">Kết nối</h1><p class="tl-phu">Không bắt buộc. Nối thêm khi bạn cần.</p>
		<div class="tl-hep">
		<?php $this->muc_noi( 'telegram', 'smartphone', 'Telegram', 'Nhận bài và bấm Đăng ngay trên điện thoại', (bool) $c['tg_chat'], (bool) $c['tg_ma'] ); ?>
			<?php if ( $c['tg_chat'] ) : ?>
				<p>Bài mới và báo cáo tuần đang gửi về Telegram của bạn.</p><button class="tl-nut nhat" data-viec="tg_ngat" data-chac="Ngắt Telegram?">Ngắt kết nối</button>
			<?php elseif ( $c['tg_ma'] ) : ?>
				<p>Còn 1 bước: bấm nút dưới, Telegram mở ra thì bấm <b>Start</b>.</p>
				<div class="tl-nuts" data-cho-tg><a class="tl-nut chinh to" href="<?php echo esc_url( 'https://t.me/' . $c['tg_bot'] . '?start=' . $c['tg_ma'] ); ?>" target="_blank" rel="noopener">Mở Telegram</a><button class="tl-nut nhat" data-viec="tg_ngat">Làm lại</button></div>
				<small>Không mở được? Tìm bot <b>@<?php echo esc_html( $c['tg_bot'] ); ?></b> và nhắn mã <b><?php echo esc_html( $c['tg_ma'] ); ?></b>. Trang này tự cập nhật khi nối xong.</small>
			<?php else : ?>
				<ol class="tl-cach3">
					<li><i>1</i><div><b>Tạo bot của riêng bạn</b><p>Mở BotFather, nhắn <kbd>/newbot</kbd>, đặt tên theo hướng dẫn.</p><a class="tl-nut" href="https://t.me/BotFather" target="_blank" rel="noopener">Mở BotFather</a></div></li>
					<li><i>2</i><div><b>Chép dòng token BotFather gửi, dán vào đây</b><form class="tl-hang" data-viec="tg_noi"><input type="password" name="token" placeholder="123456789:AA..." autocomplete="off" aria-label="Token Telegram"><button class="tl-nut chinh">Tiếp</button></form></div></li>
				</ol>
			<?php endif; ?>
		</div></details>
		<?php $this->muc_noi( 'claude', 'format-chat', 'Claude', 'Nhắn Claude viết bài, dùng gói Claude bạn đang có', (bool) $c['mcp_hash'], ! self::da_xong() ); ?>
			<p>Dành cho Claude Code, Cursor. Nối xong chỉ cần nhắn "viết 3 bài cho tuần này".</p>
			<div class="tl-hang"><select id="tl-quyen" aria-label="Quyền của khoá"><option value="xem">Chỉ xem số liệu</option><option value="nhap" selected>Viết bài, lưu nháp</option><option value="dang">Viết, sửa và đăng</option></select>
				<button class="tl-nut chinh" data-viec="mcp_tao"><?php echo $c['mcp_hash'] ? 'Tạo khoá mới' : 'Tạo khoá kết nối'; ?></button><?php if ( $c['mcp_hash'] ) : ?><button class="tl-nut nhat" data-viec="mcp_ngat" data-chac="Thu hồi khoá? AI đang nối sẽ mất kết nối.">Thu hồi</button><?php endif; ?></div>
			<?php if ( $c['mcp_hash'] ) : ?><small>Tạo khoá mới thì khoá cũ hết dùng được.</small><?php endif; ?>
			<div id="tl-khoa-moi" hidden data-url="<?php echo esc_url( $url ); ?>">
				<p class="tl-bao canh">Khoá này chỉ hiện 1 lần, đừng gửi cho người lạ.</p>
				<label>Claude Code: chạy lệnh này trong terminal</label><div class="tl-ma"><code id="tl-ma-1"></code><button class="tl-chu" data-chep="tl-ma-1">Chép</button></div>
				<label>Cursor và ứng dụng khác: dán vào tệp cấu hình MCP</label><div class="tl-ma"><code id="tl-ma-2"></code><button class="tl-chu" data-chep="tl-ma-2">Chép</button></div>
			</div>
		</div></details>
		<?php $this->muc_noi( 'google', 'search', 'Google Search Console', 'Chọn chủ đề theo từ khoá thật khách đang tìm. Cần người rành kỹ thuật', TimKiem::da_noi() ); ?>
			<?php if ( TimKiem::da_noi() ) : ?>
				<p>Đang lấy số liệu của <?php echo esc_html( $c['gsc_site'] ); ?>.</p><button class="tl-nut nhat" data-viec="gsc_ngat" data-chac="Ngắt Search Console?">Ngắt kết nối</button>
			<?php else : ?>
				<ol class="tl-cach3"><li><i>1</i><div><b>Tạo khoá trên Google Cloud</b><p>Vào <a href="https://console.cloud.google.com/iam-admin/serviceaccounts" target="_blank" rel="noopener">Google Cloud</a>, bật Search Console API, tạo service account và tải khoá dạng JSON.</p></div></li><li><i>2</i><div><b>Cấp quyền xem</b><p>Trong Search Console, mục Cài đặt, Người dùng và quyền, thêm email của service account.</p></div></li><li><i>3</i><div><b>Dán toàn bộ nội dung tệp JSON</b><form data-viec="gsc_noi"><textarea name="json" rows="3" autocomplete="off" spellcheck="false" aria-label="Nội dung tệp JSON"></textarea><button class="tl-nut chinh">Nối</button></form></div></li></ol>
			<?php endif; ?>
		</div></details>
		</div>
		<?php
	}

	private function cai_dat() {
		$c = CaiDat::tat_ca();
		?>
		<h1 class="tl-h1">Cài đặt</h1>
		<form class="tl-form tl-hep" data-viec="luu">
			<section class="tl-the"><h2>Lịch viết</h2>
				<fieldset class="tl-so-bai"><legend>Mỗi tuần viết mấy bài?</legend><div><?php for ( $i = 1; $i <= 7; $i++ ) { printf( '<label><input type="radio" name="bai_tuan" value="%1$d" %2$s><span>%1$d</span></label>', (int) $i, checked( $i, (int) $c['bai_tuan'], false ) ); } ?></div><small>Nên 2 đến 3 bài. Google đánh giá thấp web đăng quá nhiều bài AI.</small></fieldset>
				<fieldset class="tl-chon"><legend>Viết xong thì sao?</legend>
					<label><input type="radio" name="che_do" value="duyet" <?php checked( 'duyet', $c['che_do'] ); ?>><span><b>Chờ tôi duyệt</b>Nên dùng trong tháng đầu.</span></label>
					<label><input type="radio" name="che_do" value="tu_dong" <?php checked( 'tu_dong', $c['che_do'] ); ?>><span><b>Tự đăng</b>Bài chưa đạt hoặc có số AI tự thêm vẫn chờ bạn xem.</span></label>
				</fieldset></section>
			<section class="tl-the"><h2>Về việc kinh doanh của bạn</h2><?php $this->o_ho_so(); ?><button type="button" class="tl-nut" data-viec="doc_web" <?php disabled( ! AI::san_sang() ); ?>>Để AI đọc web và điền lại</button></section>
			<details class="tl-the tl-gap"><summary>Tuỳ chọn thêm</summary>
				<div class="tl-luoi">
				<div class="tl-dong"><label for="tl-gio">Bắt đầu làm từ</label><select id="tl-gio" name="gio"><?php for ( $i = 0; $i < 24; $i++ ) { printf( '<option value="%1$d"%2$s>%1$d giờ</option>', (int) $i, selected( $i, (int) $c['gio'], false ) ); } ?></select></div>
				<div class="tl-dong"><label for="tl-diem">Điểm cần đạt để tự đăng</label><input id="tl-diem" type="number" name="diem_dat" min="60" max="95" value="<?php echo (int) $c['diem_dat']; ?>"></div>
				<div class="tl-dong"><label for="tl-tran">Số lượt gọi AI tối đa mỗi ngày</label><input id="tl-tran" type="number" name="tran_ai" min="3" max="200" value="<?php echo (int) $c['tran_ai']; ?>"></div>
				<div class="tl-dong"><label for="tl-nn">Ngôn ngữ bài viết</label><select id="tl-nn" name="ngon_ngu"><?php foreach ( aicw_get_languages() as $k => $t ) { printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $k, $c['ngon_ngu'], false ), esc_html( $t ) ); } ?></select></div>
				<div class="tl-dong"><label for="tl-tac_gia">Tác giả</label><?php wp_dropdown_users( array( 'name' => 'tac_gia', 'id' => 'tl-tac_gia', 'selected' => (int) $c['tac_gia'], 'show_option_none' => 'Quản trị viên', 'option_none_value' => 0, 'capability' => array( 'edit_posts' ) ) ); ?></div>
				<div class="tl-dong"><label for="tl-cm">Chuyên mục</label><?php wp_dropdown_categories( array( 'name' => 'chuyen_muc', 'id' => 'tl-cm', 'selected' => (int) $c['chuyen_muc'], 'show_option_none' => 'Tự chọn mục có sẵn', 'option_none_value' => 0, 'hide_empty' => 0 ) ); ?></div>
				<div class="tl-dong"><label for="tl-email">Email nhận báo cáo tuần</label><input id="tl-email" type="email" name="email" value="<?php echo esc_attr( $c['email'] ); ?>"></div>
				</div>
				<fieldset class="tl-chon">
				<?php
				foreach ( array(
					'lam_moi'  => array( 'Mỗi tuần làm mới 1 bài cũ', 'Chỉ thêm phần còn thiếu, không viết đè nội dung của bạn.' ),
					'do_luong' => array( 'Đếm lượt đọc và khách liên hệ', 'Không dùng cookie, không lưu IP hay thông tin cá nhân.' ),
					'indexnow' => array( 'Báo Bing khi có bài mới', 'Gửi địa chỉ bài tới IndexNow. Google không dùng dịch vụ này.' ),
				) as $k => $t ) {
					printf( '<label><input type="hidden" name="%1$s" value="0"><input type="checkbox" name="%1$s" value="1" %2$s><span><b>%3$s</b>%4$s</span></label>', esc_attr( $k ), checked( 1, (int) $c[ $k ], false ), esc_html( $t[0] ), esc_html( $t[1] ) );
				}
				?>
				</fieldset>
				<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=aicw-settings' ) ); ?>">Đổi khoá AI và nguồn ảnh</a></p>
			</details>
			<p class="tl-cuoi"><button class="tl-nut chinh to">Lưu cài đặt</button></p>
		</form>
		<?php
	}
}
