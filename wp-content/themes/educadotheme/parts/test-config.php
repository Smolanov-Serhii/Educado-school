<?php
defined('ABSPATH') || exit;
get_header();
the_post();
$id=get_the_ID();
$en=ed_tests_en();
$tr='ed_tests_text';
$hub=home_url('/tests/');
$intro=wp_strip_all_tags(educado_language_value(get_post_field('post_content',$id)));
$list=ed_tests_list();
$info=is_singular('ed_test') ? get_post_meta($id,'_ed_test_info',true) : null;
$questions=$info ? get_post_meta($id,'_ed_questions',true) : [];
$results=$info ? array_column((array)get_post_meta($id,'_ed_results',true),$en?'en':'uk') : [];
if (is_singular('ed_test') && (!$info || !is_array($questions) || count($questions)!==25)) {
    echo '<main class="ed-page">'.esc_html($tr('Тест готується','This test is being prepared')).'</main>';
    get_footer();
    exit;
}
if ($info && !in_array($info['iso'],array_column($list,'iso'),true)) $list[]=$info;
$config=compact('en','hub','info','questions','results');
$config['languages']=array_map(static function ($item) {return ['iso'=>$item['iso']];},$list);
?>
<script type="application/json" data-test-config><?= wp_json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?></script>
