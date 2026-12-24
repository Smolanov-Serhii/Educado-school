<?php
if (!defined('WP_CLI') || wp_get_environment_type() !== 'local' || DB_HOST!=='127.0.1.30'
    || DB_NAME!=='educado_school_multilingual_20261212' || get_option('home')!=='https://educado-school.loc') exit('Local only');
$items=json_decode(file_get_contents(__DIR__.'/educado-tests.json'),true,512,JSON_THROW_ON_ERROR);
function ed_pair($uk,$en) {return "[:uk]{$uk}[:en]{$en}[:]";}
function ed_insert($type,$slug,$title,$intro,$desc) {
    if (get_page_by_path($slug,OBJECT,[$type])) WP_CLI::error("Already exists: $slug");
    $id=wp_insert_post(wp_slash(['post_type'=>$type,'post_name'=>$slug,'post_status'=>'publish',
        'post_title'=>$title,'post_content'=>$intro,'meta_input'=>[
            '_yoast_wpseo_title'=>str_replace('[:en]',' | EDUCADO[:en]',str_replace('[:]',' | EDUCADO[:]',$title)),
            '_yoast_wpseo_metadesc'=>$desc,'_ed_local_draft'=>1
        ]]),true);
    if(is_wp_error($id)) WP_CLI::error($id->get_error_message());
    echo "$slug $id\n";
    return $id;
}
$hub=ed_insert('page','tests',ed_pair('Тести на рівень мови онлайн','Online language level tests'),
    ed_pair('Обери мову та дізнайся свій рівень за кілька хвилин.','Choose a language and find out your level in minutes.'),
    ed_pair('Пройди безкоштовний онлайн-тест з однієї з 10 мов без реєстрації. Перевір граматику, лексику й читання та одразу отримай результат і поради для навчання.',
    'Check your level in one of 10 languages with a free online test. Answer 25 questions on grammar, vocabulary and reading. Get instant results without signing up.'));
update_post_meta($hub,'_wp_page_template','template-tests.php');
$ids=[];
foreach ($items as $i=>$a) {
    $s=$a['slug'];$g=$a['gen'];$e=$a['en'];$range=$a['levels'];
    $id=ed_insert('ed_test',$s,ed_pair("Тест на рівень $g мови онлайн","Online $e level test"),
        ed_pair("Перевір знання $g мови ($range). Дай відповіді на запитання з граматики, лексики й читання. Після останнього завдання ти побачиш свій орієнтовний рівень і поради для навчання.",
        "Check your $e level ($range) with questions on grammar, vocabulary and reading. After the last question, you’ll see your estimated level and what to practise next."),
        ed_pair("Безкоштовний онлайн-тест на рівень $g мови ($range). Пройди 25 завдань за 15 хвилин і дізнайся свій результат без реєстрації.",
        "Take a free online $e level test ($range). Answer 25 grammar, vocabulary and reading questions in about 15 minutes. Get instant results without signing up."));
    $ids[]=$id;
    update_post_meta($id,'_ed_questions',wp_slash($a['questions']));
    unset($a['questions']);
    $a['native']=['English','Deutsch','Polski','Español','Français','Italiano','日本語','中文','العربية','Українська'][$i];
    $a['destination']=['London','Berlin','Kraków','Madrid','Paris','Rome','Tokyo','Beijing','Cairo','Kyiv'][$i];
    $a['course_id']=get_page_by_path($s==='ukrainska'?'ukrainian-language':$s)->ID;
    update_post_meta($id,'_ed_test_info',wp_slash($a));
    $results=[];
    foreach ([
        ['Почни зі знайомства та простих запитань. Спробуй замовити напій і запитати ціну.','Practise introductions and simple questions. Try ordering a drink and asking the price.'],
        ['Розкажи про вчорашній день і плани на вихідні. Потренуйся запитувати дорогу.','Describe yesterday and your weekend plans. Practise asking for directions.'],
        ['Перекажи коротку історію своїми словами. Поясни, чому герой так вчинив.','Retell a short story in your own words. Explain why the character acted that way.'],
        ['Порівняй дві статті на одну тему. Сформулюй власну позицію й наведи приклади.','Compare two articles on the same topic. Explain your view and give examples.'],
        ['Спробуй переказати фаховий текст для різних аудиторій. Зверни увагу на стиль і підтекст.','Adapt a specialist text for different audiences. Pay attention to tone and implied meaning.']
    ] as $pair) $results[]=['uk'=>$pair[0],'en'=>$pair[1]];
    update_post_meta($id,'_ed_results',$results);
}
update_post_meta($hub,'_ed_tests','field_ed_tests');
update_post_meta($hub,'ed_tests',array_map('strval',$ids));
$key='options_educado_language_pages_en';
update_option($key,array_unique(array_merge((array)get_option($key,[]),array_map('strval',array_merge([$hub],$ids)))));
flush_rewrite_rules(false);
