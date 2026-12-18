<?php
/**
 * పిల్లల కోసం: the kids' hub (/pillalu/) — alphabet, గుణింతాలు, ఒత్తులు and printable writing
 * sheets — plus the helpers for stories (కథలు) and the "listen" / "English letters" tools on
 * stories and poems.
 *
 * Audio: a pre-made file when one exists (assets/audio/, made by tools/tts/generate.py from
 * includes/kids-data.json), otherwise the visitor's own device voice for Telugu, if it has one.
 * Nothing on these pages collects anything from the visitor; settings (bigger text) stay in
 * their browser.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ------------------------------------------------------------ data */

function tb_kids_data() {
    static $d = null;
    if ($d === null) {
        $d = json_decode((string) @file_get_contents(__DIR__ . '/kids-data.json'), true);
        if (!is_array($d)) {
            $d = array();
        }
        $d += array('achchulu' => array(), 'hallulu' => array(), 'gunintham_signs' => array(), 'dvitva' => array(), 'samyuktha' => array());
    }
    return $d;
}

/** The audio file name for a text (the generator uses the same rule). */
function tb_kids_key($text) {
    return substr(md5($text), 0, 12);
}

/** Keys of the audio files that exist (assets/audio/index.json, written by the generator). */
function tb_kids_audio_index() {
    static $have = null;
    if ($have === null) {
        $f    = __DIR__ . '/../assets/audio/index.json';
        $list = is_readable($f) ? json_decode((string) file_get_contents($f), true) : array();
        $have = is_array($list) ? array_flip(array_map('strval', $list)) : array();
    }
    return $have;
}

/** data- attributes that make an element speak $text when tapped ($n = '' or '2' for a second clip). */
function tb_kids_say($text, $n = '') {
    if ($text === '') {
        return '';
    }
    $GLOBALS['tb_kids_js'] = true;
    $attr = ' data-say' . $n . '="' . esc_attr($text) . '"';
    $key  = tb_kids_key($text);
    if (isset(tb_kids_audio_index()[$key])) {
        $attr .= ' data-src' . $n . '="' . esc_url(tb_home_asset('audio/' . $key . '.mp3')) . '"';
    }
    return $attr;
}

function tb_kids_url($args = array()) {
    $page = get_page_by_path('pillalu');
    $base = $page ? get_permalink($page) : home_url('/pillalu/');
    return $args ? add_query_arg($args, $base) : $base;
}

/** Every text that gets an audio clip, for the generator (also handy for checking). */
/**
 * What a letter card says: its word (వీణ, చేప). The free voice model we use cannot say Telugu letters and
 * గుణింతాలు on their own correctly (wrong vowel length, extra syllables), so letters get no recorded clip;
 * a card without a word, and every గుణింతం, falls back to the device's Telugu voice. Same rule as card() in
 * tools/tts/generate.py.
 */
function tb_kids_card_text($r) {
    return $r[1] !== '' ? $r[1] : $r[0];
}

function tb_kids_all_texts() {
    $d   = tb_kids_data();
    $out = array();
    foreach (array('achchulu', 'hallulu') as $k) {
        foreach ($d[$k] as $r) {
            $out[] = $r[1]; // a card's word; letters themselves get no clip (see tb_kids_card_text)
        }
    }
    foreach (array('dvitva', 'samyuktha') as $k) {
        foreach ($d[$k] as $r) {
            $out[] = $r[1];
        }
    }
    return array_values(array_unique(array_filter($out, 'strlen')));
}

/* ------------------------------------------------------------ stories */

function tb_kids_levels() {
    return array(1 => 'స్థాయి 1 · మొదలు', 2 => 'స్థాయి 2 · ముందుకు', 3 => 'స్థాయి 3 · పట్టు');
}

/** A story's reading level (tag level-1 / level-2 / level-3), or 0. */
function tb_kids_level($post) {
    foreach ((array) get_the_tags($post->ID) as $t) {
        if ($t && preg_match('/^level-([123])$/', $t->slug, $m)) {
            return (int) $m[1];
        }
    }
    return 0;
}

/** Minutes to read aloud (children read Telugu at roughly 70 words a minute). */
function tb_kids_minutes($post) {
    $words = count(preg_split('/\s+/u', tb_tpl_plain($post->post_content), -1, PREG_SPLIT_NO_EMPTY));
    return max(1, (int) ceil($words / 70));
}

/** URL of a post's narration: its first attached audio file, or the first audio in its content. */
function tb_kids_audio_url($post) {
    $att = get_attached_media('audio', $post->ID);
    if ($att) {
        $a = reset($att);
        return (string) wp_get_attachment_url($a->ID);
    }
    if (preg_match('#<audio[^>]*\ssrc="([^"]+)"#i', $post->post_content, $m)) {
        return html_entity_decode($m[1]);
    }
    return '';
}

/**
 * Split a story body: the "కఠిన పదాలు" (hard words) and "నీతి" (moral) sections, written as
 * headings in the post, come out to be shown as boxes. Returns [body, words html, moral html].
 */
function tb_kids_story_parts($html) {
    $parts = array('', '');
    foreach (array(0 => 'కఠిన\s*పదాలు', 1 => 'నీతి') as $i => $re) {
        $pat = '#<h([2-4])[^>]*>(?:\s*<[^>]+>)*\s*(?:' . $re . ')[^<]*(?:</[^>]+>\s*)*</h\1>(.*?)(?=<h[2-4][\s>]|$)#su';
        if (preg_match($pat, $html, $m)) {
            $parts[$i] = trim($m[2]);
            $html      = str_replace($m[0], '', $html);
        }
    }
    return array($html, $parts[0], $parts[1]);
}

/** "పంచతంత్రం కథ", "ఈసప్ కథ": the short name of a story's source, from the import's longer note. */
function tb_kids_source_name($src) {
    if (strpos($src, 'పంచతంత్రం') !== false) {
        return 'పంచతంత్రం కథ';
    }
    $src = trim(preg_replace(array('/\s*\([^)]*\)/u', '/\s*ఆధారంగా\s*$/u'), '', $src));
    return preg_match('/కథ$/u', $src) ? $src : $src . ' కథ';
}

/**
 * The credit line under a story. Imported stories end with "(పంచతంత్రం (మిత్రభేదం) కథ ఆధారంగా,
 * తెలుగుబిడ్డ కోసం తిరిగి రాసినది)"; readers see the plain version: "పంచతంత్రం కథ — పిల్లల కోసం
 * సులభమైన తెలుగులో." Rewritten on display, so already published posts change too.
 */
function tb_kids_credit($html) {
    return preg_replace_callback('#<p\b[^>]*>\s*<em>\((.+?),\s*తెలుగుబిడ్డ కోసం తిరిగి రాసినది\)</em>\s*</p>#su', function ($m) {
        return '<p class="tb-kd-credit">' . esc_html(tb_kids_source_name(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'))) . ' — పిల్లల కోసం సులభమైన తెలుగులో.</p>';
    }, $html);
}

/** Drop the audio player block from a body when we show the narration on top instead. */
function tb_kids_strip_audio($html) {
    $html = preg_replace('#<figure[^>]*wp-block-audio[^>]*>.*?</figure>#su', '', $html, 1, $n);
    if (!$n) {
        $html = preg_replace('#<audio[^>]*>.*?</audio>#su', '', $html, 1);
    }
    return $html;
}

/** Kids' stories never take comments (no messages between strangers and children). */
add_filter('comments_open', function ($open, $post_id) {
    return ($open && has_category('kathalu', $post_id)) ? false : $open;
}, 10, 2);
add_filter('pings_open', function ($open, $post_id) {
    return ($open && has_category('kathalu', $post_id)) ? false : $open;
}, 10, 2);

/** The listen / English letters / bigger text bar above a story or poem. */
function tb_kids_toolbar($audio = '', $player = '', $extra = '') {
    $GLOBALS['tb_kids_js'] = true;
    ob_start(); ?>
    <div class="tb-kd-bar">
      <?php if ($player) : // members' approved recordings take the place of the device voice
          echo $player; // built and escaped by tb_voice_player()
      elseif ($audio) : ?>
        <audio class="tb-kd-audio" controls preload="none" src="<?php echo esc_url($audio); ?>"></audio>
      <?php else : ?>
        <div class="tb-kd-voice-only" data-listen></div><?php // the player is built by the script: the device voice needs it anyway ?>
      <?php endif; ?>
      <button type="button" class="tb-kd-btn" data-roman aria-pressed="false"><span aria-hidden="true">Aa</span> English అక్షరాల్లో</button>
      <button type="button" class="tb-kd-btn" data-bigger aria-pressed="false"><span aria-hidden="true">అ+</span> పెద్ద అక్షరాలు</button>
      <?php echo $extra; // the "record it in your voice" button, built and escaped by tb_voice_bar_button() ?>
    </div>
    <?php
    return ob_get_clean();
}

/* ------------------------------------------------------------ story series (పంచతంత్రం) */

/**
 * Story collections read in order. A story belongs to one by its tag (slug), set by the import
 * (tools/stories/make_wxr.py). Order inside a part: the custom field tb_story_order, then date.
 */
function tb_kids_series() {
    return array(
        'mitrabhedam'        => array('మిత్రభేదం', 'చాడీలు, అపార్థాలు మంచి స్నేహితులను ఎలా విడదీస్తాయి'),
        'mitralabham'        => array('మిత్రలాభం', 'నిజమైన స్నేహం, ఐకమత్యం వల్ల కలిగే మేలు'),
        'kakolukiyam'        => array('కాకోలూకీయం', 'బలమైన శత్రువును తెలివితో, ఉపాయంతో గెలవడం'),
        'labdhapranasam'     => array('లబ్ధప్రణాశం', 'చేతికి అందినదాన్ని తెలివితక్కువతనంతో పోగొట్టుకోవడం'),
        'aparikshitakarakam' => array('అపరీక్షితకారకం', 'ఆలోచించకుండా తొందరపడితే వచ్చే నష్టం'),
    );
}

/** The collection the parts belong to: [tag slug, name, one line about it]. */
function tb_kids_collection() {
    return array('panchatantram', 'పంచతంత్రం', 'విష్ణుశర్మ రాజకుమారులకు నీతి నేర్పడానికి చెప్పిన కథలు — ఐదు భాగాలు (తంత్రాలు).');
}

/** The part (tag slug) a story belongs to, or ''. */
function tb_kids_post_series($post) {
    $all = tb_kids_series();
    foreach ((array) get_the_tags($post->ID) as $t) {
        if ($t && isset($all[$t->slug])) {
            return $t->slug;
        }
    }
    return '';
}

/** Published stories of a part, in reading order. */
function tb_kids_series_posts($slug) {
    static $memo = array();
    if (isset($memo[$slug])) {
        return $memo[$slug];
    }
    $posts = get_posts(array(
        'tag'              => $slug,
        'category_name'    => 'kathalu',
        'post_status'      => 'publish',
        'numberposts'      => 200,
        'orderby'          => 'date',
        'order'            => 'ASC',
        'no_found_rows'    => true,
        'suppress_filters' => false,
    ));
    $key = function ($p) {
        $o = get_post_meta($p->ID, 'tb_story_order', true);
        return is_numeric($o) ? (float) $o : 1000.0;
    };
    usort($posts, function ($a, $b) use ($key) { // stable: equal orders keep date order
        return $key($a) <=> $key($b);
    });
    return $memo[$slug] = $posts;
}

function tb_kids_tag_url($slug) {
    $t = get_term_by('slug', $slug, 'post_tag');
    return $t ? get_term_link($t) : '';
}

/** "📚 పంచతంత్రం › మిత్రభేదం · కథ 3 / 12" above a story's title. */
function tb_kids_series_line($post) {
    $slug = tb_kids_post_series($post);
    if ($slug === '') {
        return '';
    }
    $part = tb_kids_series()[$slug];
    $col  = tb_kids_collection();
    $list = tb_kids_series_posts($slug);
    $idx  = array_search($post->ID, wp_list_pluck($list, 'ID'), true);
    $out  = '<div class="tb-kd-series">📚 ';
    $cu   = tb_kids_tag_url($col[0]);
    $out .= $cu ? '<a href="' . esc_url($cu) . '">' . esc_html($col[1]) . '</a>' : esc_html($col[1]);
    $out .= ' <span aria-hidden="true">›</span> ';
    $pu   = tb_kids_tag_url($slug);
    $out .= $pu ? '<a href="' . esc_url($pu) . '">' . esc_html($part[0]) . '</a>' : esc_html($part[0]);
    if ($idx !== false) {
        $out .= ' <span class="tb-kd-series-n">· కథ ' . (int) ($idx + 1) . ' / ' . count($list) . '</span>';
    }
    return $out . '</div>';
}

/**
 * Below a story in a part: big previous / next buttons, then every story of the part, this one
 * marked. Returns '' for a story outside any part (the page then shows its usual neighbours).
 */
function tb_kids_series_nav($post) {
    $slug = tb_kids_post_series($post);
    if ($slug === '') {
        return '';
    }
    $all  = tb_kids_series();
    $list = tb_kids_series_posts($slug);
    $ids  = wp_list_pluck($list, 'ID');
    $idx  = array_search($post->ID, $ids, true);
    $prev = ($idx !== false && $idx > 0) ? $list[$idx - 1] : null;
    $next = ($idx !== false && $idx < count($list) - 1) ? $list[$idx + 1] : null;

    // after a part's last story, lead on to the first story of the next part
    $nextpart = '';
    if ($idx !== false && !$next) {
        $keys = array_keys($all);
        $k    = array_search($slug, $keys, true);
        for ($i = $k + 1; $i < count($keys); $i++) {
            $l = tb_kids_series_posts($keys[$i]);
            if ($l) {
                $next     = $l[0];
                $nextpart = $all[$keys[$i]][0];
                break;
            }
        }
    }
    ob_start(); ?>
    <nav class="tb-sn tb-article" aria-label="<?php echo esc_attr($all[$slug][0] . ' కథలు'); ?>">
      <?php if ($prev || $next) : ?>
        <div class="tb-sn-adj">
          <?php if ($prev) : ?>
            <a class="tb-sn-btn" href="<?php echo esc_url(get_permalink($prev)); ?>" rel="prev"><span>← ముందు కథ</span><strong><?php echo esc_html(get_the_title($prev)); ?></strong></a>
          <?php endif; ?>
          <?php if ($next) : ?>
            <a class="tb-sn-btn tb-sn-next" href="<?php echo esc_url(get_permalink($next)); ?>" rel="next"><span><?php echo $nextpart !== '' ? esc_html('తర్వాతి భాగం: ' . $nextpart) . ' →' : 'తర్వాతి కథ →'; ?></span><strong><?php echo esc_html(get_the_title($next)); ?></strong></a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
      <?php if (count($list) > 1) : ?>
        <details class="tb-sn-list" open>
          <summary><?php echo esc_html($all[$slug][0]); ?> — అన్ని కథలు (<?php echo count($list); ?>)</summary>
          <ol>
            <?php foreach ($list as $p) : $on = ($p->ID === $post->ID); ?>
              <li<?php echo $on ? ' class="is-on"' : ''; ?>><a href="<?php echo esc_url(get_permalink($p)); ?>"<?php echo $on ? ' aria-current="page"' : ''; ?>><?php echo esc_html(get_the_title($p)); ?></a></li>
            <?php endforeach; ?>
          </ol>
        </details>
      <?php endif; ?>
    </nav>
    <?php
    return ob_get_clean();
}

/** The five parts as tiles (on the stories page and the kids' hub). Hidden until one has a story. */
function tb_kids_series_shelf($heading = true) {
    $tiles = array();
    $n     = 0;
    foreach (tb_kids_series() as $slug => $part) {
        $n++;
        $c = count(tb_kids_series_posts($slug));
        if ($c) {
            $tiles[] = array($slug, $part, $c, $n);
        }
    }
    if (!$tiles) {
        return '';
    }
    $col = tb_kids_collection();
    $cu  = tb_kids_tag_url($col[0]);
    ob_start(); ?>
    <section class="tb-section tb-kd-shelf">
      <?php if ($heading) : ?>
        <div class="tb-head">
          <h2 class="tb-h">📚 <?php echo esc_html($col[1]); ?></h2>
          <?php if ($cu) : ?><a class="tb-head-note" href="<?php echo esc_url($cu); ?>">అన్ని భాగాలు →</a><?php endif; ?>
        </div>
      <?php endif; ?>
      <div class="tb-kd-parts">
        <?php foreach ($tiles as $t) : ?>
          <a class="tb-kd-part tb-kd-c<?php echo (int) (($t[3] - 1) % 4); ?>" href="<?php echo esc_url(tb_kids_tag_url($t[0])); ?>">
            <span class="tb-kd-part-n"><?php echo (int) $t[3]; ?></span>
            <span class="tb-kd-part-name tb-serif"><?php echo esc_html($t[1][0]); ?></span>
            <span class="tb-kd-part-note"><?php echo esc_html($t[1][1]); ?></span>
            <span class="tb-kd-part-count"><?php echo (int) $t[2] . ($t[2] === 1 ? ' కథ' : ' కథలు'); ?> →</span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
    <?php
    return ob_get_clean();
}

/** Header line for a part's or the collection's tag page, or '' for any other tag. */
function tb_kids_series_desc($slug) {
    $all = tb_kids_series();
    if (isset($all[$slug])) {
        return $all[$slug][1] . '. కథలు వరుసగా చదవండి.';
    }
    $col = tb_kids_collection();
    return $slug === $col[0] ? $col[2] : '';
}

/**
 * The body of a part's tag page (its stories, numbered, in order) or of the collection's
 * (every part with its stories). Returns false for other tags: the usual listing is shown.
 */
function tb_kids_series_archive($slug) {
    $all = tb_kids_series();
    $col = tb_kids_collection();
    if (isset($all[$slug])) {
        $list = tb_kids_series_posts($slug);
        echo '<section class="tb-results">';
        if ($list) {
            echo '<div class="tb-sgrid tb-sgrid-num">';
            foreach ($list as $p) {
                tb_tpl_item($p, 'story');
            }
            echo '</div>';
        } else {
            echo '<div class="tb-empty"><strong>కథలు త్వరలో</strong>ఈ భాగం కథలు ఇంకా రాస్తున్నాం.</div>';
        }
        echo '</section>';
        echo tb_kids_series_shelf(true);
        return true;
    }
    if ($slug !== $col[0]) {
        return false;
    }
    $n = 0;
    $any = false;
    foreach ($all as $s => $part) {
        $n++;
        $list = tb_kids_series_posts($s);
        if (!$list) {
            continue;
        }
        $any = true; ?>
        <section class="tb-section">
          <div class="tb-head">
            <h2 class="tb-h"><?php echo (int) $n . '. ' . esc_html($part[0]); ?></h2>
            <a class="tb-head-note" href="<?php echo esc_url(tb_kids_tag_url($s)); ?>"><?php echo count($list) . (count($list) === 1 ? ' కథ' : ' కథలు'); ?> →</a>
          </div>
          <p class="tb-kd-part-lead"><?php echo esc_html($part[1]); ?></p>
          <div class="tb-sgrid tb-sgrid-num"><?php foreach ($list as $p) { tb_tpl_item($p, 'story'); } ?></div>
        </section>
    <?php }
    if (!$any) {
        echo '<div class="tb-empty"><strong>కథలు త్వరలో</strong>పంచతంత్రం కథలు ఇంకా రాస్తున్నాం.</div>';
    }
    return true;
}

/* ------------------------------------------------------------ the hub page */

add_shortcode('telugubidda_pillalu', 'tb_kids_render');

function tb_kids_view() {
    $v = isset($_GET['kv']) ? sanitize_key(wp_unslash($_GET['kv'])) : '';
    return in_array($v, array('achchulu', 'hallulu', 'guninthalu', 'vattulu', 'raayandi'), true) ? $v : '';
}

function tb_kids_render() {
    $GLOBALS['tb_kids_js'] = true;
    $view = tb_kids_view();
    ob_start();
    echo '<div class="tb-kd">';
    switch ($view) {
        case 'achchulu':
        case 'hallulu':
            tb_kids_letters_view($view);
            break;
        case 'guninthalu':
            tb_kids_gunintham_view();
            break;
        case 'vattulu':
            tb_kids_vattulu_view();
            break;
        case 'raayandi':
            tb_kids_sheet_view();
            break;
        default:
            tb_kids_hub_view();
    }
    echo '<p class="tb-kd-novoice" hidden>ఈ పరికరంలో తెలుగు స్వరం లేదు — ఆడియో రాదు. (Android: Settings → Text-to-speech లో తెలుగు జోడించండి.)</p>';
    echo '</div>';
    return ob_get_clean();
}

function tb_kids_head($label, $title, $text) { ?>
    <header class="tb-kd-head">
      <span class="tb-label"><?php echo esc_html($label); ?></span>
      <h1 class="tb-kd-title tb-serif"><?php echo esc_html($title); ?></h1>
      <?php if ($text) : ?><p><?php echo esc_html($text); ?></p><?php endif; ?>
    </header>
<?php }

function tb_kids_crumb($label) {
    echo '<nav class="tb-crumbs tb-kd-noprint" aria-label="breadcrumb"><a href="' . esc_url(tb_kids_url()) . '">పిల్లల కోసం</a><span aria-hidden="true">›</span><span>' . esc_html($label) . '</span></nav>';
}

function tb_kids_hub_view() {
    $d     = tb_kids_data();
    $tiles = array(
        array('achchulu', 'అచ్చులు', 'అ ఆ ఇ', count($d['achchulu']) . ' అక్షరాలు — విని నేర్చుకోండి'),
        array('hallulu', 'హల్లులు', 'క ఖ గ', count($d['hallulu']) . ' అక్షరాలు, ప్రతిదానికీ ఒక పదం'),
        array('guninthalu', 'గుణింతాలు', 'కా కి కీ', 'ప్రతి హల్లుకూ 16 రూపాలు'),
        array('vattulu', 'ఒత్తులు', 'క్క స్త', 'రెండు అక్షరాలు కలిసే పదాలు'),
        array('raayandi', 'రాసి నేర్చుకోండి', '✏️', 'ప్రింట్ చేసుకునే అభ్యాస పత్రాలు'),
    );
    // a tile for the stories once some are published (a link to an empty page would disappoint)
    $kc = get_term_by('slug', 'kathalu', 'category');
    if ($kc && $kc->count) {
        array_splice($tiles, 4, 0, array(array('', 'కథలు', '📖', 'పంచతంత్రం, ఈసప్ కథలు — ' . (int) $kc->count . ' కథలు', get_term_link($kc))));
    }
    tb_kids_head('పిల్లల కోసం', 'ఆడుతూ పాడుతూ తెలుగు', 'అక్షరాలు, కథలు, పద్యాలు — నొక్కితే వినిపిస్తాయి.');
    ?>
    <div class="tb-kd-tiles">
      <?php foreach ($tiles as $i => $t) : ?>
        <a class="tb-kd-tile tb-kd-c<?php echo (int) ($i % 4); ?>" href="<?php echo esc_url(isset($t[4]) ? $t[4] : tb_kids_url(array('kv' => $t[0]))); ?>">
          <span class="tb-kd-tile-glyph"><?php echo esc_html($t[2]); ?></span>
          <span class="tb-kd-tile-name tb-serif"><?php echo esc_html($t[1]); ?></span>
          <span class="tb-kd-tile-note"><?php echo esc_html($t[3]); ?></span>
        </a>
      <?php endforeach; ?>
    </div>
    <?php
    echo tb_kids_series_shelf();
    $cat = get_term_by('slug', 'kathalu', 'category');
    if ($cat && $cat->count) {
        $stories = get_posts(array('category' => $cat->term_id, 'numberposts' => 6, 'post_status' => 'publish'));
        if ($stories) : ?>
          <section class="tb-section">
            <div class="tb-head">
              <h2 class="tb-h">కథలు</h2>
              <a class="tb-head-note" href="<?php echo esc_url(get_term_link($cat)); ?>">అన్ని కథలు →</a>
            </div>
            <div class="tb-sgrid"><?php foreach ($stories as $p) { tb_tpl_item($p, 'story'); } ?></div>
          </section>
        <?php endif;
    }
    $tag = get_term_by('slug', 'pillala-padyalu', 'post_tag');
    if ($tag && $tag->count) {
        $poems = get_posts(array('tag_id' => $tag->term_id, 'numberposts' => 4, 'orderby' => 'rand', 'post_status' => 'publish'));
        if ($poems) : ?>
          <section class="tb-section">
            <div class="tb-head">
              <h2 class="tb-h">పిల్లల పద్యాలు</h2>
              <a class="tb-head-note" href="<?php echo esc_url(get_term_link($tag)); ?>">అన్నీ చూడండి →</a>
            </div>
            <div class="tb-pgrid"><?php foreach ($poems as $p) { tb_tpl_item($p, 'poem'); } ?></div>
          </section>
        <?php endif;
    }
}

/** Big tap-to-hear cards: letter, then its word. */
function tb_kids_letters_view($view) {
    $d     = tb_kids_data();
    $rows  = $d[$view];
    $vow   = $view === 'achchulu';
    tb_kids_crumb($vow ? 'అచ్చులు' : 'హల్లులు');
    tb_kids_head($vow ? 'అక్షరమాల · 1' : 'అక్షరమాల · 2', $vow ? 'అచ్చులు' : 'హల్లులు', 'అక్షరం మీద నొక్కండి — ఆ అక్షరం ఉన్న ఒక పదం వినిపిస్తుంది.');
    ?>
    <div class="tb-kd-grid">
      <?php foreach ($rows as $i => $r) : ?>
        <button type="button" class="tb-kd-card tb-kd-c<?php echo (int) ($i % 4); ?>"<?php echo tb_kids_say(tb_kids_card_text($r)); ?>>
          <span class="tb-kd-big"><?php echo esc_html($r[0]); ?></span>
          <?php if ($r[1] !== '') : ?>
            <span class="tb-kd-word"><?php if ($r[2] !== '') : ?><span class="tb-kd-emoji" aria-hidden="true"><?php echo esc_html($r[2]); ?></span><?php endif; ?><?php echo esc_html($r[1]); ?></span>
          <?php endif; ?>
        </button>
      <?php endforeach; ?>
    </div>
    <nav class="tb-kd-next">
      <a class="tb-chip" href="<?php echo esc_url(tb_kids_url(array('kv' => 'raayandi', 'set' => $view))); ?>">✏️ ఈ అక్షరాలు రాయండి</a>
      <?php if ($vow) : ?>
        <a class="tb-chip tb-chip-dark" href="<?php echo esc_url(tb_kids_url(array('kv' => 'hallulu'))); ?>">తర్వాత: హల్లులు →</a>
      <?php else : ?>
        <a class="tb-chip tb-chip-dark" href="<?php echo esc_url(tb_kids_url(array('kv' => 'guninthalu'))); ?>">తర్వాత: గుణింతాలు →</a>
      <?php endif; ?>
    </nav>
    <?php
}

/** The consonant chosen with ?l=, else the first one. */
function tb_kids_pick_consonant() {
    $list = wp_list_pluck(tb_kids_data()['hallulu'], 0);
    $l    = isset($_GET['l']) ? (string) wp_unslash($_GET['l']) : '';
    return in_array($l, $list, true) ? $l : $list[0];
}

function tb_kids_gunintham_view() {
    $d     = tb_kids_data();
    $list  = wp_list_pluck($d['hallulu'], 0);
    $l     = tb_kids_pick_consonant();
    $i     = array_search($l, $list, true);
    tb_kids_crumb('గుణింతాలు');
    tb_kids_head('అక్షరమాల · 3', $l . ' గుణింతం', 'హల్లుకు అచ్చు గుర్తు చేరితే కొత్త అక్షరం వస్తుంది. నొక్కి వినండి.');
    ?>
    <nav class="tb-letters tb-kd-pick" aria-label="హల్లు ఎంచుకోండి">
      <?php foreach ($list as $c) : ?>
        <a class="tb-letter<?php echo $c === $l ? ' is-on' : ''; ?>" href="<?php echo esc_url(tb_kids_url(array('kv' => 'guninthalu', 'l' => $c))); ?>"><?php echo esc_html($c); ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="tb-kd-grid tb-kd-grid-sm">
      <?php foreach ($d['gunintham_signs'] as $k => $s) :
          $g = $l . $s; ?>
        <button type="button" class="tb-kd-card tb-kd-c<?php echo (int) ($k % 4); ?>"<?php echo tb_kids_say($g); ?>>
          <span class="tb-kd-big"><?php echo esc_html($g); ?></span>
          <span class="tb-kd-sign"><?php echo $s === '' ? '&nbsp;' : esc_html('◌' . $s); ?></span>
        </button>
      <?php endforeach; ?>
    </div>
    <nav class="tb-kd-next">
      <?php if ($i > 0) : ?><a class="tb-chip" href="<?php echo esc_url(tb_kids_url(array('kv' => 'guninthalu', 'l' => $list[$i - 1]))); ?>">← <?php echo esc_html($list[$i - 1]); ?> గుణింతం</a><?php endif; ?>
      <a class="tb-chip" href="<?php echo esc_url(tb_kids_url(array('kv' => 'raayandi', 'set' => $l))); ?>">✏️ ఈ గుణింతం రాయండి</a>
      <?php if ($i < count($list) - 1) : ?><a class="tb-chip tb-chip-dark" href="<?php echo esc_url(tb_kids_url(array('kv' => 'guninthalu', 'l' => $list[$i + 1]))); ?>"><?php echo esc_html($list[$i + 1]); ?> గుణింతం →</a><?php endif; ?>
    </nav>
    <?php
}

function tb_kids_vattulu_view() {
    $d = tb_kids_data();
    tb_kids_crumb('ఒత్తులు');
    tb_kids_head('అక్షరమాల · 4', 'ఒత్తులు', 'రెండు హల్లులు కలిస్తే కింది అక్షరం "ఒత్తు"గా వస్తుంది. పదం మీద నొక్కి వినండి.');
    foreach (array('dvitva' => array('ద్విత్వాక్షరాలు', 'ఒకే అక్షరం రెండుసార్లు'), 'samyuktha' => array('సంయుక్తాక్షరాలు', 'రెండు వేర్వేరు అక్షరాలు')) as $k => $h) : ?>
      <section class="tb-section">
        <div class="tb-head"><h2 class="tb-h"><?php echo esc_html($h[0]); ?></h2><span class="tb-head-note"><?php echo esc_html($h[1]); ?></span></div>
        <div class="tb-kd-grid">
          <?php foreach ($d[$k] as $i => $r) : ?>
            <button type="button" class="tb-kd-card tb-kd-c<?php echo (int) ($i % 4); ?>"<?php echo tb_kids_say($r[1]); ?>>
              <span class="tb-kd-big"><?php echo esc_html($r[0]); ?></span>
              <span class="tb-kd-word"><?php if ($r[2] !== '') : ?><span class="tb-kd-emoji" aria-hidden="true"><?php echo esc_html($r[2]); ?></span><?php endif; ?><?php echo esc_html($r[1]); ?></span>
            </button>
          <?php endforeach; ?>
        </div>
      </section>
    <?php endforeach;
}

/** Printable practice sheet: each row = the letter, four to trace, three to write alone. */
function tb_kids_sheet_view() {
    $d    = tb_kids_data();
    $cons = wp_list_pluck($d['hallulu'], 0);
    $set  = isset($_GET['set']) ? (string) wp_unslash($_GET['set']) : 'achchulu';
    if ($set === 'achchulu' || $set === 'hallulu') {
        $letters = wp_list_pluck($d[$set], 0);
        $title   = $set === 'achchulu' ? 'అచ్చులు' : 'హల్లులు';
    } elseif (in_array($set, $cons, true)) {
        $letters = array_map(function ($s) use ($set) { return $set . $s; }, $d['gunintham_signs']);
        $title   = $set . ' గుణింతం';
    } else {
        $set     = 'achchulu';
        $letters = wp_list_pluck($d['achchulu'], 0);
        $title   = 'అచ్చులు';
    }
    tb_kids_crumb('రాసి నేర్చుకోండి');
    ?>
    <div class="tb-kd-noprint">
      <?php tb_kids_head('అభ్యాస పత్రం', 'రాసి నేర్చుకోండి', 'పత్రాన్ని ఎంచుకుని ప్రింట్ చేయండి. బూడిద రంగు అక్షరాల మీద దిద్దండి, తర్వాత ఖాళీ గడుల్లో సొంతంగా రాయండి.'); ?>
      <div class="tb-kd-next tb-kd-sheets">
        <a class="tb-chip<?php echo $set === 'achchulu' ? ' tb-chip-dark' : ''; ?>" href="<?php echo esc_url(tb_kids_url(array('kv' => 'raayandi', 'set' => 'achchulu'))); ?>">అచ్చులు</a>
        <a class="tb-chip<?php echo $set === 'hallulu' ? ' tb-chip-dark' : ''; ?>" href="<?php echo esc_url(tb_kids_url(array('kv' => 'raayandi', 'set' => 'hallulu'))); ?>">హల్లులు</a>
        <label class="tb-kd-sel">గుణింతం:
          <select onchange="if(this.value)location.href=this.value">
            <option value="">ఎంచుకోండి</option>
            <?php foreach ($cons as $c) : ?>
              <option value="<?php echo esc_url(tb_kids_url(array('kv' => 'raayandi', 'set' => $c))); ?>"<?php selected($set, $c); ?>><?php echo esc_html($c); ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <button type="button" class="tb-btn" onclick="window.print()">🖨️ ప్రింట్ చేయండి</button>
      </div>
    </div>
    <section class="tb-ws">
      <div class="tb-ws-top"><strong class="tb-serif"><?php echo esc_html($title); ?></strong><span>పేరు: ____________________ &nbsp; తేదీ: __________</span></div>
      <?php foreach ($letters as $g) : ?>
        <div class="tb-ws-row">
          <span class="tb-ws-cell tb-ws-model"><?php echo esc_html($g); ?></span>
          <?php for ($k = 0; $k < 4; $k++) : ?><span class="tb-ws-cell tb-ws-trace"><?php echo esc_html($g); ?></span><?php endfor; ?>
          <?php for ($k = 0; $k < 3; $k++) : ?><span class="tb-ws-cell"></span><?php endfor; ?>
        </div>
      <?php endforeach; ?>
      <div class="tb-ws-foot"><?php echo esc_html(wp_parse_url(home_url(), PHP_URL_HOST)); ?> · పిల్లల కోసం</div>
    </section>
    <?php
}

/* ------------------------------------------------------------ setup (once) */

// The /pillalu/ page, the కథలు category, level tags, and the starting set of children's poems.
add_action('admin_init', function () {
    if (get_option('tb_kids_setup_done')) {
        return;
    }
    if (!get_page_by_path('pillalu')) {
        wp_insert_post(array(
            'post_type'    => 'page',
            'post_status'  => 'publish',
            'post_title'   => 'పిల్లల కోసం',
            'post_name'    => 'pillalu',
            'post_content' => '<!-- wp:shortcode -->[telugubidda_pillalu]<!-- /wp:shortcode -->',
        ));
    }
    if (!term_exists('kathalu', 'category')) {
        wp_insert_term('కథలు', 'category', array('slug' => 'kathalu', 'description' => 'పిల్లల కోసం చిన్న చిన్న తెలుగు కథలు — చదవండి, వినండి.'));
    }
    foreach (tb_kids_levels() as $n => $name) {
        if (!term_exists('level-' . $n, 'post_tag')) {
            wp_insert_term($name, 'post_tag', array('slug' => 'level-' . $n));
        }
    }
    if (!term_exists('pillala-padyalu', 'post_tag')) {
        wp_insert_term('పిల్లల పద్యాలు', 'post_tag', array('slug' => 'pillala-padyalu'));
    }
    // classic school poems that suit children (add or remove the tag on any poem later)
    $titles = array(
        'అక్కరకు రాని చుట్టము', 'అనువుగాని చోట అధికుల మనరాదు', 'చిత్తశుద్ధి కలిగిచేసిన పుణ్యంబు',
        'నిక్కమైన మంచి నీలమొక్కటి చాలు', 'పట్టుపట్టరాదు పట్టివిడువరాదు', 'వినదగు నెవ్వరుచెప్పిన',
        'మాటకు బ్రాణము సత్యము', 'బలవంతుడ నాకేమని', 'నవ్వకుమీ సభలోపల', 'తన కోపమె తన శతృవు',
        'ఉపకారికి నుపకారము', 'శుభముల నొందని చదువును',
    );
    $cat = get_term_by('slug', 'padyalu', 'category');
    if ($cat) {
        foreach ($titles as $t) {
            $found = get_posts(array('title' => $t, 'category' => $cat->term_id, 'post_status' => 'publish', 'numberposts' => 1, 'fields' => 'ids'));
            if ($found) {
                wp_set_post_tags($found[0], array('pillala-padyalu'), true);
            }
        }
    }
    update_option('tb_kids_setup_done', 1);
});

// "పిల్లల కోసం" in the site menu, once (move or remove it under Appearance → Menus).
add_action('admin_init', function () {
    if (get_option('tb_kids_menu_done') || !get_option('tb_kids_setup_done')) {
        return;
    }
    $menu = wp_get_nav_menu_object('Telugu Bidda Menu');
    $page = get_page_by_path('pillalu');
    if ($menu && $page) {
        wp_update_nav_menu_item($menu->term_id, 0, array(
            'menu-item-title'     => 'పిల్లల కోసం',
            'menu-item-object'    => 'page',
            'menu-item-object-id' => $page->ID,
            'menu-item-type'      => 'post_type',
            'menu-item-status'    => 'publish',
            'menu-item-position'  => 3,
        ));
    }
    update_option('tb_kids_menu_done', 1);
});

/* ------------------------------------------------------------ script */

function tb_kids_js() {
    return <<<'JS'
<script>
(function () {
  var synth = window.speechSynthesis, voice = null, cur = null, hinted = false;
  var root = document.documentElement;
  function pickVoice() {
    if (!synth) return;
    var vs = synth.getVoices() || [];
    for (var i = 0; i < vs.length; i++) { if (/^te([-_]|$)/i.test(vs[i].lang)) { voice = vs[i]; break; } }
    root.classList.toggle('tb-kd-has-voice', !!voice);
  }
  if (synth) { pickVoice(); if (synth.addEventListener) synth.addEventListener('voiceschanged', pickVoice); else synth.onvoiceschanged = pickVoice; }

  function hint() {
    if (hinted) return; hinted = true;
    var h = document.querySelector('.tb-kd-novoice'); if (h) h.hidden = false;
  }
  function stopAll() {
    if (cur) { try { cur.pause(); } catch (e) {} cur = null; }
    if (synth) synth.cancel();
  }
  function speak(text, done) {
    if (!synth || !voice) { hint(); if (done) done(); return; }
    var u = new SpeechSynthesisUtterance(text);
    u.voice = voice; u.lang = voice.lang; u.rate = 0.8;
    u.onend = u.onerror = function () { if (done) done(); };
    synth.speak(u);
  }
  function play(text, src, done) {
    if (!src) { speak(text, done); return; }
    var a = new Audio(src), fell = false;
    function fallback() { if (fell) return; fell = true; cur = null; speak(text, done); }
    cur = a;
    a.onended = function () { cur = null; if (done) done(); };
    a.onerror = fallback;
    var p = a.play(); if (p && p.catch) p.catch(fallback);
  }

  // letters and words: tap to hear (the letter, then its word)
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-say]') : null;
    if (!b) return;
    stopAll(); pauseOthers(null);
    var on = document.querySelectorAll('.tb-kd-card.is-playing');
    for (var i = 0; i < on.length; i++) on[i].classList.remove('is-playing');
    b.classList.add('is-playing');
    play(b.getAttribute('data-say'), b.getAttribute('data-src'), function () {
      var w = b.getAttribute('data-say2');
      if (!w) { b.classList.remove('is-playing'); return; }
      setTimeout(function () { play(w, b.getAttribute('data-src2'), function () { b.classList.remove('is-playing'); }); }, 350);
    });
  });

  /*
   * Stories and poems: one player for a recording (a member's voice or an attached narration) and
   * for the device voice. Where the listener stopped is kept on this device only, so a page the
   * phone reloaded after the screen was locked carries on from there.
   * A recording keeps playing with the screen locked and shows play / pause / ±10 s on the lock
   * screen. The device voice cannot: browsers stop speech when the page goes to the background, so
   * it pauses at the sentence it was on and the play button carries on from that sentence.
   */
  var players = [], RATES = [1, 0.75, 1.25], ms = navigator.mediaSession;
  var STORE = 'tb-pl';
  function positions() { try { return JSON.parse(localStorage.getItem(STORE) || '{}') || {}; } catch (e) { return {}; } }
  function remember(k, v) {
    try {
      var m = positions(); delete m[k];
      if (v) m[k] = v;
      var keys = Object.keys(m); while (keys.length > 30) delete m[keys.shift()];
      localStorage.setItem(STORE, JSON.stringify(m));
    } catch (e) {}
  }
  var rate = 1;
  try { rate = parseFloat(localStorage.getItem('tb-pl-rate')) || 1; } catch (e) {}
  if (RATES.indexOf(rate) < 0) rate = 1;
  function pauseOthers(me) { players.forEach(function (p) { if (p !== me && p.playing()) p.pause(); }); }
  function fmt(t) { t = Math.max(0, Math.floor(t || 0)); return Math.floor(t / 60) + ':' + ('0' + (t % 60)).slice(-2); }

  var ICON = {
    play: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>',
    pause: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>',
    back: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5V1L7 6l5 5V7a6 6 0 1 1-6 6H4a8 8 0 1 0 8-8z"/><text x="12" y="16.3" font-size="7" font-weight="700" text-anchor="middle">10</text></svg>',
    fwd: '<svg viewBox="0 0 24 24" aria-hidden="true"><path transform="matrix(-1 0 0 1 24 0)" d="M12 5V1L7 6l5 5V7a6 6 0 1 1-6 6H4a8 8 0 1 0 8-8z"/><text x="12" y="16.3" font-size="7" font-weight="700" text-anchor="middle">10</text></svg>',
    prev: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6h2v12H6zm3.5 6 8.5 6V6z"/></svg>',
    next: '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 6h2v12h-2zM6 18l8.5-6L6 6z"/></svg>'
  };
  // the look, shared by both kinds; ctl = { play, pause, playing, seek(v), step(dir), rate() }
  function makeUI(ctl, name, tts) {
    var el = document.createElement('div');
    el.className = 'tb-pl';
    el.innerHTML =
      '<button type="button" class="tb-pl-play" aria-label="వినండి">' + ICON.play + '</button>' +
      '<div class="tb-pl-mid"><div class="tb-pl-top"><span class="tb-pl-name"></span><span class="tb-pl-time"></span></div>' +
      '<input type="range" class="tb-pl-seek" min="0" max="0" step="1" value="0" disabled aria-label="ఎక్కడి నుంచి వినాలి"></div>' +
      '<div class="tb-pl-acts">' +
      '<button type="button" class="tb-pl-sm" data-d="-1" aria-label="' + (tts ? 'ముందటి పేరా' : '10 సెకన్లు వెనక్కి') + '">' + (tts ? ICON.prev : ICON.back) + '</button>' +
      '<button type="button" class="tb-pl-sm" data-d="1" aria-label="' + (tts ? 'తర్వాతి పేరా' : '10 సెకన్లు ముందుకి') + '">' + (tts ? ICON.next : ICON.fwd) + '</button>' +
      '<button type="button" class="tb-pl-sm tb-pl-rate" aria-label="వినే వేగం"></button></div>';
    var q = function (s) { return el.querySelector(s); };
    var btn = q('.tb-pl-play'), seek = q('.tb-pl-seek'), time = q('.tb-pl-time'), rb = q('.tb-pl-rate'), dragging = false;
    q('.tb-pl-name').textContent = name;
    btn.addEventListener('click', function () { if (ctl.playing()) ctl.pause(); else ctl.play(); });
    [].forEach.call(el.querySelectorAll('[data-d]'), function (b) {
      b.addEventListener('click', function () { ctl.step(+b.getAttribute('data-d')); });
    });
    seek.addEventListener('input', function () { dragging = true; ctl.preview && ctl.preview(+seek.value); });
    seek.addEventListener('change', function () { dragging = false; ctl.seek(+seek.value); });
    rb.addEventListener('click', function () {
      rate = RATES[(RATES.indexOf(rate) + 1) % RATES.length];
      try { localStorage.setItem('tb-pl-rate', String(rate)); } catch (e) {}
      players.forEach(function (p) { p.rate(); });
    });
    return {
      el: el,
      draw: function (on, value, max, text) {
        btn.innerHTML = on ? ICON.pause : ICON.play;
        btn.setAttribute('aria-label', on ? 'ఆపండి' : 'వినండి');
        el.classList.toggle('is-on', on);
        seek.disabled = !(max > 0);
        seek.max = String(max || 0);
        if (!dragging) seek.value = String(value || 0);
        time.textContent = text;
        rb.textContent = rate + '×';
      },
      label: function (t) { time.textContent = t; }
    };
  }

  // a recording: the page's <audio controls> becomes this player (without JS the plain one stays)
  function audioPlayer(a) {
    var ctl = {}, wantAt = 0, lastSave = 0;
    var who = a.closest('[data-tbv-player]');
    function key() { return 'a:' + a.src; }
    function restore() { var s = positions()[key()]; wantAt = s && s.t > 3 ? s.t : 0; }
    function save() { if (a.currentTime > 3 && !a.ended) remember(key(), { t: Math.floor(a.currentTime) }); }
    function dur() { return isFinite(a.duration) ? a.duration : 0; }
    function draw() {
      var d = dur(), t = d ? a.currentTime : wantAt;
      ui.draw(!a.paused, Math.floor(t), Math.floor(d), fmt(t) + ' / ' + (d ? fmt(d) : '–:––'));
    }
    function voiceName() {
      if (!who) return '';
      var s = who.querySelector('[data-tbv-pick]'), w = who.querySelector('.tbv-who');
      return s ? s.options[s.selectedIndex].text : (w ? w.textContent : '');
    }
    function position() {
      if (!ms || !ms.setPositionState || !dur()) return;
      try { ms.setPositionState({ duration: dur(), playbackRate: a.playbackRate, position: Math.min(a.currentTime, dur()) }); } catch (e) {}
    }
    function lockScreen() { // what the phone shows on the lock screen and in its notification
      if (!ms) return;
      if (window.MediaMetadata) {
        var h = document.querySelector('.tb-art-title'), img = document.querySelector('.tb-story-pic img'),
            icon = document.querySelector('link[rel="apple-touch-icon"], link[rel~="icon"]'),
            art = img ? (img.currentSrc || img.src) : (icon ? icon.href : '');
        try {
          ms.metadata = new MediaMetadata({ title: h ? h.textContent.trim() : document.title, artist: voiceName() || 'తెలుగుబిడ్డ', album: 'తెలుగుబిడ్డ', artwork: art ? [{ src: art }] : [] });
        } catch (e) {}
      }
      var on = {
        play: function () { ctl.play(); }, pause: function () { ctl.pause(); }, stop: function () { ctl.pause(); },
        seekbackward: function (d) { jump(-((d && d.seekOffset) || 10)); },
        seekforward: function (d) { jump((d && d.seekOffset) || 10); },
        seekto: function (d) { if (d && isFinite(d.seekTime)) { a.currentTime = d.seekTime; position(); } }
      };
      Object.keys(on).forEach(function (k) { try { ms.setActionHandler(k, on[k]); } catch (e) {} });
      position();
    }
    function jump(s) { if (dur()) { a.currentTime = Math.max(0, Math.min(dur() - 0.5, a.currentTime + s)); position(); } }
    ctl.play = function () { a.playbackRate = rate; var p = a.play(); if (p && p.catch) p.catch(function () {}); };
    ctl.pause = function () { a.pause(); };
    ctl.playing = function () { return !a.paused && !a.ended; };
    ctl.seek = function (v) { if (dur()) { a.currentTime = v; position(); } draw(); };
    ctl.preview = function (v) { ui.label(fmt(v) + ' / ' + fmt(dur())); };
    ctl.step = function (d) { jump(d * 10); draw(); };
    ctl.rate = function () { a.playbackRate = rate; a.defaultPlaybackRate = rate; draw(); position(); };

    var ui = makeUI(ctl, who ? '' : 'వినండి', false);
    a.removeAttribute('controls'); a.hidden = true;
    a.parentNode.insertBefore(ui.el, a.nextSibling);
    if (who) who.classList.add('has-pl');
    a.defaultPlaybackRate = rate;
    restore();
    a.addEventListener('emptied', function () { restore(); draw(); }); // another voice picked
    a.addEventListener('loadedmetadata', function () {
      if (wantAt && wantAt < dur() - 3) a.currentTime = wantAt;
      wantAt = 0; a.playbackRate = rate; draw();
    });
    a.addEventListener('play', function () { pauseOthers(ctl); stopAll(); lockScreen(); if (ms) ms.playbackState = 'playing'; draw(); });
    a.addEventListener('pause', function () { save(); if (ms) ms.playbackState = 'paused'; draw(); });
    a.addEventListener('timeupdate', function () {
      draw();
      var now = Date.now(); if (now - lastSave > 5000) { lastSave = now; save(); }
    });
    a.addEventListener('seeked', draw);
    a.addEventListener('ended', function () { remember(key(), null); a.currentTime = 0; draw(); });
    window.addEventListener('pagehide', save);
    players.push(ctl);
    draw();
  }

  // the device voice, sentence by sentence, marking the paragraph being read
  function chunks(t) {
    var parts = t.replace(/\s+/g, ' ').split(/([.!?।॥]+\s)/), out = [], s = '';
    for (var i = 0; i < parts.length; i++) { s += parts[i]; if (i % 2 === 1 || i === parts.length - 1) { if (s.trim()) out.push(s.trim()); s = ''; } }
    return out;
  }
  function ttsPlayer(host) {
    var ctl = { tts: true }, items = [], paras = [], idx = 0, on = false, gen = 0, utter = null, shown = null;
    var key = 't:' + location.pathname;
    [].forEach.call(document.querySelectorAll('.tb-art-title, .tb-prose p, .tb-prose li, .tb-prose h2, .tb-prose h3, .tb-kd-box p, .tb-kd-box li'), function (p) {
      var list = chunks(p.textContent || '');
      if (!list.length) return;
      paras.push(items.length);
      list.forEach(function (t) { items.push({ p: p, t: t, n: paras.length }); });
    });
    if (!items.length) { host.parentNode.removeChild(host); return; }
    var s = positions()[key];
    if (s && s.i > 0 && s.i < items.length) idx = s.i;

    function mark() {
      var p = items[idx] && items[idx].p;
      if (p === shown) return;
      if (shown) shown.classList.remove('is-reading');
      shown = p || null;
      if (!shown || !on) return;
      shown.classList.add('is-reading');
      var r = shown.getBoundingClientRect();
      if (r.top < 70 || r.bottom > window.innerHeight - 20) shown.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }
    function draw() {
      var n = items[Math.min(idx, items.length - 1)].n;
      ui.draw(on, idx, items.length - 1, 'పేరా ' + n + ' / ' + paras.length);
    }
    function save() { remember(key, idx > 0 ? { i: idx } : null); }
    function speakNow() {
      var my = ++gen;
      if (idx >= items.length) { finish(); return; }
      mark(); draw();
      var u = utter = new SpeechSynthesisUtterance(items[idx].t);
      u.voice = voice; u.lang = voice.lang; u.rate = 0.8 * rate;
      u.onend = function () { if (my !== gen || !on) return; idx++; if (idx % 4 === 0) save(); speakNow(); };
      u.onerror = function () { if (my !== gen || !on) return; ctl.pause(); }; // cut off (a call, the screen locked): keep the place
      synth.speak(u);
    }
    function finish() {
      on = false; gen++; idx = 0; remember(key, null);
      if (shown) shown.classList.remove('is-reading'); shown = null;
      draw();
    }
    function restart() { if (on) { gen++; synth.cancel(); speakNow(); } else { if (shown) shown.classList.remove('is-reading'); shown = null; save(); draw(); } }
    ctl.play = function () {
      if (!voice) { hint(); return; }
      if (roman) toggleRoman();
      pauseOthers(ctl); stopAll();
      if (idx >= items.length) idx = 0;
      on = true; synth.cancel(); speakNow();
    };
    ctl.pause = function () {
      if (!on) return;
      on = false; gen++; synth.cancel(); save(); draw(); // the marked paragraph stays: that is where it carries on
    };
    ctl.playing = function () { return on; };
    ctl.seek = function (v) { idx = Math.max(0, Math.min(items.length - 1, v)); restart(); };
    ctl.preview = function (v) { var it = items[Math.max(0, Math.min(items.length - 1, v))]; ui.label('పేరా ' + it.n + ' / ' + paras.length); };
    ctl.step = function (d) {
      var p = items[Math.min(idx, items.length - 1)].n - 1, start = paras[p];
      if (d < 0) idx = (idx > start || p === 0) ? start : paras[p - 1]; // like a music player: back once = start of this one
      else if (p + 1 < paras.length) idx = paras[p + 1];
      else return;
      restart();
    };
    ctl.rate = function () { if (on) { gen++; synth.cancel(); speakNow(); } else draw(); };

    var ui = makeUI(ctl, 'వినండి · ఫోన్ గొంతులో', true);
    ui.el.classList.add('tb-kd-voice-only');
    host.parentNode.replaceChild(ui.el, host);
    // the browser stops speech when the page goes to the background (screen locked, another app):
    // pause on our side too, so play carries on from this sentence instead of the top
    document.addEventListener('visibilitychange', function () { if (document.hidden) ctl.pause(); });
    window.addEventListener('pagehide', function () { ctl.pause(); });
    players.push(ctl);
    draw();
  }

  [].forEach.call(document.querySelectorAll('.tb-kd-bar audio'), audioPlayer);
  var listenHost = document.querySelector('[data-listen]');
  if (listenHost && synth) ttsPlayer(listenHost);

  // English letters: show the Telugu text in Roman letters (and back)
  var V = {'అ':'a','ఆ':'aa','ఇ':'i','ఈ':'ee','ఉ':'u','ఊ':'oo','ఋ':'ru','ౠ':'roo','ఎ':'e','ఏ':'ē','ఐ':'ai','ఒ':'o','ఓ':'ō','ఔ':'au'};
  var S = {'ా':'aa','ి':'i','ీ':'ee','ు':'u','ూ':'oo','ృ':'ru','ౄ':'roo','ె':'e','ే':'ē','ై':'ai','ొ':'o','ో':'ō','ౌ':'au'};
  var C = {'క':'k','ఖ':'kh','గ':'g','ఘ':'gh','ఙ':'n','చ':'ch','ఛ':'chh','జ':'j','ఝ':'jh','ఞ':'n','ట':'T','ఠ':'Th','డ':'D','ఢ':'Dh','ణ':'N','త':'t','థ':'th','ద':'d','ధ':'dh','న':'n','ప':'p','ఫ':'ph','బ':'b','భ':'bh','మ':'m','య':'y','ర':'r','ఱ':'r','ల':'l','ళ':'L','వ':'v','శ':'sh','ష':'Sh','స':'s','హ':'h'};
  var MBEFORE = {'p':1,'ph':1,'b':1,'bh':1,'m':1,'y':1,'r':1,'l':1,'v':1,'sh':1,'Sh':1,'s':1,'h':1};
  function translit(s) {
    var ch = Array.from(s), out = '';
    for (var i = 0; i < ch.length; i++) {
      var c = ch[i], n = ch[i + 1];
      if (C[c] !== undefined) {
        if (c === 'క' && n === '్' && ch[i + 2] === 'ష') { out += 'ksh'; i += 2; n = ch[i + 1]; } // క్ష
        else out += C[c];
        if (n === '్') { i++; continue; }
        if (S[n] !== undefined) { out += S[n]; i++; continue; }
        out += 'a'; continue;
      }
      if (V[c] !== undefined) { out += V[c]; continue; }
      if (c === 'ం') { var nc = C[n]; out += (nc === undefined || MBEFORE[nc]) ? 'm' : 'n'; continue; }
      if (c === 'ః') { out += 'h'; continue; }
      if (c === 'ఁ' || c === '్' || c === '‌' || c === '‍' || S[c] !== undefined) continue;
      out += c;
    }
    return out;
  }
  var roman = false, saved = [];
  function toggleRoman() {
    var scopes = document.querySelectorAll('.tb-art-title, .tb-prose, .tb-kd-box');
    if (!roman) {
      saved = [];
      for (var k = 0; k < scopes.length; k++) {
        var w = document.createTreeWalker(scopes[k], NodeFilter.SHOW_TEXT, null), n, list = [];
        while ((n = w.nextNode())) list.push(n);
        list.forEach(function (t) { if (/[ఀ-౿]/.test(t.nodeValue)) { saved.push([t, t.nodeValue]); t.nodeValue = translit(t.nodeValue); } });
      }
    } else {
      saved.forEach(function (p) { p[0].nodeValue = p[1]; }); saved = [];
    }
    roman = !roman;
    var b = document.querySelectorAll('[data-roman]');
    for (var i = 0; i < b.length; i++) b[i].setAttribute('aria-pressed', roman ? 'true' : 'false');
  }
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-roman]') : null;
    if (b) { players.forEach(function (p) { if (p.tts) p.pause(); }); toggleRoman(); }
  });

  // bigger text, remembered on this device only
  function applyBig(on) {
    root.classList.toggle('tb-kd-bigtext', on);
    var b = document.querySelectorAll('[data-bigger]');
    for (var i = 0; i < b.length; i++) b[i].setAttribute('aria-pressed', on ? 'true' : 'false');
  }
  try { applyBig(localStorage.getItem('tb-kd-big') === '1'); } catch (e) {}
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-bigger]') : null;
    if (!b) return;
    var on = !root.classList.contains('tb-kd-bigtext');
    applyBig(on);
    try { localStorage.setItem('tb-kd-big', on ? '1' : '0'); } catch (e2) {}
  });
  window.addEventListener('pagehide', stopAll);
})();
</script>
JS;
}

/* ------------------------------------------------------------ styles */

function tb_kids_css() {
    return '
/* ===== kids ===== */
.tb-kd-head{background:var(--cream);border-radius:20px;padding:26px 28px;margin-bottom:22px}
.tb-kd-title{margin:6px 0 4px;font-size:clamp(26px,4vw,36px);line-height:1.3;font-weight:700}
.tb-kd-head p{margin:0;font-size:16px;color:var(--ink2);line-height:1.7}
.tb-kd-c0{--kd:#fdf0e6;--kd-b:#f3d9c3}.tb-kd-c1{--kd:#eef5ea;--kd-b:#d3e6c8}.tb-kd-c2{--kd:#eaf2f8;--kd-b:#cbe0ef}.tb-kd-c3{--kd:#f6eef8;--kd-b:#e5d2ec}
.tb-kd-tiles{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px}
.tb-home a.tb-kd-tile{display:flex;flex-direction:column;gap:4px;background:var(--kd);border:1px solid var(--kd-b);border-radius:18px;padding:20px;color:var(--ink);transition:transform .15s}
.tb-home a.tb-kd-tile:hover{transform:translateY(-2px);color:var(--ink)}
.tb-kd-tile-glyph{font-size:34px;font-weight:700;line-height:1.3;letter-spacing:2px}
.tb-kd-tile-name{font-size:21px;font-weight:700}
.tb-kd-tile-note{font-size:14px;color:var(--ink2)}
.tb-kd-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px}
.tb-kd-grid-sm{grid-template-columns:repeat(auto-fill,minmax(96px,1fr))}
.tb-kd-card{font:inherit;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;min-height:132px;background:var(--kd);border:2px solid var(--kd-b);border-radius:18px;padding:12px 8px;color:var(--ink);cursor:pointer;transition:transform .12s,border-color .12s;-webkit-tap-highlight-color:transparent}
.tb-kd-grid-sm .tb-kd-card{min-height:104px}
.tb-kd-card:hover{transform:translateY(-2px)}
.tb-kd-card:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
.tb-kd-card.is-playing{border-color:var(--gold);transform:scale(1.05);box-shadow:0 6px 18px rgba(138,98,0,.18)}
.tb-kd-big{font-size:52px;font-weight:700;line-height:1.15}
.tb-kd-grid-sm .tb-kd-big{font-size:42px}
.tb-kd-word{font-size:16px;color:var(--ink2);display:flex;align-items:center;gap:6px}
.tb-kd-emoji{font-size:20px}
.tb-kd-sign{font-size:15px;color:var(--muted)}
.tb-kd-pick{margin:0 0 16px}
.tb-kd-next{display:flex;flex-wrap:wrap;gap:10px;margin:20px 0 0;align-items:center}
.tb-kd-sel{display:inline-flex;align-items:center;gap:8px;font-size:15px}
.tb-kd-sel select{font:inherit;font-size:16px;border:1px solid #ddd5ca;border-radius:999px;padding:8px 14px;background:#fff;min-height:42px}
.tb-kd-novoice{margin:18px 0 0;background:#fff7e6;border:1px solid #f0dcae;border-radius:12px;padding:10px 14px;font-size:14px;color:var(--ink2)}
/* stories and poems */
.tb-kd-bar{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin:0 0 20px}
.tb-kd-audio{height:44px;max-width:100%;flex:1 1 280px}
/* the listen player (built by the script from the <audio> or for the device voice) */
.tb-pl{flex:1 1 100%;display:flex;align-items:center;gap:12px;background:#fdf6e3;border:1px solid #f0dfae;border-radius:18px;padding:10px 12px}
.tb-kd-has-voice .tb-pl.tb-kd-voice-only{display:flex}
.tb-pl-play{flex:none;width:54px;height:54px;border-radius:50%;border:0;background:#b22222;color:#fff;display:grid;place-items:center;cursor:pointer;padding:0;-webkit-tap-highlight-color:transparent}
.tb-pl-play:hover{background:#8f1b1b}
.tb-pl svg{width:26px;height:26px;fill:currentColor}
.tb-pl-mid{flex:1;min-width:0;display:flex;flex-direction:column;gap:2px}
.tb-pl-top{display:flex;justify-content:space-between;align-items:baseline;gap:8px;font-size:14.5px}
.tb-pl-name{font-weight:700;color:var(--ink);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tb-pl-time{color:var(--ink2);font-variant-numeric:tabular-nums;white-space:nowrap;margin-left:auto}
.tb-pl-seek{width:100%;margin:2px 0;min-height:30px;accent-color:#b22222;cursor:pointer}
.tb-pl-seek:disabled{opacity:.45;cursor:default}
.tb-pl-acts{display:flex;align-items:center;gap:6px;flex:none}
.tb-pl-sm{font:inherit;font-size:14px;font-weight:700;width:44px;height:44px;border-radius:50%;border:1px solid #e6cf8e;background:#fff;color:var(--ink);display:grid;place-items:center;cursor:pointer;padding:0;-webkit-tap-highlight-color:transparent}
.tb-pl-sm svg{width:22px;height:22px}
.tb-pl-sm svg text{fill:currentColor;font-family:system-ui,sans-serif}
.tb-pl-play:focus-visible,.tb-pl-sm:focus-visible,.tb-pl-seek:focus-visible{outline:3px solid var(--gold);outline-offset:2px}
@media(max-width:560px){.tb-pl{flex-wrap:wrap}.tb-pl-mid{flex:1 1 calc(100% - 70px)}.tb-pl-acts{flex:1 1 100%;justify-content:center;gap:18px}}
.tb-kd-btn{font:inherit;font-size:15px;font-weight:600;display:inline-flex;align-items:center;gap:6px;min-height:44px;padding:8px 16px;border-radius:999px;border:1px solid #ddd5ca;background:#fff;color:var(--ink);cursor:pointer}
.tb-kd-btn[aria-pressed=true]{background:var(--ink);border-color:var(--ink);color:#fff}
.tb-kd-voice-only{display:none}
.tb-kd-has-voice .tb-kd-voice-only{display:inline-flex}
/* reading sizes in rem: they follow the text size the reader set on their phone or browser */
.tb-story .tb-prose{font-size:1.3rem;line-height:2.05}
.tb-story .tb-prose p{margin:0 0 1.15em}
.tb-story .tb-prose img{border-radius:16px}
.tb-kd-bigtext .tb-prose,.tb-kd-bigtext .tb-kd-box{font-size:1.55rem;line-height:2}
.tb-kd-bigtext .tb-kd-moral{font-size:1.6rem}
.tb-kd-bigtext .tb-poem-verse,.tb-kd-bigtext .tb-prose blockquote{font-size:26px}
.tb-home .is-reading{background:#fff3d6;border-radius:8px;box-shadow:0 0 0 6px #fff3d6}
.tb-home .tb-prose p.tb-kd-credit{margin:1.4em 0 0;font-size:.9rem;line-height:1.6;color:var(--muted)}
.tb-kd-box{border-radius:16px;padding:16px 20px;margin:18px 0 0;font-size:1.05rem;line-height:1.9}
.tb-kd-box h2{font-size:16px;margin:0 0 6px;font-weight:700}
.tb-kd-box ul{margin:0;padding-left:20px}.tb-kd-box p{margin:0 0 6px}
.tb-kd-words{background:#eaf2f8}.tb-kd-words h2{color:#2c5a7a}
.tb-kd-words ul{list-style:none;padding:0;margin:4px 0 0;display:grid;grid-template-columns:repeat(auto-fill,minmax(min(240px,100%),1fr));gap:8px}
.tb-kd-words li{background:#fff;border-radius:12px;padding:8px 12px;line-height:1.6}
.tb-kd-words li strong{color:#2c5a7a}
/* the moral: the point of the story, so it stands out */
.tb-kd-moral{display:flex;gap:14px;align-items:flex-start;background:linear-gradient(135deg,#fff7e2,#fcebc4);border:2px solid #ecd08c;border-radius:20px;padding:20px 22px;margin:30px 0 0;font-size:1.3rem;line-height:1.85;box-shadow:0 6px 18px rgba(138,98,0,.10)}
.tb-kd-moral-ic{font-size:34px;line-height:1.1;flex:none}
.tb-kd-moral h2{font-size:15px;letter-spacing:.3px;color:#8a6200;margin:0 0 4px}
.tb-kd-moral p{font-family:"Noto Serif Telugu","Noto Sans Telugu",serif;font-weight:600;color:#4a3500;margin:0}
/* story series: where am I, what is next */
.tb-kd-series{margin:10px 0 2px;font-size:14px;font-weight:600;color:var(--gold)}
.tb-home .tb-kd-series a{color:var(--gold);text-decoration:none}.tb-home .tb-kd-series a:hover{text-decoration:underline}
.tb-kd-series-n{color:var(--muted)}
.tb-story-pic{margin:0 0 20px;border-radius:20px;overflow:hidden;background:var(--cream)}
.tb-story-pic img{display:block;width:100%;height:auto;max-height:480px;object-fit:cover}
.tb-sn{margin-top:34px}
.tb-sn-adj{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(260px,100%),1fr));gap:12px}
.tb-home a.tb-sn-btn{display:flex;flex-direction:column;justify-content:center;gap:4px;min-height:84px;border:2px solid var(--line);border-radius:18px;padding:14px 20px;color:var(--ink);background:#fff;transition:border-color .15s,transform .15s}
.tb-home a.tb-sn-btn:hover{border-color:var(--gold);transform:translateY(-1px);color:var(--ink)}
.tb-home a.tb-sn-next{text-align:right;background:#fbf4e6;border-color:#ecd08c}
.tb-sn-btn span{font-size:14px;font-weight:600;color:var(--muted)}
.tb-sn-btn strong{font-family:"Noto Serif Telugu","Noto Sans Telugu",serif;font-size:1.2rem;line-height:1.45}
.tb-sn-list{margin-top:16px;border:1px solid var(--line);border-radius:16px;background:var(--cream);padding:2px 18px}
.tb-sn-list summary{cursor:pointer;font-weight:700;font-size:16px;padding:12px 0;min-height:44px;box-sizing:border-box}
.tb-sn-list ol{margin:0 0 14px;padding-left:30px;columns:2 240px;column-gap:28px}
.tb-sn-list li{padding:5px 0;font-size:16px;break-inside:avoid}
.tb-home .tb-sn-list a{color:var(--ink)}
.tb-sn-list li.is-on::marker{color:var(--red-dd);font-weight:700}
.tb-home .tb-sn-list li.is-on a{color:var(--red-dd);font-weight:700}
.tb-kd-parts{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(200px,100%),1fr));gap:12px}
.tb-home a.tb-kd-part{display:flex;flex-direction:column;gap:4px;background:var(--kd);border:1px solid var(--kd-b);border-radius:18px;padding:16px 18px;color:var(--ink);transition:transform .15s}
.tb-home a.tb-kd-part:hover{transform:translateY(-2px);color:var(--ink)}
.tb-kd-part-n{display:inline-flex;align-items:center;justify-content:center;width:30px;height:30px;border-radius:50%;background:#fff;font-weight:700;font-size:15px}
.tb-kd-part-name{font-size:20px;font-weight:700}
.tb-kd-part-note{font-size:14px;line-height:1.6;color:var(--ink2)}
.tb-kd-part-count{margin-top:auto;padding-top:4px;font-size:14px;font-weight:600;color:var(--gold)}
.tb-kd-part-lead{margin:-6px 0 14px;font-size:15px;color:var(--ink2)}
.tb-sgrid-num{counter-reset:tbs}
.tb-sgrid-num>.tb-scard{counter-increment:tbs}
.tb-sgrid-num .tb-scard-title::before{content:counter(tbs);display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;margin-right:8px;border-radius:50%;background:var(--cream);font-family:"Noto Sans Telugu",sans-serif;font-size:14px;vertical-align:3px}
.tb-kd-meta{display:inline-flex;flex-wrap:wrap;gap:8px;margin-top:8px}
.tb-kd-pill{display:inline-block;font-size:13px;font-weight:600;border-radius:999px;padding:3px 12px;background:#eef5ea;color:#3d6b2a}
.tb-kd-pill.l2{background:#eaf2f8;color:#2c5a7a}.tb-kd-pill.l3{background:#f6eef8;color:#6b3a7a}
.tb-kd-pill.t{background:var(--chip);color:var(--chip-ink)}
/* story cards */
.tb-sgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:14px}
.tb-home a.tb-scard{display:flex;flex-direction:column;gap:8px;border:1px solid var(--line);border-radius:16px;padding:18px 20px;color:var(--ink);background:#fff}
.tb-home a.tb-scard:hover{border-color:#c9b9a3;color:var(--ink)}
.tb-scard-title{font-size:20px;font-weight:700;line-height:1.4}
.tb-scard-img{display:block;margin:-18px -20px 4px;aspect-ratio:4/3;overflow:hidden;border-radius:15px 15px 0 0;background:var(--cream)}
.tb-scard-img img{display:block;width:100%;height:100%;object-fit:cover}
.tb-scard-text{font-size:15px;color:var(--ink2);line-height:1.7}
.tb-scard-meta{display:flex;flex-wrap:wrap;gap:6px}
/* practice sheet */
.tb-ws{margin-top:22px;background:#fff;border:1px solid var(--line);border-radius:16px;padding:20px}
.tb-ws-top{display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;font-size:15px;color:var(--ink2);margin-bottom:12px}
.tb-ws-top strong{font-size:22px;color:var(--ink)}
.tb-ws-row{display:grid;grid-template-columns:repeat(8,1fr);gap:6px;margin-bottom:6px;break-inside:avoid}
.tb-ws-cell{position:relative;aspect-ratio:1/1;display:flex;align-items:center;justify-content:center;font-size:clamp(22px,4.4vw,40px);font-weight:500;border:1px solid #d9d0c4;border-radius:6px;background:#fff}
.tb-ws-cell::after{content:"";position:absolute;left:4px;right:4px;top:50%;border-top:1px dashed #e2d9cc}
.tb-ws-model{font-weight:700;color:var(--ink);background:#faf7f2}
.tb-ws-trace{color:#d6cec3}
.tb-ws-foot{margin-top:10px;font-size:12px;color:var(--muted);text-align:right}
@media(max-width:640px){
  .tb-story .tb-prose{font-size:1.2rem}
  .tb-kd-moral{font-size:1.2rem;padding:16px;gap:10px}.tb-kd-moral-ic{font-size:28px}
  .tb-sn-btn strong{font-size:1.1rem}
  .tb-kd-head{padding:20px 18px}
  .tb-kd-grid{grid-template-columns:repeat(3,1fr);gap:8px}
  .tb-kd-grid-sm{grid-template-columns:repeat(4,1fr)}
  .tb-kd-card{min-height:104px;border-radius:14px;padding:8px 4px}
  .tb-kd-big{font-size:40px}.tb-kd-grid-sm .tb-kd-big{font-size:30px}
  .tb-kd-word{font-size:13px;flex-direction:column;gap:0}.tb-kd-emoji{font-size:18px}
  .tb-kd-grid-sm .tb-kd-card{min-height:76px}
  .tb-ws{padding:12px}.tb-ws-row{gap:3px}
}
@media print{
  @page{size:A4;margin:12mm}
  .tb-header,.site-footer,footer,.tb-kd-noprint,.tb-crumbs,.tb-kd-novoice,#wpadminbar{display:none!important}
  body,.tb-home{background:#fff!important}
  html{margin-top:0!important}
  .tb-ws{border:none;padding:0;margin:0}
  .tb-ws-row{gap:2mm;margin-bottom:2mm}
  .tb-ws-cell{font-size:30px;border-color:#bbb;-webkit-print-color-adjust:exact;print-color-adjust:exact}
  .tb-ws-trace{color:#cfcfcf}
}
';
}

/* ------------------------------------------------------------ admin: duplicate stories */

/**
 * Re-importing a story batch can add a second copy of a story (the importer matches on title and date).
 * On the Posts screen, editors see how many stories in కథలు appear twice, and can send the newer
 * copies to the Trash in one click. The oldest published copy of each title is kept; a copy that has
 * a picture or a member's recording is never trashed here, it is listed for a person to decide.
 */
function tb_kids_duplicates() {
    $posts = get_posts(array(
        'post_type' => 'post', 'post_status' => array('publish', 'draft', 'pending', 'future'),
        'category_name' => 'kathalu', 'posts_per_page' => 500, 'orderby' => 'ID', 'order' => 'ASC',
        'no_found_rows' => true, 'update_post_term_cache' => false,
    ));
    $groups = array();
    foreach ($posts as $p) {
        $groups[trim(wp_strip_all_tags($p->post_title))][] = $p;
    }
    $dups = array();
    foreach ($groups as $title => $list) {
        if (count($list) < 2) {
            continue;
        }
        $keep = $list[0]; // oldest published copy, else the oldest
        foreach ($list as $p) {
            if ($p->post_status === 'publish') { $keep = $p; break; }
        }
        foreach ($list as $p) {
            if ($p->ID === $keep->ID) {
                continue;
            }
            $held = has_post_thumbnail($p)
                || get_children(array('post_parent' => $p->ID, 'post_type' => 'tb_voice', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids'));
            $dups[] = array('id' => $p->ID, 'title' => $title, 'skip' => (bool) $held);
        }
    }
    return $dups;
}

add_action('admin_notices', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->id !== 'edit-post' || !current_user_can('delete_others_posts')) {
        return;
    }
    if (isset($_GET['tb_dups_done'])) {
        echo '<div class="notice notice-success is-dismissible"><p>' . (int) $_GET['tb_dups_done'] . ' నకలు కథలు Trash లోకి వెళ్ళాయి. పొరపాటైతే Trash నుంచి తిరిగి తెచ్చుకోవచ్చు.</p></div>';
    }
    $dups = tb_kids_duplicates();
    $go = array_filter($dups, function ($d) { return !$d['skip']; });
    $held = array_filter($dups, function ($d) { return $d['skip']; });
    if ($go) {
        $url = wp_nonce_url(admin_url('admin-post.php?action=tb_kids_dedupe'), 'tb_kids_dedupe');
        echo '<div class="notice notice-warning"><p><strong>పిల్లల కథలు: ' . count($go) . ' కథలు రెండుసార్లు ఉన్నాయి</strong> (మళ్ళీ import చేసినప్పుడు వచ్చిన నకళ్ళు). '
           . 'ప్రతి కథలో పాతది ఉంచి, కొత్త నకలును Trash లోకి పంపుతాం.</p><p><a class="button button-primary" href="' . esc_url($url) . '">నకళ్ళను Trash లోకి పంపండి</a></p></div>';
    }
    if ($held) {
        $names = implode(', ', array_map(function ($d) { return esc_html($d['title']); }, $held));
        echo '<div class="notice notice-info"><p>ఈ కథలకూ రెండో నకలు ఉంది, కానీ దానికి బొమ్మ లేదా రికార్డింగ్ ఉంది కాబట్టి మేం తొలగించలేదు: ' . $names . '. ఏది ఉంచాలో మీరే చూడండి.</p></div>';
    }
    $n = empty($_GET['post_status'])
        ? (new WP_Query(array('post_type' => 'post', 'post_status' => 'draft', 'category_name' => 'kathalu', 'posts_per_page' => 1, 'fields' => 'ids')))->found_posts
        : 0;
    if ($n) {
        echo '<div class="notice notice-info"><p>పిల్లల కథలు: ' . (int) $n . ' కథలు ఇంకా draft లో ఉన్నాయి. <a href="' . esc_url(admin_url('edit.php?post_status=draft&category_name=kathalu')) . '">చూడండి</a></p></div>';
    }
});

add_action('admin_post_tb_kids_dedupe', function () {
    if (!current_user_can('delete_others_posts')) {
        wp_die('అనుమతి లేదు.', 403);
    }
    check_admin_referer('tb_kids_dedupe');
    $n = 0;
    foreach (tb_kids_duplicates() as $d) {
        if (!$d['skip'] && wp_trash_post($d['id'])) {
            $n++;
        }
    }
    wp_safe_redirect(admin_url('edit.php?tb_dups_done=' . $n));
    exit;
});
