# Security audit fixes — Implementation Plan

> Execution: Codex tuần tự trong phiên hiện tại, theo yêu cầu xử lý toàn bộ của Tùng. Không dùng agent song song.

**Goal:** Khắc phục 7 finding trong docs/audit-2026-10-21.md, giảm asset không dùng, thêm regression tests và CI.
**Architecture:** Giữ WordPress hooks và ranh giới plugin/theme. Phiên 2FA gắn fingerprint mật khẩu/secret/reset; consume TOTP bằng unique option trong DB để chống request đồng thời. IP mặc định chỉ tin kết nối trực tiếp.
**Tech Stack:** PHP >=8.2, WordPress/WooCommerce, Node phù hợp Vite được chọn, Docker Compose.
**Spec:** docs/audit-2026-10-21.md + yêu cầu “Xử lý toàn bộ theo đề xuất”.

## Constraints

- Không sửa PROJECT_SUMMARY.md; không push/deploy; nhãn [codex] đã được duyệt.
- Nhánh codex/security-audit-fixes; merge main khi tất cả kiểm tra cần thiết đạt.
- Giữ quyết định UI đã đo, runtime vendor và assets/dist. Không tách file chỉ vì lớn.

## Review focus

- Phiên ghi danh phải còn hợp lệ ở màn mã dự phòng, nhưng mọi phiên cũ phải mất hiệu lực sau reset/đổi mật khẩu.
- TOTP cũ không dùng lại ở token khác; back-up codes và cookie nhớ thiết bị vẫn chạy.
- Header giả không đổi bucket; proxy hợp lệ chỉ dùng khi cấu hình rõ ràng.
- Sản phẩm hết hàng phải bị chặn; biến thể còn hàng và backorder hợp lệ vẫn được nhận.
- Build mới phải giữ CSS/manifest và không đưa JS rỗng trở lại frontend.

## Tasks

- [x] 1. Thêm tests PHP chạy code plugin thật với WordPress I/O doubles; quan sát thất bại cho empty secret, reset/session/password, replay, IP và stock.
- [x] 2. Vá plugin: fingerprint + reset revision; consume TOTP atomic bằng unique option có cron dọn; IP từ REMOTE_ADDR; is_in_stock. Chạy tests xanh, thêm kiểm chứng trên WP local.
- [x] 3. Cấu hình dev: Vite origin allowlist và bind Docker loopback; nâng dependency có chọn lọc; kiểm npm audit, lint, format, build và CORS thật.
- [x] 4. Giới hạn scroller/tabs theo template sử dụng; phục hồi bộ smoke đo mới có thể chạy lại thay vì giả định có script lịch sử. Đo browser desktop/mobile.
- [x] 5. Gắn regression vào CI, cập nhật version/changelog/feature map/worklog và báo cáo trạng thái. Chạy PHP/JS syntax, tests, phpcs/phpstan, asset checks, UI.
- [x] 6. Review diff, commit [codex], merge main; giữ file untracked của người dùng ngoài commit.

## Ledger

- Ruling: Không yêu cầu xác nhận lại kế hoạch; người dùng đã yêu cầu thực thi toàn bộ, tiếp tục tuần tự theo luật 1 model.

- Result: plugin regression 17/17; WP integration và race TOTP đạt; UI 18/18; lint/build/PHPCS/PHPStan đạt.
- Ruling: braces chưa có bản vá upstream (GHSA-vfj7-8cjw-p6xm). Không hạ Stylelint; chuyển lint sang code API và từ chối glob. Audit còn 7 package cùng advisory, đã ghi rõ giới hạn.
- Ruling: scroller dùng cả helper markup ở related SP; giữ enqueue trên product, chỉ tabs giới hạn trang chủ.
- Ruling: nâng PHPStan trong constraint hiện có lên 2.3.1 để phân tích WP stubs thành công; không đổi memory limit hoặc hạ rule level.
