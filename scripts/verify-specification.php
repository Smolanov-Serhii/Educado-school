<?php
/** Local read-only fixtures for currency, readiness, URL detection and English schema. */
if (wp_get_environment_type() !== 'local') { WP_CLI::error('Local verification only.'); }
$assert = static function ($condition, $message) { if (!$condition) { throw new RuntimeException($message); } };
global $q_config;
$original_language = $q_config['language'];
$original_uri = $GLOBALS['educado_publication_original_uri'];
$fixture = ['educado_currency_en' => ['EUR'], 'pricing_v2_price_rows_0_price_8' => ['600']];
$meta_filter = static function ($value, $id, $key, $single) use (&$fixture) {
    if ($id !== 987654321) { return $value; }
    if ($key === '') { return $fixture; }
    return $single ? ($fixture[$key][0] ?? '') : ($fixture[$key] ?? []);
};
add_filter('get_post_metadata', $meta_filter, 10, 4);
try {
    $q_config['language'] = 'uk';
    $assert(educado_price_currency(987654321) === 'UAH', 'UK currency changed.');
    $q_config['language'] = 'en';
    $assert(educado_price_currency(987654321) === 'UAH', 'Missing EN amount was relabelled EUR.');
    $fixture['pricing_v2_price_rows_0_price_8_en'] = ['15'];
    $assert(educado_price_currency(987654321) === 'EUR', 'Complete EN amounts did not select EUR.');
    global $wp_query;
    $previous_object = $wp_query->queried_object;
    $previous_object_id = $wp_query->queried_object_id;
    $wp_query->queried_object = new WP_Post((object) ['ID' => 987654321]);
    $wp_query->queried_object_id = 987654321;
    try {
        $amounts = apply_filters('acf/format_value/type=group', ['module_price' => '600', 'module_price_en' => '15'], 987654321, ['type' => 'group', 'sub_fields' => []]);
        $assert($amounts['module_price'] === '15', 'EN structured amount was not used.');
        $assert(educado_currency_text('600 UAH / lesson') === '600 EUR / lesson', 'Currency label differs from schema.');
    } finally { $wp_query->queried_object = $previous_object; $wp_query->queried_object_id = $previous_object_id; }
    $field = acf_get_field('field_edp_price_rows');
    $assert(in_array('price_8_en', array_column($field['sub_fields'], 'name'), true), 'EN structured amount field absent.');
    $field = acf_get_field('field_edg_levels');
    $assert(in_array('module_price_en', array_column($field['sub_fields'], 'name'), true), 'EN group level price absent.');
    $q_config['language'] = 'uk';
    $uk_prices = get_field('pricing_v2', 492);
    foreach ([8, 24, 48] as $size) {
        $assert($uk_prices['price_rows'][0]['price_' . $size] === get_post_meta(492, 'pricing_v2_price_rows_0_price_' . $size, true), 'EN companion field overwrote the UK amount.');
    }
    $assert(!educado_pricing_model($uk_prices)['errors'], 'UK pricing model became invalid.');
    $q_config['language'] = 'en';
    $assert(apply_filters('language_attributes', 'lang="en-US"') === 'lang="en"', 'HTML EN code not normalized.');
    $graph = apply_filters('wpseo_schema_graph', [['@type' => 'Organization', '@id' => get_option('home') . '/en/#organization'], ['@type' => 'WebSite']]);
    $assert($graph[0]['@id'] === trailingslashit(get_option('home')) . '#organization', 'Organization ID differs by locale.');
    $assert($graph[1]['inLanguage'] === 'en', 'Schema language missing.');
    $assert(!educado_translation_page_ready((int) get_option('page_on_front'), 'en'), 'Unapproved EN page unexpectedly published.');
    $approved_fixture = static function () { return [5, 492, 338]; };
    add_filter('pre_option_options_educado_language_pages_en', $approved_fixture);
    try {
        foreach (['uk', 'en'] as $language) {
            $q_config['language'] = $language;
            foreach ([5, 492, 338] as $id) { $assert(educado_translation_page_ready($id, 'en'), 'Approved complete translation blocked in ' . $language); }
        }
    } finally { remove_filter('pre_option_options_educado_language_pages_en', $approved_fixture); }
    $GLOBALS['educado_publication_original_uri'] = '/';
    $info = apply_filters('qtranslate_detect_language', ['language' => 'en', 'doing_front_end' => true, 'doredirect' => true]);
    $assert($info['language'] === 'uk' && empty($info['doredirect']), 'Root URL depends on previous locale.');
} finally {
    remove_filter('get_post_metadata', $meta_filter, 10);
    $q_config['language'] = $original_language;
    $GLOBALS['educado_publication_original_uri'] = $original_uri;
}
WP_CLI::success('Currency isolation/fallback, ACF amount editors, HTML/schema language, shared organization, publication and deterministic URL detection passed; no database writes.');
