<?php
/* Template Name: Тести мов */
defined('ABSPATH') || exit;
require __DIR__.'/parts/test-config.php';
?>
<main class="ed-tests" id="view-hub">

  <section class="hero">
    <div class="wrap">
      <div class="hero-text">
        <nav class="crumbs" aria-label="<?= $tr('Хлібні крихти','Breadcrumbs') ?>"><a href="<?= esc_url(home_url("/")) ?>"><?= $tr('Головна', 'Home') ?></a><span>/</span><span><?= $tr('Тести', 'Tests') ?></span></nav>
<h1><?= wp_kses_post(preg_replace('/(\S+)$/u','<em>$1</em>',esc_html(get_the_title()))) ?></h1>
<p class="hero-sub"><?= esc_html($intro) ?></p>
        <p class="lead"><?= $tr('Тест займає близько 15 хвилин, а результат з\'являється одразу: твій рівень, що він означає і з якого рівня почати навчання.', 'Take a free test in about 15 minutes. You’ll get your result straight away, along with a description of your level and ideas for what to learn next.') ?></p>
        <ul class="pills">
          <li class="pill tbc"><?= $tr('Безкоштовно', 'Free') ?></li><li class="pill"><?= $tr('Без реєстрації', 'No registration') ?></li><li class="pill tbc"><?= $tr('~15 хвилин', '~15 minutes') ?></li><li class="pill"><?= $tr('За шкалою CEFR', 'CEFR scale') ?></li>
        </ul>
        <div class="btn-row">
          <a class="btn" href="#choose" data-scroll="choose"><?= $tr('Обрати тест', 'Choose a test') ?> <span class="arr">↓</span></a>
<a class="btn ghost" href="#ed-test-trial"><?= $tr('Безкоштовний пробний урок','Free trial lesson') ?></a>
        </div>
        <div class="quick">
          <span class="eyebrow"><?= $tr('Швидкий старт', 'Quick start') ?></span>
<div class="quick-row" id="quick">
<?php foreach ($list as $item): ?>
<a class="chip" href="<?= esc_url($item['url']) ?>"><b dir="auto"><?= esc_html($item['native']) ?></b> <?= esc_html($item[$en?'en':'name']) ?></a>
<?php endforeach; ?></div>
        </div>
      </div>
      <div class="ladder">
        <div class="ladder-top"><span><?= $tr('Шкала CEFR', 'CEFR scale') ?></span><span>A1 → C2</span></div>
        <div class="steps-viz" id="ladder">
          <button type="button" style="height:22%;animation-delay:.05s">A1</button>
          <button type="button" style="height:31%;animation-delay:.1s">A2</button>
          <button type="button" class="here" style="height:41%;animation-delay:.15s">B1</button>
          <button type="button" style="height:51%;animation-delay:.2s">B2</button>
          <button type="button" style="height:61%;animation-delay:.25s">C1</button>
          <button type="button" style="height:72%;animation-delay:.3s">C2</button>
          <span id="ladder-kado" aria-hidden="true"></span>
        </div>
        <div class="ladder-foot"><span><?= $tr('Початковий', 'Beginner') ?></span><span><?= $tr('Середній', 'Intermediate') ?></span><span><?= $tr('Досконалий', 'Proficient') ?></span></div>
      </div>
    </div>
  </section>

  <section id="choose" style="padding-top:40px;scroll-margin-top:80px">
    <div class="wrap">
      <div class="section-head">
<span class="eyebrow"><?= $tr('Мови','Languages') ?> · <?= count($list) ?></span>
        <h2><?= $tr('Обери тест на рівень мови', 'Choose a language level test') ?></h2>
      </div>
<div class="bento" id="cards">
<?php foreach ($list as $item): ?>
<a class="card" href="<?= esc_url($item['url']) ?>">
<div class="top"><span class="code" dir="auto"><?= esc_html($item['native']) ?></span></div>
<div class="body"><h3><?= esc_html($en ? $item['en'].' level test' : 'Тест на рівень '.$item['gen']) ?></h3>
<p class="meta">~15 <?= $tr('хв','min') ?> · <?= esc_html($item['levels']) ?> · 25 <?= $tr('питань','questions') ?></p></div>
<div class="cov" aria-hidden="true"><?= str_repeat('<i class="on"></i>',5) ?><i></i></div>
<span class="go-text"><?= $tr('Пройти тест','Take the test') ?> →</span></a>
<?php endforeach; ?></div>
      <div class="cast-wrap">
        <div class="cast-head"><h3><?= $tr('Хто ти за рівнем мови?', 'Who are you at your level?') ?></h3><p class="small-muted"><?= $tr('Пройди тест, і Кадо покаже твого персонажа', 'Take a test to meet your Kado character.') ?></p></div>
        <div class="cast" id="cast"></div>
      </div>
    </div>
  </section>

  <div class="band-outer">
    <div class="wrap">
      <div class="band">
        <div class="section-head">
          <h2><?= $tr('Як проходить тест на рівень мови', 'How the level test works') ?></h2>
        </div>
        <ol class="timeline">
          <li><span class="num">1</span><h3><?= $tr('Обери мову', 'Choose a language') ?></h3><p><?= $tr('Почни з першого запитання. Знати свій рівень заздалегідь не потрібно.', 'Start with the first question. You don’t need to know your level.') ?></p></li>
          <li><span class="num">2</span><h3><?= $tr('Дай відповіді на питання', 'Answer the questions') ?></h3><p><?= $tr('25 питань про пригоди Кадо, від простих до складних: граматика, лексика та читання.', 'Follow Kado’s adventures through 25 grammar, vocabulary and reading questions.') ?></p></li>
          <li><span class="num">3</span><h3><?= $tr('Дізнайся свій рівень', 'Get your level') ?></h3><p><?= $tr('Після останнього питання ми порахуємо відповіді по кожному рівню, а Кадо вдягне костюм твого рівня.', 'We count your answers in each section. Kado dresses up to match your level.') ?></p></li>
          <li><span class="num">4</span><h3><?= $tr('Перевір рівень з викладачем', 'Check your level with a teacher') ?></h3><p><?= $tr('На безкоштовному пробному уроці викладач уточнить рівень і підбере програму.', 'A teacher will assess your speaking and suggest a course during a free trial lesson.') ?></p></li>
        </ol>
        <a class="btn" href="#choose" data-scroll="choose"><?= $tr('Обрати тест', 'Choose a test') ?> <span class="arr">↑</span></a>
        <span class="band-kado" id="band-kado" aria-hidden="true"></span>
      </div>
    </div>
  </div>

  <section>
    <div class="wrap">
      <div class="section-head">
        <h2><?= $tr('Рівні володіння мовою за шкалою CEFR', 'Language levels on the CEFR scale') ?></h2>
        <p class="lead"><?= $tr('CEFR (загальноєвропейська шкала) ділить знання мови на шість рівнів, від A1 до C2. За нею складають міжнародні іспити, і саме за цими стандартами EDUCADO будує програми курсів.', 'The Common European Framework of Reference for Languages describes six levels, from A1 to C2. Our CEFR tests cover A1 to C1. Japanese and Chinese use separate scales.') ?></p>
      </div>
      <div class="table-card">
        <table>
          <thead><tr><th><?= $tr('Рівень', 'Level') ?></th><th><?= $tr('Назва', 'Name') ?></th><th><?= $tr('Що вмієш на цьому рівні', 'What you can do') ?></th></tr></thead>
          <tbody id="cefr-body"></tbody>
        </table>
      </div>
      <a class="more-link" href="<?= esc_url(home_url("/anhliyska/")) ?>"><?= $tr('Курси англійської мови →', 'Explore English courses →') ?></a>
    </div>
  </section>

  <section style="padding-top:0" id="ed-test-trial">
    <div class="wrap">
      <div class="cta-card">
        <div class="section-head" style="margin-bottom:0">
          <h2><?= $tr('Знаєш свій рівень? Перевір його з викладачем безкоштовно', 'Check your level with a teacher for free') ?></h2>
          <p class="lead"><?= $tr('На пробному уроці викладач уточнить рівень, допоможе визначити мету і підбере програму під тебе.', 'In your trial lesson, a teacher will check your level and help you choose a course that fits your goals.') ?></p>
          <ul class="perks"><li><?= $tr('30 хвилин онлайн', '30 minutes online') ?></li><li><?= $tr('Викладачі з рівнем від C1', 'Teachers at C1 or above') ?></li><li><?= $tr('Індивідуально або в міні-групі', 'One-to-one or in a small group') ?></li></ul>
          <div class="kado-line" style="margin-top:12px"><span data-kado="wave" data-size="88" aria-hidden="true"></span><p class="say"><?= $tr('Приходь на урок, я познайомлю тебе з викладачем!', 'Come to a trial lesson and I’ll introduce you to your teacher!') ?></p></div>
        </div>
<?php require __DIR__.'/parts/test-trial.php'; ?>
      </div>
    </div>
  </section>

  <section style="padding-top:0">
    <div class="wrap faq-grid">
      <div class="section-head" style="margin-bottom:0">
        <h2><?= $tr('Часті запитання про тести на рівень мови', 'Language test FAQ') ?></h2>
        <div class="kado-line"><span data-kado="think" data-mood="think" data-size="88" aria-hidden="true"></span><p class="say"><?= $tr('Не знайшов відповіді? Запитай на пробному уроці, там усе розкажуть.', 'Still have questions? Ask your teacher during the trial lesson.') ?></p></div>
      </div>
      <div>
<?php require __DIR__.'/parts/test-faq.php'; ?>
      </div>
    </div>
  </section>

  <section style="padding-top:0">
    <div class="wrap">
      <div class="section-head"><h2><?= $tr('Корисні статті про вивчення мов', 'Language learning articles') ?></h2></div>
      <div class="articles">
<?php foreach (get_posts(['numberposts'=>3,'suppress_filters'=>false]) as $article): ?>
<a class="article" href="<?= esc_url(get_permalink($article)) ?>"><?= get_the_post_thumbnail($article,'medium_large') ?><h3><?= esc_html(get_the_title($article)) ?></h3></a>
<?php endforeach; ?>


      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
