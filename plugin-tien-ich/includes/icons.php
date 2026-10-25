<?php
/**
 * Thư viện icon SVG dùng chung cho dự án (~200 icon, nét 24×24 `stroke="currentColor"`).
 *
 * Nguồn: Lucide (https://lucide.dev, giấy phép ISC) — bản 0.400.0, đã chọn lọc theo ngành bếp công nghiệp/thiết bị:
 * kích thước, khối lượng, nhiệt độ, điện, nước, gió, đồ ăn, cơ khí, bảo hành, điều khiển, vận chuyển…
 * Dữ liệu: `includes/icons.json` = `{ "ten-icon": ["Nhãn tiếng Việt + từ khoá", "<path …/>…"] }`.
 *
 * Dùng ở theme: `tlpi_icon_svg( 'ruler', 20 )` (thẻ <svg> đầy đủ) hoặc `tlpi_icon_inner( 'ruler' )` (chỉ phần ruột).
 * Muốn thêm icon: thêm 1 mục vào `icons.json` (ruột SVG chỉ gồm path/circle/rect/line/polyline/polygon/ellipse).
 *
 * @package PL_Tien_Ich_TungLeAds
 */

defined( 'ABSPATH' ) || exit;

/** Toàn bộ thư viện: tên => [nhãn, ruột SVG]. */
function tlpi_icons(): array {
	static $icons = null;
	if ( null === $icons ) {
		$json  = (string) file_get_contents( __DIR__ . '/icons.json' );
		$icons = json_decode( $json, true );
		$icons = is_array( $icons ) ? $icons : array();
	}
	return $icons;
}

/** Ruột SVG của icon (chuỗi tin cậy từ file của plugin); tên không có ⇒ ''. */
function tlpi_icon_inner( string $name ): string {
	$icons = tlpi_icons();
	return isset( $icons[ $name ] ) ? (string) $icons[ $name ][1] : '';
}

/** Thẻ <svg> đầy đủ; tên không có ⇒ ''. */
function tlpi_icon_svg( string $name, int $size = 20 ): string {
	$inner = tlpi_icon_inner( $name );
	if ( '' === $inner ) {
		return '';
	}
	return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $inner . '</svg>';
}
