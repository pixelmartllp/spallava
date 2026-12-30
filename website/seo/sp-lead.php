<?php
/**
 * SP Lead - turns website visitors into leads.
 *
 * Runs as the Code Snippets snippet "SP Lead" (published by
 * website/tools/push_seo.py; edit here, not in wp-admin).
 *
 * A browser cannot hand over who is visiting, so every page offers a short
 * form instead: name, city, WhatsApp number and email, in return for the
 * invite to Shashi's live webinar. It posts to /sp/v1/lead (SP Game),
 * which stores one row per person (option sp_g_visitors), emails Shashi and
 * sends the visitor a branded welcome email. The leads are in Play & Grow ->
 * Admin, with a CSV download.
 *
 * When it shows: once per visit, after 25 seconds, half-way down the page, or
 * when a desktop visitor moves to leave - whichever comes first. Home page
 * only (owner, 30 Dec 2026); never to signed-in members. "Not now" rests it for 3 days;
 * a sent form stops it for good on that browser. window.SPLead.open() opens it
 * from any button.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

add_action( 'wp_footer', function () {
	// Home page only (owner, 30 Dec 2026): every other page already leads somewhere specific.
	if ( is_admin() || is_user_logged_in() || ! is_front_page() ) {
		return;
	}
	$api = esc_url_raw( rest_url( 'sp/v1/lead' ) );
	?>
<style id="sp-lead-css">
.spx-wrap{position:fixed;inset:0;z-index:2147483000;display:none;align-items:center;justify-content:center;padding:16px;
  background:rgba(0,0,0,.62);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px)}
.spx-wrap.on{display:flex;animation:spxIn .25s ease-out}
@keyframes spxIn{from{opacity:0}to{opacity:1}}
.spx{position:relative;width:100%;max-width:430px;max-height:calc(100vh - 32px);overflow:auto;background:#121214;color:#FAFAFA;
  border:1px solid rgba(251,189,35,.35);border-radius:20px;padding:26px 22px 20px;box-shadow:0 30px 80px -20px rgba(0,0,0,.8),0 0 60px -30px rgba(251,189,35,.6);
  font-family:"Archivo",-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif;text-align:left}
.spx *{box-sizing:border-box}
.spx-x{position:sticky;top:0;z-index:2;float:right;display:grid;place-items:center;width:40px;height:40px;margin:-12px -8px 0 8px;padding:0;border:1px solid #2A2A2E;border-radius:50%;background:#1C1C20;color:#FAFAFA;font-size:26px;line-height:1;cursor:pointer}
.spx-x:hover{background:#2A2A2E}
.spx-eye{display:inline-block;margin:0 0 10px;padding:5px 11px;border:1px solid rgba(251,189,35,.35);border-radius:999px;
  color:#FBBD23;font-size:.62rem;font-weight:700;letter-spacing:.16em;text-transform:uppercase}
.spx h2{margin:0 0 8px;font-size:1.45rem;line-height:1.2;font-weight:800;letter-spacing:-.01em;color:#FAFAFA}
.spx h2 span{color:#FBBD23}
.spx p{margin:0 0 16px;color:#C4C4CB;font-size:.92rem;line-height:1.5}
.spx label{display:block;margin:0 0 10px}
.spx label>span{display:block;margin:0 0 5px;font-size:.72rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#A2A2AB}
.spx input[type=text],.spx input[type=email],.spx input[type=tel],.spx select{width:100%;height:46px;padding:0 13px;border-radius:12px;
  border:1px solid #2A2A2E;background:#0A0A0B;color:#FAFAFA;font:inherit;font-size:1rem}
.spx input:focus,.spx select:focus{outline:none;border-color:#FBBD23;box-shadow:0 0 0 3px rgba(251,189,35,.18)}
.spx-row{display:flex;gap:8px}
.spx-row select{flex:0 0 96px;padding:0 6px}
.spx-two{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.spx label.spx-ok{display:flex;gap:9px;align-items:flex-start;margin:6px 0 14px;font-size:.78rem;line-height:1.45;color:#A2A2AB;cursor:pointer}
.spx .spx-ok input{flex:none;width:18px;height:18px;margin:1px 0 0;accent-color:#FBBD23}
.spx .spx-ok>span{display:inline;margin:0;text-transform:none;letter-spacing:0;font-size:.78rem;font-weight:400;color:#A2A2AB}
.spx-ok a,.spx .spx-note a{color:#FBBD23}
.spx .spx-note{margin:4px 0 8px;font-size:.74rem;line-height:1.45;color:#8E8E96}
.spx .spx-ok b{color:#C4C4CB;font-weight:600}
.spx-go{width:100%;min-height:50px;border:0;border-radius:12px;cursor:pointer;font:inherit;font-weight:800;font-size:.95rem;
  color:#0A0A0B;background:linear-gradient(135deg,#FFD666,#FBBD23)}
.spx-go[disabled]{opacity:.6;cursor:wait}
.spx .spx-err{min-height:1.2em;margin:8px 0 0;color:#ff8a80;font-size:.82rem}
.spx-later{display:block;margin:10px auto 0;border:0;background:none;color:#A2A2AB;font:inherit;font-size:.8rem;cursor:pointer;text-decoration:underline}
.spx-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.spx-done{text-align:center;padding:10px 0 4px}
.spx-done .spx-tick{width:56px;height:56px;margin:0 auto 12px;border-radius:50%;display:grid;place-items:center;background:rgba(251,189,35,.14);color:#FBBD23;font-size:28px}
.spx-wa{display:flex;align-items:center;justify-content:center;width:100%;min-height:48px;margin-top:6px;border-radius:12px;
  border:1px solid #2A2A2E;color:#FAFAFA;text-decoration:none;font-weight:700;font-size:.9rem}
/* light theme: the site-wide champagne-parchment palette */
.spx-wrap.lt{background:rgba(30,25,18,.42)}
.spx-wrap.lt .spx{background:#FFFFFF;color:#1E1912;border-color:rgba(166,122,38,.42);box-shadow:0 30px 80px -24px rgba(30,25,18,.45)}
.spx-wrap.lt .spx h2{color:#1E1912}.spx-wrap.lt .spx h2 span,.spx-wrap.lt .spx-eye{color:#8A6212}
.spx-wrap.lt .spx-eye{border-color:rgba(166,122,38,.42)}
.spx-wrap.lt .spx p{color:#44392D}.spx-wrap.lt .spx .spx-note,.spx-wrap.lt .spx .spx-ok>span,.spx-wrap.lt .spx label>span{color:#776955}
.spx-wrap.lt .spx .spx-ok b{color:#44392D}
.spx-wrap.lt .spx input[type=text],.spx-wrap.lt .spx input[type=email],.spx-wrap.lt .spx input[type=tel],.spx-wrap.lt .spx select{background:#FFFDF9;border-color:#E4D4B6;color:#1E1912}
.spx-wrap.lt .spx-go{background:linear-gradient(135deg,#F2D898,#C9A24D);color:#1E1912}
.spx-wrap.lt .spx-ok a,.spx-wrap.lt .spx .spx-note a{color:#8A6212}
.spx-wrap.lt .spx-later{color:#776955}.spx-wrap.lt .spx-x{background:#F5EEE2;border-color:#E4D4B6;color:#1E1912}
.spx-wrap.lt .spx .spx-err{color:#B42318}
.spx-wrap.lt .spx-wa{border-color:#E4D4B6;color:#1E1912}
.spx-wrap.lt .spx-done .spx-tick{background:rgba(176,132,46,.14);color:#8A6212}
/* phones: a compact sheet from the bottom, the page still visible above it (owner, 22 Dec 2026) */
@media (max-width:560px){
  .spx-wrap{align-items:flex-end;padding:0}
  .spx{max-width:none;max-height:min(82vh,82dvh);border-radius:22px 22px 0 0;border-bottom:0;padding:18px 16px calc(14px + env(safe-area-inset-bottom))}
  .spx-wrap.on .spx{animation:spxUp .3s cubic-bezier(.2,.8,.2,1)}
  .spx-eye{margin:0 0 6px;padding:4px 10px;font-size:.58rem}
  .spx h2{margin:0 0 4px;font-size:1.12rem}
  .spx p{margin:0 0 10px;font-size:.82rem;line-height:1.4}
  .spx label{margin:0 0 8px}
  .spx label>span{margin:0 0 3px;font-size:.64rem}
  .spx input[type=text],.spx input[type=email],.spx input[type=tel],.spx select{height:42px;border-radius:10px;font-size:16px}
  .spx-two{gap:8px}
  .spx .spx-note{margin:2px 0 6px;font-size:.66rem;line-height:1.4}
  .spx label.spx-ok{margin:4px 0 10px}.spx .spx-ok>span{font-size:.7rem;line-height:1.4}
  .spx-go{min-height:46px}
  .spx-later{margin-top:6px}
}
@keyframes spxUp{from{transform:translateY(40%)}to{transform:none}}
</style>
<div class="spx-wrap" id="spx" role="dialog" aria-modal="true" aria-labelledby="spx-t" hidden>
  <div class="spx">
    <button type="button" class="spx-x" aria-label="Close">&times;</button>
    <div class="spx-form">
      <span class="spx-eye">Live webinar</span>
      <h2 id="spx-t">Ready to feel like <span>yourself</span> again?</h2>
      <p>Leave your details and Shashi will send you the invite for her next live webinar.</p>
      <form novalidate>
        <div class="spx-two">
          <label><span>Your name</span><input type="text" name="name" autocomplete="name" required></label>
          <label><span>City</span><input type="text" name="city" autocomplete="address-level2" required></label>
        </div>
        <label><span>Email</span><input type="email" name="email" autocomplete="email" inputmode="email" required></label>
        <label><span>WhatsApp number</span>
          <span class="spx-row" style="display:flex;text-transform:none;letter-spacing:0">
            <select name="cc" aria-label="Country code">
              <option value="91" selected>+91 IN</option><option value="1">+1 US/CA</option><option value="44">+44 UK</option>
              <option value="61">+61 AU</option><option value="971">+971 AE</option><option value="65">+65 SG</option>
              <option value="974">+974 QA</option><option value="966">+966 SA</option><option value="64">+64 NZ</option><option value="49">+49 DE</option>
            </select>
            <input type="tel" name="phone" autocomplete="tel-national" inputmode="tel" placeholder="98765 43210" required>
          </span>
        </label>
        <div class="spx-hp" aria-hidden="true"><input type="text" name="hp_x7" tabindex="-1" autocomplete="off"></div>
        <p class="spx-note">Shashi Pallava uses these details for what you agree to below and, in scrambled form, to measure our ads on Facebook and Instagram, keeps them for up to 2 years, and never sells them. You can withdraw any time. <a href="/policy/" target="_blank" rel="noopener">Privacy notice</a></p>
        <label class="spx-ok"><input type="checkbox" name="consent" value="1"><span>I am 18 or older, and I agree that Shashi Pallava may use my details to send me the webinar invite, contact me about it on WhatsApp and email, and send me news about Shashi's programs and offers.</span></label>
        <button type="submit" class="spx-go">Send me the invite</button>
        <p class="spx-err" role="alert"></p>
      </form>
      <button type="button" class="spx-later">Not now</button>
    </div>
    <div class="spx-done" hidden>
      <div class="spx-tick">&#10003;</div>
      <h2>Thank you, <span class="spx-name"></span>!</h2>
      <p>Your invite is on its way to <b class="spx-mail"></b>. If you do not see it, check the Promotions or Spam folder.</p>
      <button type="button" class="spx-go spx-close">Continue reading</button>
      <a class="spx-wa" href="https://wa.me/919876732099?text=Hi%20Shashi%2C%20I%20just%20asked%20for%20the%20webinar%20invite%20on%20your%20website." target="_blank" rel="noopener">Message Shashi on WhatsApp</a>
    </div>
  </div>
</div>
<script id="sp-lead-js">
(function () {
	if (window.SPLead) { return; }
	var API = <?php echo wp_json_encode( $api ); ?>;
	var wrap = document.getElementById('spx');
	if (!wrap) { return; }
	var KEY = 'sp-lead', REST = 3 * 864e5;
	function get() { try { return localStorage.getItem(KEY) || ''; } catch (e) { return ''; } }
	function put(v) { try { localStorage.setItem(KEY, v); } catch (e) {} }
	function resting() {
		var v = get();
		if (v === 'done') { return true; }
		if (v.indexOf('later:') === 0) { return Date.now() - Number(v.slice(6)) < REST; }
		return /(^|; )sp_lead=1/.test(document.cookie);
	}
	var shown = false, last = null;
	function open(force) {
		if (shown && !force) { return; }
		var seen = false;
		try { seen = !!sessionStorage.getItem('sp-lead-seen'); } catch (e) {}
		if (!force && (resting() || seen)) { return; }
		// never on top of another open dialog
		if (!force && document.querySelector('[aria-modal="true"]:not(#spx):not([hidden])')) { return; }
		shown = true;
		try { sessionStorage.setItem('sp-lead-seen', '1'); } catch (e) {}
		var light = false;
		light = document.documentElement.classList.contains('spl');
		wrap.classList.toggle('lt', light);
		last = document.activeElement;
		wrap.hidden = false;
		wrap.classList.add('on');
		setTimeout(function () { var f = wrap.querySelector('input[name=name]'); if (f) { f.focus(); } }, 60);
	}
	function close(later) {
		wrap.classList.remove('on');
		wrap.hidden = true;
		if (later && get() !== 'done') { put('later:' + Date.now()); }
		if (last && last.focus) { last.focus(); }
	}
	window.SPLead = { open: function () { open(true); } };

	wrap.querySelector('.spx-x').addEventListener('click', function () { close(true); });
	wrap.querySelector('.spx-later').addEventListener('click', function () { close(true); });
	wrap.querySelector('.spx-close').addEventListener('click', function () { close(false); });
	wrap.addEventListener('click', function (e) { if (e.target === wrap) { close(true); } });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && wrap.classList.contains('on')) { close(true); } });

	var form = wrap.querySelector('form'), err = wrap.querySelector('.spx-err'), btn = wrap.querySelector('.spx-go');
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var d = {};
		['name', 'city', 'email', 'cc', 'phone', 'hp_x7'].forEach(function (k) { d[k] = (form.elements[k].value || '').trim(); });
		d.consent = form.elements.consent.checked ? 1 : 0;
		d.updates = d.consent; /* one tick covers the invite and the news (owner, 8 Dec 2026) */
		var msg = '';
		if (d.name.length < 2) { msg = 'Please enter your name.'; }
		else if (d.city.length < 2) { msg = 'Please enter your city.'; }
		else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) { msg = 'Please enter a valid email address.'; }
		else if (d.phone.replace(/\D/g, '').length < 6) { msg = 'Please enter your WhatsApp number.'; }
		else if (!d.consent) { msg = 'Please tick the box - we need your consent to send the invite.'; }
		if (msg) { err.textContent = msg; return; }
		var q = new URLSearchParams(location.search);
		d.page = location.pathname;
		d.source = q.get('utm_source') || (document.referrer ? new URL(document.referrer).hostname : 'direct');
		err.textContent = '';
		btn.disabled = true;
		btn.textContent = 'Sending...';
		fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d) })
			.then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
			.then(function (res) {
				if (!res.ok) { throw new Error(res.j && res.j.message ? res.j.message : 'Something went wrong. Please try again.'); }
				put('done');
				document.cookie = 'sp_lead=1; max-age=' + 60 * 60 * 24 * 365 + '; path=/; SameSite=Lax';
				wrap.querySelector('.spx-name').textContent = d.name.split(' ')[0];
				wrap.querySelector('.spx-mail').textContent = d.email;
				wrap.querySelector('.spx-form').hidden = true;
				wrap.querySelector('.spx-done').hidden = false;
				if (window.gtag) { window.gtag('event', 'generate_lead', { method: 'webinar_popup' }); }
				if (window.fbq) { window.fbq('track', 'Lead', { content_name: 'Webinar invite (popup)' }, res.j.px ? { eventID: res.j.px } : {}); }
			})
			.catch(function (x) { err.textContent = x.message; })
			.then(function () { btn.disabled = false; btn.textContent = 'Send me the invite'; });
	});

	if (resting()) { return; }
	// triggers: 25 s on the page, half-way down, or a desktop exit
	var armed = Date.now() + 6000;
	setTimeout(function () { open(false); }, 25000);
	window.addEventListener('scroll', function onScroll() {
		var h = document.documentElement.scrollHeight - innerHeight;
		if (Date.now() > armed && h > 400 && scrollY / h > 0.5) { window.removeEventListener('scroll', onScroll); open(false); }
	}, { passive: true });
	document.addEventListener('mouseout', function (e) {
		if (!e.relatedTarget && e.clientY < 8 && Date.now() > armed && matchMedia('(pointer:fine)').matches) { open(false); }
	});
})();
</script>
	<?php
}, 30 );

/* [sp_privacy_form] - the DPDP rights form on the privacy page. Posts to
   /sp/v1/privacy (SP Game), which stores the request, emails Shashi and sends
   the person a reference. Printed from PHP so the page editor never mangles
   the script. */
add_shortcode( 'sp_privacy_form', function () {
	$api = esc_url_raw( rest_url( 'sp/v1/privacy' ) );
	ob_start();
	?>
<div class="sppf" id="your-data-form">
<style>
.sppf form{display:grid;gap:12px;max-width:560px;margin:18px 0 8px;padding:20px;border:1px solid var(--line,#2A2A2E);border-radius:16px;background:var(--card,#131315)}
.sppf label{display:block;font-size:.78rem;font-weight:700;letter-spacing:.04em;color:var(--muted,#A2A2AB)}
.sppf input,.sppf select,.sppf textarea{display:block;width:100%;margin-top:5px;padding:11px 12px;border-radius:10px;border:1px solid var(--line,#2A2A2E);
  background:var(--bg,#0A0A0B);color:var(--fg,#FAFAFA);font:inherit;font-size:.95rem;box-sizing:border-box}
.sppf textarea{min-height:90px}
.sppf button{min-height:48px;border:0;border-radius:12px;cursor:pointer;font:inherit;font-weight:800;color:#0A0A0B;background:linear-gradient(135deg,#FFD666,#FBBD23)}
.sppf .sppf-msg{min-height:1.2em;margin:0;font-size:.9rem}
.sppf .sppf-hp{position:absolute;left:-9999px}
</style>
<form novalidate>
  <label>What would you like us to do?
    <select name="kind">
      <option value="access">See the data you hold about me</option>
      <option value="correct">Correct or update my data</option>
      <option value="erase">Delete my data</option>
      <option value="withdraw">Withdraw my consent / stop messages</option>
      <option value="nominate">Nominate someone to act for me</option>
      <option value="grievance">A complaint about how my data was handled</option>
    </select></label>
  <label>Your name<input type="text" name="name" autocomplete="name" required></label>
  <label>Email you used with us<input type="email" name="email" autocomplete="email" required></label>
  <label>WhatsApp number (optional)<input type="tel" name="phone" autocomplete="tel"></label>
  <label>Details (optional)<textarea name="details" placeholder="For example, what to correct, or who you nominate"></textarea></label>
  <input class="sppf-hp" type="text" name="hp_x7" tabindex="-1" autocomplete="off" aria-hidden="true">
  <button type="submit">Send my request</button>
  <p class="sppf-msg" role="status"></p>
</form>
<script>
(function () {
	var f = document.querySelector('#your-data-form form');
	if (!f) { return; }
	var msg = f.querySelector('.sppf-msg'), btn = f.querySelector('button');
	f.addEventListener('submit', function (e) {
		e.preventDefault();
		var d = {};
		['kind', 'name', 'email', 'phone', 'details', 'hp_x7'].forEach(function (k) { d[k] = (f.elements[k].value || '').trim(); });
		if (d.name.length < 2) { msg.textContent = 'Please enter your name.'; return; }
		if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) { msg.textContent = 'Please enter the email address you used with us.'; return; }
		btn.disabled = true; msg.textContent = 'Sending...';
		fetch(<?php echo wp_json_encode( $api ); ?>, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(d) })
			.then(function (r) { return r.json().then(function (j) { if (!r.ok) { throw new Error(j.message); } return j; }); })
			.then(function (j) { f.reset(); msg.textContent = 'Thank you. Your reference is ' + j.id + '. We will reply to your email within 30 days.'; })
			.catch(function (x) { msg.textContent = x.message || 'Something went wrong. Please email shashipallava@gmail.com.'; })
			.then(function () { btn.disabled = false; });
	});
})();
</script>
</div>
	<?php
	return ob_get_clean();
} );
