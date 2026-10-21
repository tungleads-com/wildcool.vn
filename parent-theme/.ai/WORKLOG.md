# WORKLOG — bàn giao công việc giữa các model

**Repo:** `tungleads-theme` (PARENT theme TLA Theme) · nhánh `main` · không có remote
**Lưu ý:** đây là repo parent dùng chung cho nhiều site khách — sửa ở đây ảnh hưởng mọi child theme.

> Chỉ dùng **2 model: `claude` (Claude Code) và `deepseek` (DeepSeek)** — **chạy tuần tự, không đồng thời**.
> **Không cần script, không cần cài gì** — chỉ đọc và sửa markdown.
> Luật chi tiết ở `CLAUDE.md` (Claude Code) và `AGENTS.md` (DeepSeek), mục "Phối hợp giữa các model".
> P-index của repo này: `P1`–`P7` — bảng nghĩa ở `CLAUDE.md`.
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
| 2026-09-13 19:45 | deepseek | Tạo worklog bàn giao + luật phối hợp model | `.ai/WORKLOG.md`, `CLAUDE.md`, `AGENTS.md` | xong |
| 2026-09-13 19:50 | deepseek | Chốt nhãn model chỉ còn `claude`/`deepseek` (bỏ codex/copilot) | như trên + 3 file child | xong |
| 2026-09-18 10:58 | deepseek | `fix(P2.3)` emoji: gỡ twemoji ở **wp-admin** (thêm `admin_init` vì `admin-filters.php` nạp sau `init` gắn lại hook) + bỏ `emoji_svg_url`=`false` (làm twemoji rơi về base jsdelivr **404** ⇒ ảnh vỡ). Đo: 4 màn admin + front-end `_wpemojiSettings` không còn, tiêm emoji vào DOM ⇒ 0 `<img>` | `src/Features/Performance.php`, `CHANGELOG.md`, `.ai/FEATURE_MAP.md` | xong |


| 2026-09-18 12:32 | deepseek | Rút `AGENTS.md` 9,9 KB → 1,6 KB (trước trùng **97,6%** với `CLAUDE.md`) + thêm hạn mức tài liệu & luật “chỉ TRỎ, không chép lại”. Không mất luật nào. | `AGENTS.md`, `.ai/WORKLOG.md` | xong |
| 2026-09-18 13:28 (giờ thật) | deepseek | ❌ **ĐÍNH CHÍNH luật §2** — thêm luật “SỰ THẬT = §1 + FEATURE_MAP (sửa tại chỗ) · LỊCH SỬ = §2 + archive (chỉ thêm, phải có nhãn `❌ đã …`)”. | `CLAUDE.md`, `.ai/WORKLOG.md` | xong |
| 2026-10-12 (giờ thật) | deepseek | **`fix(P2.2)` parent 0.1.0 → 0.1.1:** `Enqueue::enqueueEntry()` thôi enqueue JS rỗng của Vite (2 entry = 1 byte). Đo local 15 → 13 `<script src>`; `Base: v0.1.1` đã cập nhật ở child. | `Enqueue.php`, `style.css`, `CHANGELOG.md` | xong |
| 2026-10-12 (giờ thật #2) | deepseek | **DEPLOY PROD** `--go` (0 xoá): parent 0.1.1 + child preload + plugin v1.6.0. Prod: `?ver=0.1.1`, 12 `<script src>` (trước 14), md5 `style.css` khớp local, 0 lỗi PHP. | `deploy-thacotaihanoi.sh` | xong |
| 2026-10-21 | codex | Vá audit 1–6; npm 12→7 (braces chưa vá); regression/CI và UI 18/18 đạt. | security-fixes-2026-10-21.md; plugin; build; enqueue | xong local, chưa deploy |
| 2026-10-21 | codex | Push + deploy 906e703; backup trước deploy; SHA 135/135, UI prod 18/18 đạt; php -n lint đạt. | security-fixes-2026-10-21.md | đã deploy |
