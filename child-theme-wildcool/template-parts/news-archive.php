<?php
/**
 * WCL5.3 — Thân trang LƯU TRỮ TIN TỨC, dùng CHUNG cho 2 template:
 *   - chuyên mục (`category.php` — WCL5.1) · thẻ (`tag.php` — WCL5.3).
 *
 * Trước WCL5.3 hai trang buộc phải copy nhau; thực tế chỉ khác nhãn chữ (thẻ ⇒ hero/breadcrumb khác,
 * câu "chưa có bài viết" khác, thêm hộp "Từ khoá phổ biến") nên gom về đây. `category.php` và
 * `tag.php` chỉ còn `get_header()` → partial → `get_footer()`.
 *
 * KHÔNG đọc `$args`: nhánh chuyên mục/thẻ tự suy từ đối tượng đang được truy vấn (`get_queried_object()`)
 * → không thể truyền sai nhánh. Khối hiển thị nằm ở `inc/news.php` (tag `// WCL5.1` / `// WCL5.3`).
 *
 * Class CSS tái dùng NGUYÊN của WCL5.1 (`.wcl-pagehero`, `.wcl-news-layout`, `.wcl-news-card`, `.wcl-side-box`…)
 * → trang thẻ khớp hẳn skin Bếp Công Nghiệp Wildcool mà không thêm CSS trùng.
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

$wcl_term   = get_queried_object();
$wcl_term   = $wcl_term instanceof WP_Term ? $wcl_term : null;
$wcl_is_tag = $wcl_term instanceof WP_Term && 'post_tag' === $wcl_term->taxonomy;
?>
<main id="main">

	<section class="wcl-pagehero">
		<div class="wcl-container">
			<?php wcl_news_breadcrumb(); ?>
			<h1><?php echo esc_html( $wcl_term instanceof WP_Term ? $wcl_term->name : wp_strip_all_tags( (string) get_the_archive_title() ) ); ?></h1>
			<?php if ( $wcl_term instanceof WP_Term ) : ?>
				<p class="wcl-pagehero__meta">
					<?php
					printf(
						/* translators: %s: số bài viết trong chuyên mục / thẻ. */
						esc_html__( '%s bài viết', 'tungleads-theme' ),
						'<b>' . esc_html( number_format_i18n( (int) $wcl_term->count ) ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chuỗi đã escape từng phần.
					);
					?>
				</p>
			<?php endif; ?>
		</div>
	</section>

	<section class="wcl-section wcl-news-section">
		<div class="wcl-container">
			<div class="wcl-news-layout">

				<div class="wcl-news-main">
					<?php if ( have_posts() ) : ?>
						<div class="wcl-news-list">
							<?php
							$wcl_index = 0;
							while ( have_posts() ) :
								the_post();
								// Bài đầu của TRANG 1 phóng to (ảnh trên / chữ dưới); các trang sau đồng đều.
								wcl_news_card( 0 === $wcl_index && ! is_paged() );
								++$wcl_index;
							endwhile;
							?>
						</div>
						<?php wcl_news_pagination(); ?>
					<?php else : ?>
						<p class="wcl-news-empty">
							<?php
							echo esc_html(
								$wcl_is_tag
									? __( 'Thẻ này chưa có bài viết nào.', 'tungleads-theme' )
									: __( 'Chuyên mục này chưa có bài viết nào.', 'tungleads-theme' )
							);
							?>
						</p>
					<?php endif; ?>

					<?php wcl_news_desc( $wcl_term instanceof WP_Term ? (string) $wcl_term->description : '' ); ?>
				</div>

				<aside class="wcl-news-aside">
					<?php
					wcl_news_sidebar();

					// WCL5.3 — hộp "Từ khoá phổ biến" CHỈ ở trang thẻ; trang chuyên mục giữ nguyên
					// (thẻ là mục con của chuyên mục nên ở đây có thêm đường đi nội bộ sang thẻ khác).
					if ( $wcl_is_tag ) {
						wcl_news_tags_box();
					}
					?>
				</aside>

			</div>
		</div>
	</section>

</main>
