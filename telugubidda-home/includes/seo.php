<?php
/**
 * Search engines and AI search: say the site is in Telugu, and keep thin or private pages out
 * of the index.
 *
 * 1. Language. The WordPress site language stays English (so the dashboard stays English), but
 *    every public page says it is Telugu: <html lang="te">, og:locale te_IN, and inLanguage "te"
 *    in Yoast's structured data.
 * 2. Sitemap cleanup, by fixing three of Yoast's own settings (so its sitemap, robots tags and
 *    redirects all follow them, and they can't be switched back by accident in Yoast's screens):
 *      - tag pages: not indexed, not in the sitemap (335 tags, nearly all with one post);
 *      - author pages: switched off and redirected home (one author address was built from an
 *        email address; member accounts don't belong in search results either).
 *    Contributors stay credited on every post ("అందించినవారు") and on the మా సభ్యులు page.
 * 3. Author addresses no longer leak through ?author=N, the public users list, embed data, or the
 *    author's Gravatar picture in structured data.
 */

if (!defined('ABSPATH')) {
    exit;
}

/** A public page (not the dashboard, login or sign-up screens). */
function tb_seo_public() {
    return !is_admin() && (!isset($GLOBALS['pagenow']) || $GLOBALS['pagenow'] !== 'wp-login.php');
}

/* ------------------------------------------------------------ 1. language */

add_filter('language_attributes', function ($attrs) {
    return tb_seo_public() ? preg_replace('/lang="[^"]*"/', 'lang="te"', $attrs) : $attrs;
}, 20);

add_filter('wpseo_locale', function ($locale) {
    return tb_seo_public() ? 'te_IN' : $locale;
});

/** Yoast's structured data: every inLanguage says Telugu; author entries keep only their name. */
add_filter('wpseo_schema_graph', function ($graph) {
    $walk = function ($node) use (&$walk) {
        if (!is_array($node)) {
            return $node;
        }
        $type = isset($node['@type']) ? (array) $node['@type'] : array();
        if (in_array('Person', $type, true)) {
            unset($node['image'], $node['url'], $node['sameAs']); // the Gravatar address comes from the account email
        }
        foreach ($node as $k => $v) {
            if ($k === 'inLanguage' && is_string($v)) {
                $node[$k] = 'te';
            } elseif (is_array($v)) {
                $node[$k] = $walk($v);
            }
        }
        return $node;
    };
    return $walk($graph);
}, 20);

/* ------------------------------------------------------------ 2. sitemap cleanup (Yoast's settings, fixed) */

add_filter('option_wpseo_titles', function ($o) {
    if (!is_array($o)) {
        return $o;
    }
    $o['noindex-tax-post_tag'] = true; // tags: noindex, and Yoast leaves them out of the sitemap
    $o['disable-author']       = true; // author archives off: Yoast redirects them home, no author sitemap
    $o['noindex-author-wpseo'] = true;
    return $o;
});

/* ------------------------------------------------------------ 3. author addresses don't leak */

// /?author=N would redirect to /author/<slug>/ and so reveal the slug: send it home first.
add_action('template_redirect', function () {
    if (is_author() || (isset($_GET['author']) && !is_admin())) {
        wp_safe_redirect(home_url('/'), 301);
        exit;
    }
}, 0);

// The public list of user accounts (the block editor, logged in, still gets it).
add_filter('rest_endpoints', function ($endpoints) {
    if (!is_user_logged_in()) {
        unset($endpoints['/wp/v2/users'], $endpoints['/wp/v2/users/(?P<id>[\d]+)']);
    }
    return $endpoints;
});

// Embeds of our posts on other sites: the site's name instead of the author account.
add_filter('oembed_response_data', function ($data) {
    $data['author_name'] = get_bloginfo('name');
    $data['author_url']  = home_url('/');
    return $data;
});
