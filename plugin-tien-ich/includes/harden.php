<?php
/**
 * BẢO MẬT CƠ BẢN (v1.6.0) — 3 đường bot dò tự động trên MỌI site WordPress.
 *
 *  1. `users_rest` — chặn `/wp-json/wp/v2/users` với KHÁCH. Endpoint này trả về
 *     `{"id":1,"slug":"admin",…}` ⇒ bot có ngay danh sách tài khoản THẬT rồi brute-force đúng tên đăng
 *     nhập. Đo 2026-10-12 trên thacotaihanoi.vn: `curl /wp-json/wp/v2/users` = **200** + lộ `"slug":"admin"`.
 *  2. `xmlrpc` — tắt `xmlrpc.php`. XML-RPC cho phép **1 request thử nhiều tài khoản/mật khẩu**
 *     (khuếch đại brute-force) và pingback bị lợi dụng để DDoS. Site này không dùng app remote publish /
 *     Jetpack ⇒ tắt là an toàn. Đo 2026-10-12: `curl -I /xmlrpc.php` → **405** = đang BẬT.
 *  3. `author` — chặn liệt kê user qua `/author/<slug>/` + `?author=1` (MẶC ĐỊNH TẮT vì có site muốn giữ
 *     trang tác giả cho SEO). Đo: `/?author=1` → **301** sang `/author/admin/`.
 *
 * Vì sao để ở PLUGIN: đây là HÀNH VI + CẤU HÌNH (giống `includes/login-path.php`), theme chỉ trình bày.
 * Theme cha `tungleads-theme` có chủ đích **KHÔNG** gửi security header / không tắt XML-RPC
 * (xem `src/Features/Security.php`) — phần đó là việc của hosting/security plugin.
 *
 * CÒN LẠI Ở TẦNG HOSTING (plugin không làm được) — danh sách + snippet copy được:
 * `docs/prod-hardening.md` (gốc monorepo): security header (HSTS/X-Content-Type-Options/Referrer-Policy…)
 * · chặn `readme.html` · rate-limit `/wp-login.php` · bật page cache + minify CSS/JS của LiteSpeed.
 *
 * @package TL\Utilities
 */

defined( 'ABSPATH' ) || exit;

const TLPI_HARDEN_OPTION = 'tlpi_harden';

/**
 * Giá trị mặc định. Công tắc CHÍNH (`on`) mặc định TẮT — bật là hành động có chủ đích của quản trị,
 * giống mọi mô-đun khác của plugin (2FA · đường dẫn đăng nhập · mục lục). 3 mục con mặc định BẬT
 * để bật công tắc chính là đã có tác dụng ngay.
 *
 * @return array{on:string,users_rest:string,xmlrpc:string,author:string}
 */
function tlpi_harden_defaults(): array {
	return array(
		'on'         => '',
		'users_rest' => '1',
		'xmlrpc'     => '1',
		'author'     => '',
	);
}

/**
 * Cấu hình đang dùng (đã trộn mặc định).
 *
 * @return array{on:string,users_rest:string,xmlrpc:string,author:string}
 */
function tlpi_harden(): array {
	$saved = tlpi_option( TLPI_HARDEN_OPTION, 'tlthn_harden', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$out   = tlpi_harden_defaults();

	foreach ( $out as $key => $default ) {
		if ( array_key_exists( $key, $saved ) ) {
			$out[ $key ] = is_scalar( $saved[ $key ] ) ? (string) $saved[ $key ] : '';
		}
	}

	return $out;
}

/** Mô-đun bảo mật cơ bản có đang bật? (công tắc chính) */
function tlpi_harden_active(): bool {
	return ! empty( tlpi_harden()['on'] );
}

/**
 * 1 mục con có được bật không? (chỉ có tác dụng khi công tắc chính đã bật)
 *
 * @param string $key `users_rest` | `xmlrpc` | `author`.
 */
function tlpi_harden_on( string $key ): bool {
	$out = tlpi_harden();

	return ! empty( $out['on'] ) && ! empty( $out[ $key ] );
}

/**
 * Sanitize: cờ bật/tắt cho công tắc chính + 3 mục con (checkbox KHÔNG tick thì trình duyệt không gửi
 * khoá ⇒ phải tự đặt `''`, nếu không thì bật rồi không tắt được).
 *
 * @param mixed $value Giá trị từ form.
 * @return array{on:string,users_rest:string,xmlrpc:string,author:string}
 */
function tlpi_harden_sanitize( $value ): array {
	$out   = tlpi_harden_defaults();
	$value = is_array( $value ) ? $value : array();

	foreach ( array_keys( $out ) as $tlpi_key ) {
		$out[ $tlpi_key ] = empty( $value[ $tlpi_key ] ) ? '' : '1';
	}

	return $out;
}

/* ============================ 1. CHẶN DÒ USER QUA REST ============================ */

/**
 * Bỏ 2 route `/wp/v2/users` với KHÁCH (người đã đăng nhập vẫn dùng bình thường — bộ chọn tác giả trong
 * trình soạn thảo không bị ảnh hưởng).
 */
add_filter(
	'rest_endpoints',
	static function ( $endpoints ) {
		if ( ! is_array( $endpoints ) || is_user_logged_in() || ! tlpi_harden_on( 'users_rest' ) ) {
			return $endpoints;
		}

		unset( $endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );

		return $endpoints;
	}
);

/* ============================ 2. TẮT XML-RPC ============================ */

/**
 * Chặn ngay khi request đi vào `xmlrpc.php`: hằng `XMLRPC_REQUEST` được core định nghĩa trong
 * `xmlrpc.php` **TRƯỚC** khi nạp `wp-load.php` ⇒ đã có giá trị tại `plugins_loaded`.
 * Trả 403 + không cache (bot không nhận thêm thông tin gì về site).
 */
add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! tlpi_harden_on( 'xmlrpc' ) || ! defined( 'XMLRPC_REQUEST' ) || ! XMLRPC_REQUEST ) {
			return;
		}

		status_header( 403 );
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo 'XML-RPC services are disabled on this site.'; // Chuỗi cố định cho máy đọc — không cần i18n.
		exit;
	},
	1
);

/** Gỡ dấu vết XML-RPC ở `wp_head` (EditURI `rsd_link` trỏ thẳng tới `xmlrpc.php`) + tắt thêm ở filter core. */
add_action(
	'init',
	static function (): void {
		if ( ! tlpi_harden_on( 'xmlrpc' ) ) {
			return;
		}

		remove_action( 'wp_head', 'rsd_link' );
		remove_action( 'wp_head', 'wlwmanifest_link' );
		add_filter( 'xmlrpc_enabled', '__return_false' );
	},
	5
);

/** Gỡ header `X-Pingback` (mời gọi pingback spam / DDoS). */
add_filter(
	'wp_headers',
	static function ( $headers ) {
		if ( is_array( $headers ) && tlpi_harden_on( 'xmlrpc' ) ) {
			unset( $headers['X-Pingback'] );
		}

		return $headers;
	}
);

/* ============================ 3. CHẶN LIỆT KÊ USER QUA /author/ ============================ */

/**
 * `?author=1` và `/author/<slug>/` trả về 404 cho KHÁCH (người đã đăng nhập vẫn xem được).
 *
 * `$wp_query->set_404()` đặt cờ `is_404()` TRƯỚC khi template-loader chọn file ⇒ theme vẫn in đúng
 * trang 404 của mình (không phải thêm template).
 */
add_action(
	'template_redirect',
	static function (): void {
		if ( ! tlpi_harden_on( 'author' ) || is_user_logged_in() || is_admin() || wp_doing_ajax() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ ĐỌC để chặn, không đổi dữ liệu.
		$tlpi_probe = isset( $_GET['author'] );

		if ( ! is_author() && ! $tlpi_probe ) {
			return;
		}

		global $wp_query;
		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	},
	0
);

/* ============================ GIAO DIỆN SETTINGS ============================ */

/** Mục “Bảo mật cơ bản” trong tab Bảo mật của Settings → PL Tiện Ích. */
function tlpi_harden_settings_ui(): void {
	$o = tlpi_harden();
	?>
	<hr style="margin:28px 0 0;">
	<h2><?php esc_html_e( 'Bảo mật cơ bản (bot dò tự động)', 'pl-tien-ich-tungleads' ); ?></h2>
	<p class="description">
		<?php esc_html_e( 'Ba đường mà bot quét MỌI site WordPress dùng để lấy thông tin trước khi dò mật khẩu: danh sách tài khoản qua REST API, XML-RPC (thử nhiều tài khoản trong 1 request), và trang tác giả. Bật ở đây là khoá ngay, không cần sửa file hay .htaccess.', 'pl-tien-ich-tungleads' ); ?>
	</p>

	<label style="display:flex;align-items:center;gap:8px;font-weight:600;margin:10px 0 0;">
		<input type="checkbox" name="<?php echo esc_attr( TLPI_HARDEN_OPTION . '[on]' ); ?>" value="1" <?php checked( ! empty( $o['on'] ) ); ?>>
		<?php esc_html_e( 'Bật bảo mật cơ bản', 'pl-tien-ich-tungleads' ); ?>
	</label>

	<div style="margin:10px 0 0 4px;display:grid;gap:10px;">
		<label style="display:block;">
			<input type="checkbox" name="<?php echo esc_attr( TLPI_HARDEN_OPTION . '[users_rest]' ); ?>" value="1" <?php checked( ! empty( $o['users_rest'] ) ); ?>>
			<strong><?php esc_html_e( 'Chặn dò tài khoản qua REST API', 'pl-tien-ich-tungleads' ); ?></strong>
			<span class="description" style="display:block;margin-left:24px;">
				<?php esc_html_e( 'Khách truy cập /wp-json/wp/v2/users bị trả 404. Người đã đăng nhập không bị ảnh hưởng.', 'pl-tien-ich-tungleads' ); ?>
			</span>
		</label>
		<label style="display:block;">
			<input type="checkbox" name="<?php echo esc_attr( TLPI_HARDEN_OPTION . '[xmlrpc]' ); ?>" value="1" <?php checked( ! empty( $o['xmlrpc'] ) ); ?>>
			<strong><?php esc_html_e( 'Tắt XML-RPC (xmlrpc.php)', 'pl-tien-ich-tungleads' ); ?></strong>
			<span class="description" style="display:block;margin-left:24px;">
				<?php esc_html_e( 'Trả 403, gỡ header X-Pingback và thẻ EditURI. LƯU Ý: app điện thoại / phần mềm đăng bài từ xa dùng XML-RPC sẽ không kết nối được (WordPress 5.6 trở lên nên dùng Application Passwords hoặc API).', 'pl-tien-ich-tungleads' ); ?>
			</span>
		</label>
		<label style="display:block;">
			<input type="checkbox" name="<?php echo esc_attr( TLPI_HARDEN_OPTION . '[author]' ); ?>" value="1" <?php checked( ! empty( $o['author'] ) ); ?>>
			<strong><?php esc_html_e( 'Ẩn trang tác giả với khách', 'pl-tien-ich-tungleads' ); ?></strong>
			<span class="description" style="display:block;margin-left:24px;">
				<?php esc_html_e( 'Khách vào /author/… hoặc ?author=… nhận 404 (chặn dò tên đăng nhập). Chỉ bật nếu site KHÔNG cần trang tác giả cho SEO.', 'pl-tien-ich-tungleads' ); ?>
			</span>
		</label>
	</div>

	<p class="description" style="color:#b32d2e;margin-top:10px;">
		<?php esc_html_e( 'Phần còn lại phải làm ở tầng hosting (plugin không làm được): security header, chặn readme.html, giới hạn số lần đăng nhập sai, bật page cache + minify CSS/JS của LiteSpeed — xem docs/prod-hardening.md trong repo.', 'pl-tien-ich-tungleads' ); ?>
	</p>
	<?php
}
