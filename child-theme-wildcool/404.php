<?php
/**
 * WCL7.1 — Trang KHÔNG TÌM THẤY (HTTP 404).
 *
 * Trước WCL7.1 trang 404 rơi vào `index.php` của theme CHA — đo 2026-09-16 (`/khong-ton-tai-xyz/`):
 * `<main class="tl-main tl-container">` với **0** phần tử `.wcl-*` ⇒ không có skin Bếp Công Nghiệp Wildcool, khách gõ
 * sai URL (hoặc bấm link cũ) là thấy một trang "lạ" ngay giữa site.
 *
 * Nay: hero `.wcl-pagehero` + breadcrumb + H1 + thân trong thẻ trắng `.wcl-page` (tái dùng typography
 * `.wcl-article__content` của WCL5.2) + cột phải `.wcl-news-aside` (3 hộp của WCL3.2/WCL5.1).
 * Mục tiêu: giữ khách ở lại — có ô tìm kiếm sản phẩm, 4 nút nhanh, hotline, danh mục SP.
 *
 * Khối hiển thị ở `inc/system.php` (tag `// WCL7.1`).
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wcl_shop = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : home_url( '/' );
$wcl_news = wcl_news_archive_url();
?>
<main id="main">

	<section class="wcl-pagehero">
		<div class="wcl-container">
			<?php wcl_system_breadcrumb( __( 'Không tìm thấy trang', 'tungleads-theme' ) ); ?>
			<h1><?php esc_html_e( 'Không tìm thấy trang', 'tungleads-theme' ); ?></h1>
			<p class="wcl-pagehero__meta"><?php esc_html_e( 'Đường dẫn này không tồn tại, hoặc nội dung đã được chuyển đi.', 'tungleads-theme' ); ?></p>
		</div>
	</section>

	<section class="wcl-section wcl-page-section">
		<div class="wcl-container">
			<div class="wcl-news-layout">

				<div class="wcl-news-main">
					<article class="wcl-page wcl-404">
						<p class="wcl-404__lead"><?php esc_html_e( 'Anh/chị thử tìm lại sản phẩm theo tên hoặc dòng xe:', 'tungleads-theme' ); ?></p>

						<?php wcl_inline_search_form(); ?>

						<p class="wcl-404__or"><?php esc_html_e( 'Hoặc xem nhanh:', 'tungleads-theme' ); ?></p>
						<p class="wcl-404__links">
							<a class="wcl-btn wcl-btn-primary" href="<?php echo esc_url( $wcl_shop ); ?>"><?php esc_html_e( 'Tất cả sản phẩm', 'tungleads-theme' ); ?></a>
							<?php if ( '' !== wcl_hotline_display() ) : // Chưa nhập hotline ⇒ ẩn nút gọi. ?>
							<a class="wcl-btn wcl-btn-accent" href="tel:<?php echo esc_attr( wcl_hotline_tel() ); ?>">
								<?php
								printf(
									/* translators: %s: số hotline đang hiển thị trên site. */
									esc_html__( 'Gọi %s', 'tungleads-theme' ),
									esc_html( wcl_hotline_display() )
								);
								?>
							</a>
							<?php endif; ?>
							<a class="wcl-btn wcl-btn-ghost" href="<?php echo esc_url( $wcl_news ); ?>"><?php esc_html_e( 'Tin tức', 'tungleads-theme' ); ?></a>
							<a class="wcl-btn wcl-btn-ghost" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Trang chủ', 'tungleads-theme' ); ?></a>
						</p>
					</article>
				</div>

				<aside class="wcl-news-aside">
					<?php
					wcl_single_support_box();
					wcl_product_cats_box();
					wcl_trust_box();
					?>
				</aside>

			</div>
		</div>
	</section>

</main>
<?php
get_footer();
