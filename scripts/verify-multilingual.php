<?php
/** Run with WP-CLI against the normal local WordPress bootstrap. */
if (wp_get_environment_type() !== 'local') { WP_CLI::error('Run against the local project.'); }
$assert = function ($condition, $message) { if (!$condition) { throw new RuntimeException($message); } };
$before = [has_filter('home_url', 'qtranxf_home_url'), has_filter('home_url', 'qtranxf_admin_home_url')];
$cli_redirect_priority = has_filter('wp_redirect', 'WP_CLI\\Utils\\wp_redirect_handler');
if ($cli_redirect_priority !== false) { remove_filter('wp_redirect', 'WP_CLI\\Utils\\wp_redirect_handler', $cli_redirect_priority); }
$urls = [wp_login_url(admin_url()), network_site_url('wp-login.php', 'login'), apply_filters('wp_redirect', site_url('wp-login.php', 'login'), 302)];
if ($cli_redirect_priority !== false) { add_filter('wp_redirect', 'WP_CLI\\Utils\\wp_redirect_handler', $cli_redirect_priority, 2); }
foreach ($urls as $url) {
    $assert(is_string($url) && $url !== '', 'Login URL missing.');
    $assert(!preg_match('~/(uk|ru|en)/~', wp_parse_url($url, PHP_URL_PATH)), 'Login path became language-specific.');
}
$assert($before === [has_filter('home_url', 'qtranxf_home_url'), has_filter('home_url', 'qtranxf_admin_home_url')], 'URL filters were not restored.');
$catalog = educado_static_catalog();
foreach ($catalog as $key => $entry) {
    foreach (['uk', 'ru', 'en'] as $language) { $assert(!empty($entry[$language]), "Missing $language static text: $key"); }
    preg_match_all('/%\d*\$?[sdf]/', $entry['source'], $source_placeholders);
    foreach (['uk', 'ru', 'en'] as $language) {
        preg_match_all('/%\d*\$?[sdf]/', $entry[$language], $translated_placeholders);
        $assert($source_placeholders[0] === $translated_placeholders[0], "Changed placeholders: $key $language");
    }
}
$assert(has_filter('acf/format_value/type=image') !== false, 'ACF image translation missing.');
$assert(get_option('qtranslate_enabled_languages') === ['uk', 'en'], 'Unexpected languages.');
$assert(educado_lead_locale(['site_locale' => 'en_US'])['code'] === 'en_US', 'English lead locale missing.');
$assert(educado_lead_locale(['site_locale' => 'uk'])['code'] === 'uk', 'Ukrainian lead locale differs from configuration.');
ob_start();
educado_form_locale_field();
$locale_field = ob_get_clean();
$assert(strpos($locale_field, 'name="site_locale"') !== false, 'Form locale field missing.');
$default_field = apply_filters('acf/load_field', ['type' => 'text', 'default_value' => 'Розтермінування від школи']);
$assert(qtranxf_use('en', $default_field['default_value']) === 'School instalment plan', 'Unsaved ACF default was not translated.');
global $q_config;
$original_language = $q_config['language'];
try {
    $q_config['language'] = 'en';
    $filter_fields = get_post_meta(1389, '_search-filter-fields', true);
    $filter_rows = get_post_meta(1389, '_search-filter-fields', false);
    $assert($filter_fields[0]['heading'] === 'Choose a language', 'Filter heading was not translated.');
    $assert($filter_fields[0]['all_items_label'] === 'All languages', 'Filter default option was not translated.');
    $assert($filter_fields[0]['taxonomy_name'] === 'language', 'Filter query taxonomy was changed.');
    $assert($filter_rows === [$filter_fields], 'Metadata single/multiple value shape changed.');
} finally { $q_config['language'] = $original_language; }
WP_CLI::success(count($catalog) . ' static entries have all three languages; login URLs generated and filters restored. Peak memory: ' . round(memory_get_peak_usage(true) / 1048576) . ' MB.');
