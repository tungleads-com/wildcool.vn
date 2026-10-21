# HARDENING PRODUCTION — việc phải làm trên HOSTING, không sửa được bằng code trong repo

Repo chỉ deploy **4 thư mục con** (`parent-theme/`, `child-theme-thacotaihanoi/`, `plugin-tien-ich/`,
`plugin-zalo/`) bằng `deploy-thacotaihanoi.sh`. Thư mục `docs/` **KHÔNG được đẩy lên production** ⇒ an toàn
để ghi quy trình + lệnh ở đây.

## 1. Code đã làm được (xong 2026-10-12)

| Việc | Ở đâu | Bật thế nào |
| :--- | :--- | :--- |
| Chặn dò tài khoản qua REST (`/wp-json/wp/v2/users`) | `plugin-tien-ich/includes/harden.php` (v1.6.0) | Settings → PL Tiện Ích → tab **Bảo mật** → “Bật bảo mật cơ bản” |
| Tắt XML-RPC (`xmlrpc.php` 403, gỡ `X-Pingback` + EditURI) | như trên | như trên (checkbox riêng) |
| Ẩn `/author/…` + `?author=` với khách (404) | như trên | checkbox riêng — chỉ bật nếu site KHÔNG cần trang tác giả cho SEO |
| Cổng vào quản trị riêng + ẩn `wp-admin`/`wp-login.php` | `plugin-tien-ich/includes/login-path.php` (v1.1.0) | Settings → PL Tiện Ích → tab **Bảo mật** (cần permalink đẹp) |
| 2FA (TOTP) cho tài khoản quản trị | `plugin-tien-ich/includes/two-factor.php` (v1.2.0) | cùng tab, chọn vai trò bắt buộc |

## 2. Việc CHỈ LÀM ĐƯỢC ở hosting (ưu tiên 2.1 → 2.3)

### 2.1. `.htaccess` — security header + chặn file rác

Dán vào `.htaccess` của `public_html` (Apache/LiteSpeed đọc; **backup file trước khi sửa**):

```apache
# --- Bảo mật cơ bản (đo 2026-10-12: production KHÔNG có header nào ngoài server/alt-svc) ---
<IfModule mod_headers.c>
  Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains"
  Header always set X-Content-Type-Options "nosniff"
  Header always set X-Frame-Options "SAMEORIGIN"
  Header always set Referrer-Policy "strict-origin-when-cross-origin"
  Header always set Permissions-Policy "geolocation=(), microphone=(), camera=()"
</IfModule>

# --- File rác của WordPress core (đo: /readme.html = 200 ⇒ lộ phiên bản) ---
<FilesMatch "^(readme\.html|license\.txt|wp-config-sample\.php)$">
  Require all denied
</FilesMatch>

# --- XML-RPC: chặn ở tầng web (plugin cũng chặn khi bật "Bảo mật cơ bản") ---
<Files "xmlrpc.php">
  Require all denied
</Files>
```

> ⚠️ **Không** thêm header nếu host/LiteSpeed đã set (tránh trùng). Kiểm bằng lệnh ở §4.
> ⚠️ Rate-limit `/wp-login.php` (số lần sai) thường do LiteSpeed/Imunify làm; nếu host không có thì
> **cổng đăng nhập riêng + 2FA** ở §1 là đủ chặn phần lớn bot.

### 2.2. LiteSpeed Cache — page cache + minify (số đo 2026-10-12)

| Setting | Trạng thái đo được | Cần |
| :--- | :--- | :--- |
| **Page cache** (guest HTML) | TTFB `/` = **0.45–0.55 s** × 3 lần đo, response **không** có `x-litespeed-cache` | BẬT — đòn tối ưu lớn nhất |
| **CSS/JS minify + combine** | `thacotaihanoi.css` tải về **209 948 byte** (nguyên comment + xuống dòng) | BẬT LiteSpeed → Page Optimization (brotli đã có: 210 KB → 47 KB) |
| **Image optimization / WebP** | hero `xe-tai-kia.jpg` = **189 KB JPEG**, markup vẫn `.jpg` | BẬT, hoặc thay ảnh WebP khi upload (~40 KB) |

### 2.3. Cấu hình nằm trong DB (không version hoá)

Customizer (`theme_mod`) + option plugin (`tlpi_*`) **không nằm trong git** ⇒ local/prod dễ lệch, mất DB là mất
cấu hình. Trước mỗi lần chạy script dữ liệu lớn, xuất lại:

```bash
for o in tlpi_form tlpi_smtp tlpi_toc tlpi_login tlpi_2fa tlpi_harden tlpi_tracking_ids; do
  wp option get "$o" --format=json > "backup/$o.json"
done
wp theme mod list --format=json > backup/theme-mods.json
```

> `backup/` chứa ID tracking + bí mật ⇒ **KHÔNG commit**, giữ ngoài repo.

### 2.4. ⚠️ Sau khi deploy FILE PHP MỚI — OPcache có thể chạy code CŨ

Đo local 2026-10-12 (thêm `includes/harden.php` + `require` trong file plugin chính): dù `opcache.validate_timestamps=On`,
`opcache.revalidate_freq=2`, các request HTTP vẫn chạy **code cũ** (users = 200, xmlrpc = 200, EditURI còn nguyên) cho tới khi
`docker compose restart web`. WP-CLI (`wp eval`) thấy code mới ngay, nên **kiểm bằng `wp eval` là KHÔNG đủ**.

Trên production: sau khi deploy, **purge cache + restart PHP** (LiteSpeed → Toolbox → *Restart*, hoặc đợi hết TTL của OPcache;
host dùng `opcache.validate_timestamps=0` thì BẮT BUỘC restart), rồi mới kiểm bằng lệnh §4. Nếu host không cho restart PHP:
xoá/đổi tên thư mục plugin rồi cài lại cũng đủ để OPcache nạp lại file.

## 3. Script trong `docs/` đang THIẾU (phải khôi phục)


Nhiều chỗ trong repo trỏ tới các file **chưa từng** được commit (`git ls-files 'docs/*'` = **0**) — mất `docs/`
nghĩa là mất luôn quy trình đo + script migrate production:

| File được nhắc tới | Nhắc ở đâu | Việc |
| :--- | :--- | :--- |
| `docs/measure/*.mjs` (toc, tracking, maint, emoji, 2fa, login-path, smoke) | `plugin-tien-ich/README.md` (10+ dòng) | Script Playwright đo UI trước/sau |
| `docs/measure/README.md` | `child-theme-thacotaihanoi/.github/skills/tthn-ui-verify` + `CLAUDE.md` | Bảng ý nghĩa từng script |
| `docs/prod-migrate-plugin-prefix.php` | `plugin-tien-ich/README.md`, docblock `pl-tien-ich-tungleads.php` | Đổi option `tlthn_*` → `tlpi_*` + meta `_tlthn_spec_*` → `_tlpi_spec_*` |
| `docs/prod-migrate-branches.php` | `plugin-tien-ich/README.md`, `child functions.php` | Chuyển chi nhánh từ option cũ sang `theme_mod` |
| `docs/prod-open-product-reviews.php` | `plugin-tien-ich/README.md` | Mở `comment_status` cho toàn bộ sản phẩm |
| `docs/prod-import-plugin-options.php` | `plugin-tien-ich/README.md` | Nạp option dạng MẢNG (không phải chuỗi JSON) |

**Khi thêm script mới:** tạo `docs/measure/` (script đo) hoặc `docs/prod-*.php` (chạy trên production, **luôn có
dry-run trước**) rồi cập nhật bảng này.

## 4. Lệnh kiểm chứng (sau mỗi lần siết bảo mật / deploy)

```bash
# Bảo mật — mong đợi: users 404 · xmlrpc 403 · readme 403 · wp-login theo cấu hình cổng riêng
for u in /wp-json/wp/v2/users /xmlrpc.php /readme.html /wp-login.php; do
  echo "$(curl -s -o /dev/null -w '%{http_code}' https://thacotaihanoi.vn$u)  $u"
done

# Security header — phải thấy strict-transport / x-content-type / referrer-policy
curl -s -D - -o /dev/null https://thacotaihanoi.vn/ | grep -iE 'strict-transport|x-content-type|referrer-policy|permissions-policy|x-frame'

# Hiệu năng — sau khi bật page cache: TTFB nên < 0.25s · sau minify: CSS < 140 KB
curl -s -o /dev/null -w 'ttfb=%{time_starttransfer} size=%{size_download}\n' https://thacotaihanoi.vn/
curl -s -o /dev/null -w 'css=%{size_download}\n' https://thacotaihanoi.vn/wp-content/themes/tungleads-theme-thacotaihanoi/assets/thacotaihanoi.css

# Ảnh LCP — nên < 100 KB sau khi tối ưu/đổi WebP
curl -s -o /dev/null -w 'hero=%{size_download} type=%{content_type}\n' "$(curl -s https://thacotaihanoi.vn/ | grep -oE 'tthn-hero-bg\"[^>]*src=\"[^\"]+' | head -1 | sed 's/.*src=\"//')"

# Sau khi đổi theme/plugin: purge cache rồi kiểm lại HTML (bài học 2026-09-24)
# wp eval 'do_action("litespeed_purge_all")'
```

## 5. Còn lại (chưa xử lý — cần Tùng quyết)

- Đổi `user_nicename`/tên hiển thị tài khoản quản trị khỏi chữ “admin”.
- Bật **cổng đăng nhập riêng** (v1.1.0 — code đã có) + bookmark URL mới.
- Bật **2FA** cho tài khoản quản trị.
- Xét bật luôn mục **“Ẩn trang tác giả với khách”** của `tlpi_harden`: đo local (Rank Math đang chạy) `sitemap_index.xml`
  **KHÔNG** có `author-sitemap` ⇒ site không dùng trang tác giả, chặn sẽ không mâu thuẫn SEO.
- Ảnh hero: thay bằng **WebP (~40 KB)**; hero đã có `<link rel=preload>` từ child theme (TTHN2.1, 2026-10-12).
