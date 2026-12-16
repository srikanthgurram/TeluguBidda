<?php
/**
 * Telugu Bidda in place of WordPress: login page, admin bar, admin footer, dashboard,
 * email sender name and the "generator" tag in the page source.
 *
 * Kept: WordPress's own update notices and version for admins (needed to keep the site safe).
 */

if (!defined('ABSPATH')) {
    exit;
}

/** The site's logo (192px copy, sharp at 88px on high-density screens). */
function tb_brand_logo() {
    return plugins_url('assets/logo.png', dirname(__FILE__));
}

/* ------------------------------------------------------------ login page */

add_filter('login_headerurl', function () {
    return home_url('/');
});
add_filter('login_headertext', function () {
    return get_bloginfo('name');
});
add_filter('login_display_language_dropdown', '__return_false');

add_action('login_enqueue_scripts', function () {
    $logo = esc_url(tb_brand_logo());
    echo '<style>
body.login{background:#FBF8F3;color:#221C18;--wp-admin-theme-color:#9E1B1B;--wp-admin-theme-color--rgb:158,27,27;--wp-admin-theme-color-darker-10:#7D1414;--wp-admin-theme-color-darker-20:#661010}
#login h1 a,.login h1 a{background:url(' . $logo . ') center/contain no-repeat;width:88px;height:88px;margin-bottom:18px}
.login form{border:1px solid #ECE6DD;border-radius:16px;box-shadow:0 2px 10px rgba(34,28,24,.06)}
.login form .input,.login input[type=text],.login input[type=password]{border-color:#D9D1C5;border-radius:10px}
.login form .input:focus,.login input:focus{border-color:#9E1B1B;box-shadow:0 0 0 1px #9E1B1B}
.login .button-primary,.login #wp-submit{background:#9E1B1B!important;border-color:#9E1B1B!important;color:#fff!important;border-radius:999px;padding:0 20px}
.login .button-primary:hover,.login .button-primary:focus,.login #wp-submit:hover,.login #wp-submit:focus{background:#7D1414!important;border-color:#7D1414!important}
.wp-core-ui .button.wp-hide-pw .dashicons,.login .button.wp-hide-pw:focus{color:#9E1B1B}
.login #backtoblog a,.login #nav a,.login .privacy-policy-link{color:#4D4540}
.login #backtoblog a:hover,.login #nav a:hover{color:#9E1B1B}
.login .message,.login .notice,.login .success{border-left-color:#8A6200;border-radius:10px}
</style>';
});

/* ------------------------------------------------------------ admin bar, footer, dashboard */

add_action('admin_bar_menu', function ($bar) {
    $bar->remove_node('wp-logo'); // the W menu: about, wordpress.org, docs, support, feedback
}, 999);

add_filter('admin_footer_text', function () {
    return 'తెలుగు బిడ్డ';
});
add_filter('update_footer', function ($text) {
    return current_user_can('update_core') ? $text : '';
}, 99);

add_action('wp_dashboard_setup', function () {
    remove_meta_box('dashboard_primary', 'dashboard', 'side'); // WordPress Events and News
    remove_action('welcome_panel', 'wp_welcome_panel');      // "Welcome to WordPress"
}, 99);

// The Help tab links to wordpress.org documentation and forums: keep it for admins only.
add_action('admin_head', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && !current_user_can('manage_options')) {
        $screen->remove_help_tabs();
        $screen->set_help_sidebar('');
    }
});

/* ------------------------------------------------------------ emails */

// Password resets and notices came from "WordPress". The address stays as it is:
// changing it can send mail to spam unless the new mailbox exists and is set up.
add_filter('wp_mail_from_name', function ($name) {
    return $name === 'WordPress' ? wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES) : $name;
});

/* ------------------------------------------------------------ page source */

remove_action('wp_head', 'wp_generator');
add_filter('the_generator', '__return_empty_string');
