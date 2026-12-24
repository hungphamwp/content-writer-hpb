# Content Writer HPB

Plugin WordPress viết bài tự động bằng AI (ChatGPT hoặc Google Gemini), giao diện tiếng Việt. Nhập chủ đề, plugin lập kế hoạch từ khoá, viết bài theo lịch, chèn liên kết nội bộ, chọn ảnh rồi lưu nháp hoặc đăng.

![Màn hình Kế hoạch SEO](hinh/ke-hoach-seo.png)

## Tính năng

- **Kế hoạch SEO**: từ 1 chủ đề, AI đề xuất từ khoá, gom cụm bài trụ và bài vệ tinh, xếp lịch 4 đến 12 tuần. Xuất được CSV mở bằng Excel.
- **Chiến dịch**: viết lần lượt theo lịch, từ từ khoá hoặc nguồn RSS. Chọn lưu nháp để duyệt hoặc đăng ngay.
- **Tạo nội dung**: viết nhanh 1 bài, dùng được trong cả trình soạn thảo khối và trình soạn thảo cổ điển.
- **Liên kết nội bộ**: tự dẫn về sản phẩm và bài viết có sẵn, gỡ link ra ngoài do AI tự thêm.
- **Ảnh**: ưu tiên ảnh trong thư viện của web, thiếu thì lấy từ Pexels, Unsplash hoặc Pixabay.
- **SEO**: ghi tiêu đề, mô tả, từ khoá chính vào Rank Math, Yoast SEO, All in One SEO hoặc SEOPress.

![Màn hình Tổng quan](hinh/tong-quan.png)

## Cài đặt

Cần WordPress 5.3 và PHP 7.4 trở lên.

1. Tải `content-writer-hpb.zip` ở trang [Releases](https://github.com/hungphamwp/content-writer-hpb/releases/latest).
2. Trong WordPress vào **Plugin → Cài mới → Tải plugin lên**, chọn file zip rồi kích hoạt.
3. Vào **Content Writer HPB → Cài đặt → Cài đặt API**, dán khoá API của bạn. Lấy khoá Gemini tại [Google AI Studio](https://aistudio.google.com/apikey) hoặc khoá OpenAI tại [OpenAI Platform](https://platform.openai.com/api-keys).
4. Vào **Kế hoạch SEO**, nhập chủ đề và bấm **Phân tích & lập kế hoạch**.

## Lưu ý

- Tắt plugin gốc AI Content Writer trước khi bật bản này, vì 2 plugin dùng chung tên lớp và không chạy cùng lúc được.
- Phí gọi AI do nhà cung cấp API tính theo tài khoản của bạn. Tiêu đề, từ khoá, tên và link các trang của web được gửi tới nhà cung cấp đó để viết bài.
- Nên để chế độ lưu nháp và đọc lại bài trước khi đăng. AI có thể viết sai số liệu.
- Độ khó và nhu cầu của từ khoá là ước lượng của AI, không phải số đo.
- Lịch viết chạy bằng WP-Cron. Web ít người vào nên đặt cron thật trên máy chủ gọi `wp-cron.php`.

## Tuỳ chỉnh bằng filter

| Filter | Tác dụng |
|---|---|
| `hpb_cw_tour_post_type` | Loại bài dùng làm trang đích để dẫn link, mặc định `product` |
| `hpb_cw_link_tours`, `hpb_cw_link_posts` | Danh sách trang và bài được dẫn link |
| `hpb_cw_suggested_tours_heading`, `hpb_cw_suggested_tours_cta` | Tiêu đề và lời mời ở khối gợi ý cuối bài |
| `hpb_cw_default_thumbnail` | ID ảnh đại diện dùng khi không tìm được ảnh khớp |
| `aicw_content_prompt` | Sửa câu lệnh gửi cho AI |

## Nguồn gốc và giấy phép

Phát hành theo **GPL v2 or later**, xem [LICENSE](LICENSE).

Bản này tuỳ biến từ [AI Content Writer](https://wordpress.org/plugins/ai-content-writer/) 2.4.9 của **BeautifulPlugins** (GPL v2 or later). Đây là bản sửa độc lập, không phải bản chính thức và không do BeautifulPlugins hỗ trợ. HPB Media sửa đổi trong năm 2026:

- Thêm Kế hoạch SEO, liên kết nội bộ, chọn ảnh từ thư viện (thư mục `includes/HPB/`).
- Chiến dịch bài viết dùng AI viết bài gốc thay cho lấy nội dung từ Bing.
- Việt hoá giao diện, đổi tên và bỏ các mục quảng cáo.

Thư viện kèm theo: [Simple HTML DOM](https://simplehtmldom.sourceforge.io/) và [Chart.js](https://www.chartjs.org/), đều theo giấy phép MIT.

Tác giả bản tuỳ biến: [HPB Media](https://hmarketing.vn/).
