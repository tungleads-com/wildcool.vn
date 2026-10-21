<?php
/**
 * WCL2.9 — Khối "tab sản phẩm" trên trang chủ: 4 tab CỐ ĐỊNH.
 *
 * Tab: Sản phẩm mới · Bán chạy · Hot (cờ "Nổi bật" WooCommerce) · Khuyến mãi.
 * Mỗi tab cấu hình trong Customize → "Trang chủ — Khối tab sản phẩm": bật/tắt · tiêu đề ·
 * số lượng (1–20) · bố cục (Lưới 4/3/2 cột · Cuộn ngang).
 *
 * TÁI DÙNG: `wcl_product_tabs()` / `wcl_tab_layouts()` / `wcl_tab_products()` (`functions.php`),
 * `wcl_product_card()` (WCL1.1), `.wcl-cat-block--<layout>` + `wcl_scroller_open()/close()` (WCL2.4/WCL2.8)
 * → lưới, dải cuộn, nút ‹ › hoạt động y như các khối sản phẩm theo danh mục.
 * Tab bị tắt trong Customizer HOẶC không có sản phẩm nào → tự ẩn (không in tab rỗng).
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'wc_get_products' ) || ! function_exists( 'wcl_product_tabs' ) ) {
	return;
}

$wcl_layouts = wcl_tab_layouts();
$wcl_panels  = array();

foreach ( wcl_product_tabs() as $wcl_source => $wcl_tab ) {
	if ( ! get_theme_mod( 'wcl_tab_' . $wcl_source . '_show', true ) ) {
		continue;
	}

	// 2026-10-11 (Tùng yêu cầu): không còn tên tab mặc định — chưa nhập tiêu đề thì tab đó không hiện.
	$wcl_title = trim( (string) get_theme_mod( 'wcl_tab_' . $wcl_source . '_title', '' ) );
	if ( '' === $wcl_title ) {
		continue;
	}
	$wcl_count  = max( 1, min( 20, absint( get_theme_mod( 'wcl_tab_' . $wcl_source . '_count', 8 ) ) ) );
	$wcl_layout = (string) get_theme_mod( 'wcl_tab_' . $wcl_source . '_layout', 'cols-4' );
	$wcl_layout = array_key_exists( $wcl_layout, $wcl_layouts ) ? $wcl_layout : 'cols-4';

	$wcl_products = wcl_tab_products( $wcl_source, $wcl_count );
	if ( ! $wcl_products ) {
		continue;
	}

	$wcl_panels[ $wcl_source ] = array(
		'title'    => $wcl_title,
		'layout'   => $wcl_layout,
		'products' => $wcl_products,
	);
}

if ( ! $wcl_panels ) {
	return;
}

$wcl_first = (string) array_key_first( $wcl_panels );
?>
<section class="wcl-section wcl-tabs-block<?php echo esc_attr( wcl_device_class( 'wcl_tabs_device' ) ); ?>">
	<div class="wcl-container">
		<div class="wcl-tablist" role="tablist" aria-label="<?php esc_attr_e( 'Sản phẩm theo nhóm', 'tungleads-theme' ); ?>">
			<?php foreach ( $wcl_panels as $wcl_source => $wcl_panel ) : ?>
				<?php $wcl_on = ( $wcl_source === $wcl_first ); ?>
				<button type="button" role="tab" class="wcl-tablist__btn<?php echo $wcl_on ? ' is-active' : ''; ?>"
					id="wcl-tab-<?php echo esc_attr( $wcl_source ); ?>"
					aria-controls="wcl-tab-panel-<?php echo esc_attr( $wcl_source ); ?>"
					aria-selected="<?php echo $wcl_on ? 'true' : 'false'; ?>"
					tabindex="<?php echo $wcl_on ? '0' : '-1'; ?>">
					<span class="wcl-tablist__icon"><?php echo wcl_tab_icon( $wcl_source ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG tĩnh, không có dữ liệu người dùng ?></span>
					<?php echo esc_html( $wcl_panel['title'] ); ?>
				</button>
			<?php endforeach; ?>
		</div>

		<?php foreach ( $wcl_panels as $wcl_source => $wcl_panel ) : ?>
			<?php $wcl_on = ( $wcl_source === $wcl_first ); ?>
			<div class="wcl-tabpane wcl-cat-block wcl-cat-block--<?php echo esc_attr( $wcl_panel['layout'] ); ?>"
				id="wcl-tab-panel-<?php echo esc_attr( $wcl_source ); ?>"
				role="tabpanel"
				aria-labelledby="wcl-tab-<?php echo esc_attr( $wcl_source ); ?>"
				tabindex="0"<?php echo $wcl_on ? '' : ' hidden'; ?>>
				<?php if ( 'scroll' === $wcl_panel['layout'] ) : ?>
					<?php wcl_scroller_open(); // WCL2.8 — nút cuộn ‹ (chỉ bố cục "Cuộn ngang") ?>
				<?php endif; ?>
				<div class="wcl-products">
					<?php foreach ( $wcl_panel['products'] as $wcl_product ) : ?>
						<?php wcl_product_card( $wcl_product ); ?>
					<?php endforeach; ?>
				</div>
				<?php if ( 'scroll' === $wcl_panel['layout'] ) : ?>
					<?php wcl_scroller_close(); // WCL2.8 — nút cuộn › + đóng `.wcl-scroller` ?>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</section>
