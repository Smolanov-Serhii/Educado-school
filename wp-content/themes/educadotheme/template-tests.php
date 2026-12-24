<?php
/* Template Name: Тести мов */
defined('ABSPATH') || exit;
require __DIR__.'/parts/test-config.php';
?>
<main class="ed-tests" id="view-hub">

  <section class="hero">
    <div class="wrap">
      <div class="hero-text">
        <nav class="crumbs" aria-label="<?= esc_attr(educado_text('text_18cadfa9ef47')) ?>"><a href="<?= esc_url(home_url("/")) ?>"><?= esc_html($home_title) ?></a><span>/</span><span><?= $copy('hub_11_180') ?></span></nav>
<h1><?= wp_kses_post(preg_replace('/(\S+)$/u','<em>$1</em>',esc_html($heading))) ?></h1>
<p class="hero-sub"><?= esc_html($intro) ?></p>
        <p class="lead"><?= $copy('hub_14_28') ?></p>
        <ul class="pills">
          <li class="pill tbc"><?= $copy('hub_16_35') ?></li><li class="pill"><?= $copy('hub_16_90') ?></li><li class="pill tbc"><?= $copy('hub_16_163') ?></li><li class="pill"><?= $copy('hub_16_224') ?></li>
        </ul>
        <div class="btn-row">
          <a class="btn" href="#choose" data-scroll="choose"><?= $copy('hub_19_65') ?> <span class="arr">↓</span></a>
<a class="btn ghost" href="#ed-test-trial"><?= $copy('hub_20_47') ?></a>
        </div>
        <div class="quick">
          <span class="eyebrow"><?= $copy('hub_23_36') ?></span>
<div class="quick-row" id="quick">
<?php foreach ($list as $item): ?>
<a class="chip" href="<?= esc_url($item['url']) ?>"><b dir="auto"><?= esc_html($item['native']) ?></b> <?= esc_html($item[$en?'en':'name']) ?></a>
<?php endforeach; ?></div>
        </div>
      </div>
      <div class="ladder">
        <div class="ladder-top"><span><?= $copy('hub_31_42') ?></span><span><?= esc_html($config['scale'][0]['code']) ?> → <?= esc_html($config['scale'][count($config['scale'])-1]['code']) ?></span></div>
        <div class="steps-viz" id="ladder">
          <?php foreach ($config['scale'] as $i=>$step): ?>
          <button type="button" class="<?= $i===2?'here':'' ?>" style="height:<?= [22,31,41,51,61,72][$i] ?>%;animation-delay:<?= ($i+1)*50 ?>ms"><?= esc_html($step['code']) ?></button>
          <?php endforeach; ?>
          <span id="ladder-kado" aria-hidden="true"></span>
        </div>
        <div class="ladder-foot"><span><?= $copy('hub_41_43') ?></span><span><?= $copy('hub_41_92') ?></span><span><?= $copy('hub_41_143') ?></span></div>
      </div>
    </div>
  </section>

  <section id="choose" style="padding-top:40px;scroll-margin-top:80px">
    <div class="wrap">
      <div class="section-head">
<span class="eyebrow"><?= $copy('hub_49_26') ?> · <?= count($list) ?></span>
        <h2><?= $copy('hub_50_16') ?></h2>
      </div>
<div class="bento" id="cards">
<?php foreach ($list as $item): ?>
<a class="card" href="<?= esc_url($item['url']) ?>">
<div class="top"><span class="code" dir="auto"><?= esc_html($item['native']) ?></span></div>
<div class="body"><h3><?= esc_html($item["card"]) ?></h3>
<p class="meta">~<?= (int)$item["minutes"] ?> <?= $copy('hub_57_50') ?> · <?= esc_html($item['levels']) ?> · <?= (int)$item["count"] ?> <?= $copy('hub_57_137') ?></p></div>
<div class="cov" aria-hidden="true"><?= str_repeat('<i class="on"></i>',count($item['levelList'])) ?><i></i></div>
<span class="go-text"><?= $copy('hub_59_26') ?> →</span></a>
<?php endforeach; ?></div>
      <div class="cast-wrap">
        <div class="cast-head"><h3><?= $copy('hub_62_39') ?></h3><p class="small-muted"><?= $copy('hub_62_133') ?></p></div>
        <div class="cast" id="cast"></div>
      </div>
    </div>
  </section>

  <div class="band-outer">
    <div class="wrap">
      <div class="band">
        <div class="section-head">
          <h2><?= $copy('hub_72_18') ?></h2>
        </div>
        <ol class="timeline">
<?php foreach(ed_test_rows($id,'steps') as $n=>$step): ?>
          <li><span class="num"><?= $n+1 ?></span><h3><?= esc_html($step['heading']) ?></h3><p><?= esc_html(strtr($step['detail'],$stats)) ?></p></li>
          <?php endforeach; ?>



        </ol>
        <a class="btn" href="#choose" data-scroll="choose"><?= $copy('hub_80_63') ?> <span class="arr">↑</span></a>
        <span class="band-kado" id="band-kado" aria-hidden="true"></span>
      </div>
    </div>
  </div>

  <section>
    <div class="wrap">
      <div class="section-head">
        <h2><?= $copy('hub_89_16') ?></h2>
        <p class="lead"><?= $copy('hub_90_28') ?></p>
      </div>
      <div class="table-card">
        <table>
          <thead><tr><th><?= $copy('hub_94_29') ?></th><th><?= $copy('hub_94_67') ?></th><th><?= $copy('hub_94_103') ?></th></tr></thead>
          <tbody id="cefr-body"></tbody>
        </table>
      </div>
      <a class="more-link" href="<?= esc_url(get_permalink((int)ed_test_value($id,"more_page"))) ?>"><?= $copy('hub_98_105') ?></a>
    </div>
  </section>

  <section style="padding-top:0" id="ed-test-trial">
    <div class="wrap">
      <div class="cta-card">
        <div class="section-head" style="margin-bottom:0">
          <h2><?= $copy('hub_106_18') ?></h2>
          <p class="lead"><?= $copy('hub_107_30') ?></p>
          <ul class="perks"><li><?= $copy('hub_108_36') ?></li><li><?= $copy('hub_108_96') ?></li><li><?= $copy('hub_108_171') ?></li></ul>
          <div class="kado-line" style="margin-top:12px"><span data-kado="wave" data-size="88" aria-hidden="true"></span><p class="say"><?= $copy('hub_109_140') ?></p></div>
        </div>
<?php require __DIR__.'/parts/test-trial.php'; ?>
      </div>
    </div>
  </section>

  <section style="padding-top:0">
    <div class="wrap faq-grid">
      <div class="section-head" style="margin-bottom:0">
        <h2><?= $copy('hub_119_16') ?></h2>
        <div class="kado-line"><span data-kado="think" data-mood="think" data-size="88" aria-hidden="true"></span><p class="say"><?= $copy('hub_120_133') ?></p></div>
      </div>
      <div>
<?php require __DIR__.'/parts/test-faq.php'; ?>
      </div>
    </div>
  </section>

  <section style="padding-top:0">
    <div class="wrap">
      <div class="section-head"><h2><?= $copy('hub_130_40') ?></h2></div>
      <div class="articles">
<?php foreach (ed_test_articles($id) as $article): ?>
<a class="article" href="<?= esc_url(get_permalink($article)) ?>"><?= get_the_post_thumbnail($article,'medium_large') ?><h3><?= esc_html(get_the_title($article)) ?></h3></a>
<?php endforeach; ?>


      </div>
    </div>
  </section>
</main>
<?php get_footer(); ?>
