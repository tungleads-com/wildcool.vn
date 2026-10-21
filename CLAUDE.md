# TLA-Theme-Wordpress — CHỈ MỤC monorepo (thacotaihanoi.vn)

**1 repo = 4 phần** (trước 2026-09-18 là các repo riêng ⇒ đã gộp bằng `git subtree`). **Luật làm việc: `AGENTS.md` cùng thư mục** (đọc trước khi code).

| Cần sửa gì | Mở thư mục | Luật của phần | Chi tiết tính năng |
| :--- | :--- | :--- | :--- |
| Skin/UI/trang của thacotaihanoi.vn | `child-theme-thacotaihanoi/` | `child-theme-thacotaihanoi/AGENTS.md` | `child-theme-thacotaihanoi/.ai/FEATURE_MAP.md` → `### TTHNx.y` |
| Nền tảng dùng chung nhiều site | `parent-theme/` | `parent-theme/AGENTS.md` + `CLAUDE.md` | `parent-theme/.ai/FEATURE_MAP.md` → `Pn.m` |
| Tracking · bảo trì · mục lục · 2FA · editor danh mục · đặt hàng nhanh | `plugin-tien-ich/` | `plugin-tien-ich/README.md` | README plugin (mục “Hiện có”) |
| Widget nút liên hệ nổi | `plugin-zalo/` | `plugin-zalo/README.md` | README plugin |
| Đẩy production | (gốc dự án, KHÔNG commit) | — | `./deploy-thacotaihanoi.sh` (checklist A–D in cuối script, mặc định dry-run) |

**⚠️ 2 điều dễ vỡ (đã dính):**
1. Child theme **không chạy** nếu thiếu parent theme (lỗi `parent theme missing`).
2. **Gốc monorepo không phải theme** (không có `style.css`) ⇒ phải trỏ WordPress vào `child-theme-thacotaihanoi/`:
   *local* = 4 bind mount trong `docker-compose.yml` (thiếu ⇒ WP báo `theme_no_stylesheet`) · *production* = rsync thư mục con trong script deploy.

**Chuẩn chung:** `~/.claude/docs/project-structure-standard.md` **v1.0** — CHANGELOG cùng thư mục.
