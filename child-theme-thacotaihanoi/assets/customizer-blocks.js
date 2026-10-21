/* TTHN2.4 + TTHN2.5 — Customizer: repeater "Thêm danh mục" (thêm/xoá/kéo thả khối) */
(function ($) {
	'use strict';

	function sync($wrap) {
		var $input = $wrap.find('.tthn-blocks__value');
		if (!$input.length) { return; }

		var rows = $wrap.find('.tthn-blocks__list > .tthn-block-row').map(function () {
			var $r = $(this);
			return {
				cat: String($r.find('[data-field="cat"]').val() || ''),
				title: String($r.find('[data-field="title"]').val() || ''),
				order: String($r.find('[data-field="order"]').val() || 'date-desc'),
				count: String($r.find('[data-field="count"]').val() || ''),
				layout: String($r.find('[data-field="layout"]').val() || ''),
				products: String($r.find('[data-field="products"]').val() || '')
			};
		}).get();

		// Đánh số lại "Khối N" theo thứ tự hiện tại
		$wrap.find('.tthn-blocks__list > .tthn-block-row').each(function (i) {
			$(this).find('.tthn-block-row__n').text(i + 1);
		});

		var json = JSON.stringify(rows);
		if ($input.val() === json) { return; }
		$input.val(json);

		var settingId = $input.attr('data-customize-setting-link');
		if (settingId && window.wp && wp.customize) {
			wp.customize(settingId).set(json);
		}
	}

	function addRow($wrap) {
		var $tpl = $wrap.find('.tthn-blocks__tpl .tthn-block-row').first();
		if (!$tpl.length) { return; }

		var $row = $tpl.clone()
			.removeClass('tthn-block-row--tpl')
			.removeAttr('hidden')
			.removeAttr('aria-hidden');

		$row.find('[data-field="title"]').val('');
		$wrap.find('.tthn-blocks__list').append($row);

		sync($wrap);
		$row.find('[data-field="cat"]').trigger('focus');
		$row.get(0).scrollIntoView({ block: 'nearest' });
	}

	/* ---------- TTHN2.7 — picker "Sản phẩm ưu tiên" (tải qua AJAX theo danh mục của khối) ---------- */

	function updateCount($row) {
		var ids = String($row.find('[data-field="products"]').val() || '').split(',').filter(Boolean);
		$row.find('.tthn-block-products__count').text('(' + ids.length + ')');
	}

	// Tick / kéo thả xong → gom ID ĐANG TICK theo thứ tự hiển thị vào input ẩn, rồi mới sync JSON
	function syncProducts($wrap, $row) {
		var ids = [];
		$row.find('.tthn-block-products__list > li').each(function () {
			var $li = $(this);
			if ($li.find('input[type=checkbox]').prop('checked')) { ids.push(String($li.data('id'))); }
		});
		$row.find('[data-field="products"]').val(ids.join(','));
		updateCount($row);
		sync($wrap);
	}

	function renderProducts($wrap, $row, items, chosen) {
		var $list = $row.find('.tthn-block-products__list').empty();
		var $status = $row.find('.tthn-block-products__status');

		if (!items.length) {
			$status.text((window.tthnBlocksData && tthnBlocksData.i18n.empty) || '').show();
			return;
		}
		$status.hide();

		items.forEach(function (item) {
			var $li = $('<li class="tthn-block-products__item"></li>').attr('data-id', item.id);
			var $label = $('<label class="tthn-block-products__label"><input type="checkbox"> <span></span></label>');
			$label.find('span').text(item.title + (item.outside ? ' (' + tthnBlocksData.i18n.outside + ')' : ''));
			if (chosen.indexOf(String(item.id)) !== -1) { $label.find('input[type=checkbox]').prop('checked', true); }
			$li.append($label).append('<span class="tthn-block-products__handle" aria-hidden="true">⋮⋮</span>');
			$list.append($li);
		});

		if ($.fn.sortable) {
			$list.sortable({
				items: '> li',
				handle: '.tthn-block-products__handle',
				axis: 'y',
				tolerance: 'pointer',
				update: function () { syncProducts($wrap, $row); }
			});
		}
		updateCount($row);
	}

	function loadProducts($wrap, $row) {
		var cat = String($row.find('[data-field="cat"]').val() || '');
		var $status = $row.find('.tthn-block-products__status');

		if (!cat || !window.tthnBlocksData) {
			$row.find('.tthn-block-products__list').empty();
			$status.text((window.tthnBlocksData && tthnBlocksData.i18n.pickCat) || '').show();
			return;
		}

		$status.text(tthnBlocksData.i18n.loading).show();
		$.post(tthnBlocksData.ajaxUrl, {
			action: 'tthn_block_products',
			nonce: tthnBlocksData.nonce,
			cat: cat,
			order: String($row.find('[data-field="order"]').val() || 'date-desc'),
			chosen: String($row.find('[data-field="products"]').val() || '')
		}).done(function (res) {
			if (res && res.success && res.data && res.data.items) {
				$row.data('tthn-products-loaded', true);
				renderProducts($wrap, $row, res.data.items, res.data.chosen || []);
			} else {
				$status.text(tthnBlocksData.i18n.error).show();
			}
		}).fail(function () {
			$status.text(tthnBlocksData.i18n.error).show();
		});
	}

	$(function () {
		$('.tthn-blocks').each(function () {
			var $wrap = $(this);
			if ($wrap.data('tthn-blocks-ready')) { return; }
			$wrap.data('tthn-blocks-ready', true);

			var $list = $wrap.find('.tthn-blocks__list');
			if ($.fn.sortable) {
				$list.sortable({
					items: '> .tthn-block-row',
					handle: '.tthn-block-row__handle',
					axis: 'y',
					tolerance: 'pointer',
					cursor: 'grabbing',
					update: function () { sync($wrap); }
				});
			}

			$wrap.on('change', '[data-field]', function () { sync($wrap); });

			/* Đổi danh mục / sắp xếp → danh sách sản phẩm phải tải lại */
			$wrap.on('change', '[data-field="cat"], [data-field="order"]', function () {
				var $row = $(this).closest('.tthn-block-row');
				$row.removeData('tthn-products-loaded');
				$row.find('.tthn-block-products__list').empty();
				$row.find('.tthn-block-products__status')
					.text((window.tthnBlocksData && tthnBlocksData.i18n.pickCat) || '')
					.show();
				if (!$row.find('.tthn-block-products__panel').prop('hidden')) { loadProducts($wrap, $row); }
			});

			$wrap.on('click', '.tthn-block-products__toggle', function (e) {
				e.preventDefault();
				var $row = $(this).closest('.tthn-block-row');
				var $panel = $row.find('.tthn-block-products__panel');
				var willOpen = $panel.prop('hidden');
				$panel.prop('hidden', !willOpen);
				$(this).attr('aria-expanded', willOpen ? 'true' : 'false');
				if (willOpen && !$row.data('tthn-products-loaded')) { loadProducts($wrap, $row); }
			});

			$wrap.on('change', '.tthn-block-products__list input[type=checkbox]', function () {
				syncProducts($wrap, $(this).closest('.tthn-block-row'));
			});

			$wrap.on('click', '.tthn-blocks__add', function (e) { e.preventDefault(); addRow($wrap); });
			$wrap.on('click', '.tthn-block-row__remove', function (e) {
				e.preventDefault();
				$(this).closest('.tthn-block-row').remove();
				sync($wrap);
			});

			// Đánh số "Khối N" + số sản phẩm đã chọn đúng ngay khi mở
			$wrap.find('.tthn-block-row').each(function () { updateCount($(this)); });
			sync($wrap);
		});
	});
})(jQuery);
