/* The registered person's own joining page: /webinar/join/?t=<her token>.
 * The server checks the token and, from 30 minutes before the start, hands
 * back the Zoom app link and a Meeting SDK signature. "Join here" loads the
 * Zoom Meeting SDK (client view) only when pressed - it is large.
 */
(function () {
  'use strict';
  var SDK = '6.10.0';
  var CDN = 'https://source.zoom.us/' + SDK + '/';
  var $ = function (id) { return document.getElementById(id); };
  var t = (new URLSearchParams(location.search).get('t') || '').replace(/[^A-Za-z0-9]/g, '');
  var D = null, timer = null;
  var phone = /Android|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent);

  function fmt(ts) {
    return new Date(ts * 1000).toLocaleString('en-IN', { weekday: 'long', day: 'numeric', month: 'long', hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Kolkata' }) + ' IST';
  }
  function btn(text, cls, href, on) {
    var a = document.createElement(href ? 'a' : 'button');
    a.className = 'btn wide' + (cls ? ' ' + cls : '');
    a.textContent = text;
    if (href) { a.href = href; a.rel = 'noopener'; } else { a.type = 'button'; a.addEventListener('click', on); }
    return a;
  }
  function wa(text) { return 'https://wa.me/' + ((D && D.whatsapp) || '919876732099') + '?text=' + encodeURIComponent(text); }
  function show(h, p, opts) {
    opts = opts || {};
    $('j-spin').hidden = !opts.spin;
    $('j-h').textContent = h;
    $('j-p').textContent = p || '';
    $('j-when').textContent = '';
    if (opts.when) {
      var box = document.createElement('div'), b = document.createElement('b'), s = document.createElement('span');
      box.className = 'when'; b.textContent = opts.whenLabel || 'Starts'; s.textContent = opts.when;
      box.appendChild(b); box.appendChild(s); $('j-when').appendChild(box);
    }
    $('j-acts').textContent = '';
    (opts.acts || []).forEach(function (a) { $('j-acts').appendChild(a); });
    $('j-count').hidden = true;
    $('j-tip').textContent = opts.tip || '';
  }

  function load() {
    if (!t) { show('This link is not complete', 'Please open the joining link again from your email - tap it, rather than copying it.', { acts: [btn('Ask Shashi on WhatsApp', 'ghost', wa('Hi Shashi, my webinar joining link is not opening.'))] }); return; }
    fetch('/wp-json/sp/v1/webinar/join', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ t: t }) })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.message || 'Something went wrong. Please try again in a minute.'); return j; }); })
      .then(render)
      .catch(function (e) {
        show('We could not open your link', e.message, { acts: [btn('Try again', '', null, load), btn('Ask Shashi on WhatsApp', 'ghost', wa('Hi Shashi, my webinar joining link says: ' + e.message))] });
      });
  }

  function render(d) {
    D = d;
    document.title = d.title + ' - Join';
    var skew = d.now * 1000 - Date.now(); // trust the server clock, not the phone's
    var who = d.first ? 'Hi ' + d.first + ', ' : '';
    if (d.state === 'early') {
      var cal = d.gcal ? btn('Add to Google Calendar', 'ghost', d.gcal) : null;
      if (cal) cal.target = '_blank';
      show(d.title, who + 'you are registered. This page opens the webinar 30 minutes before the start - keep it, or come back from your email.', {
        when: fmt(d.start), tip: 'Doors open at ' + fmt(d.opens) + '.', acts: cal ? [cal] : [] });
      var c = $('j-count');
      var tick = function () {
        var left = Math.round((d.opens * 1000 - (Date.now() + skew)) / 1000);
        if (left <= 0) { clearInterval(timer); load(); return; }
        var dd = Math.floor(left / 86400), hh = Math.floor(left % 86400 / 3600), mm = Math.floor(left % 3600 / 60), ss = left % 60;
        c.textContent = (dd ? dd + 'd ' : '') + (hh < 10 ? '0' : '') + hh + ':' + (mm < 10 ? '0' : '') + mm + ':' + (ss < 10 ? '0' : '') + ss;
        c.hidden = false;
      };
      clearInterval(timer); tick(); timer = setInterval(tick, 1000);
      return;
    }
    if (d.state === 'over') {
      show('This webinar has ended', who + 'thank you for being part of it. If you would like to talk to Shashi about what came up for you, she is a message away.', {
        acts: [btn('Message Shashi on WhatsApp', '', wa('Hi Shashi, I was registered for ' + d.title + ' (' + d.id + ').')), btn('See what is next', 'ghost', '/webinar/')] });
      return;
    }
    if (d.state === 'nolink') {
      show(d.title, who + 'the room is being set up. Please try again in a few minutes - or message Shashi and she will send the link.', {
        when: d.start ? fmt(d.start) : '', acts: [btn('Try again', '', null, load), btn('Ask Shashi on WhatsApp', 'ghost', wa('Hi Shashi, please send me the webinar link (' + d.id + ').'))] });
      return;
    }
    // open
    var acts = [], app = d.app ? btn('Open in the Zoom app', phone || !d.sdk ? '' : 'ghost', d.app) : null;
    var web = d.sdk ? btn('Join here in the browser', phone ? 'ghost' : '', null, joinWeb) : null;
    if (phone) { if (app) acts.push(app); if (web) acts.push(web); } else { if (web) acts.push(web); if (app) acts.push(app); }
    show(d.title, who + 'the room is open. Join with your name as it is - Shashi will see you there.', {
      when: fmt(d.start), acts: acts,
      tip: phone ? 'On a phone the Zoom app works best. No app? The browser button works too - allow the microphone when asked.'
        : 'The browser works without installing anything. Allow the microphone and camera when your browser asks.' });
  }

  function script(src) {
    return new Promise(function (ok, bad) {
      var s = document.createElement('script'); s.src = src; s.onload = ok; s.onerror = function () { bad(new Error('Could not load Zoom. Check your internet, or use the Zoom app.')); };
      document.head.appendChild(s);
    });
  }

  function joinWeb() {
    var s = D.sdk, msg = $('j-msg');
    msg.textContent = '';
    show(D.title, 'Starting Zoom in your browser…', { spin: true, tip: 'This takes a few seconds the first time.' });
    ['lib/vendor/react.min.js', 'lib/vendor/react-dom.min.js', 'lib/vendor/redux.min.js', 'lib/vendor/redux-thunk.min.js', 'lib/vendor/lodash.min.js', 'zoom-meeting-' + SDK + '.min.js']
      .reduce(function (p, f) { return p.then(function () { return script(CDN + f); }); }, Promise.resolve())
      .then(function () {
        var Z = window.ZoomMtg;
        Z.setZoomJSLib(CDN + 'lib', '/av');
        Z.preLoadWasm();
        Z.prepareWebSDK();
        document.body.classList.add('in-meeting');
        Z.init({
          leaveUrl: location.origin + '/webinar/join/?t=' + t,
          patchJsMedia: true,
          disableInvite: true,
          disableRecord: true,
          meetingInfo: ['topic', 'host'],
          success: function () {
            Z.join({
              signature: s.sig, meetingNumber: s.mn, passWord: s.pwd, userName: s.name, userEmail: s.email,
              error: failWeb
            });
          },
          error: failWeb
        });
      })
      .catch(failWeb);
  }
  function failWeb(e) {
    document.body.classList.remove('in-meeting');
    var root = document.getElementById('zmmtg-root'); if (root) root.style.display = 'none';
    var why = (e && (e.errorMessage || e.reason || e.message)) || 'Zoom could not start in this browser.';
    render(D);
    $('j-msg').textContent = why + ' Please use the Zoom app button instead.';
  }

  load();
})();
