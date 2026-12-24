<?php
// One-time import from the previous theme version, before switching to DB groups.
defined('WP_CLI') && WP_CLI || exit;
global $wpdb;
if (!function_exists('acf_import_field_group') || get_stylesheet() !== 'educadotheme'
    || !in_array(get_option('home'), ['https://educado-school.loc','https://educado.school'], true)) {
    WP_CLI::error('Unexpected target');
}
$groups = $keys = [];
$collect = static function ($fields) use (&$collect, &$keys) {
    foreach ($fields as $field) {
        $keys[] = $field['key'];
        $collect($field['sub_fields'] ?? []);
    }
};
foreach (['hub','test'] as $scope) {
    $group = acf_get_field_group('group_ed_test_'.$scope);
    if (($group['local'] ?? '') !== 'php' || !empty($group['ID'])) WP_CLI::error('Expected PHP groups');
    $group['fields'] = acf_get_fields($group);
    $group = acf_prepare_field_group_for_export($group);
    if (empty($group['fields'])) WP_CLI::error('Empty export');
    $keys[] = $group['key'];
    $collect($group['fields']);
    $groups[] = $group;
}
if (count(array_unique($keys)) !== count($keys)) WP_CLI::error('Duplicate keys');
$lookup = $wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('acf-field','acf-field-group') AND post_name IN (".implode(',',array_fill(0,count($keys),'%s')).")",$keys);
if ($wpdb->get_var($lookup) !== '0') WP_CLI::error('Existing keys, import cancelled');
echo count($keys).' keys '.hash('sha256',serialize($groups)).PHP_EOL;
if (!in_array('apply',$args,true)) return;
if (false === $wpdb->query('START TRANSACTION')) WP_CLI::error('Cannot start transaction');
try {
    foreach ($groups as $group) {
        $saved = acf_import_field_group($group);
        if (empty($saved['ID']) || $wpdb->last_error) throw new Exception('Import failed');
        echo $group['key'].' '.$saved['ID'].PHP_EOL;
    }
    if ((int)$wpdb->get_var($lookup) !== count($keys)) throw new Exception('Keys mismatch');
    $wpdb->query('COMMIT');
} catch (Throwable $e) {
    $wpdb->query('ROLLBACK');
    WP_CLI::error($e->getMessage());
}
