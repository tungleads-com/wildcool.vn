<?php
/**
 * TTHN2.9 — Khối "tab sản phẩm" trên trang chủ: 4 tab CỐ ĐỊNH.
 *
 * Tab: Sản phẩm mới · Bán chạy · Hot (cờ "Nổi bật" WooCommerce) · Khuyến mãi.
 * Mỗi tab cấu hình trong Customize → "Trang chủ — Khối tab sản phẩm": bật/tắt · tiêu đề ·
 * số lượng (1–20) · bố cục (Lưới 4/3/2 cột · Cuộn ngang).
 *
 * TÁI DÙNG: `tthn_product_tabs()` / `tthn_tab_layouts()` / `tthn_tab_products()` (`functions.php`),
 * `tthn_product_card()` (TTHN1.1), `.tthn-cat-block--<layout>` + `tthn_scroller_open()/close()` (TTHN2.4/TTHN2.8)
 * → lưới, dải cuộn, nút ‹ › hoạt động y như các khối sản phẩm theo danh mục.
 * Tab bị tắt trong Customizer HOẶC không có sản phẩm nào → tự ẩn (không in tab rỗng).
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_products' ) || ! function_exists( 'tthn_product_tabs' ) ) {
	return;
}

$tthn_layouts = tthn_tab_layouts();
$tthn_panels  = array();

foreach ( tthn_product_tabs() as $tthn_source => $tthn_tab ) {
	if ( ! get_theme_mod( 'tthn_tab_' . $tthn_source . '_show', true ) ) {
		continue;
	}

	// 2026-10-11 (Tùng yêu cầu): không còn tên tab mặc định — chưa nhập tiêu đề thì tab đó không hiện.
	$tthn_title = trim( (string) get_theme_mod( 'tthn_tab_' . $tthn_source . '_title', '' ) );
	if ( '' === $tthn_title ) {
		continue;
	}
	$tthn_count  = max( 1, min( 20, absint( get_theme_mod( 'tthn_tab_' . $tthn_source . '_count', 8 ) ) ) );
	$tthn_layout = (string) get_theme_mod( 'tthn_tab_' . $tthn_source . '_layout', 'cols-4' );
	$tthn_layout = array_key_exists( $tthn_layout, $tthn_layouts ) ? $tthn_layout : 'cols-4';

	$tthn_products = tthn_tab_products( $tthn_source, $tthn_count );
	if ( ! $tthn_products ) {
		continue;
	}

	$tthn_panels[ $tthn_source ] = array(
		'title'    => $tthn_title,
		'layout'   => $tthn_layout,
		'products' => $tthn_products,
	);
}

if ( ! $tthn_panels ) {
	return;
}

$tthn_first = (string) array_key_first( $tthn_panels );
?>
<section class="tthn-section tthn-tabs-block<?php echo esc_attr( tthn_device_class( 'tthn_tabs_device' ) ); ?>">
	<div class="tthn-container">
		<div class="tthn-tablist" role="tablist" aria-label="<?php esc_attr_e( 'Sản phẩm theo nhóm', 'tungleads-theme' ); ?>">
			<?php foreach ( $tthn_panels as $tthn_source => $tthn_panel ) : ?>
				<?php $tthn_on = ( $tthn_source === $tthn_first ); ?>
				<button type="button" role="tab" class="tthn-tablist__btn<?php echo $tthn_on ? ' is-active' : ''; ?>"
					id="tthn-tab-<?php echo esc_attr( $tthn_source ); ?>"
					aria-controls="tthn-tab-panel-<?php echo esc_attr( $tthn_source ); ?>"
					aria-selected="<?php echo $tthn_on ? 'true' : 'false'; ?>"
					tabindex="<?php echo $tthn_on ? '0' : '-1'; ?>">
					<span class="tthn-tablist__icon"><?php echo tthn_tab_icon( $tthn_source ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG tĩnh, không có dữ liệu người dùng ?></span>
					<?php echo esc_html( $tthn_panel['title'] ); ?>
				</button>
			<?php endforeach; ?>
		</div>

		<?php foreach ( $tthn_panels as $tthn_source => $tthn_panel ) : ?>
			<?php $tthn_on = ( $tthn_source === $tthn_first ); ?>
			<div class="tthn-tabpane tthn-cat-block tthn-cat-block--<?php echo esc_attr( $tthn_panel['layout'] ); ?>"
				id="tthn-tab-panel-<?php echo esc_attr( $tthn_source ); ?>"
				role="tabpanel"
				aria-labelledby="tthn-tab-<?php echo esc_attr( $tthn_source ); ?>"
				tabindex="0"<?php echo $tthn_on ? '' : ' hidden'; ?>>
				<?php if ( 'scroll' === $tthn_panel['layout'] ) : ?>
					<?php tthn_scroller_open(); // TTHN2.8 — nút cuộn ‹ (chỉ bố cục "Cuộn ngang") ?>
				<?php endif; ?>
				<div class="tthn-products">
					<?php foreach ( $tthn_panel['products'] as $tthn_product ) : ?>
						<?php tthn_product_card( $tthn_product ); ?>
					<?php endforeach; ?>
				</div>
				<?php if ( 'scroll' === $tthn_panel['layout'] ) : ?>
					<?php tthn_scroller_close(); // TTHN2.8 — nút cuộn › + đóng `.tthn-scroller` ?>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</section>
