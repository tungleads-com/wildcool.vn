<?php
/**
 * TTHN6.1 — Trang nội dung tĩnh (trang tạo trong Admin → Trang).
 *
 * Trước TTHN6.1 trang dùng `page.php` của theme cha: `.tl-main` KHÔNG có `.tthn-container`, KHÔNG in
 * H1 (tiêu đề trang không xuất hiện ở đâu), nội dung bị bó trong `.tl-page__content` 720px của
 * theme cha và không có skin Thaco Tải Hà Nội.
 *
 * Tái dùng: hero `.tthn-pagehero` + `.tthn-breadcrumb` (TTHN3.1), lưới 2 cột `.tthn-news-layout` (TTHN5.1),
 * typography `.tthn-article__content` (TTHN5.2), hộp cột phải (TTHN3.2). KHÔNG in khối bình luận
 * (giống TTHN5.2 — trang hiện đều đóng bình luận).
 *
 * TTHN6.3 — KHÔNG in ảnh đại diện trang nữa (Tùng chốt 2026-09-16, nối tiếp TTHN5.4 của bài viết):
 * khối `<figure class="tthn-article__thumb">` đã **XOÁ HẲN** khỏi file. Lý do (đo 2026-09-16):
 * **2/2 trang** có ảnh đại diện đều **lỗi file** (`naturalWidth = 0×0`) ⇒ chỉ còn khung xám
 * `--tthn-surface` cao **451–620px** ngay trên nội dung. Muốn in lại: xem lại khối cũ bằng
 * `git log -S'tthn-article__thumb' -- page.php` (CSS `.tthn-article__thumb*` vẫn giữ trong
 * `thacotaihanoi.css` cho ca bật lại ở bài viết).
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

get_header();

// Giỏ hàng / thanh toán / đơn đã nhận / tài khoản: TTHN3.4–TTHN3.6 bọc hero + container qua filter
// `the_content` → ở đây chỉ in nội dung, KHÔNG bọc thêm (nếu không sẽ ra 2 hero).
$tthn_is_woo_page = tthn_is_woo_endpoint_page();
?>
<main id="main">
	<?php if ( $tthn_is_woo_page ) : ?>
		<?php
		while ( have_posts() ) :
			the_post();
			the_content();
		endwhile;
		?>
	<?php else : ?>

		<section class="tthn-pagehero">
			<div class="tthn-container">
				<?php tthn_page_breadcrumb(); ?>
				<h1><?php the_title(); ?></h1>
			</div>
		</section>

		<section class="tthn-section tthn-page-section">
			<div class="tthn-container">
				<div class="tthn-news-layout">

					<div class="tthn-news-main">
						<?php
						while ( have_posts() ) :
							the_post();
							?>
							<article id="post-<?php the_ID(); ?>" <?php post_class( 'tthn-page' ); ?>>
								<?php
								/* TTHN6.3 — ẢNH ĐẠI DIỆN TRANG: KHÔNG in (Tùng chốt 2026-09-16).
								   Khối `<figure class="tthn-article__thumb">` + `the_post_thumbnail( 'large', … )`
								   đã bị XOÁ khỏi đây, KHÔNG giữ lại sau điều kiện `if`. Nối tiếp TTHN5.4 (bài viết
								   cũng không in ảnh đại diện — bên đó markup còn nhưng bị chặn bởi filter
								   `tthn_article_show_thumb`). Muốn có lại ở trang: `git log -S'tthn-article__thumb'
								   -- page.php` để lấy lại khối cũ. */
								?>

								<?php /* `.tthn-article__content` = typography rich-text của TTHN5.2 — cố ý tái dùng
								           để trang và bài viết không lệch kiểu chữ, không nhân đôi CSS. */ ?>
								<div class="tthn-page__content tthn-article__content">
									<?php
									the_content();
									wp_link_pages(
										array(
											'before' => '<nav class="tthn-article__pages">',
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

					<aside class="tthn-news-aside">
						<?php tthn_page_sidebar(); ?>
					</aside>

				</div>
			</div>
		</section>

	<?php endif; ?>
</main>
<?php
get_footer();
