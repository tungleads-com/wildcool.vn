<?php
/**
 * Form "Tư vấn & Báo giá" — cấu hình trong admin kiểu Contact Form 7 (v1.3.0).
 *
 * - Option `tlpi_form`: tiêu đề · danh sách trường (thêm/xoá/kéo thả, loại, nhãn, bắt buộc, danh sách chọn) · chữ nút ·
 *   thông báo · mẫu email (tag dạng `[ten_truong]`) · lưu khách vào "Khách hỏi giá".
 * - Theme gọi `tlpi_form_render()` để in form (theme lo giao diện qua tham số class); plugin lo dữ liệu + hành vi:
 *   kiểm tra, lưu CPT `tthn_lead`, gửi email (qua cấu hình SMTP ở includes/mail.php).
 * - KHÔNG dùng nonce: trang chủ bị cache (LiteSpeed) nên nonce trong HTML sẽ hết hạn → khách thật bị từ chối.
 *   Chống spam bằng ô bẫy (honeypot) + giới hạn 3 lượt / 10 phút / IP.
 *
 * @package PL_Tien_Ich_TungLeAds
 */

defined( 'ABSPATH' ) || exit;

const TLPI_FORM_OPTION = 'tlpi_form';

/**
 * Đầu số di động Việt Nam (3 số, bỏ số 0 đầu) — theo quy hoạch kho số sau đợt đổi 11→10 số (15/9/2018), còn hiệu lực 10/2026:
 * Viettel 32–39·86·96–98 | VinaPhone 81–85·88·91·94 | MobiFone 70·76–79·89·90·93 | Vietnamobile 52·56·58·92 |
 * Gmobile (Gtel) 59·99 | Itelecom 87 | Reddi 55. Có nhà mạng được cấp thêm đầu số ⇒ thêm bằng filter `tlpi_vn_mobile_prefixes`.
 */
function tlpi_vn_mobile_prefixes(): array {
	return (array) apply_filters(
		'tlpi_vn_mobile_prefixes',
		array( '32', '33', '34', '35', '36', '37', '38', '39', '86', '96', '97', '98', '81', '82', '83', '84', '85', '88', '91', '94', '70', '76', '77', '78', '79', '89', '90', '93', '52', '56', '58', '92', '59', '99', '87', '55' )
	);
}

/**
 * Số di động VN hợp lệ? Nhận 0xx… / 84xx… / +84xx… (cho phép dấu cách . - ( )); đúng 10 số dạng 0 + đầu số nhà mạng + 7 số.
 * Trả về số chuẩn hoá dạng 0xxxxxxxxx, hoặc '' nếu sai.
 */
function tlpi_vn_mobile_normalize( string $raw ): string {
	if ( ! preg_match( '/^[0-9+\s.\-()]+$/', $raw ) ) {
		return '';
	}
	$d = (string) preg_replace( '/\D/', '', $raw );
	if ( 0 === strpos( $d, '84' ) && 11 === strlen( $d ) ) {
		$d = '0' . substr( $d, 2 );
	}
	return 10 === strlen( $d ) && '0' === $d[0] && in_array( substr( $d, 1, 2 ), tlpi_vn_mobile_prefixes(), true ) ? $d : '';
}

/** Loại trường được phép. */
function tlpi_form_types(): array {
	return array(
		'text'     => __( 'Chữ (1 dòng)', 'pl-tien-ich-tungleads' ),
		'tel'      => __( 'Số điện thoại', 'pl-tien-ich-tungleads' ),
		'email'    => __( 'Email', 'pl-tien-ich-tungleads' ),
		'select'   => __( 'Danh sách chọn', 'pl-tien-ich-tungleads' ),
		'textarea' => __( 'Nhiều dòng', 'pl-tien-ich-tungleads' ),
	);
}

/** Cấu hình mặc định (= form đang chạy trước v1.3.0 nên nâng cấp plugin không đổi gì ở front end). */
function tlpi_form_defaults(): array {
	return array(
		'title'      => 'FORM TƯ VẤN & BÁO GIÁ',
		'button'     => 'Gửi yêu cầu tư vấn →',
		'success'    => 'Cảm ơn bạn! Chúng tôi sẽ liên hệ sớm.',
		'error'      => 'Chưa gửi được — vui lòng kiểm tra họ tên, số điện thoại (số di động Việt Nam 10 số) hoặc thử lại sau ít phút.',
		'save_lead'  => 1,
		'mail_to'    => '',
		'mail_subj'  => 'Khách hỏi giá: [name] — [phone] ([_site])',
		'mail_body'  => "Họ tên: [name]\nĐiện thoại: [phone]\nDòng xe quan tâm: [model]\n\nNội dung:\n[message]\n\n--\nGửi từ: [_url]",
		'fields'     => array(
			array(
				'key'         => 'name',
				'type'        => 'text',
				'label'       => 'Họ và tên',
				'placeholder' => 'Họ và tên',
				'required'    => 1,
				'options'     => '',
				'source'      => '',
			),
			array(
				'key'         => 'phone',
				'type'        => 'tel',
				'label'       => 'Số điện thoại',
				'placeholder' => 'Số điện thoại',
				'required'    => 1,
				'options'     => '',
				'source'      => '',
			),
			array(
				'key'         => 'model',
				'type'        => 'select',
				'label'       => 'Dòng xe quan tâm',
				'placeholder' => 'Chọn sản phẩm quan tâm?',
				'required'    => 0,
				'options'     => '',
				'source'      => 'product_cat',
			),
			array(
				'key'         => 'message',
				'type'        => 'textarea',
				'label'       => 'Nội dung yêu cầu thêm',
				'placeholder' => 'Nội dung yêu cầu thêm',
				'required'    => 0,
				'options'     => '',
				'source'      => '',
			),
		),
	);
}

/** Cấu hình đang dùng: chưa lưu bao giờ ⇒ mặc định; đã lưu ⇒ theo option (các khoá thiếu lấy mặc định). */
function tlpi_form(): array {
	$def   = tlpi_form_defaults();
	$saved = get_option( TLPI_FORM_OPTION, null );
	if ( ! is_array( $saved ) ) {
		return $def;
	}
	$out = array_merge( $def, $saved );
	if ( empty( $out['fields'] ) || ! is_array( $out['fields'] ) ) {
		$out['fields'] = $def['fields'];
	}
	return $out;
}

/** Làm sạch cấu hình khi lưu (Settings API). */
function tlpi_form_sanitize( $value ): array {
	if ( ! is_array( $value ) ) { // POST không có mục này (trang cũ/cache…) ⇒ giữ nguyên cấu hình đang lưu, không ghi đè bằng rỗng.
		$old = get_option( TLPI_FORM_OPTION, array() );
		return is_array( $old ) ? $old : array();
	}
	$def = tlpi_form_defaults();
	$in  = is_array( $value ) ? $value : array();

	$out = array(
		'title'     => sanitize_text_field( (string) ( $in['title'] ?? '' ) ),
		'button'    => sanitize_text_field( (string) ( $in['button'] ?? '' ) ),
		'success'   => sanitize_text_field( (string) ( $in['success'] ?? '' ) ),
		'error'     => sanitize_text_field( (string) ( $in['error'] ?? '' ) ),
		'save_lead' => empty( $in['save_lead'] ) ? 0 : 1,
		'mail_to'   => sanitize_text_field( (string) ( $in['mail_to'] ?? '' ) ),
		'mail_subj' => sanitize_text_field( (string) ( $in['mail_subj'] ?? '' ) ),
		'mail_body' => sanitize_textarea_field( (string) ( $in['mail_body'] ?? '' ) ),
		'fields'    => array(),
	);
	// Địa chỉ nhận: chỉ giữ email hợp lệ (nhiều địa chỉ cách nhau dấu phẩy).
	$out['mail_to'] = implode( ', ', array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', $out['mail_to'] ) ) ) ) );

	$types = array_keys( tlpi_form_types() );
	$seen  = array();
	$rows  = isset( $in['fields'] ) && is_array( $in['fields'] ) ? $in['fields'] : array();
	foreach ( $rows as $row ) {
		if ( ! is_array( $row ) ) {
			continue;
		}
		$key = trim( (string) preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) ( $row['key'] ?? '' ) ) ) );
		if ( '' === $key || isset( $seen[ $key ] ) || in_array( $key, array( 'action', 'website' ), true ) ) {
			continue;
		}
		$seen[ $key ] = true;
		$type         = in_array( $row['type'] ?? '', $types, true ) ? (string) $row['type'] : 'text';
		$out['fields'][] = array(
			'key'         => $key,
			'type'        => $type,
			'label'       => sanitize_text_field( (string) ( $row['label'] ?? '' ) ),
			'placeholder' => sanitize_text_field( (string) ( $row['placeholder'] ?? '' ) ),
			'required'    => empty( $row['required'] ) ? 0 : 1,
			'options'     => 'select' === $type ? sanitize_textarea_field( (string) ( $row['options'] ?? '' ) ) : '',
			'source'      => 'select' === $type && 'product_cat' === ( $row['source'] ?? '' ) ? 'product_cat' : '',
		);
		if ( count( $out['fields'] ) >= 20 ) {
			break;
		}
	}
	if ( ! $out['fields'] ) {
		$out['fields'] = $def['fields']; // không cho xoá sạch trường ⇒ giữ mặc định.
	}
	return $out;
}

/** Danh sách lựa chọn của 1 trường select: danh mục sản phẩm WooCommerce hoặc các dòng nhập tay. */
function tlpi_form_select_options( array $f ): array {
	static $memo = array(); // form in 2 lần/trang (cuối trang chủ + popup) ⇒ chỉ dựng danh sách 1 lần mỗi request.
	$mk = (string) ( $f['source'] ?? '' ) . '|' . (string) ( $f['options'] ?? '' );
	if ( isset( $memo[ $mk ] ) ) {
		return $memo[ $mk ];
	}
	return $memo[ $mk ] = tlpi_form_select_options_build( $f );
}

/** Dựng danh sách lựa chọn (không cache) — dùng qua `tlpi_form_select_options()`. */
function tlpi_form_select_options_build( array $f ): array {
	if ( 'product_cat' === ( $f['source'] ?? '' ) && taxonomy_exists( 'product_cat' ) ) {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'parent'     => 0,
				'exclude'    => array( (int) get_option( 'default_product_cat' ) ),
			)
		);
		return is_array( $terms ) ? array_values( array_map( static fn( $t ) => (string) $t->name, $terms ) ) : array();
	}
	return array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) ( $f['options'] ?? '' ) ) ) ) );
}

/** Icon "tờ phiếu" của tiêu đề form. */
function tlpi_form_icon( string $class ): string {
	return '<svg' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>';
}

/**
 * In form theo cấu hình. Theme truyền class để giữ giao diện của theme.
 *
 * @param array<string,mixed> $args status (ok|err) · pop (tên popup chứa form, vd consult|product; true = ẩn danh) · return (URL quay lại) ·
 *                                  note (ghi chú đi kèm, vd tên sản phẩm → tag [_note]) · intro_html (HTML tin cậy của theme,
 *                                  in dưới tiêu đề) · class · title_class · icon_class · btn_class · msg_class · hp_class.
 */
function tlpi_form_render( array $args = array() ): void {
	$cfg    = tlpi_form();
	$status = (string) ( $args['status'] ?? '' );
	$cls    = trim( 'tlpi-form ' . (string) ( $args['class'] ?? '' ) );
	?>
<form class="<?php echo esc_attr( $cls ); ?>" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<input type="hidden" name="action" value="tlpi_form">
	<?php if ( ! empty( $args['pop'] ) ) : ?>
		<input type="hidden" name="tlpi_pop" value="<?php echo esc_attr( true === $args['pop'] ? '1' : sanitize_key( (string) $args['pop'] ) ); ?>">
		<input type="hidden" name="tlpi_return" value="<?php echo esc_url( (string) ( $args['return'] ?? '' ) ); ?>">
	<?php endif; ?>
	<?php if ( ! empty( $args['note'] ) ) : ?>
		<input type="hidden" name="tlpi_note" value="<?php echo esc_attr( (string) $args['note'] ); ?>">
	<?php endif; ?>
	<?php if ( '' !== $cfg['title'] ) : ?>
		<h3 class="<?php echo esc_attr( (string) ( $args['title_class'] ?? 'tlpi-form__title' ) ); ?>"><?php echo tlpi_form_icon( (string) ( $args['icon_class'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo esc_html( $cfg['title'] ); ?></h3>
	<?php endif; ?>
	<?php echo isset( $args['intro_html'] ) ? (string) $args['intro_html'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML do theme dựng và tự escape. ?>
	<?php
	foreach ( $cfg['fields'] as $f ) :
		$name  = 'tlpi_f[' . $f['key'] . ']';
		$ph    = '' !== $f['placeholder'] ? $f['placeholder'] : $f['label'];
		$req   = ! empty( $f['required'] ) ? ' required' : '';
		$label = '' !== $f['label'] ? $f['label'] : $ph;
		if ( 'textarea' === $f['type'] ) :
			?>
			<textarea name="<?php echo esc_attr( $name ); ?>" rows="4" maxlength="2000" placeholder="<?php echo esc_attr( $ph ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"<?php echo $req; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>></textarea>
		<?php elseif ( 'select' === $f['type'] ) : ?>
			<select name="<?php echo esc_attr( $name ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"<?php echo $req; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
				<option value=""><?php echo esc_html( $ph ); ?></option>
				<?php foreach ( tlpi_form_select_options( $f ) as $opt ) : ?>
					<option value="<?php echo esc_attr( $opt ); ?>"><?php echo esc_html( $opt ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php else : ?>
			<input type="<?php echo esc_attr( $f['type'] ); ?>" name="<?php echo esc_attr( $name ); ?>" maxlength="200" placeholder="<?php echo esc_attr( $ph ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"<?php echo $req; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?><?php echo 'tel' === $f['type'] ? ' autocomplete="tel" inputmode="tel" pattern="' . esc_attr( '(\+?84|0)[ .\-]?(' . implode( '|', tlpi_vn_mobile_prefixes() ) . ')[0-9 .\-]{7,10}' ) . '" title="' . esc_attr__( 'Nhập số di động Việt Nam 10 số, ví dụ 0912345678', 'pl-tien-ich-tungleads' ) . '"' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
		<?php endif; ?>
	<?php endforeach; ?>
	<?php // Ô bẫy chống bot: ẩn bằng CSS, người thật không điền. ?>
	<input class="<?php echo esc_attr( (string) ( $args['hp_class'] ?? 'tlpi-hp' ) ); ?>" type="text" name="tlpi_website" tabindex="-1" autocomplete="off" aria-hidden="true">
	<button class="<?php echo esc_attr( (string) ( $args['btn_class'] ?? 'tlpi-form__btn' ) ); ?>" type="submit"><?php echo esc_html( $cfg['button'] ); ?></button>
	<?php $msg = (string) ( $args['msg_class'] ?? 'tlpi-form__msg' ); ?>
	<?php if ( 'ok' === $status && '' !== $cfg['success'] ) : ?>
		<p class="<?php echo esc_attr( $msg . ' is-ok' ); ?>" role="status"><?php echo esc_html( $cfg['success'] ); ?></p>
	<?php elseif ( 'err' === $status && '' !== $cfg['error'] ) : ?>
		<p class="<?php echo esc_attr( $msg . ' is-err' ); ?>" role="alert"><?php echo esc_html( $cfg['error'] ); ?></p>
	<?php endif; ?>
</form>
	<?php
}

/** CPT riêng tư "Khách hỏi giá" (đổi chỗ từ theme sang plugin; giữ nguyên tên post type nên dữ liệu cũ còn). */
add_action(
	'init',
	static function (): void {
		register_post_type(
			'tthn_lead',
			array(
				'labels'              => array(
					'name'          => __( 'Khách hỏi giá', 'pl-tien-ich-tungleads' ),
					'singular_name' => __( 'Khách hỏi giá', 'pl-tien-ich-tungleads' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'menu_icon'           => 'dashicons-email-alt',
				'menu_position'       => 26,
				'supports'            => array( 'title', 'editor' ),
				'capability_type'     => 'post',
				// Lead có họ tên + SĐT khách ⇒ chỉ quản trị viên (manage_options) được xem/sửa/xoá; không tạo tay.
				'capabilities'        => array(
					'edit_posts'             => 'manage_options',
					'edit_others_posts'      => 'manage_options',
					'edit_private_posts'     => 'manage_options',
					'edit_published_posts'   => 'manage_options',
					'publish_posts'          => 'manage_options',
					'read_private_posts'     => 'manage_options',
					'delete_posts'           => 'manage_options',
					'delete_private_posts'   => 'manage_options',
					'delete_published_posts' => 'manage_options',
					'delete_others_posts'    => 'manage_options',
					'create_posts'           => 'do_not_allow',
				),
				'map_meta_cap'        => true,
				'exclude_from_search' => true,
			)
		);
	}
);

/** Thay tag `[ten]` trong mẫu email bằng dữ liệu khách nhập + tag hệ thống `[_site]` `[_url]` `[_date]` `[_ip]`. */
function tlpi_form_replace_tags( string $tpl, array $values, array $sys ): string {
	$map = array();
	foreach ( $values as $k => $v ) {
		$map[ '[' . $k . ']' ] = $v;
	}
	foreach ( $sys as $k => $v ) {
		$map[ '[_' . $k . ']' ] = $v;
	}
	return strtr( $tpl, $map );
}

/** Gửi form → kiểm tra → lưu khách → gửi email → quay lại trang cũ kèm `?quote=ok|err` (+ `tlpi_pop=1` nếu từ popup). */
function tlpi_form_submit(): void {
	$back = static function ( string $status ): void {
		$ret  = isset( $_POST['tlpi_return'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['tlpi_return'] ) ), '' ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- xem docblock đầu file.
		$args = array( 'quote' => $status );
		if ( ! empty( $_POST['tlpi_pop'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			$args['tlpi_pop'] = sanitize_key( wp_unslash( $_POST['tlpi_pop'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- giá trị = tên popup (consult|product) để chỉ đúng popup đó mở lại.
		}
		if ( '' !== $ret ) {
			wp_safe_redirect( add_query_arg( $args, $ret ) );
		} else {
			wp_safe_redirect( add_query_arg( $args, home_url( '/' ) ) . '#lien-he' );
		}
		exit;
	};

	// Ô bẫy: người thật không thấy/không điền; bot điền → giả vờ thành công, không lưu gì.
	if ( ! empty( $_POST['tlpi_website'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$back( 'ok' );
	}

	// Trusted proxies must restore the client IP at the web-server layer (e.g. mod_remoteip).
	// Never trust a client-supplied forwarding header to select the rate-limit bucket.
	$ip   = (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$key  = 'tthn_q_' . md5( $ip ); // lượt GỬI THÀNH CÔNG — giữ tên transient cũ để bộ đếm không bị reset khi nâng cấp.
	$fkey = 'tlpi_qf_' . md5( $ip ); // lượt BỊ TỪ CHỐI (sai SĐT, thiếu trường…): tối đa 10 / 10 phút / IP để bot không dò vô hạn.
	$n    = (int) get_transient( $key );
	$nf   = (int) get_transient( $fkey );
	if ( $n >= 3 || $nf >= 10 ) {
		$back( 'err' );
	}
	$fail = static function () use ( $fkey, $nf, $back ): void {
		set_transient( $fkey, $nf + 1, 10 * MINUTE_IN_SECONDS );
		$back( 'err' );
	};

	$cfg  = tlpi_form();
	$post = isset( $_POST['tlpi_f'] ) && is_array( $_POST['tlpi_f'] ) ? wp_unslash( $_POST['tlpi_f'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput
	$vals = array();
	foreach ( $cfg['fields'] as $f ) {
		$raw = isset( $post[ $f['key'] ] ) && is_string( $post[ $f['key'] ] ) ? $post[ $f['key'] ] : '';
		$v   = 'textarea' === $f['type'] ? substr( sanitize_textarea_field( $raw ), 0, 2000 ) : substr( sanitize_text_field( $raw ), 0, 200 );
		if ( ! empty( $f['required'] ) && '' === trim( $v ) ) {
			$fail();
		}
		if ( '' !== $v ) {
			if ( 'tel' === $f['type'] ) {
				$norm = tlpi_vn_mobile_normalize( $v ); // Chỉ nhận số di động VN có ĐẦU SỐ nhà mạng hợp lệ.
				if ( '' === $norm ) {
					$fail();
				}
				$v = $norm; // lưu + gửi mail dạng chuẩn 0xxxxxxxxx.
			} elseif ( 'email' === $f['type'] && ! is_email( $v ) ) {
				$fail();
			} elseif ( 'select' === $f['type'] && ! in_array( $v, tlpi_form_select_options( $f ), true ) ) {
				$fail();
			}
		}
		$vals[ $f['key'] ] = $v;
	}

	$ref = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$note = isset( $_POST['tlpi_note'] ) ? substr( sanitize_text_field( wp_unslash( $_POST['tlpi_note'] ) ), 0, 200 ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$sys  = array(
		'site' => (string) get_bloginfo( 'name' ),
		'url'  => $ref,
		'date' => wp_date( 'd/m/Y H:i' ),
		'ip'   => $ip,
		'note' => $note,
	);
	$body  = tlpi_form_replace_tags( (string) $cfg['mail_body'], $vals, $sys );
	if ( '' !== $note && false === strpos( (string) $cfg['mail_body'], '[_note]' ) ) {
		$body .= "\n\nGhi chú: " . $note; // Khách gửi từ popup trang sản phẩm: luôn kèm tên sản phẩm dù mẫu email không dùng [_note].
	}
	$subj  = tlpi_form_replace_tags( (string) $cfg['mail_subj'], $vals, $sys );
	$title = implode( ' — ', array_slice( array_values( array_filter( $vals, static fn( $x ) => '' !== trim( (string) $x ) ) ), 0, 2 ) );

	// Lưu TRƯỚC khi gửi mail để mail lỗi (hosting hay chặn) vẫn không mất khách.
	if ( ! empty( $cfg['save_lead'] ) ) {
		$id = wp_insert_post(
			array(
				'post_type'    => 'tthn_lead',
				'post_status'  => 'publish',
				'post_title'   => '' !== $title ? $title : $sys['date'],
				'post_content' => $body,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			$back( 'err' ); // không lưu được ⇒ báo lỗi thật, không trừ lượt.
		}
	}
	set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

	// Email lỗi không chặn khách: lead đã được lưu ở trên. Người nhận: ô "Gửi đến" của form → email thông báo chung → admin.
	$to      = '' !== $cfg['mail_to'] ? $cfg['mail_to'] : tlpi_notify_to();
	$headers = array();
	foreach ( $cfg['fields'] as $f ) { // Reply-To = email khách (nếu form có trường email) để bấm "Trả lời" là gửi cho khách.
		if ( 'email' === $f['type'] && is_email( $vals[ $f['key'] ] ?? '' ) ) {
			$headers[] = 'Reply-To: ' . $vals[ $f['key'] ];
			break;
		}
	}
	wp_mail( $to, '' !== $subj ? $subj : '[' . $sys['site'] . '] Khách hỏi giá', $body, $headers );

	$back( 'ok' );
}
add_action( 'admin_post_nopriv_tlpi_form', 'tlpi_form_submit' );
add_action( 'admin_post_tlpi_form', 'tlpi_form_submit' );

/** Phần giao diện admin của tab "Form tư vấn" (nằm trong form Settings chung). */
function tlpi_form_settings_ui(): void {
	$cfg   = tlpi_form();
	$types = tlpi_form_types();
	$opt   = TLPI_FORM_OPTION;

	$row = static function ( $i, array $f ) use ( $types, $opt ): void {
		$n = $opt . '[fields][' . $i . ']';
		?>
		<div class="tlpi-frow">
			<span class="tlpi-frow__handle" title="<?php esc_attr_e( 'Kéo để đổi thứ tự', 'pl-tien-ich-tungleads' ); ?>">⋮⋮</span>
			<div class="tlpi-frow__main">
				<input type="text" class="code" name="<?php echo esc_attr( $n . '[key]' ); ?>" value="<?php echo esc_attr( $f['key'] ); ?>" placeholder="<?php esc_attr_e( 'tên_trường (a-z, 0-9, _)', 'pl-tien-ich-tungleads' ); ?>" title="<?php esc_attr_e( 'Tên dùng làm tag [ten] trong mẫu email', 'pl-tien-ich-tungleads' ); ?>">
				<select name="<?php echo esc_attr( $n . '[type]' ); ?>" class="tlpi-frow__type">
					<?php foreach ( $types as $tk => $tl ) : ?>
						<option value="<?php echo esc_attr( $tk ); ?>"<?php selected( $f['type'], $tk ); ?>><?php echo esc_html( $tl ); ?></option>
					<?php endforeach; ?>
				</select>
				<input type="text" name="<?php echo esc_attr( $n . '[label]' ); ?>" value="<?php echo esc_attr( $f['label'] ); ?>" placeholder="<?php esc_attr_e( 'Nhãn (đọc cho người khiếm thị)', 'pl-tien-ich-tungleads' ); ?>">
				<input type="text" name="<?php echo esc_attr( $n . '[placeholder]' ); ?>" value="<?php echo esc_attr( $f['placeholder'] ); ?>" placeholder="<?php esc_attr_e( 'Chữ gợi ý trong ô', 'pl-tien-ich-tungleads' ); ?>">
				<label class="tlpi-frow__req"><input type="checkbox" name="<?php echo esc_attr( $n . '[required]' ); ?>" value="1" <?php checked( ! empty( $f['required'] ) ); ?>> <?php esc_html_e( 'Bắt buộc', 'pl-tien-ich-tungleads' ); ?></label>
				<div class="tlpi-frow__sel">
					<label><input type="checkbox" name="<?php echo esc_attr( $n . '[source]' ); ?>" value="product_cat" <?php checked( 'product_cat' === ( $f['source'] ?? '' ) ); ?>> <?php esc_html_e( 'Lấy danh sách từ Danh mục sản phẩm WooCommerce', 'pl-tien-ich-tungleads' ); ?></label>
					<textarea name="<?php echo esc_attr( $n . '[options]' ); ?>" rows="3" placeholder="<?php esc_attr_e( 'Hoặc nhập các lựa chọn, mỗi dòng 1 mục', 'pl-tien-ich-tungleads' ); ?>"><?php echo esc_textarea( (string) $f['options'] ); ?></textarea>
				</div>
			</div>
			<button type="button" class="button-link tlpi-frow__remove" aria-label="<?php esc_attr_e( 'Xoá trường', 'pl-tien-ich-tungleads' ); ?>">&times;</button>
		</div>
		<?php
	};
	?>
	<h2><?php esc_html_e( 'Form tư vấn & báo giá', 'pl-tien-ich-tungleads' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Form hiện ở cuối trang chủ và trong popup “Đăng ký tư vấn” (mọi link #popup-tu-van). Sửa trường, chữ nút, thông báo và mẫu email như Contact Form 7.', 'pl-tien-ich-tungleads' ); ?></p>

	<table class="form-table" role="presentation">
		<tr><th><label for="tlpi-f-title"><?php esc_html_e( 'Tiêu đề form', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-f-title" type="text" class="regular-text" name="<?php echo esc_attr( $opt . '[title]' ); ?>" value="<?php echo esc_attr( $cfg['title'] ); ?>"> <span class="description"><?php esc_html_e( 'Để trống = không hiện tiêu đề.', 'pl-tien-ich-tungleads' ); ?></span></td></tr>
		<tr><th><label for="tlpi-f-button"><?php esc_html_e( 'Chữ nút gửi', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-f-button" type="text" class="regular-text" name="<?php echo esc_attr( $opt . '[button]' ); ?>" value="<?php echo esc_attr( $cfg['button'] ); ?>"></td></tr>
		<tr><th><label for="tlpi-f-success"><?php esc_html_e( 'Thông báo khi gửi được', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-f-success" type="text" class="large-text" name="<?php echo esc_attr( $opt . '[success]' ); ?>" value="<?php echo esc_attr( $cfg['success'] ); ?>"></td></tr>
		<tr><th><label for="tlpi-f-error"><?php esc_html_e( 'Thông báo khi lỗi', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-f-error" type="text" class="large-text" name="<?php echo esc_attr( $opt . '[error]' ); ?>" value="<?php echo esc_attr( $cfg['error'] ); ?>"></td></tr>
		<tr><th><?php esc_html_e( 'Lưu khách', 'pl-tien-ich-tungleads' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $opt . '[save_lead]' ); ?>" value="1" <?php checked( ! empty( $cfg['save_lead'] ) ); ?>> <?php esc_html_e( 'Lưu mỗi lượt gửi vào menu “Khách hỏi giá” (nên bật: mail lỗi vẫn không mất khách)', 'pl-tien-ich-tungleads' ); ?></label></td></tr>
	</table>

	<h3><?php esc_html_e( 'Các trường của form', 'pl-tien-ich-tungleads' ); ?></h3>
	<p class="description"><?php esc_html_e( 'Kéo thả để đổi thứ tự, bấm × để xoá. “tên_trường” dùng làm tag trong mẫu email, ví dụ trường có tên name thì dùng [name]. Loại “Số điện thoại” chỉ nhận số di động Việt Nam đúng đầu số nhà mạng (Viettel, VinaPhone, MobiFone, Vietnamobile, Gmobile, Itelecom, Reddi).', 'pl-tien-ich-tungleads' ); ?></p>
	<div class="tlpi-flist" data-opt="<?php echo esc_attr( $opt ); ?>">
		<?php foreach ( $cfg['fields'] as $i => $f ) { $row( $i, $f ); } ?>
	</div>
	<p><button type="button" class="button tlpi-fadd">+ <?php esc_html_e( 'Thêm trường', 'pl-tien-ich-tungleads' ); ?></button></p>
	<template id="tlpi-frow-tpl">
		<?php $row( '__i__', array( 'key' => '', 'type' => 'text', 'label' => '', 'placeholder' => '', 'required' => 0, 'options' => '', 'source' => '' ) ); ?>
	</template>

	<h3><?php esc_html_e( 'Email gửi cho bạn khi có khách gửi form', 'pl-tien-ich-tungleads' ); ?></h3>
	<table class="form-table" role="presentation">
		<tr><th><label for="tlpi-f-to"><?php esc_html_e( 'Gửi đến', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-f-to" type="text" class="regular-text" name="<?php echo esc_attr( $opt . '[mail_to]' ); ?>" value="<?php echo esc_attr( $cfg['mail_to'] ); ?>" placeholder="<?php echo esc_attr( tlpi_notify_to() ); ?>">
				<p class="description"><?php esc_html_e( 'Nhiều địa chỉ cách nhau dấu phẩy. Để trống = dùng “Email nhận thông báo” ở tab Email.', 'pl-tien-ich-tungleads' ); ?></p></td></tr>
		<tr><th><label for="tlpi-f-subj"><?php esc_html_e( 'Tiêu đề email', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-f-subj" type="text" class="large-text" name="<?php echo esc_attr( $opt . '[mail_subj]' ); ?>" value="<?php echo esc_attr( $cfg['mail_subj'] ); ?>"></td></tr>
		<tr><th><label for="tlpi-f-body"><?php esc_html_e( 'Nội dung email', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><textarea id="tlpi-f-body" name="<?php echo esc_attr( $opt . '[mail_body]' ); ?>" rows="9" class="large-text code"><?php echo esc_textarea( $cfg['mail_body'] ); ?></textarea>
				<p class="description"><?php esc_html_e( 'Tag có thể dùng: [tên_trường] của từng trường ở trên · [_site] tên website · [_url] trang khách gửi · [_date] ngày giờ · [_ip] IP khách · [_note] ghi chú đi kèm (vd tên sản phẩm khi khách gửi từ trang sản phẩm).', 'pl-tien-ich-tungleads' ); ?></p></td></tr>
	</table>
	<?php
}
