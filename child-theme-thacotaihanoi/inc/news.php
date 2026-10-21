<?php
/**
 * TTHN5.1 — Trang danh mục tin tức (lưu trữ chuyên mục bài viết).
 *
 * `category.php` của child chỉ gọi lại các hàm ở đây — KHÔNG copy template của theme cha.
 * Tái dùng class CSS có sẵn: `.tthn-pagehero`, `.tthn-breadcrumb` (TTHN3.1), `.tthn-side-box`,
 * `.tthn-side-cats`, `.tthn-side-news` (TTHN3.2) và khối thu gọn `.tthn-shop-desc` (TTHN3.1).
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL trang danh sách tin tức — dùng cho link "Xem tất cả →" ở khối tin trang chủ.
 *
 * Site chưa đặt "Trang bài viết" (Settings → Reading) nên `page_for_posts` = 0 và link cũ trỏ
 * về trang chủ. Fallback: chuyên mục `tin-tuc`; không có nữa thì về trang chủ.
 * Ghi đè bằng filter `tthn_news_archive_url`.
 */
function tthn_news_archive_url(): string {
	$page_id = (int) get_option( 'page_for_posts' );
	$url     = $page_id > 0 ? (string) get_permalink( $page_id ) : '';

	if ( '' === $url ) {
		$tthn_cat = get_category_by_slug( 'tin-tuc' );
		if ( $tthn_cat instanceof WP_Term ) {
			$url = (string) get_category_link( $tthn_cat );
		}
	}

	return (string) apply_filters( 'tthn_news_archive_url', '' !== $url ? $url : home_url( '/' ) );
}

/**
 * TTHN5.1 — Breadcrumb "Trang chủ / … / <chuyên mục đang xem>".
 * TTHN5.3 — Nhánh THẺ: "Trang chủ / Tin tức / Từ khoá: <thẻ>". Thẻ KHÔNG có tổ tiên nên phải rẽ nhánh
 *         sớm: gọi `get_ancestors( $term_id, 'category' )` / `get_cat_name()` bằng ID thẻ sẽ ra chuỗi RỖNG
 *         (crumb trắng). Mục "Tin tức" chỉ chèn khi trang danh sách tin KHÁC trang chủ (nếu không sẽ có
 *         2 crumb cùng trỏ về `/`).
 *
 * Tự viết thay vì `woocommerce_breadcrumb()`: trang tin tức không thuộc WooCommerce (hàm đó còn
 * phụ thuộc plugin đang bật).
 */
function tthn_news_breadcrumb(): void {
	$tthn_term = get_queried_object();
	if ( ! $tthn_term instanceof WP_Term ) {
		return;
	}

	$tthn_sep = '<span class="tthn-breadcrumb__sep" aria-hidden="true">/</span>';

	if ( 'post_tag' === $tthn_term->taxonomy ) {
		echo '<nav class="tthn-breadcrumb" aria-label="' . esc_attr__( 'Đường dẫn', 'tungleads-theme' ) . '">';
		echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Trang chủ', 'tungleads-theme' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hằng chuỗi.
		echo $tthn_sep; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup cố định.

		$tthn_hub = tthn_news_archive_url();
		if ( untrailingslashit( $tthn_hub ) !== untrailingslashit( home_url( '/' ) ) ) {
			echo '<a href="' . esc_url( $tthn_hub ) . '">' . esc_html__( 'Tin tức', 'tungleads-theme' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hằng chuỗi.
			echo $tthn_sep; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup cố định.
		}

		echo '<span class="tthn-breadcrumb__here">'
			. esc_html(
				sprintf(
					/* translators: %s: tên thẻ (tag). */
					__( 'Từ khoá: %s', 'tungleads-theme' ),
					$tthn_term->name
				)
			) . '</span>';
		echo '</nav>';
		return;
	}

	// Chuỗi tổ tiên đang ở dạng gần → xa, đảo lại cho đúng thứ tự hiển thị rồi nối chính nó.
	$tthn_chain   = array_reverse( get_ancestors( $tthn_term->term_id, 'category' ) );
	$tthn_chain[] = (int) $tthn_term->term_id;

	echo '<nav class="tthn-breadcrumb" aria-label="' . esc_attr__( 'Đường dẫn', 'tungleads-theme' ) . '">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Trang chủ', 'tungleads-theme' ) . '</a>';
	foreach ( $tthn_chain as $tthn_ancestor_id ) {
		echo '<span class="tthn-breadcrumb__sep" aria-hidden="true">/</span>';
		if ( (int) $tthn_term->term_id === (int) $tthn_ancestor_id ) {
			echo '<span class="tthn-breadcrumb__here">' . esc_html( get_cat_name( (int) $tthn_ancestor_id ) ) . '</span>';
			continue;
		}
		echo '<a href="' . esc_url( (string) get_category_link( (int) $tthn_ancestor_id ) ) . '">'
			. esc_html( get_cat_name( (int) $tthn_ancestor_id ) ) . '</a>';
	}
	echo '</nav>';
}

/**
 * TTHN5.1 — Một thẻ bài viết trong danh sách (`.tthn-news-card`).
 *
 * @param bool $featured Bài ĐẦU của trang 1: ảnh trên / chữ dưới, ảnh size `large`.
 */
function tthn_news_card( bool $featured = false ): void {
	$tthn_cats    = get_the_category();
	$tthn_cat     = ! empty( $tthn_cats ) ? $tthn_cats[0] : null;
	$tthn_classes = 'tthn-news-card' . ( $featured ? ' tthn-news-card--featured' : '' );

	// Bài không có mô tả → lấy 32 từ đầu của nội dung, tránh thẻ trắng chữ.
	$tthn_excerpt = trim( wp_strip_all_tags( (string) get_the_excerpt() ) );
	if ( '' === $tthn_excerpt ) {
		$tthn_excerpt = wp_strip_all_tags( (string) get_the_content() );
	}
	$tthn_excerpt = wp_trim_words( $tthn_excerpt, 32, '…' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( $tthn_classes ); ?>>
		<?php if ( has_post_thumbnail() ) : ?>
			<?php /* Ảnh là link phụ của cùng bài (link chính là tiêu đề) → ẩn khỏi screen reader,
			         `alt=""` để không đọc tên file ảnh.
			         `sizes` khai ĐÚNG bề ngang thẻ (300px, thẻ nổi bật ~1040px) thay vì để WordPress
			         dùng fallback `500px`: fallback làm Chrome chọn ứng viên ~533w — vừa nặng gấp đôi
			         vừa có thể trỏ vào file không tồn tại (ảnh vỡ, đo được `naturalWidth = 0`). */ ?>
			<a class="tthn-news-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php
				the_post_thumbnail(
					$featured ? 'large' : 'medium',
					array(
						'alt'      => '',
						'loading'  => 'lazy',
						'decoding' => 'async',
						'sizes'    => $featured
							? '(max-width: 768px) 100vw, (max-width: 1200px) 900px, 1040px'
							: '(max-width: 900px) 100vw, (max-width: 1200px) 260px, 300px',
					)
				);
				?>
			</a>
		<?php endif; ?>

		<div class="tthn-news-card__body">
			<div class="tthn-news-card__meta">
				<?php if ( $tthn_cat instanceof WP_Term ) : ?>
					<a class="tthn-news-card__cat" href="<?php echo esc_url( (string) get_category_link( $tthn_cat ) ); ?>"><?php echo esc_html( $tthn_cat->name ); ?></a>
				<?php endif; ?>
				<time class="tthn-news-card__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
					<svg class="tthn-news-card__clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
					<?php echo esc_html( get_the_date() ); ?>
				</time>
			</div>

			<h2 class="tthn-news-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

			<?php if ( '' !== $tthn_excerpt ) : ?>
				<p class="tthn-news-card__excerpt"><?php echo esc_html( $tthn_excerpt ); ?></p>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/** TTHN5.1 — Cột phải: chuyên mục + tin mới nhất + hộp hỗ trợ (hộp của TTHN3.2). */
function tthn_news_sidebar(): void {
	tthn_news_cats_box();
	tthn_news_latest_box();
	if ( function_exists( 'tthn_single_support_box' ) ) {
		tthn_single_support_box();
	}
}

/** TTHN5.1 — Hộp "Chuyên mục": mục đang xem được WordPress tự gắn class `current-cat`. */
function tthn_news_cats_box(): void {
	$tthn_items = wp_list_categories(
		array(
			'taxonomy'   => 'category',
			'title_li'   => '',
			'show_count' => true,
			'hide_empty' => true,
			'echo'       => false,
		)
	);
	if ( ! is_string( $tthn_items ) || false === strpos( $tthn_items, '<li' ) ) {
		return;
	}

	echo '<div class="tthn-side-box tthn-news-cats-box"><h4>' . esc_html__( 'Chuyên mục', 'tungleads-theme' ) . '</h4>';
	echo '<ul class="tthn-side-cats tthn-news-cats">' . $tthn_items . '</ul></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup do `wp_list_categories()` sinh.
}

/**
 * TTHN5.3 — Hộp "Từ khoá phổ biến" cho cột phải TRANG THẺ: các thẻ nhiều bài nhất, bỏ chính thẻ đang xem.
 *
 * Vì sao KHÔNG dùng `wp_tag_cloud()`: site có **483 thẻ**, trong đó **354 thẻ chỉ gắn 1 bài** (đo
 * 2026-09-16) → đổ hết ra là rác và loãng link nội bộ. Ở đây lấy theo SỐ BÀI giảm dần và chỉ nhận
 * thẻ có `count >= 2` ⇒ 12 thẻ "nặng" nhất (mỗi thẻ 5–25 bài).
 * Chip tái dùng `.tthn-article__tag` của TTHN5.2 (không khai CSS trùng); số bài in kèm để biết thẻ nào
 * nhiều nội dung. Đổi số lượng bằng filter `tthn_news_tags_box_number`.
 */
function tthn_news_tags_box(): void {
	$tthn_current = get_queried_object();
	$tthn_exclude = $tthn_current instanceof WP_Term && 'post_tag' === $tthn_current->taxonomy ? array( (int) $tthn_current->term_id ) : array();

	$tthn_tags = get_terms(
		array(
			'taxonomy'   => 'post_tag',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			// Lấy dư 30 rồi mới lọc `count >= 2`: `number` của `get_terms()` đếm cả thẻ 1 bài nằm xen
			// giữa bảng xếp hạng nên không thể đặt đúng 12 ngay từ truy vấn.
			'number'     => 30,
			'exclude'    => $tthn_exclude,
		)
	);
	if ( is_wp_error( $tthn_tags ) || ! $tthn_tags ) {
		return;
	}

	$tthn_limit = max( 1, (int) apply_filters( 'tthn_news_tags_box_number', 12 ) );
	$tthn_tags  = array_slice(
		array_values( array_filter( $tthn_tags, static fn ( WP_Term $tthn_item ): bool => (int) $tthn_item->count >= 2 ) ),
		0,
		$tthn_limit
	);
	if ( ! $tthn_tags ) {
		return;
	}

	echo '<div class="tthn-side-box tthn-news-tags-box"><h4>' . esc_html__( 'Từ khoá phổ biến', 'tungleads-theme' ) . '</h4>';
	echo '<div class="tthn-side-tags">';
	foreach ( $tthn_tags as $tthn_tag ) {
		echo '<a class="tthn-article__tag" href="' . esc_url( (string) get_tag_link( (int) $tthn_tag->term_id ) ) . '">'
			. esc_html( $tthn_tag->name )
			// Dấu cách đầu chuỗi: `.textContent` không có khoảng trắng nên tên đọc liền số bài
			// ("cửa gỗ công nghiệp25") — thêm space để tên đọc/trình đọc màn hình tách đúng.
			. '<span class="tthn-side-tags__count"> ' . esc_html( number_format_i18n( (int) $tthn_tag->count ) ) . '</span></a>';
	}
	echo '</div></div>';
}

/** TTHN5.1 — Hộp "Tin mới nhất": 5 bài mới nhất toàn site, tái dùng list `.tthn-side-news` của TTHN3.2. */
function tthn_news_latest_box(): void {
	$tthn_query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 5,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( ! $tthn_query->have_posts() ) {
		return;
	}
	?>
	<div class="tthn-side-box tthn-news-latest-box">
		<h4><?php esc_html_e( 'Tin mới nhất', 'tungleads-theme' ); ?></h4>
		<ul class="tthn-side-news tthn-news-latest">
			<?php
			while ( $tthn_query->have_posts() ) :
				$tthn_query->the_post();
				?>
				<li>
					<a href="<?php the_permalink(); ?>">
						<?php if ( has_post_thumbnail() ) : ?>
							<span class="tthn-side-news__thumb"><?php the_post_thumbnail( 'thumbnail', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '64px' ) ); ?></span>
						<?php endif; ?>
						<span class="tthn-side-news__text">
							<span class="tthn-side-news__name"><?php the_title(); ?></span>
							<span class="tthn-side-news__date"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></span>
						</span>
					</a>
				</li>
				<?php
			endwhile;
			?>
		</ul>
	</div>
	<?php
	wp_reset_postdata();
}

/** TTHN5.1 — Phân trang: bọc `the_posts_pagination()` (markup `.page-numbers` của WP) trong `.tthn-pagination`. */
function tthn_news_pagination(): void {
	if ( (int) $GLOBALS['wp_query']->max_num_pages < 2 ) {
		return;
	}

	echo '<div class="tthn-pagination">';
	the_posts_pagination(
		array(
			'mid_size'           => 1,
			'screen_reader_text' => __( 'Phân trang bài viết', 'tungleads-theme' ),
			'prev_text'          => '<span aria-hidden="true">‹</span><span class="screen-reader-text">' . esc_html__( 'Trang trước', 'tungleads-theme' ) . '</span>',
			'next_text'          => '<span aria-hidden="true">›</span><span class="screen-reader-text">' . esc_html__( 'Trang sau', 'tungleads-theme' ) . '</span>',
		)
	);
	echo '</div>';
}

/**
 * TTHN5.1 — Mô tả chuyên mục: render DƯỚI danh sách bài viết, thu gọn sẵn.
 *
 * Giống TTHN3.1 (`.tthn-shop-desc`): nội dung SEO có thể rất dài nên mặc định `max-height: 12em`
 * + gradient mờ dần, bấm "Xem thêm" mở tức thì (không animate `max-height` → không jank).
 * JS inline bám theo `document.currentScript.previousElementSibling` nên không cần file riêng.
 *
 * @param string $desc Mô tả chuyên mục (plain text, có thể xuống dòng).
 */
function tthn_news_desc( string $desc ): void {
	$desc = trim( $desc );
	if ( '' === $desc ) {
		return;
	}
	?>
	<div class="tthn-shop-desc tthn-news-desc">
		<div class="tthn-shop-desc__body"><?php echo wp_kses_post( wpautop( $desc ) ); ?></div>
		<button type="button" class="tthn-shop-desc__toggle" aria-expanded="false">
			<span class="tthn-shop-desc__more"><?php esc_html_e( 'Xem thêm', 'tungleads-theme' ); ?></span>
			<span class="tthn-shop-desc__less"><?php esc_html_e( 'Thu gọn', 'tungleads-theme' ); ?></span>
		</button>
	</div>
	<script>
	(function () {
		var box = document.currentScript.previousElementSibling;
		var btn = box && box.querySelector('.tthn-shop-desc__toggle');
		if ( ! btn ) { return; }
		btn.addEventListener('click', function () {
			var open = box.classList.toggle('is-open');
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	})();
	</script>
	<?php
}

/* ============================ TTHN5.2 — CHI TIẾT BÀI VIẾT ============================ */

/**
 * TTHN5.2 — Breadcrumb trang chi tiết: "Trang chủ / <chuyên mục> / <tiêu đề rút gọn>".
 *
 * Dùng thanh mảnh `.tthn-breadcrumb--bar` (như trang chi tiết SP) thay vì `.tthn-pagehero`:
 * tiêu đề bài viết dài nên đưa vào hero sẽ chiếm quá nhiều chiều cao.
 */
function tthn_news_single_breadcrumb(): void {
	$tthn_cats = get_the_category();
	$tthn_cat  = ! empty( $tthn_cats ) ? $tthn_cats[0] : null;

	echo '<nav class="tthn-breadcrumb tthn-breadcrumb--bar" aria-label="' . esc_attr__( 'Đường dẫn', 'tungleads-theme' ) . '">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Trang chủ', 'tungleads-theme' ) . '</a>';
	if ( $tthn_cat instanceof WP_Term ) {
		echo '<span class="tthn-breadcrumb__sep" aria-hidden="true">/</span>';
		echo '<a href="' . esc_url( (string) get_category_link( $tthn_cat ) ) . '">' . esc_html( $tthn_cat->name ) . '</a>';
	}
	echo '<span class="tthn-breadcrumb__sep" aria-hidden="true">/</span>';
	echo '<span class="tthn-breadcrumb__here">' . esc_html( wp_trim_words( get_the_title(), 8, '…' ) ) . '</span>';
	echo '</nav>';
}

/**
 * TTHN5.2 — Thời lượng đọc ước tính (200 từ/phút).
 *
 * KHÔNG dùng `str_word_count()`: hàm đó chỉ đếm ký tự A–Z (tiếng Việt có dấu bị bỏ qua) →
 * tách bằng `preg_split( '/\s+/u' )` cho đúng.
 */
function tthn_news_reading_time( int $post_id = 0 ): string {
	$post_id = $post_id > 0 ? $post_id : (int) get_the_ID();
	$text    = wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) );
	$words   = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
	$minutes = max( 1, (int) ceil( count( is_array( $words ) ? $words : array() ) / 200 ) );

	return sprintf(
		/* translators: %d: số phút đọc ước tính. */
		__( '%d phút đọc', 'tungleads-theme' ),
		$minutes
	);
}

/** TTHN5.2 — Dòng meta bài viết: chuyên mục (link) · ngày · tác giả · phút đọc. */
function tthn_news_article_meta(): void {
	$tthn_cats = get_the_category();
	$tthn_cat  = ! empty( $tthn_cats ) ? $tthn_cats[0] : null;
	?>
	<div class="tthn-article__meta">
		<?php if ( $tthn_cat instanceof WP_Term ) : ?>
			<a class="tthn-article__cat" href="<?php echo esc_url( (string) get_category_link( $tthn_cat ) ); ?>"><?php echo esc_html( $tthn_cat->name ); ?></a>
		<?php endif; ?>
		<time class="tthn-article__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
			<svg class="tthn-article__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
			<?php echo esc_html( get_the_date() ); ?>
		</time>
		<span class="tthn-article__author">
			<svg class="tthn-article__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
			<?php echo esc_html( get_the_author() ); ?>
		</span>
		<span class="tthn-article__read"><?php echo esc_html( tthn_news_reading_time() ); ?></span>
	</div>
	<?php
}

/** TTHN5.2 — Danh sách tag của bài dạng chip (bài SEO có thể có rất nhiều tag → tự xuống hàng). */
function tthn_news_article_tags(): void {
	$tthn_tags = get_the_tags();
	if ( empty( $tthn_tags ) || is_wp_error( $tthn_tags ) ) {
		return;
	}

	echo '<div class="tthn-article__tags"><span class="tthn-article__tags-label">'
		. esc_html__( 'Từ khoá:', 'tungleads-theme' ) . '</span>';
	foreach ( $tthn_tags as $tthn_tag ) {
		echo '<a class="tthn-article__tag" href="' . esc_url( (string) get_tag_link( $tthn_tag ) ) . '">'
			. esc_html( $tthn_tag->name ) . '</a>';
	}
	echo '</div>';
}

/** TTHN5.2 — Điều hướng bài trước / bài sau (chỉ in mục có bài thật). */
function tthn_news_article_nav(): void {
	$tthn_items = array(
		array( get_previous_post(), 'prev', __( 'Bài trước', 'tungleads-theme' ), '‹' ),
		array( get_next_post(), 'next', __( 'Bài sau', 'tungleads-theme' ), '›' ),
	);
	$tthn_items = array_filter( $tthn_items, static fn ( array $item ): bool => $item[0] instanceof WP_Post );
	if ( ! $tthn_items ) {
		return;
	}

	echo '<nav class="tthn-article-nav" aria-label="' . esc_attr__( 'Điều hướng bài viết', 'tungleads-theme' ) . '">';
	foreach ( $tthn_items as $tthn_item ) {
		printf(
			'<a class="tthn-article-nav__item tthn-article-nav__item--%1$s" href="%2$s">'
			. '<span class="tthn-article-nav__dir"><span aria-hidden="true">%3$s</span> %4$s</span>'
			. '<span class="tthn-article-nav__title">%5$s</span></a>',
			esc_attr( $tthn_item[1] ),
			esc_url( (string) get_permalink( $tthn_item[0] ) ),
			esc_html( $tthn_item[3] ),
			esc_html( $tthn_item[2] ),
			esc_html( get_the_title( $tthn_item[0] ) )
		);
	}
	echo '</nav>';
}

/**
 * TTHN5.2 — Dải "Bài viết liên quan" (cùng chuyên mục, 4 bài) — nền xám, full chiều rộng.
 *
 * @param int $post_id Bài đang xem (loại khỏi kết quả).
 */
function tthn_news_related( int $post_id = 0 ): void {
	$post_id  = $post_id > 0 ? $post_id : (int) get_the_ID();
	$tthn_query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 4,
			'post__not_in'        => array( $post_id ),
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'category__in'        => wp_get_post_categories( $post_id ),
		)
	);
	if ( ! $tthn_query->have_posts() ) {
		return;
	}
	?>
	<section class="tthn-news-related">
		<div class="tthn-container">
			<h2 class="tthn-news-related__title"><?php esc_html_e( 'Bài viết liên quan', 'tungleads-theme' ); ?></h2>
			<div class="tthn-news-related__grid">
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
										'sizes'   => '(max-width: 600px) 100vw, (max-width: 1024px) 45vw, 300px',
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
				?>
			</div>
		</div>
	</section>
	<?php
	wp_reset_postdata();
}
