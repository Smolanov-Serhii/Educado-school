<?php
defined('ABSPATH') || exit;

add_action('init', static function () {
    register_post_type('ed_test', [
        'labels' => ['name'=>'Тести','singular_name'=>'Тест','add_new_item'=>'Додати тест','edit_item'=>'Редагувати тест'],
        'public'=>true, 'menu_icon'=>'dashicons-welcome-learn-more',
        'rewrite'=>['slug'=>'tests','with_front'=>false],
        'supports'=>['title','editor','revisions']
    ]);
});

require_once __DIR__.'/test-fields.php';

function ed_tests_en() { return educado_current_language() === 'en'; }
function ed_tests_text($uk,$en) { return ed_tests_en() ? $en : $uk; }

function ed_tests_list() {
    static $list;
    if (isset($list)) return $list;
    $list = [];
    $hub = get_page_by_path('tests');
    if (!$hub || ($hub->post_status !== 'publish' && !(is_preview() && is_page($hub->ID) && current_user_can('edit_post',$hub->ID)))) return [];
    foreach ((array)get_post_meta($hub->ID,'ed_tests',true) as $id) {
        if (get_post_type($id)!=='ed_test' || get_post_status($id)!=='publish') continue;
        $data = ed_test_info($id);
        if (!$data || !$data['count']) continue;
        $data['url'] = get_permalink($id);
        $data['title'] = get_the_title($id);
        $list[] = $data;
    }
    return $list;
}

add_action('wp_enqueue_scripts', static function () {
    if (!is_singular('ed_test') && !is_page_template('template-tests.php')) return;
    foreach (['css','js'] as $ext) {
        $path = '/tests.'.$ext;
        $url = get_template_directory_uri().$path;
        $v = filemtime(get_template_directory().$path);
        if ($ext==='css') wp_enqueue_style('ed-tests',$url,[],$v);
        else wp_enqueue_script('ed-tests',$url,[],$v,true);
    }
}, 99);

add_action('wp_enqueue_scripts',static function () {
    if (ed_tests_list()) wp_enqueue_style('ed-tests-menu',get_template_directory_uri().'/tests-menu.css',[],filemtime(get_template_directory().'/tests-menu.css'));
},100);
add_filter('autoptimize_filter_js_exclude',static function ($exclude) {
    return $exclude.',educadotheme/tests.js';
});
