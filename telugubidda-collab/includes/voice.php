<?php
/**
 * Voice recordings for poems.
 *
 * Members (logged in) record themselves in the browser, or pick a recording from their phone, reciting a
 * padyam and explaining its meaning. The browser turns every recording into a small MP3 before sending it
 * (plays on every phone, and drops whatever the phone stored inside the file), so the server only ever
 * accepts plain MP3. Every recording waits for review. Approved recordings replace the device voice on the
 * poem page; with more than one there is a chooser ("రాము గారి గొంతులో"). Members can re-record (the new one
 * replaces the old once approved) or delete theirs at any time.
 */
if (!defined('ABSPATH')) {
    exit;
}

const TB_VOICE_MAX_SEC     = 480;             // 8 minutes: a long story read slowly for children
const TB_VOICE_MAX_BYTES   = 4 * 1024 * 1024; // 8 min of 48 kbps MP3 is 2.9 MB
const TB_VOICE_MAX_PENDING = 3;               // waiting for review, per member
const TB_VOICE_MAX_DAY     = 6;               // sent in 24 hours, per member

/** Categories whose posts take recordings (శతకాలు are tags inside పద్యాలు; kids' stories are కథలు). */
function tb_voice_cats() {
    return (array) apply_filters('tb_voice_categories', array('padyalu', 'kathalu'));
}

/** Stories are read aloud as they are; poems are read and then explained. */
function tb_voice_is_story($post) {
    return has_category('kathalu', $post);
}

/**
 * Any member (Contributor and up) may record a story; every recording still waits for review.
 * Visitors get no "log in / join" prompt on stories: kids' pages should not invite sign-ups.
 */
function tb_voice_can_record_story() {
    return current_user_can((string) apply_filters('tb_voice_story_cap', 'edit_posts'));
}

function tb_voice_enabled_for($post) {
    $post = get_post($post);
    return $post && $post->post_type === 'post' && $post->post_status === 'publish' && has_category(tb_voice_cats(), $post);
}

/* ============================================================ storage */

add_action('init', function () {
    $cap = 'edit_others_posts'; // editors and admins review; members never see this screen
    register_post_type('tb_voice', array(
        'labels' => array(
            'name' => 'గొంతు రికార్డింగ్‌లు', 'singular_name' => 'రికార్డింగ్', 'menu_name' => 'రికార్డింగ్‌లు',
            'all_items' => 'అన్ని రికార్డింగ్‌లు', 'edit_item' => 'రికార్డింగ్', 'search_items' => 'వెతకండి',
            'not_found' => 'రికార్డింగ్‌లు లేవు', 'not_found_in_trash' => 'చెత్తబుట్టలో ఏమీ లేవు',
        ),
        'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_position' => 26,
        'menu_icon' => 'dashicons-microphone', 'supports' => array('title'), 'rewrite' => false,
        'query_var' => false, 'show_in_rest' => false, 'map_meta_cap' => false,
        'delete_with_user' => true, // a deleted member's voice goes with them
        'capabilities' => array(
            'edit_post' => $cap, 'read_post' => $cap, 'delete_post' => $cap, 'edit_posts' => $cap,
            'edit_others_posts' => $cap, 'publish_posts' => $cap, 'read_private_posts' => $cap,
            'delete_posts' => $cap, 'delete_others_posts' => $cap, 'delete_published_posts' => $cap,
            'edit_published_posts' => $cap, 'create_posts' => 'do_not_allow',
        ),
    ));
});

/** Name shown for a recording: the member's current display name, else the name stored when sent. */
function tb_voice_name($v) {
    $u = get_userdata((int) $v->post_author);
    return ($u && $u->display_name !== '') ? $u->display_name : (string) get_post_meta($v->ID, '_tb_voice_name', true);
}

/** Approved recordings of a post, the featured one first, then oldest first. */
function tb_voice_list($post_id) {
    $vs = get_posts(array(
        'post_type' => 'tb_voice', 'post_status' => 'publish', 'post_parent' => (int) $post_id,
        'posts_per_page' => 20, 'orderby' => 'date', 'order' => 'ASC', 'no_found_rows' => true,
    ));
    $feat = (int) get_post_meta($post_id, '_tb_voice_featured', true);
    $out  = array();
    foreach ($vs as $v) {
        $url = wp_get_attachment_url((int) get_post_meta($v->ID, '_tb_voice_att', true));
        if (!$url) {
            continue;
        }
        $row = array('id' => $v->ID, 'name' => tb_voice_name($v), 'url' => $url);
        if ($v->ID === $feat) {
            array_unshift($out, $row);
        } else {
            $out[] = $row;
        }
    }
    return $out;
}

/** Drop the poem page from caches so a newly approved or deleted recording shows at once. */
function tb_voice_purge($post_id) {
    clean_post_cache($post_id);
    do_action('litespeed_purge_post', (int) $post_id);
}

/** Delete a recording for good, with its file. */
function tb_voice_delete($voice_id) {
    wp_delete_post((int) $voice_id, true); // the file goes in before_delete_post below
}

add_action('before_delete_post', function ($id) {
    $p = get_post($id);
    if (!$p) {
        return;
    }
    if ($p->post_type === 'tb_voice') {
        $att = (int) get_post_meta($id, '_tb_voice_att', true);
        if ($att) {
            wp_delete_attachment($att, true);
        }
        if ((int) get_post_meta($p->post_parent, '_tb_voice_featured', true) === (int) $id) {
            delete_post_meta($p->post_parent, '_tb_voice_featured');
        }
        tb_voice_purge($p->post_parent);
    } elseif ($p->post_type === 'post') {
        // a poem deleted for good takes its recordings with it
        $kids = get_posts(array('post_type' => 'tb_voice', 'post_status' => 'any', 'post_parent' => $id, 'posts_per_page' => -1, 'fields' => 'ids'));
        foreach ($kids as $k) {
            tb_voice_delete($k);
        }
    }
});

// Approved: retire the recording it replaces, make it the featured one if there is none, tell the member.
add_action('transition_post_status', function ($new, $old, $v) {
    if ($v->post_type !== 'tb_voice' || $new !== 'publish' || $old === 'publish') {
        return;
    }
    $poem = (int) $v->post_parent;
    $repl = (int) get_post_meta($v->ID, '_tb_voice_replaces', true);
    $feat = (int) get_post_meta($poem, '_tb_voice_featured', true);
    if ($repl && ($r = get_post($repl)) && $r->post_type === 'tb_voice' && (int) $r->post_author === (int) $v->post_author) {
        if ($feat === $repl) {
            update_post_meta($poem, '_tb_voice_featured', $v->ID);
            $feat = $v->ID;
        }
        tb_voice_delete($repl);
    }
    if (!$feat || !get_post($feat)) {
        update_post_meta($poem, '_tb_voice_featured', $v->ID);
    }
    tb_voice_purge($poem);
    $u = get_userdata((int) $v->post_author);
    if ($u && is_email($u->user_email)) {
        wp_mail($u->user_email, 'మీ రికార్డింగ్ ప్రచురించబడింది — ' . get_the_title($poem),
            "నమస్కారం {$u->display_name} గారు,\n\n\"" . get_the_title($poem) . "\" పై మీ రికార్డింగ్ ఇప్పుడు అందరూ వినగలరు:\n"
            . get_permalink($poem) . "\n\nధన్యవాదాలు!\nతెలుగుబిడ్డ");
    }
}, 10, 3);

/* ============================================================ on the poem page */

/** The player that takes the place of the device voice, or '' when nothing is approved yet. */
function tb_voice_player($post_id) {
    $list = tb_voice_list($post_id);
    if (!$list) {
        return '';
    }
    $GLOBALS['tb_voice_js'] = true;
    ob_start();
    echo tb_voice_css(); ?>
    <div class="tbv-player" data-tbv-player>
      <span class="tbv-ic" aria-hidden="true">🔊</span>
      <?php if (count($list) > 1) : ?>
        <select class="tbv-pick" data-tbv-pick aria-label="ఎవరి గొంతులో వినాలి">
          <?php foreach ($list as $r) : ?>
            <option value="<?php echo esc_url($r['url']); ?>"><?php echo esc_html($r['name']); ?> గారి గొంతులో</option>
          <?php endforeach; ?>
        </select>
      <?php else : ?>
        <span class="tbv-who"><?php echo esc_html($list[0]['name']); ?> గారి గొంతులో</span>
      <?php endif; ?>
      <audio controls preload="none" src="<?php echo esc_url($list[0]['url']); ?>"></audio>
    </div>
    <?php
    return ob_get_clean();
}

/**
 * The "record it in your voice" button in the reading bar at the top of a poem or story.
 * Members jump to the recorder below; visitors get a small "log in / join" panel (no JS needed).
 * Same for every logged-out visitor, so pages stay cacheable.
 */
function tb_voice_bar_button($post_id) {
    if (!tb_voice_enabled_for($post_id)) {
        return '';
    }
    $story = tb_voice_is_story($post_id);
    $label = '<span aria-hidden="true">🎙</span> ' . ($story ? 'ఈ కథను మీ గొంతులో వినిపించండి' : 'ఈ పద్యాన్ని మీ గొంతులో వినిపించండి');
    if (is_user_logged_in()) {
        if ($story && !tb_voice_can_record_story()) {
            return '';
        }
        return tb_voice_css() . '<button type="button" class="tb-kd-btn tbv-bar-btn" data-tbv-toggle aria-controls="tbv-rec" aria-expanded="false">' . $label . '</button>';
    }
    $join = get_option('users_can_register')
        ? '<a class="tbv-link" href="' . esc_url(wp_registration_url()) . '">సభ్యులుగా చేరండి</a>' : '';
    return tb_voice_css() . '<details class="tbv-ask"><summary class="tb-kd-btn tbv-bar-btn">' . $label . '</summary>'
         . '<div class="tbv-ask-pop"><p>రికార్డ్ చేయడానికి లాగిన్ అవ్వండి. సభ్యులు (పెద్దలు) మాత్రమే రికార్డ్ చేయగలరు; ప్రతి రికార్డింగ్‌ను మా బృందం విని ప్రచురిస్తుంది.</p>'
         . '<div class="tbv-acts"><a class="tbv-btn" href="' . esc_url(wp_login_url(get_permalink($post_id) . '#tbv-rec')) . '">లాగిన్</a>' . $join . '</div></div></details>';
}

/** The "record it in your voice" box under the poem. Same for every logged-out visitor, so pages stay cacheable. */
function tb_voice_invite($post_id) {
    if (!tb_voice_enabled_for($post_id)) {
        return '';
    }
    $story = tb_voice_is_story($post_id);
    if ($story && !tb_voice_can_record_story()) {
        return '';
    }
    $head  = $story
        ? '<strong>🎙 ఈ కథను మీ గొంతులో వినిపించండి</strong>'
          . '<span>పిల్లలకు చెప్పినట్టు నెమ్మదిగా, స్పష్టంగా చదవండి. సమీక్ష తర్వాత అందరూ వినగలరు.</span>'
        : '<strong>🎙 ఈ పద్యాన్ని మీ గొంతులో వినిపించండి</strong>'
          . '<span>పద్యం చదివి, దాని భావం మీ మాటల్లో చెప్పండి. సమీక్ష తర్వాత అందరూ వినగలరు.</span>';
    if (!is_user_logged_in()) {
        $join = get_option('users_can_register') ? ' <a class="tbv-link" href="' . esc_url(wp_registration_url()) . '">సభ్యులుగా చేరండి</a>' : '';
        return tb_voice_css() . '<aside class="tbv-box"><div class="tbv-txt">' . $head . '<span class="tbv-note">సభ్యులు మాత్రమే రికార్డ్ చేయగలరు.</span></div>'
             . '<div class="tbv-acts"><a class="tbv-btn" href="' . esc_url(wp_login_url(get_permalink($post_id))) . '">లాగిన్ అవ్వండి</a>' . $join . '</div></aside>';
    }
    $GLOBALS['tb_voice_js'] = true;
    $user = wp_get_current_user();
    $mine = get_posts(array(
        'post_type' => 'tb_voice', 'post_status' => array('pending', 'publish'), 'post_parent' => (int) $post_id,
        'author' => $user->ID, 'posts_per_page' => 5, 'orderby' => 'date', 'order' => 'DESC', 'no_found_rows' => true,
    ));
    $cfg = array(
        'ajax' => admin_url('admin-ajax.php'), 'nonce' => wp_create_nonce('tb_voice'), 'post' => (int) $post_id,
        'max' => TB_VOICE_MAX_SEC, 'lame' => plugins_url('assets/lame.min.js', dirname(__FILE__)),
    );
    ob_start();
    echo tb_voice_css(); ?>
    <aside class="tbv-box tbv-rec" id="tbv-rec" data-tbv-rec hidden data-cfg="<?php echo esc_attr(wp_json_encode($cfg)); ?>">
      <div class="tbv-txt"><?php echo $head; // static text above ?></div>
      <?php foreach ($mine as $m) : $att = wp_get_attachment_url((int) get_post_meta($m->ID, '_tb_voice_att', true)); ?>
        <div class="tbv-mine">
          <span class="tbv-state <?php echo $m->post_status === 'publish' ? 'on' : ''; ?>"><?php echo $m->post_status === 'publish' ? '✓ మీ రికార్డింగ్ ప్రచురించబడింది' : '⏳ మీ రికార్డింగ్ సమీక్షలో ఉంది'; ?></span>
          <?php if ($att) : ?><audio controls preload="none" src="<?php echo esc_url($att); ?>"></audio><?php endif; ?>
          <button type="button" class="tbv-link" data-tbv-del="<?php echo (int) $m->ID; ?>">తొలగించండి</button>
        </div>
      <?php endforeach; ?>
      <div data-step="consent">
        <?php if ($mine) : ?><p class="tbv-note">మళ్ళీ రికార్డ్ చేస్తే, కొత్తది ఆమోదం పొందాక పాతదాని స్థానంలో వస్తుంది.</p><?php endif; ?>
        <ul class="tbv-tips">
          <li>నిశ్శబ్దంగా ఉండే చోట, ఫోన్‌ను నోటికి ఒక అడుగు దూరంలో పట్టుకోండి.</li>
          <?php if ($story) : ?>
          <li>కథ పేరుతో మొదలుపెట్టి, చివర్లో నీతి కూడా చదవండి. కఠిన పదాలు చదవనవసరం లేదు.</li>
          <?php else : ?>
          <li>ముందు పద్యం చదవండి, తర్వాత భావం మీ సొంత మాటల్లో చెప్పండి. పుస్తకంలోని వ్యాఖ్యానాన్ని చదవకండి.</li>
          <?php endif; ?>
          <li><?php echo (int) (TB_VOICE_MAX_SEC / 60); ?> నిమిషాల లోపు.</li>
        </ul>
        <label class="tbv-consent"><input type="checkbox" data-tbv-ok><span>నా రికార్డింగ్‌ను నా పేరు (<strong><?php echo esc_html($user->display_name); ?></strong>) తో ఈ సైట్‌లో ప్రచురించడానికి అంగీకరిస్తున్నాను. ఎప్పుడైనా నేనే తొలగించవచ్చు.</span></label>
        <div class="tbv-acts">
          <button type="button" class="tbv-btn" data-tbv-start disabled>● రికార్డింగ్ మొదలుపెట్టండి</button>
          <label class="tbv-link tbv-file">ఫోన్‌లో రికార్డ్ చేసిన ఫైల్ ఎంచుకోండి<input type="file" accept="audio/*" data-tbv-file disabled hidden></label>
        </div>
      </div>
      <div data-step="recording" hidden>
        <p class="tbv-note">రికార్డ్ అవుతోంది. కిందికి జరుపుతూ చదవండి — ఆపే బటన్ స్క్రీన్ కింద ఉంటుంది.</p>
        <div class="tbv-recbar" role="group" aria-label="రికార్డింగ్">
          <span class="tbv-dot" aria-hidden="true"></span> <span class="tbv-time" data-tbv-time>0:00</span> / <?php echo (int) (TB_VOICE_MAX_SEC / 60); ?>:00
          <button type="button" class="tbv-btn" data-tbv-stop>■ ఆపండి</button>
        </div>
      </div>
      <div data-step="working" hidden><span class="tbv-note" data-tbv-work>సిద్ధం చేస్తున్నాం…</span></div>
      <div data-step="review" hidden>
        <p class="tbv-note">ఒకసారి విని చూడండి. మొదట్లో గానీ చివర్లో గానీ అవసరం లేని భాగం ఉంటే, కింది స్లైడర్లతో కత్తిరించండి. (నిశ్శబ్దం మేమే కొంత తీసేశాం.)</p>
        <canvas class="tbv-wave" data-tbv-wave height="72" aria-hidden="true"></canvas>
        <div class="tbv-trim">
          <label><span>మొదలు <b data-tbv-a>0:00.0</b></span><input type="range" min="0" step="0.1" value="0" data-tbv-from aria-label="రికార్డింగ్ ఎక్కడ మొదలవ్వాలి"></label>
          <label><span>చివర <b data-tbv-b>0:00.0</b></span><input type="range" min="0" step="0.1" value="0" data-tbv-to aria-label="రికార్డింగ్ ఎక్కడ ముగియాలి"></label>
        </div>
        <div class="tbv-acts">
          <button type="button" class="tbv-btn tbv-btn-soft" data-tbv-play>▶ వినండి</button>
          <button type="button" class="tbv-link" data-tbv-play-end>▶ చివరి 5 సెకన్లు</button>
          <span class="tbv-note" data-tbv-len></span>
        </div>
        <div class="tbv-acts">
          <button type="button" class="tbv-btn" data-tbv-send>పంపండి</button>
          <button type="button" class="tbv-link" data-tbv-redo>మళ్ళీ రికార్డ్ చేయండి</button>
        </div>
      </div>
      <div data-step="done" hidden><p class="tbv-ok">ధన్యవాదాలు! సమీక్ష తర్వాత ఇక్కడ అందరూ వినగలరు. ప్రచురించగానే మీకు ఇమెయిల్ వస్తుంది.</p></div>
      <p class="tbv-msg" data-tbv-msg hidden role="status"></p>
    </aside>
    <?php
    return ob_get_clean();
}

/* ============================================================ receiving a recording */

add_action('wp_ajax_tb_voice_submit', 'tb_voice_submit');
function tb_voice_submit() {
    $fail = function ($msg, $code = 400) {
        wp_send_json_error(array('msg' => $msg), $code);
    };
    if (!check_ajax_referer('tb_voice', 'nonce', false)) {
        $fail('పేజీ పాతబడింది. రీలోడ్ చేసి మళ్ళీ ప్రయత్నించండి.', 403);
    }
    $post_id = isset($_POST['post']) ? absint($_POST['post']) : 0;
    if (!tb_voice_enabled_for($post_id)) {
        $fail('ఈ టపాకు రికార్డింగ్ పంపలేరు.');
    }
    if (tb_voice_is_story($post_id) && !tb_voice_can_record_story()) {
        $fail('కథలను సభ్యులు మాత్రమే రికార్డ్ చేయగలరు.', 403);
    }
    if (empty($_POST['consent'])) {
        $fail('ముందు అంగీకారం తెలపండి.');
    }
    $user = wp_get_current_user();

    // limits: 6 a day, 3 waiting (a pending one on this same poem is replaced, so it does not count)
    $log = array_filter((array) get_user_meta($user->ID, '_tb_voice_log', true), function ($t) {
        return (int) $t > time() - DAY_IN_SECONDS;
    });
    if (count($log) >= TB_VOICE_MAX_DAY) {
        $fail('ఈ రోజుకు రికార్డింగ్‌ల పరిమితి దాటింది. రేపు మళ్ళీ ప్రయత్నించండి.', 429);
    }
    $pending = get_posts(array('post_type' => 'tb_voice', 'post_status' => 'pending', 'author' => $user->ID, 'posts_per_page' => 20, 'no_found_rows' => true));
    $here    = array_filter($pending, function ($p) use ($post_id) { return (int) $p->post_parent === $post_id; });
    if (count($pending) - count($here) >= TB_VOICE_MAX_PENDING) {
        $fail('మీ ' . TB_VOICE_MAX_PENDING . ' రికార్డింగ్‌లు ఇంకా సమీక్షలో ఉన్నాయి. అవి పూర్తయ్యాక మరొకటి పంపండి.', 429);
    }

    // the file: our page always sends a plain MP3 (no tags), at most 4 MB and 5 minutes
    $f = isset($_FILES['audio']) ? $_FILES['audio'] : null;
    if (!$f || !empty($f['error']) || (int) $f['size'] <= 0 || !is_uploaded_file($f['tmp_name'])) {
        $fail('రికార్డింగ్ అందలేదు. మళ్ళీ ప్రయత్నించండి.');
    }
    if ((int) $f['size'] > TB_VOICE_MAX_BYTES) {
        $fail('రికార్డింగ్ చాలా పెద్దది.');
    }
    $head = (string) file_get_contents($f['tmp_name'], false, null, 0, 2);
    if (strlen($head) < 2 || ord($head[0]) !== 0xFF || (ord($head[1]) & 0xE0) !== 0xE0) {
        $fail('ఈ ఫైల్‌ను అంగీకరించలేం.');
    }
    $check = wp_check_filetype_and_ext($f['tmp_name'], 'voice.mp3', array('mp3' => 'audio/mpeg'));
    if (empty($check['type']) || $check['type'] !== 'audio/mpeg') {
        $fail('ఈ ఫైల్‌ను అంగీకరించలేం.');
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $meta = wp_read_audio_metadata($f['tmp_name']);
    $secs = isset($meta['length']) ? (int) $meta['length'] : 0;
    if ($secs < 3 || $secs > TB_VOICE_MAX_SEC + 5) {
        $fail($secs < 3 ? 'రికార్డింగ్ చాలా చిన్నది.' : 'రికార్డింగ్ ' . (int) (TB_VOICE_MAX_SEC / 60) . ' నిమిషాల లోపు ఉండాలి.');
    }

    $voice_id = wp_insert_post(array(
        'post_type' => 'tb_voice', 'post_status' => 'pending', 'post_author' => $user->ID, 'post_parent' => $post_id,
        'post_title' => get_the_title($post_id) . ' — ' . $user->display_name,
    ), true);
    if (is_wp_error($voice_id)) {
        $fail('సేవ్ చేయలేకపోయాం. మళ్ళీ ప్రయత్నించండి.', 500);
    }
    $_FILES['audio']['name'] = 'tb-voice-' . strtolower(wp_generate_password(16, false)) . '.mp3'; // unguessable while pending
    $only_mp3 = function () { return array('mp3' => 'audio/mpeg'); };
    add_filter('upload_mimes', $only_mp3, 100);
    $GLOBALS['tb_voice_uploading'] = true; // the members' photo checks do not apply
    $att = media_handle_upload('audio', $voice_id);
    unset($GLOBALS['tb_voice_uploading']);
    remove_filter('upload_mimes', $only_mp3, 100);
    if (is_wp_error($att)) {
        wp_delete_post($voice_id, true);
        $fail('సేవ్ చేయలేకపోయాం. మళ్ళీ ప్రయత్నించండి.', 500);
    }
    update_post_meta($voice_id, '_tb_voice_att', (int) $att);
    update_post_meta($voice_id, '_tb_voice_secs', $secs);
    update_post_meta($voice_id, '_tb_voice_name', $user->display_name);
    update_post_meta($voice_id, '_tb_voice_consent', time());

    // one recording per member per poem: a new one replaces their waiting one now, their published one on approval
    foreach ($here as $p) {
        tb_voice_delete($p->ID);
    }
    $live = get_posts(array('post_type' => 'tb_voice', 'post_status' => 'publish', 'post_parent' => $post_id, 'author' => $user->ID, 'posts_per_page' => 1, 'fields' => 'ids'));
    if ($live) {
        update_post_meta($voice_id, '_tb_voice_replaces', (int) $live[0]);
    }
    $log[] = time();
    update_user_meta($user->ID, '_tb_voice_log', array_values($log));

    wp_mail(get_option('admin_email'), 'కొత్త రికార్డింగ్ సమీక్షకు — ' . get_the_title($post_id),
        "కొత్త గొంతు రికార్డింగ్ వచ్చింది.\n\n" . (tb_voice_is_story($post_id) ? 'కథ: ' : 'పద్యం: ') . get_the_title($post_id) . "\nసభ్యులు: {$user->display_name}\nనిడివి: "
        . gmdate('i:s', $secs) . "\n\nవిని ఆమోదించండి:\n" . admin_url('edit.php?post_type=tb_voice&post_status=pending') . "\n");
    wp_send_json_success(array('msg' => 'ok'));
}

// A member deletes their own recording (waiting or published).
add_action('wp_ajax_tb_voice_delete', function () {
    if (!check_ajax_referer('tb_voice', 'nonce', false)) {
        wp_send_json_error(array('msg' => 'పేజీ పాతబడింది. రీలోడ్ చేసి మళ్ళీ ప్రయత్నించండి.'), 403);
    }
    $v = get_post(isset($_POST['id']) ? absint($_POST['id']) : 0);
    if (!$v || $v->post_type !== 'tb_voice' || (int) $v->post_author !== get_current_user_id()) {
        wp_send_json_error(array('msg' => 'ఈ రికార్డింగ్ మీది కాదు.'), 403);
    }
    tb_voice_delete($v->ID);
    wp_send_json_success();
});

/* ============================================================ review screen (wp-admin) */

add_filter('manage_tb_voice_posts_columns', function () {
    return array('cb' => '<input type="checkbox">', 'title' => 'పద్యం / కథ — సభ్యులు', 'tbv_play' => 'వినండి', 'tbv_len' => 'నిడివి', 'date' => 'తేదీ');
});
add_action('manage_tb_voice_posts_custom_column', function ($col, $id) {
    if ($col === 'tbv_play') {
        $url = wp_get_attachment_url((int) get_post_meta($id, '_tb_voice_att', true));
        echo $url ? '<audio controls preload="none" style="width:240px;height:32px" src="' . esc_url($url) . '"></audio>' : '—';
        $v = get_post($id);
        if ((int) get_post_meta($v->post_parent, '_tb_voice_featured', true) === (int) $id) {
            echo '<div>⭐ ముందు వినిపించేది</div>';
        }
        if (get_post_meta($id, '_tb_voice_replaces', true)) {
            echo '<div>ఆమోదిస్తే ఈ సభ్యుల పాత రికార్డింగ్ స్థానంలో వస్తుంది</div>';
        }
    } elseif ($col === 'tbv_len') {
        echo esc_html(gmdate('i:s', (int) get_post_meta($id, '_tb_voice_secs', true)));
    }
}, 10, 2);

add_filter('post_row_actions', function ($acts, $v) {
    if ($v->post_type !== 'tb_voice') {
        return $acts;
    }
    $go = function ($do, $label, $confirm = '') use ($v) {
        $url = wp_nonce_url(admin_url('admin-post.php?action=tb_voice_mod&do=' . $do . '&id=' . $v->ID), 'tb_voice_mod_' . $v->ID);
        $js  = $confirm ? ' onclick="return confirm(\'' . esc_js($confirm) . '\')"' : '';
        return '<a href="' . esc_url($url) . '"' . $js . '>' . esc_html($label) . '</a>';
    };
    $out = array();
    if ($v->post_status === 'pending') {
        $out['approve'] = $go('approve', '✓ ఆమోదించండి');
        $out['reject']  = $go('delete', '✗ తిరస్కరించండి', 'ఈ రికార్డింగ్‌ను శాశ్వతంగా తొలగించాలా?');
    } elseif ($v->post_status === 'publish') {
        if ((int) get_post_meta($v->post_parent, '_tb_voice_featured', true) !== (int) $v->ID) {
            $out['feature'] = $go('feature', '⭐ ముందు వినిపించండి');
        }
        $out['delete'] = $go('delete', 'తొలగించండి', 'ఈ రికార్డింగ్‌ను శాశ్వతంగా తొలగించాలా?');
    } else {
        $out['delete'] = $go('delete', 'తొలగించండి', 'ఈ రికార్డింగ్‌ను శాశ్వతంగా తొలగించాలా?');
    }
    if ($v->post_parent) {
        $out['view'] = '<a href="' . esc_url(get_permalink($v->post_parent)) . '" target="_blank" rel="noopener">పేజీ చూడండి</a>';
    }
    return $out;
}, 10, 2);

add_action('admin_post_tb_voice_mod', function () {
    $id = isset($_GET['id']) ? absint($_GET['id']) : 0;
    $v  = get_post($id);
    if (!$v || $v->post_type !== 'tb_voice' || !current_user_can('edit_others_posts')) {
        wp_die('అనుమతి లేదు.');
    }
    check_admin_referer('tb_voice_mod_' . $id);
    $do = isset($_GET['do']) ? sanitize_key($_GET['do']) : '';
    if ($do === 'approve') {
        wp_publish_post($id);
    } elseif ($do === 'feature' && $v->post_status === 'publish') {
        update_post_meta($v->post_parent, '_tb_voice_featured', $id);
        tb_voice_purge($v->post_parent);
    } elseif ($do === 'delete') {
        tb_voice_delete($id);
    }
    wp_safe_redirect(wp_get_referer() ? wp_get_referer() : admin_url('edit.php?post_type=tb_voice'));
    exit;
});

// No editing of the recording record itself (only the row actions above), so no quick edit / bulk edit.
add_filter('bulk_actions-edit-tb_voice', function ($a) {
    return isset($a['trash']) ? array('trash' => $a['trash']) : array();
});

// Waiting count next to the menu item.
add_action('admin_menu', function () {
    global $menu;
    $n = (int) wp_count_posts('tb_voice')->pending;
    if (!$n || !is_array($menu)) {
        return;
    }
    foreach ($menu as $k => $m) {
        if (isset($m[2]) && $m[2] === 'edit.php?post_type=tb_voice') {
            $menu[$k][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . $n . '</span></span>';
        }
    }
}, 999);

/* ============================================================ look + behaviour */

function tb_voice_css() {
    static $done = false;
    if ($done) {
        return '';
    }
    $done = true;
    return '<style>
.tbv-player{flex:1 1 100%;display:flex;flex-wrap:wrap;align-items:center;gap:8px 10px;background:#fff;border:1px solid #f0dfae;border-radius:999px;padding:6px 8px 6px 14px}
.tbv-player audio{height:36px;max-width:100%;flex:1;min-width:220px}
.tbv-player.has-pl{background:none;border:0;border-radius:0;padding:0;gap:6px 10px}
.tbv-player.has-pl .tb-pl{flex:1 1 100%}
.tbv-ic{font-size:18px}.tbv-who{font-weight:600;color:#8f1b1b;font-size:15px}
.tbv-pick{font:inherit;font-size:15px;font-weight:600;color:#8f1b1b;border:1px solid #e6cf8e;border-radius:999px;padding:6px 12px;background:#fdf6e3;max-width:100%}
.tbv-bar-btn{background:#fdf6e3;border-color:#e9c46a;text-decoration:none;color:var(--ink,#2b2622)}
.tb-home a.tbv-bar-btn{color:var(--ink,#2b2622)}
.tbv-ask{position:relative}.tbv-ask summary{list-style:none}.tbv-ask summary::-webkit-details-marker{display:none}
.tbv-ask[open] summary{background:#f0dfae}
.tbv-ask-pop{position:absolute;z-index:20;top:calc(100% + 8px);left:0;width:min(340px,86vw);padding:14px 16px;background:#fff;border:1px solid #f0dfae;border-radius:14px;box-shadow:0 10px 30px rgba(0,0,0,.12);font-size:15px}
.tbv-ask-pop p{margin:0 0 12px;line-height:1.6}
#tbv-rec{scroll-margin-top:90px}
.tbv-box{display:flex;flex-direction:column;gap:12px;margin:26px 0 8px;padding:18px 20px;background:#fdf6e3;border:1px solid #f0dfae;border-radius:16px;font-size:15.5px}
.tbv-box:not(.tbv-rec){flex-direction:row;flex-wrap:wrap;align-items:center;justify-content:space-between}
.tbv-txt{display:flex;flex-direction:column;gap:4px;min-width:240px;flex:1}
.tbv-txt strong{color:#8f1b1b;font-size:17px}.tbv-txt span{color:#5c4a2a}
.tbv-note{color:#7a6a4a;font-size:14px}
.tbv-acts{display:flex;flex-wrap:wrap;align-items:center;gap:10px 16px}
.tbv-btn{font:inherit;font-weight:700;font-size:15px;color:#fff;background:#b22222;border:0;border-radius:999px;padding:10px 22px;cursor:pointer;text-decoration:none;display:inline-block}
.tbv-btn:hover{background:#8f1b1b}
.tb-home a.tbv-btn,.tb-home a.tbv-btn:hover,a.tbv-btn,a.tbv-btn:hover{color:#fff}.tbv-btn[disabled]{opacity:.45;cursor:not-allowed}
.tbv-link{font:inherit;font-weight:600;font-size:14.5px;color:#8f1b1b;background:none;border:0;padding:4px 0;cursor:pointer;text-decoration:underline}
.tbv-file[aria-disabled="true"]{opacity:.45;cursor:not-allowed}
.tbv-tips{margin:0;padding-left:20px;color:#5c4a2a}.tbv-tips li{margin:3px 0}
.tbv-consent{display:flex;gap:10px;align-items:flex-start;line-height:1.6}.tbv-consent input{margin-top:6px;width:18px;height:18px;flex:none}
.tbv-mine{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;background:#fff;border-radius:12px;padding:8px 12px}
.tbv-mine audio{height:34px}.tbv-state{font-weight:600;color:#8a6a12}.tbv-state.on{color:#256029}
.tbv-dot{display:inline-block;width:12px;height:12px;border-radius:50%;background:#d22;animation:tbvp 1s infinite}
@keyframes tbvp{50%{opacity:.25}}
.tbv-time{font-variant-numeric:tabular-nums;font-weight:700;font-size:18px}
#tbv-rec{margin:0 0 24px}
.tbv-recbar{display:flex;align-items:center;gap:10px;position:fixed;z-index:60;left:50%;transform:translateX(-50%);bottom:max(16px,env(safe-area-inset-bottom));background:#fff;border:1px solid #f0dfae;border-radius:999px;padding:8px 8px 8px 18px;box-shadow:0 8px 28px rgba(0,0,0,.18);white-space:nowrap;width:max-content;max-width:calc(100vw - 24px)}
.tbv-recbar .tbv-btn{white-space:nowrap;flex:none}
.tbv-wave{display:block;width:100%;height:72px;background:#fff;border-radius:12px;cursor:pointer;touch-action:manipulation}
.tbv-trim{display:grid;grid-template-columns:1fr 1fr;gap:6px 18px}
.tbv-trim label{display:flex;flex-direction:column;gap:2px;font-size:14.5px}.tbv-trim b{font-variant-numeric:tabular-nums}
.tbv-trim input{width:100%;accent-color:#a1281c;min-height:32px}
.tbv-btn-soft{background:#fff;color:#a1281c;border:1.5px solid #a1281c}
.tb-home .tbv-btn.tbv-btn-soft{color:#a1281c}
@media(max-width:520px){.tbv-trim{grid-template-columns:1fr}}
.tbv-ok{margin:0;color:#256029;font-weight:600}
.tbv-msg{margin:0;color:#8a5a00;font-weight:600}.tbv-msg.bad,.tbv-bad{color:#a1281c;font-weight:600}
@media(max-width:560px){.tbv-player:not(.has-pl){border-radius:16px;padding:8px 10px}.tbv-player audio{min-width:0;flex:1 1 100%}}
</style>';
}

add_action('wp_footer', function () {
    if (empty($GLOBALS['tb_voice_js'])) {
        return;
    }
    ?>
<script>
(function () {
  // more than one approved voice: the chooser switches the player
  document.querySelectorAll('[data-tbv-pick]').forEach(function (sel) {
    sel.addEventListener('change', function () {
      var a = sel.closest('[data-tbv-player]').querySelector('audio');
      a.src = sel.value; a.play().catch(function () {});
    });
  });

  var box = document.querySelector('[data-tbv-rec]');
  if (!box) return;
  var cfg = JSON.parse(box.getAttribute('data-cfg'));
  function $(s) { return box.querySelector(s); }
  function show(step) { box.querySelectorAll('[data-step]').forEach(function (el) { el.hidden = el.getAttribute('data-step') !== step; }); }
  function say(t, bad) { var m = $('[data-tbv-msg]'); m.textContent = t || ''; m.className = 'tbv-msg' + (bad ? ' bad' : ''); m.hidden = !t; }
  function post(data) {
    var fd = new FormData(); fd.append('nonce', cfg.nonce);
    Object.keys(data).forEach(function (k) { fd.append(k, data[k]); });
    return fetch(cfg.ajax, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
      return r.json().catch(function () { return { success: false }; });
    });
  }

  var stream = null, rec = null, chunks = [], tick = null, t0 = 0;
  var RATE = 22050, clip = null, A = 0, B = 0, ac = null, playing = null, raf = 0;

  // the button in the reading bar opens the recorder right under it
  var tog = document.querySelector('[data-tbv-toggle]');
  function open(on) {
    if (!on && rec && rec.state === 'recording') return; // never hide a running recording
    box.hidden = !on; if (tog) tog.setAttribute('aria-expanded', on ? 'true' : 'false');
    if (on && !clip) { say(''); show('consent'); }
  }
  if (tog) tog.addEventListener('click', function () { open(box.hidden); if (!box.hidden) box.scrollIntoView({ behavior: 'smooth', block: 'start' }); });
  if (location.hash === '#tbv-rec') open(true); // back from the log-in page
  var ok = $('[data-tbv-ok]'), file = $('[data-tbv-file]');
  ok.addEventListener('change', function () {
    $('[data-tbv-start]').disabled = !ok.checked; file.disabled = !ok.checked;
    file.parentNode.setAttribute('aria-disabled', ok.checked ? 'false' : 'true');
  });
  file.parentNode.setAttribute('aria-disabled', 'true');

  // 1. record in the browser
  $('[data-tbv-start]').addEventListener('click', function () {
    say('');
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.MediaRecorder) {
      say('ఈ బ్రౌజర్‌లో రికార్డింగ్ పని చేయదు. Chrome లేదా Safari లో తెరవండి, లేదా ఫోన్‌లో రికార్డ్ చేసిన ఫైల్ ఎంచుకోండి.', true);
      return;
    }
    navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true } }).then(function (s) {
      stream = s; chunks = [];
      rec = new MediaRecorder(s);
      rec.ondataavailable = function (e) { if (e.data && e.data.size) chunks.push(e.data); };
      rec.onstop = function () {
        stream.getTracks().forEach(function (t) { t.stop(); });
        clearInterval(tick);
        encode(new Blob(chunks, { type: rec.mimeType || 'audio/webm' }));
      };
      rec.start(1000); t0 = Date.now(); show('recording');
      $('[data-tbv-time]').textContent = '0:00';
      tick = setInterval(function () {
        var s = Math.floor((Date.now() - t0) / 1000);
        $('[data-tbv-time]').textContent = Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2);
        if (s >= cfg.max) stop();
      }, 250);
    }).catch(function (e) {
      say(e && e.name === 'NotAllowedError'
        ? 'మైక్ అనుమతి ఇవ్వలేదు. బ్రౌజర్ సెట్టింగ్స్‌లో ఈ సైట్‌కు మైక్ అనుమతి ఇచ్చి మళ్ళీ ప్రయత్నించండి, లేదా ఫైల్ ఎంచుకోండి.'
        : 'మైక్ దొరకలేదు. ఫోన్‌లో రికార్డ్ చేసిన ఫైల్ ఎంచుకోండి. (WhatsApp/Facebook లోంచి తెరిస్తే, Chrome లేదా Safari లో తెరవండి.)', true);
    });
  });
  function stop() { if (rec && rec.state !== 'inactive') rec.stop(); }
  $('[data-tbv-stop]').addEventListener('click', stop);

  // 2. or a file recorded on the phone
  file.addEventListener('change', function () {
    var f = file.files && file.files[0]; file.value = '';
    if (!f) return;
    if (f.size > 30 * 1024 * 1024) { say('ఫైల్ చాలా పెద్దది.', true); return; }
    encode(f);
  });

  // Both are decoded here, in the browser, to mono 22 kHz; trimmed; and only then made a small MP3.
  function encode(blob) {
    show('working'); say('');
    var work = $('[data-tbv-work]'); work.textContent = 'సిద్ధం చేస్తున్నాం…';
    blob.arrayBuffer().then(function (buf) {
      var AC = window.AudioContext || window.webkitAudioContext, c = new AC();
      return new Promise(function (res, rej) { c.decodeAudioData(buf, res, rej); }).then(function (b) { c.close && c.close(); return b; });
    }).then(function (src) {
      if (src.duration > cfg.max + 60) throw { tb: 'రికార్డింగ్ ' + Math.round(cfg.max / 60) + ' నిమిషాల లోపు ఉండాలి.' };
      if (src.duration < 3) throw { tb: 'రికార్డింగ్ చాలా చిన్నది.' };
      var OAC = window.OfflineAudioContext || window.webkitOfflineAudioContext;
      var off = new OAC(1, Math.ceil(src.duration * RATE), RATE), node = off.createBufferSource();
      node.buffer = src; node.connect(off.destination); node.start(0);
      return new Promise(function (res) { off.oncomplete = function (e) { res(e.renderedBuffer); }; off.startRendering(); });
    }).then(function (mono) {
      clip = new Float32Array(mono.getChannelData(0));
      var dur = clip.length / RATE, cut = quiet(clip);
      from.max = to.max = dur.toFixed(1);
      A = cut[0]; B = cut[1]; from.value = A; to.value = B;
      show('review'); sync();
      box.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }).catch(function (e) {
      show('consent');
      say(e && e.tb ? e.tb : 'ఈ రికార్డింగ్‌ను తెరవలేకపోయాం. మరో ఫైల్ ప్రయత్నించండి, లేదా ఇక్కడే రికార్డ్ చేయండి.', true);
    });
  }

  // a careful first trim: silence (and the tap on the button) at either end, keeping a small margin
  function quiet(d) {
    var w = Math.round(RATE * 0.05), n = Math.floor(d.length / w), rms = [], peak = 0, i, j;
    for (i = 0; i < n; i++) {
      var sum = 0; for (j = i * w; j < (i + 1) * w; j++) sum += d[j] * d[j];
      rms.push(Math.sqrt(sum / w)); if (rms[i] > peak) peak = rms[i];
    }
    var th = peak * 0.08, a = 0, b = n - 1, dur = d.length / RATE;
    while (a < n && rms[a] < th) a++;
    while (b > a && rms[b] < th) b--;
    var s0 = Math.max(0, a * 0.05 - 0.4), s1 = Math.min(dur, (b + 1) * 0.05 + 0.6);
    if (s1 - s0 < 3) return [0, dur];
    return [Math.round(s0 * 10) / 10, Math.round(s1 * 10) / 10];
  }

  // ---- trim: waveform, two sliders, listen to the kept part
  var from = $('[data-tbv-from]'), to = $('[data-tbv-to]'), wave = $('[data-tbv-wave]');
  function fmt(t) { var m = Math.floor(t / 60), s = t - m * 60; return m + ':' + (s < 10 ? '0' : '') + s.toFixed(1); }
  function sync(moved) {
    A = parseFloat(from.value); B = parseFloat(to.value);
    if (B - A < 1) { if (moved === to) { A = Math.max(0, B - 1); from.value = A; } else { B = Math.min(parseFloat(to.max), A + 1); to.value = B; } }
    $('[data-tbv-a]').textContent = fmt(A); $('[data-tbv-b]').textContent = fmt(B);
    var len = B - A;
    $('[data-tbv-len]').textContent = 'నిడివి ' + fmt(len).replace(/\.\d$/, '') + (len > cfg.max ? ' — ' + Math.round(cfg.max / 60) + ' నిమిషాల లోపు కత్తిరించండి' : '');
    $('[data-tbv-len]').className = 'tbv-note' + (len > cfg.max ? ' tbv-bad' : '');
    draw();
  }
  from.addEventListener('input', function () { stopPlay(); sync(from); });
  to.addEventListener('input', function () { stopPlay(); sync(to); });
  function draw(head) {
    if (!clip) return;
    var dpr = window.devicePixelRatio || 1, W = wave.clientWidth * dpr, H = 72 * dpr, g = wave.getContext('2d');
    if (wave.width !== W) wave.width = W; wave.height = H;
    var dur = clip.length / RATE, per = Math.max(1, Math.floor(clip.length / W)), x, i;
    g.clearRect(0, 0, W, H);
    for (x = 0; x < W; x++) {
      var t = x / W * dur, mx = 0, base = Math.floor(x * clip.length / W);
      for (i = base; i < base + per && i < clip.length; i += 4) { var v = Math.abs(clip[i]); if (v > mx) mx = v; }
      var h = Math.max(1, Math.min(1, mx * 1.6) * (H - 8));
      g.fillStyle = (t >= A && t <= B) ? '#a1281c' : '#d9cfc2';
      g.fillRect(x, (H - h) / 2, 1, h);
    }
    g.fillStyle = '#2b2622'; g.fillRect(A / dur * W - dpr, 0, 2 * dpr, H); g.fillRect(B / dur * W - dpr, 0, 2 * dpr, H);
    if (head != null) { g.fillStyle = '#1a73e8'; g.fillRect(head / dur * W - dpr, 0, 2 * dpr, H); }
  }
  // a tap on the waveform moves the nearer edge there
  wave.addEventListener('click', function (e) {
    if (!clip) return;
    var r = wave.getBoundingClientRect(), t = Math.round((e.clientX - r.left) / r.width * clip.length / RATE * 10) / 10;
    if (Math.abs(t - A) <= Math.abs(t - B)) { from.value = t; stopPlay(); sync(from); } else { to.value = t; stopPlay(); sync(to); }
  });
  window.addEventListener('resize', function () { draw(); });

  function stopPlay() {
    if (playing) { try { playing.stop(); } catch (e) {} playing = null; }
    cancelAnimationFrame(raf); $('[data-tbv-play]').textContent = '▶ వినండి'; draw();
  }
  function play(a, b) {
    if (playing) { stopPlay(); return; }
    var AC = window.AudioContext || window.webkitAudioContext;
    ac = ac || new AC(); if (ac.resume) ac.resume();
    var buf = ac.createBuffer(1, clip.length, RATE); buf.getChannelData(0).set(clip);
    var n = ac.createBufferSource(), t0 = ac.currentTime; n.buffer = buf; n.connect(ac.destination);
    n.onended = function () { if (playing === n) stopPlay(); };
    n.start(0, a, b - a); playing = n; $('[data-tbv-play]').textContent = '■ ఆపండి';
    (function frame() { if (playing !== n) return; draw(a + ac.currentTime - t0); raf = requestAnimationFrame(frame); })();
  }
  $('[data-tbv-play]').addEventListener('click', function () { play(A, B); });
  $('[data-tbv-play-end]').addEventListener('click', function () { if (playing) stopPlay(); play(Math.max(A, B - 5), B); });

  // the kept part only, made a small MP3: mono, 22 kHz, 48 kbps, evened-out volume
  function toMp3(a, b, work) {
    return new Promise(function (resolve, reject) {
      loadLame(function () {
        var d = clip.subarray(Math.floor(a * RATE), Math.min(clip.length, Math.ceil(b * RATE))), peak = 0, i;
        for (i = 0; i < d.length; i++) { var v = Math.abs(d[i]); if (v > peak) peak = v; }
        var gain = peak > 0 ? Math.min(4, 0.89 / peak) : 1, pcm = new Int16Array(d.length);
        for (i = 0; i < d.length; i++) pcm[i] = Math.max(-32768, Math.min(32767, Math.round(d[i] * gain * 32767)));
        var enc = new lamejs.Mp3Encoder(1, RATE, 48), out = [], pos = 0, step = 1152 * 40;
        (function more() {
          var end = Math.min(pos + step, pcm.length);
          for (; pos < end; pos += 1152) { var bb = enc.encodeBuffer(pcm.subarray(pos, pos + 1152)); if (bb.length) out.push(new Uint8Array(bb)); }
          work.textContent = 'సిద్ధం చేస్తున్నాం… ' + Math.round(100 * Math.min(pos, pcm.length) / pcm.length) + '%';
          if (pos < pcm.length) { setTimeout(more, 0); return; }
          var last = enc.flush(); if (last.length) out.push(new Uint8Array(last));
          resolve(new Blob(out, { type: 'audio/mpeg' }));
        })();
      }, reject);
    });
  }
  function loadLame(cb, fail) {
    if (window.lamejs) { cb(); return; }
    var s = document.createElement('script'); s.src = cfg.lame; s.onload = cb;
    s.onerror = function () { (fail || function () {})(); };
    document.head.appendChild(s);
  }

  // 3. send for review
  $('[data-tbv-redo]').addEventListener('click', function () { stopPlay(); clip = null; say(''); show('consent'); });
  $('[data-tbv-send]').addEventListener('click', function () {
    if (!clip) return;
    var len = B - A;
    if (len < 3) { say('రికార్డింగ్ చాలా చిన్నది.', true); return; }
    if (len > cfg.max) { say(Math.round(cfg.max / 60) + ' నిమిషాల లోపు కత్తిరించండి.', true); return; }
    stopPlay(); show('working'); say('');
    var work = $('[data-tbv-work]');
    toMp3(A, B, work).then(function (mp3) {
      work.textContent = 'పంపుతున్నాం…';
      return post({ action: 'tb_voice_submit', post: cfg.post, consent: '1', audio: new File([mp3], 'voice.mp3', { type: 'audio/mpeg' }) });
    }).then(function (j) {
      if (j && j.success) { say(''); clip = null; show('done'); }
      else { show('review'); draw(); say(j && j.data && j.data.msg ? j.data.msg : 'పంపలేకపోయాం. మళ్ళీ ప్రయత్నించండి.', true); }
    }).catch(function () { show('review'); draw(); say('నెట్‌వర్క్ సమస్య. మళ్ళీ ప్రయత్నించండి.', true); });
  });

  // a member removes their own recording
  box.querySelectorAll('[data-tbv-del]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (!confirm('మీ రికార్డింగ్‌ను తొలగించాలా?')) return;
      post({ action: 'tb_voice_delete', id: b.getAttribute('data-tbv-del') }).then(function (j) {
        if (j && j.success) location.reload(); else say(j && j.data && j.data.msg ? j.data.msg : 'తొలగించలేకపోయాం.', true);
      });
    });
  });
})();
</script>
    <?php
}, 30);
