<?php
defined('ABSPATH') || exit;
get_header();
the_post();
$id=get_the_ID();
$en=ed_tests_en();
$front_id=(int)get_option('page_on_front');
$home_title=$front_id ? educado_language_value(get_the_title($front_id)) : '';
if (!$home_title) $home_title=ed_tests_text('Головна','Home');
$hub_id=(int)get_page_by_path('tests')->ID;
$hub=get_post_status($hub_id)==='publish' ? get_permalink($hub_id) : '';
$heading=ed_test_value($id,'heading',get_the_title());
$intro=wp_strip_all_tags(ed_test_value($id,'intro',get_post_field('post_content',$id)));
$list=ed_tests_list();
$single=is_singular('ed_test');
$info=$single ? ed_test_info($id) : null;
$config=$single ? ed_test_bank($id) : ['questions'=>[],'blocks'=>[],'results'=>[]];
// Keep explanatory copy in sync with editable question banks.
$counts=$single ? [count($config['questions']??[])] : array_column($list,'count');
$distribution='';
if ($single && $info && !empty($config['blocks']) && count(array_unique(array_column($config['blocks'],'count')))===1) {
    $each=$config['blocks'][0]['count'];
    $levels=$info['levelList'];
    $distribution=sprintf($en ? ': %d for each level from %s to %s' : ': по %d на кожен рівень від %s до %s', $each, $levels[0], end($levels));
}
$stats=[
    '{minutes}'=>(int)ed_test_value($id,'minutes',15),
    '{count}'=>$counts ? implode('–',array_unique([min($counts),max($counts)])) : '',
    '{distribution}'=>$distribution
];
$defaults=[];
foreach(ed_test_copy() as $tabs) foreach($tabs as $section) $defaults+=$section;
$raw=static function($key) use($defaults,$id,$hub_id) {
    $source=strpos($key,'trial_')===0 || strpos($key,'ui_')===0 ? $hub_id : $id;
    return str_replace('{minutes}',(int)ed_test_value($id,'minutes',15),ed_test_value($source,$key,$defaults[$key]??''));
};
$copy=static function($key)use($raw){return esc_html($raw($key));};
if ($single && (!$info || empty($config['questions']))) {
    echo '<main class="ed-page">'.esc_html(ed_tests_text('Тест готується','This test is being prepared')).'</main>';
    get_footer();
    exit;
}
if ($info && !in_array($info['slug'],array_column($list,'slug'),true)) $list[]=$info;
$config+=compact('en','hub','info');
$config['locale']=educado_current_language();
$config['pass']=max(1,min(100,(int)ed_test_value($id,'pass',60)));
$config['languages']=array_map(static function ($item) {
    return ['iso'=>$item['iso'],'hello'=>$item['hello'],'levels'=>$item['levelList']];
},$list);
foreach(['scale','cast'] as $name) $config[$name]=ed_test_rows($hub_id,$name);
if (!$en && !$single) {
    // qTranslate localizes get_post_meta before the second language can be read.
    global $wpdb;
    $scaleLabels=$wpdb->get_results($wpdb->prepare(
        "SELECT meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key REGEXP '^et_scale_[0-9]+_heading$'",
        $hub_id
    ),OBJECT_K);
    foreach ($config['scale'] as $i=>$row) {
        $rawLabel=$scaleLabels['et_scale_'.$i.'_heading']->meta_value??'';
        if ($rawLabel && function_exists('qtranxf_use')) {
            $english=qtranxf_use('en',$rawLabel,false);
            if ($english!==$row['heading']) $config['scale'][$i]['english']=$english;
        }
    }
}
foreach(['cheers','tips'] as $name) $config[$name]=array_column(ed_test_rows($hub_id,$name),'phrase');
foreach(['g','v','r'] as $category) $config['categories'][$category]=ed_test_value($hub_id,'category_'.$category);
foreach(array_keys($defaults) as $key) if (strpos($key,'ui_')===0) $config['labels'][$key]=$raw($key);
?>
<script type="application/json" data-test-config><?= wp_json_encode($config,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?></script>
