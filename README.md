# Content Writer HPB

Plugin WordPress tiếng Việt có trợ lý nội dung tự chạy: tự tìm chủ đề, viết, chấm điểm, sửa lỗi, đăng, đếm khách liên hệ từ từng bài, làm mới bài cũ và gửi báo cáo mỗi tuần.

![Màn hình chính, chỉ 1 ô](hinh/tro-ly.png)

## Gõ 1 câu, có bài trên web

Mở plugin là thấy đúng 1 ô. Gõ điều bạn muốn rồi bấm **Làm giúp tôi**:

| Bạn đưa vào | Plugin làm |
|---|---|
| "tôi muốn nhiều khách biết đến dịch vụ của mình" | Tự chọn chủ đề, viết 3 bài |
| Link 1 trang dịch vụ hoặc sản phẩm trên web của bạn | Viết bài giúp khách chọn mua và dẫn về đúng trang đó, lấy ảnh của trang |
| Link 1 bài ở web khác, video YouTube, TikTok | Viết bài mới cùng chủ đề theo góc nhìn của bạn, không chép câu chữ |
| Ghi chú viết vội | Viết thành 1 bài hoàn chỉnh |
| "mỗi tuần 2 bài trả lời câu khách hay hỏi" | Viết bài đầu ngay, rồi tự bật lịch đều mỗi tuần |

![Kết quả sau khi dán 1 link](hinh/lam-het.png)

Từ đó máy tự đọc web để biết bạn bán gì, viết, chấm điểm, sửa lỗi, tìm ảnh, điền SEO, dẫn link rồi đăng. Đóng trang máy vẫn làm tiếp. Muốn xem trước thì chọn **Để tôi xem trước**.

Lần đầu cần nối AI 1 lần: lấy khoá ở trang của Google rồi dán vào, máy làm tiếp ngay yêu cầu vừa gõ. Web đã dùng plugin Trợ lý AI của HPB thì bấm 1 nút là dùng chung khoá.

Đã nối Telegram thì nhắn thẳng yêu cầu hoặc link cho bot cũng được.

![Đọc và sửa bài tại chỗ](hinh/doc-bai.png)

## Khác gì so với nối AI vào web qua MCP

Nối MCP thông thường thì AI chỉ làm khi bạn ngồi ra lệnh, và không biết bài nào có khách. Plugin này chạy ngay trên web nên làm được cả khi bạn không mở máy, và vẫn có sẵn cổng MCP cho người thích ra lệnh bằng Claude.

| | Chỉ nối MCP | Content Writer HPB |
|---|---|---|
| Tự chạy theo lịch | Không | Có, 1 đến 7 bài mỗi tuần |
| Kiểm bài trước khi đăng | Tuỳ câu lệnh | Chấm 9 tiêu chí, tự sửa rồi chấm lại |
| Giá, số điện thoại, phần trăm AI bịa | Dễ lọt | Đối chiếu với hồ sơ doanh nghiệp, số lạ thì giữ bài lại |
| Biết bài nào có khách | Không | Đếm lượt bấm gọi, Zalo, Messenger, email, gửi form theo từng bài |
| Duyệt bài | Trong khung chat | Trong WordPress hoặc bấm nút trên Telegram |
| Sửa hỏng | Tự tìm bản cũ | Bấm Hoàn tác |

## Trợ lý làm gì

1. **Tìm chủ đề** từ hồ sơ doanh nghiệp và từ khoá thật trong Google Search Console (nếu nối), bỏ chủ đề trùng bài cũ.
2. **Viết và chấm điểm**. Bài chưa đạt được sửa và chấm lại. Câu có giá, phần trăm hay số điện thoại không rõ nguồn bị bỏ khỏi bài. Bài vẫn còn số lạ thì giữ lại chờ bạn xem.
3. **Đăng** sau khi bạn duyệt, hoặc tự đăng khi đạt điểm. Bạn chọn 1 trong 2.
4. **Đo kết quả**: lượt đọc, khách liên hệ, lượt đến từ ChatGPT, Gemini và AI khác.
5. **Làm mới bài cũ** mỗi tuần 1 bài: chỉ thêm phần còn thiếu, không viết đè, rồi so số liệu trước và sau.
6. **Báo cáo** sáng thứ hai qua Telegram và email.

![Màn hình Kết quả, số liệu minh hoạ](hinh/ket-qua.png)

## Viết bằng Claude, không cần khoá API

Vào **Kết nối → Claude → Tạo khoá kết nối**, chép lệnh và chạy trong Claude Code. Sau đó nhắn "viết 3 bài cho tuần này". Claude viết bằng gói bạn đang dùng, plugin chấm điểm và trả lỗi để Claude sửa. Khoá có 3 mức quyền: chỉ xem, lưu nháp, được đăng.

![Màn hình Kết nối](hinh/ket-noi.png)

Cổng này dùng khoá gửi trong tiêu đề `Authorization`, hợp với Claude Code, Cursor và ứng dụng cho nhập tiêu đề tuỳ ý. Ứng dụng chỉ hỗ trợ đăng nhập OAuth thì chưa nối được. Từ WordPress 6.9, các công cụ cũng được khai báo qua Abilities API.

## Công cụ nâng cao

Nằm trong nút **Nâng cao** ở đầu trang.

- **Kế hoạch SEO**: từ 1 chủ đề, AI đề xuất từ khoá, gom cụm bài trụ và bài vệ tinh, xếp lịch 4 đến 12 tuần, xuất CSV.
- **Chiến dịch**: viết theo lịch từ từ khoá hoặc nguồn RSS.
- **Tạo nội dung**: viết nhanh 1 bài trong trình soạn thảo khối hoặc cổ điển.
- **Liên kết nội bộ**: tự dẫn về sản phẩm và bài có sẵn, gỡ link ra ngoài do AI tự thêm.
- **Ảnh**: ưu tiên thư viện của web, thiếu thì lấy ảnh chụp giấy phép CC0 qua Openverse, không cần khoá. Có khoá Pexels, Unsplash hoặc Pixabay thì dùng kho đó.
- **SEO**: ghi tiêu đề, mô tả, từ khoá chính vào Rank Math, Yoast SEO, All in One SEO hoặc SEOPress.

## Cài đặt

Cần WordPress 5.3 và PHP 7.4 trở lên.

1. Tải `content-writer-hpb.zip` ở trang [Releases](https://github.com/hungphamwp/content-writer-hpb/releases/latest).
2. Trong WordPress vào **Plugin → Cài mới → Tải plugin lên**, chọn file zip rồi kích hoạt.
3. Plugin tự mở ô yêu cầu, gõ điều bạn muốn là chạy.

Khoá API lấy tại [Google AI Studio](https://aistudio.google.com/apikey) hoặc [OpenAI Platform](https://platform.openai.com/api-keys).

## Lưu ý

- Tắt plugin gốc AI Content Writer trước khi bật bản này, vì 2 plugin dùng chung tên lớp và không chạy cùng lúc được.
- Phí gọi AI do nhà cung cấp API tính theo tài khoản của bạn. Tiêu đề, từ khoá, tên và link các trang của web được gửi tới nhà cung cấp đó để viết bài.
- Web mới cài mặc định đăng luôn. AI có thể viết sai, nên đọc lại bài sau khi đăng, hoặc chọn "Để tôi xem trước". Bài đã đăng gỡ xuống được bằng 1 nút.
- Không nên tăng số bài chỉ để có nhiều bài. Google hạ hạng web đăng hàng loạt nội dung ít giá trị.
- Độ khó và nhu cầu của từ khoá là ước lượng của AI, không phải số đo.
- Lịch viết chạy bằng WP-Cron. Web ít người vào nên đặt cron thật trên máy chủ gọi `wp-cron.php`.

## Dữ liệu và riêng tư

- Bộ đếm chỉ chạy sau khi thiết lập Trợ lý hoặc nối MCP. Nó lưu tổng số theo bài và ngày ngay trên web của bạn, không dùng cookie, không lưu IP. Trình duyệt của khách nhớ tạm bài vừa đọc trong phiên để biết bài nào dẫn tới lượt liên hệ. Tắt được trong **Cài đặt → Tuỳ chọn thêm**.
- Hồ sơ doanh nghiệp và nội dung bài được gửi tới bên AI bạn chọn (Google hoặc OpenAI).
- Link bạn dán được máy chủ web mở để đọc, nội dung đọc được gửi tới bên AI. Từ khoá tìm ảnh (tiếng Anh) được gửi tới Openverse.
- Telegram, Google Search Console và IndexNow chỉ được gọi khi bạn tự nối hoặc bật. HPB Media không nhận dữ liệu nào từ web của bạn.
- Khoá Telegram và Search Console được mã hoá bằng khoá bảo mật của WordPress. Khoá MCP chỉ lưu bản băm.
- Gỡ plugin thì khoá và cài đặt Trợ lý bị xoá, bài viết được giữ lại.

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

- Thêm Trợ lý nội dung tự chạy và cổng MCP (thư mục `includes/HPB/TroLy/`).
- Thêm Kế hoạch SEO, liên kết nội bộ, chọn ảnh từ thư viện (thư mục `includes/HPB/`).
- Chiến dịch bài viết dùng AI viết bài gốc thay cho lấy nội dung từ Bing.
- Việt hoá giao diện, đổi tên và bỏ các mục quảng cáo.

Thư viện kèm theo: [Simple HTML DOM](https://simplehtmldom.sourceforge.io/) và [Chart.js](https://www.chartjs.org/), đều theo giấy phép MIT.

Tác giả bản tuỳ biến: [HPB Media](https://hmarketing.vn/).
