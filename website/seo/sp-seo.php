<?php
/**
 * SP SEO - who Shashi Pallava is, said once, for search engines and AI.
 *
 * Runs as the Code Snippets snippet "SP SEO" (published by
 * website/tools/push_seo.py; edit here, not in wp-admin).
 *
 *  - Person + ProfessionalService JSON-LD on every public page, so Google and
 *    AI answer engines connect the name, the roles and the place.
 *  - /llms.txt, generated live: a plain-text introduction for AI crawlers with
 *    the key pages and every published blog post.
 *
 * Every fact here is the owner's own (FAQ.txt, the site, his messages).
 * Location: Chandigarh, serving Punjab and clients online across India.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

/** the webinar's fee in words, from the page "webinar-details" */
function sp_seo_webinar_fee() {
	$w = function_exists( 'sp_g_webinar' ) ? sp_g_webinar() : array( 'fee' => 499, 'usual' => 0 );
	if ( $w['fee'] > 0 ) {
		return 'Rs ' . $w['fee'];
	}
	return empty( $w['usual'] ) ? 'free' : 'free for a limited time, usually Rs ' . $w['usual'];
}

function sp_seo_facts() {
	return array(
		'name'     => 'Shashi Pallava',
		'roles'    => 'Life, Relationship & Mindset Coach, Mindset Mentor and Entrepreneur',
		'city'     => 'Chandigarh',
		'region'   => 'Punjab',
		'url'      => home_url( '/' ),
		'about'    => home_url( '/about-shashi-pallava/' ),
		'image'    => 'https://shashipallava.com/wp-content/uploads/2026/12/shashi-pallava-headshot-purple.jpg',
		'logo'     => 'https://shashipallava.com/wp-content/uploads/2026/10/sp-icon-rrr-512.png',
		'phone'    => '+91-98767-32099',
		'email'    => 'shashipallava@gmail.com',
		'same_as'  => array( 'https://www.instagram.com/ShashiPallava', 'https://www.facebook.com/ShashiPallava' ),
	);
}

/* Light or dark: follows the visitor's phone or computer unless they use the toggle.
   First thing in the head, so the page never flashes the wrong theme. Source:
   website/theme/sp-theme.js (also inline in /webinar/, /webinar/join/ and the portal). */
add_action( 'wp_head', function () {
	if ( is_admin() ) {
		return;
	}
	echo <<<'JS'
<script id="sp-theme-js">
(function(w,d){
var K='sp-mode',E=d.documentElement,q=w.matchMedia('(prefers-color-scheme: dark)');
function sys(){return q.matches?'dark':'light';}
function mode(){var s=null;try{s=w.localStorage.getItem(K);}catch(e){}return s==='light'||s==='dark'?s:sys();}
function bar(){var m=d.querySelector('meta[name="theme-color"]');if(m){m.setAttribute('content',mode()==='light'?'#FDFAF4':'#0A0A0B');}}
function paint(m){var l=(m||mode())==='light';E.classList.toggle('spl',l);E.classList.toggle('lt',l);bar();w.dispatchEvent(new Event('sp-theme'));}
w.SPTheme={mode:mode,toggle:function(){var n=mode()==='light'?'dark':'light';try{if(n===sys()){w.localStorage.removeItem(K);}else{w.localStorage.setItem(K,n);}}catch(e){}paint();}};
if(q.addEventListener){q.addEventListener('change',function(){paint();});}
w.addEventListener('storage',function(e){if(e.key===K){paint();}});
d.addEventListener('DOMContentLoaded',bar);
paint();
})(window,document);
</script>
JS;
	echo "\n";
}, 1 );

/* Dark ink on the light theme (owner, 15 Dec 2026: text, headings and buttons were
   too pale). One place for every WordPress surface - homepage, blog, membership,
   assistant, Play & Grow and the popup; it outranks their own light tokens.
   webinar.css and portal.css carry the same values. Buttons are black with
   gold text in both themes (owner, 15 Dec 2026). */
add_action( 'wp_head', function () {
	if ( is_admin() ) {
		return;
	}
	echo "<style id=\"sp-ink\">\n" . <<<'CSS'
html.spl.lt,html.spl.lt .sp.light{--bg:#FDFAF4;--card:#FFFFFF;--card-2:#F8F1E4;--panel-a:#FFFFFF;--panel-b:#FBF3E3;--comm-a:#FFFFFF;--comm-b:#FBF3E3;--menu-bg:#FFFFFF;--sheet-bg:#FFFFFF;--input-bg:#FFFFFF;--bar-bg:rgba(253,250,244,.94);--tabs-bg:rgba(255,255,255,.97);--line:#E2D2B2;--fg:#0F0A05;--dim:#1F170D;--muted:#3A2F20;--gold:#5E3D00;--gold-hi:#8A6212;--on-gold:#FBBD23;--grad:linear-gradient(135deg,#0A0A0A,#0A0A0A);--gold-soft:rgba(94,61,0,.09);--gold-line:rgba(94,61,0,.5);--gold-dk:#4A3000;--input-ph:#6F614C}
html.spl.lt .sms{--bg:#FDFAF4;--card:#FFFFFF;--card2:#F8F1E4;--panel:#FFFFFF;--panel2:#FBF3E3;--line:#E2D2B2;--fg:#0F0A05;--dim:#1F170D;--muted:#3A2F20;--gold:#5E3D00;--gold-hi:#8A6212;--on-gold:#FBBD23;--grad:linear-gradient(135deg,#0A0A0A,#0A0A0A);--gold-soft:rgba(94,61,0,.09);--gl2:rgba(94,61,0,.5);--gold-dk:#4A3000;--head:#0F0A05}
html.spl.lt .spa{--a-bg:#FFFFFF;--a-card:#FBF5EA;--a-line:#E2D2B2;--a-fg:#0F0A05;--a-dim:#1F170D;--a-muted:#3A2F20;--a-gold:#5E3D00;--a-gold-hi:#8A6212;--a-on-gold:#FBBD23;--a-grad:linear-gradient(135deg,#0A0A0A,#0A0A0A);--a-soft:rgba(94,61,0,.09);--a-gline:rgba(94,61,0,.5)}
html.spl.lt .spg.light{--g-bg:#FDFAF4;--g-card:#FFFFFF;--g-card2:#F8F1E4;--g-line:#E2D2B2;--g-fg:#0F0A05;--g-dim:#1F170D;--g-muted:#3A2F20;--g-gold:#5E3D00;--g-gold-hi:#8A6212;--g-on:#FBBD23;--g-grad:linear-gradient(135deg,#0A0A0A,#0A0A0A);--g-soft:rgba(94,61,0,.09);--g-gl:rgba(94,61,0,.5)}
html.spl.lt body{font-weight:500;background:radial-gradient(1100px 620px at 0% -8%,rgba(201,162,77,.13),transparent 62%),radial-gradient(900px 560px at 108% 14%,rgba(201,162,77,.09),transparent 60%),#FDFAF4!important;background-attachment:fixed!important}
html.spl.lt .sp.light,html.spl.lt .sms,html.spl.lt .spg.light{background:radial-gradient(1100px 620px at 0% -8%,rgba(201,162,77,.13),transparent 62%),radial-gradient(900px 560px at 108% 14%,rgba(201,162,77,.09),transparent 60%),#FDFAF4}
html.spl.lt .spg.light .lgl,html.spl.lt .spb-foot img,html.spl.lt .sp footer .mark{content:url(https://shashipallava.com/wp-content/uploads/2026/12/sp-logo-rrr-ink.png)}
html body.home .entry-content>.sp{margin-top:0!important}
html body:not(#z) .sp .btn,html body:not(#z) .sp .dnav a.acct,html body:not(#z) .sp .install,html body:not(#z) .spb-btn,html body:not(#z) .spb-bar nav a.acct,html body:not(#z) .spm-btns .wp-block-button__link,html body:not(#z) .sms .sms-btn,html body:not(#z) .spa .spa-fab,html body:not(#z) .spa .spa-act.main,html body:not(#z) .spa .spa-quick button.main,html body:not(#z) .spa .spa-form button,html body:not(#z) .spg .spg-btn,html body:not(#z) .spx .spx-go,html body:not(#z) .spx .spx-wa{background:#0A0A0A!important;color:#FBBD23!important;border:1px solid #C9962A!important}
html body:not(#z) .sp .btn:hover,html body:not(#z) .sp .dnav a.acct:hover,html body:not(#z) .sp .install:hover,html body:not(#z) .spb-btn:hover,html body:not(#z) .spb-bar nav a.acct:hover,html body:not(#z) .spm-btns .wp-block-button__link:hover,html body:not(#z) .sms .sms-btn:hover,html body:not(#z) .spa .spa-fab:hover,html body:not(#z) .spa .spa-act.main:hover,html body:not(#z) .spa .spa-quick button.main:hover,html body:not(#z) .spa .spa-form button:hover,html body:not(#z) .spg .spg-btn:hover,html body:not(#z) .spx .spx-go:hover,html body:not(#z) .spx .spx-wa:hover{background:#1C1608!important;color:#FFD666!important;border-color:#FBBD23!important}
html body .sp .install svg{stroke:currentColor}
html .sp .eyebrow,html .spb-eyebrow{font-size:.74rem!important;font-weight:800;letter-spacing:.14em;padding:9px 20px}
html.spl.lt .spx-wrap.lt .spx-eye{background:linear-gradient(135deg,#0A0A0A,#0A0A0A);border-color:transparent;color:#FBBD23;box-shadow:0 10px 22px -14px rgba(40,26,7,.8)}
/* section labels are not buttons (owner, 18 Dec 2026): plum on a soft lilac, never black and gold */
html.spl.lt .sp .eyebrow,html.spl.lt .sp .creds li,html.spl.lt .spb-eyebrow{background:#F1E6F5!important;border:1px solid #DCC6E6!important;color:#4A2B5E!important;box-shadow:none!important}
html:not(.lt) .sp .eyebrow,html:not(.lt) .sp .creds li,html:not(.lt) .spb-eyebrow{background:rgba(160,110,190,.16)!important;border:1px solid rgba(190,150,215,.38)!important;color:#E6D3F0!important;box-shadow:none!important}
html .sp .appbar img{height:68px}html .sp .appbar.tight img{height:56px}html .spb-bar .lg img{height:64px}
@media (min-width:900px){html .sp .appbar img{height:80px}html .sp .appbar.tight img{height:64px}html .spb-bar .lg img{height:74px}}
html.spl.lt .sp.light .card .ic,html.spl.lt .sp.light .step .ic{background:linear-gradient(135deg,#FFD666,#E3A21A);border-color:#C08A12;box-shadow:0 12px 24px -12px rgba(176,120,10,.75)}
html.spl.lt .sp.light .card .ic svg,html.spl.lt .sp.light .step .ic svg{stroke:#241703;stroke-width:2}
html.spl.lt .spa-fab{box-shadow:0 0 0 1.5px #E5C57A,0 12px 30px -14px rgba(0,0,0,.6)}
html.spl.lt .sp .spg-pill,html.spl.lt .spg-pill{color:#5E3D00;border-color:rgba(94,61,0,.5)}
html.spl.lt .spx-wrap.lt .spx h2,html.spl.lt .spx-wrap.lt .spx .spx-ok b{color:#0F0A05}
html.spl.lt .spx-wrap.lt .spx h2 span,html.spl.lt .spx-wrap.lt .spx-ok a,html.spl.lt .spx-wrap.lt .spx .spx-note a{color:#5E3D00}
html.spl.lt .spx-wrap.lt .spx p:not(.spx-err),html.spl.lt .spx-wrap.lt .spx label>span,html.spl.lt .spx-wrap.lt .spx .spx-ok>span,html.spl.lt .spx-wrap.lt .spx-later,html.spl.lt .spx-wrap.lt .spx-x{color:#3A2F20}
html.spl.lt .spx-wrap.lt .spx-go{background:linear-gradient(135deg,#0A0A0A,#0A0A0A);color:#FBBD23}
CSS
		. "\n</style>\n";
}, 99 );

/* "Revive, Rise & Relive" never breaks across two lines (owner, 15 Dec 2026):
   its spaces become non-breaking in page and post text, outside tags and scripts. */
add_filter( 'the_content', function ( $html ) {
	if ( false === stripos( $html, 'Revive,' ) ) {
		return $html;
	}
	$skip = false;
	$out  = '';
	foreach ( preg_split( '/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE ) as $bit ) {
		if ( '' !== $bit && '<' === $bit[0] ) {
			if ( preg_match( '#^<(/?)(script|style)\b#i', $bit, $m ) ) {
				$skip = '' === $m[1];
			}
		} elseif ( ! $skip ) {
			$bit = preg_replace( '/Revive,\s+Rise\s+(&amp;|&\#0?38;|&|and)\s+Relive/', 'Revive,&nbsp;Rise&nbsp;$1&nbsp;Relive', $bit );
		}
		$out .= $bit;
	}
	return $out;
}, 99 );

/* Brand type, site-wide (owner, 9 Dec 2026): Playfair Display for headings,
   Montserrat for everything else. The same rules sit in the static /webinar/
   and /members/ pages - website/brandfont/sp-fonts.css is the source. */
add_action( 'wp_head', function () {
	if ( is_admin() ) {
		return;
	}
	echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'
		. '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&family=Playfair+Display:wght@600;700;800&display=swap">'
		. "<style id=\"sp-brand-type\">
" . <<<'CSS'
html body,html body *:not(:where(code,pre,kbd,samp)){font-family:"Montserrat",-apple-system,"Segoe UI",Arial,sans-serif!important}
html body :is(h1,h2,h3):not(.sp-plain),html body :is(h1,h2,h3):not(.sp-plain) *,html body .sp .hero .name{font-family:"Playfair Display",Georgia,"Times New Roman",serif!important;font-weight:700!important;letter-spacing:-.005em!important}
CSS
		. "
</style>
";
}, 99 );

add_action( 'wp_head', function () {
	if ( is_admin() || is_feed() ) {
		return;
	}
	$f      = sp_seo_facts();
	$person = array(
		'@type'       => 'Person',
		'@id'         => home_url( '/#shashi' ),
		'name'        => $f['name'],
		'jobTitle'    => array( 'Life Coach', 'Relationship Coach', 'Mindset Coach', 'Mindset Mentor', 'Entrepreneur' ),
		'description' => $f['name'] . ' is a life, relationship and mindset coach, mindset mentor and entrepreneur based in ' . $f['city'] . ', ' . $f['region'] . ', who coaches women online across India in English, Hindi and Hinglish.',
		'url'         => $f['about'],
		'image'       => $f['image'],
		'email'       => $f['email'],
		'telephone'   => $f['phone'],
		'sameAs'      => $f['same_as'],
		'homeLocation' => array( '@type' => 'Place', 'name' => $f['city'] . ', ' . $f['region'] . ', India' ),
		'knowsAbout'  => array( 'Life coaching', 'Relationship coaching', 'Mindset coaching', 'Emotional well-being', 'Boundaries', 'Self-worth', 'Mindfulness', 'NLP' ),
		'hasCredential' => array( '@type' => 'EducationalOccupationalCredential', 'name' => 'Certified Life Coach',
			'recognizedBy' => array( '@type' => 'Organization', 'name' => 'Alison' ) ),
		'alumniOf'    => array( '@type' => 'CollegeOrUniversity', 'name' => 'Kurukshetra University' ),
		'worksFor'    => array( array( '@id' => home_url( '/#coaching' ) ), array( '@type' => 'Organization', 'name' => 'piXelmart' ) ),
	);
	$service = array(
		'@type'       => 'ProfessionalService',
		'@id'         => home_url( '/#coaching' ),
		'name'        => $f['name'] . ' - Life, Relationship & Mindset Coaching',
		'description' => 'Online life, relationship and mindset coaching for women aged 18 to 55, by ' . $f['name'] . ', based in ' . $f['city'] . ', ' . $f['region'] . '. Live webinar (' . sp_seo_webinar_fee() . ') and the 6-month Revive, Rise and Relive program.',
		'url'         => $f['url'],
		'image'       => $f['image'],
		'logo'        => $f['logo'],
		'email'       => $f['email'],
		'telephone'   => $f['phone'],
		'founder'     => array( '@id' => home_url( '/#shashi' ) ),
		'address'     => array( '@type' => 'PostalAddress', 'addressLocality' => $f['city'], 'addressRegion' => $f['region'], 'addressCountry' => 'IN' ),
		'areaServed'  => array( array( '@type' => 'State', 'name' => 'Punjab' ), array( '@type' => 'City', 'name' => 'Chandigarh' ), array( '@type' => 'Country', 'name' => 'India' ) ),
		'availableLanguage' => array( 'English', 'Hindi', 'Hinglish' ),
		'sameAs'      => $f['same_as'],
	);
	$graph = array( '@context' => 'https://schema.org', '@graph' => array( $person, $service ) );
	echo "\n<script type=\"application/ld+json\" id=\"sp-entity\">" . wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ) . "</script>\n"; // phpcs:ignore
}, 20 );

/* Meta Pixel on every public page (owner, 19 Dec 2026: "sabhi page par pixel set kar do").
   Pixel 855731983067648, "New Pixels", ad account piXelmart5 - the same one /webinar/
   (a static page, not WordPress) loads from webinar.js. PageView here; the forms fire
   Lead themselves (sp-lead.php popup, the homepage webinar form). Not for anyone logged
   in: the members' area is private, and Shashi's own visits would skew the numbers.
   Named in the privacy notice (page 171). */
defined( 'SP_META_PIXEL' ) || define( 'SP_META_PIXEL', '855731983067648' );
add_action( 'wp_head', function () {
	if ( is_admin() || is_feed() || is_user_logged_in() || ! SP_META_PIXEL ) {
		return;
	}
	echo "\n<script id=\"sp-meta-pixel\">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','" . SP_META_PIXEL . "');fbq('track','PageView');</script>\n"; // phpcs:ignore
}, 5 );

/* /llms.txt - a plain introduction for AI crawlers, rebuilt on every request */
add_action( 'parse_request', function () {
	$path = isset( $_SERVER['REQUEST_URI'] ) ? strtok( wp_unslash( $_SERVER['REQUEST_URI'] ), '?' ) : '';
	if ( '/llms.txt' !== $path ) {
		return;
	}
	$f     = sp_seo_facts();
	$lines = array(
		'# ' . $f['name'] . ' - ' . $f['roles'],
		'',
		'> ' . $f['name'] . ' is a life, relationship and mindset coach, mindset mentor and entrepreneur based in ' . $f['city'] . ', ' . $f['region'] . ', India. She coaches women aged 18 to 55 online, in English, Hindi and Hinglish, on mindset, confidence, emotional well-being and relationships, through coaching conversations and practical mindset tools. Certified Life Coach, MCA from Kurukshetra University. As an entrepreneur, her company piXelmart recently launched piXel Agentic AI in India, the UAE, Canada and the US.',
		'',
		'## Key pages',
		'- [Home](' . $f['url'] . '): about the coaching, live webinar registration, FAQ',
		'- [Programme](' . home_url( '/programme/' ) . '): the four memberships - Unlocking Power (Rs 9,999), The Rise Circle (Rs 1,26,150), The Elite Inner Circle (Rs 4,99,999) and Personal Breakthrough with Shashi (Rs 14,999)',
		'- [About Shashi Pallava](' . $f['about'] . '): who she is, where she is based, how she works',
		'- [Membership](' . home_url( '/membership/' ) . '): four memberships - Unlocking Power (Starter), The Rise Circle (Gold), The Elite Inner Circle (Diamond) and Personal Breakthrough with Shashi (one-to-one mentorship)',
		'- [Blog](' . home_url( '/blog/' ) . '): short reads on boundaries, relationships, healing and mindset',
		'- [Policy](' . home_url( '/policy/' ) . '): privacy and points rules',
		'',
		'## Programs',
		'- Live Webinar: ' . sp_seo_webinar_fee() . ', online, open to everyone.',
		'- Revive, Rise & Relive: Rs 999, a 6-month online program - private WhatsApp community, live webinars, challenges on Mentie Go, and one personal 1:1 session. For women aged 18 to 55.',
		'- Coaching is not therapy and does not replace medical or mental health care.',
		'',
		'## Contact',
		'- WhatsApp: ' . $f['phone'],
		'- Email: ' . $f['email'],
		'- Instagram and Facebook: @ShashiPallava',
		'',
		'## Blog posts',
	);
	foreach ( get_posts( array( 'numberposts' => 200, 'post_status' => 'publish' ) ) as $p ) {
		$lines[] = '- [' . html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ) . '](' . get_permalink( $p ) . ')';
	}
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	echo implode( "\n", $lines ) . "\n"; // phpcs:ignore
	exit;
} );
