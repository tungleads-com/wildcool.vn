<?php
/** Regression tests: run plugin code with in-memory WordPress I/O; no database or mail. */
declare(strict_types=1);
const ABSPATH = __DIR__ . '/';
const MINUTE_IN_SECONDS = 60;
const DAY_IN_SECONDS = 86400;
const AUTH_KEY = 'test-key';
const SECURE_AUTH_SALT = 'test-salt';
class WP_User {
    public int $ID = 1;
    public string $user_login = 'fixture-user';
    public string $user_pass = 'password-hash-v1';
    public array $roles = ['administrator'];
}
class WP_Error { public function __construct(...$args) {} }
class TestResponse extends RuntimeException {}
class WC_Product {
    public bool $stock = true;
    public bool $enough = true;
    public function is_purchasable() { return true; }
    public function is_in_stock() { return $this->stock; }
    public function has_enough_stock($qty) { return $this->enough; }
}
function add_action(...$args) {}
function add_filter(...$args) {}
function do_action(...$args) {}
function login_header($title, ...$args) { throw new TestResponse('screen:' . $title); }
function is_ssl() { return false; }
function admin_url() { return 'https://test.invalid/wp-admin/'; }
function wp_set_current_user($id) {}
function wp_set_auth_cookie(...$args) { $GLOBALS['auth_set'] = true; }
function plugin_dir_path($path) { return dirname($path) . '/'; }
function plugin_dir_url($path) { return 'https://test.invalid/plugins/'; }
function apply_filters($name, $value, ...$args) { return $value; }
function get_option($key, $default = false) { return $GLOBALS['options'][$key] ?? $default; }
function add_option($key, $value, ...$args) {
    if (array_key_exists($key, $GLOBALS['options'])) return false;
    $GLOBALS['options'][$key] = $value;
    return true;
}
function delete_option($key) { unset($GLOBALS['options'][$key]); return true; }
function wp_schedule_single_event($time, $hook, $args) { $GLOBALS['events'][] = [$time, $hook, $args]; return true; }
function get_user_meta($uid, $key, $single = false) { return $GLOBALS['meta'][$uid][$key] ?? ''; }
function update_user_meta($uid, $key, $value, ...$args) { $GLOBALS['meta'][$uid][$key] = $value; return true; }
function delete_user_meta($uid, $key) { unset($GLOBALS['meta'][$uid][$key]); return true; }
function get_user_by($field, $id) { return (int) $id === 1 ? $GLOBALS['user'] : false; }
function get_userdata($id) { return get_user_by('id', $id); }
function wp_salt($scheme = 'auth') { return 'test-hmac-key'; }
function wp_generate_password($length, ...$args) { return substr(bin2hex(random_bytes($length)), 0, $length); }
function get_transient($key) { return $GLOBALS['transients'][$key] ?? false; }
function set_transient($key, $value, $ttl) { $GLOBALS['transients'][$key] = $value; return true; }
function delete_transient($key) { unset($GLOBALS['transients'][$key]); return true; }
function sanitize_key($s) { return strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $s)); }
function sanitize_text_field($s) { return trim(strip_tags($s)); }
function sanitize_textarea_field($s) { return sanitize_text_field($s); }
function wp_unslash($s) { return $s; }
function absint($n) { return abs((int) $n); }
function __($s, ...$args) { return $s; }
function wp_date($format) { return '2026-10-21'; }
function get_bloginfo($key) { return 'Test site'; }
function wp_insert_post($post) { return 123; }
function is_wp_error($value) { return false; }
function wp_mail(...$args) { return true; }
function wp_verify_nonce($nonce, $action) { return $nonce === 'fixture-nonce'; }
function wp_send_json_error($data, $status = 400) { throw new TestResponse('error:' . $status); }
function wp_send_json_success(...$args) { throw new TestResponse('success'); }
function wp_safe_redirect($url) { throw new TestResponse('redirect:' . $url); }
function wp_validate_redirect($url, $fallback = '') { return $url ?: $fallback; }
function esc_url_raw($s) { return $s; }
function home_url($s = '/') { return 'https://test.invalid' . $s; }
function add_query_arg($args, $url) { return $url . '?' . http_build_query($args); }
function wc_get_product($id) { return $GLOBALS['product']; }
function get_post_status($id) { return 'publish'; }
function wc_create_order(...$args) { throw new TestResponse('create-order'); }
require (getenv('TTHN_PLUGIN_ROOT') ?: dirname(__DIR__) . '/plugin-tien-ich') . '/pl-tien-ich-tungleads.php';
function check($condition, $message = 'assertion failed') { if (!$condition) throw new RuntimeException($message); }
function outcome(callable $fn): string {
    try { $fn(); } catch (TestResponse $e) { return $e->getMessage(); }
    return 'returned';
}
$tests = [];
$tests['empty TOTP secret is rejected'] = function () {
    check(!tlpi_2fa_verify('', tlpi_2fa_code_now('')), 'empty-secret code accepted');
};
$tests['RFC TOTP vector is preserved'] = function () {
    $secret = tlpi_2fa_b32_encode('12345678901234567890');
    check(tlpi_2fa_code_at($secret, 1) === '287082');
};
$tests['reset invalidates pending enrolled session'] = function () {
    tlpi_2fa_secret_set(1, 'JBSWY3DPEHPK3PXP');
    $token = tlpi_2fa_session_start($GLOBALS['user'], false, '/', false);
    check((bool) tlpi_2fa_session_get($token), 'fresh session rejected');
    tlpi_2fa_reset(1);
    check(tlpi_2fa_session_get($token) === false, 'stale session survived reset');
};
$tests['reset invalidates enrollment even with no secret saved'] = function () {
    $token = tlpi_2fa_session_start($GLOBALS['user'], false, '/', true);
    tlpi_2fa_reset(1);
    check(tlpi_2fa_session_get($token) === false, 'enrollment survived reset');
};
$tests['password change invalidates pending enrollment'] = function () {
    $token = tlpi_2fa_session_start($GLOBALS['user'], false, '/', true);
    $GLOBALS['user']->user_pass = 'password-hash-v2';
    check(tlpi_2fa_session_get($token) === false, 'session survived password change');
};
$tests['new enrollment invalidates earlier enrollment token'] = function () {
    $token = tlpi_2fa_session_start($GLOBALS['user'], false, '/', true);
    tlpi_2fa_secret_set(1, 'JBSWY3DPEHPK3PXP');
    check(tlpi_2fa_session_get($token) === false, 'old enrollment can overwrite secret');
};
$tests['legacy pending sessions without credential binding are rejected'] = function () {
    set_transient('tlpi_2fa_legacy', ['uid'=>1,'enroll'=>0,'secret'=>'','tries'=>0], 600);
    check(tlpi_2fa_session_get('legacy') === false, 'legacy token accepted');
};
$tests['TOTP cannot be consumed twice across sessions'] = function () {
    check(function_exists('tlpi_2fa_verify_once'), 'missing per-user TOTP consume');
    $secret = 'JBSWY3DPEHPK3PXP';
    $code = tlpi_2fa_code_now($secret);
    check(tlpi_2fa_verify_once(1, $secret, $code), 'fresh code refused');
    check(!tlpi_2fa_verify_once(1, $secret, $code), 'replayed code accepted');
    check(count($GLOBALS['events']) === 1, 'replay marker cleanup not scheduled');
};
$tests['only one enrollment token can claim the current credentials'] = function () {
    check(function_exists('tlpi_2fa_claim_enrollment'), 'missing enrollment race guard');
    $credentials = tlpi_2fa_credentials(1);
    check(tlpi_2fa_claim_enrollment(1, $credentials));
    check(!tlpi_2fa_claim_enrollment(1, $credentials), 'second enrollment claimed same credentials');
    tlpi_2fa_reset(1);
    check(!tlpi_2fa_claim_enrollment(1, $credentials), 'stale enrollment credentials accepted');
};
$tests['enrollment confirmation keeps only its own token valid'] = function () {
    $GLOBALS['options'][TLPI_2FA_OPTION] = ['remember'=>0];
    $token = tlpi_2fa_session_start($GLOBALS['user'], false, '/', true);
    $data = tlpi_2fa_session_get($token);
    $_REQUEST = ['token'=>$token];
    $_POST = ['tlpi_code'=>tlpi_2fa_code_now($data['secret'])];
    check(outcome('tlpi_2fa_step2') === 'screen:Mã dự phòng');
    check(!empty(tlpi_2fa_session_get($token)['codes_ready']), 'confirmation token invalidated');
    $_POST = ['tlpi_done'=>1];
    check(str_starts_with(outcome('tlpi_2fa_step2'), 'redirect:'));
    check($GLOBALS['auth_set'] && tlpi_2fa_session_get($token) === false, 'confirmation failed to consume token');
};
$tests['second pending login cannot replay the first login OTP'] = function () {
    $GLOBALS['options'][TLPI_2FA_OPTION] = ['remember'=>0];
    $secret = 'JBSWY3DPEHPK3PXP';
    tlpi_2fa_secret_set(1, $secret);
    $first = tlpi_2fa_session_start($GLOBALS['user'], false, '/', false);
    $second = tlpi_2fa_session_start($GLOBALS['user'], false, '/', false);
    $_POST = ['tlpi_code'=>tlpi_2fa_code_now($secret)];
    $_REQUEST = ['token'=>$first];
    check(str_starts_with(outcome('tlpi_2fa_step2'), 'redirect:'));
    $GLOBALS['auth_set'] = false;
    $_REQUEST = ['token'=>$second];
    check(outcome('tlpi_2fa_step2') === 'screen:Xác minh 2 lớp');
    check(!$GLOBALS['auth_set'], 'replayed OTP created an auth cookie');
};
$tests['backup codes remain single-use'] = function () {
    $codes = tlpi_2fa_codes_new(1);
    check(tlpi_2fa_code_use(1, $codes[0]));
    check(!tlpi_2fa_code_use(1, $codes[0]));
};
$tests['spoofed Cloudflare header cannot bypass form rate limit'] = function () {
    $_SERVER = ['REMOTE_ADDR'=>'192.0.2.1','HTTP_CF_CONNECTING_IP'=>'198.51.100.77'];
    $_POST = ['tlpi_f'=>['name'=>'Test Buyer','phone'=>'0912345678','model'=>'','message'=>'Test']];
    set_transient('tthn_q_' . md5('192.0.2.1'), 3, 600);
    check(str_contains(outcome('tlpi_form_submit'), 'quote=err'), 'spoof changed IP bucket');
};
foreach (['outofstock'=>[false,true,'error:400'], 'insufficient'=>[true,false,'error:400'], 'instock'=>[true,true,'create-order'], 'backorder'=>[true,true,'create-order']] as $name=>$case) {
    $tests['quick order ' . $name] = function () use ($case) {
        $_SERVER = ['REQUEST_METHOD'=>'POST','REMOTE_ADDR'=>'192.0.2.1'];
        $_POST = ['nonce'=>'fixture-nonce','product_id'=>123,'name'=>'Test Buyer','phone'=>'0912345678','address'=>'Test address','qty'=>1];
        $GLOBALS['product']->stock = $case[0];
        $GLOBALS['product']->enough = $case[1];
        check(outcome('tlpi_quick_order_handle') === $case[2], 'unexpected stock decision');
    };
}
$failed = 0;
foreach ($tests as $name=>$test) {
    $GLOBALS['options'] = $GLOBALS['meta'] = $GLOBALS['transients'] = $GLOBALS['events'] = [];
    $GLOBALS['auth_set'] = false;
    $GLOBALS['user'] = new WP_User();
    $GLOBALS['product'] = new WC_Product();
    $_POST = $_SERVER = $_REQUEST = $_COOKIE = [];
    try { $test(); echo "PASS $name\n"; }
    catch (Throwable $e) { ++$failed; echo "FAIL $name: {$e->getMessage()}\n"; }
}
printf("%d tests, %d failures\n", count($tests), $failed);
exit($failed ? 1 : 0);
