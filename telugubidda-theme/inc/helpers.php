<?php
/** Small helpers shared by the theme's templates. */

if (!defined('ABSPATH')) {
    exit;
}

/** True when the Telugu Bidda Home plugin (daily picks, panchangam, kids) is active. */
function tbt_has_plugin() {
    return function_exists('tb_home_daily_pick');
}

/** Line icons from the design system (24px grid, 1.8 stroke). Decorative unless $label is given. */
function tbt_icon($name, $size = 22, $label = '') {
    static $p = array(
        'today'   => '<path d="M3 18h18M7 18a5 5 0 0 1 10 0M12 4v4M5.6 9.6l1.4 1.4M18.4 9.6 17 11"/>',
        'sunset'  => '<path d="M3 18h18M7 18a5 5 0 0 1 10 0M12 8v4M9.5 10.5 12 13l2.5-2.5"/>',
        'book'    => '<path d="M3 5h6a3 3 0 0 1 3 3v12a2 2 0 0 0-2-2H3zM21 5h-6a3 3 0 0 0-3 3v12a2 2 0 0 1 2-2h7z"/>',
        'kids'    => '<circle cx="12" cy="12" r="9"/><path d="M8.5 14.5a4.5 4.5 0 0 0 7 0M9 10h.01M15 10h.01"/>',
        'calendar'=> '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'play'    => '<path d="M8 5v14l11-7z"/>',
        'whatsapp'=> '<path d="M20 12a8 8 0 0 1-11.6 7.1L4 20l1-4.2A8 8 0 1 1 20 12z"/>',
        'save'    => '<path d="M6 3h12v18l-6-4-6 4z"/>',
        'shuffle' => '<path d="M16 3h5v5M4 20 21 3M21 16v5h-5M15 15l6 6M4 4l5 5"/>',
        'pen'     => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
        'next'    => '<path d="m9 6 6 6-6 6"/>',
        'heart'   => '<path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10z"/>',
        'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
        'shield'  => '<path d="M12 3 5 6v5c0 4.5 3 8.5 7 10 4-1.5 7-5.5 7-10V6z"/>',
    );
    if (!isset($p[$name])) {
        return '';
    }
    $a11y = $label !== '' ? ' role="img" aria-label="' . esc_attr($label) . '"' : ' aria-hidden="true"';
    return '<svg class="tbt-ic" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24"' . $a11y . '>' . $p[$name] . '</svg>';
}

function tbt_logo_url() {
    return get_theme_file_uri('assets/img/logo.png');
}

/** A WhatsApp share link for a text and URL. */
function tbt_wa($text, $url) {
    return 'https://api.whatsapp.com/send?text=' . rawurlencode($text . ' — ' . $url);
}

/** The section links: the "primary" menu location, else the plugin's menu, else the categories. */
function tbt_nav() {
    $args = array('container' => false, 'depth' => 1, 'fallback_cb' => false, 'menu_class' => 'tbt-nav-list', 'echo' => false);
    if (has_nav_menu('primary')) {
        return wp_nav_menu($args + array('theme_location' => 'primary'));
    }
    if (wp_get_nav_menu_object('Telugu Bidda Menu')) {
        return wp_nav_menu($args + array('menu' => 'Telugu Bidda Menu'));
    }
    $out = '';
    foreach (get_categories(array('hide_empty' => true, 'exclude' => array(1))) as $c) {
        $out .= '<li><a href="' . esc_url(get_category_link($c)) . '">' . esc_html($c->name) . '</a></li>';
    }
    return '<ul class="tbt-nav-list">' . $out . '</ul>';
}

/** How many links the header menu has (long menus get a row of their own). */
function tbt_nav_count() {
    $menu = null;
    if (has_nav_menu('primary')) {
        $loc  = get_nav_menu_locations();
        $menu = wp_get_nav_menu_object($loc['primary']);
    } elseif (wp_get_nav_menu_object('Telugu Bidda Menu')) {
        $menu = wp_get_nav_menu_object('Telugu Bidda Menu');
    }
    if ($menu) {
        $items = wp_get_nav_menu_items($menu->term_id);
        return count(array_filter((array) $items, function ($i) { return (int) $i->menu_item_parent === 0; }));
    }
    return count(get_categories(array('hide_empty' => true, 'exclude' => array(1))));
}

/** The first letter of a name, for avatar circles. */
function tbt_initial($name) {
    return function_exists('mb_substr') ? mb_substr((string) $name, 0, 1) : substr((string) $name, 0, 1);
}

/** Category slug => [tint, ink, initial letter] for tiles and badges. */
function tbt_cat_style($slug) {
    $m = array(
        'samethalu'         => array('red-tint', 'red', 'సా'),
        'padyalu'           => array('gold-tint', 'gold', 'ప'),
        'jatheeyalu'        => array('sky-tint', 'sky', 'జా'),
        'kathalu'           => array('leaf-tint', 'leaf', 'క'),
        'vyasalu'           => array('plum-tint', 'plum', 'వ్యా'),
        'charitralo-eeroju' => array('sunk', 'ink2', 'చ'),
        'kavithalu'         => array('red-tint', 'red', 'క'),
        'patalu'            => array('gold-tint', 'gold', 'పా'),
        'muggulu'           => array('gold-tint', 'gold', 'ము'),
    );
    return isset($m[$slug]) ? $m[$slug] : array('sunk', 'ink2', tbt_initial($slug));
}

/** Where people write: members use the plugin's on-site page; editors (and sites without it) the WordPress editor. */
function tbt_write_url($what = 'new') {
    if (function_exists('tb_write_url') && !current_user_can('publish_posts')) {
        return tb_write_url($what);
    }
    return admin_url($what === 'new' ? 'post-new.php' : 'edit.php');
}
