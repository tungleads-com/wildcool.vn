<?php
/**
 * TTHN7 — TRANG HỆ THỐNG: 404 (TTHN7.1) · kết quả tìm kiếm (TTHN7.2) · vệ sinh shortcode cũ (TTHN7.3).
 *
 * Vì sao có file này: theme con chỉ override 8 template (`header/footer/front-page/page/single/
 * category/tag`), nên các view KHÁC rơi vào template của theme CHA — đo 2026-09-16: trang 404 và
 * tìm kiếm chung ra `main.tl-main.tl-container` với **0** phần tử `.tthn-*` ⇒ mất hẳn skin Thaco Tải Hà Nội
 * (khách bấm từ ô search / gõ sai URL là thấy trang "lạ").
 *
 * Khối hiển thị đặt ở đây (không nhét vào `inc/news.php`/`inc/page.php`) vì 404 và tìm kiếm không
 * thuộc nghiệp vụ tin tức lẫn trang tĩnh. CSS tái dùng NGUYÊN của TTHN1.6 (`.tthn-search`), TTHN3.1/TTHN3.2
 * (`.tthn-pagehero`, `.tthn-side-box`, `.tthn-side-cats`), TTHN5.1 (`.tthn-news-layout`, `.tthn-news-card`,
 * `.tthn-news-empty`, `.tthn-news-aside`) — chỉ thêm khối `TTHN7` nhỏ ở cuối `thacotaihanoi.css`.
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

/* ======================================================================
   TTHN7.1 + TTHN7.2 — phần dùng chung cho 404 và kết quả tìm kiếm
   ====================================================================== */

/**
 * TTHN7.1/TTHN7.2 — Breadcrumb 2 cấp "Trang chủ / &lt;mục&gt;" cho trang hệ thống.
 *
 * KHÔNG dùng `tthn_page_breadcrumb()` (cần `get_the_ID()` của một trang) hay `tthn_news_breadcrumb()`
 * (cần `get_queried_object()` là WP_Term) — 404 không có đối tượng truy vấn, tìm kiếm không có cây
 * cha/con. Ở đây chỉ 1 cấp cố định nên truyền chữ vào là đủ.
 *
 * @param string $here Nhãn mục đang xem (đã là chuỗi dịch).
 */
function tthn_system_breadcrumb( string $here ): void {
	echo '<nav class="tthn-breadcrumb" aria-label="' . esc_attr__( 'Đường dẫn', 'tungleads-theme' ) . '">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Trang chủ', 'tungleads-theme' ) . '</a>';
	echo '<span class="tthn-breadcrumb__sep" aria-hidden="true">/</span>';
	echo '<span class="tthn-breadcrumb__here">' . esc_html( $here ) . '</span>';
	echo '</nav>';
}

/**
 * TTHN7.1/TTHN7.2 — Ô tìm kiếm đặt TRONG nội dung (404 + trang kết quả rỗng).
 *
 * Tái dùng NGUYÊN skin `.tthn-search` của TTHN1.6 (pill, nút kính lúp, chặn nền autofill xanh của
 * Chrome) — chỉ thêm class `.tthn-inline-search` để giãn rộng ra giữa cột nội dung. Mặc định giới hạn
 * vào sản phẩm (`post_type=product`) giống ô trên header: site bán xe tải nên khách gõ vào đây thường
 * là tìm sản phẩm; truyền `''` nếu muốn tìm mọi loại nội dung.
 *
 * @param string $post_type `product` (mặc định) hoặc `''` để không lọc.
 */
function tthn_inline_search_form( string $post_type = 'product' ): void {
	$tthn_uid = wp_unique_id( 'tthn-search-inline-' );
	?>
	<form class="tthn-search tthn-inline-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
		<label class="screen-reader-text" for="<?php echo esc_attr( $tthn_uid ); ?>"><?php esc_html_e( 'Tìm sản phẩm', 'tungleads-theme' ); ?></label>
		<input id="<?php echo esc_attr( $tthn_uid ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Nhập tên xe, mã sản phẩm…', 'tungleads-theme' ); ?>" autocomplete="off" autocapitalize="off" spellcheck="false">
		<?php if ( '' !== $post_type ) : ?>
			<input type="hidden" name="post_type" value="<?php echo esc_attr( $post_type ); ?>">
		<?php endif; ?>
		<button type="submit" aria-label="<?php echo esc_attr__( 'Tìm kiếm', 'tungleads-theme' ); ?>">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
		</button>
	</form>
	<?php
}

/**
 * TTHN7.1 — Hộp cột phải "Danh mục sản phẩm" (10 danh mục nhiều sản phẩm nhất).
 *
 * Markup + class y hệt `tthn_news_cats_box()` (TTHN5.1) để dùng lại CSS `.tthn-side-box` / `.tthn-side-cats`
 * của TTHN3.2 — KHÔNG khai CSS trùng. Guard `taxonomy_exists()` để site chưa có WooCommerce vẫn chạy.
 */
function tthn_product_cats_box(): void {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return;
	}

	$tthn_items = wp_list_categories(
		array(
			'taxonomy'   => 'product_cat',
			'title_li'   => '',
			'show_count' => true,
			'hide_empty' => true,
			'number'     => 10,
			'orderby'    => 'count',
			'order'      => 'DESC',
			'echo'       => false,
		)
	);
	if ( ! is_string( $tthn_items ) || false === strpos( $tthn_items, '<li' ) ) {
		return;
	}

	echo '<div class="tthn-side-box"><h4>' . esc_html__( 'Danh mục sản phẩm', 'tungleads-theme' ) . '</h4>';
	echo '<ul class="tthn-side-cats">' . $tthn_items . '</ul></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup do `wp_list_categories()` sinh.
}

/* ======================================================================
   TTHN7.2 — một kết quả tìm kiếm
   ====================================================================== */

/**
 * TTHN7.2 — In 1 kết quả tìm kiếm: SẢN PHẨM có thẻ riêng (kèm giá), các loại khác dùng thẻ tin TTHN5.1.
 */
function tthn_search_card(): void {
	if ( 'product' === get_post_type() && function_exists( 'wc_get_product' ) ) {
		$tthn_product = wc_get_product( get_the_ID() );
		if ( $tthn_product instanceof WC_Product ) {
			tthn_search_product_card( $tthn_product );
			return;
		}
	}

	// Bài viết / trang / CPT khác → thẻ `.tthn-news-card` của TTHN5.1 (ảnh + nhãn + trích đoạn).
	tthn_news_card();
}

/**
 * TTHN7.2 — Thẻ kết quả là SẢN PHẨM.
 *
 * Tái dùng khung `.tthn-news-card` của TTHN5.1 (ảnh 300px + chữ) nhưng thay NGÀY ĐĂNG bằng **GIÁ**: ngày
 * đăng sản phẩm là thông tin vô nghĩa với khách, còn giá là thứ khách tìm. Kèm link danh mục SP ở vị
 * trí nhãn chuyên mục (phải là thẻ `<a>` vì CSS dùng `.tthn a.tthn-news-card__cat`).
 *
 * @param WC_Product $product Sản phẩm của vòng lặp (đã kiểm `instanceof` ở `tthn_search_card()`).
 */
function tthn_search_product_card( WC_Product $product ): void {
	$tthn_terms = get_the_terms( get_the_ID(), 'product_cat' );
	$tthn_cat   = is_array( $tthn_terms ) && ! empty( $tthn_terms ) ? $tthn_terms[0] : null;
	$tthn_link  = $tthn_cat instanceof WP_Term ? get_term_link( $tthn_cat ) : '';
	$tthn_link  = is_string( $tthn_link ) ? $tthn_link : '';

	$tthn_excerpt = trim( wp_strip_all_tags( (string) $product->get_short_description() ) );
	if ( '' === $tthn_excerpt ) {
		$tthn_excerpt = trim( wp_strip_all_tags( (string) get_the_excerpt() ) );
	}
	$tthn_excerpt = wp_trim_words( $tthn_excerpt, 32, '…' );
	?>
	<article id="post-<?php the_ID(); ?>" <?php post_class( 'tthn-news-card tthn-search-card--product' ); ?>>
		<?php if ( has_post_thumbnail() ) : ?>
			<a class="tthn-news-card__media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
				<?php
				the_post_thumbnail(
					'medium',
					array(
						'alt'      => '',
						'loading'  => 'lazy',
						'decoding' => 'async',
						'sizes'    => '(max-width: 900px) 100vw, (max-width: 1200px) 260px, 300px',
					)
				);
				?>
			</a>
		<?php endif; ?>

		<div class="tthn-news-card__body">
			<div class="tthn-news-card__meta">
				<?php if ( $tthn_cat instanceof WP_Term && '' !== $tthn_link ) : ?>
					<a class="tthn-news-card__cat" href="<?php echo esc_url( $tthn_link ); ?>"><?php echo esc_html( $tthn_cat->name ); ?></a>
				<?php endif; ?>
				<span class="tthn-search-card__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
			</div>

			<h2 class="tthn-news-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>

			<?php if ( '' !== $tthn_excerpt ) : ?>
				<p class="tthn-news-card__excerpt"><?php echo esc_html( $tthn_excerpt ); ?></p>
			<?php endif; ?>
		</div>
	</article>
	<?php
}

/* ======================================================================
   TTHN7.3 — vệ sinh shortcode Flatsome còn sót trong nội dung cũ
   ====================================================================== */

/**
 * TTHN7.3 — Danh sách tag shortcode của Flatsome / UX Builder (DANH SÁCH ỨNG VIÊN, không phải "bóc hết").
 *
 * Luật bóc là **chỉ tag KHÔNG còn ai đăng ký** (`! shortcode_exists()`) nên tag trùng tên với plugin
 * khác đang bật (`products` của WooCommerce, `contact-form-7`, `search` của plugin tìm kiếm…) tự
 * động được giữ nguyên. Thêm/bớt bằng filter `tthn_flatsome_shortcodes`.
 *
 * @return string[]
 */
function tthn_flatsome_shortcodes(): array {
	return (array) apply_filters(
		'tthn_flatsome_shortcodes',
		array(
			'ux_banner', 'ux_text', 'ux_image', 'ux_image_box', 'ux_slider', 'ux_slide', 'ux_products',
			'ux_product_categories', 'ux_bestseller_products', 'ux_featured_products', 'ux_sale_products',
			'ux_pages', 'ux_team_member', 'ux_price_table', 'ux_countdown', 'ux_video', 'ux_gallery',
			'ux_hotspot', 'ux_stack', 'ux_menu', 'ux_title', 'ux_link', 'ux_go_to', 'ux_instagram_feed',
			'ux_sidebar', 'ux_portfolio', 'ux_facebook', 'ux_pinterest',
			'section', 'row', 'row_inner', 'col', 'col_inner', 'gap', 'button', 'title', 'featured_box',
			'text_box', 'lightbox', 'accordion', 'tabgroup', 'block', 'divider', 'message_box',
			'testimonial', 'testimonial_group', 'price_table', 'blog_posts', 'blog_posts_grid',
			'blog_posts_masonry', 'blog_posts_slider', 'contact', 'scroll_to', 'search', 'map', 'video',
			'follow', 'share', 'zoom', 'page_header', 'page_header_nav', 'page_header_title',
		)
	);
}

/**
 * TTHN7.3 — Callback bóc 1 tag: giữ phần CHỮ bên trong thẻ bao, bỏ hẳn thẻ tự đóng.
 *
 * @param array<int,string> $m Kết quả khớp của `get_shortcode_regex()`.
 * @return string
 */
function tthn_strip_shortcode_keep_inner( array $m ): string {
	// `[[tag]]` = cách WordPress escape shortcode ⇒ trả về dạng chữ, chỉ bỏ 1 cặp ngoặc.
	if ( '[' === ( $m[1] ?? '' ) && ']' === ( $m[6] ?? '' ) ) {
		return substr( (string) $m[0], 1, -1 );
	}

	return isset( $m[5] ) && is_string( $m[5] ) ? $m[5] : '';
}

/**
 * TTHN7.3 — Filter `the_content`: bóc shortcode Flatsome/UX Builder KHÔNG còn ai đăng ký.
 *
 * Vì sao cần: nội dung cũ của site dựng bằng UX Builder; sau khi bỏ Flatsome thì `[section]`,
 * `[row]`, `[col]`, `[featured_box]`, `[contact]`… in ra **chữ thô** giữa trang (đo 2026-09-16 ở
 * `/lien-he/` và `/zalo-thaco-tai-ha-noi/`). Bóc thẻ nhưng GIỮ phần chữ ⇒ trang vẫn đọc được thay vì một
 * đống ngoặc vuông.
 *
 * Ba lớp bảo vệ:
 *  1. `is_admin()` — trình soạn thảo LUÔN thấy nội dung GỐC. Thiếu lớp này thì mở trang ra sửa rồi
 *     bấm Cập nhật là phần nội dung đã lọc bị ghi đè ⇒ mất, không lấy lại được.
 *  2. Flatsome đang chạy (`shortcode_exists('ux_banner')` / `'ux_text'`) ⇒ không đụng gì.
 *  3. Từng tag phải "mồ côi" (`! shortcode_exists($tag)`) mới bóc ⇒ không phá shortcode của plugin
 *     đang bật.
 * Chạy priority **9** (trước `wpautop` 10 và `do_shortcode` 11) để đoạn văn còn được xuống dòng đúng.
 *
 * @param string $content Nội dung bài viết/trang.
 * @return string
 */
function tthn_strip_orphan_flatsome_shortcodes( string $content ): string {
	if ( is_admin() || '' === $content || false === strpos( $content, '[' ) ) {
		return $content;
	}
	if ( ! apply_filters( 'tthn_strip_flatsome_shortcodes', true ) ) {
		return $content;
	}
	if ( shortcode_exists( 'ux_banner' ) || shortcode_exists( 'ux_text' ) ) {
		return $content;
	}

	$tags = array_values(
		array_filter(
			tthn_flatsome_shortcodes(),
			static fn( string $tag ): bool => ! shortcode_exists( $tag )
		)
	);
	if ( ! $tags ) {
		return $content;
	}

	$pattern = get_shortcode_regex( $tags );

	// Thẻ LỒNG nhau (`[section]…[row]…[/row]…[/section]`) mỗi lượt chỉ bóc được lớp ngoài ⇒ lặp tới
	// khi nội dung không đổi. Nội dung thật sâu 3–4 cấp nên 5 lượt là thừa an toàn.
	for ( $i = 0; $i < 5; $i++ ) {
		$new = preg_replace_callback( "/$pattern/s", 'tthn_strip_shortcode_keep_inner', $content );
		if ( ! is_string( $new ) || $new === $content ) {
			break;
		}
		$content = $new;
	}

	return $content;
}
add_filter( 'the_content', 'tthn_strip_orphan_flatsome_shortcodes', 9 );


