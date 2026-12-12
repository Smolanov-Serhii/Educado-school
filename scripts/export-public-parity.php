<?php
/** Read-only public content/structure export. Invoke through WP-CLI eval-file only. */
if (!defined('WP_CLI') || !WP_CLI) { exit; }
global $wpdb;
$types = ['page', 'post', 'price', 'courses', 'programs', 'reviews', 'teachers', 'nav_menu_item', 'attachment', 'search-filter-widget'];
$placeholders = implode(',', array_fill(0, count($types), '%s'));
$posts = $wpdb->get_results($wpdb->prepare(
    "SELECT ID,post_type,post_status,post_parent,post_author,post_date,post_date_gmt,post_modified,post_modified_gmt,post_name,post_title,post_content,post_excerpt,post_mime_type,comment_status,ping_status,menu_order,guid FROM {$wpdb->posts} WHERE post_type IN ($placeholders) AND (post_status IN ('publish','draft','pending','private','future') OR post_type='attachment') ORDER BY ID", $types
), ARRAY_A);
$ids = array_column($posts, 'ID');
$id_list = implode(',', array_map('intval', $ids)) ?: '0';
$decode = static function ($value) { return maybe_unserialize($value); };
$meta = $wpdb->get_results("SELECT meta_id,post_id,meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id IN ($id_list) AND meta_key NOT IN ('_edit_lock','_edit_last') ORDER BY post_id,meta_key,meta_id", ARRAY_A);
foreach ($meta as &$row) { $row['meta_value'] = $decode($row['meta_value']); }
unset($row);
$options = [];
$public_options = ['blogname', 'blogdescription', 'site_icon', 'show_on_front', 'page_on_front', 'page_for_posts', 'permalink_structure', 'wpseo_titles', 'theme_mods_educadotheme'];
foreach ($wpdb->get_results("SELECT option_name,option_value FROM {$wpdb->options} ORDER BY option_name", ARRAY_A) as $row) {
    $name = $row['option_name'];
    if ((!preg_match('/^_?options_/', $name) && !in_array($name, $public_options, true))
        || preg_match('/password|secret|token|credential|smtp|api.?key|captcha|site.?key/i', $name)) { continue; }
    $options[$name] = $decode($row['option_value']);
}
$terms = $wpdb->get_results("SELECT t.term_id,t.name,t.slug,tt.term_taxonomy_id,tt.taxonomy,tt.description,tt.parent,tt.count FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} tt ON tt.term_id=t.term_id ORDER BY tt.term_taxonomy_id", ARRAY_A);
$relations = $wpdb->get_results("SELECT object_id,term_taxonomy_id,term_order FROM {$wpdb->term_relationships} WHERE object_id IN ($id_list) ORDER BY object_id,term_taxonomy_id", ARRAY_A);
$result = ['generated_utc' => gmdate('c'), 'posts' => $posts, 'meta' => $meta, 'options' => $options, 'terms' => $terms, 'relations' => $relations];
if (!empty($args[0])) {
    if (wp_get_environment_type() !== 'local') { WP_CLI::error('File output is restricted to local; use stdout on production.'); }
    file_put_contents($args[0], wp_json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    WP_CLI::success('Exported ' . count($posts) . ' records, ' . count($meta) . ' metadata rows, ' . count($options) . ' public options.');
} else { echo wp_json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
