<?php
/** A single post in the Telugu Bidda design. */
if (!defined('ABSPATH')) {
    exit;
}
(function () {
tb_tpl_open();
?>
<main class="tb-wrap tb-main tb-single">
<?php while (have_posts()) : the_post();
    $post  = get_post();
    $cat   = tb_home_post_cat($post);
    if (!$cat) {
        $cats = get_the_category();
        $cat  = $cats ? $cats[0] : null;
    }
    $slug  = $cat ? $cat->slug : '';
    $type  = tb_tpl_type($slug);
    $title = get_the_title();
    $words = tb_tpl_words($slug);

    // A proverb's body usually just repeats its title: show it once, as the big card.
    $hero  = ($type === 'quote');
    $same  = $hero && tb_tpl_plain($post->post_content) === tb_tpl_plain($title);
    $hide  = function ($c) use ($post) {
        return (in_the_loop() && get_the_ID() === $post->ID) ? '' : $c;
    };
    if ($same) {
        add_filter('the_content', $hide, 1);
    }
    // member essays often start with their own title as a heading: don't show it twice
    $untitle = function ($c) use ($post, $title) {
        return (in_the_loop() && get_the_ID() === $post->ID) ? tb_tpl_strip_title_heading($c, $title) : $c;
    };
    add_filter('the_content', $untitle, 2);
    // full-size uploads (often 2500px, 0.5MB+) → a 1600px copy
    $shrink = function ($c) use ($post) {
        return (in_the_loop() && get_the_ID() === $post->ID) ? tb_img_content($c, 1600) : $c;
    };
    add_filter('the_content', $shrink, 30);

    // stories and poems get the listen / English letters / bigger text bar;
    // a story's "కఠిన పదాలు" and "నీతి" sections come out as boxes below it
    $kid   = in_array($type, array('story', 'poem'), true);
    $audio = $kid ? tb_kids_audio_url($post) : '';
    // poems and stories: members' approved recordings (Telugu Bidda Collaboration plugin) replace the device voice
    $voice = ($kid && function_exists('tb_voice_player')) ? tb_voice_player($post->ID) : '';
    $boxes = array('', '');
    $split = function ($c) use ($post, $type, $audio, &$boxes) {
        if (!in_the_loop() || get_the_ID() !== $post->ID) {
            return $c;
        }
        if ($audio) {
            $c = tb_kids_strip_audio($c);
        }
        if ($type === 'story') {
            list($c, $boxes[0], $boxes[1]) = tb_kids_story_parts($c);
            $c = tb_kids_credit($c);
        }
        return $c;
    };
    if ($kid) {
        add_filter('the_content', $split, 25);
    }

    if ($type === 'story' && $cat) {
        $crumbs = array('పిల్లల కోసం' => tb_kids_url(), $cat->name => get_category_link($cat));
        $sl     = tb_kids_post_series($post);
        if ($sl !== '' && ($su = tb_kids_tag_url($sl))) {
            $crumbs[tb_kids_series()[$sl][0]] = $su;
        }
        tb_tpl_crumbs($crumbs);
    } elseif ($cat) {
        tb_tpl_crumbs(array($cat->name => get_category_link($cat)));
    }
    $credit = tb_tpl_credit($post);
    ?>
    <article <?php post_class('tb-article' . ($type === 'story' ? ' tb-story' : '') . ($type === 'poem' ? ' tb-poem-page' : '')); ?>>
      <?php echo tb_tpl_edit_link($post); ?>
      <?php if ($hero) : ?>
        <div class="tb-proverb tb-proverb-hero">
          <span class="tb-label">సామెత</span>
          <h1 class="tb-proverb-text"><?php echo esc_html($title); ?></h1>
          <?php if ($credit) : ?><div class="tb-proverb-acts"><span>అందించినవారు: <?php echo esc_html($credit); ?></span></div><?php endif; ?>
        </div>
      <?php else : ?>
        <header class="tb-art-head">
          <?php if ($cat) : ?><a class="tb-badge" href="<?php echo esc_url(get_category_link($cat)); ?>"><?php echo esc_html($cat->name); ?></a><?php endif; ?>
          <?php if ($type === 'story') { echo tb_kids_series_line($post); } ?>
          <h1 class="tb-art-title"><?php echo esc_html($title); ?></h1>
          <?php if ($type === 'story') : $lvl = tb_kids_level($post); ?>
            <div class="tb-kd-meta">
              <?php if ($lvl) : ?><span class="tb-kd-pill l<?php echo (int) $lvl; ?>"><?php echo esc_html(tb_kids_levels()[$lvl]); ?></span><?php endif; ?>
              <span class="tb-kd-pill t"><?php echo (int) tb_kids_minutes($post); ?> నిమిషాల కథ</span>
            </div>
          <?php endif; ?>
          <?php if ($credit || tb_tpl_show_date($post)) : ?>
            <div class="tb-byline">
              <?php if ($credit) : ?><span>అందించినవారు: <strong><?php echo esc_html($credit); ?></strong></span><?php endif; ?>
              <?php if (tb_tpl_show_date($post)) : ?><span><?php echo esc_html(tb_tpl_date($post)); ?></span><?php endif; ?>
            </div>
          <?php endif; ?>
        </header>
      <?php endif; ?>

      <?php if ($type === 'story' && has_post_thumbnail($post)) : ?>
        <figure class="tb-story-pic"><?php echo get_the_post_thumbnail($post, 'large', array('alt' => esc_attr($title), 'fetchpriority' => 'high', 'sizes' => '(max-width: 800px) 100vw, 760px')); ?></figure>
      <?php endif; ?>
      <?php if ($kid) { echo tb_kids_toolbar($audio, $voice, function_exists('tb_voice_bar_button') ? tb_voice_bar_button($post->ID) : ''); } ?>
      <?php // members: the recorder opens right under the bar, so they can read the text while recording
      if ($kid && is_user_logged_in() && function_exists('tb_voice_invite')) { echo tb_voice_invite($post->ID); } ?>
      <div class="tb-prose"><?php the_content(); ?></div>
      <?php if ($boxes[1] !== '') : // the moral first and large: it is what the story is for ?>
        <aside class="tb-kd-box tb-kd-moral"><span class="tb-kd-moral-ic" aria-hidden="true">🌟</span><div><h2>ఈ కథలో నీతి</h2><?php echo wp_kses_post($boxes[1]); ?></div></aside>
      <?php endif; ?>
      <?php if ($boxes[0] !== '') : ?><aside class="tb-kd-box tb-kd-words"><h2>కఠిన పదాలు</h2><?php echo wp_kses_post($boxes[0]); ?></aside><?php endif; ?>
      <?php if ($kid && !is_user_logged_in() && function_exists('tb_voice_invite')) { echo tb_voice_invite($post->ID); } ?>
    </article>
    <?php
    if ($same) {
        remove_filter('the_content', $hide, 1);
    }
    remove_filter('the_content', $untitle, 2);
    remove_filter('the_content', $shrink, 30);
    remove_filter('the_content', $split, 25);

    $series_nav = $type === 'story' ? tb_kids_series_nav($post) : '';
    echo $series_nav; // built and escaped by tb_kids_series_nav()
    $prev = $series_nav === '' ? get_previous_post(true, '', 'category') : null;
    $next = $series_nav === '' ? get_next_post(true, '', 'category') : null;
    if ($prev || $next) : ?>
      <nav class="tb-adj tb-article" aria-label="ఇతర రచనలు">
        <?php if ($prev) : ?><a href="<?php echo esc_url(get_permalink($prev)); ?>"><span>← ముందుది</span><strong><?php echo esc_html(get_the_title($prev)); ?></strong></a><?php endif; ?>
        <?php if ($next) : ?><a class="tb-adj-next" href="<?php echo esc_url(get_permalink($next)); ?>"><span>తర్వాతది →</span><strong><?php echo esc_html(get_the_title($next)); ?></strong></a><?php endif; ?>
      </nav>
    <?php endif;

    if ($type !== 'story') { // no comments on children's stories
        tb_tpl_comments();
    }

    if ($cat && $series_nav === '') : // a story in a part already lists its part's stories
        // skip this post and repeats (the old site has a few poems stored twice)
        $seen = array(tb_tpl_plain($title) => true);
        $rel  = array();
        foreach (tb_home_daily_slice($cat, 9, $post->ID) as $p) {
            $k = tb_tpl_plain($p->post_title);
            if ($p->ID !== $post->ID && !isset($seen[$k])) {
                $seen[$k] = true;
                $rel[]    = $p;
            }
        }
        $rel = array_slice($rel, 0, $type === 'gallery' ? 4 : ($type === 'quote' ? 6 : 4));
        if ($rel) :
            $wrap = array('quote' => 'tb-qgrid', 'idiom' => 'tb-igrid', 'poem' => 'tb-pgrid', 'gallery' => 'tb-ggrid', 'list' => 'tb-list', 'story' => 'tb-sgrid'); ?>
          <section class="tb-section">
            <div class="tb-head">
              <h2 class="tb-h">ఇంకా <?php echo esc_html($cat->name); ?></h2>
              <a class="tb-head-note" href="<?php echo esc_url(get_category_link($cat)); ?>">అన్నీ చూడండి →</a>
            </div>
            <div class="<?php echo esc_attr($wrap[$type]); ?>">
              <?php foreach ($rel as $r) { tb_tpl_item($r, $type); } ?>
            </div>
          </section>
        <?php endif;
    endif;

    tb_tpl_cta($words[2]);
endwhile; ?>
</main>
<?php
tb_tpl_close();
})();
