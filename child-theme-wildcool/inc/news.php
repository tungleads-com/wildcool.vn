<?php
/**
 * WCL5.1 — Trang danh mục tin tức (lưu trữ chuyên mục bài viết).
 *
 * `category.php` của child chỉ gọi lại các hàm ở đây — KHÔNG copy template của theme cha.
 * Tái dùng class CSS có sẵn: `.wcl-pagehero`, `.wcl-breadcrumb` (WCL3.1), `.wcl-side-box`,
 * `.wcl-side-cats`, `.wcl-side-news` (WCL3.2) và khối thu gọn `.wcl-shop-desc` (WCL3.1).
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

/**
 * URL trang danh sách tin tức — dùng cho link "Xem tất cả →" ở khối tin trang chủ.
 *
 * Site chưa đặt "Trang bài viết" (Settings → Reading) nên `page_for_posts` = 0 và link cũ trỏ
 * về trang chủ. Fallback: chuyên mục `tin-tuc`; không có nữa thì về trang chủ.
 * Ghi đè bằng filter `wcl_news_archive_url`.
 */
function wcl_news_archive_url(): string {
	$page_id = (int) get_option( 'page_for_posts' );
	$url     = $page_id > 0 ? (string) get_permalink( $page_id ) : '';

	if ( '' === $url ) {
		$wcl_cat = get_category_by_slug( 'tin-tuc' );
		if ( $wcl_cat instanceof WP_Term ) {
			$url = (string) get_category_link( $wcl_cat );
		}
	}

	return (string) apply_filters( 'wcl_news_archive_url', '' !== $url ? $url : home_url( '/' ) );
}

/**
 * WCL5.1 — Breadcrumb "Trang chủ / … / <chuyên mục đang xem>".
 * WCL5.3 — Nhánh THẺ: "Trang chủ / Tin tức / Từ khoá: <thẻ>". Thẻ KHÔNG có tổ tiên nên phải rẽ nhánh
 *         sớm: gọi `get_ancestors( $term_id, 'category' )` / `get_cat_name()` bằng ID thẻ sẽ ra chuỗi RỖNG
 *         (crumb trắng). Mục "Tin tức" chỉ chèn khi trang danh sách tin KHÁC trang chủ (nếu không sẽ có
 *         2 crumb cùng trỏ về `/`).
 *
 * Tự viết thay vì `woocommerce_breadcrumb()`: trang tin tức không thuộc WooCommerce (hàm đó còn
 * phụ thuộc plugin đang bật).
 */
function wcl_news_breadcrumb(): void {
	$wcl_term = get_queried_object();
	if ( ! $wcl_term instanceof WP_Term ) {
		return;
	}

	$wcl_sep = '<span class="wcl-breadcrumb__sep" aria-hidden="true">/</span>';

	if ( 'post_tag' === $wcl_term->taxonomy ) {
		echo '<nav class="wcl-breadcrumb" aria-label="' . esc_attr__( 'Đường dẫn', 'tungleads-theme' ) . '">';
		echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Trang chủ', 'tungleads-theme' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hằng chuỗi.
		echo $wcl_sep; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup cố định.

		$wcl_hub = wcl_news_archive_url();
		if ( untrailingslashit( $wcl_hub ) !== untrailingslashit( home_url( '/' ) ) ) {
			echo '<a href="' . esc_url( $wcl_hub ) . '">' . esc_html__( 'Tin tức', 'tungleads-theme' ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hằng chuỗi.
			echo $wcl_sep; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup cố định.
		}

		echo '<span class="wcl-breadcrumb__here">'
			. esc_html(
				sprintf(
					/* translators: %s: tên thẻ (tag). */
					__( 'Từ khoá: %s', 'tungleads-theme' ),
					$wcl_term->name
				)
			) . '</span>';
		echo '</nav>';
		return;
	}

	// Chuỗi tổ tiên đang ở dạng gần → xa, đảo lại cho đúng thứ tự hiển thị rồi nối chính nó.
	$wcl_chain   = array_reverse( get_ancestors( $wcl_term->term_id, 'category' ) );
	$wcl_chain[] = (int) $wcl_term->term_id;

	echo '<nav class="wcl-breadcrumb" aria-label="' . esc_attr__( 'Đường dẫn', 'tungleads-theme' ) . '">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Trang chủ', 'tungleads-theme' ) . '</a>';
	foreach ( $wcl_chain as $wcl_ancestor_id ) {
		echo '<span class="wcl-breadcrumb__sep" aria-hidden="true">/</span>';
		if ( (int) $wcl_term->term_id === (int) $wcl_ancestor_id ) {
			echo '<span class="wcl-breadcrumb__here">' . esc_html( get_cat_name( (int) $wcl_ancestor_id ) ) . '</span>';
			continue;
		}
		echo '<a href="' . esc_url( (string) get_category_link( (int) $wcl_ancestor_id ) ) . '">'
			. esc_html( get_cat_name( (int) $wcl_ancestor_id ) ) . '</a>';
	}
	echo '</nav>';
}

/**
 * WCL5.1 — Một thẻ bài viết trong danh sách (`.wcl-news-card`).
 *
 * @param bool $featured Bài ĐẦU của trang 1: ảnh trên / chữ dưới, ảnh size `large`.
 */
function wcl_news_card( bool $featured = false ): void {
	$wcl_cats    = get_the_category();
	$wcl_cat     = ! empty( $wcl_cats ) ? $wcl_cats[0] : null;
	$wcl_classes = 'wcl-news-card' . ( $featured ? ' wcl-news-card--featured' : '' );

	// Bài không có mô tả → lấy 32 từ đầu của nội dung, tránh thẻ trắng chữ.
	$wcl_excerpt = trim( wp_strip_all_tags( (string) get_the_excerpt() ) );
	if ( '' === $wcl_excerpt ) {
		$wcl_excerpt = wp_strip_all_tags( (string) get_the_content() );
	}
	$wcl_excerpt = wp_trim_words( $wcl_excerpt, 32, '…' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( $wcl_classes ); ?>>
		<?php if ( has_post_thumbnail() ) : ?>
			<?php /* Ảnh là link phụ của cùng bài (link chính là tiêu đề) → ẩn khỏi screen reader,
			         `alt=""` để không đọc tên file ảnh.
			         `sizes` khai ĐÚNG bề ngang thẻ (300px, thẻ nổi bật ~1040px) thay vì để WordPress
			         dùng fallback `500px`: fallback làm Chrome chọn ứng viên ~533w — vừa nặng gấp đôi
			         vừa có thể trỏ vào file không tồn tại (ảnh vỡ, đo được `naturalWidth = 0`). */ ?>
			<a class="wcl-news-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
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

		<div class="wcl-news-card__body">
			<div class="wcl-news-card__meta">
				<?php if ( $wcl_cat instanceof WP_Term ) : ?>
					<a class="wcl-news-card__cat" href="<?php echo esc_url( (string) get_category_link( $wcl_cat ) ); ?>"><?php echo esc_html( $wcl_cat->name ); ?></a>
				<?php endif; ?>
				<time class="wcl-news-card__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
					<svg class="wcl-news-card__clock" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
					<?php echo esc_html( get_the_date() ); ?>
				</time>
			</div>

			<h2 class="wcl-news-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

			<?php if ( '' !== $wcl_excerpt ) : ?>
				<p class="wcl-news-card__excerpt"><?php echo esc_html( $wcl_excerpt ); ?></p>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/** WCL5.1 — Cột phải: chuyên mục + tin mới nhất + hộp hỗ trợ (hộp của WCL3.2). */
function wcl_news_sidebar(): void {
	wcl_news_cats_box();
	wcl_news_latest_box();
	if ( function_exists( 'wcl_single_support_box' ) ) {
		wcl_single_support_box();
	}
}

/** WCL5.1 — Hộp "Chuyên mục": mục đang xem được WordPress tự gắn class `current-cat`. */
function wcl_news_cats_box(): void {
	$wcl_items = wp_list_categories(
		array(
			'taxonomy'   => 'category',
			'title_li'   => '',
			'show_count' => true,
			'hide_empty' => true,
			'echo'       => false,
		)
	);
	if ( ! is_string( $wcl_items ) || false === strpos( $wcl_items, '<li' ) ) {
		return;
	}

	echo '<div class="wcl-side-box wcl-news-cats-box"><h4>' . esc_html__( 'Chuyên mục', 'tungleads-theme' ) . '</h4>';
	echo '<ul class="wcl-side-cats wcl-news-cats">' . $wcl_items . '</ul></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup do `wp_list_categories()` sinh.
}

/**
 * WCL5.3 — Hộp "Từ khoá phổ biến" cho cột phải TRANG THẺ: các thẻ nhiều bài nhất, bỏ chính thẻ đang xem.
 *
 * Vì sao KHÔNG dùng `wp_tag_cloud()`: site có **483 thẻ**, trong đó **354 thẻ chỉ gắn 1 bài** (đo
 * 2026-09-16) → đổ hết ra là rác và loãng link nội bộ. Ở đây lấy theo SỐ BÀI giảm dần và chỉ nhận
 * thẻ có `count >= 2` ⇒ 12 thẻ "nặng" nhất (mỗi thẻ 5–25 bài).
 * Chip tái dùng `.wcl-article__tag` của WCL5.2 (không khai CSS trùng); số bài in kèm để biết thẻ nào
 * nhiều nội dung. Đổi số lượng bằng filter `wcl_news_tags_box_number`.
 */
function wcl_news_tags_box(): void {
	$wcl_current = get_queried_object();
	$wcl_exclude = $wcl_current instanceof WP_Term && 'post_tag' === $wcl_current->taxonomy ? array( (int) $wcl_current->term_id ) : array();

	$wcl_tags = get_terms(
		array(
			'taxonomy'   => 'post_tag',
			'hide_empty' => true,
			'orderby'    => 'count',
			'order'      => 'DESC',
			// Lấy dư 30 rồi mới lọc `count >= 2`: `number` của `get_terms()` đếm cả thẻ 1 bài nằm xen
			// giữa bảng xếp hạng nên không thể đặt đúng 12 ngay từ truy vấn.
			'number'     => 30,
			'exclude'    => $wcl_exclude,
		)
	);
	if ( is_wp_error( $wcl_tags ) || ! $wcl_tags ) {
		return;
	}

	$wcl_limit = max( 1, (int) apply_filters( 'wcl_news_tags_box_number', 12 ) );
	$wcl_tags  = array_slice(
		array_values( array_filter( $wcl_tags, static fn ( WP_Term $wcl_item ): bool => (int) $wcl_item->count >= 2 ) ),
		0,
		$wcl_limit
	);
	if ( ! $wcl_tags ) {
		return;
	}

	echo '<div class="wcl-side-box wcl-news-tags-box"><h4>' . esc_html__( 'Từ khoá phổ biến', 'tungleads-theme' ) . '</h4>';
	echo '<div class="wcl-side-tags">';
	foreach ( $wcl_tags as $wcl_tag ) {
		echo '<a class="wcl-article__tag" href="' . esc_url( (string) get_tag_link( (int) $wcl_tag->term_id ) ) . '">'
			. esc_html( $wcl_tag->name )
			// Dấu cách đầu chuỗi: `.textContent` không có khoảng trắng nên tên đọc liền số bài
			// ("cửa gỗ công nghiệp25") — thêm space để tên đọc/trình đọc màn hình tách đúng.
			. '<span class="wcl-side-tags__count"> ' . esc_html( number_format_i18n( (int) $wcl_tag->count ) ) . '</span></a>';
	}
	echo '</div></div>';
}

/** WCL5.1 — Hộp "Tin mới nhất": 5 bài mới nhất toàn site, tái dùng list `.wcl-side-news` của WCL3.2. */
function wcl_news_latest_box(): void {
	$wcl_query = new WP_Query(
		array(
			'post_type'           => 'post',
			'post_status'         => 'publish',
			'posts_per_page'      => 5,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( ! $wcl_query->have_posts() ) {
		return;
	}
	?>
	<div class="wcl-side-box wcl-news-latest-box">
		<h4><?php esc_html_e( 'Tin mới nhất', 'tungleads-theme' ); ?></h4>
		<ul class="wcl-side-news wcl-news-latest">
			<?php
			while ( $wcl_query->have_posts() ) :
				$wcl_query->the_post();
				?>
				<li>
					<a href="<?php the_permalink(); ?>">
						<?php if ( has_post_thumbnail() ) : ?>
							<span class="wcl-side-news__thumb"><?php the_post_thumbnail( 'thumbnail', array( 'alt' => '', 'loading' => 'lazy', 'sizes' => '64px' ) ); ?></span>
						<?php endif; ?>
						<span class="wcl-side-news__text">
							<span class="wcl-side-news__name"><?php the_title(); ?></span>
							<span class="wcl-side-news__date"><?php echo esc_html( get_the_date( 'd/m/Y' ) ); ?></span>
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

/** WCL5.1 — Phân trang: bọc `the_posts_pagination()` (markup `.page-numbers` của WP) trong `.wcl-pagination`. */
function wcl_news_pagination(): void {
	if ( (int) $GLOBALS['wp_query']->max_num_pages < 2 ) {
		return;
	}

	echo '<div class="wcl-pagination">';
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
 * WCL5.1 — Mô tả chuyên mục: render DƯỚI danh sách bài viết, thu gọn sẵn.
 *
 * Giống WCL3.1 (`.wcl-shop-desc`): nội dung SEO có thể rất dài nên mặc định `max-height: 12em`
 * + gradient mờ dần, bấm "Xem thêm" mở tức thì (không animate `max-height` → không jank).
 * JS inline bám theo `document.currentScript.previousElementSibling` nên không cần file riêng.
 *
 * @param string $desc Mô tả chuyên mục (plain text, có thể xuống dòng).
 */
function wcl_news_desc( string $desc ): void {
	$desc = trim( $desc );
	if ( '' === $desc ) {
		return;
	}
	?>
	<div class="wcl-shop-desc wcl-news-desc">
		<div class="wcl-shop-desc__body"><?php echo wp_kses_post( wpautop( $desc ) ); ?></div>
		<button type="button" class="wcl-shop-desc__toggle" aria-expanded="false">
			<span class="wcl-shop-desc__more"><?php esc_html_e( 'Xem thêm', 'tungleads-theme' ); ?></span>
			<span class="wcl-shop-desc__less"><?php esc_html_e( 'Thu gọn', 'tungleads-theme' ); ?></span>
		</button>
	</div>
	<script>
	(function () {
		var box = document.currentScript.previousElementSibling;
		var btn = box && box.querySelector('.wcl-shop-desc__toggle');
		if ( ! btn ) { return; }
		btn.addEventListener('click', function () {
			var open = box.classList.toggle('is-open');
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
	})();
	</script>
	<?php
}

/* ============================ WCL5.2 — CHI TIẾT BÀI VIẾT ============================ */

/**
 * WCL5.2 — Breadcrumb trang chi tiết: "Trang chủ / <chuyên mục> / <tiêu đề rút gọn>".
 *
 * Dùng thanh mảnh `.wcl-breadcrumb--bar` (như trang chi tiết SP) thay vì `.wcl-pagehero`:
 * tiêu đề bài viết dài nên đưa vào hero sẽ chiếm quá nhiều chiều cao.
 */
function wcl_news_single_breadcrumb(): void {
	$wcl_cats = get_the_category();
	$wcl_cat  = ! empty( $wcl_cats ) ? $wcl_cats[0] : null;

	echo '<nav class="wcl-breadcrumb wcl-breadcrumb--bar" aria-label="' . esc_attr__( 'Đường dẫn', 'tungleads-theme' ) . '">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Trang chủ', 'tungleads-theme' ) . '</a>';
	if ( $wcl_cat instanceof WP_Term ) {
		echo '<span class="wcl-breadcrumb__sep" aria-hidden="true">/</span>';
		echo '<a href="' . esc_url( (string) get_category_link( $wcl_cat ) ) . '">' . esc_html( $wcl_cat->name ) . '</a>';
	}
	echo '<span class="wcl-breadcrumb__sep" aria-hidden="true">/</span>';
	echo '<span class="wcl-breadcrumb__here">' . esc_html( wp_trim_words( get_the_title(), 8, '…' ) ) . '</span>';
	echo '</nav>';
}

/**
 * WCL5.2 — Thời lượng đọc ước tính (200 từ/phút).
 *
 * KHÔNG dùng `str_word_count()`: hàm đó chỉ đếm ký tự A–Z (tiếng Việt có dấu bị bỏ qua) →
 * tách bằng `preg_split( '/\s+/u' )` cho đúng.
 */
function wcl_news_reading_time( int $post_id = 0 ): string {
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

/** WCL5.2 — Dòng meta bài viết: chuyên mục (link) · ngày · tác giả · phút đọc. */
function wcl_news_article_meta(): void {
	$wcl_cats = get_the_category();
	$wcl_cat  = ! empty( $wcl_cats ) ? $wcl_cats[0] : null;
	?>
	<div class="wcl-article__meta">
		<?php if ( $wcl_cat instanceof WP_Term ) : ?>
			<a class="wcl-article__cat" href="<?php echo esc_url( (string) get_category_link( $wcl_cat ) ); ?>"><?php echo esc_html( $wcl_cat->name ); ?></a>
		<?php endif; ?>
		<time class="wcl-article__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
			<svg class="wcl-article__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
			<?php echo esc_html( get_the_date() ); ?>
		</time>
		<span class="wcl-article__author">
			<svg class="wcl-article__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
			<?php echo esc_html( get_the_author() ); ?>
		</span>
		<span class="wcl-article__read"><?php echo esc_html( wcl_news_reading_time() ); ?></span>
	</div>
	<?php
}

/** WCL5.2 — Danh sách tag của bài dạng chip (bài SEO có thể có rất nhiều tag → tự xuống hàng). */
function wcl_news_article_tags(): void {
	$wcl_tags = get_the_tags();
	if ( empty( $wcl_tags ) || is_wp_error( $wcl_tags ) ) {
		return;
	}

	echo '<div class="wcl-article__tags"><span class="wcl-article__tags-label">'
		. esc_html__( 'Từ khoá:', 'tungleads-theme' ) . '</span>';
	foreach ( $wcl_tags as $wcl_tag ) {
		echo '<a class="wcl-article__tag" href="' . esc_url( (string) get_tag_link( $wcl_tag ) ) . '">'
			. esc_html( $wcl_tag->name ) . '</a>';
	}
	echo '</div>';
}

/** WCL5.2 — Điều hướng bài trước / bài sau (chỉ in mục có bài thật). */
function wcl_news_article_nav(): void {
	$wcl_items = array(
		array( get_previous_post(), 'prev', __( 'Bài trước', 'tungleads-theme' ), '‹' ),
		array( get_next_post(), 'next', __( 'Bài sau', 'tungleads-theme' ), '›' ),
	);
	$wcl_items = array_filter( $wcl_items, static fn ( array $item ): bool => $item[0] instanceof WP_Post );
	if ( ! $wcl_items ) {
		return;
	}

	echo '<nav class="wcl-article-nav" aria-label="' . esc_attr__( 'Điều hướng bài viết', 'tungleads-theme' ) . '">';
	foreach ( $wcl_items as $wcl_item ) {
		printf(
			'<a class="wcl-article-nav__item wcl-article-nav__item--%1$s" href="%2$s">'
			. '<span class="wcl-article-nav__dir"><span aria-hidden="true">%3$s</span> %4$s</span>'
			. '<span class="wcl-article-nav__title">%5$s</span></a>',
			esc_attr( $wcl_item[1] ),
			esc_url( (string) get_permalink( $wcl_item[0] ) ),
			esc_html( $wcl_item[3] ),
			esc_html( $wcl_item[2] ),
			esc_html( get_the_title( $wcl_item[0] ) )
		);
	}
	echo '</nav>';
}

/**
 * WCL5.2 — Dải "Bài viết liên quan" (cùng chuyên mục, 4 bài) — nền xám, full chiều rộng.
 *
 * @param int $post_id Bài đang xem (loại khỏi kết quả).
 */
function wcl_news_related( int $post_id = 0 ): void {
	$post_id  = $post_id > 0 ? $post_id : (int) get_the_ID();
	$wcl_query = new WP_Query(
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
	if ( ! $wcl_query->have_posts() ) {
		return;
	}
	?>
	<section class="wcl-news-related">
		<div class="wcl-container">
			<h2 class="wcl-news-related__title"><?php esc_html_e( 'Bài viết liên quan', 'tungleads-theme' ); ?></h2>
			<div class="wcl-news-related__grid">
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
										'sizes'   => '(max-width: 600px) 100vw, (max-width: 1024px) 45vw, 300px',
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
				?>
			</div>
		</div>
	</section>
	<?php
	wp_reset_postdata();
}
