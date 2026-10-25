<?php
/**
 * Child theme Bếp Công Nghiệp Wildcool — bootstrap + helper dùng chung.
 *
 * WCL1.1 bootstrap
 *
 * @package TL\Theme\WCL
 */

defined( 'ABSPATH' ) || exit;

// WCL3.1 — skin trang cửa hàng / danh mục sản phẩm (hook, không copy template).
require get_stylesheet_directory() . '/inc/woocommerce.php';

// WCL5.1 — trang danh mục tin tức (khối hiển thị dùng cho `category.php`).
require get_stylesheet_directory() . '/inc/news.php';

// WCL6.1 + WCL6.2 — trang nội dung tĩnh (dùng cho `page.php`).
require get_stylesheet_directory() . '/inc/page.php';

// WCL7.1 + WCL7.2 + WCL7.3 — trang hệ thống (404, kết quả tìm kiếm) + bóc shortcode Flatsome còn sót.
require get_stylesheet_directory() . '/inc/system.php';

// WCL2.6 — Customizer: khối "Danh mục nổi bật" (chọn + kéo thả thứ tự + bố cục).
require get_stylesheet_directory() . '/inc/customizer.php';

// WCL3.12 — Ô "Miêu tả" của danh mục sản phẩm dùng trình soạn thảo đầy đủ (như trang thêm bài viết).
require get_stylesheet_directory() . '/inc/admin-editor.php';

// WCL2.11 — Form "Nhận báo giá" cuối trang chủ (lưu lead + gửi email admin).
require get_stylesheet_directory() . '/inc/quote-form.php';

/**
 * Hotline hiển thị + số gọi (tel:). Dùng ở header, footer, FAB, trang sản phẩm.
 *
 * WCL1.3 — giá trị lấy từ Customizer ("Footer Bếp Công Nghiệp Wildcool" → Hotline toàn site), filter vẫn ghi đè được
 * (giữ nguyên hành vi cũ cho code/config đang dùng filter). Ô để trống trong Customizer → chuỗi RỖNG
 * (2026-10-11, Tùng yêu cầu: không còn số mặc định) — nơi in hotline phải tự ẩn khi rỗng.
 */
function wcl_hotline_display(): string {
	$wcl_value = trim( (string) get_theme_mod( 'wcl_hotline_display', '' ) );
	return (string) apply_filters( 'wcl_hotline_display', $wcl_value );
}
function wcl_hotline_tel(): string {
	// Số để gọi (`tel:`) chỉ giữ chữ số và dấu `+` — số hiển thị có thể viết "0376.730.383".
	$wcl_value = trim( (string) get_theme_mod( 'wcl_hotline_tel', '' ) );
	// Ô "số để gọi" trống → suy ra từ số hiển thị (không phải số mặc định).
	$wcl_value = (string) preg_replace( '/[^0-9+]/', '', '' !== $wcl_value ? $wcl_value : (string) get_theme_mod( 'wcl_hotline_display', '' ) );
	return (string) apply_filters( 'wcl_hotline_tel', $wcl_value );
}

/**
 * WCL1.9 — Danh sách hotline CHI NHÁNH (dùng ở box “Hỗ trợ trực tuyến”, sidebar trang chi tiết SP).
 *
 * `wcl_support_branches_default()` là **1 NGUỒN SỰ THẬT** cho 3 chỗ: `default` của setting Customizer
 * (`inc/customizer.php`), fallback khi chưa lưu gì, và tài liệu. Muốn bỏ danh sách ⇒ xoá sạch dòng
 * trong Customizer (danh sách rỗng = box không in phần chi nhánh).
 *
 * ⚠️ **Đổi chỗ 2026-09-17 (Tùng chốt):** danh sách này TRƯỚC ĐÂY nằm ở plugin `pl-tien-ich-tungleads`
 * (Settings → Bếp Công Nghiệp Wildcool, option `tlthn_support_branches`). Đây là **nội dung hiển thị**, không phải
 * business logic — mà hotline CHÍNH (`wcl_hotline_tel`) đã ở Customizer ⇒ gộp về theme cho 1 chỗ sửa
 * mọi số điện thoại. Plugin đã gỡ mục tương ứng; **đừng thêm lại vào plugin**.
 *
 * @return array<int,array{name:string,tel:string}>
 */
function wcl_support_branches_default(): array {
	// 2026-10-11 (Tùng yêu cầu): không còn chi nhánh mặc định — chưa nhập thì không in danh sách.
	return array();
}

/** WCL1.9 — JSON của danh sách mặc định, dùng làm `default` cho setting Customizer. */
function wcl_support_branches_default_json(): string {
	return (string) wp_json_encode( wcl_support_branches_default() );
}

/**
 * WCL1.9 — Danh sách chi nhánh đang dùng: **Customizer (theme_mod)** → plugin cũ (cầu nối) → mặc định.
 * Filter `wcl_support_branches` vẫn ghi đè được như trước khi chuyển chỗ.
 *
 * @return array<int,array{name:string,tel:string}>
 */
function wcl_support_branches(): array {
	$wcl_rows = json_decode( (string) get_theme_mod( 'wcl_branches', '' ), true );
	$wcl_out  = array();

	if ( is_array( $wcl_rows ) ) {
		foreach ( $wcl_rows as $wcl_row ) {
			if ( ! is_array( $wcl_row ) ) {
				continue;
			}
			$wcl_name = trim( (string) ( $wcl_row['name'] ?? '' ) );
			$wcl_tel  = trim( (string) ( $wcl_row['tel'] ?? '' ) );
			if ( '' === $wcl_name || '' === $wcl_tel ) {
				continue;
			}
			$wcl_out[] = array(
				'name' => $wcl_name,
				'tel'  => $wcl_tel,
			);
		}
	}

	// CẦU NỐI tạm thời cho lúc deploy: plugin v0.5.0 đã gỡ hàm đọc chi nhánh nên phải đọc
	// THẲNG option cũ `tlthn_support_branches` (dạng textarea “Tên | Số” mỗi dòng). Nhờ vậy deploy theme
	// trước hay sau plugin cũng không mất số. GỠ đoạn này sau khi production đã chạy
	// `docs/prod-migrate-branches.php` (script xoá option cũ sau khi ghi theme_mod).
	if ( ! $wcl_out ) {
		$wcl_old = (string) get_option( 'tlthn_support_branches', '' );
		if ( '' !== trim( $wcl_old ) ) {
			foreach ( preg_split( '/\R/u', $wcl_old ) as $wcl_line ) {
				$wcl_parts = array_map( 'trim', explode( '|', (string) $wcl_line, 2 ) );
				if ( '' === $wcl_parts[0] || empty( $wcl_parts[1] ) ) {
					continue;
				}
				$wcl_out[] = array(
					'name' => $wcl_parts[0],
					'tel'  => $wcl_parts[1],
				);
			}
		}
	}
	if ( ! $wcl_out ) {
		$wcl_out = wcl_support_branches_default();
	}

	return (array) apply_filters( 'wcl_support_branches', $wcl_out );
}

/**
 * WCL1.3 — Giá trị MẶC ĐỊNH của các thiết lập "khung" footer (Customizer).
 *
 * 1 NGUỒN SỰ THẬT cho cả 3 chỗ: `default` của setting (`inc/customizer.php`) · fallback khi ô để trống
 * (`footer.php` qua `wcl_footer_get()`) · tài liệu. Sửa ở đây là cả 3 theo.
 *
 * @return array<string,string|bool>
 */
function wcl_footer_defaults(): array {
	return array(
		// Số cột hiển thị: 3 = chỉ dùng Cột 1–3 (dữ liệu Cột 4 vẫn giữ, đổi lại 4 là hiện ra).
		'cols'       => '4',
		// Hiện logo (Site Identity) phía trên Cột 1.
		'logo'       => true,
		'bg_color'   => '',
		'bg_image'   => '',
		// Độ đậm của LỚP MÀU đè lên ảnh nền (%): 100 = chỉ thấy màu, 0 = chỉ thấy ảnh.
		'bg_opacity' => '',
		// `{year}` `{site}` `{hotline}` `{hotline_tel}` `{email}` — thay lúc in bằng `wcl_footer_tokens()`.
		'copyright'  => '',
		// KHÔNG có `credit`: dòng "Thiết kế bởi tungleads.com" nay là markup cố định ở `footer.php`
		// (kèm link tungleads.com) theo yêu cầu Tùng 2026-09-16 — không còn chỉnh từ Customizer.
	);
}

/**
 * WCL1.3 — Mặc định TIÊU ĐỀ + NỘI DUNG từng cột footer (mỗi cột = tiêu đề + 1 ô soạn thảo văn bản).
 *
 * `source` = `editor` (ô soạn thảo) hoặc `menu` (menu "Footer" ở Appearance → Menus). Mặc định TẤT CẢ
 * các cột đều là `editor` — đúng yêu cầu "mỗi cột có tiêu đề + ô soạn thảo"; ai muốn 1 cột tự lấy từ
 * menu thì đổi "Nguồn nội dung" của cột đó sang "Menu". (Vị trí menu `footer` hiện chưa được gán menu
 * nào ở local nên nếu để mặc định là `menu` thì cột chỉ có tiêu đề mà không có gì bên dưới.)
 *
/**
 * WCL1.3 — Mặc định TIÊU ĐỀ + NỘI DUNG từng cột footer (mỗi cột = tiêu đề + 1 ô soạn thảo văn bản).
 *
 * `source` = `editor` (ô soạn thảo) hoặc `menu` (menu "Footer" ở Appearance → Menus). Mặc định TẤT CẢ
 * các cột đều là `editor` — đúng yêu cầu "mỗi cột có tiêu đề + ô soạn thảo"; ai muốn 1 cột tự lấy từ
 * menu thì đổi "Nguồn nội dung" của cột đó sang "Menu".
 *
 * 2026-09-15 (yêu cầu Tùng): **KHÔNG còn tiêu đề / nội dung mặc định** — ô nào để trống thì cột đó
 * TRỐNG. (Trước đây ô rỗng sẽ rơi về chữ mẫu "Sản phẩm / Hỗ trợ / Liên hệ" — Tùng không muốn dữ liệu
 * mẫu tự hiện.) `footer.php` chỉ in tiêu đề / khối nội dung khi chuỗi KHÁC rỗng nên cột trống không in gì.
 *
 * @return array<int,array<string,string>>
 */
function wcl_footer_columns_defaults(): array {
	$wcl_empty = array(
		'source'  => 'editor',
		'title'   => '',
		'content' => '',
	);
	return array(
		1 => $wcl_empty,
		2 => $wcl_empty,
		3 => $wcl_empty,
		4 => $wcl_empty,
	);
}

/**
 * WCL1.3 — Đọc 1 giá trị "khung" footer: theme_mod `wcl_footer_<key>`; để trống → mặc định.
 *
 * @param string $key Khoá trong `wcl_footer_defaults()`.
 */
function wcl_footer_get( string $key ): string {
	$wcl_defaults = wcl_footer_defaults();
	$wcl_value    = trim( (string) get_theme_mod( 'wcl_footer_' . $key, '' ) );
	return '' !== $wcl_value ? $wcl_value : (string) ( $wcl_defaults[ $key ] ?? '' );
}

/**
 * WCL1.3 — Đọc 1 giá trị bật/tắt (checkbox) của footer; chưa từng lưu → theo mặc định.
 *
 * @param string $key Khoá trong `wcl_footer_defaults()`.
 */
function wcl_footer_flag( string $key ): bool {
	$wcl_defaults = wcl_footer_defaults();
	$wcl_raw      = get_theme_mod( 'wcl_footer_' . $key, null );
	if ( null === $wcl_raw ) {
		return (bool) ( $wcl_defaults[ $key ] ?? false );
	}
	return wp_validate_boolean( $wcl_raw );
}

/**
 * WCL1.3 — Đọc tiêu đề / nội dung / nguồn của 1 cột footer; để trống → mặc định của cột đó.
 *
 * @param int    $n     Số thứ tự cột (1–4).
 * @param string $field `title` · `content` · `source`.
 */
function wcl_footer_col_get( int $n, string $field ): string {
	$wcl_defaults = wcl_footer_columns_defaults();
	$wcl_default  = (string) ( $wcl_defaults[ $n ][ $field ] ?? '' );
	// `content` là HTML đã qua `wp_kses_post` lúc lưu → chỉ trim, không lọc lại bằng sanitize_text_field.
	$wcl_value = trim( (string) get_theme_mod( 'wcl_footer_col' . $n . '_' . $field, '' ) );
	return '' !== $wcl_value ? $wcl_value : $wcl_default;
}

/**
 * WCL1.3 — Thay token trong chữ footer: `{year}` `{site}` `{hotline}` `{hotline_tel}` `{email}`.
 *
 * Nhờ token mà đổi hotline / tên site / email quản trị ở Customizer là chữ trong cột tự đổi theo.
 */
function wcl_footer_tokens( string $text ): string {
	return str_replace(
		array( '{year}', '{site}', '{hotline}', '{hotline_tel}', '{email}' ),
		array( gmdate( 'Y' ), (string) get_bloginfo( 'name' ), wcl_hotline_display(), wcl_hotline_tel(), (string) get_option( 'admin_email' ) ),
		$text
	);
}

/**
 * WCL1.3 — Như `wcl_footer_tokens()` nhưng đọc theo khoá mặc định (dùng cho bản quyền / ghi công).
 *
 * @param string $key Khoá trong `wcl_footer_defaults()`.
 */
function wcl_footer_text( string $key ): string {
	return wcl_footer_tokens( wcl_footer_get( $key ) );
}

/**
 * WCL1.3 — Danh sách cột sẽ render (đã cắt theo "Số cột": 3 hoặc 4).
 *
 * @return array<int,array<string,string>>
 */
function wcl_footer_columns(): array {
	$wcl_count = '3' === wcl_footer_get( 'cols' ) ? 3 : 4;
	$wcl_out   = array();
	for ( $wcl_n = 1; $wcl_n <= $wcl_count; $wcl_n++ ) {
		$wcl_source = wcl_footer_col_get( $wcl_n, 'source' );
		$wcl_out[]  = array(
			'n'       => (string) $wcl_n,
			'title'   => wcl_footer_col_get( $wcl_n, 'title' ),
			'source'  => in_array( $wcl_source, array( 'editor', 'menu' ), true ) ? $wcl_source : 'editor',
			'content' => wcl_footer_tokens( wcl_footer_col_get( $wcl_n, 'content' ) ),
		);
	}
	return $wcl_out;
}

/**
 * WCL1.3 — Host được phép nhúng bằng `<iframe>` trong nội dung ô soạn thảo footer.
 *
 * Chỉ để nhúng BẢN ĐỒ / VIDEO (Google Maps, YouTube, OpenStreetMap). So sánh sau khi bỏ `www.`.
 */
function wcl_footer_iframe_host_ok( string $host ): bool {
	$wcl_ok = array(
		'google.com',
		'google.com.vn',
		'maps.google.com',
		'youtube.com',
		'youtube-nocookie.com',
		'youtu.be',
		'openstreetmap.org',
	);
	return in_array( strtolower( preg_replace( '#^www\.#i', '', trim( $host ) ) ), $wcl_ok, true );
}

/**
 * WCL1.3 — KSES cho nội dung ô soạn thảo footer: y như `wp_kses_post` NHƯNG cho phép `<iframe>`.
 *
 * Vì sao cần: Tùng dán mã nhúng **Google Maps** vào cột “VỊ TRÍ CỬA HÀNG” nhưng `wp_kses_post` KHÔNG có
 * `iframe` trong bảng cho phép (đo 2026-09-15: `IN: <iframe …></iframe><p>VT</p>` → `OUT: <p>VT</p>`) ⇒
 * nội dung bị xoá ở **CẢ 2 lớp** (sanitize lúc lưu ở `inc/customizer.php` + lúc in ra ở `footer.php`)
 * nên cột trống trơn. Hàm này được dùng ở CẢ 2 chỗ đó.
 *
 * An toàn: chỉ thêm ĐÚNG thẻ `iframe` với thuộc tính nhúng thông dụng — **KHÔNG** thêm `script` / `style` /
 * `embed` / `object`; sau khi lọc còn kiểm lại `src` phải là **https** và host thuộc danh sách tin cậy
 * (`wcl_footer_iframe_host_ok()`), không đạt thì bỏ hẳn thẻ iframe đó (giữ phần chữ bên trong).
 */
function wcl_footer_kses_content( string $html ): string {
	$wcl_tags           = wp_kses_allowed_html( 'post' );
	$wcl_tags['iframe'] = array(
		'src'             => true,
		'width'           => true,
		'height'          => true,
		'style'           => true,
		'class'           => true,
		'title'           => true,
		'loading'         => true,
		'allow'           => true,
		'allowfullscreen' => true,
		'frameborder'     => true,
		'referrerpolicy'  => true,
	);
	$wcl_out = wp_kses( $html, $wcl_tags );

	// Thẻ mở lẻ cũng khớp (`(?:.*?</iframe>)?`) để không lọt iframe host lạ khi mã nhúng thiếu thẻ đóng.
	return (string) preg_replace_callback(
		'#<iframe\b[^>]*>(?:.*?</iframe>)?#is',
		static function ( $wcl_m ): string {
			if ( preg_match( '#src\s*=\s*["\']https://([^/"\']+)#i', $wcl_m[0], $wcl_u ) && wcl_footer_iframe_host_ok( $wcl_u[1] ) ) {
				return $wcl_m[0];
			}
			return '';
		},
		$wcl_out
	);
}

/**
 * WCL1.3 — Nền footer Tùng chọn là SÁNG hay TỐI (để đổi màu chữ của theme cho đọc được).
 *
 * Chỉ xét `wcl_footer_bg_color`: cả `.wcl-footer` lẫn lớp màu `::before` đều dùng đúng màu này, ảnh nền
 * chỉ hiện ~(100 − opacity)% nên không đổi kết luận. Ngưỡng 0.55 = độ sáng cảm nhận (0 = đen, 1 = trắng).
 *
 * @param string $hex Màu nền footer dạng `#rgb` hoặc `#rrggbb`.
 */
function wcl_footer_bg_is_light( string $hex ): bool {
	$wcl_hex = ltrim( trim( $hex ), '#' );
	if ( 3 === strlen( $wcl_hex ) ) {
		$wcl_hex = $wcl_hex[0] . $wcl_hex[0] . $wcl_hex[1] . $wcl_hex[1] . $wcl_hex[2] . $wcl_hex[2];
	}
	if ( 6 !== strlen( $wcl_hex ) || ! ctype_xdigit( $wcl_hex ) ) {
		return false; // Không đọc được → giữ bảng màu nền tối (mặc định cũ).
	}
	$wcl_r   = hexdec( substr( $wcl_hex, 0, 2 ) );
	$wcl_g   = hexdec( substr( $wcl_hex, 2, 2 ) );
	$wcl_b   = hexdec( substr( $wcl_hex, 4, 2 ) );
	$wcl_lum = ( 0.2126 * $wcl_r + 0.7152 * $wcl_g + 0.0722 * $wcl_b ) / 255;
	return $wcl_lum > 0.55;
}

/**
 * WCL1.3 — In CSS cho nền footer (màu + ảnh + độ đậm lớp màu) vào <head>.
 *
 * Ảnh nền đặt trên chính `.wcl-footer`, còn LỚP MÀU đè lên ảnh là `.wcl-footer::before` với
 * `opacity: var(--wcl-footer-bg-op)` (CSS ở `assets/wildcool.css`). Không chọn ảnh → lớp màu trùng màu
 * nền nên giao diện y như trước.
 *
 * 2026-09-15 (yêu cầu Tùng): nền SÁNG → đổi `--wcl-footer-title/fg/muted/line` sang tông ĐẬM, nếu không
 * thì chữ do theme quyết định (tiêu đề cột, dòng bản quyền, chữ phụ) là màu sáng trên nền sáng = vô
 * hình (đo được contrast **1.18**). Nền TỐI → KHÔNG in gì, CSS giữ nguyên bảng màu cũ.
 */
function wcl_footer_style(): void {
	$wcl_img = wcl_footer_get( 'bg_image' );
	$wcl_bg  = wcl_footer_get( 'bg_color' );
	$wcl_opv = wcl_footer_get( 'bg_opacity' );
	// Chưa nhập gì (không màu / ảnh / độ đậm) → KHÔNG in CSS, nền theo `wildcool.css`.
	if ( '' === $wcl_img && '' === $wcl_bg && '' === $wcl_opv ) {
		return;
	}
	$wcl_vars = '';
	if ( '' !== $wcl_bg ) {
		$wcl_vars .= '--wcl-footer-bg:' . esc_attr( $wcl_bg ) . ';';
		if ( wcl_footer_bg_is_light( $wcl_bg ) ) {
			$wcl_vars .= '--wcl-footer-title:#14120f;--wcl-footer-fg:#2b2723;--wcl-footer-muted:#57504a;--wcl-footer-line:rgba(0,0,0,.12);';
		}
	}
	if ( '' !== $wcl_opv ) {
		$wcl_vars .= '--wcl-footer-bg-op:' . esc_attr( (string) ( max( 0, min( 100, (int) $wcl_opv ) ) / 100 ) ) . ';';
	}
	$wcl_css = '' !== $wcl_vars ? '.wcl-footer{' . $wcl_vars . '}' : '';
	if ( '' !== $wcl_img ) {
		$wcl_css .= '.wcl-footer{background-image:url("' . esc_url( $wcl_img ) . '");}';
	}
	echo '<style id="wcl-footer-css">' . $wcl_css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape từng phần.
}
add_action( 'wp_head', 'wcl_footer_style', 100 );

/**
 * WCL2.1 — PRELOAD ảnh nền hero ở trang chủ (tối ưu LCP).
 *
 * Ảnh hero là phần tử LCP của trang chủ nhưng nằm trong `<body>`, SAU ~21 KB CSS nội tuyến + 8 thẻ
 * `<link rel=stylesheet>` nên trình duyệt phải parse hết phần đầu mới "thấy" và bắt đầu tải.
 *
 * Đo 2026-10-12: ảnh hero đang dùng trên production là `xe-tai-kia.jpg` **189 KB** (JPEG, không có
 * `srcset`). Thẻ `<link rel="preload" as="image">` ở `<head>` giúp bắt đầu tải ngay từ đầu.
 *
 * CHỈ in khi: đang ở trang chủ + Customizer ĐÃ chọn ảnh hero (chưa chọn ⇒ hero dùng nền gradient, không có
 * gì để preload). Ảnh do admin chọn nên không cần kiểm tra loại file — trình duyệt bỏ qua `as="image"`
 * nếu định dạng không hỗ trợ.
 *
 * @package TL\Theme\WCL
 */
function wcl_hero_preload(): void {
	if ( ! is_front_page() || ! get_theme_mod( 'wcl_hero_on', true ) ) {
		return;
	}

	$wcl_img = (string) get_theme_mod( 'wcl_hero_image' );
	if ( '' === trim( $wcl_img ) ) {
		return;
	}

	echo '<link rel="preload" as="image" href="' . esc_url( $wcl_img ) . '" fetchpriority="high">' . "\n";
}
add_action( 'wp_head', 'wcl_hero_preload', 2 );

/**
 * Asset: font Be Vietnam Pro + CSS wildcool. Nạp SAU bundle của theme cha.
 */
add_action(
	'wp_enqueue_scripts',
	static function (): void {
		$wcl_style_path = get_stylesheet_directory() . '/assets/wildcool.css';
		wp_enqueue_style(
			'wcl-style',
			get_stylesheet_directory_uri() . '/assets/wildcool.css',
			array(),
			file_exists( $wcl_style_path ) ? (string) filemtime( $wcl_style_path ) : wp_get_theme()->get( 'Version' )
		);

		// WCL4.2 — skin theo demo (navy + vàng): ghi đè token + header/hero/thẻ/footer của file trên. Nạp SAU.
		$wcl_skin_path = get_stylesheet_directory() . '/assets/skin-demo.css';
		wp_enqueue_style(
			'wcl-skin',
			get_stylesheet_directory_uri() . '/assets/skin-demo.css',
			array( 'wcl-style' ),
			file_exists( $wcl_skin_path ) ? (string) filemtime( $wcl_skin_path ) : wp_get_theme()->get( 'Version' )
		);

		// WCL1.5 — menu mobile: burger mở panel + accordion menu con.
		$wcl_nav_js = get_stylesheet_directory() . '/assets/nav-menu.js';
		wp_enqueue_script(
			'wcl-nav-menu',
			get_stylesheet_directory_uri() . '/assets/nav-menu.js',
			array(),
			file_exists( $wcl_nav_js ) ? (string) filemtime( $wcl_nav_js ) : wp_get_theme()->get( 'Version' ),
			true
		);

		// WCL2.8 / WCL3.7 — home strips and the related-products band share this scroller.
		if ( is_front_page() || ( function_exists( 'is_product' ) && is_product() ) ) {
			// WCL2.8 — nút cuộn ‹ › cho bố cục "Cuộn ngang" trên trang chủ.
			$wcl_scroller_js = get_stylesheet_directory() . '/assets/scroller.js';
			wp_enqueue_script(
				'wcl-scroller',
				get_stylesheet_directory_uri() . '/assets/scroller.js',
				array(),
				file_exists( $wcl_scroller_js ) ? (string) filemtime( $wcl_scroller_js ) : wp_get_theme()->get( 'Version' ),
				true
			);
		}

		if ( is_front_page() && wcl_banner_slides() ) {
			// WCL2.13 — banner slide đầu trang chủ.
			wp_enqueue_script( 'wcl-banner-slider', get_stylesheet_directory_uri() . '/assets/banner-slider.js', array(), (string) filemtime( get_stylesheet_directory() . '/assets/banner-slider.js' ), true );
		}

		if ( is_front_page() ) {
			// WCL2.9 — khối tab sản phẩm trên trang chủ: đổi tab (chuột + bàn phím).
			$wcl_tabs_js = get_stylesheet_directory() . '/assets/tabs.js';
			wp_enqueue_script(
				'wcl-tabs',
				get_stylesheet_directory_uri() . '/assets/tabs.js',
				array(),
				file_exists( $wcl_tabs_js ) ? (string) filemtime( $wcl_tabs_js ) : wp_get_theme()->get( 'Version' ),
				true
			);
		}

		// WCL3.1 — thanh kéo khoảng giá ở trang danh mục/cửa hàng: tự lọc khi thả tay. Chỉ nạp ở archive sản phẩm.
		if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
			$wcl_price_js = get_stylesheet_directory() . '/assets/price-range.js';
			wp_enqueue_script(
				'wcl-price-range',
				get_stylesheet_directory_uri() . '/assets/price-range.js',
				array(),
				file_exists( $wcl_price_js ) ? (string) filemtime( $wcl_price_js ) : wp_get_theme()->get( 'Version' ),
				true
			);
		}

		// WCL3.9 — tab "Đánh giá" ở trang chi tiết SP: lọc theo số sao + nút "Đánh giá ngay".
		// Chỉ nạp ở trang chi tiết SP (không có đánh giá ở trang khác) ⇒ không thêm request thừa.
		if ( function_exists( 'is_product' ) && is_product() ) {
			$wcl_reviews_js = get_stylesheet_directory() . '/assets/reviews.js';
			wp_enqueue_script(
				'wcl-reviews',
				get_stylesheet_directory_uri() . '/assets/reviews.js',
				array(),
				file_exists( $wcl_reviews_js ) ? (string) filemtime( $wcl_reviews_js ) : wp_get_theme()->get( 'Version' ),
				true
			);

			// WCL3.16 — "Sản phẩm đã xem" (localStorage).
			$wcl_recent_js = get_stylesheet_directory() . '/assets/recent-viewed.js';
			wp_enqueue_script(
				'wcl-recent-viewed',
				get_stylesheet_directory_uri() . '/assets/recent-viewed.js',
				array(),
				file_exists( $wcl_recent_js ) ? (string) filemtime( $wcl_recent_js ) : wp_get_theme()->get( 'Version' ),
				true
			);

			// WCL3.15 — popup "Yêu cầu báo giá".
			$wcl_quote_js = get_stylesheet_directory() . '/assets/quote-popup.js';
			wp_enqueue_script(
				'wcl-quote-popup',
				get_stylesheet_directory_uri() . '/assets/quote-popup.js',
				array(),
				file_exists( $wcl_quote_js ) ? (string) filemtime( $wcl_quote_js ) : wp_get_theme()->get( 'Version' ),
				true
			);
		}
	},
	20
);

/**
 * <title> trang chủ chỉ lấy "Tên trang web" (Cài đặt → Chung), bỏ "Mô tả ngắn". Dùng `pre_get_document_title` prio 99
 * (cắt ngang) thay vì `document_title_parts` vì plugin SEO (Rank Math đang bật ở production) tự dựng tiêu đề theo mẫu
 * "%sitename% - %sitedesc%" và trả sớm qua chính filter này ở prio 15 ⇒ chỉ lọc `parts` là không đủ.
 */
add_filter(
	'pre_get_document_title',
	static fn ( $title ) => is_front_page() ? wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) : $title,
	99
);

/**
 * Theme support: `custom-logo` + **`title-tag`**.
 *
 * WCL1.1 (2026-09-16 — phát hiện khi làm WCL5.3): `Features\SEO::shouldBoot()` của theme cha trả FALSE
 * khi có plugin SEO active (site này bật **Rank Math**) ⇒ `add_theme_support('title-tag')` của cha
 * KHÔNG chạy, mà Rank Math **chỉ lọc** nội dung tiêu đề (`document_title_parts`) chứ **không tự in**
 * thẻ `<title>` ⇒ **toàn site mất `<title>`** (đo 2026-09-16: `/the/cua-nhua-gia-go/`,
 * `/chuyen-muc/tin-tuc/`, trang chủ đều **0 thẻ `<title>`** — có cả ở production).
 * Child khai lại ở đây: `add_theme_support()` là idempotent nên khi parent sửa xong cũng không trùng,
 * và Rank Math vẫn ghi đè nội dung qua filter nên không mất tính năng SEO.
 */
add_action(
	'after_setup_theme',
	static function (): void {
		add_theme_support( 'title-tag' );

		add_theme_support(
			'custom-logo',
			array(
				'height'      => 48,
				'width'       => 200,
				'flex-width'  => true,
				'flex-height' => true,
			)
		);
	}
);

/**
 * Body class `wcl` để CSS wildcool (body.wcl ...) áp dụng.
 *
 * @param string[] $classes
 * @return string[]
 */
add_filter(
	'body_class',
	static function ( array $classes ): array {
		$classes[] = 'wcl';
		return $classes;
	}
);

/**
 * Customizer: mục "Trang chủ Bếp Công Nghiệp Wildcool" — chữ + ảnh volatile của hero/CTA.
 * Layout và khối động vẫn ở front-page.php.
 */
add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		$wp_customize->add_section(
			'wcl_home',
			array(
				'title'    => __( 'Trang chủ Bếp Công Nghiệp Wildcool', 'tungleads-theme' ),
				'priority' => 30,
			)
		);

		$fields = array(
			'wcl_hero_badge' => array( __( 'Hero — nhãn nhỏ', 'tungleads-theme' ), 'text' ),
			'wcl_hero_title' => array( __( 'Hero — tiêu đề (cho phép thẻ <em>)', 'tungleads-theme' ), 'textarea' ),
			'wcl_hero_desc'  => array( __( 'Hero — mô tả', 'tungleads-theme' ), 'textarea' ),
			/* 2026-09-15 (yêu cầu Tùng): nhập được 2 nút hero + 2 ô số liệu "10+ năm" / "5.000+".
			   `*_url` = link của nút (type `url` → sanitize `esc_url_raw`, giữ được `tel:`). */
			'wcl_hero_btn1'        => array( __( 'Hero — nút 1', 'tungleads-theme' ), 'text' ),
			'wcl_hero_btn1_url'    => array( __( 'Hero — nút 1: link (trống = trang cửa hàng)', 'tungleads-theme' ), 'url' ),
			'wcl_hero_btn2'        => array( __( 'Hero — nút 2', 'tungleads-theme' ), 'text' ),
			'wcl_hero_btn2_url'    => array( __( 'Hero — nút 2: link (trống = gọi hotline)', 'tungleads-theme' ), 'url' ),
			'wcl_hero_stat1_value' => array( __( 'Hero — số liệu 1: số', 'tungleads-theme' ), 'text' ),
			'wcl_hero_stat1_label' => array( __( 'Hero — số liệu 1: chú thích', 'tungleads-theme' ), 'text' ),
			'wcl_hero_stat2_value' => array( __( 'Hero — số liệu 2: số', 'tungleads-theme' ), 'text' ),
			'wcl_hero_stat2_label' => array( __( 'Hero — số liệu 2: chú thích', 'tungleads-theme' ), 'text' ),
			'wcl_cta_title'  => array( __( 'CTA — tiêu đề', 'tungleads-theme' ), 'text' ),
			'wcl_cta_desc'   => array( __( 'CTA — mô tả', 'tungleads-theme' ), 'textarea' ),
		);

		foreach ( $fields as $id => $field ) {
			$wp_customize->add_setting(
				$id,
				array(
					'default'           => '',
					'transport'         => 'refresh',
					'sanitize_callback' => 'wcl_hero_title' === $id ? 'wp_kses_post' : ( 'textarea' === $field[1] ? 'sanitize_textarea_field' : ( 'url' === $field[1] ? 'esc_url_raw' : 'sanitize_text_field' ) ),
				)
			);
			$wp_customize->add_control(
				$id,
				array(
					'section' => 'wcl_home',
					'label'   => $field[0],
					'type'    => $field[1],
				)
			);
		}

		$wp_customize->add_setting(
			'wcl_hero_image',
			array(
				'default'           => '',
				'transport'         => 'refresh',
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$wp_customize->add_control(
			new \WP_Customize_Image_Control(
				$wp_customize,
				'wcl_hero_image',
				array(
					'section' => 'wcl_home',
					'label'   => __( 'Hero — ảnh', 'tungleads-theme' ),
				)
			)
		);
	}
);

/**
 * WCL2.13 — Banner slide đầu trang chủ: tối đa 5 slide (ảnh + link + mô tả ảnh) + bật/tắt tự chạy (5 giây/slide).
 * Nằm trong section `wcl_home` ("Trang chủ …"). Slide không có ảnh thì bỏ qua; không slide nào ⇒ không in khối.
 */
const WCL_BANNER_MAX = 5;

add_action(
	'customize_register',
	static function ( \WP_Customize_Manager $wp_customize ): void {
		foreach ( array( 'wcl_hero_on' => 'Hero (cụm nội dung đầu trang) — hiển thị', 'wcl_banner_on' => 'Banner slide — hiển thị' ) as $wcl_id => $wcl_label ) {
			$wp_customize->add_setting( $wcl_id, array( 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ) );
			$wp_customize->add_control( $wcl_id, array( 'section' => 'wcl_home', 'label' => $wcl_label, 'type' => 'checkbox' ) );
		}
		$wp_customize->add_setting( 'wcl_banner_autoplay', array( 'default' => true, 'sanitize_callback' => 'rest_sanitize_boolean' ) );
		$wp_customize->add_control(
			'wcl_banner_autoplay',
			array(
				'section' => 'wcl_home',
				'label'   => __( 'Banner slide — tự động chuyển slide', 'tungleads-theme' ),
				'type'    => 'checkbox',
			)
		);
		for ( $i = 1; $i <= WCL_BANNER_MAX; $i++ ) {
			$wp_customize->add_setting( "wcl_banner_{$i}_img", array( 'default' => '', 'sanitize_callback' => 'esc_url_raw' ) );
			$wp_customize->add_control( new \WP_Customize_Image_Control( $wp_customize, "wcl_banner_{$i}_img", array( 'section' => 'wcl_home', 'label' => sprintf( 'Banner slide %d — ảnh (khuyên dùng 1680×560)', $i ) ) ) );
			foreach ( array( 'url' => array( 'link (trống = không bấm được)', 'url', 'esc_url_raw' ), 'alt' => array( 'mô tả ảnh (SEO/trợ năng)', 'text', 'sanitize_text_field' ) ) as $wcl_k => $wcl_f ) {
				$wp_customize->add_setting( "wcl_banner_{$i}_{$wcl_k}", array( 'default' => '', 'sanitize_callback' => $wcl_f[2] ) );
				$wp_customize->add_control( "wcl_banner_{$i}_{$wcl_k}", array( 'section' => 'wcl_home', 'label' => sprintf( 'Banner slide %d — %s', $i, $wcl_f[0] ), 'type' => $wcl_f[1] ) );
			}
		}
	}
);

/** WCL2.13 — Các slide có ảnh: [ ['img' => url, 'url' => link, 'alt' => text], … ]. */
function wcl_banner_slides(): array {
	$wcl_slides = array();
	if ( ! get_theme_mod( 'wcl_banner_on', true ) ) {
		return $wcl_slides;
	}
	for ( $i = 1; $i <= WCL_BANNER_MAX; $i++ ) {
		$wcl_img = trim( (string) get_theme_mod( "wcl_banner_{$i}_img" ) );
		if ( '' !== $wcl_img ) {
			$wcl_slides[] = array(
				'img' => $wcl_img,
				'url' => trim( (string) get_theme_mod( "wcl_banner_{$i}_url" ) ),
				'alt' => trim( (string) get_theme_mod( "wcl_banner_{$i}_alt" ) ),
			);
		}
	}
	return $wcl_slides;
}

/**
 * In 1 card sản phẩm theo markup .wcl-card. Dùng ở các khối trang chủ.
 */
function wcl_product_card( \WC_Product $product ): void {
	$wcl_off  = function_exists( 'wcl_sale_percent' ) ? wcl_sale_percent( $product ) : 0;
	$wcl_url  = get_permalink( $product->get_id() );
	$wcl_price = (string) $product->get_price_html();
	?>
	<article class="wcl-card">
		<div class="wcl-card-media">
			<?php if ( $wcl_off > 0 ) : ?>
				<span class="wcl-badge">-<?php echo esc_html( (string) $wcl_off ); ?>%</span>
			<?php elseif ( $product->is_on_sale() ) : ?>
				<span class="wcl-badge"><?php esc_html_e( 'SALE', 'tungleads-theme' ); ?></span>
			<?php endif; ?>
			<a href="<?php echo esc_url( $wcl_url ); ?>" tabindex="-1" aria-hidden="true">
				<?php echo $product->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
		<div class="wcl-card-body">
			<h3 class="wcl-card-title">
				<a href="<?php echo esc_url( $wcl_url ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
			</h3>
			<?php if ( '' !== trim( wp_strip_all_tags( $wcl_price ) ) ) : ?>
				<div class="wcl-price"><?php echo $wcl_price; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
			<?php endif; ?>
			<?php wcl_card_extras( $product ); ?>
		</div>
	</article>
	<?php
}

/**
 * WCL4.2 — Phần dưới thẻ xe: 2 dòng thông số + link "Xem chi tiết" (→ trang chi tiết SP; trước 2026-10-11 là "Nhận báo giá" → /#lien-he). Dùng chung cho thẻ trang chủ
 * (`wcl_product_card()`) và thẻ ở trang cửa hàng/danh mục (hook `woocommerce_after_shop_loop_item`).
 *
 * Thông số lấy từ meta của plugin `pl-tien-ich-tungleads` (`_tlpi_spec_*`, nhập ở tab "Thông số kỹ thuật").
 */
function wcl_card_extras( \WC_Product $product ): void {
	// [nhãn, path SVG 24×24 stroke (cùng bộ icon với bảng thông số trang chi tiết), meta].
	$wcl_specs = array(
		array( __( 'Tải trọng', 'tungleads-theme' ), 'm12 2 10 5-10 5L2 7l10-5zM2 12l10 5 10-5M2 17l10 5 10-5', '_tlpi_spec_payload' ),
		array( __( 'Thùng xe', 'tungleads-theme' ), 'M15 3h6v6M9 21H3v-6M21 3l-7 7M3 21l7-7', '_tlpi_spec_size' ),
	);
	foreach ( $wcl_specs as $wcl_s ) {
		$wcl_val = (string) get_post_meta( $product->get_id(), $wcl_s[2], true );
		if ( '' !== trim( $wcl_val ) ) {
			echo '<div class="wcl-card-spec' . ( '_tlpi_spec_payload' === $wcl_s[2] ? ' wcl-card-spec--inline' : '' ) . '"><span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . esc_attr( $wcl_s[1] ) . '"/></svg>' . esc_html( $wcl_s[0] ) . '</span><strong>' . esc_html( $wcl_val ) . '</strong></div>';
		}
	}
	echo '<a class="wcl-card-quote" href="' . esc_url( (string) get_permalink( $product->get_id() ) ) . '">' . esc_html__( 'Xem chi tiết', 'tungleads-theme' ) . ' <span aria-hidden="true">→</span></a>';
}

/**
 * WCL2.8 — Nút cuộn ‹ › cho bố cục "Cuộn ngang" (khối trang chủ + **dải "Sản phẩm tương tự" WCL3.7**).
 *
 * Chỉ gọi khi dải CUỘN ĐƯỢC: mở `.wcl-scroller` + nút trái (trước list) và đóng bằng nút phải.
 * CSS ẩn thanh trượt của dải; JS `assets/scroller.js` xử lý cuộn + ẩn nút ở 2 đầu.
 *
 * Tách 2 lớp `_markup()` (TRẢ chuỗi) + hàm in (`echo`) để WCL3.7 tái dùng được cùng markup trong
 * filter `woocommerce_product_loop_start` / `_loop_end` — 2 filter đó BẮT BUỘC trả chuỗi, không
 * được `echo`.
 */
function wcl_scroller_open_markup(): string {
	return '<div class="wcl-scroller">'
		. '<button type="button" class="wcl-scroller__btn wcl-scroller__btn--prev" aria-label="'
		. esc_attr__( 'Cuộn sang trái', 'tungleads-theme' ) . '" aria-hidden="true" tabindex="-1">‹</button>';
}

/** WCL2.8 — In phần mở `.wcl-scroller` (nút ‹). */
function wcl_scroller_open(): void {
	echo wcl_scroller_open_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chuỗi đã escape từng phần ở trên.
}

/** WCL2.8 — Phần ĐÓNG `.wcl-scroller` (nút › rồi `</div>`) dạng chuỗi — xem `wcl_scroller_open_markup()`. */
function wcl_scroller_close_markup(): string {
	return '<button type="button" class="wcl-scroller__btn wcl-scroller__btn--next" aria-label="'
		. esc_attr__( 'Cuộn sang phải', 'tungleads-theme' ) . '" aria-hidden="true" tabindex="-1">›</button>'
		. '</div>';
}

/** WCL2.8 — Đóng `.wcl-scroller` (đi kèm `wcl_scroller_open()`). */
function wcl_scroller_close(): void {
	echo wcl_scroller_close_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chuỗi đã escape từng phần ở trên.
}

/* ==========================================================================
   WCL2.9 — Khối "tab sản phẩm" trên trang chủ (4 tab CỐ ĐỊNH).
   Dùng chung cho Customizer (`inc/customizer.php`) và `template-parts/home-tabs.php`.
   ========================================================================== */

/**
 * WCL2.9 — Danh sách tab cố định: khoá = nguồn sản phẩm, giá trị = tiêu đề mặc định.
 *
 * @return array<string, array{title: string}>
 */
function wcl_product_tabs(): array {
	return array(
		'new'  => array( 'title' => __( 'Sản phẩm mới', 'tungleads-theme' ) ),
		'best' => array( 'title' => __( 'Sản phẩm bán chạy', 'tungleads-theme' ) ),
		'hot'  => array( 'title' => __( 'Sản phẩm hot', 'tungleads-theme' ) ),
		'sale' => array( 'title' => __( 'Sản phẩm khuyến mãi', 'tungleads-theme' ) ),
	);
}

/**
 * WCL2.9 — Bố cục chọn được cho mỗi tab (giống hệt khối "Sản phẩm theo danh mục" WCL2.4).
 *
 * @return array<string, string>
 */
function wcl_tab_layouts(): array {
	return array(
		'cols-4' => __( 'Lưới 4 cột', 'tungleads-theme' ),
		'cols-3' => __( 'Lưới 3 cột', 'tungleads-theme' ),
		'cols-2' => __( 'Lưới 2 cột', 'tungleads-theme' ),
		'scroll' => __( 'Cuộn ngang', 'tungleads-theme' ),
	);
}

/**
 * WCL2.12 — Tuỳ chọn thiết bị hiển thị cho 1 khối trang chủ (4 cụm nổi bật · khối tab SP · danh mục nổi bật).
 *
 * @return array<string, string> khoá => nhãn. `all` = mọi thiết bị (mặc định).
 */
function wcl_device_choices(): array {
	return array(
		'all'     => __( 'Hiển thị trên mọi thiết bị', 'tungleads-theme' ),
		'desktop' => __( 'Chỉ hiển thị trên desktop & tablet', 'tungleads-theme' ),
		'mobile'  => __( 'Chỉ hiển thị trên mobile', 'tungleads-theme' ),
	);
}

/**
 * WCL2.12 — Class CSS ẩn/hiện theo thiết bị cho theme_mod `$mod` (rỗng nếu hiện mọi thiết bị).
 * Ẩn bằng CSS (`wildcool.css`, mốc 768px) ⇒ không phụ thuộc cache trang.
 */
function wcl_device_class( string $mod ): string {
	$wcl_dev = (string) get_theme_mod( $mod, 'all' );
	return in_array( $wcl_dev, array( 'desktop', 'mobile' ), true ) ? ' wcl-dev--' . $wcl_dev : '';
}

/**
 * WCL2.9 — Sản phẩm của 1 tab.
 *
 * `new` = mới nhất theo ngày đăng · `best` = bán chạy (`total_sales` giảm dần — cùng cách lấy với
 * khối "Bán chạy" của WCL2.2) · `hot` = **cờ "Nổi bật" của WooCommerce** (Sản phẩm → tick Nổi bật)
 * vì WooCommerce không có chỉ số "hot" tự tính · `sale` = đang giảm giá (`wc_get_product_ids_on_sale()`).
 *
 * @param string $source `new|best|hot|sale`.
 * @param int    $limit  Số sản phẩm (tự kẹp trong 1–20).
 * @return \WC_Product[]
 */
function wcl_tab_products( string $source, int $limit ): array {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$limit = max( 1, min( 20, $limit ) );
	$args  = array(
		'status'  => 'publish',
		'limit'   => $limit,
		'orderby' => 'date',
		'order'   => 'DESC',
	);

	switch ( $source ) {
		case 'best':
			$args['orderby']  = 'meta_value_num';
			$args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			break;
		case 'hot':
			$args['featured'] = true;
			break;
		case 'sale':
			$wcl_sale_ids = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : array();
			if ( ! $wcl_sale_ids ) {
				return array();
			}
			$args['include'] = array_slice( array_map( 'absint', $wcl_sale_ids ), 0, 50 );
			break;
		case 'new':
		default:
			break;
	}

	$wcl_products = wc_get_products( $args );
	$wcl_products = is_array( $wcl_products ) ? $wcl_products : array();

	/**
	 * WCL2.9 — Đổi cách lấy sản phẩm cho 1 tab (VD muốn "hot" theo lượt xem).
	 *
	 * @param \WC_Product[] $wcl_products
	 * @param string        $source
	 * @param int           $limit
	 */
	return (array) apply_filters( 'wcl_tab_products', $wcl_products, $source, $limit );
}

/**
 * WCL2.9 — Icon SVG (inline) của từng tab, in TRƯỚC nhãn tab.
 *
 * Nét mảnh 24×24 `stroke: currentColor` giống bộ icon đang dùng ở hero/feature (front-page.php).
 *
 * @param string $source `new|best|hot|sale`.
 * @return string Markup SVG tĩnh (không chứa dữ liệu người dùng).
 */
function wcl_tab_icon( string $source ): string {
	$wcl_icons = array(
		/* Mới: 2 tia sáng 4 cánh (sparkle) */
		'new'  => '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/>'
			. '<path d="M18.5 16.5l.7 1.8 1.8.7-1.8.7-.7 1.8-.7-1.8-1.8-.7 1.8-.7z"/>',
		/* Bán chạy: biểu đồ đi lên */
		'best' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
		/* Hot: ngọn lửa */
		'hot'  => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.07-2.14-.22-4.05 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.15.43-2.29 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
		/* Khuyến mãi: thẻ giảm giá */
		'sale' => '<path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>'
			. '<circle cx="7" cy="7" r="1.5"/>',
	);

	$wcl_body = $wcl_icons[ $source ] ?? '';

	if ( '' === $wcl_body ) {
		return '';
	}

	return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" '
		. 'stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">' . $wcl_body . '</svg>';
}

/**
 * WCL4.1 — Ảnh chèn trong NỘI DUNG (mô tả danh mục / mô tả sản phẩm / bài viết) thiếu hẳn
 * thuộc tính `alt`: thêm `alt=""` để HTML hợp lệ và screen reader không đọc tên file.
 * Đo 21:40 ngày 2026-09-14: 28/28 ảnh trong mô tả danh mục "Cửa Phòng Ngủ" không có `alt`
 * (ảnh card sản phẩm đã đủ nhờ filter `wp_get_attachment_image_attributes` ở inc/woocommerce.php).
 * Muốn alt MÔ TẢ thật (tốt hơn cho SEO ảnh) thì điền trong trình soạn thảo.
 */
add_filter(
	'the_content',
	static function ( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, '<img' ) || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
			return $content;
		}
		$wcl_tags = new WP_HTML_Tag_Processor( $content );
		while ( $wcl_tags->next_tag( 'img' ) ) {
			if ( null === $wcl_tags->get_attribute( 'alt' ) ) {
				$wcl_tags->set_attribute( 'alt', '' );
			}
		}
		return $wcl_tags->get_updated_html();
	},
	20
);

/*
 * ---------------------------------------------------------------------------
 * WCL1.8 — HEADER + TOPBAR QUẢN TRỊ TRONG CUSTOMIZER
 * Màu (topbar nền/chữ · header nền) · chiều cao header · cỡ logo (thanh kéo) ·
 * bật/tắt + kéo thả sắp xếp 6 mục (logo · menu · search · tư vấn · giỏ · HTML) ·
 * 1 khối HTML tự do cùng hàng.
 *
 * 1 NGUỒN SỰ THẬT cho mặc định: `wcl_header_defaults()` (setting trong `inc/customizer.php` lấy
 * đúng giá trị này → mở Customizer là thấy ngay đang dùng gì).
 * Màu để TRỐNG = KHÔNG in CSS ⇒ giữ nguyên màu của `wildcool.css` (mở Customizer lần đầu không
 * đổi gì so với trước); đây là lý do mặc định ở đây là `''` chứ không phải mã màu.
 * ---------------------------------------------------------------------------
 */

/**
 * WCL1.8 — Mặc định của khối Header/Topbar.
 *
 * @return array<string,string|int|bool>
 */
function wcl_header_defaults(): array {
	return array(
		'topbar_show'       => false,
		'topbar_bg'         => '',
		'topbar_fg'         => '',
		'topbar_items'      => '',
		'topbar_label'      => '',
		'header_bg'         => '',
		'header_height'     => '',
		'logo_width'        => '',
		'items'             => 'logo,menu,search,hotline',
		'html'              => '',
		'html_desktop_only' => true,
	);
}

/**
 * WCL1.8 — 6 mục có thể bật/tắt & kéo thả trong header (thứ tự key = thứ tự mặc định).
 *
 * @return array<string,string>
 */
function wcl_header_items_all(): array {
	return array(
		'logo'    => 'Logo',
		'menu'    => 'Menu chính',
		'search'  => 'Ô tìm kiếm',
		'hotline' => 'Tư vấn / Hotline',
		'cart'    => 'Giỏ hàng',
		'html'    => 'Khối HTML (mục cuối)',
	);
}

/** WCL1.8 — Đọc 1 thiết lập header (trống → mặc định). */
function wcl_header_get( string $key ): string {
	$wcl_defaults = wcl_header_defaults();
	$wcl_def      = (string) ( $wcl_defaults[ $key ] ?? '' );
	$wcl_value    = get_theme_mod( 'wcl_header_' . $key, $wcl_def );
	$wcl_value    = is_scalar( $wcl_value ) ? trim( (string) $wcl_value ) : '';

	return '' !== $wcl_value ? $wcl_value : $wcl_def;
}

/** WCL1.8 — Đọc 1 thiết lập dạng bật/tắt. */
function wcl_header_flag( string $key ): bool {
	$wcl_defaults = wcl_header_defaults();
	$wcl_default  = (bool) ( $wcl_defaults[ $key ] ?? false );
	$wcl_value    = get_theme_mod( 'wcl_header_' . $key, $wcl_default ? 1 : 0 );

	if ( is_bool( $wcl_value ) ) {
		return $wcl_value;
	}

	return '' === $wcl_value ? $wcl_default : (bool) absint( $wcl_value );
}

/** WCL1.8 — Danh sách mục ĐANG BẬT, theo đúng thứ tự đã kéo thả. */
function wcl_header_items(): array {
	$wcl_known = array_keys( wcl_header_items_all() );
	$wcl_out   = array();

	foreach ( explode( ',', wcl_header_get( 'items' ) ) as $wcl_key ) {
		$wcl_key = sanitize_key( $wcl_key );
		if ( in_array( $wcl_key, $wcl_known, true ) && ! in_array( $wcl_key, $wcl_out, true ) ) {
			$wcl_out[] = $wcl_key;
		}
	}

	return $wcl_out;
}

/** WCL1.8 — Mục này có đang bật không. */
function wcl_header_item_on( string $key ): bool {
	return in_array( $key, wcl_header_items(), true );
}

/** WCL1.8 — Các dòng của topbar (mỗi dòng = 1 mục; dòng trống bị bỏ). */
function wcl_topbar_lines(): array {
	$wcl_out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', wcl_header_get( 'topbar_items' ) ) as $wcl_line ) {
		$wcl_line = trim( (string) $wcl_line );
		if ( '' !== $wcl_line ) {
			$wcl_out[] = $wcl_line;
		}
	}

	return $wcl_out;
}

/** WCL1.8 — Khối HTML tự do trong header (đã qua `wp_kses_post`; rỗng = không có gì). */
function wcl_header_html(): string {
	$wcl_html = (string) get_theme_mod( 'wcl_header_html', '' );

	return '' === trim( $wcl_html ) ? '' : (string) wp_kses_post( $wcl_html );
}

/**
 * WCL1.8 — In CSS của Header/Topbar ở `wp_head` (prio 100 — sau CSS theme).
 *
 * Chỉ in phần ĐANG ĐƯỢC ĐẶT: ô màu để trống ⇒ KHÔNG in ⇒ giữ màu gốc của `wildcool.css`.
 * Khối "BỐ CỤC" (>1024px) LUÔN in: đây là thứ giữ ĐÚNG giao diện hiện tại bằng
 * `.wcl-header-cta { display: contents }` (tách search/hotline/giỏ thành mục riêng của hàng để
 * `order` xếp được vị trí bất kỳ) + `margin-left: 14px` tái tạo đúng khoảng cách `gap: 14px` cũ.
 * Tùng chốt 2026-09-16: **thứ tự chỉ áp cho desktop (>1024px)**; ẨN/HIỆN áp MỌI khổ (class
 * `wcl-hide-<key>` do `header.php` gắn + rule tĩnh trong `wildcool.css`).
 */
function wcl_header_style(): void {
	$wcl_css = '';

	/* 1) Topbar — màu nền / màu chữ (màu chữ áp cả link; hover giữ gạch chân, chỉ giảm đậm). */
	$wcl_tb_bg = (string) get_theme_mod( 'wcl_header_topbar_bg', '' );
	$wcl_tb_fg = (string) get_theme_mod( 'wcl_header_topbar_fg', '' );
	if ( '' !== $wcl_tb_bg ) {
		$wcl_css .= '.wcl-topbar{background:' . esc_attr( $wcl_tb_bg ) . ';}';
	}
	if ( '' !== $wcl_tb_fg ) {
		$wcl_css .= '.wcl-topbar,.wcl-topbar a{color:' . esc_attr( $wcl_tb_fg ) . ';}'
			. '.wcl-topbar a:hover{color:' . esc_attr( $wcl_tb_fg ) . ';opacity:.72;}';
	}

	/* 2) Header — màu nền (mọi khổ) + chiều cao. Chiều cao chỉ áp >768px: ở ≤768px hàng header là
	   thiết kế riêng 64px (WCL1.2b) — rule in ở `wp_head` đứng SAU wildcool.css nên nếu không chặn
	   theo breakpoint thì `min-height` của desktop sẽ đè luôn `min-height: 64px` của mobile. */
	$wcl_bg = (string) get_theme_mod( 'wcl_header_header_bg', '' );
	if ( '' !== $wcl_bg ) {
		$wcl_css .= '.wcl-header{background:' . esc_attr( $wcl_bg ) . ';}';
	}
	// Chiều cao / cỡ logo: chưa nhập → KHÔNG in CSS (giữ số đo trong `wildcool.css`).
	if ( '' !== wcl_header_get( 'header_height' ) ) {
		$wcl_height = max( 56, min( 140, (int) wcl_header_get( 'header_height' ) ) );
		$wcl_css   .= '@media (min-width:769px){.wcl-header .wcl-container{min-height:' . (string) $wcl_height . 'px;}}';
	}

	/* 3) Cỡ logo — chỉ >768px; ≤768 giữ nguyên `max-width: min(160px,100%)` của WCL1.2b. */
	if ( '' !== wcl_header_get( 'logo_width' ) ) {
		$wcl_logo = max( 80, min( 400, (int) wcl_header_get( 'logo_width' ) ) );
		$wcl_css .= '@media (min-width:769px){.wcl-header .wcl-logo .custom-logo{width:' . (string) $wcl_logo
			. 'px;max-width:min(' . (string) $wcl_logo . 'px,100%);}}';
	}

	/* 4) Bố cục desktop (>1024px) — `order` từng mục + khoảng cách + mục đẩy nhóm còn lại sang phải. */
	$wcl_items = wcl_header_items();
	if ( array() !== $wcl_items ) {
		$wcl_rule = array();
		foreach ( $wcl_items as $wcl_i => $wcl_key ) {
			$wcl_rule[] = '.wcl-header .wcl-hitem--' . $wcl_key . '{order:' . (string) ( $wcl_i + 1 ) . ';}';
		}

		$wcl_cta   = array_values( array_intersect( $wcl_items, array( 'search', 'hotline', 'cart' ) ) );
		$wcl_first = (string) ( $wcl_cta[0] ?? '' );
		foreach ( $wcl_items as $wcl_i => $wcl_key ) {
			// Mục ĐẦU không cần lề; nav tự có `padding-right: 20px`; mục CTA đầu tiên sát nav
			// (khoảng cách do `padding-right` của nav quyết định — đúng như giao diện gốc).
			if ( 0 === $wcl_i || 'logo' === $wcl_key || 'menu' === $wcl_key || ( '' !== $wcl_first && $wcl_key === $wcl_first ) ) {
				continue;
			}
			$wcl_rule[] = '.wcl-header .wcl-hitem--' . $wcl_key . '{margin-left:14px;}';
		}

		// "Mỏ neo" đẩy phần còn lại sang phải: menu (như thiết kế gốc); không có menu → mục thứ 2.
		$wcl_anchor = in_array( 'menu', $wcl_items, true ) ? 'menu' : (string) ( $wcl_items[1] ?? '' );
		if ( '' !== $wcl_anchor ) {
			$wcl_rule[] = '.wcl-header .wcl-hitem--' . $wcl_anchor . '{margin-left:auto;}';
		}
		if ( 'menu' !== $wcl_anchor ) {
			$wcl_rule[] = '.wcl-header .wcl-nav{margin-left:0;}';
		}

		$wcl_css .= '@media (min-width:1025px){.wcl-header-cta{display:contents;}' . implode( '', $wcl_rule ) . '}';
	}

	echo '<style id="wcl-header-css">' . $wcl_css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput -- đã escape từng phần.
}
add_action( 'wp_head', 'wcl_header_style', 100 );

/*
 * ---------------------------------------------------------------------------
 * WCL2.10 — 4 CỤM NỘI DUNG NỔI BẬT (feature strip trang chủ) QUẢN TRỊ TRONG CUSTOMIZER
 * Mỗi cụm: tiêu đề + mô tả (sửa được) + ICON (upload ảnh thay icon SVG mặc định).
 *
 * 2026-10-11 (Tùng yêu cầu): KHÔNG còn chữ/icon mặc định (`wcl_features_defaults()` trả rỗng) —
 * điền ở Customizer (section `wcl_features`) mới hiện; cụm nào trống cả icon + chữ thì `front-page.php` bỏ qua.
 * ---------------------------------------------------------------------------
 */

/**
 * WCL2.10 — Mặc định của 4 cụm nổi bật (key 1–4 theo đúng thứ tự hiển thị).
 *
 * `icon` = path SVG 24×24 của icon mặc định (dùng khi chưa upload ảnh).
 *
 * @return array<int,array<string,string>>
 */
function wcl_features_defaults(): array {
	// 2026-10-11 (Tùng yêu cầu): không còn chữ / icon mặc định — chưa nhập thì cụm đó không in.
	$wcl_empty = array(
		'title' => '',
		'text'  => '',
		'icon'  => '',
	);
	return array(
		1 => $wcl_empty,
		2 => $wcl_empty,
		3 => $wcl_empty,
		4 => $wcl_empty,
	);
}

/**
 * WCL2.10 — Đọc 1 trường của cụm thứ $n (`title` / `text`). Ô để trống ⇒ mặc định.
 */
function wcl_feature_get( int $n, string $field ): string {
	$wcl_defaults = wcl_features_defaults();
	$wcl_default  = (string) ( $wcl_defaults[ $n ][ $field ] ?? '' );
	$wcl_value    = get_theme_mod( 'wcl_feature' . $n . '_' . $field, $wcl_default );
	$wcl_value    = is_scalar( $wcl_value ) ? trim( (string) $wcl_value ) : '';

	return '' !== $wcl_value ? $wcl_value : $wcl_default;
}

/**
 * WCL2.10 — Icon của cụm thứ $n: ảnh đã upload (`wcl_feature{n}_icon` = attachment ID) hay SVG mặc định.
 *
 * Trả về markup ĐÃ escape; ảnh do `wp_get_attachment_image()` sinh (có `srcset`).
 */
function wcl_feature_icon( int $n ): string {
	$wcl_id = (int) get_theme_mod( 'wcl_feature' . $n . '_icon', 0 );
	if ( $wcl_id > 0 ) {
		$wcl_img = wp_get_attachment_image(
			$wcl_id,
			'thumbnail',
			false,
			array(
				'alt'      => '',
				'class'    => 'wcl-feature__img',
				'loading'  => 'lazy',
				'decoding' => 'async',
			)
		);
		if ( '' !== $wcl_img ) {
			return $wcl_img;
		}
	}

	$wcl_defaults = wcl_features_defaults();
	$wcl_path     = (string) ( $wcl_defaults[ $n ]['icon'] ?? '' );

	return '' === $wcl_path ? '' : '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . esc_attr( $wcl_path ) . '"/></svg>';
}


/**
 * WCL1.2 — Mục menu trỏ tới neo (`/#lien-he`) KHÔNG được tô là "trang hiện tại": WordPress bỏ phần `#...`
 * khi so URL nên "Báo giá"/"Liên hệ" luôn sáng cùng "Trang chủ".
 */
add_filter(
	'nav_menu_css_class',
	static function ( array $classes, $item ): array {
		if ( false !== strpos( (string) $item->url, '#' ) ) {
			$classes = array_diff( $classes, array( 'current-menu-item', 'current_page_item', 'current-menu-ancestor', 'current-menu-parent' ) );
		}
		return $classes;
	},
	10,
	2
);
