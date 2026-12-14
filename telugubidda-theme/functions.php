<?php
/**
 * Telugu Bidda theme.
 *
 * The theme owns the page frame and the look: head, header, footer, fonts, design tokens and
 * the homepage. The Telugu Bidda Home plugin keeps the content features (daily picks,
 * panchangam, kids, listings and post pages) and, when it sees this theme, draws them inside
 * this frame (see current_theme_supports('telugubidda') in the plugin).
 */

if (!defined('ABSPATH')) {
    exit;
}

define('TBT_VERSION', '0.1.0');

require_once __DIR__ . '/inc/helpers.php';
require_once __DIR__ . '/inc/home.php';

add_action('after_setup_theme', function () {
    add_theme_support('telugubidda');          // the plugins check this
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('html5', array('search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script'));
    add_theme_support('responsive-embeds');
    register_nav_menus(array(
        'primary' => 'పై వరుస (విభాగాలు)',
        'footer'  => 'కింది వరుస',
    ));
});

/** Cache-busting version for a theme file: its modification time. */
function tbt_ver($rel) {
    $f = get_theme_file_path($rel);
    return file_exists($f) ? (string) filemtime($f) : TBT_VERSION;
}

add_action('wp_enqueue_scripts', function () {
    $css = array('tokens', 'fonts', 'theme', 'compat');
    $dep = array();
    foreach ($css as $name) {
        wp_enqueue_style('tbt-' . $name, get_theme_file_uri("assets/css/$name.css"), $dep, tbt_ver("assets/css/$name.css"));
        $dep = array('tbt-' . $name);
    }
    wp_enqueue_script('tbt', get_theme_file_uri('assets/js/theme.js'), array(), tbt_ver('assets/js/theme.js'), array('in_footer' => true, 'strategy' => 'defer'));
});

/** Preload the two Telugu font files every page uses, so text doesn't reflow after load. */
add_action('wp_head', function () {
    foreach (array('anek-telugu-telugu', 'noto-serif-telugu-telugu') as $f) {
        printf('<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n", esc_url(get_theme_file_uri("assets/fonts/$f.woff2")));
    }
    echo '<meta name="theme-color" content="#FBF8F3">' . "\n";
}, 2);

add_filter('body_class', function ($c) {
    $c[] = 'tbt';
    return $c;
});
