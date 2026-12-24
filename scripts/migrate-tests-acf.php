<?php
// WP-CLI eval-file. Read the current site records, never import another database.
defined('WP_CLI') || exit;
global $wpdb;
if (wp_get_environment_type()!=='local' || get_option('home')!=='https://educado-school.loc' ||
    DB_NAME!=='educado_school_multilingual_20261212' || !function_exists('update_field')) WP_CLI::error('Unexpected target');
$hub=get_page_by_path('tests');
$ids=get_post_meta($hub->ID,'ed_tests',true);
if(count($ids)!==10) WP_CLI::error('Unexpected selection');
$defaults=ed_test_defaults();
$pair=static function($uk,$en){return "[:uk]{$uk}[:en]{$en}[:]";};
$raw=static function($id,$key)use($wpdb){
    return maybe_unserialize($wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key=%s",$id,$key)));
};
$apply=in_array('apply',$args,true);
foreach(array_merge([$hub->ID],$ids) as $id){
    $scope=$id==$hub->ID?'hub':'test';
    if(get_post_meta($id,'_et_migrated',true)){echo "$id already migrated\n";continue;}
    if(metadata_exists('post',$id,'et_heading')||metadata_exists('post',$id,'et_blocks')) WP_CLI::error("Existing ACF content $id");
    $row=$wpdb->get_row($wpdb->prepare("SELECT post_title,post_content FROM {$wpdb->posts} WHERE ID=%d",$id));
    $values=['heading'=>$row->post_title,'intro'=>$row->post_content,'minutes'=>15,'faq'=>$defaults['faq']];
    if($scope==='hub'){
        foreach(['cast','steps','scale','cheers','tips'] as $name)$values[$name]=$defaults[$name];
        $values['privacy']=get_page_by_path('privacy-policy-and-terms-of-use')->ID;
        $values['more_page']=get_page_by_path('anhliyska')->ID;
    }else{
        $a=$raw($id,'_ed_test_info');
        $qs=$raw($id,'_ed_questions');
        $results=$raw($id,'_ed_results');
        if(get_post_type($id)!=='ed_test'||count($qs)!==25||count($results)!==5) WP_CLI::error("Check source $id");
        $values+=array_intersect_key($a,array_flip(['native','course_id']));
        $values['hello']=$defaults['hello'][$a['iso']];
        $values['name']=$pair($a['name'],$a['en']);
        $values['card']=$pair('Тест на рівень '.$a['gen'],$a['en'].' level test');
        $values['course_label']=$pair($a['course'],$a['en'].' courses');
        $values['gen']=$pair($a['gen'],$a['en']);
        $values['ins']=$pair($a['ins'],$a['en']);
        $values['city']=$pair($a['city'],$a['destination']);
        $values['scale_name']=['ja'=>'JLPT','zh'=>'HSK'][$a['iso']]??'CEFR';
        $levels=['ja'=>['N5','N4','N3','N2','N1'],'zh'=>['HSK 1','HSK 2','HSK 3','HSK 4','HSK 5–6']][$a['iso']]??['A1','A2','B1','B2','C1'];
        $values['pass']=60;
        foreach(array_chunk($qs,5) as $n=>$chunk){
            $block=['level'=>$levels[$n],'chapter'=>$defaults['chapters'][$n],'advice'=>$pair($results[$n]['uk'],$results[$n]['en'])];
            foreach($chunk as $q){
                $answers=[];
                foreach($q[2] as $i=>$text)$answers[]=['option'=>$text,'correct'=>(int)($i===$q[3])];
                $block['questions'][]=['category'=>$q[0],'prompt'=>$q[1],'passage'=>$q[4]??'','answers'=>$answers];
            }
            $values['blocks'][]=$block;
        }
    }
    foreach(acf_get_fields('group_ed_test_'.$scope) as $f){
        if(!empty($f['default_value']) && strpos($f['name'],'et_')===0 && $f['type']!=='tab')
            $values[substr($f['name'],3)]=$values[substr($f['name'],3)]??$f['default_value'];
    }
    foreach($values as $name=>$v)if(!acf_get_field('field_et_'.$scope.'_et_'.$name))WP_CLI::error("Missing $name");
    echo "$id $scope ".count($values)." fields\n";
    if(!$apply)continue;
    $wpdb->query('START TRANSACTION');
    try{
        foreach($values as $name=>$v){
            update_field('field_et_'.$scope.'_et_'.$name,$v,$id);
            if($wpdb->last_error || !metadata_exists('post',$id,'et_'.$name))throw new Exception("Write failed $name");
        }
        if($scope==='test'){
            $bank=ed_test_bank($id);
            foreach($qs as $i=>$q){
                $q[4]=$q[4]??'';
                if(($bank['questions'][$i]??[])!==$q)throw new Exception("Question mismatch $id $i");
            }
        }
        if(!add_post_meta($id,'_et_migrated',1,true))throw new Exception('Missing marker');
        $wpdb->query('COMMIT');
    }catch(Throwable $e){$wpdb->query('ROLLBACK');clean_post_cache($id);WP_CLI::error($e->getMessage());}
}
