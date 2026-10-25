<?php
/**
 * Cấu hình các trường "Thông số kỹ thuật" sản phẩm (v1.4.0): đổi tên · xoá · thêm · kéo thả thứ tự.
 *
 * Option `tlpi_spec_cfg` = `['fields' => [['key'=>'payload','label'=>'Khối lượng chở cho phép'], …]]`.
 * - `key` = tên meta `_tlpi_spec_<key>` — ĐỔI TÊN chỉ đổi `label`, KHÔNG đổi key nên dữ liệu đã nhập không mất.
 * - XOÁ = ẩn khỏi trang sửa sản phẩm + trang chi tiết; dữ liệu cũ vẫn nằm trong DB (thêm lại đúng key là hiện lại).
 * - Trường THÊM MỚI tự sinh key từ nhãn (a-z0-9_), không trùng key đã có.
 * Hiển thị ngoài front end: theme (`tthn_single_spec_items()`) đọc nhãn qua `tlpi_spec_fields()`.
 *
 * @package PL_Tien_Ich_TungLeAds
 */

defined( 'ABSPATH' ) || exit;

const TLPI_SPEC_OPTION = 'tlpi_spec_cfg';

/** Làm sạch khi lưu. Dòng nhãn rỗng = xoá trường. */
function tlpi_spec_sanitize( $value ): array {
	if ( ! is_array( $value ) ) { // POST không có mục này ⇒ giữ nguyên danh sách trường đang lưu.
		$old = get_option( TLPI_SPEC_OPTION, array() );
		return is_array( $old ) ? $old : array();
	}
	$rows = is_array( $value ) && isset( $value['fields'] ) && is_array( $value['fields'] ) ? $value['fields'] : array();
	$out  = array();
	$used = array( 'extra' => true ); // `extra` đã dành cho "Thông số khác".
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$label = sanitize_text_field( (string) ( $row['label'] ?? '' ) );
		if ( '' === trim( $label ) ) {
			continue;
		}
		$key = (string) preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) ( $row['key'] ?? '' ) ) );
		if ( '' === $key ) { // trường mới: sinh key từ nhãn.
			$key = str_replace( '-', '_', sanitize_title( remove_accents( $label ) ) );
			$key = '' !== $key ? substr( $key, 0, 40 ) : 'truong';
		}
		$base = $key;
		for ( $i = 2; isset( $used[ $key ] ); $i++ ) {
			$key = $base . '_' . $i;
		}
		$used[ $key ] = true;
		$icon         = sanitize_key( (string) ( $row['icon'] ?? '' ) );
		$out[]        = array(
			'key'   => $key,
			'label' => $label,
			'icon'  => isset( tlpi_icons()[ $icon ] ) ? $icon : '',
		);
		if ( count( $out ) >= 40 ) {
			break;
		}
	}
	return array( 'fields' => $out );
}

/** Giao diện tab "Thông số SP" (nằm trong form Settings chung). */
function tlpi_spec_settings_ui(): void {
	$cur = array();
	foreach ( tlpi_spec_fields() as $key => $def ) {
		$cur[] = array(
			'key'   => $key,
			'label' => $def[0],
			'icon'  => (string) ( $def[2] ?? '' ),
		);
	}
	$row = static function ( $i, array $f ): void {
		$n = TLPI_SPEC_OPTION . '[fields][' . $i . ']';
		?>
		<div class="tlpi-srow">
			<span class="tlpi-frow__handle" title="<?php esc_attr_e( 'Kéo để đổi thứ tự', 'pl-tien-ich-tungleads' ); ?>">⋮⋮</span>
			<input type="hidden" name="<?php echo esc_attr( $n . '[key]' ); ?>" value="<?php echo esc_attr( $f['key'] ); ?>">
			<input type="hidden" class="tlpi-srow__icon" name="<?php echo esc_attr( $n . '[icon]' ); ?>" value="<?php echo esc_attr( $f['icon'] ); ?>">
			<button type="button" class="button tlpi-icon-btn" title="<?php esc_attr_e( 'Chọn icon', 'pl-tien-ich-tungleads' ); ?>"><?php echo '' !== $f['icon'] ? tlpi_icon_svg( $f['icon'], 22 ) : '<span>+</span>'; // phpcs:ignore WordPress.Security.EscapeOutput -- SVG từ file của plugin. ?></button>
			<input type="text" class="regular-text" name="<?php echo esc_attr( $n . '[label]' ); ?>" value="<?php echo esc_attr( $f['label'] ); ?>" placeholder="<?php esc_attr_e( 'Tên thông số (VD: Dung tích bình nhiên liệu)', 'pl-tien-ich-tungleads' ); ?>">
			<code class="tlpi-srow__key"><?php echo '' !== $f['key'] ? esc_html( $f['key'] ) : esc_html__( '(mới)', 'pl-tien-ich-tungleads' ); ?></code>
			<button type="button" class="button-link tlpi-frow__remove" aria-label="<?php esc_attr_e( 'Xoá trường', 'pl-tien-ich-tungleads' ); ?>">&times;</button>
		</div>
		<?php
	};
	?>
	<h2><?php esc_html_e( 'Thông số kỹ thuật sản phẩm', 'pl-tien-ich-tungleads' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Các trường hiện ở tab “Thông số kỹ thuật” khi sửa sản phẩm và ở bảng thông số ngoài trang chi tiết. Đổi tên ở ô chữ; kéo thả để đổi thứ tự; bấm × để xoá; “+ Thêm trường” để tạo trường mới.', 'pl-tien-ich-tungleads' ); ?><br>
		<?php esc_html_e( 'Đổi tên KHÔNG làm mất dữ liệu đã nhập. Xoá một trường chỉ ẩn nó đi — dữ liệu cũ vẫn còn trong website; thêm lại trường cùng mã (cột chữ nhỏ bên phải) là hiện lại.', 'pl-tien-ich-tungleads' ); ?>
	</p>
	<div class="tlpi-slist" data-opt="<?php echo esc_attr( TLPI_SPEC_OPTION ); ?>">
		<?php foreach ( $cur as $i => $f ) { $row( $i, $f ); } ?>
	</div>
	<p><button type="button" class="button tlpi-sadd">+ <?php esc_html_e( 'Thêm trường', 'pl-tien-ich-tungleads' ); ?></button></p>
	<template id="tlpi-srow-tpl"><?php $row( '__i__', array( 'key' => '', 'label' => '', 'icon' => '' ) ); ?></template>
	<script type="application/json" id="tlpi-icons-data"><?php echo wp_json_encode( tlpi_icons() ); ?></script>
	<p class="description"><?php esc_html_e( 'Bấm nút vuông bên trái mỗi trường để chọn icon hiện ở bảng thông số ngoài trang sản phẩm (không chọn = icon mặc định).', 'pl-tien-ich-tungleads' ); ?></p>
	<p class="description"><?php esc_html_e( 'Ô “Thông số khác” (thêm tuỳ ý cho từng sản phẩm) vẫn nằm ở trang sửa sản phẩm.', 'pl-tien-ich-tungleads' ); ?></p>
	<?php
}
