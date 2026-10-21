# Regression checks

- `php tests/plugin-security.php`: chạy code plugin thật với I/O WordPress trong bộ nhớ; không cần DB hoặc gửi email. Bao gồm session/reset/password/enrollment/replay, form IP và stock.
- `docker compose exec -T web php < tests/wp-security-integration.php`: kiểm chứng trên WordPress local; tạo một user tạm, kiểm DB uniqueness bằng hai process đồng thời, kiểm sản phẩm thường/biến thể/backorder, rồi xoá user/transient/option/cron thử trong `finally`. Không chạy trên production.
- Sau `cd parent-theme && npm ci`: từ gốc chạy `node tests/vite-security.mjs`. Dev server tạm chỉ bind loopback và được đóng sau test; fixture CSS được dọn trong `finally`. Kiểm origin allowlist, từ chối glob đầu vào và vẫn phát hiện CSS sai.
- UI bằng `cua_repl`: import `docs/measure/security-ui.mjs`, gọi `runSecurityUi({tab, viewport})` với tab local và capability viewport của browser. Đo 3 trang × 6 kích thước, asset, ảnh và console; luôn reset viewport khi xong. Không gửi form hoặc tạo đơn.

CI gốc chạy suite PHP cô lập và suite Vite/CSS. Integration WordPress và UI chạy trên local vì cần dữ liệu và trình duyệt. Bộ UI mới thay thế khả năng smoke cơ bản; không phải các script lịch sử đã thất lạc được tài liệu cũ nhắc tới.
