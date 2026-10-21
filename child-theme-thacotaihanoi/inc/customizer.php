<?php
/**
 * TTHN2.6 — Customizer cho khối "Danh mục nổi bật": chọn danh mục · kéo thả thứ tự · bố cục.
 *
 * Control tuỳ biến `CP_Term_Order_Control`: danh sách checkbox của TOÀN BỘ danh mục + kéo thả để
 * sắp thứ tự (dùng jQuery UI sortable có sẵn trong wp-admin). Giá trị setting là **CSV term_id
 * theo đúng thứ tự hiển thị** — chỉ gồm danh mục được tick.
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

if ( class_exists( 'WP_Customize_Control' ) && ! class_exists( 'CP_Term_Order_Control' ) ) {

	/**
	 * TTHN2.6 — Control "chọn + kéo thả thứ tự" cho một taxonomy.
	 */
	class CP_Term_Order_Control extends WP_Customize_Control {

		/** @var string */
		public $type = 'tthn_term_order';

		/** @var string Taxonomy hiển thị trong danh sách. */
		public $taxonomy = 'product_cat';

		/** @var string Nhãn cho mục "chưa chọn gì". */
		public $empty_label = '';

		/**
		 * In nội dung control.
		 */
		public function render_content(): void {
			$tthn_selected = array_values( array_filter( array_map( 'absint', explode( ',', (string) $this->value() ) ) ) );
			$tthn_terms    = get_terms(
				array(
					'taxonomy'   => $this->taxonomy,
					'hide_empty' => false,
					'orderby'    => 'name',
				)
			);
			if ( is_wp_error( $tthn_terms ) ) {
				return;
			}

			// Danh mục ĐÃ CHỌN xếp trước (theo đúng thứ tự đã lưu), phần còn lại theo tên.
			$tthn_ordered = array();
			foreach ( $tthn_selected as $tthn_id ) {
				foreach ( $tthn_terms as $tthn_term ) {
					if ( (int) $tthn_term->term_id === $tthn_id ) {
						$tthn_ordered[] = $tthn_term;
					}
				}
			}
			foreach ( $tthn_terms as $tthn_term ) {
				if ( ! in_array( (int) $tthn_term->term_id, $tthn_selected, true ) ) {
					$tthn_ordered[] = $tthn_term;
				}
			}
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>

			<ul class="tthn-term-order">
				<?php foreach ( $tthn_ordered as $tthn_term ) : ?>
					<li class="tthn-term-order__item">
						<label class="tthn-term-order__label">
							<input type="checkbox" value="<?php echo esc_attr( (string) $tthn_term->term_id ); ?>" <?php checked( in_array( (int) $tthn_term->term_id, $tthn_selected, true ) ); ?>>
							<span class="tthn-term-order__name"><?php echo esc_html( $tthn_term->name ); ?></span>
							<span class="tthn-term-order__count">(<?php echo (int) $tthn_term->count; ?>)</span>
						</label>
						<span class="tthn-term-order__handle" aria-hidden="true" title="<?php esc_attr_e( 'Kéo để sắp thứ tự', 'tungleads-theme' ); ?>">⋮⋮</span>
					</li>
				<?php endforeach; ?>
			</ul>

			<input class="tthn-term-order__value" type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( implode( ',', $tthn_selected ) ); ?>">
			<?php
		}
	}
}

if ( class_exists( 'WP_Customize_Control' ) && ! class_exists( 'CP_Text_Editor_Control' ) ) {

	/**
	 * TTHN1.3 — Control "ô soạn thảo văn bản" cho nội dung từng cột footer.
	 *
	 * In ra 1 `<textarea>` bình thường có `data-customize-setting-link` (nên nếu JS editor không chạy
	 * được thì vẫn gõ/sửa nội dung dạng text/HTML như thường), rồi `assets/customizer-footer.js` nâng
	 * cấp nó thành TinyMCE bằng `wp.editor.initialize()`. Giá trị lưu dạng HTML đã qua `wp_kses_post`.
	 */
	class CP_Text_Editor_Control extends WP_Customize_Control {

		/** @var string */
		public $type = 'tthn_text_editor';

		/** @var int Số dòng textarea (chiều cao dự phòng khi TinyMCE chưa init). */
		public $rows = 7;

		/** @var string[] Nút trên thanh công cụ TinyMCE. */
		public $toolbar = array( 'bold', 'italic', 'bullist', 'numlist', 'link', 'unlink', 'undo', 'redo' );

		/**
		 * In nội dung control.
		 */
		public function render_content(): void {
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>
			<textarea class="tthn-editor" id="<?php echo esc_attr( 'tthn-editor-' . $this->id ); ?>" rows="<?php echo esc_attr( (string) $this->rows ); ?>" data-tthn-toolbar="<?php echo esc_attr( implode( ',', $this->toolbar ) ); ?>" <?php $this->link(); ?>><?php echo esc_textarea( (string) $this->value() ); ?></textarea>
			<?php
		}
	}
}

if ( class_exists( 'WP_Customize_Control' ) && ! class_exists( 'CP_Blocks_Repeater_Control' ) ) {

	/**
	 * TTHN2.4 + TTHN2.5 — Control "thêm/xoá/kéo thả nhiều khối" (repeater).
	 *
	 * Giá trị setting = **JSON** mảng các khối: `[{cat,title,order,count,layout}, …]` theo đúng thứ tự
	 * hiển thị. Nút "Thêm danh mục" tự clone 1 hàng trường nội dung (không giới hạn số khối).
	 */
	class CP_Blocks_Repeater_Control extends WP_Customize_Control {

		/** @var string */
		public $type = 'tthn_blocks_repeater';

		/** @var string Taxonomy cho trường "danh mục". */
		public $taxonomy = 'product_cat';

		/** @var array<string,string> layout => nhãn. */
		public $layouts = array();

		/** @var array<string,string> order => nhãn. */
		public $orders = array();

		/** @var int */
		public $count_max = 20;

		/** @var int */
		public $count_default = 8;

		/** @var string */
		public $add_label = '';

		/** @var bool TTHN2.7 — có hiện mục "Sản phẩm ưu tiên" (chỉ khối sản phẩm)? */
		public $show_products = false;

		/**
		 * In 1 hàng khối (dùng cho cả hàng thật và hàng mẫu ẩn để JS clone).
		 *
		 * @param array<string,string>  $block Dữ liệu khối.
		 * @param WP_Term[]             $terms Danh mục để chọn.
		 * @param bool                  $is_tpl Hàng mẫu?
		 */
		private function tthn_row( array $block, array $terms, bool $is_tpl = false ): void {
			$tthn_cat = (string) ( $block['cat'] ?? '' );
			?>
			<div class="tthn-block-row<?php echo $is_tpl ? ' tthn-block-row--tpl' : ''; ?>" <?php echo $is_tpl ? 'hidden aria-hidden="true"' : ''; ?>>
				<div class="tthn-block-row__head">
					<span class="tthn-block-row__handle" title="<?php esc_attr_e( 'Kéo để đổi thứ tự khối', 'tungleads-theme' ); ?>">⋮⋮</span>
					<span class="tthn-block-row__name"><?php esc_html_e( 'Khối', 'tungleads-theme' ); ?> <b class="tthn-block-row__n">1</b></span>
					<button type="button" class="button-link tthn-block-row__remove" aria-label="<?php esc_attr_e( 'Xoá khối', 'tungleads-theme' ); ?>">&times;</button>
				</div>
				<div class="tthn-block-row__fields">
					<label class="tthn-block-field">
						<span><?php esc_html_e( 'Danh mục', 'tungleads-theme' ); ?></span>
						<select data-field="cat">
							<option value=""><?php esc_html_e( '— Chọn danh mục —', 'tungleads-theme' ); ?></option>
							<?php foreach ( $terms as $tthn_term ) : ?>
								<option value="<?php echo esc_attr( (string) $tthn_term->term_id ); ?>" <?php selected( $tthn_cat, (string) $tthn_term->term_id ); ?>>
									<?php echo esc_html( ( $tthn_term->parent ? '— ' : '' ) . $tthn_term->name . ' (' . (int) $tthn_term->count . ')' ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="tthn-block-field">
						<span><?php esc_html_e( 'Tiêu đề (bỏ trống = tên danh mục)', 'tungleads-theme' ); ?></span>
						<input type="text" data-field="title" value="<?php echo esc_attr( (string) ( $block['title'] ?? '' ) ); ?>">
					</label>
					<div class="tthn-block-field-row">
						<label class="tthn-block-field">
							<span><?php esc_html_e( 'Sắp xếp', 'tungleads-theme' ); ?></span>
							<select data-field="order">
								<?php foreach ( $this->orders as $tthn_key => $tthn_label ) : ?>
									<option value="<?php echo esc_attr( (string) $tthn_key ); ?>" <?php selected( (string) ( $block['order'] ?? 'date-desc' ), (string) $tthn_key ); ?>><?php echo esc_html( $tthn_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label class="tthn-block-field">
							<span><?php esc_html_e( 'Số lượng', 'tungleads-theme' ); ?></span>
							<input type="number" data-field="count" min="1" max="<?php echo esc_attr( (string) $this->count_max ); ?>" step="1" value="<?php echo esc_attr( (string) ( $block['count'] ?? $this->count_default ) ); ?>">
						</label>
						<label class="tthn-block-field">
							<span><?php esc_html_e( 'Bố cục', 'tungleads-theme' ); ?></span>
							<select data-field="layout">
								<?php foreach ( $this->layouts as $tthn_key => $tthn_label ) : ?>
									<option value="<?php echo esc_attr( (string) $tthn_key ); ?>" <?php selected( (string) ( $block['layout'] ?? array_key_first( $this->layouts ) ), (string) $tthn_key ); ?>><?php echo esc_html( $tthn_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					</div>
					<?php if ( $this->show_products ) : ?>
						<?php /* TTHN2.7 — chọn sản phẩm ưu tiên: danh sách tải qua AJAX theo danh mục của khối */ ?>
						<div class="tthn-block-products">
							<button type="button" class="button-link tthn-block-products__toggle" aria-expanded="false">
								<?php esc_html_e( 'Sản phẩm ưu tiên', 'tungleads-theme' ); ?>
								<span class="tthn-block-products__count">(0)</span> ▾
							</button>
							<div class="tthn-block-products__panel" hidden>
								<p class="tthn-block-products__status"><?php esc_html_e( 'Bấm để tải danh sách sản phẩm của danh mục này.', 'tungleads-theme' ); ?></p>
								<ul class="tthn-block-products__list"></ul>
							</div>
							<input type="hidden" data-field="products" value="<?php echo esc_attr( (string) ( $block['products'] ?? '' ) ); ?>">
						</div>
					<?php endif; ?>
				</div>
			</div>
			<?php
		}

		/**
		 * In nội dung control.
		 */
		public function render_content(): void {
			$tthn_terms = get_terms(
				array(
					'taxonomy'   => $this->taxonomy,
					'hide_empty' => false,
					'orderby'    => 'name',
				)
			);
			if ( is_wp_error( $tthn_terms ) ) {
				$tthn_terms = array();
			}

			$tthn_blocks = json_decode( (string) $this->value(), true );
			$tthn_blocks = is_array( $tthn_blocks ) ? $tthn_blocks : array();
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>

			<div class="tthn-blocks">
				<div class="tthn-blocks__list">
					<?php foreach ( $tthn_blocks as $tthn_block ) : ?>
						<?php $this->tthn_row( is_array( $tthn_block ) ? $tthn_block : array(), $tthn_terms ); ?>
					<?php endforeach; ?>
				</div>

				<button type="button" class="button button-secondary tthn-blocks__add">
					<?php echo esc_html( $this->add_label ? $this->add_label : __( '+ Thêm danh mục', 'tungleads-theme' ) ); ?>
				</button>

				<div class="tthn-blocks__tpl" hidden aria-hidden="true">
					<?php
					$this->tthn_row(
						array(
							'cat'      => '',
							'title'    => '',
							'order'    => 'date-desc',
							'count'    => (string) $this->count_default,
							'layout'   => (string) array_key_first( $this->layouts ),
							'products' => '',
						),
						$tthn_terms,
						true
					);
					?>
				</div>

				<input class="tthn-blocks__value" type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( (string) $this->value() ); ?>">
			</div>
			<?php
		}
	}
}

if ( class_exists( 'WP_Customize_Control' ) && ! class_exists( 'CP_Branches_Repeater_Control' ) ) {

	/**
	 * TTHN1.9 — Control “thêm/xoá/kéo thả” danh sách CHI NHÁNH (tên + hotline).
	 *
	 * Giá trị setting = **JSON** `[{"name":"CN Quận 7","tel":"0376.730.383"}, …]` theo đúng thứ tự
	 * hiển thị. Danh sách này trước đây nằm ở plugin `pl-tien-ich-tungleads` (Settings → Thaco Tải Hà Nội) — chuyển
	 * về theme 2026-09-17 (Tùng chốt) vì đây là nội dung hiển thị; đọc bằng `tthn_support_branches()`.
	 */
	class CP_Branches_Repeater_Control extends WP_Customize_Control {

		/** @var string */
		public $type = 'tthn_branches_repeater';

		/** @var string Nhãn nút “thêm”. */
		public $add_label = '';

		/**
		 * @var array<int,array{key:string,placeholder?:string,options?:array<string,string>}> Các ô của 1 dòng.
		 * Rỗng = mặc định chi nhánh (`name` + `tel`). Có `options` = ô chọn (select) thay vì ô chữ.
		 */
		public $fields = array();

		/**
		 * In 1 hàng chi nhánh (dùng cho cả hàng thật và hàng mẫu ẩn để JS clone).
		 *
		 * @param array<string,string> $branch Dữ liệu chi nhánh.
		 * @param bool                  $is_tpl Hàng mẫu?
		 */
		private function tthn_fields(): array {
			return $this->fields ? $this->fields : array(
				array(
					'key'         => 'name',
					'placeholder' => __( 'CN Quận 7', 'tungleads-theme' ),
				),
				array(
					'key'         => 'tel',
					'placeholder' => __( '0376.730.383', 'tungleads-theme' ),
				),
			);
		}

		private function tthn_row( array $branch, bool $is_tpl = false ): void {
			?>
			<div class="tthn-branch-row<?php echo $is_tpl ? ' tthn-branch-row--tpl' : ''; ?>" <?php echo $is_tpl ? 'hidden aria-hidden="true"' : ''; ?>>
				<span class="tthn-branch-row__handle" title="<?php esc_attr_e( 'Kéo để đổi thứ tự', 'tungleads-theme' ); ?>">⋮⋮</span>
				<?php foreach ( $this->tthn_fields() as $tthn_f ) : ?>
					<?php $tthn_v = (string) ( $branch[ $tthn_f['key'] ] ?? '' ); ?>
					<?php if ( ! empty( $tthn_f['options'] ) ) : ?>
						<select data-field="<?php echo esc_attr( $tthn_f['key'] ); ?>">
							<?php foreach ( $tthn_f['options'] as $tthn_ok => $tthn_ol ) : ?>
								<option value="<?php echo esc_attr( (string) $tthn_ok ); ?>"<?php selected( $tthn_v, (string) $tthn_ok ); ?>><?php echo esc_html( $tthn_ol ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input type="text" data-field="<?php echo esc_attr( $tthn_f['key'] ); ?>" placeholder="<?php echo esc_attr( (string) ( $tthn_f['placeholder'] ?? '' ) ); ?>" value="<?php echo esc_attr( $tthn_v ); ?>">
					<?php endif; ?>
				<?php endforeach; ?>
				<button type="button" class="button-link tthn-branch-row__remove" aria-label="<?php esc_attr_e( 'Xoá chi nhánh', 'tungleads-theme' ); ?>">&times;</button>
			</div>
			<?php
		}

		/**
		 * In nội dung control.
		 */
		public function render_content(): void {
			$tthn_branches = json_decode( (string) $this->value(), true );
			$tthn_branches = is_array( $tthn_branches ) ? $tthn_branches : array();
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>

			<div class="tthn-branches">
				<div class="tthn-branches__list">
					<?php foreach ( $tthn_branches as $tthn_branch ) : ?>
						<?php $this->tthn_row( is_array( $tthn_branch ) ? $tthn_branch : array() ); ?>
					<?php endforeach; ?>
				</div>

				<button type="button" class="button button-secondary tthn-branches__add">
					<?php echo esc_html( $this->add_label ? $this->add_label : __( '+ Thêm chi nhánh', 'tungleads-theme' ) ); ?>
				</button>

				<div class="tthn-branches__tpl" hidden aria-hidden="true">
					<?php $this->tthn_row( array(), true ); ?>
				</div>

				<input class="tthn-branches__value" type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( (string) $this->value() ); ?>">
			</div>
			<?php
		}
	}
}


if ( class_exists( 'WP_Customize_Control' ) && ! class_exists( 'CP_Header_Items_Control' ) ) {

	/**
	 * TTHN1.8 — Control "bật/tắt + kéo thả thứ tự" cho 6 mục của header.
	 *
	 * Danh sách cố định (logo · menu · search · hotline · giỏ · HTML): mỗi mục có 1 checkbox
	 * (bật/tắt — áp MỌI khổ màn hình) + tay nắm kéo thả (thứ tự — chỉ áp desktop >1024px).
	 * Giá trị setting = **CSV key theo đúng thứ tự hiển thị, chỉ gồm mục đang BẬT**
	 * (giống `CP_Term_Order_Control` của TTHN2.6) → `tthn_header_items()` (`functions.php`) đọc lại.
	 */
	class CP_Header_Items_Control extends WP_Customize_Control {

		/** @var string */
		public $type = 'tthn_header_items';

		/** @var array<string,string> key => nhãn hiển thị. */
		public $items = array();

		/** @var array<string,string> key => gợi ý ngắn bên cạnh nhãn. */
		public $hints = array();

		/**
		 * In nội dung control.
		 */
		public function render_content(): void {
			$tthn_on      = tthn_header_items();
			$tthn_ordered = array();

			// Mục đang bật xếp trước theo đúng thứ tự đã lưu, phần còn lại theo thứ tự gốc.
			foreach ( $tthn_on as $tthn_key ) {
				if ( isset( $this->items[ $tthn_key ] ) ) {
					$tthn_ordered[] = $tthn_key;
				}
			}
			foreach ( array_keys( $this->items ) as $tthn_key ) {
				if ( ! in_array( $tthn_key, $tthn_ordered, true ) ) {
					$tthn_ordered[] = $tthn_key;
				}
			}
			?>
			<?php if ( $this->label ) : ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php endif; ?>
			<?php if ( $this->description ) : ?>
				<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php endif; ?>

			<ul class="tthn-horder">
				<?php foreach ( $tthn_ordered as $tthn_key ) : ?>
					<?php $tthn_is_on = in_array( $tthn_key, $tthn_on, true ); ?>
					<li class="tthn-horder__item<?php echo $tthn_is_on ? '' : ' tthn-horder_off'; ?>">
						<label class="tthn-horder__label">
							<input type="checkbox" value="<?php echo esc_attr( $tthn_key ); ?>" <?php checked( $tthn_is_on ); ?>>
							<span class="tthn-horder__name"><?php echo esc_html( $this->items[ $tthn_key ] ); ?></span>
							<?php if ( ! empty( $this->hints[ $tthn_key ] ) ) : ?>
								<span class="tthn-horder__hint"><?php echo esc_html( $this->hints[ $tthn_key ] ); ?></span>
							<?php endif; ?>
						</label>
						<span class="tthn-horder__handle" aria-hidden="true" title="<?php esc_attr_e( 'Kéo để sắp thứ tự', 'tungleads-theme' ); ?>">⋮⋮</span>
					</li>
				<?php endforeach; ?>
			</ul>

			<input class="tthn-horder__value" type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( implode( ',', $tthn_on ) ); ?>">
			<?php
		}
	}
}

add_action(
	'customize_controls_enqueue_scripts',
	static function (): void {
		$tthn_dir = get_stylesheet_directory();
		$tthn_uri = get_stylesheet_directory_uri();
		$tthn_ver = (string) wp_get_theme()->get( 'Version' );

		wp_enqueue_script( 'jquery-ui-sortable' );
		wp_enqueue_script(
			'tthn-customizer-cats',
			$tthn_uri . '/assets/customizer-cats.js',
			array( 'jquery', 'jquery-ui-sortable', 'customize-controls' ),
			file_exists( $tthn_dir . '/assets/customizer-cats.js' ) ? (string) filemtime( $tthn_dir . '/assets/customizer-cats.js' ) : $tthn_ver,
			true
		);
		wp_enqueue_style(
			'tthn-customizer-cats',
			$tthn_uri . '/assets/customizer-cats.css',
			array(),
			file_exists( $tthn_dir . '/assets/customizer-cats.css' ) ? (string) filemtime( $tthn_dir . '/assets/customizer-cats.css' ) : $tthn_ver
		);

		// TTHN2.4 + TTHN2.5 — repeater "thêm danh mục" (dùng chung jQuery UI sortable).
		wp_enqueue_script(
			'tthn-customizer-blocks',
			$tthn_uri . '/assets/customizer-blocks.js',
			array( 'jquery', 'jquery-ui-sortable', 'customize-controls' ),
			file_exists( $tthn_dir . '/assets/customizer-blocks.js' ) ? (string) filemtime( $tthn_dir . '/assets/customizer-blocks.js' ) : $tthn_ver,
			true
		);
		/* TTHN2.7 — dữ liệu cho picker "Sản phẩm ưu tiên" (AJAX lấy sản phẩm theo danh mục). */
		wp_localize_script(
			'tthn-customizer-blocks',
			'tthnBlocksData',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'tthn_block_products' ),
				'i18n'    => array(
					'loading' => __( 'Đang tải sản phẩm…', 'tungleads-theme' ),
					'empty'   => __( 'Danh mục này chưa có sản phẩm nào.', 'tungleads-theme' ),
					'pickCat' => __( 'Chọn danh mục trước — danh sách sản phẩm sẽ hiện ở đây.', 'tungleads-theme' ),
					'outside' => __( 'khác danh mục', 'tungleads-theme' ),
					'error'   => __( 'Không tải được sản phẩm. Thử lại.', 'tungleads-theme' ),
				),
			)
		);
		wp_enqueue_style(
			'tthn-customizer-blocks',
			$tthn_uri . '/assets/customizer-blocks.css',
			array( 'tthn-customizer-cats' ),
			file_exists( $tthn_dir . '/assets/customizer-blocks.css' ) ? (string) filemtime( $tthn_dir . '/assets/customizer-blocks.css' ) : $tthn_ver
		);

		/* TTHN1.3 — mục "Footer Thaco Tải Hà Nội": 4 ô soạn thảo của các cột cần TinyMCE. `wp_enqueue_editor()` là
		   hàm core để có `wp.editor.initialize()` + script TinyMCE (admin_print_footer_scripts có chạy
		   ở `customize.php`). JS của theme tự init khi section được mở (xem `customizer-footer.js`). */
		wp_enqueue_editor();
		wp_enqueue_script(
			'tthn-customizer-footer',
			$tthn_uri . '/assets/customizer-footer.js',
			array( 'jquery', 'customize-controls', 'editor' ),
			file_exists( $tthn_dir . '/assets/customizer-footer.js' ) ? (string) filemtime( $tthn_dir . '/assets/customizer-footer.js' ) : $tthn_ver,
			true
		);

		// TTHN1.8 — control "bật/tắt + kéo thả thứ tự mục header" (dùng chung jQuery UI sortable).
		wp_enqueue_script(
			'tthn-customizer-header',
			$tthn_uri . '/assets/customizer-header.js',
			array( 'jquery', 'jquery-ui-sortable', 'customize-controls' ),
			file_exists( $tthn_dir . '/assets/customizer-header.js' ) ? (string) filemtime( $tthn_dir . '/assets/customizer-header.js' ) : $tthn_ver,
			true
		);
		wp_enqueue_style(
			'tthn-customizer-header',
			$tthn_uri . '/assets/customizer-header.css',
			array(),
			file_exists( $tthn_dir . '/assets/customizer-header.css' ) ? (string) filemtime( $tthn_dir . '/assets/customizer-header.css' ) : $tthn_ver
		);

		// TTHN1.9 — control “chi nhánh & hotline”: thêm/xoá/kéo thả từng dòng (jQuery UI sortable).
		wp_enqueue_script(
			'tthn-customizer-branches',
			$tthn_uri . '/assets/customizer-branches.js',
			array( 'jquery', 'jquery-ui-sortable', 'customize-controls' ),
			file_exists( $tthn_dir . '/assets/customizer-branches.js' ) ? (string) filemtime( $tthn_dir . '/assets/customizer-branches.js' ) : $tthn_ver,
			true
		);
		wp_enqueue_style(
			'tthn-customizer-branches',
			$tthn_uri . '/assets/customizer-branches.css',
			array(),
			file_exists( $tthn_dir . '/assets/customizer-branches.css' ) ? (string) filemtime( $tthn_dir . '/assets/customizer-branches.css' ) : $tthn_ver
		);
	}
);

/**
 * TTHN2.6 — Section "Trang chủ — Danh mục nổi bật": chọn danh mục + thứ tự + bố cục.
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			'tthn_home_cats',
			array(
				'title'       => __( 'Trang chủ — Danh mục nổi bật', 'tungleads-theme' ),
				'description' => __( 'Tick danh mục muốn hiển thị rồi KÉO THẢ để sắp thứ tự. Không tick gì = hiển thị tự động 6 danh mục nhiều sản phẩm nhất.', 'tungleads-theme' ),
				'priority'    => 33,
			)
		);

		/* TTHN2.6 — 2 dòng chữ của khối tiêu đề "Danh mục nổi bật" (yêu cầu Tùng 2026-09-15):
		   nhãn nhỏ (chip) + tiêu đề h2. Rỗng → `front-page.php` không in dòng đó. */
		$wp_customize->add_setting(
			'tthn_cats_label',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'tthn_cats_label',
			array(
				'section'     => 'tthn_home_cats',
				'label'       => __( 'Nhãn nhỏ trên tiêu đề', 'tungleads-theme' ),
				'description' => __( 'Để trống = không hiện.', 'tungleads-theme' ),
				'type'        => 'text',
			)
		);

		$wp_customize->add_setting(
			'tthn_cats_title',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'tthn_cats_title',
			array(
				'section'     => 'tthn_home_cats',
				'label'       => __( 'Tiêu đề khối', 'tungleads-theme' ),
				'description' => __( 'Để trống sẽ dùng lại "Khám phá theo dòng sản phẩm".', 'tungleads-theme' ),
				'type'        => 'text',
			)
		);

		$wp_customize->add_setting(
			'tthn_cats_selected',
			array(
				'default'           => '',
				'sanitize_callback' => static function ( $value ): string {
					$tthn_ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
					return implode( ',', $tthn_ids );
				},
			)
		);
		$wp_customize->add_control(
			new CP_Term_Order_Control(
				$wp_customize,
				'tthn_cats_selected',
				array(
					'section'     => 'tthn_home_cats',
					'label'       => __( 'Danh mục hiển thị (kéo thả để sắp thứ tự)', 'tungleads-theme' ),
					'description' => __( 'Thứ tự trên xuống = thứ tự trên trang chủ.', 'tungleads-theme' ),
					'taxonomy'    => 'product_cat',
					'settings'    => 'tthn_cats_selected',
				)
			)
		);

		$wp_customize->add_setting(
			'tthn_cats_layout',
			array(
				'default'           => 'cols-3',
				'sanitize_callback' => 'sanitize_key',
			)
		);
		$wp_customize->add_control(
			'tthn_cats_layout',
			array(
				'section' => 'tthn_home_cats',
				'label'   => __( 'Cách hiển thị', 'tungleads-theme' ),
				'type'    => 'select',
				'choices' => array(
					'cols-6'     => __( 'Lưới 6 cột', 'tungleads-theme' ),
					'cols-4'     => __( 'Lưới 4 cột', 'tungleads-theme' ),
					'cols-3'     => __( 'Lưới 3 cột', 'tungleads-theme' ),
					'horizontal' => __( 'Hiển thị ngang (cuộn)', 'tungleads-theme' ),
				),
			)
		);
	}
);

/**
 * TTHN2.4 + TTHN2.5 — Làm sạch giá trị repeater: JSON mảng khối, chỉ giữ trường hợp lệ.
 *
 * @param string   $value     JSON từ Customizer.
 * @param int      $count_max Số lượng tối đa mỗi khối.
 * @param string[] $layouts   Danh sách layout hợp lệ.
 * @return string JSON đã lọc ('' nếu không parse được).
 */
function tthn_blocks_sanitize( string $value, int $count_max, array $layouts ): string {
	$tthn_rows = json_decode( $value, true );
	if ( ! is_array( $tthn_rows ) ) {
		return '';
	}

	$tthn_clean = array();
	foreach ( $tthn_rows as $tthn_row ) {
		if ( ! is_array( $tthn_row ) ) {
			continue;
		}

		/* TTHN2.7 — sản phẩm ưu tiên: CSV ID, tối đa 50 (giữ đúng thứ tự admin kéo thả). */
		$tthn_picked = array_filter( array_map( 'absint', explode( ',', (string) ( $tthn_row['products'] ?? '' ) ) ) );

		$tthn_clean[] = array(
			'cat'      => (string) absint( $tthn_row['cat'] ?? 0 ),
			'title'    => sanitize_text_field( (string) ( $tthn_row['title'] ?? '' ) ),
			'order'    => in_array( $tthn_row['order'] ?? '', array( 'date-desc', 'date-asc' ), true ) ? (string) $tthn_row['order'] : 'date-desc',
			'count'    => (string) max( 1, min( $count_max, absint( $tthn_row['count'] ?? 0 ) ) ),
			'layout'   => in_array( $tthn_row['layout'] ?? '', $layouts, true ) ? (string) $tthn_row['layout'] : (string) $layouts[0],
			'products' => implode( ',', array_slice( array_unique( $tthn_picked ), 0, 50 ) ),
		);
	}

	return (string) wp_json_encode( $tthn_clean );
}

/**
 * TTHN1.9 — Làm sạch giá trị repeater “chi nhánh & hotline”: JSON mảng `{name,tel}`.
 *
 * Bỏ dòng thiếu tên HOẶC thiếu số (dòng trắng do bấm “Thêm chi nhánh” rồi lưu luôn); giữ đúng thứ tự
 * admin kéo thả; tối đa 20 chi nhánh. Chuỗi không parse được ⇒ trả '' (setting rỗng = dùng mặc định).
 *
 * @param string $value JSON từ Customizer.
 * @return string JSON đã lọc.
 */
function tthn_sanitize_branches( $value ): string {
	$tthn_rows = json_decode( (string) $value, true );
	if ( ! is_array( $tthn_rows ) ) {
		return '';
	}

	$tthn_clean = array();
	foreach ( $tthn_rows as $tthn_row ) {
		if ( ! is_array( $tthn_row ) ) {
			continue;
		}

		$tthn_name = sanitize_text_field( (string) ( $tthn_row['name'] ?? '' ) );
		$tthn_tel  = sanitize_text_field( (string) ( $tthn_row['tel'] ?? '' ) );
		if ( '' === trim( $tthn_name ) || '' === trim( $tthn_tel ) ) {
			continue;
		}

		$tthn_clean[] = array(
			'name' => $tthn_name,
			'tel'  => $tthn_tel,
		);

		if ( count( $tthn_clean ) >= 20 ) {
			break;
		}
	}

	return (string) wp_json_encode( $tthn_clean );
}

/**
 * TTHN2.4 + TTHN2.5 — Section "khối theo danh mục" dạng REPEATER (thêm/xoá/kéo thả, không giới hạn).
 *
 * Thay cho 3 slot cố định trước đây: setting `tthn_pblocks` (sản phẩm) và `tthn_nblocks` (tin tức)
 * lưu JSON mảng khối — mỗi khối có danh mục · tiêu đề · sắp xếp · số lượng · bố cục.
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$tthn_orders   = array(
			'date-desc' => __( 'Mới nhất trước', 'tungleads-theme' ),
			'date-asc'  => __( 'Cũ nhất trước', 'tungleads-theme' ),
		);
		$tthn_p_layout = array(
			'cols-4' => __( 'Lưới 4 cột', 'tungleads-theme' ),
			'cols-3' => __( 'Lưới 3 cột', 'tungleads-theme' ),
			'cols-2' => __( 'Lưới 2 cột', 'tungleads-theme' ),
			'scroll' => __( 'Cuộn ngang', 'tungleads-theme' ),
		);
		$tthn_n_layout = array(
			'cols-3'   => __( 'Lưới 3 cột', 'tungleads-theme' ),
			'cols-2'   => __( 'Lưới 2 cột', 'tungleads-theme' ),
			'scroll'   => __( 'Cuộn ngang', 'tungleads-theme' ),
			/* TTHN2.5 — bố cục "Nổi bật": bài đầu = thẻ lớn bên TRÁI, các bài còn lại (Số lượng − 1) = danh sách bên PHẢI */
			'featured' => __( 'Nổi bật — 1 bài trái, còn lại bên phải', 'tungleads-theme' ),
		);

		$tthn_defs = array(
			'products' => array(
				'section'       => 'tthn_home_blocks_products',
				'section_title' => __( 'Trang chủ — Khối sản phẩm theo danh mục', 'tungleads-theme' ),
				'section_desc'  => __( 'Bấm "+ Thêm danh mục sản phẩm" để tạo khối mới, chọn danh mục rồi kéo thả để sắp thứ tự các khối. Khối chưa chọn danh mục sẽ không hiển thị.', 'tungleads-theme' ),
				'setting'       => 'tthn_pblocks',
				'taxonomy'      => 'product_cat',
				'layouts'       => $tthn_p_layout,
				'count_max'     => 20,
				'count_default' => 8,
				'add_label'     => __( '+ Thêm danh mục sản phẩm', 'tungleads-theme' ),
				'field_label'   => __( 'Các khối sản phẩm theo danh mục', 'tungleads-theme' ),
				'show_products' => true,
			),
			'news'     => array(
				'section'       => 'tthn_home_blocks_news',
				'section_title' => __( 'Trang chủ — Khối tin tức theo chuyên mục', 'tungleads-theme' ),
				'section_desc'  => __( 'Bấm "+ Thêm chuyên mục tin tức" để tạo khối mới, chọn chuyên mục rồi kéo thả để sắp thứ tự các khối. Khối chưa chọn chuyên mục sẽ không hiển thị. Bố cục "Nổi bật": bài đầu hiển thị thành thẻ lớn bên trái, các bài còn lại nằm trong danh sách bên phải — "Số lượng" là TỔNG số bài (5 + 1 bài nổi bật = 6).', 'tungleads-theme' ),
				'setting'       => 'tthn_nblocks',
				'taxonomy'      => 'category',
				'layouts'       => $tthn_n_layout,
				'count_max'     => 12,
				'count_default' => 3,
				'add_label'     => __( '+ Thêm chuyên mục tin tức', 'tungleads-theme' ),
				'field_label'   => __( 'Các khối tin tức theo chuyên mục', 'tungleads-theme' ),
			),
		);

		foreach ( $tthn_defs as $tthn_key => $tthn_def ) {
			$wp_customize->add_section(
				$tthn_def['section'],
				array(
					'title'       => $tthn_def['section_title'],
					'description' => $tthn_def['section_desc'],
					'priority'    => 'products' === $tthn_key ? 31 : 32,
				)
			);

			$wp_customize->add_setting(
				$tthn_def['setting'],
				array(
					'default'           => '',
					'sanitize_callback' => static fn ( $value ): string => tthn_blocks_sanitize(
						(string) $value,
						(int) $tthn_def['count_max'],
						array_keys( (array) $tthn_def['layouts'] )
					),
				)
			);

			$wp_customize->add_control(
				new CP_Blocks_Repeater_Control(
					$wp_customize,
					$tthn_def['setting'],
					array(
						'section'       => $tthn_def['section'],
						'label'         => $tthn_def['field_label'],
						'settings'      => $tthn_def['setting'],
						'taxonomy'      => $tthn_def['taxonomy'],
						'layouts'       => $tthn_def['layouts'],
						'orders'        => $tthn_orders,
						'count_max'     => $tthn_def['count_max'],
						'count_default' => $tthn_def['count_default'],
						'add_label'     => $tthn_def['add_label'],
						'show_products' => ! empty( $tthn_def['show_products'] ),
					)
				)
			);
		}
	}
);

/**
 * TTHN2.7 — AJAX: danh sách sản phẩm của 1 danh mục, dùng cho picker "Sản phẩm ưu tiên".
 *
 * Trả `items` = [{id,title,outside}] (sản phẩm admin ĐÃ CHỌN nhưng không còn thuộc danh mục vẫn được
 * liệt kê với `outside = true` để không mất lựa chọn) + `chosen` = CSV ID đã chọn.
 * Guard: nonce `tthn_block_products` + `current_user_can('edit_theme_options')`.
 */
add_action(
	'wp_ajax_tthn_block_products',
	static function (): void {
		check_ajax_referer( 'tthn_block_products', 'nonce' );

		if ( ! current_user_can( 'edit_theme_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Bạn không đủ quyền.', 'tungleads-theme' ) ), 403 );
		}

		$tthn_chosen = array_values( array_filter( array_map( 'absint', explode( ',', sanitize_text_field( (string) ( $_POST['chosen'] ?? '' ) ) ) ) ) );
		$tthn_cat    = absint( $_POST['cat'] ?? 0 );
		$tthn_term   = $tthn_cat ? get_term( $tthn_cat, 'product_cat' ) : null;

		if ( ! $tthn_term instanceof WP_Term || ! function_exists( 'wc_get_products' ) ) {
			wp_send_json_success(
				array(
					'items'  => array(),
					'chosen' => $tthn_chosen,
				)
			);
		}

		$tthn_products = wc_get_products(
			array(
				'status'   => 'publish',
				'limit'    => 200,
				'orderby'  => 'date',
				'order'    => 'date-asc' === sanitize_key( (string) ( $_POST['order'] ?? '' ) ) ? 'ASC' : 'DESC',
				'category' => array( $tthn_term->slug ),
			)
		);

		$tthn_items = array();
		$tthn_seen  = array();
		foreach ( $tthn_products as $tthn_product ) {
			$tthn_items[] = array(
				'id'      => $tthn_product->get_id(),
				'title'   => $tthn_product->get_name(),
				'outside' => false,
			);
			$tthn_seen[]  = $tthn_product->get_id();
		}

		foreach ( array_diff( $tthn_chosen, $tthn_seen ) as $tthn_id ) {
			$tthn_product = wc_get_product( $tthn_id );
			if ( $tthn_product ) {
				$tthn_items[] = array(
					'id'      => $tthn_id,
					'title'   => $tthn_product->get_name(),
					'outside' => true,
				);
			}
		}

		wp_send_json_success(
			array(
				'items'  => $tthn_items,
				'chosen' => $tthn_chosen,
			)
		);
	}
);

/**
 * TTHN2.9 — Section "Trang chủ — Khối tab sản phẩm": 4 tab CỐ ĐỊNH (Mới · Bán chạy · Hot · Khuyến mãi).
 *
 * Mỗi tab 4 setting giống tinh thần "Sản phẩm theo danh mục" (TTHN2.4): bật/tắt · tiêu đề · số lượng ·
 * bố cục. Tên tab lấy từ `tthn_product_tabs()` (`functions.php`) — 1 nguồn sự thật cho cả 3 nơi
 * (Customizer · sanitize · template part).
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			'tthn_home_tabs',
			array(
				'title'       => __( 'Trang chủ — Khối tab sản phẩm', 'tungleads-theme' ),
				'description' => __( '4 tab cố định: Sản phẩm mới · Bán chạy · Hot (cờ "Nổi bật" của WooCommerce) · Khuyến mãi. Bỏ tick "hiển thị tab" để ẩn 1 tab; tab không có sản phẩm cũng tự ẩn.', 'tungleads-theme' ),
				'priority'    => 30,
			)
		);

		$tthn_layouts = tthn_tab_layouts();
		$tthn_number  = 0;

		foreach ( tthn_product_tabs() as $tthn_source => $tthn_tab ) {
			++$tthn_number;
			$tthn_key = 'tthn_tab_' . $tthn_source;

			/* translators: 1: số thứ tự tab, 2: tên tab */
			$tthn_name = sprintf( __( 'Tab %1$d — %2$s', 'tungleads-theme' ), $tthn_number, $tthn_tab['title'] );

			$wp_customize->add_setting(
				$tthn_key . '_show',
				array(
					'default'           => true,
					'sanitize_callback' => 'wp_validate_boolean',
				)
			);
			$wp_customize->add_control(
				$tthn_key . '_show',
				array(
					'section' => 'tthn_home_tabs',
					/* translators: %s: tên tab */
					'label'   => sprintf( __( '%s — hiển thị tab', 'tungleads-theme' ), $tthn_name ),
					'type'    => 'checkbox',
				)
			);

			$wp_customize->add_setting(
				$tthn_key . '_title',
				array(
					'default'           => '',
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				$tthn_key . '_title',
				array(
					'section'     => 'tthn_home_tabs',
					/* translators: %s: tên tab */
					'label'       => sprintf( __( '%s — tiêu đề tab', 'tungleads-theme' ), $tthn_name ),
					'description' => __( 'BẮT BUỘC nhập — để trống thì tab này không hiển thị ở trang chủ.', 'tungleads-theme' ),
					'type'        => 'text',
				)
			);

			$wp_customize->add_setting(
				$tthn_key . '_count',
				array(
					'default'           => 8,
					'sanitize_callback' => static fn ( $value ): int => max( 1, min( 20, absint( $value ) ) ),
				)
			);
			$wp_customize->add_control(
				$tthn_key . '_count',
				array(
					'section'     => 'tthn_home_tabs',
					/* translators: %s: tên tab */
					'label'       => sprintf( __( '%s — số sản phẩm (1–20)', 'tungleads-theme' ), $tthn_name ),
					'type'        => 'number',
					'input_attrs' => array(
						'min'  => 1,
						'max'  => 20,
						'step' => 1,
					),
				)
			);

			$wp_customize->add_setting(
				$tthn_key . '_layout',
				array(
					'default'           => 'cols-4',
					'sanitize_callback' => static function ( $value ) use ( $tthn_layouts ): string {
						$value = sanitize_key( (string) $value );
						return array_key_exists( $value, $tthn_layouts ) ? $value : 'cols-4';
					},
				)
			);
			$wp_customize->add_control(
				$tthn_key . '_layout',
				array(
					'section' => 'tthn_home_tabs',
					/* translators: %s: tên tab */
					'label'   => sprintf( __( '%s — bố cục', 'tungleads-theme' ), $tthn_name ),
					'type'    => 'select',
					'choices' => $tthn_layouts,
				)
			);
		}
	}
);

/**
 * TTHN1.3 — Section "Footer Thaco Tải Hà Nội": nền (màu + ảnh + độ đậm) · số cột · nội dung từng cột · hotline.
 *
 * Mỗi cột = **tiêu đề + 1 ô soạn thảo văn bản** (control `CP_Text_Editor_Control` → TinyMCE), hoặc
 * chọn nguồn là menu "Footer" (Appearance → Menus). Ô để trống → `tthn_footer_col_get()` /
 * `tthn_footer_get()` (`functions.php`) trả lại mặc định nên `footer.php` không giữ chuỗi nào; `default`
 * của mỗi setting = đúng giá trị đang hiển thị để mở Customizer là sửa được ngay.
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			'tthn_footer',
			array(
				'title'       => __( 'Footer Thaco Tải Hà Nội', 'tungleads-theme' ),
				'description' => __( 'Nền footer (màu + ảnh nền, màu đè lên ảnh), số cột (3 hoặc 4) và nội dung từng cột: mỗi cột có tiêu đề + 1 ô soạn thảo văn bản. Ô để trống thì dùng lại mặc định.', 'tungleads-theme' ),
				'priority'    => 40,
			)
		);

		$tthn_defaults = tthn_footer_defaults();

		/* ---- Nền footer: màu + ảnh + độ đậm của LỚP MÀU đè lên ảnh ---- */
		$wp_customize->add_setting(
			'tthn_footer_bg_color',
			array(
				'default'           => (string) ( $tthn_defaults['bg_color'] ?? '' ),
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$wp_customize->add_control(
			new \WP_Customize_Color_Control(
				$wp_customize,
				'tthn_footer_bg_color',
				array(
					'section'     => 'tthn_footer',
					'label'       => __( 'Màu nền footer', 'tungleads-theme' ),
					'description' => __( 'Màu này được vẽ ĐÈ LÊN ảnh nền — chỉnh độ đậm ở ô bên dưới.', 'tungleads-theme' ),
				)
			)
		);

		$wp_customize->add_setting(
			'tthn_footer_bg_image',
			array(
				'default'           => '',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			new \WP_Customize_Image_Control(
				$wp_customize,
				'tthn_footer_bg_image',
				array(
					'section'     => 'tthn_footer',
					'label'       => __( 'Ảnh nền footer (trống = chỉ dùng màu)', 'tungleads-theme' ),
					'description' => __( 'Ảnh trải kín footer, màu ở trên phủ lên ảnh.', 'tungleads-theme' ),
				)
			)
		);

		$wp_customize->add_setting(
			'tthn_footer_bg_opacity',
			array(
				'default'           => (string) ( $tthn_defaults['bg_opacity'] ?? '' ),
				// Chưa chạm vào thanh kéo = '' (không in CSS); đã kéo thì kẹp 0–100.
				'sanitize_callback' => static fn ( $value ): string => '' === (string) $value ? '' : (string) max( 0, min( 100, absint( $value ) ) ),
			)
		);
		$wp_customize->add_control(
			'tthn_footer_bg_opacity',
			array(
				'section'     => 'tthn_footer',
				'label'       => __( 'Độ đậm của màu trên ảnh nền (%)', 'tungleads-theme' ),
				'description' => __( '100% = chỉ thấy màu, 0% = chỉ thấy ảnh. Chỉ có tác dụng khi đã chọn ảnh nền.', 'tungleads-theme' ),
				'type'        => 'range',
				'input_attrs' => array(
					'min'  => 0,
					'max'  => 100,
					'step' => 5,
				),
			)
		);

		/* ---- Số cột + logo ---- */
		$wp_customize->add_setting(
			'tthn_footer_cols',
			array(
				'default'           => (string) ( $tthn_defaults['cols'] ?? '4' ),
				'sanitize_callback' => static function ( $value ): string {
					$value = sanitize_key( (string) $value );
					return in_array( $value, array( '3', '4' ), true ) ? $value : '4';
				},
			)
		);
		$wp_customize->add_control(
			'tthn_footer_cols',
			array(
				'section'     => 'tthn_footer',
				'label'       => __( 'Số cột', 'tungleads-theme' ),
				'description' => __( 'Chọn 3 cột thì chỉ dùng Cột 1–3 (nội dung Cột 4 vẫn được giữ — đổi lại 4 là hiện ra).', 'tungleads-theme' ),
				'type'        => 'select',
				'choices'     => array(
					'4' => __( '4 cột', 'tungleads-theme' ),
					'3' => __( '3 cột', 'tungleads-theme' ),
				),
			)
		);

		$wp_customize->add_setting(
			'tthn_footer_logo',
			array(
				'default'           => (bool) ( $tthn_defaults['logo'] ?? true ),
				'sanitize_callback' => 'wp_validate_boolean',
			)
		);
		$wp_customize->add_control(
			'tthn_footer_logo',
			array(
				'section' => 'tthn_footer',
				'label'   => __( 'Hiện logo ở Cột 1 (logo đặt ở Site Identity)', 'tungleads-theme' ),
				'type'    => 'checkbox',
			)
		);

		/* ---- Từng cột: tiêu đề + nguồn nội dung + ô soạn thảo văn bản ---- */
		$tthn_sources = array(
			'editor' => __( 'Ô soạn thảo văn bản', 'tungleads-theme' ),
			'menu'   => __( 'Menu “Footer” (Appearance → Menus)', 'tungleads-theme' ),
		);

		foreach ( tthn_footer_columns_defaults() as $tthn_n => $tthn_col ) {
			$tthn_key = 'tthn_footer_col' . $tthn_n;
			/* translators: %d: số thứ tự cột footer */
			$tthn_name = sprintf( __( 'Cột %d', 'tungleads-theme' ), $tthn_n );

			$wp_customize->add_setting(
				$tthn_key . '_title',
				array(
					'default'           => (string) $tthn_col['title'],
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				$tthn_key . '_title',
				array(
					'section' => 'tthn_footer',
					/* translators: %s: tên cột, ví dụ "Cột 1" */
					'label'   => sprintf( __( '%s — tiêu đề (trống = không hiện)', 'tungleads-theme' ), $tthn_name ),
					'type'    => 'text',
				)
			);

			$wp_customize->add_setting(
				$tthn_key . '_source',
				array(
					'default'           => (string) $tthn_col['source'],
					'sanitize_callback' => static function ( $value ) use ( $tthn_sources ): string {
						$value = sanitize_key( (string) $value );
						return array_key_exists( $value, $tthn_sources ) ? $value : 'editor';
					},
				)
			);
			$wp_customize->add_control(
				$tthn_key . '_source',
				array(
					'section' => 'tthn_footer',
					/* translators: %s: tên cột, ví dụ "Cột 1" */
					'label'   => sprintf( __( '%s — nguồn nội dung', 'tungleads-theme' ), $tthn_name ),
					'type'    => 'select',
					'choices' => $tthn_sources,
				)
			);

			$wp_customize->add_setting(
				$tthn_key . '_content',
				array(
					'default'           => (string) $tthn_col['content'],
					// TTHN1.3 — `wp_kses_post` + cho phép `<iframe>` nhúng bản đồ/video (host tin cậy).
					'sanitize_callback' => 'tthn_footer_kses_content',
				)
			);
			$wp_customize->add_control(
				new \CP_Text_Editor_Control(
					$wp_customize,
					$tthn_key . '_content',
					array(
						'section'     => 'tthn_footer',
						/* translators: %s: tên cột, ví dụ "Cột 1" */
						'label'       => sprintf( __( '%s — nội dung', 'tungleads-theme' ), $tthn_name ),
						'description' => __( 'Dùng được token: {hotline} · {hotline_tel} · {email} · {year} · {site}.', 'tungleads-theme' ),
						'settings'    => $tthn_key . '_content',
					)
				)
			);
		}

		/* ---- Dòng cuối: bản quyền + ghi công ---- */
		$wp_customize->add_setting(
			'tthn_footer_copyright',
			array(
				'default'           => (string) ( $tthn_defaults['copyright'] ?? '' ),
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'tthn_footer_copyright',
			array(
				'section'     => 'tthn_footer',
				'label'       => __( 'Dòng cuối — bản quyền', 'tungleads-theme' ),
				'description' => __( 'Token: {year} = năm hiện tại · {site} = tên site · {hotline} · {email}. Trống = không hiện.', 'tungleads-theme' ),
				'type'        => 'text',
			)
		);

		/* TTHN1.3 — Dòng "Thiết kế bởi tungleads.com" KHÔNG còn ở đây: nay là markup CỐ ĐỊNH trong
		   `footer.php` (kèm link tungleads.com) theo yêu cầu Tùng 2026-09-16 → không sửa được từ admin. */

		/* Hotline TOÀN SITE — hiện ở topbar/header, footer và các nút "Gọi ngay" trong trang sản phẩm
		   (tất cả đều đi qua `tthn_hotline_display()` / `tthn_hotline_tel()`). Filter cùng tên vẫn ghi đè
		   được — không phá code/config đang dùng filter.
		   2026-09-16 (yêu cầu Tùng): 2 ô này CHUYỂN từ section "Footer Thaco Tải Hà Nội" sang **"Trang chủ Thaco Tải Hà Nội"**
		   (`tthn_home`) — ID setting GIỮ NGUYÊN nên giá trị đã nhập không mất; đặt `priority => 90` để nằm
		   CUỐI danh sách của section đó (mặc định của các control còn lại là 10). */
		$wp_customize->add_setting(
			'tthn_hotline_display',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'tthn_hotline_display',
			array(
				'section'     => 'tthn_home',
				'priority'    => 90,
				'label'       => __( 'Hotline — số hiển thị (toàn site)', 'tungleads-theme' ),
				'description' => __( 'Dùng cho topbar/header, footer và các nút “Gọi ngay” ở trang sản phẩm.', 'tungleads-theme' ),
				'type'        => 'text',
			)
		);

		$wp_customize->add_setting(
			'tthn_hotline_tel',
			array(
				'default'           => '',
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'tthn_hotline_tel',
			array(
				'section'     => 'tthn_home',
				'priority'    => 91,
				'label'       => __( 'Hotline — số để gọi (link tel:)', 'tungleads-theme' ),
				'description' => __( 'Khi tạo link gọi chỉ giữ chữ số và dấu +. Trống = lấy từ số hiển thị ở trên.', 'tungleads-theme' ),
				'type'        => 'text',
			)
		);
	}
);

/**
 * TTHN1.8 — Section "Header & Topbar Thaco Tải Hà Nội": màu topbar/header · chiều cao header · cỡ logo ·
 * bật/tắt + kéo thả thứ tự 6 mục · 1 khối HTML cùng hàng.
 *
 * Mặc định lấy từ `tthn_header_defaults()` (`functions.php`) — 1 nguồn sự thật cho cả 3 chỗ
 * (default của setting · fallback khi ô trống · tài liệu). Ô MÀU để trống = KHÔNG in CSS ⇒ giữ
 * nguyên màu gốc trong `thacotaihanoi.css` (mở Customizer lần đầu không đổi gì so với trước).
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$tthn_defaults = tthn_header_defaults();

		$wp_customize->add_section(
			'tthn_header',
			array(
				'title'       => __( 'Header & Topbar Thaco Tải Hà Nội', 'tungleads-theme' ),
				'description' => __( 'Màu sắc, chiều cao, cỡ logo và bố cục hàng header (logo · menu · ô tìm kiếm · tư vấn/hotline · giỏ hàng · khối HTML).', 'tungleads-theme' ),
				'priority'    => 25,
			)
		);

		/* ---------------------------------------------------------------- TOPBAR ---- */
		$wp_customize->add_setting(
			'tthn_header_topbar_show',
			array(
				'default'           => $tthn_defaults['topbar_show'] ? 1 : 0,
				'sanitize_callback' => static fn ( $value ): int => $value ? 1 : 0,
			)
		);
		$wp_customize->add_control(
			'tthn_header_topbar_show',
			array(
				'section'     => 'tthn_header',
				'label'       => __( 'Hiện thanh trên cùng (topbar)', 'tungleads-theme' ),
				'description' => __( 'Topbar vốn tự ẩn ở mobile (≤768px).', 'tungleads-theme' ),
				'type'        => 'checkbox',
			)
		);

		$wp_customize->add_setting(
			'tthn_header_topbar_bg',
			array(
				'default'           => '',
				'sanitize_callback' => static fn ( $value ): string => (string) ( sanitize_hex_color( (string) $value ) ?? '' ),
			)
		);
		$wp_customize->add_control(
			new \WP_Customize_Color_Control(
				$wp_customize,
				'tthn_header_topbar_bg',
				array(
					'section'     => 'tthn_header',
					'label'       => __( 'Topbar — màu nền', 'tungleads-theme' ),
					'description' => __( 'Để trống = giữ màu gốc (vàng). Bấm “Xoá” để về mặc định.', 'tungleads-theme' ),
				)
			)
		);

		$wp_customize->add_setting(
			'tthn_header_topbar_fg',
			array(
				'default'           => '',
				'sanitize_callback' => static fn ( $value ): string => (string) ( sanitize_hex_color( (string) $value ) ?? '' ),
			)
		);
		$wp_customize->add_control(
			new \WP_Customize_Color_Control(
				$wp_customize,
				'tthn_header_topbar_fg',
				array(
					'section'     => 'tthn_header',
					'label'       => __( 'Topbar — màu chữ', 'tungleads-theme' ),
					'description' => __( 'Áp cho cả chữ và link (số hotline) trong topbar. Để trống = màu gốc.', 'tungleads-theme' ),
				)
			)
		);

		$wp_customize->add_setting(
			'tthn_header_topbar_items',
			array(
				'default'           => (string) $tthn_defaults['topbar_items'],
				'sanitize_callback' => 'sanitize_textarea_field',
			)
		);
		$wp_customize->add_control(
			'tthn_header_topbar_items',
			array(
				'section'     => 'tthn_header',
				'label'       => __( 'Topbar — chữ bên trái (mỗi dòng 1 mục)', 'tungleads-theme' ),
				'description' => __( 'Xoá hết để ẩn phần chữ bên trái. Dòng trống bị bỏ qua.', 'tungleads-theme' ),
				'type'        => 'textarea',
				'input_attrs' => array( 'rows' => 4 ),
			)
		);

		$wp_customize->add_setting(
			'tthn_header_topbar_label',
			array(
				'default'           => (string) $tthn_defaults['topbar_label'],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$wp_customize->add_control(
			'tthn_header_topbar_label',
			array(
				'section'     => 'tthn_header',
				'label'       => __( 'Topbar — nhãn trước số hotline', 'tungleads-theme' ),
				'description' => __( 'Số hotline lấy từ "Trang chủ Thaco Tải Hà Nội → Hotline toàn site".', 'tungleads-theme' ),
				'type'        => 'text',
			)
		);
	}
);

/**
 * TTHN1.8 (tiếp) — Section "Header & Topbar Thaco Tải Hà Nội": phần HÀNG HEADER (nền · chiều cao · cỡ logo ·
 * bật/tắt + kéo thả 6 mục · khối HTML).
 *
 * Section này đăng ký ở 2 callback cho dễ đọc (topbar ở trên, hàng header ở đây) — WordPress cho
 * phép thêm setting/control vào section đã tạo.
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$tthn_defaults = tthn_header_defaults();

		/* ---------------------------------------------------------------- NỀN + CHIỀU CAO ---- */
		$wp_customize->add_setting(
			'tthn_header_header_bg',
			array(
				'default'           => '',
				'sanitize_callback' => static fn ( $value ): string => (string) ( sanitize_hex_color( (string) $value ) ?? '' ),
			)
		);
		$wp_customize->add_control(
			new \WP_Customize_Color_Control(
				$wp_customize,
				'tthn_header_header_bg',
				array(
					'section'     => 'tthn_header',
					'label'       => __( 'Header — màu nền', 'tungleads-theme' ),
					'description' => __( 'Để trống = giữ nền trắng mờ gốc. Màu đặc sẽ làm mất hiệu ứng trong mờ (blur).', 'tungleads-theme' ),
				)
			)
		);

		$wp_customize->add_setting(
			'tthn_header_header_height',
			array(
				'default'           => (string) $tthn_defaults['header_height'],
				// '' = chưa nhập → không in CSS; đã kéo thì kẹp 56–140.
				'sanitize_callback' => static fn ( $value ): string => '' === (string) $value ? '' : (string) max( 56, min( 140, absint( $value ) ) ),
			)
		);
		$wp_customize->add_control(
			'tthn_header_header_height',
			array(
				'section'     => 'tthn_header',
				'label'       => __( 'Header — chiều cao (px)', 'tungleads-theme' ),
				'description' => __( 'Chiều cao tối thiểu của hàng header. Chưa kéo = theo CSS của theme.', 'tungleads-theme' ),
				'type'        => 'range',
				'input_attrs' => array(
					'min'  => 56,
					'max'  => 140,
					'step' => 2,
				),
			)
		);

		/* ---------------------------------------------------------------- CỠ LOGO ---- */
		$wp_customize->add_setting(
			'tthn_header_logo_width',
			array(
				'default'           => (string) $tthn_defaults['logo_width'],
				// '' = chưa nhập → không in CSS; đã kéo thì kẹp 80–400.
				'sanitize_callback' => static fn ( $value ): string => '' === (string) $value ? '' : (string) max( 80, min( 400, absint( $value ) ) ),
			)
		);
		$wp_customize->add_control(
			'tthn_header_logo_width',
			array(
				'section'     => 'tthn_header',
				'label'       => __( 'Logo — độ lớn (px)', 'tungleads-theme' ),
				'description' => __( 'Kéo thanh để chỉnh bề ngang logo. Áp cho màn hình >768px; mobile giữ cỡ đã thiết kế (tối đa 160px).', 'tungleads-theme' ),
				'type'        => 'range',
				'input_attrs' => array(
					'min'  => 80,
					'max'  => 400,
					'step' => 5,
				),
			)
		);

		/* ------------------------------------------------- BỐ CỤC: BẬT/TẮT + KÉO THẢ ---- */
		$wp_customize->add_setting(
			'tthn_header_items',
			array(
				'default'           => (string) $tthn_defaults['items'],
				'sanitize_callback' => static function ( $value ): string {
					$tthn_known = array_keys( tthn_header_items_all() );
					$tthn_out   = array();
					foreach ( explode( ',', (string) $value ) as $tthn_key ) {
						$tthn_key = sanitize_key( $tthn_key );
						if ( in_array( $tthn_key, $tthn_known, true ) && ! in_array( $tthn_key, $tthn_out, true ) ) {
							$tthn_out[] = $tthn_key;
						}
					}

					return implode( ',', $tthn_out );
				},
			)
		);
		$wp_customize->add_control(
			new \CP_Header_Items_Control(
				$wp_customize,
				'tthn_header_items',
				array(
					'section'     => 'tthn_header',
					'label'       => __( 'Các mục trên hàng header — bật/tắt & kéo thả thứ tự', 'tungleads-theme' ),
					'description' => __( 'Tích để HIỆN (áp mọi khổ màn hình). Kéo ⋮⋮ để đổi thứ tự — thứ tự chỉ áp cho desktop >1024px; tablet/mobile giữ bố cục đã thiết kế.', 'tungleads-theme' ),
					'items'       => tthn_header_items_all(),
					'hints'       => array(
						'logo'    => __( 'ảnh logo', 'tungleads-theme' ),
						'menu'    => __( 'thanh menu chính', 'tungleads-theme' ),
						'search'  => __( 'ô tìm kiếm sản phẩm', 'tungleads-theme' ),
						'hotline' => __( 'số tư vấn', 'tungleads-theme' ),
						'cart'    => __( 'icon giỏ hàng', 'tungleads-theme' ),
						'html'    => __( 'dữ liệu HTML ở dưới', 'tungleads-theme' ),
					),
				)
			)
		);

		/* ---------------------------------------------------------------- KHỐI HTML ---- */
		$wp_customize->add_setting(
			'tthn_header_html',
			array(
				'default'           => '',
				'sanitize_callback' => static fn ( $value ): string => (string) wp_kses_post( (string) $value ),
			)
		);
		$wp_customize->add_control(
			'tthn_header_html',
			array(
				'section'     => 'tthn_header',
				'label'       => __( 'Dữ liệu HTML thêm vào header', 'tungleads-theme' ),
				'description' => __( 'Ví dụ: <b>Gọi ngay 0376.730.383</b> hoặc <a href="#">Nhận báo giá</a>. Nằm CÙNG HÀNG với logo/menu/search/tư vấn/giỏ (vị trí do mục “Khối HTML” ở trên quyết định).', 'tungleads-theme' ),
				'type'        => 'textarea',
				'input_attrs' => array( 'rows' => 3 ),
			)
		);

		$wp_customize->add_setting(
			'tthn_header_html_desktop_only',
			array(
				'default'           => $tthn_defaults['html_desktop_only'] ? 1 : 0,
				'sanitize_callback' => static fn ( $value ): int => $value ? 1 : 0,
			)
		);
		$wp_customize->add_control(
			'tthn_header_html_desktop_only',
			array(
				'section'     => 'tthn_header',
				'label'       => __( 'Khối HTML — chỉ hiện ở desktop (>1024px)', 'tungleads-theme' ),
				'description' => __( 'Bật (mặc định) để không phá bố cục tablet/mobile. Tắt thì khối HTML hiện ở mọi khổ.', 'tungleads-theme' ),
				'type'        => 'checkbox',
			)
		);
	}
);

/**
 * TTHN2.10 — Section "4 cụm nổi bật Thaco Tải Hà Nội": 4 cụm (tiêu đề + mô tả + icon) của dải nổi bật trang chủ.
 *
 * Mỗi cụm 3 control: TIÊU ĐỀ (text) · MÔ TẢ (text) · ICON (`WP_Customize_Media_Control` → attachment
 * ID; upload ảnh thì ảnh THAY icon SVG mặc định). Mặc định lấy `tthn_features_defaults()`
 * (`functions.php`) — ô để trống dùng lại mặc định; riêng **cụm 4 “Báo giá 24/7”: mô tả để trống =
 * tự lấy số hotline toàn site** (Customizer → “Trang chủ Thaco Tải Hà Nội”) nên phải để `default => ''`.
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$tthn_defaults = tthn_features_defaults();

		$wp_customize->add_section(
			'tthn_features',
			array(
				'title'       => __( '4 cụm nổi bật Thaco Tải Hà Nội', 'tungleads-theme' ),
				'description' => __( 'Dải 4 cụm nổi bật trên trang chủ (dưới khối hero). Mỗi cụm sửa được tiêu đề + mô tả, và có thể tải ảnh icon lên để THAY icon mặc định. Ô để trống thì cụm đó không hiện.', 'tungleads-theme' ),
				'priority'    => 36,
			)
		);

		for ( $tthn_n = 1; $tthn_n <= 4; $tthn_n++ ) {
			$tthn_key = 'tthn_feature' . $tthn_n;

			// Tiêu đề.
			$wp_customize->add_setting(
				$tthn_key . '_title',
				array(
					'default'           => (string) $tthn_defaults[ $tthn_n ]['title'],
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				$tthn_key . '_title',
				array(
					'section'     => 'tthn_features',
					'priority'    => $tthn_n * 10 + 1,
					/* translators: %d: số thứ tự cụm (1–4). */
					'label'       => sprintf( __( 'Cụm %d — tiêu đề', 'tungleads-theme' ), $tthn_n ),
					'type'        => 'text',
					'input_attrs' => array( 'placeholder' => (string) $tthn_defaults[ $tthn_n ]['title'] ),
				)
			);

			// Mô tả (cụm 4 để trống = lấy số hotline toàn site).
			$wp_customize->add_setting(
				$tthn_key . '_text',
				array(
					'default'           => (string) $tthn_defaults[ $tthn_n ]['text'],
					'sanitize_callback' => 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				$tthn_key . '_text',
				array(
					'section'     => 'tthn_features',
					'priority'    => $tthn_n * 10 + 2,
					/* translators: %d: số thứ tự cụm (1–4). */
					'label'       => sprintf( __( 'Cụm %d — mô tả', 'tungleads-theme' ), $tthn_n ),
					'type'        => 'text',
					'input_attrs' => array( 'placeholder' => (string) $tthn_defaults[ $tthn_n ]['text'] ),
				)
			);

			// Icon (upload thay icon mặc định).
			$wp_customize->add_setting(
				$tthn_key . '_icon',
				array(
					'default'           => 0,
					'sanitize_callback' => static fn ( $value ): int => absint( $value ),
				)
			);
			$wp_customize->add_control(
				new \WP_Customize_Media_Control(
					$wp_customize,
					$tthn_key . '_icon',
					array(
						'section'     => 'tthn_features',
						'priority'    => $tthn_n * 10 + 3,
						'mime_type'   => 'image',
						/* translators: %d: số thứ tự cụm (1–4). */
						'label'       => sprintf( __( 'Cụm %d — icon (ảnh thay icon mặc định)', 'tungleads-theme' ), $tthn_n ),
						'description' => __( 'Không chọn ảnh = dùng icon mặc định. Ảnh nên là PNG/SVG nền trong suốt, cạnh ~100px.', 'tungleads-theme' ),
					)
				)
			);
		}
	}
);


/**
 * TTHN1.9 — Section “Chi nhánh & Hotline Thaco Tải Hà Nội” (yêu cầu Tùng 2026-09-17).
 *
 * Danh sách hotline từng chi nhánh hiện ở box “Hỗ trợ trực tuyến” (sidebar trang chi tiết SP) —
 * TRƯỚC ĐÂY nhập ở plugin `pl-tien-ich-tungleads` (Settings → Thaco Tải Hà Nội), nay chuyển về Customizer vì đây
 * là nội dung hiển thị và hotline chính (`tthn_hotline_tel`) cũng ở đây ⇒ 1 chỗ sửa mọi số điện thoại.
 *
 * Giá trị setting = JSON `[{"name":"…","tel":"…"}, …]`; đọc ở front-end bằng `tthn_support_branches()`
 * (`functions.php`). `default` = danh sách 4 chi nhánh mặc định (`tthn_support_branches_default()`).
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			'tthn_branches',
			array(
				'title'       => __( 'Chi nhánh & Hotline Thaco Tải Hà Nội', 'tungleads-theme' ),
				'description' => __( 'Số hotline từng chi nhánh — hiện ở box “Hỗ trợ trực tuyến” trong sidebar trang chi tiết sản phẩm. Kéo thả để đổi thứ tự, bấm × để xoá.', 'tungleads-theme' ),
				'priority'    => 26,
			)
		);

		$wp_customize->add_setting(
			'tthn_branches',
			array(
				'default'           => tthn_support_branches_default_json(),
				'sanitize_callback' => 'tthn_sanitize_branches',
			)
		);

		if ( class_exists( 'CP_Branches_Repeater_Control' ) ) {
			$wp_customize->add_control(
				new CP_Branches_Repeater_Control(
					$wp_customize,
					'tthn_branches',
					array(
						'section'     => 'tthn_branches',
						'label'       => __( 'Danh sách chi nhánh', 'tungleads-theme' ),
						'description' => __( 'Mỗi dòng: Tên chi nhánh + số hotline. Bỏ trống hết = không hiện danh sách chi nhánh.', 'tungleads-theme' ),
						'settings'    => 'tthn_branches',
						'add_label'   => __( '+ Thêm chi nhánh', 'tungleads-theme' ),
						'priority'    => 10,
					)
				)
			);
		}
	}
);


/**
 * TTHN3.18 — Làm sạch JSON của repeater "Cam kết": mỗi dòng `label` (bắt buộc) + `icon` (phải là key của
 * `tthn_trust_icons()`, sai ⇒ `shield`); tối đa 12 dòng.
 *
 * @param string $value JSON từ Customizer.
 */
function tthn_sanitize_trust_items( $value ): string {
	$rows  = json_decode( (string) $value, true );
	$icons = tthn_trust_icons();
	$out   = array();
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$label = is_array( $row ) ? sanitize_text_field( (string) ( $row['label'] ?? '' ) ) : '';
		if ( '' === trim( $label ) ) {
			continue;
		}
		$icon  = (string) ( $row['icon'] ?? '' );
		$out[] = array(
			'label' => $label,
			'icon'  => isset( $icons[ $icon ] ) ? $icon : 'shield',
		);
		if ( count( $out ) >= 12 ) {
			break;
		}
	}
	return (string) wp_json_encode( $out );
}

/**
 * TTHN3.18 — Section "Cam kết (cột phải trang sản phẩm)": thêm / sửa / xoá / kéo thả từng dòng
 * (dùng lại control repeater của TTHN1.9). Đọc ở front end bằng `tthn_trust_box()` (`inc/woocommerce.php`).
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			'tthn_trust',
			array(
				'title'       => __( 'Cam kết (cột phải trang sản phẩm)', 'tungleads-theme' ),
				'description' => __( 'Ô “Cam kết Thaco Tải Hà Nội” ở cột phải trang chi tiết sản phẩm. Chưa nhập dòng nào = không hiện ô này.', 'tungleads-theme' ),
				'priority'    => 27,
			)
		);

		$wp_customize->add_setting(
			'tthn_trust_items',
			array(
				'default'           => '',
				'sanitize_callback' => 'tthn_sanitize_trust_items',
			)
		);

		if ( class_exists( 'CP_Branches_Repeater_Control' ) ) {
			$tthn_icon_opts = array();
			foreach ( tthn_trust_icons() as $tthn_k => $tthn_i ) {
				$tthn_icon_opts[ $tthn_k ] = $tthn_i[0];
			}
			$wp_customize->add_control(
				new CP_Branches_Repeater_Control(
					$wp_customize,
					'tthn_trust_items',
					array(
						'section'     => 'tthn_trust',
						'label'       => __( 'Danh sách cam kết', 'tungleads-theme' ),
						'description' => __( 'Mỗi dòng: nội dung cam kết + icon. Kéo thả để đổi thứ tự, bấm × để xoá (tối đa 12 dòng).', 'tungleads-theme' ),
						'settings'    => 'tthn_trust_items',
						'add_label'   => __( '+ Thêm cam kết', 'tungleads-theme' ),
						'fields'      => array(
							array(
								'key'         => 'label',
								'placeholder' => __( 'Bảo hành 3 năm', 'tungleads-theme' ),
							),
							array(
								'key'     => 'icon',
								'options' => $tthn_icon_opts,
							),
						),
					)
				)
			);
		}
	}
);

/**
 * TTHN2.12 — Ô chọn thiết bị hiển thị (mọi thiết bị · desktop & tablet · mobile) cho 3 khối trang chủ.
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$tthn_choices = tthn_device_choices();
		$tthn_targets = array(
			'tthn_features_device' => 'tthn_features',
			'tthn_tabs_device'     => 'tthn_home_tabs',
			'tthn_cats_device'     => 'tthn_home_cats',
		);
		foreach ( $tthn_targets as $tthn_id => $tthn_section ) {
			$wp_customize->add_setting(
				$tthn_id,
				array(
					'default'           => 'all',
					'sanitize_callback' => static fn ( $value ): string => array_key_exists( (string) $value, $tthn_choices ) ? (string) $value : 'all',
				)
			);
			$wp_customize->add_control(
				$tthn_id,
				array(
					'section'  => $tthn_section,
					'label'    => __( 'Thiết bị hiển thị khối này', 'tungleads-theme' ),
					'type'     => 'select',
					'choices'  => $tthn_choices,
					'priority' => 1,
				)
			);
		}
	}
);

/**
 * TTHN3.18 — Bật/tắt 2 nút mua hàng ở trang chi tiết SP: "Thêm vào giỏ hàng" và "Đặt hàng nhanh".
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			'tthn_single_buttons',
			array(
				'title'       => __( 'Trang sản phẩm — Nút mua hàng', 'tungleads-theme' ),
				'description' => __( 'Bật/tắt nút ở trang chi tiết sản phẩm. Nút Gọi / Zalo không bị ảnh hưởng.', 'tungleads-theme' ),
				'priority'    => 28,
			)
		);
		$tthn_opts = array(
			'tthn_single_show_cart'  => __( 'Hiện nút "Thêm vào giỏ hàng" (kèm ô số lượng)', 'tungleads-theme' ),
			'tthn_single_show_order' => __( 'Hiện nút "Đặt hàng nhanh"', 'tungleads-theme' ),
		);
		foreach ( $tthn_opts as $tthn_id => $tthn_label ) {
			$wp_customize->add_setting(
				$tthn_id,
				array(
					'default'           => 1,
					'sanitize_callback' => static fn ( $value ): int => $value ? 1 : 0,
				)
			);
			$wp_customize->add_control(
				$tthn_id,
				array(
					'section' => 'tthn_single_buttons',
					'label'   => $tthn_label,
					'type'    => 'checkbox',
				)
			);
		}
	}
);
