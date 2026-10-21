/* TTHN1.9 / TTHN3.18 — Customizer: repeater (thêm / xoá / kéo thả từng dòng) cho “Chi nhánh & Hotline” và “Cam kết”
 *
 * Giá trị setting = JSON `[{"name":"CN Quận 7","tel":"0376.730.383"}, …]`. Mẫu JS này dựa trên
 * `customizer-blocks.js` (TTHN2.4) — cùng cách: gom dữ liệu từ DOM → ghi input ẩn → `wp.customize.set()`
 * để Customizer biết là “có thay đổi” và lưu đúng giá trị đã sắp thứ tự.
 */
(function ($) {
	'use strict';

	/** Gom các dòng trong DOM → JSON → input ẩn + setting của Customizer. */
	function sync($wrap) {
		var $input = $wrap.find('.tthn-branches__value');
		if (!$input.length) { return; }

		// Gom MỌI ô có `data-field` của dòng → object {tênKhóa: giá trị} (chi nhánh: name+tel; cam kết: label+icon).
		var rows = $wrap.find('.tthn-branches__list > .tthn-branch-row').map(function () {
			var row = {};
			$(this).find('[data-field]').each(function () {
				row[$(this).attr('data-field')] = String($(this).val() || '').trim();
			});
			return row;
		}).get();

		var json = JSON.stringify(rows);
		if ($input.val() === json) { return; }

		$input.val(json);

		var settingId = $input.attr('data-customize-setting-link');
		if (settingId && window.wp && wp.customize) {
			wp.customize(settingId).set(json);
		}
	}

	/** Thêm 1 dòng trống từ hàng mẫu ẩn. */
	function addRow($wrap) {
		var $tpl = $wrap.find('.tthn-branches__tpl .tthn-branch-row').first();
		if (!$tpl.length) { return; }

		var $row = $tpl.clone()
			.removeClass('tthn-branch-row--tpl')
			.removeAttr('hidden')
			.removeAttr('aria-hidden');

		$row.find('input[data-field]').val('');
		$row.find('select[data-field]').prop('selectedIndex', 0);
		$wrap.find('.tthn-branches__list').append($row);

		sync($wrap);
		$row.find('[data-field]').first().trigger('focus');
		$row.get(0).scrollIntoView({ block: 'nearest' });
	}

	$(function () {
		$('.tthn-branches').each(function () {
			var $wrap = $(this);
			if ($wrap.data('tthn-branches-ready')) { return; }
			$wrap.data('tthn-branches-ready', true);

			var $list = $wrap.find('.tthn-branches__list');
			if ($.fn.sortable) {
				$list.sortable({
					items: '> .tthn-branch-row',
					handle: '.tthn-branch-row__handle',
					axis: 'y',
					tolerance: 'pointer',
					cursor: 'grabbing',
					update: function () { sync($wrap); }
				});
			}

			// `input` = đồng bộ ngay khi gõ (không cần rời ô mới ăn), `change` phòng trình duyệt cũ.
			$wrap.on('input change', '[data-field]', function () { sync($wrap); });

			$wrap.on('click', '.tthn-branches__add', function (e) {
				e.preventDefault();
				addRow($wrap);
			});

			$wrap.on('click', '.tthn-branch-row__remove', function (e) {
				e.preventDefault();
				$(this).closest('.tthn-branch-row').remove();
				sync($wrap);
			});

			sync($wrap);
		});
	});
})(jQuery);
