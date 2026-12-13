<?php
/**
 * Plugin Name: Telugu Bidda Collaboration
 * Description: Lets visitors contribute proverbs/poems/idioms/essays and ముగ్గులు photos (moderated), comment, like and share — turning telugubidda.in into a community. Provides [telugubidda_submit] and [telugubidda_contributors]; adds like + share to posts. Pairs with the Telugu Bidda Home plugin.
 * Version: 1.1
 * Author: telugubidda.in migration
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ============================================================ config + helpers */

/**
 * Submission types shown in the form.
 * key => [label, category slug, fields[], title_hint]
 * fields: title, body, body_opt, meaning, source, image, tags (name/email/checks always shown)
 */
function tb_collab_types() {
    return array(
        'samethalu' => array('label' => 'సామెత',  'cat' => 'samethalu',  'fields' => array('title', 'body_opt', 'source', 'tags'), 'hint' => 'సామెతను ఇక్కడ రాయండి'),
        'padyam'    => array('label' => 'పద్యం',   'cat' => 'padyalu',    'fields' => array('title', 'body', 'meaning', 'source', 'tags'), 'hint' => 'పద్యం పేరు / మొదటి పంక్తి'),
        'jatheeyam' => array('label' => 'జాతీయం',  'cat' => 'jatheeyalu', 'fields' => array('title', 'body', 'source', 'tags'), 'hint' => 'జాతీయం'),
        'vyasam'    => array('label' => 'వ్యాసం',  'cat' => 'vyasalu',    'fields' => array('title', 'body', 'source', 'tags'), 'hint' => 'వ్యాసం శీర్షిక'),
        'muggu'     => array('label' => 'ముగ్గు',  'cat' => 'muggulu',    'fields' => array('title', 'image'), 'hint' => 'ముగ్గు పేరు (ఐచ్ఛికం)'),
    );
}

/** First <img> URL in a post body — delegate to home plugin if present. */
function tb_collab_first_image($post) {
    if (function_exists('tb_home_first_image')) {
        return tb_home_first_image($post);
    }
    if ($post && preg_match('#<img[^>]+src=["\\\']([^"\\\']+)["\\\']#i', $post->post_content, $m)) {
        return $m[1];
    }
    return '';
}

/** Refresh home-plugin caches after we insert a post (no-op if home absent). */
function tb_collab_flush() {
    if (function_exists('tb_home_flush_cache')) {
        tb_home_flush_cache();
    }
}

/** Get (or create) a category term by slug. */
function tb_collab_term($slug) {
    $t = get_term_by('slug', $slug, 'category');
    if (!$t) {
        $r = wp_insert_term($slug, 'category', array('slug' => $slug));
        if (!is_wp_error($r)) {
            $t = get_term($r['term_id'], 'category');
        }
    }
    return $t;
}

/** Best-effort client IP. */
function tb_collab_ip() {
    return isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
}

/* ============================================================ submission form */

function tb_collab_submit_form() {
    $types = tb_collab_types();

    // result banner from a previous submit redirect
    $banner = '';
    if (isset($_GET['tb_result'])) {
        if ($_GET['tb_result'] === 'ok') {
            $banner = '<div class="tbc-banner tbc-ok">🙏 ధన్యవాదాలు! మీ రచన సమీక్ష తర్వాత ప్రచురితమవుతుంది.</div>';
        } else {
            $msgs = array(
                'spam'   => 'క్షమించండి, మీ సమర్పణ ధృవీకరించలేకపోయాం. మళ్ళీ ప్రయత్నించండి.',
                'rate'   => 'కొంత సేపటి తర్వాత మళ్ళీ ప్రయత్నించండి (ఎక్కువ సమర్పణలు).',
                'fields' => 'దయచేసి అవసరమైన అన్ని వివరాలు నింపండి.',
                'email'  => 'సరైన ఇమెయిల్ చిరునామా ఇవ్వండి.',
                'image'  => 'ఫొటో సరైనది కాదు (JPG/PNG/WEBP మాత్రమే, 5MB లోపు).',
                'nonce'  => 'సెషన్ ముగిసింది. దయచేసి మళ్ళీ సమర్పించండి.',
            );
            $r = isset($_GET['tb_reason']) ? sanitize_key($_GET['tb_reason']) : '';
            $banner = '<div class="tbc-banner tbc-err">⚠ ' . esc_html(isset($msgs[$r]) ? $msgs[$r] : 'ఏదో తప్పు జరిగింది. మళ్ళీ ప్రయత్నించండి.') . '</div>';
        }
    }

    // simple human check (one light layer among several)
    $a = wp_rand(1, 9);
    $b = wp_rand(1, 9);
    $sum_hash = wp_hash($a + $b . '|tb_sum');

    ob_start();
    echo tb_collab_assets();
    ?>
    <div class="tbc">
      <?php echo $banner; ?>
      <form class="tbc-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="tb_submit">
        <?php wp_nonce_field('tb_submit', 'tb_nonce'); ?>
        <input type="hidden" name="tb_ts" value="<?php echo (int) time(); ?>">
        <input type="hidden" name="tb_sum_hash" value="<?php echo esc_attr($sum_hash); ?>">
        <!-- honeypot: real users never fill this -->
        <div class="tbc-hp" aria-hidden="true"><label>వెబ్‌సైట్<input type="text" name="tb_website" tabindex="-1" autocomplete="off"></label></div>

        <label class="tbc-label">ఏమి అందించాలనుకుంటున్నారు?
          <select name="tb_type" class="tbc-input tbc-type" required>
            <?php foreach ($types as $k => $t) : ?>
              <option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($t['label']); ?></option>
            <?php endforeach; ?>
          </select>
        </label>

        <label class="tbc-label" data-show="all">శీర్షిక / విషయం *
          <input type="text" name="tb_title" class="tbc-input" maxlength="200" required>
        </label>

        <label class="tbc-label" data-show="padyam jatheeyam vyasam samethalu">వివరణ / పాఠ్యం
          <textarea name="tb_body" class="tbc-input" rows="5"></textarea>
        </label>

        <label class="tbc-label" data-show="padyam">తాత్పర్యము (అర్థం)
          <textarea name="tb_meaning" class="tbc-input" rows="3"></textarea>
        </label>

        <label class="tbc-label" data-show="padyam jatheeyam vyasam samethalu">మూలం (ఐచ్ఛికం)
          <input type="text" name="tb_source" class="tbc-input" maxlength="200">
        </label>

        <label class="tbc-label" data-show="muggu">ముగ్గు ఫొటో * <span class="tbc-hintline">(JPG/PNG/WEBP, 5MB లోపు)</span>
          <input type="file" name="tb_image" class="tbc-input" accept="image/jpeg,image/png,image/webp">
        </label>

        <label class="tbc-label" data-show="padyam jatheeyam vyasam samethalu">ట్యాగ్‌లు (కామాతో వేరు చేయండి)
          <input type="text" name="tb_tags" class="tbc-input" maxlength="200">
        </label>

        <div class="tbc-row">
          <label class="tbc-label" data-show="all">మీ పేరు *
            <input type="text" name="tb_name" class="tbc-input" maxlength="100" required>
          </label>
          <label class="tbc-label" data-show="all">మీ ఇమెయిల్ * <span class="tbc-hintline">(ప్రచురించబడదు)</span>
            <input type="email" name="tb_email" class="tbc-input" maxlength="150" required>
          </label>
        </div>

        <label class="tbc-label tbc-sum" data-show="all"><?php echo (int) $a; ?> + <?php echo (int) $b; ?> = ? *
          <input type="text" name="tb_sum" class="tbc-input" inputmode="numeric" required>
        </label>

        <button type="submit" class="tbc-btn">సమర్పించండి</button>
        <p class="tbc-note">మీ రచన మా బృందం సమీక్షించిన తర్వాత మీ పేరుతో ప్రచురితమవుతుంది.</p>
      </form>
    </div>
    <?php
    echo tb_collab_scripts();
    return ob_get_clean();
}
add_shortcode('telugubidda_submit', 'tb_collab_submit_form');

/* ============================================================ submission handler */

add_action('admin_post_nopriv_tb_submit', 'tb_collab_handle');
add_action('admin_post_tb_submit', 'tb_collab_handle');

function tb_collab_bounce($reason) {
    $back = wp_get_referer();
    if (!$back) {
        $back = home_url('/');
    }
    $back = remove_query_arg(array('tb_result', 'tb_reason'), $back);
    $args = $reason === 'ok' ? array('tb_result' => 'ok') : array('tb_result' => 'err', 'tb_reason' => $reason);
    wp_safe_redirect(add_query_arg($args, $back) . '#tbc-top');
    exit;
}

function tb_collab_handle() {
    // nonce
    if (empty($_POST['tb_nonce']) || !wp_verify_nonce($_POST['tb_nonce'], 'tb_submit')) {
        tb_collab_bounce('nonce');
    }
    // honeypot + time trap
    if (!empty($_POST['tb_website'])) {
        tb_collab_bounce('spam');
    }
    $ts = isset($_POST['tb_ts']) ? (int) $_POST['tb_ts'] : 0;
    if ($ts === 0 || (time() - $ts) < 3 || (time() - $ts) > 7200) {
        tb_collab_bounce('spam');
    }
    // human check
    $sum = isset($_POST['tb_sum']) ? (int) $_POST['tb_sum'] : -1;
    $hash = isset($_POST['tb_sum_hash']) ? (string) $_POST['tb_sum_hash'] : '';
    if (!hash_equals(wp_hash($sum . '|tb_sum'), $hash)) {
        tb_collab_bounce('spam');
    }
    // rate limit: 5 / hour / IP
    $rk = 'tb_rl_' . md5(tb_collab_ip());
    $count = (int) get_transient($rk);
    if ($count >= 5) {
        tb_collab_bounce('rate');
    }

    $types = tb_collab_types();
    $type  = isset($_POST['tb_type']) ? sanitize_key($_POST['tb_type']) : '';
    if (!isset($types[$type])) {
        tb_collab_bounce('fields');
    }
    $cfg = $types[$type];

    $title   = isset($_POST['tb_title']) ? sanitize_text_field(wp_unslash($_POST['tb_title'])) : '';
    $body    = isset($_POST['tb_body']) ? wp_kses_post(wp_unslash($_POST['tb_body'])) : '';
    $meaning = isset($_POST['tb_meaning']) ? wp_kses_post(wp_unslash($_POST['tb_meaning'])) : '';
    $source  = isset($_POST['tb_source']) ? sanitize_text_field(wp_unslash($_POST['tb_source'])) : '';
    $tags    = isset($_POST['tb_tags']) ? sanitize_text_field(wp_unslash($_POST['tb_tags'])) : '';
    $name    = isset($_POST['tb_name']) ? sanitize_text_field(wp_unslash($_POST['tb_name'])) : '';
    $email   = isset($_POST['tb_email']) ? sanitize_email(wp_unslash($_POST['tb_email'])) : '';

    if ($title === '' || $name === '') {
        tb_collab_bounce('fields');
    }
    if (!is_email($email)) {
        tb_collab_bounce('email');
    }

    // insert as pending first so we can attach an uploaded image to it
    $cat = tb_collab_term($cfg['cat']);
    $post_id = wp_insert_post(array(
        'post_title'   => $title,
        'post_content' => '',
        'post_status'  => 'pending',
        'post_type'    => 'post',
        'post_category' => $cat ? array((int) $cat->term_id) : array(),
        'comment_status' => 'open',
    ), true);

    if (is_wp_error($post_id) || !$post_id) {
        tb_collab_bounce('fields');
    }

    // image (ముగ్గు)
    $img_html = '';
    if (in_array('image', $cfg['fields'], true)) {
        if (empty($_FILES['tb_image']) || empty($_FILES['tb_image']['name'])) {
            wp_delete_post($post_id, true);
            tb_collab_bounce('image');
        }
        $att_id = tb_collab_handle_image($post_id);
        if (is_wp_error($att_id)) {
            wp_delete_post($post_id, true);
            tb_collab_bounce('image');
        }
        $url = wp_get_attachment_url($att_id);
        $img_html = '<p><img class="tb-image" src="' . esc_url($url) . '" alt="' . esc_attr($title) . '" /></p>' . "\n";
        set_post_thumbnail($post_id, $att_id);
    }

    // assemble body to match the imported-content conventions (convert.py)
    $content = $img_html;
    if ($body !== '') {
        $content .= $body . "\n";
    } elseif ($type === 'samethalu' && $img_html === '') {
        $content .= '<p>' . esc_html($title) . '</p>' . "\n";
    }
    if ($meaning !== '') {
        $content .= '<h3>తాత్పర్యము</h3>' . "\n" . '<p>' . nl2br(esc_html(wp_strip_all_tags($meaning))) . '</p>' . "\n";
    }
    if ($source !== '') {
        $content .= '<p class="tb-source"><em>మూలం: ' . esc_html($source) . '</em></p>' . "\n";
    }

    wp_update_post(array('ID' => $post_id, 'post_content' => $content));

    if ($tags !== '') {
        wp_set_post_tags($post_id, $tags, true);
    }

    // contributor identity in postmeta (never trust an author id)
    update_post_meta($post_id, '_tb_contributor', 1);
    update_post_meta($post_id, '_tb_contributor_name', $name);
    update_post_meta($post_id, '_tb_contributor_email', $email);
    update_post_meta($post_id, '_tb_submitted_ip', tb_collab_ip());

    set_transient($rk, $count + 1, HOUR_IN_SECONDS);
    tb_collab_flush();
    tb_collab_notify_admin($post_id, $cfg['label'], $name, $email);

    tb_collab_bounce('ok');
}

/** Validate + store an uploaded image, attached to $post_id. Returns attachment id or WP_Error. */
function tb_collab_handle_image($post_id) {
    $f = $_FILES['tb_image'];
    if (!empty($f['error']) || $f['size'] <= 0) {
        return new WP_Error('upload', 'no file');
    }
    if ($f['size'] > 5 * 1024 * 1024) {
        return new WP_Error('size', 'too big');
    }
    // must be a real raster image
    $info = @getimagesize($f['tmp_name']);
    $allowed = array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP);
    if ($info === false || !in_array($info[2], $allowed, true)) {
        return new WP_Error('type', 'not an image');
    }
    // and the declared type/ext must agree
    $check = wp_check_filetype_and_ext($f['tmp_name'], $f['name']);
    $ok_mimes = array('image/jpeg', 'image/png', 'image/webp');
    if (empty($check['type']) || !in_array($check['type'], $ok_mimes, true)) {
        return new WP_Error('type', 'mime mismatch');
    }

    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';

    add_filter('upload_mimes', 'tb_collab_only_images', 99);
    $att_id = media_handle_upload('tb_image', $post_id);
    remove_filter('upload_mimes', 'tb_collab_only_images', 99);

    return $att_id;
}

function tb_collab_only_images($m) {
    return array('jpg|jpeg|jpe' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp');
}

function tb_collab_notify_admin($post_id, $type_label, $name, $email) {
    $edit = admin_url('post.php?post=' . $post_id . '&action=edit');
    $subject = 'కొత్త రచన సమీక్షకు — ' . get_the_title($post_id);
    $body  = "కొత్త సమర్పణ వచ్చింది.\n\n";
    $body .= "రకం: $type_label\n";
    $body .= "శీర్షిక: " . get_the_title($post_id) . "\n";
    $body .= "అందించినవారు: $name ($email)\n\n";
    $body .= "సమీక్షించి ప్రచురించండి:\n$edit\n";
    wp_mail(get_option('admin_email'), $subject, $body);
}

/* ============================================================ contributor credit */

add_filter('the_content', 'tb_collab_post_extras', 20);
function tb_collab_post_extras($content) {
    if (!is_singular('post') || !in_the_loop() || !is_main_query()) {
        return $content;
    }
    $post_id = get_the_ID();
    $extra = '';

    // contributor credit
    $name = get_post_meta($post_id, '_tb_contributor_name', true);
    if ($name) {
        $extra .= '<p class="tbc-credit">✍ అందించినవారు: <strong>' . esc_html($name) . '</strong></p>';
    }

    // regional-variant nudge on proverbs
    if (has_category('samethalu', $post_id)) {
        $extra .= '<p class="tbc-variant">💬 మీ ప్రాంతంలో ఈ సామెత ఎలా చెబుతారు? కింద కామెంట్‌లో పంచుకోండి.</p>';
    }

    return $content . $extra . tb_collab_like_share_html($post_id);
}

/* ============================================================ like + share */

function tb_collab_like_share_html($post_id) {
    $likes = (int) get_post_meta($post_id, '_tb_likes', true);
    $url   = get_permalink($post_id);
    $title = get_the_title($post_id);
    $enc_u = rawurlencode($url);
    $enc_t = rawurlencode($title);
    $wa = 'https://api.whatsapp.com/send?text=' . $enc_t . '%20' . $enc_u;
    $fb = 'https://www.facebook.com/sharer/sharer.php?u=' . $enc_u;
    $tg = 'https://t.me/share/url?url=' . $enc_u . '&text=' . $enc_t;

    ob_start();
    ?>
    <div class="tbc-engage" id="tbc-top">
      <button class="tbc-like" data-id="<?php echo (int) $post_id; ?>" data-nonce="<?php echo esc_attr(wp_create_nonce('tb_like_' . $post_id)); ?>">
        <span class="tbc-heart">❤</span> <span class="tbc-like-txt">నచ్చింది</span>
        <span class="tbc-like-count"><?php echo esc_html(number_format_i18n($likes)); ?></span>
      </button>
      <div class="tbc-share">
        <span class="tbc-share-lbl">పంచుకోండి:</span>
        <a class="tbc-wa" href="<?php echo esc_url($wa); ?>" target="_blank" rel="noopener nofollow">WhatsApp</a>
        <a class="tbc-fb" href="<?php echo esc_url($fb); ?>" target="_blank" rel="noopener nofollow">Facebook</a>
        <a class="tbc-tg" href="<?php echo esc_url($tg); ?>" target="_blank" rel="noopener nofollow">Telegram</a>
        <button class="tbc-copy" data-url="<?php echo esc_url($url); ?>">🔗 లింక్ కాపీ</button>
      </div>
    </div>
    <?php
    return ob_get_clean();
}

add_shortcode('telugubidda_share', function () {
    return is_singular() ? tb_collab_like_share_html(get_the_ID()) : '';
});

add_action('wp_ajax_tb_like', 'tb_collab_like');
add_action('wp_ajax_nopriv_tb_like', 'tb_collab_like');
function tb_collab_like() {
    $post_id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
    if (!$post_id || !check_ajax_referer('tb_like_' . $post_id, 'nonce', false)) {
        wp_send_json_error();
    }
    // best-effort dedupe per IP+post
    $key = 'tb_liked_' . md5(tb_collab_ip()) . '_' . $post_id;
    if (get_transient($key)) {
        wp_send_json_success(array('count' => (int) get_post_meta($post_id, '_tb_likes', true), 'already' => true));
    }
    $likes = (int) get_post_meta($post_id, '_tb_likes', true) + 1;
    update_post_meta($post_id, '_tb_likes', $likes);
    set_transient($key, 1, WEEK_IN_SECONDS);
    wp_send_json_success(array('count' => $likes));
}

/* ============================================================ contributors wall */

function tb_collab_contributors($atts) {
    $limit = 30;
    $rows = get_transient('tb_contributors');
    if ($rows === false) {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT pm.meta_value AS name, COUNT(*) AS cnt
               FROM {$wpdb->postmeta} pm
               JOIN {$wpdb->posts} p ON p.ID = pm.post_id
              WHERE pm.meta_key = '_tb_contributor_name'
                AND p.post_status = 'publish'
              GROUP BY pm.meta_value
              ORDER BY cnt DESC
              LIMIT 100"
        );
        set_transient('tb_contributors', $rows, HOUR_IN_SECONDS);
    }

    ob_start();
    echo tb_collab_assets();
    echo '<div class="tbc">';
    if (empty($rows)) {
        echo '<p class="tbc-empty">ఇంకా సభ్యుల రచనలు ప్రచురితం కాలేదు. మీరే మొదటివారు కండి — <a href="' . esc_url(home_url('/submit-telugubidda/')) . '">ఇక్కడ రాయండి</a>.</p>';
    } else {
        echo '<div class="tbc-wall">';
        $i = 0;
        foreach ($rows as $r) {
            if ($i++ >= $limit) {
                break;
            }
            $medal = $i === 1 ? '🥇' : ($i === 2 ? '🥈' : ($i === 3 ? '🥉' : '✍'));
            echo '<div class="tbc-cw"><span class="tbc-cw-medal">' . $medal . '</span>'
               . '<span class="tbc-cw-name">' . esc_html($r->name) . '</span>'
               . '<span class="tbc-cw-cnt">' . esc_html(number_format_i18n($r->cnt)) . ' రచనలు</span></div>';
        }
        echo '</div>';
    }
    echo '<p class="tbc-note" style="text-align:center;margin-top:22px"><a class="tbc-btn tbc-btn-inline" href="' . esc_url(home_url('/submit-telugubidda/')) . '">✍ మీరూ రాయండి</a></p>';
    echo '</div>';
    return ob_get_clean();
}
add_shortcode('telugubidda_contributors', 'tb_collab_contributors');

/** Public helper for the home plugin: top N contributors. */
function tb_collab_top_contributors($n = 5) {
    $rows = get_transient('tb_contributors');
    if ($rows === false) {
        tb_collab_contributors(array()); // populates the cache
        $rows = get_transient('tb_contributors');
    }
    return is_array($rows) ? array_slice($rows, 0, $n) : array();
}

// refresh contributor cache when posts change
add_action('save_post', function () {
    delete_transient('tb_contributors');
});

// notify a contributor when their post goes live
add_action('transition_post_status', 'tb_collab_on_publish', 10, 3);
function tb_collab_on_publish($new, $old, $post) {
    if ($new === 'publish' && $old !== 'publish') {
        $email = get_post_meta($post->ID, '_tb_contributor_email', true);
        if ($email && is_email($email)) {
            wp_mail($email, 'మీ రచన ప్రచురితమైంది 🎉',
                "నమస్కారం,\n\nమీరు అందించిన \"" . get_the_title($post->ID) . "\" ఇప్పుడు telugubidda.in లో ప్రచురితమైంది:\n" . get_permalink($post->ID) . "\n\nధన్యవాదాలు!\nTelugu Bidda");
        }
    }
}

/* ============================================================ admin: pending + comments tool */

add_action('wp_dashboard_setup', function () {
    wp_add_dashboard_widget('tb_collab_pending', 'Telugu Bidda — సభ్యుల సమర్పణలు', 'tb_collab_dash_widget');
});
function tb_collab_dash_widget() {
    $q = new WP_Query(array('post_status' => 'pending', 'posts_per_page' => 10, 'meta_key' => '_tb_contributor'));
    if (!$q->have_posts()) {
        echo '<p>సమీక్షకు ఏ సమర్పణలూ లేవు. 🎉</p>';
    } else {
        echo '<p><strong>' . (int) $q->found_posts . '</strong> సమర్పణలు సమీక్ష కోసం వేచి ఉన్నాయి.</p><ul>';
        while ($q->have_posts()) {
            $q->the_post();
            $name = get_post_meta(get_the_ID(), '_tb_contributor_name', true);
            echo '<li><a href="' . esc_url(get_edit_post_link()) . '">' . esc_html(get_the_title()) . '</a> — ' . esc_html($name) . '</li>';
        }
        echo '</ul>';
    }
    wp_reset_postdata();
    echo '<p><a href="' . esc_url(admin_url('edit.php?post_status=pending&post_type=post')) . '">అన్నీ చూడండి →</a></p>';
}

// settings page with the "open comments on all posts" tool
add_action('admin_menu', function () {
    add_options_page('Telugu Bidda Collaboration', 'Telugu Bidda', 'manage_options', 'tb-collab', 'tb_collab_settings_page');
});
function tb_collab_settings_page() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $done = '';
    if (isset($_POST['tb_open_comments']) && check_admin_referer('tb_open_comments')) {
        global $wpdb;
        $n = $wpdb->query("UPDATE {$wpdb->posts} SET comment_status='open' WHERE post_type='post' AND post_status='publish' AND comment_status<>'open'");
        wp_cache_flush();
        $done = '<div class="notice notice-success"><p>' . (int) $n . ' టపాలపై కామెంట్‌లు తెరవబడ్డాయి.</p></div>';
    }
    echo '<div class="wrap"><h1>Telugu Bidda Collaboration</h1>' . $done;
    echo '<h2>కామెంట్‌లు</h2><p>దిగుమతి అయిన అన్ని పాత టపాలపై కామెంట్‌లు మూసివేయబడి ఉన్నాయి. కింది బటన్‌తో వాటిని తెరవండి (కొత్త కామెంట్‌లు సమీక్ష కోసం వేచి ఉంటాయి).</p>';
    echo '<form method="post">';
    wp_nonce_field('tb_open_comments');
    echo '<p><button class="button button-primary" name="tb_open_comments" value="1">అన్ని టపాలపై కామెంట్‌లు తెరవండి</button></p></form>';
    echo '<h2>సిఫారసులు</h2><ul style="list-style:disc;margin-left:20px">'
       . '<li>Settings → Discussion లో "Comment must be manually approved" ఆన్ చేయండి.</li>'
       . '<li>స్పామ్ కోసం ఉచిత <strong>Akismet</strong> ప్లగిన్ యాక్టివేట్ చేయండి.</li>'
       . '<li>ఇమెయిల్‌లు అందడానికి Hostinger SMTP సెటప్ చేయండి.</li></ul></div>';
}

/* ============================================================ assets */

function tb_collab_assets() {
    static $done = false;
    if ($done) {
        return '';
    }
    $done = true;
    $css = '
.tbc{--maroon:#b22222;--maroon-d:#8f1b1b;--gold:#e0a80f;--gold-bright:#f2c21a;--border:#e7e3da;--ink:#2b2b2b;font-family:"Noto Sans Telugu",system-ui,-apple-system,"Segoe UI",sans-serif;color:var(--ink);max-width:720px;margin:0 auto}
.tbc *{box-sizing:border-box}
.tbc-banner{padding:14px 18px;border-radius:12px;margin-bottom:20px;font-weight:600}
.tbc-ok{background:#e8f6e8;color:#256029;border:1px solid #b9e0b9}
.tbc-err{background:#fdecea;color:#a1281c;border:1px solid #f3c0ba}
.tbc-form{background:#fff;border:1px solid var(--border);border-radius:16px;padding:26px;box-shadow:0 1px 4px rgba(0,0,0,.05);display:flex;flex-direction:column;gap:16px}
.tbc-label{display:flex;flex-direction:column;gap:6px;font-weight:600;color:var(--maroon);font-size:1rem}
.tbc-hintline{font-weight:400;color:#6b6b6b;font-size:.85rem}
.tbc-input{font-family:inherit;font-size:1rem;padding:11px 14px;border:1px solid #d8d2c4;border-radius:10px;background:#fff;color:var(--ink);width:100%}
.tbc-input:focus{outline:none;border-color:var(--maroon);box-shadow:0 0 0 3px rgba(178,34,34,.15)}
textarea.tbc-input{resize:vertical}
.tbc-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.tbc-sum{max-width:200px}
.tbc-hp{position:absolute;left:-9999px;height:0;overflow:hidden}
.tbc-btn{align-self:flex-start;background:var(--maroon);color:#fff;font-weight:700;font-family:inherit;font-size:1.05rem;border:none;border-radius:999px;padding:13px 34px;cursor:pointer}
.tbc-btn:hover{background:var(--maroon-d)}
.tbc-btn-inline{display:inline-block;text-decoration:none}
.tbc-note{color:#6b6b6b;font-size:.9rem;margin:0}
.tbc-empty{text-align:center;color:#6b6b6b;background:#fff;border:1px solid var(--border);border-radius:14px;padding:26px}
.tbc-wall{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.tbc-cw{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--border);border-radius:12px;padding:12px 15px}
.tbc-cw-medal{font-size:1.3rem}
.tbc-cw-name{font-weight:700;color:var(--maroon);flex:1}
.tbc-cw-cnt{font-size:.82rem;color:#8a6a12;background:#f7efdb;padding:2px 9px;border-radius:999px;white-space:nowrap}
/* post engagement */
.tbc-credit{font-size:.95rem;color:var(--maroon);background:#fdf6e3;border-left:4px solid var(--gold-bright);padding:8px 14px;border-radius:6px;margin:18px 0 6px}
.tbc-variant{font-size:.95rem;color:#4a4a4a;background:#f4f7f4;border-left:4px solid #7aa87a;padding:8px 14px;border-radius:6px;margin:6px 0}
.tbc-engage{display:flex;flex-wrap:wrap;align-items:center;gap:16px;margin:22px 0;padding:16px 0;border-top:1px solid var(--border);border-bottom:1px solid var(--border)}
.tbc-like{display:inline-flex;align-items:center;gap:8px;background:#fff;border:1.5px solid #e6b3b3;color:var(--maroon);font-family:inherit;font-weight:700;font-size:1rem;border-radius:999px;padding:9px 18px;cursor:pointer;transition:background .15s}
.tbc-like:hover{background:#fbeeee}
.tbc-like.is-liked{background:var(--maroon);color:#fff;border-color:var(--maroon)}
.tbc-like-count{background:rgba(0,0,0,.06);border-radius:999px;padding:1px 9px;font-size:.9rem}
.tbc-like.is-liked .tbc-like-count{background:rgba(255,255,255,.2)}
.tbc-share{display:flex;flex-wrap:wrap;align-items:center;gap:9px}
.tbc-share-lbl{color:#6b6b6b;font-size:.92rem}
.tbc-share a,.tbc-copy{font-family:inherit;font-size:.9rem;font-weight:600;text-decoration:none;border-radius:999px;padding:7px 15px;border:none;cursor:pointer;color:#fff}
.tbc-wa{background:#25d366}.tbc-fb{background:#1877f2}.tbc-tg{background:#0088cc}
.tbc-copy{background:#ece7dd;color:#5c4a2a}
.tbc-copy.copied{background:var(--gold-bright);color:#3a2600}
@media(max-width:560px){.tbc-row{grid-template-columns:1fr}}
';
    return '<link rel="preconnect" href="https://fonts.googleapis.com">'
         . '<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Telugu:wght@400;600;700&display=swap" rel="stylesheet">'
         . '<style>' . $css . '</style>';
}

function tb_collab_scripts() {
    static $done = false;
    if ($done) {
        return '';
    }
    $done = true;
    $js = "(function(){var s=document.querySelector('.tbc-type');if(!s)return;"
        . "function upd(){var t=s.value;document.querySelectorAll('.tbc-label[data-show]').forEach(function(el){"
        . "var sh=el.getAttribute('data-show');var on=sh==='all'||sh.split(' ').indexOf(t)>-1;el.style.display=on?'':'none';"
        . "var inp=el.querySelector('input,textarea,select');if(inp&&inp.name!=='tb_title'&&inp.name!=='tb_name'&&inp.name!=='tb_email'&&inp.name!=='tb_sum'){}});}"
        . "s.addEventListener('change',upd);upd();})();";
    return '<script>' . $js . '</script>';
}

// global like/share behaviour on the front-end
add_action('wp_footer', 'tb_collab_footer_js');
function tb_collab_footer_js() {
    if (is_admin()) {
        return;
    }
    ?>
    <script>
    (function(){
      var ajax="<?php echo esc_js(admin_url('admin-ajax.php')); ?>";
      document.querySelectorAll('.tbc-like').forEach(function(b){
        var id=b.getAttribute('data-id');
        if(localStorage.getItem('tb_liked_'+id)){b.classList.add('is-liked');}
        b.addEventListener('click',function(){
          if(b.disabled)return;b.disabled=true;
          var fd=new FormData();fd.append('action','tb_like');fd.append('id',id);fd.append('nonce',b.getAttribute('data-nonce'));
          fetch(ajax,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(j){
            if(j&&j.success){b.classList.add('is-liked');localStorage.setItem('tb_liked_'+id,'1');
              var c=b.querySelector('.tbc-like-count');if(c&&j.data&&typeof j.data.count!=='undefined')c.textContent=j.data.count;}
            b.disabled=false;
          }).catch(function(){b.disabled=false;});
        });
      });
      document.querySelectorAll('.tbc-copy').forEach(function(b){
        b.addEventListener('click',function(){
          var u=b.getAttribute('data-url');
          if(navigator.clipboard){navigator.clipboard.writeText(u);}
          b.classList.add('copied');var old=b.textContent;b.textContent='✓ కాపీ అయింది';
          setTimeout(function(){b.classList.remove('copied');b.textContent=old;},1500);
        });
      });
    })();
    </script>
    <?php
}

/* ============================================================ activation */

register_activation_hook(__FILE__, 'tb_collab_activate');
function tb_collab_activate() {
    // pages
    $pages = array(
        'submit-telugubidda'       => array('రాయండి', '[telugubidda_submit]'),
        'contributors-telugubidda' => array('మా సభ్యులు', '[telugubidda_contributors]'),
    );
    $ids = array();
    foreach ($pages as $slug => $data) {
        $existing = get_page_by_path($slug);
        if ($existing) {
            $ids[$slug] = $existing->ID;
        } else {
            $ids[$slug] = wp_insert_post(array(
                'post_title'   => $data[0],
                'post_name'    => $slug,
                'post_content' => $data[1],
                'post_status'  => 'publish',
                'post_type'    => 'page',
            ));
        }
    }

    // add to the existing nav menu, if present
    $menu = wp_get_nav_menu_object('Telugu Bidda Menu');
    if ($menu) {
        $items = wp_get_nav_menu_items($menu->term_id);
        $have = array();
        if ($items) {
            foreach ($items as $it) {
                $have[(int) $it->object_id] = true;
            }
        }
        foreach (array('submit-telugubidda', 'contributors-telugubidda') as $slug) {
            $pid = isset($ids[$slug]) ? (int) $ids[$slug] : 0;
            if ($pid && empty($have[$pid])) {
                wp_update_nav_menu_item($menu->term_id, 0, array(
                    'menu-item-title'     => get_the_title($pid),
                    'menu-item-object'    => 'page',
                    'menu-item-object-id' => $pid,
                    'menu-item-type'      => 'post_type',
                    'menu-item-status'    => 'publish',
                ));
            }
        }
    }

    // sensible discussion defaults for new posts
    update_option('default_comment_status', 'open');
    update_option('comment_moderation', 1);
    update_option('require_name_email', 1);
    update_option('comment_max_links', 0);
}
