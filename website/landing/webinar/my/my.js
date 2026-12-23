/* My Webinar - people who registered see their Zoom link and their own answers.
 * Not a member account: the code goes to the WhatsApp number or the email of the
 * registration (/wp-json/sp/v1/webinar/login), and this device stays logged in
 * for 30 days with the token in localStorage "sp-webinar-token".
 */
(function () {
  'use strict';
  var API = '/wp-json/sp/v1/webinar', KEY = 'sp-webinar-token';
  var app = document.getElementById('app'), out = document.getElementById('out');
  var P = window.SPProfile; // profile.js
  var D = null, SKEW = 0, timer = 0, again = 0, clock = null;

  function token(v) {
    try { if (v === undefined) return localStorage.getItem(KEY) || ''; if (v) localStorage.setItem(KEY, v); else localStorage.removeItem(KEY); } catch (e) {}
    return v || '';
  }
  function api(path, body) {
    return fetch(API + path, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) {
        if (r.ok) return j;
        var e = new Error(j.message || 'Something went wrong. Please try again.'); e.status = r.status; throw e; }); });
  }
  function h(tag, at, kids) {
    var e = document.createElement(tag);
    Object.keys(at || {}).forEach(function (k) {
      if (at[k] === null || at[k] === undefined || at[k] === false) return;
      if (k === 'text') e.textContent = at[k];
      else if (k.slice(0, 2) === 'on') e.addEventListener(k.slice(2), at[k]);
      else e.setAttribute(k, at[k] === true ? '' : at[k]);
    });
    (kids || []).forEach(function (c) { if (c) e.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return e;
  }
  function show(nodes) {
    clearInterval(timer); clearInterval(again); app.textContent = '';
    nodes.forEach(function (n) { if (n) app.appendChild(n); });
    window.scrollTo(0, 0);
  }
  function now() { return Math.floor(Date.now() / 1000) + SKEW; }
  function wa(text) { return 'https://wa.me/919876732099?text=' + encodeURIComponent(text); }

  /* ---- log in ---- */
  var CC = [['91', '+91 IN'], ['1', '+1 US/CA'], ['44', '+44 UK'], ['61', '+61 AU'], ['971', '+971 AE'], ['65', '+65 SG'], ['974', '+974 QA'], ['966', '+966 SA'], ['64', '+64 NZ']];
  function login(byMail, note) {
    out.hidden = true;
    var cc = h('select', { name: 'cc', 'aria-label': 'Country code' }, CC.map(function (c) { return h('option', { value: c[0], text: c[1] }); }));
    var phone = h('input', { name: 'phone', type: 'tel', inputmode: 'tel', autocomplete: 'tel-national', placeholder: '98765 43210', 'aria-label': 'WhatsApp number' });
    var email = h('input', { name: 'email', type: 'email', inputmode: 'email', autocomplete: 'email', placeholder: 'you@example.com' });
    var hp = h('input', { class: 'hp', type: 'text', name: 'hp_x7', tabindex: '-1', autocomplete: 'off', 'aria-hidden': 'true' });
    var msg = h('p', { class: 'msg', role: 'alert', text: note || '' });
    var btn = h('button', { class: 'btn wide', type: 'submit', text: byMail ? 'Send code by email' : 'Send code on WhatsApp' });
    var form = h('form', { class: 'form', novalidate: true, onsubmit: function (e) {
      e.preventDefault();
      var who = byMail ? { email: email.value.trim() } : { cc: cc.value, phone: phone.value.trim() };
      if (byMail ? !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(who.email) : who.phone.replace(/\D/g, '').length < 6) { msg.textContent = byMail ? 'Please enter your email address.' : 'Please enter your WhatsApp number.'; return; }
      btn.disabled = true; msg.textContent = '';
      api('/login', Object.assign({ hp_x7: hp.value }, who)).then(function () { code(who, byMail); })
        .catch(function (x) { msg.textContent = x.message; btn.disabled = false; });
    } }, [
      byMail ? h('label', null, ['Email you registered with', email]) : h('label', null, ['WhatsApp number you registered with', h('span', { class: 'ph-row' }, [cc, phone])]),
      hp, btn, msg]);
    show([h('div', { class: 'gate panel' }, [
      h('h1', { text: 'My Webinar' }),
      h('p', { class: 'lede', text: 'See your Zoom link and your details. We send you a 6-digit code, no password needed.' }),
      form,
      h('div', { class: 'row' }, [
        h('button', { class: 'lnk', type: 'button', text: byMail ? 'Use my WhatsApp number' : 'Use my email instead', onclick: function () { login(!byMail); } }),
        h('a', { class: 'lnk', href: '/webinar/#register', text: 'Not registered? Join now' })]),
      h('p', { class: 'small' }, ['Are you a member? ', h('a', { href: 'https://members.shashipallava.com/', text: 'Member login' })])])]);
  }
  function code(who, byMail) {
    var to = byMail ? who.email : '+' + who.cc + ' ' + who.phone;
    var inp = h('input', { name: 'code', type: 'text', inputmode: 'numeric', autocomplete: 'one-time-code', maxlength: '6', placeholder: '6-digit code' });
    var msg = h('p', { class: 'msg', role: 'alert' });
    var btn = h('button', { class: 'btn wide', type: 'submit', text: 'Open My Webinar' });
    var re = h('button', { class: 'lnk', type: 'button', onclick: function () {
      re.disabled = true; msg.textContent = '';
      api('/login', who).then(wait).catch(function (x) { msg.textContent = x.message; wait(); });
    } });
    function wait() { var n = 60; clearInterval(again); re.disabled = true; re.textContent = 'New code in ' + n + ' s';
      again = setInterval(function () { n--; re.textContent = n > 0 ? 'New code in ' + n + ' s' : 'Send a new code'; if (n <= 0) { clearInterval(again); re.disabled = false; } }, 1000); }
    var form = h('form', { class: 'form', novalidate: true, onsubmit: function (e) {
      e.preventDefault();
      var c = inp.value.replace(/\D/g, '');
      if (c.length !== 6) { msg.textContent = 'Please enter the 6 digits.'; return; }
      btn.disabled = true; msg.textContent = '';
      api('/login/verify', Object.assign({ code: c }, who)).then(function (d) { token(d.token); home(d); })
        .catch(function (x) { msg.textContent = x.message; btn.disabled = false; inp.select(); });
    } }, [h('label', null, ['Code', inp]), btn, msg]);
    inp.addEventListener('input', function () { if (inp.value.replace(/\D/g, '').length === 6 && !btn.disabled) form.requestSubmit(); });
    show([h('div', { class: 'gate panel' }, [
      h('h1', { text: 'Enter your code' }),
      h('p', { class: 'lede', text: 'If ' + to + ' is registered, a code is on its way ' + (byMail ? 'by email. Please look in spam too.' : 'on WhatsApp. If WhatsApp cannot deliver it, look in your email.') + ' It works for 10 minutes.' }),
      form,
      h('div', { class: 'row' }, [re, h('button', { class: 'lnk', type: 'button', text: byMail ? 'Change email' : 'Change number', onclick: function () { login(byMail); } })]),
      h('p', { class: 'small' }, ['No code? You may have registered with another number. ', h('a', { href: wa('Hi Shashi, I cannot log in to My Webinar.'), target: '_blank', rel: 'noopener', text: 'Message us on WhatsApp' })])])]);
    wait(); inp.focus();
  }

  /* ---- her webinar ---- */
  function fact(l, v) { return v ? h('div', null, [h('dt', { text: l }), h('dd', { text: String(v) })]) : null; }
  function home(d) {
    D = d; SKEW = d.now ? d.now - Math.floor(Date.now() / 1000) : 0; out.hidden = false;
    var n = d.next, past = d.past || [];
    if (!n) {
      show([h('div', { class: 'hello' }, [h('h1', { text: 'My Webinar' }), h('p', { text: past.length ? 'You are not registered for the next webinar yet.' : 'We could not find a registration for this webinar.' })]),
        h('section', { class: 'ticket' }, [h('h2', { text: d.webinar.title }), h('p', { class: 'note', text: [d.webinar.date, d.webinar.time].filter(Boolean).join(', ') }),
          h('div', { class: 'acts' }, [h('a', { class: 'btn gold', href: '/webinar/#register', text: 'Join now' })])]), before(past)]);
      return;
    }
    show([h('div', { class: 'hello' }, [P.face(n), h('div', null, [h('h1', { text: 'Hello, ' + n.first }), h('p', { text: !n.in ? 'One step is left before your Zoom link opens.' : n.about ? 'Your place is confirmed. Everything you need is here.' : 'Your place is confirmed. One thing is left: your profile.' })])]),
      ticket(n), h('div', { class: 'two' }, [about(n), h('div', { class: 'panel' }, [h('h2', { text: 'My registration' }),
        h('dl', { class: 'kv' }, [fact('Name', n.name), fact('WhatsApp', n.phone), fact('Email', n.email), fact('Registration', n.id)]),
        h('p', { class: 'small' }, ['Something wrong here? ', h('a', { href: wa('Hi Shashi, please correct my webinar registration ' + n.id + '.'), target: '_blank', rel: 'noopener', text: 'Tell us on WhatsApp' })])])]), before(past)]);
    clock(); timer = setInterval(clock, 1000);
  }
  function before(past) {
    return past.length ? h('div', { class: 'panel', style: 'margin-top:16px' }, [h('h2', { text: 'Earlier webinars' }),
      h('dl', { class: 'kv' }, past.map(function (p) { return fact(p.id, p.webinar + (p.joined ? '\nYou joined' : '')); }))]) : null;
  }
  function ticket(n) {
    var cells = ['Days', 'Hours', 'Minutes', 'Seconds'].map(function (l) { return h('div', null, [h('b', { text: '0' }), h('span', { text: l })]); });
    var count = h('div', { class: 'count' }, cells), note = h('p', { class: 'note' }), acts = h('div', { class: 'acts' });
    var state = h('span', { class: 'state ' + (n.in ? 'yes' : 'wait') });
    var join = n.join ? h('a', { class: 'btn gold', href: n.join, target: '_blank', rel: 'noopener', text: 'Open my Zoom link' }) : null;
    if (n.in) {
      [join, n.gcal ? h('a', { class: 'btn ghost', href: n.gcal, target: '_blank', rel: 'noopener', text: 'Add to Google Calendar' }) : null,
        n.community ? h('a', { class: 'btn ghost', href: n.community, target: '_blank', rel: 'noopener', text: 'Join the WhatsApp community' }) : null].forEach(function (a) { if (a) acts.appendChild(a); });
    } else if (n.status === 'payment_sent') {
      note.textContent = 'We have your payment reference. Shashi checks it, then your Zoom link appears here and on WhatsApp.';
    } else if (n.fee > 0) {
      note.textContent = 'Your registration is saved. Pay ₹' + Number(n.fee).toLocaleString('en-IN') + ' to confirm your place.';
      acts.appendChild(h('a', { class: 'btn gold', href: '/webinar/#register', text: 'Complete payment' }));
    } else {
      note.textContent = 'This webinar is free now. Register once more with the same number and email, and your place is confirmed.';
      acts.appendChild(h('a', { class: 'btn gold', href: '/webinar/#register', text: 'Confirm my place' }));
    }
    function tick() {
      var t = now(), left = n.start - t, over = n.ends && t > n.ends;
      state.textContent = over ? 'Finished' : !n.in ? (n.status === 'payment_sent' ? 'Payment being checked' : 'Not confirmed yet') : (n.start && left <= 0 ? 'Live now' : 'You are registered');
      count.hidden = !(n.start && left > 0);
      [Math.floor(left / 86400), Math.floor(left / 3600) % 24, Math.floor(left / 60) % 60, left % 60].forEach(function (v, i) {
        v = i ? String(Math.max(0, v)).padStart(2, '0') : String(Math.max(0, v));
        var b = cells[i].firstChild; if (b.textContent !== v) { b.textContent = ''; b.appendChild(h('i', { class: 'n', text: v })); }
      });
      if (n.in) {
        acts.hidden = !!over;
        note.textContent = over ? 'Thank you for being there. The next webinar will be on the webinar page.'
          : !n.start ? 'We send you the date on WhatsApp and by email.'
          : t < n.opens ? 'Your link opens 30 minutes before we start. It is only for you, so please do not share it.'
          : 'The room is open. Press the button to join.';
      }
    }
    clock = tick; // home() starts it
    return h('section', { class: 'ticket' }, [state, h('h2', { text: n.title }),
      h('ul', { class: 'facts' }, [n.date, n.time, n.duration].filter(Boolean).map(function (f) { return h('li', { text: f }); })), count, acts, note]);
  }

  /* ---- about me: the second form, to read and to change ---- */
  var LABEL = { age: 'Age group', gender: 'Gender', marital: 'Marital status', children: 'Children', city: 'City', occupation: 'Occupation', about: 'About me', topics: 'I want to work on',
    concern: 'Heaviest right now', since: 'Going on for', coached: 'Coached before', change: 'In six months', question: 'My question for Shashi' };
  function about(n) {
    var a = n.about;
    var full = P.pct(Object.assign({}, a || {}, { concern: n.concern }), n.avatar);
    return h('div', { class: 'panel' + (a ? '' : ' todo'), id: 'about' }, [h('h2', { text: a ? 'My profile' : 'Complete your profile' }),
      h('p', { text: a ? 'Confidential. Only Shashi reads this.' : 'Tell Shashi a little about yourself. It takes about two minutes and is confidential.' }),
      h('p', { class: 'prof-pct', text: 'Your profile is ' + full + '% complete' }), P.meter(full),
      a ? null : h('ul', { class: 'why' }, ['Shashi can speak to what you are really going through', 'Write the one question you want to ask her live', 'Add your photo or choose an avatar'].map(function (t) { return h('li', { text: t }); })),
      a ? h('dl', { class: 'kv' }, Object.keys(LABEL).map(function (k) { var v = k === 'concern' ? n.concern : a[k]; return fact(LABEL[k], Array.isArray(v) ? v.join(', ') : v); })) : null,
      h('button', { class: 'btn' + (a ? '' : ' wide'), type: 'button', text: a ? 'Change my profile' : 'Complete my profile', onclick: function (e) { edit(n, e.target.closest('.panel')); } })]);
  }
  function edit(n, panel) {
    var a = Object.assign({ topics: [] }, n.about || {}, { concern: n.concern || '' }), ch = D.choices, f = {};
    function inp(k, label, at) { f[k] = h('input', Object.assign({ name: k, type: 'text' }, at)); f[k].value = a[k] || ''; return h('label', null, [label, f[k]]); }
    function sel(k, label) { f[k] = h('select', { name: k }, [h('option', { value: '', text: 'Choose' })].concat(ch[k].map(function (o) { return h('option', { value: o, text: o }); }))); f[k].value = a[k] || ''; return h('label', null, [label, f[k]]); }
    function area(k, label) { f[k] = h('textarea', { name: k, maxlength: '1500' }); f[k].value = a[k] || ''; return h('label', null, [label, f[k]]); }
    function pair(x, y) { return h('div', { class: 'pair' }, [x, y]); }
    var chips = h('div', { class: 'chips' }, ch.topics.map(function (t) { return h('label', null, [h('input', { type: 'checkbox', value: t, checked: a.topics.indexOf(t) > -1 }), h('span', { text: t })]); }));
    var consent = h('input', { type: 'checkbox', name: 'consent', value: '1' });
    var msg = h('p', { class: 'msg', role: 'alert' }), btn = h('button', { class: 'btn wide', type: 'submit', text: 'Save' });
    var form = h('form', { class: 'form', novalidate: true, onsubmit: function (e) {
      e.preventDefault();
      var d = { id: n.id, key: n.key, consent: consent.checked ? 1 : 0, topics: [].map.call(chips.querySelectorAll('input:checked'), function (c) { return c.value; }) };
      Object.keys(f).forEach(function (k) { d[k] = f[k].value.trim(); });
      if (!d.consent) { msg.textContent = 'Please tick the box to agree.'; return; }
      btn.disabled = true; msg.textContent = '';
      api('/about', d).then(load).catch(function (x) { msg.textContent = x.message; btn.disabled = false; });
    } }, [pair(sel('age', 'Age group *'), sel('gender', 'Gender *')), pair(sel('marital', 'Marital status *'), sel('children', 'Children')),
      pair(inp('city', 'City *', { autocomplete: 'address-level2' }), inp('occupation', 'Occupation *', { placeholder: 'e.g. Teacher' })), area('about', 'A little about you'),
      h('fieldset', null, [h('legend', { text: 'What would you like to work on?' }), chips]), area('concern', 'What feels heaviest right now?'), pair(sel('since', 'Going on for'), sel('coached', 'Coached before?')),
      area('change', 'What would you like to be different six months from now?'), area('question', 'One question you want to ask Shashi live'),
      h('label', { class: 'ok' }, [consent, h('span', null, ['I agree that Shashi Pallava may use these answers to understand me better and prepare the session, as set out in the ', h('a', { href: '/policy/', target: '_blank', rel: 'noopener', text: 'privacy notice' }), '. *'])]),
      btn, msg, h('button', { class: 'lnk', type: 'button', text: 'Cancel', onclick: function () { home(D); } })]);
    panel.textContent = ''; panel.appendChild(h('h2', { text: 'My profile' })); panel.appendChild(form);
    P.mount(form, { id: n.id, key: n.key, first: n.first, name: n.name, avatar: n.avatar, photo: n.photo }, function (p) {
      n.avatar = p.avatar; n.photo = p.photo; var f = app.querySelector('.hello .face'); if (f) f.replaceWith(P.face(n));
    });
    panel.scrollIntoView({ block: 'start' }); window.scrollBy(0, -74);
  }

  /* ---- start ---- */
  function load() {
    return api('/mine', { token: token() }).then(home).catch(function (x) {
      if (x.status === 401) { token(''); login(false); return; }
      show([h('div', { class: 'gate panel' }, [h('h1', { text: 'My Webinar' }), h('p', { class: 'lede', text: x.message || 'We could not load this page.' }),
        h('button', { class: 'btn wide', type: 'button', text: 'Try again', onclick: load })])]);
    });
  }
  out.addEventListener('click', function () {
    var t = token(); token('');
    if (t) api('/mine', { token: t, logout: 1 }).catch(function () {});
    login(false);
  });
  /* the link in the "complete your profile" message (?p=ID.key) logs her in without a code, then opens the form */
  var link = new URLSearchParams(location.search).get('p');
  if (link) {
    try { history.replaceState(null, '', location.pathname); } catch (e) {}
    api('/login/link', { p: link }).then(function (j) {
      token(j.token); home(j);
      var panel = app.querySelector('#about');
      if (panel && j.next && !j.next.about) edit(j.next, panel); else if (panel) panel.scrollIntoView({ block: 'start' });
    }).catch(function (x) { if (token()) load(); else login(false, x.message); });
  } else if (token()) load(); else login(false);
})();
