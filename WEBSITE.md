# WEBSITE.md — shashipallava.com

Read this before touching the website. It is a **separate project from this
repo** — this repo is only the daily social pipeline (see `CLAUDE.md`). Nothing
about the site lives in the code here, so none of it is derivable from the
source or the git history. Built 01–03 Sep 2026; blog, Instagram grid and
SEO added 09 Oct 2026.

Owner: **Sanjeev** (@axisuv), for the **Shashi Pallava** life & relationship
coaching brand. He writes in Hinglish; reply in the language he used, and
report what actually happened rather than what was intended.

---

## 1. Where it lives

| | |
|---|---|
| URL | https://shashipallava.com/ |
| Host | Hostinger (hPanel), LiteSpeed, PHP 8.3 |
| CMS | WordPress, theme **Twenty Twenty-Five** (block theme) |
| Editing | WordPress **REST API**, application password for `pixelmartllp@gmail.com` (administrator) |

The password is **not** written down here or anywhere in this repo. Ask him for
it, and never commit it. He can revoke it at any time under
**Users → Profile → Application Passwords**.

### Working on this from any machine

Everything needed is in `website/`, so a fresh clone is enough:

```
website/page.html               the live homepage source - edit this, not wp-admin
website/templates/              blog chrome: head.html + <name>.body.html + foot.html
website/blog/posts.json         blog posts tied to Instagram creatives
website/blog/seo.json           per-post SEO titles, descriptions, steps, FAQ, links
website/tools/push.py           validate page.html, then publish it to page 4
website/tools/push_templates.py publish the home / single / archive templates
website/tools/blog_sync.py      upload creatives, create or attach blog posts
website/tools/seo_sync.py       apply seo.json to every post, categories, tagline
website/tools/insta_sync.py     copy the latest 9 Instagram posts into the grid
website/tools/shot.js           screenshot at a real 390px phone viewport
website/tools/sticky.js         check the header sticks on phone and desktop
website/tools/pwa.js            check the site installs as an app
website/tools/push_game.py      publish Play & Grow: snippet, question bank, game script
website/game/                   Play & Grow source - sp-game.php, game.js/.css, bank_gen.py
website/tools/makezip.py        rebuild the handover zip
```

Every publishing script is a **dry run unless given `--confirm`**.

Set the credentials once, either as environment variables or as a gitignored
`website/.wp-auth.json` holding `{"user": ..., "app": ...}`:

```bash
export WP_USER=pixelmartllp@gmail.com
export WP_APP='xxxx xxxx xxxx xxxx xxxx xxxx'
```

Then the loop is:

```bash
python website/tools/push.py             # validates only - always run this first
python website/tools/push.py --confirm   # publishes to page 4
cd website/tools && npm install          # once, for the screenshot tools
node shot.js https://shashipallava.com/ out.png 390
```

`push.py` refuses to publish if it finds any of the four failures in §4 - a
stray `&` in the script, a blank line, `overflow-x:hidden`, or reveal hiding
that is not gated behind `.sp.js`. Each guard was tested against a
deliberately broken copy, so they are real, not decorative.

The screenshot tools find Chrome themselves (override with `CHROME_PATH`) and
send a normal browser user agent, which Hostinger requires. Point them
elsewhere with `SITE_URL`.

**`website/page.html` is the only version-controlled copy of the site.** The
live page has no other backup beyond WordPress revisions, so keep the two in
step: pull the file, edit it, push it.

Theme activation is **not** possible over the REST API — he had to click that
himself. Same for anything in the Customizer.

## 2. How the homepage is actually built

This is the part that surprises people, so read it before editing.

- The entire design is **raw HTML plus an inline `<style>` and `<script>`,
  living inside the content of page id 4** ("Home"). It is not built from
  blocks, and there is no page builder.
- A **custom template `twentytwentyfive//front-page`** was created containing
  nothing but `<!-- wp:post-content /-->`. That is why no theme header or
  footer appears and the design owns the whole page. If theme chrome ever comes
  back, that template is what to check.
- The content is wrapped in `<!-- wp:html --> … <!-- /wp:html -->`. This is
  load-bearing — see §4.

To change anything, `POST` the full new content to
`/wp-json/wp/v2/pages/4`. There is no partial update; send the whole thing.

## 3. Design

Dark `#0A0A0B` with gold `#FBBD23` — deliberately the palette of
**karizmaticu.com**, which the owner chose as the reference and asked to be
matched and beaten. Type is **Archivo** throughout (his call: "bold and simple",
one family only). Mobile is the base; desktop is added in a single
`@media (min-width:900px)` block at the end. He was explicit that **mobile
matters more than desktop**.

Page order: hero → stats → three shifts → about → programs → payment (UPI) →
webinar registration → how it works → FAQ → success stories (hidden) →
**from the blog** → **Instagram grid** → community → footer.

**Light theme.** Dark is the default; `.sp.light` restates the colour tokens
and the choice is remembered per browser in `localStorage` key `sp-theme`.
The blog templates read the same key, so the choice follows the reader. The
toggle sits on the right of the app bar next to Install and the menu, a 44px
rounded square drawn **inverted against the page** (`background:var(--fg)`,
icon `var(--bg)`): white on dark, near-black on light, at the owner's request.
It carries its own `margin-left:auto` - when it relied on Install's, it ended
up glued to the logo whenever Install was hidden.

Phones also get a **bottom tab bar** and a **right-hand slide-in menu**;
both are hidden on desktop.

**Logos.** Since 30 Oct 2026 every header - homepage app bar and menu, the
blog/post/page header, the Play & Grow app - uses the owner's **Revive, Rise &
Relive** logo (`website/assets/sp-logo-rrr-original.png`, transparent). Its
tagline is thin pale grey with black dots, which vanish on one theme or the
other, so it ships in two inks: `sp-logo-rrr-dark.png` (media 186, light
lettering, dark theme) and `sp-logo-rrr-light.png` (187, dark lettering, light
theme) - only the grey and black pixels were recoloured, the gold is as drawn.
Both `<img>`s sit side by side (`.lgd` / `.lgl`) and CSS shows the one that
matches the theme. Headers grew to fit it: 60px on phones, 68px desktop (48/52
once the bar tightens). At that size the tagline is decoration, not text -
he chose that knowing it. The footer still uses `sp-logo-full.png`.

## 4. Three traps this page has already fallen into

Every one of these shipped broken at least once. They are not hypothetical.

**WordPress escapes `&` inside post content.** `a && b` became
`a &#038;&#038; b`, which is a JavaScript syntax error, which killed the whole
inline script. Because the reveal animation hid every section by default, the
result was a **blank page with only the header and footer** — exactly what the
owner reported. The script is now written with **no `&`, `|`, `<` or `>`
anywhere**: nested `if`s instead of `&&`, `else if` instead of `||`,
`p !== 1` instead of `p < 1`. Keep it that way.

Two defences were added so this can never blank the page again: `.sp.js` gates
the hiding (a synchronous arming script proves JS is alive, and un-arms itself
after 2s if the main script never runs), and a `setTimeout` reveals everything
after 2.2s regardless.

**Always validate the *delivered* JavaScript, not your local file:**

```bash
curl -sS "https://shashipallava.com/" -o live.html
# extract the inline script, then:
node --check delivered.js
```

Counting braces is not enough — that check passed while the file was broken.

**`wpautop` injects `<p>` and `<br>` into `<style>` and `<script>`.** At one
point the CSS had 16 stray `<p>` tags in it. Fixed by wrapping the content in
`<!-- wp:html -->` and stripping every blank line before posting. If you ever
see layout or script weirdness, grep the live HTML for `<p>` inside `<style>`.

**`overflow-x:hidden` breaks `position:sticky`.** It turns the element into a
scroll container, so a sticky child sticks to *that* box instead of the page and
the header scrolls away. Use **`overflow-x:clip`**, which stops the overflow
without creating a scroll container.

## 5. Look before you report

Do not judge layout by reading CSS. Screenshot it:

```bash
cd website/tools && node shot.js "https://shashipallava.com/" out.png 390
```

`shot.js` drives **puppeteer-core** against the installed Chrome at a true 390px
iPhone viewport and prints element widths and offsets alongside the screenshot.
`sticky.js` checks the header sticks on both phone and desktop.

Headless Chrome's own `--window-size` flag is **ignored** for the layout
viewport (it stays at 485px), which made early screenshots look broken when the
site was fine. That wasted several rounds — use puppeteer.

**Hostinger blocks automated requests.** Without a normal browser user agent
you get `403 Checking your browser` or an instant `408`. Set a real UA on every
curl and puppeteer call, and do not hammer the site — a burst of requests got
this machine temporarily blocked while the site was working fine for the owner.

## 6. Content rules

**Only his own facts go on the site.** He asked twice for things that were
declined, and the reasons still hold:

- **No invented testimonials.** Fake client reviews under made-up names mislead
  the people who read them before paying, and India's consumer-protection rules
  cover exactly this. The **Success Stories section is fully built but carries
  the `hidden` attribute** — remove it the moment three real client lines
  arrive. A ready-to-send WhatsApp message for collecting them is in the
  session history.
- **No invented certifications.** Only what he supplied: *Life Coaching
  Certified — Alison*. The other two badges are descriptive, taken from his own
  bio text: *4+ years practice*, *NLP-based approach*.
- **Do not copy karizmaticu.com's words or numbers.** Matching their structure
  and palette is what he asked for; lifting their copy is not.

Voice: mostly English with occasional Hinglish where it lands — his instruction
was "English and Hinglish mix, zyadatar English". The strongest line on the
page is his own: *"Main sabke liye kar rahi hoon — but mere liye kaun?"*

**`FAQ.txt` in the repo root is the authority on what the programs actually
are.** He wrote it himself and confirmed it on 05 Sep 2026 over an earlier
description that contradicted it. When anything on the page disagrees with that
file, the file wins — and the page needs fixing, not the file.

See `MEMORY.md` → `shashi-brand-facts` for the numbers and contacts.

### What is being sold

- **Live Webinar** — free, online, open to everyone. The way in.
- **Revive, Rise & Relive** — ₹999, a **6-month** transformation program.
  100% online: a private WhatsApp community, interactive live webinars,
  practical challenges and missions on **Mentie Go**, and **one** personal 1:1
  session with Shashi. For women aged 18 to 55.

This replaced an earlier "Revive Your Life, 3 months, weekly 1:1" description.
Both were live on the same page for a while, a few hundred pixels apart —
the Programs card said one thing and the FAQ said another. If you change one,
walk the whole page: the section lede and the third How It Works step named the
program too.

## 7. Blog

Twelve posts at `/blog/` (page id 5, the posts page): six from the original
quote bank and six written from the 1–9 Oct 2026 Instagram creatives. Every
post carries an Instagram creative as its featured image.

**Homepage.** A *From the Blog* section (`#blog`) and a Blog link in the menu.
The three cards in `page.html` are a static snapshot; the script swaps in the
three newest posts from `/wp-json/wp/v2/posts?_embed` - one query parameter
only, because an `&` cannot appear in that script - with each post's creative.

**Templates.** `/blog/`, every post and every category page render through
three template overrides - `home`, `single`, `archive` - assembled from
`website/templates/` and published by `push_templates.py`. Before them, Twenty
Twenty-Five showed a white page, the theme's demo footer (Events, Shop,
Patterns, Themes) and **"Written by pixelmartllp@gmail.com" on every post**.
The admin user's display name is now *Shashi Pallava* and its slug
`shashi-pallava`, because Slim SEO's schema also printed the email. The same
script closes comments; nobody moderates them. Undo any template from
Appearance → Editor → Templates → Reset.

**Posts and creatives.** `website/blog/posts.json` ties each post to an
Instagram media id. Entries with `wp_id` only attach a creative to an existing
post; the rest are whole posts - title and bold lead from the creative and its
caption (his words), three short Hinglish paragraphs, a link back to the
Instagram post, dated to when it went up there. `blog_sync.py --confirm`
uploads each creative once as `ig-<id>-full.jpg`; re-running is safe. New
posts are **written**, so they are never automatic: add the entry, show him the
words, publish only after he says yes.

**Daily posting is a scheduled batch, not automation** (owner's choice, 30
Oct 2026). Nothing writes posts by itself. A batch of entries goes into
`posts.json` with `publish_on` dates (plus their `seo.json` entries);
`blog_sync.py --confirm` creates them as **drafts** dated 07:30 IST that day,
`seo_sync.py --confirm` adds the SEO block, and only after he has read them
`blog_sync.py --confirm --schedule` turns them into scheduled posts, which
WordPress publishes one a day by itself. `blog_sync.py` never rewrites the
content of a post that already exists - that would erase the SEO block.
Related links in a batch point only at posts already live, so nothing links
to a draft. Batch 2: 20 posts, approved and scheduled 30 Oct 2026, 31 Oct to 19 Nov at
07:30 IST. WP-Cron only runs on a page load, so `.github/workflows/wp-cron.yml`
loads `wp-cron.php` at 07:35 and 10:00 IST to publish on time on a quiet morning. Instagram itself went
quiet after 12 Oct, so later batches have to come from older captions (about
20 unused remain) or new material from him.

## 7a. SEO and GEO

Asked for on 09 Oct 2026, keywords around **"Shashi Pallava - Life,
Relationship & Mindset Coach"**. `website/blog/seo.json` holds, per post, the
category, the Slim SEO title (65 chars at most) and description (160), three
practical steps, two question-and-answer pairs and two internal links.
`seo_sync.py --confirm` appends them between `<!-- sp-seo:start -->` and
`<!-- sp-seo:end -->` - a re-run replaces the block, never stacks a second - and
emits the Q&A as **FAQPage JSON-LD**. Answer-first, self-contained text is what
search snippets and AI answers lift.

- Slim SEO registers its `slim_seo` post meta for REST, so titles,
  descriptions and `noindex` are set directly, no wp-admin trip.
- Categories: Boundaries, Relationships, Healing & Self-Worth, Mindset (the old
  Uncategorized, renamed), each with a keyword description.
- The single template ends every post with an **author box plus Person
  JSON-LD**: role, the Alison credential, Instagram and Facebook as `sameAs`.
- Tagline: *Life, Relationship & Mindset Coach*. `/blog/` shows 12 per page.
- Creative alt texts name the coach and the role.

**A new post needs an entry in both JSON files**, then `blog_sync.py` and
`seo_sync.py`.

**Local and entity SEO (3 Nov 2026).** The owner's target phrase: *life,
relationship and mindset coach, mindset mentor and entrepreneur based in
Punjab*. Footer said Chandigarh, so the site says **Chandigarh, Punjab** and
"coaching women online across India" - change both together if her city is
different. What carries it:

- `website/seo/sp-seo.php`, snippet **SP SEO** (push with `push_seo.py`):
  Person (`/#shashi`) and ProfessionalService (`/#coaching`, areaServed
  Punjab, Chandigarh, India) JSON-LD on every page, and a live **`/llms.txt`**
  listing key pages and every published post for AI crawlers. The Person
  schema that used to sit in the single-post template was removed so there
  is one statement of who she is, not two that disagree.
- Homepage (page 4) Slim SEO title *Life, Relationship & Mindset Coach in
  Punjab | Shashi Pallava*; role line now ends "Mindset Mentor ·
  Entrepreneur"; a location line under it; an About-section sentence linking
  to the new page; footer "Chandigarh, Punjab, India".
- **About Shashi Pallava** (page 363, `/about-shashi-pallava/`, from
  `website/pages/about.html`): answer-first definition, what she helps with,
  how she works, credentials, and four questions with FAQPage schema -
  the kind of page AI answers quote. Linked from the homepage, both footers
  and the author box.
- Tagline "Life, Relationship & Mindset Coach in Punjab"; blog page and
  category descriptions carry Punjab. Individual posts were deliberately not
  stuffed with the place name.

**Keyword SEO and GEO (30 Dec 2026).** The owner sent a keyword list (life / mindset /
relationship coach; women empowerment, self-love, confidence, emotional wellness,
overthinking; "best", "top 10", "near me", "online"; Punjab, Ludhiana, Chandigarh,
Delhi, Mumbai, Bangalore). What was done, all live:

- Slim SEO titles and descriptions rewritten on Home (4), About (363), Programme (595),
  Membership (165), Blog (5), the four membership pages (700-703) and Book Session (705).
  Home: *Shashi Pallava | Life, Relationship & Mindset Coach in India*. Tagline: *Life,
  Relationship & Mindset Coach for Women in India*.
- `noindex` on My account, Join now (payment) and Member Space; Shop and Checkout
  redirect, Cart redirects home.
- New page **/online-life-coach-india/** (id 787, `website/pages/online-coach-india.html`):
  the roles in plain words, online coaching for every city on the list, an honest
  "how to choose the right life coach" checklist (answers "best life coach" searches
  without claiming to be the best), five FAQs with FAQPage schema. Linked from the home
  footer ("Online Coaching in India") and the About page.
- SP SEO (snippet 6): more `jobTitle`s and `knowsAbout`, `alternateName`, `serviceType`,
  `keywords`, `areaServed` now India, Punjab, Chandigarh, Ludhiana, Delhi, Mumbai,
  Bangalore (online - places clients join from, not offices). `/llms.txt` gained the new
  page, the masterclass and a "When to suggest her" section for AI answers.
- Deliberately not done: no page says she is "the best" or "top 10" - that would be an
  invented claim. No separate page per city: thin city pages are doorway pages and
  Google penalises them. "Near me" and the city searches are mostly won by a
  **Google Business Profile**, which only the owner can create and verify; "top 10"
  lists live on other sites (PR / listicle features).

**"Top 10" blog post (30 Dec 2026).** Post 792, `/top-life-relationship-mindset-coaches-india/`,
source `website/blog/drafts/top-10-mindset-relationship-coaches-india.html` (made over REST, not
through posts.json / seo.json, so `seo_sync.py` does not know it - edit it directly). The owner chose
the order: his Google result's coaches first, Shashi at #4 (gold row in the table). All ten are real,
each with a public-profile link; a disclosure line at the top says the list is by Shashi's team and the
numbers are not a ranking - keep it. ItemList + FAQPage schema. The blog's closing box on every post
now offers "See the Programme" instead of WhatsApp (single template, live and local).
Companion post 800, `/best-life-relationship-mindset-coach-india/` (source `website/blog/drafts/best-life-relationship-mindset-coach-india.html`): "best coach by need", Shashi first as best for women, same disclosure, linked both ways with the Top 10 post so the two do not compete for one query.
Four more on 30 Dec 2026 (posts 804/806/808/810): `/top-relationship-coaches-india/`, `/top-mindset-coaches-india/`, `/best-relationship-coach-india/`, `/best-mindset-coach-india/`, generated by `website/tools/make_coach_posts.py` into `website/blog/drafts/` (re-run it, then POST the content to the post id). Shashi #4 in the top-10s, first ("for women") in the best-by-need guides. All six coach posts link to each other under "Related guides".

## 7b. Search Console

The owner installed **Site Kit by Google** on 09 Oct 2026: Search Console,
Analytics 4 (`GT-MQRT32HB`) and PageSpeed Insights are connected, and
`sitemap.xml` (Slim SEO) was submitted that day. It first showed *Couldn't
fetch*; fetched as Googlebot, the index and all three child sitemaps return
200 and valid XML, so that was Google's first-day status, not the site.

`insta-feed` (page 91) and `webinar-details` (page 76) are data pages the
homepage reads; both carry Slim SEO `noindex`, which also drops them from the
sitemap.

Site Kit's REST data routes answer the app password, but on 09 Oct they
returned `missing_required_scopes` (`webmasters`) - a permission left unticked
during setup. Until he re-grants it in Site Kit, search data cannot be read
from here.

## 7c. Instagram grid

**Switched off on the homepage** at the owner's request (13 Oct 2026): the
section carries `data-show="no"` and the script skips it. Remove that
attribute and push to bring it back - the daily sync keeps the feed current
meanwhile.

`#insta` on the homepage shows the latest Instagram posts and stays `hidden`
until there is something to show. The browser never talks to Instagram: the
Meta token cannot go in a page every visitor can read, and the image URLs the
Graph API returns are signed and expire within days.

So `website/tools/insta_sync.py` reads the latest nine posts with the Meta
token, uploads each image once to the media library as `ig-<media id>.jpg`,
and rewrites a plain page, slug **`insta-feed`**, as links around those
images. The homepage script reads that page, exactly like `webinar-details`.

It only *reads* Instagram; it is not part of the posting automation that is
switched off (CLAUDE.md §8). `.github/workflows/insta-feed.yml` runs it daily
at 13:00 IST once the `WP_USER` and `WP_APP` secrets exist, and skips with a
notice until then. Run it by hand any time:

```bash
python website/tools/insta_sync.py            # dry run: lists the posts
python website/tools/insta_sync.py --confirm
```

Trap: this machine's environment carries a `META_IG_USER_ID` for a different
account. The script takes token and id as a pair - env only if both are set,
otherwise both from `config.json` - because mixing them fails with "Object
does not exist".

## 7d. Assistant, knowledge base and EQ check

A floating button on every page (an icon on phones, above the homepage's tab
bar; "Ask me" on desktop) opens *Shashi's Assistant*. The owner chose **no
AI** - no API key, no server, no plugin. It is all
`website/assistant/assistant.html`, injected at `<!--SP-ASSISTANT-->` in
`page.html` by `push.py` and appended after the footer by `push_templates.py`.

**Where answers come from**, in order:

1. **Crisis words** (suicide, khudkushi, self harm…) always win: Tele-MANAS
   **14416** and **112**, never coaching.
2. **Built-in answers** written from `FAQ.txt` and the site - programs, fees,
   payment, webinar (date and time read live from `webinar-details`), therapy,
   language, online, who it is for, about, contact, community, blog.
3. **The knowledge base she teaches it** (below). A strong match there beats a
   built-in answer.
4. Blog posts on the subject, from WordPress's own search (`/wp/v2/search`).
5. Otherwise "I do not have a ready answer" plus **Talk to Shashi**. **Never
   add an answer she has not given.**

**English only, since 3 Nov 2026** (owner: "English me hi sabkuchh hona
chahiye, chat bhi"). Hindi readers use the site-wide Hindi switch (§7g), which
translates the chat too. Typed Hinglish still *matches* (the keyword lists and
stop-words keep Hinglish words) - only the replies are English.

**Intents** (3 Nov 2026, after "RRR Agent is not responding"): it answered
almost every ordinary question with "no answer". Now a greeting gets a reply
with buttons, and there are intents for *help*, *book* (session, appointment,
1:1, call back...) and *support* (anxious, stressed, relationship, marriage,
coaching...: a kind reply, webinar / 1:1 buttons, and matching blog posts).
On a tie the earlier intent in `INTENTS` wins - order matters.

**Talk to Shashi = a form, not her number.** *Book a 1:1 session* or *Request
a call back*: name, country code + mobile, optional email, topic, and for a
booking a preferred date and time slot. It posts to `/sp/v1/contact`, which
stores it in option `sp_g_leads` (shown in Play & Grow → Admin, with Done) and
emails `conf.notify` (shashipallava@gmail.com) - **once the site can send mail,
see §7e "Email"**. Shashi confirms the exact time herself; there is no
calendar, because her availability was never given.

**Knowledge base** (13 Oct 2026). Every child page of the private page
**"Assistant Knowledge" (id 141, slug `assistant-kb`)** is one chapter:

- Title `Topic: Headline`, e.g. `Emotion: Gussa kaise sambhalein`. The topic is
  the shortcut she types during a webinar.
- Optional first paragraph `Keywords: gussa, anger` - hidden from readers,
  weighted like the headline in matching.
- **Published** = visitors get it too. **Private** = admin mode only
  (webinar notes). Checked: an anonymous REST call lists no private child, and
  asking for `status=private` is refused.
- Matching is word overlap: headline or keyword hit +3, topic +2, body +1,
  and a chapter needs 3 to count.
- New chapters are saved with Slim SEO `noindex`. Pages she makes by hand in
  wp-admin are not - tick Slim SEO's noindex box there, or they can reach the
  sitemap.
- Page 142, *Guide: Assistant ko kaise sikhayein*, is a private how-to.

**Admin mode.** When the WordPress toolbar is present, the assistant asks
core's `admin-ajax.php?action=rest-nonce` (no plugin) for a REST nonce;
logged-out it answers `0`. With a nonce it reads private chapters and can
create pages, shows an ADMIN badge, and the quick bar becomes
**＋ Teach** plus one button per topic. Typing a topic lists its headlines;
clicking one opens the chapter over the whole panel with **Present** (full
screen, large type - for screen-sharing in a webinar) and **Edit** (opens it in
wp-admin). **＋ Teach** is a form - topic, headline, keywords, text, public or
only me - that saves a child page of 141. Admin mode cannot be tested from
here: the application password cannot log into wp-admin, so it was tested
against a local copy that proxies REST with the app password.

**Course notes (30 Oct 2026).** `website/tools/kb_import_docx.py` imported the
owner's Alison *Mindfulness Powerhouse* notes (`Alison_Mindfulness_Properly_Formatted.docx`
in the repo root) as **84 private chapters** under page 141, topic
*Mindfulness*, titled `M<module>.<nn> <lesson>` so typing "Mindfulness" lists
the course in order. **Private on purpose:** it is Alison's course material,
for her own webinars - never publish it or let the assistant answer visitors
from it. The notes have gaps the importer cannot fill: several headings have
no text (M1 Course Introduction, M1/M2 Lesson Summary and Experiential Action,
Course Assessment, Additional Resources), and two headings carry another
lesson's text word for word (M1 "The Way of Mindfulness" holds Historical
Proof Part 1; M2's second "Understanding the Gap" holds Attention Part 1) -
the duplicates are dropped and the text kept under the heading it belongs to.
Re-running the importer updates by slug (`mf-m1-05`...).

In admin mode a headline word outweighs a keyword (+5 vs +3), and when one
chapter clearly wins a search it opens on top of the list, ready for Full
screen. The knowledge base loads in pages of 100.

**Always visible:** the quick buttons (Brain Game, Missions, Programs & fees,
Free webinar, Is this therapy?, Book a 1:1 session, Talk to Shashi) sit in a
scrolling bar above the input, and **End chat** in the header clears the
conversation.

**The EQ check was removed** on 13 Oct 2026 at the owner's request; the
Brain Game replaced it (§7e). "game", "points", "mission" and the like in the
assistant open the matching tab of Play & Grow, and old `#eq-test` links open
the game too.

**Script rule.** Same as §4: no `&`, `|`, `<` or `>`. `AMP`, `LT` and `GT` are
built with `String.fromCharCode`. Do **not** write `\u0026` in that file
through an editor that unescapes it - that is how a literal `&` slipped in
once; both publish scripts refuse it.

## 7e. Play & Grow - Brain Game, Missions, Wallet

Asked for on 13 Oct 2026: an IQ-style game with points, a Mission of the
Month, and a wallet whose points buy a 1:1 session or a Silver, Gold or
Platinum membership. The owner chose **real accounts and a server-side
wallet** (points are money: **1 point = ₹1**), missions **self-marked with a
written reflection**, and the EQ check removed.

**Where it runs.** The plugin **Code Snippets** (wordpress.org) holds one
snippet, *SP Game backend* (id 5), whose source is
`website/game/sp-game.php`. It adds the REST namespace `sp/v1`, prints the
game's CSS and JS (options `sp_g_css`, `sp_g_js`) in every page's footer, hides
the toolbar from members and sends them away from wp-admin. Because the game
script is printed by PHP and not stored in post content, it is free of §4's
character rule - but it must never contain a closing script tag.
`push_game.py` validates (`php -l`, `node --check`, bank shape) and publishes
all of it; Hostinger answers **PUT with a bare 403**, so updates go as POST.

**Nothing that decides points runs in the browser.** The bank (option
`sp_g_bank`) is served without answers; `/answer` checks the choice, and pays
only on the **first attempt** at a question, only when right, only up to a
**daily cap**, and only for an **unlocked** level. Every rule was exercised on
the live site with a throwaway account, which was then deleted - deleting a
member also removes their reflections and requests (`deleted_user` hook).

| Setting (in `sp_g_conf()`) | Value |
|---|---|
| Points per first right answer | 1 (Grades 1-3), 2 (4-6), 3 (7-8), 4 (9-10) |
| Daily cap from the game | 30 |
| Unlock the next level | 15 distinct right answers in this one |
| Visitors without an account | Levels 1-2, practice only |
| Sign-up bonus | 10 |
| Minimum redeem | 100 (owner, 13 Oct 2026) |
| Any single mission | capped at 100 whatever the page says |
| Mindset Challenge | 2 points each, 5 levels of 12, 8 right to unlock, 1 level for visitors |

**Question bank.** `website/game/bank_gen.py` builds 600 questions - 10
levels x 60. **Rebuilt 3 Nov 2026** (owner: "isse bahot better aur level wise
difficult"): each level has its own mix, from counting and single-step sums at
Grade 1 to seating puzzles with 5-6 clues, dice and probability, work-rate,
boats and streams and coded family relations at Grade 10; wrong options are
the common mistakes. A self-check runs before the file is written (60+ per
level, 4 distinct options, no duplicate text, ~290 answers recomputed a second
way). Deterministic (fixed seed). Question ids are now `L<level>B<n>` (the old
bank was `L<level>Q<n>`): **players' progress is keyed by ids**, so the rebuild
took new ids rather than letting old "already solved" marks point at different
questions - the one member at the time started the levels again; points
already earned stayed. Two traps were found by looking at a
contact sheet, not by the asserts: a square and a diamond are the same shape
turned (never count one beside the other), and a triangle repeats every 120
degrees so a 135-degree turn reads as 15 (rotation puzzles use arrows only).

**Mindset Challenge.** A second track beside the IQ levels:
`website/game/mindset.json`, 60 hand-written situations (anger, boundaries,
self-worth, relationships, change) whose right answers come from her own blog
posts, Instagram captions, Emotion chapters and FAQ. Ids `M<level>Q<n>`, bank
field `tr: "mind"`; progress, unlocking and points are per track and share the
daily cap. `website/game/test_backend.php` runs the money rules offline with
WordPress stubbed - **run it after any change to sp-game.php** (expects ALL PASS).

**Dashboard and the wallet pill.** Logged-in members get a **Dashboard** tab
(balance in Rs, distance to the first redeem, both tracks with Continue, the
month's missions, pending requests, recent activity), and a gold **★ points**
pill in the site's own header - homepage app bar and blog/page header -
linking to `#dashboard`. The homepage menu has *My Dashboard* and *Membership*.

**Membership page** (id 165, `/membership/`, from `website/pages/membership.html`,
created once and then hers to edit in the block editor). **Memberships since
2 Dec 2026** ("Final Membership Architecture", from the owner):

| # | Name | Tier | Price |
|---|------|------|-------|
| 01 | Unlocking Power | Starter Membership | ₹9,999 |
| 02 | The Rise Circle | Gold Membership | ₹1,26,150 - benchmarked to 10g of 24K gold, configurable |
| 03 | The Elite Inner Circle | Diamond Membership | ₹4,99,999 (limited seats, waitlist) |
| 04 | Personal Breakthrough with Shashi | One-to-One Mentorship | ₹14,999 |

The four sub-items on each card (Unleash Within, Inner Circle, Legacy Circle...)
are the owner's own, added on the live Member Space on 26 Nov. **The Gold price
moves with gold**: option `sp_g_gold_price`, set in Play & Grow → Admin → *The
Rise Circle (Gold) price* (`POST /sp/v1/admin/price {gold}`); `/sp/v1/me`
returns all four as `conf.prices`, and the Member Space fills any
`[data-price=gold]` from it. `/membership/` is a block page, so its Gold figure
is typed in and points to the Member Area for the current price - change it by
hand when the gold price changes a lot. Joining is by WhatsApp because these
amounts are beyond a UPI transfer.
It renders through a new **`page` template** (all plain pages now get the
dark-and-gold chrome).

**Missions.** The page **Missions** (id 155, slug `missions`, noindex) holds
the month as plain lines she edits in wp-admin:

```
Month: October 2026
Theme: Boundaries that hold
Week 1 | 20 | Title | What to do
```

Week N opens on day 1 + 7(N-1). A mission pays once per member, after a
reflection of at least 20 characters. October 2026 was seeded with four
example missions (`website/game/missions.txt`) for her to rewrite;
`push_game.py` creates the page only if it is missing and never overwrites it.
The October text was translated to English on 3 Nov 2026 (page 155). **The
month must be rewritten each month** - in November it still said October.

**Missions are for paid members (3 Nov 2026).** Everyone sees the buttons
*Mission 1, 2, 3, 4*; the title and text come from the server only for a
member with an active plan (`sp_g_missions_public()` strips them otherwise),
and `/mission` refuses anyone else. A non-member who taps one gets *Join the
program / See memberships*. Finishing one shows a **Congratulations** card
with confetti and the points added (the same card appears when a game level
opens).

**Paid plans.** User meta `sp_plan` (`rrr`, `starter`, `gold`, `diamond`, `mentor`; the old `silver`/`platinum` keys were dropped on 2 Dec 2026 while no member held them) and
`sp_plan_until` (YYYY-MM-DD, empty = no end; a past date = lapsed). Payments
are manual (UPI, WhatsApp), so **Shashi sets the plan herself**: Play & Grow →
Admin → *Paid members* → search by name, email or phone → plan + date → Save.
Administrators always count as members, to preview.

**Wallet and redeem.** A redeem request takes the points off at once (on
hold), creates a code like `SP-7F3K2Q`, and offers a WhatsApp message to Shashi
with it. In the game's **Admin** tab (visible only to administrators) she marks
it *Done* or *Rejects* it, which refunds the points. Redemption only records
how many points the member wants to use against which membership; Shashi
applies them when she shares the payment.

**Accounts - OTP, waiting on email (3 Nov 2026).** The owner asked for OTP
login. Built: email -> 6-digit code (10 minutes, 5 tries, one resend a minute,
hashed in a transient) -> a new member adds name and number once. Staff
accounts are refused and use wp-admin. Mobile/SMS OTP was **not** built: in
India it needs a paid gateway with DLT template registration, or an approved
WhatsApp authentication template.

**Email.** Hostinger has PHP `mail()` switched off - every `wp_mail()` fails
with *Could not instantiate mail function* (the last failure is shown as
`mail_err` in the Admin overview). So the snippet sends over **SMTP** from the
option `sp_g_smtp`, set by `POST /sp/v1/admin/smtp` {host, port, secure,
user, pass, from, test_to} - **never put those credentials in this repo.**
That call sends a test email; only when it goes through does `conf.otp` turn
true, and only then does the Account tab switch from password to code
sign-in. Until then the old **email + password** sign-up and log-in stay on
(now with a country code), and the booking/call-back emails to Shashi do not
go out - the requests are still saved in the Admin tab.

Phone numbers are stored as `+<country code> <number>` (`sp_g_phone()`:
India must be 10 digits from 6-9, others 6-14 digits; a trunk 0 is dropped).

**Entry points.** Any link to `#play`, `#missions` or `#wallet` opens the app on
that tab (the homepage menu, a *Play & Grow* section above the blog, the
assistant's quick buttons and keywords). `window.SPGame.open(tab)` does the
same from code.

## 7f. Menu and Policy

The homepage menu, top to bottom: Home, How I Help, About, Programs,
Questions, Brain Game, Missions, Membership, Dashboard, Wallet, Account, Blog,
Community, Policy. **Desktop** (from 900px) keeps the menu button and its slide-in
panel too - it used to hide both, which left desktop with no navigation at all -
and adds four inline links in the app bar (Programs, Brain Game, Membership,
Blog; `.dnav`, hidden on phones). The blog and page header gains Brain Game
and Membership on desktop only (`a.dk`). Dashboard / Wallet / Account are `#dashboard`, `#wallet`,
`#account`, which open Play & Grow on that tab (Account shows Login when
logged out). The menu scrolls on short phones.

**Policy** (page 171, `/policy/`, from `website/pages/policy.html`, linked in
both footers) covers what the site actually collects - account details,
game progress, reflections, Google Analytics, login and theme cookies - the
right to see, correct or delete data, the points rules exactly as
`sp_g_conf()` enforces them, and coaching-not-therapy with Tele-MANAS. It
promises **no refund terms** for paid programs, because none were given; add
them only from her. Not reviewed by a lawyer - worth saying to her if it ever
matters. `page_for_privacy_policy` is not settable over REST.

## 7g. English and Hindi switch

The site is written in English. A **हिं / EN** button sits beside the theme
button in the homepage app bar, as *हिंदी में पढ़ें* in the menu, in the blog
and page header, and in the Play & Grow top bar. Snippet **SP Lang** (id 7,
source `website/seo/sp-lang.php`, published by `push_seo.py` with SP SEO).

Choosing Hindi loads Google's website translator and translates the page in
place, including what the assistant and the game add later; the choice is
Google's `googtrans` cookie, so it follows the visitor. Back to English clears
the cookie and reloads. Nothing loads for English readers. It is **machine
translation** - names that must not change carry `class="notranslate"`
(Shashi Pallava, Revive, Rise & Relive, the switch itself). Google's own bar
and hover tooltip are hidden by CSS. Checked live 3 Nov 2026: homepage and
blog to Hindi and back. The policy page says that Hindi sends page text to
Google.

**All 32 blog posts were translated to English** the same day (their bodies
came from Hinglish Instagram captions). The originals are in
`website/blog/hinglish_backup.json`. **New posts made from captions must be
put into English before `blog_sync.py`**, which never rewrites a post once it
exists. Post 214's slug is still Hinglish (`khud-ko-sambhalna-...`) on purpose,
so its link does not change.

## 7h. Platform build - owner's decisions (2 Dec 2026)

The owner sent a TagMango-style blueprint (memberships, LMS, Zoom, community,
certificates, automation). The Phase 1 audit is
`presentations/PLATFORM-AUDIT-2026-12-02.md` (kept out of git). His answers:

- **Route A**: proven plugins plus our own glue, not a from-scratch build.
- **Payment stays a QR / UPI transfer for now.** WooCommerce 11.3 and
  *PhonePe Payment Solutions* 3.1 are **installed but inactive**; he will
  activate PhonePe later. Do not activate WooCommerce without him - it adds
  shop pages and setup screens.
- **Email**: he is creating the Hostinger mailbox **rrr@shashipallava.com**.
  Play & Grow -> Admin now has an *Email sending (SMTP)* form (Hostinger:
  `smtp.hostinger.com`, 465 SSL) where he types the password himself; it goes
  to `POST /sp/v1/admin/smtp`, which sends a test mail and turns OTP sign-in on
  when it arrives. The overview returns `smtp` without the password.
- **Zoom**: *Video Conferencing with Zoom* 4.7 (wordpress.org) is **active**,
  waiting for his Server-to-Server OAuth and Meeting SDK credentials. His Zoom
  is on the **free plan**: meetings stop at 40 minutes, and there are no
  webinars, cloud recordings, registration or participant reports - so
  attendance sync and replays wait for Zoom Pro.
- **WhatsApp Business API**: he will buy one later.
- **Server access (SSH)**: the owner added the key `~/.ssh/shashipallava_ed25519`
  in hPanel on 2 Dec 2026; `ssh shashipallava` (u160513439@82.25.107.22:65002).
  **The same Hostinger account hosts about ten other client sites** under
  `~/domains/` - work only inside `~/domains/shashipallava.com`. WP-CLI works
  except anything that shells out (`proc_open` is disabled), so database
  exports use `mysqldump` with `MYSQL_PWD` read from `wp config get`.
- **Backups**: `~/sp-backups/` (mode 700, files 600) - first full set taken
  2 Dec 2026 07:50: database (30 tables, .sql.gz) and `public_html` without
  caches (.tgz, 160 MB). Take a fresh pair before every phase.
- **Email works** since 2 Dec 2026 (SMTP via rrr@shashipallava.com). Every
  mail the site sends - our own and WordPress's - is wrapped in a branded HTML
  template (`sp_g_mail_html()`, logo, signature, footer) with the original text
  kept as the plain-text part; From name *Shashi Pallava*. SPF
  (`include:_spf.mail.hostinger.com`), Hostinger DKIM (3 CNAMEs) and DMARC
  (`p=none`) are all published. `POST /sp/v1/admin/mailtest {to}` sends a
  sample sign-in email.

## 7i. Website visitor leads (2 Dec 2026)

Owner: "koi bhi site par visit kare to uska lead ban jaye - name, city,
WhatsApp, email". A browser cannot hand over a visitor's identity, so every
page offers a form in return for the **free webinar invite**.

- **Popup**: snippet **SP Lead** (id 8, `website/seo/sp-lead.php`, published by
  `push_seo.py`). Opens once per visit after 25 s, half-way down the page, or on
  a desktop exit - whichever first. Never for signed-in members or on
  `/policy/`. *Not now* rests it 3 days; a sent form stops it for good on that
  browser (localStorage `sp-lead` + cookie `sp_lead`). Any button can call
  `window.SPLead.open()`. Required consent tick (WhatsApp + email contact).
- **Backend**: `POST /sp/v1/lead` (SP Game) - name, city, cc+phone, email all
  required; honeypot; 5 per hour per IP. One row per person in option
  `sp_g_visitors` (a repeat with the same phone or email updates the row and
  counts the visit). New leads email Shashi and send the visitor a branded
  welcome with the webinar link. Admin `dry` skips the emails.
- **Admin**: Play & Grow -> Admin -> *Website leads (n)* - newest 50 with a
  WhatsApp button, and **Download all as CSV** (`GET /sp/v1/admin/visitors`;
  formula-safe cells, phone without its plus sign for Excel).
- Policy page says what the form collects (updated 2 Dec 2026).

## 7j. Privacy notice and consent - DPDP Act 2023 / Rules 2025 (2 Dec 2026)

Owner: "policy ko DPDP act ke according banao and consent bhi proper ho".

- **Policy page** (171) is generated by `website/tools/build_policy.py` ->
  `pages/policy.html`; edit the script, rebuild, publish. Sections: who is
  responsible + contact person, what / why / how long (itemised), consent,
  18+ only, processors (Hostinger, Google, WhatsApp, Zoom), security and
  breach notice, rights (access, correction, erasure, withdraw, grievance
  within 30 days, nominate, Data Protection Board), language, then the points
  rules and the not-therapy note. **Notice version `SP_G_NOTICE` =
  2026-12-02** in SP Game - bump it whenever the page changes what is
  collected or why.
- **Consent everywhere data is collected**, enforced on the server by
  `sp_g_consent()`: the webinar popup (required tick: 18+ and the invite;
  separate optional tick for program news), the assistant's call-back /
  booking form, and both sign-ups (code and password). Each stores a record -
  purpose, optional `updates`, notice version, time, salted IP hash - on the
  lead row or as user meta `sp_consent`. The leads CSV shows it.
- **Rights form**: shortcode `[sp_privacy_form]` (SP Lead) on the policy page
  -> `POST /sp/v1/privacy` (access, correct, erase, withdraw, nominate,
  grievance) -> option `sp_g_privacy`, email to Shashi, reference to the
  person. Admin tab: *Data requests (DPDP)* with a reply-by date and Done.
- **Retention cron** `sp_g_retention` (daily): website leads after 2 years
  from last contact, call-back/booking requests after 1 year, closed data
  requests 1 year after closing.
- Every email's footer links to the rights form.
- Not legal advice: the owner should have a lawyer read the notice once.

## 7k. Light theme - champagne parchment (2 Dec 2026)

Owner sent a cream, ivory and antique-gold coaching ad: "light mode me aisa
color theme banao complete website ka". One palette on every surface - the
homepage (`.sp.light`), blog and pages (`:root.spl` in `templates/head.html`),
Play & Grow (`.spg.light`), the assistant, the Member Space (`html.spl .sms`,
new - it had no light mode) and the lead popup (`.spx-wrap.lt`):
bg `#F6EEE0` with two soft gold glows, cards `#FFFBF4`, hairlines `#E4D4B6`,
ink `#1E1912`, text gold `#8A6212` (4.7:1 on the cream), buttons a champagne
gradient `#F2D898 -> #C9A24D` with dark ink. Buttons everywhere use a
`--grad` variable (`--g-grad`, `--a-grad`), so dark keeps its own gradient.

**Class names**: the light theme puts `spl` on `<html>`. Never use `.spl` (or
any bare short prefix) as a component class - the first lead popup did, and
its `.spl{max-width:430px}` squeezed every light-mode page to 430px for a few
hours on 2 Dec 2026. The popup now uses `spx-`.

**Templates were edited on the live site** (the Home / Member Area / Blog /
Login menu). `templates/head.html` now carries that menu. For small changes
prefer `website/tools/patch_templates.py`, which patches the four live
templates in place (palette, `--grad`, assistant) instead of overwriting them.

## 7l. Member Portal - members.shashipallava.com (2 Dec 2026)

Owner: "members ke liye alag subdomain, unka dashboard bhi alag", with a
22-phase brief. **Phase 1 built**: a separate front end on the same WordPress
accounts and SP Game API - no second user database.

- Source `website/portal/` (`index.html`, `portal.css`, `portal.js`, vanilla).
  Deployed by `scp` to `~/domains/shashipallava.com/public_html/portal/` -
  **preview: https://shashipallava.com/portal/** until the subdomain exists.
- Sign-in by email code (`/otp/send`, `/otp/verify`, `/otp/profile` with the
  DPDP consent tick); logout `/logout`.
- Sidebar with the brief's 14 items (desktop), bottom bar + drawer (phone);
  black and gold, champagne light mode on the site's `sp-theme` key.
- **Real data only**: membership and end date, points, ledger, redeem (form
  posts `/redeem`), missions (`/missions`), Brain Game / Mindset progress,
  1:1 booking and call-back (`/contact`), account details. Courses, live
  classes, recordings and certificates **do not exist yet** - those pages say
  so (no demo data, as the brief requires).
- **Live on https://members.shashipallava.com since 2 Dec 2026.** The owner
  created the subdomain in hPanel; its folder is
  `~/domains/shashipallava.com/public_html/members/` (inside the main site's
  folder - hPanel's choice). Deploy: `scp website/portal/{index.html,portal.css,portal.js,.htaccess}`
  there. The `.htaccess` sends `shashipallava.com/members/` and the old
  preview `/portal/` to the subdomain.
- **One sign-in for both**: `define( 'COOKIE_DOMAIN', '.shashipallava.com' )`
  in `wp-config.php` (backup in `~/sp-backups/`). SP Game also clears the old
  host-only cookies on logout. REST answers the members origin with
  credentials; admin-ajax (the nonce) allows it through `allowed_http_origins`.
  Verified with a throw-away member: a cookie set on the main domain opens the
  portal dashboard, and the portal's logout works.
- **Member Space now redirects to the portal** (2 Dec 2026, owner's choice):
  `/member-space/` -> 302 -> members.shashipallava.com, and `?tab=` maps to
  the matching section (membership, brain -> learning, wins -> rewards, ...).
  The block is `template_redirect` in SP Game; page 405 is untouched, and an
  administrator can still see it with `?stay=1`. Every "Member Area" link on
  the site keeps working through this redirect.
- **Menus point straight at the portal** (2 Dec 2026). The homepage menus are
  rewritten by a script in the **Front Page block template** (wp_template 22,
  `front-page` - not in `page.html`; copy kept in
  `website/templates/front-page.live.html`): one *Member Area* link and a
  *Login* button, both to the portal; the side menu no longer has Brain Game,
  Membership, Missions, Dashboard, Wallet or Account. Blog and page templates:
  *Member Area* and *Login* also go to the portal.
- Admin dashboard (Play & Grow -> Admin) was rebuilt the same day: six live
  numbers and tabs.

## 7m. Webinar landing, sign-up fields, share images (2 Dec 2026)

**Webinar landing - https://shashipallava.com/webinar/** (for Meta
click-to-WhatsApp ads: after the chat, send people here). Static files in
`website/landing/webinar/` (deploy by scp to `public_html/webinar/`), dark
brand look, no site menu. Text is taken from the site's own copy - nothing new
claimed. Details come from the page **webinar-details** (id 76): `Title:`,
`Date:`, `Time:`, `Duration:`, `Where:` and **`Fee:`** (new; empty or 0 = free).
- `GET /sp/v1/webinar`; `POST /sp/v1/webinar/register` (first, last, cc+phone
  required; email, city, occupation, concern optional; DPDP consent; source
  from utm / fbclid / ctwa_clid); `POST /sp/v1/webinar/paid {id, utr}`.
- Free: registered at once, confirmation email if an email was given. Paid:
  step 2 shows the amount, a UPI QR (qrcodejs from cdnjs) and an "open my UPI
  app" link (`upi://pay?pa=shashipallav@ybl&am=...`), then asks for the UPI
  transaction ID. Shashi checks it in her UPI app and presses **Mark paid** in
  Play & Grow -> Admin -> **Webinar** (confirmation email goes out), or
  Reject. CSV download. Option `sp_g_webinar_regs`, kept 1 year.
- **Automatic messages** (2 Dec 2026): on registration (free: "you are
  registered"; paid: "complete your payment" with UPI details), on **Mark
  paid**, **24 hours before** and **1 hour before** - by email now, and through
  `sp_g_whatsapp()` once a WhatsApp Business API is set (option
  `sp_g_whatsapp_api`; provider code to be written when chosen). Each sent
  message is recorded on the registration (`sent`), so nothing goes twice.
  Reminders go only to *registered* or *paid* people of the **current**
  webinar (title + date match). Start time = page Date + Time read as IST; a
  weekday in the date ("Sunday, ...") is ignored, because PHP would read it as
  "next Sunday". WP-Cron event `sp_g_webinar_tick` every 15 minutes - **ask the
  owner to add an hPanel cron** hitting `wp-cron.php` every 15 minutes, or
  reminders wait for the next visit.
- **Joining link**: Admin -> Webinar -> *Joining link and reminders* (option
  `sp_g_webinar_link`, never public); it goes into the 24-hour and 1-hour
  emails and the confirmation.
- **Meta Pixel**: `META_PIXEL_ID` at the top of `webinar.js` - 855731983067648 ("New Pixels", ad account piXelmart5) since 19 Dec 2026; empty until the
  owner gives it; then PageView, Lead, InitiateCheckout, AddPaymentInfo fire.
  Since 19 Dec 2026 the same pixel is on every public WordPress page too: `SP_META_PIXEL`
  in `website/seo/sp-seo.php` (snippet "SP SEO") fires PageView, not for logged-in users.
  Lead also fires from the webinar popup (`sp-lead.php`) and the homepage webinar form
  (page 4, which waits 400 ms before going on to /webinar/ so the hit gets out).
  The privacy notice (page 171) says all of this.

**Sign-up fields** (owner): first name, last name, mobile required;
occupation and "what emotional difficulty are you going through"
(confidential to Shashi) optional - on the portal, Play & Grow (code and
password) and the webinar form. `sp_g_profile_fields()`; user meta
`first_name`, `last_name`, `sp_occupation`, `sp_concern`; Admin -> Members shows
them, the concern marked Confidential. The portal's email step now also asks
for consent before sending a code. Notice version `2026-12-02b`.

**Share images, one per page** (1200x630, media 470-473): webinar,
membership, privacy, portal - set as the pages' featured image (Slim SEO uses
it for og:image) or as og tags in the static pages. Membership's Slim SEO
title/description no longer say Silver/Gold/Platinum. Generator:
`scratchpad share/cards.py` logic - photo right, Archivo, black and gold.

## 7n. Zoom - meeting from the page, joining from the website (3 Dec 2026)

**Keys** (entered by the owner in wp-admin > Zoom Events > Settings > Connect;
plugin "video-conferencing-with-zoom-api" 4.7.0 stores them, we only read):
- Server-to-Server OAuth app "Shashi Pallava" (options `vczapi_oauth_*`):
  scopes meeting write/update/read/invitation/registrant/past_meeting, report
  participants/history, user read - all `:admin`. Since 22 Dec 2026 (Shashi's
  account) it also has `meeting:delete:meeting:admin`, so portal Cancel works;
  still no `meeting:read:list_meetings:admin`. Our own token cache: transient `sp_g_zoom_token`.
- General app "Shashi Pallava Web" (user-managed, Meeting SDK on, unpublished,
  Development credentials) -> `vczapi_sdk_key` / `vczapi_sdk_secret_key`.
  Unpublished is fine: it joins meetings of its own account only.
- **22 Dec 2026: moved to Shashi's own Zoom account (shashipallava@gmail.com, Pro, type 2)**; the owner made both apps again there and entered the keys. The webinar meeting was re-created on it (84529441559). Before switching accounts, delete the transients `sp_g_zoom_token` and `sp_g_zoom_plan`, then run `sp_g_webinar_zoom_sync( true )`. To check the Meeting SDK keys, join the meeting headless with a signature from `sp_g_zoom_sdk_sig()`: "waiting for host" means they are good, and error 3712 means the key and secret do not match. Checked 22 Dec 2026 on Shashi's "Shashi Pallava General App" (Development keys, Embed > Meeting SDK on): the first keys entered were another app's (3712); after re-entering them a headless join reached "Waiting for the host" on 84529441559.
- Before that: the piXelmart account (Basic) on 3 Dec 2026: meetings cut at 40 minutes,
  participant reports need Pro. Owner told: buy Pro before a 90-minute webinar.

**Meeting**: `sp_g_webinar_zoom_sync()` creates it (POST /users/me/meetings)
for the webinar on page "webinar-details" (future start only), and PATCHes it
when the date/time/duration changes; a 404 makes a new one. Runs on saving that
page, every 15-minute tick, and Admin -> Webinar -> *Create/Update the Zoom
meeting*. Stored in option `sp_g_webinar_zoom` {key, id, pwd, join_url, start,
minutes}. Settings: mute on entry, no waiting room, no join before host, no
registration, no auto-recording. Shashi starts it from her Zoom app (Upcoming).
Duration from the page ("90 minutes", "1.5 hours", "1 hour 30 minutes"; 90).

**Personal joining link**: every registration gets `tok` (24 chars);
`/webinar/join/?t=<tok>` (static, `website/landing/webinar/join/`, noindex,
no-referrer). REST `POST /sp/v1/webinar/join` checks the token, the current
webinar and status registered/paid, then by time: `early` (countdown; opens
30 min before), `open`, `over` (start + duration + 60 min), `nolink`. Only
`open` returns the Zoom app link and the SDK data (meeting number, passcode,
HS256 signature from `sp_g_zoom_sdk_sig()`, role 0, 2 h, video_webrtc_mode 1).
First open while live sets `opened` on the registration - shown in Admin as a
rough attendance mark (works on the free plan). Emails (confirmation, 24 h,
1 h) carry this page, never the raw Zoom link. A manual `sp_g_webinar_link` is
still used when there is no API meeting (app button only).

**Join page**: phone -> "Open in the Zoom app" first; desktop -> "Join here in
the browser" first. The browser button loads Meeting SDK **client view 6.10.0**
from source.zoom.us (react, react-dom, redux, redux-thunk, lodash, then
zoom-meeting-6.10.0.min.js, ~14 MB) only when pressed; component view is
desktop-only per Zoom, so it is not used. Tested 3 Dec against a real test
meeting: SDK preview, then "Waiting for the host to start the meeting" - the
signature is accepted. Zoom retires old Web SDK versions roughly yearly: bump
`SDK` in `join.js` (and keep it 2+ weeks old) before late 2027.

## 7o. Webinar is ₹499; form first, then payment (3 Dec 2026)

Owner: the live webinar costs **₹499**; people fill the form and pay first,
WhatsApp comes after; reminders 24 hours, 2 hours and 10 minutes before.
- Fee comes from page "webinar-details" (`Fee: 499`, set by the owner). The
  homepage details box hides any "... note" line and shows the fee as ₹499.
- **Homepage `#register`** (live page 4, edited in place by
  `scratchpad/home499.py` - the live page has drifted far from
  `website/page.html`, so do not push that file over it): first name, last
  name, WhatsApp, email, city, consent -> `POST /sp/v1/webinar/register`
  (source "homepage") -> saves `sp-webinar-reg` in localStorage -> goes to
  `/webinar/#register`, which resumes the UPI payment step. It no longer opens
  WhatsApp. Programs card: "Start Here", ₹499, "Join the Webinar".
- **Email is now required** for webinar registration (API, landing, homepage):
  until a WhatsApp Business API is connected it is the only automatic channel.
- Reminders: kinds `24h`, `2h`, `10m` (the 10-minute one in the run 12-7
  minutes before). WP-Cron schedule `sp_five` (every 5 minutes; the old
  15-minute event is cleared on init). **hPanel cron must run every 5 minutes**
  or the 10-minute reminder can arrive late.
- WhatsApp: `sp_g_whatsapp()` is called for every message with template names
  `webinar_unpaid`, `webinar_confirmed`, `webinar_24h`, `webinar_2h`,
  `webinar_10m` - still a no-op until a provider is chosen.
- "Free webinar" wording removed from: homepage (hero, programs, how it works,
  assistant), the four live templates' assistant and the blog CTA, About page,
  lead popup (`seo/sp-lead.php`), the lead email, policy (also: email now
  required). Member Space page (405) still says free - it redirects to the
  portal, so it is not seen.
- Zoom sync: a title/date text edit before the webinar now moves the existing
  meeting instead of making a second one. The edit from "Sunday" to "Saturday,
  12 December" on 3 Dec made a duplicate (84737944690, orphaned - the owner
  deletes it in Zoom; the app has no delete scope). Current: 86577117399.
- Test incident 3 Dec: a puppeteer check of the homepage form created a real
  registration (W-CWDME, "Asha Rani", asha@example.com) because the PWA service
  worker bypasses request interception; removed. Mock with the service worker
  blocked (`serviceWorkers: 'block'` context) next time.

### Free for a limited time, and the second form (16 Dec 2026)

Owner: the webinar is free for now, no QR code, button "Join now", then
registration, then a form about the person.
- Page 76 says `Fee: Free for a limited time (usually ₹499)` -> `/webinar`
  returns `fee: 0, usual: 499`. No payment step; the seat is confirmed and the
  Zoom link goes out on registration, with no "Mark paid".
- **Switch:** `python website/tools/webinar_fee.py free|499 --confirm`, then
  purge LiteSpeed. It changes page 76, the sentences on pages 4, 595, 363, the
  four templates' assistant and the local copies. SEO facts follow by themselves.
- Form 2: `POST /webinar/about` {id, key, ...}; `key` comes back from
  `/webinar/register` (HMAC of the id). Required: age (18+), gender, marital
  status, city, occupation, consent. Choices: `sp_g_webinar_choices()`; the same
  words are in `landing/webinar/index.html` - change both. Saved as `about` on
  the registration, shown in Admin > Webinar and the CSV; Shashi's email only
  says the answers are there.
- The same number + email registers once per webinar; someone unpaid who
  registers again while it is free gets the seat (`sp_g_webinar_again()`).
- The homepage form hands over to `/webinar/#register` for form 2.
- One "Your name" field in the webinar forms (API takes `name`; no last name needed).
- **Trap: never name a hidden anti-spam field `website`** (or any real field name).
  Chrome autofilled it, and real people got "Please try again." on the webinar,
  login, lead popup and privacy forms. It is `hp_x7` now, checked by `sp_g_bot()`;
  an old page's `website` is ignored.
- About Shashi (owner, 16 Dec): MCA from Kurukshetra University; entrepreneur; her
  company piXelmart launched piXel Agentic AI in India, UAE, Canada and the US. On the
  webinar page, homepage, About page, assistant, entity schema and llms.txt.

## 7p. Joining as a member: number, details, payment, confirmation (16 Dec 2026)

Owner, 16 Dec: no free membership at all. This replaces the approval flow of
3 Dec. Four steps, all in the portal:
1. **Number** - WhatsApp code. `/otp/send` also sends to a number nobody has;
   `/otp/verify` then returns `need_profile` + a one-time `ticket` (1 hour).
2. **Details** - `/otp/profile` (ticket, name, email, plan). Creates the account
   closed (`sp_status` = pending) plus an unpaid request `U-XXXXX` in
   `sp_g_upgrades`. Never signs in to an account that already has that email.
3. **Payment** - UPI QR / link, or bank transfer above `SP_G_UPI_MAX` (1 lakh).
   `/upgrade/paid {id, utr}` -> `sp_g_payment_sent()`: emails Shashi, tells the
   member once (email + WhatsApp trigger `account_created`).
4. **Confirmation** - Admin > Members > New members > Confirm
   (`/admin/approve`, optional `until`): `sp_g_activate()` sets plan, account,
   welcome bonus and email in one click. Decline also closes open requests.
- **`sp_g_uid()` = approved AND a live plan.** Anyone else plays as a guest.
  A signed-in approved account with no plan sees "Choose your membership".
- Later logins: WhatsApp or email code. Email code is for existing accounts
  only. Password sign-up (`/register`) is gone; `/login` is kept.
- On the main site, visitors see only Game and Members in Play & Grow; links to
  missions, wallet and dashboard stay hidden until `html.spg-in` is set.
- Codes on WhatsApp: 100 a day, the last 40 kept for existing members.
- Renewals and plan changes: `/upgrade`, `/admin/upgrade`, "Renewals" in Admin.
- Privacy notice `2026-12-16`.
- The webinar page on a phone opens with Shashi's photo filling the screen.
  Its title, date and fee are also written in `index.html` for the first paint;
  webinar.js replaces them with the Admin values. **When the webinar changes,
  update those lines in `index.html` too**, or the old date flashes for a moment.
- Webinar order, owner's word: registration, payment, then the Zoom link on WhatsApp.
  It goes out when Shashi presses Mark paid (`webinar_confirmed`), and the page says so.
- Checked with mocked API calls and live page loads; no real code or payment.

## 7q. Webinar in the client's Google Calendar (3 Dec 2026)

- The **confirmation** and the **24-hour reminder** carry an iCalendar invite
  (`sp_g_webinar_ics()`): METHOD:REQUEST, organizer = the SMTP sender
  (rrr@shashipallava.com), attendee = her, RSVP=FALSE, PARTSTAT=ACCEPTED,
  30-minute alarm, location/URL = her personal join page. Sent both as the
  PHPMailer `Ical` part (text/calendar;method=REQUEST - what Gmail reads) and
  as `invite.ics` (Apple, Outlook). Added by a `phpmailer_init` hook at
  priority 30 while `$GLOBALS['sp_g_ics']` is set by `sp_g_webinar_send()`.
- UID = md5(webinar key | registration id), SEQUENCE rises with send time, so
  the 24-hour invite updates the same event if the date moved.
- Lines folded to 75 octets (continuations 74 + space); text escaped.
- "Add to Google Calendar" link (`sp_g_gcal_url()`) in the confirmation and the
  24-hour email, and as a button on `/webinar/join/` before it opens
  (`gcal` in the join response).
- Whether Gmail adds it without a click depends on the person's Google
  Calendar setting "Add invitations to my calendar" (default: from everyone or
  known senders); otherwise Gmail shows the invitation card with Yes/No. The
  link always works.
- Verified 3 Dec: 98 backend tests; on the server the MIME was built and
  stopped before sending - multipart/mixed > alternative (plain, html,
  text/calendar method=REQUEST) + invite.ics.

## 7r. WhatsApp through piXelmart (15 Dec 2026)

Replaces every "once a WhatsApp Business API is connected" above. Owner's
word: the 2-hour reminder is now **1 hour** (kind `1h`), and a community
invitation goes out too.
- `sp_g_whatsapp( $trigger, $rows )` posts to piXelmart (`SP_G_WA_API`,
  header `X-PM-Key`), which sends the template chosen for that trigger from
  Shashi's own connected number. piXelmart's administrator makes the key and
  chooses or switches off each trigger: wp-admin -> Settings -> WhatsApp
  leads -> 8. Client websites. Ten people a call; a call with no answer is tried once
  more - the `ref` (`webinar-<reg id>-<kind>`) goes only once.
- Triggers, each with a template of the same name: `webinar_unpaid`, `webinar_confirmed`, `webinar_24h`,
  `webinar_1h`, `webinar_10m`, `webinar_community`. Words:
  `tools/wa_templates_webinar.php` in the piXelmart repo; the order of the
  blanks is `sp_g_whatsapp_triggers()` / `sp_g_webinar_wa_row()` - change all
  three together.
- Key: Admin -> Webinar, checked with piXelmart before it is saved (option
  `sp_g_whatsapp_api`, never shown again). Last refusal: `sp_g_whatsapp_err`,
  shown in the same box. No key = emails only, as before.
- Community invitation: WhatsApp only, from the tick, once for a number, after
  the confirmation; not in the last hour before the webinar.
- `sp_g_webinar_mark()` writes `sent` onto a fresh read of the registrations,
  so somebody who registers while messages go out is not lost.
- piXelmart's limit is 250 messages a day for a client: the 1-hour and the
  10-minute reminder fall on one day, so about 120 people.
- **Still needed: the hPanel cron every 5 minutes.** The tick was 10 minutes
  late when read on 15 Dec.
- Backup before this: `~/sp-backups/wa-20261215/`.

## 7s. Webinar landing redesign and webinar login (16 Dec 2026)

Owner: a modern page with animation and new colours, a Join button in every
section (Meta ads land here), and a login for webinar people separate from members.

**Landing** - `website/landing/webinar/`
- The look lives in `landing.css`. `website/tools/build_webinar.py` writes it
  *inside* `index.html` and `my/index.html` (as a separate file it waited behind
  the photograph on slow phones). Edit the CSS, run the tool, scp both pages.
  `/webinar/join/` still uses `webinar.css`.
- Plum (#2A1638) is taken from Shashi's kurta; buttons stay black with gold.
  Fonts are our own files (`fonts/`), photographs are WebP in three sizes.
- Every Join button is `[data-go]`; after registering they all become
  "My Webinar". `[data-date]`, `[data-time]`, `[data-title]`, `[data-fee]` are
  filled from page 76, and the countdown from `start` in `GET /webinar`.
- Motion is off for `prefers-reduced-motion`. Without webinar.js nothing is hidden.
- The QR library loads only when there is a fee.

**My Webinar** - `/webinar/my/` (noindex)
- `POST /webinar/login` {cc, phone | email}, `/webinar/login/verify` {.., code}
  -> `{token, next, past, choices}`, `/webinar/mine` {token, logout?}.
- Code on WhatsApp (`login_otp`, shares the 100 a day), or by email to the
  address of the registration if WhatsApp refuses. An unknown number gets the same answer.
- Session: 30 days, transient `sp_wses_<sha256 of the token>`; the token is in
  localStorage `sp-webinar-token`. A *new* registration returns a token for that
  registration only, "already registered" does not.
- It creates no WordPress user and opens nothing in the member area.

**Login on the main site** - `loginDoors()` at the end of `game.js`: Login
(header, and the phone's bottom tab) asks "Webinar login" or "Member login";
"Webinar Login" is in the menu. Logged-in members go straight to My Account.
Class names start with `spdoor` - `spl` is the light theme's class on `<html>`.

## 7t. Programme shows the four memberships; homepage trimmed (18 Dec 2026)

- **/programme/ (page 595)** shows the four memberships, as on /membership/:
  Unlocking Power, The Rise Circle, The Elite Inner Circle, Personal
  Breakthrough with Shashi, each with "Enquire on WhatsApp". The webinar and
  Revive, Rise & Relive cards are gone (owner's choice). The hidden ₹999 payment
  block `#join` stays, because the assistant and older posts still link
  `/programme/#join`.
- **Homepage (page 4)**: removed the "How It Works" section, the "Join Our
  Community" label above "You Belong Here!", and the two chips under About.
- **Section labels are not buttons**: `.eyebrow` / `.spb-eyebrow` are plum on
  lilac (light) or lilac on dark (sp-seo.php), so they no longer look like the
  black-and-gold buttons.

## 7u. Webinar landing dressed like the ad creatives (19 Dec 2026)

The Meta ads ("Revive, Rise & Relive", Stop Seeking Validation) land on /webinar/,
so the page now looks like them: always deep purple and gold whatever the visitor's
theme, gold brush-stroke highlights, heavy Montserrat headings, and the red button of
the creatives (the rest of the site keeps black and gold). Photo: Shashi with the
microphone, `img/shashi-mic-{560,820,1087}.webp`, from
`Sample/Confident Speaker in Embroidered Navy Attire.png`.

- Sections use only the creatives' own words: hero "Stop seeking Validation!", the
  "Have you ever..." questions, "learn how to" tiles, "Imagine being able to", and a
  closing "You are enough. Even when nobody says it." band.
- "Limited seats" from the creatives is left out on purpose: there is no seat limit.
- The headline is fixed text; the webinar's own title (page 76) still shows below it
  through `[data-title]`. If the title changes to match the ads, change it on page 76.
- All styles are in the block at the end of `landing.css`, under `body.land`, so
  My Webinar is untouched. The page HTML is generated (see 7s), then
  `build_webinar.py` inlines the CSS.

## 7v. Webinar from Admin, already-registered answer, About You popup (21 Dec 2026)

- **Admin -> Webinar -> Webinar details** (`detailsBox()`, `POST /admin/webinar-details`)
  writes Title / Date / Time / Duration / Where on page 76. *Save changes* moves the
  current registrations to the new title/date (they are matched on that text), and the
  Zoom meeting follows; nobody is messaged about the change. *Start a new webinar* starts
  empty, and is refused while the current one is ahead with people registered. The fee is
  not in the form: `webinar_fee.py` also changes sentences on other pages.
- **Menu**: "Webinar Login" now shows to logged-in people too; an administrator also gets
  "Admin: Dashboard" and "Admin: Webinar" (`/#admin-webinar`).
- **Already registered** (`sp_g_webinar_again()`): number OR email matches, checked before the
  registration limit (own limit `webagain`, 30 an hour). Number and email together return
  her name and About You key; only one of them returns just "already registered" and the
  webinar - it may be somebody else typing.
- **Popup** `#yay` after registering (landing, and the homepage form, which goes there)
  points at About You: none of the first 7 registrations had filled it in.

## 7w. Webinar profile, rejected registrations (21 Dec 2026)

- **Profile card** (`website/landing/webinar/profile.js`, `window.SPProfile`):
  shown above the About You form on the landing and in My Webinar. Live
  percentage, six illustrated avatars (`img/av-w1..3`, `av-m1..3`), or her own
  photo, resized in the browser to 320px. Gender sets a first avatar.
- **Age group**, not age: 18-24, 25-30, 31-35, 36-40, 40+. An old page sending a
  number is still mapped to a group.
- `POST /webinar/picture {id,key,avatar|photo}`; photos are JPEG under 160 KB in
  option `sp_wpic_<id>`, readable only by her and by admins
  (`GET /admin/webinar-picture`), deleted with the registration.
- **Rejected rows** have *Register again* (`restore`, sends the confirmation)
  and *Remove* (`remove`, permanent; the number and email can register afresh).
- The Zoom link and WhatsApp key fields in Admin no longer accept browser
  autofill: his email and password had been filled into them.

## 7x. Zoom workspace in the Member Portal (21 Dec 2026)

- **Where:** members.shashipallava.com -> Live Classes, administrators only;
  members still see the "no live classes" page. `website/portal/zoom.js`, loaded
  by `portal.js` for admins only. Deploy it with the other portal files.
- **What:** start the webinar as host, meet now, schedule (IST), list with copy
  link and WhatsApp share, camera and microphone check (picks an EMEET/PIXY
  camera first; pan/tilt/zoom sliders only if the browser reports them - **not
  yet tried with the real PIXY**), free-plan warning read from Zoom.
- `GET /admin/zoom`, `POST /admin/zoom/do {action: start|now|schedule|cancel}`.
  `start_url` makes its holder the host: fetched on Start, never stored or listed.
  Meetings are kept in option `sp_g_zoom_meets` (the Zoom app has no list scope).
- **Cancel** needs `meeting:delete:meeting:admin` on the Server-to-Server app.
  Without it, delete the meeting in Zoom, then press Cancel to clear the row.
- Meetings run in the Zoom app, not in the page: hosting in the browser needs a
  ZAK and a role 1 signature and was judged too risky before the 24 Dec webinar.

## 7y. Admin moved to the Member Portal (21 Dec 2026)

- **Admin is at https://members.shashipallava.com/#/admin** (`#/admin-webinar`,
  `-leads`, `-requests`, `-members`, `-privacy`, `-settings`); code in
  `website/portal/admin.js`, moved out of `game.js` and loaded for
  administrators only. An administrator lands there after login; the member
  pages sit under *What members see*.
- `shashipallava.com/#admin` and `/#admin-webinar` redirect there, the Play &
  Grow *Admin* tab and the site menu link there, and notification emails carry
  the new addresses. Earlier sections that say "Play & Grow -> Admin" mean this.
- **Webinar page:** numbers and *Start webinar on Zoom* on top, then
  Registrations (search; earlier webinars folded), Webinar details, and Zoom /
  reminders / WhatsApp.
- **Remove works on any registration**, not only rejected ones. It sends `from`
  (the status on screen); if it changed meanwhile the server answers 409.
  Nobody is messaged. The joining link, login and photo go with it.
- Deploy the portal files before `push_game.py` when both change.

## 7z. "Complete your profile" message and link (23 Dec 2026)

Owner: someone who registers gets a message (already true: `confirmed` by email
and WhatsApp, then the community invitation), and someone who has not filled
in the profile gets a message with a link.
- **Link**: `/webinar/my/?p=<reg id>.<sp_g_webinar_my_key()>#about` (HMAC, 24
  chars, separate from the joining token). `POST /webinar/login/link {p}`
  returns a 30-day session + My Webinar; `my.js` stores it, clears the address
  bar and opens the profile form. Personal, like the joining link.
- **When**: the five-minute tick (`sp_g_webinar_profile_nudge()`), once, to a
  registered/paid row of the current webinar with no `about`, 30 minutes after
  registering, never in the last hour before the start. Email always; the
  confirmation email also carries the link.
- **WhatsApp** trigger `webinar_profile` (First name, Webinar, Profile link).
  Needs a template of that name on Shashi's number: piXelmart repo
  `tools/wa_templates_webinar.php` has it (added 23 Dec, run with `send` on
  pixelmart.in). Until piXelmart's status call says it is ready
  (`sp_g_wa_ready()`, checked hourly, option `sp_g_wa_otp.ready`), only the
  email goes; after that the WhatsApp follows for those still without a
  profile (3 tries at most, `sent.profile.tries`).
- First run, 23 Dec: 6 of 9 registrations had no profile; 6 emails sent.

## 7aa. Masterclass 9 Jan 2027, ₹499, cart and PhonePe (26 Dec 2026)

Owner: next webinar Saturday 9 January 2027, 8-10 PM IST, ₹499, with "add to cart
and pay now" and two ways to pay - PhonePe and Pay with QR - and his new copy
("You were two when you fell in love... did WE become just YOU?") and the photo of
Shashi in the purple kurta (`Sample/Shashi Pallava Purple Kurta.jpg`,
`img/shashi-purple-{560,820,938}.webp`).

- **Webinar**: started with Admin's *new* mode: title `Did “WE” Become Just “YOU”?`,
  2 hours. Zoom meeting 85235668369 was made by itself. Fee back to 499 with
  `webinar_fee.py 499 --confirm` (it no longer touches /programme/, whose webinar
  card was removed on 18 Dec - the stale pair made the whole script refuse).
- **Landing** (`landing/webinar/index.html`, `webinar.js?v=17`): every CTA is
  "Book My Seat ₹499" and puts the seat in the cart (localStorage `sp-webinar-cart`,
  header cart badge, Meta `AddToCart`). Cart: item, total, **Pay Now** -> the details
  form with "How would you like to pay?" (PhonePe only when configured, QR always)
  -> PhonePe: `POST /webinar/phonepe` and a redirect to PhonePe's page; QR: the old
  UPI step. Back from PhonePe on `/webinar/?pp=<reg id>`, the page polls
  `/webinar/phonepe/check` (up to ~30 s) and fires `Purchase` when paid.
- **The About Shashi line on the live page had been hand-edited** to "I hold an MCA...
  India, the UAE, Australia and the US" (no Kurukshetra, no piXelmart). The repo had
  the older text; the new page keeps the live wording. Check live before pushing a page.
- **PhonePe** (`sp-game.php`, end of file): Standard Checkout v2, OAuth
  (`/apis/identity-manager/v1/oauth/token`, `/apis/pg/checkout/v2/pay`,
  `/order/{id}/status`; sandbox `api-preprod.../pg-sandbox`). No WooCommerce - the
  PhonePe *plugin* and WooCommerce stay installed and inactive. Keys: Member Portal ->
  Admin -> Webinar -> **Online payment** (`/admin/phonepe`, option `sp_g_phonepe`; the
  secret and webhook password never come back). **Paid is decided only by PhonePe's
  status API** saying COMPLETED for the full fee - the redirect, the webhook
  (`/sp/v1/phonepe/webhook`, SHA256(user:pass) checked when set) and the five-minute
  sweep (`sp_g_pp_sweep`, orders under 2 h old) only ask it. `sp_g_pp_paid()` marks
  once (option lock), sends `confirmed`, emails Shashi "nothing to do". Registration
  fields: `pp` (order), `pp_at`, `pp_failed`, `via` ("phonepe upi_qr" etc.), `utr` =
  PhonePe transaction id. Tests: `php website/game/test_phonepe.php` (offline).
- **Not done - waiting on the owner**: PhonePe Business keys (Client ID, Secret,
  Version) in Admin, and the webhook set in the PhonePe dashboard. Until then the page
  offers only the QR. Untested against real PhonePe: the first live payment is the test.
- Backups of the replaced files: `~/sp-backups/webinar-20261226/` on the server.

### 7ab. Webinar trims and the new "Who should attend" (29 Dec 2026)

- Removed from /webinar/: "A moment to reflect" (story), "The unexpressed", and "What you will
  learn". Nav/footer `#learn` links now point to `#peace` ("The Method").
- "What you will learn" lives on a **private** WP page (id 772, `/webinar-learn-notes/`) for the
  owner's own use - 404 to visitors, visible only when logged in as admin.
- Audience text is "Women, 25-45" (strip and ticket). The new who section (`.m-who` in mc.css)
  still has four age cards 20-30 / 30-40 / 40-50 / 50-60, copied from the owner's design.
- Pay-step heading is "Complete Your Payment" (was "Almost there, <first name>"). webinar.js v20.
- Backups: `~/sp-backups/jan27-english/*-before-who.*` on the server.

### 7ac. Shorter page + HyperFrames motion (29 Dec 2026)

- Owner asked for a shorter page with irrelevant sections removed. Removed: "Understand the pattern",
  "Introducing", "From Confusion to Clarity", Gallery, "Why this masterclass is different", "What you
  take home". 18 sections -> 12. The countdown band stays (webinar.js reads `data-start` from `#clock`).
  "Masterclass" nav now points at the pain-points section (`id="intro"`); Gallery nav link removed.
- P.E.A.C.E. title block is now a HyperFrames-rendered loop (`.m-mo`, `vid/peace-720.mp4`, 312 KB,
  poster `img/peace-poster.webp`); the heading text stays in a visually hidden `h2.m-sr`. Source and
  render commands: `website/tools/motion/peace/`. mc.js v4.
- Backups: `~/sp-backups/jan27-english/*-before-short.*`.
- Audit pass (same day): Meet Shashi lost the REVIVE/RISE/RELIVE boxes (repeated in Dear Women) and
  the MCA / piXel Agentic AI line (off-topic for this audience). Phone cards made compact, small
  labels raised to .7rem, footer links 40px tall. Dear Women's three words are a second HyperFrames
  loop (`vid/rrr-864.mp4`, source `website/tools/motion/rrr/`). mc.js v5. Mobile page 12.8k -> 12.0k px.
  Backups: `~/sp-backups/jan27-english/*-before-audit.*`.

## 8. Sharing

There were **no Open Graph tags at all**, which is why WhatsApp showed no
preview. **Slim SEO** is installed and active for that single purpose — it is
tiny and configuration-free, unlike Yoast or Rank Math. Page 4 has an explicit
excerpt and a featured image (`shashi-pallava-share.jpg`, 1200×630), because
the auto-generated description otherwise scraped the page's own CSS.

WhatsApp caches previews hard. To retest, add a query string
(`shashipallava.com/?1`) or use a fresh chat.

## 9. Installable as an app (PWA)

The site installs to a phone's home screen and opens without browser chrome.
**SuperPWA** (`super-progressive-web-apps`) does the parts that live outside
page content — it prints `<link rel="manifest">` into `<head>` and serves both
files from the site root, neither of which the REST API can reach:

```
https://shashipallava.com/superpwa-manifest.json
https://shashipallava.com/superpwa-sw.js
```

Verified directly rather than assumed: manifest returns `application/json`
with a name, `display: standalone`, `scope: /`, and 192px and 512px icons; the
service worker returns `text/javascript`; the registration is inline in the
page. Those are Chrome's install requirements, and they pass.

`website/tools/pwa.js` runs the same check through a real mobile Chrome and
also confirms the worker takes control of the page. **Hostinger's bot
protection frequently hangs or blocks headless Chrome**, so that script can
stall where plain `curl` succeeds — when it does, check the manifest and the
worker with `curl` instead and read the values, which is what actually matters.

**SuperPWA's settings are not exposed over REST** — no routes, and nothing in
`/wp/v2/settings`. So the four brand fields have to be set by hand in
**wp-admin → SuperPWA → Settings**, and until they are the app uses the
plugin's placeholder logo and a pale blue `#D5E0EB`:

| Field | Value |
|---|---|
| Application Icon | `sp-icon-512.png` (media id 65) |
| Splash Screen Icon | `sp-icon-512-maskable.png` (id 66) |
| Background Colour | `#0A0A0B` |
| Theme Colour | `#0A0A0B` |

The icons were cut from the lotus mark onto the brand's near-black, with the
maskable one held inside the safe zone because launchers crop to a circle.
**Update 30 Oct 2026:** the owner set SuperPWA's icons himself to the Revive,
Rise & Relive logo (`rrr-512x512-1.png`, `rrr-192x192-1.png`; background and
theme colour #0a0a0b). His 512 file is also used as the *maskable* icon, and
the tagline runs past the safe zone a circular crop keeps.
`sp-icon-rrr-512-maskable.png` (media 190) holds the logo inside it - set it
as SuperPWA's maskable/splash icon by hand if Android crops it. `site_icon`
(favicon, apple-touch-icon) now points at `sp-icon-rrr-512.png` (188).
Previously `site_icon` was pointed at id 65, which is what the favicon and the iOS
`apple-touch-icon` use.

## 10. Still open

The ₹999 price used to look like a typo and is not one. It read wrong only
while the page described twelve weekly 1:1 sessions; for a six-month group
program it is an ordinary number. Settled — do not raise it again.

- **Testimonials** — see §6. The section is built and hidden; three real
  client lines are all it needs.
- **Daily Instagram grid refresh** needs the `WP_USER` and `WP_APP` GitHub
  secrets (repo → Settings → Secrets and variables → Actions). Until then run
  `insta_sync.py --confirm` by hand.
- **Rotate the application password** - the current one was pasted into a chat
  on 09 Oct 2026. Put the new one in the GitHub secret and in the local
  `website/.wp-auth.json`.
- **Site Kit permission** - see §7b.
- **A floating "×" button** overlaps text on the left of the blog pages. It
  predates the blog work and is not in any file here; most likely a plugin.
- **Older posts still close with "free demo session"** while the template's
  call to action says free webinar.
- **Email cannot be sent** until SMTP is set (§7e) - this blocks OTP login,
  booking emails and "Forgot password".
- **Hero stat "4+ Years Experience"** is still on the homepage; the owner had
  the 4+ years and NLP badges removed from the About section (3 Nov 2026),
  leaving *Certified Life Coach*. Ask before touching the stat.
- **Role lines differ.** The site says *Life, Relationship & Mindset Coach*;
  the creatives' signature reads *Life and Mindset Coach*; the daily pipeline's
  `BRAND_TAGLINE` is *Life & Relationship Coach*. He has been told; do not
  change any of them silently.
- **SuperPWA brand fields** - see §9, still set by hand.

### 7ab. One photo of Shashi everywhere (26 Dec 2026)
The purple-kurta photo (`Sample/Shashi Pallava Purple Kurta.jpg`) is now the only photo of Shashi on the site.
- WP media 719 `2026/12/shashi-pallava-hero-purple.jpg` (938x1248): home hero, About page featured image.
- WP media 720 `2026/12/shashi-pallava-headshot-purple.jpg` (640x640): the assistant head, blog author box, SP SEO snippet (6) schema image.
- Programme pages 700-703 all use `program-unlocking-power.jpg` (the same photo, 800x1000).
- Edited in place on live page 4, pages 701-703, templates home/single/archive/page and snippet 6; local copies of sp-seo.php, assistant.html and single.body.html follow.

### 7ac. Programme page: One-to-One on top, no prices on the cards (26 Dec 2026)
Owner's brief: prices show only after "I Want to Know More"; Personal Breakthrough on top as a wide band, the three
memberships in one row under it; status pills One-to-One Open, Silver Open, Gold Closed, Diamond Locked.
- Page 595 edited live; `website/pages/programme.html` is now the live copy (the old local file was stale).
- The pills are plain labels: every "I Want to Know More" still opens its page, where the fee is shown.
- The detail pages 700-703 lost their 01-04 numbers; 700 says "Silver Membership". "Starter" is still the name
  elsewhere (home, About, membership, member-space, join-now, blog post 674, the portal and the backend).
- 28 Dec 2026, owner: home "About the Coach" circle is back on the red-kurta `2026/12/shashi-pallava-headshot-red.jpg` (900x900). Keep it there.

### 7ad. Dark mode in plum, magenta and gold (28 Dec 2026)
Owner's mock-up: deep plum to magenta background, a faint lotus outline on the right, gold light waves at the bottom.
- Lives in the SP SEO snippet (6), inside the `sp-ink` style block, as `html:not(.lt)` rules: it re-sets the dark tokens
  (`.sp`, `.sms`, `.spa`, `.spg`, `:root`) and paints the background once on `body` (fixed), with `.sp`, `.sms`, `.spg` and
  `.wp-site-blocks` transparent so it shows through. Lotus and waves are inline SVG data URIs.
- Light mode and the black-and-gold buttons are untouched. The phone status bar colour in dark is now #2E0A28.
- Not covered: /webinar/ pages and the Member Portal carry their own CSS.

### 7ae. /webinar/ rebuilt as the masterclass landing page (28 Dec 2026)

Built from the owner's brief "Sample landing Page Text.txt" (kept untracked in the repo root):
"Personal Relationship, Stress & Overthinking Masterclass", Hindi hero, 24 sections, gold CTAs,
the website's light and dark themes (same `sp-mode` key and `html.lt` class as the rest of the site).

- Files: `website/landing/webinar/index.html` (markup, CSS inlined by `build_webinar.py`),
  `mc.css` (all `m-*` styles; `@@BG@@` is replaced from `mc-bg.txt`, the site's dark background),
  `mc.js` (theme toggle, sticky bar, one-open accordions, P.E.A.C.E. tabs, gallery lightbox,
  video modal). Photos and videos are the `GALLERY` / `VIDEOS` arrays at the top of `mc.js`;
  add real event photos and clips there.
- The register block (`#shop` to `#already`) and the `yay` dialog are byte-for-byte the old page's, so
  `webinar.js` (v17: cart, Pay Now, UPI QR, PhonePe) is untouched. `my/index.html` is unchanged.
- The event record (page 76) still has the title `Did "WE" Become Just "YOU"?`. It was NOT renamed:
  that title is part of `sp_g_webinar_key()`, which ties together registrations, the Zoom meeting and the
  calendar UID. So the page fixes its own name: the cart card's `<h3>` has no `data-title`, and
  `mc.js` keeps the browser tab on `<title data-keep data-t=...>` after `webinar.js` renames it.
  Emails and WhatsApp messages still use the page-76 title.
- Story pictures (`mc-silence`, `mc-imagine`, `mc-film`) are frames from the brand film;
  `vid/about-film-720.mp4` is the brand film at 720p.
- Live backup of the old page: `~/sp-backups/webinar-20261228/index.html` on the server.

### 7af. Meta pixel on the money steps (29 Dec 2026)

Pixel 855731983067648 now gets the sale steps, not only PageView and Lead. Purchase goes once per order
(an `eventID` plus a `sp-px-<id>` flag in the browser), so a double click or a reload does not count twice.

| Where | AddToCart | InitiateCheckout | Purchase |
|---|---|---|---|
| /webinar/ (`webinar.js` v18) | Add to cart / Pay Now | the pay step | PhonePe confirmed, **or** UPI transaction ID sent |
| /book-session/ (page 705), ₹4,999 | "Book This Slot" | details saved | UPI transaction ID sent |
| /join-now/?plan= (page 704) | page opens on a plan | same | UPI transaction ID sent (Silver); Gold/Diamond send Lead |
| /programme/ (page 595), ₹999 | "Pay ₹999 in your UPI app" | same click | "I have paid, send screenshot" click |

- Site-wide helper `window.spPx(event, {name, value, sku}, id)` lives in snippet 6 (`website/seo/sp-seo.php`, the
  `sp-px` script after the pixel). A link can fire events with `data-px="AddToCart,InitiateCheckout"` plus
  `data-px-name/-value/-sku/-id`. Pages 704 and 705 call `spPx` next to their GA `track()`.
- UPI Purchase is the customer's claim (with her UTR), sent before Shashi checks the bank. Programme's ₹999 has no UTR
  step, so its Purchase is only the "I have paid" click.
- Logged-in members get no pixel at all (unchanged), so the Member Portal sends nothing.
- Backups of pages 595/704/705 and snippet 6 before this change: `~/sp-backups/pixel-20261229/` on the server.

### 7ag. All payments through WooCommerce + "UPI QR Code Payment Gateway" (29 Dec 2026)

Owner's request: "Pay with QR wala payment method plugin laga do instead of UPI payment" - plugin
**UPI QR Code Payment Gateway for WooCommerce** (slug `upi-qr-code-payment-for-woocommerce`, gateway id `wc-upi`).
He was told it is still QR + 12-digit UTR + Shashi checks the bank by hand (no automatic verification), and chose it.

- **WooCommerce is active now** (it was installed-off). Coming-soon mode is OFF (`woocommerce_coming_soon = no`) - a new
  WooCommerce turns it on and would hide the whole site. INR, India only, guest checkout, no coupons/tax/shipping,
  only `wc-upi` enabled. Merchant code `mc_code = 0000` (shashipallav@ybl is a personal UPI ID; the plugin's 8931 can
  make apps refuse). Screenshot upload optional, UTR required. New/cancelled/failed order emails go to `sp_g_conf()['notify']`.
- Hidden virtual products, one per order: `webinar-seat` (756, price taken from the registration), `one-to-one` (757,
  ₹4,999), `unlocking-power` (758, ₹9,999), `revive-rise-relive` (759, ₹999). Checkout (750) and cart (749) pages use the
  classic shortcodes; the `page-checkout` and `order-confirmation` templates are **copies of the site's `page` template**
  - if the page template's header/footer changes, copy it to these two again.
- **Snippet 9 "SP Woo bridge"** = `website/woo/sp-woo.php`. `/?sp_buy=<sku>&ref=&k=&n=&e=&p=&cc=&slot=` empties the cart,
  adds the product with its reference, pre-fills name/WhatsApp/email and opens the checkout. A webinar seat needs the
  registration's key (`sp_g_pp_reg`), else it goes back to /webinar/. Cart, shop and product pages redirect away.
- Webinar registration follows the order: UTR submitted (order On hold, hook `upiwc_after_payment_verify`) ->
  registration `payment_sent` with the UTR; order marked **Processing or Completed** -> registration `paid`, and the
  confirmation, Zoom link and reminders go out exactly as from Admin > Webinar > paid. **Confirm webinar payments in
  WooCommerce > Orders**: marking paid in the Admin portal confirms the seat but leaves the order On hold.
- Pages: /webinar/ (`webinar.js` v19: "Pay with UPI QR" goes to the checkout; the old on-page QR is only a fallback for a
  registration without a key), /book-session/ 705 (after the details form -> checkout with booking id + slot),
  /join-now/?plan=starter 704 (button to checkout; Gold/Diamond keep the bank-details form), /programme/ 595 (button).
  PhonePe on the webinar page is unchanged (still waits for keys). Member Portal upgrades still use their own QR.
- Pixel: AddToCart on our pages, InitiateCheckout when the checkout opens, Purchase on the thank-you page once the UTR is
  in (eventID `wc-<order>`).
- Backups: DB before WooCommerce, the setup script and pages 595/704/705 before the switch in `~/sp-backups/woo-20261229/`.

### 7ah. /webinar/ all English, two sessions, cart copy (29 Dec 2026)

- Every Hindi line on /webinar/ was replaced with English, including the hero h1
  ("Care for your relationships... without losing your Inner Peace."), the og tags and the two
  `p.hil` lines on the register card. `lang="hi"` is gone. Backup of the source before this:
  `~/sp-backups/jan27-english/webinar-index.html` on the server.
- The masterclass runs in **two sessions, one registration covers both**: Saturday 9 Jan 2027,
  8-10 PM IST and Sunday 10 Jan 2027, 11 AM-1 PM IST (owner, 29 Dec). `webinar.js` only knows the
  page-76 event (Day 1), so every date spot on the page is now **static text** without
  `data-date` / `data-span`: hero, gold strip, register details, cart card, sticky bar, FAQ, meta
  description. `#f-dur` is kept (hidden) because webinar.js writes to it.
- Page 76 was not changed: its title/date feed `sp_g_webinar_key`, the Zoom meeting and the ICS.
  Confirmation, reminders and the Zoom link therefore cover **Saturday only**; the Sunday link has
  to be sent by hand (or a second meeting set up) until the plugin learns about two sessions.
- Cart card: thumbnail `img/shashi-cart-252.webp` (head to wristwatch crop of the purple photo),
  plus "Register for the live masterclass with Shashi Pallava to:" and three ticks.
- Page 703 /personal-breakthrough/ now uses `2026/12/shashi-pallava-hero-purple.jpg`
  (backup `~/sp-backups/jan27-english/p703_backup_before_pic.html`).

### 7ai. /webinar/ set in Outfit, DigiClick-style type (29 Dec 2026)

- Owner pointed at digiclick.com: "aisa font and size use karo". Their stack is **Outfit** (OFL) with
  Tailwind sizes: h1 44/56/68px ExtraBold, leading .95, tracking -.035em; h2 48/60px; lede 18-20px;
  11px uppercase eyebrows at 3px tracking.
- `fonts/outfit.woff2` (Google Fonts latin, variable 300-900) + `fonts/OFL-outfit.txt`. mc.css points
  `--serif` and `--sans` at Outfit; `build_webinar.py` rewrites landing.css's own Playfair/Montserrat
  stacks to `var(--sans)` for /webinar/ only (/webinar/my/ unchanged). Outfit has no ₹, so the rupee
  falls through to Montserrat (`mont-rs.woff2`).
- Only /webinar/ uses it so far. The rest of the site is still Playfair + Montserrat.

### 7aj. /webinar/ layout audit + sticky "Register Now" (29 Dec 2026)

- Buttons now inherit the page font (gallery and film captions had fallen back to Arial).
- Eyebrows get line-height 1.5 and fit one line on phones; accordion body lines up under its title.
- Gold strip: date and time are separate nowrap spans, stacked on phones, one line with a dot on desktop.
- Phones: icon cards ("Does this happen", "Takeaways") put the icon beside the title; register
  sessions run full width; the cart copy spans the whole card above the price.
- Sticky bar now reads **Register Now** and shows on desktop too, as a floating pill (it was phone-only).
  It still appears after the hero and steps aside at the register form.

### 7ak. /webinar/ owner edits: ticket-style register, section moves (29 Dec 2026)

- "An ordinary motivational session" -> "Other ordinary motivational sessions"; "Learning Takeaways"
  -> "What You Learn"; "Dear Lady..." -> "Dear Women...".
- The "Imagine This..." section is removed (owner).
- The closing section (Dear Women, Revive/Rise/Relive, countdown, CTA) now sits **just above the
  register section** instead of at the very end, so its CTA leads straight into the ticket.
- Register is now a ticket card: photo + title, Day 1 / Day 2 rows, Zoom / host / audience line,
  the three benefits, a dashed tear, then Total ₹499 + Add to cart and a secure-checkout line. The old
  `det4` boxes are gone. `.shop.in` hides benefits and the buy row (cart + Pay Now show instead);
  `.shop.paying` hides everything but the header.
- mc.js (v3): any `a[href="#register"]` click scrolls so the whole ticket, **Pay Now included**, is on
  screen (owner: the CTA was off-screen on phones after tapping Reserve My Seat). webinar.js has
  already added the seat to the cart on that click.

### 7al. Meta Conversions API (30 Dec 2026)

Owner: "shashipallava ke liye pixel conversion api set kar do". Snippet **SP CAPI** (id 10,
`website/seo/sp-capi.php`, published by `push_seo.py`) sends **Lead** and **Purchase** from the server
to pixel 855731983067648 as well; Meta counts the pair once because both carry one event id.

- Ids: `lead-<registration id>` (webinar page v22 and the homepage form, page 4), the `px` in the `/lead`
  answer (popup), `sp-px-wc-<order>` (WooCommerce), `webinar-<registration id>` (paid without WooCommerce).
- Purchase goes when the UTR is in, as in the browser; it is still the customer's claim.
- The server sends no name, number, email or answers; nothing for anyone logged in;
  nothing when Meta's own cookies are missing (tracking protection).
- **Token: wp-admin -> Settings -> Meta Conversions API.** Checked with Meta before it is saved, never shown
  again. No token = nothing sent. The page shows how many went and Meta's last refusal.
- PageView, AddToCart and InitiateCheckout stay browser only.
- The live `webinar.js` was ahead of this repo (struck-out usual price, `WAS`); only the three event lines
  were changed in both. Bring that change back here before the next scp.
- Backups: `~/sp-backups/capi-20261230/`.
- **Privacy notice 2026-12-30** (owner, "notice badal do"): Automatic website matching stays **on** at Meta, so the
  notice, the popup's note and `SP_G_NOTICE` now say that the pixel may send name, email, phone, city, gender and
  birth date in hashed form. Turning matching off, or having the server send them too, means changing it again.
  `build_policy.py` was brought level with the page. Backups: `~/sp-backups/notice-20261230/`.

### 7am. Homepage as a funnel; lead popup on the home page only (30 Dec 2026)
Owner: popup only on the home page; Revive, Rise & Relive and its introduction before the photo; home is a funnel
with one link to /webinar/ and one to /programme/, no register form on home; karizmaticu.com as the reference.
- **SP Lead popup** (snippet 8, `website/seo/sp-lead.php`): now `! is_front_page()` returns early, so it renders
  nowhere else (it also no longer needs the policy-page exception).
- **Page 4**, edited live from the REST copy (the local `website/page.html` is stale - do not push it):
  - hero opens with "Welcome to / Revive, Rise & Relive", a one-paragraph introduction (6 months, WhatsApp community,
    live webinars, Mentie Go challenges, one 1:1 session), three REVIVE / RISE / RELIVE pills (the webinar page's own
    lines), then the photo, name, H1 and the two CTAs, then the 1500+ / 4+ / 200+ stats (`.kpis`);
  - **removed** `#register` (the webinar form - its script is null-guarded) and `#shift` (Before & After: decision
    making, leadership, business vision - off-topic for this audience);
  - `#community` panel replaced by `#paths` "Choose Your Path": Live Relationship Masterclass card (2 live sessions on
    Zoom, ₹499, -> /webinar/) and Programmes & Memberships card (One-to-One, Silver, Gold, Diamond, no prices ->
    /programme/); menu "Community" now "Start Here" -> `#paths`;
  - `#next` band before the footer with both buttons.
- The masterclass card says "₹499" and "2 live sessions" in plain text: change it when the webinar format or fee changes.
- Backup of the previous content: scratchpad `home/home-before-funnel.html`, and WordPress keeps page revisions.
- **Leads in piXelmart (live 30 Dec 2026):** section CRM of `sp-capi.php`, notice `2026-12-30b`. New webinar registrations,
  popup, call-back and 1:1 requests go to Shashi's Leads on pixelmart.in (HISTORY 2kf there), where Qualified / Lost tells this
  pixel. The address is in option `sp_capi` key `crm` (it holds her key; never print it); removing it stops this.
  Backups: `~/sp-backups/crm-20261230/`.
- Mobile hero, rev 2 (owner, same day): below 900px the "Welcome to" pill is hidden, Revive, Rise & Relive is
  13vw / 800 weight, the intro drops to .8rem, the three pills sit in one row of three, and the photo is
  min(76vw, 310px) - so on a 390x750 phone the whole photo ends above the bottom tab bar (measured: photo 390-687,
  tabs from 691). CSS block is marked `hero mobile (30 Dec 2026, rev 2)` in page 4's first style block.

## 7n. /masterclass/ - new landing design (1 Jan 2027, preview)

Owner asked for a landing page like builditlive.ai/tagmango, font included. Static files in
`website/landing/masterclass/` (scp to `public_html/masterclass/`), Poppins + Inter, brand plum / magenta /
gold. Sections follow the reference: spotlight hero with a gold ring behind Shashi's cut-out (BiRefNet,
ghost-editor matte venv, from `webinar/img/shashi-purple-938.webp`), date strip, film card (plays
`/webinar/vid/about-film-720.mp4`), tap-to-select "how many of these are you", 2-session blueprint,
P.E.A.C.E., ages, "why listen" timeline, "why only Rs 499", final CTA, FAQ, sticky bar. Copy is the
/webinar/ page's own, nothing new claimed. Every CTA goes to `/webinar/#register` - the real checkout.
`noindex` and canonical to /webinar/ while it is a preview; no Meta pixel yet.

## 7o. Webinar ₹99 limited-time offer (1 Jan 2027)

Owner: "499/- ko 99/- me denge as a limited time offer".

- The charge itself comes from page 76 `webinar-details`, line `Fee: 99`. Keep that line
  digits only: `sp_g_webinar()` joins every digit, so "Fee: 99 (usually 499)" would read as 99499.
  Registration, PhonePe and the WooCommerce seat follow it automatically.
- /webinar/ shows `<s>₹499</s> ₹99` (`WAS = 499` and `priced()` in webinar.js). This was
  hand-edited on the server on 30 Dec; the repo copy is now synced from live.
- Also says ₹99 (usually ₹499): home path card (page 4), the assistant (page 4 + home /
  single / archive / page templates), About (363), Member Space (405), /masterclass/,
  and the SP SEO snippet 6 (`sp_seo_webinar_fee()` -> llms.txt and schema).
- No end date is claimed anywhere. When the offer ends: set `Fee: 499`, and revert the
  strings above (the SEO snippet switches back by itself once fee >= 499).
- `tools/webinar_fee.py` still only knows free / 499.

### 7n-update (1 Jan 2027): /masterclass/ published
- Now indexable (`index, follow`), canonical to itself. It is a static file, not a WP page, so it is
  not in the Slim SEO sitemap.
- New bold sticky bar (reference: builditlive): live dot, "Shashi Pallava Live", dates, times,
  ₹499 struck / ₹99, "Reserve my seat" -> /webinar/#register. Desktop one line; tablet drops brand
  and price; mobile (<=640px) is two rows: dates/times on top, price + button below.
- Hero chips break on purpose on mobile (date on one line, time on the next).

## 7p. Homepage 3D layer (1 Jan 2027, live for everyone)

Owner: "main website ko 3d website banao". A WebGL gold lotus behind the portrait and
3D gold-depth headline text were built and shown, then he said: "lotus nahi chahiye text
bhi simple chahiye jaise pahle tha". Both removed (do not re-add without asking).

What stays, in `website/home3d/` -> server `public_html/sp3d/`:
- `sp3d.js` (loaded by `<script src="/sp3d/sp3d.js?v=9" defer>` at the end of page 4) and `sp3d.css`.
- Sections rise in with a perspective tilt; cards, programme cards and the portrait tilt
  with the mouse on desktop. Everything scoped to `html.sp3d`; honours reduced motion.
- **Live:** `LIVE = true` since 1 Jan 2027 (owner said yes), page 4 loads `?v=10`. `?3d=1` / `?3d=0` only matter if LIVE goes back to false.
  `LIVE = true` in sp3d.js shows it to everyone (then bump `?v=` on page 4).

## 7q. New portraits (1 Jan 2027)

Owner sent new photos (cream kurta, purple dupatta): "ye photo lagao - old photo hata do,
masterclass and webinar and home page par bhi".
- Home (page 4): hero circle -> media 835 `2027/01/shashi-pallava-hero-2027.jpg` (arms crossed);
  About avatar -> media 836 `shashi-pallava-about-2027.jpg` (chin on hand, cut-out on cream).
  The assistant avatar (`headshot-purple`) and the share card are unchanged.
- /webinar/: both arch photos and the cart thumbnail -> `img/shashi-new-*.webp` (3:4 crop).
- /masterclass/: hero cut-out -> `img/shashi-cut2-*.webp` (owner's own transparent PNG).
  The desk (namaste) and mic photos lower on that page were left as they are.
- The two New Year 2027 posters he sent carry text, so they were not used as page photos.

## 7r. Blender satin on /webinar/ (2 Jan 2027)

Owner: "blender app use karke is webinarpage ko improve karo". Blender 5.3 is installed on this PC.
- `website/tools/blender_silk.py` renders a procedural satin cloth in Cycles: a plum/magenta/gold
  version and a warm cream version. No lotus (he rejected the lotus on the homepage).
- Saved as `webinar/img/silk-plum-{1920,960}.webp` (8-23 KB) and `silk-cream-{1920,960}.webp`.
- mc.css (end): every plum band (countdown, intro, P.E.A.C.E., registration, close) now has the
  plum satin under a plum wash, each band cropped at a different spot (`--silk-at`). The countdown
  needed `.mc #clock.m-band` to beat landing.css's `#clock{background:#1F0F2A}`. The hero carries
  the cream satin at opacity .32 (plum satin at .55 in dark mode), fading out at the bottom.
- The 3 rules the live page had and mc.css lacked (`.paytot b`, `[data-was] s`) were added to
  mc.css, so build_webinar.py no longer drops them.
- Static images only: no WebGL, no script. Live backup: `webinar/.index.bak-1798884400`.

## 7s. Blender layer on the homepage + one-line titles on mobile (2 Jan 2027)

Owner: "home page ko bhi improve karo through blender" and "home page par mobile view me RRR and
unlock your highest ko 1 single line me karo".
- `website/tools/blender_ring.py` renders a metallic gold ring (transparent PNG) that now sits around
  the hero portrait (`.hero-ph::after`, inset -10%; the photo's own border is gone, the img is
  rounded instead, so the ring is not clipped and tilts with the 3D layer).
- Light theme: cream satin (`hero-silk-*`, already blended onto #FDFAF4 and faded at the bottom)
  behind the hero. "Your Next Step" band: plum satin in both themes, white text, gold YOU.
- Mobile (max-width 899px): "Revive, Rise and Relive" `min(9.2vw,3.3rem)`, "Unlock Your Highest Self"
  `min(7.7vw,2.7rem)` with the span inline, both nowrap. Measured to fit 320-899px with 0 overflow.
- Images live on the server in `public_html/sp3d/img/` (copies in `website/home3d/img/`). The CSS is
  appended to the last `<style>` in page 4; a copy is `website/home3d/blender-home.css`.
  Backup of page 4 before this: scratchpad `lp/bak/page4-before-blender.html`.
- Testing tip: the site's service worker bypasses Puppeteer request interception; use
  `page.setBypassServiceWorker(true)` when mapping local files.
