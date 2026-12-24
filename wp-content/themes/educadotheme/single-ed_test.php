<?php
defined('ABSPATH') || exit;
require __DIR__.'/parts/test-config.php';
?>
<main class="ed-tests" id="view-test">
  <section class="test-hero">
    <div class="wrap">
      <nav class="crumbs" aria-label="<?= $tr('Хлібні крихти','Breadcrumbs') ?>"><a href="<?= esc_url(home_url("/")) ?>"><?= $tr('Головна', 'Home') ?></a><span>/</span><a href="<?= esc_url($hub) ?>" data-view-link="hub"><?= $tr('Тести', 'Tests') ?></a><span>/</span><span data-lang-crumb><?= esc_html($info[$en?"en":"name"]) ?></span></nav>
<h1><?= esc_html(get_the_title()) ?></h1>
<p class="lead"><?= esc_html($intro) ?></p>
      <ul class="pills"><li class="pill tbc"><?= $tr('Безкоштовно', 'Free') ?></li><li class="pill"><?= $tr('Без реєстрації', 'No registration') ?></li><li class="pill tbc"><?= $tr('~15 хвилин', '~15 minutes') ?></li><li class="pill" data-lang-levels><?= esc_html($info["levels"]) ?></li></ul>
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
          <h2><?= $tr('Перевір свій рівень з викладачем безкоштовно', 'Check your level with a teacher for free') ?></h2>
          <p class="lead"><?= $tr('Онлайн-тест показує рівень граматики і лексики. На пробному уроці викладач послухає, як ти говориш, і скаже, з якого рівня почати курс.', 'The online test checks your grammar, vocabulary and reading. In a trial lesson, a teacher will listen to you speak and recommend a starting level.') ?></p>
          <ul class="perks"><li><?= $tr('30 хвилин онлайн', '30 minutes online') ?></li><li><?= $tr('Викладачі з рівнем від C1', 'Teachers at C1 or above') ?></li><li><?= $tr('Індивідуально або в міні-групі', 'One-to-one or in a small group') ?></li></ul>
          <div class="kado-line" style="margin-top:12px"><span data-kado="wave" data-size="88" aria-hidden="true"></span><p class="say"><?= $tr('Приходь на урок, я познайомлю тебе з викладачем!', 'Come to a trial lesson and I’ll introduce you to your teacher!') ?></p></div>
        </div>
<?php require __DIR__.'/parts/test-trial.php'; ?>
      </div>
    </div>
  </section>

  <section style="padding-top:0">
    <div class="wrap faq-grid">
      <div class="section-head" style="margin-bottom:0"><h2 data-lang-faq><?= $tr('Часті запитання', 'Frequently asked questions') ?></h2></div>
<?php require __DIR__.'/parts/test-faq.php'; ?>
    </div>
  </section>

  <section style="padding-top:0">
    <div class="wrap">
      <div class="next">
        <a href="<?= esc_url($hub) ?>" data-view-link="hub"><h3><?= $tr('← Всі тести на рівень мови', '← All language tests') ?></h3><span><?= $tr('Вибери іншу мову й перевір свої знання.', 'Choose another language to test your skills.') ?></span></a>
        <a href="<?= esc_url(get_permalink($info["course_id"])) ?>"><h3><?= esc_html(get_the_title($info["course_id"])) ?> →</h3><span><?= $tr('Індивідуально або в міні-групах, онлайн', 'Online, one-to-one or in a small group') ?></span></a>
      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
