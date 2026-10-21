<?php
/**
 * Trang chủ Thaco Tải Hà Nội.
 *
 * TTHN2.1 front-page
 *
 * Khối tĩnh (hero / feature / CTA) đang để chuỗi trong PHP cho nhanh + đúng bản mockup.
 * ponytail: chuyển sang block pattern khi client cần tự sửa nội dung.
 * Khối động (danh mục / sản phẩm / blog) lấy từ dữ liệu WordPress/WooCommerce.
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

get_header();

$tthn_tel  = tthn_hotline_tel();
$tthn_disp = tthn_hotline_display(); // dùng ở nút CTA "Gọi ngay %s" (dòng ~127) — KHÔNG xoá.
$tthn_shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

// Chữ + ảnh sửa được trong Appearance → Customize → "Trang chủ Thaco Tải Hà Nội".
// 2026-10-11 (Tùng yêu cầu): KHÔNG còn chữ mặc định — ô nào để trống thì phần đó không in ra.
$tthn_hero_badge = trim( (string) get_theme_mod( 'tthn_hero_badge' ) );
$tthn_hero_title = trim( (string) get_theme_mod( 'tthn_hero_title' ) );
$tthn_hero_desc  = trim( (string) get_theme_mod( 'tthn_hero_desc' ) );
// Ảnh nền hero: chỉ dùng ảnh Admin chọn ở Customizer; chưa chọn → nền gradient navy (không dùng ảnh mẫu).
$tthn_hero_img   = (string) get_theme_mod( 'tthn_hero_image' );
$tthn_cta_title  = trim( (string) get_theme_mod( 'tthn_cta_title' ) );
$tthn_cta_desc   = trim( (string) get_theme_mod( 'tthn_cta_desc' ) );
/* 2 nút hero: sửa trong Customize → "Trang chủ Thaco Tải Hà Nội". Chữ nút trống → không in nút; link trống → nút không có href. */
$tthn_hero_btn1  = trim( (string) get_theme_mod( 'tthn_hero_btn1' ) );
$tthn_hero_btn2  = trim( (string) get_theme_mod( 'tthn_hero_btn2' ) );
$tthn_hero_btn1_url = trim( (string) get_theme_mod( 'tthn_hero_btn1_url' ) );
$tthn_hero_btn2_url = trim( (string) get_theme_mod( 'tthn_hero_btn2_url' ) );
/* Ô "Bạn cần chở gì?" của hero: danh mục xe có sản phẩm (lọc ở trang cửa hàng bằng `?product_cat=`). */
$tthn_finder_cats = taxonomy_exists( 'product_cat' ) ? get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	)
) : array();
$tthn_finder_cats = is_array( $tthn_finder_cats ) ? $tthn_finder_cats : array();
$tthn_finder_quick = array();
foreach ( array( 'xe-tai-nhe', 'xe-tai-trung' ) as $tthn_slug ) {
	$tthn_t = get_term_by( 'slug', $tthn_slug, 'product_cat' );
	if ( $tthn_t instanceof WP_Term ) {
		$tthn_finder_quick[] = $tthn_t;
	}
}
/* Slug đổi/mất ⇒ lấy 2 dòng xe đầu tiên thay vì ẩn mất nút. */
if ( ! $tthn_finder_quick ) {
	$tthn_finder_quick = array_slice( $tthn_finder_cats, 0, 2 );
}
/* TTHN2.6 — 2 dòng chữ khối "Danh mục nổi bật": Appearance → Customize → "Trang chủ — Danh mục
   nổi bật" (setting `tthn_cats_label` / `tthn_cats_title`); để trống → không in dòng đó.
   Khối này đã BỎ dòng mô tả phụ + link "Xem tất cả →" theo yêu cầu Tùng 2026-09-15. */
$tthn_cats_label = trim( (string) get_theme_mod( 'tthn_cats_label' ) );
$tthn_cats_title = trim( (string) get_theme_mod( 'tthn_cats_title' ) );
?>
<main id="main">

	<!-- HERO -->
	<section class="tthn-hero<?php echo $tthn_hero_img ? ' has-img' : ''; ?>">
		<?php if ( $tthn_hero_img ) : ?>
			<img class="tthn-hero-bg" src="<?php echo esc_url( $tthn_hero_img ); ?>" alt="" fetchpriority="high" decoding="async">
		<?php endif; ?>
		<div class="tthn-container tthn-hero-grid">
			<div class="tthn-hero-copy">
				<?php if ( '' !== $tthn_hero_badge ) : ?>
					<span class="tthn-hero-badge"><?php echo esc_html( $tthn_hero_badge ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $tthn_hero_title ) : ?>
					<h1><?php echo wp_kses( $tthn_hero_title, array( 'br' => array(), 'em' => array() ) ); ?></h1>
				<?php endif; ?>
				<?php if ( '' !== $tthn_hero_desc ) : ?>
					<p><?php echo esc_html( $tthn_hero_desc ); ?></p>
				<?php endif; ?>
				<?php // Nút chỉ in khi có CẢ chữ lẫn link (link trống ⇒ <a href=""> chỉ tải lại trang). ?>
				<?php if ( ( '' !== $tthn_hero_btn1 && '' !== $tthn_hero_btn1_url ) || ( '' !== $tthn_hero_btn2 && '' !== $tthn_hero_btn2_url ) ) : ?>
					<div class="tthn-hero-actions">
						<?php if ( '' !== $tthn_hero_btn1 && '' !== $tthn_hero_btn1_url ) : ?>
							<a class="tthn-btn tthn-btn-primary" href="<?php echo esc_url( $tthn_hero_btn1_url ); ?>"><?php echo esc_html( $tthn_hero_btn1 ); ?> →</a>
						<?php endif; ?>
						<?php if ( '' !== $tthn_hero_btn2 && '' !== $tthn_hero_btn2_url ) : ?>
							<a class="tthn-btn tthn-btn-ghost" href="<?php echo esc_url( $tthn_hero_btn2_url ); ?>"><?php echo esc_html( $tthn_hero_btn2 ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( $tthn_finder_cats && function_exists( 'wc_get_page_permalink' ) ) : ?>
				<form class="tthn-finder" method="get" action="<?php echo esc_url( $tthn_shop ); ?>" role="search">
					<span class="tthn-hero-badge"><?php esc_html_e( 'Tìm chiếc xe phù hợp', 'tungleads-theme' ); ?></span>
					<h2><?php esc_html_e( 'Bạn cần chở gì?', 'tungleads-theme' ); ?></h2>
					<label class="screen-reader-text" for="tthn-finder-cat"><?php esc_html_e( 'Chọn nhu cầu sử dụng', 'tungleads-theme' ); ?></label>
					<select id="tthn-finder-cat" name="product_cat">
						<option value=""><?php esc_html_e( 'Chọn nhu cầu sử dụng', 'tungleads-theme' ); ?></option>
						<?php foreach ( $tthn_finder_cats as $tthn_t ) : ?>
							<option value="<?php echo esc_attr( $tthn_t->slug ); ?>"><?php echo esc_html( $tthn_t->name ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ( $tthn_finder_quick ) : ?>
						<div class="tthn-finder-quick">
							<?php foreach ( $tthn_finder_quick as $tthn_t ) : ?>
								<a href="<?php echo esc_url( (string) get_term_link( $tthn_t ) ); ?>"><?php echo esc_html( $tthn_t->name ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<button class="tthn-btn tthn-btn-primary" type="submit"><?php esc_html_e( 'Tìm kiếm', 'tungleads-theme' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
	</section>

	<!-- FEATURES -->
	<div class="tthn-container<?php echo esc_attr( tthn_device_class( 'tthn_features_device' ) ); ?>">
		<div class="tthn-features">
			<?php
			/* TTHN2.10 — 4 cụm nổi bật: TIÊU ĐỀ + MÔ TẢ + ICON đều quản trị ở Customizer →
			   “4 cụm nổi bật Thaco Tải Hà Nội”; mặc định nằm ở `tthn_features_defaults()` (`functions.php`).
			   Icon mặc định = SVG inline; upload ảnh ở Customizer thì ảnh THAY thế (xem `tthn_feature_icon()`). */
			for ( $tthn_f = 1; $tthn_f <= 4; $tthn_f++ ) :
				$tthn_f_icon  = tthn_feature_icon( $tthn_f );
				$tthn_f_title = tthn_feature_get( $tthn_f, 'title' );
				$tthn_f_text  = tthn_feature_get( $tthn_f, 'text' );
				// Cụm chưa nhập gì (không icon, không chữ) → không in.
				if ( '' === $tthn_f_icon && '' === $tthn_f_title && '' === $tthn_f_text ) {
					continue;
				}
				?>
				<div class="tthn-feature">
					<?php if ( '' !== $tthn_f_icon ) : ?>
						<span class="ic" aria-hidden="true"><?php echo $tthn_f_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG hằng hoặc ảnh do `wp_get_attachment_image()` sinh. ?></span>
					<?php endif; ?>
					<div><b><?php echo esc_html( $tthn_f_title ); ?></b><span><?php echo esc_html( $tthn_f_text ); ?></span></div>
				</div>
			<?php endfor; ?>
		</div>
	</div>

	<!-- DANH MỤC -->
	<section id="dong-xe" class="tthn-section<?php echo esc_attr( tthn_device_class( 'tthn_cats_device' ) ); ?>">
		<div class="tthn-container">
			<div class="tthn-section-head">
				<div>
					<?php if ( '' !== $tthn_cats_label ) : ?>
						<span class="tthn-eyebrow"><?php echo esc_html( $tthn_cats_label ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $tthn_cats_title ) : ?>
						<h2><?php echo esc_html( $tthn_cats_title ); ?></h2>
					<?php endif; ?>
				</div>
			</div>
			<?php get_template_part( 'template-parts/home-categories' ); ?>
		</div>
	</section>

	<!-- TTHN2.9 — KHỐI TAB SẢN PHẨM (Customize → "Trang chủ — Khối tab sản phẩm") -->
	<?php get_template_part( 'template-parts/home-tabs' ); ?>

	<!-- TTHN2.4 — KHỐI SẢN PHẨM THEO DANH MỤC (Customize → "Trang chủ — Khối sản phẩm theo danh mục") -->
	<?php get_template_part( 'template-parts/home-cat-products' ); ?>

	<!-- 2026-09-15 (yêu cầu Tùng): đã XOÁ 2 khối "BÁN CHẠY" + "KHUYẾN MÃI" ở đây —
	     nội dung 2 nhóm này nay nằm trong khối tab sản phẩm TTHN2.9 phía trên.
	     `template-parts/home-products.php` (chỉ 2 khối này dùng) cũng đã xoá theo. -->

	<!-- TTHN2.11 — FORM NHẬN BÁO GIÁ (gửi qua admin-post, xem inc/quote-form.php) -->
	<?php $tthn_quote = isset( $_GET['quote'] ) && empty( $_GET['tlpi_pop'] ) ? sanitize_key( wp_unslash( $_GET['quote'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ đọc cờ hiển thị thông báo. ?>
	<section id="lien-he" class="tthn-lead">
		<div class="tthn-container tthn-lead-grid">
			<div>
				<span class="tthn-eyebrow"><?php esc_html_e( 'Tư vấn miễn phí', 'tungleads-theme' ); ?></span>
				<?php if ( '' !== $tthn_cta_title ) : ?>
					<h2><?php echo wp_kses( $tthn_cta_title, array( 'br' => array(), 'em' => array() ) ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $tthn_cta_desc ) : ?>
					<p><?php echo esc_html( $tthn_cta_desc ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $tthn_disp ) : // Chưa nhập hotline ⇒ ẩn nút gọi. ?>
					<a class="tthn-btn tthn-btn-accent tthn-lead-call" href="tel:<?php echo esc_attr( $tthn_tel ); ?>"><?php echo esc_html( sprintf( /* translators: %s: số hotline */ __( 'Hoặc gọi ngay %s', 'tungleads-theme' ), $tthn_disp ) ); ?></a>
				<?php endif; ?>
			</div>
			<?php tthn_quote_form( array( 'status' => $tthn_quote ) ); ?>
		</div>
	</section>

	<!-- TTHN2.5 — KHỐI TIN TỨC THEO CHUYÊN MỤC (Customize → "Trang chủ — Khối tin tức theo chuyên mục") -->
	<?php get_template_part( 'template-parts/home-cat-news' ); ?>

	<!-- 2026-09-15 (yêu cầu Tùng): đã XOÁ khối "BLOG" ("Kiến thức & báo giá" / "Bài viết mới nhất")
	     — tin tức trên trang chủ nay do khối TTHN2.5 ("Khối tin tức theo chuyên mục") đảm nhiệm.
	     `template-parts/home-blog.php` (chỉ khối này dùng) cũng đã xoá theo. -->

</main>
<?php
get_footer();
