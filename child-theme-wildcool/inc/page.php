<?php
/**
 * WCL6.1 + WCL6.2 — Trang nội dung tĩnh (Admin → Trang).
 *
 * `page.php` của child gọi các hàm ở đây. Tái dùng có chủ đích (không viết lại CSS):
 *   - lưới 2 cột + cột phải: `.wcl-news-layout` / `.wcl-news-main` / `.wcl-news-aside` (WCL5.1)
 *   - typography rich-text: `.wcl-article__content` (WCL5.2) — trang gắn thêm `.wcl-page__content`
 *   - hộp cột phải: `.wcl-side-box` / `.wcl-side-cats` (WCL3.2) + `wcl_single_support_box()` + `wcl_trust_box()`
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

/**
 * WCL6.1 — Trang do WooCommerce quản lý: giỏ hàng · thanh toán · đơn đã nhận · tài khoản.
 *
 * Với các trang này `page.php` CHỈ gọi `the_content()`: WCL3.4–WCL3.6 đã có filter `the_content`
 * bọc hero + container; bọc thêm lần nữa sẽ ra 2 hero.
 */
function wcl_is_woo_endpoint_page(): bool {
	return wcl_is_cart_page()
		|| wcl_is_checkout_page()
		|| wcl_is_order_received_page()
		|| ( function_exists( 'is_account_page' ) && is_account_page() );
}

/** WCL6.1 — Breadcrumb "Trang chủ / … trang cha … / tiêu đề trang" (trang có thể phân cấp nhiều cấp). */
function wcl_page_breadcrumb(): void {
	$wcl_post_id   = (int) get_the_ID();
	$wcl_ancestors = array_reverse( get_post_ancestors( $wcl_post_id ) );

	echo '<nav class="wcl-breadcrumb" aria-label="' . esc_attr__( 'Đường dẫn', 'tungleads-theme' ) . '">';
	echo '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Trang chủ', 'tungleads-theme' ) . '</a>';

	foreach ( $wcl_ancestors as $wcl_ancestor_id ) {
		echo '<span class="wcl-breadcrumb__sep" aria-hidden="true">/</span>';
		echo '<a href="' . esc_url( (string) get_permalink( $wcl_ancestor_id ) ) . '">'
			. esc_html( get_the_title( $wcl_ancestor_id ) ) . '</a>';
	}

	echo '<span class="wcl-breadcrumb__sep" aria-hidden="true">/</span>';
	echo '<span class="wcl-breadcrumb__here">' . esc_html( get_the_title( $wcl_post_id ) ) . '</span>';
	echo '</nav>';
}

/**
 * WCL6.2 — Hộp "Trong mục này": cây trang của nhánh chứa trang đang xem.
 *
 * Chỉ in khi trang đang xem CÓ trang cha hoặc CÓ trang con — trang đứng riêng thì sub-nav vô nghĩa.
 * `wp_list_pages()` tự gắn `current_page_item` cho trang đang xem và `current_page_ancestor` cho
 * trang cha → tái dùng `.wcl-side-cats` của WCL3.2, chỉ cần thêm 2 rule nhỏ cho 2 trạng thái đó.
 */
function wcl_page_subnav_box(): void {
	$wcl_post_id  = (int) get_the_ID();
	$wcl_parent   = wp_get_post_parent_id( $wcl_post_id );
	$wcl_children = get_children(
		array(
			'post_parent' => $wcl_post_id,
			'post_type'   => 'page',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);

	if ( ! $wcl_parent && ! $wcl_children ) {
		return;
	}

	// Gốc của nhánh = trang cha cao nhất (`get_post_ancestors` trả gần → xa nên lấy phần tử CUỐI).
	$wcl_root = $wcl_post_id;
	if ( $wcl_parent ) {
		$wcl_ancestors = get_post_ancestors( $wcl_post_id );
		$wcl_root      = $wcl_ancestors ? (int) end( $wcl_ancestors ) : (int) $wcl_parent;
	}

	// `child_of` KHÔNG in chính trang gốc → in tay ở trên, rồi in các trang con (depth 2 = cháu).
	$wcl_items = wp_list_pages(
		array(
			'child_of'    => $wcl_root,
			'depth'       => 2,
			'title_li'    => '',
			'sort_column' => 'menu_order, post_title',
			'echo'        => false,
		)
	);
	if ( ! is_string( $wcl_items ) || false === strpos( $wcl_items, '<li' ) ) {
		return;
	}

	echo '<div class="wcl-side-box wcl-page-nav-box"><h4>' . esc_html__( 'Trong mục này', 'tungleads-theme' ) . '</h4>';
	echo '<ul class="wcl-side-cats wcl-page-nav">';
	printf(
		'<li class="wcl-page-nav__root%1$s"><a href="%2$s">%3$s</a></li>',
		$wcl_root === $wcl_post_id ? ' current_page_item' : '',
		esc_url( (string) get_permalink( $wcl_root ) ),
		esc_html( get_the_title( $wcl_root ) )
	);
	echo $wcl_items; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup do `wp_list_pages()` sinh.
	echo '</ul></div>';
}

/** WCL6.1 — Cột phải trang nội dung: sub-nav (nếu phân cấp) + "Hỗ trợ trực tuyến" + "Cam kết Bếp Công Nghiệp Wildcool". */
function wcl_page_sidebar(): void {
	wcl_page_subnav_box();

	if ( function_exists( 'wcl_single_support_box' ) ) {
		wcl_single_support_box();
	}
	if ( function_exists( 'wcl_trust_box' ) ) {
		wcl_trust_box();
	}
}
