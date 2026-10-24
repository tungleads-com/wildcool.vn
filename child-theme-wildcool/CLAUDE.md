# tungleads-theme-wildcool — CHỈ MỤC (index) cho Claude Code

**Child theme** của `tungleads-theme` (parent, `Template:` trong `style.css`) — skin cho **wildcool.vn** . **Base pin:** `tungleads-theme@v0.1.2`.

> ⚠️ **File này CHỈ là chỉ mục** (để phiên nào cũng nạp ít token). **Trước khi code, đọc 3 file sau:**
> 1. **`AGENTS.md`** — luật làm việc: checklist đầu/cuối phiên · làn thay đổi A/B/C · luật bất biến · môi trường & lệnh chạy · kiểm chứng bắt buộc · `.github/instructions/` · hạn mức kích thước tài liệu.
> 2. **`.ai/WORKLOG.md`** — **§1** (việc đang làm / việc tiếp theo) + **10 dòng cuối §2**.
> 3. **`.ai/FEATURE_MAP.md`** — **chi tiết từng WCL**: quyết định đã chốt sau khi đo · số đo thật · bẫy đã dính · file thật. ⚠️ File lớn: **chỉ đọc bằng `grep -n "^### WCLx.y"` + `sed -n "X,Yp"`**, KHÔNG mở cả file.

- **Ranh giới:** child chỉ trình bày (skin CSS + template override + hook). Business logic → plugin **`pl-tien-ich-tungleads`**; widget nút liên hệ → plugin **`button-call-zalo-tungleads`**. Deploy bằng `deploy-wildcool.sh` (gốc repo) — **chỉ chạy `--go` khi Tùng yêu cầu rõ ràng**.
- **Số WCL** đánh theo `WCL<nhóm>.<số>`, tách khỏi P-index (P1–P7) của parent để `grep` không lẫn. 3 lớp đồng bộ: chỉ mục dưới đây → tag `// WCLx.y` trong code → `.ai/FEATURE_MAP.md`.

## Nhóm

| Nhóm | Phạm vi |
| :--- | :--- |
| **WCL1** | Khung/chrome — bootstrap child, header (desktop/mobile/mega menu), footer, hotline, logo |
| **WCL2** | Trang chủ — `front-page.php`, template-part, Customizer, các khối động |
| **WCL3** | WooCommerce skin — trang danh mục/cửa hàng, chi tiết SP (thông số, tabs mô tả/đánh giá), giỏ, thanh toán, hoàn tất |
| **WCL4** | Assets — `wildcool.css` (skin chính), ảnh |
| **WCL5** | Tin tức/Blog — lưu trữ tin (chuyên mục + thẻ), chi tiết bài viết, sidebar |
| **WCL6** | Trang nội dung tĩnh — `page.php` + sub-nav cho trang phân cấp |
| **WCL7** | Trang hệ thống — 404, kết quả tìm kiếm, vệ sinh shortcode Flatsome cũ |

## Chỉ mục WCL (chức năng → tra chi tiết ở `.ai/FEATURE_MAP.md`)

| WCL | Chức năng | Chi tiết |
| :--- | :--- | :--- |
| `WCL1.1` | Bootstrap child | `.ai/FEATURE_MAP.md` → `### WCL1.1` |
| `WCL1.2` | Header | `.ai/FEATURE_MAP.md` → `### WCL1.2` |
| `WCL1.2b` | Header mobile | `.ai/FEATURE_MAP.md` → `### WCL1.2b` |
| `WCL1.3` | Footer | `.ai/FEATURE_MAP.md` → `### WCL1.3` |
| `WCL1.4` | Menu chính | `.ai/FEATURE_MAP.md` → `### WCL1.4` |
| `WCL1.4b` | Mega menu 3 cấp | `.ai/FEATURE_MAP.md` → `### WCL1.4b` |
| `WCL1.5` | Menu mobile | `.ai/FEATURE_MAP.md` → `### WCL1.5` |
| `WCL1.6` | Ô tìm kiếm trên header | `.ai/FEATURE_MAP.md` → `### WCL1.6` |
| `WCL1.7` | Icon giỏ hàng trên header | `.ai/FEATURE_MAP.md` → `### WCL1.7` |
| `WCL1.8` | Header + Topbar quản trị trong Customizer | `.ai/FEATURE_MAP.md` → `### WCL1.8` |
| `WCL1.9` | “Chi nhánh & Hotline Bếp Công Nghiệp Wildcool” quản trị trong Customizer | `.ai/FEATURE_MAP.md` → `### WCL1.9` |
| `WCL2.1` | Trang chủ | `.ai/FEATURE_MAP.md` → `### WCL2.1` |
| `WCL2.2` | Khối động trang chủ | `.ai/FEATURE_MAP.md` → `### WCL2.2` |
| `WCL2.3` | Customizer | `.ai/FEATURE_MAP.md` → `### WCL2.3` |
| `WCL2.4` | Khối "Sản phẩm theo danh mục" trên trang chủ | `.ai/FEATURE_MAP.md` → `### WCL2.4` |
| `WCL2.5` | Khối "Tin tức theo chuyên mục" trên trang chủ | `.ai/FEATURE_MAP.md` → `### WCL2.5` |
| `WCL2.6` | Khối "Danh mục nổi bật" trên trang chủ | `.ai/FEATURE_MAP.md` → `### WCL2.6` |
| `WCL2.7` | Chọn sản phẩm ưu tiên trong khối "Sản phẩm theo danh mục" | `.ai/FEATURE_MAP.md` → `### WCL2.7` |
| `WCL2.8` | Nút cuộn ‹ › cho bố cục "Cuộn ngang" | `.ai/FEATURE_MAP.md` → `### WCL2.8` |
| `WCL2.9` | Khối "tab sản phẩm" trên trang chủ | `.ai/FEATURE_MAP.md` → `### WCL2.9` |
| `WCL2.10` | 4 cụm nội dung nổi bật trên trang chủ | `.ai/FEATURE_MAP.md` → `### WCL2.10` |
| `WCL2.11` | Form “Nhận báo giá” cuối trang chủ (lưu lead + email) | `.ai/FEATURE_MAP.md` → dòng `WCL2.11` |
| `WCL2.12` | Chọn thiết bị hiển thị (mọi thiết bị · desktop & tablet · mobile) cho 4 cụm nổi bật / khối tab SP / danh mục nổi bật | `.ai/FEATURE_MAP.md` → dòng `WCL2.12` |
| `WCL2.13` | Banner slide đầu trang chủ (tối đa 5 slide, quản trị ở Customizer) | `.ai/FEATURE_MAP.md` → dòng `WCL2.13` |
| `WCL3.1` | Trang danh mục / cửa hàng | `.ai/FEATURE_MAP.md` → `### WCL3.1` |
| `WCL3.2` | Chi tiết sản phẩm | `.ai/FEATURE_MAP.md` → `### WCL3.2` |
| `WCL3.3` | Đặt hàng nhanh | `.ai/FEATURE_MAP.md` → `### WCL3.3` |
| `WCL3.4` | Trang giỏ hàng | `.ai/FEATURE_MAP.md` → `### WCL3.4` |
| `WCL3.5` | Trang thanh toán | `.ai/FEATURE_MAP.md` → `### WCL3.5` |
| `WCL3.6` | Trang hoàn tất đơn hàng | `.ai/FEATURE_MAP.md` → `### WCL3.6` |
| `WCL3.7` | Dải “Sản phẩm tương tự” ở trang chi tiết SP | `.ai/FEATURE_MAP.md` → `### WCL3.7` |
| `WCL3.8` | Thu gọn tab “Mô tả” ở trang chi tiết SP | `.ai/FEATURE_MAP.md` → `### WCL3.8` |
| `WCL3.9` | Đánh giá & bình luận ở trang chi tiết SP | `.ai/FEATURE_MAP.md` → `### WCL3.9` |
| `WCL3.10` | Đổi đường dẫn đăng nhập + ẩn wp-admin | `.ai/FEATURE_MAP.md` → `### WCL3.10` |
| `WCL3.11` | Xác minh 2 lớp | `.ai/FEATURE_MAP.md` → `### WCL3.11` |
| `WCL3.12` | Ô “Miêu tả” của DANH MỤC SẢN PHẨM dùng TRÌNH SOẠN THẢO ĐẦY ĐỦ như trang thêm bài viết | `.ai/FEATURE_MAP.md` → `### WCL3.12` |
| `WCL3.13` | Logo thương hiệu + lọc sản phẩm tại chỗ trên trang cửa hàng/danh mục | `.ai/FEATURE_MAP.md` → dòng `WCL3.13` |
| `WCL3.15` | Popup “Yêu cầu báo giá” + chỉnh nút/bảng/mô tả ngắn trang chi tiết SP | `.ai/FEATURE_MAP.md` → dòng `WCL3.15` |
| `WCL3.16` | “Sản phẩm đã xem” dưới gallery + related 1 hàng 4 cột + icon popup báo giá | `.ai/FEATURE_MAP.md` → dòng `WCL3.16` |
| `WCL4.1` | Skin trong `wildcool.css` | `.ai/FEATURE_MAP.md` → `### WCL4.1` |
| `WCL4.2` | Skin theo demo navy + vàng (`skin-demo.css`) | `.ai/FEATURE_MAP.md` → dòng `WCL4.2` |
| `WCL5.1` | Trang danh mục tin tức | `.ai/FEATURE_MAP.md` → `### WCL5.1` |
| `WCL5.2` | Trang chi tiết tin tức | `.ai/FEATURE_MAP.md` → `### WCL5.2` |
| `WCL5.3` | Trang THẺ | `.ai/FEATURE_MAP.md` → `### WCL5.3` |
| `WCL5.4` | Bài viết KHÔNG in ảnh đại diện đầu bài | `.ai/FEATURE_MAP.md` → `### WCL5.4` |
| `WCL6.1` | Trang nội dung tĩnh | `.ai/FEATURE_MAP.md` → `### WCL6.1` |
| `WCL6.2` | Hộp sub-nav "Trong mục này" cho trang phân cấp | `.ai/FEATURE_MAP.md` → `### WCL6.2` |
| `WCL6.3` | Trang tĩnh KHÔNG in ảnh đại diện | `.ai/FEATURE_MAP.md` → `### WCL6.3` |
| `WCL7.1` | Trang 404 | `.ai/FEATURE_MAP.md` → `### WCL7.1` |
| `WCL7.2` | Trang kết quả tìm kiếm | `.ai/FEATURE_MAP.md` → `### WCL7.2` |
| `WCL7.3` | Bóc shortcode Flatsome còn sót trong nội dung cũ | `.ai/FEATURE_MAP.md` → `### WCL7.3` |
| `WCL8` | Mục lục nội dung | `.ai/FEATURE_MAP.md` → `### WCL8` |

## Khi cần thêm

- **Script đo**: `docs/README.md` (gốc repo) — ⚠️ `measure/*.mjs` chưa có trong repo.
- **Quy trình kiểm chứng UI** (đo bằng trình duyệt, `elementFromPoint`, 6 khổ 1440→390): skill `.github/skills/wcl-ui-verify/SKILL.md`.
- **Nhật ký theo phiên** (đã làm gì, số đo nào): `.ai/WORKLOG.md` §2.
- **Plugin**: `README.md` trong từng thư mục plugin (chi tiết tracking/maintenance/TOC/login-path/2FA/spec/đặt hàng nhanh…).
