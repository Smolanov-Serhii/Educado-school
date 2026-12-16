<?php
/** Local, read-only regression: a UK main query must not hide an approved EN homepage. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { exit; }
global $q_config, $wp_query;
$original_language = $q_config['language'];
$original_query = $wp_query;
$original_user = get_current_user_id();
$home = (int) get_option('page_on_front');
$approved = [$home];
$public = static function () { return '1'; };
$pages = static function () use (&$approved) { return $approved; };
try {
    wp_set_current_user(0);
    $q_config['language'] = 'uk';
    add_filter('pre_option_options_educado_language_public_en', $public);
    add_filter('pre_option_options_educado_language_pages_en', $pages);
    $wp_query = new WP_Query(['page_id' => $home]);
    if (strpos(get_post_field('post_title', $home, 'raw'), '[:en]') !== false) {
        throw new RuntimeException('Fixture did not reproduce qTranslate localized post cache.');
    }
    if (!educado_translation_page_ready($home, 'en')
        || !educado_language_available_to_guests('en')
        || !in_array('en', educado_switcher_languages(), true)) {
        throw new RuntimeException('UK main query hid approved EN because cached post fields were translated.');
    }
    $approved = [];
    if (educado_translation_page_ready($home, 'en') || educado_language_available_to_guests('en')) {
        throw new RuntimeException('Unapproved homepage became public.');
    }
    WP_CLI::success('Translated post cache does not hide approved EN; unapproved homepage remains hidden. No database writes.');
} finally {
    remove_filter('pre_option_options_educado_language_public_en', $public);
    remove_filter('pre_option_options_educado_language_pages_en', $pages);
    $q_config['language'] = $original_language;
    $wp_query = $original_query;
    wp_set_current_user($original_user);
}
