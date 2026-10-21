# `docs/` — tài liệu & script vận hành của monorepo

Thư mục này **không được deploy** (`deploy-thacotaihanoi.sh` chỉ rsync 4 thư mục con) ⇒ ghi được quy trình,
lệnh, danh sách việc phải làm tay trên production.

| File | Nội dung |
| :--- | :--- |
| [`security-fixes-2026-10-21.md`](security-fixes-2026-10-21.md) | Trạng thái vá audit, kiểm chứng và advisory dependency còn chờ upstream |
| [`../tests/README.md`](../tests/README.md) | Lệnh regression PHP, WordPress, CORS và smoke UI mới |
| [`audit-2026-10-21.md`](audit-2026-10-21.md) | Review toàn monorepo: bảo mật, cấu trúc, hiệu năng, kiểm chứng local và dọn dẹp |
| [`prod-hardening.md`](prod-hardening.md) | Việc bảo mật/hiệu năng phải làm ở **tầng hosting** (.htaccess security header, chặn `readme.html`/`xmlrpc.php`, page cache + minify LiteSpeed) · danh sách script `docs/` còn thiếu · lệnh kiểm chứng sau mỗi lần deploy |

## Cập nhật 2026-10-21

Bộ smoke mới `measure/security-ui.mjs` và regression trong `../tests/` đã có; cách chạy và phạm vi ở `../tests/README.md`. Các script lịch sử bên dưới vẫn chưa có nguồn khôi phục.

## Trạng thái lịch sử (2026-10-12)

- **Đang thiếu** (bị nhắc tới ở 10+ chỗ trong repo nhưng `git ls-files 'docs/*'` = 0 ⇒ chưa từng được commit):
  `measure/*.mjs` (script đo Playwright), `prod-migrate-plugin-prefix.php`, `prod-migrate-branches.php`,
  `prod-open-product-reviews.php`, `prod-import-plugin-options.php`. Chi tiết + nơi nhắc: xem bảng §3 trong
  `prod-hardening.md`.
- **Quy ước khi thêm script mới:** script ĐO → `docs/measure/<tên>.mjs`; script chạy trên production →
  `docs/prod-<việc>.php` (**luôn có chế độ dry-run, không tự chạy `go`**). Sau khi thêm thì cập nhật bảng trong
  `prod-hardening.md`.
- Script đo cũ được nhắc trong quy trình kiểm chứng UI của child theme
  (`child-theme-thacotaihanoi/.github/skills/tthn-ui-verify/`) — luật “đo bằng trình duyệt rồi mới kết luận”
  chỉ tái lập được khi các script này có trong repo.
