/**
 * TTHN3.15 — Popup "Yêu cầu báo giá" ở trang chi tiết SP, dùng <dialog> gốc của trình duyệt
 * (tự lo lớp phủ, Esc, khoá tab/focus, trả focus). Mở: `[data-tthn-quote-open]` (link về form trang chủ khi JS tắt);
 * đóng: nút × hoặc bấm ra ngoài hộp. `data-open` (sau khi gửi form, ?quote=ok|err) = mở sẵn để hiện thông báo.
 */
(function () {
	'use strict';

	var box = document.getElementById('tthn-quote-pop');
	if (!box || !box.showModal) { return; }

	if (box.hasAttribute('data-open')) { box.showModal(); }

	document.addEventListener('click', function (e) {
		if (e.target.closest('[data-tthn-quote-open]')) { e.preventDefault(); box.showModal(); return; }
		// Bấm vào lớp phủ (::backdrop) thì target chính là <dialog>.
		if (e.target === box || e.target.closest('[data-tthn-quote-close]')) { box.close(); }
	});
})();
