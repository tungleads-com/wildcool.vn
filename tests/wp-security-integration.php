<?php
/** Pipe into local container PHP. Uses one temporary user and cleans all fixtures in finally. */
declare(strict_types=1);
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/user.php';
add_filter('pre_wp_mail', '__return_false');
$user_id = wp_insert_user([
    'user_login' => 'tthn-security-' . wp_generate_password(12, false, false),
    'user_pass' => wp_generate_password(40, true, true),
    'role' => 'subscriber',
]);
if (is_wp_error($user_id)) throw new RuntimeException($user_id->get_error_message());
$user_id = (int) $user_id;
$tokens = [];
$secrets = ['JBSWY3DPEHPK3PXP', 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ'];
function verify_test(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException('FAIL ' . $label);
    echo 'PASS ' . $label . PHP_EOL;
}
try {
    $user = get_userdata($user_id);
    tlpi_2fa_secret_set($user_id, $secrets[0]);
    $tokens[] = $token = tlpi_2fa_session_start($user, false, '/', false);
    verify_test((bool) tlpi_2fa_session_get($token), 'fresh pending session');
    tlpi_2fa_reset($user_id);
    verify_test(false === tlpi_2fa_session_get($token), 'reset revokes pending session');
    verify_test(!tlpi_2fa_verify('', tlpi_2fa_code_now('')), 'empty secret rejected');
    $tokens[] = $token = tlpi_2fa_session_start(get_userdata($user_id), false, '/', true);
    wp_set_password(wp_generate_password(40, true, true), $user_id);
    verify_test(false === tlpi_2fa_session_get($token), 'password change revokes enrollment');
    tlpi_2fa_secret_set($user_id, $secrets[0]);
    $code = tlpi_2fa_code_now($secrets[0]);
    verify_test(tlpi_2fa_verify_once($user_id, $secrets[0], $code), 'fresh TOTP consumed');
    verify_test(!tlpi_2fa_verify_once($user_id, $secrets[0], $code), 'TOTP replay refused');
    $codes = tlpi_2fa_codes_new($user_id);
    verify_test(tlpi_2fa_code_use($user_id, $codes[0]) && !tlpi_2fa_code_use($user_id, $codes[0]), 'backup code single use');
    $workers = [];
    $worker = 'require "/var/www/html/wp-load.php"; echo tlpi_2fa_verify_once(' . $user_id . ',' . var_export($secrets[1], true) . ',' . var_export(tlpi_2fa_code_now($secrets[1]), true) . ') ? "accepted" : "rejected";';
    for ($i=0; $i<2; ++$i) {
        $pipes = [];
        $process = proc_open([PHP_BINARY, '-r', $worker], [0=>['pipe','r'], 1=>['pipe','w'], 2=>['pipe','w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('Cannot start concurrency worker');
        fclose($pipes[0]);
        $workers[] = [$process, $pipes];
    }
    $answers = [];
    foreach ($workers as [$process, $pipes]) {
        $answers[] = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        if (proc_close($process) !== 0 || $errors !== '') throw new RuntimeException($errors ?: 'Worker failed');
    }
    sort($answers);
    verify_test($answers === ['accepted','rejected'], 'concurrent TOTP has exactly one winner');
    foreach (['simple','variation'] as $type) {
        $product = $type === 'simple' ? new WC_Product_Simple() : new WC_Product_Variation();
        $product->set_manage_stock(false);
        $product->set_stock_status('outofstock');
        verify_test(!$product->is_in_stock() && $product->has_enough_stock(1), "$type unmanaged outofstock requires stock-status guard");
        $product->set_manage_stock(true);
        $product->set_stock_quantity(0);
        $product->set_backorders('yes');
        $product->set_stock_status('onbackorder');
        verify_test($product->is_in_stock() && $product->has_enough_stock(1), "$type valid backorder remains allowed");
    }
} finally {
    foreach ($tokens as $token) delete_transient('tlpi_2fa_' . $token);
    // Match every candidate step including a possible rollover while the test was running.
    foreach ($secrets as $secret) {
        for ($step=(int) floor(time()/30)-4; $step<=(int) floor(time()/30)+4; ++$step) {
            $key = 'tlpi_2fa_used_' . hash_hmac('sha256', $user_id . '|' . $secret . '|' . $step, wp_salt('auth'));
            wp_clear_scheduled_hook('tlpi_2fa_expire_used_step', [$key]);
            delete_option($key);
        }
    }
    wp_delete_user($user_id);
    echo "Temporary user, pending tokens, replay markers and cron events cleaned\n";
}
