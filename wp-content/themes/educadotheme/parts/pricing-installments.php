<div class="ed-pricing__payments">
    <div class="ed-pricing__payment ed-pricing__payment--school"><strong>0%</strong><span><?php echo esc_html(($settings['school_installments'] ?? '') ?: educado_text('text_ed2e28839765')); ?></span></div>
    <div class="ed-pricing__payment ed-pricing__payment--bank"><span><?php echo esc_html(($settings['bank_installments'] ?? '') ?: educado_text('text_7a47c48fb972')); ?></span>
        <?php if (!empty($settings['banks'])) : ?>
            <?php echo wp_get_attachment_image((int) $settings['banks'], 'medium', false, ['alt' => educado_text('text_4ab3fd28c5f2')]); ?>
        <?php else : ?>
            <img src="<?php echo esc_url(get_template_directory_uri() . '/assets/img/pricing-banks.png'); ?>" width="410" height="130" alt="<?php echo esc_attr(educado_text('text_4ab3fd28c5f2')); ?>">
        <?php endif; ?>
    </div>
</div>
