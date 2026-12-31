<?php

namespace AIContentWriter\HPB;

defined( 'ABSPATH' ) || exit;

/**
 * Liên kết nội bộ tự động (HPB Media).
 *
 * - Đưa danh sách trang đích (mặc định: sản phẩm WooCommerce) và bài viết có sẵn vào prompt để AI chèn link tự nhiên.
 * - Sau khi AI trả về: loại bỏ link ngoài domain, đảm bảo luôn có khối "Gợi ý cho bạn" nếu AI quên chèn.
 *
 * @package AIContentWriter\HPB
 */
class InternalLinks {

	/** Số trang đích đưa vào prompt. */
	const MAX_TOURS = 12;

	/** Số bài viết đưa vào prompt. */
	const MAX_POSTS = 8;

	/** Số trang đích tối thiểu phải có link trong bài; thiếu thì tự thêm khối gợi ý. */
	const MIN_TOUR_LINKS = 2;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'aicw_content_prompt', array( $this, 'append_link_context' ), 10, 3 );
		add_filter( 'aicw_parsed_generated_post', array( $this, 'sanitize_links' ), 10, 2 );
	}

	/**
	 * Post type dùng làm trang đích: sản phẩm WooCommerce, web không bán hàng thì là các trang dịch vụ. Đổi được bằng filter.
	 *
	 * @return string
	 */
	public static function tour_post_type() {
		$type = apply_filters( 'hpb_cw_tour_post_type', 'product' );
		return post_type_exists( $type ) ? $type : 'page';
	}

	/** Trang không nên dẫn khách tới: trang mẫu của WordPress, giỏ hàng, chính sách, trang chủ. */
	private static function trang_phu() {
		$ids = array( (int) get_option( 'page_on_front' ), (int) get_option( 'page_for_posts' ), (int) get_option( 'wp_page_for_privacy_policy' ) );
		foreach ( array( 'cart', 'checkout', 'myaccount', 'shop', 'terms' ) as $t ) {
			$ids[] = (int) get_option( 'woocommerce_' . $t . '_page_id' );
		}
		foreach ( array( 'sample-page', 'trang-mau', 'hello-world', 'chao-moi-nguoi', 'chao-tat-ca-moi-nguoi' ) as $s ) {
			$p     = get_page_by_path( $s, OBJECT, array( 'page', 'post' ) );
			$ids[] = $p ? $p->ID : 0;
		}
		return array_values( array_filter( $ids ) );
	}

	/**
	 * Lấy danh sách trang đích liên quan tới chủ đề (ưu tiên khớp từ khoá trong tiêu đề, thiếu thì bù bằng trang mới nhất).
	 *
	 * @param string $topic Tiêu đề bài + từ khoá.
	 * @return array[] [ [title, url], ... ]
	 */
	public static function get_tours( $topic = '' ) {
		$type  = self::tour_post_type();
		$items = array();
		$seen  = array_fill_keys( self::trang_phu(), true );

		// Tách chủ đề thành các từ có nghĩa (>= 3 ký tự) để tìm trang liên quan.
		$words = array_filter(
			preg_split( '/[\s,\-–—\/|:]+/u', wp_strip_all_tags( $topic ) ),
			function ( $w ) {
				return mb_strlen( $w ) >= 3 && ! is_numeric( $w );
			}
		);

		foreach ( array_slice( array_unique( $words ), 0, 8 ) as $word ) {
			$found = get_posts(
				array(
					'post_type'      => $type,
					'post_status'    => 'publish',
					'posts_per_page' => 4,
					's'              => $word,
					'fields'         => 'ids',
				)
			);
			foreach ( $found as $id ) {
				if ( ! isset( $seen[ $id ] ) ) {
					$seen[ $id ] = true;
					$items[]     = array( get_the_title( $id ), get_permalink( $id ) );
				}
				if ( count( $items ) >= self::MAX_TOURS ) {
					break 2;
				}
			}
		}

		if ( count( $items ) < self::MAX_TOURS ) {
			$recent = get_posts(
				array(
					'post_type'      => $type,
					'post_status'    => 'publish',
					'posts_per_page' => self::MAX_TOURS,
					'orderby'        => 'date',
					'order'          => 'DESC',
					'fields'         => 'ids',
				)
			);
			foreach ( $recent as $id ) {
				if ( ! isset( $seen[ $id ] ) ) {
					$seen[ $id ] = true;
					$items[]     = array( get_the_title( $id ), get_permalink( $id ) );
				}
				if ( count( $items ) >= self::MAX_TOURS ) {
					break;
				}
			}
		}

		return apply_filters( 'hpb_cw_link_tours', $items, $topic );
	}

	/**
	 * Lấy bài viết đã đăng để AI liên kết chéo.
	 *
	 * @param int $exclude_id Bài đang tạo (bỏ qua).
	 * @return array[] [ [title, url], ... ]
	 */
	public static function get_posts_for_linking( $exclude_id = 0 ) {
		$ids = get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => self::MAX_POSTS,
				'orderby'        => 'date',
				'order'          => 'DESC',
				'exclude'        => array_merge( self::trang_phu(), $exclude_id ? array( $exclude_id ) : array() ),
				'fields'         => 'ids',
			)
		);

		$items = array();
		foreach ( $ids as $id ) {
			$items[] = array( get_the_title( $id ), get_permalink( $id ) );
		}

		return apply_filters( 'hpb_cw_link_posts', $items );
	}

	/**
	 * Nối phần hướng dẫn liên kết nội bộ + phong cách viết vào prompt.
	 *
	 * @param string $prompt      Prompt gốc.
	 * @param int    $campaign_id ID chiến dịch (0 nếu tạo nhanh).
	 * @param array  $context     title, keywords, language, tone.
	 * @return string
	 */
	public function append_link_context( $prompt, $campaign_id, $context ) {
		$title    = isset( $context['title'] ) ? $context['title'] : '';
		$keywords = isset( $context['keywords'] ) ? $context['keywords'] : '';
		$language = ! empty( $context['language'] ) ? $context['language'] : 'Vietnamese';

		$tours = self::get_tours( $title . ' ' . $keywords );
		$posts = self::get_posts_for_linking();

		$block = "\n\n=== INTERNAL LINKING (mandatory) ===\n";
		$block .= "This article is published on " . home_url( '/' ) . ". Link ONLY to the URLs listed below; never invent or use any other URL.\n";

		if ( $tours ) {
			$block .= "\nKey pages (products, services or main articles) on this website (title — URL):\n";
			foreach ( $tours as $t ) {
				$block .= '- ' . $t[0] . ' — ' . $t[1] . "\n";
			}
			$block .= "Requirements: insert at least " . self::MIN_TOUR_LINKS . " and at most 4 of these links inside the body, as natural markdown links on descriptive anchor text (e.g. the page title or a phrase describing it), placed where the page is genuinely relevant to the paragraph. Do not dump them all in one list. End the article with a short section (H2) recommending 2–3 of the most relevant pages with links and a friendly call to action to contact or buy.\n";
		}

		if ( $posts ) {
			$block .= "\nOther articles on this website (title — URL):\n";
			foreach ( $posts as $p ) {
				$block .= '- ' . $p[0] . ' — ' . $p[1] . "\n";
			}
			$block .= "Requirements: where relevant, link to 1–2 of these articles inside the body using natural anchor text.\n";
		}

		$block .= "\n=== WRITING STYLE ===\n";
		$block .= "Today is " . wp_date( 'd/m/Y' ) . " — use the current year when mentioning dates or prices, never an older year. Write in {$language} as an experienced expert in this website's industry talking to a real customer: concrete examples, clear steps, practical tips and common mistakes. Do not invent prices, statistics, customer stories or certifications. Prefer specific details over generic praise. Use short paragraphs, H2/H3 headings that contain the main keyword naturally, and bullet lists for tips. Never mention that the content is AI-generated.";

		return $prompt . $block;
	}

	/**
	 * Sau khi AI trả về: bỏ link ngoài domain, đảm bảo có đủ link trang đích.
	 *
	 * @param array $parsed title, content (HTML), excerpt, categories, tags, seo.
	 * @param array $data   JSON thô.
	 * @return array
	 */
	public function sanitize_links( $parsed, $data ) {
		if ( empty( $parsed['content'] ) ) {
			return $parsed;
		}

		$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
		$content   = $parsed['content'];

		// Bộ chuyển markdown của plugin gốc bỏ sót cú pháp link [text](url) → chuyển thành thẻ <a>.
		$content = preg_replace( '/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/', '<a href="$2">$1</a>', $content );
		// ...và cú pháp in nghiêng *text* (in đậm **text** đã được xử lý).
		$content = preg_replace( '/(?<![*\w])\*(?!\s)([^*\n]+?)(?<!\s)\*(?![*\w])/u', '<em>$1</em>', $content );

		// Gỡ thẻ <a> trỏ ra ngoài domain (giữ lại chữ), tránh AI bịa link.
		$content = preg_replace_callback(
			'#<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#is',
			function ( $m ) use ( $home_host ) {
				$host = wp_parse_url( $m[1], PHP_URL_HOST );
				if ( $host && strcasecmp( $host, $home_host ) !== 0 && strcasecmp( $host, 'www.' . $home_host ) !== 0 ) {
					return $m[2];
				}
				return $m[0];
			},
			$content
		);

		// Đếm link trang đích đã có; thiếu thì thêm khối "Gợi ý cho bạn".
		$tours = self::get_tours( ( isset( $parsed['title'] ) ? $parsed['title'] : '' ) . ' ' . ( isset( $parsed['seo']['focus_keyword'] ) ? $parsed['seo']['focus_keyword'] : '' ) );
		if ( $tours ) {
			$linked = 0;
			foreach ( $tours as $t ) {
				if ( false !== strpos( $content, $t[1] ) ) {
					++$linked;
				}
			}

			if ( $linked < self::MIN_TOUR_LINKS ) {
				$heading = apply_filters( 'hpb_cw_suggested_tours_heading', 'Gợi ý cho bạn' );
				$cta     = apply_filters( 'hpb_cw_suggested_tours_cta', 'Liên hệ ngay để được tư vấn phù hợp nhất.' );
				$list    = '';
				foreach ( array_slice( $tours, 0, 3 ) as $t ) {
					$list .= '<li><a href="' . esc_url( $t[1] ) . '">' . esc_html( $t[0] ) . '</a></li>';
				}
				$content .= "\n<h2>" . esc_html( $heading ) . '</h2><ul>' . $list . '</ul><p>' . esc_html( $cta ) . '</p>';
			}
		}

		$parsed['content'] = $content;

		return $parsed;
	}
}
