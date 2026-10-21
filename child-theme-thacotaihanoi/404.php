<?php
/**
 * TTHN7.1 — Trang KHÔNG TÌM THẤY (HTTP 404).
 *
 * Trước TTHN7.1 trang 404 rơi vào `index.php` của theme CHA — đo 2026-09-16 (`/khong-ton-tai-xyz/`):
 * `<main class="tl-main tl-container">` với **0** phần tử `.tthn-*` ⇒ không có skin Thaco Tải Hà Nội, khách gõ
 * sai URL (hoặc bấm link cũ) là thấy một trang "lạ" ngay giữa site.
 *
 * Nay: hero `.tthn-pagehero` + breadcrumb + H1 + thân trong thẻ trắng `.tthn-page` (tái dùng typography
 * `.tthn-article__content` của TTHN5.2) + cột phải `.tthn-news-aside` (3 hộp của TTHN3.2/TTHN5.1).
 * Mục tiêu: giữ khách ở lại — có ô tìm kiếm sản phẩm, 4 nút nhanh, hotline, danh mục SP.
 *
 * Khối hiển thị ở `inc/system.php` (tag `// TTHN7.1`).
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

get_header();

$tthn_shop = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );
$tthn_news = tthn_news_archive_url();
?>
<main id="main">

	<section class="tthn-pagehero">
		<div class="tthn-container">
			<?php tthn_system_breadcrumb( __( 'Không tìm thấy trang', 'tungleads-theme' ) ); ?>
			<h1><?php esc_html_e( 'Không tìm thấy trang', 'tungleads-theme' ); ?></h1>
			<p class="tthn-pagehero__meta"><?php esc_html_e( 'Đường dẫn này không tồn tại, hoặc nội dung đã được chuyển đi.', 'tungleads-theme' ); ?></p>
		</div>
	</section>

	<section class="tthn-section tthn-page-section">
		<div class="tthn-container">
			<div class="tthn-news-layout">

				<div class="tthn-news-main">
					<article class="tthn-page tthn-404">
						<p class="tthn-404__lead"><?php esc_html_e( 'Anh/chị thử tìm lại sản phẩm theo tên hoặc dòng xe:', 'tungleads-theme' ); ?></p>

						<?php tthn_inline_search_form(); ?>

						<p class="tthn-404__or"><?php esc_html_e( 'Hoặc xem nhanh:', 'tungleads-theme' ); ?></p>
						<p class="tthn-404__links">
							<a class="tthn-btn tthn-btn-primary" href="<?php echo esc_url( $tthn_shop ); ?>"><?php esc_html_e( 'Tất cả sản phẩm', 'tungleads-theme' ); ?></a>
							<?php if ( '' !== tthn_hotline_display() ) : // Chưa nhập hotline ⇒ ẩn nút gọi. ?>
							<a class="tthn-btn tthn-btn-accent" href="tel:<?php echo esc_attr( tthn_hotline_tel() ); ?>">
								<?php
								printf(
									/* translators: %s: số hotline đang hiển thị trên site. */
									esc_html__( 'Gọi %s', 'tungleads-theme' ),
									esc_html( tthn_hotline_display() )
								);
								?>
							</a>
							<?php endif; ?>
							<a class="tthn-btn tthn-btn-ghost" href="<?php echo esc_url( $tthn_news ); ?>"><?php esc_html_e( 'Tin tức', 'tungleads-theme' ); ?></a>
							<a class="tthn-btn tthn-btn-ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Trang chủ', 'tungleads-theme' ); ?></a>
						</p>
					</article>
				</div>

				<aside class="tthn-news-aside">
					<?php
					tthn_single_support_box();
					tthn_product_cats_box();
					tthn_trust_box();
					?>
				</aside>

			</div>
		</div>
	</section>

</main>
<?php
get_footer();
