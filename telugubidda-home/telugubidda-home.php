<?php
/**
 * Plugin Name: Telugu Bidda Home
 * Description: Community-first homepage for telugubidda.in — a live feed of members' new writings and comments, today's proverb/poem/idiom, "on this day", seasonal banners, category picks that change daily, a daily featured personality, ముగ్గులు gallery, search and a "surprise me" button. Also draws category, tag, search and post pages in the same design (switch: Settings → Reading). Provides [telugubidda_home]; on activation it builds the homepage + nav menu automatically.
 * Version: 8.10
 * Author: telugubidda.in migration
 */

if (!defined('ABSPATH')) {
    exit; // no direct access
}

require_once __DIR__ . '/includes/images.php';
require_once __DIR__ . '/includes/panchang.php';
require_once __DIR__ . '/includes/panchang-page.php';
require_once __DIR__ . '/includes/templates.php';
require_once __DIR__ . '/includes/kids.php';
require_once __DIR__ . '/includes/pwa.php';
require_once __DIR__ . '/includes/featured.php';
require_once __DIR__ . '/includes/seo.php';

/* ------------------------------------------------------------------ config */

/** Content categories featured on the homepage, in order. slug => emoji. */
function tb_home_categories() {
    return array(
        'samethalu'         => '🗣️',  // సామెతలు
        'padyalu'           => '📜',  // తెలుగు పద్యాలు
        'jatheeyalu'        => '💬',  // జాతీయాలు
        'vyasalu'           => '📝',  // వ్యాసాలు
        'charitralo-eeroju' => '📅',  // చరిత్రలో ఈరోజు
        'muggulu'           => '🎨',  // ముగ్గులు
        'kavithalu'         => '🪶',  // కవితలు
        'patalu'            => '🎵',  // పాటలు
        'kathalu'           => '📖',  // కథలు (పిల్లల కోసం)
    );
}

/** "Today's pick" cards: slug => [heading, day-offset, show body snippet?]. */
function tb_home_daily() {
    return array(
        array('samethalu',         'నేటి సామెత',   0,   false),
        array('padyalu',           'నేటి పద్యం',   100, true),
        array('jatheeyalu',        'నేటి జాతీయం',  200, true),
    );
}

/**
 * Curated showcase of famous Telugu personalities for the hero carousel.
 * Each: [image filename in uploads/telugubidda/, name, life-dates (optional), brief].
 * Edit this list to fix a bio, reorder, or swap in a higher-resolution image
 * (drop the new file into wp-content/uploads/telugubidda/ and update the name here).
 */
function tb_home_personalities() {
    return array(
        array('Alluri-Sitaramaraju.jpg', 'అల్లూరి సీతారామరాజు', '1897–1924', 'రంప తిరుగుబాటు నాయకుడు; గిరిజనులను సమీకరించి బ్రిటిష్‌ పాలనపై సాయుధ పోరాటం సాగించిన "మన్యం వీరుడు".'),
        array('potti_sriramulu.jpg', 'పొట్టి శ్రీరాములు', '1901–1952', 'ప్రత్యేక ఆంధ్ర రాష్ట్రం కోసం ఆమరణ నిరాహార దీక్ష చేసి ప్రాణత్యాగం చేసిన "అమరజీవి".'),
        array('pingali_venkayya.jpg', 'పింగళి వెంకయ్య', '1876–1963', 'భారత జాతీయ పతాకాన్ని రూపొందించిన స్వాతంత్ర్య సమరయోధుడు.'),
        array('sarojini_nayuidu.jpg', 'సరోజినీ నాయుడు', '1879–1949', '"భారత కోకిల"; కవయిత్రి, స్వాతంత్ర్య సమరయోధురాలు, దేశ తొలి మహిళా గవర్నర్‌.'),
        array('Komuram_bheem.JPG', 'కొమురం భీమ్‌', '1901–1940', '"జల్‌ జంగల్‌ జమీన్‌" నినాదంతో నిజాం పాలనపై పోరాడిన గోండు గిరిజన వీరుడు.'),
        array('Kaloji-1.jpg', 'కాళోజి నారాయణరావు', '1914–2002', '"ప్రజాకవి"; తెలంగాణ ఉద్యమ కవి, పద్మవిభూషణ్‌ గ్రహీత.'),
        array('Prakasam-Panthulu.jpeg', 'టంగుటూరి ప్రకాశం పంతులు', '1872–1957', '"ఆంధ్రకేసరి"; ఆంధ్ర రాష్ట్ర తొలి ముఖ్యమంత్రి, స్వాతంత్ర్య సమరయోధుడు.'),
        array('Dr_Bhogaraju_Pattabhi_Sitaramayya.jpg', 'భోగరాజు పట్టాభి సీతారామయ్య', '1880–1959', 'భారత జాతీయ కాంగ్రెస్‌ అధ్యక్షుడు, చరిత్రకారుడు, ఆంధ్రా బ్యాంక్‌ స్థాపకుడు.'),
        array('N.G.Ranga 2.jpg', 'ఆచార్య ఎన్‌.జి.రంగా', '1900–1995', 'రైతు ఉద్యమ నాయకుడు, పార్లమెంటేరియన్‌, భారత కిసాన్‌ ఉద్యమ పితామహుడు.'),
        array('sundarayya.jpg', 'పుచ్చలపల్లి సుందరయ్య', '1913–1985', 'కమ్యూనిస్టు నాయకుడు, తెలంగాణ రైతాంగ సాయుధ పోరాట సారథి.'),
        array('Kasinadhuni.JPG', 'కాశీనాథుని నాగేశ్వరరావు', '1867–1938', '"ఆంధ్ర పితామహ"; ఆంధ్రపత్రిక స్థాపకుడు, అమృతాంజన్‌ సృష్టికర్త.'),
        array('Garimella satyanarayana1_0.jpg', 'గరిమెళ్ళ సత్యనారాయణ', '1893–1952', '"మాకొద్దీ తెల్లదొరతనం" గేయంతో ప్రజలను కదిలించిన దేశభక్త కవి.'),
        array('Durgabhai-Deshmukh.jpg', 'దుర్గాభాయి దేశ్‌ముఖ్‌', '1909–1981', 'స్వాతంత్ర్య సమరయోధురాలు, రాజ్యాంగ సభ సభ్యురాలు, ఆంధ్ర మహిళా సభ స్థాపకురాలు.'),
        array('Burgala-Ramakrishnarao.jpg', 'బూర్గుల రామకృష్ణారావు', '1899–1967', 'హైదరాబాద్‌ రాష్ట్ర తొలి ఎన్నికైన ముఖ్యమంత్రి, స్వాతంత్ర్య సమరయోధుడు.'),
        array('Duggirala-Gopalakrishna.jpg', 'దుగ్గిరాల గోపాలకృష్ణయ్య', '1889–1928', 'చీరాల–పేరాల ఉద్యమ నాయకుడు, "ఆంధ్ర రత్న".'),
        array('Uyyalavada_narasimha_reddy.jpg', 'ఉయ్యాలవాడ నరసింహారెడ్డి', '', '1847లో బ్రిటిష్‌ పాలనపై తిరుగుబాటు చేసిన రాయలసీమ వీరుడు.'),
        array('Vavilala Gopalakrishnayya.jpg', 'వావిలాల గోపాలకృష్ణయ్య', '1906–2003', 'గాంధేయవాది స్వాతంత్ర్య సమరయోధుడు, ఆంధ్ర శాసనసభ్యుడు.'),
        array('gottipati brahmaiah.jpg', 'గొట్టిపాటి బ్రహ్మయ్య', '', 'గుంటూరు జిల్లాకు చెందిన స్వాతంత్ర్య సమరయోధుడు; ఉప్పు సత్యాగ్రహ ఉద్యమ నాయకుడు.'),
    );
}

/** Full URL of an uploaded personality image (filenames may contain spaces). */
function tb_home_pimg($file) {
    return content_url('uploads/telugubidda/' . rawurlencode($file));
}

/** URL of a file bundled with this plugin (assets/ folder). */
function tb_home_asset($file) {
    return plugins_url('assets/' . $file, __FILE__);
}

/* ------------------------------------------------------------- small helpers */

/** First uploaded image URL inside a post body (used for image cards). */
function tb_home_first_image($post) {
    if ($post && preg_match('#<img[^>]+src=["\\\']([^"\\\']+)["\\\']#i', $post->post_content, $m)) {
        return $m[1];
    }
    return '';
}

/** Collapse whitespace and cut plain text to $len characters. */
function tb_home_trim($txt, $len = 150) {
    $txt = trim(preg_replace('/\s+/u', ' ', $txt));
    if (function_exists('mb_strlen') && mb_strlen($txt) > $len) {
        $txt = mb_substr($txt, 0, $len) . '…';
    }
    return $txt;
}

/** Plain-text snippet of a post body. */
function tb_home_snippet($post, $len = 150) {
    return tb_home_trim(wp_strip_all_tags($post->post_content), $len);
}

/** All published post IDs of a category, cached 12h. */
function tb_home_category_ids($term) {
    $key = 'tb_ids_' . $term->term_id;
    $ids = get_transient($key);
    if ($ids === false) {
        $ids = get_posts(array(
            'category'    => $term->term_id,
            'numberposts' => -1,
            'post_status' => 'publish',
            'fields'      => 'ids',
            'orderby'     => 'ID',
            'order'       => 'ASC',
            'suppress_filters' => true,
        ));
        set_transient($key, $ids, 12 * HOUR_IN_SECONDS);
    }
    return $ids;
}

/** A post that changes once per day (stable within the day). */
function tb_home_daily_pick($slug, $offset = 0) {
    $term = get_term_by('slug', $slug, 'category');
    if (!$term) {
        return null;
    }
    $ids = tb_home_category_ids($term);
    if (empty($ids)) {
        return null;
    }
    $day = (int) current_time('z'); // day of year, rolls over at local midnight
    return get_post($ids[($day + $offset) % count($ids)]);
}

/** Random ముగ్గులు photos for the gallery. */
function tb_home_gallery($limit = 8) {
    $out   = array();
    $posts = get_posts(array(
        'category_name' => 'muggulu',
        'numberposts'   => $limit,
        'orderby'       => 'rand',
        'post_status'   => 'publish',
    ));
    foreach ($posts as $p) {
        $img = tb_home_first_image($p);
        if ($img) {
            $out[] = array('img' => $img, 'title' => $p->post_title, 'link' => get_permalink($p));
        }
    }
    return $out;
}

/* ------------------------------------------------- what changes every day */

/** Today's date in Telugu, e.g. "శనివారం, 13 డిసెంబరు 2026" (site time zone). */
function tb_home_te_date() {
    $days = array('ఆదివారం', 'సోమవారం', 'మంగళవారం', 'బుధవారం', 'గురువారం', 'శుక్రవారం', 'శనివారం');
    return $days[(int) current_time('w')] . ', ' . tb_home_te_short_date(current_time('timestamp'), true);
}

/** "13 డిసెంబరు" (plus the year if asked) for a timestamp. */
function tb_home_te_short_date($ts, $year = false) {
    $months = array(1 => 'జనవరి', 'ఫిబ్రవరి', 'మార్చి', 'ఏప్రిల్', 'మే', 'జూన్', 'జూలై', 'ఆగస్టు', 'సెప్టెంబరు', 'అక్టోబరు', 'నవంబరు', 'డిసెంబరు');
    $s = (int) gmdate('j', $ts) . ' ' . $months[(int) gmdate('n', $ts)];
    return $year ? $s . ' ' . gmdate('Y', $ts) : $s;
}

/**
 * Seasonal banners, by fixed calendar dates (month-day "mmdd", inclusive; a
 * range may wrap past New Year). Only occasions whose date doesn't move with
 * the lunar calendar belong here, so the list never goes stale.
 * Each: [start, end, heading, text, link path, button label].
 */
function tb_home_occasions() {
    return array(
        array('1216', '0116', 'ధనుర్మాసం — ముగ్గుల పండుగ కాలం', 'సంక్రాంతి వరకు ప్రతి వాకిలీ ముగ్గులతో మెరుస్తుంది. మీ ఇంటి ముగ్గు ఫొటో పంపండి — మీ పేరుతో ప్రచురిస్తాం.', '/submit-telugubidda/', 'ముగ్గు ఫొటో పంపండి'),
        array('0221', '0221', 'అంతర్జాతీయ మాతృభాషా దినోత్సవం', 'మీకు ఇష్టమైన తెలుగు సామెత లేదా పద్యం పంచుకుని మన భాషను వేడుక చేసుకోండి.', '/submit-telugubidda/', 'రచన అందించండి'),
        array('0829', '0829', 'తెలుగు భాషా దినోత్సవం', 'గిడుగు రామమూర్తి పంతులు జయంతి. ఈ రోజు ఒక తెలుగు పద్యం చదవండి, ఒకటి పంచుకోండి.', '/category/padyalu/', 'పద్యాలు చదవండి'),
    );
}

/** Days before an occasion starts that its banner already shows, as "… నుండి". */
function tb_home_occasion_lead() {
    return 5;
}

/**
 * The occasion running today, or starting within the lead days:
 * array(occasion, upcoming?) or null.
 */
function tb_home_occasion_today() {
    $now = current_time('timestamp');
    $md  = gmdate('md', $now);
    foreach (tb_home_occasions() as $o) {
        $in = $o[0] <= $o[1] ? ($md >= $o[0] && $md <= $o[1]) : ($md >= $o[0] || $md <= $o[1]);
        if ($in) {
            return array($o, false);
        }
    }
    for ($d = 1; $d <= tb_home_occasion_lead(); $d++) {
        $ahead = gmdate('md', $now + $d * DAY_IN_SECONDS);
        foreach (tb_home_occasions() as $o) {
            if ($ahead === $o[0]) {
                return array($o, true);
            }
        }
    }
    return null;
}

/** "16 డిసెంబరు" from a "mmdd" string. */
function tb_home_te_md($md) {
    return tb_home_te_short_date(gmmktime(0, 0, 0, (int) substr($md, 0, 2), (int) substr($md, 2, 2), 2000));
}

/** $n posts of a category that change each day (stable within the day). */
function tb_home_daily_slice($term, $n, $salt = 0) {
    $ids = tb_home_category_ids($term);
    $c   = count($ids);
    if (!$c) {
        return array();
    }
    $day   = (int) current_time('Y') * 366 + (int) current_time('z');
    $start = ($day * $n + $salt) % $c;
    $out   = array();
    for ($k = 0; $k < min($n, $c); $k++) {
        $out[] = get_post($ids[($start + $k) % $c]);
    }
    return array_filter($out);
}

/** The first homepage category a post belongs to (for its badge). */
function tb_home_post_cat($post) {
    $slugs = array_keys(tb_home_categories());
    foreach (get_the_category($post->ID) as $t) {
        if (in_array($t->slug, $slugs, true)) {
            return $t;
        }
    }
    return null;
}

/**
 * Community activity, newest first: published member posts and approved
 * comments, merged. Cached 10 minutes; cleared when posts or comments change.
 */
function tb_home_feed($limit = 8) {
    $cached = get_transient('tb_feed');
    if ($cached !== false) {
        return $cached;
    }
    $items = array();

    $posts = get_posts(array(
        'numberposts' => $limit,
        'post_status' => 'publish',
        'meta_key'    => '_tb_contributor',
        'orderby'     => 'date',
        'order'       => 'DESC',
    ));
    foreach ($posts as $p) {
        $who = function_exists('tb_collab_credit_name')
            ? tb_collab_credit_name($p->ID)
            : get_post_meta($p->ID, '_tb_contributor_name', true);
        $cat = tb_home_post_cat($p);
        $items[] = array(
            'kind'  => 'post',
            'time'  => (int) get_post_time('U', true, $p),
            'who'   => $who,
            'title' => $p->post_title,
            'link'  => get_permalink($p),
            'cat'   => $cat ? $cat->name : '',
            'img'   => tb_home_first_image($p),
            'text'  => tb_home_snippet($p, 110),
        );
    }

    $comments = get_comments(array(
        'status'      => 'approve',
        'type'        => 'comment',
        'number'      => $limit,
        'post_status' => 'publish',
        'post_type'   => 'post',
    ));
    foreach ($comments as $c) {
        $items[] = array(
            'kind'  => 'comment',
            'time'  => (int) strtotime($c->comment_date_gmt . ' UTC'),
            'who'   => $c->comment_author,
            'title' => get_the_title($c->comment_post_ID),
            'link'  => get_comment_link($c),
            'cat'   => '',
            'img'   => '',
            'text'  => tb_home_trim(wp_strip_all_tags($c->comment_content), 110),
        );
    }

    usort($items, function ($a, $b) {
        return $b['time'] - $a['time'];
    });
    $items = array_slice($items, 0, $limit);
    set_transient('tb_feed', $items, 10 * MINUTE_IN_SECONDS);
    return $items;
}

/** Posts first published on today's month and day in an earlier year. */
function tb_home_on_this_day($limit = 3) {
    $key = 'tb_otd_' . current_time('Ymd');
    $ids = get_transient($key);
    if ($ids === false) {
        $ids = get_posts(array(
            'numberposts' => $limit,
            'post_status' => 'publish',
            'fields'      => 'ids',
            'orderby'     => 'rand',
            'date_query'  => array(array(
                'month'  => (int) current_time('n'),
                'day'    => (int) current_time('j'),
                'before' => current_time('Y') . '-01-01',
            )),
        ));
        set_transient($key, $ids, DAY_IN_SECONDS);
    }
    return array_filter(array_map('get_post', $ids));
}

/** Most-liked posts (likes come from the collaboration plugin). Cached 1 hour. */
function tb_home_most_liked($limit = 6) {
    $ids = get_transient('tb_liked');
    if ($ids === false) {
        $ids = get_posts(array(
            'numberposts' => $limit,
            'post_status' => 'publish',
            'fields'      => 'ids',
            'meta_key'    => '_tb_likes',
            'orderby'     => 'meta_value_num',
            'order'       => 'DESC',
            'meta_query'  => array(array('key' => '_tb_likes', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC')),
        ));
        set_transient('tb_liked', $ids, HOUR_IN_SECONDS);
    }
    return array_filter(array_map('get_post', $ids));
}

/** A steady colour for a name's avatar circle. */
function tb_home_avatar_hue($name) {
    return abs(crc32((string) $name)) % 360;
}

/* --------------------------------------------------------- "surprise me" */

add_action('template_redirect', 'tb_home_random_redirect');
function tb_home_random_redirect() {
    if (empty($_GET['tb_random'])) {
        return;
    }
    $args = array(
        'numberposts' => 1,
        'post_status' => 'publish',
        'orderby'     => 'rand',
        'fields'      => 'ids',
    );
    if (!empty($_GET['tb_cat'])) {
        $args['category_name'] = sanitize_title(wp_unslash($_GET['tb_cat']));
    }
    $ids = get_posts($args);
    if (!empty($ids)) {
        wp_safe_redirect(get_permalink($ids[0]));
        exit;
    }
}

/* --------------------------------------------------------------- assets */

/** Small inline stroke icons (decorative; the text beside them carries the meaning). */
function tb_home_icon($name, $size = 16) {
    $paths = array(
        'pen'      => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'shuffle'  => '<path d="M16 3h5v5"/><path d="M4 20 21 3"/><path d="M21 16v5h-5"/><path d="m15 15 6 6"/><path d="M4 4l5 5"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>',
        'share'    => '<path d="M4 12v7a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-7"/><path d="m16 6-4-4-4 4"/><path d="M12 2v13"/>',
        'heart'    => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z"/>',
        'chat'     => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.9A8 8 0 1 1 21 12Z"/>',
        'kolam'    => '<circle cx="12" cy="12" r="1.8"/><path d="M12 2.5c2.4 3.6 2.4 6 0 7.8-2.4-1.8-2.4-4.2 0-7.8Z"/><path d="M12 21.5c2.4-3.6 2.4-6 0-7.8-2.4 1.8-2.4 4.2 0 7.8Z"/><path d="M2.5 12c3.6-2.4 6-2.4 7.8 0-1.8 2.4-4.2 2.4-7.8 0Z"/><path d="M21.5 12c-3.6-2.4-6-2.4-7.8 0 1.8 2.4 4.2 2.4 7.8 0Z"/>',
    );
    if (!isset($paths[$name])) {
        return '';
    }
    return '<svg class="tb-ic" width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}

function tb_home_assets() {
    static $done = false;
    if ($done) {
        return '';
    }
    $done = true;

    $css = '
.tb-home{--red:#9e1b1b;--red-d:#7d1414;--red-dd:#6f1010;--ink:#2a2420;--ink2:#4d4540;--muted:#6b625a;--line:#ece6dd;--line2:#f1ece4;--cream:#faf7f2;--gold:#8a6200;--chip:#f5eedf;--chip-ink:#7a5600;font-family:"Noto Sans Telugu",system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink);background:#fff;line-height:1.5}
.tb-home *{box-sizing:border-box}
.tb-home a{color:var(--red);text-decoration:none}
.tb-home a:hover{color:var(--red-dd)}
.tb-home .tb-serif,.tb-home h2.tb-h{font-family:"Noto Serif Telugu","Noto Sans Telugu",serif}
/* the theme keeps page content in a narrow reading column: break out of it, centred, up to 1200px with a 20px gutter */
body .tb-home{width:min(1200px,calc(100vw - 40px))!important;max-width:none!important;margin-left:calc(50% - min(600px,50vw - 20px))!important;margin-right:calc(50% - min(600px,50vw - 20px))!important}
.tb-wrap{max-width:none;margin:0;padding:0}
.tb-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.tb-ic{flex:0 0 auto;display:inline-block;vertical-align:middle}

/* header */
.tb-header{border-bottom:1px solid var(--line);background:#fff}
.tb-header .tb-wrap{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 24px;padding-top:6px}
.tb-brand{display:flex;align-items:center;gap:12px}
.tb-brand img{width:52px;height:52px;object-fit:contain;display:block}
.tb-brand-name{font-size:26px;font-weight:700;color:var(--red);line-height:1}
.tb-topnav{order:3;flex:0 0 100%;min-width:0;border-top:1px solid var(--line2)}
.tb-topnav ul{display:flex;flex-wrap:nowrap;gap:22px;list-style:none;margin:0;padding:0;overflow-x:auto;scrollbar-width:none}
.tb-topnav ul::-webkit-scrollbar{display:none}
.tb-topnav li{flex:0 0 auto;margin:0}
.tb-home .tb-topnav a{color:#3d3631;font-weight:500;font-size:16px;display:block;padding:12px 0 10px;white-space:nowrap;border-bottom:2px solid transparent}
.tb-home .tb-topnav a:hover,.tb-home .tb-topnav .current-menu-item>a{color:var(--red)}
.tb-home .tb-topnav .current-menu-item>a{border-bottom-color:var(--red)}
.tb-acts{display:flex;align-items:center;gap:6px}
.tb-home .tb-link-btn{font-weight:600;font-size:15px;padding:11px 14px}
.tb-home .tb-join-link{color:var(--red);border:1.5px solid var(--red);border-radius:999px;padding:9px 16px}
.tb-home .tb-join-link:hover{background:var(--red);color:#fff}
.tb-home .tb-btn{display:inline-flex;align-items:center;gap:8px;background:var(--red);color:#fff;font-weight:600;font-size:15px;padding:11px 20px;border-radius:999px;border:none;cursor:pointer;font-family:inherit}
.tb-home .tb-btn:hover{background:var(--red-d);color:#fff}

/* today row */
.tb-main{padding-top:28px;padding-bottom:64px}
.tb-today{display:flex;flex-wrap:wrap;align-items:center;gap:16px 28px}
.tb-today-date{display:flex;flex-direction:column;gap:2px;min-width:220px}
.tb-label{font-size:13px;font-weight:600;color:var(--gold);letter-spacing:.3px}
.tb-today-date strong{font-size:22px;font-weight:700}
.tb-home a.tb-today-date{color:var(--ink)}
.tb-home a.tb-today-date:hover strong{color:var(--red)}
.tb-today-sub{font-size:14px;color:var(--muted);line-height:1.6}
.tb-today-sub u{text-decoration:none;color:var(--red);font-weight:600;white-space:nowrap}
.tb-today-tools{flex:1 1 440px;min-width:0;display:flex;align-items:center;gap:12px}
.tb-search{flex:1;min-width:0;display:flex;align-items:center;gap:10px;border:1px solid #ddd5ca;border-radius:999px;padding:4px 4px 4px 18px;background:#fff;color:var(--muted)}
.tb-search:focus-within{border-color:var(--red);box-shadow:0 0 0 3px rgba(158,27,27,.12)}
.tb-search input{flex:1;min-width:0;border:none;outline:none;font:inherit;font-size:16px;padding:10px 0;background:transparent;color:var(--ink)}
.tb-search button{background:var(--ink);color:#fff;border:none;border-radius:999px;font:inherit;font-weight:600;font-size:15px;padding:10px 20px;cursor:pointer}
.tb-search button:hover{background:#000}
.tb-home .tb-chip{flex:0 0 auto;white-space:nowrap;display:inline-flex;align-items:center;gap:8px;border:1px solid #ddd5ca;border-radius:999px;padding:11px 18px;font-weight:600;font-size:15px;color:#3d3631}
.tb-home .tb-chip:hover{border-color:var(--red);color:var(--red)}

/* seasonal banner */
.tb-occasion{margin-top:22px;display:grid;grid-template-columns:auto 1fr auto;align-items:center;gap:12px 20px;background:#fbf4e6;border-radius:16px;padding:18px 24px}
.tb-occasion>.tb-ic{color:var(--red)}
.tb-occasion .tb-btn{white-space:nowrap}
@media(max-width:860px){.tb-occasion{grid-template-columns:auto 1fr}.tb-occasion .tb-btn{grid-column:2;justify-self:start}}
.tb-occasion strong{display:block;font-size:19px;color:var(--red-dd)}
.tb-occasion p{margin:2px 0 0;font-size:15px;color:#5c4a2a}

/* now: feed + today */
.tb-now{margin-top:36px;display:flex;flex-wrap:wrap;gap:32px;align-items:flex-start}
.tb-now-main{flex:999 1 560px;min-width:0}
.tb-now-side{flex:1 1 300px;min-width:0;position:sticky;top:48px}
.tb-now-solo .tb-now-main{max-width:820px}
.tb-picks{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(250px,100%),1fr));gap:16px;align-items:stretch}
.tb-picks>*{min-width:0}
.tb-home h2.tb-h{margin:0;font-size:24px;font-weight:700;color:var(--ink);line-height:1.3}
.tb-head{display:flex;flex-wrap:wrap;align-items:baseline;justify-content:space-between;gap:6px 14px;margin-bottom:14px}
.tb-head-note{font-size:14px;color:var(--muted)}
.tb-feed{border:1px solid var(--line);border-radius:16px;overflow:hidden}
.tb-feed-item{display:flex;gap:14px;align-items:flex-start;padding:16px 18px;border-bottom:1px solid var(--line2);transition:background .15s}
.tb-feed-item:hover{background:var(--cream)}
.tb-av{flex:0 0 40px;width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:17px}
.tb-feed-body{flex:1;min-width:0;display:flex;flex-direction:column;gap:3px}
.tb-feed-meta{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px;font-size:14px;color:var(--muted)}
.tb-feed-meta strong{color:var(--ink);font-size:15px}
.tb-feed-meta time:before{content:"· "}
.tb-badge{background:var(--chip);color:var(--chip-ink);font-size:12px;font-weight:600;padding:2px 9px;border-radius:999px}
.tb-new{display:none;background:#e6f2e6;color:#1f5a22;font-size:12px;font-weight:700;padding:2px 8px;border-radius:999px}
.tb-feed-item.is-new .tb-new{display:inline-block}
.tb-home .tb-feed-title{font-weight:700;font-size:17px;line-height:1.5}
.tb-feed-text{margin:0;font-size:15px;color:var(--ink2);line-height:1.6}
.tb-feed-thumb{flex:0 0 76px}
.tb-feed-thumb img{width:76px;height:76px;object-fit:cover;border-radius:10px;display:block}
.tb-home .tb-feed-cta{display:block;text-align:center;padding:14px;font-weight:600;font-size:15px;background:var(--cream)}
.tb-feed-empty{border:1px solid var(--line);border-radius:16px;padding:32px 24px;text-align:center;background:var(--cream)}
.tb-feed-empty strong{display:block;font-size:19px;color:var(--ink)}
.tb-feed-empty p{color:var(--ink2);margin:8px auto 18px;max-width:460px}

/* today cards */
.tb-proverb{background:var(--red);color:#fff;border-radius:16px;padding:22px 22px 18px}
.tb-proverb .tb-label{color:#f7d98b}
.tb-home .tb-proverb-text{display:block;color:#fff;font-size:20px;font-weight:700;line-height:1.6;margin-top:8px}
.tb-home .tb-proverb-text:hover{color:#fff;text-decoration:underline}
.tb-proverb-acts{display:flex;flex-wrap:wrap;gap:6px 18px;margin-top:12px}
.tb-home .tb-proverb-acts a{display:inline-flex;align-items:center;gap:6px;color:#f3dada;font-size:14px;padding:4px 0}
.tb-home .tb-proverb-acts a:hover{color:#fff}
/* join card (signed-out visitors) */
.tb-join{background:var(--cream);border:1px solid var(--line);border-radius:16px;padding:20px 22px}
.tb-join-title{display:block;font-size:20px;font-weight:700;color:var(--ink);line-height:1.45;margin-top:4px}
.tb-join p{margin:8px 0 0;font-size:15px;line-height:1.7;color:var(--ink2)}
.tb-join-note{display:flex;align-items:flex-start;gap:8px;font-size:13.5px!important;color:var(--muted)!important}
.tb-join-acts{display:flex;flex-wrap:wrap;align-items:center;gap:8px 16px;margin-top:14px}
.tb-home .tb-join-alt{font-weight:600;font-size:14.5px}
.tb-join-feed{display:none}
@media(max-width:931px){.tb-join-feed{display:block}.tb-join-side{display:none}}
.tb-feed .tb-join{border:none;border-radius:0;border-bottom:1px solid var(--line2);padding:18px}
.tb-feed .tb-join:last-child{border-bottom:none}
.tb-home .tb-card{display:block;border:1px solid var(--line);border-radius:16px;padding:18px 20px;color:var(--ink);transition:border-color .15s}
.tb-home .tb-card:hover{border-color:#c9b9a3;color:var(--ink)}
.tb-card-title{display:block;font-size:18px;font-weight:700;color:var(--red);margin-top:6px;line-height:1.5}
.tb-card-text{display:block;font-size:15px;line-height:1.75;color:var(--ink2);margin-top:6px;white-space:pre-line}
.tb-otd{background:var(--cream);border-radius:16px;padding:18px 20px}
.tb-otd .tb-label{display:inline-flex;align-items:center;gap:8px}
.tb-otd ul{list-style:none;margin:6px 0 0;padding:0}
.tb-otd li{border-bottom:1px solid var(--line)}
.tb-otd li:last-child{border-bottom:none}
.tb-home .tb-otd a{display:flex;gap:12px;padding:9px 0;color:var(--ink);font-size:15px;line-height:1.5}
.tb-home .tb-otd a:hover{color:var(--red)}
.tb-otd-year{font-weight:700;color:var(--gold);font-size:14px}

/* sections */
.tb-section{margin-top:52px}
.tb-tiles{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(420px,100%),1fr));gap:16px}
.tb-tile{border:1px solid var(--line);border-radius:16px;padding:18px 20px}
.tb-home .tb-tile-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding-bottom:10px;border-bottom:1px solid var(--line2)}
.tb-tile-name{font-size:19px;font-weight:700;color:var(--red)}
.tb-tile-count{font-size:13px;color:var(--muted);white-space:nowrap}
.tb-tile ul{list-style:none;margin:0;padding:0}
.tb-tile li{border-bottom:1px dashed #efe9df}
.tb-tile li:last-child{border-bottom:none}
.tb-home .tb-tile li a{display:block;padding:8px 0;font-size:15px;line-height:1.55;color:var(--ink)}
.tb-home .tb-tile li a:hover{color:var(--red)}
.tb-liked{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px}
.tb-home .tb-liked a{display:flex;flex-direction:column;gap:8px;border:1px solid var(--line);border-radius:14px;padding:14px 16px;color:var(--ink)}
.tb-home .tb-liked a:hover{border-color:#c9b9a3}
.tb-liked .tb-badge{align-self:flex-start}
.tb-liked-title{font-weight:600;line-height:1.5;flex:1}
.tb-liked-n{display:inline-flex;align-items:center;gap:6px;color:var(--red);font-weight:700;font-size:14px}
.tb-spot{display:flex;flex-wrap:wrap;gap:22px;align-items:center;background:var(--cream);border-radius:16px;padding:24px}
.tb-spot img{width:132px;height:150px;object-fit:cover;object-position:top;border-radius:12px;display:block}
.tb-spot-body{flex:1;min-width:240px}
.tb-spot-name{font-size:24px;font-weight:700;margin-top:4px}
.tb-spot-years{font-size:14px;color:var(--muted)}
.tb-spot p{font-size:15px;line-height:1.7;color:var(--ink2);margin:8px 0 6px}
.tb-gallery{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px}
.tb-gallery a{display:block;border-radius:14px;overflow:hidden;aspect-ratio:1/1;background:var(--chip)}
.tb-gallery img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .3s}
.tb-gallery a:hover img{transform:scale(1.05)}
.tb-band{margin-top:52px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:18px 32px;background:var(--ink);color:#fff;border-radius:20px;padding:32px 36px}
.tb-band-title{font-size:26px;font-weight:700}
.tb-band p{font-size:16px;color:#d9d0c4;margin:6px 0 0;line-height:1.6;max-width:640px}
.tb-band-acts{display:flex;flex-wrap:wrap;gap:10px}
.tb-home .tb-band .tb-btn-gold{background:#f2c21a;color:var(--ink);font-weight:700;font-size:15px;padding:12px 24px;border-radius:999px}
.tb-home .tb-band .tb-btn-gold:hover{background:#ffd84a;color:var(--ink)}
.tb-home .tb-band .tb-btn-line{border:1px solid #6b625a;color:#fff;font-weight:600;font-size:15px;padding:12px 22px;border-radius:999px}
.tb-home .tb-band .tb-btn-line:hover{border-color:#fff;color:#fff}
.tb-contribs{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.tb-contrib{display:flex;align-items:center;gap:10px;border:1px solid var(--line);border-radius:14px;padding:12px 14px}
.tb-contrib .tb-av{flex-basis:34px;width:34px;height:34px;font-size:15px}
.tb-contrib-name{font-weight:700;flex:1}
.tb-contrib-cnt{font-size:13px;color:var(--muted)}

/* reveal on scroll (only once JS has run, so nothing hides without it) */
.tb-js .tb-reveal{opacity:0;transform:translateY(14px);transition:opacity .5s ease,transform .5s ease}
.tb-js .tb-reveal.is-in{opacity:1;transform:none}
@media (prefers-reduced-motion:reduce){.tb-js .tb-reveal{opacity:1;transform:none;transition:none}.tb-gallery img{transition:none}}

@media(max-width:640px){
  .tb-brand img{width:40px;height:40px}
  .tb-brand-name{font-size:21px}
  .tb-acts{gap:2px}
  .tb-home .tb-link-btn{padding:8px 8px;font-size:14px}
  .tb-home .tb-join-link{padding:6px 11px;margin-right:4px}
  .tb-home .tb-header .tb-btn{padding:9px 13px;font-size:14px;gap:5px}
  .tb-topnav ul{gap:18px}
  .tb-home .tb-chip{padding:11px 13px}
  .tb-chip-t{display:none}
  .tb-occasion{padding:16px 18px;gap:10px 14px}
  .tb-today-date strong{font-size:18px}
  .tb-search button{padding:10px 16px}
  .tb-feed-item{padding:14px}
  .tb-feed-thumb,.tb-feed-thumb img{width:60px;height:60px;flex-basis:60px}
  .tb-home h2.tb-h{font-size:21px}
  .tb-band{padding:22px 20px}
  .tb-band-title{font-size:21px}
  .tb-section{margin-top:40px}
}
';

    $css .= ".tb-home a.tb-badge{color:var(--chip-ink)}\n" . tb_tpl_css() . tb_pc_css() . tb_kids_css();

    if (tb_theme_frame()) {
        return '<style>' . $css . '</style>'; // the theme self-hosts the fonts and maps the colours (compat.css)
    }
    return '<link rel="preconnect" href="https://fonts.googleapis.com">'
         . '<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Telugu:wght@400;500;600;700&family=Noto+Serif+Telugu:wght@500;700&family=Mandali&display=swap" rel="stylesheet">'
         . '<style>' . $css . '</style>';
}

function tb_home_scripts() {
    static $done = false;
    if ($done) {
        return '';
    }
    $done = true;

    $js = <<<'JS'
(function(){
  var root=document.querySelector('.tb-home');
  if(!root)return;
  root.classList.add('tb-js');
  // "12 నిమిషాల క్రితం" from each <time>, worked out in the reader's browser so
  // a cached page never shows a stale "just now". Older than 30 days: the date stays.
  function rel(){
    root.querySelectorAll('time[data-rel]').forEach(function(t){
      var s=(Date.now()-Date.parse(t.getAttribute('datetime')))/1000;
      if(isNaN(s)||s<0)return;
      var n,txt;
      if(s<60)txt='ఇప్పుడే';
      else if(s<3600){n=Math.floor(s/60);txt=n+(n===1?' నిమిషం':' నిమిషాల')+' క్రితం';}
      else if(s<86400){n=Math.floor(s/3600);txt=n+(n===1?' గంట':' గంటల')+' క్రితం';}
      else if(s<172800)txt='నిన్న';
      else if(s<2592000){n=Math.floor(s/86400);txt=n+' రోజుల క్రితం';}
      else return;
      t.textContent=txt;
      var it=t.closest('.tb-feed-item');
      if(it)it.classList.toggle('is-new',s<259200);
    });
  }
  rel();setInterval(rel,60000);
  // reveal sections as they scroll into view
  var els=root.querySelectorAll('.tb-reveal');
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('is-in');io.unobserve(e.target);}});},{threshold:.1});
    els.forEach(function(el){io.observe(el);});
  }else{
    els.forEach(function(el){el.classList.add('is-in');});
  }
})();
JS;

    return '<script>' . $js . '</script>';
}

/** First lines of a poem (the verse before its తాత్పర్యము), line breaks kept. */
function tb_home_poem_lines($post, $n = 2) {
    $html = $post->post_content;
    $cut  = strpos($html, 'తాత్పర్య');
    if ($cut !== false) {
        $html = substr($html, 0, $cut);
    }
    $html  = preg_replace('#<br\s*/?>|</p>|</div>#i', "\n", $html);
    $lines = array_values(array_filter(array_map('trim', explode("\n", html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES, 'UTF-8')))));
    if (!$lines) {
        return tb_home_snippet($post, 110);
    }
    $out = implode("\n", array_slice($lines, 0, $n));
    return count($lines) > $n ? $out . '…' : $out;
}

/** Today's featured personality, one per day from the curated list. */
function tb_home_spotlight() {
    $people = tb_home_personalities();
    if (!$people) {
        return null;
    }
    return $people[(int) current_time('z') % count($people)];
}

/* ------------------------------------------------------ shared header */

/** Site header (logo, menu, write/login), shared by the homepage and the plugin's page templates. */
function tb_home_header_html() {
    $submit    = home_url('/submit-telugubidda/');
    $logged_in = is_user_logged_in();
    $can_write = $logged_in && current_user_can('edit_posts');
    ob_start(); ?>
      <header class="tb-header">
        <div class="tb-wrap">
          <a class="tb-brand" href="<?php echo esc_url(home_url('/')); ?>">
            <img src="<?php echo esc_url(tb_home_asset('logo1_0.png')); ?>" alt="">
            <span class="tb-brand-name tb-serif"><?php echo esc_html(get_bloginfo('name')); ?></span>
          </a>
          <?php if (wp_get_nav_menu_object('Telugu Bidda Menu')) : ?>
            <nav class="tb-topnav" aria-label="విభాగాలు"><?php
              wp_nav_menu(array('menu' => 'Telugu Bidda Menu', 'container' => false, 'depth' => 1, 'fallback_cb' => false));
            ?></nav>
          <?php endif; ?>
          <div class="tb-acts">
            <?php if ($can_write) : ?>
              <a class="tb-link-btn" href="<?php echo esc_url(admin_url('edit.php')); ?>">నా రచనలు</a>
              <a class="tb-btn" href="<?php echo esc_url(admin_url('post-new.php')); ?>"><?php echo tb_home_icon('pen'); ?>కొత్త రచన</a>
            <?php else : ?>
              <?php if (!$logged_in) : ?>
                <a class="tb-link-btn" href="<?php echo esc_url(wp_login_url(admin_url('post-new.php'))); ?>">లాగిన్</a>
                <?php if (get_option('users_can_register')) : ?>
                  <a class="tb-link-btn tb-join-link" href="<?php echo esc_url(wp_registration_url()); ?>">సభ్యులుగా చేరండి</a>
                <?php endif; ?>
              <?php endif; ?>
              <a class="tb-btn" href="<?php echo esc_url($submit); ?>"><?php echo tb_home_icon('pen'); ?>రచన పంపండి</a>
            <?php endif; ?>
          </div>
        </div>
      </header>
    <?php
    return ob_get_clean();
}

/* --------------------------------------------------------- the shortcode */

function tb_home_shortcode() {
    $submit    = home_url('/submit-telugubidda/');
    $offset    = (float) get_option('gmt_offset') * HOUR_IN_SECONDS;
    $occ       = tb_home_occasion_today();
    $feed      = tb_home_feed(6);
    $otd       = tb_home_on_this_day(3);
    $liked     = tb_home_most_liked(6);
    $spot      = tb_home_spotlight();
    $logged_in = is_user_logged_in();
    $can_write = $logged_in && current_user_can('edit_posts');

    $join_card = '';
    if (!$logged_in) {
        $can_join = (bool) get_option('users_can_register');
        ob_start(); ?>
              <div class="tb-join">
                <span class="tb-label">మీరూ రాయవచ్చు</span>
                <strong class="tb-join-title tb-serif">మీ రచనకూ ఇక్కడ చోటుంది</strong>
                <p>కథ, కవిత, వ్యాసం, సామెత, మీ ఇంటి ముగ్గు — ఏదైనా పంచుకోండి.<?php if ($can_join) : ?> ఉచిత ఖాతాతో రాసుకోండి, మీ రచనలన్నీ ఒకే చోట చూసుకోండి.<?php endif; ?></p>
                <p class="tb-join-note">మా బృందం ప్రతి రచనను చదివి, ఎంపికైనవాటిని మీ పేరుతోనే ప్రచురిస్తుంది.</p>
                <div class="tb-join-acts">
                  <?php if ($can_join) : ?>
                    <a class="tb-btn" href="<?php echo esc_url(wp_registration_url()); ?>">సభ్యులుగా చేరండి</a>
                    <a class="tb-join-alt" href="<?php echo esc_url($submit); ?>">ఖాతా లేకుండా పంపండి</a>
                  <?php else : ?>
                    <a class="tb-btn" href="<?php echo esc_url($submit); ?>"><?php echo tb_home_icon('pen'); ?>రచన పంపండి</a>
                  <?php endif; ?>
                </div>
              </div>
        <?php $join_card = ob_get_clean();
    }

    $side_card = $join_card; // visitors: on phones this copy is hidden and the in-feed one shows instead
    if ($side_card === '' && $can_write) {
        $staff = current_user_can('publish_posts');
        $pq = new WP_Query(array(
            'post_type' => 'post', 'post_status' => 'pending', 'fields' => 'ids', 'posts_per_page' => 1,
            'author' => $staff ? '' : get_current_user_id(),
        ));
        $pending = (int) $pq->found_posts;
        ob_start(); ?>
              <div class="tb-join">
                <span class="tb-label"><?php echo $staff ? 'నిర్వహణ' : 'మీ రచనలు'; ?></span>
                <strong class="tb-join-title tb-serif">ఈ రోజు ఏం రాస్తున్నారు?</strong>
                <p><?php if ($staff) : ?>
                  <?php echo $pending ? 'సమీక్ష కోసం <strong>' . $pending . '</strong> రచనలు వేచి ఉన్నాయి.' : 'సమీక్షకు ఏ రచనలూ వేచి లేవు.'; ?>
                <?php else : ?>
                  <?php echo $pending ? 'మీ <strong>' . $pending . '</strong> రచనలు సమీక్షలో ఉన్నాయి.' : 'కొత్త రచన మొదలుపెట్టండి — సమీక్ష తర్వాత మీ పేరుతో ఇక్కడ కనిపిస్తుంది.'; ?>
                <?php endif; ?></p>
                <div class="tb-join-acts">
                  <a class="tb-btn" href="<?php echo esc_url(admin_url('post-new.php')); ?>"><?php echo tb_home_icon('pen'); ?>కొత్త రచన</a>
                  <?php if ($staff && $pending) : ?>
                    <a class="tb-join-alt" href="<?php echo esc_url(admin_url('edit.php?post_status=pending&post_type=post')); ?>">సమీక్షించండి</a>
                  <?php else : ?>
                    <a class="tb-join-alt" href="<?php echo esc_url(admin_url('edit.php')); ?>">నా రచనలు</a>
                  <?php endif; ?>
                </div>
              </div>
        <?php $side_card = ob_get_clean();
    }

    tb_pc_cache_until_midnight(wp_timezone_string()); // date, panchangam and daily picks change at midnight
    ob_start();
    echo tb_home_assets();
    ?>
    <div class="tb-home">

      <?php echo tb_home_header_html(); ?>

      <main class="tb-wrap tb-main">
        <h1 class="tb-sr-only"><?php echo esc_html(get_bloginfo('name')); ?></h1>

        <!-- today + search -->
        <section class="tb-today">
          <?php $pc = tb_panchang(); ?>
          <a class="tb-today-date" href="<?php echo esc_url(tb_pc_url(array())); ?>">
            <span class="tb-label"><?php echo esc_html($pc['samvatsara']); ?> నామ సంవత్సరం</span>
            <strong class="tb-serif"><?php echo esc_html($pc['short']); ?></strong>
            <span class="tb-today-sub"><?php echo esc_html(tb_home_te_date()); ?> · <?php echo esc_html($pc['nakshatra']); ?> నక్షత్రం · <u>పూర్తి పంచాంగం →</u></span>
          </a>
          <div class="tb-today-tools">
          <form class="tb-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <?php echo tb_home_icon('search', 18); ?>
            <label for="tb-q" class="tb-sr-only">వెతకండి</label>
            <input id="tb-q" type="search" name="s" placeholder="సామెత, పద్యం, మహనీయుల పేరు వెతకండి…" value="<?php echo esc_attr(get_search_query()); ?>">
            <button type="submit">వెతుకు</button>
          </form>
          <a class="tb-chip" href="<?php echo esc_url(home_url('/?tb_random=1')); ?>" title="యాదృచ్ఛికంగా ఒకటి" aria-label="యాదృచ్ఛికంగా ఒకటి"><?php echo tb_home_icon('shuffle'); ?><span class="tb-chip-t">యాదృచ్ఛికంగా ఒకటి</span></a>
          </div>
        </section>

        <?php if ($occ) : list($o, $upcoming) = $occ; ?>
        <section class="tb-occasion">
          <?php echo tb_home_icon('kolam', 40); ?>
          <div>
            <strong class="tb-serif"><?php echo esc_html($upcoming ? tb_home_te_md($o[0]) . ' నుండి — ' . $o[2] : $o[2]); ?></strong>
            <p><?php echo esc_html($o[3]); ?></p>
          </div>
          <a class="tb-btn" href="<?php echo esc_url(home_url($o[4])); ?>"><?php echo esc_html($o[5]); ?></a>
        </section>
        <?php endif; ?>

        <section class="tb-now<?php echo $side_card === '' ? ' tb-now-solo' : ''; ?>">
          <div class="tb-now-main">
            <div class="tb-head">
              <h2 class="tb-h">ఇప్పుడు తెలుగుబిడ్డలో</h2>
              <span class="tb-head-note">సభ్యుల తాజా రచనలు, వ్యాఖ్యలు</span>
            </div>
            <?php if ($feed) : ?>
              <div class="tb-feed">
                <?php foreach ($feed as $i => $it) :
                    if ($i === 2 && $join_card !== '') { echo str_replace('class="tb-join"', 'class="tb-join tb-join-feed"', $join_card); }
                    $who  = $it['who'] !== '' ? $it['who'] : 'అతిథి';
                    $init = function_exists('mb_substr') ? mb_substr($who, 0, 1) : substr($who, 0, 1);
                ?>
                  <article class="tb-feed-item">
                    <span class="tb-av" style="background:hsl(<?php echo (int) tb_home_avatar_hue($who); ?>,38%,38%)" aria-hidden="true"><?php echo esc_html($init); ?></span>
                    <div class="tb-feed-body">
                      <div class="tb-feed-meta">
                        <strong><?php echo esc_html($who); ?></strong>
                        <span><?php echo $it['kind'] === 'post' ? 'కొత్త రచన' : 'వ్యాఖ్యానించారు'; ?></span>
                        <?php if ($it['cat'] !== '') : ?><span class="tb-badge"><?php echo esc_html($it['cat']); ?></span><?php endif; ?>
                        <time datetime="<?php echo esc_attr(gmdate('c', $it['time'])); ?>" data-rel><?php echo esc_html(tb_home_te_short_date($it['time'] + $offset)); ?></time>
                        <span class="tb-new">కొత్త</span>
                      </div>
                      <a class="tb-feed-title tb-serif" href="<?php echo esc_url($it['link']); ?>"><?php echo $it['kind'] === 'comment' ? '↳ ' : ''; ?><?php echo esc_html($it['title']); ?></a>
                      <?php if ($it['text'] !== '' && $it['text'] !== $it['title']) : ?>
                        <p class="tb-feed-text"><?php echo esc_html($it['text']); ?></p>
                      <?php endif; ?>
                    </div>
                    <?php if ($it['img'] !== '') : ?>
                      <a class="tb-feed-thumb" href="<?php echo esc_url($it['link']); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url(tb_img($it['img'], 240)); ?>" alt="" loading="lazy"></a>
                    <?php endif; ?>
                  </article>
                <?php endforeach;
                if (count($feed) <= 2 && $join_card !== '') { echo str_replace('class="tb-join"', 'class="tb-join tb-join-feed"', $join_card); } ?>
                <?php if ($logged_in) : ?><a class="tb-feed-cta" href="<?php echo esc_url($submit); ?>">మీరూ రాయండి — మీ రచన మీ పేరుతో ఇక్కడ కనిపిస్తుంది →</a><?php endif; ?>
              </div>
            <?php else : ?>
              <div class="tb-feed-empty">
                <strong class="tb-serif">ఇక్కడ సభ్యుల తాజా రచనలు, వ్యాఖ్యలు కనిపిస్తాయి</strong>
                <p>మీకు తెలిసిన సామెత, పద్యం, జాతీయం లేదా ముగ్గు ఫొటో పంపండి — మొదటివారు మీరే కండి!</p>
                <a class="tb-btn" href="<?php echo esc_url($submit); ?>"><?php echo tb_home_icon('pen'); ?>రచన అందించండి</a>
              </div>
            <?php endif; ?>
          </div>

          <?php if ($side_card !== '') : ?>
          <aside class="tb-now-side<?php echo $join_card !== '' ? ' tb-join-side' : ''; ?>">
            <?php echo $side_card; ?>
          </aside>
          <?php endif; ?>
        </section>

        <section class="tb-section tb-picks-wrap" aria-label="నేటి విశేషాలు">
          <div class="tb-head">
            <h2 class="tb-h">నేటి విశేషాలు</h2>
            <span class="tb-head-note">రోజూ మారుతాయి</span>
          </div>
          <div class="tb-picks">
            <?php foreach (tb_home_daily() as $d) :
                list($slug, $heading, $doff, $show_body) = $d;
                $post = tb_home_daily_pick($slug, $doff);
                if (!$post) { continue; }
                $url = get_permalink($post);
                if ($slug === 'samethalu') :
                    $wa = 'https://api.whatsapp.com/send?text=' . rawurlencode($post->post_title . ' — ' . $url);
            ?>
              <div class="tb-proverb">
                <span class="tb-label"><?php echo esc_html($heading); ?></span>
                <a class="tb-proverb-text tb-serif" href="<?php echo esc_url($url); ?>"><?php echo esc_html($post->post_title); ?></a>
                <div class="tb-proverb-acts">
                  <a href="<?php echo esc_url($wa); ?>" target="_blank" rel="noopener nofollow"><?php echo tb_home_icon('share', 15); ?>వాట్సాప్‌లో పంపండి</a>
                  <a href="<?php echo esc_url($url); ?>"><?php echo tb_home_icon('heart', 15); ?>నచ్చితే మెచ్చుకోండి</a>
                </div>
              </div>
            <?php else : ?>
              <a class="tb-card" href="<?php echo esc_url($url); ?>">
                <span class="tb-label"><?php echo esc_html($heading); ?></span>
                <span class="tb-card-title tb-serif"><?php echo esc_html($post->post_title); ?></span>
                <?php if ($show_body) : ?>
                  <span class="tb-card-text<?php echo $slug === 'padyalu' ? ' tb-verse' : ''; ?>"><?php echo esc_html($slug === 'padyalu' ? tb_home_poem_lines($post, 2) : tb_home_snippet($post, 110)); ?></span>
                <?php endif; ?>
              </a>
            <?php endif; endforeach; ?>

            <?php if ($otd) : ?>
              <div class="tb-otd">
                <span class="tb-label"><?php echo tb_home_icon('calendar', 15); ?>ఈ రోజు, గతంలో</span>
                <ul>
                  <?php foreach ($otd as $p) : ?>
                    <li><a href="<?php echo esc_url(get_permalink($p)); ?>"><span class="tb-otd-year"><?php echo esc_html(get_the_date('Y', $p)); ?></span><span><?php echo esc_html($p->post_title); ?></span></a></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endif; ?>
          </div>
        </section>

        <?php if ($liked) : ?>
        <section class="tb-section tb-reveal">
          <div class="tb-head"><h2 class="tb-h">పాఠకులు మెచ్చినవి</h2></div>
          <div class="tb-liked">
            <?php foreach ($liked as $p) : $cat = tb_home_post_cat($p); ?>
              <a href="<?php echo esc_url(get_permalink($p)); ?>">
                <?php if ($cat) : ?><span class="tb-badge"><?php echo esc_html($cat->name); ?></span><?php endif; ?>
                <span class="tb-liked-title"><?php echo esc_html($p->post_title); ?></span>
                <span class="tb-liked-n"><?php echo tb_home_icon('heart', 14); ?><?php echo esc_html(number_format_i18n((int) get_post_meta($p->ID, '_tb_likes', true))); ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>

        <section class="tb-section tb-reveal">
          <div class="tb-head">
            <h2 class="tb-h">విభాగాలు</h2>
            <span class="tb-head-note">ప్రతి రోజూ కొత్త ఎంపికలు</span>
          </div>
          <div class="tb-tiles">
            <?php $salt = 0; foreach (array_keys(tb_home_categories()) as $slug) :
                if ($slug === 'muggulu') { continue; } // has its own gallery below
                $term = get_term_by('slug', $slug, 'category');
                if (!$term || (int) $term->count < 3) { continue; }
                $picks = tb_home_daily_slice($term, 3, 7 + $salt++ * 13);
            ?>
              <div class="tb-tile">
                <a class="tb-tile-head" href="<?php echo esc_url(get_term_link($term)); ?>">
                  <span class="tb-tile-name tb-serif"><?php echo esc_html($term->name); ?></span>
                  <span class="tb-tile-count"><?php echo esc_html(number_format_i18n($term->count)); ?> రచనలు →</span>
                </a>
                <ul>
                  <?php foreach ($picks as $p) : ?>
                    <li><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html($p->post_title); ?></a></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endforeach; ?>
          </div>
        </section>

        <?php if ($spot) : $search = home_url('/?s=' . rawurlencode($spot[1])); ?>
        <section class="tb-section tb-reveal">
          <div class="tb-spot">
            <img src="<?php echo esc_url(tb_home_pimg($spot[0])); ?>" alt="<?php echo esc_attr($spot[1]); ?>" loading="lazy">
            <div class="tb-spot-body">
              <span class="tb-label">నేటి మహనీయులు</span>
              <div class="tb-spot-name tb-serif"><?php echo esc_html($spot[1]); ?></div>
              <?php if (!empty($spot[2])) : ?><div class="tb-spot-years"><?php echo esc_html($spot[2]); ?></div><?php endif; ?>
              <p><?php echo esc_html($spot[3]); ?></p>
              <a href="<?php echo esc_url($search); ?>">సంబంధిత రచనలు →</a>
            </div>
          </div>
        </section>
        <?php endif; ?>

        <?php $gallery = tb_home_gallery(5); if ($gallery) :
            $mterm = get_term_by('slug', 'muggulu', 'category'); ?>
        <section class="tb-section tb-reveal">
          <div class="tb-head">
            <h2 class="tb-h">ముగ్గుల చిత్రమాలిక</h2>
            <?php if ($mterm) : ?><a href="<?php echo esc_url(get_term_link($mterm)); ?>" style="font-weight:600;font-size:15px">అన్నీ చూడండి →</a><?php endif; ?>
          </div>
          <div class="tb-gallery">
            <?php foreach ($gallery as $g) : ?>
              <a href="<?php echo esc_url($g['link']); ?>"><img src="<?php echo esc_url(tb_img($g['img'], 480)); ?>" alt="<?php echo esc_attr($g['title']); ?>" loading="lazy"></a>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>

        <section class="tb-band tb-reveal">
          <div>
            <div class="tb-band-title tb-serif">మీకు తెలిసిన సామెత ఇక్కడ లేదా?</div>
            <p><?php echo esc_html(tb_home_collection_line()); ?> — మీ రచనతో ఈ సేకరణ మరింత పెరుగుతుంది.</p>
          </div>
          <div class="tb-band-acts">
            <?php if ($can_write) : ?>
              <a class="tb-btn-gold" href="<?php echo esc_url(admin_url('post-new.php')); ?>">కొత్త రచన రాయండి</a>
            <?php elseif (!$logged_in && get_option('users_can_register')) : ?>
              <a class="tb-btn-gold" href="<?php echo esc_url(wp_registration_url()); ?>">ఖాతా తెరవండి</a>
              <a class="tb-btn-line" href="<?php echo esc_url($submit); ?>">ఖాతా లేకుండా పంపండి</a>
            <?php else : ?>
              <a class="tb-btn-gold" href="<?php echo esc_url($submit); ?>">రచన అందించండి</a>
            <?php endif; ?>
          </div>
        </section>

        <?php $top = function_exists('tb_collab_top_contributors') ? tb_collab_top_contributors(8) : array();
        if ($top) : ?>
        <section class="tb-section tb-reveal">
          <div class="tb-head">
            <h2 class="tb-h">మా సభ్యులు</h2>
            <a href="<?php echo esc_url(home_url('/contributors-telugubidda/')); ?>" style="font-weight:600;font-size:15px">అందరినీ చూడండి →</a>
          </div>
          <div class="tb-contribs">
            <?php foreach ($top as $c) : $init = function_exists('mb_substr') ? mb_substr($c->name, 0, 1) : substr($c->name, 0, 1); ?>
              <div class="tb-contrib">
                <span class="tb-av" style="background:hsl(<?php echo (int) tb_home_avatar_hue($c->name); ?>,38%,38%)" aria-hidden="true"><?php echo esc_html($init); ?></span>
                <span class="tb-contrib-name"><?php echo esc_html($c->name); ?></span>
                <span class="tb-contrib-cnt"><?php echo esc_html(number_format_i18n($c->cnt)); ?> రచనలు</span>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
        <?php endif; ?>

      </main>
    </div>
    <?php
    echo tb_home_scripts();
    return ob_get_clean();
}

/** "726 సామెతలు, 194 పద్యాలు, 144 జాతీయాలు" from the live category counts. */
function tb_home_collection_line() {
    $parts = array();
    foreach (array('samethalu' => 'సామెతలు', 'padyalu' => 'పద్యాలు', 'jatheeyalu' => 'జాతీయాలు') as $slug => $label) {
        $t = get_term_by('slug', $slug, 'category');
        if ($t && $t->count) {
            $parts[] = number_format_i18n($t->count) . ' ' . $label;
        }
    }
    return $parts ? implode(', ', $parts) : 'వందలాది సామెతలు, పద్యాలు, జాతీయాలు';
}
add_shortcode('telugubidda_home', 'tb_home_shortcode');

/* --------------------------------------------------- activation: page + menu */

register_activation_hook(__FILE__, 'tb_home_activate');
function tb_home_activate() {

    // 1) Homepage page holding the shortcode.
    $page = get_page_by_path('home-telugubidda');
    if (!$page) {
        $page_id = wp_insert_post(array(
            'post_title'   => 'హోమ్',
            'post_name'    => 'home-telugubidda',
            'post_content' => '[telugubidda_home]',
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ));
    } else {
        $page_id = $page->ID;
    }

    // Make it the front page — only if the site is still on the default setting.
    if ($page_id && !is_wp_error($page_id) && get_option('show_on_front') !== 'page') {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $page_id);
    }

    // 2) Navigation menu from the content categories.
    $menu_name = 'Telugu Bidda Menu';
    if (!wp_get_nav_menu_object($menu_name)) {
        $menu_id = wp_create_nav_menu($menu_name);
        if (!is_wp_error($menu_id)) {
            wp_update_nav_menu_item($menu_id, 0, array(
                'menu-item-title'  => 'హోమ్',
                'menu-item-url'    => home_url('/'),
                'menu-item-status' => 'publish',
            ));
            foreach (array_keys(tb_home_categories()) as $slug) {
                $term = get_term_by('slug', $slug, 'category');
                if ($term && (int) $term->count > 0) {
                    wp_update_nav_menu_item($menu_id, 0, array(
                        'menu-item-title'     => $term->name,
                        'menu-item-object'    => 'category',
                        'menu-item-object-id' => $term->term_id,
                        'menu-item-type'      => 'taxonomy',
                        'menu-item-status'    => 'publish',
                    ));
                }
            }
            $registered = get_registered_nav_menus();
            if (!empty($registered)) {
                $locations = get_theme_mod('nav_menu_locations');
                if (!is_array($locations)) {
                    $locations = array();
                }
                $loc = array_key_first($registered);
                if (empty($locations[$loc])) {
                    $locations[$loc] = $menu_id;
                    set_theme_mod('nav_menu_locations', $locations);
                }
            }
        }
    }

    // 3) Brand the site with the తెలుగు బిడ్డ logo + favicon (once).
    tb_home_install_branding();
}

/**
 * Sideload the bundled logo + favicon into the Media Library and set them as
 * the site icon (favicon) and, where the theme supports it, the site logo.
 * Runs once; safe to call again (guarded by an option).
 */
function tb_home_install_branding() {
    if (get_option('tb_home_branding_done')) {
        return;
    }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    $dir = plugin_dir_path(__FILE__) . 'assets/';

    // Favicon / site icon (WordPress prefers a square >= 512, but accepts any).
    if (!get_option('site_icon') && file_exists($dir . 'l16.png')) {
        $icon = tb_home_sideload($dir . 'l16.png', 'telugubidda-favicon.png');
        if ($icon) {
            update_option('site_icon', $icon);
        }
    }
    // Custom logo (only if the active theme supports it).
    if (current_theme_supports('custom-logo') && !get_theme_mod('custom_logo') && file_exists($dir . 'logo1_0.png')) {
        $logo = tb_home_sideload($dir . 'logo1_0.png', 'telugubidda-logo.png');
        if ($logo) {
            set_theme_mod('custom_logo', $logo);
        }
    }
    update_option('tb_home_branding_done', 1);
}

/** Copy a local file into the uploads dir as an attachment; return attachment ID or 0. */
function tb_home_sideload($path, $name) {
    $tmp = wp_tempnam($name);
    if (!$tmp || !@copy($path, $tmp)) {
        return 0;
    }
    $file = array('name' => $name, 'tmp_name' => $tmp);
    $id = media_handle_sideload($file, 0);
    if (is_wp_error($id)) {
        @unlink($tmp);
        return 0;
    }
    return (int) $id;
}

// The activity feed shows approved comments: refresh it when one appears or changes.
add_action('wp_insert_comment', 'tb_home_flush_feed');
add_action('transition_comment_status', 'tb_home_flush_feed');
add_action('edit_comment', 'tb_home_flush_feed');
add_action('deleted_comment', 'tb_home_flush_feed');
function tb_home_flush_feed() {
    delete_transient('tb_feed');
}

// Refresh cached slides/ID lists when posts change.
add_action('init', function () {
    if (!wp_next_scheduled('tb_home_midnight')) {
        $tz   = wp_timezone();
        $next = new DateTime('tomorrow 00:01', $tz);
        wp_schedule_event($next->getTimestamp(), 'daily', 'tb_home_midnight');
    }
});
add_action('tb_home_midnight', function () {
    do_action('litespeed_purge_url', home_url('/')); // LiteSpeed Cache: drop yesterday's homepage
});
register_deactivation_hook(__FILE__, function () {
    wp_clear_scheduled_hook('tb_home_midnight');
});

add_action('save_post', 'tb_home_flush_cache');
function tb_home_flush_cache() {
    delete_transient('tb_slides');
    delete_transient('tb_feed');
    delete_transient('tb_liked');
    foreach (tb_home_categories() as $slug => $emoji) {
        $term = get_term_by('slug', $slug, 'category');
        if ($term) {
            delete_transient('tb_ids_' . $term->term_id);
            delete_transient('tb_letters_' . $term->term_id);
        }
    }
}
