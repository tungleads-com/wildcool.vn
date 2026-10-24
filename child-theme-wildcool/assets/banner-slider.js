/**
 * WCL2.13 — Banner slide trang chủ: cuộn ngang scroll-snap + nút ‹ › + chấm + tự chạy (data-autoplay = số giây, 0 = tắt).
 * Tạm dừng khi rê chuột/focus; tắt tự chạy nếu người dùng bật "giảm chuyển động".
 */
(function () {
	'use strict';

	var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	function init(root) {
		var track = root.querySelector('.wcl-banner__track');
		var slides = track.children;
		var n = slides.length;
		if (n < 2) { return; }

		var dots = root.querySelectorAll('.wcl-banner__dots button');
		var delay = (parseInt(root.getAttribute('data-autoplay'), 10) || 0) * 1000;
		var timer = null;

		function current() { return Math.round(track.scrollLeft / track.clientWidth); }

		function go(i) {
			i = (i + n) % n;
			track.scrollTo({ left: i * track.clientWidth, behavior: reduce ? 'auto' : 'smooth' });
		}

		function mark() {
			var c = current();
			for (var k = 0; k < dots.length; k++) { dots[k].classList.toggle('is-active', k === c); }
		}

		function stop() { if (timer) { clearInterval(timer); timer = null; } }
		function start() {
			stop();
			if (delay && !reduce) { timer = setInterval(function () { go(current() + 1); }, delay); }
		}

		root.querySelector('.wcl-banner__btn--prev').addEventListener('click', function () { go(current() - 1); });
		root.querySelector('.wcl-banner__btn--next').addEventListener('click', function () { go(current() + 1); });
		for (var k = 0; k < dots.length; k++) {
			dots[k].addEventListener('click', (function (i) { return function () { go(i); }; })(k));
		}
		track.addEventListener('scroll', mark, { passive: true });
		root.addEventListener('mouseenter', stop);
		root.addEventListener('mouseleave', start);
		root.addEventListener('focusin', stop);
		root.addEventListener('focusout', start);

		mark();
		start();
	}

	document.querySelectorAll('.wcl-banner').forEach(init);
})();
