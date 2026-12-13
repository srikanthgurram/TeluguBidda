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

    if ($cat) {
        tb_tpl_crumbs(array($cat->name => get_category_link($cat)));
    }
    $credit = tb_tpl_credit($post);
    ?>
    <article <?php post_class('tb-article'); ?>>
      <?php if ($hero) : ?>
        <div class="tb-proverb tb-proverb-hero">
          <span class="tb-label">సామెత</span>
          <h1 class="tb-proverb-text"><?php echo esc_html($title); ?></h1>
          <?php if ($credit) : ?><div class="tb-proverb-acts"><span>అందించినవారు: <?php echo esc_html($credit); ?></span></div><?php endif; ?>
        </div>
      <?php else : ?>
        <header class="tb-art-head">
          <?php if ($cat) : ?><a class="tb-badge" href="<?php echo esc_url(get_category_link($cat)); ?>"><?php echo esc_html($cat->name); ?></a><?php endif; ?>
          <h1 class="tb-art-title"><?php echo esc_html($title); ?></h1>
          <?php if ($credit || tb_tpl_show_date($post)) : ?>
            <div class="tb-byline">
              <?php if ($credit) : ?><span>అందించినవారు: <strong><?php echo esc_html($credit); ?></strong></span><?php endif; ?>
              <?php if (tb_tpl_show_date($post)) : ?><span><?php echo esc_html(tb_tpl_date($post)); ?></span><?php endif; ?>
            </div>
          <?php endif; ?>
        </header>
      <?php endif; ?>

      <div class="tb-prose"><?php the_content(); ?></div>
    </article>
    <?php
    if ($same) {
        remove_filter('the_content', $hide, 1);
    }
    remove_filter('the_content', $untitle, 2);
    remove_filter('the_content', $shrink, 30);

    $prev = get_previous_post(true, '', 'category');
    $next = get_next_post(true, '', 'category');
    if ($prev || $next) : ?>
      <nav class="tb-adj tb-article" aria-label="ఇతర రచనలు">
        <?php if ($prev) : ?><a href="<?php echo esc_url(get_permalink($prev)); ?>"><span>← ముందుది</span><strong><?php echo esc_html(get_the_title($prev)); ?></strong></a><?php endif; ?>
        <?php if ($next) : ?><a class="tb-adj-next" href="<?php echo esc_url(get_permalink($next)); ?>"><span>తర్వాతది →</span><strong><?php echo esc_html(get_the_title($next)); ?></strong></a><?php endif; ?>
      </nav>
    <?php endif;

    tb_tpl_comments();

    if ($cat) :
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
            $wrap = array('quote' => 'tb-qgrid', 'idiom' => 'tb-igrid', 'poem' => 'tb-pgrid', 'gallery' => 'tb-ggrid', 'list' => 'tb-list'); ?>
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
