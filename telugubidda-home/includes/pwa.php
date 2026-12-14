<?php
/**
 * Installable app (PWA): web app manifest, service worker, offline page, install banner, and an
 * anonymous count of how many people use the site as an app.
 *
 * Offline: every page a visitor reads while logged out is kept on their device (newest 150), so it
 * opens again with no internet. Pages seen while logged in, or with a commenter's saved name/email,
 * are never stored: the page marks itself with <meta name="tb-offline"> only when it holds nothing
 * personal, and the service worker stores only pages that carry that mark.
 *
 * Counting: no IDs, no IP addresses, no cookies. The device remembers (in its own storage, never
 * sent) whether it has already been counted; the server only adds 1 to a per-day total.
 * See Tools → Telugu Bidda App.
 */
if (!defined('ABSPATH')) {
    exit;
}

const TB_PWA_DB_VER = 1;

/** Events the app may report: installed (Android/Chrome/Edge only), first opened as an app, opened today. */
function tb_pwa_events() {
    return array(
        'install'    => 'Installed (Android, Chrome, Edge)',
        'first_open' => 'First opened as an app (all phones)',
        'open'       => 'Devices that opened the app that day',
    );
}

function tb_pwa_url($what) {
    return add_query_arg('tb_pwa', $what, home_url('/'));
}

/** Path the app lives under ("/" unless WordPress is in a subfolder). */
function tb_pwa_scope() {
    return trailingslashit((string) wp_parse_url(home_url('/'), PHP_URL_PATH));
}

/** Changes whenever any app file changes, so phones and caches pick up the new version. */
function tb_pwa_version() {
    $a = __DIR__ . '/../assets/pwa/';
    return substr(md5(filemtime(__FILE__) . '|' . filemtime($a . 'sw.js') . '|' . filemtime($a . 'pwa.js')), 0, 10);
}

/* ------------------------------------------------------------ manifest, worker, offline page */

add_action('init', function () {
    if (empty($_GET['tb_pwa']) || !is_string($_GET['tb_pwa'])) {
        return;
    }
    $what = $_GET['tb_pwa'];
    if (!in_array($what, array('manifest', 'sw', 'offline'), true)) {
        return;
    }
    do_action('litespeed_control_set_nocache', 'telugubidda: app files');
    nocache_headers();
    header('X-Content-Type-Options: nosniff');
    if ($what === 'manifest') {
        header('Content-Type: application/manifest+json; charset=utf-8');
        echo wp_json_encode(tb_pwa_manifest(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    } elseif ($what === 'sw') {
        header('Content-Type: application/javascript; charset=utf-8');
        echo tb_pwa_worker();
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo tb_pwa_offline_page();
    }
    exit;
}, 20);

function tb_pwa_manifest() {
    $scope = tb_pwa_scope();
    $panch = get_page_by_path('panchangam');
    $kids  = get_page_by_path('pillalu');
    $short = array();
    if ($panch) {
        $short[] = array('name' => 'పంచాంగం', 'url' => wp_make_link_relative(get_permalink($panch)));
    }
    if ($kids) {
        $short[] = array('name' => 'పిల్లల కోసం', 'url' => wp_make_link_relative(get_permalink($kids)));
    }
    $short[] = array('name' => 'యాదృచ్ఛికంగా ఒకటి', 'url' => $scope . '?tb_random=1');

    return array(
        'id'               => $scope,
        'name'             => 'తెలుగు బిడ్డ',
        'short_name'       => 'తెలుగు బిడ్డ',
        'description'      => 'సామెతలు, పద్యాలు, జాతీయాలు, కథలు, ముగ్గులు, పంచాంగం — తెలుగు వారి కోసం.',
        'lang'             => 'te',
        'dir'              => 'ltr',
        'start_url'        => $scope,
        'scope'            => $scope,
        'display'          => 'standalone',
        'orientation'      => 'any',
        'background_color' => '#ffffff',
        'theme_color'      => '#9e1b1b',
        'categories'       => array('books', 'education', 'kids'),
        'icons'            => array(
            array('src' => tb_home_asset('pwa/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'),
            array('src' => tb_home_asset('pwa/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'),
            array('src' => tb_home_asset('pwa/icon-maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'),
        ),
        'shortcuts'        => $short,
    );
}

function tb_pwa_worker() {
    $cfg = array(
        'version' => tb_pwa_version(),
        'offline' => tb_pwa_url('offline'),
        'icon'    => tb_home_asset('pwa/icon-192.png'),
        // never touched by the worker: admin, login, the API, cron, previews
        'skip'    => array_values(array_unique(array(
            (string) wp_parse_url(admin_url('/'), PHP_URL_PATH),
            (string) wp_parse_url(wp_login_url(), PHP_URL_PATH),
            (string) wp_parse_url(rest_url('/'), PHP_URL_PATH),
            tb_pwa_scope() . 'wp-cron.php',
            tb_pwa_scope() . 'xmlrpc.php',
        ))),
    );
    $js = (string) file_get_contents(__DIR__ . '/../assets/pwa/sw.js');
    return str_replace('/*TB_CONFIG*/{}', wp_json_encode($cfg, JSON_UNESCAPED_SLASHES), $js);
}

/** Shown when a page is opened with no internet and was never saved. No wp_head: nothing personal in it. */
function tb_pwa_offline_page() {
    $home = esc_url(home_url('/'));
    $logo = esc_url(tb_home_asset('pwa/icon-192.png'));
    return <<<HTML
<!DOCTYPE html>
<html lang="te">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#9e1b1b">
<title>ఇంటర్నెట్‌ లేదు — తెలుగు బిడ్డ</title>
<style>
body{margin:0;font-family:"Noto Sans Telugu",system-ui,-apple-system,"Segoe UI",sans-serif;color:#2a2420;background:#faf7f2;line-height:1.6}
main{max-width:560px;margin:0 auto;padding:40px 20px;text-align:center}
img{width:88px;height:88px}
h1{font-size:22px;margin:16px 0 8px;color:#9e1b1b}
p{margin:0 0 16px;color:#4d4540}
button{font:inherit;font-weight:600;background:#9e1b1b;color:#fff;border:0;border-radius:999px;padding:10px 22px;cursor:pointer}
ul{list-style:none;padding:0;margin:24px 0 0;text-align:left}
li a{display:block;background:#fff;border:1px solid #ece6dd;border-radius:12px;padding:12px 14px;margin-bottom:8px;color:#2a2420;text-decoration:none}
li a:hover{border-color:#9e1b1b}
h2{font-size:17px;margin:32px 0 0;text-align:left}
</style>
</head>
<body>
<main>
<img src="{$logo}" alt="">
<h1>ఇంటర్నెట్‌ కనెక్షన్‌ లేదు</h1>
<p>ఈ పేజీ ఇంకా మీ ఫోన్‌లో సేవ్‌ కాలేదు. ఇంటర్నెట్‌ వచ్చాక మళ్ళీ ప్రయత్నించండి.</p>
<button type="button" onclick="location.reload()">మళ్ళీ ప్రయత్నించండి</button>
<h2 id="tb-saved-h" hidden>ఇంటర్నెట్‌ లేకపోయినా చదవగలిగే పేజీలు</h2>
<ul id="tb-saved"></ul>
<p style="margin-top:24px"><a href="{$home}" style="color:#9e1b1b">హోమ్‌ పేజీ</a></p>
</main>
<script>
(function () {
  if (!window.caches) return;
  caches.open('tb-pages').then(function (c) {
    return c.keys().then(function (keys) {
      return Promise.all(keys.reverse().map(function (req) {
        return c.match(req).then(function (res) {
          var t = res && res.headers.get('X-TB-Title');
          return { url: req.url, title: t ? decodeURIComponent(t) : req.url };
        });
      }));
    });
  }).then(function (items) {
    var ul = document.getElementById('tb-saved');
    items.forEach(function (it) {
      var li = document.createElement('li'), a = document.createElement('a');
      // decode &#8211; and friends (DOMParser runs no scripts), drop the trailing site name
      var title = new DOMParser().parseFromString(it.title, 'text/html').documentElement.textContent;
      title = title.replace(/\s+[–|-]\s+తెలుగు బిడ్డ$/, '') || title;
      a.href = it.url;
      a.textContent = title; // textContent: titles are shown as text, never as HTML
      li.appendChild(a);
      ul.appendChild(li);
    });
    if (items.length) document.getElementById('tb-saved-h').hidden = false;
  }).catch(function () {});
})();
</script>
</body>
</html>
HTML;
}

/* ------------------------------------------------------------ page head + script */

/** True when this page holds nothing personal, so a phone may keep it for offline reading. */
function tb_pwa_page_is_public() {
    if (is_user_logged_in() || is_preview() || is_404() || isset($_GET['unapproved'])) {
        return false;
    }
    $commenter = wp_get_current_commenter();
    if (!empty($commenter['comment_author']) || !empty($commenter['comment_author_email'])) {
        return false; // the comment form would hold their name and email
    }
    if (is_singular() && post_password_required()) {
        return false;
    }
    if (is_singular() && get_post() && get_post()->post_password !== '') {
        return false; // unlocked by a cookie: keep it off the device
    }
    return true;
}

add_action('wp_head', function () {
    $icon = esc_url(tb_home_asset('pwa/apple-touch-icon.png'));
    echo '<link rel="manifest" href="' . esc_url(tb_pwa_url('manifest')) . '">' . "\n";
    echo '<meta name="theme-color" content="#9e1b1b">' . "\n";
    echo '<link rel="apple-touch-icon" href="' . $icon . '">' . "\n";
    echo '<meta name="apple-mobile-web-app-title" content="తెలుగు బిడ్డ">' . "\n";
    echo '<meta name="mobile-web-app-capable" content="yes">' . "\n";
    if (tb_pwa_page_is_public()) {
        echo '<meta name="tb-offline" content="1">' . "\n";
    }
}, 2);

/** WordPress's own site-icon tags would add a second, see-through apple-touch-icon (iPhones paint it black). */
add_filter('site_icon_meta_tags', function ($tags) {
    return array_values(array_filter((array) $tags, function ($t) {
        return stripos($t, 'apple-touch-icon') === false;
    }));
});

add_action('wp_enqueue_scripts', function () {
    $src = tb_home_asset('pwa/pwa.js');
    wp_enqueue_script('tb-pwa', $src, array(), tb_pwa_version(), array('in_footer' => true, 'strategy' => 'defer'));
    wp_add_inline_script('tb-pwa', 'window.tbPwa=' . wp_json_encode(array(
        'sw'    => tb_pwa_url('sw'),
        'scope' => tb_pwa_scope(),
        'stats' => rest_url('tb/v1/app-event'),
    ), JSON_UNESCAPED_SLASHES) . ';', 'before');
});

/* ------------------------------------------------------------ counting */

function tb_pwa_table() {
    global $wpdb;
    return $wpdb->prefix . 'tb_app_stats';
}

/** One row per day and event, holding only a number. Created on first load after an update, no reactivation needed. */
add_action('init', function () {
    if ((int) get_option('tb_pwa_db') === TB_PWA_DB_VER) {
        return;
    }
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta('CREATE TABLE ' . tb_pwa_table() . " (
  day date NOT NULL,
  event varchar(20) NOT NULL,
  n int unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY  (day,event)
) " . $wpdb->get_charset_collate() . ';');
    update_option('tb_pwa_db', TB_PWA_DB_VER, true);
});

add_action('rest_api_init', function () {
    register_rest_route('tb/v1', '/app-event', array(
        'methods'             => 'POST',
        'permission_callback' => '__return_true', // anonymous on purpose: nothing about the visitor is kept
        'args'                => array(
            'event' => array('type' => 'string', 'required' => true, 'enum' => array_keys(tb_pwa_events())),
        ),
        'callback'            => function (WP_REST_Request $req) {
            global $wpdb;
            $wpdb->query($wpdb->prepare(
                'INSERT INTO ' . tb_pwa_table() . ' (day, event, n) VALUES (%s, %s, 1) ON DUPLICATE KEY UPDATE n = n + 1',
                wp_date('Y-m-d'),
                $req['event']
            ));
            return new WP_REST_Response(null, 204);
        },
    ));
});

/* ------------------------------------------------------------ admin: Tools → Telugu Bidda App */

add_action('admin_menu', function () {
    add_management_page('Telugu Bidda App', 'Telugu Bidda App', 'manage_options', 'tb-app', 'tb_pwa_admin_page');
});

function tb_pwa_admin_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    global $wpdb;
    $t      = tb_pwa_table();
    $events = tb_pwa_events();
    $total  = array_fill_keys(array_keys($events), 0);
    foreach ((array) $wpdb->get_results("SELECT event, SUM(n) AS n FROM $t GROUP BY event") as $r) {
        if (isset($total[$r->event])) {
            $total[$r->event] = (int) $r->n;
        }
    }
    $since = wp_date('Y-m-d', time() - 29 * DAY_IN_SECONDS);
    $days  = array();
    foreach ((array) $wpdb->get_results($wpdb->prepare("SELECT day, event, n FROM $t WHERE day >= %s ORDER BY day DESC", $since)) as $r) {
        $days[$r->day][$r->event] = (int) $r->n;
    }
    $week = 0;
    for ($i = 0; $i < 7; $i++) {
        $week += $days[wp_date('Y-m-d', time() - $i * DAY_IN_SECONDS)]['open'] ?? 0;
    }
    ?>
    <div class="wrap">
      <h1>Telugu Bidda App</h1>
      <p>People who added తెలుగు బిడ్డ to their home screen and use it as an app. Counted without any ID, cookie or IP address.</p>
      <table class="widefat striped" style="max-width:640px;margin:16px 0">
        <tbody>
          <tr><th>App installs (best estimate, all phones)</th><td><strong><?php echo esc_html(number_format_i18n($total['first_open'])); ?></strong></td></tr>
          <tr><th>Installs reported by Android, Chrome and Edge</th><td><?php echo esc_html(number_format_i18n($total['install'])); ?></td></tr>
          <tr><th>App opens, last 7 days (one per device per day)</th><td><?php echo esc_html(number_format_i18n($week)); ?></td></tr>
        </tbody>
      </table>
      <h2>Last 30 days</h2>
      <?php if (!$days) : ?>
        <p>Nothing yet. Numbers appear once someone opens the site from their home screen.</p>
      <?php else : ?>
      <table class="widefat striped" style="max-width:640px">
        <thead><tr><th>Day</th><?php foreach ($events as $label) : ?><th><?php echo esc_html($label); ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php foreach ($days as $day => $row) : ?>
          <tr><td><?php echo esc_html(wp_date(get_option('date_format'), strtotime($day . ' 12:00'))); ?></td>
          <?php foreach (array_keys($events) as $e) : ?><td><?php echo esc_html(number_format_i18n($row[$e] ?? 0)); ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
      <h2>How to read these</h2>
      <ul style="list-style:disc;padding-left:20px;max-width:640px">
        <li><strong>App installs</strong> counts the first time each phone opens the site from its home-screen icon. It is the only number that includes iPhones, which never say when something is installed.</li>
        <li>Uninstalls can't be seen. If someone removes the app, or clears their browser data and adds it again, they are counted again.</li>
        <li>Anyone can send these counts, so a determined person could inflate them. Treat them as a trend, not an audit.</li>
      </ul>
    </div>
    <?php
}
