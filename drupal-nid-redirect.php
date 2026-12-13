<?php
/**
 * Plugin Name: Drupal node ID redirects
 * Description: 301s legacy /node/123 URLs to the imported post that came from
 *              that Drupal node. Drop in wp-content/mu-plugins/.
 */
add_action('template_redirect', function () {
    if (!is_404()) {
        return;
    }
    if (!preg_match('#^/?node/(\\d+)/?$#', $_SERVER['REQUEST_URI'], $m)) {
        return;
    }
    $posts = get_posts([
        'meta_key'    => '_drupal_nid',
        'meta_value'  => $m[1],
        'post_type'   => ['post', 'page'],
        'post_status' => 'publish',
        'numberposts' => 1,
    ]);
    if ($posts) {
        wp_redirect(get_permalink($posts[0]->ID), 301);
        exit;
    }
});
