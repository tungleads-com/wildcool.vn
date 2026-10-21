/**
 * TTHN3.16 / TTHN3.17 — "Sản phẩm đã xem": dải ngang cuối trang chi tiết SP (dưới "Sản phẩm tương tự").
 * Lưu tối đa 5 SP gần nhất ở localStorage (`tthn_recent`), hiện tối đa 4 SP khác SP đang xem.
 * Không có localStorage / chưa xem SP nào khác → khung vẫn ẩn.
 */
(function () {
	'use strict';

	var KEY = 'tthn_recent', SHOW = 4, KEEP = SHOW + 1; // + SP đang xem
	var box = document.querySelector('.tthn-recent');
	if (!box) { return; }

	var cur = { id: +box.dataset.id, t: box.dataset.title, u: box.dataset.url, i: box.dataset.img };
	var list = [];
	try { list = JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { list = []; }
	if (!Array.isArray(list)) { list = []; }

	// Chỉ nhận mục cùng domain (dữ liệu localStorage có thể bị sửa) — chặn URL lạ/`javascript:`.
	function sameOrigin(u) {
		try { return new URL(u, location.href).origin === location.origin; } catch (e) { return false; }
	}
	list = list.filter(function (x) { return x && x.id && x.id !== cur.id && sameOrigin(x.u) && sameOrigin(x.i); });

	var shown = list.slice(0, SHOW);
	try { localStorage.setItem(KEY, JSON.stringify([cur].concat(list).slice(0, KEEP))); } catch (e) { /* private mode: bỏ qua */ }
	if (!shown.length) { return; }

	var ul = box.querySelector('.tthn-recent__list');
	shown.forEach(function (x) {
		var li = document.createElement('li');
		var a = document.createElement('a');
		var img = document.createElement('img');
		var name = document.createElement('span');
		a.href = x.u;
		img.src = x.i; img.alt = ''; img.width = 64; img.height = 64; img.loading = 'lazy';
		name.textContent = x.t;
		a.appendChild(img); a.appendChild(name); li.appendChild(a); ul.appendChild(li);
	});
	box.hidden = false;
})();
