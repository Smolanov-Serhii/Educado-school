<?php
/**
 * Functions and definitions
 */


/**
 * Setup theme
 */
require_once get_template_directory() . '/inc/multilingual.php';
require_once get_template_directory() . '/inc/setup.php';


/**
 * Include additional file with custom post-type
 */
require_once get_template_directory() . '/inc/post-type.php';


/**
 * Enqueue scripts and styles.
 */
require_once get_template_directory() . '/inc/enqueue.php';


/**
 * Additional WP functions
 */
require_once get_template_directory() . '/inc/wp-func.php';
require_once get_template_directory() . '/inc/language-seo.php';
require_once get_template_directory() . '/inc/language-pricing.php';
require_once get_template_directory() . '/inc/market.php';
require_once get_template_directory() . '/inc/blog-post.php';

require_once get_template_directory() . '/inc/tests.php';
