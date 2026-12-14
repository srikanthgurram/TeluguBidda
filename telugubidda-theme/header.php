<?php
/** Page frame: head and the site's top bar. */
if (!defined('ABSPATH')) {
    exit;
}
$logged_in = is_user_logged_in();
$can_write = $logged_in && current_user_can('edit_posts');
$submit    = home_url('/submit-telugubidda/');
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="tbt-skip" href="#tbt-main">ముఖ్య భాగానికి వెళ్ళండి</a>
<header class="tbt-top">
  <div class="tbt-bar<?php echo tbt_nav_count() > 7 ? ' tbt-bar-2row' : ''; ?>">
    <a class="tbt-brand" href="<?php echo esc_url(home_url('/')); ?>">
      <img src="<?php echo esc_url(tbt_logo_url()); ?>" alt="" width="44" height="44">
      <span class="tbt-brand-name"><?php echo esc_html(get_bloginfo('name')); ?></span>
    </a>
    <nav class="tbt-nav" aria-label="విభాగాలు"><?php echo tbt_nav(); // phpcs:ignore -- wp_nav_menu output ?></nav>
    <div class="tbt-acts">
      <details class="tbt-find">
        <summary class="tbt-icon-btn" aria-label="వెతకండి"><?php echo tbt_icon('search'); ?></summary>
        <form class="tbt-find-form" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
          <label class="tbt-sr" for="tbt-find-q">వెతకండి</label>
          <input id="tbt-find-q" type="search" name="s" placeholder="సామెత, పద్యం, కథ… వెతకండి" value="<?php echo esc_attr(get_search_query()); ?>">
          <button class="tbt-btn tbt-btn-primary" type="submit">వెతుకు</button>
        </form>
      </details>
      <?php if ($can_write) : ?>
        <a class="tbt-link tbt-hide-sm" href="<?php echo esc_url(admin_url('edit.php')); ?>">నా రచనలు</a>
        <a class="tbt-btn tbt-btn-primary tbt-cta" href="<?php echo esc_url(admin_url('post-new.php')); ?>"><?php echo tbt_icon('pen', 18); ?>కొత్త రచన</a>
      <?php else : ?>
        <?php if (!$logged_in) : ?>
          <a class="tbt-link" href="<?php echo esc_url(wp_login_url(admin_url('post-new.php'))); ?>">లాగిన్</a>
        <?php endif; ?>
        <a class="tbt-btn tbt-btn-primary tbt-cta" href="<?php echo esc_url($submit); ?>"><?php echo tbt_icon('pen', 18); ?>రచన పంపండి</a>
      <?php endif; ?>
    </div>
  </div>
</header>
