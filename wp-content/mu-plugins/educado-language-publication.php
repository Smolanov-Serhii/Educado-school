<?php
/**
 * Plugin Name: Educado language publication
 * Description: Separate qTranslate editing languages from public navigation and Yoast sitemaps.
 */
if (!defined('ABSPATH')) { exit; }
$GLOBALS['educado_publication_original_uri'] = $_SERVER['REQUEST_URI'] ?? '/';

function educado_publication_enabled_languages() {
    $languages = get_option('qtranslate_enabled_languages', ['uk']);
    return is_array($languages) ? array_values(array_filter($languages, 'is_string')) : ['uk'];
}

function educado_publication_default_language() {
    return (string) get_option('qtranslate_default_language', 'uk');
}

// Preserve existing visibility on installation. Subsequently enabled languages start in preview.
add_action('plugins_loaded', function () {
    if (defined('QTX_VERSION')) {
        add_option('educado_language_publication_defaults', educado_publication_enabled_languages(), '', false);
    }
}, 0);

function educado_language_is_public($language) {
    if (!in_array($language, educado_publication_enabled_languages(), true)) { return false; }
    if ($language === educado_publication_default_language()) { return true; }
    $saved = get_option('options_educado_language_public_' . $language, null);
    return $saved === null
        ? in_array($language, (array) get_option('educado_language_publication_defaults', []), true)
        : (string) $saved === '1';
}

function educado_language_in_sitemap($language) {
    if (!educado_language_is_public($language)) { return false; }
    if ($language === educado_publication_default_language()) { return true; }
    $saved = get_option('options_educado_language_sitemap_' . $language, null);
    return $saved === null
        ? in_array($language, (array) get_option('educado_language_publication_defaults', []), true)
        : (string) $saved === '1';
}

// Clear the installed page cache when publication changes, including native ACF option saves.
foreach (['added_option', 'updated_option', 'deleted_option'] as $educado_publication_option_hook) {
    add_action($educado_publication_option_hook, function ($name) {
        if (preg_match('/^options_educado_language_(public|sitemap|pages)_/', $name)
            || in_array($name, ['qtranslate_enabled_languages', 'qtranslate_default_language'], true)) {
            do_action('litespeed_purge_all');
        }
    });
}

function educado_switcher_languages() {
    $languages = function_exists('qtranxf_getSortedLanguages')
        ? qtranxf_getSortedLanguages() : educado_publication_enabled_languages();
    return is_user_logged_in() ? $languages : array_values(array_filter($languages, 'educado_language_available_to_guests'));
}

function educado_translation_page_ready($post_id, $language) {
    if ($language === educado_publication_default_language()) { return get_post_status($post_id) === 'publish'; }
    $approved = array_map('intval', (array) get_option('options_educado_language_pages_' . $language, []));
    if (!in_array((int) $post_id, $approved, true) || get_post_status($post_id) !== 'publish') { return false; }
    $translated = static function ($value) use ($language) {
        if (!is_string($value) || $value === '') { return true; }
        if (preg_match('/\[:' . preg_quote($language, '/') . '\](.*?)(?=\[:(?:[a-z]{2})?\])/s', $value, $match)) {
            if (trim(wp_strip_all_tags($match[1])) === '') { return false; }
            if (preg_match('/\[:uk\](.*?)(?=\[:(?:[a-z]{2})?\])/s', $value, $uk)
                && $uk[1] === $match[1] && preg_match('/[А-Яа-яІіЇїЄєҐґ]{2}/u', $match[1])) { return false; }
            return true;
        }
        return !preg_match('/[А-Яа-яІіЇїЄєҐґ]{2}/u', wp_strip_all_tags($value));
    };
    // qTranslate's the_posts filter mutates cached WP_Post fields even for
    // get_post_field(..., 'raw'). Read the stored language segments directly.
    global $wpdb;
    $source = $wpdb->get_row($wpdb->prepare(
        "SELECT post_title, post_content, post_excerpt FROM {$wpdb->posts} WHERE ID = %d", $post_id
    ), ARRAY_A);
    if (!$source) { return false; }
    foreach ($source as $value) {
        if (!$translated($value)) { return false; }
    }
    if (function_exists('acf_get_field')) {
        // qTranslate filters get_post_meta into the current request language.
        // Read stored segments so readiness is identical on UK and EN requests.
        $metadata = [];
        foreach ($wpdb->get_results($wpdb->prepare("SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d", $post_id)) as $row) {
            $metadata[$row->meta_key][] = $row->meta_value;
        }
        foreach ($metadata as $key => $values) {
            if ($key[0] === '_' || empty($metadata['_' . $key][0])) { continue; }
            $field = acf_get_field($metadata['_' . $key][0]);
            if (!$field || !in_array($field['type'], ['text', 'textarea', 'wysiwyg'], true)) { continue; }
            foreach ($values as $value) { if (!$translated($value)) { return false; } }
        }
    }
    return true;
}

function educado_language_available_to_guests($language) {
    return educado_language_is_public($language)
        && ($language === educado_publication_default_language()
            || educado_translation_page_ready((int) get_option('page_on_front'), $language));
}

function educado_translation_url($post_id, $language) {
    $url = get_permalink($post_id);
    return function_exists('qtranxf_convertURL') ? qtranxf_convertURL($url, $language, true, false) : $url;
}

function educado_language_switch_url($language) {
    $object = get_queried_object();
    if (!($object instanceof WP_Post) && is_user_logged_in()) {
        return qtranxf_convertURL('', $language, true, false);
    }
    $id = $object instanceof WP_Post ? (int) $object->ID : 0;
    if ($language !== educado_publication_default_language() && !is_user_logged_in()
        && !educado_translation_page_ready($id, $language)) { $id = (int) get_option('page_on_front'); }
    return educado_translation_url($id ?: (int) get_option('page_on_front'), $language);
}

function educado_publication_requested_language() {
    $path = (string) wp_parse_url($GLOBALS['educado_publication_original_uri'], PHP_URL_PATH);
    $base = (string) wp_parse_url(get_option('home'), PHP_URL_PATH);
    $path = ltrim(substr($path, strlen(rtrim($base, '/'))), '/');
    $prefix = strtolower(explode('/', $path)[0]);
    $query_language = isset($_GET['lang']) && is_string($_GET['lang']) ? strtolower($_GET['lang']) : '';
    foreach (educado_publication_enabled_languages() as $language) {
        if ($prefix === strtolower($language) || $query_language === strtolower($language)) { return $language; }
    }
    return null;
}

// Set both the detection result and cookie before qTranslate builds redirect URLs.
add_filter('qtranslate_detect_language', function ($info) {
    if (!is_admin() && !empty($info['doing_front_end']) && !educado_publication_requested_language()) {
        $info['language'] = educado_publication_default_language();
        unset($info['doredirect']);
    }
    return $info;
}, 20);

// qTranslate's raw mode exposes all language segments; guests must not use it to bypass preview.
add_action('plugins_loaded', function () {
    if (($_GET['qtranslate-mode'] ?? '') === 'raw' && !is_user_logged_in()
        && count(array_filter(educado_publication_enabled_languages(), 'educado_language_is_public')) < count(educado_publication_enabled_languages())) {
        unset($_GET['qtranslate-mode']);
    }
}, 1);

function educado_publication_current_language() {
    return function_exists('qtranxf_getLanguage') ? qtranxf_getLanguage() : educado_publication_default_language();
}

function educado_publication_sitemap_request() {
    $path = (string) wp_parse_url($GLOBALS['educado_publication_original_uri'], PHP_URL_PATH);
    return isset($_GET['sitemap']) || (bool) preg_match('~/(?:sitemap_index|[^/]*sitemap\d*)\.xml$~', rtrim($path, '/'));
}

// Yoast renders XML during pre_get_posts, before template_redirect can protect it.
add_action('init', function () {
    if (!function_exists('qtranxf_getLanguage') || !educado_publication_sitemap_request()) { return; }
    $language = educado_publication_requested_language() ?? educado_publication_current_language();
    if (!educado_language_in_sitemap($language) || !educado_language_available_to_guests($language)) {
        do_action('litespeed_control_set_nocache', 'Educado unpublished language sitemap');
        nocache_headers();
        status_header(404);
        header('X-Robots-Tag: noindex, nofollow', true);
        exit;
    }
}, -10);

add_action('template_redirect', function () {
    if (!function_exists('qtranxf_getLanguage')) { return; }
    $language = educado_publication_current_language();
    $id = (int) get_queried_object_id();
    $hidden = !educado_language_is_public($language)
        || ($language !== educado_publication_default_language() && !educado_translation_page_ready($id, $language));
    $blocked_sitemap = educado_publication_sitemap_request() && !educado_language_in_sitemap($language);
    if (!$hidden && !$blocked_sitemap) { return; }
    if (!defined('DONOTCACHEPAGE')) { define('DONOTCACHEPAGE', true); }
    do_action('litespeed_control_set_nocache', 'Educado language preview');
    nocache_headers();
    header('X-Robots-Tag: noindex, nofollow', true);
    if ($blocked_sitemap || !is_user_logged_in()) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        add_filter('redirect_canonical', '__return_false', PHP_INT_MAX);
        // Yoast handles its XML output on template_redirect; do not let it render a blocked map.
        if ($blocked_sitemap) { exit; }
    }
}, -20);

add_filter('rest_pre_dispatch', function ($result, $server, $request) {
    $language = educado_publication_requested_language() ?? educado_publication_current_language();
    if (!is_user_logged_in() && !educado_language_is_public($language)) {
        return new WP_Error('educado_language_unpublished', 'Not found.', ['status' => 404]);
    }
    if (!is_user_logged_in() && $language !== educado_publication_default_language()
        && preg_match('~^/wp/v2/(?:pages|posts)(?:/(\d+))?/?$~', $request->get_route(), $match)) {
        if (empty($match[1]) || !educado_translation_page_ready((int) $match[1], $language)) {
            return new WP_Error('educado_translation_unpublished', 'Not found.', ['status' => 404]);
        }
    }
    return $result;
}, PHP_INT_MAX, 3);

add_action('pre_get_posts', function ($query) {
    $language = educado_publication_current_language();
    if (is_admin() || is_user_logged_in() || $language === educado_publication_default_language()) { return; }
    $type = $query->get('post_type');
    if (($type === 'post' || !$type) && !$query->is_singular()) {
        $ids = array_filter(array_map('intval', (array) get_option('options_educado_language_pages_' . $language, [])),
            function ($id) use ($language) { return educado_translation_page_ready($id, $language); });
        $existing = $query->get('post__in');
        if ($existing) { $ids = array_intersect($ids, $existing); }
        $query->set('post__in', array_values($ids) ?: [0]);
    }
});

add_filter('wp_robots', function ($robots) {
    $language = educado_publication_current_language();
    if (!educado_language_is_public($language) || ($language !== educado_publication_default_language()
        && !educado_translation_page_ready((int) get_queried_object_id(), $language))) {
        $robots['noindex'] = true;
        $robots['nofollow'] = true;
        unset($robots['index'], $robots['follow']);
    }
    return $robots;
}, 100);
add_filter('wpseo_robots_array', function ($robots) {
    $language = educado_publication_current_language();
    if (!educado_language_is_public($language) || ($language !== educado_publication_default_language()
        && !educado_translation_page_ready((int) get_queried_object_id(), $language))) {
        $robots['index'] = 'noindex';
        $robots['follow'] = 'nofollow';
    }
    return $robots;
}, 100);

// Reuse qTranslate's stylesheet/hreflang renderer, without changing its editing configuration.
add_action('wp_loaded', function () {
    $priority = has_action('wp_head', 'qtranxf_wp_head');
    if ($priority === false) { return; }
    remove_action('wp_head', 'qtranxf_wp_head', $priority);
    add_action('wp_head', function () {
        global $q_config;
        if (!empty($q_config['header_css_on'])) { echo '<style>' . $q_config['header_css'] . '</style>'; }
        $object = get_queried_object();
        $id = $object instanceof WP_Post ? (int) $object->ID : 0;
        if (!$id || is_404() || get_post_meta($id, '_yoast_wpseo_meta-robots-noindex', true) === '1') { return; }
        if (apply_filters('wpseo_sitemap_exclude_post_type', false, get_post_type($id))) { return; }
        $languages = array_values(array_filter(educado_publication_enabled_languages(), function ($language) use ($id) {
            return educado_language_available_to_guests($language) && educado_translation_page_ready($id, $language);
        }));
        if (count($languages) < 2) { return; }
        foreach ($languages as $language) {
            printf('<link rel="alternate" hreflang="%s" href="%s" />' . "\n", esc_attr($language), esc_url(educado_translation_url($id, $language)));
        }
        printf('<link rel="alternate" hreflang="x-default" href="%s" />' . "\n", esc_url(educado_translation_url($id, educado_publication_default_language())));
    }, $priority);
});

// Yoast's cache key is not locale-aware. Generate each localized map with the current policy.
add_filter('wpseo_enable_xml_sitemap_transient_caching', '__return_false', PHP_INT_MAX);
add_filter('wpseo_sitemap_index_links', function ($links) {
    if (!function_exists('qtranxf_convertURL')) { return $links; }
    $localized = [];
    foreach ($links as $link) {
        foreach (educado_publication_enabled_languages() as $language) {
            if (!educado_language_in_sitemap($language) || !educado_language_available_to_guests($language)) { continue; }
            $entry = $link;
            $entry['loc'] = qtranxf_convertURL($link['loc'], $language);
            if ($entry['loc'] !== '') { $localized[$entry['loc']] = $entry; }
        }
    }
    return array_values($localized);
}, 100);
add_filter('wpseo_sitemap_entry', function ($entry, $type, $object) {
    $language = educado_publication_current_language();
    if (!educado_language_in_sitemap($language)) { return false; }
    if ($language !== educado_publication_default_language() && ($type !== 'post'
        || !educado_translation_page_ready((int) $object->ID, $language))) { return false; }
    if (is_array($entry) && isset($entry['loc']) && function_exists('qtranxf_convertURL')) {
        $entry['loc'] = qtranxf_convertURL($entry['loc'], $language);
    }
    return $entry;
}, 100, 3);

function educado_register_language_publication_fields() {
    if (!current_user_can('manage_options') || !function_exists('acf_add_local_field_group')) { return; }
    global $q_config;
    $names = $q_config['language_name'] ?? [];
    $fields = [[
        'key' => 'field_educado_publication_help', 'type' => 'message', 'label' => 'Публікація мов',
        'message' => 'Увімкніть мову в qTranslate-XT, щоб редагувати переклад. Тут визначається його публікація. Приховані мови доступні авторизованим користувачам за мовним посиланням, але не гостям і не пошуковикам. Вимкнені в qTranslate-XT мови тут не відображаються.',
    ]];
    foreach (educado_publication_enabled_languages() as $language) {
        $name = ($names[$language] ?? strtoupper($language)) . ' (' . strtoupper($language) . ')';
        if ($language === educado_publication_default_language()) {
            $fields[] = ['key' => 'field_educado_publication_default', 'type' => 'message', 'label' => $name,
                'message' => 'Основна мова завжди доступна гостям і включена до sitemap.'];
            continue;
        }
        $public_key = 'field_educado_language_public_' . $language;
        $fields[] = ['key' => $public_key, 'name' => 'educado_language_public_' . $language,
            'label' => $name . ': показувати гостям', 'type' => 'true_false', 'ui' => 1,
            'ui_on_text' => 'Публічна', 'ui_off_text' => 'Перевірка',
            'instructions' => 'Вимкнено: лише авторизований перегляд; у гостей прямі посилання повертають 404. Переклади не видаляються.',
            'default_value' => educado_language_is_public($language) ? 1 : 0, 'wrapper' => ['width' => 50]];
        $fields[] = ['key' => 'field_educado_language_sitemap_' . $language, 'name' => 'educado_language_sitemap_' . $language,
            'label' => $name . ': включати до sitemap', 'type' => 'true_false', 'ui' => 1,
            'ui_on_text' => 'Так', 'ui_off_text' => 'Ні',
            'instructions' => 'Додає мовні карти до загального індексу Yoast. Працює лише для публічної мови.',
            'default_value' => educado_language_in_sitemap($language) ? 1 : 0, 'wrapper' => ['width' => 50],
            'conditional_logic' => [[['field' => $public_key, 'operator' => '==', 'value' => '1']]]];
        $fields[] = ['key' => 'field_educado_language_pages_' . $language, 'name' => 'educado_language_pages_' . $language,
            'label' => $name . ': публікація записів', 'type' => 'checkbox',
            'choices' => [], 'return_format' => 'value', 'layout' => 'vertical',
            'instructions' => 'Галочка дозволяє показ перекладу гостям, у перемикачі, hreflang і sitemap за загальними налаштуваннями мови. Без галочки — лише авторизований перегляд. Українська версія не змінюється. Потрібні опублікований запис і готовий переклад; для відкриття мови також дозвольте головну.',
            'wrapper' => ['width' => 100, 'class' => 'educado-publication-list']];
    }
    acf_add_local_field_group(['key' => 'group_educado_language_publication', 'title' => 'Мови: публікація',
        'fields' => $fields, 'menu_order' => -10,
        'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'theme-general-settings']]]]);
}
add_action('acf/init', 'educado_register_language_publication_fields');

// ACF may load a deleted/unsaved option as false rather than applying default_value.
// Render the same initial policy that the frontend uses; keep the saved sitemap preference.
add_filter('acf/load_value/type=true_false', function ($value, $post_id, $field) {
    if (!preg_match('/^educado_language_(public|sitemap)_(.+)$/', $field['name'] ?? '', $match)) { return $value; }
    $saved = get_option('options_' . $field['name'], null);
    if ($saved !== null) { return (string) $saved === '1' ? 1 : 0; }
    return in_array($match[2], (array) get_option('educado_language_publication_defaults', []), true) ? 1 : 0;
}, 20, 3);

require_once __DIR__ . '/educado-publication/admin.php';

add_filter('acf/update_value/type=true_false', function ($value, $post_id, $field) {
    if (strpos($field['name'] ?? '', 'educado_language_') !== 0) { return $value; }
    if (!current_user_can('manage_options')) { return get_option('options_' . $field['name'], '0'); }
    return $value ? 1 : 0;
}, 20, 3);
