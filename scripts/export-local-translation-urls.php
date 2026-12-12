<?php
/** WP-CLI: export the local public routes for the translation audit. */
if (wp_get_environment_type() !== 'local') { WP_CLI::error('Local environment required.'); }
$q_config['language'] = 'uk';
$types = array_values(array_diff(get_post_types(['public' => true]), ['attachment']));
$posts = get_posts(['post_type' => $types, 'post_status' => 'publish', 'posts_per_page' => -1, 'suppress_filters' => true]);
$routes = [];
foreach ($posts as $post) {
    $routes[] = ['id' => $post->ID, 'type' => $post->post_type, 'url' => get_permalink($post->ID)];
}
$path = $args[0] ?? '';
if (!$path || file_put_contents($path, wp_json_encode($routes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
    WP_CLI::error('Could not write routes.');
}
WP_CLI::success(count($routes) . ' public local routes exported.');
