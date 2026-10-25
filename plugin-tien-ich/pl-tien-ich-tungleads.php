<?php
/**
 * Plugin Name:  PL Tiện Ích - TungLeAds
 * Description:  Tiện ích dùng chung cho nhiều website WordPress: 4 khối tracking (GTM · GA4 · Google Ads · Meta Pixel) · chèn mã tracking 3 vị trí (head/body/footer) · chế độ bảo trì · mục lục nội dung · ĐỔI ĐƯỜNG DẪN ĐĂNG NHẬP (ẩn wp-admin) · XÁC MINH 2 LỚP (app xác thực TOTP) · thông số sản phẩm (WooCommerce) · đặt hàng nhanh (WooCommerce). Cấu hình ở Settings → PL Tiện Ích.
 * Version:      1.6.1
 * Requires PHP: 8.2
 * Author:       Tùng Lê Ads
 * Author URI:   https://tungleads.com/
 *
 * @package TL\Utilities
 */

defined( 'ABSPATH' ) || exit;

/** Đường dẫn/URL plugin + version lấy từ header (dùng cho cache-busting asset). */
define( 'TLPI_FILE', __FILE__ );
define( 'TLPI_DIR', plugin_dir_path( __FILE__ ) );
define( 'TLPI_URL', plugin_dir_url( __FILE__ ) );
define( 'TLPI_VERSION', '1.6.1' );

/** TTHN8 — Mục lục nội dung (nút dọc + drawer): cấu hình ở Settings → PL Tiện Ích. */
require_once __DIR__ . '/includes/toc.php';

/** v1.1.0 — Đổi đường dẫn đăng nhập (bảo mật): cấu hình ở Settings → PL Tiện Ích. */
require_once __DIR__ . '/includes/login-path.php';

/** v1.2.0 — Xác minh 2 lớp bằng app xác thực (TOTP): quản lý ở Hồ sơ + Settings → PL Tiện Ích. */
require_once __DIR__ . '/includes/two-factor.php';

/** v1.6.0 — Bảo mật cơ bản (chặn dò user qua REST · tắt XML-RPC · ẩn trang tác giả): Settings → PL Tiện Ích. */
require_once __DIR__ . '/includes/harden.php';

/** TTHN3.14 — Lệnh WP-CLI `wp tlpi import-products`: nhập SP từ trang nguồn (chỉ nạp khi chạy WP-CLI). */
require_once __DIR__ . '/includes/import-products.php';

// Form tư vấn & báo giá cấu hình kiểu CF7 + SMTP Google / email nhận thông báo (v1.3.0).
require_once __DIR__ . '/includes/form.php';
require_once __DIR__ . '/includes/mail.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/spec.php';
/*
 * ---------------------------------------------------------------------------
 * TƯƠNG THÍCH NGƯỢC khi ĐỔI TIỀN TỐ (v1.0.0: `tlthn_` → `tlpi_`, tên plugin/thư mục mới).
 *
 * Site đã dùng bản cũ (option `tlthn_*` đã lưu) vẫn đọc được cấu hình cũ nhờ hàm dưới đây ⇒ nâng cấp
 * KHÔNG mất dữ liệu, không cần chạy script chuyển trước. Ghi/xoá luôn dùng TÊN MỚI ⇒ sau lần lưu
 * đầu tiên là dọn dần; muốn xoá hẳn option cũ thì chạy `docs/prod-migrate-plugin-prefix.php`.
 * GỠ hàm này khi mọi site đã chuyển hẳn.
 * ---------------------------------------------------------------------------
 */

/**
 * Đọc option theo TÊN MỚI, tự lùi về TÊN CŨ (`tlthn_*`) nếu site chưa chuyển.
 *
 * @param string $name     Tên option mới (`tlpi_*`).
 * @param string $legacy   Tên option cũ (`tlthn_*`).
 * @param mixed  $default  Giá trị mặc định khi CẢ HAI đều chưa có.
 * @return mixed
 */
function tlpi_option( string $name, string $legacy, $default = false ) {
	$value = get_option( $name, null );
	if ( null !== $value ) {
		return $value;
	}

	return get_option( $legacy, $default );
}


/*
 * ---------------------------------------------------------------------------
 * TRACKING (4 khối mặc định) — v0.6.0: 4 ID nay SỬA ĐƯỢC ở Settings → PL Tiện Ích.
 *
 * 4 hằng số dưới đây chỉ là GIÁ TRỊ MẶC ĐỊNH (ID đang chạy ở dự án hiện tại, chuyển từ Flatsome →
 * Advanced → Global HTML). Giá trị ĐANG DÙNG đọc từ option `tlpi_tracking_ids` (Settings → PL Tiện Ích → “ID
 * tracking”): CHƯA lưu bao giờ ⇒ dùng 4 hằng số này (giữ nguyên hành vi cũ); đã lưu rồi thì option
 * là chuẩn — **ô để trống = KHÔNG in khối đó**, bỏ tick “Bật” = không in khối nào.
 *
 * Lưu ý: MANG PLUGIN SANG WEBSITE KHÁC THÌ PHẢI ĐỔI 4 ID NÀY (nhập ở Settings, không cần sửa file) —
 *    nếu để ID của dự án cũ thì dữ liệu site mới sẽ chảy vào tài khoản GA/Ads/Pixel của dự án đó.
 * Lưu ý: Dán mã TRÙNG ở mục “Chèn mã tracking” bên dưới ⇒ BỊ ĐẾM ĐÔI (gỡ một trong hai chỗ).
 * Lưu ý: **Khi deploy lên site đang dùng:** 4 khối này sao y bản cũ nằm ở **Flatsome → Advanced → Global
 *    HTML** (hoặc chỗ khác) ⇒
 *    khi deploy phải GỠ 4 khối đó khỏi Flatsome CÙNG LÚC, không để cả hai chạy (đếm đôi).
 * Ghi chú: GTM thường đã chứa GA + Google Ads + Meta Pixel; nếu vậy thì để trống 3 ô kia, chỉ giữ GTM.
 * ID marketing là định danh công khai (đã lộ trong HTML trang), không phải secret.
 * ---------------------------------------------------------------------------
 */
const TLPI_GTM_ID   = '';
const TLPI_GA4_ID    = '';
const TLPI_GADS_ID   = '';
const TLPI_PIXEL_ID  = '';

/** Scripts trong <head> — mỗi khối chỉ in khi ID của nó KHÔNG trống (v0.6.0: ID nhập ở Settings). */
add_action(
	'wp_head',
	static function (): void {
		$tlpi_ids = tlpi_tracking_ids();
		if ( empty( $tlpi_ids['on'] ) ) {
			return;
		}

		if ( '' !== $tlpi_ids['gtm'] ) {
			?>
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?php echo esc_js( $tlpi_ids['gtm'] ); ?>');</script>
			<?php
		}

		if ( '' !== $tlpi_ids['ga4'] || '' !== $tlpi_ids['gads'] ) {
			?>
<!-- gtag (GA4 + Google Ads) -->
			<?php if ( '' !== $tlpi_ids['ga4'] ) : ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo esc_attr( $tlpi_ids['ga4'] ); ?>"></script>
			<?php endif; ?>
<script>
window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
			<?php if ( '' !== $tlpi_ids['ga4'] ) : ?>
gtag('config', '<?php echo esc_js( $tlpi_ids['ga4'] ); ?>');
			<?php endif; ?>
			<?php if ( '' !== $tlpi_ids['gads'] ) : ?>
gtag('config', '<?php echo esc_js( $tlpi_ids['gads'] ); ?>');
			<?php endif; ?>
</script>
			<?php
		}

		if ( '' !== $tlpi_ids['pixel'] ) {
			?>
<!-- Meta Pixel -->
<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '<?php echo esc_js( $tlpi_ids['pixel'] ); ?>');
fbq('track', 'PageView');
</script>
			<?php
		}
	},
	1
);

/** Fallback <noscript> ngay sau <body> — cũng theo ID đang nhập ở Settings. */
add_action(
	'wp_body_open',
	static function (): void {
		$tlpi_ids = tlpi_tracking_ids();
		if ( empty( $tlpi_ids['on'] ) ) {
			return;
		}

		if ( '' !== $tlpi_ids['gtm'] ) {
			echo "\n" . '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $tlpi_ids['gtm'] ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
		}
		if ( '' !== $tlpi_ids['pixel'] ) {
			echo "\n" . '<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=' . esc_attr( $tlpi_ids['pixel'] ) . '&ev=PageView&noscript=1" alt=""/></noscript>';
		}
		if ( '' !== $tlpi_ids['gtm'] || '' !== $tlpi_ids['pixel'] ) {
			echo "\n";
		}
	},
	1
);

/* ============================ 4 ID TRACKING (v0.6.0) ============================ */

const TLPI_TRACKING_IDS_OPTION = 'tlpi_tracking_ids';

/**
 * 4 ID tracking ĐANG DÙNG — nhập ở **Settings → PL Tiện Ích → “ID tracking”**.
 *
 * `get_option(..., null)`: CHƯA lưu bao giờ (null) ⇒ dùng 4 hằng số mặc định (đúng bằng hành vi cũ,
 * nên nâng cấp plugin không đổi gì trên site đang chạy). ĐÃ lưu rồi thì option là CHUẨN: ô để trống
 * nghĩa là **KHÔNG in khối đó** (không tự quay về mặc định — nếu không thì không tắt được khối nào).
 *
 * Dùng khi mang plugin sang website khác: đổi 4 ID ở Settings là xong, không cần sửa file.
 *
 * @return array{on:string,gtm:string,ga4:string,gads:string,pixel:string}
 */
function tlpi_tracking_ids(): array {
	$saved = tlpi_option( TLPI_TRACKING_IDS_OPTION, 'tlthn_tracking_ids', null );

	if ( is_array( $saved ) ) {
		$out = array(
			'on'    => empty( $saved['on'] ) ? '' : '1',
			'gtm'   => (string) ( $saved['gtm'] ?? '' ),
			'ga4'   => (string) ( $saved['ga4'] ?? '' ),
			'gads'  => (string) ( $saved['gads'] ?? '' ),
			'pixel' => (string) ( $saved['pixel'] ?? '' ),
		);
	} else {
		$out = array(
			'on'    => '1',
			'gtm'   => TLPI_GTM_ID,
			'ga4'   => TLPI_GA4_ID,
			'gads'  => TLPI_GADS_ID,
			'pixel' => TLPI_PIXEL_ID,
		);
	}

	/**
	 * Lọc 4 ID tracking (đổi bằng code mà không cần vào Settings).
	 *
	 * @param array<string,string> $out 4 ID đang dùng.
	 */
	return (array) apply_filters( 'tlpi_tracking_ids', $out );
}

/**
 * Sanitize 4 ID: chỉ giữ chữ HOA + số + `-` + `_` (đúng dạng `GTM-KCVHR8P`, `G-L37N4Q06LP`,
 * `AW-1234567890`, số pixel) — dán kèm dấu cách/ngoặc cũng tự sạch.
 *
 * @param mixed $value Giá trị từ form.
 * @return array{on:string,gtm:string,ga4:string,gads:string,pixel:string}
 */
function tlpi_sanitize_tracking_ids( $value ): array {
	$value = is_array( $value ) ? $value : array();
	$out   = array(
		'on'    => empty( $value['on'] ) ? '' : '1',
		'gtm'   => '',
		'ga4'   => '',
		'gads'  => '',
		'pixel' => '',
	);

	foreach ( array( 'gtm', 'ga4', 'gads', 'pixel' ) as $tlpi_key ) {
		$tlpi_raw = isset( $value[ $tlpi_key ] ) ? strtoupper( sanitize_text_field( (string) $value[ $tlpi_key ] ) ) : '';
		$out[ $tlpi_key ] = (string) preg_replace( '/[^A-Z0-9_-]/', '', $tlpi_raw );
	}

	return $out;
}


/*
 * ---------------------------------------------------------------------------
 * CHÈN MÃ TRACKING TÙY Ý — 3 VỊ TRÍ (Tùng yêu cầu 2026-09-16).
 * Sửa ở Settings → PL Tiện Ích, dán NGUYÊN mã nhà cung cấp cấp (kèm cả thẻ <script> nếu có):
 *   head   → ngay sau thẻ <head>      (hook `wp_head` prio 1 — sớm nhất có thể)
 *   body   → ngay sau thẻ mở <body>   (hook `wp_body_open` prio 1 — theme con + theme cha đều gọi)
 *   footer → cuối trang, trước </body> (hook `wp_footer` prio 99 — sau mọi script khác)
 * Lưu ý: Dán mã TRÙNG với 4 khối tracking sẵn có ở trên (GTM/GA4/Google Ads/Meta Pixel) thì số liệu
 *    sẽ BỊ ĐẾM ĐÔI ⇒ gỡ một trong hai chỗ (đúng cảnh báo ở đầu file).
 * ---------------------------------------------------------------------------
 */
const TLPI_TRACKING_OPTION = 'tlpi_tracking_code';

/**
 * Mã tracking đang lưu, luôn đủ 3 khoá `head` / `body` / `footer` (chuỗi, đã trim).
 *
 * @return array{head:string,body:string,footer:string}
 */
function tlpi_tracking_code(): array {
	$saved = tlpi_option( TLPI_TRACKING_OPTION, 'tlthn_tracking_code', array() );
	$out   = array(
		'head'   => '',
		'body'   => '',
		'footer' => '',
	);

	if ( is_array( $saved ) ) {
		foreach ( $out as $key => $unused ) {
			if ( isset( $saved[ $key ] ) && is_string( $saved[ $key ] ) ) {
				$out[ $key ] = trim( $saved[ $key ] );
			}
		}
	}

	return (array) apply_filters( 'tlpi_tracking_code', $out );
}

/**
 * Sanitize mã tracking khi lưu.
 *
 * Mã tracking LÀ code nên KHÔNG được lọc theo kiểu văn bản (lọc là hỏng mã), nhưng chỉ giữ nguyên
 * văn khi người lưu có quyền `unfiltered_html`. Thiếu quyền đó (VD quản trị viên trên multisite)
 * thì cho qua `wp_kses_post` ⇒ thẻ `<script>` bị bỏ, an toàn hơn là cho chèn JS tuỳ ý.
 *
 * @param mixed $value Giá trị từ form.
 * @return array{head:string,body:string,footer:string}
 */
function tlpi_sanitize_tracking_code( $value ): array {
	$out     = array(
		'head'   => '',
		'body'   => '',
		'footer' => '',
	);
	$can_raw = current_user_can( 'unfiltered_html' );

	if ( ! is_array( $value ) ) {
		return $out;
	}

	foreach ( $out as $key => $unused ) {
		$raw = isset( $value[ $key ] ) && is_string( $value[ $key ] ) ? trim( $value[ $key ] ) : '';
		if ( '' === $raw ) {
			continue;
		}
		$out[ $key ] = $can_raw ? $raw : wp_kses_post( $raw );
	}

	return $out;
}

/**
 * In mã của 1 vị trí (không in gì khi ô trống).
 *
 * @param string $position `head` | `body` | `footer`.
 */
function tlpi_print_tracking_code( string $position ): void {
	if ( is_admin() ) {
		return; // Không in trong wp-admin.
	}
	if ( defined( 'TLPI_IS_LOGIN' ) && TLPI_IS_LOGIN ) {
		return; // v1.1.0 — không đưa trang ĐĂNG NHẬP vào số liệu GA/Pixel.
	}

	$code = tlpi_tracking_code();
	if ( ! isset( $code[ $position ] ) || '' === $code[ $position ] ) {
		return;
	}

	echo "\n" . $code[ $position ] . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- mã do QUẢN TRỊ dán, in nguyên văn mới chạy được.
}

add_action( 'wp_head', static fn() => tlpi_print_tracking_code( 'head' ), 1 );
add_action( 'wp_body_open', static fn() => tlpi_print_tracking_code( 'body' ), 1 );
add_action( 'wp_footer', static fn() => tlpi_print_tracking_code( 'footer' ), 99 );

/*
 * ---------------------------------------------------------------------------
 * CHẾ ĐỘ BẢO TRÌ (v0.3.0) — bật/tắt ở Settings → PL Tiện Ích.
 *   • Khách CHƯA đăng nhập → thấy trang thông báo (nội dung tự nhập).
 *   • Người có quyền `manage_options` (lọc được qua `tlpi_maintenance_capability`)
 *     vẫn xem web BÌNH THƯỜNG ⇒ bật bảo trì rồi vẫn sửa nội dung được.
 *   • Trả **HTTP 503 + `Retry-After`** = đúng chuẩn cho bảo trì TẠM THỜI
 *     (Google giữ trang trong index, không đánh rớt) + `noindex` cho an toàn.
 *   • Chặn cache (`DONOTCACHEPAGE` — LiteSpeed đọc biến này) để không cache trang bảo trì.
 *   • BỎ QUA: `wp-admin`, AJAX, cron, WP-CLI, REST/JSON — nếu không sẽ làm hỏng trình
 *     soạn thảo (Gutenberg gọi `/wp-json/`) và các tác vụ nền.
 *   • Trang bảo trì là HTML + CSS nội tuyến, KHÔNG dùng CSS/JS của theme ⇒ vẫn hiện
 *     đúng kể cả khi theme đang lỗi hoặc đang nâng cấp.
 * ---------------------------------------------------------------------------
 */
const TLPI_MAINTENANCE_OPTION = 'tlpi_maintenance';

/**
 * Trạng thái bảo trì hiện tại.
 *
 * @return array{on:bool,message:string}
 */
function tlpi_maintenance(): array {
	$saved = tlpi_option( TLPI_MAINTENANCE_OPTION, 'tlthn_maintenance', array() );
	$out   = array(
		'on'      => false,
		'message' => '',
	);

	if ( is_array( $saved ) ) {
		$out['on']      = ! empty( $saved['on'] );
		$out['message'] = isset( $saved['message'] ) && is_string( $saved['message'] ) ? trim( $saved['message'] ) : '';
	}

	return (array) apply_filters( 'tlpi_maintenance', $out );
}

/**
 * Sanitize trạng thái bảo trì: `on` = cờ bật/tắt, `message` = HTML cơ bản (không cho script).
 *
 * @param mixed $value Giá trị từ form.
 * @return array{on:bool,message:string}
 */
function tlpi_sanitize_maintenance( $value ): array {
	$out = array(
		'on'      => false,
		'message' => '',
	);

	if ( ! is_array( $value ) ) {
		return $out;
	}

	$out['on']      = ! empty( $value['on'] );
	$out['message'] = isset( $value['message'] ) && is_string( $value['message'] ) ? wp_kses_post( trim( $value['message'] ) ) : '';

	return $out;
}

/**
 * Người đang xem có được BỎ QUA trang bảo trì không? (mặc định: quản trị viên)
 */
function tlpi_maintenance_bypass(): bool {
	$cap = (string) apply_filters( 'tlpi_maintenance_capability', 'manage_options' );

	return is_user_logged_in() && current_user_can( $cap );
}

/** Trang bảo trì độc lập (HTML + CSS nội tuyến). */
add_action(
	'template_redirect',
	static function (): void {
		$mt = tlpi_maintenance();
		if ( empty( $mt['on'] ) ) {
			return;
		}
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		if ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) {
			return;
		}
		if ( tlpi_maintenance_bypass() ) {
			return;
		}

		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		nocache_headers();
		status_header( 503 );
		header( 'Retry-After: 3600' );
		header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );

		$site = (string) get_bloginfo( 'name' );
		$msg  = '' !== $mt['message']
			? $mt['message']
			: '<p>' . esc_html__( 'Website đang được bảo trì để nâng cấp. Vui lòng quay lại sau ít phút.', 'pl-tien-ich-tungleads' ) . '</p>';
		?>
<!DOCTYPE html>
<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
<head>
<meta charset="<?php echo esc_attr( get_bloginfo( 'charset' ) ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?php echo esc_html( sprintf( /* translators: %s: tên site. */ __( 'Bảo trì — %s', 'pl-tien-ich-tungleads' ), $site ) ); ?></title>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;
	background:#f4f5f7;color:#26221e;
	font:16px/1.65 -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Arial,sans-serif}
.box{width:100%;max-width:620px;background:#fff;border-radius:16px;padding:40px 36px;text-align:center;
	box-shadow:0 10px 40px rgba(0,0,0,.08)}
.ic{width:64px;height:64px;margin:0 auto 18px;border-radius:50%;display:grid;place-items:center;
	background:#fdf1e3;color:#c8471f}
.ic svg{width:32px;height:32px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
h1{margin:0 0 6px;font-size:22px;line-height:1.3}
.msg{margin:14px 0 0;font-size:16.5px}
.msg p{margin:0 0 10px}
.msg p:last-child{margin-bottom:0}
.tam{margin:18px 0 0;font-size:14px;color:#6f6a63}
.adm{margin:22px 0 0;font-size:13px}
.adm a{color:#c8471f}
@media(max-width:480px){.box{padding:28px 20px}h1{font-size:19px}}
</style>
</head>
<body>
	<div class="box">
		<div class="ic" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14.7 6.3a4 4 0 0 0 5 5l-9 9a2.8 2.8 0 0 1-4-4z"/><path d="M14.7 6.3 17.6 3.4a4 4 0 0 1 3 4.9"/></svg></div>
		<h1><?php echo esc_html( $site ); ?></h1>
		<div class="msg"><?php echo $msg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- đã lọc bằng wp_kses_post khi lưu. ?></div>
		<p class="tam"><?php esc_html_e( 'Chúng tôi sẽ quay lại sớm nhất có thể — cảm ơn anh/chị đã chờ.', 'pl-tien-ich-tungleads' ); ?></p>
		<p class="adm"><a href="<?php echo esc_url( wp_login_url() ); ?>"><?php esc_html_e( 'Quản trị viên đăng nhập', 'pl-tien-ich-tungleads' ); ?></a></p>
	</div>
</body>
</html>
		<?php
		exit;
	},
	1
);



/*
 * ---------------------------------------------------------------------------
 * CPT / taxonomy / form site-specific — thêm vào đây khi cần, KHÔNG cho vào theme.
 * Nhớ flush rewrite rules khi kích hoạt plugin nếu có đăng ký rewrite.
 *
 * Ví dụ:
 * add_action( 'init', static function (): void {
 *     register_post_type( 'du_an', array( ... ) );
 * } );
 * ---------------------------------------------------------------------------
 */

/*
 * ---------------------------------------------------------------------------
 * Thông số kỹ thuật sản phẩm — tab riêng trong hộp "Dữ liệu sản phẩm" (admin).
 * Lưu vào post meta `_tlpi_spec_*` (+ `_tlpi_spec_extra` = thông số khác tuỳ ý). Hiển thị ngoài frontend: child theme (TTHN3.2).
 * ---------------------------------------------------------------------------
 */

/** Trường thông số MẶC ĐỊNH (key => nhãn) — dùng khi admin chưa chỉnh gì ở Settings → tab "Thông số SP". */
function tlpi_spec_defaults(): array {
	return array(
		'dim_overall'      => __( 'Kích thước tổng thể (DxRxC)', 'pl-tien-ich-tungleads' ),
		'size'             => __( 'Kích thước lọt lòng thùng (DxRxC)', 'pl-tien-ich-tungleads' ),
		'wheelbase'        => __( 'Chiều dài cơ sở', 'pl-tien-ich-tungleads' ),
		'ground_clearance' => __( 'Khoảng sáng gầm xe', 'pl-tien-ich-tungleads' ),
		'cabin_width'      => __( 'Kích thước Cabin (chiều rộng)', 'pl-tien-ich-tungleads' ),
		'payload'          => __( 'Khối lượng chở cho phép', 'pl-tien-ich-tungleads' ),
		'gross_weight'     => __( 'Khối lượng toàn bộ', 'pl-tien-ich-tungleads' ),
		'seats'            => __( 'Số chỗ ngồi', 'pl-tien-ich-tungleads' ),
		'engine'           => __( 'Động cơ', 'pl-tien-ich-tungleads' ),
		'warranty'         => __( 'Bảo hành', 'pl-tien-ich-tungleads' ),
	);
}

/**
 * Trường thông số đang dùng: key => [nhãn, kiểu] — theo cấu hình ở Settings → PL Tiện Ích → tab "Thông số SP"
 * (option `tlpi_spec_cfg`, xem includes/spec.php: đổi tên / xoá / thêm / kéo thả). Chưa cấu hình ⇒ 10 trường mặc định.
 * Xoá 1 trường chỉ ẩn nó đi — dữ liệu đã nhập ở từng sản phẩm (meta `_tlpi_spec_<key>`) VẪN CÒN, thêm lại đúng key là hiện lại.
 */
function tlpi_spec_fields(): array {
	$cfg = get_option( TLPI_SPEC_OPTION, null );
	if ( ! is_array( $cfg ) || ! isset( $cfg['fields'] ) || ! is_array( $cfg['fields'] ) ) {
		$list = tlpi_spec_defaults();
	} else {
		$list = array();
		foreach ( $cfg['fields'] as $f ) {
			if ( is_array( $f ) && ! empty( $f['key'] ) && '' !== trim( (string) ( $f['label'] ?? '' ) ) ) {
				$list[ (string) $f['key'] ] = array( (string) $f['label'], (string) ( $f['icon'] ?? '' ) );
			}
		}
	}
	$out = array();
	foreach ( $list as $key => $label ) { // [nhãn, kiểu, tên icon trong thư viện ('' = để theme chọn icon mặc định)]
		$out[ $key ] = is_array( $label ) ? array( $label[0], 'text', $label[1] ) : array( $label, 'text', '' );
	}
	return $out;
}

/** Thêm tab "Thông số kỹ thuật" vào Product Data. */
add_filter(
	'woocommerce_product_data_tabs',
	static function ( array $tabs ): array {
		$tabs['tlpi_spec'] = array(
			'label'    => __( 'Thông số kỹ thuật', 'pl-tien-ich-tungleads' ),
			'target'   => 'tlpi_spec_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 65,
		);
		return $tabs;
	}
);

/** Nội dung tab. */
add_action(
	'woocommerce_product_data_panels',
	static function (): void {
		echo '<div id="tlpi_spec_data" class="panel woocommerce_options_panel">';
		foreach ( tlpi_spec_fields() as $key => $def ) {
			list( $label, $type ) = $def;
			$args = array(
				'id'    => "_tlpi_spec_{$key}",
				'label' => $label,
			);
			if ( 'textarea' === $type ) {
				woocommerce_wp_textarea_input( $args );
			} else {
				woocommerce_wp_text_input( $args );
			}
		}
		tlpi_spec_extra_editor();
		echo '</div>';
	}
);

/**
 * Thông số KHÁC (thêm/sửa/xoá tuỳ ý theo từng sản phẩm) — meta `_tlpi_spec_extra` = mảng [ [label, value], … ].
 * JS gói gọn ngay tại đây (chỉ in ở màn hình sửa sản phẩm): nút "+ Thêm" nhân bản dòng mẫu, nút × xoá dòng.
 * Dòng có tên rỗng bị bỏ khi lưu; xoá hết dòng = xoá hết thông số khác.
 */
function tlpi_spec_extra_editor(): void {
	global $post;
	$rows = $post ? get_post_meta( $post->ID, '_tlpi_spec_extra', true ) : array();
	$rows = is_array( $rows ) ? $rows : array();

	$row = static function ( string $label, string $value ): string {
		return '<div class="tlpi-spec-extra__row">'
			. '<input type="text" name="_tlpi_spec_extra_label[]" placeholder="' . esc_attr__( 'Tên thông số (VD: Dung tích bình nhiên liệu)', 'pl-tien-ich-tungleads' ) . '" value="' . esc_attr( $label ) . '">'
			. '<input type="text" name="_tlpi_spec_extra_value[]" placeholder="' . esc_attr__( 'Giá trị (VD: 100 lít)', 'pl-tien-ich-tungleads' ) . '" value="' . esc_attr( $value ) . '">'
			. '<button type="button" class="button tlpi-spec-extra__del" aria-label="' . esc_attr__( 'Xoá thông số', 'pl-tien-ich-tungleads' ) . '">&times;</button>'
			. '</div>';
	};
	?>
	<style>
		.tlpi-spec-extra { padding: 12px; border-top: 1px solid #eee; }
		.tlpi-spec-extra h4 { margin: 0 0 4px; }
		.tlpi-spec-extra__row { display: flex; gap: 8px; margin-bottom: 8px; }
		.tlpi-spec-extra__row input[type="text"] { flex: 1 1 0; width: auto; float: none; margin: 0; }
		.tlpi-spec-extra__row input[type="text"]:first-child { flex-basis: 40%; }
	</style>
	<div class="tlpi-spec-extra">
		<h4><?php esc_html_e( 'Thông số khác', 'pl-tien-ich-tungleads' ); ?></h4>
		<p class="description" style="margin: 0 0 10px;"><?php esc_html_e( 'Thêm thông số riêng cho sản phẩm này; hiện ở bảng "Thông số kỹ thuật" ngoài trang chi tiết. Bấm × để xoá một dòng.', 'pl-tien-ich-tungleads' ); ?></p>
		<div class="tlpi-spec-extra__rows">
			<?php
			foreach ( $rows as $r ) {
				echo $row( (string) ( $r['label'] ?? '' ), (string) ( $r['value'] ?? '' ) ); // phpcs:ignore WordPress.Security.EscapeOutput -- đã esc_attr trong closure.
			}
			?>
		</div>
		<template class="tlpi-spec-extra__tpl"><?php echo $row( '', '' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></template>
		<button type="button" class="button tlpi-spec-extra__add">+ <?php esc_html_e( 'Thêm thông số', 'pl-tien-ich-tungleads' ); ?></button>
	</div>
	<script>
	(function () {
		var box = document.currentScript.previousElementSibling;
		var rows = box.querySelector('.tlpi-spec-extra__rows');
		var tpl = box.querySelector('.tlpi-spec-extra__tpl');
		box.querySelector('.tlpi-spec-extra__add').addEventListener('click', function () {
			rows.appendChild(tpl.content.cloneNode(true));
			rows.lastElementChild.querySelector('input').focus();
		});
		rows.addEventListener('click', function (e) {
			var del = e.target.closest('.tlpi-spec-extra__del');
			if (del) { del.parentNode.remove(); }
		});
	})();
	</script>
	<?php
}

/** Lưu (WooCommerce đã verify nonce của nó trước hook này). */
add_action(
	'woocommerce_admin_process_product_object',
	static function ( WC_Product $product ): void {
		foreach ( array_keys( tlpi_spec_fields() ) as $key ) {
			$field = "_tlpi_spec_{$key}";
			$val   = isset( $_POST[ $field ] ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
				? sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) ) // phpcs:ignore WordPress.Security.NonceVerification.Missing
				: '';
			$product->update_meta_data( $field, $val );
		}

		// Thông số khác: ghép tên + giá trị theo thứ tự dòng; bỏ dòng tên rỗng; tối đa 50 dòng.
		$labels = isset( $_POST['_tlpi_spec_extra_label'] ) ? (array) wp_unslash( $_POST['_tlpi_spec_extra_label'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$values = isset( $_POST['_tlpi_spec_extra_value'] ) ? (array) wp_unslash( $_POST['_tlpi_spec_extra_value'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$extra  = array();
		foreach ( array_slice( $labels, 0, 50 ) as $i => $label ) {
			$label = sanitize_text_field( (string) $label );
			if ( '' !== $label ) {
				$extra[] = array(
					'label' => $label,
					'value' => sanitize_textarea_field( (string) ( $values[ $i ] ?? '' ) ),
				);
			}
		}
		if ( $extra ) {
			$product->update_meta_data( '_tlpi_spec_extra', $extra );
		} else {
			$product->delete_meta_data( '_tlpi_spec_extra' );
		}
	}
);

/*
 * ---------------------------------------------------------------------------
 * TTHN1.9 (2026-09-17, Tùng chốt) — MỤC “HOTLINE CHI NHÁNH” ĐÃ CHUYỂN VỀ THEME.
 *
 * Trước đây phần này nằm ở đây: option `tlpi_support_branches` + textarea trong Settings của plugin.
 * Lý do chuyển: đây là NỘI DUNG HIỂN THỊ, không phải business logic — mà hotline CHÍNH của site
 * (`tthn_hotline_tel`) vốn đã ở Customizer của theme ⇒ gộp về 1 chỗ sửa mọi số điện thoại.
 *
 * Nay sửa ở **Customizer của theme đang dùng** (theme_mod `tthn_branches`,
 * kéo thả từng dòng), theme đọc bằng `tthn_support_branches()` trong child theme (`functions.php`).
 * Đọc option cũ ở đây KHÔNG còn hiệu lực. Lưu ý: ĐỪNG thêm lại mục này vào plugin.
 *
 * Dữ liệu cũ (nếu host đã nhập): chạy `docs/prod-migrate-branches.php` (repo gốc) để chuyển sang
 * theme_mod rồi xoá option — sau đó bỏ được CẦU NỐI tạm trong `tthn_support_branches()` của theme.
 * ---------------------------------------------------------------------------
 */


/*
 * Sản phẩm → Tất cả sản phẩm: thêm ô lọc "Nổi bật" (v1.5.0). WooCommerce chỉ có cột ngôi sao, không lọc được.
 * Nổi bật = term `featured` của taxonomy `product_visibility`.
 */
add_action(
	'restrict_manage_posts',
	static function ( string $post_type ): void {
		if ( 'product' !== $post_type ) {
			return;
		}
		$cur = isset( $_GET['tlpi_featured'] ) ? sanitize_key( wp_unslash( $_GET['tlpi_featured'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ lọc danh sách.
		echo '<select name="tlpi_featured"><option value="">' . esc_html__( 'Tất cả (nổi bật & thường)', 'pl-tien-ich-tungleads' ) . '</option>'
			. '<option value="yes"' . selected( $cur, 'yes', false ) . '>' . esc_html__( 'Sản phẩm nổi bật', 'pl-tien-ich-tungleads' ) . '</option>'
			. '<option value="no"' . selected( $cur, 'no', false ) . '>' . esc_html__( 'Không nổi bật', 'pl-tien-ich-tungleads' ) . '</option></select>';
	}
);
add_action(
	'pre_get_posts',
	static function ( WP_Query $q ): void {
		global $pagenow;
		$f = isset( $_GET['tlpi_featured'] ) ? sanitize_key( wp_unslash( $_GET['tlpi_featured'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- chỉ lọc danh sách.
		if ( ! is_admin() || ! $q->is_main_query() || 'edit.php' !== $pagenow || 'product' !== $q->get( 'post_type' ) || ! in_array( $f, array( 'yes', 'no' ), true ) ) {
			return;
		}
		$tax   = (array) $q->get( 'tax_query' );
		$tax[] = array(
			'taxonomy' => 'product_visibility',
			'field'    => 'name',
			'terms'    => 'featured',
			'operator' => 'yes' === $f ? 'IN' : 'NOT IN',
		);
		$q->set( 'tax_query', $tax );
	}
);

/** Menu admin: Settings → PL Tiện Ích. */
add_action(
	'admin_menu',
	static function (): void {
		add_options_page(
			__( 'PL Tiện Ích - TungLeAds', 'pl-tien-ich-tungleads' ),
			__( 'PL Tiện Ích', 'pl-tien-ich-tungleads' ),
			'manage_options',
			'tlpi-support',
			'tlpi_support_page'
		);
	}
);

/** CSS + JS của trang Settings (tab, trình sửa trường form, gửi email thử) — chỉ nạp ở trang này. */
add_action(
	'admin_enqueue_scripts',
	static function ( string $hook ): void {
		if ( 'settings_page_tlpi-support' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'tlpi-admin', TLPI_URL . 'assets/admin.css', array(), TLPI_VERSION );
		wp_enqueue_script( 'tlpi-admin', TLPI_URL . 'assets/admin.js', array( 'jquery', 'jquery-ui-sortable' ), TLPI_VERSION, true );
	}
);

/** Đăng ký option (nonce + quyền do options.php lo). */
add_action(
	'admin_init',
	static function (): void {
		// Form tư vấn & báo giá (v1.3.0) + SMTP Google / email nhận thông báo (v1.3.0).
		register_setting(
			'tlpi_support',
			TLPI_FORM_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tlpi_form_sanitize',
			)
		);
		register_setting(
			'tlpi_support',
			TLPI_SPEC_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tlpi_spec_sanitize',
			)
		);
		register_setting(
			'tlpi_support',
			TLPI_SMTP_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tlpi_smtp_sanitize',
				'default'           => array(),
			)
		);

		// Xác minh 2 lớp (v1.2.0) — bật/tắt + vai trò bắt buộc + số ngày nhớ thiết bị.
		register_setting(
			'tlpi_support',
			TLPI_2FA_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tlpi_2fa_sanitize',
				'default'           => array(),
			)
		);

		// Đường dẫn đăng nhập (v1.1.0) — bật/tắt + slug + cách xử lý đường dẫn cũ.
		register_setting(
			'tlpi_support',
			TLPI_LOGIN_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tlpi_login_sanitize',
				'default'           => array(),
			)
		);

		// Bảo mật cơ bản (v1.6.0) — chặn dò user qua REST · tắt XML-RPC · ẩn trang tác giả.
		register_setting(
			'tlpi_support',
			TLPI_HARDEN_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tlpi_harden_sanitize',
				'default'           => array(),
			)
		);

		// 4 ID tracking (v0.6.0) — nay SỬA ĐƯỢC ở Settings nên mang plugin sang site khác không phải sửa file.
		register_setting(
			'tlpi_support',
			TLPI_TRACKING_IDS_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tlpi_sanitize_tracking_ids',
				'default'           => array(),
			)
		);

		// Chèn mã tracking 3 vị trí (mục "Chèn mã tracking" ở trên) — mảng 3 khoá, sanitize riêng.
		register_setting(
			'tlpi_support',
			TLPI_TRACKING_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tlpi_sanitize_tracking_code',
				'default'           => array(
					'head'   => '',
					'body'   => '',
					'footer' => '',
				),
			)
		);

		// Chế độ bảo trì (mục "Chế độ bảo trì" ở trên) — cờ bật/tắt + nội dung thông báo.
		register_setting(
			'tlpi_support',
			TLPI_MAINTENANCE_OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => 'tlpi_sanitize_maintenance',
				'default'           => array(
					'on'      => false,
					'message' => '',
				),
			)
		);
	}
);

/**
 * Dòng ghi công dùng chung cho **các plugin của theme** (Tùng yêu cầu 2026-09-16):
 * `Phiên bản <x.y.z> | Bởi <a>Tùng Lê Ads</a>` — version lấy ĐỘNG từ header plugin nên không lệch
 * khi bump version. Hiện ở cuối trang Settings của mỗi plugin.
 */
function tlpi_credit_line(): string {
	$data = get_file_data( __FILE__, array( 'Version' => 'Version' ) );
	$ver  = isset( $data['Version'] ) && '' !== $data['Version'] ? (string) $data['Version'] : '';

	return sprintf(
		/* translators: %s: số phiên bản của plugin. */
		esc_html__( 'Phiên bản %s', 'pl-tien-ich-tungleads' ),
		esc_html( $ver )
	) . ' | ' . sprintf(
		/* translators: %s: tên tác giả (có link website). */
		esc_html__( 'Bởi %s', 'pl-tien-ich-tungleads' ),
		'<a href="https://tungleads.com/" target="_blank" rel="noopener">Tùng Lê Ads</a>'
	);
}

/** Giao diện trang cài đặt. */
function tlpi_support_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php echo esc_html__( 'PL Tiện Ích - TungLeAds', 'pl-tien-ich-tungleads' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Tiện ích Plugin đa chức năng được phát triển bởi Tùng Lê Ads', 'pl-tien-ich-tungleads' ); ?>
		</p>
		<?php
		// Tab: 1 <form> duy nhất bọc mọi tab (panel ẩn vẫn được gửi) nên "Lưu thay đổi" lưu TẤT CẢ cùng lúc.
		$tlpi_tabs = array(
			'tracking'    => __( 'Tracking', 'pl-tien-ich-tungleads' ),
			'form'        => __( 'Form tư vấn', 'pl-tien-ich-tungleads' ),
			'spec'        => __( 'Thông số SP', 'pl-tien-ich-tungleads' ),
			'email'       => __( 'Email (SMTP)', 'pl-tien-ich-tungleads' ),
			'maintenance' => __( 'Bảo trì', 'pl-tien-ich-tungleads' ),
			'toc'         => __( 'Mục lục', 'pl-tien-ich-tungleads' ),
			'security'    => __( 'Bảo mật', 'pl-tien-ich-tungleads' ),
		);
		?>
		<h2 class="nav-tab-wrapper tlpi-tabs">
			<?php foreach ( $tlpi_tabs as $tlpi_tk => $tlpi_tl ) : ?>
				<a href="#tab-<?php echo esc_attr( $tlpi_tk ); ?>" class="nav-tab" data-tab="<?php echo esc_attr( $tlpi_tk ); ?>"><?php echo esc_html( $tlpi_tl ); ?></a>
			<?php endforeach; ?>
		</h2>
		<form action="options.php" method="post">
			<?php settings_fields( 'tlpi_support' ); ?>
			<?php $tlpi_ids = tlpi_tracking_ids(); ?>
			<div class="tlpi-tabpanel" data-tab="tracking">
			<h2><?php esc_html_e( 'ID tracking', 'pl-tien-ich-tungleads' ); ?></h2>
			<p class="description">
				<?php esc_html_e( '4 khối plugin TỰ in trên mọi trang: Google Tag Manager · GA4 · Google Ads · Meta Pixel. Đổi ID ở đây, KHÔNG cần sửa file.', 'pl-tien-ich-tungleads' ); ?><br>
				<?php esc_html_e( 'Để TRỐNG một ô = không in khối đó. Bỏ tick “Bật” = không in khối nào (chỉ còn mã dán ở mục dưới).', 'pl-tien-ich-tungleads' ); ?>
			</p>
			<label style="display:flex;align-items:center;gap:8px;font-weight:600;margin:10px 0 0;">
				<input type="checkbox" name="<?php echo esc_attr( TLPI_TRACKING_IDS_OPTION . '[on]' ); ?>" value="1" <?php checked( ! empty( $tlpi_ids['on'] ) ); ?>>
				<?php esc_html_e( 'In 4 khối tracking ở trên', 'pl-tien-ich-tungleads' ); ?>
			</label>
			<p style="display:grid;grid-template-columns:190px minmax(240px,1fr);gap:8px 12px;align-items:center;max-width:680px;margin:12px 0 0;">
				<label for="tlpi-track-gtm"><?php esc_html_e( 'Google Tag Manager', 'pl-tien-ich-tungleads' ); ?></label>
				<input id="tlpi-track-gtm" type="text" class="code" name="<?php echo esc_attr( TLPI_TRACKING_IDS_OPTION . '[gtm]' ); ?>" value="<?php echo esc_attr( $tlpi_ids['gtm'] ); ?>" placeholder="GTM-XXXXXXX">

				<label for="tlpi-track-ga4"><?php esc_html_e( 'GA4 (Google Analytics)', 'pl-tien-ich-tungleads' ); ?></label>
				<input id="tlpi-track-ga4" type="text" class="code" name="<?php echo esc_attr( TLPI_TRACKING_IDS_OPTION . '[ga4]' ); ?>" value="<?php echo esc_attr( $tlpi_ids['ga4'] ); ?>" placeholder="G-XXXXXXXXXX">

				<label for="tlpi-track-gads"><?php esc_html_e( 'Google Ads', 'pl-tien-ich-tungleads' ); ?></label>
				<input id="tlpi-track-gads" type="text" class="code" name="<?php echo esc_attr( TLPI_TRACKING_IDS_OPTION . '[gads]' ); ?>" value="<?php echo esc_attr( $tlpi_ids['gads'] ); ?>" placeholder="AW-XXXXXXXXXX">

				<label for="tlpi-track-pixel"><?php esc_html_e( 'Meta Pixel', 'pl-tien-ich-tungleads' ); ?></label>
				<input id="tlpi-track-pixel" type="text" class="code" name="<?php echo esc_attr( TLPI_TRACKING_IDS_OPTION . '[pixel]' ); ?>" value="<?php echo esc_attr( $tlpi_ids['pixel'] ); ?>" placeholder="1234567890">
			</p>
			<p class="description">
				<?php esc_html_e( 'Để trống hết + bỏ tick = website không gửi dữ liệu đi đâu cả.', 'pl-tien-ich-tungleads' ); ?><br>
				<?php esc_html_e( 'GTM thường đã chứa GA4 + Google Ads + Meta Pixel — nếu vậy chỉ giữ ô GTM, để trống 3 ô kia để khỏi bắn 2 lần.', 'pl-tien-ich-tungleads' ); ?><br>
				<span style="color:#b32d2e;">
					<?php esc_html_e( 'Lưu ý: mang plugin sang website KHÁC thì ĐỔI 4 ID này — để nguyên ID của dự án cũ là dữ liệu site mới chảy vào tài khoản của dự án đó.', 'pl-tien-ich-tungleads' ); ?>
				</span>
			</p>

			<hr style="margin:28px 0 0;">
			<h2><?php esc_html_e( 'Chèn mã tracking', 'pl-tien-ich-tungleads' ); ?></h2>
			<p>
				<?php esc_html_e( 'Dán NGUYÊN mã nhà cung cấp cấp (kèm cả thẻ script nếu có) — Google Tag Manager, GA4, Meta Pixel, mã xác minh site, chat widget… Ô trống = không chèn gì.', 'pl-tien-ich-tungleads' ); ?>
			</p>
			<?php
			$tlpi_code = tlpi_tracking_code();
			$tlpi_pos  = array(
				'head'   => array(
					__( 'Sau thẻ <head>', 'pl-tien-ich-tungleads' ),
					__( 'Chạy sớm nhất trong <head> — dùng cho GTM, GA4, Google Ads, mã xác minh site.', 'pl-tien-ich-tungleads' ),
				),
				'body'   => array(
					__( 'Sau thẻ mở <body>', 'pl-tien-ich-tungleads' ),
					__( 'Ngay sau thẻ mở body — thường là thẻ noscript của GTM / Meta Pixel.', 'pl-tien-ich-tungleads' ),
				),
				'footer' => array(
					__( 'Cuối trang (footer)', 'pl-tien-ich-tungleads' ),
					__( 'Trước </body>, sau mọi script khác — dùng cho chat widget hoặc script tải chậm.', 'pl-tien-ich-tungleads' ),
				),
			);
			foreach ( $tlpi_pos as $tlpi_key => $tlpi_meta ) :
				?>
				<h3 style="margin:20px 0 4px;"><?php echo esc_html( $tlpi_meta[0] ); ?></h3>
				<textarea
					name="<?php echo esc_attr( TLPI_TRACKING_OPTION . '[' . $tlpi_key . ']' ); ?>"
					rows="5"
					class="large-text code"
					spellcheck="false"
					placeholder="<!-- dán mã vào đây -->"
				><?php echo esc_textarea( $tlpi_code[ $tlpi_key ] ); ?></textarea>
				<p class="description"><?php echo esc_html( $tlpi_meta[1] ); ?></p>
			<?php endforeach; ?>
			<p class="description" style="color:#b32d2e;">
				<?php esc_html_e( 'Lưu ý: plugin đang in sẵn 4 khối tracking ở mục “ID tracking” phía trên (GTM / GA4 / Google Ads / Meta Pixel). Nếu dán mã TRÙNG ở đây thì số liệu sẽ BỊ ĐẾM ĐÔI — gỡ một trong hai chỗ (hoặc để trống ô ID ở trên).', 'pl-tien-ich-tungleads' ); ?>
			</p>

			</div><!-- /tab tracking -->

			<div class="tlpi-tabpanel" data-tab="form"><?php tlpi_form_settings_ui(); ?></div>
			<div class="tlpi-tabpanel" data-tab="spec"><?php tlpi_spec_settings_ui(); ?></div>
			<div class="tlpi-tabpanel" data-tab="email"><?php tlpi_mail_settings_ui(); ?></div>

			<div class="tlpi-tabpanel" data-tab="maintenance">
			<h2><?php esc_html_e( 'Chế độ bảo trì', 'pl-tien-ich-tungleads' ); ?></h2>
			<?php $tlpi_mt = tlpi_maintenance(); ?>
			<label style="display:flex;align-items:center;gap:8px;font-weight:600;margin:8px 0 0;">
				<input type="checkbox" name="<?php echo esc_attr( TLPI_MAINTENANCE_OPTION . '[on]' ); ?>" value="1" <?php checked( ! empty( $tlpi_mt['on'] ) ); ?>>
				<?php esc_html_e( 'Bật chế độ bảo trì', 'pl-tien-ich-tungleads' ); ?>
			</label>
			<p class="description">
				<?php esc_html_e( 'Khách CHƯA đăng nhập sẽ thấy trang thông báo với HTTP 503 + Retry-After (Google giữ trang trong index, không đánh rớt) + noindex, và trang bảo trì không bị cache.', 'pl-tien-ich-tungleads' ); ?><br>
				<?php esc_html_e( 'Người có quyền quản trị vẫn xem web BÌNH THƯỜNG — bật bảo trì rồi vẫn sửa nội dung, cài plugin thoải mái.', 'pl-tien-ich-tungleads' ); ?>
			</p>

			<h3 style="margin:20px 0 4px;"><?php esc_html_e( 'Nội dung thông báo', 'pl-tien-ich-tungleads' ); ?></h3>
			<textarea name="<?php echo esc_attr( TLPI_MAINTENANCE_OPTION . '[message]' ); ?>" rows="4" class="large-text code" spellcheck="false"><?php echo esc_textarea( (string) $tlpi_mt['message'] ); ?></textarea>
			<p class="description">
				<?php esc_html_e( 'Để trống = dùng câu mặc định: “Website đang được bảo trì để nâng cấp. Vui lòng quay lại sau ít phút.”.', 'pl-tien-ich-tungleads' ); ?><br>
				<?php esc_html_e( 'Cho phép HTML cơ bản (p, strong, br, a, ul/li…) — KHÔNG cho thẻ script.', 'pl-tien-ich-tungleads' ); ?>
			</p>

			</div><!-- /tab maintenance -->

			<div class="tlpi-tabpanel" data-tab="toc"><?php tlpi_toc_settings_ui(); ?></div>

			<div class="tlpi-tabpanel" data-tab="security">
				<?php tlpi_login_settings_ui(); ?>

				<?php tlpi_2fa_settings_ui(); ?>

				<?php tlpi_harden_settings_ui(); ?>
			</div>

			<?php submit_button(); ?>

			<p class="tlpi-credit" style="margin-top:16px;color:#646970;font-style:italic;">
				<?php echo tlpi_credit_line(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- chuỗi đã escape từng phần, chỉ có 1 link cố định. ?>
			</p>
		</form>
	</div>
	<?php
}

/*
 * ---------------------------------------------------------------------------
 * TTHN3.3 — Đặt hàng nhanh.
 * Child theme in popup + gửi AJAX tới đây; phần dữ liệu/hành vi nằm ở plugin:
 * tạo ĐƠN WOOCOMMERCE THẬT, thanh toán COD, trạng thái "Đang xử lý" — giống luồng
 * checkout COD chuẩn (tự trừ tồn kho + gửi email "Đơn hàng mới" cho admin).
 * ---------------------------------------------------------------------------
 */

const TLPI_QO_NONCE    = 'tlpi_quick_order';
const TLPI_QO_MAX      = 5;  // số đơn tối đa / IP / 10 phút
const TLPI_QO_WINDOW   = 600;
const TLPI_QO_SHIPPING = 0;

/** Nonce cho popup (child theme gọi khi in form). */
function tlpi_quick_order_nonce(): string {
	return wp_create_nonce( TLPI_QO_NONCE );
}

add_action( 'wp_ajax_nopriv_tlpi_quick_order', 'tlpi_quick_order_handle' );
add_action( 'wp_ajax_tlpi_quick_order', 'tlpi_quick_order_handle' );
/* TƯƠNG THÍCH NGƯỢC: theme/bản cũ còn gửi action `tthn_quick_order` thì vẫn chạy (gỡ khi mọi site đã chuyển). */
add_action( 'wp_ajax_nopriv_tthn_quick_order', 'tlpi_quick_order_handle' );
add_action( 'wp_ajax_tthn_quick_order', 'tlpi_quick_order_handle' );

/** AJAX: validate + tạo đơn, trả JSON cho popup. */
function tlpi_quick_order_handle(): void {
	/** Trả lỗi rồi dừng (wp_send_json_* tự exit). */
	$fail = static function ( string $message, int $code = 400 ): void {
		wp_send_json_error( array( 'message' => $message ), $code );
	};

	if ( 'POST' !== strtoupper( (string) ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
		$fail( __( 'Yêu cầu không hợp lệ.', 'pl-tien-ich-tungleads' ), 405 );
	}

	// 1. Nonce — chống gửi chéo site. Nhận cả nonce tạo theo TÊN CŨ (`tthn_quick_order`) cho theme cũ.
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( '' === $nonce || ( ! wp_verify_nonce( $nonce, TLPI_QO_NONCE ) && ! wp_verify_nonce( $nonce, 'tthn_quick_order' ) ) ) {
		$fail( __( 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang rồi gửi lại.', 'pl-tien-ich-tungleads' ), 403 );
	}

	// 2. Honeypot — người thật không thấy field này. Nhận cả tên MỚI (`tlpi_hp`) lẫn tên CŨ (`tthn_hp`).
	$honeypot = '';
	foreach ( array( 'tlpi_hp', 'tthn_hp' ) as $tlpi_hp_field ) {
		if ( ! empty( $_POST[ $tlpi_hp_field ] ) ) {
			$honeypot = trim( (string) wp_unslash( $_POST[ $tlpi_hp_field ] ) );
			break;
		}
	}
	if ( '' !== $honeypot ) {
		$fail( __( 'Không gửi được yêu cầu.', 'pl-tien-ich-tungleads' ) );
	}

	// 3. Chống spam: giới hạn số đơn trên mỗi IP trong 10 phút.
	$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$key   = 'tlpi_qo_' . md5( $ip );
	$count = (int) get_transient( $key );
	if ( $count >= TLPI_QO_MAX ) {
		$fail( __( 'Bạn vừa gửi quá nhiều yêu cầu. Vui lòng gọi hotline để được hỗ trợ ngay.', 'pl-tien-ich-tungleads' ), 429 );
	}
	set_transient( $key, $count + 1, TLPI_QO_WINDOW );

	// 4. Dữ liệu khách nhập.
	$product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
	$qty        = isset( $_POST['qty'] ) ? absint( $_POST['qty'] ) : 1;
	$name       = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
	$phone      = isset( $_POST['phone'] ) ? sanitize_text_field( wp_unslash( $_POST['phone'] ) ) : '';
	$address    = isset( $_POST['address'] ) ? sanitize_text_field( wp_unslash( $_POST['address'] ) ) : '';
	$note       = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';

	$qty = ( $qty < 1 ) ? 1 : min( $qty, 99 );

	if ( mb_strlen( $name ) < 2 ) {
		$fail( __( 'Vui lòng nhập họ tên người nhận.', 'pl-tien-ich-tungleads' ) );
	}
	if ( ! preg_match( '/^0\d{9,10}$/', (string) preg_replace( '/\D/', '', $phone ) ) ) {
		$fail( __( 'Số điện thoại chưa hợp lệ. Ví dụ: 0834.021.021', 'pl-tien-ich-tungleads' ) );
	}
	if ( mb_strlen( $address ) < 8 ) {
		$fail( __( 'Vui lòng nhập địa chỉ nhận hàng cụ thể.', 'pl-tien-ich-tungleads' ) );
	}

	// 5. Sản phẩm phải đang bán và đủ hàng (giá luôn lấy từ server, không tin client).
	$product = function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;
	if ( ! $product instanceof WC_Product || 'publish' !== get_post_status( $product_id ) || ! $product->is_purchasable() ) {
		$fail( __( 'Sản phẩm không còn bán. Vui lòng chọn sản phẩm khác.', 'pl-tien-ich-tungleads' ) );
	}
	if ( ! $product->is_in_stock() || ! $product->has_enough_stock( $qty ) ) {
		$fail( __( 'Sản phẩm hiện không đủ số lượng bạn cần. Vui lòng gọi hotline để kiểm tra kho.', 'pl-tien-ich-tungleads' ) );
	}

	// 6. Tạo đơn.
	$order = wc_create_order( array( 'created_via' => 'tlpi-quick-order' ) );
	if ( is_wp_error( $order ) ) {
		$fail( __( 'Chưa tạo được đơn hàng. Vui lòng gọi hotline để đặt trực tiếp.', 'pl-tien-ich-tungleads' ), 500 );
	}

	$order->add_product( $product, $qty );

	$addr = array(
		'first_name' => $name,
		'phone'      => $phone,
		'address_1'  => $address,
	);
	$order->set_address( $addr, 'billing' );
	$order->set_address( $addr, 'shipping' );
	$order->set_shipping_total( TLPI_QO_SHIPPING );

	// Cổng thanh toán: dùng COD nếu đang bật; tắt thì vẫn lưu đơn, chỉ ghi nhãn.
	$gateways = ( function_exists( 'WC' ) && WC()->payment_gateways() )
		? WC()->payment_gateways()->get_available_payment_gateways()
		: array();
	if ( isset( $gateways['cod'] ) ) {
		$order->set_payment_method( $gateways['cod'] );
	} else {
		$order->set_payment_method_title( __( 'Trả tiền mặt khi nhận hàng', 'pl-tien-ich-tungleads' ) );
	}

	if ( '' !== $note ) {
		$order->set_customer_note( $note );
	}
	$order->add_order_note( __( 'Đơn đặt nhanh từ popup "Mua hàng" (TTHN3.3) — khách tự nhập, không qua giỏ hàng.', 'pl-tien-ich-tungleads' ) );
	$order->calculate_totals();
	$order->update_status( 'processing', __( 'Đặt nhanh từ popup (TTHN3.3).', 'pl-tien-ich-tungleads' ), true );

	wp_send_json_success(
		array(
			'order'    => $order->get_order_number(),
			// TTHN3.3 — đặt thành công thì chuyển khách sang trang hoàn tất đơn (TTHN3.6), giống luồng checkout.
			// `get_checkout_order_received_url()` đã kèm `?key=<order_key>` nên trang đích tự xác thực được.
			'redirect' => $order->get_checkout_order_received_url(),
			'message'  => sprintf(
				/* translators: %s: mã đơn hàng */
				__( 'Đã tạo đơn #%s. Tùng Lê Ads sẽ gọi xác nhận trong ít phút.', 'pl-tien-ich-tungleads' ),
				$order->get_order_number()
			),
		)
	);
}
