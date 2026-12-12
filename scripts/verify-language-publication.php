<?php
/** Local, read-only policy checks. wp eval-file scripts/verify-language-publication.php */
if (wp_get_environment_type() !== 'local') { WP_CLI::error('Local verification only.'); }
$assert = static function ($condition, $message) {
    if (!$condition) { throw new RuntimeException($message); }
};
$original_user = get_current_user_id();
$enabled_before = get_option('qtranslate_enabled_languages');
$source_before = get_post_field('post_content', 338, 'raw');
$filters = [];
$override = static function ($name, $value) use (&$filters) {
    $callback = static function () use ($value) { return $value; };
    add_filter('pre_option_' . $name, $callback);
    $filters[] = [$name, $callback];
};
try {
    $override('qtranslate_enabled_languages', ['uk', 'en', 'ru']);
    $override('qtranslate_default_language', 'uk');
    $override('educado_language_publication_defaults', ['uk', 'en']);
    $override('options_educado_language_public_en', '0');
    $override('options_educado_language_sitemap_en', '1');
    $override('options_educado_language_public_ru', null);
    $override('options_educado_language_sitemap_ru', null);
    $assert(educado_language_is_public('uk') && educado_language_in_sitemap('uk'), 'Default language must stay available.');
    $assert(!educado_language_is_public('en') && !educado_language_in_sitemap('en'), 'Hidden language must override a stored sitemap flag.');
    $assert(!educado_language_is_public('ru'), 'A newly enabled language must start in preview.');
    $assert(!educado_language_is_public('zz'), 'Unknown language must never become public.');
    wp_set_current_user(0);
    $assert(educado_switcher_languages() === ['uk'], 'Guest switcher leaked preview.');
    ob_start();
    educado_language_switcher();
    $assert(trim(ob_get_clean()) === '', 'A guest with one public language must receive no switcher markup.');
    $administrators = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    $assert(!empty($administrators), 'An existing administrator is needed for the preview check.');
    wp_set_current_user((int) $administrators[0]);
    $assert(in_array('en', educado_switcher_languages(), true), 'Logged-in preview must retain enabled languages.');
    ob_start();
    educado_language_switcher();
    $preview_switcher = ob_get_clean();
    $assert(strpos($preview_switcher, 'hreflang="en"') !== false, 'The editor must retain the preview language link.');
} finally {
    foreach ($filters as [$name, $callback]) { remove_filter('pre_option_' . $name, $callback); }
    wp_set_current_user($original_user);
}
$assert(get_option('qtranslate_enabled_languages') === $enabled_before, 'Editing language configuration changed.');
$assert(get_post_field('post_content', 338, 'raw') === $source_before, 'Content changed during policy verification.');
WP_CLI::success('Publication policy: default, preview, stale sitemap flag, newly enabled language, guest/editor switchers; no content/settings writes.');
