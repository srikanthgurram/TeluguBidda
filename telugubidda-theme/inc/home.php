<?php
/**
 * Homepage data. Everything that changes daily comes from the Telugu Bidda Home plugin, so the
 * site, the old shortcode homepage and (later) the app API all show the same picks on the same day.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** All the homepage needs, gathered once. Missing plugin → mostly empty, and the template copes. */
function tbt_home_data() {
    $d = array(
        'date' => '', 'pc' => null, 'proverb' => null, 'poem' => null, 'idiom' => null,
        'occasion' => null, 'otd' => array(), 'spot' => null, 'feed' => array(), 'liked' => array(),
        'cats' => array(), 'stories' => array(), 'gallery' => array(), 'top' => array(), 'lead' => null,
    );
    if (!tbt_has_plugin()) {
        return $d;
    }
    $d['date']     = tb_home_te_date();
    $d['pc']       = function_exists('tb_panchang') ? tb_panchang() : null;
    $d['proverb']  = tb_home_daily_pick('samethalu', 0);
    $d['poem']     = tb_home_daily_pick('padyalu', 100);
    $d['idiom']    = tb_home_daily_pick('jatheeyalu', 200);
    $d['occasion'] = tb_home_occasion_today();
    $d['otd']      = tb_home_on_this_day(3);
    $d['spot']     = tb_home_spotlight();
    $d['feed']     = tb_home_feed(6);
    $d['liked']    = tb_home_most_liked(6);
    $d['gallery']  = tb_home_gallery(6);
    $d['top']      = function_exists('tb_collab_top_contributors') ? tb_collab_top_contributors(8) : array();
    $d['lead']     = tbt_home_lead();

    $salt = 0;
    foreach (array_keys(tb_home_categories()) as $slug) {
        $term = get_term_by('slug', $slug, 'category');
        if (!$term || (int) $term->count < 1) {
            continue;
        }
        $pick = tb_home_daily_slice($term, 1, 7 + $salt++ * 13);
        $d['cats'][] = array('term' => $term, 'pick' => $pick ? reset($pick) : null);
    }

    $kc = get_term_by('slug', 'kathalu', 'category');
    if ($kc) {
        $d['stories'] = tb_home_daily_slice($kc, 3, 3);
    }
    return $d;
}

/** The card beside the feed: an invitation for visitors, a writing/review nudge for members. */
function tbt_home_side_card() {
    $submit = home_url('/submit-telugubidda/');
    if (!is_user_logged_in()) {
        $can_join = (bool) get_option('users_can_register');
        ob_start(); ?>
        <div class="tbt-join">
          <span class="tbt-kicker">మీరూ రాయవచ్చు</span>
          <strong class="tbt-serif">మీ రచనకూ ఇక్కడ చోటుంది</strong>
          <p>కథ, కవిత, వ్యాసం, సామెత, మీ ఇంటి ముగ్గు: ఏదైనా పంచుకోండి.<?php if ($can_join) : ?> ఉచిత ఖాతాతో మీ రచనలన్నీ ఒకే చోట చూసుకోండి.<?php endif; ?></p>
          <p class="tbt-note"><?php echo tbt_icon('shield', 16); ?>మా బృందం ప్రతి రచనను చదివి, ఎంపికైనవాటిని మీ పేరుతోనే ప్రచురిస్తుంది.</p>
          <div class="tbt-row">
            <?php if ($can_join) : ?>
              <a class="tbt-btn tbt-btn-primary" href="<?php echo esc_url(wp_registration_url()); ?>">సభ్యులుగా చేరండి</a>
              <a class="tbt-link" href="<?php echo esc_url($submit); ?>">ఖాతా లేకుండా పంపండి</a>
            <?php else : ?>
              <a class="tbt-btn tbt-btn-primary" href="<?php echo esc_url($submit); ?>"><?php echo tbt_icon('pen', 18); ?>రచన పంపండి</a>
            <?php endif; ?>
          </div>
        </div>
        <?php return ob_get_clean();
    }
    if (!current_user_can('edit_posts')) {
        return '';
    }
    $staff   = current_user_can('publish_posts');
    $pq      = new WP_Query(array(
        'post_type' => 'post', 'post_status' => 'pending', 'fields' => 'ids', 'posts_per_page' => 1,
        'author' => $staff ? '' : get_current_user_id(), 'no_found_rows' => false,
    ));
    $pending = (int) $pq->found_posts;
    ob_start(); ?>
    <div class="tbt-join">
      <span class="tbt-kicker"><?php echo $staff ? 'నిర్వహణ' : 'మీ రచనలు'; ?></span>
      <strong class="tbt-serif">ఈ రోజు ఏం రాస్తున్నారు?</strong>
      <p><?php
        if ($staff) {
            echo $pending ? 'సమీక్ష కోసం <b>' . (int) $pending . '</b> రచనలు వేచి ఉన్నాయి.' : 'సమీక్షకు ఏ రచనలూ వేచి లేవు.';
        } else {
            echo $pending ? 'మీ <b>' . (int) $pending . '</b> రచనలు సమీక్షలో ఉన్నాయి.' : 'కొత్త రచన మొదలుపెట్టండి. సమీక్ష తర్వాత మీ పేరుతో ఇక్కడ కనిపిస్తుంది.';
        }
      ?></p>
      <div class="tbt-row">
        <a class="tbt-btn tbt-btn-primary" href="<?php echo esc_url(admin_url('post-new.php')); ?>"><?php echo tbt_icon('pen', 18); ?>కొత్త రచన</a>
        <?php if ($staff && $pending) : ?>
          <a class="tbt-link" href="<?php echo esc_url(admin_url('edit.php?post_status=pending&post_type=post')); ?>">సమీక్షించండి</a>
        <?php else : ?>
          <a class="tbt-link" href="<?php echo esc_url(admin_url('edit.php')); ?>">నా రచనలు</a>
        <?php endif; ?>
      </div>
    </div>
    <?php return ob_get_clean();
}

/**
 * What leads the hero instead of the proverb: a featured post, else today's festival, else null
 * (then the proverb leads). Both come from the plugin (includes/featured.php).
 */
function tbt_home_lead() {
    if (function_exists('tb_home_featured_post') && ($p = tb_home_featured_post())) {
        $cat = tb_home_post_cat($p);
        $img = get_the_post_thumbnail_url($p, 'large');
        if (!$img && ($first = tb_home_first_image($p))) {
            $img = tb_img($first, 900);
        }
        $text = has_excerpt($p) ? wp_strip_all_tags(get_the_excerpt($p)) : tbt_lead_text($p, 180);
        return array(
            'kind'    => 'post',
            'kicker'  => $cat ? 'ప్రత్యేకం · ' . $cat->name : 'ప్రత్యేకం',
            'title'   => get_the_title($p),
            'text'    => $text !== get_the_title($p) ? $text : '',
            'url'     => get_permalink($p),
            'cta'     => 'చదవండి',
            'img'     => $img,
            'size'    => $img ? tbt_img_size($img) : null,
            'audio'   => tbt_post_audio($p),
            'related' => array(),
        );
    }
    if (function_exists('tb_home_festival_today') && ($f = tb_home_festival_today())) {
        return array(
            'kind'    => 'festival',
            'kicker'  => 'నేటి పండుగ',
            'title'   => $f['greeting'],
            'text'    => 'తెలుగు బిడ్డ తరఫున మీకు, మీ కుటుంబానికి ' . $f['greeting'] . '.',
            'url'     => home_url('/'),
            'cta'     => '',
            'img'     => $f['img'] ? tb_img($f['img'], 900) : '',
            'size'    => $f['img'] ? tbt_img_size(tb_img($f['img'], 900)) : null,
            'audio'   => array(),
            'related' => array_filter(array_map('get_post', $f['related'])),
            'search'  => $f['search'],
        );
    }
    return null;
}

/** Pixel size of an image in the uploads folder, so the hero never stretches or crops it. */
function tbt_img_size($url) {
    $up   = wp_get_upload_dir();
    $path = (string) wp_parse_url($url, PHP_URL_PATH);
    $base = rtrim((string) wp_parse_url($up['baseurl'], PHP_URL_PATH), '/');
    if ($base === '' || strpos($path, $base . '/') !== 0) {
        return null;
    }
    $file = $up['basedir'] . '/' . rawurldecode(substr($path, strlen($base) + 1));
    $real = realpath($file);
    if (!$real || strpos($real, realpath($up['basedir'])) !== 0) {
        return null;
    }
    $s = @getimagesize($real);
    return $s ? array('w' => (int) $s[0], 'h' => (int) $s[1]) : null;
}

/** Audio files in a post ([audio] shortcodes or rendered players), with readable names. */
function tbt_post_audio($p) {
    $out = array();
    if (preg_match_all('~\[audio[^\]]*?\b(?:src|mp3)="([^"]+)"|<(?:source|audio)\b[^>]*?\bsrc="([^"]+\.(?:mp3|m4a|ogg|wav)[^"]*)"~i', $p->post_content, $m, PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $src = html_entity_decode(!empty($hit[2]) ? $hit[2] : $hit[1]);
            $src = preg_replace('~\?_=\d+$~', '', $src);
            if (isset($out[$src])) {
                continue;
            }
            $name = rawurldecode(pathinfo((string) wp_parse_url($src, PHP_URL_PATH), PATHINFO_FILENAME));
            $out[$src] = array('src' => $src, 'name' => trim(preg_replace('~_\d+$~', '', $name)));
        }
    }
    return array_values($out);
}

/** A short text from the post, without players, shortcodes or bare file names. */
function tbt_lead_text($p, $len) {
    $c = preg_replace('~<audio\b.*?</audio>~is', ' ', $p->post_content);
    $c = preg_replace('~\[(audio|video|playlist|caption|embed)\b.*?(\[/\1\]|\])~is', ' ', $c);
    $c = strip_shortcodes($c);
    $c = preg_replace('~(^|>)[^<>]*\.(mp3|m4a|ogg|wav)\s*(?=<|$)~im', '$1', $c); // "Song name.mp3" labels
    $c = html_entity_decode(wp_strip_all_tags($c), ENT_QUOTES, 'UTF-8');
    $c = preg_replace('~\S+\.(mp3|m4a|ogg|wav|jpe?g|png|gif|pdf)\b~i', ' ', $c);
    $c = trim(preg_replace('~\s+~u', ' ', $c));
    return mb_strlen($c) < 20 ? '' : tb_home_trim($c, $len);
}

/** The "నేటి పద్యం" card: the first lines, the meaning, and a link. */
function tbt_poem_card($p) {
    if (!$p) {
        return;
    }
    $meaning = function_exists('tb_tpl_poem_meaning') ? tb_tpl_poem_meaning($p, 170) : ''; ?>
    <article class="tbt-poem-card">
      <div class="tbt-dots tbt-dots-corner" aria-hidden="true"></div>
      <span class="tbt-kicker">నేటి పద్యం</span>
      <p class="tbt-verse"><?php echo nl2br(esc_html(tb_home_poem_lines($p, 4))); ?></p>
      <?php if ($meaning !== '') : ?>
        <div class="tbt-meaning"><b>తాత్పర్యము</b><p><?php echo esc_html($meaning); ?></p></div>
      <?php endif; ?>
      <a class="tbt-more" href="<?php echo esc_url(get_permalink($p)); ?>">పూర్తిగా చదవండి →</a>
    </article>
    <?php
}
