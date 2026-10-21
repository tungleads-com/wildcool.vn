<?php
/**
 * TTHN2.5 — Các khối "Tin tức theo chuyên mục" trên trang chủ (REPEATER trong Customizer).
 *
 * Không nhận `$args`: đọc TOÀN BỘ khối từ theme_mod `tthn_nblocks` (JSON — Admin tự thêm/xoá/kéo thả
 * trong "Customize → Trang chủ — Khối tin tức theo chuyên mục") rồi render lần lượt.
 * Thẻ bài viết dùng lại `.tthn-news-mini` của TTHN5.2.
 * Riêng bố cục `featured` ("Nổi bật" — yêu cầu Tùng 2026-09-15) dùng markup riêng `.tthn-news-feature`:
 * bài 1 = thẻ lớn bên TRÁI, `count − 1` bài còn lại = danh sách `.tthn-news-row` bên PHẢI.
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

$tthn_blocks = json_decode( (string) get_theme_mod( 'tthn_nblocks', '' ), true );
if ( ! is_array( $tthn_blocks ) || ! $tthn_blocks ) {
	return;
}

$tthn_rendered = 0;

foreach ( $tthn_blocks as $tthn_block ) {
	if ( ! is_array( $tthn_block ) ) {
		continue;
	}

	$tthn_term = get_term( absint( $tthn_block['cat'] ?? 0 ), 'category' );
	if ( ! $tthn_term instanceof WP_Term ) {
		continue;
	}

	$tthn_layout = (string) ( $tthn_block['layout'] ?? 'cols-3' );
	$tthn_layout = in_array( $tthn_layout, array( 'cols-3', 'cols-2', 'scroll', 'featured' ), true ) ? $tthn_layout : 'cols-3';

	$tthn_query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 12, absint( $tthn_block['count'] ?? 3 ) ) ),
			'cat'                 => (int) $tthn_term->term_id,
			'orderby'             => 'date',
			'order'               => 'date-asc' === ( $tthn_block['order'] ?? 'date-desc' ) ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( ! $tthn_query->have_posts() ) {
		continue;
	}

	++$tthn_rendered;
	$tthn_alt = 0 === $tthn_rendered % 2 ? '' : ' alt';

	$tthn_title = trim( (string) ( $tthn_block['title'] ?? '' ) );
	$tthn_title = '' !== $tthn_title ? $tthn_title : $tthn_term->name;
	?>
	<section class="tthn-section<?php echo esc_attr( $tthn_alt ); ?> tthn-cat-block tthn-cat-block--<?php echo esc_attr( $tthn_layout ); ?>">
		<div class="tthn-container">
			<div class="tthn-section-head">
				<div>
					<span class="tthn-eyebrow"><?php esc_html_e( 'Tin tức', 'tungleads-theme' ); ?></span>
					<h2><?php echo esc_html( $tthn_title ); ?></h2>
				</div>
				<a class="tthn-link-more" href="<?php echo esc_url( (string) get_term_link( $tthn_term ) ); ?>"><?php esc_html_e( 'Xem thêm →', 'tungleads-theme' ); ?></a>
			</div>
			<?php if ( 'scroll' === $tthn_layout ) : ?>
				<?php tthn_scroller_open(); // TTHN2.8 — nút cuộn ‹ (chỉ bố cục "Cuộn ngang") ?>
			<?php endif; ?>
			<?php /* TTHN2.5 — Bố cục "Nổi bật": bài 1 = thẻ LỚN bên trái (ảnh 16:9 + nhãn chuyên mục + tiêu đề + ngày + trích đoạn),
			         các bài còn lại ("Số lượng" − 1) = danh sách bên phải (ảnh nhỏ + tiêu đề + ngày, gạch phân cách).
			         Tách riêng khỏi `.tthn-cat-news` (lưới/cuộn ngang của TTHN2.4) — khác hẳn cấu trúc nên không dùng chung được. */ ?>
			<?php if ( 'featured' === $tthn_layout ) : ?>
				<div class="tthn-news-feature">
					<?php
					// Bài 1 — thẻ lớn bên trái. `the_post()` ở đây tiêu thụ bài đầu, vòng lặp dưới lấy tiếp bài 2…
					$tthn_query->the_post();

					$tthn_cats    = get_the_category();
					$tthn_cat     = ! empty( $tthn_cats ) ? $tthn_cats[0] : null;
					$tthn_excerpt = trim( wp_strip_all_tags( (string) get_the_excerpt() ) );
					if ( '' === $tthn_excerpt ) {
						$tthn_excerpt = wp_strip_all_tags( (string) get_the_content() );
					}
					$tthn_excerpt = wp_trim_words( $tthn_excerpt, 28, '…' );
					?>
					<article class="tthn-news-feature__main">
						<?php if ( has_post_thumbnail() ) : ?>
							<a class="tthn-news-feature__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
								<?php
								the_post_thumbnail(
									'large',
									array(
										'alt'      => '',
										'loading'  => 'lazy',
										'decoding' => 'async',
										'sizes'    => '(max-width: 1024px) 100vw, (max-width: 1440px) 52vw, 700px',
									)
								);
								?>
							</a>
						<?php endif; ?>
						<div class="tthn-news-feature__body">
							<div class="tthn-news-feature__meta">
								<?php if ( $tthn_cat instanceof WP_Term ) : ?>
									<a class="tthn-news-feature__cat" href="<?php echo esc_url( (string) get_category_link( $tthn_cat ) ); ?>"><?php echo esc_html( $tthn_cat->name ); ?></a>
								<?php endif; ?>
								<time class="tthn-news-feature__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></time>
							</div>
							<h3 class="tthn-news-feature__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<?php if ( '' !== $tthn_excerpt ) : ?>
								<p class="tthn-news-feature__excerpt"><?php echo esc_html( $tthn_excerpt ); ?></p>
							<?php endif; ?>
						</div>
					</article>
					<?php if ( $tthn_query->post_count > 1 ) : ?>
						<div class="tthn-news-feature__list">
							<?php
							while ( $tthn_query->have_posts() ) :
								$tthn_query->the_post();

								/* Bài KHÔNG có ảnh đại diện → 1 cột: thiếu class này, `.tthn-news-row__body` rơi vào cột
								   `108px` (đo ở 1440: body rộng **108** thay vì 547.5, chữ bị dồn 65px cao). */
								$tthn_row_class = has_post_thumbnail() ? 'tthn-news-row' : 'tthn-news-row tthn-news-row--noimg';
								?>
								<article class="<?php echo esc_attr( $tthn_row_class ); ?>">
									<?php if ( has_post_thumbnail() ) : ?>
										<a class="tthn-news-row__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
											<?php
											the_post_thumbnail(
												'medium',
												array(
													'alt'      => '',
													'loading'  => 'lazy',
													'decoding' => 'async',
													'sizes'    => '108px',
												)
											);
											?>
										</a>
									<?php endif; ?>
									<div class="tthn-news-row__body">
										<h3 class="tthn-news-row__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
										<time class="tthn-news-row__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></time>
									</div>
								</article>
								<?php
							endwhile;
							?>
						</div>
					<?php endif; ?>
					<?php wp_reset_postdata(); ?>
				</div>
			<?php else : ?>
			<div class="tthn-cat-news">
				<?php
				while ( $tthn_query->have_posts() ) :
					$tthn_query->the_post();
					?>
					<article class="tthn-news-mini">
						<?php if ( has_post_thumbnail() ) : ?>
							<a class="tthn-news-mini__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
								<?php
								the_post_thumbnail(
									'medium',
									array(
										'alt'     => '',
										'loading' => 'lazy',
										'sizes'   => '(max-width: 768px) 100vw, (max-width: 1024px) 45vw, 360px',
									)
								);
								?>
							</a>
						<?php endif; ?>
						<h3 class="tthn-news-mini__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<time class="tthn-news-mini__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></time>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
			<?php endif; ?>
			<?php if ( 'scroll' === $tthn_layout ) : ?>
				<?php tthn_scroller_close(); // TTHN2.8 — nút cuộn › + đóng .tthn-scroller ?>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
