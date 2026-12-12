<?php
/** Apply an exact reviewed local rollback, retaining every EN/RU segment. */
if (wp_get_environment_type() !== 'local') { WP_CLI::error('Local rollback only.'); }
$rows = json_decode(file_get_contents($args[0] ?? ''), true);
if (!is_array($rows)) { WP_CLI::error('Invalid restoration plan.'); }
global $wpdb;
foreach ([$wpdb->posts, $wpdb->postmeta, $wpdb->options] as $table) {
    $engine = $wpdb->get_var($wpdb->prepare('SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=%s', $table));
    if (strtoupper((string) $engine) !== 'INNODB') { WP_CLI::error('Transactional storage required.'); }
}
$read = static function ($row) use ($wpdb) {
    if ($row['kind'] === 'meta') {
        $meta = get_metadata_by_mid('post', $row['meta_id']);
        if (!$meta || (int) $meta->post_id !== $row['id'] || $meta->meta_key !== $row['key']) {
            throw new RuntimeException('Metadata identity changed.');
        }
        return $meta->meta_value;
    }
    if ($row['kind'] === 'option') { return get_option($row['key'], null); }
    if ($row['kind'] === 'post' && in_array($row['key'], ['post_name', 'post_title', 'post_content', 'post_excerpt', 'post_modified', 'post_modified_gmt', 'comment_status'], true)) {
        $post_row = $wpdb->get_row($wpdb->prepare("SELECT {$row['key']} FROM {$wpdb->posts} WHERE ID=%d", $row['id']), ARRAY_A);
        return $post_row[$row['key']] ?? null;
    }
    throw new RuntimeException('Unsupported restoration target.');
};
$wpdb->query('START TRANSACTION');
$changed = 0;
try {
    foreach ($rows as $row) {
        foreach (['en', 'ru'] as $language) {
            preg_match_all('/\[:' . $language . '\](.*?)(?=\[:(?:[a-z]{2})?\])/s', $row['before'], $before_parts);
            preg_match_all('/\[:' . $language . '\](.*?)(?=\[:(?:[a-z]{2})?\])/s', $row['after'], $after_parts);
            if ($before_parts[1] !== $after_parts[1]) { throw new RuntimeException('Translation would change.'); }
        }
        $current = $read($row);
        if ($current === $row['after']) { continue; }
        if ($current !== $row['before']) { throw new RuntimeException("Concurrent edit: {$row['kind']} {$row['id']} {$row['key']}"); }
        if ($row['kind'] === 'meta') {
            update_metadata_by_mid('post', $row['meta_id'], $row['after']);
        } elseif ($row['kind'] === 'option') {
            update_option($row['key'], $row['after']);
        } else {
            // Restore the exact legacy slug/title; wp_update_post would re-uniquify old slugs.
            $wpdb->update($wpdb->posts, [$row['key'] => $row['after']], ['ID' => $row['id']]);
            clean_post_cache($row['id']);
        }
        if ($wpdb->last_error || $read($row) !== $row['after']) { throw new RuntimeException("Restoration readback failed: {$row['kind']} {$row['id']} {$row['key']}"); }
        ++$changed;
    }
    foreach (['uk', 'ru', 'en'] as $language) { delete_transient('educado_reviews_items_v2_' . $language); }
    $wpdb->query('COMMIT');
} catch (Throwable $error) {
    $wpdb->query('ROLLBACK');
    wp_cache_flush();
    WP_CLI::error($error->getMessage());
}
wp_cache_flush();
WP_CLI::success("Restored $changed exact production Ukrainian values; EN/RU parts unchanged.");
