/* TTHN3.1 — thanh kéo khoảng giá 2 đầu: cập nhật nhãn + đoạn tô khi kéo, thả tay thì tự lọc.
   Đầu mút (min/max mặc định) KHÔNG gửi tham số → URL sạch. Quy tắc nhãn khớp `tthn_price_label()` (PHP). */
(function () {
	'use strict';
	var form = document.querySelector('.tthn-price-range');
	if (!form) { return; }

	var min = +form.dataset.min, max = +form.dataset.max, step = +form.dataset.step;
	var slider = form.querySelector('.tthn-price-range__slider');
	var lo = form.querySelector('[name="min_price"]');
	var hi = form.querySelector('[name="max_price"]');
	var out = form.querySelector('.tthn-price-range__value');

	function fmt(v) {
		if (v >= 1e9) { return (Math.round(v / 1e7) / 100).toString().replace('.', ',') + ' tỷ'; }
		return Math.round(v / 1e6).toLocaleString('vi-VN') + ' triệu';
	}

	function sync(changed) {
		var a = +lo.value, b = +hi.value;
		// Không cho 2 nút vượt nhau: nút đang kéo bị chặn tại nút kia.
		if (a > b) { if (changed === lo) { lo.value = a = b; } else { hi.value = b = a; } }
		slider.style.setProperty('--lo', ((a - min) / (max - min) * 100) + '%');
		slider.style.setProperty('--hi', ((b - min) / (max - min) * 100) + '%');
		out.textContent = fmt(a) + ' – ' + fmt(b);
	}

	[lo, hi].forEach(function (el) {
		el.addEventListener('input', function () { sync(el); });
		el.addEventListener('change', function () {
			sync(el);
			// Đầu mút = không lọc → bỏ tham số để URL sạch (input disabled không được gửi).
			lo.disabled = (+lo.value === min);
			hi.disabled = (+hi.value === max);
			form.submit();
		});
	});
})();
