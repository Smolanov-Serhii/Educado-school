<?php
/** Technical English output. Ukrainian output retains its production behavior. */
if (!defined('ABSPATH')) { exit; }
add_filter('language_attributes', function ($attributes) {
    return educado_current_language() === 'en' ? preg_replace('/\blang="[^"]*"/', 'lang="en"', $attributes) : $attributes;
}, 100);
add_filter('bloginfo', function ($value, $show) {
    return $show === 'language' && educado_current_language() === 'en' ? 'en' : $value;
}, 100, 2);
add_filter('get_the_date', function ($date, $format, $post) {
    if (educado_current_language() !== 'en' || !in_array($format, ['', 'j F Y', 'd F Y', 'F j, Y', 'd.m.Y', 'd.m.y'], true)) { return $date; }
    $datetime = get_post_datetime($post);
    return $datetime ? $datetime->format('F j, Y') : $date;
}, 100, 3);
add_filter('acf/format_value/name=data', function ($value, $post_id, $field) {
    if (is_admin() || educado_current_language() !== 'en' || ($field['type'] ?? '') !== 'date_picker' || !$value) { return $value; }
    $raw = get_post_meta($post_id, $field['name'], true);
    $date = DateTimeImmutable::createFromFormat('!Ymd', (string) $raw);
    return $date ? $date->format('F j, Y') : $value;
}, 100, 3);

add_filter('wpseo_schema_graph', function ($graph) {
    // Schema reads indexable properties directly, before presentation filters.
    if (is_singular()) {
        foreach ($graph as &$page_node) {
            if (!in_array('WebPage', (array) ($page_node['@type'] ?? []), true)) { continue; }
            if (isset($page_node['name'])) { $page_node['name'] = apply_filters('wpseo_title', $page_node['name']); }
            if (isset($page_node['description'])) { $page_node['description'] = apply_filters('wpseo_metadesc', $page_node['description']); }
        }
        unset($page_node);
    }
    if (educado_current_language() !== 'en') { return $graph; }
    $root = trailingslashit(get_option('home'));
    $organization_id = $root . '#organization';
    $walk = static function ($value) use (&$walk, $organization_id, $root) {
        if (!is_array($value)) { return $value; }
        foreach ($value as $key => $item) {
            if ($key === '@id' && is_string($item) && substr($item, -13) === '#organization') { $value[$key] = $organization_id; }
            elseif ($key === '@id' && is_string($item) && substr($item, -8) === '#website') { $value[$key] = $root . 'en/#website'; }
            elseif (is_array($item)) { $value[$key] = $walk($item); }
        }
        return $value;
    };
    $graph = $walk($graph);
    foreach ($graph as &$node) {
        $types = (array) ($node['@type'] ?? []);
        if (array_intersect($types, ['WebSite', 'WebPage', 'CollectionPage', 'Article', 'BlogPosting', 'BreadcrumbList', 'FAQPage'])) { $node['inLanguage'] = 'en'; }
        if (in_array('WebSite', $types, true)) { $node['@id'] = $root . 'en/#website'; $node['url'] = $root . 'en/'; }
    }
    unset($node);
    return $graph;
}, 100);
