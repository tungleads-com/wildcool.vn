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
