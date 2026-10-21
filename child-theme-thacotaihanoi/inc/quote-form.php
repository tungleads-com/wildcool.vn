<?php
/**
 * Form báo giá `.tthn-quote` + popup "Tư vấn" (#popup-tu-van).
 *
 * TTHN2.11 quote-form — phần DỮ LIỆU/HÀNH VI (cấu hình trường, lưu "Khách hỏi giá", gửi email, chống spam) đã chuyển sang
 * plugin PL Tiện Ích v1.3.0 (`tlpi_form_render()`); theme chỉ dựng giao diện.
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

/**
 * TTHN2.11 / TTHN2.12 — Form `.tthn-quote` DÙNG CHUNG: form cuối trang chủ + popup "Tư vấn" + popup báo giá trang SP.
 *
 * Từ plugin PL Tiện Ích v1.3.0: trường, chữ nút, thông báo, email… cấu hình ở Settings → PL Tiện Ích → tab "Form tư vấn"
 * và do plugin xử lý (kiểm tra, lưu "Khách hỏi giá", gửi email). Theme CHỈ truyền class để giữ giao diện.
 * Plugin tắt ⇒ không in form (không có chỗ nhận dữ liệu).
 *
 * @param array<string,mixed> $args `status` ok|err · `pop` (bool) · `return` (URL quay lại) · `note` · `intro_html` — xem `tlpi_form_render()`.
 */
function tthn_quote_form( array $args = array() ): void {
	if ( ! function_exists( 'tlpi_form_render' ) ) {
		return;
	}
	tlpi_form_render(
		$args + array(
			'class'       => 'tthn-quote',
			'title_class' => 'tthn-quote__title',
			'icon_class'  => 'tthn-quote__title-ic',
			'btn_class'   => 'tthn-btn tthn-btn-primary',
			'msg_class'   => 'tthn-quote-msg',
			'hp_class'    => 'tthn-hp',
		)
	);
}

/**
 * TTHN2.12 — Popup "Tư vấn" dùng chung cả site: mở bằng mọi link `#popup-tu-van` (assets/consult-popup.js).
 * Chứa form `.tthn-quote` (xem `tthn_quote_form()`); gửi tới handler của plugin kèm `tlpi_return` = trang hiện tại.
 * KHÔNG phụ thuộc WooCommerce (khác popup báo giá TTHN3.15 chỉ có ở trang chi tiết SP).
 */
function tthn_consult_popup(): void {
	$status = isset( $_GET['quote'] ) && 'consult' === ( $_GET['tlpi_pop'] ?? '' ) ? sanitize_key( wp_unslash( $_GET['quote'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ đọc cờ hiển thị thông báo.
	$return = remove_query_arg( array( 'quote', 'tlpi_pop' ), home_url( add_query_arg( null, null ) ) );
	?>
<dialog class="tthn-consult-pop" id="tthn-consult-pop"<?php echo in_array( $status, array( 'ok', 'err' ), true ) ? ' data-open' : ''; ?> aria-label="<?php esc_attr_e( 'Đăng ký tư vấn', 'tungleads-theme' ); ?>">
	<button type="button" class="tthn-quick-order__close" data-tthn-consult-close aria-label="<?php esc_attr_e( 'Đóng', 'tungleads-theme' ); ?>">&times;</button>
	<?php
	tthn_quote_form(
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
add_action( 'wp_footer', 'tthn_consult_popup', 5 );

add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$rel  = '/assets/consult-popup.js';
		$path = get_stylesheet_directory() . $rel;
		wp_enqueue_script(
			'tthn-consult-popup',
			get_stylesheet_directory_uri() . $rel,
			array(),
			file_exists( $path ) ? (string) filemtime( $path ) : wp_get_theme()->get( 'Version' ),
			true
		);
	}
);
