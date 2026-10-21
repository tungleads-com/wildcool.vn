<?php
/**
 * WCL2.5 — Các khối "Tin tức theo chuyên mục" trên trang chủ (REPEATER trong Customizer).
 *
 * Không nhận `$args`: đọc TOÀN BỘ khối từ theme_mod `wcl_nblocks` (JSON — Admin tự thêm/xoá/kéo thả
 * trong "Customize → Trang chủ — Khối tin tức theo chuyên mục") rồi render lần lượt.
 * Thẻ bài viết dùng lại `.wcl-news-mini` của WCL5.2.
 * Riêng bố cục `featured` ("Nổi bật" — yêu cầu Tùng 2026-09-15) dùng markup riêng `.wcl-news-feature`:
 * bài 1 = thẻ lớn bên TRÁI, `count − 1` bài còn lại = danh sách `.wcl-news-row` bên PHẢI.
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

$wcl_blocks = json_decode( (string) get_theme_mod( 'wcl_nblocks', '' ), true );
if ( ! is_array( $wcl_blocks ) || ! $wcl_blocks ) {
	return;
}

$wcl_rendered = 0;

foreach ( $wcl_blocks as $wcl_block ) {
	if ( ! is_array( $wcl_block ) ) {
		continue;
	}

	$wcl_term = get_term( absint( $wcl_block['cat'] ?? 0 ), 'category' );
	if ( ! $wcl_term instanceof WP_Term ) {
		continue;
	}

	$wcl_layout = (string) ( $wcl_block['layout'] ?? 'cols-3' );
	$wcl_layout = in_array( $wcl_layout, array( 'cols-3', 'cols-2', 'scroll', 'featured' ), true ) ? $wcl_layout : 'cols-3';

	$wcl_query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 12, absint( $wcl_block['count'] ?? 3 ) ) ),
			'cat'                 => (int) $wcl_term->term_id,
			'orderby'             => 'date',
			'order'               => 'date-asc' === ( $wcl_block['order'] ?? 'date-desc' ) ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( ! $wcl_query->have_posts() ) {
		continue;
	}

	++$wcl_rendered;
	$wcl_alt = 0 === $wcl_rendered % 2 ? '' : ' alt';

	$wcl_title = trim( (string) ( $wcl_block['title'] ?? '' ) );
	$wcl_title = '' !== $wcl_title ? $wcl_title : $wcl_term->name;
	?>
	<section class="wcl-section<?php echo esc_attr( $wcl_alt ); ?> wcl-cat-block wcl-cat-block--<?php echo esc_attr( $wcl_layout ); ?>">
		<div class="wcl-container">
			<div class="wcl-section-head">
				<div>
					<span class="wcl-eyebrow"><?php esc_html_e( 'Tin tức', 'tungleads-theme' ); ?></span>
					<h2><?php echo esc_html( $wcl_title ); ?></h2>
				</div>
				<a class="wcl-link-more" href="<?php echo esc_url( (string) get_term_link( $wcl_term ) ); ?>"><?php esc_html_e( 'Xem thêm →', 'tungleads-theme' ); ?></a>
			</div>
			<?php if ( 'scroll' === $wcl_layout ) : ?>
				<?php wcl_scroller_open(); // WCL2.8 — nút cuộn ‹ (chỉ bố cục "Cuộn ngang") ?>
			<?php endif; ?>
			<?php /* WCL2.5 — Bố cục "Nổi bật": bài 1 = thẻ LỚN bên trái (ảnh 16:9 + nhãn chuyên mục + tiêu đề + ngày + trích đoạn),
			         các bài còn lại ("Số lượng" − 1) = danh sách bên phải (ảnh nhỏ + tiêu đề + ngày, gạch phân cách).
			         Tách riêng khỏi `.wcl-cat-news` (lưới/cuộn ngang của WCL2.4) — khác hẳn cấu trúc nên không dùng chung được. */ ?>
			<?php if ( 'featured' === $wcl_layout ) : ?>
				<div class="wcl-news-feature">
					<?php
					// Bài 1 — thẻ lớn bên trái. `the_post()` ở đây tiêu thụ bài đầu, vòng lặp dưới lấy tiếp bài 2…
					$wcl_query->the_post();

					$wcl_cats    = get_the_category();
					$wcl_cat     = ! empty( $wcl_cats ) ? $wcl_cats[0] : null;
					$wcl_excerpt = trim( wp_strip_all_tags( (string) get_the_excerpt() ) );
					if ( '' === $wcl_excerpt ) {
						$wcl_excerpt = wp_strip_all_tags( (string) get_the_content() );
					}
					$wcl_excerpt = wp_trim_words( $wcl_excerpt, 28, '…' );
					?>
					<article class="wcl-news-feature__main">
						<?php if ( has_post_thumbnail() ) : ?>
							<a class="wcl-news-feature__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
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
						<div class="wcl-news-feature__body">
							<div class="wcl-news-feature__meta">
								<?php if ( $wcl_cat instanceof WP_Term ) : ?>
									<a class="wcl-news-feature__cat" href="<?php echo esc_url( (string) get_category_link( $wcl_cat ) ); ?>"><?php echo esc_html( $wcl_cat->name ); ?></a>
								<?php endif; ?>
								<time class="wcl-news-feature__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></time>
							</div>
							<h3 class="wcl-news-feature__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
							<?php if ( '' !== $wcl_excerpt ) : ?>
								<p class="wcl-news-feature__excerpt"><?php echo esc_html( $wcl_excerpt ); ?></p>
							<?php endif; ?>
						</div>
					</article>
					<?php if ( $wcl_query->post_count > 1 ) : ?>
						<div class="wcl-news-feature__list">
							<?php
							while ( $wcl_query->have_posts() ) :
								$wcl_query->the_post();

								/* Bài KHÔNG có ảnh đại diện → 1 cột: thiếu class này, `.wcl-news-row__body` rơi vào cột
								   `108px` (đo ở 1440: body rộng **108** thay vì 547.5, chữ bị dồn 65px cao). */
								$wcl_row_class = has_post_thumbnail() ? 'wcl-news-row' : 'wcl-news-row wcl-news-row--noimg';
								?>
								<article class="<?php echo esc_attr( $wcl_row_class ); ?>">
									<?php if ( has_post_thumbnail() ) : ?>
										<a class="wcl-news-row__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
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
									<div class="wcl-news-row__body">
										<h3 class="wcl-news-row__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
										<time class="wcl-news-row__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></time>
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
			<div class="wcl-cat-news">
				<?php
				while ( $wcl_query->have_posts() ) :
					$wcl_query->the_post();
					?>
					<article class="wcl-news-mini">
						<?php if ( has_post_thumbnail() ) : ?>
							<a class="wcl-news-mini__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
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
						<h3 class="wcl-news-mini__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
						<time class="wcl-news-mini__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></time>
					</article>
					<?php
				endwhile;
				wp_reset_postdata();
				?>
			</div>
			<?php endif; ?>
			<?php if ( 'scroll' === $wcl_layout ) : ?>
				<?php wcl_scroller_close(); // WCL2.8 — nút cuộn › + đóng .wcl-scroller ?>
			<?php endif; ?>
		</div>
	</section>
	<?php
}
