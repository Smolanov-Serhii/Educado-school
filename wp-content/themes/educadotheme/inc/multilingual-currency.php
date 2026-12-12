<?php
/** English currency and independent structured amounts; source UAH values stay intact. */
if (!defined('ABSPATH')) { exit; }

function educado_price_currency($post_id = null) {
    if (educado_current_language() !== 'en') { return 'UAH'; }
    $post_id = $post_id ?: get_queried_object_id();
    $currency = get_post_meta($post_id, 'educado_currency_en', true);
    if (!in_array($currency, ['EUR', 'USD'], true)) { return 'UAH'; }
    // Never label shared Ukrainian structured amounts with a foreign currency.
    foreach (get_post_meta($post_id) as $key => $values) {
        if (!preg_match('/^(?:pricing_v2_|pricing_group_).*(?:price_(?:8|24|48)|module_price|course_price|previous_price)$/', $key)) { continue; }
        if (is_numeric($values[0]) && (float) $values[0] > 0) {
            $translated = get_post_meta($post_id, $key . '_en', true);
            if (!is_numeric($translated) || (float) $translated <= 0) { return 'UAH'; }
        }
    }
    return $currency;
}

function educado_currency_text($value) {
    if (is_admin() || !is_string($value) || educado_current_language() !== 'en') { return $value; }
    $currency = educado_price_currency();
    if ($currency === 'UAH') { return $value; }
    return preg_replace('/(?<![\p{L}])(?:UAH|грн\.?|₴)(?![\p{L}])/u', $currency, $value);
}
foreach (['text', 'textarea', 'wysiwyg'] as $type) {
    add_filter('acf/format_value/type=' . $type, 'educado_currency_text', 50);
}

add_action('acf/init', function () {
    $locations = [];
    foreach (['language', 'rozvod', 'platform', 'corporative', 'corporative2', 'market'] as $template) {
        $locations[] = [['param' => 'page_template', 'operator' => '==', 'value' => 'template/template-' . $template . '.php']];
    }
    acf_add_local_field_group(['key' => 'group_educado_currency', 'title' => 'Валюта англійської версії', 'menu_order' => -11,
        'location' => $locations, 'fields' => [[
            'key' => 'field_educado_currency_en', 'name' => 'educado_currency_en', 'label' => 'Валюта EN',
            'type' => 'select', 'choices' => ['UAH' => 'UAH — гривня', 'EUR' => 'EUR — євро', 'USD' => 'USD — долар США'],
            'default_value' => 'UAH', 'instructions' => 'Без автоматичного перерахунку. Українська версія завжди UAH. Для EUR/USD заповніть окремі числові поля EN і відредагуйте текстові ціни у вкладці English. Якщо окрема числова ціна не заповнена, вся сторінка використовує UAH.',
        ]]]);
});

// Add companion amounts to the two existing structured pricing editors.
foreach (['group', 'repeater'] as $type) {
    add_filter('acf/load_field/type=' . $type, function ($field) {
        if (strpos($field['key'] ?? '', 'field_edp_') !== 0 && strpos($field['key'] ?? '', 'field_edg_') !== 0) { return $field; }
        $keys = array_column($field['sub_fields'] ?? [], 'key');
        $expanded = [];
        foreach ($field['sub_fields'] ?? [] as $child) {
            $expanded[] = $child;
            if (($child['type'] ?? '') !== 'number' || !preg_match('/^(price_(8|24|48)|module_price|course_price|previous_price)$/', $child['name'])) { continue; }
            if (in_array($child['key'] . '_en', $keys, true)) { continue; }
            $child['key'] .= '_en'; $child['name'] .= '_en';
            $child['_name'] = $child['name'];
            $child['label'] = preg_replace('/грн/u', 'валюта EN', $child['label']) . ' — EN';
            $child['required'] = 0;
            unset($child['default_value']);
            $child['instructions'] = 'Окрема сума EN для EUR/USD. Не змінює українську ціну.';
            acf_add_local_field($child);
            $expanded[] = $child;
        }
        $field['sub_fields'] = $expanded;
        return $field;
    }, 30);
    add_filter('acf/format_value/type=' . $type, function ($value) {
        if (is_admin() || educado_price_currency() === 'UAH' || !is_array($value)) { return $value; }
        $replace = static function ($data) use (&$replace) {
            foreach ($data as $key => $item) {
                if (is_array($item)) { $data[$key] = $replace($item); }
                elseif (preg_match('/^(price_(8|24|48)|module_price|course_price|previous_price)$/', (string) $key)
                    && isset($data[$key . '_en']) && is_numeric($data[$key . '_en'])) { $data[$key] = $data[$key . '_en']; }
            }
            return $data;
        };
        return $replace($value);
    }, 50);
}
