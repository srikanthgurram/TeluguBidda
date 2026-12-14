<?php
/**
 * Telugu Bidda page templates: category / tag / search listings and single posts,
 * drawn in the same design as the homepage (shared header, fonts, colours).
 *
 * The theme's own templates are bypassed for these views only. Switch it off under
 * Settings → Reading ("Telugu Bidda డిజైన్") to fall back to the theme at once.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ------------------------------------------------------------ on / off */

function tb_tpl_on() {
    return get_option('tb_home_templates', '1') === '1';
}

add_action('admin_init', function () {
    register_setting('reading', 'tb_home_templates', array(
        'type'              => 'string',
        'default'           => '1',
        'sanitize_callback' => function ($v) { return $v === '1' ? '1' : '0'; },
    ));
    add_settings_field('tb_home_templates', 'Telugu Bidda డిజైన్', function () {
        echo '<label><input type="checkbox" name="tb_home_templates" value="1" ' . checked(tb_tpl_on(), true, false) . '> '
           . 'విభాగాలు, టపాలు, వెతుకులాట పేజీలను హోమ్‌పేజీ డిజైన్‌లో చూపించండి</label>'
           . '<p class="description">ఆపివేస్తే థీమ్ డిజైన్ తిరిగి వస్తుంది.</p>';
    }, 'reading');
});

/* ------------------------------------------------------------ routing */

add_filter('template_include', function ($template) {
    if (!tb_tpl_on() || is_feed() || is_embed()) {
        return $template;
    }
    if (is_category() || is_tag() || is_search() || is_author() || is_date()) {
        return __DIR__ . '/../templates/archive.php';
    }
    if (is_singular('post')) {
        return __DIR__ . '/../templates/single.php';
    }
    if (is_404()) {
        return __DIR__ . '/../templates/page.php';
    }
    if (is_page() && !is_front_page()) {
        $p = get_queried_object();
        // the homepage shortcode draws its own header: leave any page that uses it to the theme
        if ($p && !has_shortcode((string) $p->post_content, 'telugubidda_home')) {
            return __DIR__ . '/../templates/page.php';
        }
    }
    return $template;
}, 99);

add_filter('query_vars', function ($v) {
    $v[] = 'tb_letter';
    return $v;
});

/** Telugu initial letters, in alphabet order (vowels, then consonants). */
function tb_tpl_alphabet() {
    return array('అ','ఆ','ఇ','ఈ','ఉ','ఊ','ఋ','ఎ','ఏ','ఐ','ఒ','ఓ','ఔ',
        'క','ఖ','గ','ఘ','చ','ఛ','జ','ఝ','ట','ఠ','డ','ఢ','ణ','త','థ','ద','ధ','న',
        'ప','ఫ','బ','భ','మ','య','ర','ఱ','ల','ళ','వ','శ','ష','స','హ');
}

/** The ?tb_letter= value, only if it is one of the alphabet's letters. */
function tb_tpl_letter() {
    $l = get_query_var('tb_letter');
    return (is_string($l) && in_array($l, tb_tpl_alphabet(), true)) ? $l : '';
}

/** How a category is listed. */
function tb_tpl_type($slug) {
    $map = array(
        'samethalu'  => 'quote',
        'jatheeyalu' => 'idiom',
        'padyalu'    => 'poem',
        'kavithalu'  => 'poem',
        'muggulu'    => 'gallery',
        'kathalu'    => 'story',
    );
    return isset($map[$slug]) ? $map[$slug] : 'list';
}

/** Per-category wording: [description, noun for the count, call to action]. */
function tb_tpl_words($slug) {
    $w = array(
        'samethalu'         => array('తరతరాల అనుభవాన్ని ఒక్క వాక్యంలో చెప్పే తెలుగు సామెతలు.', 'సామెతలు', 'మీకు తెలిసిన సామెత ఇక్కడ లేదా?'),
        'padyalu'           => array('వేమన, సుమతీ శతకాల పద్యాలు — తాత్పర్యంతో సహా.', 'పద్యాలు', 'మీకు నచ్చిన పద్యం ఇక్కడ లేదా?'),
        'jatheeyalu'        => array('తెలుగు జాతీయాలు — వాటి అర్థం, ఎలా పుట్టాయో.', 'జాతీయాలు', 'మీకు తెలిసిన జాతీయం పంచుకోండి'),
        'vyasalu'           => array('తెలుగు భాష, చరిత్ర, సంస్కృతిపై వ్యాసాలు.', 'వ్యాసాలు', 'మీ వ్యాసాన్ని పంచుకోండి'),
        'charitralo-eeroju' => array('చరిత్రలో ఈ రోజు జరిగిన విశేషాలు, మహనీయుల జయంతులు.', 'విశేషాలు', 'మీకు తెలిసిన విశేషం పంపండి'),
        'muggulu'           => array('చుక్కల ముగ్గులు, రంగవల్లులు — పాఠకులు పంపినవి కూడా.', 'ముగ్గులు', 'మీ ఇంటి ముగ్గు ఫొటో పంపండి'),
        'kavithalu'         => array('పాఠకులు, సభ్యులు రాసిన కవితలు.', 'కవితలు', 'మీ కవితను పంచుకోండి'),
        'patalu'            => array('తెలుగు పాటలు, గేయాలు.', 'పాటలు', 'మీకు నచ్చిన పాట పంచుకోండి'),
        'kathalu'           => array('పిల్లల కోసం చిన్న చిన్న తెలుగు కథలు — చదవండి, వినండి.', 'కథలు', 'మీకు తెలిసిన కథ పంపండి'),
    );
    return isset($w[$slug]) ? $w[$slug] : array('', 'రచనలు', 'మీ రచనను పంచుకోండి');
}

// Page sizes per layout, and A–Z browsing.
add_action('pre_get_posts', function ($q) {
    if (is_admin() || !$q->is_main_query() || !tb_tpl_on()) {
        return;
    }
    if ($q->is_search()) {
        $q->set('post_type', 'post');
        $q->set('posts_per_page', 15);
        return;
    }
    if (!$q->is_category() && !$q->is_tag()) {
        return;
    }
    $slug = $q->is_category() ? (string) $q->get('category_name') : '';
    if ($slug !== '' && strpos($slug, '/') !== false) {
        $slug = basename($slug);
    }
    // a story part's tag page lists its stories itself (tb_kids_series_archive): keep the main query small
    if ($q->is_tag() && function_exists('tb_kids_series_desc') && tb_kids_series_desc((string) $q->get('tag')) !== '') {
        $q->set('posts_per_page', 1);
        return;
    }
    $sizes = array('quote' => 30, 'idiom' => 18, 'poem' => 12, 'gallery' => 60, 'list' => 12, 'story' => 12);
    $q->set('posts_per_page', $sizes[tb_tpl_type($slug)]);

    $l = tb_tpl_letter();
    if ($l !== '') {
        $q->set('orderby', 'title');
        $q->set('order', 'ASC');
        add_filter('posts_where', function ($where, $query) use ($l) {
            global $wpdb;
            if ($query->is_main_query()) {
                $where .= $wpdb->prepare(" AND {$wpdb->posts}.post_title LIKE %s", $wpdb->esc_like($l) . '%');
            }
            return $where;
        }, 10, 2);
    }
});

/** Initial letters that actually have posts in this category (cached 12h). */
function tb_tpl_letters($term) {
    $key = 'tb_letters_' . $term->term_id;
    $have = get_transient($key);
    if ($have === false) {
        global $wpdb;
        $firsts = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT LEFT(TRIM(p.post_title), 1) FROM {$wpdb->posts} p
             JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
             WHERE tr.term_taxonomy_id = %d AND p.post_type = 'post' AND p.post_status = 'publish'",
            $term->term_taxonomy_id
        ));
        $have = array_values(array_intersect(tb_tpl_alphabet(), (array) $firsts));
        set_transient($key, $have, 12 * HOUR_IN_SECONDS);
    }
    return $have;
}

/* ------------------------------------------------------------ helpers */

/** Should this post show its date? Timeless pieces (proverbs, poems…) don't; news-like and recent ones do. */
function tb_tpl_show_date($post) {
    if (has_category('charitralo-eeroju', $post) || has_category('vyasalu', $post)) {
        return true;
    }
    return (time() - get_post_time('U', true, $post)) < YEAR_IN_SECONDS;
}

/** Contributor credit name, if the post came from a member or guest. */
/** A small "edit" link for people who may edit this post; empty for everyone else. */
function tb_tpl_edit_link($post) {
    if (!is_user_logged_in() || !current_user_can('edit_post', $post->ID)) {
        return '';
    }
    $url = get_edit_post_link($post->ID);
    return $url ? '<a class="tb-edit" href="' . esc_url($url) . '">✏️ సవరించండి</a>' : '';
}

function tb_tpl_credit($post) {
    if (!get_post_meta($post->ID, '_tb_contributor', true)) {
        return '';
    }
    return function_exists('tb_collab_credit_name') ? (string) tb_collab_credit_name($post->ID) : (string) get_post_meta($post->ID, '_tb_contributor_name', true);
}

/** The meaning (తాత్పర్యం) part of a poem, as plain text. */
function tb_tpl_poem_meaning($post, $len = 140) {
    $html = $post->post_content;
    $pos  = strpos($html, 'తాత్పర్య');
    if ($pos === false) {
        return '';
    }
    $rest = substr($html, $pos);
    $rest = preg_replace('#^.*?</h[1-6]>#su', '', $rest, 1);
    $rest = preg_replace('#^తాత్పర్య[^\s<]*#u', '', $rest);
    $txt  = html_entity_decode(wp_strip_all_tags($rest), ENT_QUOTES, 'UTF-8');
    $txt  = preg_replace('/^[\s:：\-–—]+/u', '', $txt);
    return tb_home_trim($txt, $len);
}

/** A post's date in Telugu, e.g. "10 ఏప్రిల్ 2013". */
function tb_tpl_date($post) {
    return tb_home_te_short_date((int) get_post_time('U', false, $post), true);
}

/** Drop a heading at the very top of a post body when it only repeats the title. */
function tb_tpl_strip_title_heading($html, $title) {
    if (preg_match('#^\s*(?:<p>\s*(?:&nbsp;)?\s*</p>\s*)*<h[1-3][^>]*>(.*?)</h[1-3]>#su', $html, $m)
        && tb_tpl_plain($m[1]) === tb_tpl_plain($title)) {
        return substr($html, strlen($m[0]));
    }
    return $html;
}

/** A muggu's own description (the text under its "వివరణ" heading), or ''. */
function tb_tpl_muggu_desc($post) {
    $html = $post->post_content;
    if (preg_match('#వివరణ\s*</h[1-6]>(.*)$#su', $html, $m)) {
        $t = tb_tpl_plain($m[1]);
    } else {
        $t = tb_tpl_plain(preg_replace('#<img[^>]*>#i', '', $html));
    }
    return ($t === '' || $t === tb_tpl_plain($post->post_title)) ? '' : tb_home_trim($t, 90);
}

/** Plain text of a post, for comparing with its title. */
function tb_tpl_plain($html) {
    return trim(preg_replace('/\s+/u', ' ', html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES, 'UTF-8')));
}

function tb_tpl_wa($post) {
    return 'https://api.whatsapp.com/send?text=' . rawurlencode(get_the_title($post) . ' — ' . get_permalink($post));
}

function tb_tpl_crumbs($items) {
    echo '<nav class="tb-crumbs" aria-label="breadcrumb"><a href="' . esc_url(home_url('/')) . '">హోమ్</a>';
    foreach ($items as $label => $url) {
        echo '<span aria-hidden="true">›</span>';
        echo $url ? '<a href="' . esc_url($url) . '">' . esc_html($label) . '</a>' : '<span>' . esc_html($label) . '</span>';
    }
    echo '</nav>';
}

/** Call-to-action band at the end of a page. */
function tb_tpl_cta($title) {
    $submit = home_url('/submit-telugubidda/');
    $logged = is_user_logged_in();
    ?>
    <section class="tb-band">
      <div>
        <div class="tb-band-title tb-serif"><?php echo esc_html($title); ?></div>
        <p>సమీక్ష తర్వాత మీ పేరుతోనే ఇక్కడ ప్రచురిస్తాం.</p>
      </div>
      <div class="tb-band-acts">
        <?php if ($logged && current_user_can('edit_posts')) : ?>
          <a class="tb-btn-gold" href="<?php echo esc_url(admin_url('post-new.php')); ?>">కొత్త రచన రాయండి</a>
        <?php elseif (!$logged && get_option('users_can_register')) : ?>
          <a class="tb-btn-gold" href="<?php echo esc_url(wp_registration_url()); ?>">సభ్యులుగా చేరండి</a>
          <a class="tb-btn-line" href="<?php echo esc_url($submit); ?>">ఖాతా లేకుండా పంపండి</a>
        <?php else : ?>
          <a class="tb-btn-gold" href="<?php echo esc_url($submit); ?>">రచన పంపండి</a>
        <?php endif; ?>
      </div>
    </section>
    <?php
}

/* ------------------------------------------------------------ page frame */

/**
 * True when the Telugu Bidda theme is active: it then draws the page frame (head, header,
 * footer, fonts) and these templates only draw the page body inside it.
 */
function tb_theme_frame() {
    return current_theme_supports('telugubidda');
}

function tb_tpl_open() {
    if (is_singular() && comments_open() && get_option('thread_comments')) {
        wp_enqueue_script('comment-reply');
    }
    if (tb_theme_frame()) {
        add_action('wp_head', function () { echo tb_home_assets(); }, 20);
        get_header();
        echo '<div id="tbt-main" class="tb-home">';
        return;
    }
    ?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (!current_theme_supports('title-tag')) : ?><title><?php echo esc_html(wp_get_document_title()); ?></title><?php endif; ?>
<?php wp_head(); ?>
<?php echo tb_home_assets(); ?>
</head>
<body <?php body_class('tb-page'); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<div class="tb-home">
<?php echo tb_home_header_html();
}

function tb_tpl_close() {
    echo tb_home_scripts();
    if (!empty($GLOBALS['tb_tpl_lightbox'])) {
        echo tb_tpl_lightbox_js();
    }
    if (!empty($GLOBALS['tb_kids_js'])) {
        echo tb_kids_js();
    }
    echo '</div>'; // .tb-home
    if (tb_theme_frame()) {
        get_footer();
        return;
    }
    if (function_exists('block_template_part') && function_exists('wp_is_block_theme') && wp_is_block_theme()) {
        echo '<footer class="site-footer wp-block-template-part">';
        block_template_part('footer');
        echo '</footer>';
    }
    echo '</div>'; // .wp-site-blocks
    wp_footer();
    echo '</body></html>';
}

/* ------------------------------------------------------------ listing items */

function tb_tpl_item($post, $type, $show_cat = false) {
    $url   = get_permalink($post);
    $title = get_the_title($post);
    switch ($type) {
        case 'quote': ?>
          <article class="tb-q">
            <a class="tb-q-text tb-serif" href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a>
            <div class="tb-q-acts">
              <a href="<?php echo esc_url(tb_tpl_wa($post)); ?>" target="_blank" rel="noopener nofollow" aria-label="వాట్సాప్‌లో పంపండి"><?php echo tb_home_icon('share', 15); ?>పంపండి</a>
              <?php $nc = (int) get_comments_number($post); ?>
              <a href="<?php echo esc_url($url . ($nc ? '#comments' : '')); ?>"><?php echo tb_home_icon('chat', 15); ?><?php echo $nc ? (int) $nc . ' వ్యాఖ్యలు' : 'అర్థం చెప్పండి'; ?></a>
            </div>
          </article>
        <?php break;

        case 'idiom': ?>
          <a class="tb-card" href="<?php echo esc_url($url); ?>">
            <span class="tb-card-title tb-serif"><?php echo esc_html($title); ?></span>
            <span class="tb-card-text"><?php echo esc_html(tb_home_snippet($post, 140)); ?></span>
          </a>
        <?php break;

        case 'poem':
            $meaning = tb_tpl_poem_meaning($post); ?>
          <a class="tb-poem" href="<?php echo esc_url($url); ?>">
            <span class="tb-poem-verse"><?php echo esc_html(tb_home_poem_lines($post, $meaning ? 4 : 6)); ?></span>
            <?php if ($meaning) : ?>
              <span class="tb-poem-meaning"><b>తాత్పర్యం:</b> <?php echo esc_html($meaning); ?></span>
            <?php endif; ?>
          </a>
        <?php break;

        case 'gallery':
            $img = tb_home_first_image($post);
            if (!$img) {
                break;
            }
            $GLOBALS['tb_tpl_lightbox'] = true;
            $desc   = tb_tpl_muggu_desc($post);
            $credit = tb_tpl_credit($post); ?>
          <a class="tb-gcard" href="<?php echo esc_url($url); ?>" data-tb-lb
             data-full="<?php echo esc_url(tb_img($img, 1600)); ?>"
             data-cap="<?php echo esc_attr($desc); ?>"
             data-by="<?php echo esc_attr($credit ? 'అందించినవారు: ' . $credit : ''); ?>"
             data-wa="<?php echo esc_url(tb_tpl_wa($post)); ?>">
            <span class="tb-gcard-img"><img src="<?php echo esc_url(tb_img($img, 640)); ?>" alt="<?php echo esc_attr($desc !== '' ? $desc : $title); ?>" loading="lazy"></span>
            <?php if ($desc !== '') : ?><span class="tb-gcard-t"><?php echo esc_html($desc); ?></span><?php endif; ?>
            <?php if ($credit) : ?><span class="tb-gcard-by"><?php echo esc_html($credit); ?></span><?php endif; ?>
          </a>
        <?php break;

        case 'story':
            $lvl  = tb_kids_level($post);
            $body = tb_kids_story_parts(tb_tpl_strip_title_heading($post->post_content, $title))[0]; ?>
          <a class="tb-scard" href="<?php echo esc_url($url); ?>">
            <?php if (has_post_thumbnail($post)) : // pictures come later: the card grows one when a story gets a featured image ?>
              <span class="tb-scard-img"><?php echo get_the_post_thumbnail($post, 'medium_large', array('alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 640px) 100vw, 360px')); ?></span>
            <?php endif; ?>
            <span class="tb-scard-title tb-serif"><?php echo esc_html($title); ?></span>
            <span class="tb-scard-text"><?php echo esc_html(tb_home_trim(tb_tpl_plain($body), 120)); ?></span>
            <span class="tb-scard-meta">
              <?php if ($lvl) : ?><span class="tb-kd-pill l<?php echo (int) $lvl; ?>"><?php echo esc_html(tb_kids_levels()[$lvl]); ?></span><?php endif; ?>
              <span class="tb-kd-pill t"><?php echo (int) tb_kids_minutes($post); ?> నిమిషాలు<?php echo tb_kids_audio_url($post) ? ' · 🔊' : ''; ?></span>
            </span>
          </a>
        <?php break;

        default:
            $img     = tb_home_first_image($post);
            $snippet = tb_home_trim(tb_tpl_plain(tb_tpl_strip_title_heading($post->post_content, $title)), 180);
            $credit  = tb_tpl_credit($post);
            $cat     = $show_cat ? tb_home_post_cat($post) : null; ?>
          <article class="tb-row">
            <div class="tb-row-body">
              <?php if ($cat || $credit || tb_tpl_show_date($post)) : ?>
                <div class="tb-feed-meta">
                  <?php if ($cat) : ?><span class="tb-badge"><?php echo esc_html($cat->name); ?></span><?php endif; ?>
                  <?php if ($credit) : ?><strong><?php echo esc_html($credit); ?></strong><?php endif; ?>
                  <?php if (tb_tpl_show_date($post)) : ?><time datetime="<?php echo esc_attr(get_post_time('c', true, $post)); ?>" data-rel><?php echo esc_html(tb_tpl_date($post)); ?></time><?php endif; ?>
                </div>
              <?php endif; ?>
              <a class="tb-row-title tb-serif" href="<?php echo esc_url($url); ?>"><?php echo esc_html($title); ?></a>
              <?php if ($snippet !== '' && $snippet !== tb_tpl_plain($title)) : ?><p class="tb-feed-text"><?php echo esc_html($snippet); ?></p><?php endif; ?>
            </div>
            <?php if ($img) : ?><a class="tb-feed-thumb" href="<?php echo esc_url($url); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url(tb_img($img, 240)); ?>" alt="" loading="lazy"></a><?php endif; ?>
          </article>
        <?php
    }
}

function tb_tpl_pager() {
    $links = paginate_links(array(
        'mid_size'  => 1,
        'prev_text' => '← ముందువి',
        'next_text' => 'తర్వాతవి →',
        'type'      => 'array',
    ));
    if ($links) {
        echo '<nav class="tb-pager" aria-label="పేజీలు">' . implode('', $links) . '</nav>';
    }
}

/* ------------------------------------------------------------ slideshow */

/** Full-screen photo viewer for [data-tb-lb] links: swipe, arrow keys, play/pause. */
function tb_tpl_lightbox_js() {
    $js = <<<'JS'
(function(){
  var links=[].slice.call(document.querySelectorAll('a[data-tb-lb]'));
  if(!links.length)return;
  var ic={
    prev:'<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>',
    next:'<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>',
    close:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>',
    play:'<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg>',
    pause:'<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 4h4v16H6zM14 4h4v16h-4z"/></svg>'
  };
  var box=document.createElement('div');
  box.className='tb-lb';box.hidden=true;
  box.setAttribute('role','dialog');box.setAttribute('aria-modal','true');box.setAttribute('aria-label','ముగ్గుల స్లైడ్‌షో');
  box.innerHTML='<div class="tb-lb-bar"><i></i></div>'
    +'<div class="tb-lb-top"><span class="tb-lb-count" aria-live="polite"></span><div class="tb-lb-btns">'
    +'<button type="button" class="tb-lb-play"></button>'
    +'<button type="button" class="tb-lb-close" aria-label="మూసివేయి">'+ic.close+'</button></div></div>'
    +'<div class="tb-lb-stage"><button type="button" class="tb-lb-nav tb-lb-prev" aria-label="ముందుది">'+ic.prev+'</button>'
    +'<figure class="tb-lb-fig"><img class="tb-lb-img" alt=""><figcaption class="tb-lb-cap"><span class="tb-lb-t"></span><span class="tb-lb-by"></span>'
    +'<span class="tb-lb-links"><a class="tb-lb-page" href="#">పూర్తి పేజీ →</a><a class="tb-lb-wa" href="#" target="_blank" rel="noopener nofollow">వాట్సాప్‌లో పంపండి</a></span></figcaption></figure>'
    +'<button type="button" class="tb-lb-nav tb-lb-next" aria-label="తర్వాతది">'+ic.next+'</button></div>';
  document.body.appendChild(box);
  var q=function(s){return box.querySelector(s);};
  var img=q('.tb-lb-img'),bar=q('.tb-lb-bar i'),playBtn=q('.tb-lb-play');
  var cur=0,timer=null,lastFocus=null,cache={};
  function pre(i){var u=links[(i+links.length)%links.length].getAttribute('data-full');if(u&&!cache[u]){cache[u]=new Image();cache[u].src=u;}}
  function show(i){
    cur=(i+links.length)%links.length;
    var a=links[cur],src=a.getAttribute('data-full')||a.querySelector('img').src;
    img.classList.add('is-loading');
    img.onload=function(){img.classList.remove('is-loading');};
    img.src=src;
    img.alt=(a.querySelector('img')||{}).alt||'';
    q('.tb-lb-t').textContent=a.getAttribute('data-cap')||'';
    q('.tb-lb-by').textContent=a.getAttribute('data-by')||'';
    q('.tb-lb-page').href=a.href;
    q('.tb-lb-wa').href=a.getAttribute('data-wa')||a.href;
    q('.tb-lb-count').textContent=(cur+1)+' / '+links.length;
    if(timer){bar.style.animation='none';void bar.offsetWidth;bar.style.animation='';}
    pre(cur+1);pre(cur-1);
  }
  function setPlay(on){
    clearInterval(timer);timer=null;
    box.classList.toggle('is-playing',on);
    playBtn.innerHTML=on?ic.pause+'<span>ఆపు</span>':ic.play+'<span>స్లైడ్‌షో</span>';
    playBtn.setAttribute('aria-pressed',on?'true':'false');
    if(on){timer=setInterval(function(){show(cur+1);},4000);}
  }
  function open(i,play){
    lastFocus=document.activeElement;
    box.hidden=false;document.documentElement.style.overflow='hidden';
    show(i);setPlay(!!play);
    q('.tb-lb-close').focus();
  }
  function close(){
    setPlay(false);box.hidden=true;document.documentElement.style.overflow='';
    if(lastFocus&&lastFocus.focus)lastFocus.focus();
  }
  links.forEach(function(a,i){
    a.addEventListener('click',function(e){
      if(e.metaKey||e.ctrlKey||e.shiftKey||e.button!==0)return;
      e.preventDefault();open(i,false);
    });
  });
  document.querySelectorAll('[data-tb-lb-play]').forEach(function(b){
    b.addEventListener('click',function(){open(0,true);});
  });
  q('.tb-lb-prev').addEventListener('click',function(){show(cur-1);if(timer)setPlay(true);});
  q('.tb-lb-next').addEventListener('click',function(){show(cur+1);if(timer)setPlay(true);});
  q('.tb-lb-close').addEventListener('click',close);
  playBtn.addEventListener('click',function(){setPlay(!timer);});
  q('.tb-lb-stage').addEventListener('click',function(e){if(e.target===this||e.target.classList.contains('tb-lb-fig'))close();});
  document.addEventListener('keydown',function(e){
    if(box.hidden)return;
    if(e.key==='Escape')close();
    else if(e.key==='ArrowRight')show(cur+1);
    else if(e.key==='ArrowLeft')show(cur-1);
    else if(e.key==='Tab'){ // keep focus inside the viewer
      var f=[].slice.call(box.querySelectorAll('button,a[href]')),first=f[0],last=f[f.length-1];
      if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}
      else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}
    }
  });
  var x0=null,y0=null;
  box.addEventListener('touchstart',function(e){x0=e.touches[0].clientX;y0=e.touches[0].clientY;},{passive:true});
  box.addEventListener('touchend',function(e){
    if(x0===null)return;
    var dx=e.changedTouches[0].clientX-x0,dy=e.changedTouches[0].clientY-y0;
    if(Math.abs(dx)>50&&Math.abs(dx)>Math.abs(dy)){show(cur+(dx<0?1:-1));if(timer)setPlay(true);}
    x0=null;
  },{passive:true});
})();
JS;
    return '<script>' . $js . '</script>';
}

/* ------------------------------------------------------------ CSS */

function tb_tpl_css() {
    return '
/* ===== page templates ===== */
body.tb-page{margin:0;background:#fff}
.tb-crumbs{display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:14px;color:var(--muted);margin-bottom:14px}
.tb-home .tb-crumbs a{color:var(--muted)}
.tb-home .tb-crumbs a:hover{color:var(--red)}
.tb-arch-head{background:var(--cream);border-radius:20px;padding:28px 30px;display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:18px 32px}
.tb-arch-head-l{flex:1 1 380px;min-width:0}
.tb-home h1.tb-arch-title{font-family:"Noto Serif Telugu","Noto Sans Telugu",serif;font-size:36px;font-weight:700;color:var(--ink);margin:4px 0 0;line-height:1.3}
.tb-arch-desc{margin:8px 0 0;font-size:16px;color:var(--ink2);line-height:1.7;max-width:640px}
.tb-arch-meta{margin-top:10px;font-size:14px;font-weight:600;color:var(--gold)}
.tb-arch-tools{flex:1 1 360px;display:flex;align-items:center;gap:10px;min-width:0}
.tb-arch-tools .tb-search{background:#fff}
.tb-letters{display:flex;flex-wrap:wrap;gap:6px;margin:20px 0 4px}
.tb-home .tb-letter{min-width:38px;text-align:center;padding:6px 10px;border:1px solid var(--line);border-radius:10px;font-weight:600;font-size:15px;color:#3d3631;background:#fff}
.tb-home .tb-letter:hover{border-color:var(--red);color:var(--red)}
.tb-home .tb-letter.is-on{background:var(--ink);border-color:var(--ink);color:#fff}
.tb-results{margin-top:24px}
.tb-results-note{font-size:14px;color:var(--muted);margin:0 0 12px}
.tb-qgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(300px,100%),1fr));gap:14px}
.tb-q{display:flex;flex-direction:column;justify-content:space-between;gap:14px;border:1px solid var(--line);border-radius:16px;padding:18px 20px;background:#fff;transition:border-color .15s,box-shadow .15s}
.tb-q:hover{border-color:#d9c9b3;box-shadow:0 6px 18px rgba(42,36,32,.06)}
.tb-home .tb-q-text{color:var(--ink);font-size:18px;font-weight:700;line-height:1.65}
.tb-home .tb-q-text:hover{color:var(--red)}
.tb-q-acts{display:flex;flex-wrap:wrap;gap:4px 16px}
.tb-home .tb-q-acts a{display:inline-flex;align-items:center;gap:6px;font-size:13.5px;color:var(--muted)}
.tb-home .tb-q-acts a:hover{color:var(--red)}
.tb-igrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(340px,100%),1fr));gap:14px}
.tb-igrid .tb-card-text{white-space:normal}
.tb-pgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(360px,100%),1fr));gap:16px}
.tb-home .tb-poem{display:flex;flex-direction:column;gap:12px;border:1px solid var(--line);border-radius:16px;padding:20px 22px;color:var(--ink);background:#fff;transition:border-color .15s}
.tb-home .tb-poem:hover{border-color:#d9c9b3;color:var(--ink)}
.tb-poem-verse{white-space:pre-line;font-family:Mandali,"Noto Sans Telugu",sans-serif;font-size:19px;line-height:1.85;color:var(--red-dd);font-weight:400}
.tb-home .tb-verse{font-family:Mandali,"Noto Sans Telugu",sans-serif;font-weight:400;font-size:17px}
.tb-poem-page .tb-prose blockquote{font-family:Mandali,"Noto Sans Telugu",sans-serif;font-weight:400;font-size:21px}
.tb-poem-meaning{font-size:14.5px;line-height:1.7;color:var(--ink2);border-top:1px dashed var(--line);padding-top:10px}
.tb-poem-meaning b{color:var(--gold);font-weight:600}
.tb-ggrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(230px,100%),1fr));gap:18px 16px}
.tb-home .tb-gcard{display:flex;flex-direction:column;gap:6px;color:var(--ink);min-width:0}
.tb-gcard-img{display:block;aspect-ratio:1/1;border-radius:14px;overflow:hidden;background:#fff;border:1px solid var(--line);box-shadow:0 1px 2px rgba(42,36,32,.04)}
.tb-gcard-img img{width:100%;height:100%;object-fit:contain;display:block;padding:6px;transition:transform .35s ease}
.tb-gcard:hover .tb-gcard-img{box-shadow:0 10px 26px rgba(42,36,32,.12)}
.tb-gcard:hover .tb-gcard-img img{transform:scale(1.04)}
.tb-gcard-t{font-size:14px;line-height:1.5;color:var(--ink2);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.tb-gcard-by{font-size:13px;color:var(--gold);font-weight:600}
.tb-home button.tb-chip{background:#fff;font-family:inherit;cursor:pointer}
.tb-home button.tb-chip-dark{background:var(--ink);border-color:var(--ink);color:#fff}
.tb-home button.tb-chip-dark:hover{background:#000;color:#fff}
/* lightbox / slideshow */
.tb-lb{position:fixed;inset:0;z-index:100000;background:rgba(24,19,16,.96);display:flex;flex-direction:column;color:#fff;font-family:"Noto Sans Telugu",system-ui,sans-serif}
.tb-lb[hidden]{display:none}
.tb-lb-top{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;gap:12px}
.tb-lb-count{font-size:14px;color:#d9d0c4}
.tb-lb-btns{display:flex;gap:8px}
.tb-lb button{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-width:44px;height:44px;padding:0 12px;border:none;border-radius:999px;background:rgba(255,255,255,.12);color:#fff;font:inherit;font-size:14px;cursor:pointer}
.tb-lb button:hover,.tb-lb button:focus-visible{background:rgba(255,255,255,.24);outline:none}
.tb-lb-stage{flex:1;min-height:0;display:flex;align-items:center;justify-content:center;gap:12px;padding:0 12px}
.tb-lb-fig{flex:1;min-width:0;height:100%;margin:0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px}
.tb-lb-img{max-width:100%;max-height:calc(100vh - 190px);max-height:calc(100dvh - 190px);object-fit:contain;background:#fff;border-radius:10px;box-shadow:0 20px 50px rgba(0,0,0,.4);transition:opacity .25s}
.tb-lb-img.is-loading{opacity:.35}
.tb-lb-cap{text-align:center;max-width:720px;font-size:16px;line-height:1.6}
.tb-lb-by{display:block;font-size:13px;color:#f2c21a;margin-top:2px}
.tb-lb-links{display:flex;justify-content:center;gap:18px;margin-top:6px;font-size:14px}
.tb-lb-links a{color:#f3dada;text-decoration:none}
.tb-lb-links a:hover{color:#fff;text-decoration:underline}
.tb-lb-nav{flex:0 0 auto;width:48px;height:48px!important}
.tb-lb-bar{height:3px;background:rgba(255,255,255,.12)}
.tb-lb-bar i{display:block;height:100%;width:0;background:#f2c21a}
.tb-lb.is-playing .tb-lb-bar i{animation:tb-lb-prog 4s linear}
@keyframes tb-lb-prog{from{width:0}to{width:100%}}
@media(max-width:640px){
  .tb-ggrid{grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 10px}
  .tb-gcard-img img{padding:4px}
  .tb-lb-stage{padding:0 4px;gap:4px}
  .tb-lb-nav{position:absolute;bottom:18px;z-index:2}
  .tb-lb-prev{left:16px}.tb-lb-next{right:16px}
  .tb-lb-img{max-height:calc(100vh - 230px);max-height:calc(100dvh - 230px)}
  .tb-lb-fig{padding-bottom:64px}
}
.tb-list{border:1px solid var(--line);border-radius:16px;overflow:hidden}
.tb-row{display:flex;gap:16px;align-items:flex-start;padding:18px 20px;border-bottom:1px solid var(--line2)}
.tb-row:last-child{border-bottom:none}
.tb-row:hover{background:var(--cream)}
.tb-row-body{flex:1;min-width:0;display:flex;flex-direction:column;gap:4px}
.tb-home .tb-row-title{font-size:19px;font-weight:700;line-height:1.5;color:var(--red)}
.tb-empty{text-align:center;border:1px dashed var(--line);border-radius:16px;padding:40px 20px;color:var(--ink2)}
.tb-empty strong{display:block;font-size:19px;color:var(--ink);margin-bottom:6px}
.tb-pager{display:flex;flex-wrap:wrap;justify-content:center;gap:6px;margin-top:28px}
.tb-home .tb-pager .page-numbers{display:inline-flex;align-items:center;justify-content:center;min-width:42px;height:42px;padding:0 14px;border:1px solid var(--line);border-radius:999px;font-weight:600;font-size:15px;color:#3d3631;background:#fff}
.tb-home .tb-pager a.page-numbers:hover{border-color:var(--red);color:var(--red)}
.tb-home .tb-pager .current{background:var(--ink);border-color:var(--ink);color:#fff}
.tb-home .tb-pager .dots{border:none;min-width:auto;padding:0 4px}
/* single */
.tb-article{max-width:760px;margin:0 auto}
.tb-art-head{margin-bottom:20px}
.tb-home h1.tb-art-title{font-family:"Noto Serif Telugu","Noto Sans Telugu",serif;font-size:34px;font-weight:700;line-height:1.4;color:var(--ink);margin:6px 0 0}
.tb-edit{float:right;margin:0 0 8px 12px;padding:5px 12px;border:1px solid var(--line,#e5dccb);border-radius:999px;font-size:13px;color:var(--muted);text-decoration:none;background:#fff}.tb-edit:hover{color:var(--red-dd);border-color:currentColor}
.tb-byline{display:flex;flex-wrap:wrap;gap:6px 14px;margin-top:10px;font-size:14px;color:var(--muted)}
.tb-byline strong{color:var(--ink)}
.tb-proverb-hero{padding:34px 34px 28px;border-radius:20px;margin-bottom:8px}
.tb-home .tb-proverb-hero h1.tb-proverb-text{font-family:"Noto Serif Telugu","Noto Sans Telugu",serif;font-size:30px;line-height:1.55;margin:10px 0 0;color:#fff}
.tb-prose{font-size:18px;line-height:1.9;color:var(--ink)}
.tb-prose p{margin:0 0 1.1em}
.tb-prose [style*="font-size"],.tb-prose font{font-size:inherit!important;font-family:inherit!important;color:inherit!important}
.tb-prose h2,.tb-prose h3,.tb-prose h4{font-family:"Noto Serif Telugu","Noto Sans Telugu",serif;color:var(--ink);line-height:1.4;margin:1.6em 0 .5em}
.tb-prose h2{font-size:24px;font-weight:700}
.tb-prose h4{font-size:18px;font-weight:700}
.tb-home .tb-feed-meta time:first-child:before{content:none}
.tb-page-links{display:flex;flex-wrap:wrap;gap:8px;justify-content:center;margin-top:18px}
.tb-404{text-align:center;max-width:640px;margin:20px auto 0}
.tb-404 .tb-search{margin:22px auto 0;max-width:520px}
.tb-prose h3{font-size:15px;font-weight:700;color:var(--gold);letter-spacing:.3px}
.tb-prose blockquote{margin:0 0 1.4em;background:var(--cream);border-left:4px solid var(--red);border-radius:0 14px 14px 0;padding:20px 24px;font-family:"Noto Serif Telugu","Noto Sans Telugu",serif;font-size:19px;line-height:1.95;color:var(--red-dd)}
.tb-prose blockquote p:last-child{margin-bottom:0}
.tb-prose img{max-width:100%;height:auto;border-radius:14px;display:block;margin:0 auto 1em;float:none!important}
.tb-prose a{text-decoration:underline;text-underline-offset:3px}
.tb-prose .tbc a,.tb-prose a.tb-btn,.tb-prose .tbc-engage a{text-decoration:none}
.tb-prose audio{width:100%;margin:6px 0 14px}
.tb-prose .tbc-credit{display:none}
.tb-prose .tbc-engage{margin-top:28px;display:flex;flex-wrap:wrap;align-items:center;gap:12px 18px;padding-top:20px;border-top:1px solid var(--line)}
.tb-prose .tbc-like{display:inline-flex;align-items:center;gap:8px;background:#fff;border:1.5px solid #e6c4c4;color:var(--red);font:inherit;font-weight:600;font-size:15px;line-height:1;border-radius:999px;padding:10px 18px;cursor:pointer}
.tb-prose .tbc-like:hover{background:#fbf1f1}
.tb-prose .tbc-like.is-liked{background:var(--red);border-color:var(--red);color:#fff}
.tb-prose .tbc-like-count{background:rgba(0,0,0,.06);border-radius:999px;padding:3px 9px;font-size:13px}
.tb-prose .tbc-share{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.tb-prose .tbc-share-lbl{font-size:14px;color:var(--muted)}
.tb-prose .tbc-share a,.tb-prose .tbc-copy{display:inline-flex;align-items:center;font:inherit;font-size:13.5px;font-weight:600;line-height:1;text-decoration:none;color:#3d3631;background:#fff;border:1px solid var(--line);border-radius:999px;padding:9px 14px;cursor:pointer}
.tb-prose .tbc-share a:hover,.tb-prose .tbc-copy:hover{border-color:var(--red);color:var(--red)}
.tb-prose .tbc-copy.copied{background:var(--chip);border-color:var(--chip)}
.tb-prose .tbc-variant{font-size:15px;line-height:1.7;color:var(--ink2);background:var(--cream);border-radius:12px;padding:12px 16px;margin:22px 0 0}
.tb-adj{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(280px,100%),1fr));gap:14px;margin-top:36px}
.tb-home .tb-adj a{display:flex;flex-direction:column;gap:4px;border:1px solid var(--line);border-radius:14px;padding:14px 18px;color:var(--ink)}
.tb-home .tb-adj a:hover{border-color:var(--red)}
.tb-adj span{font-size:13px;color:var(--muted)}
.tb-adj strong{font-family:"Noto Serif Telugu","Noto Sans Telugu",serif;font-size:16px;line-height:1.5}
.tb-adj .tb-adj-next{text-align:right}
.tb-comments{max-width:760px;margin:44px auto 0}
.tb-cmt-list{list-style:none;margin:0 0 24px;padding:0}
.tb-cmt-list .children{list-style:none;margin:0;padding-left:28px}
.tb-cmt{padding:14px 0;border-bottom:1px solid var(--line2)}
.tb-cmt-head{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.tb-cmt-head .tb-av{flex-basis:34px;width:34px;height:34px;font-size:15px}
.tb-cmt-head time{font-size:13px;color:var(--muted)}
.tb-cmt-body{margin:6px 0 0 44px;font-size:16px;line-height:1.75}
.tb-cmt-body p{margin:0 0 .6em}
.tb-cmt-wait{font-size:13px;color:var(--gold)}
.tb-home .tb-cmt .comment-reply-link{margin-left:44px;font-size:13.5px;font-weight:600}
.tb-comments .comment-respond{background:var(--cream);border-radius:16px;padding:22px 24px}
.tb-comments .comment-reply-title{font-family:"Noto Serif Telugu","Noto Sans Telugu",serif;font-size:20px;margin:0 0 10px}
.tb-comments .comment-form label{display:block;font-size:14px;font-weight:600;margin-bottom:4px}
.tb-comments .comment-form input[type=text],.tb-comments .comment-form input[type=email],.tb-comments .comment-form textarea{width:100%;font:inherit;font-size:16px;padding:11px 14px;border:1px solid #ddd5ca;border-radius:12px;background:#fff;color:var(--ink)}
.tb-comments .comment-form textarea{min-height:120px;resize:vertical}
.tb-comments .comment-form p{margin:0 0 12px}
.tb-comments .comment-form .submit{background:var(--red);color:#fff;border:none;border-radius:999px;font:inherit;font-weight:600;font-size:15px;padding:11px 24px;cursor:pointer}
.tb-comments .comment-form .submit:hover{background:var(--red-d)}
.tb-comments .comment-notes,.tb-comments .logged-in-as{font-size:13.5px;color:var(--muted)}
@media(max-width:640px){
  .tb-arch-head{padding:20px 18px;border-radius:16px}
  .tb-home h1.tb-arch-title{font-size:28px}
  .tb-letters{flex-wrap:nowrap;overflow-x:auto;padding-bottom:6px;scrollbar-width:none}
  .tb-letters::-webkit-scrollbar{display:none}
  .tb-home .tb-letter{flex:0 0 auto}
  .tb-home h1.tb-art-title{font-size:26px}
  .tb-proverb-hero{padding:24px 22px 20px}
  .tb-home .tb-proverb-hero h1.tb-proverb-text{font-size:24px}
  .tb-prose{font-size:17px}
  .tb-prose blockquote{font-size:17.5px;padding:16px 18px}
  .tb-poem-page .tb-prose blockquote{font-size:19.5px}
  .tb-row{padding:14px 16px}
  .tb-cmt-body,.tb-home .tb-cmt .comment-reply-link{margin-left:0}
}
';
}

/* ------------------------------------------------------------ comments */

function tb_tpl_comment($comment, $args, $depth) {
    $who  = get_comment_author($comment);
    $init = function_exists('mb_substr') ? mb_substr($who, 0, 1) : substr($who, 0, 1);
    ?>
    <li id="comment-<?php comment_ID(); ?>" <?php comment_class('tb-cmt', $comment); ?>>
      <div class="tb-cmt-head">
        <span class="tb-av" style="background:hsl(<?php echo (int) tb_home_avatar_hue($who); ?>,38%,38%)" aria-hidden="true"><?php echo esc_html($init); ?></span>
        <strong><?php echo esc_html($who); ?></strong>
        <time datetime="<?php echo esc_attr(get_comment_date('c', $comment)); ?>"><?php echo esc_html(get_comment_date('', $comment)); ?></time>
        <?php if ($comment->comment_approved === '0') : ?><span class="tb-cmt-wait">మీ వ్యాఖ్య సమీక్షలో ఉంది</span><?php endif; ?>
      </div>
      <div class="tb-cmt-body"><?php comment_text($comment); ?></div>
      <?php comment_reply_link(array_merge($args, array('depth' => $depth, 'max_depth' => $args['max_depth'], 'reply_text' => 'జవాబు'))); ?>
    <?php
}

function tb_tpl_comments() {
    if (!comments_open() && !get_comments_number()) {
        return;
    }
    $n = (int) get_comments_number();
    echo '<section class="tb-comments" id="comments">';
    echo '<div class="tb-head"><h2 class="tb-h">' . ($n ? $n . ' వ్యాఖ్యలు' : 'వ్యాఖ్యలు') . '</h2></div>';
    if ($n) {
        echo '<ol class="tb-cmt-list">';
        wp_list_comments(array('callback' => 'tb_tpl_comment', 'style' => 'ol'), get_comments(array(
            'post_id' => get_the_ID(), 'status' => 'approve', 'order' => 'ASC',
            'include_unapproved' => array_filter(array(get_current_user_id(), wp_get_unapproved_comment_author_email())),
        )));
        echo '</ol>';
    }
    if (comments_open()) {
        $req = get_option('require_name_email');
        comment_form(array(
            'title_reply'          => $n ? 'మీ అభిప్రాయం రాయండి' : 'మొదటి వ్యాఖ్య మీదే కావచ్చు',
            'title_reply_to'       => '%s కు జవాబు',
            'cancel_reply_link'    => 'రద్దు',
            'label_submit'         => 'పంపండి',
            'comment_notes_before' => '<p class="comment-notes">మీ ఇమెయిల్ ఎవరికీ కనిపించదు. వ్యాఖ్యలు సమీక్ష తర్వాత కనిపిస్తాయి.</p>',
            'comment_field'        => '<p class="comment-form-comment"><label for="comment">వ్యాఖ్య</label><textarea id="comment" name="comment" required></textarea></p>',
            'fields'               => array(
                'author' => '<p class="comment-form-author"><label for="author">పేరు</label><input id="author" name="author" type="text" autocomplete="name"' . ($req ? ' required' : '') . '></p>',
                'email'  => '<p class="comment-form-email"><label for="email">ఇమెయిల్</label><input id="email" name="email" type="email" autocomplete="email"' . ($req ? ' required' : '') . '></p>',
            ),
        ));
    }
    echo '</section>';
}
