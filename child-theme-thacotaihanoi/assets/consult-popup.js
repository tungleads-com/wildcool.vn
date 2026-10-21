/**
 * TTHN2.12 — Popup "Tư vấn": mọi link có `href` chứa `#popup-tu-van` (menu, nút hero, banner…) mở <dialog id="tthn-consult-pop">.
 * Cũng mở khi vào trang bằng URL có hash `#popup-tu-van`, hoặc `data-open` (sau khi gửi form: `?quote=ok|err&tlpi_pop=1`).
 * Đóng: nút ×, bấm ra ngoài hộp, Esc (do <dialog> lo).
 * Tự mở 1 LẦN DUY NHẤT cho khách mới sau 5 giây (cờ localStorage `tthn_consult_seen`; không có localStorage ⇒ không tự mở).
 */
(function () {
	'use strict';

	var box = document.getElementById('tthn-consult-pop');
	if (!box || !box.showModal) { return; }

	function open() { if (!box.open) { box.showModal(); } }

	if (box.hasAttribute('data-open') || location.hash === '#popup-tu-van') { open(); }

	try {
		if (!localStorage.getItem('tthn_consult_seen')) {
			setTimeout(function () {
				// Không chen ngang nếu khách đã mở popup nào (tư vấn / báo giá SP).
				if (document.querySelector('dialog[open]')) { return; }
				open();
				localStorage.setItem('tthn_consult_seen', '1');
			}, 5000);
		}
	} catch (err) { /* localStorage bị chặn: bỏ qua auto-open */ }

	document.addEventListener('click', function (e) {
		if (e.target.closest('a[href*="#popup-tu-van"]')) { e.preventDefault(); open(); return; }
		// Bấm vào lớp phủ (::backdrop) thì target chính là <dialog>.
		if (e.target === box || e.target.closest('[data-tthn-consult-close]')) { box.close(); }
	});
})();
