<?php
// Run locally with wp eval-file. Restores every option it touches, even on failure.
if (!defined('WP_CLI') || !WP_CLI || wp_get_environment_type() !== 'local') { exit; }
$option = 'options_educado_language_pages_en';
$before = get_option($option, null);
$user = get_current_user_id();
$post_id = 492;
$check = static function ($condition, $message) { if (!$condition) { throw new RuntimeException($message); } };
try {
    $admins = get_users(['role' => 'administrator', 'number' => 1, 'fields' => 'ID']);
    wp_set_current_user($admins[0]);
    educado_register_language_publication_fields();
    $field = acf_get_field('field_educado_language_pages_en');
    $check($field['type'] === 'checkbox' && isset($field['choices'][$post_id]), 'Checkbox inventory missing');
    update_option($option, [5]);
    $_POST = ['educado_record_publication_nonce' => wp_create_nonce('educado_record_publication_' . $post_id),
        'educado_record_publication' => ['en']];
    do_action('save_post', $post_id, get_post($post_id), true);
    $check(array_map('intval', get_option($option)) === [5, $post_id], 'Record approval did not merge');
    $check(educado_translation_page_ready($post_id, 'en'), 'Approved translation not ready');
    unset($_POST['educado_record_publication']);
    do_action('save_post', $post_id, get_post($post_id), true);
    $check(array_map('intval', get_option($option)) === [5], 'Record unapproval affected other IDs');
    $check(!educado_translation_page_ready($post_id, 'en'), 'Unapproved translation still ready');
    $_POST = ['educado_record_publication' => ['en']];
    do_action('save_post', $post_id, get_post($post_id), true);
    $check(array_map('intval', get_option($option)) === [5], 'Missing nonce accepted');
    $check(apply_filters('acf/update_value/type=checkbox', [], 'options', $field) === [], 'Cannot clear entire list');
    $clean = apply_filters('acf/update_value/type=checkbox', ['5', '492', '492', '0'], 'options', $field);
    $check($clean === [5, $post_id], 'Central selection not normalized');
    update_field($field['key'], ['5', '492'], 'options');
    $check(array_map('intval', get_option($option)) === [5, $post_id], 'ACF save did not update shared storage');
    update_field($field['key'], [], 'options');
    $check((array) get_option($option) === [], 'ACF empty save retained approvals');
    update_option($option, [5]);
    wp_set_current_user(0);
    $check(apply_filters('acf/update_value/type=checkbox', [], 'options', $field) === [5], 'Unauthorized central update accepted');
    echo "PASS: inventory, approval/unapproval, shared readiness, preserve other IDs, nonce, empty list, normalization, authorization.\n";
} finally {
    if ($before === null) { delete_option($option); } else { update_option($option, $before); }
    wp_set_current_user($user);
    $_POST = [];
}
