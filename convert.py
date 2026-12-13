#!/usr/bin/env python3
"""
Convert the telugubidda.in Drupal 7 dump into a WordPress WXR import file.

Reads:  i2732327_drup6.sql   (Drupal 7 phpMyAdmin dump)
Writes: telugubidda.wxr      (WordPress eXtended RSS, import via Tools > Import)
        redirects.htaccess   (301s from old Drupal URLs to new WordPress ones)

Images/audio are rewritten to /wp-content/uploads/telugubidda/... and must be
uploaded there from the ./files directory before importing.
"""

import html
import os
import re
import sys
from collections import defaultdict
from datetime import datetime, timezone
from xml.sax.saxutils import escape

DUMP = sys.argv[1] if len(sys.argv) > 1 else "/Users/gurram/code/i2732327_drup6.sql"
SITE_URL = "https://telugubidda.in"
UPLOAD_BASE = "/wp-content/uploads/telugubidda"
OUT_WXR = "telugubidda.wxr"
OUT_REDIR = "redirects.htaccess"

# ---------------------------------------------------------------- SQL parsing

def parse_inserts(sql, table):
    """Yield each row of `table` as a list of Python values."""
    rows = []
    for m in re.finditer(r"INSERT INTO `%s` \((.*?)\) VALUES\s*" % re.escape(table), sql):
        cols = [c.strip(" `") for c in m.group(1).split(",")]
        i = m.end()
        while i < len(sql):
            while i < len(sql) and sql[i] in " \r\n\t":
                i += 1
            if i >= len(sql) or sql[i] != "(":
                break
            i += 1
            vals, buf, in_str = [], [], False
            while i < len(sql):
                c = sql[i]
                if in_str:
                    if c == "\\":
                        nxt = sql[i + 1]
                        buf.append({"n": "\n", "r": "\r", "t": "\t", "0": "\0",
                                    "'": "'", '"': '"', "\\": "\\", "Z": "\x1a"}.get(nxt, nxt))
                        i += 2
                        continue
                    if c == "'":
                        if sql[i + 1] == "'":      # '' escape
                            buf.append("'")
                            i += 2
                            continue
                        in_str = False
                        i += 1
                        continue
                    buf.append(c)
                    i += 1
                    continue
                if c == "'":
                    in_str = True
                    i += 1
                    continue
                if c in ",)":
                    raw = "".join(buf)
                    vals.append(raw)
                    buf = []
                    i += 1
                    if c == ")":
                        break
                    continue
                buf.append(c)
                i += 1
            rows.append(dict(zip(cols, [v.strip() if isinstance(v, str) else v for v in vals])))
            while i < len(sql) and sql[i] in " \r\n\t":
                i += 1
            if i < len(sql) and sql[i] == ",":
                i += 1
                continue
            break
    return rows


def val(row, key, default=""):
    v = row.get(key, default)
    if v is None or v == "NULL":
        return default
    return v


def num(row, key, default=0):
    try:
        return int(val(row, key, default))
    except (TypeError, ValueError):
        return default


# ---------------------------------------------------------------- load tables

print("Reading dump ...")
sql = open(DUMP, encoding="utf-8", errors="replace").read()

nodes = parse_inserts(sql, "node")
aliases = parse_inserts(sql, "url_alias")
files = {r["fid"]: r for r in parse_inserts(sql, "file_managed")}
terms = {r["tid"]: r for r in parse_inserts(sql, "taxonomy_term_data")}
vocabs = {r["vid"]: r for r in parse_inserts(sql, "taxonomy_vocabulary")}
users = {r["uid"]: r for r in parse_inserts(sql, "users")}
node_types = {r["type"]: r for r in parse_inserts(sql, "node_type")}

print(f"  nodes={len(nodes)} aliases={len(aliases)} files={len(files)} terms={len(terms)}")


def field(name):
    """Load a field_data_* table indexed by entity_id -> [rows] (delta order)."""
    out = defaultdict(list)
    for r in parse_inserts(sql, "field_data_" + name):
        if r.get("entity_type") != "node" or val(r, "deleted") != "0":
            continue
        out[r["entity_id"]].append(r)
    for k in out:
        out[k].sort(key=lambda r: num(r, "delta"))
    return out


BODY = field("body")
THATH = field("field_thathparyamu")            # padyam meaning
VIVARANA = field("field_vyasam_vivarana")      # essay body
MUGGU_EXPL = field("field_muggu_explanation")
MUGGU_PHOTO = field("field_muggu_photo")
IMAGE = field("field_image")
SLIDER_IMG = field("field_slider_image")
SONG_FILE = field("field_song_mp3_file")
SONG_INFO = field("field_songs_information")
TIMELINE_DATE = field("field_date_timeline")
SRC_CONTENT = field("field_content_source")
SRC_VYASAM = field("field_vyasam_source")
SRC_SAMETHA = field("field_sametha_source")

TAG_FIELDS = ["field_tags", "field_padyalu_tags", "field_tag_sametha", "field_tag_vyasam",
              "field_kavitha_tags", "field_padyam_category", "field_vyasam_category"]
TAGS = {name: field(name) for name in TAG_FIELDS}

# ------------------------------------------------------------- content typing

# Drupal content type -> (WordPress category name, category slug)
TYPE_CATEGORY = {
    "telugu_samethalu": ("సామెతలు", "samethalu"),
    "telugu_padyalu":   ("తెలుగు పద్యాలు", "padyalu"),
    "jatheeyalu":       ("జాతీయాలు", "jatheeyalu"),
    "timeline":         ("చరిత్రలో ఈరోజు", "charitralo-eeroju"),
    "vyasam":           ("వ్యాసాలు", "vyasalu"),
    "muggulu":          ("ముగ్గులు", "muggulu"),
    "kavithalu":        ("కవితలు", "kavithalu"),
    "article":          ("వ్యాసాలు", "vyasalu"),
    "song":             ("పాటలు", "patalu"),
    "page":             ("Pages", "pages"),
    "featured_item":    ("Featured", "featured"),
    "slider":           ("Slider", "slider"),
}
# imported as drafts rather than published (homepage slideshow, not real articles)
DRAFT_TYPES = {"slider"}
# Drupal types that become WordPress Pages instead of posts
PAGE_TYPES = {"page"}

# ---------------------------------------------------------------- URL aliases

alias_by_source = {}
for a in aliases:
    alias_by_source.setdefault(val(a, "source"), val(a, "alias"))


def slug_for(nid, title):
    alias = alias_by_source.get("node/%s" % nid)
    if alias:
        return alias.rstrip("/").split("/")[-1]
    return (slugify(title) or "node-%s" % nid)[:190]


# ------------------------------------------------------------- media rewiring

def enc_path(p):
    """Percent-encode a media path so spaces / punctuation survive as a URL.

    Unquotes first: source markup sometimes already contains %20, and encoding
    that again would produce %2520.
    """
    from urllib.parse import quote, unquote
    return "/".join(quote(unquote(seg), safe="") for seg in p.split("/"))


def file_url(fid):
    f = files.get(str(fid))
    if not f:
        return None
    return UPLOAD_BASE + "/" + enc_path(val(f, "uri").replace("public://", ""))


def rewrite_media(text):
    """Point Drupal file references at the new WordPress uploads directory."""
    if not text:
        return ""

    def sub(m):
        return UPLOAD_BASE + "/" + enc_path(html.unescape(m.group(1)))

    # rewrite the whole reference including the filename so it gets encoded.
    # [ and ] are excluded so stray BBCode ([/img]) isn't swallowed into the path.
    text = re.sub(
        r'(?:https?://(?:www\.)?telugubidda\.in)?/?sites/default/files/([^"\'\s>)\[\]]+)',
        sub, text)
    return text


def bbcode_to_html(text):
    """Two legacy posts still carry BBCode that Drupal's filter used to render."""
    if "[" not in text:
        return text
    text = re.sub(r'\[img\]([^\[\]]+)\[/img\]', r'<img src="\1" />', text, flags=re.I)
    text = re.sub(r'\[b\](.*?)\[/b\]', r"<strong>\1</strong>", text, flags=re.I | re.S)
    text = re.sub(r'\[i\](.*?)\[/i\]', r"<em>\1</em>", text, flags=re.I | re.S)
    text = re.sub(r'\[u\](.*?)\[/u\]', r"<u>\1</u>", text, flags=re.I | re.S)
    text = re.sub(r'\[color=\s*([#\w]+)\](.*?)\[/color\]',
                  r'<span style="color:\1">\2</span>', text, flags=re.I | re.S)
    text = re.sub(r'\[size=\s*(\w+)\](.*?)\[/size\]',
                  r'<span style="font-size:\1">\2</span>', text, flags=re.I | re.S)
    text = re.sub(r'\[url=([^\]]+)\](.*?)\[/url\]', r'<a href="\1">\2</a>',
                  text, flags=re.I | re.S)
    # drop any unmatched/oprhaned BBCode tags left over
    return re.sub(r'\[/?(?:size|color|b|i|u|img|url)[^\]]*\]', "", text, flags=re.I)


def img_tag(fid, alt="", title=""):
    u = file_url(fid)
    if not u:
        return ""
    a = escape(alt or title or "", {'"': "&quot;"})
    return '<p><img src="%s" alt="%s" class="tb-image" /></p>\n' % (u, a)


def audio_tag(fid):
    u = file_url(fid)
    if not u:
        return ""
    f = files.get(str(fid))
    name = escape(val(f, "filename")) if f else ""
    return '<p><strong>%s</strong><br />[audio src="%s"]</p>\n' % (name, u)


# --------------------------------------------------------- content assembly

def section(heading, body_html):
    if not body_html or not body_html.strip():
        return ""
    return "<h3>%s</h3>\n%s\n" % (heading, body_html)


def build_content(n):
    nid, t = n["nid"], n["type"]
    parts = []

    # leading media for image-first content types
    for row in MUGGU_PHOTO.get(nid, []):
        parts.append(img_tag(val(row, "field_muggu_photo_fid"),
                             val(row, "field_muggu_photo_alt"),
                             val(row, "field_muggu_photo_title")))
    for row in IMAGE.get(nid, []):
        parts.append(img_tag(val(row, "field_image_fid"),
                             val(row, "field_image_alt"),
                             val(row, "field_image_title")))
    for row in SLIDER_IMG.get(nid, []):
        parts.append(img_tag(val(row, "field_slider_image_fid"),
                             val(row, "field_slider_image_alt"),
                             val(row, "field_slider_image_title")))
    for row in SONG_FILE.get(nid, []):
        parts.append(audio_tag(val(row, "field_song_mp3_file_fid")))

    # main body
    for row in BODY.get(nid, []):
        parts.append(val(row, "body_value"))
    for row in VIVARANA.get(nid, []):
        parts.append(val(row, "field_vyasam_vivarana_value"))
    for row in SONG_INFO.get(nid, []):
        parts.append(val(row, "field_songs_information_value"))
    for row in MUGGU_EXPL.get(nid, []):
        parts.append(section("వివరణ", val(row, "field_muggu_explanation_value")))

    # padyam meaning
    for row in THATH.get(nid, []):
        v = val(row, "field_thathparyamu_value")
        if v:
            parts.append(section("తాత్పర్యము", "<p>%s</p>" % escape(v)
                                 if "<" not in v else v))

    # "on this day" date
    for row in TIMELINE_DATE.get(nid, []):
        d = val(row, "field_date_timeline_value")
        if d:
            parts.append('<p class="tb-date"><em>%s</em></p>' % escape(d.split(" ")[0]))

    # attribution
    srcs = []
    for store, key in ((SRC_CONTENT, "field_content_source_value"),
                       (SRC_VYASAM, "field_vyasam_source_value"),
                       (SRC_SAMETHA, "field_sametha_source_value")):
        for row in store.get(nid, []):
            v = val(row, key)
            if v:
                srcs.append(v)
    if srcs:
        parts.append('<p class="tb-source"><em>మూలం: %s</em></p>'
                     % escape(", ".join(dict.fromkeys(srcs))))

    body = "\n".join(p for p in parts if p and p.strip())
    return bbcode_to_html(rewrite_media(body))


def tags_for(nid):
    """Return [(term_name, tid)] for every taxonomy reference on this node."""
    out = []
    for store in TAGS.values():
        for row in store.get(nid, []):
            tid = next((v for k, v in row.items() if k.endswith("_tid")), None)
            term = terms.get(str(tid))
            if term:
                name = val(term, "name").strip()
                if name:
                    out.append((name, str(tid)))
    seen, uniq = set(), []
    for name, tid in out:
        if name not in seen:
            seen.add(name)
            uniq.append((name, tid))
    return uniq


# ------------------------------------------------------------------ WXR build

def cdata(s):
    return "<![CDATA[%s]]>" % (s or "").replace("]]>", "]]&gt;")


def rfc(ts):
    return datetime.fromtimestamp(int(ts or 0), timezone.utc).strftime("%a, %d %b %Y %H:%M:%S +0000")


def mysqldate(ts):
    return datetime.fromtimestamp(int(ts or 0), timezone.utc).strftime("%Y-%m-%d %H:%M:%S")


import unicodedata

# Drupal's own taxonomy slugs (tags/<slug>) — reuse them so tag URLs keep ranking
TERM_ALIAS = {}
for a in aliases:
    m = re.match(r"taxonomy/term/(\d+)$", val(a, "source"))
    if m:
        al = val(a, "alias")
        TERM_ALIAS.setdefault(m.group(1), al.split("/", 1)[1] if "/" in al else al)


def slugify(s):
    """Slug that keeps Telugu combining marks.

    `\\w` excludes Unicode Mn/Mc marks, so a plain \\w-based slug turns
    'ఆంధ్ర ప్రదేశ్' into 'ఆ-ధ-ర-ర-ష-ట-ర'. Keep letters, marks and numbers.
    """
    out = []
    for ch in s.strip():
        if unicodedata.category(ch)[0] in "LMN":
            out.append(ch)
        else:
            out.append("-")
    return re.sub(r"-+", "-", "".join(out)).strip("-").lower() or "term"


def term_slug(tid, name):
    return TERM_ALIAS.get(str(tid)) or slugify(name)


authors = {}
for uid, u in users.items():
    if uid != "0" and val(u, "name"):
        authors[uid] = val(u, "name")
DEFAULT_AUTHOR = authors.get("1", "admin")

items, redirects = [], []
used_slugs = set()
all_tags, all_cats = {}, {}

skipped = defaultdict(int)
post_id = 1000

for n in sorted(nodes, key=lambda r: num(r, "nid")):
    t = val(n, "type")
    if t not in TYPE_CATEGORY:
        skipped[t] += 1
        continue

    nid = n["nid"]
    title = val(n, "title").strip()
    content = build_content(n)

    # samethalu carry their content in the title; keep the proverb in the body too
    if not content.strip() and t == "telugu_samethalu":
        content = "<p>%s</p>" % escape(title)
    if not content.strip() and not title:
        skipped[t + " (empty)"] += 1
        continue

    slug = slug_for(nid, title)
    base, k = slug, 2
    while slug in used_slugs:
        slug = "%s-%d" % (base, k)
        k += 1
    used_slugs.add(slug)

    cat_name, cat_slug = TYPE_CATEGORY[t]
    all_cats[cat_slug] = cat_name
    tag_list = tags_for(nid)
    for name, tid in tag_list:
        all_tags.setdefault(term_slug(tid, name), name)

    published = val(n, "status") == "1" and t not in DRAFT_TYPES
    post_type = "page" if t in PAGE_TYPES else "post"
    created = num(n, "created")
    post_id += 1

    terms_xml = ['<category domain="category" nicename="%s">%s</category>'
                 % (escape(cat_slug), cdata(cat_name))]
    for name, tid in tag_list:
        terms_xml.append('<category domain="post_tag" nicename="%s">%s</category>'
                         % (escape(term_slug(tid, name)), cdata(name)))

    items.append("""	<item>
		<title>{title}</title>
		<link>{site}/{slug}</link>
		<pubDate>{pub}</pubDate>
		<dc:creator>{author}</dc:creator>
		<guid isPermaLink="false">{site}/?p={pid}</guid>
		<description></description>
		<content:encoded>{content}</content:encoded>
		<excerpt:encoded></excerpt:encoded>
		<wp:post_id>{pid}</wp:post_id>
		<wp:post_date>{pdate}</wp:post_date>
		<wp:post_date_gmt>{pdate}</wp:post_date_gmt>
		<wp:comment_status>closed</wp:comment_status>
		<wp:ping_status>closed</wp:ping_status>
		<wp:post_name>{slug}</wp:post_name>
		<wp:status>{status}</wp:status>
		<wp:post_parent>0</wp:post_parent>
		<wp:menu_order>0</wp:menu_order>
		<wp:post_type>{ptype}</wp:post_type>
		<wp:post_password></wp:post_password>
		<wp:is_sticky>{sticky}</wp:is_sticky>
		{terms}
		<wp:postmeta>
			<wp:meta_key>_drupal_nid</wp:meta_key>
			<wp:meta_value>{nid}</wp:meta_value>
		</wp:postmeta>
	</item>""".format(
        title=cdata(title), site=SITE_URL, slug=escape(slug), pub=rfc(created),
        author=cdata(authors.get(val(n, "uid"), DEFAULT_AUTHOR)), pid=post_id,
        content=cdata(content), pdate=mysqldate(created),
        status="publish" if published else "draft", ptype=post_type,
        sticky=val(n, "sticky", "0"),
        terms="\n\t\t".join(terms_xml), nid=nid))

    # redirects: every old alias and the raw node path -> new permalink
    new_path = "/%s/" % slug
    old = alias_by_source.get("node/%s" % nid)
    if old and old.strip("/") != slug:
        redirects.append((old, new_path))
    redirects.append(("node/%s" % nid, new_path))

cats_xml = "\n".join(
    '	<wp:category><wp:term_id>%d</wp:term_id><wp:category_nicename>%s</wp:category_nicename>'
    '<wp:category_parent></wp:category_parent><wp:cat_name>%s</wp:cat_name></wp:category>'
    % (i + 2, escape(s), cdata(n)) for i, (s, n) in enumerate(sorted(all_cats.items())))
tags_xml = "\n".join(
    '	<wp:tag><wp:term_id>%d</wp:term_id><wp:tag_slug>%s</wp:tag_slug><wp:tag_name>%s</wp:tag_name></wp:tag>'
    % (i + 500, escape(s), cdata(n)) for i, (s, n) in enumerate(sorted(all_tags.items())))
authors_xml = "\n".join(
    '	<wp:author><wp:author_id>%s</wp:author_id><wp:author_login>%s</wp:author_login>'
    '<wp:author_email>%s</wp:author_email><wp:author_display_name>%s</wp:author_display_name>'
    '</wp:author>' % (uid, cdata(name), escape(val(users[uid], "mail") or
                      "%s@telugubidda.in" % name), cdata(name))
    for uid, name in authors.items())

wxr = """<?xml version="1.0" encoding="UTF-8" ?>
<rss version="2.0"
	xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"
	xmlns:content="http://purl.org/rss/1.0/modules/content/"
	xmlns:wfw="http://wellformedweb.org/CommentAPI/"
	xmlns:dc="http://purl.org/dc/elements/1.1/"
	xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
	<title>Telugu Bidda</title>
	<link>{site}</link>
	<description>తెలుగు సామెతలు, పద్యాలు, జాతీయాలు, వ్యాసాలు</description>
	<pubDate>{now}</pubDate>
	<language>te</language>
	<wp:wxr_version>1.2</wp:wxr_version>
	<wp:base_site_url>{site}</wp:base_site_url>
	<wp:base_blog_url>{site}</wp:base_blog_url>
{authors}
{cats}
{tags}
{items}
</channel>
</rss>
""".format(site=SITE_URL, now=rfc(int(datetime.now(timezone.utc).timestamp())),
           authors=authors_xml, cats=cats_xml, tags=tags_xml, items="\n".join(items))

open(OUT_WXR, "w", encoding="utf-8").write(wxr)

# Old URLs are overwhelmingly `content/<slug>` and the WordPress slug IS that
# same <slug>, so two pattern rules replace ~1,700 individual redirects. Only
# the handful that don't fit the pattern are listed explicitly, and /node/123
# is handled by the companion mu-plugin via the _drupal_nid postmeta.
exceptions = []
for old, new in redirects:
    o = old.strip("/")
    if o.startswith("node/"):
        continue
    if o.startswith("content/") and "/" not in o[len("content/"):] \
            and o[len("content/"):] == new.strip("/"):
        continue
    exceptions.append((o, new))

with open(OUT_REDIR, "w", encoding="utf-8") as f:
    f.write("# Drupal -> WordPress 301 redirects for telugubidda.in\n")
    f.write("# Paste ABOVE the '# BEGIN WordPress' block in your .htaccess.\n\n")
    f.write("<IfModule mod_rewrite.c>\nRewriteEngine On\n\n")
    f.write("# Old article URLs: /content/<slug> -> /<slug>\n")
    f.write("RewriteRule ^content/(.+?)/?$ /$1/ [R=301,L,NE]\n\n")
    f.write("# Old taxonomy URLs: /tags/<slug> -> /tag/<slug>\n")
    f.write("RewriteRule ^tags/(.+?)/?$ /tag/$1/ [R=301,L,NE]\n\n")
    f.write("# Drupal feed -> WordPress feed\n")
    f.write("RewriteRule ^rss\\.xml$ /feed/ [R=301,L]\n\n")
    if exceptions:
        f.write("# URLs that don't fit the patterns above\n")
        seen = set()
        for o, new in exceptions:
            if o in seen:
                continue
            seen.add(o)
            f.write("RewriteRule ^%s/?$ %s [R=301,L,NE]\n" % (re.escape(o), new))
    f.write("</IfModule>\n")

# mu-plugin: resolve legacy /node/123 links using the _drupal_nid we stored
open("drupal-nid-redirect.php", "w", encoding="utf-8").write("""<?php
/**
 * Plugin Name: Drupal node ID redirects
 * Description: 301s legacy /node/123 URLs to the imported post that came from
 *              that Drupal node. Drop in wp-content/mu-plugins/.
 */
add_action('template_redirect', function () {
    if (!is_404()) {
        return;
    }
    if (!preg_match('#^/?node/(\\\\d+)/?$#', $_SERVER['REQUEST_URI'], $m)) {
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
""")

print("\nWrote %s  (%.1f MB)" % (OUT_WXR, os.path.getsize(OUT_WXR) / 1e6))
print("Wrote %s  (3 pattern rules + %d exceptions)" % (OUT_REDIR, len(exceptions)))
print("Wrote drupal-nid-redirect.php  (mu-plugin for legacy /node/N links)")
print("\nPosts by category:")
bycat = defaultdict(int)
for n in nodes:
    t = val(n, "type")
    if t in TYPE_CATEGORY:
        bycat[TYPE_CATEGORY[t][0]] += 1
for k, v in sorted(bycat.items(), key=lambda x: -x[1]):
    print("   %-28s %d" % (k, v))
print("\nCategories: %d   Tags: %d   Items: %d" % (len(all_cats), len(all_tags), len(items)))
if skipped:
    print("Skipped:", dict(skipped))
