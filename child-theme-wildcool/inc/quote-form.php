<?php
/**
 * Form báo giá `.wcl-quote` + popup "Tư vấn" (#popup-tu-van).
 *
 * WCL2.11 quote-form — phần DỮ LIỆU/HÀNH VI (cấu hình trường, lưu "Khách hỏi giá", gửi email, chống spam) đã chuyển sang
 * plugin PL Tiện Ích v1.3.0 (`tlpi_form_render()`); theme chỉ dựng giao diện.
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

/**
 * WCL2.11 / WCL2.12 — Form `.wcl-quote` DÙNG CHUNG: form cuối trang chủ + popup "Tư vấn" + popup báo giá trang SP.
 *
 * Từ plugin PL Tiện Ích v1.3.0: trường, chữ nút, thông báo, email… cấu hình ở Settings → PL Tiện Ích → tab "Form tư vấn"
 * và do plugin xử lý (kiểm tra, lưu "Khách hỏi giá", gửi email). Theme CHỈ truyền class để giữ giao diện.
 * Plugin tắt ⇒ không in form (không có chỗ nhận dữ liệu).
 *
 * @param array<string,mixed> $args `status` ok|err · `pop` (bool) · `return` (URL quay lại) · `note` · `intro_html` — xem `tlpi_form_render()`.
 */
function wcl_quote_form( array $args = array() ): void {
	if ( ! function_exists( 'tlpi_form_render' ) ) {
		return;
	}
	tlpi_form_render(
		$args + array(
			'class'       => 'wcl-quote',
			'title_class' => 'wcl-quote__title',
			'icon_class'  => 'wcl-quote__title-ic',
			'btn_class'   => 'wcl-btn wcl-btn-primary',
			'msg_class'   => 'wcl-quote-msg',
			'hp_class'    => 'wcl-hp',
		)
	);
}

/**
 * WCL2.12 — Popup "Tư vấn" dùng chung cả site: mở bằng mọi link `#popup-tu-van` (assets/consult-popup.js).
 * Chứa form `.wcl-quote` (xem `wcl_quote_form()`); gửi tới handler của plugin kèm `tlpi_return` = trang hiện tại.
 * KHÔNG phụ thuộc WooCommerce (khác popup báo giá WCL3.15 chỉ có ở trang chi tiết SP).
 */
function wcl_consult_popup(): void {
	$status = isset( $_GET['quote'] ) && 'consult' === ( $_GET['tlpi_pop'] ?? '' ) ? sanitize_key( wp_unslash( $_GET['quote'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ đọc cờ hiển thị thông báo.
	$return = remove_query_arg( array( 'quote', 'tlpi_pop' ), home_url( add_query_arg( null, null ) ) );
	?>
<dialog class="wcl-consult-pop" id="wcl-consult-pop"<?php echo in_array( $status, array( 'ok', 'err' ), true ) ? ' data-open' : ''; ?> aria-label="<?php esc_attr_e( 'Đăng ký tư vấn', 'tungleads-theme' ); ?>">
	<button type="button" class="wcl-quick-order__close" data-wcl-consult-close aria-label="<?php esc_attr_e( 'Đóng', 'tungleads-theme' ); ?>">&times;</button>
	<?php
	wcl_quote_form(
		array(
			'status' => $status,
			'pop'    => 'consult',
			'return' => $return,
		)
	);
	?>
</dialog>
	<?php
}
add_action( 'wp_footer', 'wcl_consult_popup', 5 );

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$rel  = '/assets/consult-popup.js';
		$path = get_stylesheet_directory() . $rel;
		wp_enqueue_script(
			'wcl-consult-popup',
			get_stylesheet_directory_uri() . $rel,
			array(),
			file_exists( $path ) ? (string) filemtime( $path ) : wp_get_theme()->get( 'Version' ),
			true
		);
	}
);
