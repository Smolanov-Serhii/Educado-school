<?php
/**
 * Menu
 */

if (isset($args['class']) && !empty($args['class'])) {
    $class = $args['class'];
    $class_html = " class='$class'";
} else {
    $class_html = '';
}
$menu = get_field('header_menyu', 'options');
$startmode = get_field('vklyuchiti_rezhim_prostogo_menyu', 'options');
?>
<?php
$data = get_fields();
?>
<ul<?= $class_html; ?>>
    <?php if ($menu['tekst_courses']) : ?>
        <li class="has-submenu">
            <a class="scroll-lnk" href="#ed-courses"><?= $menu['tekst_courses']; ?></a>
            <ul class="subitem-list">
                <?php
                /** Menu **/
                if ( is_user_logged_in() || $startmode === false) {
                    wp_nav_menu(
                        array(
                            'theme_location' => 'main-menu',
                            'menu_id'        => 'main-menu',
                                'container'      => false,
                            'class' => 'subitem-list'
                        )
                    );
                } else {
                    $args = array(
                        'post_type' => 'courses',
                        'relation' => 'OR',
                        'showposts' => "-1", //сколько показать статей
                        'orderby' => "menu_order", //сортировка по дате
                        'caller_get_posts' => 1);

                    $my_query = new wp_query($args);
                    if ($my_query->have_posts()) {
                        while ($my_query->have_posts()) {
                            $my_query->the_post();
                            $postpers_id = get_the_ID();
                            $title = get_field('tekst_v_punkt_menyu', $postpers_id);
                            $lnk = get_field('yakr_na_punkt_menyu', $postpers_id);
                            ?>
                            <li class="subitem-list__item"><a class="scroll-lnk" data-lnk="#<?= $lnk ?>" href="#<?= $lnk ?>"><?= $title ?></a></li>
                        <?php }
                    }
                    wp_reset_query();
                    ?>
                    <li class="subitem-list__item-stat"><a class="scroll-lnk" href="#ed-home-clubs" data-lnk="#ed-home-clubs"><?php echo esc_html(educado_text('text_bd78b51815e8')); ?></a></li>
                    <?php
                }
                ?>
            </ul>
        </li>
    <?php endif; ?>

    <?php if ($tests = ed_tests_list()): ?>
        <li class="ed-tests-menu">
            <?php if (!$class_html): ?><details><summary><?= ed_tests_text('Тести','Tests') ?></summary><?php endif; ?>
            <?php if ($class_html): ?>
            <a href="<?= esc_url(home_url('/tests/')) ?>"><?= ed_tests_text('Тести','Tests') ?></a>
            <?php endif; ?>
            <ul class="ed-test-links">
                <?php if (!$class_html): ?><li><a href="<?= esc_url(home_url('/tests/')) ?>"><?= ed_tests_text('Усі тести','All tests') ?></a></li><?php endif; ?>
                <?php foreach ($tests as $test): ?>
                    <li><a href="<?= esc_url($test['url']) ?>"><b dir="auto"><?= esc_html($test['native']) ?></b><?= esc_html(ed_tests_en() ? $test['en'].' level test' : 'Тест на рівень '.$test['gen']) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <?php if (!$class_html): ?></details><?php endif; ?>
        </li>
    <?php endif; ?>
    <?php if ($menu['tekst_reviews']) : ?>
        <li>
            <a href="<?= esc_url(home_url('/#ed-testimonials')); ?>"><?= $menu['tekst_reviews']; ?></a>
        </li>
    <?php endif; ?>

    <?php if ($menu['tekst_teaches']) : ?>
        <li>
            <a href="<?= esc_url(home_url('/#ed-teachers')); ?>"><?= $menu['tekst_teaches']; ?></a>
        </li>
    <?php endif; ?>
    <?php if ($menu['tekst_teaches']) : ?>
        <li>
            <a href="<?= esc_url(home_url('/blog/')); ?>"><?php echo esc_html(educado_text('text_c31cdbd07e6c')); ?></a>
        </li>
    <?php endif; ?>
    <li>
        <a href="<?= esc_url(home_url('/vakansiyi/')); ?>"><?php echo esc_html(educado_text('text_0ee6a6cd2db5')); ?></a>
    </li>
</ul>
