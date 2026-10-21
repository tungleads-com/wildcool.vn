# tungleads-theme-thacotaihanoi — CHỈ MỤC (index) cho Claude Code

**Child theme** của `tungleads-theme` (parent, `Template:` trong `style.css`) — skin cho **thacotaihanoi.vn** (xe tải Thaco). **Base pin:** `tungleads-theme@v0.1.2`.

> ⚠️ **File này CHỈ là chỉ mục** (để phiên nào cũng nạp ít token). **Trước khi code, đọc 3 file sau:**
> 1. **`AGENTS.md`** — luật làm việc: checklist đầu/cuối phiên · làn thay đổi A/B/C · luật bất biến · môi trường & lệnh chạy · kiểm chứng bắt buộc · `.github/instructions/` · hạn mức kích thước tài liệu.
> 2. **`.ai/WORKLOG.md`** — **§1** (việc đang làm / việc tiếp theo) + **10 dòng cuối §2**.
> 3. **`.ai/FEATURE_MAP.md`** — **chi tiết từng TTHN**: quyết định đã chốt sau khi đo · số đo thật · bẫy đã dính · file thật. ⚠️ File lớn: **chỉ đọc bằng `grep -n "^### TTHNx.y"` + `sed -n "X,Yp"`**, KHÔNG mở cả file.

- **Ranh giới:** child chỉ trình bày (skin CSS + template override + hook). Business logic → plugin **`pl-tien-ich-tungleads`**; widget nút liên hệ → plugin **`button-call-zalo-tungleads`**. Deploy bằng `deploy-thacotaihanoi.sh` (gốc repo) — **chỉ chạy `--go` khi Tùng yêu cầu rõ ràng**.
- **Số TTHN** đánh theo `TTHN<nhóm>.<số>`, tách khỏi P-index (P1–P7) của parent để `grep` không lẫn. 3 lớp đồng bộ: chỉ mục dưới đây → tag `// TTHNx.y` trong code → `.ai/FEATURE_MAP.md`.

## Nhóm

| Nhóm | Phạm vi |
| :--- | :--- |
| **TTHN1** | Khung/chrome — bootstrap child, header (desktop/mobile/mega menu), footer, hotline, logo |
| **TTHN2** | Trang chủ — `front-page.php`, template-part, Customizer, các khối động |
| **TTHN3** | WooCommerce skin — trang danh mục/cửa hàng, chi tiết SP (thông số, tabs mô tả/đánh giá), giỏ, thanh toán, hoàn tất |
| **TTHN4** | Assets — `thacotaihanoi.css` (skin chính), ảnh |
| **TTHN5** | Tin tức/Blog — lưu trữ tin (chuyên mục + thẻ), chi tiết bài viết, sidebar |
| **TTHN6** | Trang nội dung tĩnh — `page.php` + sub-nav cho trang phân cấp |
| **TTHN7** | Trang hệ thống — 404, kết quả tìm kiếm, vệ sinh shortcode Flatsome cũ |

## Chỉ mục TTHN (chức năng → tra chi tiết ở `.ai/FEATURE_MAP.md`)

| TTHN | Chức năng | Chi tiết |
| :--- | :--- | :--- |
| `TTHN1.1` | Bootstrap child | `.ai/FEATURE_MAP.md` → `### TTHN1.1` |
| `TTHN1.2` | Header | `.ai/FEATURE_MAP.md` → `### TTHN1.2` |
| `TTHN1.2b` | Header mobile | `.ai/FEATURE_MAP.md` → `### TTHN1.2b` |
| `TTHN1.3` | Footer | `.ai/FEATURE_MAP.md` → `### TTHN1.3` |
| `TTHN1.4` | Menu chính | `.ai/FEATURE_MAP.md` → `### TTHN1.4` |
| `TTHN1.4b` | Mega menu 3 cấp | `.ai/FEATURE_MAP.md` → `### TTHN1.4b` |
| `TTHN1.5` | Menu mobile | `.ai/FEATURE_MAP.md` → `### TTHN1.5` |
| `TTHN1.6` | Ô tìm kiếm trên header | `.ai/FEATURE_MAP.md` → `### TTHN1.6` |
| `TTHN1.7` | Icon giỏ hàng trên header | `.ai/FEATURE_MAP.md` → `### TTHN1.7` |
| `TTHN1.8` | Header + Topbar quản trị trong Customizer | `.ai/FEATURE_MAP.md` → `### TTHN1.8` |
| `TTHN1.9` | “Chi nhánh & Hotline Thaco Tải Hà Nội” quản trị trong Customizer | `.ai/FEATURE_MAP.md` → `### TTHN1.9` |
| `TTHN2.1` | Trang chủ | `.ai/FEATURE_MAP.md` → `### TTHN2.1` |
| `TTHN2.2` | Khối động trang chủ | `.ai/FEATURE_MAP.md` → `### TTHN2.2` |
| `TTHN2.3` | Customizer | `.ai/FEATURE_MAP.md` → `### TTHN2.3` |
| `TTHN2.4` | Khối "Sản phẩm theo danh mục" trên trang chủ | `.ai/FEATURE_MAP.md` → `### TTHN2.4` |
| `TTHN2.5` | Khối "Tin tức theo chuyên mục" trên trang chủ | `.ai/FEATURE_MAP.md` → `### TTHN2.5` |
| `TTHN2.6` | Khối "Danh mục nổi bật" trên trang chủ | `.ai/FEATURE_MAP.md` → `### TTHN2.6` |
| `TTHN2.7` | Chọn sản phẩm ưu tiên trong khối "Sản phẩm theo danh mục" | `.ai/FEATURE_MAP.md` → `### TTHN2.7` |
| `TTHN2.8` | Nút cuộn ‹ › cho bố cục "Cuộn ngang" | `.ai/FEATURE_MAP.md` → `### TTHN2.8` |
| `TTHN2.9` | Khối "tab sản phẩm" trên trang chủ | `.ai/FEATURE_MAP.md` → `### TTHN2.9` |
| `TTHN2.10` | 4 cụm nội dung nổi bật trên trang chủ | `.ai/FEATURE_MAP.md` → `### TTHN2.10` |
| `TTHN2.11` | Form “Nhận báo giá” cuối trang chủ (lưu lead + email) | `.ai/FEATURE_MAP.md` → dòng `TTHN2.11` |
| `TTHN2.12` | Chọn thiết bị hiển thị (mọi thiết bị · desktop & tablet · mobile) cho 4 cụm nổi bật / khối tab SP / danh mục nổi bật | `.ai/FEATURE_MAP.md` → dòng `TTHN2.12` |
| `TTHN3.1` | Trang danh mục / cửa hàng | `.ai/FEATURE_MAP.md` → `### TTHN3.1` |
| `TTHN3.2` | Chi tiết sản phẩm | `.ai/FEATURE_MAP.md` → `### TTHN3.2` |
| `TTHN3.3` | Đặt hàng nhanh | `.ai/FEATURE_MAP.md` → `### TTHN3.3` |
| `TTHN3.4` | Trang giỏ hàng | `.ai/FEATURE_MAP.md` → `### TTHN3.4` |
| `TTHN3.5` | Trang thanh toán | `.ai/FEATURE_MAP.md` → `### TTHN3.5` |
| `TTHN3.6` | Trang hoàn tất đơn hàng | `.ai/FEATURE_MAP.md` → `### TTHN3.6` |
| `TTHN3.7` | Dải “Sản phẩm tương tự” ở trang chi tiết SP | `.ai/FEATURE_MAP.md` → `### TTHN3.7` |
| `TTHN3.8` | Thu gọn tab “Mô tả” ở trang chi tiết SP | `.ai/FEATURE_MAP.md` → `### TTHN3.8` |
| `TTHN3.9` | Đánh giá & bình luận ở trang chi tiết SP | `.ai/FEATURE_MAP.md` → `### TTHN3.9` |
| `TTHN3.10` | Đổi đường dẫn đăng nhập + ẩn wp-admin | `.ai/FEATURE_MAP.md` → `### TTHN3.10` |
| `TTHN3.11` | Xác minh 2 lớp | `.ai/FEATURE_MAP.md` → `### TTHN3.11` |
| `TTHN3.12` | Ô “Miêu tả” của DANH MỤC SẢN PHẨM dùng TRÌNH SOẠN THẢO ĐẦY ĐỦ như trang thêm bài viết | `.ai/FEATURE_MAP.md` → `### TTHN3.12` |
| `TTHN3.13` | Logo thương hiệu + lọc sản phẩm tại chỗ trên trang cửa hàng/danh mục | `.ai/FEATURE_MAP.md` → dòng `TTHN3.13` |
| `TTHN3.15` | Popup “Yêu cầu báo giá” + chỉnh nút/bảng/mô tả ngắn trang chi tiết SP | `.ai/FEATURE_MAP.md` → dòng `TTHN3.15` |
| `TTHN3.16` | “Sản phẩm đã xem” dưới gallery + related 1 hàng 4 cột + icon popup báo giá | `.ai/FEATURE_MAP.md` → dòng `TTHN3.16` |
| `TTHN4.1` | Skin trong `thacotaihanoi.css` | `.ai/FEATURE_MAP.md` → `### TTHN4.1` |
| `TTHN4.2` | Skin theo demo navy + vàng (`skin-demo.css`) | `.ai/FEATURE_MAP.md` → dòng `TTHN4.2` |
| `TTHN5.1` | Trang danh mục tin tức | `.ai/FEATURE_MAP.md` → `### TTHN5.1` |
| `TTHN5.2` | Trang chi tiết tin tức | `.ai/FEATURE_MAP.md` → `### TTHN5.2` |
| `TTHN5.3` | Trang THẺ | `.ai/FEATURE_MAP.md` → `### TTHN5.3` |
| `TTHN5.4` | Bài viết KHÔNG in ảnh đại diện đầu bài | `.ai/FEATURE_MAP.md` → `### TTHN5.4` |
| `TTHN6.1` | Trang nội dung tĩnh | `.ai/FEATURE_MAP.md` → `### TTHN6.1` |
| `TTHN6.2` | Hộp sub-nav "Trong mục này" cho trang phân cấp | `.ai/FEATURE_MAP.md` → `### TTHN6.2` |
| `TTHN6.3` | Trang tĩnh KHÔNG in ảnh đại diện | `.ai/FEATURE_MAP.md` → `### TTHN6.3` |
| `TTHN7.1` | Trang 404 | `.ai/FEATURE_MAP.md` → `### TTHN7.1` |
| `TTHN7.2` | Trang kết quả tìm kiếm | `.ai/FEATURE_MAP.md` → `### TTHN7.2` |
| `TTHN7.3` | Bóc shortcode Flatsome còn sót trong nội dung cũ | `.ai/FEATURE_MAP.md` → `### TTHN7.3` |
| `TTHN8` | Mục lục nội dung | `.ai/FEATURE_MAP.md` → `### TTHN8` |

## Khi cần thêm

- **Script đo**: `docs/README.md` (gốc repo) — ⚠️ `measure/*.mjs` chưa có trong repo.
- **Quy trình kiểm chứng UI** (đo bằng trình duyệt, `elementFromPoint`, 6 khổ 1440→390): skill `.github/skills/tthn-ui-verify/SKILL.md`.
- **Nhật ký theo phiên** (đã làm gì, số đo nào): `.ai/WORKLOG.md` §2.
- **Plugin**: `README.md` trong từng thư mục plugin (chi tiết tracking/maintenance/TOC/login-path/2FA/spec/đặt hàng nhanh…).
