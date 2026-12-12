<?php
/** Pricing v2 replaces the old block only through the guarded template entry. */
$settings = (array) get_field('pricing_v2');
$model = educado_pricing_model($settings);
$group_settings = (array) get_field('pricing_group');
$group_model = educado_group_pricing_model($group_settings, $settings);
$selected = [];
foreach ($model['options'] as $dimension => $options) {
    $selected[$dimension] = key($options);
}
if ($model['prices'] && $model['options']) {
    $ids = explode('|', key($model['prices']));
    foreach (array_keys($model['options']) as $index => $dimension) {
        $selected[$dimension] = $ids[$index];
    }
}
$initial = $model['prices'][implode('|', $selected)] ?? null;
$group_initial = !$initial && $group_model['ready'];
if ($group_initial) $selected['format'] = $group_model['format_ref'];
$block_id = 'ed-pricing-' . get_the_ID();
$heading = $settings['heading'] ?? educado_text('text_85b3daf35db0');
if (educado_has_language_headings()) {
    $heading = get_field('zagolovok_bloku_z_spiskom') ?: $heading;
}
?>
<div class="container">
    <div class="ed-pricing" id="<?php echo esc_attr($block_id); ?>" data-ed-pricing data-group-format="<?php echo esc_attr($group_model['ready'] ? $group_model['format_ref'] : ''); ?>" data-pricing-dimensions="<?php echo esc_attr(wp_json_encode(array_keys($model['options']))); ?>">
        <div class="ed-pricing__header">
            <h3 class="ed-pricing__title"><?php echo esc_html($heading); ?></h3>
            <div class="ed-pricing__header-options">
                <?php $dimension = 'format'; $legend = educado_text('text_2fb4bcc3d49b'); include __DIR__ . '/pricing-options.php'; ?>
                <div data-package-only <?php echo $group_initial ? 'hidden' : ''; ?>><?php $dimension = 'course'; $legend = educado_text('text_a30d8db9805f'); include __DIR__ . '/pricing-options.php'; ?></div>
            </div>
        </div>
        <?php if (isset($model['options']['duration']) || isset($model['options']['level'])) : ?>
        <div class="ed-pricing__filters" data-package-only <?php echo $group_initial ? 'hidden' : ''; ?>>
            <?php $dimension = 'duration'; $legend = educado_text('text_95cdbdb748f5'); include __DIR__ . '/pricing-options.php'; ?>
            <?php $dimension = 'level'; $legend = educado_text('text_da6f759989aa'); include __DIR__ . '/pricing-options.php'; ?>
        </div>
        <?php endif; ?>
        <div class="ed-pricing__result" data-package-only <?php echo $group_initial ? 'hidden' : ''; ?> aria-live="polite" aria-atomic="true">
            <p class="ed-pricing__empty" <?php echo $initial ? 'hidden' : ''; ?>><?php echo esc_html(educado_text('text_0cc81a9ec64c')); ?></p>
            <div class="ed-pricing__cards" <?php echo $initial ? '' : 'hidden'; ?>>
                <?php foreach ([8 => educado_text('text_669e2c215142'), 24 => educado_text('text_295edd26c4fd'), 48 => educado_text('text_93687bbff033')] as $size => $title) : ?>
                    <div class="ed-pricing__card <?php echo $size === 48 ? 'ed-pricing__card--best' : ''; ?>">
                        <div class="ed-pricing__card-top">
                            <span><?php echo esc_html($title); ?></span>
                            <?php if ($size === 48 && !empty($settings['badge'])) : ?><span class="ed-pricing__badge">★ <?php echo esc_html($settings['badge']); ?></span><?php endif; ?>
                        </div>
                        <p class="ed-pricing__price"><strong data-price="<?php echo esc_attr($size); ?>"><?php echo $initial ? esc_html(number_format_i18n((float) $initial[$size], floor((float) $initial[$size]) == (float) $initial[$size] ? 0 : 2)) : '—'; ?></strong> <span><?php echo esc_html(educado_text('text_ceddb14e12dc')); ?></span></p>
                        <p class="ed-pricing__note"><?php echo esc_html($settings['note_' . $size] ?? ''); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ($group_model['ready']) include __DIR__ . '/pricing-group.php'; ?>
        <?php include __DIR__ . '/pricing-installments.php'; ?>
        <?php if (!empty($settings['bonus'])) : ?><p class="ed-pricing__bonus" data-package-only <?php echo $group_initial ? 'hidden' : ''; ?>><?php echo esc_html($settings['bonus']); ?></p><?php endif; ?>
        <?php if ($group_model['ready']) : ?><div class="ed-pricing__group-notes" data-group-only <?php echo $group_initial ? '' : 'hidden'; ?>>
            <?php foreach ($group_model['offers'] as $index => $offer) : ?>
            <div data-group-level-panel="<?php echo esc_attr($index); ?>" <?php echo $index === 0 ? '' : 'hidden'; ?>>
                <p class="ed-pricing__bonus"><?php echo esc_html($offer['trial_note'] ?? ''); ?></p>
                <p class="ed-pricing__footnote"><?php echo esc_html($offer['footnote'] ?? ''); ?></p>
            </div>
            <?php endforeach; ?>
        </div><?php endif; ?>
        <form class="form ed-pricing__form">
            <input type="hidden" name="action" value="ed_callback">
            <input type="hidden" name="url" value="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
            <?php wp_nonce_field('ed_callback'); educado_form_locale_field(); ?>
            <input type="hidden" name="title" value="<?php echo esc_attr(get_the_title()); ?>">
            <div class="form-row"><input class="form-row__input required-phone" type="text" inputmode="tel" autocomplete="tel" name="phone" aria-label="<?php echo esc_attr(educado_text('text_8b9e76d612c9')); ?>" placeholder="<?php echo esc_attr(educado_text('text_4ceb0a7e5580')); ?>"></div>
            <div class="form-row form-row--button"><button class="button" type="submit"><?php echo esc_html(($settings['button'] ?? '') ?: educado_text('text_f5647f960633')); ?></button></div>
        </form>
        <script type="application/json" class="ed-pricing__data"><?php echo wp_json_encode($model['prices'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?></script>
    </div>
</div>
