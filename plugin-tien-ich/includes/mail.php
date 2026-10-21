<?php
/**
 * Cấu hình gửi email (v1.3.0): SMTP Google (Gmail / Google Workspace) + email nhận thông báo.
 *
 * - Option `tlpi_smtp`: bật/tắt · máy chủ · cổng · mã hoá · tài khoản · mật khẩu ỨNG DỤNG (lưu mã hoá sodium như mã 2FA) ·
 *   email/tên người gửi · email nhận thông báo (đơn hàng mới, form…) · nút "Gửi email thử".
 * - Áp cho MỌI email WordPress/WooCommerce/form (hook `phpmailer_init`), nên đơn hàng, quên mật khẩu, form… cùng đi qua SMTP.
 * - Hằng số `TLPI_SMTP_PASS` trong wp-config.php (nếu có) ưu tiên hơn mật khẩu nhập ở admin.
 *
 * @package PL_Tien_Ich_TungLeAds
 */

defined( 'ABSPATH' ) || exit;

const TLPI_SMTP_OPTION = 'tlpi_smtp';

/** Cấu hình SMTP đang lưu (mật khẩu ở dạng ĐÃ MÃ HOÁ — dùng `tlpi_smtp_pass()` để lấy bản rõ). */
function tlpi_smtp(): array {
	$def = array(
		'on'        => 0,
		'host'      => 'smtp.gmail.com',
		'port'      => 587,
		'secure'    => 'tls',
		'user'      => '',
		'pass'      => '',
		'from'      => '',
		'from_name' => '',
		'notify_to' => '',
	);
	$opt = get_option( TLPI_SMTP_OPTION, array() );
	return array_merge( $def, is_array( $opt ) ? $opt : array() );
}

/** Mật khẩu ứng dụng ở dạng rõ: hằng số wp-config trước, rồi option (giải mã). */
function tlpi_smtp_pass(): string {
	if ( defined( 'TLPI_SMTP_PASS' ) && '' !== (string) TLPI_SMTP_PASS ) {
		return (string) TLPI_SMTP_PASS;
	}
	$stored = (string) tlpi_smtp()['pass'];
	return '' === $stored ? '' : tlpi_2fa_decrypt( $stored );
}

/** Email nhận thông báo (đơn hàng mới, form…): ô trong cấu hình → email quản trị của WordPress. */
function tlpi_notify_to(): string {
	$to = trim( (string) tlpi_smtp()['notify_to'] );
	return '' !== $to ? $to : (string) get_option( 'admin_email' );
}

/** Làm sạch khi lưu. Ô mật khẩu để trống = GIỮ mật khẩu đã lưu (admin không phải nhập lại mỗi lần). */
function tlpi_smtp_sanitize( $value ): array {
	$old = tlpi_smtp();
	if ( ! is_array( $value ) ) { // POST không có mục này ⇒ giữ nguyên cấu hình SMTP đang lưu (kể cả mật khẩu mã hoá).
		return $old;
	}
	$in = $value;

	$pass = trim( (string) ( $in['pass'] ?? '' ) );
	$pass = '' === $pass ? (string) $old['pass'] : tlpi_2fa_encrypt( (string) preg_replace( '/\s+/', '', $pass ) ); // mật khẩu ứng dụng Google hay có dấu cách → bỏ.

	$notify = implode( ', ', array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', (string) ( $in['notify_to'] ?? '' ) ) ) ) ) );

	return array(
		'on'        => empty( $in['on'] ) ? 0 : 1,
		'host'      => sanitize_text_field( (string) ( $in['host'] ?? 'smtp.gmail.com' ) ) ?: 'smtp.gmail.com',
		'port'      => max( 1, min( 65535, absint( $in['port'] ?? 587 ) ) ),
		'secure'    => in_array( (string) ( $in['secure'] ?? 'tls' ), array( 'tls', 'ssl', '' ), true ) ? (string) ( $in['secure'] ?? 'tls' ) : 'tls',
		'user'      => sanitize_email( (string) ( $in['user'] ?? '' ) ),
		'pass'      => $pass,
		'from'      => sanitize_email( (string) ( $in['from'] ?? '' ) ),
		'from_name' => sanitize_text_field( (string) ( $in['from_name'] ?? '' ) ),
		'notify_to' => $notify,
	);
}

/** Dùng SMTP khi đã bật và đủ máy chủ + tài khoản + mật khẩu. */
function tlpi_smtp_ready(): bool {
	$c = tlpi_smtp();
	return ! empty( $c['on'] ) && '' !== $c['host'] && '' !== $c['user'] && '' !== tlpi_smtp_pass();
}

add_action(
	'phpmailer_init',
	static function ( $phpmailer ): void {
		if ( ! tlpi_smtp_ready() ) {
			return;
		}
		$c                   = tlpi_smtp();
		$phpmailer->isSMTP();
		$phpmailer->Host     = $c['host'];
		$phpmailer->Port     = (int) $c['port'];
		$phpmailer->SMTPAuth = true;
		$phpmailer->Username = $c['user'];
		$phpmailer->Password = tlpi_smtp_pass();
		$phpmailer->SMTPSecure  = $c['secure'];
		$phpmailer->SMTPAutoTLS = '' !== $c['secure'];
		// Gmail chỉ cho gửi From = chính tài khoản (hoặc alias đã khai báo trong Gmail) → mặc định dùng tài khoản.
		$from = is_email( $c['from'] ) ? $c['from'] : $c['user'];
		$phpmailer->setFrom( $from, '' !== $c['from_name'] ? $c['from_name'] : (string) get_bloginfo( 'name' ), false );
		$phpmailer->Sender = $c['user'];
	}
);

// Tên + địa chỉ người gửi cho mọi email (kể cả khi chưa bật SMTP, nếu admin đã điền).
add_filter(
	'wp_mail_from_name',
	static function ( $name ) {
		$c = tlpi_smtp();
		return '' !== $c['from_name'] ? $c['from_name'] : $name;
	}
);
add_filter(
	'wp_mail_from',
	static function ( $email ) {
		$c = tlpi_smtp();
		if ( tlpi_smtp_ready() ) {
			return is_email( $c['from'] ) ? $c['from'] : $c['user'];
		}
		return is_email( $c['from'] ) ? $c['from'] : $email;
	}
);

// WooCommerce: email "Đơn hàng mới" gửi cho admin → nếu có "Email nhận thông báo" thì dùng nó (kể cả đơn nhanh).
add_filter(
	'woocommerce_email_recipient_new_order',
	static function ( $recipient ) {
		$to = trim( (string) tlpi_smtp()['notify_to'] );
		return '' !== $to ? $to : $recipient;
	}
);

/** AJAX "Gửi email thử" (dùng cấu hình ĐÃ LƯU) — trả lỗi thật của SMTP nếu có. */
add_action(
	'wp_ajax_tlpi_smtp_test',
	static function (): void {
		check_ajax_referer( 'tlpi_smtp_test', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Không đủ quyền.', 403 );
		}
		$to = sanitize_email( (string) wp_unslash( $_POST['to'] ?? '' ) );
		if ( ! is_email( $to ) ) {
			wp_send_json_error( 'Email nhận thử không hợp lệ.' );
		}
		$err = '';
		add_action(
			'wp_mail_failed',
			static function ( $e ) use ( &$err ): void {
				$err = $e->get_error_message();
			}
		);
		$sent = wp_mail( $to, '[' . get_bloginfo( 'name' ) . '] Email thử cấu hình gửi thư', "Nếu bạn đọc được email này, cấu hình gửi thư đã hoạt động.\n\nGửi lúc: " . wp_date( 'd/m/Y H:i:s' ) . "\nQua: " . ( tlpi_smtp_ready() ? 'SMTP ' . tlpi_smtp()['host'] : 'wp_mail mặc định của hosting (SMTP chưa bật)' ) );
		if ( $sent ) {
			wp_send_json_success( 'Đã gửi. Kiểm tra hộp thư (kể cả Spam) của ' . $to . '.' );
		}
		wp_send_json_error( '' !== $err ? $err : 'Gửi thất bại (không có chi tiết từ máy chủ).' );
	}
);

/** Phần giao diện admin của tab "Email" (nằm trong form Settings chung). */
function tlpi_mail_settings_ui(): void {
	$c   = tlpi_smtp();
	$opt = TLPI_SMTP_OPTION;
	?>
	<h2><?php esc_html_e( 'Gửi email qua SMTP Google', 'pl-tien-ich-tungleads' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Hosting thường chặn / đẩy vào Spam email gửi trực tiếp. Gửi qua Gmail (hoặc Google Workspace) giúp email đơn hàng, form tư vấn, quên mật khẩu… tới hộp thư ổn định. Áp dụng cho MỌI email của website.', 'pl-tien-ich-tungleads' ); ?>
	</p>
	<table class="form-table" role="presentation">
		<tr><th><?php esc_html_e( 'Bật SMTP', 'pl-tien-ich-tungleads' ); ?></th>
			<td><label><input type="checkbox" name="<?php echo esc_attr( $opt . '[on]' ); ?>" value="1" <?php checked( ! empty( $c['on'] ) ); ?>> <?php esc_html_e( 'Gửi email qua SMTP bên dưới', 'pl-tien-ich-tungleads' ); ?></label></td></tr>
		<tr><th><label for="tlpi-smtp-host"><?php esc_html_e( 'Máy chủ SMTP', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-smtp-host" type="text" class="regular-text code" name="<?php echo esc_attr( $opt . '[host]' ); ?>" value="<?php echo esc_attr( $c['host'] ); ?>">
				<span class="description"><?php esc_html_e( 'Google: smtp.gmail.com', 'pl-tien-ich-tungleads' ); ?></span></td></tr>
		<tr><th><label for="tlpi-smtp-port"><?php esc_html_e( 'Cổng + Mã hoá', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-smtp-port" type="number" min="1" max="65535" style="width:90px" name="<?php echo esc_attr( $opt . '[port]' ); ?>" value="<?php echo esc_attr( (string) $c['port'] ); ?>">
				<select name="<?php echo esc_attr( $opt . '[secure]' ); ?>">
					<option value="tls"<?php selected( $c['secure'], 'tls' ); ?>>TLS (STARTTLS)</option>
					<option value="ssl"<?php selected( $c['secure'], 'ssl' ); ?>>SSL</option>
					<option value=""<?php selected( $c['secure'], '' ); ?>><?php esc_html_e( 'Không mã hoá', 'pl-tien-ich-tungleads' ); ?></option>
				</select>
				<span class="description"><?php esc_html_e( 'Google: 587 + TLS (hoặc 465 + SSL).', 'pl-tien-ich-tungleads' ); ?></span></td></tr>
		<tr><th><label for="tlpi-smtp-user"><?php esc_html_e( 'Tài khoản Gmail', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-smtp-user" type="email" class="regular-text" name="<?php echo esc_attr( $opt . '[user]' ); ?>" value="<?php echo esc_attr( $c['user'] ); ?>" placeholder="ten@gmail.com" autocomplete="off"></td></tr>
		<tr><th><label for="tlpi-smtp-pass"><?php esc_html_e( 'Mật khẩu ứng dụng', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td>
				<?php
				$has = '' !== (string) $c['pass'] || ( defined( 'TLPI_SMTP_PASS' ) && '' !== (string) TLPI_SMTP_PASS );
				if ( '' !== (string) $c['pass'] && '' === tlpi_smtp_pass() ) : // đã lưu nhưng giải mã ra rỗng (đổi salt / chuyển site) ⇒ SMTP đang âm thầm KHÔNG chạy.
					?>
					<p style="color:#b32d2e;font-weight:600;margin:0 0 6px;"><?php esc_html_e( '⚠ Mật khẩu đã lưu không giải mã được (có thể do đổi khoá bảo mật / chuyển website). SMTP đang KHÔNG hoạt động — hãy nhập lại mật khẩu ứng dụng và Lưu.', 'pl-tien-ich-tungleads' ); ?></p>
				<?php endif; ?>
				<input id="tlpi-smtp-pass" type="password" class="regular-text" name="<?php echo esc_attr( $opt . '[pass]' ); ?>" value="" placeholder="<?php echo $has ? esc_attr__( '•••••• đã lưu — để trống để giữ nguyên', 'pl-tien-ich-tungleads' ) : esc_attr__( 'xxxx xxxx xxxx xxxx', 'pl-tien-ich-tungleads' ); ?>" autocomplete="new-password">
				<p class="description">
					<?php esc_html_e( 'KHÔNG dùng mật khẩu Gmail thường. Bật “Xác minh 2 bước” cho tài khoản Google rồi tạo “Mật khẩu ứng dụng” (myaccount.google.com → Bảo mật → Mật khẩu ứng dụng), dán mã 16 ký tự vào đây. Mật khẩu được lưu MÃ HOÁ. Hoặc khai báo hằng số TLPI_SMTP_PASS trong wp-config.php (ưu tiên hơn).', 'pl-tien-ich-tungleads' ); ?>
				</p></td></tr>
		<tr><th><label for="tlpi-smtp-from"><?php esc_html_e( 'Email người gửi (From)', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-smtp-from" type="email" class="regular-text" name="<?php echo esc_attr( $opt . '[from]' ); ?>" value="<?php echo esc_attr( $c['from'] ); ?>" placeholder="<?php esc_attr_e( 'Để trống = dùng tài khoản Gmail ở trên', 'pl-tien-ich-tungleads' ); ?>">
				<p class="description"><?php esc_html_e( 'Gmail chỉ cho phép gửi bằng chính tài khoản hoặc alias đã khai báo trong Gmail; địa chỉ khác sẽ bị Google đổi lại.', 'pl-tien-ich-tungleads' ); ?></p></td></tr>
		<tr><th><label for="tlpi-smtp-fname"><?php esc_html_e( 'Tên người gửi', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-smtp-fname" type="text" class="regular-text" name="<?php echo esc_attr( $opt . '[from_name]' ); ?>" value="<?php echo esc_attr( $c['from_name'] ); ?>" placeholder="<?php echo esc_attr( (string) get_bloginfo( 'name' ) ); ?>"></td></tr>
	</table>

	<h2><?php esc_html_e( 'Email nhận thông báo', 'pl-tien-ich-tungleads' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr><th><label for="tlpi-smtp-notify"><?php esc_html_e( 'Gửi đến', 'pl-tien-ich-tungleads' ); ?></label></th>
			<td><input id="tlpi-smtp-notify" type="text" class="regular-text" name="<?php echo esc_attr( $opt . '[notify_to]' ); ?>" value="<?php echo esc_attr( $c['notify_to'] ); ?>" placeholder="<?php echo esc_attr( (string) get_option( 'admin_email' ) ); ?>">
				<p class="description"><?php esc_html_e( 'Nơi nhận email “Đơn hàng mới” của WooCommerce và email của form tư vấn (nếu form không đặt địa chỉ riêng). Nhiều địa chỉ cách nhau dấu phẩy. Để trống = email quản trị của WordPress.', 'pl-tien-ich-tungleads' ); ?></p></td></tr>
	</table>

	<h2><?php esc_html_e( 'Gửi email thử', 'pl-tien-ich-tungleads' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Bấm “Lưu thay đổi” trước, rồi gửi thử — nút này dùng cấu hình ĐÃ LƯU.', 'pl-tien-ich-tungleads' ); ?></p>
	<p>
		<input type="email" id="tlpi-smtp-test-to" class="regular-text" value="<?php echo esc_attr( (string) wp_get_current_user()->user_email ); ?>" placeholder="email@nhan-thu.com">
		<button type="button" class="button" id="tlpi-smtp-test" data-nonce="<?php echo esc_attr( wp_create_nonce( 'tlpi_smtp_test' ) ); ?>"><?php esc_html_e( 'Gửi email thử', 'pl-tien-ich-tungleads' ); ?></button>
		<span id="tlpi-smtp-test-result" style="margin-left:8px;font-weight:600;"></span>
	</p>
	<?php
}
