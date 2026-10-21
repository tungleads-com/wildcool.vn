<?php
/**
 * WCL6.1 — Trang nội dung tĩnh (trang tạo trong Admin → Trang).
 *
 * Trước WCL6.1 trang dùng `page.php` của theme cha: `.tl-main` KHÔNG có `.wcl-container`, KHÔNG in
 * H1 (tiêu đề trang không xuất hiện ở đâu), nội dung bị bó trong `.tl-page__content` 720px của
 * theme cha và không có skin Bếp Công Nghiệp Wildcool.
 *
 * Tái dùng: hero `.wcl-pagehero` + `.wcl-breadcrumb` (WCL3.1), lưới 2 cột `.wcl-news-layout` (WCL5.1),
 * typography `.wcl-article__content` (WCL5.2), hộp cột phải (WCL3.2). KHÔNG in khối bình luận
 * (giống WCL5.2 — trang hiện đều đóng bình luận).
 *
 * WCL6.3 — KHÔNG in ảnh đại diện trang nữa (Tùng chốt 2026-09-16, nối tiếp WCL5.4 của bài viết):
 * khối `<figure class="wcl-article__thumb">` đã **XOÁ HẲN** khỏi file. Lý do (đo 2026-09-16):
 * **2/2 trang** có ảnh đại diện đều **lỗi file** (`naturalWidth = 0×0`) ⇒ chỉ còn khung xám
 * `--wcl-surface` cao **451–620px** ngay trên nội dung. Muốn in lại: xem lại khối cũ bằng
 * `git log -S'wcl-article__thumb' -- page.php` (CSS `.wcl-article__thumb*` vẫn giữ trong
 * `wildcool.css` cho ca bật lại ở bài viết).
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Giỏ hàng / thanh toán / đơn đã nhận / tài khoản: WCL3.4–WCL3.6 bọc hero + container qua filter
// `the_content` → ở đây chỉ in nội dung, KHÔNG bọc thêm (nếu không sẽ ra 2 hero).
$wcl_is_woo_page = wcl_is_woo_endpoint_page();
?>
<main id="main">
	<?php if ( $wcl_is_woo_page ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			the_content();
		endwhile;
		?>
	<?php else : ?>

		<section class="wcl-pagehero">
			<div class="wcl-container">
				<?php wcl_page_breadcrumb(); ?>
				<h1><?php the_title(); ?></h1>
			</div>
		</section>

		<section class="wcl-section wcl-page-section">
			<div class="wcl-container">
				<div class="wcl-news-layout">

					<div class="wcl-news-main">
						<?php
						while ( have_posts() ) :
							the_post();
							?>
							<article id="post-<?php the_ID(); ?>" <?php post_class( 'wcl-page' ); ?>>
								<?php
								/* WCL6.3 — ẢNH ĐẠI DIỆN TRANG: KHÔNG in (Tùng chốt 2026-09-16).
								   Khối `<figure class="wcl-article__thumb">` + `the_post_thumbnail( 'large', … )`
								   đã bị XOÁ khỏi đây, KHÔNG giữ lại sau điều kiện `if`. Nối tiếp WCL5.4 (bài viết
								   cũng không in ảnh đại diện — bên đó markup còn nhưng bị chặn bởi filter
								   `wcl_article_show_thumb`). Muốn có lại ở trang: `git log -S'wcl-article__thumb'
								   -- page.php` để lấy lại khối cũ. */
								?>

								<?php /* `.wcl-article__content` = typography rich-text của WCL5.2 — cố ý tái dùng
								           để trang và bài viết không lệch kiểu chữ, không nhân đôi CSS. */ ?>
								<div class="wcl-page__content wcl-article__content">
									<?php
									the_content();
									wp_link_pages(
										array(
											'before' => '<nav class="wcl-article__pages">',
											'after'  => '</nav>',
										)
									);
									?>
								</div>
							</article>
							<?php
						endwhile;
						?>
					</div>

					<aside class="wcl-news-aside">
						<?php wcl_page_sidebar(); ?>
					</aside>

				</div>
			</div>
		</section>

	<?php endif; ?>
</main>
<?php
get_footer();
