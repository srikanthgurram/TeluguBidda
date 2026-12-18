# telugubidda.in — Drupal 7 → WordPress migration

Everything needed to rebuild the site on Hostinger. **The content and all media
are already rescued from GoDaddy** — nothing further is needed from the old host.

## What's in this folder

| File | What it is |
|---|---|
| `telugubidda.wxr` | 1,366 posts ready to import into WordPress (4.5 MB) |
| `telugubidda-uploads.zip` | All 237 images/MP3s/fonts from the old site (59 MB) |
| `files/` | Same media, unzipped |
| `redirects.htaccess` | 301 rules so old Google-indexed URLs keep working |
| `drupal-nid-redirect.php` | Handles legacy `/node/123` links |
| `convert.py` | The converter, re-runnable against the SQL dump |
| `telugubidda-theme/` | The site's own theme (Step 10); zip: `telugubidda-theme.zip` |

## What was migrated

| Category | Posts |
|---|---|
| సామెతలు (proverbs) | 726 |
| తెలుగు పద్యాలు (poems, with తాత్పర్యము) | 194 |
| జాతీయాలు (idioms) | 144 |
| చరిత్రలో ఈరోజు (on this day) | 127 |
| వ్యాసాలు (essays + articles) | 93 |
| ముగ్గులు (rangoli photos) | 58 |
| కవితలు, పాటలు, pages, featured | 6 |
| Slider images | 18 (imported as **drafts** — homepage slideshow, not articles) |

Also: 327 tags, 11 categories, Telugu URL slugs preserved exactly as Drupal had them.

## Steps

### 1. Install WordPress on Hostinger
Use hPanel → Auto Installer → WordPress. Set the site language to English
(Telugu content works regardless) and pick any clean theme —
**Astra**, **GeneratePress**, or **Kadence** all handle Telugu script well.

### 2. Upload the media *before* importing
Via hPanel File Manager or FTP, upload so the result is:

``` 
public_html/wp-content/uploads/telugubidda/...
```

Easiest: upload `telugubidda-uploads.zip` into `wp-content/uploads/`, extract it
there, then rename the extracted `files` folder to `telugubidda`.

Verify one image loads before continuing:
`https://telugubidda.in/wp-content/uploads/telugubidda/Gidugu01.jpg`

### 3. Set permalinks
**Settings → Permalinks → Post name** (`/%postname%/`).

Do this *before* importing so slugs land correctly.

### 4. Import the content
**Tools → Import → WordPress** (install the importer when prompted), upload
`telugubidda.wxr`.

- Assign posts to your admin user
- **Leave "Download and import file attachments" UNCHECKED** — the media is
  already in place from step 2, and checking it would try to re-download from
  the dead GoDaddy site

The file is 4.5 MB. If the import times out partway, just run it again — the
importer skips posts it already created.

### 5. Add the redirects
Append the contents of `redirects.htaccess` to `public_html/.htaccess`,
**above** the `# BEGIN WordPress` line.

Then upload `drupal-nid-redirect.php` to `wp-content/mu-plugins/`
(create that folder if it doesn't exist). It activates automatically — no
plugin screen needed.

### 6. Point the domain
In your domain registrar, change the nameservers to Hostinger's. Do this only
once steps 1–5 check out, since it's the switch that makes the new site live.
Then issue a free SSL certificate in hPanel — **the current site's certificate
is expired**, so this is worth fixing.

## Step 7 — Homepage, menu & search

The `telugubidda-home` plugin (v5) builds an engaging homepage for you so you
don't have to assemble it by hand. It uses a **clean, light theme matched to your
brand** — firebrick red `#b22222` (the same red as your old site) + logo-gold on
white — and shows your **తెలుగు బిడ్డ logo**:
- **Slim brand bar** at the top: the logo + site name on the left, your menu on
  the right. The logo also appears centered in the hero.
- **Logo + favicon set automatically:** on activation the plugin loads the bundled
  logo/favicon (in `telugubidda-home/assets/`) into the Media Library, sets the
  browser-tab **favicon** (site icon) and, on themes that support it, the site
  logo. To change the logo later, replace `assets/logo1_0.png` or use
  Appearance → Customize → Site Identity.
- **Hero** with the logo, site title, search box and "surprise me" button.
- **🏛 చరిత్రలో తెలుగు మహనీయులు** — a showcase carousel of 18 famous Telugu
  personalities (అల్లూరి సీతారామరాజు, పొట్టి శ్రీరాములు, సరోజినీ నాయుడు, పింగళి
  వెంకయ్య, కొమురం భీమ్‌, …), each a framed portrait with name, life-dates and a
  short brief; the name/portrait links to a search for that person. The list and
  the bios live in `tb_home_personalities()` in the plugin — edit there to fix a
  bio, reorder, or swap in a higher-resolution image (drop the file into
  `wp-content/uploads/telugubidda/` and update the filename).
- **నేటి విశేషాలు** — a proverb, poem and idiom that change every day at midnight
  (deterministic by date, no cron needed), showing real content.
- **Animated counters** (726 సామెతలు, 194 పద్యాలు, …) that count up on scroll.
- **Category tiles** with live counts and recent links; ముగ్గులు shows thumbnails.
- **ముగ్గుల చిత్రమాలిక** — a photo gallery of your rangoli images.
- **ఇటీవలి టపాలు** — latest posts, updates automatically when you publish.
- **🎲 Surprise me** button (`/?tb_random=1`) that jumps to a random post.

Caches (slides, per-category ID lists) refresh automatically whenever you save a
post, so new content shows up on its own.

**Install (either way):**
- *Upload:* WordPress admin → **Plugins → Add New → Upload Plugin** →
  choose `telugubidda-home.zip` → Install → **Activate**.
- *File Manager:* upload the `telugubidda-home` folder into
  `wp-content/plugins/`, then **Activate** it under Plugins.

**What activation does automatically** (all safe / reversible):
1. Creates a Page "హోమ్" containing the `[telugubidda_home]` shortcode.
2. Sets it as the front page — but only if you hadn't already chosen one.
3. Creates a **Telugu Bidda Menu** from your categories and assigns it to the
   theme's primary menu location if that spot is empty.

**Then check two things:**
- Visit the site — the new homepage should show. If not, go to
  **Settings → Reading** and set "Your homepage displays → A static page → హోమ్".
- **Appearance → Menus**: confirm "Telugu Bidda Menu" is assigned to a display
  location (tick the box at the bottom). If your theme is a **block theme**
  (e.g. Twenty Twenty-Four), menus live in **Appearance → Editor** instead —
  add a Navigation block and pick the menu there.

Search works out of the box (the hero box and any theme search box query all
Telugu content). To reorder or restyle the homepage, edit `tb_home_categories()`
and the CSS in `telugubidda-home/telugubidda-home.php`.

> If you already have an **older version** of the home plugin installed, replace
> it with the current `telugubidda-home.zip` (**v5**) to get the clean brand
> re-skin, the logo + favicon, the personalities showcase carousel, and the
> contribute call-to-action and community/contributor sections. Deactivate +
> delete the old one, upload the new zip, activate. Your
> homepage page and menu are left intact.

## Step 8 — Collaboration & engagement

Turns the site from one author into a community: visitors can **contribute
content, comment, like and share** — every submission is held for your approval.
Delivered by the `telugubidda-collab` plugin.

**Install order matters:** activate `telugubidda-home` **first** (it creates the
menu), then install `telugubidda-collab.zip` the same way (Plugins → Add New →
Upload). On activation it creates two pages — **రాయండి** (`/submit-telugubidda/`)
and **మా సభ్యులు** (`/contributors-telugubidda/`) — and adds them to your menu.

**What visitors can now do:**
- **Contribute** — the రాయండి page has a form to submit a సామెత, పద్యం (with
  తాత్పర్యము), జాతీయం, వ్యాసం, or a ముగ్గు photo. No login; just name + email. Each
  submission arrives as **Pending** under Posts → Pending for you to review; you
  get an email. Approving it publishes it, credited "✍ అందించినవారు: &lt;name&gt;",
  formatted exactly like your imported content. The contributor is emailed when it
  goes live.
- **Comment** — see "Open comments" below.
- **Like & share** — every post gets a "❤ నచ్చింది" button and WhatsApp / Facebook
  / Telegram / copy-link buttons automatically (no post editing needed).
- **Get recognised** — the మా సభ్యులు page ranks top contributors, and the
  homepage shows a contribute call-to-action plus a members' leaderboard and a
  community ముగ్గులు gallery once submissions come in.

**One-time setup after activating:**
1. **Open comments on old posts** — the 1,366 imported posts were imported with
   comments closed. Go to **Settings → Telugu Bidda** and click *"అన్ని టపాలపై
   కామెంట్‌లు తెరవండి"*. (New posts already default to comments-on + moderation.)
2. **Email delivery (important)** — shared Hostinger `wp_mail` often fails or spams.
   Install an **SMTP** plugin (e.g. *WP Mail SMTP*) and point it at a Hostinger
   mailbox, so submission and approval emails actually arrive.
3. **Spam protection** — install and activate the free **Akismet** plugin (needs a
   free API key). The submission form already has a honeypot, a time-trap, a human
   check and per-IP rate limiting, but Akismet adds real spam scoring for comments.
4. **Discussion settings** — the plugin sets sensible defaults (hold comments for
   moderation, require name + email, no links). Confirm under **Settings →
   Discussion** if you want to adjust.

**Moderation flow:** Posts → Pending (or the "సభ్యుల సమర్పణలు" dashboard widget)
→ open a submission → **Publish** (or trash spam). That's it.

**Safety notes:** photo uploads are strictly validated (real JPG/PNG/WEBP only,
SVG rejected, 5 MB cap) and stay unpublished until you approve them. To change
which content types are open, edit `tb_collab_types()` in
`telugubidda-collab/telugubidda-collab.php`.

## Step 9 — Use it as an app (PWA)

`telugubidda-home` v8.5 makes the site installable on phones and computers, with no
app store. Nothing to configure. Upload the new zip as in Step 7.

- **Install:** after a visitor's third page, a small banner offers it. On Android,
  Chrome and Edge it has an *ఇన్‌స్టాల్‌* button. iPhones don't let a site do that,
  so there the banner explains *⋯ or Share → Add to Home Screen*, with *Open as
  Web App* left on (iOS 26; with it off the icon is only a bookmark). Closing it hides it
  for 30 days.
- **Offline:** every page a visitor reads while logged out is kept on their
  device (the newest 150, plus images), so it opens again without internet. A
  page never read shows a "no internet" page listing the saved ones. Pages seen
  while logged in, or holding a commenter's name/email, are never stored.
- **How many installed it:** **Tools → Telugu Bidda App**. Counts are anonymous
  daily totals (no IDs, cookies or IP addresses). *App installs* counts the first
  time each device opens the site from its home-screen icon, which is the only
  number that includes iPhones. Uninstalls can't be seen.

**Requirements:** the site must be on **HTTPS** (browsers refuse to install over
plain http; see the SSL note in Step 6). The LiteSpeed Cache plugin is fine: the
app files tell it not to cache them. Test it in Chrome on a phone: open the site,
browse three pages, install, then switch on airplane mode and reopen a page you read.

## Step 10 — The new design (Telugu Bidda theme)

`telugubidda-theme/` is the site's own WordPress theme, built from the design canvas
(https://claude.ai/artifact/FLcMMQhsdaCubDgr1WcxGA). It replaces the Hostinger theme's
frame: header, footer, fonts and colours, plus a new homepage. The plugins keep every
feature: daily picks, member feed, panchangam, kids, voice and comments.

**This first version** redesigns the frame and the homepage. Post, category, kids and
panchangam pages keep their current layouts in the new fonts and colours. Their own
redesigns come next, one template at a time.

**Install, in this order:**
1. Upload `telugubidda-home.zip` (v8.10) and `telugubidda-collab.zip` (v1.15) as in Step 7.
   With the new theme they draw inside its frame and stop loading Google Fonts.
2. **Appearance → Themes → Add New → Upload Theme** → `telugubidda-theme.zip` → **Activate**.
   *Live Preview* first if you want to look before switching.
3. Purge the LiteSpeed cache (**LiteSpeed Cache → Toolbox → Purge All**).

**To undo:** activate the Hostinger theme again. Everything returns to how it was, with no
data changes.

**Notes**
- The header shows the **Telugu Bidda Menu** (Appearance → Menus), or whatever menu you
  assign to the *పై వరుస (విభాగాలు)* location.
- Fonts (Anek Telugu, Noto Serif Telugu) are served from the site itself: no requests to
  Google, faster first paint and nothing for Google to log about readers.
- Colours, sizes and spacing live in `telugubidda-theme/assets/tokens.json`. After editing,
  run `python3 tools/design/build_tokens.py`. The app will read the same file.
- **Telugu Bidda branding instead of WordPress** (collab plugin, `includes/brand.php`): the login page
  shows the site logo and colours, and its logo links to the homepage. The W menu is gone from the
  admin bar, the admin footer says తెలుగు బిడ్డ, emails come from "తెలుగు బిడ్డ" instead of "WordPress",
  and the generator tag is gone from the page source. Admins keep the Help tab and the version number.
- **Members write on the site, not in the WordPress dashboard** (collab plugin, `includes/write.php`):
  `/rachana/` lists their pieces (చిత్తు ప్రతి, సమీక్షలో, మార్పులు కావాలి, ప్రచురితం), `/rachana/kotta/` is a new
  piece, and `/rachana/<id>/` edits one. Formatting from WordPress's own editor (bold, italic, sub-heading,
  quote, lists, links; the server keeps only those tags), poems typed line by line (Enter = new line, empty
  line = new stanza), an optional photo (location data removed), a preview, and a copy kept on the device
  while typing. Every piece goes to review as before.
  The page uses the API `tb/v1/me/posts`, which the app will use too.
  **Sending a piece back:** in the editor, the side box **సభ్యునికి గమనిక** takes a note. Tick *మార్పుల కోసం
  సభ్యునికి తిరిగి పంపండి* and save: the piece becomes a draft, and the member gets the note by email and
  sees it on their page. Editors and admins keep using the dashboard.
- **Terms, credit and complaints** (collab plugin, `includes/terms.php`, all in Telugu):
  - The first time an admin opens the dashboard after the update, two pages are created and published:
    **నియమాలు, షరతులు** (`/terms-telugubidda/`) and **కాపీరైట్ & ఫిర్యాదులు** (`/copyright-telugubidda/`, with
    the complaint form). Read them and edit as you like in **Pages**; they are not recreated.
  - Every submission (members' page and guest form) asks **ఇది ఎవరి రచన?** (own / folk or classical / someone
    else's, which needs the author and source) and a tick that the sender accepts the terms and is responsible.
    The answer, the terms version and the time are stored on the post (`_tb_origin`, `_tb_terms`). Sign-up asks
    for the same tick.
  - Every post has a **ఫిర్యాదు చేయండి** link. Complaints appear under **ఫిర్యాదులు** in the dashboard (editors and
    admins only), are emailed to the admin address, and the sender gets an acknowledgement. Move a complaint
    to the trash once it is dealt with.
  - Set the **ఫిర్యాదుల అధికారి** (grievance officer) name in **Settings → General**; it shows on the complaints page.

**What the homepage shows at the top.** The top of the homepage picks one of three things, in this order:
1. **A featured post.** In the post editor, the side box **హోమ్‌పేజీ పైభాగం** has a tick box and a
   *show until* date (last day included; defaults to a week). Only editors and admins see the box.
   If several posts are featured, the newest one wins. After the date passes, it drops off by itself.
2. **Today's festival.** On a festival day (from the panchangam, Hyderabad times) the top becomes
   "<పండుగ> శుభాకాంక్షలు" with a muggu photo, a WhatsApp share button and related posts. Nothing to
   set up. Plain ఏకాదశి days are skipped.
3. **Otherwise, నేటి సామెత**, as before.

On days 1 and 2, the proverb moves to a small card beside the main item. Everyone sees the same thing
on the same day, which keeps the page cached and fast; it changes at midnight or as soon as you save
a feature.

**Search engines and AI search** (home plugin, `includes/seo.php`):
- Every public page says it is in Telugu (`lang="te"`, `og:locale te_IN`, `inLanguage: te` in the structured
  data). The dashboard stays in English.
- Tag pages are not indexed and are left out of the sitemap. Author pages are switched off and redirect to
  the homepage. These are Yoast's own settings, fixed in code, so changing them in Yoast's screens has no effect;
  to change them, edit `includes/seo.php`.
- Author account addresses don't leak through `?author=N`, the public users API, embed data or the author's
  Gravatar in structured data.
- Submit one sitemap in Google Search Console: `https://telugubidda.in/sitemap_index.xml`.

## After it's live

- Sitemap + SEO: install **Rank Math** or **Yoast**, submit the new sitemap in
  Google Search Console.
- The old site had no comments (zero in the database), so comments are set to
  closed on all imported posts. Change in Settings → Discussion if you want them.
- The 18 slider drafts: publish, delete, or wire into a slider plugin as you like.
- Songs use WordPress's built-in `[audio]` shortcode and will render a player.

## Known gaps

- **`Juletræet.jpg`** is referenced by one post but was already returning 404 on
  the live Drupal site — it's a leftover from a demo module, not real content.
- **Media Library**: files are uploaded directly rather than registered as
  attachment posts, so they display in posts but won't be listed under
  Media → Library. If you want them listed, the free **Add From Server** or
  **Media Sync** plugin will scan the folder and register them.
- **Users**: the 4 accounts that authored content (`admin`, `srividya`,
  `pradeep`, `sudhakar`) are recreated on import with their email addresses, and
  posts stay attributed to the right author. Passwords do **not** carry over —
  Drupal's hashes aren't readable by WordPress — so each will need to use
  "Lost your password?" once. Check their roles after import; the importer
  creates them as Subscribers by default.

## Re-running the conversion

```bash
python3 convert.py /path/to/i2732327_drup6.sql
```

Content-type→category mapping is the `TYPE_CATEGORY` dict near the top; the
per-type content assembly is `build_content()`.
