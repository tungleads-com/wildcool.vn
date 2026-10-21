/**
 * WCL3.3 — Popup "Đặt hàng nhanh".
 * Nút mở: `.wcl-buynow[data-wcl-quick-order]`; gửi AJAX tới handler ở plugin
 * `pl-tien-ich-tungleads` (action `tlpi_quick_order`) để tạo đơn WooCommerce thật.
 * JS tắt → nút vẫn là link `tel:` (progressive enhancement).
 * Config từ PHP: `window.wclQuickOrder` (wp_localize_script).
 */
(function () {
	'use strict';

	var cfg = window.wclQuickOrder;
	if (!cfg) { return; }

	var lastFocus = null;
	// Đang chờ chuyển trang (đặt hàng xong) → giữ nút khoá để khách không bấm tạo đơn trùng.
	var redirecting = false;

	function modal() {
		return document.getElementById('wcl-quick-order');
	}

	function open(trigger) {
		var box = modal();
		if (!box) { return; }
		lastFocus = trigger || null;
		box.hidden = false;
		document.body.classList.add('wcl-qo-open');
		var first = box.querySelector('input[name="name"]');
		if (first) { first.focus(); }
	}

	function close() {
		var box = modal();
		if (!box) { return; }
		box.hidden = true;
		document.body.classList.remove('wcl-qo-open');
		if (lastFocus && typeof lastFocus.focus === 'function') { lastFocus.focus(); }
	}

	function setMsg(text, isError) {
		var box = modal();
		var msg = box ? box.querySelector('.wcl-quick-order__msg') : null;
		if (!msg) { return; }
		msg.textContent = text || '';
		msg.classList.toggle('is-error', !!isError);
		msg.classList.toggle('is-ok', !isError && !!text);
	}

	function submitForm(form) {
		var submit = form.querySelector('.wcl-quick-order__submit');
		if (!submit || submit.disabled) { return; }

		submit.disabled = true;
		setMsg(cfg.i18n.sending, false);

		fetch(cfg.ajaxUrl, {
			method: 'POST',
			body: new FormData(form),
			credentials: 'same-origin'
		})
			.then(function (res) { return res.json(); })
			.then(function (res) {
				if (res && res.success) {
					form.reset();
					setMsg((res.data && res.data.message) || '', false);
					var url = res.data && res.data.redirect;
					if (url) {
						// WCL3.3 — đặt thành công → chuyển sang trang hoàn tất đơn (WCL3.6) như luồng checkout.
						// Giữ thông báo ~0,8s cho khách kịp thấy rồi mới rời trang.
						redirecting = true;
						window.setTimeout(function () { window.location.assign(url); }, 800);
					} else {
						window.setTimeout(close, 4000);
					}
				} else {
					setMsg((res && res.data && res.data.message) || cfg.i18n.error, true);
				}
			})
			.catch(function () { setMsg(cfg.i18n.error, true); })
			.then(function () { if (!redirecting) { submit.disabled = false; } });
	}

	/* Uỷ quyền sự kiện ở `document`: không phụ thuộc thứ tự in markup/script ở footer. */
	document.addEventListener('click', function (e) {
		if (!e.target || typeof e.target.closest !== 'function') { return; }

		var trigger = e.target.closest('[data-wcl-quick-order]');
		if (trigger) {
			e.preventDefault();
			open(trigger);
			return;
		}
		if (e.target.closest('[data-wcl-qo-close]')) {
			e.preventDefault();
			close();
		}
	});

	document.addEventListener('submit', function (e) {
		var form = e.target;
		if (!form || typeof form.matches !== 'function' || !form.matches('[data-wcl-qo-form]')) {
			return;
		}
		e.preventDefault();
		submitForm(form);
	});

	document.addEventListener('keydown', function (e) {
		var box = modal();
		if ('Escape' === e.key && box && !box.hidden) { close(); }
	});
})();
