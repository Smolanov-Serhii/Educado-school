<?php
/** Local regression: stale EN indexables must not override explicit UK SEO fields. */
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { exit; }
global $q_config, $wp_query;
$original_language = $q_config['language'];
$original_query = $wp_query;
$metadata = static function ($value, $post_id, $key, $single) {
    if ($post_id !== 492) { return $value; }
    if ($key === '_yoast_wpseo_title') { return ['[:uk]Італійська мова — EDUCADO[:en]Italian Lessons — EDUCADO[:]']; }
    if ($key === '_yoast_wpseo_metadesc') { return ['[:uk]Вивчайте італійську з EDUCADO.[:en]Learn Italian with EDUCADO.[:]']; }
    if (in_array($key, ['_yoast_wpseo_opengraph-title', '_yoast_wpseo_opengraph-description'], true)) { return ['']; }
    return $value;
};
try {
    $wp_query = new WP_Query(['page_id' => 492]);
    add_filter('get_post_metadata', $metadata, PHP_INT_MAX, 4);
    foreach (['uk' => ['Італійська мова — EDUCADO', 'Вивчайте італійську з EDUCADO.'],
              'en' => ['Italian Lessons — EDUCADO', 'Learn Italian with EDUCADO.']] as $language => $expected) {
        $q_config['language'] = $language;
        if (apply_filters('wpseo_title', 'Stale English title') !== $expected[0]
            || apply_filters('wpseo_metadesc', 'Stale English description') !== $expected[1]) {
            throw new RuntimeException('Wrong explicit SEO language: ' . $language);
        }
        $schema = apply_filters('wpseo_schema_graph', [['@type' => 'WebPage', 'name' => 'Stale title', 'description' => 'Stale description']]);
        if ($schema[0]['name'] !== $expected[0] || $schema[0]['description'] !== $expected[1]) {
            throw new RuntimeException('Wrong schema SEO language: ' . $language);
        }
    }
    $q_config['language'] = 'uk';
    if (apply_filters('wpseo_opengraph_title', 'Stale English title') !== 'Італійська мова — EDUCADO'
        || apply_filters('wpseo_opengraph_desc', 'Stale English description') !== 'Вивчайте італійську з EDUCADO.') {
        throw new RuntimeException('Social fallback did not use localized primary SEO fields.');
    }
    $empty = static function ($value, $post_id, $key) {
        return $post_id === 492 && strpos($key, '_yoast_wpseo_') === 0 ? [''] : $value;
    };
    add_filter('get_post_metadata', $empty, PHP_INT_MAX, 3);
    try {
        if (apply_filters('wpseo_opengraph_title', 'Native social fallback') !== 'Native social fallback') {
            throw new RuntimeException('Empty UK primary/social fields lost native Yoast fallback.');
        }
    } finally { remove_filter('get_post_metadata', $empty, PHP_INT_MAX); }
    WP_CLI::success('Explicit UK/EN SEO and localized social fallbacks override stale indexables; empty UK fields preserve native fallback. No database writes.');
} finally {
    remove_filter('get_post_metadata', $metadata, PHP_INT_MAX);
    $q_config['language'] = $original_language;
    $wp_query = $original_query;
}
