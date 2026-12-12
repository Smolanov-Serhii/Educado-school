<?php
/** wp eval-file scripts/apply-multilingual-content.php /absolute/reviewed-payload.json */
$production_target = ($args[1] ?? '') === 'production:educado.school'
    && wp_get_environment_type() === 'production'
    && get_option('home') === 'https://educado.school'
    && get_option('siteurl') === 'https://educado.school';
if (wp_get_environment_type() !== 'local' && !$production_target) {
    WP_CLI::error('Local environment or explicit production:educado.school target required.');
}
if (function_exists('qtranxf_getLanguage')) { WP_CLI::error('Run the importer with --skip-plugins --skip-themes to preserve raw language segments.'); }
$path = $args[0] ?? '';
$rows = json_decode(file_get_contents($path), true);
if (!is_array($rows)) { WP_CLI::error('Invalid reviewed translation payload.'); }
global $wpdb;
// The import is run with --skip-plugins --skip-themes. Register only taxonomy
// names already present in this database so native term updates remain available.
foreach ($wpdb->get_col("SELECT DISTINCT taxonomy FROM {$wpdb->term_taxonomy}") as $taxonomy) {
    if (!taxonomy_exists($taxonomy)) { register_taxonomy($taxonomy, null, ['public' => false]); }
}
$pending = [];
$term_names = get_option('qtranslate_term_name', []);
$term_names = is_array($term_names) ? $term_names : [];
$next_term_names = $term_names;
$encode = static function ($parts) {
    $value = '';
    foreach (['uk', 'ru', 'en'] as $language) {
        if (isset($parts[$language])) { $value .= '[:' . $language . ']' . $parts[$language]; }
    }
    return $value . '[:]';
};
foreach ($rows as $row) {
    $kind = $row['kind']; $id = (int) $row['id']; $key = $row['key'];
    if (($row['uk'] ?? null) !== ($row['source'] ?? null)) {
        WP_CLI::error("Ukrainian source changes are forbidden in translation imports: $kind $id $key");
    }
    if (($kind === 'post' && !in_array($key, ['post_title', 'post_content', 'post_excerpt'], true)) ||
        ($kind === 'term' && !in_array($key, ['name', 'description'], true))) {
        WP_CLI::error('Unsupported content column.');
    }
    if ($kind === 'post') { $current = get_post_field($key, $id, 'raw'); }
    elseif ($kind === 'meta') { $current = get_post_meta($id, $key, true); }
    elseif ($kind === 'option') { $current = get_option($key); }
    elseif ($kind === 'term') { $current = $wpdb->get_var($wpdb->prepare("SELECT $key FROM " . ($key === 'name' ? $wpdb->terms : $wpdb->term_taxonomy) . ' WHERE term_id=%d', $id)); }
    else { WP_CLI::error('Unknown content kind.'); }
    $existing_parts = [];
    if (is_string($current)) {
        preg_match_all('/\[:(uk|ru|en)\](.*?)(?=\[:(?:uk|ru|en)?\])/s', $current, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) { $existing_parts[$match[1]] = $match[2]; }
    }
    $parts = ['uk' => $row['uk']];
    foreach (['ru', 'en'] as $language) {
        if (isset($row[$language])) { $parts[$language] = $row[$language]; }
        elseif (isset($existing_parts[$language])) { $parts[$language] = $existing_parts[$language]; }
    }
    $encoded = $encode($parts);
    // A missing locale is preserved, rather than filled with Ukrainian or erased.
    // Existing translations must match; only missing locales may be added.
    $previous_parts = $parts;
    foreach (['ru', 'en'] as $language) {
        if (isset($row[$language]) && !isset($existing_parts[$language])) { unset($previous_parts[$language]); }
        if (isset($row['previous_' . $language], $row[$language])) {
            $previous_parts[$language] = $row['previous_' . $language];
        }
    }
    $previous = $encode($previous_parts);
    $previous_parts['uk'] = $row['source'];
    $previous_source = $encode($previous_parts);
    $native_term_name = $kind === 'term' && $key === 'name';
    if ($native_term_name) {
        $saved_pair = $term_names[$row['uk']] ?? [];
        $pair = array_merge($saved_pair, ['uk' => $row['uk']]);
        foreach (['ru', 'en'] as $language) {
            if (isset($row[$language])) { $pair[$language] = $row[$language]; }
        }
        if ($current === $row['uk'] && $saved_pair === $pair) { continue; }
        if ($current === $row['uk'] && $saved_pair) {
            foreach ($saved_pair as $language => $translation) {
                if (isset($pair[$language]) && $pair[$language] !== $translation) { WP_CLI::error("Term translation changed: $id $language"); }
            }
        }
        $next_term_names[$row['uk']] = $pair;
    } elseif ($current === $encoded || ($existing_parts && $existing_parts == $parts
        && str_replace('[:]', '', preg_replace('/\[:(?:uk|ru|en)\].*?(?=\[:(?:uk|ru|en)?\])/s', '', $current)) === '')) {
        // ACF may serialize the same language parts in a different order.
        continue;
    }
    if ($current !== $row['source'] && $current !== $previous && $current !== $previous_source && !($native_term_name && ($current === $encoded || $current === $row['uk']))) { WP_CLI::error("Source changed: $kind $id $key"); }
    if ($row['uk'] === '' || (!isset($row['ru']) && !isset($row['en']))) { WP_CLI::error('A translation was not supplied.'); }
    foreach (['ru', 'en'] as $language) {
        if (isset($row[$language]) && $row[$language] === '') { WP_CLI::error('An empty translation was supplied.'); }
    }
    $pending[] = [$row, $native_term_name ? $row['uk'] : $encoded];
}
if (($args[2] ?? '') === 'check-only') { WP_CLI::success('Validated ' . count($pending) . ' pending values; no writes.'); return; }
foreach ([$wpdb->posts, $wpdb->postmeta, $wpdb->options, $wpdb->terms, $wpdb->term_taxonomy] as $table) {
    $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s', $table));
    if (strtoupper((string) $engine) !== 'INNODB') { WP_CLI::error('Transactional InnoDB table required: ' . $table); }
}
$wpdb->query('START TRANSACTION');
try {
    foreach ($pending as [$row, $encoded]) {
        $id = (int) $row['id']; $key = $row['key'];
        if ($row['kind'] === 'post') {
            // Translation must not re-uniquify an existing production slug. Legacy
            // duplicate slugs can legitimately exist across post types/attachments.
            $original_slug = get_post_field('post_name', $id, 'raw');
            $original_post = get_post($id, ARRAY_A, 'raw');
            $had_enclose = metadata_exists('post', $id, '_encloseme');
            $keep_slug = static function ($override, $slug, $post_id) use ($id, $original_slug) {
                return (int) $post_id === $id ? $original_slug : $override;
            };
            add_filter('pre_wp_unique_post_slug', $keep_slug, PHP_INT_MAX, 3);
            $keep_columns = static function ($data, $postarr) use ($id, $key, $original_post) {
                if ((int) ($postarr['ID'] ?? 0) === $id) {
                    foreach ($data as $column => $value) {
                        if ($column !== $key && array_key_exists($column, $original_post)) {
                            $data[$column] = wp_slash($original_post[$column]);
                        }
                    }
                }
                return $data;
            };
            add_filter('wp_insert_post_data', $keep_columns, PHP_INT_MAX, 2);
            add_filter('wp_insert_attachment_data', $keep_columns, PHP_INT_MAX, 2);
            try { $result = wp_update_post(wp_slash(['ID' => $id, $key => $encoded, 'post_name' => $original_slug]), true); }
            finally {
                remove_filter('pre_wp_unique_post_slug', $keep_slug, PHP_INT_MAX);
                remove_filter('wp_insert_post_data', $keep_columns, PHP_INT_MAX);
                remove_filter('wp_insert_attachment_data', $keep_columns, PHP_INT_MAX);
            }
            if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
            if (!$had_enclose) { delete_post_meta($id, '_encloseme', '1'); }
            $saved_post = get_post($id, ARRAY_A, 'raw');
            foreach ($original_post as $column => $value) {
                if ($column !== $key && ($saved_post[$column] ?? null) !== $value) {
                    throw new RuntimeException("Translation changed an unrelated post column: $id $column");
                }
            }
        } elseif ($row['kind'] === 'meta') { update_post_meta($id, $key, wp_slash($encoded)); }
        elseif ($row['kind'] === 'option') { update_option($key, $encoded); }
        elseif ($row['kind'] === 'term') {
            $taxonomy = $wpdb->get_var($wpdb->prepare("SELECT taxonomy FROM {$wpdb->term_taxonomy} WHERE term_id=%d LIMIT 1", $id));
            $result = wp_update_term($id, $taxonomy, [$key => $encoded]);
            if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
        }
        if ($wpdb->last_error) { throw new RuntimeException($wpdb->last_error); }
        if ($row['kind'] !== 'term') {
            $readback = $row['kind'] === 'post' ? get_post_field($key, $id, 'raw')
                : ($row['kind'] === 'meta' ? get_post_meta($id, $key, true) : get_option($key));
            if ($readback !== $encoded) { throw new RuntimeException("Translation readback mismatch: $id $key"); }
        }
    }
    if ($next_term_names !== $term_names) { update_option('qtranslate_term_name', $next_term_names); }
    if ($pending) {
        foreach (['uk', 'ru', 'en'] as $language) {
            delete_transient('educado_reviews_items_v2_' . $language);
        }
        delete_transient('educado_reviews_items_v1');
    }
    $wpdb->query('COMMIT');
} catch (Throwable $e) { $wpdb->query('ROLLBACK'); wp_cache_flush(); WP_CLI::error($e->getMessage()); }
wp_cache_flush();
WP_CLI::success('Applied ' . count($pending) . ' reviewed multilingual values.');
