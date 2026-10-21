# WORKLOG — plugin tiện ích

## §1 ĐANG LÀM (bàn giao — ghi đè mỗi phiên)

- **Model:** Codex — nhãn `[codex]` do Tùng duyệt.
- **XONG + DEPLOY PROD 2026-10-21:** commit `906e703` có trên origin/main trước deploy; parent 0.1.2, plugin 1.6.1.
- **Đo prod:** SHA-256 135/135; UI 18/18 ở 390–1440, tràn ngang 0, không console error.
- **Backup ngoài webroot:** tthn-20261021T071749Z; giữ nguyên DB/config và plugin đang tắt.
- **Còn lại:** braces chưa có bản vá upstream (7 package dev); PHP CLI lint mặc định crash, php -n lint và WordPress đạt.
- **Tiếp theo:** xem docs/security-fixes-2026-10-21.md; không tự đổi extension hosting.

## §2 NHẬT KÝ

| Ngày | Model | Việc | File | Trạng thái |
|---|---|---|---|---|
| 2026-10-21 | codex | Vá audit 1–6; npm 12→7 (braces chưa vá); regression/CI và UI 18/18 đạt. | security-fixes-2026-10-21.md; plugin; build; enqueue | xong local, chưa deploy |
| 2026-10-21 | codex | Push + deploy 906e703; backup trước deploy; SHA 135/135, UI prod 18/18 đạt; php -n lint đạt. | security-fixes-2026-10-21.md | đã deploy |
