<?php
/**
 * TTHN5.3 — Thân trang LƯU TRỮ TIN TỨC, dùng CHUNG cho 2 template:
 *   - chuyên mục (`category.php` — TTHN5.1) · thẻ (`tag.php` — TTHN5.3).
 *
 * Trước TTHN5.3 hai trang buộc phải copy nhau; thực tế chỉ khác nhãn chữ (thẻ ⇒ hero/breadcrumb khác,
 * câu "chưa có bài viết" khác, thêm hộp "Từ khoá phổ biến") nên gom về đây. `category.php` và
 * `tag.php` chỉ còn `get_header()` → partial → `get_footer()`.
 *
 * KHÔNG đọc `$args`: nhánh chuyên mục/thẻ tự suy từ đối tượng đang được truy vấn (`get_queried_object()`)
 * → không thể truyền sai nhánh. Khối hiển thị nằm ở `inc/news.php` (tag `// TTHN5.1` / `// TTHN5.3`).
 *
 * Class CSS tái dùng NGUYÊN của TTHN5.1 (`.tthn-pagehero`, `.tthn-news-layout`, `.tthn-news-card`, `.tthn-side-box`…)
 * → trang thẻ khớp hẳn skin Thaco Tải Hà Nội mà không thêm CSS trùng.
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

$tthn_term   = get_queried_object();
$tthn_term   = $tthn_term instanceof WP_Term ? $tthn_term : null;
$tthn_is_tag = $tthn_term instanceof WP_Term && 'post_tag' === $tthn_term->taxonomy;
?>
<main id="main">

	<section class="tthn-pagehero">
		<div class="tthn-container">
			<?php tthn_news_breadcrumb(); ?>
			<h1><?php echo esc_html( $tthn_term instanceof WP_Term ? $tthn_term->name : wp_strip_all_tags( (string) get_the_archive_title() ) ); ?></h1>
			<?php if ( $tthn_term instanceof WP_Term ) : ?>
				<p class="tthn-pagehero__meta">
					<?php
					printf(
						/* translators: %s: số bài viết trong chuyên mục / thẻ. */
						esc_html__( '%s bài viết', 'tungleads-theme' ),
						'<b>' . esc_html( number_format_i18n( (int) $tthn_term->count ) ) . '</b>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chuỗi đã escape từng phần.
					);
					?>
				</p>
			<?php endif; ?>
		</div>
	</section>

	<section class="tthn-section tthn-news-section">
		<div class="tthn-container">
			<div class="tthn-news-layout">

				<div class="tthn-news-main">
					<?php if ( have_posts() ) : ?>
						<div class="tthn-news-list">
							<?php
							$tthn_index = 0;
							while ( have_posts() ) :
								the_post();
								// Bài đầu của TRANG 1 phóng to (ảnh trên / chữ dưới); các trang sau đồng đều.
								tthn_news_card( 0 === $tthn_index && ! is_paged() );
								++$tthn_index;
							endwhile;
							?>
						</div>
						<?php tthn_news_pagination(); ?>
					<?php else : ?>
						<p class="tthn-news-empty">
							<?php
							echo esc_html(
								$tthn_is_tag
									? __( 'Thẻ này chưa có bài viết nào.', 'tungleads-theme' )
									: __( 'Chuyên mục này chưa có bài viết nào.', 'tungleads-theme' )
							);
							?>
						</p>
					<?php endif; ?>

					<?php tthn_news_desc( $tthn_term instanceof WP_Term ? (string) $tthn_term->description : '' ); ?>
				</div>

				<aside class="tthn-news-aside">
					<?php
					tthn_news_sidebar();

					// TTHN5.3 — hộp "Từ khoá phổ biến" CHỈ ở trang thẻ; trang chuyên mục giữ nguyên
					// (thẻ là mục con của chuyên mục nên ở đây có thêm đường đi nội bộ sang thẻ khác).
					if ( $tthn_is_tag ) {
						tthn_news_tags_box();
					}
					?>
				</aside>

			</div>
		</div>
	</section>

</main>
