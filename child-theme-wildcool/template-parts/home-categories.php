<?php
/**
 * Lưới danh mục sản phẩm trên trang chủ (product_cat).
 *
 * WCL2.2 home-blocks
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

if ( ! taxonomy_exists( 'product_cat' ) ) {
	return;
}

$wcl_layout = (string) get_theme_mod( 'wcl_cats_layout', 'cols-3' );
$wcl_layout = in_array( $wcl_layout, array( 'cols-6', 'cols-4', 'cols-3', 'horizontal' ), true ) ? $wcl_layout : 'cols-3';

/* WCL2.6 — Admin chọn danh mục + kéo thả thứ tự trong Customizer (`wcl_cats_selected` = CSV term_id).
   Chưa tick gì → fallback giữ nguyên hành vi cũ: 6 danh mục nhiều sản phẩm nhất. */
$wcl_ids   = array_filter( array_map( 'absint', explode( ',', (string) get_theme_mod( 'wcl_cats_selected', '' ) ) ) );
$wcl_terms = array();

if ( $wcl_ids ) {
	foreach ( $wcl_ids as $wcl_id ) {
		$wcl_term = get_term( $wcl_id, 'product_cat' );
		if ( $wcl_term instanceof WP_Term ) {
			$wcl_terms[] = $wcl_term; // giữ ĐÚNG thứ tự admin đã kéo thả
		}
	}
} else {
	$wcl_terms = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
			'number'     => 6,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
		)
	);
	if ( is_wp_error( $wcl_terms ) ) {
		return;
	}
}

if ( empty( $wcl_terms ) ) {
	return;
}

/* Danh mục chưa có ảnh: KHÔNG in <img> — nền gradient navy của `.wcl-cat` (skin-demo.css) làm placeholder. */
?>
<?php wcl_scroller_open(); // WCL2.8 — nút cuộn ‹ ; mobile: dải này là 1 HÀNG 3 CỘT + cuộn ngang ?>
<div class="wcl-cats wcl-cats--<?php echo esc_attr( $wcl_layout ); ?>">
	<?php
	foreach ( $wcl_terms as $wcl_term ) :
		$wcl_thumb_id = (int) get_term_meta( $wcl_term->term_id, 'thumbnail_id', true );
		$wcl_src      = $wcl_thumb_id ? wp_get_attachment_image_url( $wcl_thumb_id, 'large' ) : '';
		?>
		<a class="wcl-cat" href="<?php echo esc_url( get_term_link( $wcl_term ) ); ?>">
			<?php if ( $wcl_src ) : ?>
				<img src="<?php echo esc_url( $wcl_src ); ?>" alt="<?php echo esc_attr( $wcl_term->name ); ?>" loading="lazy">
			<?php endif; ?>
			<span class="wcl-cat-overlay">
				<?php if ( $wcl_term->count > 0 ) : // Chip "08 sản phẩm" theo demo (WCL4.2). ?>
					<span class="wcl-cat-count"><?php echo esc_html( sprintf( /* translators: %s: số sản phẩm, VD 08 */ __( '%s sản phẩm', 'tungleads-theme' ), str_pad( (string) $wcl_term->count, 2, '0', STR_PAD_LEFT ) ) ); ?></span>
				<?php endif; ?>
				<b><?php echo esc_html( $wcl_term->name ); ?></b>
				<?php
				/* Danh mục có mô tả thì hiện mô tả (8 từ đầu). Số mẫu xe nay là chip phía trên (WCL4.2, theo demo). */
				if ( $wcl_term->description ) :
					?>
					<span><?php echo esc_html( wp_trim_words( $wcl_term->description, 8 ) ); ?></span>
				<?php endif; ?>
			</span>
		</a>
	<?php endforeach; ?>
</div>
<?php wcl_scroller_close(); // WCL2.8 — nút cuộn › + đóng `.wcl-scroller` ?>

