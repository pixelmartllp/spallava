/* Webinar landing - registration, UPI payment when the webinar has a fee, then a
 * second form about the person. "Fee: Free for a limited time (usually 499)" on
 * the details page shows the usual fee struck out and skips the payment.
 * Details (title, date, time, duration, fee) come from the page
 * "webinar-details" through /wp-json/sp/v1/webinar, so Shashi edits one page.
 * META_PIXEL_ID: paste the Meta Pixel ID to report PageView, Lead,
 * InitiateCheckout and AddPaymentInfo to Ads Manager. Empty = no pixel.
 */
(function () {
  'use strict';
  var META_PIXEL_ID = '855731983067648'; // "New Pixels", ad account piXelmart5 (owner, 19 Dec 2026)
  var API = '/wp-json/sp/v1/';
  var W = { title: '', fee: 0, usual: 0, upi: 'shashipallav@ybl', payee: 'Shashi Pallava', whatsapp: '919876732099' };
  var REG = null, STEP = 'reg';
  var $ = function (id) { return document.getElementById(id); };
  var START = Number($('clock').getAttribute('data-start')) || 0;
  function all(sel, text) { document.querySelectorAll(sel).forEach(function (e) { e.textContent = text; }); }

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

  /* ---- the clock ---- */
  function tick() {
    var left = START - Math.floor(Date.now() / 1000), on = START > 0 && left > 0;
    document.querySelectorAll('[data-count]').forEach(function (c) { c.hidden = !on; });
    if (!START) { $('c-h').textContent = 'The date is coming soon'; return; }
    if (!on) {
      var live = left > -3 * 3600;
      $('c-h').textContent = live ? 'We are live now' : 'This session is over';
      $('c-p').textContent = live ? 'Registered already? Your link is in My Webinar.' : 'The next date will be on this page soon.';
      return;
    }
    [['[data-d]', Math.floor(left / 86400), 1], ['[data-h]', Math.floor(left / 3600) % 24, 2], ['[data-m]', Math.floor(left / 60) % 60, 2], ['[data-s]', left % 60, 2]].forEach(function (u) {
      var t = String(u[1]).padStart(u[2], '0');
      document.querySelectorAll(u[0]).forEach(function (b) {
        if (b.textContent === t) return;
        var i = document.createElement('i'); i.className = 'n'; i.textContent = t; b.textContent = ''; b.appendChild(i);
      });
    });
  }
  tick(); setInterval(tick, 1000);

  /* ---- sections come in as she scrolls ---- */
  var rise = document.querySelectorAll('.rise');
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (es) { es.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('seen'); io.unobserve(en.target); } }); }, { rootMargin: '0px 0px -8% 0px' });
    rise.forEach(function (e) {
      var sib = Array.prototype.indexOf.call(e.parentNode.children, e);
      if (e.classList.contains('card')) e.style.transitionDelay = sib * 70 + 'ms';
      io.observe(e);
    });
  } else { document.documentElement.classList.remove('js'); }

  /* registered: every Register button opens her own page instead */
  function mine(token) {
    if (token) { try { localStorage.setItem('sp-webinar-token', token); } catch (x) {} }
    document.querySelectorAll('[data-go]').forEach(function (a) {
      a.href = '/webinar/my/';
      a.querySelector('[data-t]').textContent = 'My Webinar';
      a.querySelector('[data-fee]').hidden = true;
    });
    $('already').hidden = true;
  }

  /* ---- the webinar's details ---- */
  api('webinar').then(function (w) {
    W = Object.assign(W, w);
    if (w.title) { all('[data-title]', w.title); document.title = w.title + ' - Live webinar with Shashi Pallava'; }
    if (w.date) all('[data-date]', w.date);
    if (w.time) all('[data-time]', w.time);
    // "11:00 AM - 1:00 PM IST" from the start and the length (the creative shows the range)
    var mins = 0, du = String(w.duration || '').toLowerCase(), hm = du.match(/([\d.]+)\s*h/), mm = du.match(/([\d.]+)\s*m(?!o)/);
    if (hm) mins += parseFloat(hm[1]) * 60; if (mm) mins += parseFloat(mm[1]);
    if (w.start && mins) {
      var t = function (s) { return new Date(s * 1000).toLocaleTimeString('en-US', { timeZone: 'Asia/Kolkata', hour: 'numeric', minute: '2-digit' }); };
      all('[data-span]', t(Number(w.start)) + ' \u2013 ' + t(Number(w.start) + mins * 60) + ' IST');
    } else if (w.time) all('[data-span]', w.time);
    all('[data-feetxt]', w.fee > 0 ? inr(w.fee) : 'FREE');
    $('f-dur').textContent = w.duration || '';
    if (w.start !== undefined) START = Number(w.start) || 0;
    tick();
    /* free: "Register FREE" with the usual price struck through; paid: "Register Now" and the price */
    document.querySelectorAll('[data-go]').forEach(function (a) {
      if (W.fee > 0 && a.getAttribute('href') !== '/webinar/my/') a.querySelector('[data-t]').textContent = 'Register Now';
    });
    document.querySelectorAll('[data-fee]').forEach(function (b) {
      b.textContent = '';
      if (W.fee > 0) { b.textContent = inr(W.fee); }
      else if (W.usual) { var s = document.createElement('s'); s.textContent = inr(W.usual); b.appendChild(s); }
    });
    $('w-offer').hidden = W.fee > 0; $('w-offer').textContent = W.usual ? 'Free for a limited time' : 'Free to join';
    $('st-pay').hidden = !(W.fee > 0); step(STEP);
    if (!REG) { $('reg-sub').textContent = W.fee > 0 ? 'Fill this in, pay ' + inr(W.fee) + ' by UPI, and your Zoom link comes on WhatsApp.' : 'Take the first step towards a healthier relationship mindset. Fill in your details below to secure your free registration.'; }
    if (W.fee > 0) { $('reg-h').textContent = 'Reserve your webinar seat'; $('reg-btn').textContent = 'Register Now'; }
    $('faq-join').textContent = W.fee > 0 ? 'Press Register Now, fill in the form, pay, and enter your UPI transaction ID. Shashi checks the payment.' : 'Press Register FREE and fill in the form.';
    resume();
  }).catch(function () {});

  /* reg, pay (only with a fee), about, zoom */
  function step(name) {
    STEP = name;
    var lis = Array.prototype.filter.call($('steps').children, function (li) { return !li.hidden; });
    var n = (W.fee > 0 ? { reg: 1, pay: 2, about: 3, zoom: 4 } : { reg: 1, pay: 1, about: 2, zoom: 3 })[name];
    lis.forEach(function (li, i) {
      li.className = i + 1 < n ? 'done' : (i + 1 === n ? 'on' : '');
      li.firstChild.textContent = i + 1 < n ? '\u2713' : String(i + 1);
    });
  }

  /* ---- step 1: register ---- */
  var form = $('reg'), msg = form.querySelector('.msg'), btn = $('reg-btn');
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var d = {};
    ['name', 'cc', 'phone', 'email', 'age', 'challenge', 'hp_x7'].forEach(function (k) { d[k] = (form.elements[k].value || '').trim(); });
    d.consent = form.elements.consent.checked ? 1 : 0;
    d.source = source();
    var bad = '';
    if (d.name.length < 2) bad = 'Please enter your name.';
    else if (d.phone.replace(/\D/g, '').length < 6) bad = 'Please enter your mobile number.';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) bad = 'Please enter your email address - your joining link comes there.';
    else if (!d.age) bad = 'Please choose your age group.';
    else if (!d.consent) bad = 'Please tick the box to agree - we need your consent to register you.';
    if (bad) { msg.textContent = bad; return; }
    msg.textContent = ''; btn.disabled = true; btn.textContent = 'Saving…';
    api('webinar/register', d).then(function (r) {
      REG = { id: r.id, fee: r.fee, first: r.first || d.name.split(/\s+/)[0], phone: '+' + d.cc + ' ' + d.phone, key: r.key, paid: r.status === 'payment_sent' || r.status === 'paid', w: W.title + W.date, again: !!r.again };
      keep(); mine(r.token);
      form.hidden = true;
      // what she chose here is already filled in on About You
      var ab = $('ab').elements;
      if (d.age && !ab.age.value) ab.age.value = d.age;
      if (d.challenge) Array.prototype.forEach.call($('ab').querySelectorAll('[name=topics]'), function (c) { if (c.value === d.challenge) c.checked = true; });
      if (r.again) { REG.yay = true; } else { track('Lead', { content_name: W.title, value: r.fee || 0, currency: 'INR' }); }
      // already registered: her details, never an error. With the about form still empty (and the key) she can fill it in
      if (r.again && (r.about || !r.key) && !(r.fee > 0 && !REG.paid)) { showAlready(r); return; }
      if (r.fee > 0 && !REG.paid) { showPay(); } else { showAbout(); }
    }).catch(function (x) { msg.textContent = x.message; btn.disabled = false; btn.textContent = W.fee > 0 ? 'Register Now' : 'Register FREE Now'; });
  });

  /* the heading of the new step at the top of the screen; a second time once the phone's keyboard has gone */
  function toTop() {
    $('sticky').hidden = true; // she has registered
    if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
    var go = function () { $('register').scrollIntoView({ behavior: 'instant', block: 'start' }); };
    go(); setTimeout(go, 400);
  }
  function keep() { try { localStorage.setItem('sp-webinar-reg', JSON.stringify(REG)); } catch (x) {} }

  /* ---- pay by UPI ---- */
  function showPay() {
    var upi = 'upi://pay?pa=' + W.upi + '&pn=' + encodeURIComponent(W.payee) + '&am=' + REG.fee + '&cu=INR&tn=' + encodeURIComponent('Webinar ' + REG.id);
    $('pay-amt').textContent = inr(REG.fee);
    $('pay-id').textContent = REG.id;
    $('upi-id').textContent = W.upi;
    $('upi-link').href = upi;
    $('pay-wa').href = 'https://wa.me/' + W.whatsapp + '?text=' + encodeURIComponent('Hi Shashi, I paid ' + inr(REG.fee) + ' for the webinar. My registration is ' + REG.id + '. Screenshot attached.');
    $('qr').textContent = '';
    if (!window.QRCode && !showPay.asked) { // loaded only when there is a fee
      showPay.asked = true;
      var q = document.createElement('script'); q.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js'; q.onload = q.onerror = drawQr; document.head.appendChild(q);
    } else { drawQr(); }
    function drawQr() {
      if (window.QRCode) { new window.QRCode($('qr'), { text: upi, width: 200, height: 200, correctLevel: window.QRCode.CorrectLevel.M }); }
      else { $('qr').textContent = 'Use the button or the UPI ID'; }
    }
    $('pay').hidden = false; step('pay');
    $('reg-h').textContent = 'Almost there, ' + REG.first;
    $('reg-sub').textContent = 'Pay, and your Zoom link comes on WhatsApp.';
    toTop();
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
      REG.paid = true; keep();
      if (REG.key) { showAbout(); } else { showDone(); }
    }).catch(function (x) { pmsg.textContent = x.message; b.disabled = false; });
  });
  document.querySelectorAll('.copy').forEach(function (c) {
    c.addEventListener('click', function () {
      var t = $(c.getAttribute('data-copy')).textContent;
      if (navigator.clipboard) { navigator.clipboard.writeText(t).then(function () { c.textContent = 'Copied'; }); }
    });
  });

  /* ---- about you: she is registered already, so leaving here loses nothing ---- */
  function showAbout() {
    $('about').hidden = false; step('about');
    if (window.SPProfile && !showAbout.card) { showAbout.card = true; window.SPProfile.mount($('ab'), { id: REG.id, key: REG.key, first: REG.first, avatar: '', photo: '' }); }
    $('reg-eye').textContent = REG.paid ? '\u2713 Payment sent' : '\u2713 Registered';
    $('reg-h').textContent = REG.again ? 'You are already registered, ' + REG.first + '!' : REG.paid ? 'Thank you, ' + REG.first + '!' : 'You are registered, ' + REG.first + '!';
    $('reg-sub').textContent = REG.paid
      ? 'Shashi checks your payment, then your Zoom link comes on WhatsApp and by email.'
      : 'Your personal Zoom link is on its way on WhatsApp' + (REG.phone ? ' at ' + REG.phone : '') + ', and by email.';
    if (REG.again) $('reg-sub').textContent = 'Your seat is kept and your Zoom link comes on WhatsApp and by email. One thing is left: tell Shashi a little about you.';
    toTop();
    if (!REG.yay) yay();
  }

  /* the popup straight after registering: the thank-you, and the next step, so nobody misses About You
     (owner, 21 Dec 2026). Once per registration. */
  function yay() {
    REG.yay = true; keep();
    var d = $('yay');
    if (!d || !d.showModal) return;
    $('yay-h').textContent = (REG.paid ? 'Thank you, ' : 'You are registered, ') + REG.first + '!';
    $('yay-p').textContent = REG.paid
      ? 'Shashi checks your payment, then your Zoom link comes on WhatsApp and by email.'
      : 'Your personal Zoom link is on its way on WhatsApp' + (REG.phone ? ' at ' + REG.phone : '') + ' and by email.';
    $('yay-k').textContent = (W.fee > 0 ? 'Step 3 of 4' : 'Step 2 of 3') + ' \u00B7 about 2 minutes';
    var go = function () {
      d.close();
      $('about').scrollIntoView({ behavior: 'smooth', block: 'start' });
      setTimeout(function () { var a = $('ab').elements.age; if (a) a.focus({ preventScroll: true }); }, 500);
    };
    $('yay-go').onclick = go;
    $('yay-later').onclick = function () { d.close(); };
    d.onclick = function (x) { if (x.target === d) d.close(); };
    setTimeout(function () { d.showModal(); $('yay-h').focus(); }, 350);
  }

  /* already registered, and nothing left to fill in: say so, with the webinar's details */
  function showAlready(r) {
    REG.done = true; keep();
    var when = [r.date || W.date, r.time || W.time].filter(Boolean).join(', ');
    $('reg-eye').textContent = '\u2713 Registered';
    $('reg-h').textContent = 'You are already registered' + (r.first ? ', ' + r.first : '') + '!';
    $('reg-sub').textContent = '';
    $('done-h').textContent = r.title || W.title;
    $('done-p').textContent = (when ? when + '. ' : '') + 'Your seat is kept. Your personal Zoom link comes on WhatsApp and by email, and again 24 hours, 1 hour and 10 minutes before we start.'
      + (r.status === 'payment_sent' ? ' Shashi is still checking your payment.' : '') + ' To see your link and your details now, open My Webinar and log in with the code we send you.';
    $('done-wa').href = 'https://wa.me/' + W.whatsapp + '?text=' + encodeURIComponent('Hi Shashi, I am registered for the webinar' + (r.id ? ' (' + r.id + ')' : '') + '.');
    $('done').hidden = false; step('zoom');
    toTop();
  }
  var ab = $('ab'), amsg = ab.querySelector('.msg');
  ab.addEventListener('submit', function (e) {
    e.preventDefault();
    var d = { id: REG.id, key: REG.key, consent: ab.elements.consent.checked ? 1 : 0, topics: [] }, f = ab.elements, bad = null;
    ['age', 'gender', 'marital', 'children', 'city', 'occupation', 'about', 'concern', 'since', 'coached', 'change', 'question'].forEach(function (k) { d[k] = (f[k].value || '').trim(); });
    Array.prototype.forEach.call(ab.querySelectorAll('[name=topics]:checked'), function (c) { d.topics.push(c.value); });
    if (!d.age) bad = ['age', 'Please choose your age group.'];
    else if (!d.gender) bad = ['gender', 'Please choose your gender.'];
    else if (!d.marital) bad = ['marital', 'Please choose your marital status.'];
    else if (!d.city) bad = ['city', 'Please enter your city.'];
    else if (!d.occupation) bad = ['occupation', 'Please tell us what you do - homemaker, student, teacher...'];
    else if (!d.consent) bad = ['consent', 'Please tick the box to agree.'];
    if (bad) { amsg.textContent = bad[1]; f[bad[0]].focus(); return; }
    var b = ab.querySelector('button'); b.disabled = true; amsg.textContent = '';
    api('webinar/about', d).then(function () {
      $('about').hidden = true; showDone();
    }).catch(function (x) { amsg.textContent = x.message; b.disabled = false; });
  });

  function showDone() {
    REG.done = true; keep();
    $('done-h').textContent = 'Thank you, ' + REG.first + '!';
    $('done-p').textContent = REG.paid
      ? 'Shashi checks your payment, then your personal Zoom link comes on WhatsApp' + (REG.phone ? ' at ' + REG.phone : '') + ' and by email. We send it again 24 hours, 1 hour and 10 minutes before we start. Your registration: ' + REG.id + '.'
      : 'Your personal Zoom link comes on WhatsApp' + (REG.phone ? ' at ' + REG.phone : '') + ' and by email. We send it again 24 hours, 1 hour and 10 minutes before we start. Your registration: ' + REG.id + '.';
    $('done-wa').href = 'https://wa.me/' + W.whatsapp + '?text=' + encodeURIComponent('Hi Shashi, I just registered for the webinar (' + REG.id + ').');
    $('done').hidden = false; step('zoom');
    $('reg-h').textContent = 'See you there';
    $('reg-sub').textContent = '';
    toTop();
  }

  /* someone who registered (here or on the homepage) and left before the payment or the
     second form gets that step back. Not paid, and it is free now: she registers again,
     which gives her the seat. */
  function resume() {
    var saved = null;
    try { saved = JSON.parse(localStorage.getItem('sp-webinar-reg') || 'null'); } catch (x) {}
    if (REG || !saved || !saved.id || (saved.w && saved.w !== W.title + W.date)) return;
    if (saved.done) { mine(); $('sticky').hidden = true; return; }
    var owes = saved.fee > 0 && !saved.paid;
    if (owes ? !(W.fee > 0) : !saved.key) return;
    REG = saved; form.hidden = true; mine();
    if (owes) { showPay(); } else { showAbout(); }
  }

  /* the sticky button steps aside once the form is on screen */
  var sticky = $('sticky');
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (es) { es.forEach(function (en) { sticky.classList.toggle('off', en.isIntersecting); }); }, { threshold: 0 })
      .observe($('register'));
  }
})();
