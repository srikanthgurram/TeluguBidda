<?php
/** Category, tag and search listings in the Telugu Bidda design. */
if (!defined('ABSPATH')) {
    exit;
}
(function () {
global $wp_query;
$term   = (is_category() || is_tag()) ? get_queried_object() : null;
$slug   = ($term && is_category()) ? $term->slug : '';
$type   = is_category() ? tb_tpl_type($slug) : 'list';
$words  = tb_tpl_words($slug);
$letter = tb_tpl_letter();
$total  = (int) $wp_query->found_posts;
$cat_in = is_search() ? (int) get_query_var('cat') : 0;

tb_tpl_open();
?>
<main class="tb-wrap tb-main tb-archive">
  <?php
  if (is_search()) {
      tb_tpl_crumbs(array('వెతుకులాట' => ''));
  } elseif ($term) {
      tb_tpl_crumbs($letter !== '' ? array($term->name => get_term_link($term), $letter => '') : array($term->name => ''));
  }
  ?>

  <header class="tb-arch-head">
    <div class="tb-arch-head-l">
      <span class="tb-label"><?php echo is_search() ? 'వెతుకులాట' : (is_tag() ? 'ట్యాగ్' : ($term ? 'విభాగం' : 'ఆర్కైవ్')); ?></span>
      <h1 class="tb-arch-title"><?php
        if (is_search()) {
            echo esc_html('“' . get_search_query() . '”');
        } elseif ($term) {
            echo esc_html($term->name);
        } else {
            echo esc_html(preg_replace('/^[^:]+:\s*/u', '', wp_strip_all_tags(get_the_archive_title())));
        }
      ?></h1>
      <?php
      if (is_search()) {
          $desc = $total ? number_format_i18n($total) . ' ఫలితాలు' : '';
          if ($cat_in && ($c = get_category($cat_in)) && !is_wp_error($c)) {
              $desc .= ($desc ? ' — ' : '') . $c->name . ' విభాగంలో';
          }
      } elseif ($term) {
          $desc = trim(wp_strip_all_tags(term_description($term)));
          if ($desc === '') {
              $desc = $words[0];
          }
      } else {
          $desc = $total ? number_format_i18n($total) . ' రచనలు' : '';
      }
      if ($desc !== '') : ?>
        <p class="tb-arch-desc"><?php echo esc_html($desc); ?></p>
      <?php endif; ?>
      <?php if ($term) : ?>
        <div class="tb-arch-meta">
          <?php echo $letter !== ''
              ? esc_html('“' . $letter . '”తో మొదలయ్యేవి: ' . number_format_i18n($total))
              : esc_html(number_format_i18n($term->count) . ' ' . $words[1]); ?>
        </div>
      <?php endif; ?>
    </div>
    <div class="tb-arch-tools">
      <form class="tb-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
        <?php echo tb_home_icon('search', 18); ?>
        <label for="tb-aq" class="tb-sr-only">వెతకండి</label>
        <input id="tb-aq" type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="<?php echo is_category() ? 'ఈ విభాగంలో వెతకండి…' : 'వెతకండి…'; ?>">
        <?php if (is_category()) : ?><input type="hidden" name="cat" value="<?php echo (int) $term->term_id; ?>"><?php endif; ?>
        <?php if ($cat_in) : ?><input type="hidden" name="cat" value="<?php echo (int) $cat_in; ?>"><?php endif; ?>
        <button type="submit">వెతుకు</button>
      </form>
      <?php if ($type === 'gallery' && have_posts()) : ?>
        <button type="button" class="tb-chip tb-chip-dark" data-tb-lb-play><svg class="tb-ic" width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 4v16l13-8z"/></svg>స్లైడ్‌షో</button>
      <?php elseif (is_category()) : ?>
        <a class="tb-chip" href="<?php echo esc_url(add_query_arg(array('tb_random' => 1, 'tb_cat' => $slug), home_url('/'))); ?>" title="యాదృచ్ఛికంగా ఒకటి" aria-label="యాదృచ్ఛికంగా ఒకటి"><?php echo tb_home_icon('shuffle'); ?><span class="tb-chip-t">ఏదో ఒకటి</span></a>
      <?php endif; ?>
    </div>
  </header>

  <?php
  if (is_category() && in_array($type, array('quote', 'idiom', 'poem'), true)) :
      $have = tb_tpl_letters($term);
      if (count($have) > 3) : ?>
        <nav class="tb-letters" aria-label="అక్షరం వారీగా">
          <a class="tb-letter<?php echo $letter === '' ? ' is-on' : ''; ?>" href="<?php echo esc_url(get_term_link($term)); ?>">అన్నీ</a>
          <?php foreach ($have as $l) : ?>
            <a class="tb-letter<?php echo $l === $letter ? ' is-on' : ''; ?>" href="<?php echo esc_url(add_query_arg('tb_letter', $l, get_term_link($term))); ?>"><?php echo esc_html($l); ?></a>
          <?php endforeach; ?>
        </nav>
      <?php endif;
  endif;
  ?>

  <section class="tb-results">
    <?php if (have_posts()) :
        $wrap = array('quote' => 'tb-qgrid', 'idiom' => 'tb-igrid', 'poem' => 'tb-pgrid', 'gallery' => 'tb-ggrid', 'list' => 'tb-list'); ?>
      <div class="<?php echo esc_attr($wrap[$type]); ?>">
        <?php while (have_posts()) : the_post();
            tb_tpl_item(get_post(), $type, !is_category());
        endwhile; ?>
      </div>
      <?php tb_tpl_pager(); ?>
    <?php else : ?>
      <div class="tb-empty">
        <strong>ఏమీ దొరకలేదు</strong>
        <?php echo is_search()
            ? 'వేరే పదంతో ప్రయత్నించండి — పూర్తి వాక్యం బదులు ఒకటి రెండు పదాలు చాలు.'
            : 'ఇక్కడ ఇంకా రచనలు లేవు. మొదటిది మీరే పంపండి!'; ?>
      </div>
    <?php endif; ?>
  </section>

  <?php tb_tpl_cta(is_category() ? $words[2] : 'మీ రచనను పంచుకోండి'); ?>
</main>
<?php
tb_tpl_close();
})();
