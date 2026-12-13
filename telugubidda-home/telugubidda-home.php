<?php
/**
 * Plugin Name: Telugu Bidda Home
 * Description: Engaging homepage for telugubidda.in — a "Telugu personalities in history" showcase carousel with brief bios, daily-changing proverb/poem/idiom, animated counters, ముగ్గులు gallery, category navigation, search, a "surprise me" button, plus a contribute call-to-action and community/contributor sections. Provides [telugubidda_home]; on activation it builds the homepage + nav menu automatically.
 * Version: 5.0
 * Author: telugubidda.in migration
 */

if (!defined('ABSPATH')) {
    exit; // no direct access
}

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

/** Plain-text snippet of a post body. */
function tb_home_snippet($post, $len = 150) {
    $txt = trim(wp_strip_all_tags($post->post_content));
    $txt = preg_replace('/\s+/u', ' ', $txt);
    if (function_exists('mb_strlen') && mb_strlen($txt) > $len) {
        $txt = mb_substr($txt, 0, $len) . '…';
    }
    return $txt;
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

/** Slides for the hero carousel (image + caption), cached 12h. */
function tb_home_slides($limit = 12) {
    $cached = get_transient('tb_slides');
    if ($cached !== false) {
        return $cached;
    }
    $slides = array();
    $posts  = get_posts(array(
        'category_name' => 'slider',
        'post_status'   => array('publish', 'draft'),
        'numberposts'   => $limit,
        'orderby'       => 'rand',
    ));
    // fall back to muggulu photos if there are no slider images
    if (!$posts) {
        $posts = get_posts(array(
            'category_name' => 'muggulu',
            'numberposts'   => $limit,
            'orderby'       => 'rand',
        ));
    }
    foreach ($posts as $p) {
        $img = tb_home_first_image($p);
        if ($img) {
            $slides[] = array('img' => $img, 'title' => $p->post_title, 'id' => $p->ID);
        }
    }
    set_transient('tb_slides', $slides, 12 * HOUR_IN_SECONDS);
    return $slides;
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

/* --------------------------------------------------------- "surprise me" */

add_action('template_redirect', 'tb_home_random_redirect');
function tb_home_random_redirect() {
    if (empty($_GET['tb_random'])) {
        return;
    }
    $ids = get_posts(array(
        'numberposts' => 1,
        'post_status' => 'publish',
        'orderby'     => 'rand',
        'fields'      => 'ids',
    ));
    if (!empty($ids)) {
        wp_safe_redirect(get_permalink($ids[0]));
        exit;
    }
}

/* --------------------------------------------------------------- assets */

function tb_home_assets() {
    static $done = false;
    if ($done) {
        return '';
    }
    $done = true;

    $css = '
.tb-home{--maroon:#b22222;--maroon-d:#8f1b1b;--gold:#e0a80f;--gold-bright:#f2c21a;--cream:#ffffff;--panel:#f7f6f3;--border:#e7e3da;--ink:#2b2b2b;--muted:#6b6b6b;font-family:"Noto Sans Telugu",system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink);max-width:1120px;margin:0 auto;padding:0 16px 64px;background:#fff}
.tb-home *{box-sizing:border-box}
.tb-home a{text-decoration:none}
.tb-sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.tb-home h2.tb-h{font-size:1.55rem;color:var(--maroon);margin:0 0 20px;display:flex;align-items:center;gap:10px}
.tb-home h2.tb-h:after{content:"";flex:1;height:2px;background:linear-gradient(90deg,var(--gold-bright),transparent)}
.tb-section{margin-top:52px}

/* slim brand top bar */
.tb-topbar{display:flex;align-items:center;gap:14px;flex-wrap:wrap;padding:12px 2px 14px;border-bottom:1px solid var(--border)}
.tb-brand{display:flex;align-items:center;gap:12px}
.tb-brand img{height:90px;width:auto;display:block}
.tb-brand-name{font-size:1.6rem;font-weight:700;color:var(--maroon);line-height:1.1}
.tb-topnav{margin-left:auto}
.tb-topnav ul{display:flex;flex-wrap:wrap;gap:4px;list-style:none;margin:0;padding:0}
.tb-topnav a{color:#444;font-weight:600;font-size:.98rem;padding:7px 12px;border-radius:8px;display:block}
.tb-topnav a:hover,.tb-topnav .current-menu-item>a{color:var(--maroon);background:#f7efef}

/* hero (clean/light) */
.tb-hero{position:relative;border-radius:18px;overflow:hidden;text-align:center;background:#faf8f4;border:1px solid var(--border);margin-top:22px}
.tb-hero:before{content:"";position:absolute;left:0;right:0;top:0;height:4px;background:linear-gradient(90deg,var(--maroon),var(--gold-bright) 50%,var(--maroon))}
.tb-hero-inner{position:relative;z-index:2;padding:38px 22px 44px}
.tb-hero-logo{width:100px;height:auto;display:block;margin:0 auto 14px}
.tb-hero-inner h1{font-size:2.4rem;line-height:1.15;margin:0 0 8px;color:var(--maroon);overflow-wrap:break-word;word-break:break-word}
.tb-hero-inner .tb-tagline{font-size:1.1rem;color:#5a5a5a;margin:0 auto 22px;max-width:640px}
.tb-search{display:flex;max-width:440px;margin:0 auto}
.tb-search input{flex:1;min-width:0;padding:11px 16px;border:1px solid var(--border);border-right:none;border-radius:999px 0 0 999px;font-size:.98rem;font-family:inherit;outline:none;background:#fff}
.tb-search input:focus{border-color:var(--maroon)}
.tb-search button{padding:11px 22px;border:none;background:var(--maroon);color:#fff;font-weight:700;border-radius:0 999px 999px 0;cursor:pointer;font-family:inherit;font-size:.98rem}
.tb-search button:hover{background:var(--maroon-d)}
.tb-hero-cta{margin-top:16px}
.tb-hero-cta a{display:inline-block;color:var(--maroon);border:1.5px solid var(--maroon);padding:9px 20px;border-radius:999px;font-size:.95rem;font-weight:600}
.tb-hero-cta a:hover{background:var(--maroon);color:#fff}

/* personalities showcase carousel */
.tb-pcar{position:relative}
.tb-pslides{position:relative;min-height:392px}
.tb-pslide{position:absolute;inset:0;opacity:0;transition:opacity .6s ease;display:flex;gap:28px;align-items:center;background:#fff;border:1px solid var(--border);border-radius:16px;padding:26px;box-shadow:0 1px 4px rgba(0,0,0,.05);pointer-events:none}
.tb-pslide.is-active{opacity:1;pointer-events:auto}
.tb-pportrait{flex:0 0 260px;display:block;border-radius:12px;overflow:hidden;border:3px solid var(--gold-bright);background:#f3ead9;aspect-ratio:4/5}
.tb-pportrait img{width:100%;height:100%;object-fit:cover;object-position:top center;display:block}
.tb-pbio{flex:1;text-align:left}
.tb-pname{font-size:1.85rem;font-weight:700;color:var(--maroon);line-height:1.22}
.tb-pyears{display:inline-block;background:#f7efdb;color:#8a6a12;font-weight:700;font-size:.9rem;padding:3px 12px;border-radius:999px;margin:9px 0 13px}
.tb-ptext{font-size:1.12rem;line-height:1.72;color:#3a3a3a;margin:0 0 16px}
.tb-pmore{color:var(--maroon);font-weight:600;font-size:.98rem}
.tb-pmore:hover{text-decoration:underline}
.tb-pcar .tb-arrow{position:absolute;top:50%;transform:translateY(-50%);z-index:3;background:var(--maroon);color:#fff;border:none;width:42px;height:42px;border-radius:50%;font-size:1.4rem;cursor:pointer;line-height:1;box-shadow:0 2px 6px rgba(0,0,0,.18)}
.tb-pcar .tb-arrow:hover{background:var(--maroon-d)}
.tb-pcar .tb-prev{left:-8px}.tb-pcar .tb-next{right:-8px}
.tb-dots{display:flex;flex-wrap:wrap;gap:7px;justify-content:center;margin-top:16px}
.tb-dot{width:9px;height:9px;border-radius:50%;border:none;background:#dcd3c2;cursor:pointer;padding:0}
.tb-dot.is-active{background:var(--maroon);transform:scale(1.3)}
@media(max-width:640px){
  .tb-pslide{flex-direction:column;text-align:center;gap:16px;padding:20px}
  .tb-pportrait{flex:0 0 auto;width:190px}
  .tb-pbio{text-align:center}
  .tb-pslides{min-height:540px}
  .tb-pname{font-size:1.5rem}
  .tb-pcar .tb-prev{left:0}.tb-pcar .tb-next{right:0}
  .tb-pcar .tb-arrow{width:38px;height:38px}
}

/* stat counters */
.tb-stats{display:flex;flex-wrap:wrap;gap:14px;margin-top:30px;justify-content:center}
.tb-stat{flex:1 1 130px;max-width:190px;background:#fff;border:1px solid var(--border);border-radius:12px;padding:18px 10px;text-align:center}
.tb-stat-num{font-size:2rem;font-weight:700;color:var(--maroon);line-height:1}
.tb-stat-lbl{font-size:.92rem;color:var(--muted);margin-top:5px}

/* daily picks */
.tb-daily{display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px}
.tb-daily-card{position:relative;background:#fff;border:1px solid var(--border);border-left:4px solid var(--gold-bright);border-radius:12px;padding:22px 22px 20px;display:flex;flex-direction:column}
.tb-daily-tag{font-size:.8rem;font-weight:700;letter-spacing:.5px;color:#a07a0a;text-transform:uppercase}
.tb-daily-title{font-size:1.3rem;font-weight:700;color:var(--maroon);margin:8px 0 10px;line-height:1.45}
.tb-daily-body{color:#4a4a4a;font-size:1rem;line-height:1.6;flex:1}
.tb-daily-card .tb-more{margin-top:14px}

/* category tiles */
.tb-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:20px}
.tb-card{background:#fff;border:1px solid var(--border);border-radius:14px;padding:22px;display:flex;flex-direction:column;transition:border-color .18s,box-shadow .18s}
.tb-card:hover{border-color:#e0b3b3;box-shadow:0 4px 14px rgba(0,0,0,.06)}
.tb-card-head{display:flex;align-items:center;gap:11px;border-bottom:1px solid var(--border);padding-bottom:13px;margin-bottom:14px}
.tb-emoji{font-size:1.7rem;line-height:1}
.tb-card-title{font-size:1.3rem;font-weight:700;flex:1;color:var(--maroon)}
.tb-count{background:#f7efdb;color:#8a6a12;font-size:.8rem;font-weight:700;padding:3px 11px;border-radius:999px;white-space:nowrap}
.tb-list{list-style:none;margin:0 0 16px;padding:0;flex:1}
.tb-list li{padding:7px 0;border-bottom:1px dashed var(--border)}
.tb-list li:last-child{border-bottom:none}
.tb-list a{color:#3a3a3a;font-size:1.02rem;line-height:1.55}
.tb-list a:hover{color:var(--maroon)}
.tb-thumbs{display:grid;grid-template-columns:repeat(3,1fr);gap:7px;margin-bottom:16px;flex:1}
.tb-thumbs img{width:100%;aspect-ratio:1/1;object-fit:cover;border-radius:9px;display:block}
.tb-more{margin-top:auto;align-self:flex-start;color:var(--maroon);font-weight:600;font-size:.98rem}
.tb-more:hover{text-decoration:underline}

/* muggulu gallery */
.tb-gallery{display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:12px}
.tb-gallery a{position:relative;display:block;border-radius:10px;overflow:hidden;aspect-ratio:1/1;border:1px solid var(--border)}
.tb-gallery img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .3s}
.tb-gallery a:hover img{transform:scale(1.07)}
.tb-gallery span{position:absolute;left:0;right:0;bottom:0;background:linear-gradient(transparent,rgba(0,0,0,.7));color:#fff;font-size:.82rem;padding:16px 8px 7px;opacity:0;transition:opacity .2s}
.tb-gallery a:hover span{opacity:1}

/* recent + bands */
.tb-recent-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px}
.tb-recent-grid a{background:#fff;border:1px solid var(--border);border-radius:10px;padding:14px 16px;color:#3a3a3a;font-size:1rem;line-height:1.5;transition:border-color .15s,color .15s}
.tb-recent-grid a:hover{border-color:var(--maroon);color:var(--maroon)}
.tb-band{margin-top:52px;text-align:center;background:var(--panel);border:1px solid var(--border);color:var(--ink);border-radius:16px;padding:36px 22px}
.tb-band h3{margin:0 0 6px;font-size:1.5rem;color:var(--maroon)}
.tb-band p{margin:0 0 18px;color:#555}
.tb-band a{display:inline-block;background:var(--maroon);color:#fff;font-weight:700;padding:12px 28px;border-radius:999px;font-size:1.05rem}
.tb-band a:hover{background:var(--maroon-d)}
.tb-contribute{background:#fdf6e3;border-color:#efdca8}
.tb-contribute h3{color:var(--maroon)}
.tb-contribute p{color:#6a5a2a}
.tb-contribute a{background:var(--maroon);color:#fff}
.tb-contribute a:hover{background:var(--maroon-d)}
.tb-contribs{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px}
.tb-contrib{display:flex;align-items:center;gap:9px;background:#fff;border:1px solid var(--border);border-radius:12px;padding:11px 14px}
.tb-contrib-medal{font-size:1.2rem}
.tb-contrib-name{font-weight:700;color:var(--maroon);flex:1}
.tb-contrib-cnt{font-size:.8rem;color:#8a6a12;background:#f7efdb;padding:2px 9px;border-radius:999px}

/* reveal */
.tb-reveal{opacity:0;transform:translateY(18px);transition:opacity .6s ease,transform .6s ease}
.tb-reveal.is-in{opacity:1;transform:none}

@media(max-width:640px){
  .tb-hero-inner h1{font-size:2.1rem}
  .tb-hero-logo{width:84px}
  .tb-home h2.tb-h{font-size:1.35rem}
  .tb-brand img{height:64px}
  .tb-brand-name{font-size:1.2rem}
  .tb-topnav{margin-left:0;width:100%}
}
';

    return '<link rel="preconnect" href="https://fonts.googleapis.com">'
         . '<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Telugu:wght@400;600;700&display=swap" rel="stylesheet">'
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
  // personalities carousel
  var root=document.querySelector('.tb-pcar');
  if(root){
    var slides=root.querySelectorAll('.tb-pslide'),
        dots=root.querySelectorAll('.tb-dot'),
        i=0,timer;
    if(slides.length>1){
      var show=function(n){
        slides[i].classList.remove('is-active'); if(dots[i])dots[i].classList.remove('is-active');
        i=(n+slides.length)%slides.length;
        slides[i].classList.add('is-active'); if(dots[i])dots[i].classList.add('is-active');
      };
      var nx=function(){show(i+1);}, start=function(){timer=setInterval(nx,6000);}, stop=function(){clearInterval(timer);};
      var pn=root.querySelector('.tb-next'), pp=root.querySelector('.tb-prev');
      if(pn)pn.addEventListener('click',function(){stop();nx();start();});
      if(pp)pp.addEventListener('click',function(){stop();show(i-1);start();});
      Array.prototype.forEach.call(dots,function(d,idx){d.addEventListener('click',function(){stop();show(idx);start();});});
      root.addEventListener('mouseenter',stop); root.addEventListener('mouseleave',start);
      start();
    }
  }
  // animated counters
  var nums=document.querySelectorAll('.tb-stat-num');
  var run=function(el){
    var target=parseInt(el.getAttribute('data-count'),10)||0,cur=0,step=Math.max(1,Math.ceil(target/60));
    var t=setInterval(function(){cur+=step;if(cur>=target){cur=target;clearInterval(t);}el.textContent=cur.toLocaleString('en-IN');},20);
  };
  // reveal on scroll
  var reveals=document.querySelectorAll('.tb-reveal');
  if('IntersectionObserver' in window){
    var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('is-in');io.unobserve(e.target);}});},{threshold:.15});
    reveals.forEach(function(el){io.observe(el);});
    var io2=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){run(e.target);io2.unobserve(e.target);}});});
    nums.forEach(function(el){io2.observe(el);});
  } else {
    reveals.forEach(function(el){el.classList.add('is-in');});
    nums.forEach(run);
  }
})();
JS;

    return '<script>' . $js . '</script>';
}

/* --------------------------------------------------------- the shortcode */

function tb_home_shortcode() {
    $visual = array('muggulu');

    ob_start();
    echo tb_home_assets();
    ?>
    <div class="tb-home">

      <!-- SLIM BRAND TOP BAR -->
      <div class="tb-topbar">
        <a class="tb-brand" href="<?php echo esc_url(home_url('/')); ?>">
          <img src="<?php echo esc_url(tb_home_asset('logo1_0.png')); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>">
          <span class="tb-brand-name"><?php echo esc_html(get_bloginfo('name')); ?></span>
        </a>
        <?php if (wp_get_nav_menu_object('Telugu Bidda Menu')) : ?>
          <nav class="tb-topnav"><?php
            wp_nav_menu(array(
                'menu'        => 'Telugu Bidda Menu',
                'container'   => false,
                'depth'       => 1,
                'fallback_cb' => false,
                'echo'        => true,
            ));
          ?></nav>
        <?php endif; ?>
      </div>

      <!-- HERO: logo + title + search -->
      <section class="tb-hero">
        <div class="tb-hero-inner">
          <h1 class="tb-sr-only"><?php echo esc_html(get_bloginfo('name')); ?></h1>
          <?php if (get_bloginfo('description')) : ?>
            <p class="tb-tagline"><?php echo esc_html(get_bloginfo('description')); ?></p>
          <?php endif; ?>
          <form class="tb-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
            <input type="search" name="s" placeholder="వెతకండి… (సామెత, పద్యం, పేరు)" aria-label="Search" value="<?php echo esc_attr(get_search_query()); ?>">
            <button type="submit">వెతుకు</button>
          </form>
          <div class="tb-hero-cta">
            <a href="<?php echo esc_url(home_url('/?tb_random=1')); ?>">🎲 యాదృచ్ఛికంగా ఒకటి చూడండి</a>
          </div>
        </div>
      </section>

      <!-- TELUGU PERSONALITIES SHOWCASE CAROUSEL -->
      <?php $people = tb_home_personalities(); if ($people) : ?>
      <section class="tb-section tb-reveal">
        <h2 class="tb-h">🏛 చరిత్రలో తెలుగు మహనీయులు</h2>
        <div class="tb-pcar">
          <div class="tb-pslides">
            <?php foreach ($people as $n => $p) : $search = home_url('/?s=' . rawurlencode($p[1])); ?>
              <article class="tb-pslide<?php echo $n === 0 ? ' is-active' : ''; ?>">
                <a class="tb-pportrait" href="<?php echo esc_url($search); ?>">
                  <img src="<?php echo esc_url(tb_home_pimg($p[0])); ?>" alt="<?php echo esc_attr($p[1]); ?>" loading="lazy">
                </a>
                <div class="tb-pbio">
                  <div class="tb-pname"><?php echo esc_html($p[1]); ?></div>
                  <?php if (!empty($p[2])) : ?><div class="tb-pyears"><?php echo esc_html($p[2]); ?></div><?php endif; ?>
                  <p class="tb-ptext"><?php echo esc_html($p[3]); ?></p>
                  <a class="tb-pmore" href="<?php echo esc_url($search); ?>">సంబంధిత రచనలు చూడండి →</a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
          <?php if (count($people) > 1) : ?>
            <button class="tb-arrow tb-prev" aria-label="Previous">‹</button>
            <button class="tb-arrow tb-next" aria-label="Next">›</button>
            <div class="tb-dots">
              <?php foreach ($people as $n => $p) : ?>
                <button class="tb-dot<?php echo $n === 0 ? ' is-active' : ''; ?>" aria-label="<?php echo esc_attr($p[1]); ?>"></button>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </div>
      </section>
      <?php endif; ?>

      <!-- STAT COUNTERS -->
      <div class="tb-stats tb-reveal">
        <?php foreach (tb_home_categories() as $slug => $emoji) :
            $term = get_term_by('slug', $slug, 'category');
            if (!$term || (int) $term->count === 0) { continue; }
        ?>
          <div class="tb-stat">
            <div class="tb-stat-num" data-count="<?php echo (int) $term->count; ?>">0</div>
            <div class="tb-stat-lbl"><?php echo esc_html($term->name); ?></div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- DAILY PICKS -->
      <section class="tb-section tb-reveal">
        <h2 class="tb-h">✨ నేటి విశేషాలు</h2>
        <div class="tb-daily">
          <?php foreach (tb_home_daily() as $d) :
              list($slug, $heading, $offset, $show_body) = $d;
              $post = tb_home_daily_pick($slug, $offset);
              if (!$post) { continue; }
          ?>
            <article class="tb-daily-card">
              <span class="tb-daily-tag"><?php echo esc_html($heading); ?></span>
              <div class="tb-daily-title"><?php echo esc_html($post->post_title); ?></div>
              <?php if ($show_body) : ?>
                <div class="tb-daily-body"><?php echo esc_html(tb_home_snippet($post)); ?></div>
              <?php endif; ?>
              <a class="tb-more" href="<?php echo esc_url(get_permalink($post)); ?>">పూర్తిగా చదవండి →</a>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- CATEGORY TILES -->
      <section class="tb-section tb-reveal">
        <h2 class="tb-h">📚 విభాగాలు</h2>
        <div class="tb-grid">
          <?php foreach (tb_home_categories() as $slug => $emoji) :
              $term = get_term_by('slug', $slug, 'category');
              if (!$term || (int) $term->count === 0) { continue; }
              $link   = get_term_link($term);
              $is_vis = in_array($slug, $visual, true);
              $recent = get_posts(array('category' => $term->term_id, 'numberposts' => 6, 'post_status' => 'publish'));
          ?>
          <article class="tb-card">
            <a class="tb-card-head" href="<?php echo esc_url($link); ?>">
              <span class="tb-emoji"><?php echo $emoji; ?></span>
              <span class="tb-card-title"><?php echo esc_html($term->name); ?></span>
              <span class="tb-count"><?php echo esc_html(number_format_i18n($term->count)); ?></span>
            </a>
            <?php if ($is_vis) : ?>
              <div class="tb-thumbs">
                <?php foreach ($recent as $p) : $img = tb_home_first_image($p); if (!$img) { continue; } ?>
                  <a href="<?php echo esc_url(get_permalink($p)); ?>" title="<?php echo esc_attr($p->post_title); ?>">
                    <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($p->post_title); ?>" loading="lazy">
                  </a>
                <?php endforeach; ?>
              </div>
            <?php else : ?>
              <ul class="tb-list">
                <?php foreach ($recent as $p) : ?>
                  <li><a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html($p->post_title); ?></a></li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
            <a class="tb-more" href="<?php echo esc_url($link); ?>">అన్నీ చూడండి →</a>
          </article>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- MUGGULU GALLERY -->
      <?php $gallery = tb_home_gallery(8); if ($gallery) : ?>
      <section class="tb-section tb-reveal">
        <h2 class="tb-h">🎨 ముగ్గుల చిత్రమాలిక</h2>
        <div class="tb-gallery">
          <?php foreach ($gallery as $g) : ?>
            <a href="<?php echo esc_url($g['link']); ?>">
              <img src="<?php echo esc_url($g['img']); ?>" alt="<?php echo esc_attr($g['title']); ?>" loading="lazy">
              <span><?php echo esc_html($g['title']); ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <!-- RECENT POSTS -->
      <?php $latest = get_posts(array('numberposts' => 12, 'post_status' => 'publish')); if ($latest) : ?>
      <section class="tb-section tb-reveal">
        <h2 class="tb-h">🆕 ఇటీవలి టపాలు</h2>
        <div class="tb-recent-grid">
          <?php foreach ($latest as $p) : ?>
            <a href="<?php echo esc_url(get_permalink($p)); ?>"><?php echo esc_html($p->post_title); ?></a>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <!-- COMMUNITY ముగ్గులు (shown once members contribute) -->
      <?php
      $tb_cmug = get_posts(array('category_name' => 'muggulu', 'numberposts' => 8, 'post_status' => 'publish', 'meta_key' => '_tb_contributor', 'orderby' => 'date', 'order' => 'DESC'));
      if ($tb_cmug) : ?>
      <section class="tb-section tb-reveal">
        <h2 class="tb-h">🎨 సభ్యుల ముగ్గులు</h2>
        <div class="tb-gallery">
          <?php foreach ($tb_cmug as $p) : $img = tb_home_first_image($p); if (!$img) { continue; } ?>
            <a href="<?php echo esc_url(get_permalink($p)); ?>">
              <img src="<?php echo esc_url($img); ?>" alt="<?php echo esc_attr($p->post_title); ?>" loading="lazy">
              <span><?php echo esc_html(get_post_meta($p->ID, '_tb_contributor_name', true)); ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </section>
      <?php endif; ?>

      <!-- CONTRIBUTE CTA -->
      <section class="tb-band tb-contribute tb-reveal">
        <h3>✍ మీరూ రాయండి!</h3>
        <p>మీకు తెలిసిన సామెత, పద్యం, జాతీయం, వ్యాసం లేదా ముగ్గు ఫొటో పంచుకోండి — మీ పేరుతో ప్రచురిస్తాం.</p>
        <a href="<?php echo esc_url(home_url('/submit-telugubidda/')); ?>">✍ రచన అందించండి</a>
      </section>

      <!-- CONTRIBUTORS (shown once members contribute) -->
      <?php
      $tb_top = function_exists('tb_collab_top_contributors') ? tb_collab_top_contributors(6) : array();
      if ($tb_top) : ?>
      <section class="tb-section tb-reveal">
        <h2 class="tb-h">🙏 మా సభ్యులు</h2>
        <div class="tb-contribs">
          <?php foreach ($tb_top as $i => $c) : $medal = $i === 0 ? '🥇' : ($i === 1 ? '🥈' : ($i === 2 ? '🥉' : '✍')); ?>
            <div class="tb-contrib"><span class="tb-contrib-medal"><?php echo $medal; ?></span>
              <span class="tb-contrib-name"><?php echo esc_html($c->name); ?></span>
              <span class="tb-contrib-cnt"><?php echo esc_html(number_format_i18n($c->cnt)); ?></span></div>
          <?php endforeach; ?>
        </div>
        <p style="text-align:center;margin-top:16px"><a class="tb-more" href="<?php echo esc_url(home_url('/contributors-telugubidda/')); ?>">అందరినీ చూడండి →</a></p>
      </section>
      <?php endif; ?>

      <!-- SURPRISE BAND -->
      <section class="tb-band tb-reveal">
        <h3>ఏదైనా చదవాలనుందా?</h3>
        <p>మా సేకరణలో నుంచి యాదృచ్ఛికంగా ఒక సామెత, పద్యం లేదా వ్యాసం చదవండి.</p>
        <a href="<?php echo esc_url(home_url('/?tb_random=1')); ?>">🎲 యాదృచ్ఛికంగా చూపించు</a>
      </section>

    </div>
    <?php
    echo tb_home_scripts();
    return ob_get_clean();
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

// Refresh cached slides/ID lists when posts change.
add_action('save_post', 'tb_home_flush_cache');
function tb_home_flush_cache() {
    delete_transient('tb_slides');
    foreach (tb_home_categories() as $slug => $emoji) {
        $term = get_term_by('slug', $slug, 'category');
        if ($term) {
            delete_transient('tb_ids_' . $term->term_id);
        }
    }
}
