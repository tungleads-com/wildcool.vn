# WORKLOG — bàn giao công việc giữa các model

**Repo:** `tungleads-theme-thacotaihanoi` (child theme thacotaihanoi.vn) · nhánh `main` · **không có remote** (Tùng chốt 2026-09-14: dự án không dùng remote — đừng đề xuất push)
**Parent:** `tungleads-theme` (pin version bằng git tag, xem dòng `Base:` trong `README.md`)

> Chỉ dùng **2 model: `claude` (Claude Code) và `deepseek` (DeepSeek)** — **chạy tuần tự, không đồng thời**.
> **Không cần script, không cần cài gì** — chỉ đọc và sửa markdown.
> Luật chi tiết + bảng số TTHN ở **`CLAUDE.md`** (nguồn duy nhất); `AGENTS.md` chỉ là bản tóm tắt bắt buộc (cấu trúc Tùng chốt 2026-09-15).
> P-index của repo này dùng tiền tố **`TTHN`** (`TTHN1`–`TTHN5`) — bảng nghĩa ở `CLAUDE.md`.
>
> 1. **Đầu phiên:** đọc `§1 ĐANG LÀM` + 10 dòng cuối của `§2`.
> 2. **Bắt đầu việc:** cập nhật `§1` (model, việc, file sẽ chạm, trạng thái).
> 3. **Hết việc/phiên:** cập nhật lại `§1` (xong / dang dở + việc tiếp theo) rồi ghi 1 dòng vào `§2`.

> 4. `§1` **ghi đè** (chỉ giữ khối mới nhất) · `§2` **chỉ ghi thêm**, không sửa dòng cũ.

---

## §1 ĐANG LÀM (bàn giao — ghi đè mỗi phiên)

- **Model:** Codex — nhãn `[codex]` do Tùng duyệt.
- **XONG + DEPLOY PROD 2026-10-21:** commit `906e703` có trên origin/main trước deploy; parent 0.1.2, plugin 1.6.1.
- **Đo prod:** SHA-256 135/135; UI 18/18 ở 390–1440, tràn ngang 0, không console error.
- **Backup ngoài webroot:** tthn-20261021T071749Z; giữ nguyên DB/config và plugin đang tắt.
- **Còn lại:** braces chưa có bản vá upstream (7 package dev); PHP CLI lint mặc định crash, php -n lint và WordPress đạt.
- **Tiếp theo:** xem docs/security-fixes-2026-10-21.md; không tự đổi extension hosting.

## §2 NHẬT KÝ (chỉ ghi thêm, mới nhất ở dưới)

| Thời gian | Model | Việc đã làm | File chính | Trạng thái |
|---|---|---|---|---|

> 📦 **Rotate 2026-09-18:** 144 dòng cũ (trước 2026-09-13 19:45) đã chuyển **nguyên văn** sang `.ai/WORKLOG-archive-2026-Q3.md`. §2 chỉ giữ **≤20 dòng gần nhất** (luật ở `AGENTS.md`). Tra việc cũ: `grep -n "<khoá>" .ai/WORKLOG-archive-2026-Q3.md` **Rút gọn 2026-09-18:** 20 dòng đang giữ đã viết lại ≤ 300 ký tự/dòng; bản ĐẦY ĐỦ ở `.ai/FEATURE_MAP.md` §“§2 GỐC”.

| 2026-09-17 16:13 (giờ thật) | cline | **BÀN GIAO DEPLOY CHO PHIÊN SAU (Claude) + 2 bug bắt được khi test** (Tùng: *“Claude hiện không biết các thay đổi mới nhất của bạn để push lên product… *(xem FEATURE_MAP §2 GỐC)* | `deploy-thacotaihanoi.sh`, `docs/prod-import-plugin-options.p | ✅ |
| 2026-09-17 21:59 (giờ thật) | cline | **PLUGIN v1.1.0 — TÍNH NĂNG 1/2: ĐỔI ĐƯỜNG DẪN ĐĂNG NHẬP (ẩn wp-admin)** (Tùng: *“Tiếp tục thêm cho tôi chức năng thay đổi đường dẫn mặc định của admi… *(xem FEATURE_MAP §2 GỐC)* | plugin: `includes/login-path.php` (**mới**), `pl-tien-i | ✅ |
| 2026-09-17 23:31 (giờ thật) | cline | **PLUGIN v1.2.0 — TÍNH NĂNG 2/2: XÁC MINH 2 LỚP (2FA) BẰNG APP XÁC THỰC (TOTP)** (Tùng chốt phương án **B — app xác thực**, không dùng email). **Code:… *(xem FEATURE_MAP §2 GỐC)* | plugin: `includes/two-factor.php` (**mới**), `pl-tien-i | ✅ |
| 2026-09-18 07:59 (giờ thật) | cline | **CHILD THEME TTHN3.12 — Ô “MIÊU TẢ” CỦA DANH MỤC SẢN PHẨM THÀNH TRÌNH SOẠN THẢO ĐẦY ĐỦ (như trang thêm bài viết)** (Tùng yêu cầu). **Code:** `inc/admin… *(xem FEATURE_MAP §2 GỐC)* | child: `inc/admin-editor.php` (**mới**), `assets/admin- | ✅ |
| 2026-09-18 08:06 (giờ thật) | cline | **CSS (làn A) — icon khối “Thông số kỹ thuật” `.tthn-spec__ic` 40×40 → 30×30** (Tùng yêu cầu, chỉ đổi kích thước). `assets/thacotaihanoi.css` dòng 1651. **Đo… *(xem FEATURE_MAP §2 GỐC)* | child: `assets/thacotaihanoi.css` | ✅ |
| 2026-09-18 10:48 (giờ thật) | cline | **PLUGIN — XOÁ EMOJI `⚠️` KHỎI 2 CHUỖI SETTINGS (ảnh vỡ Twemoji jsdelivr)** (Tùng: *“Xoá đường dẫn icon https://cdn.jsdelivr.net/gh/jdecked/twemoji@17… *(xem FEATURE_MAP §2 GỐC)* | plugin: `includes/login-path.php`, `README.md`; child:  | ✅ |
| 2026-09-18 10:58 (giờ thật) | cline | **THEME CHA `tungleads-theme` — FIX GỐC RỄ ẢNH VỠ EMOJI TWEMOJI (P2.3)** (Tùng chốt phương án **A: sửa ở theme cha**). `src/Features/Performance.php`:… *(xem FEATURE_MAP §2 GỐC)* | parent: `src/Features/Performance.php`, `CHANGELOG.md`, | ✅ |
| 2026-09-18 11:56 (giờ thật) | cline | **CSS (làn A) — `.tthn-contact-btn` thêm `padding: 10px`** (Tùng yêu cầu; rule này TRƯỚC ĐÓ không có padding, dùng `height: 48px` + flex center). `asset… *(xem FEATURE_MAP §2 GỐC)* | child: `assets/thacotaihanoi.css` | ✅ |
































| 2026-09-18 12:20 (giờ thật) | cline | **Tối ưu tài liệu: `CLAUDE.md` → CHỈ MỤC TTHN** (113,9 KB → 6,9 KB, -94%); chi tiết dồn về FEATURE_MAP; thêm hạn mức chống phình ở AGENTS.md. Chi tiết: FEATURE_MAP `### Tối ưu tài liệu 2026-09-18`. | `CLAUDE.md`, `AGENTS.md`, FEATURE_MAP, WORKLOG | ✅ |
| 2026-09-18 12:50 (giờ thật) | cline | **Rotate §2** (144 dòng cũ → `.ai/WORKLOG-archive-2026-Q3.md`, nguyên văn; §2 còn 20 dòng) + **tách 4 hàng TTHN > 3 KB** trong FEATURE_MAP xuống mục `### TTHNx.y`. | WORKLOG · archive · FEATURE_MAP · AGENTS | ✅ |
| 2026-09-18 13:25 (giờ thật) | cline | ❌ **ĐÍNH CHÍNH luật §2**: SỰ THẬT = §1 + FEATURE_MAP (sửa tại chỗ) · LỊCH SỬ = §2 + archive (chỉ thêm + phải dán nhãn đính chính); đã dán nhãn 13 dòng cũ. | AGENTS, WORKLOG, archive, plugin README | ✅ |

| 2026-09-18 14:10 (giờ thật) | cline | **Ngoài repo:** áp 6 chỉnh sửa vào chuẩn cấu trúc dự án `~/.claude/docs/project-structure-standard.md` (bản 18b) — khối tool tự sinh = **config-first**, tag `[FE]/[BE]/[DB]`, ngân sách ≤6k token/phiên, mục nhiều repo, cấm | ngoài repo | ✅ |
| 2026-09-18 20:55 (giờ thật) | cline | ❌ **ĐÍNH CHÍNH cấu trúc**: repo này giờ là **MONOREPO** (`parent-theme/` `plugin-tien-ich/` `plugin-zalo/`) — hết 4 repo riêng; local cần 4 bind mount (thiếu ⇒ `theme_no_stylesheet`); kèm fix fatal autoloader parent + deploy script trỏ thư mục con. | `AGENTS.md`/`CLAUDE.md` gốc, `docker-compose.yml`, `deploy-thacotaihanoi.sh` | ✅ |
| 2026-09-24 (giờ thật) | cline | ❌ **ĐÍNH CHÍNH TTHN1.3 — ghi công chân trang: bỏ gạch chân tên miền + link thêm `nofollow`.** Đo 1440/768/390: `underline`→`none`, tràn ngang 0, 0 notice. Chi tiết ở FEATURE_MAP `### TTHN1.3`. | `footer.php`, `assets/thacotaihanoi.css`, FEATURE_MAP | ✅ |
| 2026-09-24 (giờ thật #2) | cline | **DEPLOY PROD (TTHN1.3):** dry-run → `./deploy-thacotaihanoi.sh --go`, đẩy 2 file (`footer.php`, `thacotaihanoi.css`), 0 xoá; prod khớp local md5 **2/2**; Playwright prod 1440/390: `underline`→`none`, `nofollow`, tràn ngang 0. Commit `2c67e5b`. | `deploy-thacotaihanoi.sh` | ✅ |


| 2026-09-24 (giờ thật #3) | cline | **Đổi CHỮ link ghi công: tungleads.com → Tùng Lê Ads** (href giữ nguyên) + **deploy prod + purge LiteSpeed**; prod khớp md5; đo local+prod: "Thiết kế bởi: Tùng Lê Ads", rect 94,84→76,53px, không gạch chân, tràn ngang 0, commit `6cc6cea`. | `footer.php` | ✅ |
| 2026-10-12 (giờ thật) | cline | **TTHN2.1** preload hero (LCP) + parent **0.1.1** (bỏ JS rỗng của Vite) + **CI ở GỐC repo** + `docs/prod-hardening.md` + plugin **v1.6.0** `harden.php` (REST users · XML-RPC · author). | `functions.php`, README, CLAUDE, FEATURE_MAP | ✅ |
| 2026-10-12 (giờ thật #2) | cline | **PUSH + DEPLOY PROD:** push `28cc85b`; `deploy-thacotaihanoi.sh --go` (0 xoá) đẩy 1 child + 4 parent + 2 plugin. Playwright prod: preload `initiator=link`, A/B **LCP 804 → 624ms**, 0 lỗi console, tràn ngang 0. | `deploy-thacotaihanoi.sh` | ✅ |
| 2026-10-21 | codex | Vá audit 1–6; npm 12→7 (braces chưa vá); regression/CI và UI 18/18 đạt. | security-fixes-2026-10-21.md; plugin; build; enqueue | xong local, chưa deploy |
| 2026-10-21 | codex | Push + deploy 906e703; backup trước deploy; SHA 135/135, UI prod 18/18 đạt; php -n lint đạt. | security-fixes-2026-10-21.md | đã deploy |
