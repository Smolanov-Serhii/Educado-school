<?php
defined('ABSPATH') || exit;
require __DIR__.'/parts/test-config.php';
?>
<main class="ed-tests" id="view-test">
  <section class="test-hero">
    <div class="wrap">
      <nav class="crumbs" aria-label="<?= esc_attr(educado_text('text_18cadfa9ef47')) ?>"><a href="<?= esc_url(home_url("/")) ?>"><?= esc_html($home_title) ?></a><span>/</span><?php if ($hub): ?><a href="<?= esc_url($hub) ?>" data-view-link="hub"><?= $copy('test_8_224') ?></a><span>/</span><?php endif; ?><span data-lang-crumb><?= esc_html($info['card']) ?></span></nav>
<h1><?= esc_html($heading) ?></h1>
<p class="lead"><?= esc_html($intro) ?></p>
      <ul class="pills"><li class="pill tbc"><?= $copy('test_11_49') ?></li><li class="pill"><?= $copy('test_11_104') ?></li><li class="pill tbc"><?= $copy('test_11_177') ?></li><li class="pill" data-lang-levels><?= $en ? 'Levels' : 'Рівні' ?> <?= esc_html($info['levels']) ?><?= strpos($info['levels'],$info['scale_name'])===false ? ' ('.esc_html($info['scale_name']).')' : '' ?></li></ul>
    </div>
  </section>

  <section style="padding-top:8px">
    <div class="wrap">
      <div class="quiz" id="quiz" aria-live="polite"></div>
    </div>
  </section>



  <section id="ed-test-trial" style="padding-top:0">
    <div class="wrap">
      <div class="cta-card">
        <div class="section-head" style="margin-bottom:0">
          <h2><?= $copy('test_27_18') ?></h2>
          <p class="lead"><?= $copy('test_28_30') ?></p>
          <ul class="perks"><li><?= $copy('test_29_36') ?></li><li><?= $copy('test_29_96') ?></li><li><?= $copy('test_29_171') ?></li></ul>
          <div class="kado-line" style="margin-top:12px"><span data-kado="wave" data-size="88" aria-hidden="true"></span><p class="say"><?= $copy('test_30_140') ?></p></div>
        </div>
<?php require __DIR__.'/parts/test-trial.php'; ?>
      </div>
    </div>
  </section>

  <section style="padding-top:0">
    <div class="wrap faq-grid">
      <div class="section-head" style="margin-bottom:0"><h2 data-lang-faq><?= $copy('test_39_78') ?></h2></div>
<?php require __DIR__.'/parts/test-faq.php'; ?>
    </div>
  </section>

  <section style="padding-top:0">
    <div class="wrap">
      <div class="next">
        <?php if ($hub): ?><a href="<?= esc_url($hub) ?>" data-view-link="hub"><h3><?= $copy('test_47_68') ?></h3><span><?= $copy('test_47_143') ?></span></a><?php endif; ?>
        <a href="<?= esc_url(get_permalink($info["course_id"])) ?>"><h3><?= esc_html($info['course_label']) ?> →</h3><span><?= $copy('test_48_127') ?></span></a>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
