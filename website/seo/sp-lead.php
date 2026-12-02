<?php
/**
 * SP Lead - turns website visitors into leads.
 *
 * Runs as the Code Snippets snippet "SP Lead" (published by
 * website/tools/push_seo.py; edit here, not in wp-admin).
 *
 * A browser cannot hand over who is visiting, so every page offers a short
 * form instead: name, city, WhatsApp number and email, in return for the
 * invite to Shashi's free live webinar. It posts to /sp/v1/lead (SP Game),
 * which stores one row per person (option sp_g_visitors), emails Shashi and
 * sends the visitor a branded welcome email. The leads are in Play & Grow ->
 * Admin, with a CSV download.
 *
 * When it shows: once per visit, after 25 seconds, half-way down the page, or
 * when a desktop visitor moves to leave - whichever comes first. Never to
 * signed-in members, never on the policy page. "Not now" rests it for 3 days;
 * a sent form stops it for good on that browser. window.SPLead.open() opens it
 * from any button.
 */

if ( ! defined( 'ABSPATH' ) ) {
	return;
}

add_action( 'wp_footer', function () {
	if ( is_admin() || is_user_logged_in() || is_page( 'policy' ) ) {
		return;
	}
	$api = esc_url_raw( rest_url( 'sp/v1/lead' ) );
	?>
<style id="sp-lead-css">
.spl-wrap{position:fixed;inset:0;z-index:2147483000;display:none;align-items:center;justify-content:center;padding:16px;
  background:rgba(0,0,0,.62);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px)}
.spl-wrap.on{display:flex;animation:splIn .25s ease-out}
@keyframes splIn{from{opacity:0}to{opacity:1}}
.spl{position:relative;width:100%;max-width:430px;max-height:calc(100vh - 32px);overflow:auto;background:#121214;color:#FAFAFA;
  border:1px solid rgba(251,189,35,.35);border-radius:20px;padding:26px 22px 20px;box-shadow:0 30px 80px -20px rgba(0,0,0,.8),0 0 60px -30px rgba(251,189,35,.6);
  font-family:"Archivo",-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif;text-align:left}
.spl *{box-sizing:border-box}
.spl-x{position:absolute;top:10px;right:10px;width:36px;height:36px;border:0;border-radius:10px;background:transparent;color:#A2A2AB;font-size:22px;line-height:1;cursor:pointer}
.spl-x:hover{color:#FAFAFA;background:rgba(255,255,255,.06)}
.spl-eye{display:inline-block;margin:0 0 10px;padding:5px 11px;border:1px solid rgba(251,189,35,.35);border-radius:999px;
  color:#FBBD23;font-size:.62rem;font-weight:700;letter-spacing:.16em;text-transform:uppercase}
.spl h2{margin:0 0 8px;font-size:1.45rem;line-height:1.2;font-weight:800;letter-spacing:-.01em;color:#FAFAFA}
.spl h2 span{color:#FBBD23}
.spl p{margin:0 0 16px;color:#C4C4CB;font-size:.92rem;line-height:1.5}
.spl label{display:block;margin:0 0 10px}
.spl label>span{display:block;margin:0 0 5px;font-size:.72rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#A2A2AB}
.spl input[type=text],.spl input[type=email],.spl input[type=tel],.spl select{width:100%;height:46px;padding:0 13px;border-radius:12px;
  border:1px solid #2A2A2E;background:#0A0A0B;color:#FAFAFA;font:inherit;font-size:1rem}
.spl input:focus,.spl select:focus{outline:none;border-color:#FBBD23;box-shadow:0 0 0 3px rgba(251,189,35,.18)}
.spl-row{display:flex;gap:8px}
.spl-row select{flex:0 0 96px;padding:0 6px}
.spl-two{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.spl label.spl-ok{display:flex;gap:9px;align-items:flex-start;margin:6px 0 14px;font-size:.78rem;line-height:1.45;color:#A2A2AB;cursor:pointer}
.spl .spl-ok input{flex:none;width:18px;height:18px;margin:1px 0 0;accent-color:#FBBD23}
.spl .spl-ok>span{display:inline;margin:0;text-transform:none;letter-spacing:0;font-size:.78rem;font-weight:400;color:#A2A2AB}
.spl-ok a{color:#FBBD23}
.spl-go{width:100%;min-height:50px;border:0;border-radius:12px;cursor:pointer;font:inherit;font-weight:800;font-size:.95rem;
  color:#0A0A0B;background:linear-gradient(135deg,#FFD666,#FBBD23)}
.spl-go[disabled]{opacity:.6;cursor:wait}
.spl .spl-err{min-height:1.2em;margin:8px 0 0;color:#ff8a80;font-size:.82rem}
.spl-later{display:block;margin:10px auto 0;border:0;background:none;color:#A2A2AB;font:inherit;font-size:.8rem;cursor:pointer;text-decoration:underline}
.spl-hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}
.spl-done{text-align:center;padding:10px 0 4px}
.spl-done .spl-tick{width:56px;height:56px;margin:0 auto 12px;border-radius:50%;display:grid;place-items:center;background:rgba(251,189,35,.14);color:#FBBD23;font-size:28px}
.spl-wa{display:flex;align-items:center;justify-content:center;width:100%;min-height:48px;margin-top:6px;border-radius:12px;
  border:1px solid #2A2A2E;color:#FAFAFA;text-decoration:none;font-weight:700;font-size:.9rem}
@media (max-width:420px){.spl-two{grid-template-columns:1fr}.spl{padding:24px 18px 18px}.spl h2{font-size:1.3rem}}
</style>
<div class="spl-wrap" id="spl" role="dialog" aria-modal="true" aria-labelledby="spl-t" hidden>
  <div class="spl">
    <button type="button" class="spl-x" aria-label="Close">&times;</button>
    <div class="spl-form">
      <span class="spl-eye">Free live webinar</span>
      <h2 id="spl-t">Ready to feel like <span>yourself</span> again?</h2>
      <p>Leave your details and Shashi will send you the invite for her next free live webinar.</p>
      <form novalidate>
        <label><span>Your name</span><input type="text" name="name" autocomplete="name" required></label>
        <div class="spl-two">
          <label><span>City</span><input type="text" name="city" autocomplete="address-level2" required></label>
          <label><span>Email</span><input type="email" name="email" autocomplete="email" inputmode="email" required></label>
        </div>
        <label><span>WhatsApp number</span>
          <span class="spl-row" style="display:flex;text-transform:none;letter-spacing:0">
            <select name="cc" aria-label="Country code">
              <option value="91" selected>+91 IN</option><option value="1">+1 US/CA</option><option value="44">+44 UK</option>
              <option value="61">+61 AU</option><option value="971">+971 AE</option><option value="65">+65 SG</option>
              <option value="974">+974 QA</option><option value="966">+966 SA</option><option value="64">+64 NZ</option><option value="49">+49 DE</option>
            </select>
            <input type="tel" name="phone" autocomplete="tel-national" inputmode="tel" placeholder="98765 43210" required>
          </span>
        </label>
        <div class="spl-hp" aria-hidden="true"><input type="text" name="website" tabindex="-1" autocomplete="off"></div>
        <label class="spl-ok"><input type="checkbox" name="consent" value="1"><span>I agree that Shashi Pallava may contact me on WhatsApp and email about her webinars and programs. I can opt out any time. <a href="/policy/" target="_blank" rel="noopener">Privacy</a></span></label>
        <button type="submit" class="spl-go">Send me the invite</button>
        <p class="spl-err" role="alert"></p>
      </form>
      <button type="button" class="spl-later">Not now</button>
    </div>
    <div class="spl-done" hidden>
      <div class="spl-tick">&#10003;</div>
      <h2>Thank you, <span class="spl-name"></span>!</h2>
      <p>Your invite is on its way to <b class="spl-mail"></b>. If you do not see it, check the Promotions or Spam folder.</p>
      <button type="button" class="spl-go spl-close">Continue reading</button>
      <a class="spl-wa" href="https://wa.me/919876732099?text=Hi%20Shashi%2C%20I%20just%20asked%20for%20the%20free%20webinar%20invite%20on%20your%20website." target="_blank" rel="noopener">Message Shashi on WhatsApp</a>
    </div>
  </div>
</div>
<script id="sp-lead-js">
(function () {
	if (window.SPLead) { return; }
	var API = <?php echo wp_json_encode( $api ); ?>;
	var wrap = document.getElementById('spl');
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
		if (!force && document.querySelector('[aria-modal="true"]:not(#spl):not([hidden])')) { return; }
		shown = true;
		try { sessionStorage.setItem('sp-lead-seen', '1'); } catch (e) {}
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

	wrap.querySelector('.spl-x').addEventListener('click', function () { close(true); });
	wrap.querySelector('.spl-later').addEventListener('click', function () { close(true); });
	wrap.querySelector('.spl-close').addEventListener('click', function () { close(false); });
	wrap.addEventListener('click', function (e) { if (e.target === wrap) { close(true); } });
	document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && wrap.classList.contains('on')) { close(true); } });

	var form = wrap.querySelector('form'), err = wrap.querySelector('.spl-err'), btn = wrap.querySelector('.spl-go');
	form.addEventListener('submit', function (e) {
		e.preventDefault();
		var d = {};
		['name', 'city', 'email', 'cc', 'phone', 'website'].forEach(function (k) { d[k] = (form.elements[k].value || '').trim(); });
		d.consent = form.elements.consent.checked ? 1 : 0;
		var msg = '';
		if (d.name.length < 2) { msg = 'Please enter your name.'; }
		else if (d.city.length < 2) { msg = 'Please enter your city.'; }
		else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) { msg = 'Please enter a valid email address.'; }
		else if (d.phone.replace(/\D/g, '').length < 6) { msg = 'Please enter your WhatsApp number.'; }
		else if (!d.consent) { msg = 'Please tick the box so Shashi can send you the invite.'; }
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
				wrap.querySelector('.spl-name').textContent = d.name.split(' ')[0];
				wrap.querySelector('.spl-mail').textContent = d.email;
				wrap.querySelector('.spl-form').hidden = true;
				wrap.querySelector('.spl-done').hidden = false;
				if (window.gtag) { window.gtag('event', 'generate_lead', { method: 'webinar_popup' }); }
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
