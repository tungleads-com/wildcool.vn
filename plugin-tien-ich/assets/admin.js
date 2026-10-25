/* PL Tiện Ích — tab, trình sửa trường form, gửi email thử (v1.3.0). Không phụ thuộc gì ngoài jQuery + jQuery UI Sortable của WordPress. */
(function ($) {
	'use strict';

	/* ---- Tab: 1 <form> duy nhất nên panel ẩn vẫn được gửi đi khi Lưu; nhớ tab bằng #hash ---- */
	function showTab(id) {
		var $p = $('.tlpi-tabpanel[data-tab="' + id + '"]');
		if (!$p.length) { id = $('.tlpi-tabpanel').first().data('tab'); }
		$('.tlpi-tabpanel').removeClass('is-active').filter('[data-tab="' + id + '"]').addClass('is-active');
		$('.tlpi-tabs .nav-tab').removeClass('nav-tab-active').filter('[data-tab="' + id + '"]').addClass('nav-tab-active');
	}
	$(function () {
		if (!$('.tlpi-tabs').length) { return; }
		showTab((location.hash || '').replace('#tab-', ''));
		$('.tlpi-tabs').on('click', '.nav-tab', function (e) {
			e.preventDefault();
			var id = $(this).data('tab');
			showTab(id);
			history.replaceState(null, '', '#tab-' + id);
		});
		// Sau khi Lưu, WordPress quay về ?settings-updated=true → giữ tab đang xem bằng sessionStorage.
		$('form[action="options.php"]').on('submit', function () {
			try { sessionStorage.setItem('tlpi_tab', $('.tlpi-tabs .nav-tab-active').data('tab') || ''); } catch (err) { /* private mode */ }
		});
		if (!location.hash) {
			try { var t = sessionStorage.getItem('tlpi_tab'); if (t) { showTab(t); sessionStorage.removeItem('tlpi_tab'); } } catch (err) { /* private mode */ }
		}
	});

	/* ---- Trình sửa dòng (kéo thả · xoá · thêm từ <template>): dùng cho trường form + trường thông số SP ----
	   Chỉ số duy nhất theo thời gian: thứ tự lưu = thứ tự trong DOM (PHP giữ đúng thứ tự gửi lên). */
	function repeater(listSel, rowSel, addSel, tplSel, onRow) {
		var $list = $(listSel);
		if (!$list.length) { return; }
		if ($.fn.sortable) {
			$list.sortable({ items: '> ' + rowSel, handle: '.tlpi-frow__handle', axis: 'y', tolerance: 'pointer', cursor: 'grabbing' });
		}
		$list.on('click', '.tlpi-frow__remove', function (e) { e.preventDefault(); $(this).closest(rowSel).remove(); });
		$(addSel).on('click', function (e) {
			e.preventDefault();
			var $r = $($(tplSel).html().replace(/__i__/g, 'n' + Date.now())).appendTo($list);
			if (onRow) { onRow($r); }
			$r.find('input[type=text]').first().trigger('focus');
		});
		if (onRow) { $list.find(rowSel).each(function () { onRow($(this)); }); }
	}
	function syncRow($r) { $r.toggleClass('is-select', $r.find('.tlpi-frow__type').val() === 'select'); }
	$(function () {
		repeater('.tlpi-flist', '.tlpi-frow', '.tlpi-fadd', '#tlpi-frow-tpl', syncRow);
		$('.tlpi-flist').on('change', '.tlpi-frow__type', function () { syncRow($(this).closest('.tlpi-frow')); });
		repeater('.tlpi-slist', '.tlpi-srow', '.tlpi-sadd', '#tlpi-srow-tpl');
	});

	/* ---- Chọn icon cho trường thông số SP: hộp thoại lưới icon + ô tìm kiếm (dữ liệu từ <script id="tlpi-icons-data">) ---- */
	$(function () {
		var $data = $('#tlpi-icons-data');
		if (!$data.length) { return; }
		var icons = JSON.parse($data.text() || '{}'), $target = null, $box = null;
		function svg(inner, size) {
			return '<svg width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + inner + '</svg>';
		}
		function build() {
			var h = '<div class="tlpi-ipick__panel" role="dialog" aria-modal="true"><div class="tlpi-ipick__bar">' +
				'<input type="search" class="tlpi-ipick__q" placeholder="Tìm icon (VD: nhiệt độ, điện, kích thước…)">' +
				'<button type="button" class="button tlpi-ipick__none">Bỏ icon</button>' +
				'<button type="button" class="button-link tlpi-ipick__close" aria-label="Đóng">&times;</button></div><div class="tlpi-ipick__grid">';
			Object.keys(icons).forEach(function (n) {
				h += '<button type="button" data-n="' + n + '" data-q="' + (icons[n][0] + ' ' + n).toLowerCase() + '" title="' + icons[n][0] + '">' + svg(icons[n][1], 26) + '</button>';
			});
			$box = $('<div class="tlpi-ipick" hidden>' + h + '</div></div></div>').appendTo('body');
		}
		function close() { $box.attr('hidden', true); $target = null; }
		function pick(name) {
			if (!$target) { return; }
			$target.find('.tlpi-srow__icon').val(name);
			$target.find('.tlpi-icon-btn').html(name ? svg(icons[name][1], 22) : '<span>+</span>');
			close();
		}
		$(document).on('click', '.tlpi-icon-btn', function (e) {
			e.preventDefault();
			if (!$box) { build(); }
			$target = $(this).closest('.tlpi-srow');
			$box.removeAttr('hidden').find('.tlpi-ipick__q').val('').trigger('input').trigger('focus');
		});
		$(document).on('input', '.tlpi-ipick__q', function () {
			var q = $.trim(this.value).toLowerCase();
			$box.find('.tlpi-ipick__grid button').each(function () { this.hidden = q !== '' && this.getAttribute('data-q').indexOf(q) < 0; });
		});
		$(document).on('click', '.tlpi-ipick__grid button', function () { pick(this.getAttribute('data-n')); });
		$(document).on('click', '.tlpi-ipick__none', function () { pick(''); });
		$(document).on('click', '.tlpi-ipick__close', close);
		$(document).on('click', '.tlpi-ipick', function (e) { if (e.target === this) { close(); } });
		$(document).on('keydown', function (e) { if (e.key === 'Escape' && $box && !$box[0].hidden) { close(); } });
	});

	/* ---- Gửi email thử ---- */
	$(function () {
		$('#tlpi-smtp-test').on('click', function () {
			var $b = $(this), $o = $('#tlpi-smtp-test-result').css('color', '').text('Đang gửi…');
			$b.prop('disabled', true);
			$.post(window.ajaxurl, { action: 'tlpi_smtp_test', nonce: $b.data('nonce'), to: $('#tlpi-smtp-test-to').val() })
				.done(function (r) { $o.css('color', r.success ? '#00a32a' : '#b32d2e').text(r.data || ''); })
				.fail(function () { $o.css('color', '#b32d2e').text('Không gọi được máy chủ.'); })
				.always(function () { $b.prop('disabled', false); });
		});
	});
})(jQuery);
