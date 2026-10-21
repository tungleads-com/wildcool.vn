<?php
/**
 * Skin WooCommerce theo mockup Thaco Tải Hà Nội — TOÀN BỘ bằng hook, KHÔNG copy template.
 *
 *   TTHN3.1 — trang cửa hàng / lưu trữ product_cat|product_tag
 *   TTHN3.2 — trang chi tiết sản phẩm
 *   TTHN3.3 — popup "Đặt hàng nhanh" · TTHN3.4 — giỏ hàng · TTHN3.5 — thanh toán
 *   TTHN3.7 — dải "Sản phẩm tương tự": 10 SP + nút cuộn ‹ › (tái dùng TTHN2.8)
 *   TTHN3.8 — tab "Mô tả": thu gọn + nút Xem thêm / Thu gọn (tái dùng `.tthn-shop-desc` của TTHN3.1)
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

// TTHN3.1 — 20 sản phẩm/trang (4 cột × 5 dòng). Phải đặt sớm: WooCommerce đọc
// filter này ở pre_get_posts (trước template_redirect). Prio 20 để thắng default 10 của theme cha.
add_filter( 'loop_shop_per_page', static fn () => 20, 20 );

/** Trang shop + lưu trữ taxonomy sản phẩm. */
function tthn_is_shop_archive(): bool {
	return function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() );
}

/** Trang chi tiết 1 sản phẩm. */
function tthn_is_single_product(): bool {
	return function_exists( 'is_product' ) && is_product();
}

/**
 * Script tách dải thumbnail gallery ra ô riêng + nút mũi tên — chỉ trang chi tiết SP.
 * TTHN3.3: kèm script popup "Đặt hàng nhanh" (chỉ khi plugin pl-tien-ich-tungleads đang bật).
 */
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( ! tthn_is_single_product() ) {
			return;
		}
		$rel  = '/assets/single-gallery.js';
		$path = get_stylesheet_directory() . $rel;
		wp_enqueue_script(
			'tthn-single-gallery',
			get_stylesheet_directory_uri() . $rel,
			array(),
			file_exists( $path ) ? (string) filemtime( $path ) : wp_get_theme()->get( 'Version' ),
			true
		);

		if ( ! function_exists( 'tlpi_quick_order_nonce' ) ) {
			return;
		}
		$qo_rel  = '/assets/quick-order.js';
		$qo_path = get_stylesheet_directory() . $qo_rel;
		wp_enqueue_script(
			'tthn-quick-order',
			get_stylesheet_directory_uri() . $qo_rel,
			array(),
			file_exists( $qo_path ) ? (string) filemtime( $qo_path ) : wp_get_theme()->get( 'Version' ),
			true
		);
		wp_localize_script(
			'tthn-quick-order',
			'tthnQuickOrder',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'i18n'    => array(
					'sending' => __( 'Đang gửi đơn…', 'tungleads-theme' ),
					'error'   => __( 'Chưa gửi được đơn. Vui lòng thử lại hoặc gọi hotline.', 'tungleads-theme' ),
				),
			)
		);
	},
	20
);

add_action(
	'template_redirect',
	static function (): void {
		$archive = tthn_is_shop_archive();
		$single  = tthn_is_single_product();
		if ( ! $archive && ! $single ) {
			return;
		}

		/* ---- Loop item → .tthn-card (dùng cho lưới shop VÀ sản phẩm liên quan) ---- */
		remove_action( 'woocommerce_before_shop_loop_item', 'woocommerce_template_loop_product_link_open', 10 );
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_product_link_close', 5 );
		remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
		add_action( 'woocommerce_before_shop_loop_item_title', 'tthn_loop_media_open', 5 );
		add_action( 'woocommerce_before_shop_loop_item_title', 'tthn_loop_body_open', 20 );
		add_action( 'woocommerce_shop_loop_item_title', 'tthn_loop_title', 10 );
		// TTHN4.2 — thông số + "Xem chi tiết" dưới tên xe (cùng markup với thẻ trang chủ).
		add_action(
			'woocommerce_after_shop_loop_item',
			static function (): void {
				global $product;
				if ( $product instanceof WC_Product ) {
					tthn_card_extras( $product );
				}
			},
			15
		);
		add_action( 'woocommerce_after_shop_loop_item', 'tthn_loop_body_close', 20 );
		/* 20:05 ngày 2026-09-14 — card KHÔNG còn nút nào: bỏ luôn nút "Thêm vào giỏ hàng" mặc định
		   của WooCommerce (trước đây filter `woocommerce_loop_add_to_cart_link` đổi nút đó thành
		   "Xem chi tiết"). Ảnh + tiêu đề trong card vẫn là link tới trang sản phẩm. */
		remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );

		/* ---- Wrapper chung: bỏ wrapper + breadcrumb mặc định ---- */
		remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
		remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
		remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

		if ( $archive ) {
			add_action( 'woocommerce_before_main_content', 'tthn_shop_open', 10 );
			add_action( 'woocommerce_after_main_content', 'tthn_shop_close', 10 );

			// Bỏ H1 trùng (pagehero đã in tiêu đề) + gỡ mô tả khỏi header mặc định
			// để render lại DƯỚI lưới sản phẩm (có nút thu gọn) trong tthn_shop_desc_below().
			add_filter( 'woocommerce_show_page_title', '__return_false' );
			remove_action( 'woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10 );
			remove_action( 'woocommerce_archive_description', 'woocommerce_product_archive_description', 10 );
			add_action( 'woocommerce_after_main_content', 'tthn_shop_desc_below', 5 );

			// Thanh công cụ: [số kết quả] … [nút khoảng giá] [sắp xếp]. WooCommerce in
			// result_count @20, catalog_ordering @30 trên hook này → bọc @19/@35.
			add_action( 'woocommerce_before_shop_loop', 'tthn_shop_toolbar_open', 19 );
			add_action( 'woocommerce_before_shop_loop', 'tthn_price_filter_bar', 25 );
			add_action( 'woocommerce_before_shop_loop', 'tthn_brand_logos_bar', 32 ); // TTHN3.13 — logo thương hiệu, bên PHẢI ô sắp xếp
			add_action( 'woocommerce_before_shop_loop', 'tthn_shop_toolbar_close', 35 );
			// Khi lọc ra 0 sản phẩm, hook trên không chạy → vẫn in nút giá để người dùng bỏ lọc.
			// Cùng lý do với logo thương hiệu: lọc hãng ra 0 SP vẫn phải còn logo để bỏ lọc.
			add_action(
				'woocommerce_no_products_found',
				static function (): void {
					tthn_shop_toolbar_open();
					tthn_price_filter_bar();
					tthn_brand_logos_bar();
					tthn_shop_toolbar_close();
				},
				5
			);
		}

		if ( $single ) {
			add_action( 'woocommerce_before_main_content', 'tthn_single_open', 10 );
			add_action( 'woocommerce_after_main_content', 'tthn_single_close', 10 );
			add_action( 'woocommerce_single_product_summary', 'tthn_single_cat_label', 4 );

			// Bọc giá trong hộp sáng + badge % giảm.
			add_action( 'woocommerce_single_product_summary', 'tthn_single_price_box_open', 9 );
			add_action( 'woocommerce_single_product_summary', 'tthn_single_price_box_close', 11 );

			// Nút "ĐẶT HÀNG NHANH" nằm trong form giỏ (chỉ có khi SP có giá). Hàng Gọi + Zalo gắn vào `summary` @31
			// (ngay sau form giỏ @30) để LUÔN hiện, kể cả SP chưa có giá (form giỏ không được in).
			add_action( 'woocommerce_before_add_to_cart_button', 'tthn_single_buynow_btn', 5 );
			add_action( 'woocommerce_single_product_summary', 'tthn_single_hotline_btn', 31 );

			// TTHN3.17 — "Sản phẩm đã xem" KHÔNG còn dưới gallery: in thành dải riêng ở cuối trang (`tthn_single_close()`).

			// Mũi tên điều hướng cho gallery flexslider.
			add_filter( 'woocommerce_single_product_carousel_options', 'tthn_gallery_carousel_options' );

			// Tách "sản phẩm liên quan" khỏi div.product để đặt full-width nền xám.
			remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20 );

			// Tách cụm tabs mô tả/đánh giá ra ô riêng (render lại trong tthn_single_close).
			remove_action( 'woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10 );

			// Bỏ H2 "Mô tả" lặp trong panel (nhãn tab đã có chữ này).
			add_filter( 'woocommerce_product_description_heading', '__return_null' );

			// Mô tả ngắn: hộp nổi bật + thu gọn sẵn (nút Xem thêm / Thu gọn).
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
			add_action( 'woocommerce_single_product_summary', 'tthn_single_short_desc', 20 );
		}
	}
);

/* ============================ TTHN3.1 — SHOP ============================ */

function tthn_shop_open(): void {
	echo '<section class="tthn-pagehero"><div class="tthn-container">';
	woocommerce_breadcrumb(
		array(
			'wrap_before' => '<nav class="tthn-breadcrumb">',
			'wrap_after'  => '</nav>',
		)
	);
	echo '<h1>' . esc_html( wp_strip_all_tags( (string) woocommerce_page_title( false ) ) ) . '</h1>';
	echo '</div></section>';

	echo '<section class="tthn-section"><div class="tthn-container"><div class="tthn-shop">';
	echo '<aside class="tthn-shop-aside">';
	tthn_product_cat_box(); // tái dùng style sidebar của trang chi tiết SP (.tthn-side-box / .tthn-side-cats).
	tthn_featured_box();
	echo '</aside><div class="tthn-shop-main">';
}

/**
 * Thư viện icon (key => [nhãn tiếng Việt, path SVG 24×24 stroke]) cho ô "Cam kết" — Admin chọn icon từng dòng
 * trong Customizer ("Cam kết (cột phải trang sản phẩm)"). Thêm icon: thêm 1 dòng ở đây.
 *
 * @return array<string,array{0:string,1:string}>
 */
function tthn_trust_icons(): array {
	return array(
		'shield'  => array( __( 'Khiên bảo vệ', 'tungleads-theme' ), 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10zM9 12l2 2 4-4' ),
		'gem'     => array( __( 'Kim cương', 'tungleads-theme' ), 'M6 3h12l4 6-10 13L2 9zM11 3 8 9l4 13 4-13-3-6M2 9h20' ),
		'drop'    => array( __( 'Giọt nước', 'tungleads-theme' ), 'M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z' ),
		'layers'  => array( __( 'Các lớp', 'tungleads-theme' ), 'm12 2 10 5-10 5L2 7zM2 12l10 5 10-5M2 17l10 5 10-5' ),
		'tag'     => array( __( 'Nhãn giá', 'tungleads-theme' ), 'M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82zM7 7h.01' ),
		'check'   => array( __( 'Dấu tick', 'tungleads-theme' ), 'M22 11.08V12a10 10 0 1 1-5.93-9.14M22 4 12 14.01l-3-3' ),
		'truck'   => array( __( 'Xe tải', 'tungleads-theme' ), 'M1 3h15v13H1zM16 8h4l3 3v5h-7zM5.5 21a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zM18.5 21a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z' ),
		'phone'   => array( __( 'Điện thoại', 'tungleads-theme' ), 'M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z' ),
		'clock'   => array( __( 'Đồng hồ', 'tungleads-theme' ), 'M12 22a10 10 0 1 0 0-20 10 10 0 0 0 0 20zM12 6v6l4 2' ),
		'star'    => array( __( 'Ngôi sao', 'tungleads-theme' ), 'M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z' ),
		'wrench'  => array( __( 'Cờ lê (bảo dưỡng)', 'tungleads-theme' ), 'M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z' ),
		'thumb'   => array( __( 'Hài lòng', 'tungleads-theme' ), 'M7 10v12M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88z' ),
		'heart'   => array( __( 'Trái tim', 'tungleads-theme' ), 'M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7z' ),
		'award'   => array( __( 'Huy chương', 'tungleads-theme' ), 'M12 15a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM8.21 13.89 7 23l5-3 5 3-1.21-9.12' ),
	);
}

/**
 * Ô "Cam kết Thaco Tải Hà Nội" ở cột phải trang chi tiết SP — icon + dòng chữ hoa.
 * Dữ liệu: Customizer → "Cam kết (cột phải trang sản phẩm)" (theme_mod `tthn_trust_items`, JSON
 * `[{"label":"…","icon":"shield"}, …]`). Chưa nhập dòng nào ⇒ không in cả ô (không có dữ liệu mặc định).
 */
function tthn_trust_box(): void {
	$icons = tthn_trust_icons();
	$rows  = json_decode( (string) get_theme_mod( 'tthn_trust_items', '' ), true );
	$items = array(); // [nhãn, path SVG].
	foreach ( is_array( $rows ) ? $rows : array() as $row ) {
		$label = is_array( $row ) ? trim( (string) ( $row['label'] ?? '' ) ) : '';
		if ( '' === $label ) {
			continue;
		}
		$key     = (string) ( $row['icon'] ?? '' );
		$items[] = array( $label, $icons[ $key ][1] ?? $icons['shield'][1] );
	}
	// Filter cũ vẫn ghi đè được bằng code.
	$items = (array) apply_filters( 'tthn_trust_items', $items );
	if ( ! $items ) {
		return;
	}

	echo '<div class="tthn-side-box tthn-trust-box"><h4>' . esc_html__( 'Cam kết Thaco Tải Hà Nội', 'tungleads-theme' ) . '</h4>';
	echo '<div class="tthn-trust-list">';
	foreach ( $items as $it ) {
		printf(
			'<div class="tthn-trust-item"><span class="tthn-trust-item__ic" aria-hidden="true">'
			. '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="%s"/></svg>'
			. '</span><span class="tthn-trust-item__label">%s</span></div>',
			esc_attr( (string) ( $it[1] ?? '' ) ),
			esc_html( (string) ( $it[0] ?? '' ) )
		);
	}
	echo '</div></div>';
}

function tthn_shop_close(): void {
	echo '</div></div></div></section>';
}

/**
 * Mô tả danh mục / trang cửa hàng — render DƯỚI lưới sản phẩm, thu gọn sẵn + nút "Xem thêm".
 * Nội dung lấy từ 2 hàm mặc định đã gỡ khỏi header ở template_redirect.
 */
function tthn_shop_desc_below(): void {
	if ( ! function_exists( 'woocommerce_taxonomy_archive_description' ) ) {
		return;
	}

	ob_start();
	woocommerce_taxonomy_archive_description();
	woocommerce_product_archive_description();
	$html = trim( (string) ob_get_clean() );
	if ( '' === $html ) {
		return;
	}

	echo '<div class="tthn-shop-desc">';
	echo '<div class="tthn-shop-desc__body">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	echo '<button type="button" class="tthn-shop-desc__toggle" aria-expanded="false">'
		. '<span class="tthn-shop-desc__more">' . esc_html__( 'Xem thêm', 'tungleads-theme' ) . '</span>'
		. '<span class="tthn-shop-desc__less">' . esc_html__( 'Thu gọn', 'tungleads-theme' ) . '</span>'
		. '</button>';
	echo '</div>';
	?>
<script>
(function () {
	var box = document.currentScript.previousElementSibling;
	var btn = box && box.querySelector('.tthn-shop-desc__toggle');
	if ( ! btn ) { return; }
	btn.addEventListener('click', function () {
		var open = box.classList.toggle('is-open');
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
	});
})();
</script>
	<?php
}

function tthn_shop_toolbar_open(): void {
	echo '<div class="tthn-shop-toolbar">';
}

function tthn_shop_toolbar_close(): void {
	echo '</div>';
}

/** Định dạng giá cho nhãn thanh kéo: 100000000 → "100 triệu", 1500000000 → "1,5 tỷ" (JS `assets/price-range.js` dùng cùng quy tắc). */
function tthn_price_label( int $v ): string {
	if ( $v >= 1000000000 ) {
		return rtrim( rtrim( number_format( $v / 1000000000, 2, ',', '' ), '0' ), ',' ) . ' tỷ';
	}
	return number_format( $v / 1000000, 0, ',', '.' ) . ' triệu';
}

/**
 * TTHN3.1 — Thanh kéo khoảng giá 2 đầu (100 triệu – 3 tỷ, bước 50 triệu) — dùng query var min_price / max_price
 * sẵn có của WooCommerce. Thả tay là tự lọc (JS `assets/price-range.js`).
 * Ở đầu mút (min/max mặc định) KHÔNG gửi tham số → URL sạch. Giữ nguyên tham số orderby hiện tại.
 */
function tthn_price_filter_bar(): void {
	$limit_min = 100000000;
	$limit_max = 3000000000;
	$step      = 50000000;

	$base = is_shop() ? get_permalink( wc_get_page_id( 'shop' ) ) : get_term_link( get_queried_object() );
	if ( ! $base || is_wp_error( $base ) ) {
		return;
	}

	$orderby = isset( $_GET['orderby'] ) ? sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cur_min = isset( $_GET['min_price'] ) ? (int) $_GET['min_price'] : $limit_min; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cur_max = isset( $_GET['max_price'] ) && (int) $_GET['max_price'] > 0 ? (int) $_GET['max_price'] : $limit_max; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$cur_min = max( $limit_min, min( $cur_min, $limit_max ) );
	$cur_max = max( $cur_min, min( $cur_max, $limit_max ) );
	$active  = ( $cur_min > $limit_min || $cur_max < $limit_max );
	$span    = $limit_max - $limit_min;
	$brand_slug = tthn_brand_param();
	?>
	<form class="tthn-price-range" method="get" action="<?php echo esc_url( $base ); ?>" data-min="<?php echo esc_attr( (string) $limit_min ); ?>" data-max="<?php echo esc_attr( (string) $limit_max ); ?>" data-step="<?php echo esc_attr( (string) $step ); ?>">
		<?php if ( '' !== $orderby ) : ?>
			<input type="hidden" name="orderby" value="<?php echo esc_attr( $orderby ); ?>">
		<?php endif; ?>
		<?php if ( '' !== $brand_slug ) : ?>
			<input type="hidden" name="tthn_brand" value="<?php echo esc_attr( $brand_slug ); ?>">
		<?php endif; ?>
		<div class="tthn-price-range__head">
			<span class="tthn-price-range__label"><?php esc_html_e( 'Khoảng giá:', 'tungleads-theme' ); ?></span>
			<output class="tthn-price-range__value"><?php echo esc_html( tthn_price_label( $cur_min ) . ' – ' . tthn_price_label( $cur_max ) ); ?></output>
			<?php if ( $active ) : ?>
				<a class="tthn-price-range__reset" href="<?php echo esc_url( '' !== $orderby ? add_query_arg( 'orderby', $orderby, $base ) : $base ); ?>"><?php esc_html_e( 'Xoá lọc', 'tungleads-theme' ); ?></a>
			<?php endif; ?>
		</div>
		<div class="tthn-price-range__slider" style="--lo: <?php echo esc_attr( (string) round( ( $cur_min - $limit_min ) / $span * 100, 2 ) ); ?>%; --hi: <?php echo esc_attr( (string) round( ( $cur_max - $limit_min ) / $span * 100, 2 ) ); ?>%;">
			<input type="range" name="min_price" min="<?php echo esc_attr( (string) $limit_min ); ?>" max="<?php echo esc_attr( (string) $limit_max ); ?>" step="<?php echo esc_attr( (string) $step ); ?>" value="<?php echo esc_attr( (string) $cur_min ); ?>" aria-label="<?php esc_attr_e( 'Giá thấp nhất', 'tungleads-theme' ); ?>">
			<input type="range" name="max_price" min="<?php echo esc_attr( (string) $limit_min ); ?>" max="<?php echo esc_attr( (string) $limit_max ); ?>" step="<?php echo esc_attr( (string) $step ); ?>" value="<?php echo esc_attr( (string) $cur_max ); ?>" aria-label="<?php esc_attr_e( 'Giá cao nhất', 'tungleads-theme' ); ?>">
		</div>
	</form>
	<?php
}

/** TTHN3.13 — slug thương hiệu đang lọc trên trang cửa hàng/danh mục (`?tthn_brand=kia`), '' nếu không lọc. */
function tthn_brand_param(): string {
	return isset( $_GET['tthn_brand'] ) ? sanitize_title( wp_unslash( $_GET['tthn_brand'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
}

/** TTHN3.13 — lọc sản phẩm theo thương hiệu NGAY TRÊN trang hiện tại (cửa hàng hoặc 1 danh mục), giữ nguyên tiêu đề + thanh công cụ. */
add_action( 'woocommerce_product_query', static function ( WP_Query $q ): void {
	$slug = tthn_brand_param();
	if ( '' === $slug || ! taxonomy_exists( 'product_brand' ) ) {
		return;
	}
	$tax   = (array) $q->get( 'tax_query' );
	$tax[] = array( 'taxonomy' => 'product_brand', 'field' => 'slug', 'terms' => $slug );
	$q->set( 'tax_query', $tax );
} );

/**
 * TTHN3.13 — Dải logo thương hiệu (taxonomy `product_brand` của WooCommerce) trong thanh công cụ.
 * Bấm logo = lọc các dòng xe của thương hiệu đó TẠI CHỖ (`?tthn_brand=slug` + `woocommerce_product_query`), giữ danh mục,
 * sắp xếp, khoảng giá đang chọn; bấm lại logo đang sáng = bỏ lọc. (KHÔNG dùng `?product_brand=`: query var đó biến trang
 * thành archive thương hiệu — đổi tiêu đề, mất thanh công cụ — đã thử.) Chỉ hiện thương hiệu CÓ ảnh (term meta `thumbnail_id`).
 */
function tthn_brand_logos_bar(): void {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return;
	}

	$brands = get_terms( array( 'taxonomy' => 'product_brand', 'hide_empty' => false ) );
	if ( is_wp_error( $brands ) || ! $brands ) {
		return;
	}

	$cur = tthn_brand_param();
	if ( is_shop() || is_tax( 'product_brand' ) ) {
		// Trang thương hiệu: lọc chồng 2 hãng luôn ra 0 SP → logo trỏ về trang cửa hàng; hãng đang xem coi như đang chọn.
		$base = get_permalink( wc_get_page_id( 'shop' ) );
		if ( is_tax( 'product_brand' ) ) {
			$cur = get_queried_object()->slug;
		}
	} else {
		$base = get_term_link( get_queried_object() );
	}
	if ( ! $base || is_wp_error( $base ) ) {
		return;
	}
	// Giữ mọi tham số đang có (sắp xếp, khoảng giá…) khi đổi thương hiệu; bỏ `paged` (đổi bộ lọc thì về trang 1).
	$keep = array_diff_key( map_deep( wp_unslash( $_GET ), 'sanitize_text_field' ), array( 'tthn_brand' => 1, 'paged' => 1 ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$items = '';
	foreach ( $brands as $brand ) {
		$thumb_id = (int) get_term_meta( $brand->term_id, 'thumbnail_id', true );
		if ( ! $thumb_id ) {
			continue;
		}
		$active = ( $cur === $brand->slug );
		$img    = wp_get_attachment_image( $thumb_id, 'medium', false, array( 'alt' => $brand->name, 'loading' => 'lazy' ) );
		// Chưa có sản phẩm → chỉ hiện logo (span), không gắn link.
		$has  = $brand->count > 0;
		$href = add_query_arg( $active ? $keep : $keep + array( 'tthn_brand' => $brand->slug ), $base );
		$items .= sprintf(
			'<%1$s class="tthn-brand-logos__item%2$s"%3$s title="%4$s">%5$s</%1$s>',
			$has ? 'a' : 'span',
			$active ? ' is-active' : ( $has ? '' : ' is-static' ),
			$has ? ' href="' . esc_url( $href ) . '"' . ( $active ? ' aria-current="true"' : '' ) : '',
			esc_attr( $brand->name ),
			$img
		);
	}

	if ( '' !== $items ) {
		echo '<div class="tthn-brand-logos" aria-label="' . esc_attr__( 'Thương hiệu', 'tungleads-theme' ) . '">' . $items . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- từng phần đã escape ở trên.
	}
}

/* -------- loop item (shop + related) -------- */

function tthn_loop_media_open(): void {
	global $product;
	$url = $product instanceof WC_Product ? get_permalink( $product->get_id() ) : '#';
	echo '<div class="tthn-card-media"><a href="' . esc_url( $url ) . '">';
}

function tthn_loop_body_open(): void {
	echo '</a></div><div class="tthn-card-body">';
}

function tthn_loop_title(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	printf(
		'<h3 class="tthn-card-title"><a href="%s">%s</a></h3>',
		esc_url( get_permalink( $product->get_id() ) ),
		esc_html( $product->get_name() )
	);
}

function tthn_loop_body_close(): void {
	echo '</div>';
}

/**
 * TTHN3.1 — Ảnh thiếu `alt`: lấy tên sản phẩm (bài viết cha của ảnh) làm alt.
 * Đo 21:30 ngày 2026-09-14: 29/46 ảnh ở trang danh mục không có alt → hại SEO + screen reader.
 */
add_filter(
	'wp_get_attachment_image_attributes',
	static function ( $attr, $attachment ) {
		if ( ! empty( $attr['alt'] ) || empty( $attachment->post_parent ) ) {
			return $attr;
		}
		$tthn_title = get_the_title( $attachment->post_parent );
		if ( $tthn_title ) {
			$attr['alt'] = $tthn_title;
		}
		return $attr;
	},
	10,
	2
);

/* ========================= TTHN3.2 — SINGLE ========================= */

function tthn_single_open(): void {
	echo '<section class="tthn-section tthn-single-section"><div class="tthn-container">';
	woocommerce_breadcrumb(
		array(
			'wrap_before' => '<nav class="tthn-breadcrumb tthn-breadcrumb--bar">',
			'wrap_after'  => '</nav>',
		)
	);
	echo '<div class="tthn-single-layout"><div class="tthn-single-main">';
}

function tthn_single_close(): void {
	// Bảng "Thông số kỹ thuật" — thẻ riêng trong cột chính, trên ô mô tả/tabs.
	tthn_single_spec_table();

	// Cụm tabs mô tả/đánh giá — ô nội dung riêng trong cột chính.
	if ( function_exists( 'woocommerce_output_product_data_tabs' ) ) {
		echo '<div class="tthn-single-tabs tthn-card">';
		woocommerce_output_product_data_tabs();
		echo '</div>';
	}

	echo '</div>'; // .tthn-single-main

	// Cột phải (sibling của .tthn-single-main trong lưới 9/3).
	echo '<aside class="tthn-single-side">';
	tthn_single_support_box();
	tthn_trust_box();
	echo '</aside>';
	echo '</div>'; // .tthn-single-layout
	echo '</div></section>'; // .tthn-container / .tthn-single-section

	// TTHN3.7 — Sản phẩm liên quan: dải full-width nền xám, CUỘN NGANG + nút ‹ › (tái dùng TTHN2.8).
	// Cờ `tthn_related_scroller_flag( true )` bật cho 2 filter `woocommerce_product_loop_start/_end`:
	// nhờ vậy bọc được ĐÚNG `ul.products` (nút nằm giữa chiều cao dải SP, không phải giữa tiêu đề + dải)
	// mà KHÔNG phải copy template `single-product/related.php` của WooCommerce.
	if ( function_exists( 'woocommerce_output_related_products' ) ) {
		echo '<section class="tthn-section tthn-related-band"><div class="tthn-container">';
		tthn_related_scroller_flag( true );
		woocommerce_output_related_products();
		tthn_related_scroller_flag( false );
		echo '</div></section>';
	}

	// TTHN3.17 — "Sản phẩm đã xem": dải ngang dưới "Sản phẩm tương tự"; tự hiện khi JS có dữ liệu (xem recent-viewed.js).
	tthn_recent_viewed_box();

	// Dải CTA cuối trang.
	$tel  = tthn_hotline_tel();
	$disp = tthn_hotline_display();
	echo '<section class="tthn-section alt"><div class="tthn-container"><div class="tthn-cta"><div>';
	echo '<h3>' . esc_html__( 'Cần tư vấn chọn xe tải phù hợp?', 'tungleads-theme' ) . '</h3>';
	echo '<p>' . esc_html__( 'Đội ngũ Thaco Tải Hà Nội sẵn sàng tư vấn, báo giá và hỗ trợ trả góp miễn phí.', 'tungleads-theme' ) . '</p>';
	echo '</div>';
	if ( '' !== $disp ) { // Chưa nhập hotline ⇒ không in nút gọi.
		echo '<a class="tthn-btn tthn-btn-accent" href="tel:' . esc_attr( $tel ) . '"><span>'
			. esc_html__( 'Gọi ngay', 'tungleads-theme' )
			. ' <span class="tthn-tel-num">' . esc_html( $disp ) . '</span></span></a>';
	}
	echo '</div></div></section>';
}

/** Nhãn danh mục phía trên tiêu đề sản phẩm. */
/* ========================= TTHN3.7 — "SẢN PHẨM TƯƠNG TỰ": 10 SP + NÚT CUỘN ‹ › ========================= */

/**
 * TTHN3.7 — Dải "Sản phẩm tương tự" hiển thị bao nhiêu sản phẩm.
 *
 * WooCommerce mặc định **4** (`woocommerce_output_related_products()` → `posts_per_page = 4`) — đo
 * TRƯỚC TTHN3.7 ở 1440: dải `1400 / 1400px` ⇒ **không cuộn được**, không có nút nào để bấm.
 * Yêu cầu Tùng 2026-09-16: **10** sản phẩm. 10 thẻ × 250px + gap 20 = **2700px > 1360px** ⇒ dải
 * cuộn được và nút ‹ › mới có việc. Đổi số bằng filter `tthn_related_per_page`.
 */
function tthn_related_per_page(): int {
	return max( 1, (int) apply_filters( 'tthn_related_per_page', 10 ) );
}

/** TTHN3.7 — Số sản phẩm tương tự (WC đọc `posts_per_page` tại filter này). */
add_filter(
	'woocommerce_output_related_products_args',
	static function ( $tthn_args ) {
		$tthn_args['posts_per_page'] = tthn_related_per_page();
		return $tthn_args;
	}
);

/**
 * TTHN3.7 — Cờ "đang in dải Sản phẩm tương tự" cho 2 filter bên dưới.
 *
 * KHÔNG thay được bằng `is_product()`: `woocommerce_product_loop_start` chạy cho **mọi** vòng lặp sản
 * phẩm (shop, lưới shortcode, upsell…) nên phải bật/tắt quanh ĐÚNG một lệnh gọi related.
 */
function tthn_related_scroller_flag( ?bool $tthn_set = null ): bool {
	static $tthn_on = false;
	if ( null !== $tthn_set ) {
		$tthn_on = $tthn_set;
	}
	return $tthn_on;
}

/** TTHN3.7 — Mở `.tthn-scroller` + nút ‹ ngay TRƯỚC `ul.products` của dải tương tự. */
add_filter(
	'woocommerce_product_loop_start',
	static function ( $tthn_html ) {
		if ( ! tthn_related_scroller_flag() ) {
			return $tthn_html;
		}
		return tthn_scroller_open_markup() . $tthn_html;
	}
);

/** TTHN3.7 — Nút › + đóng `.tthn-scroller` ngay SAU `</ul>`. */
add_filter(
	'woocommerce_product_loop_end',
	static function ( $tthn_html ) {
		if ( ! tthn_related_scroller_flag() ) {
			return $tthn_html;
		}
		return $tthn_html . tthn_scroller_close_markup();
	}
);

/* ========================= TTHN3.8 — TAB "MÔ TẢ": THU GỌN + NÚT XEM THÊM / THU GỌN ========================= */

/**
 * TTHN3.8 — Thay callback của tab "Mô tả" bằng bản THU GỌN.
 *
 * Đo TRƯỚC TTHN3.8 (2026-09-16, `/san-pham/bang-gia-cua-nhua-pvc-cao-cap/`): panel `#tab-description`
 * cao **5229px** với **6430 ký tự / 57 `<p>`** — “bức tường chữ” ngay dưới thanh tabs và **không có
 * nút thu gọn** (mô tả NGẮN ở cột phải đã có nút từ TTHN3.2 nên chỗ thiếu đúng là tab này).
 *
 * KHÔNG copy template `single-product/tabs/description.php`: chỉ đổi `callback` trong filter
 * `woocommerce_product_tabs` (H2 “Mô tả” đã bị bỏ từ TTHN3.2 qua `woocommerce_product_description_heading`).
 */
add_filter(
	'woocommerce_product_tabs',
	static function ( array $tthn_tabs ): array {
		if ( isset( $tthn_tabs['description'] ) ) {
			$tthn_tabs['description']['callback'] = 'tthn_single_description_tab';
		}
		return $tthn_tabs;
	},
	20
);

/**
 * TTHN3.8 — Nội dung tab "Mô tả": tái dùng khối thu gọn `.tthn-shop-desc` (TTHN3.1) + modifier
 * `.tthn-single-desc` (CSS riêng cho tab: bỏ kẻ trên/đẩy cách, giữ typography của panel, ngưỡng cao hơn).
 *
 * `the_content()` được đệm qua `ob_start()` y như callback gốc của WooCommerce ⇒ shortcode/page-builder
 * trong mô tả vẫn chạy; guard ẩn nút khi nội dung ngắn là của TTHN3.2 (JS đo `scrollHeight`).
 */
function tthn_single_description_tab(): void {
	ob_start();
	the_content();
	$tthn_html = trim( (string) ob_get_clean() );
	if ( '' === $tthn_html ) {
		return;
	}

	echo '<div class="tthn-shop-desc tthn-single-desc">';
	echo '<div class="tthn-shop-desc__body">' . $tthn_html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- nội dung bài do WordPress render qua `the_content()`.
	echo '<button type="button" class="tthn-shop-desc__toggle" aria-expanded="false">'
		. '<span class="tthn-shop-desc__more">' . esc_html__( 'Xem thêm', 'tungleads-theme' ) . '</span>'
		. '<span class="tthn-shop-desc__less">' . esc_html__( 'Thu gọn', 'tungleads-theme' ) . '</span>'
		. '</button>';
	echo '</div>';
	?>
<script>
(function () {
	var box  = document.currentScript.previousElementSibling;
	var btn  = box && box.querySelector('.tthn-shop-desc__toggle');
	var body = box && box.querySelector('.tthn-shop-desc__body');
	if (!btn || !body) { return; }
	// Nội dung vốn ngắn hơn mức thu gọn → không cần nút (giống TTHN3.2).
	if (body.scrollHeight <= body.clientHeight + 4) { btn.hidden = true; return; }
	btn.addEventListener('click', function () {
		var open = box.classList.toggle('is-open');
		btn.setAttribute('aria-expanded', open ? 'true' : 'false');
	});
})();
</script>
	<?php
}

function tthn_single_cat_label(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$terms = get_the_terms( $product->get_id(), 'product_cat' );
	if ( $terms && ! is_wp_error( $terms ) ) {
		echo '<span class="tthn-card-cat">' . esc_html( $terms[0]->name ) . '</span>';
	}
}

/**
 * TTHN3.2 — Bảng "Thông số kỹ thuật" dưới ô mô tả.
 * Đọc post meta `_tlpi_spec_*` do plugin `pl-tien-ich-tungleads` lưu (tự lùi về tên cũ `_tlthn_spec_*` cho sản phẩm nhập trước v1.0.0). Trường rỗng thì bỏ qua;
 * không có trường nào → không in gì. Nhãn + icon là phần trình bày nên định ở child theme.
 */
function tthn_single_spec_items(): array {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return array();
	}

	// key meta (bỏ tiền tố _tlpi_spec_) => [nhãn, path SVG 24×24 stroke].
	$rows = array(
		'dim_overall'      => array( __( 'Kích thước tổng thể (DxRxC)', 'tungleads-theme' ), 'M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7' ),
		'size'             => array( __( 'Kích thước lọt lòng thùng (DxRxC)', 'tungleads-theme' ), 'M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7' ),
		'wheelbase'        => array( __( 'Chiều dài cơ sở', 'tungleads-theme' ), 'M3 12h18M3 8v8M21 8v8' ),
		'ground_clearance' => array( __( 'Khoảng sáng gầm xe', 'tungleads-theme' ), 'M12 3v18M8 7l4-4 4 4M8 17l4 4 4-4' ),
		'cabin_width'      => array( __( 'Kích thước Cabin (chiều rộng)', 'tungleads-theme' ), 'M4 21h16M6 21V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17M14 12h.01' ),
		'payload'          => array( __( 'Khối lượng chở cho phép', 'tungleads-theme' ), 'm12 2 10 5-10 5L2 7l10-5zM2 12l10 5 10-5M2 17l10 5 10-5' ),
		'gross_weight'     => array( __( 'Khối lượng toàn bộ', 'tungleads-theme' ), 'M6 3h12l3 18H3L6 3zM12 8a2 2 0 1 0 0 .01' ),
		'seats'            => array( __( 'Số chỗ ngồi', 'tungleads-theme' ), 'M7 3v8a2 2 0 0 0 2 2h8M7 13v8M17 13v8M5 21h14' ),
		'engine'           => array( __( 'Động cơ', 'tungleads-theme' ), 'M3 3h18v18H3zM3 9h18M9 3v18' ),
		'warranty'         => array( __( 'Bảo hành', 'tungleads-theme' ), 'M12 22s8-3.6 8-10V5l-8-3-8 3v7c0 6.4 8 10 8 10zM9 12l2 2 4-4' ),
	);

	// Danh sách + NHÃN do plugin quyết định (Settings → PL Tiện Ích → tab "Thông số SP": đổi tên / xoá / thêm / sắp xếp);
	// theme chỉ gán ICON (theo key đã biết, key mới = icon danh sách chung). Plugin cũ (chưa có hàm) ⇒ dùng bảng mặc định ở trên.
	$generic = 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01';
	if ( function_exists( 'tlpi_spec_fields' ) ) {
		$list = array();
		foreach ( tlpi_spec_fields() as $key => $def ) {
			$list[ $key ] = array( (string) $def[0], $rows[ $key ][1] ?? $generic );
		}
		$rows = $list;
	}

	$items = array();
	foreach ( $rows as $key => $def ) {
		$val = trim( (string) $product->get_meta( '_tlpi_spec_' . $key ) );
		if ( '' === $val ) {
			// TƯƠNG THÍCH NGƯỢC: sản phẩm nhập trước v1.0.0 lưu meta tên cũ `_tlthn_spec_*`.
			$val = trim( (string) $product->get_meta( '_tlthn_spec_' . $key ) );
		}
		if ( '' !== $val ) {
			$items[] = array( $def[0], $def[1], $val );
		}
	}
	// Thông số KHÁC do admin thêm tuỳ ý (plugin: meta `_tlpi_spec_extra`) — icon danh sách chung.
	$extra = $product->get_meta( '_tlpi_spec_extra' );
	foreach ( is_array( $extra ) ? $extra : array() as $r ) {
		$label = trim( (string) ( $r['label'] ?? '' ) );
		$val   = trim( (string) ( $r['value'] ?? '' ) );
		if ( '' !== $label && '' !== $val ) {
			$items[] = array( $label, 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01', $val );
		}
	}
	return $items;
}

/** TTHN3.2 — Thẻ riêng "Thông số kỹ thuật" (lưới 2 cột) dưới thẻ sản phẩm, trên ô mô tả/đánh giá. */
function tthn_single_spec_table(): void {
	$items = tthn_single_spec_items();
	if ( ! $items ) {
		return;
	}

	echo '<div class="tthn-spec tthn-card">';
	echo '<h3 class="tthn-spec__title">' . esc_html__( 'Thông số kỹ thuật', 'tungleads-theme' ) . '</h3>';
	echo '<dl class="tthn-spec__grid">';
	foreach ( $items as $it ) {
		list( $label, $path, $val ) = $it;
		printf(
			'<div class="tthn-spec__row"><span class="tthn-spec__ic" aria-hidden="true">'
			. '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="%s"/></svg>'
			. '</span><span class="tthn-spec__text"><dt class="tthn-spec__label">%s</dt><dd class="tthn-spec__value">%s</dd></span></div>',
			esc_attr( $path ),
			esc_html( $label ),
			nl2br( esc_html( $val ) )
		);
	}
	echo '</dl></div>';
}

/**
 * TTHN3.2 — Mô tả ngắn: hộp nổi bật, thu gọn sẵn + nút Xem thêm / Thu gọn.
 * Thay `woocommerce_template_single_excerpt`. Giữ class gốc để CSS/JS khác không vỡ.
 */
function tthn_single_short_desc(): void {
	global $post;
	$html = $post ? apply_filters( 'woocommerce_short_description', $post->post_excerpt ) : '';
	if ( '' === trim( (string) $html ) ) {
		return;
	}

	echo '<div class="tthn-short-desc woocommerce-product-details__short-description">'
		. $html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		. '</div>';
}

/** Hàng nút liên hệ: "Gọi ngay" (cam) + "Chat Zalo" (xanh) — cùng dòng, dưới nút mua. */
function tthn_single_hotline_btn(): void {
	$tel  = tthn_hotline_tel();
	$disp = tthn_hotline_display();
	$zalo = (string) apply_filters( 'tthn_zalo_url', 'https://zalo.me/' . preg_replace( '/\D/', '', $tel ) );

	$ic_phone = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';
	$ic_zalo  = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>';

	echo '<div class="tthn-contact-row">';
	// Chưa nhập hotline ⇒ ẩn nút Gọi + Zalo (Zalo dựng từ số hotline); nút "Yêu cầu báo giá" vẫn in.
	if ( '' !== $disp ) {
		printf(
			'<a class="tthn-contact-btn tthn-contact-btn--call" href="tel:%s"><span class="tthn-contact-btn__ic" aria-hidden="true">%s</span><span>%s <span class="tthn-tel-num">%s</span></span></a>',
			esc_attr( $tel ),
			$ic_phone, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'Gọi ngay', 'tungleads-theme' ),
			esc_html( $disp )
		);
		printf(
			'<a class="tthn-contact-btn tthn-contact-btn--zalo" href="%s" target="_blank" rel="nofollow noopener"><span class="tthn-contact-btn__ic" aria-hidden="true">%s</span><span>%s</span></a>',
			esc_url( $zalo ),
			$ic_zalo, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html__( 'Chat Zalo', 'tungleads-theme' )
		);
	}
	// Hàng 2 của khối liên hệ: "Yêu cầu báo giá" rộng bằng Gọi + Zalo cộng lại (grid-column 1/-1). Mở popup form (JS); tắt JS → về form cuối trang chủ.
	printf(
		'<a class="tthn-contact-btn tthn-contact-btn--quote" href="%s" data-tthn-quote-open><span class="tthn-contact-btn__ic" aria-hidden="true">%s</span><span>%s</span></a>',
		esc_url( home_url( '/#lien-he' ) ),
		tthn_quote_icon( '' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html__( 'Yêu cầu báo giá', 'tungleads-theme' )
	);
	echo '</div>';
}

/**
 * TTHN3.16 — Khung "Sản phẩm đã xem" dưới gallery. Danh sách lưu ở localStorage của khách và vẽ bằng JS
 * (`assets/recent-viewed.js`) vì trang được cache (LiteSpeed) — không dùng cookie/PHP theo khách.
 * PHP chỉ in khung (ẩn sẵn) kèm dữ liệu SP hiện tại để JS ghi vào danh sách.
 */
function tthn_recent_viewed_box(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$img = get_the_post_thumbnail_url( $product->get_id(), 'woocommerce_gallery_thumbnail' );
	printf(
		'<section class="tthn-section tthn-recent" data-id="%d" data-title="%s" data-url="%s" data-img="%s" hidden><div class="tthn-container"><h3 class="tthn-recent__title">%s</h3><ul class="tthn-recent__list"></ul></div></section>',
		(int) $product->get_id(),
		esc_attr( $product->get_name() ),
		esc_url( get_permalink( $product->get_id() ) ),
		esc_url( $img ? $img : wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' ) ),
		esc_html__( 'Sản phẩm đã xem', 'tungleads-theme' )
	);
}

/** TTHN3.15 — Icon "tờ phiếu" dùng cho nút + tiêu đề popup báo giá. */
function tthn_quote_icon( string $class ): string {
	return '<svg' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>';
}

/**
 * TTHN3.15 — Popup "Yêu cầu báo giá" ở trang chi tiết SP (mọi SP, có giá hay không).
 * Nội dung = form `.tthn-quote` DÙNG CHUNG (`tthn_quote_form()` → plugin PL Tiện Ích v1.3.0, cấu hình ở tab "Form tư vấn")
 * kèm khung tên + ảnh sản phẩm; tên sản phẩm đi theo email qua `note` (tag `[_note]`).
 * Gửi xong quay lại đúng trang SP kèm `?quote=ok|err&tlpi_pop=1` → popup mở lại để báo kết quả.
 */
function tthn_quote_popup(): void {
	global $product;
	if ( ! tthn_is_single_product() || ! $product instanceof WC_Product ) {
		return;
	}

	$status = isset( $_GET['quote'] ) && 'product' === ( $_GET['tlpi_pop'] ?? '' ) ? sanitize_key( wp_unslash( $_GET['quote'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ đọc cờ hiển thị thông báo.
	$intro  = '<div class="tthn-quick-order__product"><span class="tthn-quick-order__thumb">' . wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) )
		. '</span><span class="tthn-quick-order__meta"><span class="tthn-quick-order__name">' . esc_html( $product->get_name() ) . '</span></span></div>';
	?>
<dialog class="tthn-consult-pop" id="tthn-quote-pop"<?php echo in_array( $status, array( 'ok', 'err' ), true ) ? ' data-open' : ''; ?> aria-label="<?php esc_attr_e( 'Yêu cầu báo giá', 'tungleads-theme' ); ?>">
	<button type="button" class="tthn-quick-order__close" data-tthn-quote-close aria-label="<?php esc_attr_e( 'Đóng', 'tungleads-theme' ); ?>">&times;</button>
	<?php
	tthn_quote_form(
		array(
			'status'     => $status,
			'pop'        => 'product',
			'return'     => (string) get_permalink( $product->get_id() ),
			'note'       => $product->get_name(),
			'intro_html' => $intro,
		)
	);
	?>
</dialog>
	<?php
}
add_action( 'wp_footer', 'tthn_quote_popup', 5 );

/**
 * TTHN3.3 — Nút "ĐẶT HÀNG NHANH" (ô lớn cạnh nút "Thêm vào giỏ").
 * Có JS + plugin bật → mở popup đặt nhanh; JS tắt/plugin tắt → link gọi hotline.
 */
function tthn_single_buynow_btn(): void {
	global $product;

	if ( ! get_theme_mod( 'tthn_single_show_order', 1 ) ) { // TTHN3.18 — tắt trong Customizer.
		return;
	}

	$ic_bag = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0"/></svg>';

	$data = '';
	if ( function_exists( 'tlpi_quick_order_nonce' ) && $product instanceof WC_Product && $product->is_purchasable() ) {
		$data = ' data-tthn-quick-order="' . esc_attr( (string) $product->get_id() ) . '"';
	}

	// Link dự phòng (JS tắt) là `tel:` hotline; chưa nhập hotline và không có popup đặt nhanh ⇒ nút vô dụng → không in.
	if ( '' === tthn_hotline_tel() && '' === $data ) {
		return;
	}

	printf(
		'<a class="tthn-buynow" href="tel:%s"%s><span class="tthn-buynow__ic" aria-hidden="true">%s</span><span class="tthn-buynow__txt"><strong>%s</strong></span></a>',
		esc_attr( tthn_hotline_tel() ),
		$data, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- đã esc_attr khi dựng.
		$ic_bag, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		esc_html__( 'Đặt hàng nhanh', 'tungleads-theme' )
	);
}

/**
 * TTHN3.3 — Popup "Đặt hàng nhanh" (chỉ trang chi tiết SP).
 * In ở `wp_footer` để không phụ thuộc vị trí trong luồng template.
 * Chỉ in khi plugin `pl-tien-ich-tungleads` đang bật (thiếu hàm nonce = thiếu handler AJAX).
 */
function tthn_quick_order_popup(): void {
	if ( ! tthn_is_single_product() || ! function_exists( 'tlpi_quick_order_nonce' ) || ! get_theme_mod( 'tthn_single_show_order', 1 ) ) {
		return;
	}

	global $product;
	if ( ! $product instanceof WC_Product || ! $product->is_purchasable() ) {
		return;
	}
	?>
<div class="tthn-quick-order" id="tthn-quick-order" hidden>
	<div class="tthn-quick-order__overlay" data-tthn-qo-close></div>
	<div class="tthn-quick-order__dialog" role="dialog" aria-modal="true" aria-labelledby="tthn-qo-title">
		<button type="button" class="tthn-quick-order__close" data-tthn-qo-close aria-label="<?php esc_attr_e( 'Đóng', 'tungleads-theme' ); ?>">&times;</button>
		<h3 class="tthn-quick-order__title" id="tthn-qo-title"><?php esc_html_e( 'Đặt hàng nhanh', 'tungleads-theme' ); ?></h3>

		<form class="tthn-quick-order__form" method="post" action="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-tthn-qo-form>
			<input type="hidden" name="action" value="tlpi_quick_order">
			<input type="hidden" name="nonce" value="<?php echo esc_attr( tlpi_quick_order_nonce() ); ?>">
			<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $product->get_id() ); ?>">
			<input type="text" name="tlpi_hp" class="tthn-quick-order__hp" tabindex="-1" autocomplete="off" aria-hidden="true">

			<div class="tthn-quick-order__product">
				<span class="tthn-quick-order__thumb"><?php echo wp_kses_post( $product->get_image( 'woocommerce_gallery_thumbnail' ) ); ?></span>
				<span class="tthn-quick-order__meta">
					<span class="tthn-quick-order__name"><?php echo esc_html( $product->get_name() ); ?></span>
					<span class="tthn-quick-order__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
				</span>
				<label class="tthn-quick-order__qty">
					<span class="tthn-quick-order__qty-label"><?php esc_html_e( 'SL', 'tungleads-theme' ); ?></span>
					<input type="number" name="qty" value="1" min="1" max="99" inputmode="numeric" aria-label="<?php esc_attr_e( 'Số lượng', 'tungleads-theme' ); ?>">
				</label>
			</div>

			<label class="tthn-quick-order__field">
				<span><?php esc_html_e( 'Họ tên người nhận', 'tungleads-theme' ); ?> <em>*</em></span>
				<input type="text" name="name" required autocomplete="name">
			</label>
			<label class="tthn-quick-order__field">
				<span><?php esc_html_e( 'Số điện thoại', 'tungleads-theme' ); ?> <em>*</em></span>
				<input type="tel" name="phone" required inputmode="tel" autocomplete="tel">
			</label>
			<label class="tthn-quick-order__field">
				<span><?php esc_html_e( 'Địa chỉ nhận hàng', 'tungleads-theme' ); ?> <em>*</em></span>
				<input type="text" name="address" required autocomplete="street-address">
			</label>
			<label class="tthn-quick-order__field">
				<span><?php esc_html_e( 'Ghi chú (không bắt buộc)', 'tungleads-theme' ); ?></span>
				<textarea name="note" rows="2"></textarea>
			</label>

			<button type="submit" class="tthn-quick-order__submit"><span class="tthn-quick-order__submit-ic" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/></svg></span><?php esc_html_e( 'Gửi đơn hàng', 'tungleads-theme' ); ?></button>
			<p class="tthn-quick-order__msg" role="status" aria-live="polite"></p>
			<p class="tthn-quick-order__note"><?php esc_html_e( 'Thaco Tải Hà Nội sẽ gọi xác nhận đơn trước khi giao hàng.', 'tungleads-theme' ); ?></p>
		</form>
	</div>
</div>
	<?php
}
// Prio 5: phải in TRƯỚC `wp_print_footer_scripts` (prio 20) để script tìm thấy popup.
add_action( 'wp_footer', 'tthn_quick_order_popup', 5 );

/**
 * Giá gốc & giá bán (xử lý cả biến thể: lấy khoảng giảm lớn nhất).
 *
 * @return array{0: float, 1: float} [giá gốc, giá bán]
 */
function tthn_regular_sale_price( WC_Product $product ): array {
	if ( $product->is_type( 'variable' ) ) {
		return array(
			(float) $product->get_variation_regular_price( 'max' ),
			(float) $product->get_variation_sale_price( 'min' ),
		);
	}
	return array( (float) $product->get_regular_price(), (float) $product->get_sale_price() );
}

/** % giảm giá (0 nếu không giảm hợp lệ). */
function tthn_sale_percent( ?WC_Product $product ): int {
	if ( ! $product instanceof WC_Product || ! $product->is_on_sale() ) {
		return 0;
	}
	list( $regular, $sale ) = tthn_regular_sale_price( $product );
	if ( $regular <= 0 || $sale <= 0 || $sale >= $regular ) {
		return 0;
	}
	return (int) round( ( $regular - $sale ) / $regular * 100 );
}

/**
 * Badge sale trên ảnh: đổi "Giảm giá!" -> "-N%" (mọi nơi: shop, single, liên quan).
 *
 * @param string     $html
 * @param \WP_Post    $post
 * @param WC_Product  $product
 */
add_filter(
	'woocommerce_sale_flash',
	static function ( $html, $post, $product ) {
		$pct = tthn_sale_percent( $product instanceof WC_Product ? $product : null );
		return '<span class="onsale">'
			. ( $pct > 0 ? '-' . esc_html( (string) $pct ) . '%' : esc_html__( 'SALE', 'tungleads-theme' ) )
			. '</span>';
	},
	10,
	3
);

/** SP đang xem có giá không (giá rỗng = SP "liên hệ báo giá"). */
function tthn_single_has_price(): bool {
	global $product;
	return $product instanceof WC_Product && '' !== $product->get_price();
}

/** Mở hộp giá (giá do WooCommerce in ở prio 10; tag "Tiết kiệm" in ở _close). */
function tthn_single_price_box_open(): void {
	if ( ! tthn_single_has_price() ) {
		return; // SP chưa có giá → không in hộp giá (đóng cũng bỏ qua, xem _close).
	}
	global $product;
	$label = ( $product instanceof WC_Product && $product->is_on_sale() )
		? __( 'Giá ưu đãi', 'tungleads-theme' )
		: __( 'Giá bán', 'tungleads-theme' );
	echo '<div class="tthn-price-box">'
		. '<div class="tthn-price-box__head">'
		. '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.2"/></svg>'
		. esc_html( $label )
		. '</div>';
}

/** Đóng hộp giá + tag "Tiết kiệm <số tiền>" (đặt SAU .price để nằm dưới giá). */
function tthn_single_price_box_close(): void {
	global $product;

	if ( ! tthn_single_has_price() ) {
		return;
	}

	if ( $product instanceof WC_Product && $product->is_on_sale() ) {
		list( $regular, $sale ) = tthn_regular_sale_price( $product );
		$diff = $regular - $sale;
		if ( $diff > 0 ) {
			echo '<span class="tthn-price-off">'
				. '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 5 5 19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>'
				. esc_html__( 'Tiết kiệm', 'tungleads-theme' ) . ' '
				. wp_kses_post( wc_price( $diff ) )
				. '</span>';
		}
	}

	echo '</div>';
}

/** Bật mũi tên prev/next cho carousel ảnh sản phẩm (flexslider của WooCommerce). */
function tthn_gallery_carousel_options( $options ) {
	$options['directionNav'] = true;
	return $options;
}

/** Box "Danh mục sản phẩm" cho sidebar. */
function tthn_product_cat_box(): void {
	echo '<div class="tthn-side-box"><h4>' . esc_html__( 'Danh mục sản phẩm', 'tungleads-theme' ) . '</h4>';
	echo '<ul class="tthn-side-cats">';
	wp_list_categories(
		array(
			'taxonomy'   => 'product_cat',
			'title_li'   => '',
			'show_count' => true,
			'hide_empty' => true,
			'depth'      => 1,
		)
	);
	echo '</ul></div>';
}

/**
 * Box "Sản phẩm nổi bật" dưới "Danh mục sản phẩm" (cột trái trang cửa hàng/danh mục) — TTHN3.20.
 * Lấy các SP tick "Nổi bật" trong admin (ngôi sao ở Sản phẩm → Tất cả sản phẩm); hiện 4, nhiều hơn thì có nút "Xem thêm"
 * mở nốt phần còn lại (tối đa 30). Không có SP nổi bật nào ⇒ không in hộp.
 */
function tthn_featured_box(): void {
	$items = wc_get_products(
		array(
			'status'   => 'publish',
			'featured' => true,
			'limit'    => 30,
			'orderby'  => 'date',
			'order'    => 'DESC',
		)
	);
	if ( ! $items ) {
		return;
	}

	$show = 4;
	echo '<div class="tthn-side-box tthn-featured-box"><h4>' . esc_html__( 'Sản phẩm nổi bật', 'tungleads-theme' ) . '</h4>';
	echo '<ul class="tthn-side-news">';
	foreach ( $items as $i => $item ) {
		printf(
			'<li%s><a href="%s"><span class="tthn-side-news__thumb">%s</span>'
			. '<span class="tthn-side-news__text"><span class="tthn-side-news__name">%s</span>'
			. '<span class="tthn-side-news__price">%s</span></span></a></li>',
			$i >= $show ? ' hidden' : '',
			esc_url( get_permalink( $item->get_id() ) ),
			$item->get_image( 'woocommerce_gallery_thumbnail' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			esc_html( $item->get_name() ),
			wp_kses_post( $item->get_price_html() )
		);
	}
	echo '</ul>';
	if ( count( $items ) > $show ) {
		echo '<button type="button" class="tthn-featured-box__more" aria-expanded="false" data-more="' . esc_attr__( 'Xem thêm', 'tungleads-theme' ) . '" data-less="' . esc_attr__( 'Thu gọn', 'tungleads-theme' ) . '">' . esc_html__( 'Xem thêm', 'tungleads-theme' ) . '</button>';
		?>
<script>
(function () {
	var b = document.currentScript.previousElementSibling;
	b.addEventListener('click', function () {
		var open = b.getAttribute('aria-expanded') !== 'true';
		b.parentNode.querySelectorAll('.tthn-side-news li:nth-child(n+<?php echo (int) $show + 1; ?>)').forEach(function (li) { li.hidden = !open; });
		b.setAttribute('aria-expanded', open ? 'true' : 'false');
		b.textContent = open ? b.dataset.less : b.dataset.more;
	});
})();
</script>
		<?php
	}
	echo '</div>';
}

/** Box "Hỗ trợ trực tuyến" cho sidebar. */
function tthn_single_support_box(): void {
	$tel  = tthn_hotline_tel();
	$disp = tthn_hotline_display();
	$icon = '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.9.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/></svg>';

	$branches = tthn_support_branches();
	// Chưa nhập hotline lẫn chi nhánh ⇒ không in cả hộp.
	if ( '' === $disp && ! $branches ) {
		return;
	}

	echo '<div class="tthn-side-box tthn-side-support">';
	echo '<h4>' . esc_html__( 'Hỗ trợ trực tuyến', 'tungleads-theme' ) . '</h4>';
	if ( '' !== $disp ) {
		echo '<p class="tthn-side-support-label">' . esc_html__( 'Tư vấn bán hàng', 'tungleads-theme' ) . '</p>';
		echo '<a class="tthn-side-support-tel" href="tel:' . esc_attr( $tel ) . '">'
			. '<span class="ic" aria-hidden="true">' . $icon . '</span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			. esc_html( $disp ) . '</a>';
	}

	// TTHN1.9 — Nguồn dữ liệu: Customizer → “Chi nhánh & Hotline Thaco Tải Hà Nội” (theme_mod `tthn_branches`),
	// đọc qua `tthn_support_branches()`; filter `tthn_support_branches` nằm TRONG helper đó nên vẫn ghi
	// đè được bằng code như trước. (Trước 2026-09-17 danh sách này nằm ở plugin `pl-tien-ich-tungleads`.)
	if ( $branches ) {
		echo '<ul class="tthn-side-branches">';
		foreach ( $branches as $branch ) {
			$name = isset( $branch['name'] ) ? trim( (string) $branch['name'] ) : '';
			$num  = isset( $branch['tel'] ) ? trim( (string) $branch['tel'] ) : '';
			if ( '' === $name || '' === $num ) {
				continue;
			}
			printf(
				'<li><a href="tel:%s"><span class="tthn-side-branch__name">%s</span><span class="tthn-side-branch__num">%s</span></a></li>',
				esc_attr( preg_replace( '/\D/', '', $num ) ),
				esc_html( $name ),
				esc_html( $num )
			);
		}
		echo '</ul>';
	}

	echo '<p class="tthn-side-support-note">' . esc_html__( 'Gọi ngay để nhận báo giá & khảo sát miễn phí.', 'tungleads-theme' ) . '</p>';
	echo '</div>';
}

/* ============================ TTHN3.4 — CART ============================ */

/** Trang giỏ hàng (`/cart/`). */
function tthn_is_cart_page(): bool {
	return function_exists( 'is_cart' ) && is_cart();
}

/** Trang thanh toán (`/checkout/`) — loại trừ trang "đơn đã nhận" (`/checkout/order-received/`). */
function tthn_is_checkout_page(): bool {
	return function_exists( 'is_checkout' ) && is_checkout()
		&& ! ( function_exists( 'is_order_received_page' ) && is_order_received_page() );
}

/**
 * TTHN3.6 — Trang hoàn tất đơn hàng (`/checkout/order-received/`).
 * WooCommerce trả `is_checkout() === true` cho endpoint này, nhưng ta cố ý loại nó khỏi
 * `tthn_is_checkout_page()` để không chèn hero "Thanh toán"; trang này có hero riêng.
 */
function tthn_is_order_received_page(): bool {
	return function_exists( 'is_order_received_page' ) && is_order_received_page();
}

/**
 * TTHN3.6 — Nút "Về trang chủ" ở cuối trang hoàn tất đơn.
 * Gắn vào `woocommerce_thankyou` (chạy bên trong nội dung shortcode, sau card chi tiết đơn).
 */
add_action( 'woocommerce_thankyou', 'tthn_thankyou_home_button', 30 );
function tthn_thankyou_home_button(): void {
	if ( ! tthn_is_order_received_page() ) {
		return;
	}

	echo '<div class="tthn-thankyou-actions"><a class="tthn-btn tthn-btn-primary" href="' . esc_url( home_url( '/' ) ) . '">'
		. esc_html__( 'Về trang chủ', 'tungleads-theme' ) . '</a></div>';
}

/**
 * TTHN3.4 + TTHN3.5 — Bọc nội dung shortcode WooCommerce trong hero + container của site.
 * `page.php` của theme cha không có container, cũng không in tiêu đề trang.
 *
 * @param string $title   Tiêu đề H1 của trang.
 * @param string $class   Class đặt trên `.tthn-container` (vd `tthn-cart`, `tthn-checkout`).
 * @param string $content Nội dung gốc của trang.
 */
function tthn_woo_page_wrap( string $title, string $class, string $content ): string {
	ob_start();
	woocommerce_breadcrumb(
		array(
			'wrap_before' => '<nav class="tthn-breadcrumb">',
			'wrap_after'  => '</nav>',
		)
	);
	$crumb = (string) ob_get_clean();

	$hero = '<section class="tthn-pagehero"><div class="tthn-container">' . $crumb
		. '<h1>' . esc_html( $title ) . '</h1></div></section>';

	return $hero . '<section class="tthn-section ' . esc_attr( $class ) . '-section"><div class="tthn-container ' . esc_attr( $class ) . '">'
		. $content . '</div></section>';
}

/**
 * TTHN3.4 + TTHN3.5 — Gắn hero/container cho trang có shortcode WooCommerce.
 * Guard: chỉ main query trong vòng lặp (không đụng excerpt/widget/query phụ).
 */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		// Trang Giỏ hàng/Thanh toán mà WooCommerce cài sẵn bằng BLOCK (`wp:woocommerce/cart|checkout`) → ép về shortcode:
		// toàn bộ skin TTHN3.4–3.6 + rút gọn trường form (filter `woocommerce_checkout_fields`) chỉ áp dụng cho form cổ điển.
		$cart_block     = false !== strpos( $content, 'wp:woocommerce/cart' );
		$checkout_block = false !== strpos( $content, 'wp:woocommerce/checkout' );
		if ( tthn_is_cart_page() ) {
			return tthn_woo_page_wrap( __( 'Giỏ hàng', 'tungleads-theme' ), 'tthn-cart', $cart_block ? '[woocommerce_cart]' : $content );
		}
		if ( tthn_is_order_received_page() ) {
			// TTHN3.6 — phải kiểm tra TRƯỚC `tthn_is_checkout_page()` (trang này là checkout endpoint).
			return tthn_woo_page_wrap( __( 'Đặt hàng thành công', 'tungleads-theme' ), 'tthn-thankyou', $checkout_block ? '[woocommerce_checkout]' : $content );
		}
		if ( tthn_is_checkout_page() ) {
			return tthn_woo_page_wrap( __( 'Thanh toán', 'tungleads-theme' ), 'tthn-checkout', $checkout_block ? '[woocommerce_checkout]' : $content );
		}
		return $content;
	},
	5
);

/** TTHN3.5 — dời khối mã giảm giá xuống dưới "Tổng" (assets/checkout-coupon.js). */
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		if ( ! tthn_is_checkout_page() ) {
			return;
		}
		$rel  = '/assets/checkout-coupon.js';
		$path = get_stylesheet_directory() . $rel;
		wp_enqueue_script(
			'tthn-checkout-coupon',
			get_stylesheet_directory_uri() . $rel,
			array(),
			file_exists( $path ) ? (string) filemtime( $path ) : wp_get_theme()->get( 'Version' ),
			true
		);
	}
);

/**
 * TTHN3.5 — Tiêu đề "Đơn hàng của bạn" nằm TRONG thẻ `#order_review`.
 *
 * WooCommerce 11 in `<h3 id="order_review_heading">` RA NGOÀI `#order_review`
 * (`templates/checkout/form-checkout.php` dòng 54) để phục vụ layout 2 cột → tiêu đề bị
 * tách khỏi thẻ trắng. Ta ẩn bản ngoài bằng CSS và in bản của mình bằng hook chạy
 * BÊN TRONG `#order_review` (prio 5 — trước bảng đơn hàng ở prio 10).
 *
 * An toàn với AJAX: `update_order_review` chỉ thay fragment `.woocommerce-checkout-review-order-table`
 * (`WC_AJAX`, `includes/class-wc-ajax.php`), KHÔNG thay cả `#order_review` → tiêu đề không mất,
 * và AJAX gọi thẳng `woocommerce_order_review()` nên cũng không bị in trùng.
 */
function tthn_order_review_title(): void {
	// Dùng lại đúng chuỗi của WooCommerce để ăn theo bản dịch tiếng Việt ("Đơn hàng của bạn").
	echo '<h3 class="tthn-order-review__title">' . esc_html__( 'Your order', 'woocommerce' ) . '</h3>';
}
add_action( 'woocommerce_checkout_order_review', 'tthn_order_review_title', 5 );

/**
 * TTHN3.5 — Rút gọn form "Thông tin thanh toán" (yêu cầu của Tùng).
 *
 * 1. Gộp "Họ" + "Tên" → 1 trường "Họ và tên": bỏ `billing_last_name`, tên đầy đủ lưu ở
 *    `billing_first_name` — cùng cách TTHN3.3 lưu tên khách đặt nhanh.
 *    `get_formatted_billing_full_name()` ghép họ + tên nên vẫn in ra đúng tên đầy đủ.
 * 2. Bỏ 4 trường: Tên công ty · Quốc gia/Khu vực · Căn hộ-dãy phòng · Mã bưu điện.
 * 3. Email: không bắt buộc (vẫn kiểm tra định dạng nếu khách có nhập).
 * 4. Sắp thứ tự + độ rộng cho lưới 2 cột: Họ và tên (cả hàng) → SĐT | Email → Địa chỉ → Thành phố.
 * 5. Nhãn ô ghi chú đổi thành "Ghi chú (không bắt buộc)" cho giống popup đặt hàng nhanh (TTHN3.3).
 *
 * ⚠️ Hệ quả của việc bỏ "bắt buộc" ở email: đơn của khách vãng lai sẽ KHÔNG có email → không
 * gửi được mail xác nhận cho khách, và cổng thanh toán online (VNPay/MoMo/Stripe…) thường báo
 * lỗi thiếu email. Site hiện chỉ dùng COD nên chấp nhận được; nếu nối cổng thanh toán online
 * thì phải bật lại `required` cho email.
 */
function tthn_checkout_trim_billing_fields( array $fields ): array {
	if ( empty( $fields['billing'] ) ) {
		return $fields;
	}

	// 1. Bỏ các trường không dùng.
	foreach ( array( 'billing_company', 'billing_country', 'billing_address_2', 'billing_postcode', 'billing_last_name' ) as $key ) {
		unset( $fields['billing'][ $key ] );
	}

	// 2. Gộp họ + tên.
	if ( isset( $fields['billing']['billing_first_name'] ) ) {
		$fields['billing']['billing_first_name']['label']       = __( 'Họ và tên', 'tungleads-theme' );
		$fields['billing']['billing_first_name']['placeholder'] = __( 'Nhập họ và tên', 'tungleads-theme' );
	}

	// 3. Email không bắt buộc.
	if ( isset( $fields['billing']['billing_email'] ) ) {
		$fields['billing']['billing_email']['required'] = false;
		$fields['billing']['billing_email']['label']    = __( 'Địa chỉ email (không bắt buộc)', 'tungleads-theme' );
	}

	// 4. Thứ tự + độ rộng: `form-row-wide` chiếm cả hàng, `-first`/`-last` mỗi cái nửa hàng.
	$layout = array(
		'billing_first_name' => array( 10, 'form-row-wide' ),
		'billing_phone'      => array( 20, 'form-row-first' ),
		'billing_email'      => array( 30, 'form-row-last' ),
		'billing_address_1'  => array( 40, 'form-row-wide' ),
		'billing_city'       => array( 50, 'form-row-wide' ),
	);

	foreach ( $layout as $key => list( $priority, $width ) ) {
		if ( ! isset( $fields['billing'][ $key ] ) ) {
			continue;
		}

		// Giữ các class khác của WooCommerce (`address-field`, `validate-phone`…) — chỉ thay class độ rộng.
		$class   = array_diff( (array) ( $fields['billing'][ $key ]['class'] ?? array() ), array( 'form-row-first', 'form-row-last', 'form-row-wide' ) );
		$class[] = $width;

		$fields['billing'][ $key ]['priority'] = $priority;
		$fields['billing'][ $key ]['class']    = array_values( $class );
	}

	// 5. Ô ghi chú — nhãn giống popup đặt hàng nhanh.
	if ( isset( $fields['order']['order_comments'] ) ) {
		$fields['order']['order_comments']['label'] = __( 'Ghi chú (không bắt buộc)', 'tungleads-theme' );
	}

	return $fields;
}
add_filter( 'woocommerce_checkout_fields', 'tthn_checkout_trim_billing_fields', 20 );

/**
 * TTHN3.5 — Quốc gia đã bị gỡ khỏi form nhưng VẪN phải lưu vào đơn.
 *
 * Không chèn lại thì đơn sẽ trống `billing_country` → sai phí vận chuyển/thuế và lệch số liệu
 * báo cáo. Giá trị lấy theo quốc gia cơ sở của shop (WooCommerce → Cài đặt chung), không hard-code.
 * Filter này còn có tác dụng phụ cần thiết: `WC_Checkout::update_session()` chạy SAU filter và
 * ghi `billing_country` vào customer → bước tính lại vận chuyển vẫn khớp zone.
 */
function tthn_checkout_force_base_country( array $data ): array {
	$base    = function_exists( 'wc_get_base_location' ) ? wc_get_base_location() : array();
	$country = ! empty( $base['country'] ) ? $base['country'] : 'VN';

	$data['billing_country'] = $country;

	// Khi khách KHÔNG tick "Giao hàng đến một địa chỉ khác", WooCommerce tự copy billing → shipping
	// ngay trong `get_posted_data()` (`class-wc-checkout.php:846`), nhưng bản copy đó chạy TRƯỚC filter
	// này và đọc `$data['billing_country']` — key này đã bị gỡ khỏi form nên rỗng → `shipping_country`
	// rỗng → `validate_checkout()` chặn với lỗi "Xin hãy nhập một địa chỉ để tiếp tục."
	// Vì vậy phải tự điền `shipping_country` khi nó đang trống (khách chọn quốc gia giao khác thì giữ nguyên).
	if ( empty( $data['shipping_country'] ) ) {
		$data['shipping_country'] = $country;
	}

	return $data;
}
add_filter( 'woocommerce_checkout_posted_data', 'tthn_checkout_force_base_country' );

/* ======================= TTHN1.7 — Icon giỏ hàng trên header ======================= */

/** Số sản phẩm đang có trong giỏ (0 nếu WooCommerce chưa sẵn sàng). */
function tthn_cart_count(): int {
	return ( function_exists( 'WC' ) && WC()->cart ) ? (int) WC()->cart->get_cart_contents_count() : 0;
}

/**
 * TTHN1.7 — In icon giỏ hàng (link + số lượng). Dùng ở header VÀ trong fragment AJAX nên
 * markup phải giống hệt nhau ở cả 2 đường.
 */
function tthn_header_cart_link(): void {
	if ( ! function_exists( 'wc_get_cart_url' ) ) {
		return;
	}

	$count = tthn_cart_count();
	?>
	<a class="tthn-cart-link tthn-hitem tthn-hitem--cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: số sản phẩm trong giỏ */ __( 'Giỏ hàng, %d sản phẩm', 'tungleads-theme' ), $count ) ); ?>">
		<svg class="tthn-cart-link__ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
		<?php if ( $count > 0 ) : ?>
			<span class="tthn-cart-link__count"><?php echo esc_html( (string) $count ); ?></span>
		<?php endif; ?>
	</a>
	<?php
}

/**
 * TTHN1.7 — Thêm sản phẩm vào giỏ bằng AJAX thì WooCommerce thay fragment theo selector khoá mảng
 * → trả lại đúng khối `.tthn-cart-link` để số lượng trên header tự nhảy, không cần tải lại trang.
 */
add_filter(
	'woocommerce_add_to_cart_fragments',
	static function ( array $fragments ): array {
		ob_start();
		tthn_header_cart_link();
		$fragments['a.tthn-cart-link'] = (string) ob_get_clean();

		return $fragments;
	}
);

/**
 * TTHN3.4 — Nhãn tên gói vận chuyển trong bảng tổng tiền hiện tiếng Anh "Shipment"
 * (gói ngôn ngữ tiếng Việt hiện tại chưa dịch). WooCommerce sinh chuỗi này bằng
 * `_x( 'Shipment', 'shipping packages', 'woocommerce' )` → phải dùng filter
 * `gettext_with_context` (KHÔNG phải `gettext`), và khớp cả context.
 */
add_filter(
	'gettext_with_context',
	static function ( $translated, $original, $context, $domain ) {
		if ( 'woocommerce' === $domain && 'Shipment' === $original && 'shipping packages' === $context ) {
			return __( 'Vận chuyển', 'tungleads-theme' );
		}
		return $translated;
	},
	10,
	4
);

/* =================== TTHN3.9 — ĐÁNH GIÁ & BÌNH LUẬN (tab "Đánh giá") =================== */

/**
 * TTHN3.9 — Tab "Đánh giá" có HỘP TỔNG KẾT (điểm trung bình + 5 thanh %) như demo tham khảo
 * banhocthongminhbsuc.com, thay cho tab trống của WooCommerce.
 *
 * Đo TRƯỚC (2026-09-17, `/san-pham/cua-nhua-han-quoc-kos-2/`, 1440): `#reviews` cao **525px**,
 * form **430px**, **0 `.star-rating`**, **0 `<li>`** — chỉ có dòng "Chưa có đánh giá nào." + form
 * thô; không chỗ nào cho người mua thấy "sản phẩm này được chấm mấy sao". Ngoài ra
 * `woocommerce_enable_reviews` đang `no` ⇒ tab "Đánh giá" KHÔNG tồn tại (đo: sản phẩm chỉ có tab
 * "Mô tả"); đã bật lại + cho khách đánh giá (`comment_registration = 0`) như demo.
 *
 * Cách làm: GIỮ NGUYÊN core (`comments_template()` vẫn render danh sách + form + cơ chế duyệt của
 * WooCommerce) — chỉ ĐỔI `callback` của tab (giống cách TTHN3.8 đổi tab "Mô tả") rồi tự in thêm
 * tiêu đề + hộp tổng kết + thanh lọc sao phía TRÊN. KHÔNG copy template
 * `single-product-reviews.php` ⇒ không phải bảo trì template khi WooCommerce nâng cấp.
 *
 * WooCommerce tự gọi `call_user_func( $tab['callback'], $key, $tab )`
 * (templates/single-product/tabs/tabs.php) — callback khai 0 tham số vẫn chạy bình thường.
 */
add_filter(
	'woocommerce_product_tabs',
	static function ( array $tthn_tabs ): array {
		if ( isset( $tthn_tabs['reviews'] ) ) {
			$tthn_tabs['reviews']['callback'] = 'tthn_single_reviews_tab';
		}
		return $tthn_tabs;
	},
	21
);

/**
 * TTHN3.9 — Hộp tổng kết: điểm trung bình (số lớn) + 5 thanh % theo số sao + nút "Đánh giá ngay".
 *
 * Nguồn số liệu là API của `WC_Product` (đã cache trong meta): `get_average_rating()`,
 * `get_rating_counts()` (mảng `[số sao => số lượt]`), `get_review_count()` — KHÔNG tự query comment.
 *
 * `wc_get_rating_html( $avg )` in `.star-rating` chuẩn WooCommerce (dùng font icon có sẵn của WC);
 * với 0 đánh giá hàm trả chuỗi RỖNG nên phần sao tự biến mất. Điểm in bằng `number_format( …, 1 )`
 * ⇒ luôn dạng `5.0` như demo (giá tiền của site dùng dấu `,` cho phần thập phân, nhưng điểm đánh
 * giá giữ dấu `.` để khách đối chiếu với demo/Google dễ hơn).
 */
function tthn_single_reviews_summary(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$tthn_count   = (int) $product->get_review_count();
	$tthn_avg     = (float) $product->get_average_rating();
	$tthn_ratings = array_map( 'intval', (array) $product->get_rating_counts() );

	echo '<div class="tthn-rv__sum">';

	// Cột 1 — điểm trung bình.
	echo '<div class="tthn-rv__score">';
	echo '<p class="tthn-rv__avg">' . esc_html( number_format( $tthn_avg, 1 ) ) . '</p>';
	echo '<p class="tthn-rv__avg-label">' . esc_html__( 'Đánh giá trung bình', 'tungleads-theme' ) . '</p>';
	if ( function_exists( 'wc_get_rating_html' ) ) {
		echo wc_get_rating_html( $tthn_avg ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup do WooCommerce sinh và đã escape.
	}
	echo '<p class="tthn-rv__count">'
		. esc_html(
			sprintf(
				/* translators: %s: số đánh giá. */
				__( '%s đánh giá', 'tungleads-theme' ),
				number_format_i18n( $tthn_count )
			)
		)
		. '</p>';
	echo '</div>';

	// Cột 2 — 5 thanh % (5 → 1 sao), hiện cả khi chưa có đánh giá (0%) như demo/Flatsome.
	echo '<div class="tthn-rv__bars">';
	for ( $tthn_star = 5; $tthn_star >= 1; $tthn_star-- ) {
		$tthn_n   = isset( $tthn_ratings[ $tthn_star ] ) ? $tthn_ratings[ $tthn_star ] : 0;
		$tthn_pct = $tthn_count > 0 ? (int) round( $tthn_n / $tthn_count * 100 ) : 0;

		echo '<div class="tthn-rv__row">'
			. '<span class="tthn-rv__row-star">' . esc_html( (string) $tthn_star ) . ' <i>★</i></span>'
			. '<span class="tthn-rv__bar"><span class="tthn-rv__bar-fill" style="width:' . esc_attr( (string) $tthn_pct ) . '%"></span></span>'
			. '<span class="tthn-rv__row-pct">' . esc_html( $tthn_pct . '%' ) . '</span>'
			. '<span class="tthn-rv__row-num">'
			. esc_html(
				sprintf(
					/* translators: %s: số đánh giá ở mức sao đó. */
					__( '%s đánh giá', 'tungleads-theme' ),
					number_format_i18n( $tthn_n )
				)
			)
			. '</span>'
			. '</div>';
	}
	echo '</div>';

	// Cột 3 — nút cuộn xuống form (JS `assets/reviews.js` làm mượt; không JS thì nhảy như anchor thường).
	echo '<div class="tthn-rv__cta">'
		. '<a class="tthn-btn tthn-btn-accent tthn-rv__open" href="#review_form">'
		. esc_html__( 'Đánh giá ngay', 'tungleads-theme' )
		. '</a>'
		. '</div>';

	echo '</div>';
}


/**
 * TTHN3.9 — Callback của tab "Đánh giá": tiêu đề + hộp tổng kết + thanh lọc sao + phần core.
 *
 * Tiêu đề tự in (`.tthn-rv__title`) rồi ẨN tiêu đề trùng của WooCommerce (`.woocommerce-Reviews-title`)
 * bằng CSS: thứ tự mong muốn là "tiêu đề → tổng kết → danh sách" như demo, còn core in tiêu đề BÊN
 * TRONG `#comments` (tức SAU hộp tổng kết) nên sẽ bị lặp.
 *
 * Thanh lọc gắn `data-tthn-star`; JS lọc theo class `tthn-rv-star-N` mà filter `comment_class` bên dưới
 * gắn cho từng `<li>` (mỗi `<li>` = 1 đánh giá). Hiện đủ 5 mức như demo — mức nào 0 lượt thì JS
 * hiện dòng "Không có đánh giá nào ở mức N sao" thay vì để trống.
 */
function tthn_single_reviews_tab(): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}

	$tthn_count = (int) $product->get_review_count();

	// `.tthn-rv--empty` để CSS ẩn luôn dòng "Chưa có đánh giá nào." của core (tiêu đề trên đã nói rồi).
	echo $tthn_count > 0 ? '<div class="tthn-rv">' : '<div class="tthn-rv tthn-rv--empty">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chuỗi tĩnh.

	if ( $tthn_count > 0 ) {
		echo '<h2 class="tthn-rv__title">'
			. esc_html(
				sprintf(
					/* translators: %s: số đánh giá. */
					__( '%s đánh giá cho', 'tungleads-theme' ),
					number_format_i18n( $tthn_count )
				)
			)
			. ' <span>' . esc_html( get_the_title() ) . '</span>'
			. '</h2>';
	} else {
		echo '<h2 class="tthn-rv__title">' . esc_html__( 'Chưa có đánh giá nào', 'tungleads-theme' ) . '</h2>';
		echo '<p class="tthn-rv__empty">' . esc_html__( 'Hãy là người đầu tiên đánh giá sản phẩm này.', 'tungleads-theme' ) . '</p>';
	}

	tthn_single_reviews_thanks();
	tthn_single_reviews_summary();

	if ( $tthn_count > 0 ) {
		$tthn_ratings = array_map( 'intval', (array) $product->get_rating_counts() );

		echo '<div class="tthn-rv__filters" role="group" aria-label="'
			. esc_attr__( 'Lọc đánh giá theo số sao', 'tungleads-theme' ) . '">';
		echo '<button type="button" class="tthn-rv__chip is-active" data-tthn-star="all" aria-pressed="true">'
			. esc_html__( 'Tất cả', 'tungleads-theme' )
			. ' <span class="tthn-rv__chip-n">' . esc_html( number_format_i18n( $tthn_count ) ) . '</span></button>';

		for ( $tthn_star = 5; $tthn_star >= 1; $tthn_star-- ) {
			$tthn_n = isset( $tthn_ratings[ $tthn_star ] ) ? $tthn_ratings[ $tthn_star ] : 0;

			echo '<button type="button" class="tthn-rv__chip" data-tthn-star="' . esc_attr( (string) $tthn_star ) . '" aria-pressed="false">'
				. esc_html( (string) $tthn_star ) . ' <i>★</i>'
				. ' <span class="tthn-rv__chip-n">' . esc_html( number_format_i18n( $tthn_n ) ) . '</span></button>';
		}
		echo '</div>';
	}

	// Danh sách + form + phân trang của WooCommerce (giữ nguyên core, chỉ skin bằng CSS).
	comments_template();

	echo '</div>';
}



/**
 * TTHN3.9 — Nhãn/placeholder form đánh giá theo tiếng Việt như demo.
 *
 * WooCommerce 11 (`templates/single-product-reviews.php`) đã tự dựng `comment_field` (label
 * "Đánh giá của bạn" + `<select name="rating">` + label + `<textarea id="comment">`) và 2 field
 * `author`/`email`. Ta DỰNG LẠI `comment_field` với CÙNG `id`/`name`/`required` (để
 * `WC_Comments::validate_comment_rating()` và `wp_handle_comment_submission()` vẫn đọc đúng
 * `$_POST['rating']` / `$_POST['comment']`) nhưng đổi cho khớp demo: nhãn sao "Bạn cảm thấy thế nào
 * về sản phẩm? (Chọn sao)", nhãn nhận xét ẨN (dùng `.screen-reader-text` + placeholder), và thêm
 * placeholder cho Tên/Email (label thật vẫn còn, chỉ ẩn khỏi mắt thường).
 *
 * `comment_notes_after` = nhắc duyệt: site đặt `comment_previously_approved = 1` ⇒ khách đánh giá
 * lần đầu phải chờ duyệt, nói trước để khách không tưởng lỗi.
 */
add_filter(
	'woocommerce_product_review_comment_form_args',
	static function ( array $tthn_args ): array {
		$tthn_args['title_reply']        = sprintf(
			/* translators: %s: tên sản phẩm. */
			__( 'Đánh giá %s', 'tungleads-theme' ),
			get_the_title()
		);
		$tthn_args['title_reply_before'] = '<h3 id="reply-title" class="comment-reply-title tthn-rv__form-title">';
		$tthn_args['title_reply_after']  = '</h3>';
		$tthn_args['label_submit']       = __( 'Gửi đánh giá', 'tungleads-theme' );

		$tthn_args['comment_notes_before'] = '<p class="tthn-rv__note">'
			. esc_html__( 'Email của bạn sẽ không được hiển thị công khai. Các trường bắt buộc được đánh dấu *', 'tungleads-theme' )
			. '</p>';
		$tthn_args['comment_notes_after']  = '<p class="tthn-rv__note tthn-rv__note--mod">'
			. esc_html__( 'Đánh giá của bạn sẽ hiển thị sau khi được duyệt.', 'tungleads-theme' )
			. '</p>';

		$tthn_args['fields']['author'] = '<p class="comment-form-author">'
			. '<label for="author" class="screen-reader-text">' . esc_html__( 'Họ tên', 'tungleads-theme' ) . '</label>'
			. '<input id="author" name="author" type="text" autocomplete="name" value="" size="30" required placeholder="'
			. esc_attr__( 'Họ tên *', 'tungleads-theme' ) . '" /></p>';
		$tthn_args['fields']['email']  = '<p class="comment-form-email">'
			. '<label for="email" class="screen-reader-text">' . esc_html__( 'Email', 'tungleads-theme' ) . '</label>'
			. '<input id="email" name="email" type="email" autocomplete="email" value="" size="30" required placeholder="'
			. esc_attr__( 'Email *', 'tungleads-theme' ) . '" /></p>';

		$tthn_rating_x = '';
		if ( wc_review_ratings_enabled() ) {
			$tthn_rating_x = '<div class="comment-form-rating">'
				. '<label for="rating" id="comment-form-rating-label">'
				. esc_html__( 'Bạn cảm thấy thế nào về sản phẩm? (Chọn sao)', 'tungleads-theme' )
				. ( wc_review_ratings_required() ? '&nbsp;<span class="required">*</span>' : '' ) . '</label>'
				. '<select name="rating" id="rating"' . ( wc_review_ratings_required() ? ' required' : '' ) . '>'
				. '<option value="">' . esc_html__( 'Xếp hạng…', 'tungleads-theme' ) . '</option>'
				. '<option value="5">' . esc_html__( 'Rất tốt', 'tungleads-theme' ) . '</option>'
				. '<option value="4">' . esc_html__( 'Tốt', 'tungleads-theme' ) . '</option>'
				. '<option value="3">' . esc_html__( 'Trung bình', 'tungleads-theme' ) . '</option>'
				. '<option value="2">' . esc_html__( 'Không tệ', 'tungleads-theme' ) . '</option>'
				. '<option value="1">' . esc_html__( 'Rất tệ', 'tungleads-theme' ) . '</option>'
				. '</select></div>';
		}

		$tthn_args['comment_field'] = $tthn_rating_x
			. '<p class="comment-form-comment">'
			. '<label for="comment" class="screen-reader-text">' . esc_html__( 'Nhận xét của bạn', 'tungleads-theme' ) . '</label>'
			. '<textarea id="comment" name="comment" cols="45" rows="6" required placeholder="'
			. esc_attr__( 'Mời bạn chia sẻ thêm một số cảm nhận…', 'tungleads-theme' ) . '"></textarea></p>';

		return $tthn_args;
	},
	20
);

/**
 * TTHN3.9 — Gắn class `tthn-rv-star-N` cho từng `<li>` đánh giá ⇒ thanh lọc chip (JS) chỉ cần đọc class.
 *
 * `comment_class` chạy cho MỌI comment (kể cả danh sách comment trong wp-admin) nên phải guard:
 * bỏ qua trong admin + chỉ xử lý comment thuộc post type `product`.
 */
add_filter(
	'comment_class',
	static function ( array $tthn_classes, $tthn_css_class, $tthn_comment_id, $tthn_comment = null ): array {
		if ( is_admin() || ! $tthn_comment instanceof WP_Comment ) {
			return $tthn_classes;
		}
		if ( 'product' !== get_post_type( $tthn_comment->comment_post_ID ) ) {
			return $tthn_classes;
		}

		$tthn_rating = (int) get_comment_meta( $tthn_comment->comment_ID, 'rating', true );
		if ( $tthn_rating > 0 ) {
			$tthn_classes[] = 'tthn-rv-star-' . $tthn_rating;
		}

		return $tthn_classes;
	},
	10,
	4
);

/**
 * TTHN3.9 — Badge "Đã mua tại thacotaihanoi.vn" + ngày kiểu `08/09/2026` cho đánh giá.
 *
 * Badge: WooCommerce in `<em class="woocommerce-review__verified verified">(verified owner)</em>`
 * khi `woocommerce_review_rating_verification_label = yes` và comment có meta `verified` (WC tự gắn
 * khi đơn của khách hoàn tất). Chuỗi lấy từ bản dịch `woocommerce` (vi = "(xác minh chủ tài khoản)")
 * — demo ghi rõ tên shop nên đổi lại cho đúng giọng thương hiệu (dấu ngoặc là của WC, không bỏ được).
 *
 * Ngày: `get_comment_date()` trả theo `date_format` của site (`F j, Y`) ⇒ hiện "Tháng 9 8, 2026"
 * (đo 2026-09-17), demo hiện `11/09/2026` ⇒ đổi RIÊNG cho comment thuộc `product`.
 */
add_filter(
	'gettext',
	static function ( $tthn_translated, $tthn_original, $tthn_domain ) {
		if ( 'woocommerce' === $tthn_domain && 'verified owner' === $tthn_original ) {
			return __( 'Đã mua tại thacotaihanoi.vn', 'tungleads-theme' );
		}
		return $tthn_translated;
	},
	10,
	3
);

add_filter(
	'get_comment_date',
	static function ( $tthn_date, $tthn_format, $tthn_comment ) {
		if ( ! $tthn_comment instanceof WP_Comment || 'product' !== get_post_type( $tthn_comment->comment_post_ID ) ) {
			return $tthn_date;
		}
		return mysql2date( 'd/m/Y', $tthn_comment->comment_date );
	},
	10,
	3
);

/**
 * TTHN3.9 — Xác nhận khi khách vừa gửi đánh giá: core chuyển hướng kèm
 * `?unapproved=<id>&moderation-hash=…` (chỉ khi bài phải chờ duyệt) ⇒ in 1 dải xanh ở đầu tab.
 *
 * Cần thiết vì WooCommerce dùng template `review.php` — KHÔNG có `comment_awaiting_moderation`
 * như walker mặc định của WordPress ⇒ bài chờ duyệt trông y hệt bài đã duyệt (đo 2026-09-17:
 * gửi xong `li` thứ 6 xuất hiện, `comment_approved = 0`, trang KHÔNG có thông báo nào).
 */
function tthn_single_reviews_thanks(): void {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ để IN thông báo, không ghi dữ liệu.
	$tthn_pending = isset( $_GET['unapproved'] ) ? absint( wp_unslash( $_GET['unapproved'] ) ) : 0;

	if ( $tthn_pending < 1 ) {
		return;
	}

	echo '<p class="tthn-rv__thanks">'
		. esc_html__( 'Cảm ơn bạn! Đánh giá đang chờ duyệt và sẽ hiển thị sau khi được xác nhận.', 'tungleads-theme' )
		. '</p>';
}

/**
 * TTHN3.9 — Dòng "đang chờ duyệt" của WordPress/WooCommerce: `<em class="woocommerce-review__awaiting-approval">`
 * nằm trong `<p class="meta">` của đánh giá VỪA GỬI (chỉ khách đó thấy, nhờ `?moderation-hash`).
 * WooCommerce đã tự in ⇒ KHÔNG in thêm dòng nào (bản đầu của TTHN3.9 in trùng — đo 2026-09-17:
 * thẻ hiện 2 dòng "chờ duyệt"); chỉ cần CSS bên dưới cho nó nổi bật.
 */

/* ================================== hết TTHN3.9 ================================== */



/** TTHN3.18 — Tắt "Thêm vào giỏ hàng" trong Customizer ⇒ thêm class body để CSS ẩn nút + ô số lượng. */
add_filter(
	'body_class',
	static function ( array $classes ): array {
		if ( ! get_theme_mod( 'tthn_single_show_cart', 1 ) ) {
			$classes[] = 'tthn-no-addtocart';
		}
		return $classes;
	}
);
