<?php
/** Shared per-record approval controls. Storage stays compatible with the original allowlist. */
if (!defined('ABSPATH')) { exit; }

function educado_publication_record_types() {
    return array_values(array_diff(get_post_types(['public' => true]), ['attachment']));
}

add_filter('acf/load_field/type=checkbox', function ($field) {
    if (!preg_match('/^educado_language_pages_([a-z]+)$/', $field['name'] ?? '')) { return $field; }
    $records = get_posts(['post_type' => educado_publication_record_types(),
        'post_status' => ['publish', 'draft', 'pending', 'future', 'private'], 'numberposts' => -1,
        'orderby' => 'title', 'order' => 'ASC', 'suppress_filters' => true]);
    $field['choices'] = [];
    foreach ($records as $record) {
        $type = get_post_type_object($record->post_type);
        $status = get_post_status_object($record->post_status);
        $title = function_exists('qtranxf_use') ? qtranxf_use(educado_publication_default_language(), $record->post_title, false) : $record->post_title;
        $field['choices'][$record->ID] = sprintf('%s — %s, %s, ID %d%s',
            $title ?: '(Без назви)', $type->labels->singular_name, $status->label, $record->ID,
            $record->ID === (int) get_option('page_on_front') ? ' — ГОЛОВНА' : '');
    }
    // Keep saved approvals outside the visible statuses (e.g. trash) until explicitly removed.
    foreach ((array) get_option('options_' . $field['name'], []) as $id) {
        if (!isset($field['choices'][(int) $id])) { $field['choices'][(int) $id] = 'Недоступний запис — ID ' . (int) $id; }
    }
    return $field;
});

add_filter('acf/update_value/type=checkbox', function ($value, $post_id, $field) {
    if (!preg_match('/^educado_language_pages_([a-z]+)$/', $field['name'] ?? '')) { return $value; }
    if (!current_user_can('manage_options')) { return get_option('options_' . $field['name'], []); }
    return array_values(array_unique(array_filter(array_map('absint', (array) $value))));
}, 20, 3);

add_action('add_meta_boxes', function ($post_type, $post) {
    if (!in_array($post_type, educado_publication_record_types(), true)) { return; }
    $type = get_post_type_object($post_type);
    if (!current_user_can($type->cap->publish_posts) || !current_user_can('edit_post', $post->ID)) { return; }
    add_meta_box('educado-translation-publication', 'Публікація перекладів', function ($post) {
        wp_nonce_field('educado_record_publication_' . $post->ID, 'educado_record_publication_nonce');
        global $q_config;
        foreach (educado_publication_enabled_languages() as $language) {
            if ($language === educado_publication_default_language()) { continue; }
            $approved = in_array($post->ID, array_map('intval', (array) get_option('options_educado_language_pages_' . $language, [])), true);
            echo '<p><label><input type="checkbox" name="educado_record_publication[]" value="' . esc_attr($language) . '" ' . checked($approved, true, false) . '> ';
            echo esc_html(($q_config['language_name'][$language] ?? strtoupper($language)) . ': дозволити публікацію') . '</label></p>';
            $state = !educado_language_is_public($language) ? 'Мова прихована глобально: гості ще не бачать переклад.'
                : (educado_translation_page_ready($post->ID, $language) ? 'Переклад дозволений і готовий до показу.' : 'Переклад ще прихований: перевірте галочку, статус запису та заповнення перекладу.');
            echo '<p class="description">' . esc_html($state) . '</p>';
        }
        echo '<p class="description">Галочка керує лише цією мовною версією: гості, перемикач, hreflang і sitemap. Загальні налаштування мови та Yoast також враховуються. Збережіть кнопкою «Оновити». Українська версія зберігається.</p>';
    }, $post_type, 'side', 'high');
}, 10, 2);

add_action('save_post', function ($post_id, $post) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)
        || !isset($_POST['educado_record_publication_nonce'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['educado_record_publication_nonce'])), 'educado_record_publication_' . $post_id)) { return; }
    $type = get_post_type_object($post->post_type);
    if (!$type || !in_array($post->post_type, educado_publication_record_types(), true)
        || !current_user_can('edit_post', $post_id) || !current_user_can($type->cap->publish_posts)) { return; }
    $selected = isset($_POST['educado_record_publication']) && is_array($_POST['educado_record_publication'])
        ? array_map('sanitize_key', wp_unslash($_POST['educado_record_publication'])) : [];
    foreach (educado_publication_enabled_languages() as $language) {
        if ($language === educado_publication_default_language()) { continue; }
        $option = 'options_educado_language_pages_' . $language;
        $ids = array_values(array_diff(array_map('intval', (array) get_option($option, [])), [$post_id]));
        if (in_array($language, $selected, true)) { $ids[] = $post_id; }
        update_option($option, array_values(array_unique($ids)), false);
    }
}, 30, 2);

add_action('admin_enqueue_scripts', function () {
    if (($_GET['page'] ?? '') !== 'theme-general-settings') { return; }
    $base = plugins_url('', __FILE__);
    wp_enqueue_style('educado-publication-admin', $base . '/admin.css', [], filemtime(__DIR__ . '/admin.css'));
    wp_enqueue_script('educado-publication-admin', $base . '/admin.js', ['acf-input'], filemtime(__DIR__ . '/admin.js'), true);
});
