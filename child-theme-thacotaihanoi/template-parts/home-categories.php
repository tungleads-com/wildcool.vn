<?php
/**
 * Lưới danh mục sản phẩm trên trang chủ (product_cat).
 *
 * TTHN2.2 home-blocks
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

if ( ! taxonomy_exists( 'product_cat' ) ) {
	return;
}

$tthn_layout = (string) get_theme_mod( 'tthn_cats_layout', 'cols-3' );
$tthn_layout = in_array( $tthn_layout, array( 'cols-6', 'cols-4', 'cols-3', 'horizontal' ), true ) ? $tthn_layout : 'cols-3';

/* TTHN2.6 — Admin chọn danh mục + kéo thả thứ tự trong Customizer (`tthn_cats_selected` = CSV term_id).
   Chưa tick gì → fallback giữ nguyên hành vi cũ: 6 danh mục nhiều sản phẩm nhất. */
$tthn_ids   = array_filter( array_map( 'absint', explode( ',', (string) get_theme_mod( 'tthn_cats_selected', '' ) ) ) );
$tthn_terms = array();

if ( $tthn_ids ) {
	foreach ( $tthn_ids as $tthn_id ) {
		$tthn_term = get_term( $tthn_id, 'product_cat' );
		if ( $tthn_term instanceof WP_Term ) {
			$tthn_terms[] = $tthn_term; // giữ ĐÚNG thứ tự admin đã kéo thả
		}
	}
} else {
	$tthn_terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'number'     => 6,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $tthn_terms ) ) {
		return;
	}
}

if ( empty( $tthn_terms ) ) {
	return;
}

/* Danh mục chưa có ảnh: KHÔNG in <img> — nền gradient navy của `.tthn-cat` (skin-demo.css) làm placeholder. */
?>
<?php tthn_scroller_open(); // TTHN2.8 — nút cuộn ‹ ; mobile: dải này là 1 HÀNG 3 CỘT + cuộn ngang ?>
<div class="tthn-cats tthn-cats--<?php echo esc_attr( $tthn_layout ); ?>">
	<?php
	foreach ( $tthn_terms as $tthn_term ) :
		$tthn_thumb_id = (int) get_term_meta( $tthn_term->term_id, 'thumbnail_id', true );
		$tthn_src      = $tthn_thumb_id ? wp_get_attachment_image_url( $tthn_thumb_id, 'large' ) : '';
		?>
		<a class="tthn-cat" href="<?php echo esc_url( get_term_link( $tthn_term ) ); ?>">
			<?php if ( $tthn_src ) : ?>
				<img src="<?php echo esc_url( $tthn_src ); ?>" alt="<?php echo esc_attr( $tthn_term->name ); ?>" loading="lazy">
			<?php endif; ?>
			<span class="tthn-cat-overlay">
				<?php if ( $tthn_term->count > 0 ) : // Chip "08 mẫu xe" theo demo (TTHN4.2). ?>
					<span class="tthn-cat-count"><?php echo esc_html( sprintf( /* translators: %s: số mẫu xe, VD 08 */ __( '%s mẫu xe', 'tungleads-theme' ), str_pad( (string) $tthn_term->count, 2, '0', STR_PAD_LEFT ) ) ); ?></span>
				<?php endif; ?>
				<b><?php echo esc_html( $tthn_term->name ); ?></b>
				<?php
				/* Danh mục có mô tả thì hiện mô tả (8 từ đầu). Số mẫu xe nay là chip phía trên (TTHN4.2, theo demo). */
				if ( $tthn_term->description ) :
					?>
					<span><?php echo esc_html( wp_trim_words( $tthn_term->description, 8 ) ); ?></span>
				<?php endif; ?>
			</span>
		</a>
	<?php endforeach; ?>
</div>
<?php tthn_scroller_close(); // TTHN2.8 — nút cuộn › + đóng `.tthn-scroller` ?>

