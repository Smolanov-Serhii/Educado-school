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

add_action('acf/init', static function () {
    acf_add_local_field_group([
        'key'=>'group_ed_test_hub','title'=>'Тести на сторінці',
        'location'=>[[['param'=>'page_template','operator'=>'==','value'=>'template-tests.php']]],
        'fields'=>[[
            'key'=>'field_ed_tests','name'=>'ed_tests','label'=>'Виберіть тести та перетягніть у потрібному порядку',
            'type'=>'relationship','post_type'=>['ed_test'],'return_format'=>'id','filters'=>['search']
        ]]
    ]);
});

function ed_tests_en() { return educado_current_language() === 'en'; }
function ed_tests_text($uk,$en) { return ed_tests_en() ? $en : $uk; }

function ed_tests_list() {
    static $list;
    if (isset($list)) return $list;
    $list = [];
    $hub = get_page_by_path('tests');
    if (!$hub || $hub->post_status !== 'publish') return [];
    foreach ((array)get_post_meta($hub->ID,'ed_tests',true) as $id) {
        if (get_post_type($id)!=='ed_test' || get_post_status($id)!=='publish') continue;
        $data = get_post_meta($id,'_ed_test_info',true);
        if (!$data) continue;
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

add_action('add_meta_boxes_ed_test',static function () {
    add_meta_box('ed-bank','Завдання та результати','ed_tests_editor','ed_test','normal','high');
});
function ed_tests_editor($post) {
    wp_nonce_field('ed_bank','ed_bank_nonce');
    $questions = get_post_meta($post->ID,'_ed_questions',true);
    $info = get_post_meta($post->ID,'_ed_test_info',true);
    $results = get_post_meta($post->ID,'_ed_results',true);
    $labels = ['A1','A2','B1','B2','C1'];
    if (($info['iso']??'')==='ja') $labels=['N5','N4','N3','N2','N1'];
    if (($info['iso']??'')==='zh') $labels=['HSK 1','HSK 2','HSK 3','HSK 4','HSK 5–6'];
    echo '<p>Заголовок і вступ редагуйте вище. Завдання спільні для обох версій сайту. Пропуск позначте трьома підкресленнями ___. Варіанти перемішуються автоматично.</p>';
    foreach (['iso'=>'Код мови (en, de, ja…)','native'=>'Назва мовою оригіналу','name'=>'Назва українською','en'=>'Назва англійською','gen'=>'Родовий відмінок (англійської)','ins'=>'Орудний відмінок (англійською)','city'=>'Куди їде Кадо (до Лондона)','destination'=>'Місто англійською','course_id'=>'ID сторінки курсу'] as $key=>$label) {
        printf('<label>%s<input class="widefat" required name="ed_info[%s]" value="%s"></label><br>',esc_html($label),$key,esc_attr($info[$key]??''));
    }
    for ($i=0;$i<25;$i++) {
        $q=$questions[$i]??['g','',array_fill(0,4,''),0,''];
        if ($i%5===0) {
            $b=intdiv($i,5);
            echo '<h3>'.esc_html($labels[$b]).'</h3>';
            foreach (['uk','en'] as $locale) {
                printf('<label>Порада після тесту (%s)<textarea class="widefat" name="ed_result[%d][%s]">%s</textarea></label>',$locale,$b,$locale,esc_textarea($results[$b][$locale]??''));
            }
        }
        ?>
        <details style="padding:12px;border-bottom:1px solid #ccc">
        <summary style="cursor:pointer"><?= ($i+1).'. '.esc_html($q[1]) ?></summary>
        <select name="ed_q[<?= $i ?>][0]">
        <?php foreach (['g'=>'Граматика','v'=>'Лексика','r'=>'Читання'] as $k=>$label): ?>
        <option value="<?= $k ?>" <?php selected($q[0],$k); ?>><?= $label ?></option>
        <?php endforeach; ?></select>
        <label>Текст для читання<textarea dir="auto" class="widefat" name="ed_q[<?= $i ?>][4]"><?= esc_textarea($q[4]??'') ?></textarea></label>
        <label>Запитання<input dir="auto" class="widefat" required name="ed_q[<?= $i ?>][1]" value="<?= esc_attr($q[1]) ?>"></label>
        <p>Позначте правильну відповідь</p>
        <?php foreach ($q[2] as $k=>$answer): ?>
        <p><input type="radio" aria-label="Правильна відповідь <?= $k+1 ?>" name="ed_q[<?= $i ?>][3]" value="<?= $k ?>" <?php checked($q[3],$k); ?>>
        <input style="width:88%" dir="auto" required aria-label="Варіант <?= $k+1 ?>" name="ed_q[<?= $i ?>][2][]" value="<?= esc_attr($answer) ?>"></p>
        <?php endforeach; ?></details>
        <?php
    }
}
add_action('save_post_ed_test',static function ($id) {
    if (empty($_POST['ed_bank_nonce']) || !wp_verify_nonce($_POST['ed_bank_nonce'],'ed_bank') ||
        !current_user_can('edit_post',$id) || wp_is_post_autosave($id)) return;
    $rows=wp_unslash($_POST['ed_q']??[]);
    if (count($rows)!==25) wp_die('Потрібно 25 завдань.');
    $bank=[];
    foreach ($rows as $i=>$q) {
        $opts=array_map('sanitize_text_field',array_values($q[2]??[]));
        if (!in_array($q[0],['g','v','r'],true) || !trim($q[1]) || count(array_unique($opts))!==4 ||
            in_array('',$opts,true) || !in_array($q[3]??'', ['0','1','2','3'],true))
            wp_die('Перевірте запитання та чотири відповіді у завданні '.(1+(int)$i));
        $bank[]=[$q[0],sanitize_text_field($q[1]),$opts,(int)$q[3],sanitize_textarea_field($q[4]??'')];
    }
    $info=array_map('sanitize_text_field',wp_unslash($_POST['ed_info']));
    $info['course_id']=absint($info['course_id']);
    $info['iso']=sanitize_key($info['iso']);
    $info['slug']=get_post_field('post_name',$id);
    $info['levels']=['ja'=>'N5–N1','zh'=>'HSK 1–6'][$info['iso']]??'A1–C1';
    update_post_meta($id,'_ed_test_info',wp_slash($info));
    update_post_meta($id,'_ed_questions',wp_slash($bank));
    update_post_meta($id,'_ed_results',wp_slash(map_deep(wp_unslash($_POST['ed_result']??[]),'sanitize_textarea_field')));
});
add_action('wp_enqueue_scripts',static function () {
    if (ed_tests_list()) wp_enqueue_style('ed-tests-menu',get_template_directory_uri().'/tests-menu.css',[],filemtime(get_template_directory().'/tests-menu.css'));
},100);
add_filter('autoptimize_filter_js_exclude',static function ($exclude) {
    return $exclude.',educadotheme/tests.js';
});
