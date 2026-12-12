<?php
/**
 * Plugin Name: Educado qTranslate login compatibility
 * Description: Keep WPS Hide Login URLs language-neutral without recursive URL filters.
 */
if (!defined('ABSPATH')) { exit; }

/**
 * qTranslate checks wp_login_url() while converting home_url(). WPS Hide Login
 * builds that login URL from home_url(), which otherwise starts the same check
 * again. Pause only the language filters while WPS rewrites a login URL.
 * Register in MU scope because this also occurs before the theme is loaded.
 */
final class Educado_Qtranslate_Login_Compatibility {
    private static $stack = [];

    public static function begin($url) {
        $removed = [];
        if (is_string($url) && strpos($url, 'wp-login.php') !== false) {
            foreach (['qtranxf_home_url', 'qtranxf_admin_home_url'] as $callback) {
                $priority = has_filter('home_url', $callback);
                if ($priority !== false) {
                    remove_filter('home_url', $callback, $priority);
                    $removed[$callback] = $priority;
                }
            }
        }
        self::$stack[current_filter()][] = $removed;
        return $url;
    }

    public static function end($url) {
        $hook = current_filter();
        $removed = isset(self::$stack[$hook]) ? array_pop(self::$stack[$hook]) : [];
        foreach ($removed ?: [] as $callback => $priority) {
            add_filter('home_url', $callback, $priority, 4);
        }
        return $url;
    }
}

foreach (['site_url', 'network_site_url', 'wp_redirect'] as $educado_url_hook) {
    add_filter($educado_url_hook, ['Educado_Qtranslate_Login_Compatibility', 'begin'], 9);
    add_filter($educado_url_hook, ['Educado_Qtranslate_Login_Compatibility', 'end'], 11);
}
