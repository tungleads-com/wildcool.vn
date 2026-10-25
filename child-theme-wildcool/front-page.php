<?php
/**
 * Trang chủ Bếp Công Nghiệp Wildcool.
 *
 * WCL2.1 front-page
 *
 * Khối tĩnh (hero / feature / CTA) đang để chuỗi trong PHP cho nhanh + đúng bản mockup.
 * ponytail: chuyển sang block pattern khi client cần tự sửa nội dung.
 * Khối động (danh mục / sản phẩm / blog) lấy từ dữ liệu WordPress/WooCommerce.
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

get_header();

$wcl_tel  = wcl_hotline_tel();
$wcl_disp = wcl_hotline_display(); // dùng ở nút CTA "Gọi ngay %s" (dòng ~127) — KHÔNG xoá.
$wcl_shop = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );

// Chữ + ảnh sửa được trong Appearance → Customize → "Trang chủ Bếp Công Nghiệp Wildcool".
// 2026-10-11 (Tùng yêu cầu): KHÔNG còn chữ mặc định — ô nào để trống thì phần đó không in ra.
$wcl_hero_badge = trim( (string) get_theme_mod( 'wcl_hero_badge' ) );
$wcl_hero_title = trim( (string) get_theme_mod( 'wcl_hero_title' ) );
$wcl_hero_desc  = trim( (string) get_theme_mod( 'wcl_hero_desc' ) );
// Ảnh nền hero: chỉ dùng ảnh Admin chọn ở Customizer; chưa chọn → nền gradient navy (không dùng ảnh mẫu).
$wcl_hero_img   = (string) get_theme_mod( 'wcl_hero_image' );
$wcl_cta_title  = trim( (string) get_theme_mod( 'wcl_cta_title' ) );
$wcl_cta_desc   = trim( (string) get_theme_mod( 'wcl_cta_desc' ) );
/* 2 nút hero: sửa trong Customize → "Trang chủ Bếp Công Nghiệp Wildcool". Chữ nút trống → không in nút; link trống → nút không có href. */
$wcl_hero_btn1  = trim( (string) get_theme_mod( 'wcl_hero_btn1' ) );
$wcl_hero_btn2  = trim( (string) get_theme_mod( 'wcl_hero_btn2' ) );
$wcl_hero_btn1_url = trim( (string) get_theme_mod( 'wcl_hero_btn1_url' ) );
$wcl_hero_btn2_url = trim( (string) get_theme_mod( 'wcl_hero_btn2_url' ) );
/* Ô "Bạn cần chở gì?" của hero: danh mục xe có sản phẩm (lọc ở trang cửa hàng bằng `?product_cat=`). */
$wcl_finder_cats = taxonomy_exists( 'product_cat' ) ? get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => true,
		'parent'     => 0,
		'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
	)
) : array();
$wcl_finder_cats = is_array( $wcl_finder_cats ) ? $wcl_finder_cats : array();
$wcl_finder_quick = array();
foreach ( array( 'xe-tai-nhe', 'xe-tai-trung' ) as $wcl_slug ) {
	$wcl_t = get_term_by( 'slug', $wcl_slug, 'product_cat' );
	if ( $wcl_t instanceof WP_Term ) {
		$wcl_finder_quick[] = $wcl_t;
	}
}
/* Slug đổi/mất ⇒ lấy 2 dòng xe đầu tiên thay vì ẩn mất nút. */
if ( ! $wcl_finder_quick ) {
	$wcl_finder_quick = array_slice( $wcl_finder_cats, 0, 2 );
}
/* WCL2.6 — 2 dòng chữ khối "Danh mục nổi bật": Appearance → Customize → "Trang chủ — Danh mục
   nổi bật" (setting `wcl_cats_label` / `wcl_cats_title`); để trống → không in dòng đó.
   Khối này đã BỎ dòng mô tả phụ + link "Xem tất cả →" theo yêu cầu Tùng 2026-09-15. */
$wcl_cats_label = trim( (string) get_theme_mod( 'wcl_cats_label' ) );
$wcl_cats_title = trim( (string) get_theme_mod( 'wcl_cats_title' ) );
?>
<main id="main">

	<?php // H1 duy nhất của trang chủ = Tên trang web (Cài đặt → Chung); ẩn bằng .screen-reader-text vì khối hero/banner đã là phần nhìn thấy. Tiêu đề hero (Customizer) là H2. ?>
	<h1 class="screen-reader-text"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>

	<?php
	/* WCL2.13 — banner slide đầu trang: Customizer → "Trang chủ …" → "Banner slide …". Không slide nào có ảnh ⇒ không in. */
	$wcl_slides = wcl_banner_slides();
	if ( $wcl_slides ) :
		$wcl_n = count( $wcl_slides );
		?>
		<section class="wcl-banner" aria-label="<?php esc_attr_e( 'Banner', 'tungleads-theme' ); ?>" data-autoplay="<?php echo get_theme_mod( 'wcl_banner_autoplay', true ) ? 5 : 0; ?>">
			<div class="wcl-banner__track">
				<?php foreach ( $wcl_slides as $wcl_i => $wcl_s ) : ?>
					<div class="wcl-banner__slide" role="group" aria-label="<?php echo esc_attr( ( $wcl_i + 1 ) . ' / ' . $wcl_n ); ?>">
						<?php if ( '' !== $wcl_s['url'] ) : ?><a href="<?php echo esc_url( $wcl_s['url'] ); ?>"><?php endif; ?>
						<img src="<?php echo esc_url( $wcl_s['img'] ); ?>" alt="<?php echo esc_attr( $wcl_s['alt'] ); ?>" decoding="async"<?php echo 0 === $wcl_i ? ' fetchpriority="high"' : ' loading="lazy"'; ?>>
						<?php if ( '' !== $wcl_s['url'] ) : ?></a><?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
			<?php if ( $wcl_n > 1 ) : ?>
				<button type="button" class="wcl-banner__btn wcl-banner__btn--prev" aria-label="<?php esc_attr_e( 'Slide trước', 'tungleads-theme' ); ?>">‹</button>
				<button type="button" class="wcl-banner__btn wcl-banner__btn--next" aria-label="<?php esc_attr_e( 'Slide sau', 'tungleads-theme' ); ?>">›</button>
				<div class="wcl-banner__dots">
					<?php foreach ( $wcl_slides as $wcl_i => $wcl_s ) : ?>
						<button type="button" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: số slide */ __( 'Chuyển tới slide %d', 'tungleads-theme' ), $wcl_i + 1 ) ); ?>"></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<!-- HERO (Customizer: wcl_hero_on) -->
	<?php if ( get_theme_mod( 'wcl_hero_on', true ) ) : ?>
	<section class="wcl-hero<?php echo $wcl_hero_img ? ' has-img' : ''; ?>">
		<?php if ( $wcl_hero_img ) : ?>
			<img class="wcl-hero-bg" src="<?php echo esc_url( $wcl_hero_img ); ?>" alt="" fetchpriority="high" decoding="async">
		<?php endif; ?>
		<div class="wcl-container wcl-hero-grid">
			<div class="wcl-hero-copy">
				<?php if ( '' !== $wcl_hero_badge ) : ?>
					<span class="wcl-hero-badge"><?php echo esc_html( $wcl_hero_badge ); ?></span>
				<?php endif; ?>
				<?php if ( '' !== $wcl_hero_title ) : ?>
					<h2 class="wcl-hero-title"><?php echo wp_kses( $wcl_hero_title, array( 'br' => array(), 'em' => array() ) ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $wcl_hero_desc ) : ?>
					<p><?php echo esc_html( $wcl_hero_desc ); ?></p>
				<?php endif; ?>
				<?php // Nút chỉ in khi có CẢ chữ lẫn link (link trống ⇒ <a href=""> chỉ tải lại trang). ?>
				<?php if ( ( '' !== $wcl_hero_btn1 && '' !== $wcl_hero_btn1_url ) || ( '' !== $wcl_hero_btn2 && '' !== $wcl_hero_btn2_url ) ) : ?>
					<div class="wcl-hero-actions">
						<?php if ( '' !== $wcl_hero_btn1 && '' !== $wcl_hero_btn1_url ) : ?>
							<a class="wcl-btn wcl-btn-primary" href="<?php echo esc_url( $wcl_hero_btn1_url ); ?>"><?php echo esc_html( $wcl_hero_btn1 ); ?> →</a>
						<?php endif; ?>
						<?php if ( '' !== $wcl_hero_btn2 && '' !== $wcl_hero_btn2_url ) : ?>
							<a class="wcl-btn wcl-btn-ghost" href="<?php echo esc_url( $wcl_hero_btn2_url ); ?>"><?php echo esc_html( $wcl_hero_btn2 ); ?></a>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
			<?php if ( $wcl_finder_cats && function_exists( 'wc_get_page_permalink' ) ) : ?>
				<form class="wcl-finder" method="get" action="<?php echo esc_url( $wcl_shop ); ?>" role="search">
					<span class="wcl-hero-badge"><?php esc_html_e( 'Tìm sản phẩm phù hợp', 'tungleads-theme' ); ?></span>
					<h2><?php esc_html_e( 'Bạn cần sản phẩm gì?', 'tungleads-theme' ); ?></h2>
					<label class="screen-reader-text" for="wcl-finder-cat"><?php esc_html_e( 'Chọn nhu cầu sử dụng', 'tungleads-theme' ); ?></label>
					<select id="wcl-finder-cat" name="product_cat">
						<option value=""><?php esc_html_e( 'Chọn nhu cầu sử dụng', 'tungleads-theme' ); ?></option>
						<?php foreach ( $wcl_finder_cats as $wcl_t ) : ?>
							<option value="<?php echo esc_attr( $wcl_t->slug ); ?>"><?php echo esc_html( $wcl_t->name ); ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ( $wcl_finder_quick ) : ?>
						<div class="wcl-finder-quick">
							<?php foreach ( $wcl_finder_quick as $wcl_t ) : ?>
								<a href="<?php echo esc_url( (string) get_term_link( $wcl_t ) ); ?>"><?php echo esc_html( $wcl_t->name ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<button class="wcl-btn wcl-btn-primary" type="submit"><?php esc_html_e( 'Tìm kiếm', 'tungleads-theme' ); ?></button>
				</form>
			<?php endif; ?>
		</div>
	</section>
	<?php endif; ?>

	<!-- FEATURES -->
	<div class="wcl-container<?php echo esc_attr( wcl_device_class( 'wcl_features_device' ) ); ?>">
		<div class="wcl-features">
			<?php
			/* WCL2.10 — 4 cụm nổi bật: TIÊU ĐỀ + MÔ TẢ + ICON đều quản trị ở Customizer →
			   “4 cụm nổi bật Bếp Công Nghiệp Wildcool”; mặc định nằm ở `wcl_features_defaults()` (`functions.php`).
			   Icon mặc định = SVG inline; upload ảnh ở Customizer thì ảnh THAY thế (xem `wcl_feature_icon()`). */
			for ( $wcl_f = 1; $wcl_f <= 4; $wcl_f++ ) :
				$wcl_f_icon  = wcl_feature_icon( $wcl_f );
				$wcl_f_title = wcl_feature_get( $wcl_f, 'title' );
				$wcl_f_text  = wcl_feature_get( $wcl_f, 'text' );
				// Cụm chưa nhập gì (không icon, không chữ) → không in.
				if ( '' === $wcl_f_icon && '' === $wcl_f_title && '' === $wcl_f_text ) {
					continue;
				}
				?>
				<div class="wcl-feature">
					<?php if ( '' !== $wcl_f_icon ) : ?>
						<span class="ic" aria-hidden="true"><?php echo $wcl_f_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG hằng hoặc ảnh do `wp_get_attachment_image()` sinh. ?></span>
					<?php endif; ?>
					<div><b><?php echo esc_html( $wcl_f_title ); ?></b><span><?php echo esc_html( $wcl_f_text ); ?></span></div>
				</div>
			<?php endfor; ?>
		</div>
	</div>

	<!-- DANH MỤC -->
	<section id="dong-xe" class="wcl-section<?php echo esc_attr( wcl_device_class( 'wcl_cats_device' ) ); ?>">
		<div class="wcl-container">
			<?php if ( '' !== $wcl_cats_label || '' !== $wcl_cats_title ) : // Cả 2 dòng chữ trống ⇒ không in đầu khối (tránh chừa khoảng trống 34px vô nghĩa). ?>
			<div class="wcl-section-head">
				<div>
					<?php if ( '' !== $wcl_cats_label ) : ?>
						<span class="wcl-eyebrow"><?php echo esc_html( $wcl_cats_label ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== $wcl_cats_title ) : ?>
						<h2><?php echo esc_html( $wcl_cats_title ); ?></h2>
					<?php endif; ?>
				</div>
			</div>
			<?php endif; ?>
			<?php get_template_part( 'template-parts/home-categories' ); ?>
		</div>
	</section>

	<!-- WCL2.9 — KHỐI TAB SẢN PHẨM (Customize → "Trang chủ — Khối tab sản phẩm") -->
	<?php get_template_part( 'template-parts/home-tabs' ); ?>

	<!-- WCL2.4 — KHỐI SẢN PHẨM THEO DANH MỤC (Customize → "Trang chủ — Khối sản phẩm theo danh mục") -->
	<?php get_template_part( 'template-parts/home-cat-products' ); ?>

	<!-- 2026-09-15 (yêu cầu Tùng): đã XOÁ 2 khối "BÁN CHẠY" + "KHUYẾN MÃI" ở đây —
	     nội dung 2 nhóm này nay nằm trong khối tab sản phẩm WCL2.9 phía trên.
	     `template-parts/home-products.php` (chỉ 2 khối này dùng) cũng đã xoá theo. -->

	<!-- WCL2.11 — FORM NHẬN BÁO GIÁ (gửi qua admin-post, xem inc/quote-form.php) -->
	<?php $wcl_quote = isset( $_GET['quote'] ) && empty( $_GET['tlpi_pop'] ) ? sanitize_key( wp_unslash( $_GET['quote'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ đọc cờ hiển thị thông báo. ?>
	<section id="lien-he" class="wcl-lead">
		<div class="wcl-container wcl-lead-grid">
			<div>
				<span class="wcl-eyebrow"><?php esc_html_e( 'Tư vấn miễn phí', 'tungleads-theme' ); ?></span>
				<?php if ( '' !== $wcl_cta_title ) : ?>
					<h2><?php echo wp_kses( $wcl_cta_title, array( 'br' => array(), 'em' => array() ) ); ?></h2>
				<?php endif; ?>
				<?php if ( '' !== $wcl_cta_desc ) : ?>
					<p><?php echo esc_html( $wcl_cta_desc ); ?></p>
				<?php endif; ?>
				<?php if ( '' !== $wcl_disp ) : // Chưa nhập hotline ⇒ ẩn nút gọi. ?>
					<a class="wcl-btn wcl-btn-accent wcl-lead-call" href="tel:<?php echo esc_attr( $wcl_tel ); ?>"><?php echo esc_html( sprintf( /* translators: %s: số hotline */ __( 'Hoặc gọi ngay %s', 'tungleads-theme' ), $wcl_disp ) ); ?></a>
				<?php endif; ?>
			</div>
			<?php wcl_quote_form( array( 'status' => $wcl_quote ) ); ?>
		</div>
	</section>

	<!-- WCL2.5 — KHỐI TIN TỨC THEO CHUYÊN MỤC (Customize → "Trang chủ — Khối tin tức theo chuyên mục") -->
	<?php get_template_part( 'template-parts/home-cat-news' ); ?>

	<!-- 2026-09-15 (yêu cầu Tùng): đã XOÁ khối "BLOG" ("Kiến thức & báo giá" / "Bài viết mới nhất")
	     — tin tức trên trang chủ nay do khối WCL2.5 ("Khối tin tức theo chuyên mục") đảm nhiệm.
	     `template-parts/home-blog.php` (chỉ khối này dùng) cũng đã xoá theo. -->

</main>
<?php
get_footer();
