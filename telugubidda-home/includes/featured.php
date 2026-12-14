<?php
/**
 * What leads the homepage today, in priority order:
 *   1. a post an editor chose to feature, until the date they set;
 *   2. otherwise today's festival (from the panchangam), as a greeting;
 *   3. otherwise నేటి సామెత (the theme's default).
 *
 * Only users who can publish (editors, admins) can feature a post: members can't put their own
 * writing at the top of the site.
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ------------------------------------------------------------ the editor box */

add_action('add_meta_boxes_post', function () {
    if (!current_user_can('publish_posts')) {
        return;
    }
    add_meta_box('tb-feature', 'హోమ్‌పేజీ పైభాగం', 'tb_feature_box', 'post', 'side', 'high');
});

function tb_feature_box($post) {
    $until = (string) get_post_meta($post->ID, '_tb_feature_until', true);
    $on    = $until !== '';
    $today = current_time('Y-m-d');
    wp_nonce_field('tb_feature', 'tb_feature_nonce');
    ?>
    <p><label><input type="checkbox" name="tb_feature_on" value="1" <?php checked($on); ?>> హోమ్‌పేజీలో పెద్దగా చూపించు</label></p>
    <p><label for="tb-feature-until">ఈ తేదీ వరకు (ఆ రోజు కూడా కలిపి)</label><br>
      <input type="date" id="tb-feature-until" name="tb_feature_until" min="<?php echo esc_attr($today); ?>"
        value="<?php echo esc_attr($on ? $until : gmdate('Y-m-d', strtotime($today . ' +7 days'))); ?>"></p>
    <p class="description">పండుగ శుభాకాంక్షలు, ముఖ్య ప్రకటనలు, కొత్త కథల వరుస వంటివాటికి. ఒకటి కంటే ఎక్కువ ఉంటే కొత్తది కనిపిస్తుంది. తేదీ దాటాక దానంతటదే తొలగిపోతుంది. ప్రచురించిన టపాలే కనిపిస్తాయి.</p>
    <?php if ($on && $until < $today) : ?><p><strong>ఈ తేదీ దాటిపోయింది: ఇప్పుడు చూపించడం లేదు.</strong></p><?php endif; ?>
    <?php
}

add_action('save_post_post', function ($post_id) {
    if (!isset($_POST['tb_feature_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tb_feature_nonce'])), 'tb_feature')) {
        return;
    }
    if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || wp_is_post_revision($post_id) || !current_user_can('publish_posts') || !current_user_can('edit_post', $post_id)) {
        return;
    }
    $before = (string) get_post_meta($post_id, '_tb_feature_until', true);
    $until  = isset($_POST['tb_feature_until']) ? sanitize_text_field(wp_unslash($_POST['tb_feature_until'])) : '';
    if (!empty($_POST['tb_feature_on']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $until) && strtotime($until)) {
        update_post_meta($post_id, '_tb_feature_until', $until);
    } else {
        delete_post_meta($post_id, '_tb_feature_until');
        $until = '';
    }
    if ($before !== $until) {
        delete_transient('tb_featured');
        do_action('litespeed_purge_url', home_url('/')); // show the change now, not at midnight
    }
});

/* ------------------------------------------------------------ what to show */

/** The featured post for today (newest wins), or null. Cached until something changes or midnight. */
function tb_home_featured_post() {
    $today = current_time('Y-m-d');
    $c     = get_transient('tb_featured');
    if (is_array($c) && $c['day'] === $today) {
        return $c['id'] ? get_post($c['id']) : null;
    }
    $ids = get_posts(array(
        'post_type'   => 'post',
        'post_status' => 'publish',
        'numberposts' => 1,
        'fields'      => 'ids',
        'orderby'     => 'date',
        'order'       => 'DESC',
        'meta_query'  => array(array('key' => '_tb_feature_until', 'value' => $today, 'compare' => '>=', 'type' => 'DATE')),
    ));
    $id = $ids ? (int) $ids[0] : 0;
    set_transient('tb_featured', array('day' => $today, 'id' => $id), DAY_IN_SECONDS);
    return $id ? get_post($id) : null;
}
// unpublishing or deleting a featured post must take it off the homepage at once
add_action('transition_post_status', function ($new, $old, $post) {
    if ($post->post_type === 'post' && $new !== $old && get_post_meta($post->ID, '_tb_feature_until', true) !== '') {
        delete_transient('tb_featured');
    }
}, 10, 3);
add_action('deleted_post', function () {
    delete_transient('tb_featured');
});

/** Festivals worth a greeting (plain ఏకాదశి days are left out). */
function tb_home_festival_names($ymd) {
    if (!function_exists('tb_pc_month')) {
        return array();
    }
    list($y, $m) = array_map('intval', explode('-', $ymd));
    $month = tb_pc_month($y, $m, 'hyderabad'); // the site's dates follow India, like its panchangam default
    $fest  = isset($month[$ymd]) ? $month[$ymd]['fest'] : array();
    return array_values(array_diff($fest, array('ఏకాదశి')));
}

/**
 * Today's festival, or null: name, greeting, a few related posts, and a ముగ్గు picture for it.
 * Cached for the day.
 */
function tb_home_festival_today() {
    $today = current_time('Y-m-d');
    $key   = 'tb_fest_' . $today;
    $c     = get_transient($key);
    if ($c !== false) {
        return $c ? $c : null;
    }
    $names = tb_home_festival_names($today);
    $out   = '';
    if ($names) {
        $name    = $names[0];
        $related = array();
        // try the full name, then its last word (మకర సంక్రాంతి → సంక్రాంతి)
        foreach (array_unique(array($name, preg_replace('/^.*\s/u', '', str_replace(' · ', ' ', $name)))) as $q) {
            $related = get_posts(array('s' => $q, 'numberposts' => 3, 'post_status' => 'publish', 'fields' => 'ids'));
            if ($related) {
                break;
            }
        }
        $muggu = tb_home_daily_pick('muggulu', 0);
        $out   = array(
            'name'     => $name,
            'greeting' => $name . ' శుభాకాంక్షలు',
            'related'  => array_map('intval', $related),
            'img'      => $muggu ? tb_home_first_image($muggu) : '',
            'search'   => home_url('/?s=' . rawurlencode($name)),
        );
    }
    set_transient($key, $out, DAY_IN_SECONDS);
    return $out ? $out : null;
}
