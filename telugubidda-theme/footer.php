<?php
/** Page frame: the site footer. */
if (!defined('ABSPATH')) {
    exit;
}
$cat = function ($slug, $label = '') {
    $t = get_term_by('slug', $slug, 'category');
    return $t ? '<a href="' . esc_url(get_term_link($t)) . '">' . esc_html($label !== '' ? $label : $t->name) . '</a>' : '';
};
$page = function ($path, $label) {
    $p = get_page_by_path($path);
    return $p ? '<a href="' . esc_url(get_permalink($p)) . '">' . esc_html($label) . '</a>' : '';
};
?>
<footer class="tbt-foot">
  <div class="tbt-foot-in">
    <div class="tbt-foot-brand">
      <a class="tbt-brand" href="<?php echo esc_url(home_url('/')); ?>">
        <img src="<?php echo esc_url(tbt_logo_url()); ?>" alt="" width="44" height="44" loading="lazy">
        <span class="tbt-brand-name"><?php echo esc_html(get_bloginfo('name')); ?></span>
      </a>
      <p>తరతరాల తెలుగు సంపద ఒకే చోట: సామెతలు, పద్యాలు, జాతీయాలు, కథలు, ముగ్గులు.</p>
    </div>
    <nav aria-label="చదవండి"><strong>చదవండి</strong><?php echo $cat('samethalu') . $cat('padyalu', 'పద్యాలు') . $cat('jatheeyalu') . $cat('vyasalu'); ?></nav>
    <nav aria-label="ఇంకా"><strong>ఇంకా</strong><?php echo $page('pillalu', 'పిల్లల కోసం') . $page('panchangam', 'పంచాంగం') . $cat('muggulu') . $cat('charitralo-eeroju'); ?></nav>
    <nav aria-label="సమాజం"><strong>సమాజం</strong><?php
      echo $page('submit-telugubidda', 'రచన పంపండి') . $page('contributors-telugubidda', 'మా సభ్యులు') . $page('aboutus', 'మా గురించి');
      echo $page('terms-telugubidda', 'నియమాలు') . $page('copyright-telugubidda', 'కాపీరైట్ & ఫిర్యాదులు');
      if (get_privacy_policy_url()) {
          echo '<a href="' . esc_url(get_privacy_policy_url()) . '">గోప్యతా విధానం</a>';
      }
    ?></nav>
  </div>
  <div class="tbt-foot-base">© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(get_bloginfo('name')); ?></div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
