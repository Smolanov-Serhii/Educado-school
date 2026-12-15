<?php
/** Shared language output and the editable static copy catalog. */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/multilingual-currency.php';
require_once __DIR__ . '/multilingual-seo.php';

function educado_current_language() {
    return function_exists('qtranxf_getLanguage') ? qtranxf_getLanguage() : 'uk';
}

function educado_use_legacy_english($enabled) {
    // The original Ukrainian URL for foreigners already used English forms.
    return $enabled === true && educado_current_language() === 'uk';
}

function educado_language_value($value) {
    return is_string($value) && function_exists('qtranxf_useCurrentLanguageIfNotFoundUseDefaultLanguage')
        ? qtranxf_useCurrentLanguageIfNotFoundUseDefaultLanguage($value) : $value;
}

function educado_lead_locale($request = null) {
    global $q_config;
    $locales = [
        'uk' => ['code' => 'uk', 'name' => 'Українська'],
        'en' => ['code' => 'en_US', 'name' => 'English'],
        'ru' => ['code' => 'ru_RU', 'name' => 'Русский'],
    ];
    $request = is_array($request) ? $request : $_POST;
    $submitted = $request['site_locale'] ?? '';
    $language = is_string($submitted) ? strtolower(explode('-', str_replace('_', '-', $submitted))[0]) : '';
    if (!isset($locales[$language])) { $language = educado_current_language(); }
    $locale = $locales[$language] ?? $locales['uk'];
    if (isset($q_config['locale'][$language]) && is_string($q_config['locale'][$language])) {
        $locale['code'] = $q_config['locale'][$language];
    }
    return $locale;
}

function educado_form_locale_field() {
    $locale = educado_lead_locale(['site_locale' => educado_current_language()]);
    echo '<input type="hidden" name="site_locale" value="' . esc_attr($locale['code']) . '">';
}

function educado_lead_locale_html() {
    $locale = educado_lead_locale();
    return '<p><strong>Мова заявки:</strong> ' . esc_html($locale['name'] . ' (' . $locale['code'] . ')') . '</p>';
}

function educado_static_catalog() {
    static $catalog;
    if ($catalog === null) {
        $catalog = json_decode(file_get_contents(__DIR__ . '/i18n/static-texts.json'), true) ?: [];
    }
    return $catalog;
}

function educado_text($key) {
    $catalog = educado_static_catalog();
    if (!isset($catalog[$key])) { return ''; }
    $entry = $catalog[$key];
    $value = get_option('options_educado_static_' . $key, null);
    if (!is_string($value) || $value === '') {
        return educado_currency_text($entry[educado_current_language()] ?? $entry['uk']);
    }
    return educado_currency_text(educado_language_value($value));
}

// Unsaved ACF text fields use their registered default rather than postmeta.
// Give defaults from the static catalog the same language parts as saved copy.
add_filter('acf/load_field', function ($field) {
    if (!in_array($field['type'] ?? '', ['text', 'textarea', 'wysiwyg'], true) || !is_string($field['default_value'] ?? null)) {
        return $field;
    }
    $key = 'text_' . substr(hash('sha256', $field['default_value']), 0, 12);
    $entry = educado_static_catalog()[$key] ?? null;
    if ($entry) {
        $field['default_value'] = '[:uk]' . $entry['uk'] . '[:ru]' . $entry['ru'] . '[:en]' . $entry['en'] . '[:]';
    }
    return $field;
}, 20);

// Search & Filter stores its public labels in a private serialized configuration,
// outside ACF. Localize only presentation keys, including on AJAX form refreshes.
add_filter('get_post_metadata', function ($check, $post_id, $meta_key, $single) {
    static $reading = false;
    if ($reading || $meta_key !== '_search-filter-fields' || (is_admin() && !wp_doing_ajax())) {
        return $check;
    }
    $fields = $check;
    if ($fields === null) {
        $reading = true;
        try { $fields = get_post_meta($post_id, $meta_key, false); }
        finally { $reading = false; }
    }
    if (!is_array($fields)) { return $check; }
    array_walk_recursive($fields, function (&$value, $key) {
        if (!is_string($value) || !in_array($key, ['heading', 'all_items_label', 'accessibility_label', 'placeholder', 'no_results_message'], true)) { return; }
        $catalog_key = 'text_' . substr(hash('sha256', $value), 0, 12);
        if (isset(educado_static_catalog()[$catalog_key])) { $value = educado_text($catalog_key); }
    });
    // The metadata short-circuit contract requires rows even for $single=true.
    return $fields;
}, 20, 4);

add_action('acf/init', function () {
    acf_add_options_sub_page([
        'page_title' => 'Тексти статичні', 'menu_title' => 'Тексти статичні',
        'menu_slug' => 'educado-static-texts', 'parent_slug' => 'theme-general-settings',
        'capability' => 'manage_options', 'redirect' => false,
    ]);
    $fields = [];
    foreach (educado_static_catalog() as $key => $entry) {
        $fields[] = [
            'key' => 'field_educado_static_' . $key, 'name' => 'educado_static_' . $key,
            'label' => wp_strip_all_tags($entry['uk']), 'type' => 'textarea', 'rows' => 2,
            'new_lines' => '', 'default_value' => '[:uk]' . $entry['uk'] . '[:ru]' . $entry['ru'] . '[:en]' . $entry['en'] . '[:]',
        ];
    }
    acf_add_local_field_group([
        'key' => 'group_educado_static_texts', 'title' => 'Тексти статичні', 'fields' => $fields,
        'location' => [[['param' => 'options_page', 'operator' => '==', 'value' => 'educado-static-texts']]],
    ]);
});

function educado_language_switcher_languages() {
    if (!function_exists('qtranxf_convertURL')) { return []; }
    return function_exists('educado_switcher_languages') ? educado_switcher_languages()
        : (function_exists('qtranxf_getSortedLanguages') ? qtranxf_getSortedLanguages() : ['uk', 'en']);
}

function educado_language_switcher($context = 'header') {
    $enabled = educado_language_switcher_languages();
    if (count($enabled) < 2) { return; }
    $current = educado_current_language();
    $navigation_labels = ['uk' => 'Мова сайту', 'ru' => 'Язык сайта', 'en' => 'Website language'];
    $language_names = ['uk' => 'Українська', 'ru' => 'Русский', 'en' => 'English'];
    $short_labels = ['uk' => 'UK', 'ru' => 'RU', 'en' => 'EN'];
    if ($context === 'footer') {
        echo '<nav class="ed-language-switcher ed-language-switcher--footer" aria-label="' . esc_attr($navigation_labels[$current] ?? $navigation_labels['uk']) . '">';
        foreach ($enabled as $language) {
            printf('<a class="ed-language-switcher__link%s" href="%s" lang="%s" hreflang="%s"%s>%s</a>',
                $language === $current ? ' is-current' : '', esc_url(educado_language_switch_url($language)), esc_attr($language),
                esc_attr($language),
                $language === $current ? ' aria-current="true"' : '', esc_html($language_names[$language] ?? strtoupper($language)));
        }
        echo '</nav>';
        return;
    }
    echo '<nav class="ed-language-switcher" aria-label="' . esc_attr($navigation_labels[$current] ?? $navigation_labels['uk']) . '">';
    foreach ($short_labels as $language => $label) {
        if (!in_array($language, $enabled, true)) { continue; }
        $selected = $language === $current;
        printf('<a class="ed-language-switcher__link ed-language-switcher__desktop%s" href="%s" lang="%s" hreflang="%s"%s aria-label="%s">%s</a>',
            $selected ? ' is-current' : '', esc_url(educado_language_switch_url($language)),
            esc_attr($language), esc_attr($language), $selected ? ' aria-current="true"' : '',
            esc_attr($language_names[$language]), esc_html($label));
    }
    echo '<details class="ed-language-switcher__mobile"><summary aria-label="' . esc_attr(($navigation_labels[$current] ?? $navigation_labels['uk']) . ': ' . ($language_names[$current] ?? $language_names['uk'])) . '"><span>' . esc_html($short_labels[$current] ?? $short_labels['uk']) . '</span><svg width="10" height="6" viewBox="0 0 10 6" fill="none" aria-hidden="true"><path d="m1 1 4 4 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg></summary><div class="ed-language-switcher__menu">';
    foreach ($short_labels as $language => $label) {
        if (!in_array($language, $enabled, true)) { continue; }
        $selected = $language === $current;
        printf('<a class="ed-language-switcher__link%s" href="%s" lang="%s" hreflang="%s"%s><span>%s</span>%s</a>',
            $selected ? ' is-current' : '', esc_url(educado_language_switch_url($language)),
            esc_attr($language), esc_attr($language), ($selected ? ' aria-current="true"' : '') . ' aria-label="' . esc_attr($language_names[$language]) . '"', esc_html($label),
            $selected ? '<svg width="14" height="14" viewBox="0 0 14 14" fill="none" aria-hidden="true"><path d="m3 7 2.5 2.5L11 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>' : '');
    }
    echo '</div></details>';
    echo '</nav>';
}

add_action('wp_enqueue_scripts', function () {
    $path = get_template_directory() . '/assets/css/multilingual.css';
    wp_enqueue_style('educado-multilingual', get_template_directory_uri() . '/assets/css/multilingual.css', ['ed-main'], filemtime($path));
    wp_localize_script('ed-main', 'educadoI18n', [
        'submitError' => educado_text('text_' . substr(hash('sha256', 'Не вдалося відправити заявку. Спробуйте ще раз.'), 0, 12)),
        'selected' => educado_text('text_' . substr(hash('sha256', 'Обрано: <br>'), 0, 12)),
    ]);
}, 30);

add_filter('wp_get_attachment_image_attributes', function ($attributes) {
    foreach (['alt', 'title'] as $key) {
        if (isset($attributes[$key])) { $attributes[$key] = educado_language_value($attributes[$key]); }
    }
    return $attributes;
}, 20);

add_filter('acf/format_value/type=image', function ($value) {
    if (is_array($value)) {
        foreach (['alt', 'title', 'caption', 'description'] as $key) {
            if (isset($value[$key])) { $value[$key] = educado_language_value($value[$key]); }
        }
    }
    return $value;
}, 30);

// Custom schema builders read raw Yoast metadata and terms outside the normal presenters.
add_filter('get_the_terms', function ($terms) {
    if (!is_array($terms) || is_admin()) { return $terms; }
    foreach ($terms as $i => $term) {
        $terms[$i] = clone $term;
        $terms[$i]->name = educado_language_value($term->name);
        $terms[$i]->description = educado_language_value($term->description);
    }
    return $terms;
});

/** Yoast's existing indexables may contain only one language after CLI imports. */
foreach ([
    'wpseo_title' => 'title', 'wpseo_metadesc' => 'metadesc',
    'wpseo_opengraph_title' => 'opengraph-title', 'wpseo_opengraph_desc' => 'opengraph-description',
    'wpseo_twitter_title' => 'twitter-title', 'wpseo_twitter_description' => 'twitter-description',
] as $hook => $meta_key) {
    add_filter($hook, function ($value) use ($meta_key) {
        // Indexables can retain EN after editing a translation. Explicit fields
        // must use the current language; keep native UK fallbacks for empty fields.
        $uk = educado_current_language() === 'uk';
        if ($uk && !is_singular()) { return $value; }
        if (!is_singular()) { return educado_language_value($value); }
        $post = get_queried_object();
        $raw = get_post_meta($post->ID, '_yoast_wpseo_' . $meta_key, true);
        if (!$raw && in_array($meta_key, ['opengraph-title', 'twitter-title'], true)) {
            $raw = get_post_meta($post->ID, '_yoast_wpseo_title', true);
        }
        if (!$raw && in_array($meta_key, ['opengraph-description', 'twitter-description'], true)) {
            $raw = get_post_meta($post->ID, '_yoast_wpseo_metadesc', true);
        }
        if ($uk && !$raw) { return $value; }
        if (!$raw) { return educado_language_value($value); }
        $raw = educado_language_value($raw);
        return function_exists('wpseo_replace_vars') ? wpseo_replace_vars($raw, $post) : $raw;
    }, 100);
}

// qTranslate's Intl formatter changes native Ukrainian month capitalization.
// Ukrainian dates retain WordPress's original output; other locales stay translated.
add_action('wp_loaded', function () {
    if (educado_current_language() === 'uk') {
        remove_filter('get_the_date', 'qtranxf_dateFromPostForCurrentLanguage', 0);
    }
});
