<?php
/**
 * WCL7.2 — Trang KẾT QUẢ TÌM KIẾM (tìm kiếm CHUNG: `?s=…`, không lọc `post_type`).
 *
 * ⚠️ Tìm SẢN PHẨM **KHÔNG** dùng template này: ô search trên header luôn gửi kèm
 * `post_type=product` (WCL1.6) → WooCommerce tự dùng `archive-product.php` và đi qua skin shop
 * của WCL3.1 (`.wcl-shop`, `.wcl-shop-toolbar`, `.wcl-side-box` — đo 2026-09-16 thấy đúng). Template này
 * chỉ phục vụ tìm kiếm chung (khách gõ `?s=…` trực tiếp, hoặc click link search cũ của Google) —
 * trước WCL7.2 những URL đó rơi vào `index.php` của theme CHA: `<main class="tl-main tl-container">`
 * với **0** phần tử `.wcl-*`.
 *
 * Nay: hero `.wcl-pagehero` (breadcrumb + H1 + số kết quả) + lưới 2 cột `.wcl-news-layout`; kết quả
 * render bằng `wcl_search_card()` (sản phẩm kèm GIÁ, còn lại là thẻ tin WCL5.1); rỗng thì hiện form tìm
 * lại. Khối hiển thị ở `inc/system.php` (tag `// WCL7.2`).
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wcl_query = get_search_query();
$wcl_total = isset( $GLOBALS['wp_query']->found_posts ) ? (int) $GLOBALS['wp_query']->found_posts : 0;
?>
<main id="main">

	<section class="wcl-pagehero">
		<div class="wcl-container">
			<?php wcl_system_breadcrumb( __( 'Tìm kiếm', 'tungleads-theme' ) ); ?>
			<h1>
				<?php
				if ( '' !== $wcl_query ) {
					printf(
						/* translators: %s: từ khoá khách gõ vào ô tìm kiếm. */
						esc_html__( 'Kết quả cho “%s”', 'tungleads-theme' ),
						esc_html( $wcl_query )
					);
				} else {
					esc_html_e( 'Tìm kiếm', 'tungleads-theme' );
				}
				?>
			</h1>
			<p class="wcl-pagehero__meta">
				<?php
				printf(
					/* translators: %s: số kết quả tìm được (in đậm). */
					esc_html__( '%s kết quả', 'tungleads-theme' ),
					'<b>' . esc_html( number_format_i18n( $wcl_total ) ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chuỗi đã escape từng phần.
				);
				?>
			</p>
		</div>
	</section>

	<section class="wcl-section wcl-news-section">
		<div class="wcl-container">
			<div class="wcl-news-layout">

				<div class="wcl-news-main">
					<?php if ( have_posts() ) : ?>
						<div class="wcl-news-list">
							<?php
							while ( have_posts() ) :
								the_post();
								wcl_search_card();
							endwhile;
							?>
						</div>
						<?php wcl_news_pagination(); ?>
					<?php else : ?>
						<p class="wcl-news-empty">
							<?php
							printf(
								/* translators: %s: từ khoá khách gõ vào ô tìm kiếm. */
								esc_html__( 'Không có nội dung nào khớp với “%s”.', 'tungleads-theme' ),
								esc_html( $wcl_query )
							);
							?>
						</p>
						<p class="wcl-404__lead"><?php esc_html_e( 'Thử lại bằng từ khoá khác:', 'tungleads-theme' ); ?></p>
						<?php wcl_inline_search_form(); ?>
					<?php endif; ?>
				</div>

				<aside class="wcl-news-aside">
					<?php
					wcl_single_support_box();
					wcl_product_cats_box();
					wcl_news_latest_box();
					wcl_trust_box();
					?>
				</aside>

			</div>
		</div>
	</section>

</main>
<?php
get_footer();
