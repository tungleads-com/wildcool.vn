<?php
/**
 * WCL2.4 — Các khối "Sản phẩm theo danh mục" trên trang chủ (REPEATER trong Customizer).
 *
 * Không nhận `$args`: đọc TOÀN BỘ khối từ theme_mod `wcl_pblocks` (JSON — Admin tự thêm/xoá/kéo thả
 * trong "Customize → Trang chủ — Khối sản phẩm theo danh mục") rồi render lần lượt.
 * Khối chưa chọn danh mục (hoặc danh mục đã xoá / không còn sản phẩm) → bỏ qua, không in gì.
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_products' ) ) {
	return;
}

$wcl_blocks = json_decode( (string) get_theme_mod( 'wcl_pblocks', '' ), true );
if ( ! is_array( $wcl_blocks ) || ! $wcl_blocks ) {
	return;
}

$wcl_rendered = 0;

// 1 truy vấn lấy mọi danh mục con, gom theo cha (hide_empty=false: con chưa có sản phẩm vẫn hiện chip).
$wcl_children_by_parent = array();
$wcl_all_cats           = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'parent__not_in' => array( 0 ) ) );
foreach ( is_array( $wcl_all_cats ) ? $wcl_all_cats : array() as $wcl_c ) {
	$wcl_children_by_parent[ $wcl_c->parent ][] = $wcl_c;
}
$wcl_url = static function ( WP_Term $t ): string {
	$u = get_term_link( $t );
	return is_wp_error( $u ) ? '' : (string) $u;
};

foreach ( $wcl_blocks as $wcl_block ) {
	if ( ! is_array( $wcl_block ) ) {
		continue;
	}

	$wcl_term = get_term( absint( $wcl_block['cat'] ?? 0 ), 'product_cat' );
	if ( ! $wcl_term instanceof WP_Term ) {
		continue;
	}

	$wcl_layout = (string) ( $wcl_block['layout'] ?? 'cols-4' );
	$wcl_layout = in_array( $wcl_layout, array( 'cols-4', 'cols-3', 'cols-2', 'scroll' ), true ) ? $wcl_layout : 'cols-4';

	$wcl_limit = max( 1, min( 20, absint( $wcl_block['count'] ?? 8 ) ) );

	/* WCL2.7 — sản phẩm Admin chọn riêng (CSV ID) hiển thị TRƯỚC, đúng thứ tự đã kéo thả. */
	$wcl_picked = array_filter( array_map( 'absint', explode( ',', (string) ( $wcl_block['products'] ?? '' ) ) ) );
	$wcl_products = array();

	foreach ( $wcl_picked as $wcl_picked_id ) {
		$wcl_product = wc_get_product( $wcl_picked_id );
		if ( $wcl_product instanceof WC_Product && 'publish' === $wcl_product->get_status() ) {
			$wcl_products[] = $wcl_product;
		}
	}

	/* Phần còn thiếu của `count` mới lấy thêm từ danh mục (bỏ qua sản phẩm đã chọn). */
	$wcl_missing = $wcl_limit - count( $wcl_products );
	if ( $wcl_missing > 0 ) {
		$wcl_fill = wc_get_products(
			array(
				'status'   => 'publish',
				'limit'    => $wcl_missing,
				'orderby'  => 'date',
				'order'    => 'date-asc' === ( $wcl_block['order'] ?? 'date-desc' ) ? 'ASC' : 'DESC',
				'category' => array( $wcl_term->slug ),
				'exclude'  => $wcl_picked, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.post__not_in
			)
		);
		$wcl_products = array_merge( $wcl_products, $wcl_fill );
	}

	if ( empty( $wcl_products ) ) {
		continue;
	}

	++$wcl_rendered;
	/* Nền xen kẽ theo thứ tự khối ĐÃ RENDER (khối 1 trắng · 2 kem · 3 trắng…) */
	$wcl_alt = 0 === $wcl_rendered % 2 ? '' : ' alt';

	$wcl_title = trim( (string) ( $wcl_block['title'] ?? '' ) );
	$wcl_title = '' !== $wcl_title ? $wcl_title : $wcl_term->name;
	?>
	<section class="wcl-section<?php echo esc_attr( $wcl_alt ); ?> wcl-cat-block wcl-cat-block--products wcl-cat-block--<?php echo esc_attr( $wcl_layout ); ?>">
		<div class="wcl-container">
			<div class="wcl-section-head">
				<div>
					<h2><?php echo esc_html( $wcl_title ); ?></h2>
					<?php if ( ! empty( $wcl_children_by_parent[ $wcl_term->term_id ] ) ) : // Chip danh mục con; không có con ⇒ không in. ?>
						<nav class="wcl-subcats" aria-label="<?php echo esc_attr( $wcl_title ); ?>">
							<a class="is-active" aria-current="true" href="<?php echo esc_url( $wcl_url( $wcl_term ) ); ?>"><?php esc_html_e( 'Tất cả', 'tungleads-theme' ); ?></a>
							<?php foreach ( $wcl_children_by_parent[ $wcl_term->term_id ] as $wcl_child ) : ?>
								<a href="<?php echo esc_url( $wcl_url( $wcl_child ) ); ?>"><?php echo esc_html( $wcl_child->name ); ?></a>
							<?php endforeach; ?>
						</nav>
					<?php endif; ?>
				</div>
				<a class="wcl-link-more" href="<?php echo esc_url( $wcl_url( $wcl_term ) ); ?>"><?php esc_html_e( 'Xem thêm →', 'tungleads-theme' ); ?></a>
			</div>
			<?php if ( 'scroll' === $wcl_layout ) : ?>
				<?php wcl_scroller_open(); // WCL2.8 — nút cuộn ‹ (chỉ bố cục "Cuộn ngang") ?>
			<?php endif; ?>
			<div class="wcl-products">
				<?php foreach ( $wcl_products as $wcl_product ) : ?>
					<?php wcl_product_card( $wcl_product ); ?>
				<?php endforeach; ?>
			</div>
			<?php if ( 'scroll' === $wcl_layout ) : ?>
				<?php wcl_scroller_close(); // WCL2.8 — nút cuộn › + đóng .wcl-scroller ?>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
