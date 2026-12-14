<?php
/** WordPress pages (guest form, about…) and the "not found" page, in the Telugu Bidda design. */
if (!defined('ABSPATH')) {
    exit;
}
(function () {
tb_tpl_open();
?>
<main class="tb-wrap tb-main tb-single">
<?php if (is_404()) : ?>
  <section class="tb-404">
    <span class="tb-label">404</span>
    <h1 class="tb-art-title">ఈ పేజీ దొరకలేదు</h1>
    <p class="tb-arch-desc" style="margin-left:auto;margin-right:auto">లింక్ మారి ఉండవచ్చు. కింద వెతకండి, లేదా ఒక విభాగంలోకి వెళ్ళండి.</p>
    <form class="tb-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
      <?php echo tb_home_icon('search', 18); ?>
      <label for="tb-nq" class="tb-sr-only">వెతకండి</label>
      <input id="tb-nq" type="search" name="s" placeholder="సామెత, పద్యం, మహనీయుల పేరు…">
      <button type="submit">వెతుకు</button>
    </form>
    <div class="tb-page-links">
      <?php foreach (array_keys(tb_home_categories()) as $slug) :
          $t = get_term_by('slug', $slug, 'category');
          if ($t && $t->count) : ?>
            <a class="tb-chip" href="<?php echo esc_url(get_term_link($t)); ?>"><?php echo esc_html($t->name); ?></a>
      <?php endif; endforeach; ?>
    </div>
  </section>
<?php else : while (have_posts()) : the_post(); ?>
  <?php if (!has_shortcode((string) get_post()->post_content, 'telugubidda_pillalu')) { tb_tpl_crumbs(array(get_the_title() => '')); } ?>
  <?php if (has_shortcode((string) get_post()->post_content, 'telugubidda_panchangam')) : ?>
    <?php echo do_shortcode('[telugubidda_panchangam]'); // full width, with its own heading ?>
  <?php elseif (has_shortcode((string) get_post()->post_content, 'telugubidda_pillalu')) : ?>
    <?php echo do_shortcode('[telugubidda_pillalu]'); // the kids' pages draw their own headings ?>
  <?php else : ?>
  <article <?php post_class('tb-article'); ?>>
    <?php echo tb_tpl_edit_link(get_post()); ?>
    <header class="tb-art-head"><h1 class="tb-art-title"><?php the_title(); ?></h1></header>
    <div class="tb-prose"><?php the_content(); ?></div>
  </article>
  <?php endif; ?>
<?php endwhile; endif; ?>
</main>
<?php
tb_tpl_close();
})();
