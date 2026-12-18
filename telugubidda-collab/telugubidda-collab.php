<?php
/**
 * Plugin Name: Telugu Bidda Collaboration
 * Description: Lets visitors contribute proverbs/poems/idioms/essays and ముగ్గులు photos (moderated), comment, like and share — turning telugubidda.in into a community. Members can sign up as Contributors and write in the full editor; every post still needs admin approval. Provides [telugubidda_submit] and [telugubidda_contributors]; adds like + share to posts, and members' voice recordings of poems (reviewed before they play). Pairs with the Telugu Bidda Home plugin.
 * Version: 1.15
 * Author: telugubidda.in migration
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once __DIR__ . '/includes/voice.php';
require_once __DIR__ . '/includes/brand.php';
require_once __DIR__ . '/includes/terms.php';
require_once __DIR__ . '/includes/write.php';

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

/**
 * True for a logged-in member who can write but not publish (the Contributor
 * role, or any custom role like it). These users get the simplified admin.
 */
function tb_collab_is_writer($user = null) {
    if (!$user) {
        $user = wp_get_current_user();
    }
    return ($user instanceof WP_User) && $user->exists()
        && user_can($user, 'edit_posts') && !user_can($user, 'publish_posts');
}

/** Credit name for a contributed post: live account name first, then the stored name. */
function tb_collab_credit_name($post_id) {
    $uid = (int) get_post_meta($post_id, '_tb_contributor_user', true);
    if ($uid) {
        $u = get_userdata($uid);
        if ($u && $u->display_name !== '') {
            return $u->display_name;
        }
    }
    return (string) get_post_meta($post_id, '_tb_contributor_name', true);
}

/** Email to notify for a contributed post: account email first, then the guest email. */
function tb_collab_credit_email($post_id) {
    $uid = (int) get_post_meta($post_id, '_tb_contributor_user', true);
    if ($uid) {
        $u = get_userdata($uid);
        if ($u && is_email($u->user_email)) {
            return $u->user_email;
        }
    }
    return (string) get_post_meta($post_id, '_tb_contributor_email', true);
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
                'origin' => 'ఇది ఎవరి రచనో ఎంచుకోండి; వేరొకరి రచనకు రచయిత పేరు, మూలం రాయండి.',
                'terms'  => 'పంపే ముందు నియమాలను అంగీకరించండి.',
            );
            $r = isset($_GET['tb_reason']) ? sanitize_key($_GET['tb_reason']) : '';
            $banner = '<div class="tbc-banner tbc-err">⚠ ' . esc_html(isset($msgs[$r]) ? $msgs[$r] : 'ఏదో తప్పు జరిగింది. మళ్ళీ ప్రయత్నించండి.') . '</div>';
        }
    }

    // simple human check (one light layer among several)
    $a = wp_rand(1, 9);
    $b = wp_rand(1, 9);
    $sum_hash = wp_hash($a + $b . '|tb_sum');

    $logged_in = is_user_logged_in();

    ob_start();
    echo tb_collab_assets();
    ?>
    <div class="tbc">
      <?php echo $banner; ?>
      <?php echo tb_collab_member_box(); ?>
      <?php if (!$logged_in || current_user_can('edit_posts')) : ?>
        <h3 class="tbc-quick-h"><?php echo $logged_in ? 'ముగ్గు ఫొటో లేదా చిన్న రచన పంపండి' : 'ఖాతా లేకుండానే పంపండి'; ?></h3>
      <?php endif; ?>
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

        <fieldset class="tbc-label tbc-origin" data-show="all" style="border:0;padding:0;margin:0">
          <legend>ఇది ఎవరి రచన? *</legend>
          <?php foreach (tb_terms_origins() as $ok => $o) : ?>
            <label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0;font-weight:400"><input type="radio" name="tb_origin" value="<?php echo esc_attr($ok); ?>" required>
              <span><strong><?php echo esc_html($o['label']); ?></strong><?php if ($o['help'] !== '') : ?><br><span class="tbc-hintline"><?php echo esc_html($o['help']); ?></span><?php endif; ?></span></label>
          <?php endforeach; ?>
        </fieldset>

        <label class="tbc-label" data-show="all">మూలం / రచయిత <span class="tbc-hintline">(వేరొకరి రచనకు తప్పనిసరి: రచయిత, పుస్తకం లేదా లింక్)</span>
          <input type="text" name="tb_source" class="tbc-input" maxlength="200">
        </label>

        <label class="tbc-label" data-show="muggu">ముగ్గు ఫొటో * <span class="tbc-hintline">(JPG/PNG/WEBP, 5MB లోపు)</span>
          <input type="file" name="tb_image" class="tbc-input" accept="image/jpeg,image/png,image/webp">
        </label>

        <label class="tbc-label" data-show="padyam jatheeyam vyasam samethalu">ట్యాగ్‌లు (కామాతో వేరు చేయండి)
          <input type="text" name="tb_tags" class="tbc-input" maxlength="200">
        </label>

        <?php if ($logged_in) : ?>
          <p class="tbc-note">✍ <strong><?php echo esc_html(wp_get_current_user()->display_name); ?></strong> పేరుతో పంపుతున్నారు.</p>
        <?php else : ?>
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
        <?php endif; ?>

        <label class="tbc-label tbc-agree" data-show="all" style="display:flex;gap:10px;align-items:flex-start;font-weight:400;font-size:15px;line-height:1.7">
          <input type="checkbox" name="tb_agree" value="1" required style="width:20px;height:20px;flex:none;margin-top:4px">
          <span><?php echo tb_terms_agree_label(); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed text with an escaped link ?></span>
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

/** Top-of-page box: sign up / log in for visitors, "write in the full editor" for members. */
function tb_collab_member_box() {
    if (is_user_logged_in()) {
        if (!current_user_can('edit_posts')) {
            return ''; // e.g. a subscriber: they can still use the form below
        }
        return '<div class="tbc-member">'
             . '<div class="tbc-member-txt"><strong>మీ పేజీలో రాయండి</strong>'
             . '<span>సామెతలు, పద్యాలు, కవితలు, వ్యాసాలు, ముగ్గు ఫొటోలు రాసి పంపండి; మీ రచనలన్నీ ఒకే చోట చూసుకోండి. సమీక్ష తర్వాత ప్రచురితమవుతాయి.</span></div>'
             . '<div class="tbc-member-btns">'
             . '<a class="tbc-btn tbc-btn-inline" href="' . esc_url(tb_write_url('new')) . '">✍ కొత్త రచన</a>'
             . '<a class="tbc-btn-ghost" href="' . esc_url(tb_write_url()) . '">నా రచనలు</a>'
             . '</div></div>';
    }

    $login = wp_login_url(tb_write_url('new'));
    $html  = '<div class="tbc-member">'
           . '<div class="tbc-member-txt"><strong>సభ్యులుగా చేరండి</strong>'
           . '<span>ఉచిత ఖాతాతో మీ పేజీలో రాయండి, మీ రచనలన్నీ ఒకే చోట చూసుకోండి. ప్రతి రచన సమీక్ష తర్వాతే ప్రచురితమవుతుంది.</span></div>'
           . '<div class="tbc-member-btns">';
    if (get_option('users_can_register')) {
        $html .= '<a class="tbc-btn tbc-btn-inline" href="' . esc_url(wp_registration_url()) . '">ఖాతా తెరవండి</a>';
    }
    $html .= '<a class="tbc-btn-ghost" href="' . esc_url($login) . '">లాగిన్</a>'
           . '</div></div>';
    return $html;
}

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
    $member = is_user_logged_in() ? wp_get_current_user() : null;

    // human check (members already proved themselves at sign-up)
    if (!$member) {
        $sum = isset($_POST['tb_sum']) ? (int) $_POST['tb_sum'] : -1;
        $hash = isset($_POST['tb_sum_hash']) ? (string) $_POST['tb_sum_hash'] : '';
        if (!hash_equals(wp_hash($sum . '|tb_sum'), $hash)) {
            tb_collab_bounce('spam');
        }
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
    if ($member) {
        $name  = $member->display_name;
        $email = $member->user_email;
    }

    if ($title === '' || $name === '') {
        tb_collab_bounce('fields');
    }
    if (!is_email($email)) {
        tb_collab_bounce('email');
    }
    $origin = isset($_POST['tb_origin']) ? sanitize_key($_POST['tb_origin']) : '';
    $terms  = tb_terms_check($origin, $source, !empty($_POST['tb_agree']));
    if ($terms !== '') {
        tb_collab_bounce(empty($_POST['tb_agree']) ? 'terms' : 'origin');
    }

    // insert as pending first so we can attach an uploaded image to it.
    // The flag stops the "submitted for review" hook below from emailing twice.
    $GLOBALS['tb_collab_form_submit'] = true;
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
    $content .= tb_terms_credit_html($origin, $source);

    wp_update_post(array('ID' => $post_id, 'post_content' => $content));

    if ($tags !== '') {
        wp_set_post_tags($post_id, $tags, true);
    }

    // contributor identity in postmeta (never trust an author id)
    update_post_meta($post_id, '_tb_contributor', 1);
    update_post_meta($post_id, '_tb_contributor_name', $name);
    if ($member) {
        // account email is read live from the user, so it isn't copied here
        update_post_meta($post_id, '_tb_contributor_user', (int) $member->ID);
    } else {
        update_post_meta($post_id, '_tb_contributor_email', $email);
    }
    update_post_meta($post_id, '_tb_submitted_ip', tb_collab_ip());
    tb_terms_record($post_id, $origin);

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

    $clean = tb_collab_clean_image($f['tmp_name']);
    if (is_wp_error($clean)) {
        return $clean;
    }
    clearstatcache(true, $f['tmp_name']);
    $_FILES['tb_image']['size'] = filesize($f['tmp_name']);

    add_filter('upload_mimes', 'tb_collab_only_images', 99);
    $att_id = media_handle_upload('tb_image', $post_id);
    remove_filter('upload_mimes', 'tb_collab_only_images', 99);

    return $att_id;
}

/**
 * Re-encode an uploaded photo in place: turn it upright, shrink it to at most 2000px
 * and save it again. Re-saving through GD drops all EXIF data, including the GPS
 * position phones store (a ముగ్గు photo would otherwise publish the sender's home location).
 * Without the exif extension we can't read the orientation, so the photo is left as it
 * is rather than saved sideways.
 */
function tb_collab_clean_image($path) {
    if (!function_exists('exif_read_data') || !function_exists('imagecreatetruecolor')) {
        return true;
    }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $only_gd = function () { return array('WP_Image_Editor_GD'); };
    add_filter('wp_image_editors', $only_gd, 99);
    $ed = wp_get_image_editor($path);
    remove_filter('wp_image_editors', $only_gd, 99);
    if (is_wp_error($ed)) {
        return true; // e.g. this server's GD can't write WEBP: keep the file as sent
    }
    if (method_exists($ed, 'maybe_exif_rotate')) {
        $ed->maybe_exif_rotate();
    }
    $ed->resize(2000, 2000, false); // an error here only means it is already small enough
    $ed->set_quality(85);
    $info  = @getimagesize($path);
    $mime  = $info ? $info['mime'] : 'image/jpeg';
    $saved = $ed->save($path . '.tbclean', $mime);
    if (is_wp_error($saved) || empty($saved['path']) || !@rename($saved['path'], $path)) {
        return new WP_Error('clean', 'could not process image');
    }
    return true;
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
    $name = get_post_meta($post_id, '_tb_contributor', true) ? tb_collab_credit_name($post_id) : '';
    if ($name) {
        $extra .= '<p class="tbc-credit">✍ అందించినవారు: <strong>' . esc_html($name) . '</strong></p>';
    }

    // regional-variant nudge on proverbs
    if (has_category('samethalu', $post_id)) {
        $extra .= '<p class="tbc-variant">💬 మీ ప్రాంతంలో ఈ సామెత ఎలా చెబుతారు? కింద కామెంట్‌లో పంచుకోండి.</p>';
    }

    return $content . $extra . tb_collab_like_share_html($post_id) . tb_report_link_html($post_id);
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
        // One row per person: members are grouped by account (so a renamed
        // member keeps their count), guests by the name they typed.
        $rows = $wpdb->get_results(
            "SELECT MAX(COALESCE(u.display_name, nm.meta_value)) AS name, COUNT(*) AS cnt
               FROM {$wpdb->posts} p
               JOIN {$wpdb->postmeta} c  ON c.post_id = p.ID AND c.meta_key = '_tb_contributor'
          LEFT JOIN {$wpdb->postmeta} um ON um.post_id = p.ID AND um.meta_key = '_tb_contributor_user'
          LEFT JOIN {$wpdb->users} u     ON u.ID = um.meta_value
          LEFT JOIN {$wpdb->postmeta} nm ON nm.post_id = p.ID AND nm.meta_key = '_tb_contributor_name'
              WHERE p.post_status = 'publish'
                AND p.post_type = 'post'
              GROUP BY COALESCE(CONCAT('u:', u.ID), CONCAT('n:', nm.meta_value))
             HAVING name IS NOT NULL AND name <> ''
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
    if ($new === 'publish' && $old !== 'publish' && get_post_meta($post->ID, '_tb_contributor', true)) {
        $email = tb_collab_credit_email($post->ID);
        if ($email && is_email($email)) {
            wp_mail($email, 'మీ రచన ప్రచురితమైంది 🎉',
                "నమస్కారం,\n\nమీరు అందించిన \"" . get_the_title($post->ID) . "\" ఇప్పుడు telugubidda.in లో ప్రచురితమైంది:\n" . get_permalink($post->ID) . "\n\nధన్యవాదాలు!\nTelugu Bidda");
        }
    }
}

/* ============================================================ members: sign-up */

/*
 * Registration itself is WordPress's own (wp-login.php?action=register), switched
 * on under Settings → General or from this plugin's settings page. WordPress emails
 * a set-password link, so an account only works once its email is confirmed.
 * Below: light bot protection, and every self-registered account is a Contributor.
 */

add_action('register_form', 'tb_collab_register_fields');
function tb_collab_register_fields() {
    $ts = time();
    echo '<input type="hidden" name="tb_reg_ts" value="' . (int) $ts . '">';
    echo '<input type="hidden" name="tb_reg_sig" value="' . esc_attr(wp_hash($ts . '|tb_reg')) . '">';
    // honeypot: real users never see or fill this
    echo '<p style="position:absolute;left:-9999px;height:0;overflow:hidden" aria-hidden="true">'
       . '<label>Website<input type="text" name="tb_reg_site" tabindex="-1" autocomplete="off"></label></p>';
}

add_filter('registration_errors', 'tb_collab_register_check', 10, 3);
function tb_collab_register_check($errors, $login, $email) {
    $fail = false;
    if (!empty($_POST['tb_reg_site'])) {
        $fail = true; // honeypot filled
    }
    $ts  = isset($_POST['tb_reg_ts']) ? (int) $_POST['tb_reg_ts'] : 0;
    $sig = isset($_POST['tb_reg_sig']) ? (string) $_POST['tb_reg_sig'] : '';
    if (!$ts || !hash_equals(wp_hash($ts . '|tb_reg'), $sig)) {
        $fail = true; // form not loaded from this site
    } elseif ((time() - $ts) < 4 || (time() - $ts) > DAY_IN_SECONDS) {
        $fail = true; // too fast for a person, or a stale page
    }
    if ($fail) {
        $errors->add('tb_spam', 'క్షమించండి, మీ నమోదును ధృవీకరించలేకపోయాం. పేజీని రీలోడ్ చేసి మళ్ళీ ప్రయత్నించండి.');
    }
    // at most 3 new accounts per IP per day
    if ((int) get_transient('tb_reg_' . md5(tb_collab_ip())) >= 3) {
        $errors->add('tb_rate', 'ఈ నెట్‌వర్క్ నుండి ఈరోజు ఎక్కువ ఖాతాలు తెరవబడ్డాయి. రేపు మళ్ళీ ప్రయత్నించండి.');
    }
    return $errors;
}

// fires only for accounts created through the public sign-up form
add_action('register_new_user', 'tb_collab_on_register');
function tb_collab_on_register($user_id) {
    // Always Contributor, whatever "New User Default Role" says: a mistaken
    // Author/Editor/Administrator default must never let strangers publish.
    $u = new WP_User($user_id);
    $u->set_role('contributor');

    $rk = 'tb_reg_' . md5(tb_collab_ip());
    set_transient($rk, (int) get_transient($rk) + 1, DAY_IN_SECONDS);
}

/* ============================================================ members: submit for review */

// When a member presses "Submit for Review", mark the post as contributed and tell the admin.
add_action('transition_post_status', 'tb_collab_on_pending', 10, 3);
function tb_collab_on_pending($new, $old, $post) {
    if ($new !== 'pending' || $old === 'pending' || $post->post_type !== 'post') {
        return;
    }
    if (!empty($GLOBALS['tb_collab_form_submit'])) {
        return; // the submission form records and notifies by itself
    }
    $author = get_userdata((int) $post->post_author);
    if (!$author || user_can($author, 'publish_posts')) {
        return; // staff moving their own posts around
    }
    update_post_meta($post->ID, '_tb_contributor', 1);
    update_post_meta($post->ID, '_tb_contributor_user', (int) $author->ID);
    update_post_meta($post->ID, '_tb_contributor_name', $author->display_name); // fallback if the account is deleted
    delete_transient('tb_contributors');
    tb_collab_notify_admin($post->ID, 'సభ్యుని రచన', $author->display_name, $author->user_email);
}

/* ============================================================ members: simple admin */

// After login, send members to their own posts instead of the dashboard.
add_filter('login_redirect', 'tb_collab_login_redirect', 10, 3);
function tb_collab_login_redirect($redirect_to, $requested, $user) {
    if (tb_collab_is_writer($user) && ($requested === '' || $requested === admin_url() || $redirect_to === admin_url())) {
        return admin_url('edit.php');
    }
    return $redirect_to;
}

// The dashboard means nothing to a member: send them to their posts.
add_action('load-index.php', function () {
    if (tb_collab_is_writer()) {
        wp_safe_redirect(tb_write_url()); // members write on the site (includes/write.php)
        exit;
    }
});

// Leave members only Posts and Profile in the admin menu.
add_action('admin_menu', function () {
    if (!tb_collab_is_writer()) {
        return;
    }
    remove_menu_page('index.php');
    remove_menu_page('edit-comments.php');
    remove_menu_page('tools.php');
}, 999);

// Members see only their own posts in the list, not the whole site's.
add_action('pre_get_posts', function ($q) {
    global $pagenow;
    if (is_admin() && $q->is_main_query() && $pagenow === 'edit.php' && tb_collab_is_writer()) {
        $q->set('author', get_current_user_id());
    }
});
add_filter('views_edit-post', function ($views) {
    return tb_collab_is_writer() ? array() : $views; // site-wide counts would confuse
});

// Trim the admin bar for members.
add_action('admin_bar_menu', function ($bar) {
    if (!tb_collab_is_writer()) {
        return;
    }
    $bar->remove_node('wp-logo');
    $bar->remove_node('comments');
    $bar->remove_node('dashboard');
}, 999);

// Point members back to the guest form for ముగ్గు photos (the Contributor role can't upload).
add_action('admin_notices', function () {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->id !== 'edit-post' || !tb_collab_is_writer()) {
        return;
    }
    $photos = tb_collab_member_photos()
        ? 'ఫొటో చేర్చాలంటే ఎడిటర్‌లో <strong>+</strong> నొక్కి <strong>Image</strong> ఎంచుకోండి (5MB లోపు, రోజుకు 10).'
        : 'ముగ్గు ఫొటోల కోసం <a href="' . esc_url(home_url('/submit-telugubidda/')) . '">ఈ ఫారం</a> వాడండి.';
    echo '<div class="notice notice-info"><p>రచనను రాసి <strong>Submit for Review</strong> నొక్కండి — సమీక్ష తర్వాత ప్రచురితమవుతుంది. ' . $photos . '</p></div>';
});

/* ============================================================ editor: one clean block editor */

// Everyone: formatting toolbar fixed at the top (Word-like) and no welcome tour,
// as defaults only: a user who changes them in the editor keeps their choice.
add_action('enqueue_block_editor_assets', function () {
    // Runs after the editor has set its own defaults (initializeEditor also runs on domReady, registered earlier).
    wp_add_inline_script('wp-edit-post', "wp.domReady(function(){setTimeout(function(){var p=wp.data&&wp.data.dispatch('core/preferences');if(!p||!p.setDefaults){return;}"
        . "p.setDefaults('core',{fixedToolbar:true});"
        . "p.setDefaults('core/edit-post',{welcomeGuide:false,fixedToolbar:true});},0);});");
});

/** Blocks a member writer can use: text only (members can't upload, and essays need nothing more). */
function tb_collab_writer_blocks() {
    return array(
        'core/paragraph', 'core/heading', 'core/list', 'core/list-item',
        'core/quote', 'core/verse', 'core/separator',
        'core/freeform', // the Classic block: posts sent through the form open in it
    );
}

add_filter('allowed_block_types_all', function ($allowed, $context) {
    return tb_collab_is_writer() ? tb_collab_writer_blocks() : $allowed;
}, 10, 2);

// Members: no pattern library, Openverse images or code view, which only distract.
add_filter('block_editor_settings_all', function ($settings) {
    if (!tb_collab_is_writer()) {
        return $settings;
    }
    $settings['__experimentalBlockPatterns']          = array();
    $settings['__experimentalBlockPatternCategories'] = array();
    $settings['enableOpenverseMediaCategory']         = false;
    $settings['codeEditingEnabled']                   = false;
    return $settings;
});
add_filter('should_load_remote_block_patterns', function ($load) {
    return tb_collab_is_writer() ? false : $load;
});

// Members: hide Yoast SEO entirely (box, sidebar, scores, pop-ups). SEO is the admin's job;
// the admin still sees Yoast as before.
add_filter('wpseo_use_page_analysis', function ($on) {
    return tb_collab_is_writer() ? false : $on;
});
add_action('add_meta_boxes', function () {
    if (tb_collab_is_writer()) {
        remove_meta_box('wpseo_meta', 'post', 'normal');
    }
}, 100);
add_action('admin_enqueue_scripts', function () {
    if (!tb_collab_is_writer()) {
        return;
    }
    $is_yoast = function ($h) {
        return stripos($h, 'yoast') !== false || stripos($h, 'wpseo') === 0 || stripos($h, 'wp-seo') === 0;
    };
    foreach (wp_scripts()->queue as $h) {
        if ($is_yoast($h)) { wp_dequeue_script($h); }
    }
    foreach (wp_styles()->queue as $h) {
        if ($is_yoast($h)) { wp_dequeue_style($h); }
    }
}, 999);
add_action('admin_bar_menu', function ($bar) {
    if (tb_collab_is_writer()) {
        $bar->remove_node('wpseo-menu');
    }
}, 999);

/* ============================================================ members: photos in posts */

/** Admin switch (on by default): may member writers add photos to their posts? */
function tb_collab_member_photos() {
    return get_option('tb_member_photos', '1') === '1';
}

// Grant upload_files to writers on the fly (no change stored in the role, so turning
// the switch off or removing the plugin takes it away again). Reads $allcaps directly:
// calling user_can() here would loop back into this filter.
add_filter('user_has_cap', function ($allcaps) {
    if (!empty($allcaps['edit_posts']) && empty($allcaps['publish_posts']) && tb_collab_member_photos()) {
        $allcaps['upload_files'] = true;
    }
    return $allcaps;
});

// Writers may upload photos only.
add_filter('upload_mimes', function ($mimes, $user = null) {
    $u = $user ? get_userdata(is_object($user) ? $user->ID : $user) : wp_get_current_user();
    return ($u && tb_collab_is_writer($u)) ? tb_collab_only_images($mimes) : $mimes;
}, 99, 2);

// Writers: at most 5MB a photo, 10 a day; every photo is cleaned like the guest form's.
add_filter('wp_handle_upload_prefilter', function ($file) {
    if (!empty($GLOBALS['tb_voice_uploading'])) {
        return $file; // a voice recording: checked by tb_voice_submit()
    }
    if (!tb_collab_is_writer() || !empty($file['error'])) {
        return $file;
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        $file['error'] = 'ఫొటో 5MB లోపు ఉండాలి.';
        return $file;
    }
    $info = @getimagesize($file['tmp_name']);
    if ($info === false || !in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP), true)) {
        $file['error'] = 'JPG, PNG లేదా WEBP ఫొటోలు మాత్రమే.';
        return $file;
    }
    $today = get_posts(array(
        'post_type' => 'attachment', 'post_status' => 'any', 'author' => get_current_user_id(),
        'date_query' => array(array('after' => '24 hours ago')), 'fields' => 'ids', 'posts_per_page' => 10,
        'no_found_rows' => true,
    ));
    if (count($today) >= 10) {
        $file['error'] = 'ఈ రోజుకు ఫొటోల పరిమితి (10) దాటింది. రేపు మళ్ళీ ప్రయత్నించండి.';
        return $file;
    }
    $clean = tb_collab_clean_image($file['tmp_name']);
    if (is_wp_error($clean)) {
        $file['error'] = 'ఫొటోను ప్రాసెస్ చేయలేకపోయాం. మరో ఫొటో ప్రయత్నించండి.';
        return $file;
    }
    clearstatcache(true, $file['tmp_name']);
    $file['size'] = filesize($file['tmp_name']);
    return $file;
});

// Writers see only their own photos in the media picker and list.
add_filter('ajax_query_attachments_args', function ($q) {
    if (tb_collab_is_writer()) {
        $q['author'] = get_current_user_id();
    }
    return $q;
});
add_action('pre_get_posts', function ($q) {
    global $pagenow;
    if (is_admin() && $q->is_main_query() && $pagenow === 'upload.php' && tb_collab_is_writer()) {
        $q->set('author', get_current_user_id());
    }
});
// Photos are added from inside the editor; a separate Media menu would only confuse.
add_action('admin_menu', function () {
    if (tb_collab_is_writer()) {
        remove_menu_page('upload.php');
    }
}, 999);

// The image block, for writers allowed to add photos.
add_filter('allowed_block_types_all', function ($allowed) {
    if (tb_collab_is_writer() && tb_collab_member_photos() && is_array($allowed)) {
        $allowed[] = 'core/image';
    }
    return $allowed;
}, 20);

// When a writer's post is deleted for good (a rejected submission), delete the photos
// they uploaded into it too, so they don't stay public in the uploads folder.
add_action('before_delete_post', function ($post_id) {
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'post' || !get_post_meta($post_id, '_tb_contributor', true)) {
        return;
    }
    $atts = get_posts(array(
        'post_type' => 'attachment', 'post_status' => 'any', 'post_parent' => $post_id, 'posts_per_page' => -1,
    ));
    foreach ($atts as $a) {
        // the sender's own photos (guests upload as user 0); never staff images
        if ((int) $a->post_author === (int) $post->post_author || (int) $a->post_author === 0) {
            wp_delete_attachment($a->ID, true);
        }
    }
});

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
            $name = tb_collab_credit_name(get_the_ID());
            echo '<li><a href="' . esc_url(get_edit_post_link()) . '">' . esc_html(get_the_title()) . '</a> — ' . esc_html($name) . '</li>';
        }
        echo '</ul>';
    }
    wp_reset_postdata();
    echo '<p><a href="' . esc_url(admin_url('edit.php?post_status=pending&post_type=post')) . '">అన్నీ చూడండి →</a></p>';
    $nr = (int) wp_count_posts('tb_report')->private;
    echo '<p>⚑ ఫిర్యాదులు: <strong>' . $nr . '</strong>'
       . ($nr ? ' · <a href="' . esc_url(admin_url('edit.php?post_type=tb_report')) . '">చూడండి →</a> (పరిష్కరించాక ట్రాష్‌లో వేయండి)' : '') . '</p>';
    $nv = (int) wp_count_posts('tb_voice')->pending;
    echo '<p>🎙 గొంతు రికార్డింగ్‌లు సమీక్షకు: <strong>' . $nv . '</strong>'
       . ($nv ? ' · <a href="' . esc_url(admin_url('edit.php?post_type=tb_voice&post_status=pending')) . '">వినండి →</a>' : '') . '</p>';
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
    if (isset($_POST['tb_signup']) && check_admin_referer('tb_signup')) {
        if ($_POST['tb_signup'] === 'on') {
            update_option('users_can_register', 1);
            update_option('default_role', 'contributor');
            $done = '<div class="notice notice-success"><p>సభ్యత్వ నమోదు ప్రారంభించబడింది (Contributor పాత్రతో).</p></div>';
        } else {
            update_option('users_can_register', 0);
            $done = '<div class="notice notice-success"><p>సభ్యత్వ నమోదు ఆపివేయబడింది. ఇప్పటికే ఉన్న సభ్యులు లాగిన్ అవ్వగలరు.</p></div>';
        }
    }
    if (isset($_POST['tb_photos']) && check_admin_referer('tb_photos')) {
        update_option('tb_member_photos', $_POST['tb_photos'] === 'on' ? '1' : '0');
        $done = '<div class="notice notice-success"><p>' . ($_POST['tb_photos'] === 'on' ? 'సభ్యులు ఫొటోలు చేర్చగలరు.' : 'సభ్యుల ఫొటో అప్‌లోడ్ ఆపివేయబడింది.') . '</p></div>';
    }
    echo '<div class="wrap"><h1>Telugu Bidda Collaboration</h1>' . $done;

    $open    = (bool) get_option('users_can_register');
    $writers = count_users();
    $n_contrib = isset($writers['avail_roles']['contributor']) ? (int) $writers['avail_roles']['contributor'] : 0;
    echo '<h2>సభ్యులు</h2>';
    echo '<p>నమోదు: <strong>' . ($open ? 'తెరిచి ఉంది' : 'మూసి ఉంది') . '</strong> · Contributors: <strong>' . $n_contrib . '</strong>'
       . ' · <a href="' . esc_url(admin_url('users.php?role=contributor')) . '">సభ్యులను చూడండి</a></p>';
    echo '<p>కొత్త సభ్యులు ఎల్లప్పుడూ <strong>Contributor</strong>గా చేరతారు: రాయగలరు, సమీక్షకు పంపగలరు, కానీ ప్రచురించలేరు. ఇమెయిల్ ధృవీకరించిన తర్వాతే ఖాతా పని చేస్తుంది.</p>';
    echo '<form method="post">';
    wp_nonce_field('tb_signup');
    echo $open
        ? '<p><button class="button" name="tb_signup" value="off">నమోదు ఆపివేయండి</button></p>'
        : '<p><button class="button button-primary" name="tb_signup" value="on">సభ్యత్వ నమోదు ప్రారంభించండి</button></p>';
    echo '</form>';
    $ph = tb_collab_member_photos();
    echo '<h3>సభ్యుల ఫొటోలు</h3><p>ప్రస్తుతం: <strong>' . ($ph ? 'అనుమతి ఉంది' : 'ఆపివేయబడింది') . '</strong>. '
       . 'JPG/PNG/WEBP మాత్రమే, 5MB లోపు, రోజుకు 10. ప్రతి ఫొటోను 2000px కు తగ్గించి, GPS స్థానం వంటి EXIF సమాచారం తీసివేస్తాం. '
       . 'సభ్యులు తమ ఫొటోలనే చూడగలరు. తిరస్కరించిన రచనను శాశ్వతంగా తొలగిస్తే దాని ఫొటోలూ తొలగిపోతాయి.</p>';
    if (!function_exists('exif_read_data') || !function_exists('imagecreatetruecolor')) {
        echo '<p style="color:#b32d2e">ఈ సర్వర్‌లో PHP <code>exif</code> లేదా <code>gd</code> extension లేదు: ఫొటోల నుండి GPS స్థానం తీసివేయలేం. హోస్టింగ్ PHP సెట్టింగ్‌లలో దాన్ని ఆన్ చేయండి.</p>';
    }
    echo '<form method="post">';
    wp_nonce_field('tb_photos');
    echo $ph
        ? '<p><button class="button" name="tb_photos" value="off">ఫొటో అప్‌లోడ్ ఆపివేయండి</button></p>'
        : '<p><button class="button button-primary" name="tb_photos" value="on">ఫొటో అప్‌లోడ్ అనుమతించండి</button></p>';
    echo '</form>';
    echo '<h2>కామెంట్‌లు</h2><p>దిగుమతి అయిన అన్ని పాత టపాలపై కామెంట్‌లు మూసివేయబడి ఉన్నాయి. కింది బటన్‌తో వాటిని తెరవండి (కొత్త కామెంట్‌లు సమీక్ష కోసం వేచి ఉంటాయి).</p>';
    echo '<form method="post">';
    wp_nonce_field('tb_open_comments');
    echo '<p><button class="button button-primary" name="tb_open_comments" value="1">అన్ని టపాలపై కామెంట్‌లు తెరవండి</button></p></form>';
    echo '<h2>సిఫారసులు</h2><ul style="list-style:disc;margin-left:20px">'
       . '<li>Settings → Discussion లో "Comment must be manually approved" ఆన్ చేయండి.</li>'
       . '<li>స్పామ్ కోసం ఉచిత <strong>Akismet</strong> ప్లగిన్ యాక్టివేట్ చేయండి.</li>'
       . '<li>ఇమెయిల్‌లు అందడానికి Hostinger SMTP సెటప్ చేయండి (సభ్యుల పాస్‌వర్డ్ లింక్‌లకు ఇది తప్పనిసరి).</li>'
       . '<li>Settings → Privacy లో గోప్యతా విధాన పేజీని ప్రచురించండి — సభ్యుల ఇమెయిల్‌లు నిల్వ అవుతాయి.</li>'
       . '<li>Settings → General → Site Language లో తెలుగు ఎంచుకుని Save చేసి, మళ్ళీ English కి మార్చండి — తెలుగు భాష ప్యాక్ ఇన్‌స్టాల్ అవుతుంది, సభ్యులు తమ Profile లో తెలుగు ఎంచుకోవచ్చు.</li></ul></div>';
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
/* a link styled as a button: beat the general link colour (.tb-home a) */
.tb-home a.tbc-btn,.tb-home a.tbc-btn:hover,a.tbc-btn,a.tbc-btn:hover{color:#fff}
.tbc-note{color:#6b6b6b;font-size:.9rem;margin:0}
.tbc-member{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;background:#fdf6e3;border:1px solid #f0dfae;border-radius:16px;padding:20px 22px;margin-bottom:22px}
.tbc-member-txt{display:flex;flex-direction:column;gap:4px;flex:1;min-width:240px}
.tbc-member-txt strong{color:var(--maroon);font-size:1.1rem}
.tbc-member-txt span{color:#5c4a2a;font-size:.93rem}
.tbc-member-btns{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
.tbc-btn-ghost{display:inline-block;text-decoration:none;font-weight:700;color:var(--maroon);border:1.5px solid var(--maroon);border-radius:999px;padding:11px 24px}
.tbc-btn-ghost:hover{background:#fbeeee}
.tbc-quick-h{color:var(--ink);font-size:1.05rem;margin:4px 0 12px}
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
    // the Telugu Bidda theme self-hosts its fonts: no requests to Google then
    $fonts = current_theme_supports('telugubidda') ? '' : '<link rel="preconnect" href="https://fonts.googleapis.com">'
         . '<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Telugu:wght@400;600;700&display=swap" rel="stylesheet">';
    return $fonts . '<style>' . $css . '</style>';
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
