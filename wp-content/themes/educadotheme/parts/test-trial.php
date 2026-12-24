<?php defined('ABSPATH') || exit; ?>
<form class="test-form" data-trial action="<?= esc_url(admin_url('admin-ajax.php')) ?>" method="post">
    <input type="hidden" name="action" value="ed_callback">
    <input type="hidden" name="title" value="<?= esc_attr($raw('trial_4_58').$heading) ?>">
    <input type="hidden" name="page" value="<?= esc_url(get_permalink()) ?>">
    <?php wp_nonce_field('ed_callback'); educado_form_locale_field(); ?>
    <div class="test-row">
        <label class="field"><?= $copy('trial_8_33') ?><input required name="name" autocomplete="given-name"></label>
        <label class="field"><?= $copy('trial_9_33') ?><input required name="phone" type="tel" autocomplete="tel" placeholder="+38 (0__) ___-__-__"></label>
    </div>
    <div class="test-row">
        <label class="field"><?= $copy('trial_12_33') ?><select required name="course_language">
            <?php foreach ($list as $item): ?>
            <option data-iso="<?= esc_attr($item['iso']) ?>" <?php selected($item['iso'],$info['iso']??''); ?>><?= esc_html($item[$en?'en':'name']) ?></option>
            <?php endforeach; ?>
        </select></label>
        <label class="field"><?= $copy('trial_17_33') ?><select name="level"><option value=""><?= $copy('trial_17_139') ?></option></select></label>
    </div>
    <p class="agreement"><?= $copy('trial_19_29') ?> <a href="<?= esc_url(get_permalink((int)ed_test_value($hub_id,"privacy"))) ?>"><?= $copy('trial_19_173') ?></a></p>
    <button class="btn" type="submit"><?= $copy('trial_20_42') ?></button>
    <p role="status"></p>
</form>
