<?php
/** Fallback for any view the plugin's templates don't draw (e.g. without the plugin). */
if (!defined('ABSPATH')) {
    exit;
}
get_header();
?>
<main id="tbt-main" class="tbt-wrap tbt-list">
  <h1 class="tbt-list-title"><?php
    if (is_search()) {
        printf('"%s" కోసం వెతికినవి', esc_html(get_search_query()));
    } elseif (is_archive()) {
        echo esc_html(wp_strip_all_tags(get_the_archive_title()));
    } elseif (is_singular()) {
        single_post_title();
    } else {
        echo esc_html(get_bloginfo('name'));
    }
  ?></h1>
  <?php if (is_singular()) : while (have_posts()) : the_post(); ?>
    <article class="tbt-prose"><?php the_content(); ?></article>
    <?php if (comments_open() || get_comments_number()) { comments_template(); } ?>
  <?php endwhile; elseif (have_posts()) : ?>
    <div class="tbt-liked">
      <?php while (have_posts()) : the_post(); ?>
        <a class="tbt-card tbt-pad" href="<?php the_permalink(); ?>">
          <strong class="tbt-card-title"><?php the_title(); ?></strong>
          <span class="tbt-card-text"><?php echo esc_html(wp_trim_words(wp_strip_all_tags(get_the_content()), 24)); ?></span>
        </a>
      <?php endwhile; ?>
    </div>
    <?php the_posts_pagination(); ?>
  <?php else : ?>
    <p>ఇక్కడ ఏమీ దొరకలేదు. పైన వెతకండి.</p>
  <?php endif; ?>
</main>
<?php
get_footer();
