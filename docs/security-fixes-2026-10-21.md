# Khắc phục audit — 2026-10-21

## Trạng thái

Đã vá finding 1–6 trong [audit](audit-2026-10-21.md). Finding 7 đã nâng công cụ và giảm phạm vi khai thác; còn một advisory upstream chưa có bản vá, ảnh hưởng 7 package theo chuỗi dependency. Không tuyên bố npm audit sạch. Parent 0.1.2, plugin tiện ích 1.6.1; **đã push và deploy production commit `906e703` ngày 2026-10-21**.

| Phần | Thay đổi | Bằng chứng |
| --- | --- | --- |
| 2FA | Từ chối secret rỗng; phiên chờ/cookie gắn fingerprint credential; reset revision vô hiệu cả token ghi danh chưa lưu secret; chỉ một request được claim ghi danh | Regression reset/password/enrollment/confirmation; integration WP thật |
| TOTP | Unique option theo user/secret/time-step, autoload tắt, WP-Cron dọn marker khi hết cửa sổ | Hai process PHP cùng mã: một accepted, một rejected |
| Báo giá | Bucket lấy REMOTE_ADDR, không tin CF-Connecting-IP từ khách | Test header giả không vượt giới hạn |
| Đặt hàng nhanh | Kiểm is_in_stock và has_enough_stock trước tạo đơn | Chặn hết hàng; WP_Product Simple/Variation vẫn cho backorder hợp lệ |
| Vite | 8.3.4, origin allowlist localhost/127.0.0.1, bind loopback | Request HTTP thật từ origin hợp lệ và giả mạo |
| Docker | Web bind 127.0.0.1; đã recreate riêng web local, giữ DB/volume | Docker báo 127.0.0.1:8105; DB vẫn 127.0.0.1:3405 |
| Tooling | Stylelint 17.16/config 40, PHPStan 2.3.1; Node 24 CI; npm và Composer lock đồng bộ | ESLint, Stylelint, Prettier, build, phpcs, phpstan level 5 đạt |
| Enqueue | Tabs chỉ ở trang chủ; scroller ở trang chủ và SP vì dải related dùng chung helper markup | Danh mục giảm 2 request JS; chi tiết SP giảm 1; trang chủ giữ nguyên |

## Dependency còn cảnh báo

Npm audit: **12 → 7 package**, hiện 7 high, 0 moderate, 0 critical. Vite/esbuild cũ, brace-expansion và fast-uri đã được xử lý bằng nâng cấp. Bảy package còn lại (`braces`, `micromatch`, `fast-glob`, `globby`, `stylelint`, `stylelint-config-recommended`, `stylelint-config-standard`) cùng bắt nguồn từ [GHSA-vfj7-8cjw-p6xm](https://github.com/advisories/GHSA-vfj7-8cjw-p6xm): braces <=3.0.3, **Patched versions: None** tại lúc kiểm tra.

Không hạ Stylelint hoặc che kết quả audit. `npm run lint:css` chuyển sang `tools/lint-css.mjs`: liệt kê file bằng filesystem, truyền **nội dung CSS** trực tiếp vào Stylelint API, không chuyển glob đầu vào của người gọi cho thư viện. Tham số/glob ngoài bị từ chối trước lint; test pattern lồng 10.000 dấu ngoặc bị từ chối an toàn; CSS có property sai vẫn làm lint fail.

Đây là giảm đường tiếp cận lỗi trong quy trình dự án, **không phải bản vá thư viện braces**. Không dùng CLI Stylelint trực tiếp với pattern không tin cậy. Khi upstream có bản sửa, cập nhật lock rồi kiểm lại audit và lint. Không có dependency npm runtime trên production WordPress.

## Kiểm chứng

- `php tests/plugin-security.php`: 17/17. Baseline trước sửa thất bại ở các hành vi reset/secret/password/replay/IP/stock; bộ test confirmation cũng kiểm màn mã dự phòng vẫn hoàn tất đăng nhập được.
- `docker compose exec -T web php < tests/wp-security-integration.php`: đạt trên WP local/PHP 8.3, gồm tranh chấp TOTP bằng hai process và stock thường/biến thể. User, token, marker và cron thử được dọn trong finally; mail bị chặn trong process thử.
- `node tests/vite-security.mjs`: CORS, bind loopback, từ chối glob và phát hiện CSS sai đều đạt; server/fixture được dọn.
- Kiểm cú pháp mã dự án (không vendor/node_modules/dist): **66 PHP, 25 JS, 3 MJS**, không lỗi.
- Parent: phpcs đạt; PHPStan 2.3.1 level 5 đạt trong giới hạn 1 GB; ESLint, Stylelint, Prettier và Vite build đạt. Composer validate đạt, chỉ cảnh báo version pin có chủ đích cho theme không phát hành Packagist.
- Smoke UI `docs/measure/security-ui.mjs`: **18/18** = trang chủ, danh mục van, SP K200S × 1440/1280/1100/1024/768/390. scrollWidth bằng viewport ở mọi lượt, không có console error/ảnh đã tải bị hỏng; CSS parent mới nạp và JS entry rỗng không xuất hiện. External script: trang chủ 13, danh mục 12, SP 22.
- Menu mobile mở/đóng bằng Escape đúng aria-expanded; nút cuộn danh mục mobile làm scrollLeft 0 → 186. Scroller của related SP được giữ lại sau kiểm tra mọi helper markup.
- Viewport browser đã reset. Không gửi form khách thật hoặc đặt đơn để thử UI.

Cách chạy lại: [tests/README.md](../tests/README.md). Bộ smoke UI mới không được gọi là phục hồi các script lịch sử đã thất lạc. Giữ file lớn theo module hiện có vì chưa có bằng chứng cần refactor và cần tránh đổi UI đã chốt.

## Khi triển khai sau này

- Token chờ và cookie nhớ thiết bị của bản 2FA cũ không còn hợp lệ; người dùng cần xác minh lại một lần. Không xoá secret hoặc đổi option bật/tắt 2FA.
- Hosting dùng CDN/reverse proxy cần cấu hình khôi phục IP thật từ **proxy tin cậy** vào REMOTE_ADDR; không đọc header gửi trực tiếp bởi khách. Không tự thay cấu hình hosting trong phiên này.
- Replay/enrollment marker được dọn bằng WP-Cron; giữ cron hoạt động. Không cần migration bảng/schema.
- Build và production autoloader đã có trong Git. Không cần Node/Composer trên hosting; deploy vẫn chỉ qua script guard mapping khi Tùng yêu cầu và commit đã có trên origin/main.

## Deploy production — 2026-10-21

- Tùng yêu cầu deploy; working tree sạch và commit `906e703` đã khớp origin/main trước khi chạy script guard mapping. File PROJECT_SUMMARY.md giữ nguyên, được exclude riêng trong Git local theo yêu cầu bỏ qua.
- Đã dry-run rồi chạy đúng `deploy-thacotaihanoi.sh --go`; 4 asset build cũ bị thay bằng file hash mới. Không activate/deactivate plugin hoặc đổi option người dùng.
- Backup DB và bốn component lưu riêng ngoài public_html trên cùng hosting: `backups/tthn-20261021T071749Z/` (components.tar.gz 864 KB; database.sql 2,3 MB).
- **135/135 file deploy khớp SHA-256** với local; child active, kế thừa parent 0.1.2; plugin tiện ích 1.6.1 active đúng. Đã flush object cache; không có plugin LiteSpeed Cache để chạy lệnh purge page cache. HTML thông thường đã trả asset CSS mới.
- HTTP trang chủ, danh mục van, K200S: 200, CSS hash mới, không thấy lỗi PHP. Smoke browser production **18/18** ở 1440/1280/1100/1024/768/390: không tràn ngang, không console error hoặc ảnh đã tải bị hỏng; scripts tương ứng 12/11/21. Viewport đã reset.
- Plugin liên hệ đang inactive từ trước và giữ nguyên; dữ liệu/footer trên production được giữ nguyên. Không tạo đơn, gửi form/email hoặc tạo tài khoản thử trên production.
- `php -l` mặc định trên hosting gặp segmentation fault khi lint parent functions.php. `php -n -l` đạt cho cả năm file PHP runtime thay đổi; WP-CLI bootstrap và frontend bình thường. Chưa thay cấu hình ionCube/OPcache của hosting; không xác định cụ thể extension gây crash. Không phát hiện core dump mới ở gốc public_html.
- Bài viết THACO Linker T5.0-3.8 cũng đạt kiểm tra browser 1280px: CSS mới, không tràn ngang/ảnh lỗi/console error.
- Bản vá từ chối secret 2FA rỗng cũng được kiểm chứng chỉ đọc trên production. Advisory braces còn lại thuộc công cụ dev, trạng thái như phần dependency ở trên.
