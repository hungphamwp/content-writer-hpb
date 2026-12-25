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
		add_action( 'wp_ajax_hpb_tl', array( $this, 'ajax' ) );
	}

	public function menu() {
		$cho = CaiDat::lay( 'da_thiet_lap' ) ? count( Viec::ds( 'cho_duyet', 20 ) ) : 0;
		add_submenu_page( 'ai-content-writer', 'Trợ lý', 'Trợ lý' . ( $cho ? ' <span class="awaiting-mod"><span>' . (int) $cho . '</span></span>' : '' ), 'manage_options', self::SLUG, array( $this, 've' ), 1 );
	}

	public function tep( $hook ) {
		if ( false === strpos( $hook, self::SLUG ) ) {
			return;
		}
		wp_enqueue_style( 'hpb-tro-ly', AICW_ASSETS_URL . 'css/hpb-tro-ly.css', array( 'aicw-admin' ), AICW_VERSION );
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
				return array( 'ban' => Nhip::dang_ban() );
			case 'luu':
				CaiDat::luu( CaiDat::lam_sach( $vao ) );
				return 'Đã lưu.';
			case 'khoa_ai':
				return $this->khoa_ai( $vao );
			case 'doc_web':
				$r = KeHoach::doc_web();
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã đọc web. Kiểm lại từng dòng rồi sửa cho đúng.', 'dien' => $r );
			case 'bat_dau':
				CaiDat::luu( CaiDat::lam_sach( $vao ) );
				if ( ! CaiDat::lay( 'ho_so' ) ) {
					return new \WP_Error( 'x', 'Cần có hồ sơ doanh nghiệp trước khi chạy.' );
				}
				CaiDat::luu( array( 'da_thiet_lap' => 1 ) );
				Nhip::bat( true );
				return array( 'chu' => 'Trợ lý đã chạy.', 'toi' => self::link( 'hom-nay' ) );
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
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã đăng.', 'nap' => 1 );
			case 'bo':
				$r = Viet::bo( $id, 'bạn bỏ' );
				return is_wp_error( $r ) ? $r : array( 'chu' => 'Đã bỏ.', 'nap' => 1 );
			case 'viet_lai':
				$r = Viet::viet_lai( $id, isset( $vao['gop_y'] ) ? $vao['gop_y'] : '' );
				if ( is_wp_error( $r ) ) {
					return $r;
				}
				Nhip::chay_som( $id );
				return array( 'chu' => 'Đã xếp viết lại.', 'nap' => 1 );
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
		$ten  = isset( $vao['ben'] ) && 'chatgpt' === $vao['ben'] ? 'chatgpt' : 'gemini';
		$khoa = isset( $vao['khoa'] ) ? trim( sanitize_text_field( $vao['khoa'] ) ) : '';
		if ( strlen( $khoa ) < 15 ) {
			return new \WP_Error( 'x', 'Khoá API không đúng.' );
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

	/* ---------- Giao diện ---------- */

	public function ve() {
		$tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'hom-nay'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="wrap tl">';
		if ( ! CaiDat::lay( 'da_thiet_lap' ) && 'ket-noi' !== $tab ) {
			$this->thiet_lap();
			echo '</div>';
			return;
		}
		$tabs = array( 'hom-nay' => 'Hôm nay', 'ket-qua' => 'Kết quả', 'ket-noi' => 'Kết nối', 'cai-dat' => 'Cài đặt' );
		$tab  = isset( $tabs[ $tab ] ) ? $tab : 'hom-nay';
		$this->dau();
		echo '<nav class="tl-tab" aria-label="Các mục của Trợ lý">';
		foreach ( $tabs as $k => $t ) {
			printf( '<a href="%s"%s>%s</a>', esc_url( self::link( $k ) ), $k === $tab ? ' aria-current="page"' : '', esc_html( $t ) );
		}
		echo '</nav>';
		$ham = array( 'hom-nay' => 'hom_nay', 'ket-qua' => 'ket_qua', 'ket-noi' => 'ket_noi', 'cai-dat' => 'cai_dat' );
		$this->{$ham[ $tab ]}();
		echo '</div>';
	}

	private function dau() {
		$bat = CaiDat::lay( 'bat' );
		$tre = wp_next_scheduled( Nhip::HOOK );
		?>
		<header class="tl-dau">
			<div>
				<h1><span class="tl-den <?php echo $bat ? 'chay' : ''; ?>"></span><?php echo $bat ? 'Trợ lý đang chạy' : 'Trợ lý đang dừng'; ?></h1>
				<p>
				<?php
				if ( ! $bat ) {
					echo 'Không có việc nào tự chạy cho tới khi bạn bật lại.';
				} elseif ( ! AI::san_sang() ) {
					echo 'Chưa có khoá API nên Trợ lý chưa tự viết được. Bạn vẫn có thể để Claude viết qua mục Kết nối.';
				} else {
					echo esc_html( CaiDat::lay( 'bai_tuan' ) . ' bài mỗi tuần, ' . ( 'tu_dong' === CaiDat::lay( 'che_do' ) ? 'bài đạt điểm được đăng tự động' : 'bài viết xong chờ bạn duyệt' ) . '. Lượt viết kế tiếp: ' . wp_date( 'H:i d/m', Nhip::lan_toi() ) . '. Hôm nay đã gọi AI ' . AI::da_dung() . '/' . CaiDat::lay( 'tran_ai' ) . ' lượt.' );
				}
				?>
				</p>
			</div>
			<button class="tl-nut <?php echo $bat ? '' : 'chinh'; ?>" data-viec="<?php echo $bat ? 'dung' : 'bat'; ?>"><?php echo $bat ? 'Tạm dừng' : 'Bật trợ lý'; ?></button>
		</header>
		<?php
		if ( $bat && $tre && $tre < time() - 3 * HOUR_IN_SECONDS ) {
			echo '<p class="tl-bao canh">Lịch chạy đang bị trễ hơn 3 giờ vì web ít người vào. Đặt cron trên máy chủ gọi <code>' . esc_html( site_url( 'wp-cron.php' ) ) . '</code> mỗi 15 phút để chạy đúng giờ.</p>';
		}
	}

	private function o_ho_so() {
		$c = CaiDat::tat_ca();
		?>
		<div class="tl-dong"><label for="tl-ho_so">Thông tin doanh nghiệp</label>
			<textarea id="tl-ho_so" name="ho_so" rows="8" placeholder="Dịch vụ, bảng giá, địa chỉ, giờ mở cửa, chính sách. Mỗi ý 1 dòng."><?php echo esc_textarea( $c['ho_so'] ); ?></textarea>
			<small>AI chỉ được nêu giá, số điện thoại, phần trăm có trong ô này. Bài nào có số lạ sẽ bị giữ lại chờ bạn xem.</small></div>
		<div class="tl-dong"><label for="tl-khach">Khách hàng của bạn</label>
			<textarea id="tl-khach" name="khach" rows="3" placeholder="Họ là ai, hay lo điều gì trước khi mua?"><?php echo esc_textarea( $c['khach'] ); ?></textarea></div>
		<div class="tl-dong"><label for="tl-loi_moi">Lời mời cuối bài</label>
			<textarea id="tl-loi_moi" name="loi_moi" rows="2" placeholder="vd: Nhắn Zalo 0901 234 567 để được tư vấn miễn phí."><?php echo esc_textarea( $c['loi_moi'] ); ?></textarea></div>
		<?php
	}

	private function o_nhip() {
		$c = CaiDat::tat_ca();
		?>
		<div class="tl-dong"><label for="tl-bai_tuan">Số bài mỗi tuần</label>
			<select id="tl-bai_tuan" name="bai_tuan"><?php for ( $i = 1; $i <= 7; $i++ ) { printf( '<option value="%1$d"%2$s>%1$d bài</option>', $i, selected( $i, (int) $c['bai_tuan'], false ) ); } ?></select>
			<small>Nên từ 2 đến 3 bài. Google đánh giá thấp web đăng hàng loạt bài AI không ai kiểm.</small></div>
		<fieldset class="tl-chon"><legend>Bài viết xong thì</legend>
			<label><input type="radio" name="che_do" value="duyet" <?php checked( 'duyet', $c['che_do'] ); ?>><span><b>Chờ tôi duyệt</b>Bấm Đăng ở đây hoặc ngay trên Telegram. Nên dùng trong tháng đầu.</span></label>
			<label><input type="radio" name="che_do" value="tu_dong" <?php checked( 'tu_dong', $c['che_do'] ); ?>><span><b>Tự đăng khi đạt điểm</b>Bài dưới điểm, trùng ý hoặc có số liệu lạ vẫn bị giữ lại chờ bạn.</span></label>
		</fieldset>
		<?php
	}

	private function thiet_lap() {
		$co = AI::san_sang();
		?>
		<header class="tl-dau"><div><h1>Thiết lập trợ lý nội dung</h1><p>Làm 3 bước, sau đó Trợ lý tự tìm chủ đề, viết, chấm điểm, đo khách và báo cáo mỗi tuần.</p></div></header>
		<form class="tl-form tl-buoc" data-viec="bat_dau">
			<section class="tl-the"><h2><i>1</i>Nối AI để viết bài</h2>
			<?php if ( $co ) : ?>
				<p class="tl-bao tot">Đã có khoá API.</p>
			<?php else : ?>
				<div class="tl-hang">
					<select id="tl-ben" aria-label="Nhà cung cấp AI"><option value="gemini">Google Gemini</option><option value="chatgpt">ChatGPT (OpenAI)</option></select>
					<input type="password" id="tl-khoa" placeholder="Dán khoá API" autocomplete="off" aria-label="Khoá API">
					<button type="button" class="tl-nut" data-viec="khoa_ai">Kiểm tra và lưu</button>
				</div>
				<small>Lấy khoá tại <a href="https://aistudio.google.com/apikey" target="_blank" rel="noopener">Google AI Studio</a> hoặc <a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener">OpenAI</a>. Không muốn dùng khoá? <a href="<?php echo esc_url( self::link( 'ket-noi' ) ); ?>">Nối Claude qua MCP</a> để Claude viết bằng gói bạn đang có.</small>
			<?php endif; ?>
			</section>
			<section class="tl-the"><h2><i>2</i>Cho Trợ lý biết về doanh nghiệp</h2>
				<p class="tl-doc-web"><button type="button" class="tl-nut" data-viec="doc_web" <?php disabled( ! $co ); ?>>Đọc web và điền giúp tôi</button><small>AI đọc các trang và sản phẩm đang có rồi điền nháp để bạn sửa.</small></p>
				<?php $this->o_ho_so(); ?>
			</section>
			<section class="tl-the"><h2><i>3</i>Chọn nhịp làm việc</h2><?php $this->o_nhip(); ?></section>
			<p class="tl-cuoi"><button class="tl-nut chinh to">Bật trợ lý</button></p>
		</form>
		<?php
	}

	private function kiem( $v ) {
		$k = is_array( $v['kiem'] ) ? $v['kiem'] : array();
		if ( ! empty( $k['chan'] ) ) {
			echo '<ul class="tl-can">';
			foreach ( $k['chan'] as $x ) {
				echo '<li>' . esc_html( $x ) . '</li>';
			}
			echo '</ul>';
		}
		if ( ! empty( $k['muc'] ) ) {
			$dat = count( array_filter( wp_list_pluck( $k['muc'], 'dat' ) ) );
			echo '<details class="tl-muc"><summary>Đạt ' . (int) $dat . '/' . count( $k['muc'] ) . ' tiêu chí</summary><ul>';
			foreach ( $k['muc'] as $m ) {
				echo '<li class="' . ( $m['dat'] ? 'dat' : 'chua' ) . '">' . esc_html( $m['ten'] . ( $m['dat'] ? '' : ': ' . $m['goi_y'] ) ) . '</li>';
			}
			echo '</ul></details>';
		}
	}

	private function hom_nay() {
		$duyet = Viec::ds( 'cho_duyet', 20 );
		$cho   = Viec::ds( 'cho', 12 );
		$loi   = Viec::ds( 'loi', 5 );
		?>
		<div class="tl-2cot"><div>
		<section class="tl-the"><h2>Chờ bạn duyệt<?php echo $duyet ? ' <em>' . count( $duyet ) . '</em>' : ''; ?></h2>
			<?php if ( ! $duyet ) : ?>
				<p class="tl-rong">Không có gì cần duyệt. Bài viết xong sẽ hiện ở đây<?php echo CaiDat::lay( 'tg_chat' ) ? ' và trên Telegram' : ''; ?>.</p>
			<?php endif; ?>
			<?php foreach ( $duyet as $v ) : $moi = 'lam_moi' === $v['loai']; ?>
				<article class="tl-duyet">
					<?php if ( ! $moi ) : ?><div class="tl-diem <?php echo (int) $v['diem'] >= (int) CaiDat::lay( 'diem_dat' ) ? 'cao' : 'thap'; ?>"><b><?php echo (int) $v['diem']; ?></b>điểm</div><?php endif; ?>
					<div class="tl-noi">
						<span class="tl-nhan"><?php echo $moi ? 'Làm mới bài cũ' : 'Bài mới'; ?></span>
						<h3><?php echo esc_html( $v['tieu_de'] ); ?></h3>
						<p><?php echo esc_html( $v['ly_do'] ); ?></p>
						<?php if ( $moi ) : ?>
							<details class="tl-muc"><summary>Xem phần thay đổi</summary><p><b>Tiêu đề tìm kiếm:</b> <?php echo esc_html( $v['de_xuat']['meta_title'] ); ?></p><p><b>Mô tả:</b> <?php echo esc_html( $v['de_xuat']['meta_description'] ); ?></p><div class="tl-them"><?php echo wp_kses_post( $v['de_xuat']['them'] ); ?></div></details>
						<?php endif; ?>
						<?php $this->kiem( $v ); ?>
						<div class="tl-nuts">
							<button class="tl-nut chinh" data-viec="dang" data-id="<?php echo (int) $v['id']; ?>"><?php echo $moi ? 'Áp dụng' : 'Đăng'; ?></button>
							<?php if ( ! $moi ) : ?>
								<a class="tl-nut" href="<?php echo esc_url( get_edit_post_link( $v['bai'] ) ); ?>">Đọc và sửa</a>
								<button class="tl-nut" data-viec="viet_lai" data-id="<?php echo (int) $v['id']; ?>" data-hoi="Bạn muốn sửa gì? (có thể để trống)">Viết lại</button>
							<?php endif; ?>
							<button class="tl-nut nhat" data-viec="bo" data-id="<?php echo (int) $v['id']; ?>">Bỏ</button>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</section>
		<section class="tl-the"><h2>Sắp viết</h2>
			<form class="tl-hang" data-viec="tim_chu_de"><input type="text" name="goi_y" placeholder="Muốn viết về gì? Để trống thì Trợ lý tự tìm" aria-label="Gợi ý chủ đề"><button class="tl-nut" <?php disabled( ! AI::san_sang() ); ?>>Tìm chủ đề</button></form>
			<?php if ( ! $cho ) : ?><p class="tl-rong">Hàng đợi trống. Trợ lý sẽ tự tìm chủ đề ở nhịp chạy tới.</p><?php endif; ?>
			<ol class="tl-ds">
			<?php foreach ( array_merge( $cho, $loi ) as $v ) : ?>
				<li><div><b><?php echo esc_html( $v['tieu_de'] ); ?></b><span><?php echo esc_html( $v['ly_do'] ); ?></span><?php echo $v['loi'] ? '<span class="tl-loi">' . esc_html( $v['loi'] ) . '</span>' : ''; ?></div>
				<div class="tl-nuts"><?php if ( 'cho' === $v['tt'] ) : ?><button class="tl-nut" data-viec="viet" data-id="<?php echo (int) $v['id']; ?>" <?php disabled( ! AI::san_sang() ); ?>>Viết ngay</button><?php endif; ?><button class="tl-nut nhat" data-viec="bo" data-id="<?php echo (int) $v['id']; ?>">Bỏ</button></div></li>
			<?php endforeach; ?>
			</ol>
		</section></div>
		<aside class="tl-the"><h2>Đã làm</h2><ul class="tl-nk">
			<?php foreach ( NhatKy::moi_nhat( 25 ) as $n ) : ?>
				<li class="<?php echo esc_attr( $n['loai'] ); ?>"><time><?php echo esc_html( wp_date( 'H:i d/m', $n['luc'] ) ); ?></time><p><?php echo esc_html( $n['chu'] ); ?></p>
				<?php if ( $n['bai'] && 'publish' === get_post_status( $n['bai'] ) ) : ?><a href="<?php echo esc_url( get_permalink( $n['bai'] ) ); ?>" target="_blank" rel="noopener">Xem bài</a><?php endif; ?>
				<?php if ( $n['hoan_tac'] ) : ?><button class="tl-chu" data-viec="hoan_tac" data-id="<?php echo (int) $n['id']; ?>" data-chac="Trả bài về như trước việc này?">Hoàn tác</button><?php endif; ?></li>
			<?php endforeach; ?>
		</ul></aside></div>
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

	private function ket_noi() {
		$c   = CaiDat::tat_ca();
		$url = rest_url( 'hpb-tl/v1/mcp' );
		?>
		<section class="tl-the"><h2>Claude và AI khác (MCP)</h2>
			<p>Nối 1 lần, sau đó chỉ cần nhắn "viết 3 bài cho tuần này". Claude viết bằng gói bạn đang dùng, không tốn khoá API. Plugin lo ảnh, SEO, link, chấm điểm, đăng, đo khách và hoàn tác.</p>
			<?php if ( $c['mcp_hash'] ) : ?><p class="tl-bao tot">Đang có 1 khoá hoạt động. Tạo khoá mới thì khoá cũ hết dùng được.</p><?php endif; ?>
			<div class="tl-hang"><select id="tl-quyen" aria-label="Quyền của khoá"><option value="xem">Chỉ xem số liệu</option><option value="nhap" selected>Viết bài, lưu nháp</option><option value="dang">Viết, sửa và đăng</option></select>
				<button class="tl-nut chinh" data-viec="mcp_tao">Tạo khoá kết nối</button><?php if ( $c['mcp_hash'] ) : ?><button class="tl-nut nhat" data-viec="mcp_ngat" data-chac="Thu hồi khoá? AI đang nối sẽ mất kết nối.">Thu hồi</button><?php endif; ?></div>
			<div id="tl-khoa-moi" hidden data-url="<?php echo esc_url( $url ); ?>">
				<p class="tl-bao canh">Khoá này chỉ hiện 1 lần. Ai có khoá đều điều khiển được Trợ lý theo quyền bạn chọn.</p>
				<label>Claude Code: chạy lệnh này trong terminal</label><div class="tl-ma"><code id="tl-ma-1"></code><button class="tl-chu" data-chep="tl-ma-1">Chép</button></div>
				<label>Cursor và ứng dụng khác: dán vào tệp cấu hình MCP</label><div class="tl-ma"><code id="tl-ma-2"></code><button class="tl-chu" data-chep="tl-ma-2">Chép</button></div>
			</div>
			<small>Địa chỉ: <?php echo esc_html( $url ); ?>. Ứng dụng cần cho phép gửi khoá trong tiêu đề Authorization. Web dùng plugin MCP Adapter chính thức của WordPress cũng thấy sẵn các công cụ này.</small>
		</section>
		<section class="tl-the"><h2>Telegram</h2>
			<p>Bài viết xong được gửi kèm nút Đăng, Viết lại, Bỏ. Báo cáo tuần cũng gửi về đây.</p>
			<?php if ( $c['tg_chat'] ) : ?>
				<p class="tl-bao tot">Đã nối.</p><button class="tl-nut nhat" data-viec="tg_ngat" data-chac="Ngắt Telegram?">Ngắt kết nối</button>
			<?php elseif ( $c['tg_ma'] ) : ?>
				<p class="tl-bao canh">Còn 1 bước: mở bot của bạn trên Telegram và nhắn mã <b><?php echo esc_html( $c['tg_ma'] ); ?></b>, rồi tải lại trang này.</p><button class="tl-nut nhat" data-viec="tg_ngat">Làm lại</button>
			<?php else : ?>
				<form class="tl-hang" data-viec="tg_noi"><input type="password" name="token" placeholder="Token lấy từ @BotFather" autocomplete="off" aria-label="Token Telegram"><button class="tl-nut">Nối Telegram</button></form>
			<?php endif; ?>
		</section>
		<section class="tl-the"><h2>Google Search Console</h2>
			<p>Để Trợ lý chọn chủ đề theo từ khoá thật và biết bài nào cần làm mới. Chỉ dùng quyền xem.</p>
			<?php if ( TimKiem::da_noi() ) : ?>
				<p class="tl-bao tot">Đã nối <?php echo esc_html( $c['gsc_site'] ); ?>.</p><button class="tl-nut nhat" data-viec="gsc_ngat" data-chac="Ngắt Search Console?">Ngắt kết nối</button>
			<?php else : ?>
				<ol class="tl-cach"><li>Vào <a href="https://console.cloud.google.com/iam-admin/serviceaccounts" target="_blank" rel="noopener">Google Cloud</a>, bật Search Console API, tạo service account và tải khoá dạng JSON.</li><li>Trong Search Console, mục Cài đặt, Người dùng và quyền, thêm email của service account.</li><li>Dán toàn bộ nội dung tệp JSON vào ô dưới.</li></ol>
				<form data-viec="gsc_noi"><textarea name="json" rows="4" autocomplete="off" spellcheck="false" aria-label="Nội dung tệp JSON"></textarea><button class="tl-nut">Nối Search Console</button></form>
			<?php endif; ?>
		</section>
		<?php
	}

	private function cai_dat() {
		$c = CaiDat::tat_ca();
		?>
		<form class="tl-form" data-viec="luu">
			<section class="tl-the"><h2>Doanh nghiệp</h2><p class="tl-doc-web"><button type="button" class="tl-nut" data-viec="doc_web" <?php disabled( ! AI::san_sang() ); ?>>Đọc web và điền lại</button></p><?php $this->o_ho_so(); ?></section>
			<section class="tl-the"><h2>Nhịp làm việc</h2><?php $this->o_nhip(); ?>
				<div class="tl-luoi">
				<div class="tl-dong"><label for="tl-gio">Bắt đầu làm từ</label><select id="tl-gio" name="gio"><?php for ( $i = 0; $i < 24; $i++ ) { printf( '<option value="%1$d"%2$s>%1$d giờ</option>', $i, selected( $i, (int) $c['gio'], false ) ); } ?></select></div>
				<div class="tl-dong"><label for="tl-diem">Điểm cần đạt để tự đăng</label><input id="tl-diem" type="number" name="diem_dat" min="60" max="95" value="<?php echo (int) $c['diem_dat']; ?>"></div>
				<div class="tl-dong"><label for="tl-tran">Số lượt gọi AI tối đa mỗi ngày</label><input id="tl-tran" type="number" name="tran_ai" min="3" max="200" value="<?php echo (int) $c['tran_ai']; ?>"></div>
				<div class="tl-dong"><label for="tl-nn">Ngôn ngữ bài viết</label><select id="tl-nn" name="ngon_ngu"><?php foreach ( aicw_get_languages() as $k => $t ) { printf( '<option value="%s"%s>%s</option>', esc_attr( $k ), selected( $k, $c['ngon_ngu'], false ), esc_html( $t ) ); } ?></select></div>
				<div class="tl-dong"><label for="tl-tac_gia">Tác giả</label><?php wp_dropdown_users( array( 'name' => 'tac_gia', 'id' => 'tl-tac_gia', 'selected' => (int) $c['tac_gia'], 'show_option_none' => 'Quản trị viên', 'option_none_value' => 0, 'capability' => array( 'edit_posts' ) ) ); ?></div>
				<div class="tl-dong"><label for="tl-cm">Chuyên mục</label><?php wp_dropdown_categories( array( 'name' => 'chuyen_muc', 'id' => 'tl-cm', 'selected' => (int) $c['chuyen_muc'], 'show_option_none' => 'Tự chọn mục có sẵn', 'option_none_value' => 0, 'hide_empty' => 0 ) ); ?></div>
				<div class="tl-dong"><label for="tl-email">Email nhận báo cáo tuần</label><input id="tl-email" type="email" name="email" value="<?php echo esc_attr( $c['email'] ); ?>"></div>
				</div>
			</section>
			<section class="tl-the"><h2>Tuỳ chọn</h2><fieldset class="tl-chon">
				<?php
				foreach ( array(
					'lam_moi'  => array( 'Mỗi tuần làm mới 1 bài cũ', 'Chỉ thêm phần còn thiếu và sửa tiêu đề tìm kiếm, không viết đè nội dung của bạn.' ),
					'do_luong' => array( 'Đếm lượt đọc và khách liên hệ', 'Không dùng cookie, không lưu IP hay thông tin cá nhân.' ),
					'indexnow' => array( 'Báo Bing khi có bài mới', 'Gửi địa chỉ bài tới IndexNow. Google không dùng dịch vụ này.' ),
				) as $k => $t ) {
					printf( '<label><input type="hidden" name="%1$s" value="0"><input type="checkbox" name="%1$s" value="1" %2$s><span><b>%3$s</b>%4$s</span></label>', esc_attr( $k ), checked( 1, (int) $c[ $k ], false ), esc_html( $t[0] ), esc_html( $t[1] ) );
				}
				?>
			</fieldset></section>
			<p class="tl-cuoi"><button class="tl-nut chinh to">Lưu cài đặt</button></p>
		</form>
		<?php
	}
}
