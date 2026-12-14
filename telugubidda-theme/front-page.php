<?php
/** The homepage: today first, then the community, then the collection. */
if (!defined('ABSPATH')) {
    exit;
}
$d    = tbt_home_data();
$lead = $d['lead'];
if (function_exists('tb_pc_cache_until_midnight')) {
    tb_pc_cache_until_midnight(wp_timezone_string()); // the date and daily picks change at midnight
}
$offset = (float) get_option('gmt_offset') * HOUR_IN_SECONDS;
$submit = home_url('/submit-telugubidda/');
$kids   = function_exists('tb_kids_url') ? tb_kids_url() : home_url('/pillalu/');
$pcurl  = function_exists('tb_pc_url') ? tb_pc_url(array()) : home_url('/panchangam/');
get_header();
?>
<main id="tbt-main" class="tbt-home">
  <h1 class="tbt-sr"><?php echo esc_html(get_bloginfo('name')); ?></h1>

  <!-- today -->
  <section class="tbt-hero">
    <div class="tbt-dots tbt-dots-corner" aria-hidden="true"></div>
    <div class="tbt-wrap tbt-hero-grid">
      <div class="tbt-hero-main">
        <?php if ($d['date']) : ?>
          <a class="tbt-today" href="<?php echo esc_url($pcurl); ?>">
            <strong><?php echo esc_html($d['date']); ?></strong>
            <?php if ($d['pc']) : ?>
              <span><?php echo esc_html($d['pc']['samvatsara'] . ' నామ సంవత్సరం · ' . $d['pc']['short'] . ' · ' . $d['pc']['nakshatra']); ?></span>
            <?php endif; ?>
            <u>పూర్తి పంచాంగం →</u>
          </a>
        <?php endif; ?>

        <?php if ($lead) : ?>
          <span class="tbt-kicker"><?php echo esc_html($lead['kicker']); ?></span>
          <h2 class="tbt-lead-title"><?php if ($lead['kind'] === 'post') : ?><a href="<?php echo esc_url($lead['url']); ?>"><?php echo esc_html($lead['title']); ?></a><?php else : echo esc_html($lead['title']); endif; ?></h2>
          <?php if ($lead['text'] !== '') : ?><p class="tbt-lead-text"><?php echo esc_html($lead['text']); ?></p><?php endif; ?>
          <?php if (!empty($lead['audio'])) : $a = $lead['audio'][0]; $more = count($lead['audio']) - 1; ?>
            <div class="tbt-lead-audio">
              <p class="tbt-lead-audio-name"><?php echo tbt_icon('play', 16); ?><?php echo esc_html($a['name']); ?></p>
              <audio controls preload="none" src="<?php echo esc_url($a['src']); ?>"></audio>
              <?php if ($more > 0) : ?><a class="tbt-more" href="<?php echo esc_url($lead['url']); ?>">మిగతా <?php echo (int) $more; ?> వినండి →</a><?php endif; ?>
            </div>
          <?php endif; ?>
          <div class="tbt-row">
            <?php if ($lead['cta'] !== '') : ?><a class="tbt-btn tbt-btn-primary" href="<?php echo esc_url($lead['url']); ?>"><?php echo esc_html($lead['cta']); ?></a><?php endif; ?>
            <a class="tbt-btn <?php echo $lead['cta'] !== '' ? 'tbt-btn-soft' : 'tbt-btn-primary'; ?>" href="<?php echo esc_url(tbt_wa($lead['title'], $lead['url'])); ?>" target="_blank" rel="noopener nofollow"><?php echo tbt_icon('whatsapp', 18); ?>వాట్సాప్‌లో పంపండి</a>
            <?php if (!empty($lead['search']) && !$lead['related']) : ?><a class="tbt-link" href="<?php echo esc_url($lead['search']); ?>">సంబంధిత రచనలు →</a><?php endif; ?>
          </div>
          <?php if ($lead['related']) : ?>
            <ul class="tbt-lead-related" aria-label="సంబంధిత రచనలు">
              <?php foreach ($lead['related'] as $r) : ?><li><a href="<?php echo esc_url(get_permalink($r)); ?>"><?php echo esc_html(get_the_title($r)); ?></a></li><?php endforeach; ?>
            </ul>
          <?php endif; ?>
        <?php elseif ($d['proverb']) : $p = $d['proverb']; $url = get_permalink($p); ?>
          <span class="tbt-kicker">నేటి సామెత</span>
          <h2 class="tbt-proverb"><a href="<?php echo esc_url($url); ?>"><?php echo esc_html(get_the_title($p)); ?></a></h2>
          <div class="tbt-row">
            <a class="tbt-btn tbt-btn-primary" href="<?php echo esc_url(tbt_wa(get_the_title($p), $url)); ?>" target="_blank" rel="noopener nofollow"><?php echo tbt_icon('whatsapp', 18); ?>వాట్సాప్‌లో పంపండి</a>
            <a class="tbt-btn tbt-btn-soft" href="<?php echo esc_url(home_url('/?tb_random=1&tb_cat=samethalu')); ?>" rel="nofollow"><?php echo tbt_icon('shuffle', 18); ?>మరో సామెత</a>
          </div>
        <?php endif; ?>

        <form class="tbt-search" role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>">
          <?php echo tbt_icon('search'); ?>
          <label class="tbt-sr" for="tbt-q">వెతకండి</label>
          <input id="tbt-q" type="search" name="s" placeholder="సామెత, పద్యం, కథ, మహనీయుల పేరు…">
          <button class="tbt-btn tbt-btn-ink" type="submit">వెతుకు</button>
        </form>
        <p class="tbt-try">ఉదా:
          <?php foreach (array('వేమన', 'సుమతీ', 'పంచతంత్రం', 'గురజాడ') as $q) : ?>
            <a class="tbt-chip" href="<?php echo esc_url(home_url('/?s=' . rawurlencode($q))); ?>"><?php echo esc_html($q); ?></a>
          <?php endforeach; ?>
        </p>
      </div>

      <?php if ($lead) : ?>
        <div class="tbt-hero-side">
          <?php if ($lead['img']) : ?>
            <?php $sz = $lead['size']; // never wider than 1.5x its real size: small photos stay sharp ?>
            <figure class="tbt-lead-fig">
              <img class="tbt-lead-img" src="<?php echo esc_url($lead['img']); ?>" alt="" fetchpriority="high"
                <?php if ($sz) : ?>width="<?php echo (int) $sz['w']; ?>" height="<?php echo (int) $sz['h']; ?>" style="width:min(100%,<?php echo (int) round($sz['w'] * 1.5); ?>px)"<?php endif; ?>>
            </figure>
          <?php endif; ?>
          <?php if ($d['proverb']) : $p = $d['proverb']; $url = get_permalink($p); ?>
            <div class="tbt-card tbt-pad tbt-mini-proverb">
              <span class="tbt-kicker">నేటి సామెత</span>
              <a class="tbt-card-title" href="<?php echo esc_url($url); ?>"><?php echo esc_html(get_the_title($p)); ?></a>
              <a class="tbt-more" href="<?php echo esc_url(tbt_wa(get_the_title($p), $url)); ?>" target="_blank" rel="noopener nofollow"><?php echo tbt_icon('whatsapp', 16); ?> వాట్సాప్‌లో పంపండి</a>
            </div>
          <?php endif; ?>
          <?php if (!$lead['img']) { tbt_poem_card($d['poem']); } // no picture: the poem fills the side ?>
        </div>
      <?php else : ?>
        <?php tbt_poem_card($d['poem']); ?>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($d['occasion']) : list($o, $upcoming) = $d['occasion']; ?>
    <div class="tbt-wrap">
      <section class="tbt-occasion">
        <div class="tbt-dots" aria-hidden="true"></div>
        <div>
          <strong class="tbt-serif"><?php echo esc_html($upcoming ? tb_home_te_md($o[0]) . ' నుండి: ' . $o[2] : $o[2]); ?></strong>
          <p><?php echo esc_html($o[3]); ?></p>
        </div>
        <a class="tbt-btn tbt-btn-primary" href="<?php echo esc_url(home_url($o[4])); ?>"><?php echo esc_html($o[5]); ?></a>
      </section>
    </div>
  <?php endif; ?>

  <!-- more for today -->
  <section class="tbt-wrap tbt-section" aria-label="నేటి విశేషాలు">
    <div class="tbt-cards3">
      <?php if ($lead && $lead['img'] && $d['poem']) : $p = $d['poem']; ?>
        <a class="tbt-card tbt-pad" href="<?php echo esc_url(get_permalink($p)); ?>">
          <span class="tbt-kicker">నేటి పద్యం</span>
          <span class="tbt-verse tbt-verse-s"><?php echo nl2br(esc_html(tb_home_poem_lines($p, 4))); ?></span>
          <span class="tbt-more">పూర్తిగా చదవండి →</span>
        </a>
      <?php endif; ?>
      <?php if ($d['idiom']) : $p = $d['idiom']; ?>
        <a class="tbt-card tbt-pad" href="<?php echo esc_url(get_permalink($p)); ?>">
          <span class="tbt-kicker">నేటి జాతీయం</span>
          <strong class="tbt-card-title"><?php echo esc_html(get_the_title($p)); ?></strong>
          <span class="tbt-card-text"><?php echo esc_html(tb_home_snippet($p, 120)); ?></span>
          <span class="tbt-more">మొత్తం చదవండి →</span>
        </a>
      <?php endif; ?>
      <?php if ($d['otd']) : ?>
        <div class="tbt-card tbt-pad">
          <span class="tbt-kicker">ఈ రోజు, గతంలో</span>
          <ul class="tbt-otd">
            <?php foreach ($d['otd'] as $p) : ?>
              <li><a href="<?php echo esc_url(get_permalink($p)); ?>"><b><?php echo esc_html(get_the_date('Y', $p)); ?></b><span><?php echo esc_html(get_the_title($p)); ?></span></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      <?php if ($d['spot']) : $s = $d['spot']; ?>
        <a class="tbt-card tbt-pad tbt-spot" href="<?php echo esc_url(home_url('/?s=' . rawurlencode($s[1]))); ?>">
          <img src="<?php echo esc_url(tb_home_pimg($s[0])); ?>" alt="" width="72" height="72" loading="lazy">
          <span>
            <span class="tbt-kicker">నేటి మహనీయులు</span>
            <strong class="tbt-card-title"><?php echo esc_html($s[1]); ?></strong>
            <?php if (!empty($s[2])) : ?><span class="tbt-meta"><?php echo esc_html($s[2]); ?></span><?php endif; ?>
            <span class="tbt-card-text"><?php echo esc_html($s[3]); ?></span>
            <span class="tbt-more">సంబంధిత రచనలు →</span>
          </span>
        </a>
      <?php endif; ?>
    </div>
  </section>

  <!-- the community -->
  <?php $side = tbt_home_side_card(); ?>
  <section class="tbt-wrap tbt-section tbt-now<?php echo $side === '' ? ' tbt-now-solo' : ''; ?>">
    <div class="tbt-now-main">
      <div class="tbt-head">
        <h2>ఇప్పుడు తెలుగుబిడ్డలో</h2>
        <span class="tbt-meta">సభ్యుల తాజా రచనలు, వ్యాఖ్యలు</span>
      </div>
      <?php if ($d['feed']) : ?>
        <div class="tbt-feed">
          <?php foreach ($d['feed'] as $it) : $who = $it['who'] !== '' ? $it['who'] : 'అతిథి'; ?>
            <article class="tbt-feed-item">
              <span class="tbt-av" style="--h:<?php echo (int) tb_home_avatar_hue($who); ?>" aria-hidden="true"><?php echo esc_html(tbt_initial($who)); ?></span>
              <div class="tbt-feed-body">
                <div class="tbt-meta">
                  <b><?php echo esc_html($who); ?></b>
                  <span><?php echo $it['kind'] === 'post' ? 'కొత్త రచన' : 'వ్యాఖ్యానించారు'; ?></span>
                  <?php if ($it['cat'] !== '') : ?><span class="tbt-badge"><?php echo esc_html($it['cat']); ?></span><?php endif; ?>
                  <time datetime="<?php echo esc_attr(gmdate('c', $it['time'])); ?>" data-rel><?php echo esc_html(tb_home_te_short_date($it['time'] + $offset)); ?></time>
                </div>
                <a class="tbt-feed-title" href="<?php echo esc_url($it['link']); ?>"><?php echo $it['kind'] === 'comment' ? '↳ ' : ''; ?><?php echo esc_html($it['title']); ?></a>
                <?php if ($it['text'] !== '' && $it['text'] !== $it['title']) : ?><p><?php echo esc_html($it['text']); ?></p><?php endif; ?>
              </div>
              <?php if ($it['img'] !== '') : ?>
                <a class="tbt-feed-thumb" href="<?php echo esc_url($it['link']); ?>" tabindex="-1" aria-hidden="true"><img src="<?php echo esc_url(tb_img($it['img'], 240)); ?>" alt="" loading="lazy"></a>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else : ?>
        <div class="tbt-empty">
          <div class="tbt-dots" aria-hidden="true"></div>
          <strong class="tbt-serif">ఇక్కడ సభ్యుల తాజా రచనలు, వ్యాఖ్యలు కనిపిస్తాయి</strong>
          <p>మీకు తెలిసిన సామెత, పద్యం, జాతీయం లేదా ముగ్గు ఫొటో పంపండి. మొదటివారు మీరే కండి!</p>
          <a class="tbt-btn tbt-btn-primary" href="<?php echo esc_url($submit); ?>"><?php echo tbt_icon('pen', 18); ?>రచన అందించండి</a>
        </div>
      <?php endif; ?>
    </div>
    <?php if ($side !== '') : ?><aside class="tbt-now-side"><?php echo $side; // built from escaped parts ?></aside><?php endif; ?>
  </section>

  <?php if ($d['liked']) : ?>
    <section class="tbt-wrap tbt-section">
      <div class="tbt-head"><h2>పాఠకులు మెచ్చినవి</h2></div>
      <div class="tbt-liked">
        <?php foreach ($d['liked'] as $p) : $c = tb_home_post_cat($p); ?>
          <a class="tbt-card tbt-pad" href="<?php echo esc_url(get_permalink($p)); ?>">
            <?php if ($c) : ?><span class="tbt-badge"><?php echo esc_html($c->name); ?></span><?php endif; ?>
            <strong class="tbt-card-title"><?php echo esc_html(get_the_title($p)); ?></strong>
            <span class="tbt-likes"><?php echo tbt_icon('heart', 16); ?><?php echo esc_html(number_format_i18n((int) get_post_meta($p->ID, '_tb_likes', true))); ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- the collection -->
  <?php if ($d['cats']) : ?>
    <section class="tbt-wrap tbt-section">
      <div class="tbt-head">
        <h2>విభాగాలు</h2>
        <span class="tbt-meta"><?php echo esc_html(tb_home_collection_line()); ?></span>
      </div>
      <div class="tbt-cats">
        <?php foreach ($d['cats'] as $c) : $t = $c['term']; list($tint, $ink, $ini) = tbt_cat_style($t->slug); ?>
          <div class="tbt-card tbt-cat">
            <a class="tbt-cat-head" href="<?php echo esc_url(get_term_link($t)); ?>">
              <span class="tbt-cat-ini" style="background:var(--<?php echo esc_attr($tint); ?>);color:var(--<?php echo esc_attr($ink); ?>)" aria-hidden="true"><?php echo esc_html($ini); ?></span>
              <span><b><?php echo esc_html($t->name); ?></b><span class="tbt-meta"><?php echo esc_html(number_format_i18n($t->count)); ?></span></span>
            </a>
            <?php if ($c['pick']) : ?>
              <a class="tbt-cat-pick" href="<?php echo esc_url(get_permalink($c['pick'])); ?>"><?php echo esc_html(get_the_title($c['pick'])); ?></a>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- kids -->
  <section class="tbt-wrap tbt-section">
    <div class="tbt-kids">
      <div class="tbt-dots" aria-hidden="true"></div>
      <div class="tbt-kids-in">
        <div class="tbt-kids-text">
          <span class="tbt-kicker">పిల్లల కోసం</span>
          <h2>చదవండి, వినండి, తెలుగు నేర్చుకోండి</h2>
          <p>చిన్న చిన్న తెలుగు కథలు, స్థాయిల వారీగా. అక్షరాలు, గుణింతాలు, ఒత్తులు: నొక్కితే పలుకుతాయి.</p>
          <div class="tbt-letters">
            <?php foreach (array(array('అ', 'అమ్మ', 'red'), array('ఆ', 'ఆవు', 'sky'), array('ఇ', 'ఇల్లు', 'leaf'), array('క', 'కప్ప', 'plum')) as $l) : ?>
              <a href="<?php echo esc_url($kids); ?>"><b style="color:var(--<?php echo esc_attr($l[2]); ?>)"><?php echo esc_html($l[0]); ?></b><span><?php echo esc_html($l[1]); ?></span></a>
            <?php endforeach; ?>
          </div>
          <a class="tbt-btn tbt-btn-primary" href="<?php echo esc_url($kids); ?>">పిల్లల విభాగం చూడండి</a>
        </div>
        <?php if ($d['stories']) : ?>
          <div class="tbt-stories">
            <?php foreach ($d['stories'] as $p) :
                $lv = function_exists('tb_kids_level') ? tb_kids_level($p) : 0;
                $mn = function_exists('tb_kids_minutes') ? tb_kids_minutes($p) : 0;
                $tone = array(1 => 'leaf', 2 => 'sky', 3 => 'plum');
                $tone = isset($tone[$lv]) ? $tone[$lv] : 'gold'; ?>
              <a class="tbt-card tbt-story" href="<?php echo esc_url(get_permalink($p)); ?>">
                <span class="tbt-lv" style="background:var(--<?php echo esc_attr($tone); ?>-tint);color:var(--<?php echo esc_attr($tone); ?>)"><?php echo $lv ? 'స్థా ' . (int) $lv : 'కథ'; ?></span>
                <span><b><?php echo esc_html(get_the_title($p)); ?></b><?php if ($mn) : ?><span class="tbt-meta"><?php echo (int) $mn; ?> నిమిషాల కథ</span><?php endif; ?></span>
                <?php echo tbt_icon('play', 22); ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($d['gallery']) : $mterm = get_term_by('slug', 'muggulu', 'category'); ?>
    <section class="tbt-wrap tbt-section">
      <div class="tbt-head">
        <h2>ముగ్గుల చిత్రమాలిక</h2>
        <?php if ($mterm) : ?><a class="tbt-more" href="<?php echo esc_url(get_term_link($mterm)); ?>"><?php echo esc_html(number_format_i18n($mterm->count)); ?> ముగ్గులు చూడండి →</a><?php endif; ?>
      </div>
      <div class="tbt-gallery">
        <?php foreach ($d['gallery'] as $g) : ?>
          <a href="<?php echo esc_url($g['link']); ?>"><img src="<?php echo esc_url(tb_img($g['img'], 480)); ?>" alt="<?php echo esc_attr($g['title']); ?>" loading="lazy"></a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- write for us -->
  <section class="tbt-wrap tbt-section">
    <div class="tbt-band">
      <div>
        <h2>మీకు తెలిసిన సామెత ఇక్కడ లేదా?</h2>
        <p><?php echo esc_html(tbt_has_plugin() ? tb_home_collection_line() : ''); ?>: మీ రచనతో ఈ సేకరణ మరింత పెరుగుతుంది.</p>
      </div>
      <div class="tbt-row">
        <?php if (current_user_can('edit_posts')) : ?>
          <a class="tbt-btn tbt-btn-gold" href="<?php echo esc_url(admin_url('post-new.php')); ?>">కొత్త రచన రాయండి</a>
        <?php elseif (!is_user_logged_in() && get_option('users_can_register')) : ?>
          <a class="tbt-btn tbt-btn-gold" href="<?php echo esc_url(wp_registration_url()); ?>">ఖాతా తెరవండి</a>
          <a class="tbt-btn tbt-btn-line" href="<?php echo esc_url($submit); ?>">ఖాతా లేకుండా పంపండి</a>
        <?php else : ?>
          <a class="tbt-btn tbt-btn-gold" href="<?php echo esc_url($submit); ?>">రచన అందించండి</a>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <?php if ($d['top']) : ?>
    <section class="tbt-wrap tbt-section">
      <div class="tbt-head">
        <h2>మా సభ్యులు</h2>
        <a class="tbt-more" href="<?php echo esc_url(home_url('/contributors-telugubidda/')); ?>">అందరినీ చూడండి →</a>
      </div>
      <div class="tbt-people">
        <?php foreach ($d['top'] as $c) : ?>
          <div class="tbt-card tbt-person">
            <span class="tbt-av" style="--h:<?php echo (int) tb_home_avatar_hue($c->name); ?>" aria-hidden="true"><?php echo esc_html(tbt_initial($c->name)); ?></span>
            <b><?php echo esc_html($c->name); ?></b>
            <span class="tbt-meta"><?php echo esc_html(number_format_i18n($c->cnt)); ?> రచనలు</span>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</main>
<?php
get_footer();
