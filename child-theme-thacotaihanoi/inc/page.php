<?php
/**
 * TTHN6.1 + TTHN6.2 — Trang nội dung tĩnh (Admin → Trang).
 *
 * `page.php` của child gọi các hàm ở đây. Tái dùng có chủ đích (không viết lại CSS):
 *   - lưới 2 cột + cột phải: `.tthn-news-layout` / `.tthn-news-main` / `.tthn-news-aside` (TTHN5.1)
 *   - typography rich-text: `.tthn-article__content` (TTHN5.2) — trang gắn thêm `.tthn-page__content`
 *   - hộp cột phải: `.tthn-side-box` / `.tthn-side-cats` (TTHN3.2) + `tthn_single_support_box()` + `tthn_trust_box()`
 *
 * @package TL\Theme\TTHN
 */

defined( 'ABSPATH' ) || exit;

/**
 * TTHN6.1 — Trang do WooCommerce quản lý: giỏ hàng · thanh toán · đơn đã nhận · tài khoản.
 *
 * Với các trang này `page.php` CHỈ gọi `the_content()`: TTHN3.4–TTHN3.6 đã có filter `the_content`
 * bọc hero + container; bọc thêm lần nữa sẽ ra 2 hero.
 */
function tthn_is_woo_endpoint_page(): bool {
	return tthn_is_cart_page()
		|| tthn_is_checkout_page()
		|| tthn_is_order_received_page()
		|| ( function_exists( 'is_account_page' ) && is_account_page() );
}

/** TTHN6.1 — Breadcrumb "Trang chủ / … trang cha … / tiêu đề trang" (trang có thể phân cấp nhiều cấp). */
function tthn_page_breadcrumb(): void {
	$tthn_post_id   = (int) get_the_ID();
	$tthn_ancestors = array_reverse( get_post_ancestors( $tthn_post_id ) );

	echo '<nav class="tthn-breadcrumb" aria-label="' . esc_attr__( 'Đường dẫn', 'tungleads-theme' ) . '">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Trang chủ', 'tungleads-theme' ) . '</a>';

	foreach ( $tthn_ancestors as $tthn_ancestor_id ) {
		echo '<span class="tthn-breadcrumb__sep" aria-hidden="true">/</span>';
		echo '<a href="' . esc_url( (string) get_permalink( $tthn_ancestor_id ) ) . '">'
			. esc_html( get_the_title( $tthn_ancestor_id ) ) . '</a>';
	}

	echo '<span class="tthn-breadcrumb__sep" aria-hidden="true">/</span>';
	echo '<span class="tthn-breadcrumb__here">' . esc_html( get_the_title( $tthn_post_id ) ) . '</span>';
	echo '</nav>';
}

/**
 * TTHN6.2 — Hộp "Trong mục này": cây trang của nhánh chứa trang đang xem.
 *
 * Chỉ in khi trang đang xem CÓ trang cha hoặc CÓ trang con — trang đứng riêng thì sub-nav vô nghĩa.
 * `wp_list_pages()` tự gắn `current_page_item` cho trang đang xem và `current_page_ancestor` cho
 * trang cha → tái dùng `.tthn-side-cats` của TTHN3.2, chỉ cần thêm 2 rule nhỏ cho 2 trạng thái đó.
 */
function tthn_page_subnav_box(): void {
	$tthn_post_id  = (int) get_the_ID();
	$tthn_parent   = wp_get_post_parent_id( $tthn_post_id );
	$tthn_children = get_children(
		array(
			'post_parent' => $tthn_post_id,
			'post_type'   => 'page',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);

	if ( ! $tthn_parent && ! $tthn_children ) {
		return;
	}

	// Gốc của nhánh = trang cha cao nhất (`get_post_ancestors` trả gần → xa nên lấy phần tử CUỐI).
	$tthn_root = $tthn_post_id;
	if ( $tthn_parent ) {
		$tthn_ancestors = get_post_ancestors( $tthn_post_id );
		$tthn_root      = $tthn_ancestors ? (int) end( $tthn_ancestors ) : (int) $tthn_parent;
	}

	// `child_of` KHÔNG in chính trang gốc → in tay ở trên, rồi in các trang con (depth 2 = cháu).
	$tthn_items = wp_list_pages(
		array(
			'child_of'    => $tthn_root,
			'depth'       => 2,
			'title_li'    => '',
			'sort_column' => 'menu_order, post_title',
			'echo'        => false,
		)
	);
	if ( ! is_string( $tthn_items ) || false === strpos( $tthn_items, '<li' ) ) {
		return;
	}

	echo '<div class="tthn-side-box tthn-page-nav-box"><h4>' . esc_html__( 'Trong mục này', 'tungleads-theme' ) . '</h4>';
	echo '<ul class="tthn-side-cats tthn-page-nav">';
	printf(
		'<li class="tthn-page-nav__root%1$s"><a href="%2$s">%3$s</a></li>',
		$tthn_root === $tthn_post_id ? ' current_page_item' : '',
		esc_url( (string) get_permalink( $tthn_root ) ),
		esc_html( get_the_title( $tthn_root ) )
	);
	echo $tthn_items; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup do `wp_list_pages()` sinh.
	echo '</ul></div>';
}

/** TTHN6.1 — Cột phải trang nội dung: sub-nav (nếu phân cấp) + "Hỗ trợ trực tuyến" + "Cam kết Thaco Tải Hà Nội". */
function tthn_page_sidebar(): void {
	tthn_page_subnav_box();

	if ( function_exists( 'tthn_single_support_box' ) ) {
		tthn_single_support_box();
	}
	if ( function_exists( 'tthn_trust_box' ) ) {
		tthn_trust_box();
	}
}
