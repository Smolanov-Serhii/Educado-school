<?php
/** Read-only WP-CLI release preflight. Usage: wp eval-file scripts/verify-seo-release.php production */
if (!defined('WP_CLI') || !WP_CLI) { exit; }
$mode = $args[0] ?? 'production';
if (!in_array($mode, ['local', 'production'], true)) { WP_CLI::error('Expected local or production.'); }
global $wpdb;
$raw = [];
foreach (['home', 'siteurl', 'blog_public'] as $name) {
    $raw[$name] = $wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s", $name));
}
$environment = wp_get_environment_type();
$effective_public = (string) get_option('blog_public');
$errors = [];
if ($raw['blog_public'] !== '1') { $errors[] = 'Stored blog_public must stay 1; do not migrate a global indexing prohibition.'; }
if ($mode === 'production') {
    foreach (['home', 'siteurl'] as $name) {
        if (wp_parse_url($raw[$name], PHP_URL_HOST) !== 'educado.school') { $errors[] = "$name must use educado.school."; }
        if (wp_parse_url($raw[$name], PHP_URL_SCHEME) !== 'https') { $errors[] = "$name must use HTTPS."; }
    }
    if ($environment !== 'production') { $errors[] = 'Production environment required; never copy local wp-config.php.'; }
    if ($effective_public !== '1') { $errors[] = 'Effective indexing is disabled.'; }
    $local_domain = '%educado-school.loc%';
    $queries = [
        $wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_content LIKE %s OR post_excerpt LIKE %s", $local_domain, $local_domain),
        $wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_value LIKE %s", $local_domain),
        $wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->options} WHERE (option_name IN ('home','siteurl','blogname','blogdescription') OR option_name LIKE %s) AND option_value LIKE %s", $wpdb->esc_like('options_') . '%', $local_domain),
    ];
    $local_links = 0;
    foreach ($queries as $query) {
        $local_links += (int) $wpdb->get_var($query);
        if ($wpdb->last_error) { $errors[] = 'A local-domain verification query failed.'; }
    }
    if ($local_links) { $errors[] = 'Local-domain references remain in content or public options.'; }
    if (function_exists('educado_language_is_public') && !educado_language_is_public('uk')) {
        $errors[] = 'Ukrainian must remain public.';
    }
    if (function_exists('educado_language_in_sitemap') && !educado_language_in_sitemap('uk')) {
        $errors[] = 'Ukrainian must remain in sitemap.';
    }
} else {
    if ($environment !== 'local' || wp_parse_url($raw['home'], PHP_URL_HOST) !== 'educado-school.loc') {
        $errors[] = 'The local check is scoped to the configured clone.';
    }
    if ($effective_public !== '0') { $errors[] = 'Expected runtime noindex protection on the local clone.'; }
    $robots = apply_filters('wp_robots', []);
    if (empty($robots['noindex'])) { $errors[] = 'Local runtime robots protection is missing.'; }
    if (apply_filters('pre_wp_mail', null, []) !== false) { $errors[] = 'Local outbound-mail protection is missing.'; }
    if (!is_wp_error(apply_filters('pre_http_request', false, [], 'https://example.org/'))) {
        $errors[] = 'Local external-HTTP protection is missing.';
    }
}
$home_id = (int) get_option('page_on_front');
if (get_post_meta($home_id, '_yoast_wpseo_meta-robots-noindex', true) === '1') {
    $errors[] = 'Yoast explicitly forbids indexing the homepage.';
}
if ($errors) { WP_CLI::error(implode(' ', $errors)); }
WP_CLI::success("$mode SEO preflight passed. Stored indexing is enabled; environment-specific policy is correct.");
