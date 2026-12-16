<?php
/**
 * Members write on the site itself, not in the WordPress dashboard.
 *
 *   /rachana/          నా రచనలు: the member's pieces and where each one stands
 *   /rachana/kotta/    a new piece
 *   /rachana/<id>/     edit a piece still in draft or in review
 *
 * The page talks only to the REST API below (tb/v1/me/posts), which the app will use too:
 * one set of rules for checks, limits and review.
 *
 * Formatting: bold, italic, sub-heading, quote, lists and links, from WordPress's own editor
 * (TinyMCE). The server keeps only those tags, with no attributes but a link's address, so no
 * other HTML from a member reaches the page. In poems Enter is a new line and an empty line a
 * new stanza. Every piece goes to review (pending); nothing a member sends here publishes by
 * itself. Editors can send a piece back with a note.
 */

if (!defined('ABSPATH')) {
    exit;
}

const TB_WRITE_MAX_TITLE = 200;
const TB_WRITE_MAX_BODY  = 60000; // bytes of formatted text
const TB_WRITE_PER_DAY   = 10;

/* ============================================================ addresses */

function tb_write_url($what = 'list') {
    if ($what === 'new') {
        return home_url('/rachana/kotta/');
    }
    if (is_numeric($what)) {
        return home_url('/rachana/' . (int) $what . '/');
    }
    return home_url('/rachana/');
}

add_action('init', function () {
    add_rewrite_rule('^rachana/?$', 'index.php?tb_write=list', 'top');
    add_rewrite_rule('^rachana/kotta/?$', 'index.php?tb_write=new', 'top');
    add_rewrite_rule('^rachana/([0-9]+)/?$', 'index.php?tb_write=$matches[1]', 'top');
    if (get_option('tb_write_rules') !== '1') { // once, after install or update
        flush_rewrite_rules(false);
        update_option('tb_write_rules', '1');
    }
});
add_filter('query_vars', function ($v) {
    $v[] = 'tb_write';
    return $v;
});

/* ============================================================ who may write, and what */

/** Logged in and allowed to write posts (members are Contributors). */
function tb_write_can() {
    return is_user_logged_in() && current_user_can('edit_posts');
}

/** Kinds of writing: the guest form's list, with the fields each one uses. */
function tb_write_types() {
    $t = tb_collab_types();
    $t['kavitha'] = array('label' => 'కవిత', 'cat' => 'kavithalu', 'fields' => array('title', 'body', 'source'), 'hint' => 'కవిత శీర్షిక');
    return $t;
}

/** The member's own piece, or null. */
function tb_write_own($id) {
    $p = get_post((int) $id);
    if (!$p || $p->post_type !== 'post' || (int) $p->post_author !== get_current_user_id()
        || !in_array($p->post_status, array('draft', 'pending', 'publish', 'future'), true)) {
        return null;
    }
    return $p;
}

/** A piece can be changed here while it is a draft or in review, and if it was written here. */
function tb_write_editable($p) {
    return in_array($p->post_status, array('draft', 'pending'), true) && get_post_meta($p->ID, '_tb_via', true) === 'write';
}

/* ============================================================ text <-> stored post */

/** Plain text to paragraphs: a blank line starts a new paragraph, a line break is kept. */
function tb_write_paras($text) {
    $out = '';
    foreach (preg_split('/\n\s*\n/u', trim($text)) as $para) {
        $para = trim($para);
        if ($para !== '') {
            $out .= '<p>' . nl2br(esc_html($para), false) . "</p>\n";
        }
    }
    return $out;
}

/** Kinds written line by line: Enter is a new line, an empty line a new stanza. */
function tb_write_is_poem($type) {
    return in_array($type, array('padyam', 'kavitha', 'samethalu'), true);
}

/** The only HTML a member's text may keep. */
function tb_write_allowed() {
    $none = array();
    return array(
        'p' => $none, 'br' => $none, 'strong' => $none, 'em' => $none, 'b' => $none, 'i' => $none,
        'h3' => $none, 'h4' => $none, 'blockquote' => $none, 'ul' => $none, 'ol' => $none, 'li' => $none,
        'a' => array('href' => true),
    );
}

/** Formatted text from the editor, cleaned. Plain text (no tags, e.g. from the app) becomes paragraphs. */
function tb_write_clean_html($raw, $poem) {
    $raw = str_replace("\r\n", "\n", (string) $raw);
    $plain = !preg_match('~<(p|br|h[34]|ul|ol|blockquote)\b~i', $raw);
    if ($plain) {
        $raw = tb_write_paras(sanitize_textarea_field($raw)); // plain text: the app, or the box without the editor
    }
    $html = wp_kses($raw, tb_write_allowed(), array('http', 'https', 'mailto'));
    $html = str_replace(array('<b>', '</b>', '<i>', '</i>'), array('<strong>', '</strong>', '<em>', '</em>'), $html);
    // links: marked as the member's, and never passing ranking
    // links: only real web or email addresses, marked as the member's and never passing ranking
    $html = preg_replace_callback('~<a href="([^"]*)">(.*?)</a>~is', function ($m) {
        return preg_match('~^(https?://|mailto:)~i', $m[1]) ? '<a rel="nofollow ugc noopener" href="' . $m[1] . '">' . $m[2] . '</a>' : $m[2];
    }, $html);
    $html = preg_replace('~<a>(.*?)</a>~is', '$1', $html); // a link left without an address
    if ($poem && !$plain) {
        $html = tb_write_join_lines($html); // plain text already has its stanzas
    }
    // drop empty paragraphs at the start and end
    $html = preg_replace('~^(\s*<p>(\s|&nbsp;|<br\s*/?>)*</p>)+|(<p>(\s|&nbsp;|<br\s*/?>)*</p>\s*)+$~u', '', trim($html));
    return trim($html);
}

/** Poems: lines typed as separate paragraphs become one stanza with line breaks; an empty paragraph ends the stanza. */
function tb_write_join_lines($html) {
    $parts = preg_split('~(<p>.*?</p>)~su', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
    $out = '';
    $stanza = array();
    $flush = function () use (&$out, &$stanza) {
        if ($stanza) {
            $out .= '<p>' . implode("<br />\n", $stanza) . "</p>\n";
            $stanza = array();
        }
    };
    foreach ($parts as $part) {
        if (preg_match('~^<p>(.*)</p>$~su', $part, $m)) {
            $inner = trim($m[1]);
            if (preg_replace('~(\s|&nbsp;|<br\s*/?>)+~u', '', $inner) === '') {
                $flush(); // an empty line: new stanza
            } else {
                $stanza[] = $inner;
            }
        } elseif (trim($part) !== '') {
            $flush();
            $out .= trim($part) . "\n";
        }
    }
    $flush();
    return $out;
}

/** True if formatted text has no words in it. */
function tb_write_empty($html) {
    return trim(html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES, 'UTF-8'), " \t\n\r\0\x0B\xC2\xA0") === '';
}

/** The post body, in the same shape as imported posts and the guest form's. */
function tb_write_content($type, $title, $f, $img_url) {
    $c = $img_url ? '<p><img class="tb-image" src="' . esc_url($img_url) . '" alt="' . esc_attr($title) . '" /></p>' . "\n" : '';
    if ($f['body'] !== '') {
        $c .= $f['body'] . "\n";
    } elseif ($type === 'samethalu' && !$img_url) {
        $c .= '<p>' . esc_html($title) . "</p>\n";
    }
    if ($f['meaning'] !== '') {
        $c .= "<h3>తాత్పర్యము</h3>\n" . tb_write_paras($f['meaning']);
    }
    $c .= tb_terms_credit_html(isset($f['origin']) ? $f['origin'] : 'own', $f['source']);
    return $c;
}

/** HTML paragraphs back to plain text (when an editor changed the post in the dashboard). */
function tb_write_unparas($html) {
    $html = preg_replace('~<br\s*/?>~i', "\n", $html);
    $html = preg_replace('~</p>\s*~i', "\n\n", $html);
    return trim(html_entity_decode(wp_strip_all_tags($html), ENT_QUOTES, 'UTF-8'));
}

/** Fields for the form: as the member last saved them, or read back from the post if an editor changed it. */
function tb_write_fields($p) {
    $saved = get_post_meta($p->ID, '_tb_write', true);
    $saved = is_array($saved) ? $saved : array();
    $f = array(
        'type'    => isset($saved['type']) ? $saved['type'] : '',
        'body'    => isset($saved['body']) ? $saved['body'] : '',
        'meaning' => isset($saved['meaning']) ? $saved['meaning'] : '',
        'source'  => isset($saved['source']) ? $saved['source'] : '',
        'origin'  => (string) get_post_meta($p->ID, '_tb_origin', true),
    );
    if (get_post_meta($p->ID, '_tb_write_hash', true) !== md5($p->post_content)) {
        $c = preg_replace('~<p><img[^>]*></p>~i', '', $p->post_content, 1);
        if (preg_match('~<p class="tb-source"><em>(?:రచన / మూలం: |మూలం: )?(.*?)</em></p>~su', $c, $m)) {
            $src = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
            $f['source'] = $src === 'జానపదం / సంప్రదాయం' ? '' : $src;
            $c = str_replace($m[0], '', $c);
        }
        $parts = preg_split('~<h3>\s*తాత్పర్యము\s*</h3>~u', $c, 2);
        $f['body']    = tb_write_clean_html($parts[0], false);
        $f['meaning'] = isset($parts[1]) ? tb_write_unparas($parts[1]) : '';
    }
    if ($f['body'] !== '' && strpos($f['body'], '<') === false) {
        $f['body'] = tb_write_paras($f['body']); // saved before formatting existed
    }
    return $f;
}

/** What the member sees about a piece. */
function tb_write_item($p, $full = false) {
    $note = (string) get_post_meta($p->ID, '_tb_review_note', true);
    $st   = $p->post_status;
    if ($st === 'draft' && $note !== '') {
        $state = 'changes';
    } elseif ($st === 'future') {
        $state = 'publish';
    } else {
        $state = $st;
    }
    $labels = array('draft' => 'చిత్తు ప్రతి', 'pending' => 'సమీక్షలో', 'changes' => 'మార్పులు కావాలి', 'publish' => 'ప్రచురితం');
    $thumb  = get_post_thumbnail_id($p);
    $cats   = get_the_category($p->ID);
    $item   = array(
        'id'       => $p->ID,
        'title'    => html_entity_decode(get_the_title($p), ENT_QUOTES, 'UTF-8'),
        'category' => $cats ? $cats[0]->name : '',
        'state'    => $state,
        'label'    => $labels[$state],
        'note'     => $state === 'changes' ? $note : '',
        'date'     => get_post_modified_time('c', true, $p),
        'link'     => $st === 'publish' ? get_permalink($p) : '',
        'editable' => tb_write_editable($p),
        'edit_url' => tb_write_editable($p) ? tb_write_url($p->ID) : '',
        'photo'    => $thumb ? array('id' => (int) $thumb, 'url' => wp_get_attachment_image_url($thumb, 'medium')) : null,
    );
    if ($full) {
        $item['fields'] = tb_write_fields($p);
    }
    return $item;
}

/* ============================================================ REST API: tb/v1/me/posts */

add_action('rest_api_init', function () {
    $auth = function () {
        return tb_write_can() ? true : new WP_Error('tb_login', 'దయచేసి లాగిన్ అవ్వండి.', array('status' => 401));
    };
    register_rest_route('tb/v1', '/me/posts', array(
        array('methods' => 'GET', 'callback' => 'tb_write_rest_list', 'permission_callback' => $auth),
        array('methods' => 'POST', 'callback' => 'tb_write_rest_save', 'permission_callback' => $auth),
    ));
    register_rest_route('tb/v1', '/me/posts/(?P<id>\d+)', array(
        array('methods' => 'GET', 'callback' => 'tb_write_rest_one', 'permission_callback' => $auth),
        array('methods' => 'POST', 'callback' => 'tb_write_rest_save', 'permission_callback' => $auth),
        array('methods' => 'DELETE', 'callback' => 'tb_write_rest_delete', 'permission_callback' => $auth),
    ));
    register_rest_route('tb/v1', '/me/types', array(
        array('methods' => 'GET', 'callback' => 'tb_write_rest_types', 'permission_callback' => $auth),
    ));
});

function tb_write_rest_types() {
    $out = array();
    foreach (tb_write_types() as $k => $t) {
        $out[] = array('key' => $k, 'label' => $t['label'], 'fields' => $t['fields'], 'hint' => $t['hint']);
    }
    return $out;
}

function tb_write_rest_list() {
    $posts = get_posts(array(
        'post_type' => 'post', 'author' => get_current_user_id(), 'posts_per_page' => 100,
        'post_status' => array('draft', 'pending', 'publish', 'future'), 'orderby' => 'modified', 'no_found_rows' => true,
    ));
    return array_map('tb_write_item', $posts);
}

function tb_write_rest_one($req) {
    $p = tb_write_own($req['id']);
    return $p ? tb_write_item($p, true) : new WP_Error('tb_404', 'ఈ రచన కనిపించలేదు.', array('status' => 404));
}

function tb_write_rest_delete($req) {
    $p = tb_write_own($req['id']);
    if (!$p || !in_array($p->post_status, array('draft', 'pending'), true)) {
        return new WP_Error('tb_404', 'ఈ రచనను తొలగించలేం.', array('status' => 403));
    }
    wp_trash_post($p->ID);
    return array('deleted' => true);
}

/**
 * Create (POST /me/posts) or change (POST /me/posts/<id>) a piece.
 * Params: type, title, body, meaning, source, submit (1 = send for review, else keep as draft),
 * photo (file), remove_photo (1).
 */
function tb_write_rest_save($req) {
    $id = isset($req['id']) ? (int) $req['id'] : 0;
    $p  = null;
    if ($id) {
        $p = tb_write_own($id);
        if (!$p || !tb_write_editable($p)) {
            return new WP_Error('tb_locked', 'ఈ రచనను ఇప్పుడు మార్చలేం.', array('status' => 403));
        }
    } elseif (!current_user_can('publish_posts')) {
        $recent = get_posts(array(
            'post_type' => 'post', 'author' => get_current_user_id(), 'post_status' => 'any', 'fields' => 'ids',
            'date_query' => array(array('after' => '24 hours ago')), 'posts_per_page' => TB_WRITE_PER_DAY, 'no_found_rows' => true,
        ));
        if (count($recent) >= TB_WRITE_PER_DAY) {
            return new WP_Error('tb_rate', 'ఈ రోజుకు ' . TB_WRITE_PER_DAY . ' రచనల పరిమితి పూర్తయింది. రేపు మళ్ళీ పంపండి.', array('status' => 429));
        }
    }

    $types = tb_write_types();
    $type  = sanitize_key((string) $req['type']);
    if (!isset($types[$type])) {
        return new WP_Error('tb_type', 'రచన రకాన్ని ఎంచుకోండి.', array('status' => 400));
    }
    $cfg    = $types[$type];
    $submit = !empty($req['submit']);
    $clean  = function ($k, $max) use ($req) {
        $v = str_replace("\r\n", "\n", (string) $req[$k]);
        return mb_substr(trim(sanitize_textarea_field($v)), 0, $max);
    };
    $title = mb_substr(sanitize_text_field((string) $req['title']), 0, TB_WRITE_MAX_TITLE);
    $f = array(
        'type'    => $type,
        'body'    => array_intersect(array('body', 'body_opt'), $cfg['fields']) ? tb_write_clean_html(mb_strcut((string) $req['body'], 0, TB_WRITE_MAX_BODY, 'UTF-8'), tb_write_is_poem($type)) : '',
        'meaning' => in_array('meaning', $cfg['fields'], true) ? $clean('meaning', 5000) : '',
        'source'  => mb_substr(sanitize_text_field((string) $req['source']), 0, 200), // every kind: credit matters for photos too
        'origin'  => sanitize_key((string) $req['origin']),
    );
    if (!isset(tb_terms_origins()[$f['origin']])) {
        $f['origin'] = '';
    }

    $files     = $req->get_file_params();
    $has_photo = !empty($files['photo']['name']);
    $old_thumb = $p ? (int) get_post_thumbnail_id($p) : 0;
    $keeps     = $old_thumb && empty($req['remove_photo']);

    if ($submit) {
        if ($title === '' && $type !== 'muggu') {
            return new WP_Error('tb_title', 'శీర్షిక రాయండి.', array('status' => 400));
        }
        if (in_array('body', $cfg['fields'], true) && tb_write_empty($f['body'])) {
            return new WP_Error('tb_body', 'రచనను రాయండి.', array('status' => 400));
        }
        if ($type === 'muggu' && !$has_photo && !$keeps) {
            return new WP_Error('tb_photo', 'ముగ్గు ఫొటో జతచేయండి.', array('status' => 400));
        }
        $problem = tb_terms_check($f['origin'], $f['source'], !empty($req['agree']));
        if ($problem !== '') {
            return new WP_Error('tb_terms', $problem, array('status' => 400));
        }
    }
    if ($title === '') {
        $title = $type === 'muggu' ? 'ముగ్గు' : 'పేరు లేని రచన';
    }

    // photo first, so a rejected photo leaves nothing half-saved
    $thumb = $keeps ? $old_thumb : 0;
    if ($has_photo) {
        $new = tb_write_photo($p ? $p->ID : 0);
        if (is_wp_error($new)) {
            return new WP_Error('tb_photo', $new->get_error_message(), array('status' => 400));
        }
        $thumb = (int) $new;
    }

    $cat  = tb_collab_term($cfg['cat']);
    $data = array(
        'post_title'    => $title,
        'post_content'  => tb_write_content($type, $title, $f, $thumb ? wp_get_attachment_url($thumb) : ''),
        'post_type'     => 'post',
        'post_status'   => $submit ? 'pending' : 'draft',
        'post_category' => $cat ? array((int) $cat->term_id) : array(),
    );
    if ($p) {
        $data['ID'] = $p->ID;
        $pid = wp_update_post(wp_slash($data), true);
    } else {
        $data['post_author']    = get_current_user_id();
        $data['comment_status'] = 'open';
        $pid = wp_insert_post(wp_slash($data), true);
    }
    if (is_wp_error($pid) || !$pid) {
        if ($has_photo && $thumb) {
            wp_delete_attachment($thumb, true);
        }
        return new WP_Error('tb_save', 'దాచలేకపోయాం. మళ్ళీ ప్రయత్నించండి.', array('status' => 500));
    }

    if ($has_photo && $thumb) {
        wp_update_post(array('ID' => $thumb, 'post_parent' => $pid));
    }
    // a replaced or removed photo is deleted only if it belonged to this piece and this member
    if ($old_thumb && $old_thumb !== $thumb) {
        $att = get_post($old_thumb);
        if ($att && (int) $att->post_parent === (int) $pid && (int) $att->post_author === get_current_user_id()) {
            wp_delete_attachment($old_thumb, true);
        }
    }
    if ($thumb) {
        set_post_thumbnail($pid, $thumb);
    } else {
        delete_post_thumbnail($pid);
    }

    update_post_meta($pid, '_tb_via', 'write');
    update_post_meta($pid, '_tb_write', wp_slash($f));
    update_post_meta($pid, '_tb_write_hash', md5(get_post_field('post_content', $pid, 'raw')));
    if ($f['origin'] !== '') {
        update_post_meta($pid, '_tb_origin', $f['origin']);
    }
    if ($submit) {
        tb_terms_record($pid, $f['origin']); // whose work, and the terms version they accepted, with the time
        delete_post_meta($pid, '_tb_review_note'); // answered: back in review
    }
    if (function_exists('tb_collab_flush')) {
        tb_collab_flush();
    }
    return tb_write_item(get_post($pid), true);
}

/** Store the uploaded photo for a piece. Members' uploads are checked and cleaned by the upload filter (type, 5MB, 10 a day, location data removed). */
function tb_write_photo($pid) {
    require_once ABSPATH . 'wp-admin/includes/image.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    if (!tb_collab_is_writer()) {
        // staff: same checks the filter gives members
        $f = $_FILES['photo'];
        $info = @getimagesize($f['tmp_name']);
        if ($f['size'] > 5 * 1024 * 1024 || !$info || !in_array($info[2], array(IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP), true)) {
            return new WP_Error('photo', 'JPG, PNG లేదా WEBP ఫొటో, 5MB లోపు.');
        }
        tb_collab_clean_image($f['tmp_name']);
        clearstatcache(true, $f['tmp_name']);
        $_FILES['photo']['size'] = filesize($f['tmp_name']);
    }
    add_filter('upload_mimes', 'tb_collab_only_images', 99);
    $att = media_handle_upload('photo', $pid);
    remove_filter('upload_mimes', 'tb_collab_only_images', 99);
    return $att;
}

/* ============================================================ editors: send back with a note */

add_action('add_meta_boxes_post', function ($post) {
    if (!current_user_can('publish_posts') || !get_post_meta($post->ID, '_tb_contributor', true)) {
        return;
    }
    add_meta_box('tb-review', 'సభ్యునికి గమనిక', 'tb_write_review_box', 'post', 'side', 'high');
});

function tb_write_review_box($post) {
    $note = (string) get_post_meta($post->ID, '_tb_review_note', true);
    wp_nonce_field('tb_review', 'tb_review_nonce'); ?>
    <p><textarea name="tb_review_note" rows="4" style="width:100%" placeholder="ఏమి మార్చాలో రాయండి"><?php echo esc_textarea($note); ?></textarea></p>
    <p><label><input type="checkbox" name="tb_review_back" value="1"> మార్పుల కోసం సభ్యునికి తిరిగి పంపండి</label></p>
    <p class="description">టిక్ చేసి Save/Update నొక్కితే రచన చిత్తు ప్రతిగా మారి, సభ్యునికి ఈ గమనికతో ఈమెయిల్ వెళ్తుంది. వారు సరిచేసి మళ్ళీ పంపితే సమీక్షకు వస్తుంది.</p>
    <?php
}

/** True when this save is an editor sending a piece back. */
function tb_write_sending_back($post_id) {
    return isset($_POST['tb_review_nonce'], $_POST['tb_review_back'], $_POST['tb_review_note'])
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tb_review_nonce'])), 'tb_review')
        && current_user_can('publish_posts') && current_user_can('edit_post', $post_id)
        && trim(wp_unslash($_POST['tb_review_note'])) !== '';
}

// Turn it into a draft in the same save (no second save, no loop).
add_filter('wp_insert_post_data', function ($data, $postarr) {
    if (!empty($postarr['ID']) && $data['post_type'] === 'post' && tb_write_sending_back((int) $postarr['ID'])) {
        $data['post_status'] = 'draft';
    }
    return $data;
}, 10, 2);

add_action('save_post_post', function ($post_id) {
    if (!isset($_POST['tb_review_nonce']) || wp_is_post_revision($post_id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) {
        return;
    }
    if (!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tb_review_nonce'])), 'tb_review') || !current_user_can('publish_posts')) {
        return;
    }
    $note = isset($_POST['tb_review_note']) ? sanitize_textarea_field(wp_unslash($_POST['tb_review_note'])) : '';
    if (!tb_write_sending_back($post_id)) {
        if ($note === '') {
            delete_post_meta($post_id, '_tb_review_note');
        }
        return;
    }
    update_post_meta($post_id, '_tb_review_note', $note);
    $email = tb_collab_credit_email($post_id);
    if ($email && is_email($email)) {
        $link = get_post_meta($post_id, '_tb_via', true) === 'write' ? tb_write_url($post_id) : admin_url('post.php?post=' . $post_id . '&action=edit');
        wp_mail($email, 'మీ రచనకు చిన్న మార్పులు కావాలి',
            "నమస్కారం,\n\nమీరు పంపిన \"" . get_the_title($post_id) . "\" చూశాం. ప్రచురించే ముందు ఈ మార్పులు చేయండి:\n\n"
            . $note . "\n\nసరిచేసి మళ్ళీ పంపండి:\n" . $link . "\n\nధన్యవాదాలు!\nతెలుగు బిడ్డ");
    }
}, 20);

/* ============================================================ the page */

add_action('template_redirect', function () {
    $view = get_query_var('tb_write');
    if ($view === '' || $view === null) {
        return;
    }
    // personal page: never cached, never indexed
    nocache_headers();
    do_action('litespeed_control_set_nocache', 'tb write page');
    add_filter('wp_robots', 'wp_robots_no_robots');
    status_header(200);
    global $wp_query;
    $wp_query->is_404 = false;

    $title = $view === 'list' ? 'నా రచనలు' : ($view === 'new' ? 'కొత్త రచన' : 'రచనను సరిచేయండి');
    add_filter('pre_get_document_title', function () use ($title) {
        return $title . ' – ' . get_bloginfo('name');
    });

    $post = null;
    if (tb_write_can() && is_numeric($view)) {
        $post = tb_write_own($view);
        if (!$post) {
            wp_safe_redirect(tb_write_url());
            exit;
        }
        if (!tb_write_editable($post)) {
            wp_safe_redirect(get_post_meta($post->ID, '_tb_via', true) === 'write' || $post->post_status === 'publish'
                ? tb_write_url() : admin_url('post.php?post=' . $post->ID . '&action=edit'));
            exit;
        }
    }

    $base = plugin_dir_url(dirname(__FILE__)) . 'assets/';
    $dir  = plugin_dir_path(dirname(__FILE__)) . 'assets/';
    add_action('wp_enqueue_scripts', function () use ($base, $dir) {
        wp_enqueue_style('tb-write', $base . 'write.css', array(), (string) filemtime($dir . 'write.css'));
        if (tb_write_can()) {
            $form = get_query_var('tb_write') !== 'list';
            if ($form) {
                wp_enqueue_script('wp-tinymce'); // WordPress's own editor, only on this page
            }
            wp_enqueue_script('tb-write', $base . 'write.js', $form ? array('wp-tinymce') : array(), (string) filemtime($dir . 'write.js'), true);
            $fonts = current_theme_supports('telugubidda') ? get_stylesheet_directory_uri() . '/assets/css/fonts.css' : '';
            wp_localize_script('tb-write', 'TBW', array(
                'tinymce' => includes_url('js/tinymce'),
                'content' => array_values(array_filter(array($fonts, $base . 'write-editor.css?v=' . filemtime($dir . 'write-editor.css')))),
                'api'   => esc_url_raw(rest_url('tb/v1/me/posts')),
                'nonce' => wp_create_nonce('wp_rest'),
                'user'  => get_current_user_id(),
                'list'  => tb_write_url(),
            ));
        }
    });

    get_header();
    echo '<main id="tbt-main" class="tbw">';
    if (!is_user_logged_in()) {
        tb_write_view_login($view);
    } elseif (!tb_write_can()) {
        tb_write_view_cant();
    } elseif ($view === 'list') {
        tb_write_view_list();
    } else {
        tb_write_view_form($post);
    }
    echo '</main>';
    get_footer();
    exit;
});

function tb_write_view_login($view) {
    $back = $view === 'list' ? tb_write_url() : tb_write_url('new'); ?>
    <section class="tbw-box">
      <h1 class="tbw-h1">మీ రచనలు పంపండి</h1>
      <p>సామెతలు, పద్యాలు, కవితలు, వ్యాసాలు, ముగ్గు ఫొటోలు. ఖాతాతో లాగిన్ అయి రాయండి; ప్రతి రచన సమీక్ష తర్వాత ప్రచురితమవుతుంది.</p>
      <div class="tbw-row">
        <a class="tbw-btn tbw-primary" href="<?php echo esc_url(wp_login_url($back)); ?>">లాగిన్</a>
        <?php if (get_option('users_can_register')) : ?><a class="tbw-btn" href="<?php echo esc_url(wp_registration_url()); ?>">ఖాతా తెరవండి</a><?php endif; ?>
      </div>
      <p class="tbw-muted">ఖాతా లేకుండా చిన్న రచన లేదా ముగ్గు ఫొటో పంపాలంటే <a href="<?php echo esc_url(home_url('/submit-telugubidda/')); ?>">ఈ ఫారం</a> వాడండి.</p>
    </section>
    <?php
}

function tb_write_view_cant() { ?>
    <section class="tbw-box">
      <h1 class="tbw-h1">మీ ఖాతాతో ఇక్కడ రాయలేరు</h1>
      <p>ఈ ఖాతాకు రచనలు పంపే అనుమతి లేదు. <a href="<?php echo esc_url(home_url('/submit-telugubidda/')); ?>">ఈ ఫారం</a> ద్వారా పంపవచ్చు.</p>
    </section>
    <?php
}

function tb_write_view_list() {
    $items = tb_write_rest_list();
    $u     = wp_get_current_user(); ?>
    <header class="tbw-head">
      <div>
        <p class="tbw-kicker">నమస్కారం, <?php echo esc_html($u->display_name); ?></p>
        <h1 class="tbw-h1">నా రచనలు</h1>
      </div>
      <a class="tbw-btn tbw-primary" href="<?php echo esc_url(tb_write_url('new')); ?>">✍ కొత్త రచన</a>
    </header>
    <?php if (isset($_GET['sent'])) : ?><p class="tbw-msg" role="status">పంపాం, ధన్యవాదాలు! సమీక్ష తర్వాత ప్రచురితమవుతుంది; అప్పుడు మీకు ఈమెయిల్ వస్తుంది.</p><?php endif; ?>
    <?php if (!$items) : ?>
      <section class="tbw-box tbw-empty">
        <p>ఇంకా ఏ రచనా లేదు. మీకు తెలిసిన సామెత, ఇష్టమైన పద్యం లేదా మీ కవితతో మొదలుపెట్టండి.</p>
        <a class="tbw-btn tbw-primary" href="<?php echo esc_url(tb_write_url('new')); ?>">మొదటి రచన రాయండి</a>
      </section>
    <?php else : ?>
      <ul class="tbw-list">
        <?php foreach ($items as $it) : ?>
          <li class="tbw-item tbw-<?php echo esc_attr($it['state']); ?>">
            <div class="tbw-item-main">
              <span class="tbw-state"><?php echo esc_html($it['label']); ?></span>
              <h2 class="tbw-item-title"><?php echo esc_html($it['title']); ?></h2>
              <p class="tbw-muted"><?php echo esc_html(trim($it['category'] . ' · ' . get_post_modified_time('j M Y', false, $it['id'], true), ' ·')); ?></p>
              <?php if ($it['note'] !== '') : ?><p class="tbw-note"><b>సంపాదకుల గమనిక:</b> <?php echo nl2br(esc_html($it['note'])); ?></p><?php endif; ?>
            </div>
            <div class="tbw-item-act">
              <?php if ($it['link']) : ?><a class="tbw-btn" href="<?php echo esc_url($it['link']); ?>">చూడండి</a><?php endif; ?>
              <?php if ($it['editable']) : ?><a class="tbw-btn<?php echo $it['state'] === 'changes' ? ' tbw-primary' : ''; ?>" href="<?php echo esc_url($it['edit_url']); ?>">సరిచేయండి</a>
              <?php elseif ($it['state'] !== 'publish' && current_user_can('edit_post', $it['id'])) : ?><a class="tbw-btn" href="<?php echo esc_url(get_edit_post_link($it['id'])); ?>">ఎడిటర్‌లో తెరవండి</a><?php endif; ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <p class="tbw-muted tbw-foot"><a href="<?php echo esc_url(admin_url('profile.php')); ?>">పేరు, పాస్‌వర్డ్ మార్చండి</a></p>
    <?php
}

function tb_write_view_form($post) {
    $types = tb_write_types();
    $item  = $post ? tb_write_item($post, true) : null;
    $f     = $item ? $item['fields'] : array('type' => '', 'body' => '', 'meaning' => '', 'source' => '', 'origin' => '');
    $type  = $f['type'] && isset($types[$f['type']]) ? $f['type'] : '';
    if ($post && $type === '') {
        foreach ($types as $k => $t) {
            if (has_category($t['cat'], $post)) {
                $type = $k;
                break;
            }
        }
    }
    $title = $item ? $item['title'] : '';
    if ($title === 'పేరు లేని రచన') {
        $title = '';
    } ?>
    <a class="tbw-back" href="<?php echo esc_url(tb_write_url()); ?>">← నా రచనలు</a>
    <h1 class="tbw-h1"><?php echo $post ? 'రచనను సరిచేయండి' : 'కొత్త రచన'; ?></h1>
    <?php if ($item && $item['note'] !== '') : ?><p class="tbw-note"><b>సంపాదకుల గమనిక:</b> <?php echo nl2br(esc_html($item['note'])); ?></p><?php endif; ?>
    <?php if ($item && $item['state'] === 'pending') : ?><p class="tbw-muted">ఈ రచన సమీక్షలో ఉంది. మార్పులు చేసి మళ్ళీ పంపవచ్చు.</p><?php endif; ?>

    <form class="tbw-form" id="tbw-form" data-id="<?php echo $post ? (int) $post->ID : 0; ?>" novalidate>
      <fieldset class="tbw-field">
        <legend>ఏం పంపుతున్నారు?</legend>
        <div class="tbw-types">
          <?php foreach ($types as $k => $t) : ?>
            <label class="tbw-type"><input type="radio" name="type" value="<?php echo esc_attr($k); ?>" data-poem="<?php echo tb_write_is_poem($k) ? '1' : '0'; ?>" data-fields="<?php echo esc_attr(implode(' ', $t['fields'])); ?>" data-hint="<?php echo esc_attr($t['hint']); ?>" <?php checked($type, $k); ?> required><span><?php echo esc_html($t['label']); ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>

      <div class="tbw-field" data-for="title">
        <label for="tbw-title">శీర్షిక</label>
        <input id="tbw-title" name="title" type="text" maxlength="<?php echo (int) TB_WRITE_MAX_TITLE; ?>" value="<?php echo esc_attr($title); ?>" autocomplete="off">
      </div>

      <div class="tbw-field" data-for="body body_opt">
        <label for="tbw-body" id="tbw-body-label">రచన <span class="tbw-opt" data-opt="body_opt">(ఐచ్ఛికం: వివరణ లేదా ఉదాహరణ)</span></label>
        <textarea id="tbw-body" name="body" rows="12"><?php echo esc_textarea($f['body']); ?></textarea>
        <p class="tbw-help" data-kind="poem">Enter నొక్కితే కొత్త పంక్తి. కొత్త చరణం కోసం ఒక ఖాళీ పంక్తి వదలండి.</p>
        <p class="tbw-help" data-kind="prose">Enter నొక్కితే కొత్త పేరా. పైన ఉన్న బటన్లతో బోల్డ్, ఉపశీర్షిక, కోట్, జాబితా, లింక్ చేర్చవచ్చు.</p>
      </div>

      <div class="tbw-field" data-for="meaning">
        <label for="tbw-meaning">తాత్పర్యము</label>
        <textarea id="tbw-meaning" name="meaning" rows="5" maxlength="5000"><?php echo esc_textarea($f['meaning']); ?></textarea>
      </div>

      <fieldset class="tbw-field tbw-origin">
        <legend>ఇది ఎవరి రచన?</legend>
        <div class="tbw-types">
          <?php foreach (tb_terms_origins() as $k => $o) : ?>
            <label class="tbw-type"><input type="radio" name="origin" value="<?php echo esc_attr($k); ?>" data-help="<?php echo esc_attr($o['help']); ?>" <?php checked($f['origin'], $k); ?>><span><?php echo esc_html($o['label']); ?></span></label>
          <?php endforeach; ?>
        </div>
        <p class="tbw-help tbw-origin-help" id="tbw-origin-help" hidden></p>
      </fieldset>

      <div class="tbw-field">
        <label for="tbw-source"><span id="tbw-source-label">మూలం</span> <span class="tbw-opt" id="tbw-source-opt">(ఐచ్ఛికం: కవి, పుస్తకం, ఊరు, లింక్)</span></label>
        <input id="tbw-source" name="source" type="text" maxlength="200" value="<?php echo esc_attr($f['source']); ?>">
      </div>

      <div class="tbw-field tbw-photo-field">
        <span class="tbw-label">ఫొటో <span class="tbw-opt" data-opt-photo>(ఐచ్ఛికం)</span></span>
        <div class="tbw-photo">
          <img id="tbw-photo-img" alt="" <?php echo $item && $item['photo'] ? 'src="' . esc_url($item['photo']['url']) . '"' : 'hidden'; ?>>
          <div class="tbw-row">
            <label class="tbw-btn" for="tbw-photo-in"><?php echo $item && $item['photo'] ? 'ఫొటో మార్చండి' : 'ఫొటో ఎంచుకోండి'; ?></label>
            <button type="button" class="tbw-btn tbw-ghost" id="tbw-photo-rm" <?php echo $item && $item['photo'] ? '' : 'hidden'; ?>>తీసివేయండి</button>
          </div>
          <input id="tbw-photo-in" name="photo" type="file" accept="image/jpeg,image/png,image/webp" hidden>
          <p class="tbw-help">JPG, PNG లేదా WEBP, 5MB లోపు. ఫొటో ఎక్కడ తీశారో (లొకేషన్) వంటి వివరాలు తొలగించాకే దాస్తాం. పిల్లల ముఖాలు ఉన్న ఫొటోలు వద్దు.</p>
        </div>
      </div>

      <details class="tbw-preview" id="tbw-preview">
        <summary>ఎలా కనిపిస్తుందో చూడండి</summary>
        <article class="tbw-preview-body" aria-live="polite"></article>
      </details>

      <label class="tbw-agree"><input type="checkbox" name="agree" value="1"> <span><?php echo tb_terms_agree_label(); // phpcs:ignore WordPress.Security.EscapeOutput -- fixed text with an escaped link ?></span></label>

      <p class="tbw-msg" id="tbw-msg" role="status" hidden></p>

      <div class="tbw-actions">
        <button type="button" class="tbw-btn" data-submit="0">చిత్తుగా దాచండి</button>
        <button type="submit" class="tbw-btn tbw-primary" data-submit="1">సమీక్షకు పంపండి</button>
      </div>
      <?php if ($post) : ?><p class="tbw-del"><button type="button" class="tbw-link" id="tbw-delete">ఈ రచనను తొలగించండి</button></p><?php endif; ?>
    </form>
    <?php
}

/* ============================================================ members land here, not in the dashboard */

// After login, members go to నా రచనలు (or to the page they asked for).
add_filter('login_redirect', function ($to, $requested, $user) {
    $plain = array('', admin_url(), admin_url('edit.php'), admin_url('post-new.php'));
    if (tb_collab_is_writer($user) && (in_array($requested, $plain, true) || in_array($to, $plain, true))) {
        return tb_write_url();
    }
    return $to;
}, 20, 3);
