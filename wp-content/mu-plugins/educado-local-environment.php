<?php
/**
 * Plugin Name: Educado local environment
 * Description: Prevent outbound mail, external HTTP and indexing in the local clone.
 */
if (!defined('ABSPATH')) { exit; }

/** Apply only to the allowlisted clone, never to the production host. */
function educado_local_guard_applies($environment, $home_url, $request_host, $is_cli, $root_path) {
    $local_hosts = ['educado-school.loc', 'www.educado-school.loc'];
    $home_host = strtolower((string) parse_url($home_url, PHP_URL_HOST));
    $root_name = basename(rtrim(str_replace('\\', '/', $root_path), '/'));
    if ($environment !== 'local' || !in_array($home_host, $local_hosts, true) || $root_name !== 'educado-school.loc') {
        return false;
    }
    if ($is_cli) { return true; }
    $host = strtolower((string) parse_url('http://' . $request_host, PHP_URL_HOST));
    return in_array($host, array_merge($local_hosts, ['localhost', '127.0.0.1', '127.0.1.11', '[::1]']), true);
}

if (!educado_local_guard_applies(wp_get_environment_type(), (string) get_option('home'),
    $_SERVER['HTTP_HOST'] ?? '', (defined('WP_CLI') && WP_CLI) || PHP_SAPI === 'cli', ABSPATH)) { return; }

add_filter('pre_wp_mail', '__return_false', PHP_INT_MAX);
add_filter('pre_http_request', function ($preempt, $args, $url) {
    $host = strtolower((string) wp_parse_url($url, PHP_URL_HOST));
    if (in_array($host, ['localhost', '127.0.0.1', 'educado-school.loc', 'www.educado-school.loc'], true)) {
        return $preempt;
    }
    return new WP_Error('educado_local_http_blocked', 'External HTTP requests are disabled in the local clone.');
}, PHP_INT_MAX, 3);
// Keep wp-admin showing the real transferable setting; only runtime front output is private.
add_filter('pre_option_blog_public', function ($pre) { return is_admin() ? $pre : '0'; });
add_filter('wp_robots', function ($robots) {
    $robots['noindex'] = true;
    $robots['nofollow'] = true;
    return $robots;
});
