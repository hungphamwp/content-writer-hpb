<?php

namespace AIContentWriter\HPB;

defined( 'ABSPATH' ) || exit;

/**
 * Kế hoạch SEO (HPB Media).
 *
 * Từ một chủ đề → AI phân tích bộ từ khoá (ý định tìm kiếm, độ cạnh tranh ước lượng, trang đích liên quan),
 * gom thành cụm chủ đề (bài trụ + bài vệ tinh), xếp lịch xuất bản, rồi đẩy thẳng sang Chiến dịch.
 *
 * @package AIContentWriter\HPB
 */
class SeoPlan {

	const POST_TYPE = 'aicw_seoplan';
	const PAGE      = 'aicw-seo-plan';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'admin_menu', array( $this, 'menu' ), 11 );
		add_action( 'wp_ajax_hpb_seo_plan_generate', array( $this, 'ajax_generate' ) );
		add_action( 'wp_ajax_hpb_seo_plan_latest', array( $this, 'ajax_latest' ) );
		add_action( 'admin_post_hpb_seo_plan_campaign', array( $this, 'create_campaign' ) );
		add_action( 'admin_post_hpb_seo_plan_delete', array( $this, 'delete_plan' ) );
		add_action( 'admin_post_hpb_seo_plan_csv', array( $this, 'export_csv' ) );
		add_filter( 'aicw_content_prompt', array( $this, 'prompt_with_plan' ), 5, 3 );
	}

	/**
	 * Khi bài thuộc kế hoạch: ép AI bám từ khoá chính và trang đích đã định cho bài đó.
	 */
	public function prompt_with_plan( $prompt, $campaign_id, $context ) {
		$title = isset( $context['title'] ) ? $context['title'] : '';
		if ( '' === $title ) {
			return $prompt;
		}
		$post_id = (int) aicw_get_post_by_title( $title );
		if ( ! $post_id ) {
			return $prompt;
		}
		$kw   = get_post_meta( $post_id, '_hpb_plan_keyword', true );
		$tour = get_post_meta( $post_id, '_hpb_plan_tour', true );
		if ( ! $kw && ! $tour ) {
			return $prompt;
		}
		$extra = "\n\n=== SEO PLAN FOR THIS ARTICLE ===\n";
		if ( $kw ) {
			$extra .= "Primary keyword (must appear in the title, first paragraph, at least one H2 and the meta description, used naturally): \"{$kw}\".\n";
		}
		if ( $tour ) {
			$extra .= "The main product/service page to promote and link to in this article: \"{$tour}\".\n";
		}
		return $prompt . $extra;
	}

	/**
	 * Post type lưu kế hoạch (không hiện ngoài admin UI chuẩn).
	 */
	public function register_post_type() {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'    => 'Kế hoạch SEO',
				'public'   => false,
				'show_ui'  => false,
				'supports' => array( 'title' ),
			)
		);
	}

	/**
	 * Menu con "Kế hoạch SEO" ngay sau Chiến dịch.
	 */
	public function menu() {
		add_submenu_page(
			'ai-content-writer',
			'Kế hoạch SEO',
			'Kế hoạch SEO',
			'manage_options',
			self::PAGE,
			array( $this, 'render' ),
			2
		);
	}

	/* ------------------------------------------------------------------ */
	/* Dữ liệu ngữ cảnh                                                    */
	/* ------------------------------------------------------------------ */

	/**
	 * Danh sách trang đích (sản phẩm/dịch vụ: tên + link) để AI gán từ khoá.
	 */
	protected static function tours( $limit = 40 ) {
		$ids = get_posts(
			array(
				'post_type'      => InternalLinks::tour_post_type(),
				'post_status'    => 'publish',
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);
		$out = array();
		foreach ( $ids as $id ) {
			$out[] = array( 'title' => get_the_title( $id ), 'url' => get_permalink( $id ) );
		}
		return $out;
	}

	/**
	 * Tiêu đề bài đã có để tránh trùng và đánh dấu "đã có bài".
	 */
	protected static function existing_titles( $limit = 80 ) {
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
				'posts_per_page' => $limit,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'fields'         => 'ids',
			)
		);
		return array_map( 'get_the_title', $ids );
	}

	/* ------------------------------------------------------------------ */
	/* AJAX: phân tích                                                     */
	/* ------------------------------------------------------------------ */

	/**
	 * Gọi AI phân tích chủ đề → lưu kế hoạch.
	 */
	public function ajax_generate() {
		check_ajax_referer( 'hpb_seo_plan', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Không có quyền.' ) );
		}

		$topic    = isset( $_POST['topic'] ) ? sanitize_text_field( wp_unslash( $_POST['topic'] ) ) : '';
		$count    = isset( $_POST['count'] ) ? max( 10, min( 60, absint( $_POST['count'] ) ) ) : 30;
		$weeks    = isset( $_POST['weeks'] ) ? max( 2, min( 12, absint( $_POST['weeks'] ) ) ) : 6;
		$language = isset( $_POST['language'] ) ? sanitize_text_field( wp_unslash( $_POST['language'] ) ) : 'Vietnamese';
		$notes    = isset( $_POST['notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['notes'] ) ) : '';

		if ( '' === $topic ) {
			wp_send_json_error( array( 'message' => 'Vui lòng nhập chủ đề.' ) );
		}

		$plan_id = self::generate( compact( 'topic', 'count', 'weeks', 'language', 'notes' ) );
		if ( is_wp_error( $plan_id ) ) {
			wp_send_json_error( array( 'message' => $plan_id->get_error_message() ) );
		}

		wp_send_json_success( array( 'url' => admin_url( 'admin.php?page=' . self::PAGE . '&plan=' . $plan_id ) ) );
	}

	/**
	 * Chạy phân tích và lưu kế hoạch. Dùng được từ AJAX lẫn WP-CLI.
	 *
	 * @param array $a topic, count, weeks, language, notes.
	 * @return int|\WP_Error ID kế hoạch.
	 */
	public static function generate( $a ) {
		$topic    = $a['topic'];
		$count    = isset( $a['count'] ) ? (int) $a['count'] : 30;
		$weeks    = isset( $a['weeks'] ) ? (int) $a['weeks'] : 6;
		$language = isset( $a['language'] ) ? $a['language'] : 'Vietnamese';
		$notes    = isset( $a['notes'] ) ? $a['notes'] : '';

		$provider = aicw_get_ai_provider( get_option( 'aicw_provider', 'gemini' ) );
		if ( ! $provider || ! $provider->is_configured() ) {
			return new \WP_Error( 'hpb_no_api', 'Chưa cấu hình API AI. Vào Cài đặt → Cài đặt API.' );
		}

		$tours    = self::tours();
		$existing = self::existing_titles();
		$prompt   = self::build_prompt( $topic, $count, $weeks, $language, $notes, $tours, $existing );

		$raw = $provider->generate(
			$prompt,
			array(
				'system'      => 'You are a senior SEO strategist. You answer with strict JSON only.',
				'max_tokens'  => 8000,
				'temperature' => 0.4,
				'json'        => true,
			)
		);
		if ( is_wp_error( $raw ) ) {
			return $raw;
		}

		$data = self::parse_json( $raw );
		if ( ! $data || empty( $data['keywords'] ) ) {
			return new \WP_Error( 'hpb_bad_json', 'AI trả về dữ liệu không đọc được. Thử lại hoặc giảm số từ khoá.' );
		}

		// Đánh dấu từ khoá đã có bài trên web.
		$lower_titles = array_map( 'mb_strtolower', $existing );
		foreach ( $data['keywords'] as &$kw ) {
			$k              = mb_strtolower( isset( $kw['keyword'] ) ? $kw['keyword'] : '' );
			$kw['existing'] = false;
			if ( '' !== $k ) {
				foreach ( $lower_titles as $t ) {
					if ( false !== mb_strpos( $t, $k ) ) {
						$kw['existing'] = true;
						break;
					}
				}
			}
		}
		unset( $kw );

		$plan_id = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_title'  => wp_strip_all_tags( $topic ),
				'post_status' => 'publish',
			)
		);
		if ( is_wp_error( $plan_id ) ) {
			return $plan_id;
		}
		update_post_meta( $plan_id, '_hpb_plan', $data );
		update_post_meta( $plan_id, '_hpb_plan_args', compact( 'topic', 'count', 'weeks', 'language', 'notes' ) );

		return (int) $plan_id;
	}

	/**
	 * ID kế hoạch mới nhất — JS dùng để dò khi kết nối AJAX dài bị proxy cắt.
	 */
	public function ajax_latest() {
		check_ajax_referer( 'hpb_seo_plan', 'nonce' );
		$p = get_posts( array( 'post_type' => self::POST_TYPE, 'posts_per_page' => 1, 'orderby' => 'ID', 'order' => 'DESC', 'fields' => 'ids' ) );
		wp_send_json_success( array( 'id' => $p ? (int) $p[0] : 0, 'url' => $p ? admin_url( 'admin.php?page=' . self::PAGE . '&plan=' . (int) $p[0] ) : '' ) );
	}

	/**
	 * Prompt phân tích.
	 */
	protected static function build_prompt( $topic, $count, $weeks, $language, $notes, $tours, $existing ) {
		$tour_lines = '';
		foreach ( $tours as $t ) {
			$tour_lines .= '- ' . $t['title'] . ' — ' . $t['url'] . "\n";
		}
		$existing_lines = $existing ? '- ' . implode( "\n- ", array_slice( $existing, 0, 60 ) ) . "\n" : "(none)\n";
		$site           = home_url( '/' );
		$today          = wp_date( 'd/m/Y' );

		return <<<PROMPT
Build an SEO content plan for the website {$site}. Infer its industry from the topic, the pages and the articles listed below. Today is {$today}.

TOPIC: "{$topic}"
Target language of keywords and article titles: {$language}.
Number of keywords to research: {$count}. Publishing plan length: {$weeks} weeks, about 3–5 articles per week.
Extra notes from the site owner: {$notes}

KEY PAGES ON THIS WEBSITE - products, services or main articles (map keywords to the most relevant page; use exact title):
{$tour_lines}

ARTICLES ALREADY PUBLISHED (do not propose duplicates; may propose an "update" instead):
{$existing_lines}

TASK
1. Research {$count} keywords real customers type into Google about the topic. Cover all intents:
   - "informational" (là gì, cách làm, kinh nghiệm, hướng dẫn, chi phí)
   - "commercial" (nên chọn loại nào, so sánh, review, top/best)
   - "transactional" (bảng giá, mua, đặt lịch, báo giá, khuyến mãi)
   - "navigational/local" (khu vực, thương hiệu, địa chỉ cụ thể)
   Prefer long-tail phrases (3–7 words) a new website can actually rank for.
2. For each keyword estimate on a 1–5 scale: "volume" (search demand) and "difficulty" (competition). Estimates only, be honest and consistent.
3. Give "priority" 1 (write first: low difficulty, decent volume, strong buying intent), 2, or 3.
4. Group keywords into 3–6 topic clusters. Each cluster = one pillar article (broad guide) + 4–8 satellite articles (specific). Satellites link to the pillar; pillar links to the key pages.
5. Produce a publishing schedule over {$weeks} weeks: satellites of a cluster BEFORE its pillar; easiest/highest-priority first; spread clusters across weeks.
6. Every article title must be a compelling, click-worthy SEO title in {$language} containing its keyword naturally.
7. Write "summary", every "reason" and every cluster "name" in {$language} as well (plain, non-technical wording a business owner understands).

Respond ONLY with one JSON object, no markdown fences, exactly this schema:
{
  "summary": "2-3 sentences: what this plan targets and why it can rank",
  "keywords": [
    {"keyword": "...", "intent": "informational|commercial|transactional|navigational", "volume": 1-5, "difficulty": 1-5, "priority": 1|2|3, "tour": "exact key page title or empty", "reason": "short why"}
  ],
  "clusters": [
    {"name": "...", "pillar_title": "...", "pillar_keyword": "...", "tour": "exact key page title or empty",
     "satellites": [{"title": "...", "keyword": "..."}]}
  ],
  "schedule": [
    {"week": 1, "order": 1, "title": "...", "keyword": "...", "type": "pillar|satellite", "cluster": "cluster name", "tour": "exact key page title or empty", "links_to": "pillar title this article links to, or empty"}
  ]
}
PROMPT;
	}

	/**
	 * Đọc JSON từ phản hồi AI (bỏ code fence nếu có).
	 */
	protected static function parse_json( $raw ) {
		$raw = trim( (string) $raw );
		$raw = preg_replace( '/^```(?:json)?\s*/i', '', $raw );
		$raw = preg_replace( '/\s*```$/', '', $raw );
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			// Thử cắt từ dấu { đầu tiên tới } cuối cùng.
			$s = strpos( $raw, '{' );
			$e = strrpos( $raw, '}' );
			if ( false !== $s && false !== $e ) {
				$data = json_decode( substr( $raw, $s, $e - $s + 1 ), true );
			}
		}
		return is_array( $data ) ? $data : null;
	}

	/* ------------------------------------------------------------------ */
	/* Hành động: tạo chiến dịch, xoá, CSV                                 */
	/* ------------------------------------------------------------------ */

	/**
	 * Tạo chiến dịch từ kế hoạch: nạp toàn bộ tiêu đề theo đúng thứ tự lịch vào hàng đợi.
	 */
	public function create_campaign() {
		check_admin_referer( 'hpb_seo_plan_campaign' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		$plan_id = isset( $_POST['plan'] ) ? absint( $_POST['plan'] ) : 0;
		$plan    = get_post_meta( $plan_id, '_hpb_plan', true );
		$args    = get_post_meta( $plan_id, '_hpb_plan_args', true );
		if ( ! $plan || empty( $plan['schedule'] ) ) {
			wp_die( 'Kế hoạch không hợp lệ.' );
		}

		$frequency = isset( $_POST['frequency'] ) ? sanitize_key( $_POST['frequency'] ) : 'daily';
		$status    = isset( $_POST['post_status'] ) && 'publish' === $_POST['post_status'] ? 'publish' : 'draft';

		$schedule = $plan['schedule'];
		usort(
			$schedule,
			function ( $a, $b ) {
				$wa = isset( $a['week'] ) ? (int) $a['week'] : 0;
				$wb = isset( $b['week'] ) ? (int) $b['week'] : 0;
				if ( $wa === $wb ) {
					return ( isset( $a['order'] ) ? (int) $a['order'] : 0 ) - ( isset( $b['order'] ) ? (int) $b['order'] : 0 );
				}
				return $wa - $wb;
			}
		);

		// Từ khoá của chiến dịch = các từ khoá ưu tiên 1–2.
		$kws = array();
		foreach ( $plan['keywords'] as $k ) {
			if ( ! empty( $k['keyword'] ) && ( ! isset( $k['priority'] ) || (int) $k['priority'] <= 2 ) ) {
				$kws[] = $k['keyword'];
			}
		}
		$kws = array_slice( array_unique( $kws ), 0, 20 );

		$campaign_id = wp_insert_post(
			array(
				'post_type'    => 'aicw_campaign',
				'post_title'   => 'Kế hoạch SEO: ' . get_the_title( $plan_id ),
				'post_content' => implode( ', ', $kws ),
				'post_status'  => 'publish',
			)
		);
		if ( is_wp_error( $campaign_id ) ) {
			wp_die( $campaign_id->get_error_message() );
		}

		$language = isset( $args['language'] ) ? $args['language'] : 'Vietnamese';
		$meta     = array(
			'_aicw_campaign_type'        => 'articles',
			'_aicw_campaign_source'      => 'keywords',
			'_aicw_campaign_host'        => 'https://www.bing.com/',
			'_aicw_language'             => $language,
			'_aicw_tone'                 => 'friendly',
			'_aicw_campaign_target'      => count( $schedule ),
			'_aicw_campaign_frequency'   => $frequency,
			'_aicw_completed_post_status' => $status,
			'_aicw_post_type'            => 'post',
			'_aicw_generate_thumbnail'   => 1,
			'_aicw_seo_enabled'          => 1,
			'_aicw_post_author'          => get_current_user_id(),
			'_hpb_seo_plan_id'           => $plan_id,
		);
		foreach ( $meta as $k => $v ) {
			update_post_meta( $campaign_id, $k, $v );
		}

		// Nạp tiêu đề theo thứ tự lịch (post_date tăng dần để cron xử lý đúng thứ tự).
		$n = 0;
		foreach ( $schedule as $item ) {
			$title = isset( $item['title'] ) ? trim( $item['title'] ) : '';
			if ( '' === $title || aicw_get_post_by_title( $title ) ) {
				continue;
			}
			$post_id = wp_insert_post(
				array(
					'post_type'   => 'aicw_post',
					'post_title'  => wp_strip_all_tags( $title ),
					'post_status' => 'pending',
					'post_author' => get_current_user_id(),
					'post_date'   => gmdate( 'Y-m-d H:i:s', time() + $n ),
				)
			);
			if ( is_wp_error( $post_id ) || ! $post_id ) {
				continue;
			}
			update_post_meta( $post_id, '_aicw_campaign_id', $campaign_id );
			update_post_meta( $post_id, '_hpb_plan_keyword', isset( $item['keyword'] ) ? $item['keyword'] : '' );
			update_post_meta( $post_id, '_hpb_plan_tour', isset( $item['tour'] ) ? $item['tour'] : '' );
			++$n;
		}

		update_post_meta( $plan_id, '_hpb_campaign_id', $campaign_id );

		if ( class_exists( '\AIContentWriter\Cron' ) && method_exists( '\AIContentWriter\Cron', 'schedule_campaign' ) ) {
			\AIContentWriter\Cron::schedule_campaign( $campaign_id, $frequency );
		}

		ai_content_writer()->flash_notice( sprintf( 'Đã tạo chiến dịch với %d bài theo kế hoạch. Cron sẽ viết lần lượt theo lịch.', $n ), 'success' );
		wp_safe_redirect( admin_url( 'admin.php?page=aicw-campaigns&edit=' . $campaign_id ) );
		exit;
	}

	/**
	 * Xoá kế hoạch.
	 */
	public function delete_plan() {
		check_admin_referer( 'hpb_seo_plan_delete' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		$plan_id = isset( $_GET['plan'] ) ? absint( $_GET['plan'] ) : 0;
		if ( $plan_id && get_post_type( $plan_id ) === self::POST_TYPE ) {
			wp_delete_post( $plan_id, true );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}

	/**
	 * Xuất CSV lịch xuất bản (mở bằng Excel).
	 */
	public function export_csv() {
		check_admin_referer( 'hpb_seo_plan_csv' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không có quyền.' );
		}
		$plan_id = isset( $_GET['plan'] ) ? absint( $_GET['plan'] ) : 0;
		$plan    = get_post_meta( $plan_id, '_hpb_plan', true );
		if ( ! $plan ) {
			wp_die( 'Kế hoạch không hợp lệ.' );
		}
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="ke-hoach-seo-' . $plan_id . '.csv"' );
		echo "\xEF\xBB\xBF"; // BOM để Excel đọc tiếng Việt.
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'Tuần', 'Thứ tự', 'Tiêu đề bài', 'Từ khoá', 'Loại', 'Cụm', 'Trang đích', 'Link về bài' ) );
		foreach ( (array) $plan['schedule'] as $s ) {
			fputcsv( $out, array( $s['week'] ?? '', $s['order'] ?? '', $s['title'] ?? '', $s['keyword'] ?? '', 'pillar' === ( $s['type'] ?? '' ) ? 'Bài trụ' : 'Bài vệ tinh', $s['cluster'] ?? '', $s['tour'] ?? '', $s['links_to'] ?? '' ) );
		}
		fputcsv( $out, array() );
		fputcsv( $out, array( 'Từ khoá', 'Ý định', 'Nhu cầu (1-5)', 'Độ khó (1-5)', 'Ưu tiên', 'Trang đích', 'Đã có bài', 'Lý do' ) );
		foreach ( (array) $plan['keywords'] as $k ) {
			fputcsv( $out, array( $k['keyword'] ?? '', $k['intent'] ?? '', $k['volume'] ?? '', $k['difficulty'] ?? '', $k['priority'] ?? '', $k['tour'] ?? '', ! empty( $k['existing'] ) ? 'Có' : '', $k['reason'] ?? '' ) );
		}
		fclose( $out ); // phpcs:ignore
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Giao diện                                                           */
	/* ------------------------------------------------------------------ */

	/**
	 * Trang admin.
	 */
	public function render() {
		$plan_id = isset( $_GET['plan'] ) ? absint( $_GET['plan'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		echo '<div class="wrap aicw-seo-plan">';
		if ( $plan_id && get_post_type( $plan_id ) === self::POST_TYPE ) {
			$this->render_plan( $plan_id );
		} else {
			$this->render_index();
		}
		echo '</div>';
		$this->styles();
	}

	/**
	 * Trang chính: form phân tích + danh sách kế hoạch.
	 */
	protected function render_index() {
		$plans     = get_posts( array( 'post_type' => self::POST_TYPE, 'posts_per_page' => 50, 'orderby' => 'date', 'order' => 'DESC' ) );
		$languages = function_exists( 'aicw_get_languages' ) ? aicw_get_languages() : array( 'Vietnamese' => 'Tiếng Việt', 'English' => 'English' );
		?>
		<h1 class="wp-heading-inline">Kế hoạch SEO</h1>
		<p class="description">Nhập một chủ đề, AI sẽ phân tích bộ từ khoá, gom cụm chủ đề, xếp lịch xuất bản và gắn từng bài với sản phẩm, dịch vụ phù hợp. Sau đó bấm một nút để đẩy toàn bộ sang Chiến dịch tự viết.</p>

		<div class="hpb-card">
			<h2>Phân tích chủ đề mới</h2>
			<form id="hpb-seo-plan-form">
				<table class="form-table"><tbody>
					<tr><th><label for="hpb-topic">Chủ đề *</label></th>
						<td><input type="text" id="hpb-topic" name="topic" class="regular-text" placeholder="vd: chăm sóc da mụn, nội thất phòng ngủ, du lịch Đà Nẵng" required>
						<p class="description">Một nhóm sản phẩm, dịch vụ hoặc một vấn đề khách hay hỏi. Mỗi kế hoạch nên tập trung một chủ đề để bài link chéo được với nhau.</p></td></tr>
					<tr><th><label for="hpb-count">Số từ khoá</label></th>
						<td><select id="hpb-count" name="count"><option value="20">20</option><option value="30" selected>30</option><option value="40">40</option><option value="50">50</option></select></td></tr>
					<tr><th><label for="hpb-weeks">Lịch xuất bản</label></th>
						<td><select id="hpb-weeks" name="weeks"><option value="4">4 tuần</option><option value="6" selected>6 tuần</option><option value="8">8 tuần</option><option value="12">12 tuần</option></select></td></tr>
					<tr><th><label for="hpb-language">Ngôn ngữ</label></th>
						<td><select id="hpb-language" name="language"><?php foreach ( $languages as $k => $v ) : ?><option value="<?php echo esc_attr( $k ); ?>" <?php selected( $k, 'Vietnamese' ); ?>><?php echo esc_html( $v ); ?></option><?php endforeach; ?></select></td></tr>
					<tr><th><label for="hpb-notes">Ghi chú thêm</label></th>
						<td><textarea id="hpb-notes" name="notes" rows="2" class="large-text" placeholder="vd: ưu tiên khách gia đình, khu vực TP.HCM, tránh nói về giá"></textarea></td></tr>
				</tbody></table>
				<p><button type="submit" class="button button-primary button-hero" id="hpb-seo-plan-submit">Phân tích &amp; lập kế hoạch</button>
				<span id="hpb-seo-plan-status" class="hpb-status"></span></p>
			</form>
		</div>

		<h2>Kế hoạch đã tạo</h2>
		<table class="widefat striped">
			<thead><tr><th>Chủ đề</th><th>Từ khoá</th><th>Bài trong lịch</th><th>Chiến dịch</th><th>Ngày tạo</th><th></th></tr></thead>
			<tbody>
			<?php if ( ! $plans ) : ?>
				<tr><td colspan="6">Chưa có kế hoạch nào.</td></tr>
			<?php endif; ?>
			<?php foreach ( $plans as $p ) :
				$d   = get_post_meta( $p->ID, '_hpb_plan', true );
				$cid = get_post_meta( $p->ID, '_hpb_campaign_id', true );
				$del = wp_nonce_url( admin_url( 'admin-post.php?action=hpb_seo_plan_delete&plan=' . $p->ID ), 'hpb_seo_plan_delete' );
				?>
				<tr>
					<td><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE . '&plan=' . $p->ID ) ); ?>"><strong><?php echo esc_html( $p->post_title ); ?></strong></a></td>
					<td><?php echo (int) count( (array) ( $d['keywords'] ?? array() ) ); ?></td>
					<td><?php echo (int) count( (array) ( $d['schedule'] ?? array() ) ); ?></td>
					<td><?php echo $cid ? '<a href="' . esc_url( admin_url( 'admin.php?page=aicw-campaigns&edit=' . $cid ) ) . '">#' . (int) $cid . '</a>' : '—'; ?></td>
					<td><?php echo esc_html( get_the_date( 'd/m/Y H:i', $p ) ); ?></td>
					<td><a href="<?php echo esc_url( $del ); ?>" class="hpb-del" onclick="return confirm('Xoá kế hoạch này?')">Xoá</a></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<script>
		(function(){
			var f = document.getElementById('hpb-seo-plan-form'), st = document.getElementById('hpb-seo-plan-status'), btn = document.getElementById('hpb-seo-plan-submit');
			var nonce = <?php echo wp_json_encode( wp_create_nonce( 'hpb_seo_plan' ) ); ?>, latest = <?php echo (int) ( $plans ? $plans[0]->ID : 0 ); ?>, done = false, timer = null, started = 0;
			function fail(msg){ if (done) return; done = true; clearInterval(timer); btn.disabled = false; st.className = 'hpb-status error'; st.textContent = msg; }
			function go(url){ if (done) return; done = true; clearInterval(timer); st.textContent = 'Xong! Đang mở kế hoạch…'; window.location = url; }
			function poll(){
				var fd = new FormData(); fd.append('action','hpb_seo_plan_latest'); fd.append('nonce', nonce);
				fetch(ajaxurl, {method:'POST', credentials:'same-origin', body: fd}).then(function(r){return r.json();}).then(function(j){
					if (j && j.success && j.data.id > latest) { go(j.data.url); }
					else { var s = Math.round((Date.now()-started)/1000); st.textContent = 'AI đang phân tích… ' + s + 's (thường 30–90 giây, không đóng trang).'; if (s > 300) fail('Quá 5 phút chưa có kết quả. Kiểm tra Nhật ký / API rồi thử lại.'); }
				}).catch(function(){});
			}
			f.addEventListener('submit', function(e){
				e.preventDefault(); done = false; started = Date.now();
				btn.disabled = true; st.className = 'hpb-status running'; st.textContent = 'AI đang phân tích… (thường 30–90 giây, không đóng trang).';
				timer = setInterval(poll, 5000);
				var fd = new FormData(f); fd.append('action','hpb_seo_plan_generate'); fd.append('nonce', nonce);
				fetch(ajaxurl, {method:'POST', credentials:'same-origin', body: fd}).then(function(r){return r.text();}).then(function(t){
					var j = null; try { j = JSON.parse(t.substring(t.indexOf('{'))); } catch(e) {}
					if (j && j.success) { go(j.data.url); }
					else if (j && j.data && j.data.message) { fail(j.data.message); }
					/* không parse được → để vòng poll tự phát hiện kế hoạch mới */
				}).catch(function(){ /* kết nối bị cắt → poll tiếp */ });
			});
		})();
		</script>
		<?php
	}

	/**
	 * Trang chi tiết một kế hoạch.
	 */
	protected function render_plan( $plan_id ) {
		$plan = get_post_meta( $plan_id, '_hpb_plan', true );
		$args = get_post_meta( $plan_id, '_hpb_plan_args', true );
		$cid  = get_post_meta( $plan_id, '_hpb_campaign_id', true );
		$kw   = (array) ( $plan['keywords'] ?? array() );
		$cl   = (array) ( $plan['clusters'] ?? array() );
		$sc   = (array) ( $plan['schedule'] ?? array() );
		usort( $sc, function ( $a, $b ) { return ( (int) ( $a['week'] ?? 0 ) * 100 + (int) ( $a['order'] ?? 0 ) ) - ( (int) ( $b['week'] ?? 0 ) * 100 + (int) ( $b['order'] ?? 0 ) ); } );
		usort( $kw, function ( $a, $b ) { return ( (int) ( $a['priority'] ?? 3 ) ) - ( (int) ( $b['priority'] ?? 3 ) ); } );

		$intent_label = array( 'informational' => 'Thông tin', 'commercial' => 'So sánh / cân nhắc', 'transactional' => 'Mua / đặt dịch vụ', 'navigational' => 'Thương hiệu / khu vực' );
		$csv          = wp_nonce_url( admin_url( 'admin-post.php?action=hpb_seo_plan_csv&plan=' . $plan_id ), 'hpb_seo_plan_csv' );
		$p1           = count( array_filter( $kw, function ( $k ) { return (int) ( $k['priority'] ?? 3 ) === 1; } ) );
		$existing     = count( array_filter( $kw, function ( $k ) { return ! empty( $k['existing'] ); } ) );
		?>
		<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=' . self::PAGE ) ); ?>">&larr; Tất cả kế hoạch</a></p>
		<h1 class="wp-heading-inline">Kế hoạch SEO: <?php echo esc_html( get_the_title( $plan_id ) ); ?></h1>
		<p class="description"><?php echo esc_html( $plan['summary'] ?? '' ); ?></p>

		<div class="hpb-kpis">
			<div><b><?php echo (int) count( $kw ); ?></b><span>từ khoá</span></div>
			<div><b><?php echo (int) $p1; ?></b><span>ưu tiên viết trước</span></div>
			<div><b><?php echo (int) count( $cl ); ?></b><span>cụm chủ đề</span></div>
			<div><b><?php echo (int) count( $sc ); ?></b><span>bài trong <?php echo (int) ( $args['weeks'] ?? 6 ); ?> tuần</span></div>
			<div><b><?php echo (int) $existing; ?></b><span>từ khoá đã có bài</span></div>
		</div>

		<div class="hpb-card hpb-actions">
			<?php if ( $cid ) : ?>
				<p>Đã tạo chiến dịch <a href="<?php echo esc_url( admin_url( 'admin.php?page=aicw-campaigns&edit=' . $cid ) ); ?>"><strong>#<?php echo (int) $cid; ?></strong></a> từ kế hoạch này. Theo dõi tiến độ ở trang Chiến dịch / Nhật ký.</p>
			<?php else : ?>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="hpb-inline">
					<?php wp_nonce_field( 'hpb_seo_plan_campaign' ); ?>
					<input type="hidden" name="action" value="hpb_seo_plan_campaign">
					<input type="hidden" name="plan" value="<?php echo (int) $plan_id; ?>">
					<label>Tần suất viết <select name="frequency"><option value="hourly">Mỗi giờ</option><option value="twicedaily">2 lần/ngày</option><option value="daily" selected>Hằng ngày</option><option value="weekly">Hằng tuần</option></select></label>
					<label>Bài xong thì <select name="post_status"><option value="draft" selected>Lưu nháp để duyệt</option><option value="publish">Đăng ngay</option></select></label>
					<button class="button button-primary">Tạo chiến dịch từ kế hoạch (<?php echo (int) count( $sc ); ?> bài)</button>
				</form>
			<?php endif; ?>
			<a class="button" href="<?php echo esc_url( $csv ); ?>">Xuất Excel (CSV)</a>
		</div>

		<h2>1. Lịch xuất bản đề xuất</h2>
		<p class="description">Bài vệ tinh viết trước, bài trụ viết sau khi cụm đã có đủ bài để link về. Thứ tự này chính là thứ tự chiến dịch sẽ viết.</p>
		<table class="widefat striped hpb-table">
			<thead><tr><th>Tuần</th><th>#</th><th>Tiêu đề bài</th><th>Từ khoá</th><th>Loại</th><th>Cụm</th><th>Trang đích</th><th>Link về</th></tr></thead>
			<tbody>
			<?php foreach ( $sc as $s ) : ?>
				<tr>
					<td>T<?php echo (int) ( $s['week'] ?? 0 ); ?></td>
					<td><?php echo (int) ( $s['order'] ?? 0 ); ?></td>
					<td><strong><?php echo esc_html( $s['title'] ?? '' ); ?></strong></td>
					<td><?php echo esc_html( $s['keyword'] ?? '' ); ?></td>
					<td><?php echo 'pillar' === ( $s['type'] ?? '' ) ? '<span class="hpb-tag pillar">Bài trụ</span>' : '<span class="hpb-tag">Vệ tinh</span>'; ?></td>
					<td><?php echo esc_html( $s['cluster'] ?? '' ); ?></td>
					<td><?php echo esc_html( $s['tour'] ?? '' ); ?></td>
					<td class="hpb-muted"><?php echo esc_html( $s['links_to'] ?? '' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>

		<h2>2. Cụm chủ đề</h2>
		<div class="hpb-clusters">
			<?php foreach ( $cl as $c ) : ?>
				<div class="hpb-cluster">
					<div class="hpb-cluster__name"><?php echo esc_html( $c['name'] ?? '' ); ?></div>
					<div class="hpb-cluster__pillar"><span class="hpb-tag pillar">Bài trụ</span> <strong><?php echo esc_html( $c['pillar_title'] ?? '' ); ?></strong><br><small><?php echo esc_html( $c['pillar_keyword'] ?? '' ); ?><?php echo ! empty( $c['tour'] ) ? ' · → ' . esc_html( $c['tour'] ) : ''; ?></small></div>
					<ul>
						<?php foreach ( (array) ( $c['satellites'] ?? array() ) as $s ) : ?>
							<li><?php echo esc_html( $s['title'] ?? '' ); ?> <small class="hpb-muted">(<?php echo esc_html( $s['keyword'] ?? '' ); ?>)</small></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>

		<h2>3. Bộ từ khoá</h2>
		<p class="description">Nhu cầu và độ khó là <b>ước lượng của AI</b> (1 thấp – 5 cao), dùng để xếp ưu tiên; không phải số đo từ công cụ trả phí.</p>
		<table class="widefat striped hpb-table">
			<thead><tr><th>Ưu tiên</th><th>Từ khoá</th><th>Ý định</th><th>Nhu cầu</th><th>Độ khó</th><th>Trang liên quan</th><th>Trạng thái</th><th>Lý do</th></tr></thead>
			<tbody>
			<?php foreach ( $kw as $k ) : $pr = (int) ( $k['priority'] ?? 3 ); ?>
				<tr>
					<td><span class="hpb-pri p<?php echo $pr; ?>"><?php echo $pr; ?></span></td>
					<td><strong><?php echo esc_html( $k['keyword'] ?? '' ); ?></strong></td>
					<td><?php echo esc_html( $intent_label[ $k['intent'] ?? '' ] ?? ( $k['intent'] ?? '' ) ); ?></td>
					<td><?php echo self::dots( (int) ( $k['volume'] ?? 0 ) ); ?></td>
					<td><?php echo self::dots( (int) ( $k['difficulty'] ?? 0 ), true ); ?></td>
					<td><?php echo esc_html( $k['tour'] ?? '' ); ?></td>
					<td><?php echo ! empty( $k['existing'] ) ? '<span class="hpb-tag warn">Đã có bài — cập nhật</span>' : '<span class="hpb-tag ok">Chưa có</span>'; ?></td>
					<td class="hpb-muted"><?php echo esc_html( $k['reason'] ?? '' ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Thang 1–5 dạng chấm.
	 */
	protected static function dots( $n, $inverse = false ) {
		$n   = max( 0, min( 5, $n ) );
		$out = '<span class="hpb-dots ' . ( $inverse ? 'inv' : '' ) . '" title="' . $n . '/5">';
		for ( $i = 1; $i <= 5; $i++ ) {
			$out .= '<i class="' . ( $i <= $n ? 'on' : '' ) . '"></i>';
		}
		return $out . '</span>';
	}

	/**
	 * CSS nhỏ gọn cho trang.
	 */
	protected function styles() {
		?>
		<style>
			.aicw-seo-plan .hpb-card{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:16px 20px;margin:14px 0 22px}
			.aicw-seo-plan .hpb-card h2{margin-top:0}
			.aicw-seo-plan .hpb-status{margin-left:12px;font-weight:600}
			.aicw-seo-plan .hpb-status.running{color:#2271b1}
			.aicw-seo-plan .hpb-status.error{color:#d63638}
			.aicw-seo-plan .hpb-kpis{display:flex;gap:12px;margin:14px 0}
			.aicw-seo-plan .hpb-kpis div{flex:1;background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:12px;text-align:center}
			.aicw-seo-plan .hpb-kpis b{display:block;font-size:26px;color:#2271b1;line-height:1.1}
			.aicw-seo-plan .hpb-kpis span{font-size:12px;color:#646970}
			.aicw-seo-plan .hpb-actions{display:flex;gap:14px;align-items:center;flex-wrap:wrap}
			.aicw-seo-plan .hpb-inline label{margin-right:10px}
			.aicw-seo-plan .hpb-table td{vertical-align:middle}
			.aicw-seo-plan .hpb-tag{display:inline-block;font-size:11px;font-weight:600;padding:2px 8px;border-radius:999px;background:#f0f0f1;color:#3c434a}
			.aicw-seo-plan .hpb-tag.pillar{background:#2271b1;color:#fff}
			.aicw-seo-plan .hpb-tag.ok{background:#edfaef;color:#1a7f37}
			.aicw-seo-plan .hpb-tag.warn{background:#fff8e5;color:#8a5a00}
			.aicw-seo-plan .hpb-pri{display:inline-block;width:24px;height:24px;line-height:24px;text-align:center;border-radius:50%;font-weight:700;color:#fff;background:#8c8f94}
			.aicw-seo-plan .hpb-pri.p1{background:#1a7f37}.aicw-seo-plan .hpb-pri.p2{background:#dba617}
			.aicw-seo-plan .hpb-dots{white-space:nowrap;display:inline-block}
			.aicw-seo-plan .hpb-dots i{display:inline-block;width:9px;height:9px;border-radius:50%;background:#e0e0e0;margin-right:2px}
			.aicw-seo-plan .hpb-dots i.on{background:#2271b1}.aicw-seo-plan .hpb-dots.inv i.on{background:#d63638}
			.aicw-seo-plan .hpb-muted{color:#646970;font-size:12px}
			.aicw-seo-plan .hpb-clusters{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:14px;margin-bottom:20px}
			.aicw-seo-plan .hpb-cluster{background:#fff;border:1px solid #dcdcde;border-radius:8px;padding:14px 16px}
			.aicw-seo-plan .hpb-cluster__name{font-size:11px;letter-spacing:1px;text-transform:uppercase;color:#646970;margin-bottom:6px}
			.aicw-seo-plan .hpb-cluster__pillar{margin-bottom:8px;padding-bottom:8px;border-bottom:1px dashed #dcdcde}
			.aicw-seo-plan .hpb-cluster ul{margin:0 0 0 18px;list-style:disc}
			.aicw-seo-plan .hpb-del{color:#d63638}
		</style>
		<?php
	}
}
