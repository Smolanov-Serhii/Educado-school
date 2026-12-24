<?php defined('ABSPATH') || exit; ?>
<form class="test-form" data-trial action="<?= esc_url(admin_url('admin-ajax.php')) ?>" method="post">
    <input type="hidden" name="action" value="ed_callback">
    <input type="hidden" name="title" value="<?= esc_attr($tr('Пробний урок — ', 'Trial lesson — ').get_the_title()) ?>">
    <input type="hidden" name="page" value="<?= esc_url(get_permalink()) ?>">
    <?php wp_nonce_field('ed_callback'); educado_form_locale_field(); ?>
    <div class="test-row">
        <label class="field"><?= $tr("Ім’я","Name") ?><input required name="name" autocomplete="given-name"></label>
        <label class="field"><?= $tr("Телефон","Phone") ?><input required name="phone" type="tel" autocomplete="tel" placeholder="+38 (0__) ___-__-__"></label>
    </div>
    <div class="test-row">
        <label class="field"><?= $tr("Мова","Language") ?><select required name="course_language">
            <?php foreach ($list as $item): ?>
            <option data-iso="<?= esc_attr($item['iso']) ?>" <?php selected($item['iso'],$info['iso']??''); ?>><?= esc_html($item[$en?'en':'name']) ?></option>
            <?php endforeach; ?>
        </select></label>
        <label class="field"><?= $tr('Рівень з тесту (необов’язково)','Test level (optional)') ?><select name="level"><option value=""><?= $tr('Не знаю','Not sure') ?></option></select></label>
    </div>
    <p class="agreement"><?= $tr('Натискаючи кнопку, я приймаю','By booking, I agree to the') ?> <a href="<?= esc_url(home_url('/privacy-policy-and-terms-of-use/')) ?>"><?= $tr('Положення про обробку і захист персональних даних','privacy policy') ?></a></p>
    <button class="btn" type="submit"><?= $tr('Записатися на пробний урок','Book a trial lesson') ?></button>
    <p role="status"></p>
</form>
