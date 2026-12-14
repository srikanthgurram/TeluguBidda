#!/usr/bin/env python3
"""
Turn a kids' story batch (content/kids-stories/batch-N.md) into a WordPress import file of DRAFT posts.

    python3 tools/stories/make_wxr.py content/kids-stories/batch-1.md

Writes batch-1-drafts.xml next to the .md. Import it in wp-admin: Tools -> Import -> WordPress.
Each story becomes a draft in category కథలు (slug kathalu) with tag level-1/2/3, comments closed,
with its కఠిన పదాలు and నీతి as headed sections (the story page shows them as boxes).

Batch format: '## title', then 'level: N' and 'source: ...' lines, paragraphs separated by blank lines,
optional 'tags: పంచతంత్రం, మిత్రభేదం' (series tags, see TAGS) and 'order: N' (place in its part,
saved as the custom field tb_story_order; the site lists a part's stories by it),
'### కఠిన పదాలు' with '- పదం – అర్థం' lines, '### నీతి' with a paragraph. Stories are split on '---'.
"""
import datetime
import html
import os
import re
import sys

LEVELS = {1: 'స్థాయి 1 · మొదలు', 2: 'స్థాయి 2 · ముందుకు', 3: 'స్థాయి 3 · పట్టు'}  # as tb_kids_levels()

# Series tags a story may carry ('tags: పంచతంత్రం, మిత్రభేదం'). Fixed slugs keep URLs ASCII and stable.

# Story dates (India time) count from here: batch N at N:00, one minute apart. Keep it fixed.
STORY_DATES_FROM = datetime.datetime(2026, 12, 1, 6, 0)

TAGS = {
    'పంచతంత్రం': 'panchatantram',
    'మిత్రభేదం': 'mitrabhedam',
    'మిత్రలాభం': 'mitralabham',
    'కాకోలూకీయం': 'kakolukiyam',
    'లబ్ధప్రణాశం': 'labdhapranasam',
    'అపరీక్షితకారకం': 'aparikshitakarakam',
}


def parse(md):
    stories = []
    for chunk in re.split(r'^---\s*$', md, flags=re.M):
        m = re.search(r'^## (.+)$', chunk, re.M)
        if not m:
            continue
        body = chunk[m.end():]
        level = int(re.search(r'^level:\s*([123])\s*$', body, re.M).group(1))
        src = re.search(r'^source:\s*(.+)$', body, re.M)
        om = re.search(r'^order:\s*(\d+)\s*$', body, re.M)
        tm = re.search(r'^tags:\s*(.+)$', body, re.M)
        tags = [t.strip() for t in tm.group(1).split(',') if t.strip()] if tm else []
        for t in tags:
            if t not in TAGS:
                sys.exit('unknown tag %r in %r; add it to TAGS' % (t, m.group(1)))
        body = re.sub(r'^(level|source|tags|order):.*$', '', body, flags=re.M)
        sections = re.split(r'^### (.+)$', body, flags=re.M)
        story = [p.strip() for p in sections[0].split('\n\n') if p.strip()]
        extra = {sections[i].strip(): sections[i + 1].strip() for i in range(1, len(sections) - 1, 2)}
        stories.append({'title': m.group(1).strip(), 'level': level, 'source': src.group(1).strip() if src else '',
                        'tags': tags, 'order': int(om.group(1)) if om else None, 'story': story, 'words': extra.get('కఠిన పదాలు', ''), 'moral': extra.get('నీతి', '')})
    return stories


def esc(t):
    return html.escape(t, quote=False)


def para(t):
    return '<!-- wp:paragraph -->\n<p>' + esc(t) + '</p>\n<!-- /wp:paragraph -->'


def heading(t):
    return '<!-- wp:heading {"level":3} -->\n<h3 class="wp-block-heading">' + esc(t) + '</h3>\n<!-- /wp:heading -->'


def content(s):
    out = [para(p) for p in s['story']]
    if s['source']:
        # the site shows this as "పంచతంత్రం కథ — పిల్లల కోసం సులభమైన తెలుగులో." (tb_kids_credit)
        out.append('<!-- wp:paragraph -->\n<p><em>(' + esc(s['source']) + ', తెలుగుబిడ్డ కోసం తిరిగి రాసినది)</em></p>\n<!-- /wp:paragraph -->')
    items = []
    for line in s['words'].splitlines():
        line = line.strip().lstrip('-').strip()
        if not line:
            continue
        w, _, mean = line.partition('–')
        items.append('<!-- wp:list-item -->\n<li><strong>' + esc(w.strip()) + '</strong> – ' + esc(mean.strip()) + '</li>\n<!-- /wp:list-item -->')
    if items:
        out.append(heading('కఠిన పదాలు'))
        out.append('<!-- wp:list -->\n<ul class="wp-block-list">' + '\n'.join(items) + '</ul>\n<!-- /wp:list -->')
    if s['moral']:
        out.append(heading('నీతి'))
        out.append(para(' '.join(s['moral'].split())))
    return '\n\n'.join(out)


def cdata(t):
    return '<![CDATA[' + t.replace(']]>', ']]]]><![CDATA[>') + ']]>'


def wxr(stories, now, batch):
    items = []
    for i, s in enumerate(stories):
        # A fixed date per story (batch, position), in the past, with its GMT twin: WordPress keeps it when the
        # draft is published, and the importer skips a story whose title and date already exist. With a fresh
        # date on every run, re-importing a batch added a second copy of every story.
        when = now + datetime.timedelta(hours=batch, minutes=i)
        d = when.strftime('%Y-%m-%d %H:%M:%S')
        d_gmt = (when - datetime.timedelta(hours=5, minutes=30)).strftime('%Y-%m-%d %H:%M:%S')
        items.append(f"""	<item>
		<title>{cdata(s['title'])}</title>
		<dc:creator>{cdata('telugubidda')}</dc:creator>
		<content:encoded>{cdata(content(s))}</content:encoded>
		<excerpt:encoded>{cdata('')}</excerpt:encoded>
		<wp:post_id>{990000 + batch * 100 + i}</wp:post_id>
		<wp:post_date>{cdata(d)}</wp:post_date>
		<wp:post_date_gmt>{cdata(d_gmt)}</wp:post_date_gmt>
		<wp:comment_status>{cdata('closed')}</wp:comment_status>
		<wp:ping_status>{cdata('closed')}</wp:ping_status>
		<wp:post_name>{cdata('')}</wp:post_name>
		<wp:status>{cdata('draft')}</wp:status>
		<wp:post_parent>0</wp:post_parent>
		<wp:menu_order>0</wp:menu_order>
		<wp:post_type>{cdata('post')}</wp:post_type>
		<wp:post_password>{cdata('')}</wp:post_password>
		<wp:is_sticky>0</wp:is_sticky>
		<category domain="category" nicename="kathalu">{cdata('కథలు')}</category>
		<category domain="post_tag" nicename="level-{s['level']}">{cdata(LEVELS[s['level']])}</category>
""" + ''.join(f'\t\t<category domain="post_tag" nicename="{TAGS[t]}">{cdata(t)}</category>\n' for t in s['tags'])
            + (f"\t\t<wp:postmeta>\n\t\t\t<wp:meta_key>{cdata('tb_story_order')}</wp:meta_key>\n\t\t\t<wp:meta_value>{cdata(str(s['order']))}</wp:meta_value>\n\t\t</wp:postmeta>\n" if s['order'] is not None else '')
            + "\t</item>")
    return f"""<?xml version="1.0" encoding="UTF-8" ?>
<rss version="2.0"
	xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"
	xmlns:content="http://purl.org/rss/1.0/modules/content/"
	xmlns:wfw="http://wellformedweb.org/CommentAPI/"
	xmlns:dc="http://purl.org/dc/elements/1.1/"
	xmlns:wp="http://wordpress.org/export/1.2/">
<channel>
	<title>Telugubidda kids' stories</title>
	<link>https://telugubidda.in</link>
	<description>Draft stories for review</description>
	<language>te</language>
	<wp:wxr_version>1.2</wp:wxr_version>
	<wp:base_site_url>https://telugubidda.in</wp:base_site_url>
	<wp:base_blog_url>https://telugubidda.in</wp:base_blog_url>
	<wp:category>
		<wp:category_nicename>{cdata('kathalu')}</wp:category_nicename>
		<wp:category_parent>{cdata('')}</wp:category_parent>
		<wp:cat_name>{cdata('కథలు')}</wp:cat_name>
	</wp:category>
""" + ''.join(f"""	<wp:tag>
		<wp:tag_slug>{cdata('level-' + str(n))}</wp:tag_slug>
		<wp:tag_name>{cdata(name)}</wp:tag_name>
	</wp:tag>
""" for n, name in LEVELS.items()) + ''.join(f"""	<wp:tag>
		<wp:tag_slug>{cdata(TAGS[t])}</wp:tag_slug>
		<wp:tag_name>{cdata(t)}</wp:tag_name>
	</wp:tag>
""" for t in sorted({t for s in stories for t in s['tags']})) + '\n'.join(items) + """
</channel>
</rss>
"""


def main():
    if len(sys.argv) != 2:
        sys.exit(__doc__)
    src = sys.argv[1]
    stories = parse(open(src, encoding='utf-8').read())
    out = re.sub(r'\.md$', '', src) + '-drafts.xml'
    bm = re.search(r'batch-(\d+)', os.path.basename(src))
    batch = int(bm.group(1)) if bm else 0  # keeps import ids of different batches apart
    open(out, 'w', encoding='utf-8').write(wxr(stories, STORY_DATES_FROM, batch))
    for s in stories:
        words = sum(len(p.split()) for p in s['story'])
        print('level %d  %-32s %3d words, %d hard words  %s%s' % (s['level'], s['title'], words, len(s['words'].splitlines()), ' '.join(s['tags']), '' if s['order'] is None else '  #%d' % s['order']))
    print('wrote', out)


if __name__ == '__main__':
    main()
