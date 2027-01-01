/* Webinar landing - cart, registration, payment (PhonePe or UPI QR) when the webinar
 * has a fee, then a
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
  var W = { title: '', fee: 0, usual: 0, upi: 'shashipallav@ybl', payee: 'Shashi Pallava', whatsapp: '919876732099', phonepe: false };
  var PP = new URLSearchParams(location.search).get('pp'); // back from PhonePe with this registration
  if (PP && history.replaceState) history.replaceState(null, '', location.pathname + '#register');
  var WAS = 499; // the usual price, struck out while the fee on the details page is lower (29 Dec 2026)
  var REG = null, STEP = 'reg';
  var $ = function (id) { return document.getElementById(id); };
  var START = Number($('clock').getAttribute('data-start')) || 0;
  function all(sel, text) { document.querySelectorAll(sel).forEach(function (e) { e.textContent = text; }); }

  /* ---- Meta Pixel (only when an ID is set) ---- */
  /* Meta events (29 Dec): every money event carries the product; Purchase goes once per registration
     (eventID + a flag), whichever way she paid - PhonePe confirmed, or UPI with her transaction ID */
  function track(ev, data, id) {
    if (!window.fbq) return;
    data = data || {};
    if (data.value !== undefined) { data.content_type = 'product'; data.content_ids = ['webinar']; data.num_items = 1; }
    if (ev === 'Purchase') {
      var id = 'webinar-' + (REG && REG.id || W.title + W.date);
      try { if (localStorage.getItem('sp-px-' + id)) return; localStorage.setItem('sp-px-' + id, '1'); } catch (x) {}
      window.fbq('track', ev, data, { eventID: id }); return;
    }
    window.fbq('track', ev, data, id ? { eventID: id } : {});
  }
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
  function priced(e) { // "₹499 ₹99" with the usual price struck out
    e.textContent = inr(W.fee);
    if (W.fee < WAS) { var s = document.createElement('s'); s.textContent = inr(WAS); e.insertBefore(document.createTextNode(' '), e.firstChild); e.insertBefore(s, e.firstChild); }
  }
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
    $('shop').classList.add('paying'); $('cart').hidden = true; $('cart-n').hidden = true;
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
    if (W.fee > 0) document.querySelectorAll('[data-was]').forEach(priced);
    $('f-dur').textContent = w.duration || '';
    if (w.start !== undefined) START = Number(w.start) || 0;
    tick();
    /* paid: "Book My Seat" and the price; free: "Register FREE" with the usual price struck through */
    document.querySelectorAll('[data-go]').forEach(function (a) {
      if (!(W.fee > 0) && a.getAttribute('href') !== '/webinar/my/') a.querySelector('[data-t]').textContent = 'Register FREE';
    });
    document.querySelectorAll('[data-fee]').forEach(function (b) {
      b.textContent = '';
      if (W.fee > 0) { priced(b); }
      else if (W.usual) { var s = document.createElement('s'); s.textContent = inr(W.usual); b.appendChild(s); }
    });
    $('w-offer').hidden = W.fee > 0; $('w-offer').textContent = W.usual ? 'Free for a limited time' : 'Free to join';
    $('st-pay').hidden = !(W.fee > 0); step(STEP);
    $('pm-pp').hidden = !W.phonepe; $('pay-pp').hidden = !W.phonepe;
    var pick = $('reg').querySelector('[name=pm][value=' + (W.phonepe ? 'phonepe' : 'qr') + ']'); if (pick) pick.checked = true;
    $('paym').hidden = !(W.fee > 0); document.querySelector('.paytot').hidden = !(W.fee > 0);
    if (!W.phonepe) $('faq-join').textContent = 'Scan the QR with any UPI app (GPay, PhonePe, Paytm) and enter the transaction ID - Shashi checks it and confirms your seat.';
    if (!(W.fee > 0)) {
      $('reg-btn').textContent = 'Register FREE Now'; $('add-cart').lastChild.textContent = 'Add to cart - FREE';
      if (!REG) $('reg-sub').textContent = 'Add it to your cart and fill in your details. Your Zoom link comes on WhatsApp and by email.';
    }
    btnText();
    cartShow();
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
    var pmEl = form.querySelector('[name=pm]:checked'), pm = pmEl ? pmEl.value : '';
    var bad = '';
    if (d.name.length < 2) bad = 'Please enter your name.';
    else if (d.phone.replace(/\D/g, '').length < 6) bad = 'Please enter your mobile number.';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(d.email)) bad = 'Please enter your email address - your joining link comes there.';
    else if (!d.age) bad = 'Please choose your age group.';
    else if (W.fee > 0 && !pm) bad = 'Please choose how you would like to pay.';
    else if (!d.consent) bad = 'Please tick the box to agree - we need your consent to register you.';
    if (bad) { msg.textContent = bad; return; }
    msg.textContent = ''; btn.disabled = true; btn.textContent = 'Saving…';
    api('webinar/register', d).then(function (r) {
      REG = { id: r.id, fee: r.fee, first: r.first || d.name.split(/\s+/)[0], phone: '+' + d.cc + ' ' + d.phone, key: r.key, name: d.name, email: d.email, cc: d.cc, p: d.phone, paid: r.status === 'payment_sent' || r.status === 'paid', w: W.title + W.date, again: !!r.again };
      keep(); mine(r.token);
      form.hidden = true;
      // what she chose here is already filled in on About You
      var ab = $('ab').elements;
      if (d.age && !ab.age.value) ab.age.value = d.age;
      if (d.challenge) Array.prototype.forEach.call($('ab').querySelectorAll('[name=topics]'), function (c) { if (c.value === d.challenge) c.checked = true; });
      if (r.again) { REG.yay = true; } else { track('Lead', { content_name: W.title, value: r.fee || 0, currency: 'INR' }, r.id && 'lead-' + r.id); }
      // already registered: her details, never an error. With the about form still empty (and the key) she can fill it in
      if (r.again && (r.about || !r.key) && !(r.fee > 0 && !REG.paid)) { showAlready(r); return; }
      if (r.fee > 0 && !REG.paid) { if (pm === 'phonepe' && W.phonepe) { goPhonePe(); } else { showPay(); if (REG.key) location.href = buyUrl(); } } else { showAbout(); }
    }).catch(function (x) { msg.textContent = x.message; btn.disabled = false; btnText(); });
  });
  function btnText() { btn.textContent = W.fee > 0 ? 'Pay ' + inr(W.fee) : 'Register FREE Now'; }

  /* ---- the cart: one seat; kept for this webinar on this phone ---- */
  var shop = $('shop');
  function cartKey() { return 'sp-webinar-cart'; }
  function inCart() { try { return localStorage.getItem(cartKey()) === W.title + W.date; } catch (x) { return false; } }
  function cartShow() {
    var on = inCart() || !form.hidden;
    shop.classList.toggle('in', on); $('cart').hidden = !on || shop.classList.contains('paying');
    $('cart-n').hidden = !on || !!REG;
  }
  function addCart(open) {
    var first = !inCart();
    try { localStorage.setItem(cartKey(), W.title + W.date); } catch (x) {}
    cartShow();
    if (first) track('AddToCart', { content_name: W.title, value: W.fee || 0, currency: 'INR' });
    if (open) checkout();
  }
  function checkout() {
    if (REG) return;
    shop.classList.add('in', 'paying'); $('cart').hidden = true;
    form.hidden = false; $('steps').hidden = false;
    $('reg-h').textContent = 'Checkout';
    $('reg-sub').textContent = W.fee > 0 ? 'Fill in your details and choose how to pay. Your Zoom link comes on WhatsApp and by email.' : 'Fill in your details. Your Zoom link comes on WhatsApp and by email.';
    setTimeout(function () { form.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 60);
    setTimeout(function () { var n = form.elements.name; if (n && !n.value) n.focus({ preventScroll: true }); }, 500);
  }
  $('add-cart').addEventListener('click', function () { addCart(false); setTimeout(function () { $('cart').scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 60); });
  $('pay-now').addEventListener('click', function () { addCart(true); });
  $('cart-rm').addEventListener('click', function () { try { localStorage.removeItem(cartKey()); } catch (x) {} cartShow(); });
  $('cart-ic').addEventListener('click', function () { if (inCart() && !REG) setTimeout(function () { $('cart').scrollIntoView({ behavior: 'smooth', block: 'center' }); }, 60); });
  document.querySelectorAll('[data-go]').forEach(function (a) {
    a.addEventListener('click', function () { if (a.getAttribute('href') !== '/webinar/my/') addCart(false); });
  });

  /* ---- PhonePe: the server opens the payment, PhonePe sends her back here with ?pp=<id>,
     and the server asks PhonePe whether it went through. Nothing here decides "paid". ---- */
  function ppShow(h, p, stop) {
    ['pay', 'about', 'done'].forEach(function (k) { $(k).hidden = true; });
    form.hidden = true; $('steps').hidden = false;
    $('ppwait').hidden = false; $('ppwait').classList.toggle('stop', !!stop);
    $('ppw-h').textContent = h; $('ppw-p').textContent = p; $('ppw-act').hidden = !stop;
    step('pay');
  }
  function goPhonePe() {
    REG.pp = 1; keep();
    ppShow('Opening PhonePe…', 'You will pay ' + inr(REG.fee) + ' on PhonePe’s secure page, then come back here.');
    toTop();
    api('webinar/phonepe', { id: REG.id, key: REG.key }).then(function (r) {
      if (r.status === 'paid') { REG.paid = REG.ok = true; keep(); $('ppwait').hidden = true; showAbout(); return; }
      track('InitiateCheckout', { content_name: W.title, value: REG.fee, currency: 'INR' });
      location.href = r.url;
    }).catch(function (x) { ppShow('PhonePe did not open', x.message + ' You can try again, or pay with the QR.', true); });
  }
  function checkPP(n) {
    n = n || 0;
    if (!n) ppShow('Checking your payment…', 'This takes a few seconds. Please don’t close this page.');
    api('webinar/phonepe/check', { id: REG.id, key: REG.key }).then(function (r) {
      if (r.status === 'paid') {
        REG.paid = REG.ok = true; keep();
        try { localStorage.removeItem(cartKey()); } catch (x) {}
        track('Purchase', { content_name: W.title, value: REG.fee, currency: 'INR' });
        $('ppwait').hidden = true; showAbout(); return;
      }
      if (r.status === 'failed') { ppShow('The payment did not go through', 'PhonePe says this payment was not completed. You can try again, or pay with the QR.', true); return; }
      if (r.status === 'pending' && n < 9) { setTimeout(function () { checkPP(n + 1); }, 3000); return; }
      if (r.status === 'none') { $('ppwait').hidden = true; showPay(); return; }
      ppShow('PhonePe is still confirming', 'If your payment went through, your seat is confirmed automatically within a few minutes and your Zoom link comes on WhatsApp and by email. Not paid yet? Try again, or pay with the QR.', true);
    }).catch(function (x) { ppShow('We could not check the payment', x.message, true); });
  }
  $('ppw-again').addEventListener('click', goPhonePe);
  $('pay-pp').addEventListener('click', function () { $('pay').hidden = true; goPhonePe(); });
  $('ppw-qr').addEventListener('click', function () { $('ppwait').hidden = true; showPay(); });

  /* the heading of the new step at the top of the screen; a second time once the phone's keyboard has gone */
  function toTop() {
    $('sticky').hidden = true; // she has registered
    if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
    var go = function () { $('register').scrollIntoView({ behavior: 'instant', block: 'start' }); };
    go(); setTimeout(go, 400);
  }
  function keep() { try { localStorage.setItem('sp-webinar-reg', JSON.stringify(REG)); } catch (x) {} }

  /* ---- pay by UPI ---- */
  /* 29 Dec 2026: UPI QR payments go through WooCommerce (plugin "UPI QR Code Payment Gateway").
     The checkout ties the order to this registration; the old on-page QR stays only as a fallback
     for a registration without its key. */
  function buyUrl() {
    var e = encodeURIComponent;
    return '/?sp_buy=webinar-seat&ref=' + e(REG.id) + '&k=' + e(REG.key) + '&n=' + e(REG.name || REG.first || '') + '&e=' + e(REG.email || '') + '&p=' + e(REG.p || '') + '&cc=' + e(REG.cc || '');
  }
  function showPay() {
    if (REG.key && $('pay-go')) {
      $('pay-go').href = buyUrl();
      $('pay-new').hidden = false; $('pay-old').hidden = true;
      $('pay-amt').textContent = inr(REG.fee); $('pay-id').textContent = REG.id;
      $('pay-wa').href = 'https://wa.me/' + W.whatsapp + '?text=' + encodeURIComponent('Hi Shashi, I want to pay ' + inr(REG.fee) + ' for the webinar. My registration is ' + REG.id + '.');
      $('ppwait').hidden = true; form.hidden = true;
      $('pay').hidden = false; step('pay');
      $('reg-h').textContent = 'Complete Your Payment';
      $('reg-sub').textContent = 'Pay, and your Zoom link comes on WhatsApp.';
      toTop();
      return;
    }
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
    $('ppwait').hidden = true; form.hidden = true;
    $('pay').hidden = false; step('pay');
    $('reg-h').textContent = 'Complete Your Payment';
    $('reg-sub').textContent = 'Pay, and your Zoom link comes on WhatsApp.';
    toTop();
    if (!showPay.told) { showPay.told = true; track('InitiateCheckout', { content_name: W.title, value: REG.fee, currency: 'INR' }); }
  }
  var paid = $('paid'), pmsg = paid.querySelector('.msg');
  paid.addEventListener('submit', function (e) {
    e.preventDefault();
    var utr = paid.elements.utr.value.replace(/[^A-Za-z0-9]/g, '');
    if (utr.length < 6) { pmsg.textContent = 'Please enter the transaction ID (UTR) shown in your payment app.'; return; }
    var b = paid.querySelector('button'); b.disabled = true; pmsg.textContent = '';
    api('webinar/paid', { id: REG.id, utr: utr }).then(function () {
      track('AddPaymentInfo', { content_name: W.title, value: REG.fee, currency: 'INR' });
      track('Purchase', { content_name: W.title, value: REG.fee, currency: 'INR' });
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
    $('reg-eye').textContent = REG.ok ? '\u2713 Paid' : REG.paid ? '\u2713 Payment sent' : '\u2713 Registered';
    $('reg-h').textContent = REG.again ? 'You are already registered, ' + REG.first + '!' : REG.paid ? 'Thank you, ' + REG.first + '!' : 'You are registered, ' + REG.first + '!';
    $('reg-sub').textContent = REG.ok ? 'Your payment is received and your seat is confirmed. Your Zoom link is on its way on WhatsApp' + (REG.phone ? ' at ' + REG.phone : '') + ' and by email.' : REG.paid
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
    $('yay-p').textContent = REG.ok ? 'Your payment is received and your seat is confirmed. Your Zoom link is on its way on WhatsApp' + (REG.phone ? ' at ' + REG.phone : '') + ' and by email.' : REG.paid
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
    $('done-p').textContent = REG.ok ? 'Your seat is confirmed. Your personal Zoom link comes on WhatsApp' + (REG.phone ? ' at ' + REG.phone : '') + ' and by email. We send it again 24 hours, 1 hour and 10 minutes before we start. Your registration: ' + REG.id + '.' : REG.paid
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
    var back = PP && PP === saved.id && saved.key && !saved.ok;
    if (saved.done && !back) { mine(); $('sticky').hidden = true; return; }
    var owes = saved.fee > 0 && !saved.paid;
    if (!back && (owes ? !(W.fee > 0) : !saved.key)) return;
    REG = saved; form.hidden = true; mine(); $('sticky').hidden = true;
    if (back || (owes && saved.pp && W.phonepe)) { checkPP(); } else if (owes) { showPay(); } else { showAbout(); }
  }

  /* the sticky button steps aside once the form is on screen */
  var sticky = $('sticky');
  if ('IntersectionObserver' in window) {
    new IntersectionObserver(function (es) { es.forEach(function (en) { sticky.classList.toggle('off', en.isIntersecting); }); }, { threshold: 0 })
      .observe($('register'));
  }
})();
