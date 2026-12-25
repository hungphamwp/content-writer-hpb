<?php

namespace AIContentWriter\HPB\TroLy;

use AIContentWriter\HPB\InternalLinks;

defined( 'ABSPATH' ) || exit;

/**
 * Máy chủ MCP có sẵn (Streamable HTTP, trả JSON) để Claude, Cursor... điều khiển Trợ lý.
 *
 * AI bên ngoài viết bài bằng gói của người dùng, plugin lo chấm điểm, ảnh, liên kết, SEO, đăng, đo và hoàn tác.
 * Cùng bộ công cụ được đăng ký vào Abilities API (WordPress 6.9+) cho MCP Adapter chính thức.
 */
class Mcp {

	const PHIEN_BAN = array( '2025-11-25', '2025-06-18', '2025-03-26' );
	const BAC       = array( 'xem' => 1, 'nhap' => 2, 'dang' => 3 );

	/**
	 * Bộ công cụ: mô tả, quyền tối thiểu, tham số, hàm xử lý.
	 */
	public static function cong_cu() {
		$chu = static function ( $mo_ta ) {
			return array( 'type' => 'string', 'description' => $mo_ta );
		};
		$so = static function ( $mo_ta ) {
			return array( 'type' => 'integer', 'description' => $mo_ta );
		};
		return array(
			'huong_dan_viet'   => array( 'xem', 'Lấy hồ sơ doanh nghiệp, quy tắc viết, các trang được phép dẫn link và bài đã có. LUÔN gọi trước khi viết bài.', array( 'chu_de' => $chu( 'Chủ đề định viết, để chọn link liên quan' ) ), array(), 'huong_dan' ),
			'trang_thai'       => array( 'xem', 'Trợ lý đang chạy hay dừng, hàng đợi, việc chờ duyệt, nhật ký gần đây.', array(), array(), 'trang_thai' ),
			'bao_cao'          => array( 'xem', 'Số liệu thật: lượt đọc, khách liên hệ (bấm gọi, Zalo, gửi form), lượt từ AI, Google, bài hiệu quả nhất. So với kỳ trước.', array( 'so_ngay' => $so( 'Số ngày, 1 đến 90, mặc định 7' ) ), array(), 'bao_cao' ),
			'co_hoi_tu_khoa'   => array( 'xem', 'Từ khoá thật từ Google Search Console mà web đang ở vị trí 5 đến 30. Cần nối Search Console.', array(), array(), 'co_hoi' ),
			'danh_sach_bai'    => array( 'xem', 'Liệt kê bài viết kèm lượt đọc và khách liên hệ 28 ngày.', array( 'tim' => $chu( 'Từ cần tìm' ), 'trang' => $so( 'Trang kết quả, mặc định 1' ) ), array(), 'ds_bai' ),
			'doc_bai'          => array( 'xem', 'Đọc toàn bộ 1 bài kèm từ khoá Google và điểm chất lượng.', array( 'bai' => $so( 'ID bài' ) ), array( 'bai' ), 'doc_bai' ),
			'nop_bai'          => array( 'nhap', 'Nộp bài bạn vừa viết. Plugin tự chèn ảnh, SEO, chấm điểm rồi lưu nháp hoặc đăng theo quyền. Nếu "dat" là false, đọc "can_sua", sửa và nộp lại với cùng "viec".', array( 'tieu_de' => $chu( 'Tiêu đề' ), 'noi_dung' => $chu( 'Thân bài dạng markdown, dùng ## cho mục, không lặp tiêu đề' ), 'tu_khoa' => $chu( 'Từ khoá chính' ), 'mo_ta_seo' => $chu( 'Mô tả tìm kiếm 90 đến 155 ký tự' ), 'tieu_de_seo' => $chu( 'Tiêu đề tìm kiếm tối đa 60 ký tự' ), 'duong_dan' => $chu( 'Đường dẫn không dấu' ), 'tom_tat' => $chu( 'Tóm tắt 1 đến 2 câu' ), 'the' => array( 'type' => 'array', 'items' => array( 'type' => 'string' ), 'description' => 'Thẻ' ), 'viec' => $so( 'ID việc trong hàng đợi, hoặc việc trả về ở lần nộp trước' ) ), array( 'tieu_de', 'noi_dung', 'tu_khoa', 'mo_ta_seo' ), 'nop_bai' ),
			'them_chu_de'      => array( 'nhap', 'Thêm 1 chủ đề vào hàng đợi để Trợ lý tự viết theo lịch.', array( 'tieu_de' => $chu( 'Tiêu đề' ), 'tu_khoa' => $chu( 'Từ khoá' ), 'ly_do' => $chu( 'Vì sao bài này mang lại khách' ) ), array( 'tieu_de', 'tu_khoa' ), 'them_chu_de' ),
			'cap_nhat_bai'     => array( 'dang', 'Sửa 1 bài đã có. Bản cũ được chụp lại để hoàn tác. Nội dung mới phải là toàn bộ thân bài.', array( 'bai' => $so( 'ID bài' ), 'tieu_de' => $chu( 'Tiêu đề mới' ), 'noi_dung' => $chu( 'Toàn bộ thân bài mới, HTML hoặc khối WordPress' ), 'mo_ta_seo' => $chu( 'Mô tả tìm kiếm mới' ), 'tieu_de_seo' => $chu( 'Tiêu đề tìm kiếm mới' ) ), array( 'bai' ), 'cap_nhat' ),
			'duyet_viec'       => array( 'dang', 'Duyệt: đăng bài hoặc áp bản làm mới đang chờ. Chỉ dùng khi chủ web đã đồng ý.', array( 'viec' => $so( 'ID việc' ) ), array( 'viec' ), 'duyet' ),
			'bo_viec'          => array( 'nhap', 'Bỏ 1 việc đang chờ.', array( 'viec' => $so( 'ID việc' ) ), array( 'viec' ), 'bo' ),
			'hoan_tac'         => array( 'dang', 'Hoàn tác 1 việc theo ID trong nhật ký.', array( 'nhat_ky' => $so( 'ID nhật ký' ) ), array( 'nhat_ky' ), 'hoan_tac' ),
		);
	}

	private static function schema( array $c ) {
		$s = array( 'type' => 'object', 'properties' => $c[2] ? $c[2] : new \stdClass(), 'additionalProperties' => false );
		if ( $c[3] ) {
			$s['required'] = $c[3];
		}
		return $s;
	}

	private static function du_quyen( $can ) {
		$q = CaiDat::lay( 'mcp_quyen' );
		return ( isset( self::BAC[ $q ] ) ? self::BAC[ $q ] : 1 ) >= self::BAC[ $can ];
	}

	/* ---------- Máy chủ ---------- */

	public static function tao_khoa( $quyen ) {
		$khoa = 'hpbtl_' . wp_generate_password( 40, false );
		CaiDat::luu( array( 'mcp_hash' => hash( 'sha256', $khoa ), 'mcp_user' => get_current_user_id(), 'mcp_quyen' => isset( self::BAC[ $quyen ] ) ? $quyen : 'nhap' ) );
		return $khoa;
	}

	private static function xac_thuc( \WP_REST_Request $r ) {
		$hash = (string) CaiDat::lay( 'mcp_hash' );
		$dau  = (string) $r->get_header( 'authorization' );
		if ( '' === $dau && isset( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) ) {
			$dau = sanitize_text_field( wp_unslash( $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ) );
		}
		// Một số máy chủ cắt mất tiêu đề Authorization nên nhận thêm X-HPB-Khoa.
		$khoa = 0 === stripos( $dau, 'Bearer ' ) ? trim( substr( $dau, 7 ) ) : (string) $r->get_header( 'x_hpb_khoa' );
		if ( '' === $hash || '' === $khoa || ! hash_equals( $hash, hash( 'sha256', $khoa ) ) ) {
			return false;
		}
		$u = (int) CaiDat::lay( 'mcp_user' );
		if ( ! $u || ! user_can( $u, 'manage_options' ) ) {
			return false;
		}
		wp_set_current_user( $u );
		return true;
	}

	public static function nhan( \WP_REST_Request $r ) {
		// Chuẩn MCP yêu cầu kiểm Origin để chặn trang lạ gọi trộm từ trình duyệt.
		$goc = (string) $r->get_header( 'origin' );
		if ( '' !== $goc && wp_parse_url( $goc, PHP_URL_HOST ) !== wp_parse_url( home_url(), PHP_URL_HOST ) ) {
			return new \WP_REST_Response( array( 'error' => 'Origin không được phép.' ), 403 );
		}
		if ( ! self::xac_thuc( $r ) ) {
			$tl = new \WP_REST_Response( array( 'error' => 'Sai hoặc thiếu khoá kết nối.' ), 401 );
			$tl->header( 'WWW-Authenticate', 'Bearer' );
			return $tl;
		}
		if ( 'POST' !== $r->get_method() ) {
			$tl = new \WP_REST_Response( null, 405 );
			$tl->header( 'Allow', 'POST' );
			return $tl;
		}
		$d = json_decode( $r->get_body(), true );
		if ( ! is_array( $d ) || ! isset( $d['jsonrpc'], $d['method'] ) || ! is_string( $d['method'] ) ) {
			return self::loi( null, -32600, 'Yêu cầu không đúng dạng JSON-RPC.', 400 );
		}
		if ( ! array_key_exists( 'id', $d ) ) {
			return new \WP_REST_Response( null, 202 );
		}
		$p = isset( $d['params'] ) && is_array( $d['params'] ) ? $d['params'] : array();
		switch ( $d['method'] ) {
			case 'initialize':
				$xin = isset( $p['protocolVersion'] ) ? $p['protocolVersion'] : '';
				return self::xong(
					$d['id'],
					array(
						'protocolVersion' => in_array( $xin, self::PHIEN_BAN, true ) ? $xin : self::PHIEN_BAN[0],
						'capabilities'    => array( 'tools' => new \stdClass(), 'prompts' => new \stdClass() ),
						'serverInfo'      => array( 'name' => 'content-writer-hpb', 'version' => AICW_VERSION ),
						'instructions'    => 'Trợ lý nội dung của website ' . home_url( '/' ) . '. Trước khi viết luôn gọi huong_dan_viet. Viết xong gọi nop_bai; nếu chưa đạt thì sửa theo can_sua và nộp lại cùng viec, tối đa 3 lần. Không bịa giá, số liệu, số điện thoại. Chỉ duyệt đăng khi người dùng đồng ý.',
					)
				);
			case 'ping':
				return self::xong( $d['id'], new \stdClass() );
			case 'tools/list':
				$ds = array();
				foreach ( self::cong_cu() as $ten => $c ) {
					if ( self::du_quyen( $c[0] ) ) {
						$ds[] = array( 'name' => $ten, 'description' => $c[1], 'inputSchema' => self::schema( $c ), 'annotations' => array( 'readOnlyHint' => 'xem' === $c[0], 'destructiveHint' => in_array( $ten, array( 'cap_nhat_bai', 'bo_viec' ), true ), 'openWorldHint' => false ) );
					}
				}
				return self::xong( $d['id'], array( 'tools' => $ds ) );
			case 'tools/call':
				$ten = isset( $p['name'] ) && is_string( $p['name'] ) ? $p['name'] : '';
				$cc  = self::cong_cu();
				if ( ! isset( $cc[ $ten ] ) || ! self::du_quyen( $cc[ $ten ][0] ) ) {
					return self::loi( $d['id'], -32602, 'Không có công cụ này hoặc khoá không đủ quyền: ' . $ten );
				}
				$kq  = self::goi( $ten, isset( $p['arguments'] ) && is_array( $p['arguments'] ) ? $p['arguments'] : array() );
				$sai = is_wp_error( $kq );
				return self::xong( $d['id'], array( 'content' => array( array( 'type' => 'text', 'text' => $sai ? $kq->get_error_message() : wp_json_encode( $kq, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT ) ) ), 'isError' => $sai ) );
			case 'prompts/list':
				$ds = array();
				foreach ( self::cau_lenh() as $ten => $c ) {
					$ds[] = array( 'name' => $ten, 'description' => $c[0] );
				}
				return self::xong( $d['id'], array( 'prompts' => $ds ) );
			case 'prompts/get':
				$cl  = self::cau_lenh();
				$ten = isset( $p['name'] ) && is_string( $p['name'] ) ? $p['name'] : '';
				if ( ! isset( $cl[ $ten ] ) ) {
					return self::loi( $d['id'], -32602, 'Không có câu lệnh mẫu này.' );
				}
				return self::xong( $d['id'], array( 'description' => $cl[ $ten ][0], 'messages' => array( array( 'role' => 'user', 'content' => array( 'type' => 'text', 'text' => $cl[ $ten ][1] ) ) ) ) );
		}
		return self::loi( $d['id'], -32601, 'Không hỗ trợ: ' . $d['method'] );
	}

	private static function cau_lenh() {
		return array(
			'viet_bai_tuan_nay' => array( 'Xem số liệu, chọn chủ đề và viết 3 bài cho tuần này', 'Gọi bao_cao, co_hoi_tu_khoa và trang_thai để xem web đang ra sao. Chọn 3 chủ đề dễ mang lại khách nhất, ưu tiên việc có sẵn trong hàng đợi. Gọi huong_dan_viet, viết từng bài rồi nop_bai. Bài nào chưa đạt thì sửa và nộp lại. Cuối cùng tóm tắt 3 bài kèm link xem.' ),
			'xem_bao_cao'       => array( 'Phân tích kết quả và đề xuất việc nên làm', 'Gọi bao_cao với so_ngay 28 và co_hoi_tu_khoa. Nói ngắn gọn: bài nào đang ra khách, bài nào có người đọc nhưng không ai liên hệ, và 3 việc nên làm tiếp. Chỉ dùng số liệu có thật, số còn nhỏ thì nói rõ là chưa đủ để kết luận.' ),
		);
	}

	private static function xong( $id, $kq ) {
		return new \WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $kq ), 200 );
	}

	private static function loi( $id, $ma, $chu, $http = 200 ) {
		return new \WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => $ma, 'message' => $chu ) ), $http );
	}

	/* ---------- Abilities API ---------- */

	public static function nhom_abilities() {
		wp_register_ability_category( 'content-writer-hpb', array( 'label' => 'Content Writer HPB', 'description' => 'Trợ lý nội dung tự chạy: viết, chấm điểm, đăng, đo và báo cáo.' ) );
	}

	public static function abilities() {
		foreach ( self::cong_cu() as $ten => $c ) {
			if ( ! self::du_quyen( $c[0] ) ) {
				continue;
			}
			wp_register_ability(
				'content-writer-hpb/' . str_replace( '_', '-', $ten ),
				array(
					'label'               => ucfirst( str_replace( '_', ' ', $ten ) ),
					'description'         => $c[1],
					'category'            => 'content-writer-hpb',
					'input_schema'        => array( 'type' => 'object', 'properties' => $c[2], 'required' => $c[3], 'additionalProperties' => false, 'default' => array() ),
					'output_schema'       => array( 'type' => 'object' ),
					'permission_callback' => static function () {
						return current_user_can( 'manage_options' );
					},
					'execute_callback'    => static function ( $vao = array() ) use ( $ten ) {
						return self::goi( $ten, (array) $vao );
					},
					'meta'                => array( 'mcp' => array( 'public' => true ), 'annotations' => array( 'readonly' => 'xem' === $c[0] ) ),
				)
			);
		}
	}

	/* ---------- Xử lý ---------- */

	/**
	 * @return array|\WP_Error
	 */
	public static function goi( $ten, array $vao ) {
		$c = self::cong_cu()[ $ten ];
		foreach ( $c[3] as $k ) {
			if ( ! isset( $vao[ $k ] ) || '' === $vao[ $k ] ) {
				return new \WP_Error( 'hpb_tl_thieu', 'Thiếu tham số: ' . $k );
			}
		}
		foreach ( $vao as $k => $v ) {
			if ( ! isset( $c[2][ $k ] ) ) {
				unset( $vao[ $k ] );
				continue;
			}
			$kieu = $c[2][ $k ]['type'];
			if ( 'integer' === $kieu ) {
				$vao[ $k ] = (int) $v;
			} elseif ( 'string' === $kieu ) {
				if ( ! is_scalar( $v ) ) {
					return new \WP_Error( 'hpb_tl_sai', 'Tham số phải là chữ: ' . $k );
				}
				$vao[ $k ] = (string) $v;
			} else {
				$vao[ $k ] = array_values( array_filter( (array) $v, 'is_string' ) );
			}
		}
		return call_user_func( array( __CLASS__, 'x_' . $c[4] ), $vao );
	}

	private static function tieu_de( $id ) {
		return html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' );
	}

	private static function x_huong_dan( $v ) {
		$link = static function ( $ds ) {
			return array_map(
				static function ( $x ) {
					return array( 'ten' => html_entity_decode( $x[0], ENT_QUOTES, 'UTF-8' ), 'link' => $x[1] );
				},
				$ds
			);
		};
		$c = CaiDat::tat_ca();
		return array(
			'ho_so_doanh_nghiep' => $c['ho_so'] ? $c['ho_so'] : 'Chủ web chưa khai. Không nêu giá, địa chỉ, số liệu.',
			'khach_hang'         => $c['khach'],
			'loi_moi_cuoi_bai'   => $c['loi_moi'],
			'ngon_ngu'           => $c['ngon_ngu'],
			'quy_tac'            => array( 'Từ 1000 đến 1500 từ, ít nhất 4 mục ##, đoạn dưới 80 từ, không dùng bảng.', 'Trả lời thẳng câu hỏi của người đọc ở 2 câu đầu.', 'Từ khoá có nguyên cụm trong tiêu đề, đoạn đầu và 1 mục ##.', 'Giá, phần trăm, số điện thoại chỉ được lấy từ hồ sơ doanh nghiệp. Không có thì không ghi.', 'Dẫn ít nhất 2 link trong danh sách dưới, đặt tự nhiên trong câu.', 'Điểm cần đạt: ' . $c['diem_dat'] . '/100.' ),
			'trang_nen_dan_link' => 'post' === InternalLinks::tour_post_type() ? array() : $link( InternalLinks::get_tours( isset( $v['chu_de'] ) ? $v['chu_de'] : '' ) ),
			'bai_nen_dan_link'   => $link( InternalLinks::get_posts_for_linking() ),
			'tieu_de_da_co'      => array_map( array( __CLASS__, 'tieu_de' ), get_posts( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'posts_per_page' => 100, 'fields' => 'ids' ) ) ),
		);
	}

	private static function gon( $v ) {
		return array( 'viec' => $v['id'], 'loai' => 'lam_moi' === $v['loai'] ? 'làm mới' : 'bài mới', 'tieu_de' => $v['tieu_de'], 'tu_khoa' => $v['tu_khoa'], 'ly_do' => $v['ly_do'], 'diem' => $v['diem'], 'bai' => (int) $v['bai'], 'can_xem_ky' => is_array( $v['kiem'] ) && isset( $v['kiem']['chan'] ) ? $v['kiem']['chan'] : array() );
	}

	private static function x_trang_thai() {
		return array(
			'dang_chay'  => (bool) CaiDat::lay( 'bat' ),
			'che_do'     => 'tu_dong' === CaiDat::lay( 'che_do' ) ? 'tự đăng khi đạt điểm' : 'chờ chủ web duyệt',
			'cho_duyet'  => array_map( array( __CLASS__, 'gon' ), Viec::ds( 'cho_duyet', 20 ) ),
			'hang_doi'   => array_map( array( __CLASS__, 'gon' ), Viec::ds( 'cho', 20 ) ),
			'nhat_ky'    => array_map(
				static function ( $n ) {
					return array( 'id' => $n['id'], 'viec' => $n['chu'], 'luc' => wp_date( 'd/m H:i', $n['luc'] ), 'hoan_tac_duoc' => $n['hoan_tac'] );
				},
				NhatKy::moi_nhat( 15 )
			),
		);
	}

	private static function x_bao_cao( $v ) {
		return BaoCao::du_lieu( max( 1, min( 90, isset( $v['so_ngay'] ) ? $v['so_ngay'] : 7 ) ) );
	}

	private static function x_co_hoi() {
		return TimKiem::da_noi() ? array( 'tu_khoa' => TimKiem::co_hoi( 40 ) ) : new \WP_Error( 'hpb_tl_gsc', 'Chưa nối Search Console. Chủ web nối ở trang Trợ lý, mục Kết nối.' );
	}

	private static function x_ds_bai( $v ) {
		$q  = new \WP_Query( array( 'post_type' => 'post', 'post_status' => array( 'publish', 'draft', 'pending', 'future' ), 'posts_per_page' => 20, 'paged' => max( 1, isset( $v['trang'] ) ? $v['trang'] : 1 ), 's' => isset( $v['tim'] ) ? $v['tim'] : '' ) );
		$ra = array();
		foreach ( $q->posts as $p ) {
			$s    = SoLieu::tong( 28, 0, $p->ID );
			$ra[] = array( 'bai' => $p->ID, 'tieu_de' => self::tieu_de( $p->ID ), 'trang_thai' => $p->post_status, 'link' => get_permalink( $p ), 'sua_luc' => $p->post_modified, 'xem_28_ngay' => $s['xem'], 'khach_lien_he_28_ngay' => $s['lien_he'] );
		}
		return array( 'tong' => (int) $q->found_posts, 'so_trang' => (int) $q->max_num_pages, 'bai' => $ra );
	}

	private static function bai_hop_le( $id ) {
		$p = get_post( $id );
		return $p && 'post' === $p->post_type && 'trash' !== $p->post_status ? $p : null;
	}

	private static function x_doc_bai( $v ) {
		$p = self::bai_hop_le( $v['bai'] );
		if ( ! $p ) {
			return new \WP_Error( 'hpb_tl_khong_thay', 'Không tìm thấy bài.' );
		}
		$seo = get_post_meta( $p->ID, '_aicw_seo', true );
		$seo = is_array( $seo ) ? $seo : array();
		return array(
			'bai'       => $p->ID,
			'tieu_de'   => self::tieu_de( $p->ID ),
			'noi_dung'  => $p->post_content,
			'seo'       => $seo,
			'google'    => TimKiem::cua_trang( get_permalink( $p ) ),
			'so_lieu'   => SoLieu::tong( 28, 0, $p->ID ),
			'chat_luong' => ChamDiem::cham( array( 'tieu_de' => $p->post_title, 'noi_dung' => $p->post_content, 'tu_khoa' => isset( $seo['focus_keyword'] ) ? $seo['focus_keyword'] : '', 'mo_ta' => isset( $seo['meta_description'] ) ? $seo['meta_description'] : '', 'co_anh' => has_post_thumbnail( $p ), 'bai' => $p->ID ) ),
		);
	}

	private static function x_nop_bai( $v ) {
		if ( ! empty( $v['viec'] ) ) {
			$viec = Viec::doc( $v['viec'] );
			if ( ! $viec || 'viet' !== $viec['loai'] || ! in_array( $viec['tt'], array( 'cho', 'cho_duyet', 'loi' ), true ) ) {
				return new \WP_Error( 'hpb_tl_viec', 'Việc này không nhận bài nữa.' );
			}
			Viec::dat( $viec['id'], array( 'tu_khoa' => sanitize_text_field( $v['tu_khoa'] ) ) );
		} else {
			$id = Viec::them( array( 'tieu_de' => $v['tieu_de'], 'tu_khoa' => $v['tu_khoa'], 'ly_do' => 'AI nối qua MCP nộp bài' ) );
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			$viec = Viec::doc( $id );
		}
		$viec['tu_khoa'] = sanitize_text_field( $v['tu_khoa'] );
		$b               = Viet::tu_ngoai( $v );
		if ( is_wp_error( $b ) ) {
			return $b;
		}
		// Chỉ tự đăng khi chủ web cho cả 2: khoá có quyền đăng và Trợ lý ở chế độ tự đăng.
		$kq = Viet::luu_bai( $b, $viec, self::du_quyen( 'dang' ) ? CaiDat::lay( 'che_do' ) : 'duyet' );
		if ( is_wp_error( $kq ) ) {
			return $kq;
		}
		$can = $kq['kiem']['chan'];
		foreach ( $kq['kiem']['muc'] as $m ) {
			if ( ! $m['dat'] ) {
				$can[] = 'Có ảnh' === $m['ten'] ? 'Thư viện chưa có ảnh hợp từ khoá, chủ web cần thêm ảnh (bạn không phải sửa)' : $m['ten'] . ': ' . $m['goi_y'];
			}
		}
		return array( 'viec' => $kq['id'], 'bai' => (int) $kq['bai'], 'diem' => $kq['diem'], 'dat' => $kq['kiem']['dat'], 'can_sua' => $kq['kiem']['dat'] ? array() : $can, 'goi_y_them' => $kq['kiem']['dat'] ? $can : array(), 'trang_thai' => 'xong' === $kq['tt'] ? 'đã đăng' : 'bản nháp, chờ chủ web duyệt', 'link' => 'xong' === $kq['tt'] ? get_permalink( $kq['bai'] ) : get_preview_post_link( $kq['bai'] ) );
	}

	private static function x_them_chu_de( $v ) {
		$id = Viec::them( array( 'tieu_de' => $v['tieu_de'], 'tu_khoa' => $v['tu_khoa'], 'ly_do' => isset( $v['ly_do'] ) ? $v['ly_do'] : '', 'uu_tien' => 1 ) );
		return is_wp_error( $id ) ? $id : array( 'viec' => $id, 'ket_qua' => 'Đã xếp vào hàng đợi.' );
	}

	private static function x_cap_nhat( $v ) {
		$p = self::bai_hop_le( $v['bai'] );
		if ( ! $p ) {
			return new \WP_Error( 'hpb_tl_khong_thay', 'Không tìm thấy bài.' );
		}
		$chup = NhatKy::chup( $p->ID );
		$arr  = array( 'ID' => $p->ID );
		if ( ! empty( $v['tieu_de'] ) ) {
			$arr['post_title'] = sanitize_text_field( $v['tieu_de'] );
		}
		if ( ! empty( $v['noi_dung'] ) ) {
			$arr['post_content'] = wp_kses_post( $v['noi_dung'] );
		}
		if ( count( $arr ) > 1 ) {
			$kq = wp_update_post( wp_slash( $arr ), true );
			if ( is_wp_error( $kq ) ) {
				return $kq;
			}
		}
		$moi = array_filter( array( 'meta_title' => isset( $v['tieu_de_seo'] ) ? sanitize_text_field( $v['tieu_de_seo'] ) : '', 'meta_description' => isset( $v['mo_ta_seo'] ) ? sanitize_text_field( $v['mo_ta_seo'] ) : '' ) );
		if ( $moi ) {
			$cu = get_post_meta( $p->ID, '_aicw_seo', true );
			update_post_meta( $p->ID, '_aicw_seo', wp_slash( array_merge( is_array( $cu ) ? $cu : array(), $moi ) ) );
			aicw_apply_seo_meta( $p->ID );
		}
		if ( ! $moi && count( $arr ) < 2 ) {
			return new \WP_Error( 'hpb_tl_khong_doi', 'Chưa có gì để sửa.' );
		}
		$id = NhatKy::ghi( 'Sửa "' . $p->post_title . '" qua MCP.', 'sua', $p->ID, $chup );
		return array( 'ket_qua' => 'Đã sửa.', 'link' => get_permalink( $p ), 'hoan_tac_bang_nhat_ky' => $id );
	}

	private static function bao( $kq, $chu ) {
		return is_wp_error( $kq ) ? $kq : array( 'ket_qua' => $chu );
	}

	private static function x_duyet( $v ) {
		return self::bao( Viet::dang( $v['viec'], 'duyệt qua MCP' ), 'Đã đăng.' );
	}

	private static function x_bo( $v ) {
		return self::bao( Viet::bo( $v['viec'], 'qua MCP' ), 'Đã bỏ.' );
	}

	private static function x_hoan_tac( $v ) {
		return self::bao( NhatKy::hoan_tac( $v['nhat_ky'] ), 'Đã hoàn tác.' );
	}
}
