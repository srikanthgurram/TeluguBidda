<?php
/**
 * Terms, credit and complaints.
 *
 *  - Two pages, created once (and then edited like any page): నియమాలు (terms) and
 *    కాపీరైట్ & ఫిర్యాదులు (copyright and complaints, with the report form).
 *  - Every submission says whose work it is (own / folk or classical / someone else's, with
 *    the source) and the sender ticks that they accept the terms. The answer, the terms
 *    version and the time are stored on the post.
 *  - Sign-up asks for the same agreement.
 *  - Every post has a "report" link; reports are stored privately for editors and emailed,
 *    and the sender gets an acknowledgement.
 *
 * This text is a starting point written for the site, not legal advice.
 */

if (!defined('ABSPATH')) {
    exit;
}

const TB_TERMS_VERSION = '2026-12-16';

/* ============================================================ pages */

function tb_terms_page_url($slug) {
    $p = get_page_by_path($slug);
    return ($p && $p->post_status === 'publish') ? get_permalink($p) : home_url('/' . $slug . '/');
}
function tb_terms_url() {
    return tb_terms_page_url('terms-telugubidda');
}
function tb_copyright_url() {
    return tb_terms_page_url('copyright-telugubidda');
}

// Create the two pages once. After that they are ordinary pages: edit them in Pages.
add_action('admin_init', function () {
    if (get_option('tb_terms_pages') === TB_TERMS_VERSION || !current_user_can('publish_pages')) {
        return;
    }
    $pages = array(
        'terms-telugubidda'     => array('నియమాలు, షరతులు', 'tb_terms_text'),
        'copyright-telugubidda' => array('కాపీరైట్ & ఫిర్యాదులు', 'tb_copyright_text'),
    );
    foreach ($pages as $slug => $def) {
        if (!get_page_by_path($slug, OBJECT, 'page')) {
            wp_insert_post(array(
                'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug,
                'post_title' => $def[0], 'post_content' => call_user_func($def[1]), 'comment_status' => 'closed',
            ));
        }
    }
    update_option('tb_terms_pages', TB_TERMS_VERSION);
});

function tb_terms_text() {
    $updated   = '16 డిసెంబర్ 2026';
    $copyright = esc_url(home_url('/copyright-telugubidda/'));
    $privacy   = get_privacy_policy_url()
        ? ' మీ వ్యక్తిగత వివరాలను ఎలా వాడతామో <a href="' . esc_url(get_privacy_policy_url()) . '">గోప్యతా విధానం</a>లో ఉంది.'
        : '';
    return <<<HTML
<p><em>చివరిగా మార్చినది: {$updated}</em></p>

<p>తెలుగు బిడ్డ (telugubidda.in) తెలుగు సామెతలు, పద్యాలు, జాతీయాలు, కథలు, ముగ్గులు, పంచాంగం వంటి తెలుగు సంపదను ఒకచోట చేర్చే వెబ్‌సైట్. ఈ సైట్‌ను, యాప్‌ను వాడటం ద్వారా మీరు ఈ నియమాలను అంగీకరిస్తున్నారు.</p>

<h2>1. సైట్‌లోని విషయం</h2>
<p>సైట్‌లో రెండు రకాల విషయం ఉంటుంది: తెలుగు బిడ్డ బృందం సేకరించినది, సభ్యులు/సందర్శకులు పంపినది. సభ్యులు, సందర్శకులు పంపిన ప్రతి రచనపై "అందించినవారు" అని వారి పేరు ఉంటుంది. జానపద సామెతలు, పాత కవుల పద్యాలు వంటివి ప్రజాసంపద (ఎవరి కాపీరైట్ లేనివి); వాటి మూలాన్ని తెలిసినంతవరకు ఇస్తాం.</p>

<h2>2. రచనలు పంపేవారి బాధ్యతలు</h2>
<p>మీరు ఏదైనా పంపినప్పుడు వీటిని ధృవీకరిస్తున్నారు, అంగీకరిస్తున్నారు:</p>
<ul>
<li>అది <strong>మీ సొంత రచన/ఫొటో</strong>, లేదా <strong>జానపదం/ప్రాచీన రచన</strong> (ప్రజాసంపద), లేదా వేరొకరిదైతే <strong>వారి పేరు, మూలం ఇచ్చారు</strong> మరియు దాన్ని ఇక్కడ పంచుకునే హక్కు ఉంది.</li>
<li><strong>పేరు (క్రెడిట్) ఇవ్వడం అనుమతి కాదు.</strong> జీవించి ఉన్న రచయితల, లేదా మరణించి 60 ఏళ్లు దాటని రచయితల రచనలను, పాటల సాహిత్యాన్ని, పుస్తకాల/వెబ్‌సైట్ల పాఠ్యాన్ని, ఇతరుల ఫొటోలను వారి అనుమతి లేకుండా పంపకండి. చిన్న భాగాన్ని ఉదహరించి మీ విశ్లేషణ రాయడం వేరు.</li>
<li>ఇతరులను కించపరిచే, ద్వేషం రెచ్చగొట్టే, అసభ్యకరమైన, తప్పుడు ఆరోపణలు చేసే, చట్టవిరుద్ధమైన విషయం పంపరు.</li>
<li>ఇతరుల ఫోన్ నంబర్లు, చిరునామాలు వంటి వ్యక్తిగత వివరాలు, <strong>పిల్లల ముఖాలు ఉన్న ఫొటోలు</strong> పంపరు.</li>
</ul>
<p><strong>మీరు పంపిన విషయానికి పూర్తి బాధ్యత మీదే.</strong> అది ఇతరుల హక్కులను ఉల్లంఘిస్తే, దాని వల్ల వచ్చే పరిణామాలకు మీరే బాధ్యులు.</p>

<h2>3. మేము ఏం చేస్తాం</h2>
<ul>
<li>సభ్యులు, సందర్శకులు పంపిన ప్రతి రచనను ప్రచురించే ముందు మా బృందం సమీక్షిస్తుంది. అయినా ప్రతి రచన మూలాన్ని పూర్తిగా ధృవీకరించడం మాకు సాధ్యం కాదు; సమీక్ష మంచి నమ్మకంతో చేసేది, హామీ కాదు.</li>
<li>అక్షర దోషాలు, ఫార్మాటింగ్ సరిచేయవచ్చు, వర్గం మార్చవచ్చు. ఏ రచననైనా ప్రచురించకపోవచ్చు, లేదా తర్వాత తొలగించవచ్చు.</li>
<li>ఎవరైనా ఫిర్యాదు చేస్తే పరిశీలించి, అవసరమైతే ఆ విషయాన్ని తొలగిస్తాం లేదా సరిచేస్తాం, పంపినవారికి తెలియజేస్తాం. పదే పదే నియమాలు ఉల్లంఘించే ఖాతాలను నిలిపివేస్తాం.</li>
</ul>

<h2>4. మీ రచనపై హక్కులు</h2>
<p>మీ రచనపై కాపీరైట్ మీదే. దాన్ని పంపడం ద్వారా తెలుగు బిడ్డ వెబ్‌సైట్‌లో, యాప్‌లో, సామాజిక మాధ్యమాల్లో మీ పేరుతో ప్రచురించడానికి, ప్రదర్శించడానికి, పంచుకోవడానికి మాకు ఉచిత అనుమతి ఇస్తున్నారు. ఈ అనుమతి ప్రత్యేకమైనది కాదు: అదే రచనను మీరు ఎక్కడైనా ప్రచురించుకోవచ్చు. మీ రచనను సైట్ నుండి తీసివేయాలనుకుంటే <a href="{$copyright}">కాపీరైట్ & ఫిర్యాదులు</a> పేజీలోని ఫారంలో "నా రచనను తీసివేయండి" ఎంచుకుని తెలియజేయండి.</p>

<h2>5. కాపీరైట్ ఉల్లంఘన, ఫిర్యాదులు</h2>
<p>మేము ఇతరుల కాపీరైట్‌ను గౌరవిస్తాం. సైట్‌లో మీ రచన మీ అనుమతి లేకుండా ఉన్నా, పేరు తప్పుగా ఉన్నా, అభ్యంతరకరమైన విషయం కనిపించినా <a href="{$copyright}">కాపీరైట్ & ఫిర్యాదులు</a> పేజీలో తెలియజేయండి. ప్రతి రచన కింద ఉన్న "ఫిర్యాదు చేయండి" లింక్ కూడా వాడవచ్చు.</p>

<h2>6. ఖాతాలు</h2>
<p>మీ ఖాతా, పాస్‌వర్డ్ భద్రత మీ బాధ్యత. మీ గురించి సరైన వివరాలే ఇవ్వండి.{$privacy}</p>

<h2>7. మార్పులు, చట్టం</h2>
<p>ఈ నియమాలను అవసరాన్ని బట్టి మార్చవచ్చు; మార్చిన తేదీ పైన ఉంటుంది. ఈ నియమాలకు భారతదేశ చట్టాలు వర్తిస్తాయి.</p>

HTML;
}

function tb_copyright_text() {
    return <<<HTML
<p>తెలుగు బిడ్డ ఇతరుల కాపీరైట్‌ను, రచయితల శ్రమను గౌరవిస్తుంది. సైట్‌లో ఏదైనా సమస్య కనిపిస్తే మాకు చెప్పండి; పరిశీలించి తగిన చర్య తీసుకుంటాం.</p>

<h2>ఏ విషయాలు తెలియజేయవచ్చు</h2>
<ul>
<li>మీ రచన, ఫొటో, పాట మీ అనుమతి లేకుండా ఇక్కడ ఉంది</li>
<li>రచయిత పేరు లేదా మూలం తప్పుగా ఉంది, లేదా లేదు</li>
<li>అభ్యంతరకరమైన, తప్పుడు, ఇతరులను కించపరిచే విషయం</li>
<li>మీ వ్యక్తిగత వివరాలు లేదా మీ పిల్లల ఫొటో ఉంది</li>
<li>మీరు పంపిన మీ రచనను సైట్ నుండి తీసివేయాలనుకుంటున్నారు</li>
</ul>

<h2>తర్వాత ఏం జరుగుతుంది</h2>
<ol>
<li>ఫిర్యాదు అందగానే మీకు ఈమెయిల్‌లో అందినట్లు తెలియజేస్తాం.</li>
<li>మా బృందం పరిశీలిస్తుంది. అవసరమైతే మిమ్మల్ని మరిన్ని వివరాలు అడుగుతాం.</li>
<li>ఫిర్యాదు సరైనదైతే ఆ విషయాన్ని తొలగిస్తాం లేదా సరిచేస్తాం, పంపినవారికి తెలియజేస్తాం. సాధారణంగా 15 రోజుల్లోపు; తీవ్రమైన విషయాల్లో వెంటనే ఆ పేజీని దాచేస్తాం.</li>
</ol>
<p>కాపీరైట్ ఫిర్యాదులో మీరు ఆ రచనకు హక్కుదారులని లేదా వారి తరఫున అడుగుతున్నారని తెలియజేయండి; అసలు రచన ఎక్కడ ఉందో (పుస్తకం, లింక్) చెబితే త్వరగా పరిశీలించగలం.</p>

[telugubidda_grievance]

<h2 id="report">ఫిర్యాదు చేయండి</h2>
[telugubidda_report]

HTML;
}

/* ============================================================ whose work is it */

function tb_terms_origins() {
    return array(
        'own'   => array('label' => 'నా సొంత రచన / ఫొటో', 'help' => ''),
        'folk'  => array('label' => 'జానపదం / ప్రాచీన రచన', 'help' => 'సామెతలు, వేమన, సుమతి వంటి పాత పద్యాలు. తెలిస్తే మూలం రాయండి.'),
        'other' => array('label' => 'వేరొకరి రచన', 'help' => 'రచయిత పేరు, మూలం (పుస్తకం / లింక్) తప్పనిసరి. పేరు ఇవ్వడం అనుమతి కాదు: రచయిత అనుమతి ఉంటేనే, లేదా వారు మరణించి 60 ఏళ్లు దాటితేనే పంపండి.'),
    );
}

/** The agreement line, with a link to the terms. */
function tb_terms_agree_label() {
    return 'ఇది నా సొంత రచన, లేదా జానపద / ప్రాచీన రచన, లేదా రచయిత పేరు, మూలం ఇచ్చాను మరియు దీన్ని పంచుకునే హక్కు నాకు ఉంది. '
         . 'ఈ రచనకు బాధ్యత నాదే. <a href="' . esc_url(tb_terms_url()) . '" target="_blank" rel="noopener">నియమాలు</a> చదివి అంగీకరిస్తున్నాను.';
}

/**
 * Check a submission's origin, source and agreement. Returns '' if fine, else a message.
 */
function tb_terms_check($origin, $source, $agree) {
    if (!isset(tb_terms_origins()[$origin])) {
        return 'ఇది ఎవరి రచనో ఎంచుకోండి.';
    }
    if ($origin === 'other' && trim($source) === '') {
        return 'వేరొకరి రచనకు రచయిత పేరు, మూలం రాయండి.';
    }
    if (!$agree) {
        return 'పంపే ముందు నియమాలను అంగీకరించండి.';
    }
    return '';
}

/** Store whose work it is and the agreement on the post. */
function tb_terms_record($post_id, $origin) {
    update_post_meta($post_id, '_tb_origin', $origin);
    update_post_meta($post_id, '_tb_terms', TB_TERMS_VERSION . '|' . gmdate('c'));
}

/** The credit line at the end of a post. */
function tb_terms_credit_html($origin, $source) {
    $source = trim($source);
    if ($origin === 'other') {
        return '<p class="tb-source"><em>రచన / మూలం: ' . esc_html($source) . "</em></p>\n";
    }
    if ($origin === 'folk') {
        return '<p class="tb-source"><em>' . ($source !== '' ? 'మూలం: ' . esc_html($source) : 'జానపదం / సంప్రదాయం') . "</em></p>\n";
    }
    return $source !== '' ? '<p class="tb-source"><em>మూలం: ' . esc_html($source) . "</em></p>\n" : '';
}

/* ============================================================ sign-up */

add_action('register_form', function () {
    echo '<p style="margin:8px 0 16px"><label style="font-size:14px;line-height:1.6"><input type="checkbox" name="tb_reg_terms" value="1"> '
       . 'నేను <a href="' . esc_url(tb_terms_url()) . '" target="_blank" rel="noopener">నియమాలు</a> చదివి అంగీకరిస్తున్నాను. '
       . 'నేను పంపే రచనలకు బాధ్యత నాదే.</label></p>';
}, 20);
add_filter('registration_errors', function ($errors) {
    if (empty($_POST['tb_reg_terms'])) {
        $errors->add('tb_terms', 'ఖాతా తెరిచే ముందు నియమాలను అంగీకరించండి.');
    }
    return $errors;
}, 20);
add_action('register_new_user', function ($user_id) {
    update_user_meta($user_id, 'tb_terms', TB_TERMS_VERSION . '|' . gmdate('c'));
});

/* ============================================================ complaints */

add_action('init', function () {
    register_post_type('tb_report', array(
        'label'           => 'ఫిర్యాదులు',
        'labels'          => array('name' => 'ఫిర్యాదులు', 'singular_name' => 'ఫిర్యాదు', 'all_items' => 'అన్ని ఫిర్యాదులు'),
        'public'          => false,
        'show_ui'         => true,
        'show_in_menu'    => true,
        'menu_icon'       => 'dashicons-flag',
        'menu_position'   => 26,
        'supports'        => array('title', 'editor'),
        'capability_type' => 'post',
        'capabilities'    => array('create_posts' => 'do_not_allow'),
        'map_meta_cap'    => true,
    ));
});
// Only editors and admins see complaints (members can edit posts, so hide the menu from them too).
add_action('admin_menu', function () {
    if (!current_user_can('edit_others_posts')) {
        remove_menu_page('edit.php?post_type=tb_report');
    }
}, 1000);
add_filter('map_meta_cap', function ($caps, $cap, $user_id, $args) {
    if (in_array($cap, array('edit_post', 'read_post', 'delete_post'), true) && !empty($args[0]) && get_post_type($args[0]) === 'tb_report') {
        return array('edit_others_posts');
    }
    if ($cap === 'edit_posts' && isset($GLOBALS['typenow']) && $GLOBALS['typenow'] === 'tb_report') {
        return array('edit_others_posts');
    }
    return $caps;
}, 10, 4);

function tb_report_reasons() {
    return array(
        'copyright' => 'నా రచన / ఫొటో అనుమతి లేకుండా ఉంది (కాపీరైట్)',
        'credit'    => 'రచయిత పేరు / మూలం తప్పు లేదా లేదు',
        'offensive' => 'అభ్యంతరకరమైన లేదా తప్పుడు విషయం',
        'personal'  => 'నా వ్యక్తిగత వివరాలు / పిల్లల ఫొటో',
        'remove'    => 'నేను పంపిన నా రచనను తీసివేయండి',
        'other'     => 'ఇతర',
    );
}

add_shortcode('telugubidda_grievance', function () {
    $name = trim((string) get_option('tb_grievance_name', ''));
    if ($name === '') {
        return '';
    }
    return '<p><strong>ఫిర్యాదుల అధికారి:</strong> ' . esc_html($name) . '. కింది ఫారం ద్వారా సంప్రదించండి.</p>';
});

add_shortcode('telugubidda_report', function () {
    $post_id = isset($_GET['post']) ? absint($_GET['post']) : 0;
    $about   = $post_id && get_post_status($post_id) === 'publish' ? get_permalink($post_id) : '';
    $done    = isset($_GET['tb_report']) ? sanitize_key($_GET['tb_report']) : '';
    $user    = wp_get_current_user();
    ob_start();
    if ($done === 'ok') {
        echo '<p class="tbr-ok" role="status" style="padding:12px 14px;border-radius:12px;background:#E8F3EA;color:#2F6B3A;font-weight:600">ధన్యవాదాలు. మీ ఫిర్యాదు అందింది; ఈమెయిల్‌లో నిర్ధారణ పంపాం. పరిశీలించి తెలియజేస్తాం.</p>';
    } elseif ($done !== '') {
        echo '<p role="alert" style="padding:12px 14px;border-radius:12px;background:#FBEAEA;color:#8A1C1C;font-weight:600">'
           . esc_html($done === 'rate' ? 'ఈ రోజు ఇక్కడినుండి చాలా ఫిర్యాదులు వచ్చాయి. రేపు మళ్ళీ ప్రయత్నించండి.' : 'దయచేసి అన్ని వివరాలు సరిగ్గా నింపండి.') . '</p>';
    } ?>
    <form class="tbr-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display:flex;flex-direction:column;gap:14px;max-width:640px">
      <input type="hidden" name="action" value="tb_report">
      <?php wp_nonce_field('tb_report', 'tb_report_nonce'); ?>
      <input type="hidden" name="tb_ts" value="<?php echo (int) time(); ?>">
      <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website<input type="text" name="tb_website" tabindex="-1" autocomplete="off"></label></div>
      <fieldset style="border:0;padding:0;margin:0"><legend style="font-weight:600;margin-bottom:6px">సమస్య ఏమిటి? *</legend>
        <?php foreach (tb_report_reasons() as $k => $label) : ?>
          <label style="display:flex;gap:8px;align-items:flex-start;margin:6px 0"><input type="radio" name="tb_reason" value="<?php echo esc_attr($k); ?>" required <?php checked($k, 'copyright'); ?>> <span><?php echo esc_html($label); ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <label style="display:flex;flex-direction:column;gap:4px;font-weight:600">ఏ పేజీ? (లింక్) *
        <input type="url" name="tb_url" required value="<?php echo esc_attr($about); ?>" placeholder="https://telugubidda.in/..." style="min-height:48px;padding:8px 12px;border:1.5px solid #ECE6DD;border-radius:12px;font:inherit">
      </label>
      <label style="display:flex;flex-direction:column;gap:4px;font-weight:600">వివరాలు *
        <span style="font-weight:400;font-size:14px;color:#6B625A">ఏ భాషలోనైనా రాయవచ్చు. కాపీరైట్ అయితే: అసలు రచయిత ఎవరు, అసలు రచన ఎక్కడ ప్రచురితమైంది (పుస్తకం / లింక్), మీరు హక్కుదారా లేదా వారి తరఫునా.</span>
        <textarea name="tb_details" rows="6" required maxlength="5000" style="padding:10px 12px;border:1.5px solid #ECE6DD;border-radius:12px;font:inherit"></textarea>
      </label>
      <label style="display:flex;flex-direction:column;gap:4px;font-weight:600">మీ పేరు *
        <input type="text" name="tb_name" required maxlength="100" value="<?php echo esc_attr($user->exists() ? $user->display_name : ''); ?>" style="min-height:48px;padding:8px 12px;border:1.5px solid #ECE6DD;border-radius:12px;font:inherit">
      </label>
      <label style="display:flex;flex-direction:column;gap:4px;font-weight:600">మీ ఈమెయిల్ * <span style="font-weight:400;font-size:14px;color:#6B625A">(జవాబు కోసం మాత్రమే; ప్రచురించం)</span>
        <input type="email" name="tb_email" required maxlength="150" value="<?php echo esc_attr($user->exists() ? $user->user_email : ''); ?>" style="min-height:48px;padding:8px 12px;border:1.5px solid #ECE6DD;border-radius:12px;font:inherit">
      </label>
      <label style="display:flex;gap:8px;align-items:flex-start;font-size:15px"><input type="checkbox" name="tb_true" value="1" required> <span>నేను ఇచ్చిన వివరాలు నాకు తెలిసినంతవరకు నిజం.</span></label>
      <button type="submit" style="align-self:flex-start;min-height:48px;padding:0 24px;border:0;border-radius:999px;background:#9E1B1B;color:#fff;font:600 16px/1 inherit;font-family:inherit;cursor:pointer">ఫిర్యాదు పంపండి</button>
    </form>
    <?php
    return ob_get_clean();
});

add_action('admin_post_tb_report', 'tb_report_handle');
add_action('admin_post_nopriv_tb_report', 'tb_report_handle');
function tb_report_handle() {
    $back = function ($result) {
        wp_safe_redirect(add_query_arg('tb_report', $result, tb_copyright_url()) . '#report');
        exit;
    };
    if (empty($_POST['tb_report_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['tb_report_nonce'])), 'tb_report')) {
        $back('err');
    }
    $ts = isset($_POST['tb_ts']) ? (int) $_POST['tb_ts'] : 0;
    if (!empty($_POST['tb_website']) || !$ts || time() - $ts < 4 || time() - $ts > DAY_IN_SECONDS) {
        $back('err'); // a bot
    }
    $rk = 'tb_rep_' . md5(tb_collab_ip());
    $n  = (int) get_transient($rk);
    if ($n >= 5) {
        $back('rate');
    }
    $reasons = tb_report_reasons();
    $reason  = isset($_POST['tb_reason']) ? sanitize_key($_POST['tb_reason']) : '';
    $url     = isset($_POST['tb_url']) ? esc_url_raw(wp_unslash($_POST['tb_url'])) : '';
    $details = isset($_POST['tb_details']) ? mb_substr(sanitize_textarea_field(wp_unslash($_POST['tb_details'])), 0, 5000) : '';
    $name    = isset($_POST['tb_name']) ? mb_substr(sanitize_text_field(wp_unslash($_POST['tb_name'])), 0, 100) : '';
    $email   = isset($_POST['tb_email']) ? sanitize_email(wp_unslash($_POST['tb_email'])) : '';
    if (!isset($reasons[$reason]) || $url === '' || $details === '' || $name === '' || !is_email($email) || empty($_POST['tb_true'])) {
        $back('err');
    }
    $post_id = url_to_postid($url);
    $title   = $reasons[$reason] . ($post_id ? ' — ' . get_the_title($post_id) : '');
    $body    = "కారణం: {$reasons[$reason]}\nపేజీ: {$url}\nపేరు: {$name}\nఈమెయిల్: {$email}\n\n{$details}";
    $rid = wp_insert_post(array('post_type' => 'tb_report', 'post_status' => 'private', 'post_title' => $title, 'post_content' => $body), true);
    if (is_wp_error($rid)) {
        $back('err');
    }
    update_post_meta($rid, '_tb_report_post', $post_id);
    update_post_meta($rid, '_tb_report_email', $email);
    update_post_meta($rid, '_tb_report_ip', tb_collab_ip());
    set_transient($rk, $n + 1, DAY_IN_SECONDS);

    $admin_link = admin_url('post.php?post=' . $rid . '&action=edit');
    $edit_post  = $post_id ? "\nరచనను సవరించడానికి / దాచడానికి: " . admin_url('post.php?post=' . $post_id . '&action=edit') : '';
    wp_mail(get_option('admin_email'), 'కొత్త ఫిర్యాదు: ' . $title, $body . "\n\nఫిర్యాదు: {$admin_link}{$edit_post}");
    wp_mail($email, 'మీ ఫిర్యాదు అందింది — తెలుగు బిడ్డ',
        "నమస్కారం {$name},\n\nమీ ఫిర్యాదు అందింది. మా బృందం పరిశీలించి, సాధారణంగా 15 రోజుల్లోపు మీకు తెలియజేస్తుంది.\n\nపేజీ: {$url}\nకారణం: {$reasons[$reason]}\n\nధన్యవాదాలు,\nతెలుగు బిడ్డ");
    $back('ok');
}

/* A small "report" link under every post, next to like/share. */
function tb_report_link_html($post_id) {
    return '<p class="tbc-report" style="margin:10px 0 0;font-size:14px"><a href="' . esc_url(add_query_arg('post', (int) $post_id, tb_copyright_url()) . '#report')
         . '" rel="nofollow" style="color:#6B625A">⚑ ఈ రచనపై ఫిర్యాదు చేయండి (కాపీరైట్, తప్పు పేరు, అభ్యంతరకరం)</a></p>';
}

/* Settings → General: the grievance officer's name (shown on the complaints page). */
add_action('admin_init', function () {
    register_setting('general', 'tb_grievance_name', array('type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => ''));
    add_settings_field('tb_grievance_name', 'ఫిర్యాదుల అధికారి', function () {
        echo '<input type="text" class="regular-text" name="tb_grievance_name" value="' . esc_attr(get_option('tb_grievance_name', '')) . '">'
           . '<p class="description">కాపీరైట్ & ఫిర్యాదులు పేజీలో కనిపిస్తుంది. ఫిర్యాదులు ఈ సైట్ అడ్మిన్ ఈమెయిల్‌కు వస్తాయి.</p>';
    }, 'general');
});
