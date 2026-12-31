<?php

namespace AIContentWriter\HPB;

defined( 'ABSPATH' ) || exit;

/**
 * Ảnh minh hoạ tự động từ thư viện ảnh của chính website (HPB Media).
 *
 * Lấy ảnh đại diện + gallery của các sản phẩm được liên kết trong bài, chèn vào sau mỗi mục H2
 * và đặt ảnh đại diện cho bài. Không cần API kho ảnh ngoài, ảnh là ảnh thật của site.
 *
 * @package AIContentWriter\HPB
 */
class Images {

	/** Số ảnh tối đa chèn vào thân bài. */
	const MAX_IMAGES = 5;

	/** ID ảnh đại diện chọn cho bài đang tạo (truyền từ filter sang action). */
	private static $pending_thumbnail = 0;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// Chạy sau InternalLinks (priority 10) để đã có link sản phẩm trong bài.
		add_filter( 'aicw_parsed_generated_post', array( $this, 'insert_images' ), 20, 2 );
		add_action( 'aicw_generated_post_parsed', array( $this, 'set_featured_image' ), 10, 2 );
		add_action( 'aicw_instant_post_created', array( $this, 'set_featured_image' ), 10, 2 );
		// Lưới an toàn: bài nào (do plugin tạo) đăng/lưu mà chưa có ảnh đại diện → tự chọn từ thư viện theo tiêu đề.
		add_action( 'wp_after_insert_post', array( $this, 'ensure_featured_image' ), 20, 2 );
	}

	/**
	 * Chọn ảnh đại diện từ thư viện theo tiêu đề bài (thử cụm từ đầy đủ → cặp từ → từng từ dài).
	 *
	 * @param int $post_id ID bài.
	 * @return int ID ảnh đã đặt, 0 nếu không tìm được.
	 */
	public static function set_from_library( $post_id ) {
		if ( has_post_thumbnail( $post_id ) ) {
			return get_post_thumbnail_id( $post_id );
		}
		$seo     = get_post_meta( $post_id, '_aicw_seo', true );
		$queries = array();
		if ( ! empty( $seo['focus_keyword'] ) ) {
			$queries[] = $seo['focus_keyword'];
		}
		$rm = get_post_meta( $post_id, 'rank_math_focus_keyword', true );
		if ( $rm ) {
			$queries[] = $rm;
		}
		$queries[] = get_the_title( $post_id );

		foreach ( $queries as $q ) {
			$pool = self::find_library_images( $q, 3 );
			if ( ! $pool ) {
				// Thử từng từ dài (>= 4 ký tự) trong tiêu đề, từ dài nhất trước.
				$words = self::keyword_variants( $q );
				$words = $words ? preg_split( '/\s+/', $words[0] ) : array();
				usort( $words, function ( $a, $b ) {
					return strlen( $b ) - strlen( $a );
				} );
				foreach ( $words as $w ) {
					if ( strlen( $w ) < 5 ) {
						continue;
					}
					$pool = self::find_library_images( $w, 3 );
					if ( $pool ) {
						break;
					}
				}
			}
			if ( $pool ) {
				set_post_thumbnail( $post_id, $pool[0][0] );
				return $pool[0][0];
			}
		}

		// Không có ảnh khớp (vd điểm đến nước ngoài site chưa có ảnh) → dùng ảnh mặc định, đổi bằng option hpb_cw_default_thumbnail.
		$default = absint( apply_filters( 'hpb_cw_default_thumbnail', get_option( 'hpb_cw_default_thumbnail', 0 ) ) );
		if ( $default && wp_attachment_is_image( $default ) ) {
			set_post_thumbnail( $post_id, $default );
			return $default;
		}
		return 0;
	}

	/**
	 * Bài do plugin tạo (có _aicw_campaign_id hoặc _aicw_seo) mà chưa có ảnh đại diện → đặt từ thư viện.
	 *
	 * @param int      $post_id ID bài.
	 * @param \WP_Post $post    Bài.
	 */
	public function ensure_featured_image( $post_id, $post ) {
		if ( ! $post || 'post' !== $post->post_type || wp_is_post_revision( $post_id ) || has_post_thumbnail( $post_id ) ) {
			return;
		}
		if ( ! in_array( $post->post_status, array( 'publish', 'draft', 'pending', 'future' ), true ) ) {
			return;
		}
		if ( ! get_post_meta( $post_id, '_aicw_campaign_id', true ) && ! get_post_meta( $post_id, '_aicw_seo', true ) ) {
			return;
		}
		self::set_from_library( $post_id );
	}

	/**
	 * Từ khoá → các biến thể không dấu để dò tên file/tiêu đề ảnh ("Hạ Long" → "ha long", "ha-long", "halong").
	 *
	 * @param string $keyword Từ khoá chính.
	 * @return string[]
	 */
	public static function keyword_variants( $keyword ) {
		// Từ chung chung trong tiêu đề bài du lịch — không dùng để dò ảnh (chỉ giữ tên địa danh/đối tượng).
		$stop  = array(
			'du', 'lich', 'kinh', 'nghiem', 'cam', 'nang', 'tu', 'tuc', 'tour', 'review', 'top', 'nhat', 'moi', 'chi', 'tiet', 'a-z', 'az',
			'gia', 're', 'di', 'den', 'o', 'tai', 'va', 'cho', 'cac', 'nhung', 'the', 'to', 'in', 'of', 'and', 'travel', 'trip', 'guide', 'tips',
			'ngay', 'dem', 'tap', 'trinh', 'huong', 'dan', 'thu', 'nhap', 'canh', 'goi', 'y', 'bi', 'quyet', 'chuan', 'hanh', 'ly', 'khach',
			'san', 'view', 'dep', 'tot', 'quan', 'ca', 'phe', 'cafe', 'kham', 'pha', 'tren', 'sao', 'trai', 'dang', 'cap', 'ty', 'le', 'dau',
			'tham', 'co', 'thuong', 'thuc', 'am', 'an', 'uong', 'hai', 'khu', 'vui', 'choi', 'thoi', 'diem', 'ly', 'tuong', 'chu', 'dao',
			'gia', 'dinh', 'tre', 'nho', 'nhung', 'dieu', 'can', 'biet', 'ban', 'nen', 'thang', 'nam', 'tuan', 'ngan', 'sach', 'tiet', 'kiem',
			'quoc', 'te', 'visa', 'xin', 'lam', 'hoan', 'hao', 'tron', 'ven', 'tron', 'goi', 'combo', 've', 'may', 'bay', 'xe', 'cao',
			'toc', 'check', 'checkin', 'lang', 'chai', 'san', 'may', 'thung', 'lung', 'bien', 'dao', 'nui', 'song', 'ho', 'thac', 'suoi',
		);
		$plain = strtolower( remove_accents( wp_strip_all_tags( $keyword ) ) );
		$words = array_values( array_filter( preg_split( '/[^a-z0-9]+/', $plain ), function ( $w ) use ( $stop ) {
			return '' !== $w && ! in_array( $w, $stop, true );
		} ) );
		if ( ! $words ) {
			return array();
		}
		$joined   = implode( ' ', $words );
		$variants = array( $joined, str_replace( ' ', '-', $joined ), str_replace( ' ', '', $joined ), str_replace( ' ', '_', $joined ) );
		// Thêm từng cặp từ liền nhau (vd "vinh ha long" → "ha long").
		for ( $i = 0; $i < count( $words ) - 1; $i++ ) {
			$pair       = $words[ $i ] . ' ' . $words[ $i + 1 ];
			$variants[] = $pair;
			$variants[] = str_replace( ' ', '-', $pair );
			$variants[] = str_replace( ' ', '', $pair );
		}
		return array_values( array_unique( apply_filters( 'hpb_cw_keyword_variants', $variants, $keyword ) ) );
	}

	/**
	 * Tìm ảnh trong thư viện có tên file / tiêu đề / alt khớp từ khoá.
	 *
	 * @param string $keyword Từ khoá chính.
	 * @param int    $limit   Số ảnh tối đa.
	 * @return array[] [ [attachment_id, caption], ... ]
	 */
	public static function find_library_images( $keyword, $limit = 8 ) {
		global $wpdb;
		$variants = self::keyword_variants( $keyword );
		if ( ! $variants ) {
			return array();
		}
		$where = array();
		$args  = array();
		foreach ( $variants as $v ) {
			$like    = '%' . $wpdb->esc_like( $v ) . '%';
			$where[] = '( LOWER(f.meta_value) LIKE %s OR LOWER(p.post_title) LIKE %s OR LOWER(a.meta_value) LIKE %s )';
			array_push( $args, $like, $like, $like );
		}
		$args[] = $limit * 3;
		$sql    = "SELECT p.ID FROM {$wpdb->posts} p
			JOIN {$wpdb->postmeta} f ON f.post_id = p.ID AND f.meta_key = '_wp_attached_file'
			LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_wp_attachment_image_alt'
			WHERE p.post_type = 'attachment' AND p.post_mime_type LIKE 'image/%'
			AND NOT EXISTS ( SELECT 1 FROM {$wpdb->postmeta} g WHERE g.post_id = p.ID AND g.meta_key = '_hpb_tl_anh_goc' )
			AND ( " . implode( ' OR ', $where ) . ' ) ORDER BY p.post_date DESC LIMIT %d';
		$ids    = $wpdb->get_col( $wpdb->prepare( $sql, $args ) ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		if ( ! $ids ) {
			return array();
		}
		// Bỏ ảnh quá nhỏ (icon, logo) rồi xáo để mỗi bài dùng ảnh khác nhau.
		$ids = array_filter( $ids, function ( $id ) {
			$meta = wp_get_attachment_metadata( $id );
			return ! empty( $meta['width'] ) && $meta['width'] >= 600;
		} );
		shuffle( $ids );
		$pool = array();
		foreach ( array_slice( $ids, 0, $limit ) as $id ) {
			$pool[] = array( (int) $id, $keyword );
		}
		return $pool;
	}

	/**
	 * Gom ảnh (thumbnail + gallery WooCommerce) của các tour có link trong bài.
	 *
	 * @param string $content HTML bài viết.
	 * @return array[] [ [attachment_id, tour_title], ... ]
	 */
	public static function collect_tour_images( $content ) {
		preg_match_all( '#<a\b[^>]*href=["\']([^"\']+)["\']#i', $content, $m );
		$thumbs    = array(); // Ảnh đại diện mỗi tour — ưu tiên, để bài có ảnh của nhiều tour khác nhau.
		$galleries = array(); // Ảnh gallery — dùng bù khi thiếu.
		$seen      = array();

		foreach ( array_unique( $m[1] ) as $url ) {
			$tour_id = url_to_postid( $url );
			if ( ! $tour_id || get_post_type( $tour_id ) !== InternalLinks::tour_post_type() ) {
				continue;
			}
			$tour_title = get_the_title( $tour_id );

			$thumb = has_post_thumbnail( $tour_id ) ? get_post_thumbnail_id( $tour_id ) : 0;
			if ( $thumb && ! isset( $seen[ $thumb ] ) && wp_attachment_is_image( $thumb ) ) {
				$seen[ $thumb ] = true;
				$thumbs[]       = array( $thumb, $tour_title );
			}

			$gallery = get_post_meta( $tour_id, '_product_image_gallery', true );
			foreach ( $gallery ? array_map( 'absint', explode( ',', $gallery ) ) : array() as $att ) {
				if ( $att && ! isset( $seen[ $att ] ) && wp_attachment_is_image( $att ) ) {
					$seen[ $att ] = true;
					$galleries[]  = array( $att, $tour_title );
				}
			}
		}

		$pool = array_merge( $thumbs, $galleries );

		return apply_filters( 'hpb_cw_image_pool', $pool, $content );
	}

	/**
	 * Chèn ảnh sau mỗi H2 (bỏ mục đầu tiên) và ghi nhớ ảnh đại diện.
	 *
	 * @param array $parsed Dữ liệu bài.
	 * @param array $data   JSON thô.
	 * @return array
	 */
	public function insert_images( $parsed, $data ) {
		self::$pending_thumbnail = 0;

		if ( empty( $parsed['content'] ) ) {
			return $parsed;
		}

		$title   = isset( $parsed['title'] ) ? $parsed['title'] : '';
		$keyword = isset( $parsed['seo']['focus_keyword'] ) ? $parsed['seo']['focus_keyword'] : $title;

		// Ưu tiên ảnh trong thư viện khớp từ khoá (đúng địa danh), thiếu thì bù bằng ảnh của tour được liên kết.
		$pool = self::find_library_images( $keyword, self::MAX_IMAGES + 1 );
		if ( count( $pool ) < self::MAX_IMAGES + 1 ) {
			$have = array_column( $pool, 0 );
			foreach ( self::collect_tour_images( $parsed['content'] ) as $img ) {
				if ( ! in_array( $img[0], $have, true ) ) {
					$pool[] = $img;
				}
			}
		}
		if ( ! $pool ) {
			return $parsed;
		}

		// Ảnh đại diện = ảnh đầu tiên (thumbnail của tour liên quan nhất).
		self::$pending_thumbnail = $pool[0][0];

		$parts    = preg_split( '#(?=<h2\b)#i', $parsed['content'] );
		$inserted = 0;
		$idx      = 1; // Ảnh 0 để làm ảnh đại diện.

		foreach ( $parts as $i => $part ) {
			if ( 0 === $i || $inserted >= self::MAX_IMAGES || ! isset( $pool[ $idx ] ) ) {
				continue;
			}
			// Chèn ngay sau thẻ </h2>.
			if ( preg_match( '#</h2>#i', $part, $hm, PREG_OFFSET_CAPTURE ) ) {
				$pos = $hm[0][1] + strlen( $hm[0][0] );
				list( $att, $tour_title ) = $pool[ $idx ];
				$own_alt = get_post_meta( $att, '_wp_attachment_image_alt', true );
				$caption = $own_alt ? $own_alt : ( function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $tour_title, 0, 1 ) ) . mb_substr( $tour_title, 1 ) : ucfirst( $tour_title ) );
				$alt     = $own_alt ? $own_alt : trim( $keyword . ' - ' . $tour_title );
				$img    = wp_get_attachment_image( $att, 'large', false, array( 'alt' => $alt, 'loading' => 'lazy' ) );
				$figure = "\n" . '<figure class="wp-block-image size-large">' . $img . '<figcaption>' . esc_html( $tour_title ) . '</figcaption></figure>' . "\n";
				$parts[ $i ] = substr( $part, 0, $pos ) . $figure . substr( $part, $pos );
				++$inserted;
				++$idx;
			}
		}

		$parsed['content'] = implode( '', $parts );

		return $parsed;
	}

	/**
	 * Đặt ảnh đại diện cho bài vừa tạo (nếu chưa có).
	 *
	 * @param int   $post_id ID bài.
	 * @param array $parsed  Dữ liệu bài.
	 */
	public function set_featured_image( $post_id, $parsed ) {
		if ( self::$pending_thumbnail && ! has_post_thumbnail( $post_id ) ) {
			set_post_thumbnail( $post_id, self::$pending_thumbnail );
		}
		self::$pending_thumbnail = 0;
	}
}
