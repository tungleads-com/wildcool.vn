<?php
/**
 * TTHN7.2 — Trang KẾT QUẢ TÌM KIẾM (tìm kiếm CHUNG: `?s=…`, không lọc `post_type`).
 *
 * ⚠️ Tìm SẢN PHẨM **KHÔNG** dùng template này: ô search trên header luôn gửi kèm
 * `post_type=product` (TTHN1.6) → WooCommerce tự dùng `archive-product.php` và đi qua skin shop
 * của TTHN3.1 (`.tthn-shop`, `.tthn-shop-toolbar`, `.tthn-side-box` — đo 2026-09-16 thấy đúng). Template này
 * chỉ phục vụ tìm kiếm chung (khách gõ `?s=…` trực tiếp, hoặc click link search cũ của Google) —
 * trước TTHN7.2 những URL đó rơi vào `index.php` của theme CHA: `<main class="tl-main tl-container">`
 * với **0** phần tử `.tthn-*`.
 *
 * Nay: hero `.tthn-pagehero` (breadcrumb + H1 + số kết quả) + lưới 2 cột `.tthn-news-layout`; kết quả
 * render bằng `tthn_search_card()` (sản phẩm kèm GIÁ, còn lại là thẻ tin TTHN5.1); rỗng thì hiện form tìm
 * lại. Khối hiển thị ở `inc/system.php` (tag `// TTHN7.2`).
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

get_header();

$tthn_query = get_search_query();
$tthn_total = isset( $GLOBALS['wp_query']->found_posts ) ? (int) $GLOBALS['wp_query']->found_posts : 0;
?>
<main id="main">

	<section class="tthn-pagehero">
		<div class="tthn-container">
			<?php tthn_system_breadcrumb( __( 'Tìm kiếm', 'tungleads-theme' ) ); ?>
			<h1>
				<?php
				if ( '' !== $tthn_query ) {
					printf(
						/* translators: %s: từ khoá khách gõ vào ô tìm kiếm. */
						esc_html__( 'Kết quả cho “%s”', 'tungleads-theme' ),
						esc_html( $tthn_query )
					);
				} else {
					esc_html_e( 'Tìm kiếm', 'tungleads-theme' );
				}
				?>
			</h1>
			<p class="tthn-pagehero__meta">
				<?php
				printf(
					/* translators: %s: số kết quả tìm được (in đậm). */
					esc_html__( '%s kết quả', 'tungleads-theme' ),
					'<b>' . esc_html( number_format_i18n( $tthn_total ) ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chuỗi đã escape từng phần.
				);
				?>
			</p>
		</div>
	</section>

	<section class="tthn-section tthn-news-section">
		<div class="tthn-container">
			<div class="tthn-news-layout">

				<div class="tthn-news-main">
					<?php if ( have_posts() ) : ?>
						<div class="tthn-news-list">
							<?php
							while ( have_posts() ) :
								the_post();
								tthn_search_card();
							endwhile;
							?>
						</div>
						<?php tthn_news_pagination(); ?>
					<?php else : ?>
						<p class="tthn-news-empty">
							<?php
							printf(
								/* translators: %s: từ khoá khách gõ vào ô tìm kiếm. */
								esc_html__( 'Không có nội dung nào khớp với “%s”.', 'tungleads-theme' ),
								esc_html( $tthn_query )
							);
							?>
						</p>
						<p class="tthn-404__lead"><?php esc_html_e( 'Thử lại bằng từ khoá khác:', 'tungleads-theme' ); ?></p>
						<?php tthn_inline_search_form(); ?>
					<?php endif; ?>
				</div>

				<aside class="tthn-news-aside">
					<?php
					tthn_single_support_box();
					tthn_product_cats_box();
					tthn_news_latest_box();
					tthn_trust_box();
					?>
				</aside>

			</div>
		</div>
	</section>

</main>
<?php
get_footer();
