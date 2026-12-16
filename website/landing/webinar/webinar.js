/* Webinar landing - registration, then UPI payment when the webinar has a fee.
 * Details (title, date, time, duration, fee) come from the page
 * "webinar-details" through /wp-json/sp/v1/webinar, so Shashi edits one page.
 * META_PIXEL_ID: paste the Meta Pixel ID to report PageView, Lead,
 * InitiateCheckout and AddPaymentInfo to Ads Manager. Empty = no pixel.
 */
(function () {
  'use strict';
  var META_PIXEL_ID = '';
  var API = '/wp-json/sp/v1/';
  var W = { title: '', fee: 0, upi: 'shashipallav@ybl', payee: 'Shashi Pallava', whatsapp: '919876732099' };
  var REG = null;
  var $ = function (id) { return document.getElementById(id); };

  /* ---- Meta Pixel (only when an ID is set) ---- */
  function track(ev, data) { if (window.fbq) { window.fbq('track', ev, data || {}); } }
  if (META_PIXEL_ID) {
    !function (f, b, e, v, n, t, s) { if (f.fbq) return; n = f.fbq = function () { n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
      if (!f._fbq) f._fbq = n; n.push = n; n.loaded = !0; n.version = '2.0'; n.queue = []; t = b.createElement(e); t.async = !0; t.src = v;
      s = b.getElementsByTagName(e)[0]; s.parentNode.insertBefore(t, s); }(window, document, 'script', 'https://connect.facebook.net/en_US/fbevents.js');
    window.fbq('init', META_PIXEL_ID);
    window.fbq('track', 'PageView');
  }

  /* where the visitor came from: the ad (utm / fbclid / ctwa_clid) or a referrer */
  function source() {
    var q = new URLSearchParams(location.search), parts = [];
    ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content'].forEach(function (k) { if (q.get(k)) parts.push(q.get(k)); });
    if (q.get('ctwa_clid')) parts.push('ctwa');
    else if (q.get('fbclid')) parts.push('facebook');
    if (!parts.length) { try { parts.push(document.referrer ? new URL(document.referrer).hostname : 'direct'); } catch (e) { parts.push('direct'); } }
    return parts.join(' / ').slice(0, 120);
  }
  function inr(n) { return '₹' + Number(n).toLocaleString('en-IN'); }
  function api(path, body) {
    return fetch(API + path, body ? { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) } : {})
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.message || 'Something went wrong. Please try again.'); return j; }); });
  }

  /* ---- the webinar's details ---- */
  api('webinar').then(function (w) {
    W = Object.assign(W, w);
    if (w.title) { $('w-title').textContent = w.title; document.title = w.title + ' - Live webinar with Shashi Pallava'; }
    var facts = $('w-facts'); facts.textContent = '';
    [['Date', w.date], ['Time', w.time], ['Duration', w.duration], ['Where', w.where]].forEach(function (f) {
      if (!f[1]) return;
      var li = document.createElement('li'), b = document.createElement('b');
      if (f[0] === 'Where') li.className = 'where';
      b.textContent = f[0]; li.appendChild(b); li.appendChild(document.createTextNode(f[1])); facts.appendChild(li);
    });
    var fee = W.fee > 0 ? inr(W.fee) : 'Free';
    $('st-pay').hidden = !(W.fee > 0); $('steps').classList.toggle('two', !(W.fee > 0));
    $('w-fee-btn').textContent = fee; $('w-fee-sticky').textContent = fee;
    $('reg-sub').textContent = W.fee > 0 ? 'Fill this in, pay ' + inr(W.fee) + ' by UPI, and your Zoom link comes on WhatsApp.' : 'Fill this in - it takes a minute.';
    $('reg-btn').textContent = W.fee > 0 ? 'Proceed to Secure Your Spot' : 'Register now';
  }).catch(function () {});

  /* 1 details, 2 payment, 3 confirmed; on 3 the last one waits for Shashi when there is a fee */
  function step(n) {
    Array.prototype.forEach.call($('steps').children, function (li, i) {
      li.className = i + 1 < n ? 'done' : (i + 1 === n ? 'on' : '');
      li.firstChild.textContent = i + 1 < n ? '\u2713' : String(i + 1);
    });
  }

  /* ---- step 1: register ---- */
  var form = $('reg'), msg = form.querySelector('.msg'), btn = $('reg-btn');
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var d = {};
    ['first_name', 'last_name', 'cc', 'phone', 'email', 'city', 'occupation', 'concern', 'website'].forEach(function (k) { d[k] = (form.elements[k].value || '').trim(); });
    d.consent = form.elements.consent.checked ? 1 : 0;
    d.source = source();
    var bad = '';
    if (d.first_name.length < 2) bad = 'Please enter your first name.';
    else if (!d.last_name) bad = 'Please enter your last name.';
    else if (d.phone.replace(/\D/g, '').length < 6) bad = 'Please enter your mobile number.';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) bad = 'Please enter your email address - your joining link comes there.';
    else if (!d.consent) bad = 'Please tick the box to agree - we need your consent to register you.';
    if (bad) { msg.textContent = bad; return; }
    msg.textContent = ''; btn.disabled = true; btn.textContent = 'Saving…';
    api('webinar/register', d).then(function (r) {
      REG = { id: r.id, fee: r.fee, first: d.first_name, phone: '+' + d.cc + ' ' + d.phone };
      try { localStorage.setItem('sp-webinar-reg', JSON.stringify(REG)); } catch (x) {}
      track('Lead', { content_name: W.title, value: r.fee || 0, currency: 'INR' });
      form.hidden = true;
      if (r.fee > 0) { showPay(); } else { showDone(false); }
    }).catch(function (x) { msg.textContent = x.message; btn.disabled = false; btn.textContent = W.fee > 0 ? 'Proceed to Secure Your Spot' : 'Register now'; });
  });

  /* ---- step 2: pay by UPI ---- */
  function showPay() {
    var upi = 'upi://pay?pa=' + W.upi + '&pn=' + encodeURIComponent(W.payee) + '&am=' + REG.fee + '&cu=INR&tn=' + encodeURIComponent('Webinar ' + REG.id);
    $('pay-amt').textContent = inr(REG.fee);
    $('pay-id').textContent = REG.id;
    $('upi-id').textContent = W.upi;
    $('upi-link').href = upi;
    $('pay-wa').href = 'https://wa.me/' + W.whatsapp + '?text=' + encodeURIComponent('Hi Shashi, I paid ' + inr(REG.fee) + ' for the webinar. My registration is ' + REG.id + '. Screenshot attached.');
    $('qr').textContent = '';
    if (window.QRCode) { new window.QRCode($('qr'), { text: upi, width: 200, height: 200, correctLevel: window.QRCode.CorrectLevel.M }); }
    else { $('qr').textContent = 'Use the button or the UPI ID'; }
    $('pay').hidden = false; step(2);
    $('reg-h').textContent = 'Almost there, ' + REG.first;
    $('reg-sub').textContent = 'Pay, and your Zoom link comes on WhatsApp.';
    $('register').scrollIntoView({ behavior: 'smooth', block: 'start' });
    track('InitiateCheckout', { content_name: W.title, value: REG.fee, currency: 'INR' });
  }
  var paid = $('paid'), pmsg = paid.querySelector('.msg');
  paid.addEventListener('submit', function (e) {
    e.preventDefault();
    var utr = paid.elements.utr.value.replace(/[^A-Za-z0-9]/g, '');
    if (utr.length < 6) { pmsg.textContent = 'Please enter the transaction ID (UTR) shown in your payment app.'; return; }
    var b = paid.querySelector('button'); b.disabled = true; pmsg.textContent = '';
    api('webinar/paid', { id: REG.id, utr: utr }).then(function () {
      track('AddPaymentInfo', { content_name: W.title, value: REG.fee, currency: 'INR' });
      $('pay').hidden = true;
      showDone(true);
    }).catch(function (x) { pmsg.textContent = x.message; b.disabled = false; });
  });
  document.querySelectorAll('.copy').forEach(function (c) {
    c.addEventListener('click', function () {
      var t = $(c.getAttribute('data-copy')).textContent;
      if (navigator.clipboard) { navigator.clipboard.writeText(t).then(function () { c.textContent = 'Copied'; }); }
    });
  });

  function showDone(afterPay) {
    try { localStorage.setItem('sp-webinar-reg', JSON.stringify(Object.assign(REG, { done: true }))); } catch (x) {}
    $('done-h').textContent = afterPay ? 'Thank you, ' + REG.first + '!' : 'You are registered, ' + REG.first + '!';
    $('done-p').textContent = afterPay
      ? 'Shashi checks your payment, then your personal Zoom link comes on WhatsApp' + (REG.phone ? ' at ' + REG.phone : '') + ' and by email. We send it again 24 hours, 1 hour and 10 minutes before we start. Your registration: ' + REG.id + '.'
      : 'Your personal Zoom link comes on WhatsApp and by email. We send it again 24 hours, 1 hour and 10 minutes before we start. Your registration: ' + REG.id + '.';
    $('done-wa').href = 'https://wa.me/' + W.whatsapp + '?text=' + encodeURIComponent('Hi Shashi, I just registered for the webinar (' + REG.id + ').');
    $('done').hidden = false; step(3);
    $('reg-h').textContent = 'See you there';
    $('reg-sub').textContent = '';
    $('register').scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  /* someone who registered but closed the page before paying gets the payment step back */
  try {
    var saved = JSON.parse(localStorage.getItem('sp-webinar-reg') || 'null');
    if (saved && saved.id && saved.fee > 0 && !saved.done) {
      REG = saved;
      form.hidden = true;
      api('webinar').then(function (w) { W = Object.assign(W, w); showPay(); }).catch(showPay);
    }
  } catch (x) {}

  /* the sticky button steps aside once the form is on screen */
  var sticky = $('sticky');
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (es) { es.forEach(function (en) { sticky.classList.toggle('off', en.isIntersecting); }); }, { threshold: 0.05 })
      .observe($('register'));
  }
})();
