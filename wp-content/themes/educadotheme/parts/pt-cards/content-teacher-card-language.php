<?php
/**
 * Teacher card
 */
?>

<?php
$item_id = $args['id'] ?? '';
$en_set = $args['en_set'] ?? '';
if ($item_id) {
    $teacher_name = get_the_title($item_id);
    $teacher_pib = get_field('pb', $item_id);
    $teacher_lang = get_field('mova', $item_id);
    $teacher_photo = wp_get_attachment_image_src(get_post_thumbnail_id($item_id), 'medium_large') ?? '';
    $teacher_video_url = get_field('posilannya_na_yutub', $item_id);
    $teacher_desc = get_field('opis_vikladacha_na_stornku_movi_slajder', $item_id);
    $video_parts = wp_parse_url((string) $teacher_video_url) ?: [];
    $video_query = [];
    parse_str($video_parts['query'] ?? '', $video_query);
    $video_id = $video_query['v'] ?? '';
    if (!$video_id && preg_match('~/(?:embed/|shorts/)?([A-Za-z0-9_-]{11})/?$~', $video_parts['path'] ?? '', $video_match)) {
        $video_id = $video_match[1];
    }
    if (!is_string($video_id) || !preg_match('/^[A-Za-z0-9_-]{11}$/D', $video_id)) { $video_id = ''; }
    ?>
    <div class="swiper-slide">
        <div class="teacher-card">
            <div class="teacher-card__wrapper">
                <div class="teacher-card__course h5"><?= $teacher_lang; ?></div>
                <div class="teacher-card__name h2"><?= $teacher_name; ?></div>
                <?php
                    if ($video_id){
                        ?>
                        <div class="teacher-card__play" data-youtube="<?= $video_id; ?>">
                            <svg>
                                <use xlink:href="#ed-svg-play"></use>
                            </svg>
                        </div>
                        <?php
                    }
                ?>


                <div class="teacher-card__logo">
                    <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                         data-src="<?php echo get_template_directory_uri(); ?>/assets/img/educado.svg"
                         decoding="async" alt="icon">
                </div>

                <div class="teacher-card__image">
                    <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7"
                         data-src="<?= $teacher_photo[0]; ?>"
                         decoding="async"
                         alt="<?= $teacher_name . ' - ' . $teacher_lang; ?>">
                </div>
            </div>
        </div>
        <div class="teacher-card__popup button callpopup" data-popup="trial" data-item="<?= $teacher_pib . ' - ' . $teacher_lang; ?>">
            <?php
                if (educado_use_legacy_english($en_set)){
                    echo get_field('tekst_zapisatisya_en', 'option');
                } else {
                    echo get_field('tekst_zapisatisya', 'option');
                }
            ?>
        </div>
<!--        <div class="teacher-card__desc">-->
<!--            --><?php //= $teacher_desc; ?>
<!--        </div>-->
    </div>
<?php } ?>


