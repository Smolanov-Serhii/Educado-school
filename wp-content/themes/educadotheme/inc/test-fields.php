<?php
defined('ABSPATH') || exit;

// Keep ACF's serialized settings intact when qTranslate-XT enables post translation.
// Only restore ACF's own child-list query flag. Key lookups need ACF's SQL filters.
add_action('pre_get_posts', static function ($query) {
    if ($query->get('post_type') !== 'acf-field' || !$query->get('post_parent')
        || $query->get('orderby') !== 'menu_order' || $query->get('posts_per_page') !== -1) return;
    $parent = get_post((int)$query->get('post_parent'));
    if ($parent && in_array($parent->post_name, ['group_ed_test_hub','group_ed_test_test'], true)) {
        $query->set('suppress_filters', true);
    }
}, 999);

// Standard fields follow qTranslate-XT. These two types hold one exercise in the target language.
add_action('acf/init', static function () {
    acf_register_field_type(new class extends acf_field_text {
        public function initialize() {
            parent::initialize();
            $this->name='et_shared';
            $this->label='Текст мовою тесту';
        }
        public function render_field($field) {
            $field['type']='text';
            parent::render_field($field);
        }
    });
    acf_register_field_type(new class extends acf_field_textarea {
        public function initialize() {
            parent::initialize();
            $this->name='et_passage';
            $this->label='Уривок мовою тесту';
        }
    });
}, 5);

function ed_test_defaults() {
    static $data;
    if (!$data) $data=json_decode(file_get_contents(__DIR__.'/tests-defaults.json'),true);
    return $data;
}
function ed_test_copy() {
    static $data;
    if (!$data) $data=json_decode(file_get_contents(__DIR__.'/tests-copy.json'),true);
    return $data;
}
function ed_test_value($id,$name,$fallback='') {
    $key='et_'.$name;
    if (!metadata_exists('post',$id,$key)) return educado_language_value($fallback);
    return educado_language_value(get_post_meta($id,$key,true));
}
function ed_test_rows($id,$name) {
    $rows=metadata_exists('post',$id,'et_'.$name)
        ? get_field('et_'.$name,$id)
        : (ed_test_defaults()[$name]??[]);
    return map_deep($rows?:[],'educado_language_value');
}
function ed_test_info($id) {
    $levels=[];
    $count=0;
    $num=(int)get_post_meta($id,'et_blocks',true);
    if (!$num) return null;
    for($i=0;$i<$num;$i++) {
        $key='et_blocks_'.$i.'_';
        $levels[]=get_post_meta($id,$key.'level',true);
        $count+=(int)get_post_meta($id,$key.'questions',true);
    }
    $info=['count'=>$count,'levelList'=>$levels,'levels'=>implode('–',array_unique([$levels[0],end($levels)])),
        'slug'=>get_post_field('post_name',$id),'minutes'=>(int)ed_test_value($id,'minutes',15)];
    foreach(['name','gen','ins','city','native','hello','card','scale_name','course_id','course_label'] as $name)
        $info[$name]=ed_test_value($id,$name);
    // The course identifies the language being studied. The page locale controls the UI.
    $course=get_post_field('post_name',(int)$info['course_id']);
    $languages=['anhliyska'=>'en','nimetska'=>'de','polska'=>'pl','ispanska'=>'es','frantsuzka'=>'fr',
        'italiyska'=>'it','yaponska'=>'ja','kytayska'=>'zh','arabska'=>'ar','ukrainian-language'=>'uk'];
    $info['iso']=$languages[$course]??$languages[$info['slug']]??'und';
    $info['en']=$info['name'];
    $info['destination']=$info['city'];
    return $info;
}
function ed_test_articles($id) {
    $ids=array_filter(array_map('absint',(array)ed_test_value($id,'articles',[])));
    return get_posts(['numberposts'=>$ids?count($ids):3,'suppress_filters'=>false,'post__in'=>$ids,'orderby'=>$ids?'post__in':'date']);
}
function ed_test_bank($id) {
    $questions=$blocks=$results=[];
    foreach(ed_test_rows($id,'blocks') as $index=>$row) {
        $level=['A1','A2','B1','B2','C1'][$index]??null;
        if (!$level || empty($row['questions'])) return [];
        $blocks[]=['index'=>$index,'lv'=>$level,'level'=>$row['level'],'chapter'=>$row['chapter'],
            'start'=>count($questions),'count'=>count($row['questions'])];
        $results[]=$row['advice'];
        foreach ($row['questions'] as $q) {
            $opts=array_column($q['answers']?:[],'option');
            $keys=array_keys(array_filter(array_column($q['answers']?:[],'correct')));
            if (count($keys)!==1 || count($opts)<2 || !isset($opts[$keys[0]])) return [];
            $questions[]=[$q['category'],$q['prompt'],$opts,$keys[0],$q['passage']?:''];
        }
    }
    return compact('questions','blocks','results');
}

add_filter('acf/validate_value/key=field_et_q_answers',static function ($valid,$rows) {
    if ($valid!==true) return $valid;
    $options=[];$correct=0;
    foreach ((array)$rows as $row) {
        $text=trim($row['field_et_a_option']??'');
        if ($text==='' || in_array($text,$options,true)) return 'Варіанти мають бути заповнені й різні.';
        $options[]=$text;
        if (!empty($row['field_et_a_correct'])) $correct++;
    }
    if (count($options)<2) return 'Додайте щонайменше два варіанти.';
    return $correct===1 ? true : 'Позначте рівно одну правильну відповідь.';
},10,2);
add_filter('acf/validate_value/key=field_et_test_et_blocks',static function ($valid,$rows) {
    if ($valid!==true) return $valid;
    $levels=array_map('trim',array_column((array)$rows,'field_et_block_level'));
    return count($levels)===count(array_unique($levels)) ? true : 'Позначення рівнів не можуть повторюватися.';
},10,2);
