<?php
/**
 * TTHN2.4 — Các khối "Sản phẩm theo danh mục" trên trang chủ (REPEATER trong Customizer).
 *
 * Không nhận `$args`: đọc TOÀN BỘ khối từ theme_mod `tthn_pblocks` (JSON — Admin tự thêm/xoá/kéo thả
 * trong "Customize → Trang chủ — Khối sản phẩm theo danh mục") rồi render lần lượt.
 * Khối chưa chọn danh mục (hoặc danh mục đã xoá / không còn sản phẩm) → bỏ qua, không in gì.
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_products' ) ) {
	return;
}

$tthn_blocks = json_decode( (string) get_theme_mod( 'tthn_pblocks', '' ), true );
if ( ! is_array( $tthn_blocks ) || ! $tthn_blocks ) {
	return;
}

$tthn_rendered = 0;

foreach ( $tthn_blocks as $tthn_block ) {
	if ( ! is_array( $tthn_block ) ) {
		continue;
	}

	$tthn_term = get_term( absint( $tthn_block['cat'] ?? 0 ), 'product_cat' );
	if ( ! $tthn_term instanceof WP_Term ) {
		continue;
	}

	$tthn_layout = (string) ( $tthn_block['layout'] ?? 'cols-4' );
	$tthn_layout = in_array( $tthn_layout, array( 'cols-4', 'cols-3', 'cols-2', 'scroll' ), true ) ? $tthn_layout : 'cols-4';

	$tthn_limit = max( 1, min( 20, absint( $tthn_block['count'] ?? 8 ) ) );

	/* TTHN2.7 — sản phẩm Admin chọn riêng (CSV ID) hiển thị TRƯỚC, đúng thứ tự đã kéo thả. */
	$tthn_picked = array_filter( array_map( 'absint', explode( ',', (string) ( $tthn_block['products'] ?? '' ) ) ) );
	$tthn_products = array();

	foreach ( $tthn_picked as $tthn_picked_id ) {
		$tthn_product = wc_get_product( $tthn_picked_id );
		if ( $tthn_product instanceof WC_Product && 'publish' === $tthn_product->get_status() ) {
			$tthn_products[] = $tthn_product;
		}
	}

	/* Phần còn thiếu của `count` mới lấy thêm từ danh mục (bỏ qua sản phẩm đã chọn). */
	$tthn_missing = $tthn_limit - count( $tthn_products );
	if ( $tthn_missing > 0 ) {
		$tthn_fill = wc_get_products(
			array(
				'status'   => 'publish',
				'limit'    => $tthn_missing,
				'orderby'  => 'date',
				'order'    => 'date-asc' === ( $tthn_block['order'] ?? 'date-desc' ) ? 'ASC' : 'DESC',
				'category' => array( $tthn_term->slug ),
				'exclude'  => $tthn_picked, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.post__not_in
			)
		);
		$tthn_products = array_merge( $tthn_products, $tthn_fill );
	}

	if ( empty( $tthn_products ) ) {
		continue;
	}

	++$tthn_rendered;
	/* Nền xen kẽ theo thứ tự khối ĐÃ RENDER (khối 1 trắng · 2 kem · 3 trắng…) */
	$tthn_alt = 0 === $tthn_rendered % 2 ? '' : ' alt';

	$tthn_title = trim( (string) ( $tthn_block['title'] ?? '' ) );
	$tthn_title = '' !== $tthn_title ? $tthn_title : $tthn_term->name;
	?>
	<section class="tthn-section<?php echo esc_attr( $tthn_alt ); ?> tthn-cat-block tthn-cat-block--<?php echo esc_attr( $tthn_layout ); ?>">
		<div class="tthn-container">
			<div class="tthn-section-head">
				<div>
					<h2><?php echo esc_html( $tthn_title ); ?></h2>
				</div>
				<a class="tthn-link-more" href="<?php echo esc_url( (string) get_term_link( $tthn_term ) ); ?>"><?php esc_html_e( 'Xem thêm →', 'tungleads-theme' ); ?></a>
			</div>
			<?php if ( 'scroll' === $tthn_layout ) : ?>
				<?php tthn_scroller_open(); // TTHN2.8 — nút cuộn ‹ (chỉ bố cục "Cuộn ngang") ?>
			<?php endif; ?>
			<div class="tthn-products">
				<?php foreach ( $tthn_products as $tthn_product ) : ?>
					<?php tthn_product_card( $tthn_product ); ?>
				<?php endforeach; ?>
			</div>
			<?php if ( 'scroll' === $tthn_layout ) : ?>
				<?php tthn_scroller_close(); // TTHN2.8 — nút cuộn › + đóng .tthn-scroller ?>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
