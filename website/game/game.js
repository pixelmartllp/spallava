/* Play & Grow - Brain Game, Missions, Wallet, Account.
   Shipped by sp-game.php in every page's footer (not post content), so this
   file may use any characters - but it must never contain a closing script tag.
   The server decides every point; this file only asks and shows. */
(function () {
  'use strict';
  if (window.SPGame) return;
  var API = window.SPG_API || '/wp-json/sp/v1/';
  var WA = '919876732099';
  var LOGO = 'https://shashipallava.com/wp-content/uploads/2026/10/sp-logo-rrr-dark.png';
  var LOGO_LIGHT = 'https://shashipallava.com/wp-content/uploads/2026/10/sp-logo-rrr-light.png';
  var state = { me: null, nonce: '', tab: null, round: null, track: 'iq' };

  /* ---------------- dom helpers ---------------- */
  function h(tag, attrs, kids) {
    var n = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) {
      if (k === 'text') n.textContent = attrs[k];
      else if (k === 'html') n.innerHTML = attrs[k];
      else if (k.indexOf('on') === 0) n.addEventListener(k.slice(2), attrs[k]);
      else if (attrs[k] !== null && attrs[k] !== undefined && attrs[k] !== false) n.setAttribute(k, attrs[k]);
    });
    (kids || []).forEach(function (c) { if (c) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }
  function wa(text) { return 'https://wa.me/' + WA + '?text=' + encodeURIComponent(text); }
  /* country code picker + number, used by sign-up; India first */
  var CC = [['91', 'India'], ['1', 'USA / Canada'], ['44', 'UK'], ['971', 'UAE'], ['61', 'Australia'], ['65', 'Singapore'],
    ['966', 'Saudi Arabia'], ['974', 'Qatar'], ['965', 'Kuwait'], ['968', 'Oman'], ['973', 'Bahrain'], ['64', 'New Zealand'],
    ['977', 'Nepal'], ['880', 'Bangladesh'], ['94', 'Sri Lanka'], ['60', 'Malaysia'], ['852', 'Hong Kong'], ['49', 'Germany'],
    ['33', 'France'], ['31', 'Netherlands'], ['353', 'Ireland'], ['39', 'Italy'], ['27', 'South Africa'], ['92', 'Pakistan']];
  function phoneField() {
    var cc = h('select', { class: 'cc', 'aria-label': 'Country code' }, CC.map(function (c) { return h('option', { value: c[0], text: '+' + c[0] + ' ' + c[1] }); }));
    var num = h('input', { type: 'tel', inputmode: 'numeric', autocomplete: 'tel-national', placeholder: 'Mobile number' });
    return { cc: cc, num: num, row: h('div', { class: 'spg-cc' }, [cc, num]) };
  }
  /* the congratulations card: missions, and a level opening */
  function congrats(title, line, points) {
    var bits = h('div', { class: 'spg-cf', 'aria-hidden': 'true' });
    for (var i = 0; i < 28; i++) bits.appendChild(h('i', { style: 'left:' + Math.round(Math.random() * 100) + '%;animation-delay:' + (Math.random() * 0.6).toFixed(2) + 's;background:' + ['#FBBD23', '#FFD666', '#3BA55C', '#E86A92', '#5B8DEF'][i % 5] }));
    var card = h('div', { class: 'spg-cg', role: 'dialog', 'aria-label': 'Congratulations' }, [bits,
      h('div', { class: 'in' }, [
        h('p', { class: 'em', text: '🎉' }), h('h3', { text: 'Congratulations!' }), h('p', { class: 't', text: title }),
        line ? h('p', { class: 'lede', text: line }) : null,
        points ? h('p', { class: 'pts', text: '+' + points + ' ★ added to your wallet' }) : null,
        h('button', { class: 'spg-btn', type: 'button', text: 'Continue', onclick: function () { card.remove(); } })])]);
    root.appendChild(card);
  }
  function langButton() {
    return h('button', { class: 'spg-lang', type: 'button', 'aria-label': 'Change language', text: window.SPLang ? window.SPLang.label() : 'हिं',
      onclick: function () { if (window.SPLang) window.SPLang.toggle(); } });
  }
  function when(t) { return new Date(t * 1000).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' }); }

  /* ---------------- api ---------------- */
  function getNonce() {
    if (!document.body.classList.contains('logged-in') && !state.loggedIn) return Promise.resolve('');
    return fetch('/wp-admin/admin-ajax.php?action=rest-nonce', { credentials: 'same-origin' })
      .then(function (r) { return r.text(); })
      .then(function (t) { t = t.trim(); state.nonce = (t !== '0' && t.length === 10) ? t : ''; return state.nonce; })
      .catch(function () { return ''; });
  }
  function api(path, body) {
    var opt = { credentials: 'same-origin', headers: {} };
    if (state.nonce) opt.headers['X-WP-Nonce'] = state.nonce;
    if (body) { opt.method = 'POST'; opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(API + path, opt).then(function (r) {
      return r.json().then(function (j) {
        if (!r.ok) throw new Error((j && j.message) || 'Something went wrong. Please try again.');
        return j;
      });
    });
  }
  function loadMe() {
    return api('me').then(function (me) {
      /* a new account waiting for Shashi's approval plays as a guest */
      if (me.status && me.status !== 'approved') { me.waiting = me.status; me.logged_in = false; }
      state.me = me; state.loggedIn = me.logged_in; paintPoints(); return me; });
  }

  /* ---------------- shell ---------------- */
  var root, main, pts, tabsBox;
  function build() {
    pts = h('div', { class: 'spg-pts', title: '1 point = ₹1' }, ['★ ', h('span', { text: '0' })]);
    tabsBox = h('nav', { class: 'spg-tabs' });
    main = h('div', { class: 'spg-main' });
    root = h('div', { class: 'spg', id: 'spg', role: 'dialog', 'aria-label': 'Play and Grow' }, [
      h('div', { class: 'spg-top' }, [
        h('img', { class: 'lgd', src: LOGO, alt: '' }), h('img', { class: 'lgl', src: LOGO_LIGHT, alt: '' }),
        h('div', null, [h('p', { class: 'ttl', text: 'Play & Grow' }), h('p', { class: 'sub', text: 'Brain Game · Missions · Wallet' })]),
        pts, langButton(),
        h('button', { class: 'spg-x', type: 'button', 'aria-label': 'Close', text: '✕', onclick: close })
      ]),
      tabsBox, main
    ]);
    document.body.appendChild(root);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && root.classList.contains('on')) close(); });
  }
  function paintTabs() {
    tabsBox.textContent = '';
    var inn = state.me && state.me.logged_in;
    var list = inn
      ? [['home', '🏠', 'Dashboard'], ['game', '🧠', 'Game'], ['missions', '🎯', 'Missions'], ['wallet', '★', 'Wallet'], ['account', '👤', 'Account']]
      : [['game', '🧠', 'Game'], ['missions', '🎯', 'Missions'], ['wallet', '★', 'Wallet'], ['account', '👤', 'Login']];
    if (state.me && state.me.is_admin) list.push(['admin', '⚙', 'Admin']);
    list.forEach(function (t) {
      tabsBox.appendChild(h('button', { type: 'button', class: state.tab === t[0] ? 'on' : null, onclick: function () { show(t[0]); } },
        [h('span', { class: 'ic', text: t[1] }), h('span', { text: t[2] })]));
    });
  }
  function paintPoints(bump) {
    var p = state.me && state.me.logged_in ? state.me.points : 0;
    pts.style.display = state.me && state.me.logged_in ? '' : 'none';
    pts.lastChild.textContent = p;
    mountPill();
    if (bump) { pts.classList.add('bump'); setTimeout(function () { pts.classList.remove('bump'); }, 250); }
  }
  function pop(text) {
    var n = h('div', { class: 'spg-pop', text: text });
    document.body.appendChild(n);
    setTimeout(function () { n.remove(); }, 1150);
  }
  function wrap(kids) { main.textContent = ''; main.scrollTop = 0; var w = h('div', { class: 'spg-wrap' }, kids); main.appendChild(w); return w; }
  function loading() { wrap([h('p', { class: 'lede', text: 'Loading…' })]); }
  function failed(e) { wrap([h('p', { class: 'err', text: e.message || String(e) }), h('button', { class: 'spg-btn ghost', type: 'button', text: 'Try again', onclick: function () { show(state.tab); } })]); }

  function show(tab) {
    state.tab = tab;
    state.round = null;
    paintTabs();
    if (tab === 'home' || tab === 'game' || tab === 'wallet' || tab === 'account') {
      loading();
      return loadMe().then(function () {
        if (tab === 'home' && !state.me.logged_in) tab = state.tab = 'account';
        paintTabs();
        if (tab === 'home') viewHome(); else if (tab === 'game') viewLevels(); else if (tab === 'wallet') viewWallet(); else viewAccount();
      }).catch(failed);
    }
    if (tab === 'missions') return viewMissions();
    if (tab === 'wallet') return viewWallet();
    if (tab === 'account') return viewAccount();
    if (tab === 'admin') return viewAdmin();
  }
  function isLight() {
    return !!(document.querySelector('.sp.light') || document.documentElement.classList.contains('spl'));
  }
  function open(tab) {
    if (!root) build();
    root.classList.toggle('light', isLight());
    root.classList.add('on');
    document.documentElement.style.overflow = 'hidden';
    loading();
    getNonce().then(loadMe).then(function () {
      show(tab || state.tab || (state.me.logged_in ? 'home' : 'game'));
    }).catch(failed);
  }
  function close() {
    if (!root) return;
    root.classList.remove('on');
    document.documentElement.style.overflow = '';
    if (HASH[location.hash]) history.replaceState(null, '', location.pathname + location.search);
  }
  function needAccount(msg) {
    return h('div', { class: 'spg-note' }, [
      h('p', { html: '<b>' + msg + '</b>' }),
      h('div', { class: 'spg-row' }, [h('button', { class: 'spg-btn', type: 'button', text: 'Create free account', onclick: function () { show('account'); } })])
    ]);
  }

  /* ---------------- Brain Game ---------------- */
  function trackProg(track) { return track === 'mind' ? state.me.progress_mind : state.me.progress; }
  function pointsFor(track, l) { return track === 'mind' ? state.me.conf.mind_points : state.me.conf.per_level[l]; }
  function viewLevels() {
    var me = state.me, conf = me.conf, track = state.track, prog = trackProg(track);
    var grid = h('div', { class: 'spg-levels' + (track === 'mind' ? ' five' : '') });
    for (var l = 1; l <= prog.levels; l++) (function (l) {
      var locked = l > prog.open;
      var c = prog.correct[l] || 0, size = prog.size[l] || 0;
      var pct = size ? Math.round(c * 100 / size) : 0;
      var hint = locked
        ? (me.logged_in ? prog.unlock + ' right in Level ' + (l - 1) + ' to open' : 'Free account to play')
        : (me.logged_in ? c + '/' + size + ' solved · +' + pointsFor(track, l) + ' each' : 'Practice · no points');
      grid.appendChild(h('button', { type: 'button', class: 'spg-lv' + (locked ? ' lock' : ''), onclick: function () {
        if (locked) { if (!me.logged_in) show('account'); return; }
        startRound(l, track);
      } }, [
        h('span', { class: 'n', text: String(l) }), h('span', { class: 'g', text: track === 'mind' ? 'Mindset ' + l : 'Grade ' + l }),
        h('span', { class: 'bar' }, [h('i', { style: 'width:' + pct + '%' })]), h('span', { class: 'p', text: hint })
      ]));
    })(l);
    var sw = h('div', { class: 'spg-switch' }, [
      h('button', { type: 'button', class: track === 'iq' ? 'on' : null, text: '🧠 IQ Levels', onclick: function () { state.track = 'iq'; viewLevels(); } }),
      h('button', { type: 'button', class: track === 'mind' ? 'on' : null, text: '🌱 Mindset Challenge', onclick: function () { state.track = 'mind'; viewLevels(); } })]);
    var top = [h('p', { class: 'eyebrow', text: track === 'mind' ? 'Mindset Challenge' : 'Brain Game' }),
      h('h2', { text: track === 'mind' ? 'Think it through, the healthy way' : 'Train your mind, one level at a time' }),
      h('p', { class: 'lede', text: track === 'mind'
        ? 'Real-life situations - anger, boundaries, self-worth, relationships. Pick the response that helps you grow. ' + prog.levels + ' levels of ' + (prog.size[1] || 12) + '; get ' + prog.unlock + ' right to open the next.'
        : 'Puzzles, patterns, numbers and words - Grade 1 to Grade 10. Every level is ' + (prog.size[1] || 60) + ' questions; get ' + prog.unlock + ' right to open the next.' }),
      sw];
    if (me.logged_in) {
      top.push(h('div', { class: 'spg-note', html: 'Each <b>first</b> right answer earns points. Today you can still win <b>' + me.day_left + ' of ' + conf.daily_cap + '</b> points. <b>1 point = ₹1</b> towards a 1:1 session or a membership.' }));
    } else {
      top.push(needAccount((track === 'mind' ? 'Level 1 is' : 'Levels 1 and 2 are') + ' free to practise. Create a free account to unlock every level and win points - 1 point = ₹1.'));
    }
    top.push(grid);
    wrap(top);
  }

  function startRound(level, track) {
    track = track || 'iq';
    state.track = track;
    loading();
    api('quiz?level=' + level + '&track=' + track).then(function (r) {
      state.round = { level: level, track: track, qs: r.questions, i: 0, right: 0, won: 0, each: r.points_each, streak: 0, best: 0,
        wasOpen: trackProg(track).open };
      askQ();
    }).catch(failed);
  }
  function askQ() {
    var R = state.round, q = R.qs[R.i];
    var isPic = q.o[0].indexOf('<svg') === 0;
    var isLong = !isPic && q.o.some(function (o) { return o.length > 22; });
    var opts = h('div', { class: 'spg-opts' + (isPic ? ' pics' : '') + (isLong ? ' long' : '') });
    var fb = h('div', { class: 'spg-fb' });
    var next = h('button', { class: 'spg-btn', type: 'button', text: R.i + 1 === R.qs.length ? 'See result' : 'Next question →', onclick: function () {
      R.i++;
      if (R.i === R.qs.length) endRound(); else askQ();
    } });
    var answered = false;
    q.o.forEach(function (o, k) {
      var b = h('button', { type: 'button' });
      if (isPic) b.innerHTML = o; else b.textContent = o;
      b.addEventListener('click', function () {
        if (answered) return;
        answered = true;
        Array.prototype.forEach.call(opts.children, function (x) { x.disabled = true; });
        api('answer', { id: q.id, choice: k }).then(function (res) {
          opts.children[res.answer].classList.add('ok');
          if (!res.correct) b.classList.add('bad');
          if (res.correct) { R.right++; R.streak++; R.best = Math.max(R.best, R.streak); } else R.streak = 0;
          var line = res.correct ? (R.streak >= 3 ? 'Correct! 🔥 ' + R.streak + ' in a row' : 'Correct! 🎉') : 'Not quite.';
          if (res.awarded) { R.won += res.awarded; state.me.points = res.points; state.me.day_left = res.day_left; paintPoints(true); pop('+' + res.awarded + ' ★'); }
          if (res.progress) state.me.progress = res.progress;
          if (res.progress_mind) state.me.progress_mind = res.progress_mind;
          var extra = '';
          if (state.me.logged_in && res.correct && !res.awarded) extra = res.first === false ? ' (Already solved before - no new points.)' : ' (Daily points limit reached - keep practising!)';
          fb.textContent = '';
          fb.appendChild(h('p', { class: 'r ' + (res.correct ? 'ok' : 'bad'), text: line + extra }));
          fb.appendChild(h('p', { text: res.explain }));
          fb.appendChild(h('div', { class: 'spg-row' }, [next]));
          fb.classList.add('on');
          fb.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }).catch(function (e) { answered = false; Array.prototype.forEach.call(opts.children, function (x) { x.disabled = false; }); pop(e.message); });
      });
      opts.appendChild(b);
    });
    wrap([
      h('div', { class: 'spg-qh' }, [h('span', { text: (R.track === 'mind' ? 'Mindset ' : 'Level ') + R.level + ' · Question ' + (R.i + 1) + ' of ' + R.qs.length }),
        h('span', { text: (R.streak >= 2 ? '🔥 ' + R.streak + ' · ' : '') + (state.me.logged_in ? (q.fresh ? '+' + R.each + ' ★ if right' : 'practice') : 'practice') })]),
      h('div', { class: 'spg-qbar' }, [h('i', { style: 'width:' + Math.round(R.i * 100 / R.qs.length) + '%' })]),
      h('p', { class: 'spg-q', text: q.q }),
      q.svg ? h('div', { class: 'spg-fig', html: q.svg }) : null,
      opts, fb
    ]);
  }
  function endRound() {
    var R = state.round, n = R.qs.length;
    var stars = R.right >= n * 0.9 ? 3 : R.right >= n * 0.6 ? 2 : R.right >= n * 0.3 ? 1 : 0;
    var prog = trackProg(R.track);
    var nextOpen = prog.open > R.level;
    var last = R.level === prog.levels;
    wrap([h('div', { class: 'spg-end' }, [
      h('p', { class: 'eyebrow', text: 'Level ' + R.level + ' · round complete' }),
      h('p', { class: 'big', text: R.right + '/' + n }),
      h('p', { class: 'spg-stars', text: '★★★'.slice(0, stars) + '☆☆☆'.slice(0, 3 - stars) }),
      R.best >= 3 ? h('p', { class: 'lede', text: 'Best streak: 🔥 ' + R.best + ' in a row' }) : null,
      h('p', { class: 'lede', text: state.me.logged_in ? (R.won ? 'You won ' + R.won + ' points this round.' : 'No new points this round.') : 'Create a free account to keep score and win points.' }),
      state.me.logged_in && !last ? h('p', { class: 'lede', text: nextOpen ? 'Level ' + (R.level + 1) + ' is open!' : (prog.correct[R.level] || 0) + ' of ' + prog.unlock + ' right answers needed to open Level ' + (R.level + 1) + '.' }) : null,
      h('div', { class: 'spg-row', style: 'justify-content:center' }, [
        h('button', { class: 'spg-btn', type: 'button', text: 'Play again', onclick: function () { startRound(R.level, R.track); } }),
        nextOpen && !last ? h('button', { class: 'spg-btn ghost', type: 'button', text: 'Level ' + (R.level + 1) + ' →', onclick: function () { startRound(R.level + 1, R.track); } }) : null,
        h('button', { class: 'spg-btn ghost', type: 'button', text: 'All levels', onclick: function () { show('game'); } })
      ])
    ])]);
    if (state.me.logged_in && prog.open > R.wasOpen) {
      congrats((R.track === 'mind' ? 'Mindset ' : 'Level ') + prog.open + ' is now open', 'Harder questions, more points for each right answer.', R.won);
    }
  }

  /* ---------------- Dashboard ---------------- */
  function viewHome() {
    var me = state.me;
    var iq = me.progress, mind = me.progress_mind;
    var solved = function (pr) { var n = 0; for (var k in pr.correct) n += pr.correct[k]; return n; };
    var since = me.joined ? new Date(me.joined * 1000).toLocaleDateString('en-IN', { month: 'long', year: 'numeric' }) : '';
    var missionBox = h('div', { class: 'spg-card' }, [h('p', { class: 'lede', text: 'Loading this month’s missions…' })]);
    var pending = (me.requests || []).filter(function (r) { return r.status === 'pending'; });
    var trackCard = function (title, pr, track, emoji) {
      return h('div', { class: 'spg-card spg-dc' }, [
        h('p', { class: 'eyebrow', text: emoji + ' ' + title }),
        h('p', { class: 'num', text: 'Level ' + pr.open + ' of ' + pr.levels }),
        h('p', { class: 'lede', text: solved(pr) + ' questions solved' }),
        h('div', { class: 'spg-row' }, [h('button', { class: 'spg-btn', type: 'button', text: 'Continue', onclick: function () { startRound(pr.open, track); } })])
      ]);
    };
    wrap([
      h('p', { class: 'eyebrow', text: 'My Dashboard' }),
      h('h2', { text: 'Hi, ' + me.name.split(' ')[0] + ' 🌸' }),
      h('p', { class: 'lede', text: (me.plan ? me.plan + ' member' + (me.plan_until ? ' till ' + me.plan_until : '') + ' · ' : '') + (since ? 'Joined ' + since : '') }),
      h('div', { class: 'spg-bal spg-sec' }, [
        h('p', { class: 'eyebrow', text: 'Wallet balance' }), h('p', { class: 'big', text: '★ ' + me.points }), h('p', { class: 'rs', text: '= ₹' + me.points }),
        h('p', { class: 'lede', style: 'margin-top:8px', text: me.points >= me.conf.min_redeem ? 'You can redeem now.' : (me.conf.min_redeem - me.points) + ' more points to your first redeem (from ' + me.conf.min_redeem + ').' }),
        h('div', { class: 'spg-row', style: 'justify-content:center' }, [
          h('button', { class: 'spg-btn', type: 'button', text: 'Open wallet', onclick: function () { show('wallet'); } }),
          h('a', { class: 'spg-btn ghost', href: '/membership/', text: 'Memberships' })])
      ]),
      h('div', { class: 'spg-dash spg-sec' }, [trackCard('Brain Game', iq, 'iq', '🧠'), trackCard('Mindset Challenge', mind, 'mind', '🌱')]),
      h('div', { class: 'spg-note', html: 'Today you can still win <b>' + me.day_left + ' of ' + me.conf.daily_cap + '</b> points from the games.' }),
      h('div', { class: 'spg-sec' }, [h('h3', { text: '🎯 This month' }), missionBox]),
      pending.length ? h('div', { class: 'spg-sec' }, [h('h3', { text: 'Waiting for Shashi' }), h('div', { class: 'spg-list' }, pending.map(function (r) {
        return h('div', { class: 'spg-li' }, [h('div', null, [h('p', { text: r.item + ' · ' + r.id }), h('p', { class: 'w', text: when(r.at) })]), h('b', { text: String(r.points) })]);
      }))]) : null,
      h('div', { class: 'spg-sec' }, [h('h3', { text: 'Recent activity' }), h('div', { class: 'spg-list' }, (me.ledger || []).slice(0, 5).map(function (l) {
        return h('div', { class: 'spg-li' }, [h('div', null, [h('p', { text: l.n }), h('p', { class: 'w', text: when(l.t) })]),
          h('span', { class: 'v ' + (l.d < 0 ? 'minus' : 'plus'), text: (l.d < 0 ? '' : '+') + l.d })]);
      }))])
    ]);
    api('missions').then(function (m) {
      missionBox.textContent = '';
      var done = m.weeks.filter(function (w) { return w.done; }).length;
      var next = m.weeks.filter(function (w) { return w.open && !w.done; })[0];
      missionBox.appendChild(h('p', null, [h('b', { text: (m.theme || 'Missions') + (m.month ? ' · ' + m.month : '') })]));
      if (!m.member) {
        missionBox.appendChild(h('p', { class: 'lede', text: m.weeks.length + ' missions this month · open to paid members' }));
        missionBox.appendChild(h('div', { class: 'spg-row' }, [h('button', { class: 'spg-btn ghost', type: 'button', text: 'See missions', onclick: function () { show('missions'); } })]));
        return;
      }
      missionBox.appendChild(h('p', { class: 'lede', text: done + ' of ' + m.weeks.length + ' missions done' }));
      missionBox.appendChild(h('div', { class: 'spg-row' }, [h('button', { class: next ? 'spg-btn' : 'spg-btn ghost', type: 'button',
        text: next ? 'Next: ' + next.label + ' · +' + next.points + ' ★' : 'See missions', onclick: function () { show('missions'); } })]));
    }).catch(function () { missionBox.textContent = ''; });
  }

  /* ---------------- app-bar pill: the wallet, on every page ---------------- */
  function mountPill() {
    var inn = state.me && state.me.logged_in;
    var pill = document.querySelector('.spg-pill');
    if (!inn) { if (pill) pill.remove(); return; }
    if (!pill) {
      pill = h('a', { class: 'spg-pill', href: '#dashboard', title: 'My Dashboard · 1 point = ₹1' });
      var bar = document.querySelector('.sp .appbar');
      var nav = document.querySelector('.spb-bar nav');
      if (bar) bar.insertBefore(pill, bar.querySelector('.sp-lang') || bar.querySelector('.themer'));
      else if (nav) nav.insertBefore(pill, nav.firstChild);
      else return;
    }
    pill.textContent = '★ ' + state.me.points;
  }

  /* ---------------- Missions ----------------
     Everyone sees the Mission 1, 2, 3... buttons; what is inside comes from
     the server only for paid members (the server also refuses to pay anyone else). */
  function viewMissions(pick) {
    loading();
    api('missions').then(function (m) {
      var grid = h('div', { class: 'spg-mgrid' });
      var detail = h('div', { class: 'spg-mdet' });
      if (!m.weeks.length) grid.appendChild(h('p', { class: 'lede', text: 'This month’s missions are coming soon.' }));
      function joinCard() {
        detail.textContent = '';
        detail.appendChild(h('div', { class: 'spg-card spg-join' }, [
          h('p', { class: 'em', text: '🔒' }),
          h('h3', { text: 'Missions are for paid members' }),
          h('p', { class: 'lede', text: 'Join Revive, Rise & Relive or one of the memberships to open every mission, and earn points each time you finish one.' }),
          h('div', { class: 'spg-row', style: 'justify-content:center' }, [
            h('a', { class: 'spg-btn', href: '/#pay', onclick: close, text: 'Join the program · ₹999' }),
            h('a', { class: 'spg-btn ghost', href: '/membership/', text: 'See memberships' })]),
          !state.me.logged_in ? h('p', { class: 'lede', style: 'margin-top:10px' }, ['Already a member? ', h('a', { href: '#', style: 'color:inherit;font-weight:800', text: 'Log in', onclick: function (e) { e.preventDefault(); show('account'); } })]) : null
        ]));
        detail.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
      function openOne(w) {
        Array.prototype.forEach.call(grid.children, function (b) { b.classList.toggle('on', b.dataset.id === w.id); });
        if (w.locked) return joinCard();
        detail.textContent = '';
        var card = h('div', { class: 'spg-card spg-m' }, [
          h('div', { class: 'top' }, [h('span', { class: 'wk', text: w.label }), h('span', { class: 'pt', text: '+' + w.points + ' ★' })]),
          h('h3', { text: w.title }), h('p', { class: 'd', text: w.desc })]);
        if (w.done) card.appendChild(h('p', { class: 'st done', text: '✓ Completed' }));
        else if (!w.open) card.appendChild(h('p', { class: 'st', text: 'Opens on ' + w.opens + ' ' + (m.month || '').split(' ')[0] }));
        else {
          var ta = h('textarea', { placeholder: 'How did it go? Write 2-3 lines about what you did and how it felt.' });
          var err = h('p', { class: 'err' });
          var btn = h('button', { class: 'spg-btn', type: 'button', text: 'Mark complete · +' + w.points + ' ★', onclick: function () {
            btn.disabled = true; err.textContent = '';
            api('mission', { id: w.id, reflection: ta.value }).then(function (r) {
              state.me.points = r.points; paintPoints(true);
              viewMissions(w.id);
              congrats(w.label + ' complete', w.title, r.awarded);
            }).catch(function (e) { btn.disabled = false; err.textContent = e.message; });
          } });
          card.appendChild(ta); card.appendChild(err); card.appendChild(h('div', { class: 'spg-row' }, [btn]));
        }
        detail.appendChild(card);
        detail.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
      }
      m.weeks.forEach(function (w) {
        var st = w.locked ? '🔒 Members' : w.done ? '✓ Done' : !w.open ? 'Opens ' + w.opens + ' ' + (m.month || '').split(' ')[0].slice(0, 3) : '+' + w.points + ' ★';
        grid.appendChild(h('button', { type: 'button', class: 'spg-mb' + (w.done ? ' done' : '') + (w.locked || !w.open ? ' lock' : ''), 'data-id': w.id,
          onclick: function () { openOne(w); } }, [h('span', { class: 'n', text: String(w.week) }), h('span', { class: 'l', text: w.label }), h('span', { class: 's', text: st })]));
      });
      var done = m.weeks.filter(function (w) { return w.done; }).length;
      wrap([h('p', { class: 'eyebrow', text: 'Mission of the Month' + (m.month ? ' · ' + m.month : '') }),
        h('h2', { text: m.theme || 'Self-challenges' }),
        h('p', { class: 'lede', text: m.member
          ? 'One small mission every week. Do it, write a few honest lines about how it went, and earn points. ' + done + ' of ' + m.weeks.length + ' done.'
          : 'One small mission every week for paid members. Finish one, and points go straight to your wallet.' }),
        grid, detail]);
      var first = m.weeks.filter(function (w) { return pick ? w.id === pick : (m.member && w.open && !w.done); })[0];
      if (first) openOne(first);
    }).catch(failed);
  }

  /* ---------------- Wallet ---------------- */
  function viewWallet() {
    var me = state.me;
    if (!me.logged_in) return wrap([h('p', { class: 'eyebrow', text: 'Wallet' }), h('h2', { text: 'Your points, your growth' }),
      needAccount('Create a free account to collect points. 1 point = ₹1 towards a 1:1 session with Shashi or a membership.')]);
    var item = h('select', null, me.conf.items.map(function (i) { return h('option', { value: i, text: i }); }));
    var amt = h('input', { type: 'number', min: me.conf.min_redeem, max: me.points, step: '1', value: Math.max(me.conf.min_redeem, Math.min(me.points, me.points)) });
    var err = h('p', { class: 'err' });
    var out = h('div');
    var btn = h('button', { class: 'spg-btn', type: 'button', text: 'Redeem points', onclick: function () {
      err.textContent = ''; btn.disabled = true;
      api('redeem', { item: item.value, points: parseInt(amt.value, 10) || 0 }).then(function (r) {
        state.me.points = r.points; paintPoints(true);
        out.textContent = '';
        out.appendChild(h('div', { class: 'spg-note' }, [
          h('p', { html: 'Request <b>' + r.code + '</b> is with Shashi. Your points are on hold until she confirms.' }),
          h('div', { class: 'spg-row' }, [h('a', { class: 'spg-btn', target: '_blank', rel: 'noopener',
            href: wa('Hi Shashi, I want to use ' + amt.value + ' points for ' + item.value + '. My request code is ' + r.code + '.'), text: 'Send code on WhatsApp' })])
        ]));
        loadMe().then(function () { btn.disabled = false; });
      }).catch(function (e) { btn.disabled = false; err.textContent = e.message; });
    } });
    var hist = h('div', { class: 'spg-list' });
    (me.ledger || []).forEach(function (l) {
      hist.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [h('p', { text: l.n }), h('p', { class: 'w', text: when(l.t) })]),
        h('span', { class: 'v ' + (l.d < 0 ? 'minus' : 'plus'), text: (l.d < 0 ? '' : '+') + l.d })]));
    });
    if (!(me.ledger || []).length) hist.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No points yet - play a level or finish a mission.' }));
    var reqs = h('div', { class: 'spg-list' });
    (me.requests || []).forEach(function (r) {
      reqs.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [h('p', { text: r.item + ' · ' + r.id }), h('p', { class: 'w', text: when(r.at) })]),
        h('span', null, [h('span', { class: 'spg-chip ' + r.status, text: r.status }), ' ', h('b', { text: String(r.points) })])]));
    });
    wrap([
      h('div', { class: 'spg-bal' }, [h('p', { class: 'eyebrow', text: 'Wallet balance' }), h('p', { class: 'big', text: '★ ' + me.points }), h('p', { class: 'rs', text: '= ₹' + me.points })]),
      h('div', { class: 'spg-sec spg-card' }, [h('h3', { text: 'Use your points' }),
        h('p', { class: 'lede', text: '1 point = ₹1. Use them for a 1:1 session with Shashi or a membership. From ' + me.conf.min_redeem + ' points.' }),
        h('label', { text: 'Use for' }), item, h('label', { text: 'Points' }), amt, err, h('div', { class: 'spg-row' }, [btn]), out]),
      (me.requests || []).length ? h('div', { class: 'spg-sec' }, [h('h3', { text: 'Your requests' }), reqs]) : null,
      h('div', { class: 'spg-sec' }, [h('h3', { text: 'History' }), hist])
    ]);
  }

  /* ---------------- Account ----------------
     Passwordless: email -> 6-digit code -> (first time only) name and number. */
  function signedIn(isNew) {
    state.loggedIn = true; document.body.classList.add('logged-in');
    return getNonce().then(loadMe).then(function () {
      if (state.me.waiting) { state.loggedIn = false; document.body.classList.remove('logged-in'); paintTabs(); show('account'); return; }
      paintTabs(); show(isNew ? 'game' : 'home');
      if (isNew) pop('Welcome! +' + state.me.conf.signup_bonus + ' ★');
    });
  }
  function viewAccount(step) {
    var me = state.me;
    if (me.waiting) {
      var no = me.waiting === 'rejected';
      return wrap([h('p', { class: 'eyebrow', text: 'Account' }), h('h2', { text: no ? 'We could not approve this request' : 'Thank you, ' + String(me.name || '').split(' ')[0] + '!' }),
        h('p', { class: 'lede', text: no ? 'Shashi was not able to approve this membership request for now. If you would like to talk, message her on WhatsApp.'
          : 'Your membership request is with Shashi - she welcomes every new member personally. You will get an email at ' + me.email + ' as soon as your Free membership is active. Until then you can keep playing as a guest.' }),
        h('div', { class: 'spg-row spg-sec' }, [
          h('a', { class: 'spg-btn', href: 'https://wa.me/919876732099', target: '_blank', rel: 'noopener', text: 'Message Shashi' }),
          h('button', { class: 'spg-btn ghost', type: 'button', text: 'Log out', onclick: function () {
            api('logout', {}).then(function () { state.nonce = ''; return loadMe(); }).then(function () { show('account'); }).catch(failed);
          } })])]);
    }
    if (me.logged_in) {
      return wrap([h('p', { class: 'eyebrow', text: 'Account' }), h('h2', { text: 'Hi, ' + me.name }),
        h('p', { class: 'lede', text: me.email + (me.phone ? ' · ' + me.phone : '') }),
        h('div', { class: 'spg-card spg-sec' }, [h('p', { class: 'eyebrow', text: 'Membership' }),
          h('p', null, [h('b', { text: me.plan ? me.plan + (me.plan_until ? ' · till ' + me.plan_until : '') : 'No paid membership yet' })]),
          me.plan ? null : h('div', { class: 'spg-row' }, [h('a', { class: 'spg-btn ghost', href: '/membership/', text: 'See memberships' })])]),
        h('div', { class: 'spg-row spg-sec' }, [
          h('button', { class: 'spg-btn', type: 'button', text: 'Play Brain Game', onclick: function () { show('game'); } }),
          h('button', { class: 'spg-btn ghost', type: 'button', text: 'Log out', onclick: function () {
            api('logout', {}).then(function () { state.nonce = ''; state.loggedIn = false; document.body.classList.remove('logged-in'); return loadMe(); }).then(function () { show('account'); }).catch(failed);
          } })])]);
    }
    if (!me.conf.otp) return viewAccountPassword();
    var otp = state.otp = state.otp || { email: '' };
    step = step || 'email';
    var err = h('p', { class: 'err' });
    var kids = [], btn, form;
    function busy(on, label) { btn.disabled = on; if (label) btn.textContent = label; }
    if (step === 'email') {
      var email = h('input', { type: 'email', inputmode: 'email', autocomplete: 'email', placeholder: 'you@example.com', value: otp.email });
      var hp = h('input', { class: 'hp', tabindex: '-1', autocomplete: 'off', 'aria-hidden': 'true' });
      btn = h('button', { class: 'spg-btn', type: 'submit', text: 'Send me a code' });
      kids = [h('label', { text: 'Your email' }), email, hp, err, h('div', { class: 'spg-row' }, [btn])];
      form = h('form', { onsubmit: function (e) {
        e.preventDefault(); err.textContent = ''; busy(true, 'Sending…');
        otp.email = email.value.trim();
        api('otp/send', { email: otp.email, website: hp.value }).then(function () { otp.sentAt = Date.now(); viewAccount('code'); })
          .catch(function (e2) { busy(false, 'Send me a code'); err.textContent = e2.message; });
      } }, kids);
    } else if (step === 'code') {
      var code = h('input', { type: 'text', inputmode: 'numeric', autocomplete: 'one-time-code', maxlength: '6', placeholder: '6-digit code', class: 'spg-otp' });
      btn = h('button', { class: 'spg-btn', type: 'submit', text: 'Verify and continue' });
      var again = h('button', { class: 'spg-btn ghost', type: 'button', text: 'Send a new code', onclick: function () {
        again.disabled = true; err.textContent = '';
        api('otp/send', { email: otp.email, website: '' }).then(function () { otp.sentAt = Date.now(); pop('New code sent'); tick(); })
          .catch(function (e2) { again.disabled = false; err.textContent = e2.message; });
      } });
      var tick = function () {
        var left = 60 - Math.floor((Date.now() - (otp.sentAt || 0)) / 1000);
        if (!again.isConnected && left !== 60) return;
        again.disabled = left > 0;
        again.textContent = left > 0 ? 'Send a new code (' + left + 's)' : 'Send a new code';
        if (left > 0) setTimeout(tick, 1000);
      };
      kids = [h('p', { class: 'lede' }, ['We sent a 6-digit code to ', h('b', { text: otp.email }), '. It may take a minute - check Spam or Promotions too.']),
        h('label', { text: 'Code' }), code, err, h('div', { class: 'spg-row' }, [btn, again]),
        h('p', { class: 'lede', style: 'margin-top:12px' }, [h('a', { href: '#', style: 'color:inherit', text: 'Use a different email', onclick: function (e) { e.preventDefault(); viewAccount('email'); } })])];
      form = h('form', { onsubmit: function (e) {
        e.preventDefault(); err.textContent = ''; busy(true, 'Checking…');
        api('otp/verify', { email: otp.email, code: code.value.trim() }).then(function (r) {
          if (r.need_profile) return viewAccount('profile');
          return signedIn(false);
        }).catch(function (e2) { busy(false, 'Verify and continue'); err.textContent = e2.message; });
      } }, kids);
      setTimeout(function () { code.focus(); tick(); }, 50);
    } else {
      var pf = profileFields();
      var ph = phoneField();
      var ok = consentBox();
      btn = h('button', { class: 'spg-btn', type: 'submit', text: 'Request my account' });
      kids = [h('p', { class: 'lede' }, ['Email verified: ', h('b', { text: otp.email }), '. One last step.']),
        pf.top, h('label', { text: 'Mobile (WhatsApp) number' }), ph.row, pf.more, ok.el, err, h('div', { class: 'spg-row' }, [btn])];
      form = h('form', { onsubmit: function (e) {
        e.preventDefault(); err.textContent = ''; busy(true, 'Creating…');
        if (!ok.box.checked) { busy(false, 'Create account'); err.textContent = 'Please tick the box to agree - we need your consent to create the account.'; return; }
        api('otp/profile', Object.assign({ email: otp.email, cc: ph.cc.value, phone: ph.num.value.trim(), consent: 1 }, pf.values())).then(function () { return signedIn(true); })
          .catch(function (e2) { busy(false, 'Create account'); err.textContent = e2.message; });
      } }, kids);
    }
    wrap([h('p', { class: 'eyebrow', text: 'Account' }),
      h('h2', { text: step === 'profile' ? 'Welcome! Create your account' : 'Log in or sign up' }),
      h('p', { class: 'lede', text: step === 'email' ? 'No password needed. Enter your email and we will send you a one-time code. New here? The same code creates your free account.' : 'Your points and progress are saved to your account, so they are safe on any phone.' }),
      form,
      h('p', { class: 'lede', style: 'margin-top:14px;font-size:.78rem', text: 'We use your number only to reach you about your points and the community.' })]);
  }

  /* until the site can send email: email + password */
  function viewAccountPassword(mode) {
    var me = state.me;
    if (false) {
      return wrap([h('p', { class: 'eyebrow', text: 'Account' }), h('h2', { text: 'Namaste, ' + me.name }), h('p', { class: 'lede', text: me.email }),
        h('div', { class: 'spg-row' }, [
          h('button', { class: 'spg-btn', type: 'button', text: 'Play Brain Game', onclick: function () { show('game'); } }),
          h('button', { class: 'spg-btn ghost', type: 'button', text: 'Log out', onclick: function () {
            api('logout', {}).then(function () { state.nonce = ''; state.loggedIn = false; document.body.classList.remove('logged-in'); return loadMe(); }).then(function () { show('account'); }).catch(failed);
          } })])]);
    }
    mode = mode || 'signup';
    var sw = h('div', { class: 'spg-switch' }, [
      h('button', { type: 'button', class: mode === 'signup' ? 'on' : null, text: 'Create account', onclick: function () { viewAccountPassword('signup'); } }),
      h('button', { type: 'button', class: mode === 'login' ? 'on' : null, text: 'Log in', onclick: function () { viewAccountPassword('login'); } })]);
    var f = {}, err = h('p', { class: 'err' });
    var fields = mode === 'signup'
      ? [['first_name', 'First name', 'text', 'given-name'], ['last_name', 'Last name', 'text', 'family-name'], ['email', 'Email', 'email', 'email'], ['phone', 'Mobile (WhatsApp) number', 'tel', 'tel'], ['password', 'Password (8+ characters)', 'password', 'new-password'], ['occupation', 'Occupation (optional)', 'text', 'organization-title']]
      : [['email', 'Email', 'email', 'username'], ['password', 'Password', 'password', 'current-password']];
    var kids = [];
    var ph = phoneField();
    fields.forEach(function (x) {
      if (x[0] === 'phone') { f.phone = ph.num; kids.push(h('label', { text: x[1] }), ph.row); return; }
      f[x[0]] = h('input', { type: x[2], autocomplete: x[3] });
      kids.push(h('label', { text: x[1] }), f[x[0]]);
    });
    var hp = h('input', { class: 'hp', tabindex: '-1', autocomplete: 'off', 'aria-hidden': 'true' });
    var ok = consentBox();
    if (mode === 'signup') kids.push(ok.el);
    var btn = h('button', { class: 'spg-btn', type: 'submit', text: mode === 'signup' ? 'Request my account' : 'Log in' });
    var form = h('form', { onsubmit: function (e) {
      e.preventDefault(); err.textContent = ''; btn.disabled = true;
      var body = { website: hp.value };
      Object.keys(f).forEach(function (k) { body[k] = f[k].value.trim(); });
      if (mode === 'signup') body.cc = ph.cc.value;
      if (mode === 'signup' && !ok.box.checked) { btn.disabled = false; err.textContent = 'Please tick the box to agree - we need your consent to create the account.'; return; }
      if (mode === 'signup') body.consent = 1;
      if (mode === 'login') body.password = f.password.value;
      if (mode === 'signup') body.password = f.password.value;
      api(mode === 'signup' ? 'register' : 'login', body).then(function () {
        state.loggedIn = true; document.body.classList.add('logged-in');
        return getNonce();
      }).then(loadMe).then(function () {
        if (state.me.waiting) { state.loggedIn = false; document.body.classList.remove('logged-in'); paintTabs(); show('account'); return; }
        paintTabs(); show(mode === 'signup' ? 'game' : 'wallet'); if (mode === 'signup') pop('Welcome! +' + state.me.conf.signup_bonus + ' ★'); })
        .catch(function (e2) { btn.disabled = false; err.textContent = e2.message; });
    } }, kids.concat([hp, err, h('div', { class: 'spg-row' }, [btn])]));
    wrap([h('p', { class: 'eyebrow', text: 'Account' }), h('h2', { text: mode === 'signup' ? 'Become a member - play, grow, earn' : 'Welcome back' }),
      h('p', { class: 'lede', text: 'Your points and progress are saved to your account, so they are safe on any phone.' }),
      sw, form,
      mode === 'login' ? h('p', { class: 'lede', style: 'margin-top:12px' }, [h('a', { href: '/wp-login.php?action=lostpassword', text: 'Forgot password?', style: 'color:inherit' })]) : null,
      h('p', { class: 'lede', style: 'margin-top:14px;font-size:.78rem', text: 'We use your number only to reach you about your points and the community.' })]);
  }

  /* ---------------- Admin ---------------- */
  function viewAdmin() {
    loading();
    api('admin/overview').then(function (o) {
      function mkReqs(n) {
      var reqs = h('div', { class: 'spg-list' });
      o.requests.slice(0, n || 9999).forEach(function (r) {
        var acts = r.status === 'pending' ? h('span', null, [
          h('button', { class: 'spg-btn', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Done', onclick: function () { act(r.id, 'done'); } }), ' ',
          h('button', { class: 'spg-btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Reject', onclick: function () { if (confirm('Reject and refund ' + r.points + ' points?')) act(r.id, 'reject'); } })
        ]) : h('span', { class: 'spg-chip ' + r.status, text: r.status });
        reqs.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [
          h('p', null, [h('b', { text: r.name }), ' · ' + r.item + ' · ', h('b', { text: r.points + ' pts' })]),
          h('p', { class: 'w', text: r.id + ' · ' + r.phone + ' · ' + r.email + ' · ' + when(r.at) })]), acts]));
      });
      if (!o.requests.length) reqs.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No redeem requests yet.' }));
      return reqs; }
      var reqs = mkReqs();
      var refl = h('div', { class: 'spg-list' });
      o.reflections.forEach(function (r) {
        refl.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [h('p', null, [h('b', { text: r.name }), ' · ' + r.mission]), h('p', { text: r.note }), h('p', { class: 'w', text: when(r.at) })])]));
      });
      if (!o.reflections.length) refl.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No mission reflections yet.' }));
      function mkLeads(n) {
      var leads = h('div', { class: 'spg-list' });
      (o.leads || []).slice(0, n || 9999).forEach(function (l) {
        var digits = l.phone.replace(/\D/g, '');
        leads.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [
          h('p', null, [h('span', { class: 'spg-chip ' + (l.kind === 'book' ? 'pending' : 'done'), text: l.kind === 'book' ? '1:1 booking' : 'Call back' }), ' ', h('b', { text: l.name }),
            ' · ', h('a', { href: 'https://wa.me/' + digits, target: '_blank', rel: 'noopener', style: 'color:inherit', text: l.phone })]),
          l.date || l.topic ? h('p', { text: [l.topic, l.date ? l.date + (l.slot ? ', ' + l.slot : '') : ''].filter(Boolean).join(' · ') }) : null,
          l.message ? h('p', { text: l.message }) : null,
          h('p', { class: 'w', text: l.id + (l.email ? ' · ' + l.email : '') + ' · ' + when(l.at) })]),
          l.status === 'new' ? h('button', { class: 'spg-btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Done', onclick: function () {
            api('admin/lead', { id: l.id }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }) : h('span', { class: 'spg-chip done', text: 'done' })]));
      });
      if (!(o.leads || []).length) leads.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No call-back or booking requests yet.' }));
      return leads; }
      var leads = mkLeads();
      /* the dashboard: six numbers that say what needs doing, then one tab at a time */
      var DAY = 86400, now = Date.now() / 1000;
      var newLeads = (o.leads || []).filter(function (l) { return l.status === 'new'; }).length;
      var openPriv = (o.privacy || []).filter(function (r) { return r.status === 'new'; }).length;
      var pendRed = o.requests.filter(function (r) { return r.status === 'pending'; }).length;
      var week = (o.visitors || []).filter(function (v) { return now - v.at < 7 * DAY; }).length;
      var mailOk = !!(o.smtp && o.smtp.ok);
      var toCheck = (o.webinar_regs || []).filter(function (r) { return r.status === 'payment_sent'; }).length;
      var waitN = (o.pending || []).length;
      var upOpen = (o.upgrades || []).filter(function (r) { return r.status === 'unpaid' || r.status === 'payment_sent'; }).length;
      var cards = [
        ['members', 'New members', waitN ? waitN + ' waiting' : '0', waitN ? 'approve or decline' : 'none waiting', waitN > 0],
        ['members', 'Upgrades', upOpen ? upOpen + ' open' : '0', 'payments to check', upOpen > 0],
        ['webinar', 'Webinar', String(o.webinar_n || 0), toCheck ? toCheck + (toCheck === 1 ? ' payment' : ' payments') + ' to check' : 'registrations', toCheck > 0],
        ['leads', 'Website leads', String(o.visitors_n || 0), week + ' this week', false],
        ['members', 'Members', String(o.members), (o.paid || 0) + ' paid', false],
        ['requests', 'Call-backs & 1:1', newLeads ? newLeads + ' new' : '0', (o.leads || []).length + ' in all', newLeads > 0],
        ['privacy', 'Data requests', openPriv ? openPriv + ' open' : '0', 'answer within 30 days', openPriv > 0],
        ['requests', 'Redeem requests', pendRed ? pendRed + ' pending' : '0', 'points on hold', pendRed > 0],
        ['settings', 'Email', mailOk ? 'Working' : 'Off', mailOk ? o.smtp.user : 'set it up in Settings', !mailOk]
      ];
      var TABS = [['overview', 'Overview'], ['webinar', 'Webinar'], ['leads', 'Leads'], ['requests', 'Requests'], ['members', 'Members'], ['privacy', 'Privacy'], ['settings', 'Settings']];
      var body = h('div', { class: 'spg-adm-body' });
      var bar = h('div', { class: 'spg-atabs', role: 'tablist' });
      function sec(title, kid, note) { return h('section', { class: 'spg-acard' }, [h('div', { class: 'spg-acard-h' }, [h('h3', { text: title }), note ? h('span', { text: note }) : null]), kid]); }
      function latest(list, n) { var c = h('div', { class: 'spg-list' }); list.slice(0, n).forEach(function (x) { c.appendChild(x); }); return c; }
      function pane(t) {
        state.adminTab = t;
        bar.querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b.dataset.t === t); b.setAttribute('aria-selected', b.dataset.t === t ? 'true' : 'false'); });
        body.textContent = '';
        if (t === 'overview') {
          var vis = visitorsBox((o.visitors || []).slice(0, 5), o.visitors_n || 0);
          if (waitN) body.appendChild(sec('New members waiting for you', approvalsBox(o.pending), waitN + ' waiting'));
          body.appendChild(h('div', { class: 'spg-agrid' }, [
            sec('Newest website leads', vis, 'last 5'),
            sec('Call-backs & 1:1 requests', mkLeads(4), newLeads ? newLeads + ' new' : 'all handled'),
            sec('Data requests', privacyBox((o.privacy || []).slice(0, 3)), openPriv ? openPriv + ' open' : 'none open'),
            sec('Redeem requests', mkReqs(3), pendRed ? pendRed + ' pending' : 'none pending')]));
        } else if (t === 'webinar') {
          var wd = o.webinar || {};
          body.appendChild(sec('Joining link and reminders', linkBox(o)));
          body.appendChild(sec(wd.title || 'Webinar', webinarBox(o.webinar_regs || [], o.webinar_n || 0),
            [wd.date, wd.time, wd.fee ? '\u20B9' + wd.fee : 'free'].filter(Boolean).join(' · ')));
        } else if (t === 'leads') {
          body.appendChild(sec('Website leads', visitorsBox(o.visitors || [], o.visitors_n || 0), 'newest 50 · CSV has all'));
        } else if (t === 'requests') {
          body.appendChild(sec('Call-back & 1:1 requests', mkLeads()));
          body.appendChild(sec('Redeem requests', mkReqs(), 'points stay on hold until you decide'));
        } else if (t === 'members') {
          body.appendChild(sec('New members waiting for approval', approvalsBox(o.pending || []), waitN ? waitN + ' waiting' : 'none waiting'));
          body.appendChild(sec('Upgrade requests', upgradesBox(o.upgrades || []), upOpen ? upOpen + ' open' : 'none open'));
          body.appendChild(sec('Paid members', membersBox(o.plans || {}), 'search, then set the plan'));
          body.appendChild(sec('Mission reflections', refl));
        } else if (t === 'privacy') {
          body.appendChild(sec('Data requests (DPDP)', privacyBox(o.privacy || []), 'answer within 30 days'));
        } else {
          body.appendChild(h('div', { class: 'spg-agrid' }, [
            sec('The Rise Circle (Gold) price', goldBox((o.prices || {}).gold)),
            sec('Email sending (SMTP)', smtpBox(o.smtp || {}, o.mail_err)),
            sec('Content', h('p', { class: 'lede', html: 'Missions: wp-admin → Pages → <b>Missions</b>. Brain Game bank: ' + o.bank + ' questions. Zoom: wp-admin → <b>Zoom Events → Settings</b>.' }))]));
        }
      }
      TABS.forEach(function (x) {
        bar.appendChild(h('button', { type: 'button', role: 'tab', 'data-t': x[0], text: x[1], onclick: function () { pane(x[0]); } }));
      });
      var stats = h('div', { class: 'spg-stats' }, cards.map(function (c) {
        return h('button', { type: 'button', class: 'spg-stat' + (c[4] ? ' hot' : ''), onclick: function () { pane(c[0]); } }, [
          h('span', { class: 'k', text: c[1] }), h('b', { text: c[2] }), h('span', { class: 's', text: c[3] })]);
      }));
      var w = wrap([h('div', { class: 'spg-adm-head' }, [h('div', null, [h('p', { class: 'eyebrow', text: 'Admin' }), h('h2', { text: 'Dashboard' })]),
        h('button', { class: 'spg-btn ghost', type: 'button', style: 'min-height:38px;padding:0 14px', text: '↻ Refresh', onclick: viewAdmin })]),
        stats, bar, body]);
      w.classList.add('spg-adm');
      pane(state.adminTab || 'overview');
    }).catch(failed);
    function act(id, action) { api('admin/request', { id: id, action: action }).then(viewAdmin).catch(function (e) { alert(e.message); }); }
  }
  /* requests from the privacy page form: see, correct, delete, withdraw, nominate, complain */
  function privacyBox(list) {
    var names = { access: 'See my data', correct: 'Correct my data', erase: 'Delete my data', withdraw: 'Withdraw consent', nominate: 'Nominate', grievance: 'Complaint' };
    var box = h('div', { class: 'spg-list' });
    list.forEach(function (r) {
      var due = new Date((r.at + 30 * 86400) * 1000).toISOString().slice(0, 10);
      box.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [
        h('p', null, [h('span', { class: 'spg-chip ' + (r.status === 'new' ? 'pending' : 'done'), text: names[r.kind] || r.kind }), ' ', h('b', { text: r.name }), ' · ' + r.id]),
        h('p', { class: 'w', text: r.email + (r.phone ? ' · ' + r.phone : '') + ' · ' + when(r.at) + (r.status === 'new' ? ' · reply by ' + due : '') }),
        r.details ? h('p', { class: 'w', text: r.details }) : null]),
        r.status === 'new' ? h('button', { class: 'spg-btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Done', onclick: function () {
          api('admin/privacy', { id: r.id }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }) : h('span', { class: 'spg-chip done', text: 'done' })]));
    });
    if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No data requests. They come from the form on the privacy page.' }));
    return box;
  }
  /* sign-up (owner, 2 Dec 2026): first and last name required, occupation and
     what she is going through optional - the second only Shashi reads */
  function profileFields() {
    var first = h('input', { type: 'text', autocomplete: 'given-name', placeholder: 'First name' });
    var last = h('input', { type: 'text', autocomplete: 'family-name', placeholder: 'Last name' });
    var occ = h('input', { type: 'text', autocomplete: 'organization-title', placeholder: 'For example teacher, homemaker, business' });
    var con = h('textarea', { rows: '3', placeholder: 'Confidential – Only Shashi can read this. Your response helps us make this webinar/community more meaningful and supportive for you.' });
    return {
      top: h('div', null, [h('label', { text: 'First name' }), first, h('label', { text: 'Last name' }), last]),
      more: h('div', null, [h('label', { text: 'Occupation (optional)' }), occ,
        h('label', { text: 'What emotional difficulty are you going through? (optional, confidential to Shashi)' }), con]),
      values: function () { return { first_name: first.value.trim(), last_name: last.value.trim(), occupation: occ.value.trim(), concern: con.value.trim() }; }
    };
  }
  /* DPDP: a clear, unticked box that names the purpose and the age limit */
  function consentBox() {
    var box = h('input', { type: 'checkbox' });
    var el = h('label', { class: 'spg-ok' }, [box, h('span', { html: 'I am 18 or older and agree that Shashi Pallava may use my name, email and WhatsApp number to run my account and contact me about it, as set out in the <a href="/policy/" target="_blank" rel="noopener">privacy notice</a>.' })]);
    return { box: box, el: el };
  }
  /* the Zoom link goes only into the emails of people who are registered or paid */
  function linkBox(o) {
    var st = o.webinar_start ? new Date(o.webinar_start * 1000) : null;
    var fmt = function (d) { return d.toLocaleString('en-IN', { weekday: 'short', day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Kolkata' }); };
    var inp = h('input', { type: 'url', placeholder: 'https://us06web.zoom.us/j/...', value: o.webinar_link || '' });
    var msg = h('span', { class: 'w' });
    var save = h('button', { class: 'spg-btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: 'Save', onclick: function () {
      save.disabled = true; msg.textContent = '';
      api('admin/webinar-link', { link: inp.value.trim() }).then(function () { msg.textContent = 'Saved ✓'; save.disabled = false; })
        .catch(function (e) { msg.textContent = e.message; save.disabled = false; });
    } });
    var when = st ? 'Starts ' + fmt(st) + ' IST. Reminders: ' + fmt(new Date(st - 864e5)) + ', ' + fmt(new Date(st - 36e5)) + ' and ' + fmt(new Date(st - 6e5)) + '.'
      : 'Add Date: and Time: on the page Webinar Details to switch the reminders on.';
    /* Zoom: the meeting is made from the page, and everyone joins from her own link */
    var z = o.webinar_zoom || {}, m = z.meeting;
    var zmsg = h('span', { class: 'w' });
    var zbtn = h('button', { class: 'spg-btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: m ? 'Update the Zoom meeting' : 'Create the Zoom meeting', onclick: function () {
      zbtn.disabled = true; zmsg.textContent = 'Talking to Zoom…';
      api('admin/webinar-zoom', {}).then(function () { zmsg.textContent = 'Done ✓'; viewAdmin(); })
        .catch(function (e) { zmsg.textContent = e.message; zbtn.disabled = false; });
    } });
    var zoomLine = !z.ready ? 'Zoom is not connected: add the keys in wp-admin › Zoom Events › Settings.'
      : m ? 'Zoom meeting ' + String(m.id).replace(/(\d{3})(\d{3,4})(\d+)/, '$1 $2 $3') + ' · ' + fmt(new Date(m.start * 1000)) + ' IST · ' + m.minutes + ' min. Start it from your Zoom app - it is in Upcoming.'
      : st ? 'No Zoom meeting yet - it is made automatically within 15 minutes, or press the button.' : 'The Zoom meeting is made once the date is on the page.';
    return h('div', null, [
      h('p', { class: 'lede', text: 'Emails and WhatsApp messages go out on registration, when you mark a payment as paid, 24 hours, 1 hour and 10 minutes before - to everyone registered or paid for this webinar. Each person gets her own joining link; it opens 30 minutes before the start, in the browser or the Zoom app.' }),
      h('p', { class: 'w', style: 'margin:6px 0 10px', text: when }),
      h('p', { class: 'w', style: 'margin:0 0 8px', text: zoomLine + (z.ready && !z.sdk ? ' Joining inside the browser needs the Meeting SDK keys too.' : '') }),
      z.ready ? h('div', { class: 'spg-memf', style: 'margin-bottom:14px' }, [zbtn, zmsg]) : null,
      h('p', { class: 'w', style: 'margin:0 0 6px', text: 'Only if you run the meeting outside this account: paste its link here instead.' }),
      h('div', { class: 'spg-memf' }, [inp, save, msg]),
      waBox(o.whatsapp || {})]);
  }
  /* WhatsApp through piXelmart: the key is checked before it is saved, and is never shown again */
  function waBox(wa) {
    var msg = h('p', { class: 'w', style: 'margin:6px 0 0' });
    var inp = h('input', { type: 'password', autocomplete: 'off', placeholder: 'pmwa_...', 'aria-label': 'piXelmart WhatsApp key' });
    var run = function (btn, key) {
      btn.disabled = true; msg.textContent = 'Checking…';
      api('admin/whatsapp', { key: key }).then(function (r) {
        btn.disabled = false; inp.value = '';
        msg.textContent = !r.on ? 'Disconnected. Only emails go out now.'
          : 'Connected ✓ ' + (r.phone || '') + ' · ' + r.left + ' messages left today. ' + (r.missing.length ? 'Going by email only: ' + r.missing.join(', ') + '.' : 'All six messages are ready.');
      }).catch(function (e) { btn.disabled = false; msg.textContent = e.message; });
    };
    var btn = function (text, key) { var b = h('button', { class: 'spg-btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: text, onclick: function () { run(b, key()); } }); return b; };
    return h('div', { style: 'margin-top:14px' }, [
      h('p', { class: 'w', style: 'margin:0 0 6px', text: wa.tail ? 'WhatsApp is connected through piXelmart: ' + (wa.phone || '') + ' (key ending ' + wa.tail + ').' : 'WhatsApp: paste the API key from piXelmart here. Their team makes it in wp-admin › Settings › WhatsApp leads › Client websites.' }),
      wa.err ? h('p', { class: 'w', style: 'margin:0 0 6px', text: 'Last WhatsApp problem: ' + wa.err.msg }) : null,
      h('div', { class: 'spg-memf' }, [inp, btn('Save', function () { return inp.value.trim() || 'empty'; }), wa.tail ? btn('Check', function () { return 'check'; }) : null, wa.tail ? btn('Disconnect', function () { return ''; }) : null]),
      msg]);
  }
  /* webinar registrations from /webinar/: check UPI payments, mark them paid */
  function webinarBox(list, total) {
    var names = { registered: 'Registered', unpaid: 'Not paid', payment_sent: 'Check payment', paid: 'Paid', rejected: 'Rejected' };
    var box = h('div', { class: 'spg-list' });
    list.forEach(function (r) {
      var wa = 'https://wa.me/' + String(r.phone || '').replace(/\D/g, '');
      var acts = r.status === 'payment_sent' || r.status === 'unpaid' ? h('span', null, [
        h('button', { class: 'spg-btn', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Mark paid', onclick: function () {
          if (confirm('Mark ' + r.first + ' as paid? She gets the confirmation email.')) api('admin/webinar', { id: r.id, action: 'paid' }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }), ' ',
        h('button', { class: 'spg-btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Reject', onclick: function () {
          if (confirm('Reject this payment?')) api('admin/webinar', { id: r.id, action: 'reject' }).then(viewAdmin).catch(function (e) { alert(e.message); }); } })])
        : h('span', { class: 'spg-chip ' + (r.status === 'paid' || r.status === 'registered' ? 'done' : 'pending'), text: names[r.status] || r.status });
      box.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [
        h('p', null, [h('span', { class: 'spg-chip ' + (r.status === 'paid' || r.status === 'registered' ? 'done' : 'pending'), text: names[r.status] || r.status }), ' ', h('b', { text: r.first + ' ' + r.last }),
          ' · ', h('a', { href: wa, target: '_blank', rel: 'noopener', style: 'color:inherit', text: r.phone })]),
        h('p', { class: 'w', text: [r.id, r.email, r.city, r.occupation, r.fee ? '\u20B9' + r.fee : 'free', r.utr ? 'UPI ref ' + r.utr : '', r.source ? 'from ' + r.source : '', when(r.at), r.opened ? 'opened her joining link ' + when(r.opened) : ''].filter(Boolean).join(' · ') }),
        r.concern ? h('p', { class: 'w', html: '<b>Confidential:</b> ' }, [document.createTextNode(r.concern)]) : null]), acts]));
    });
    if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No registrations yet. The page is shashipallava.com/webinar/' }));
    var dl = h('button', { class: 'spg-btn', type: 'button', style: 'min-height:38px;padding:0 14px;margin-top:10px', text: 'Download all ' + total + ' as CSV', onclick: function () {
      dl.disabled = true;
      api('admin/webinar.csv').then(function (r) {
        var url = URL.createObjectURL(new Blob(['\uFEFF' + r.csv], { type: 'text/csv;charset=utf-8' }));
        var a = h('a', { href: url, download: 'shashipallava-webinar-' + new Date().toISOString().slice(0, 10) + '.csv' });
        document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url); dl.disabled = false;
      }).catch(function (e) { alert(e.message); dl.disabled = false; });
    } });
    return h('div', null, [box, dl]);
  }
  /* visitors who filled the popup on any page: newest 50 here, all of them as a CSV */
  function visitorsBox(list, total) {
    var box = h('div', { class: 'spg-list' });
    list.forEach(function (v) {
      var wa = 'https://wa.me/' + String(v.phone || '').replace(/\D/g, '');
      box.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [
        h('p', null, [h('b', { text: v.name }), ' · ' + v.city + (v.visits > 1 ? ' · came back ' + v.visits + '×' : '')]),
        h('p', { class: 'w', text: v.phone + ' · ' + v.email }),
        h('p', { class: 'w', text: (v.page || '/') + (v.source ? ' · from ' + v.source : '') + ' · ' + when(v.at) })]),
        h('a', { class: 'spg-btn ghost', href: wa, target: '_blank', rel: 'noopener', style: 'min-height:36px;padding:0 12px', text: 'WhatsApp' })]));
    });
    if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No website leads yet. The form opens for visitors after 25 seconds or half-way down a page.' }));
    var dl = h('button', { class: 'spg-btn', type: 'button', style: 'min-height:38px;padding:0 14px;margin-top:10px', text: 'Download all ' + total + ' as CSV', onclick: function () {
      dl.disabled = true;
      api('admin/visitors').then(function (r) {
        var url = URL.createObjectURL(new Blob(['\uFEFF' + r.csv], { type: 'text/csv;charset=utf-8' }));
        var a = h('a', { href: url, download: 'shashipallava-leads-' + new Date().toISOString().slice(0, 10) + '.csv' });
        document.body.appendChild(a); a.click(); a.remove(); URL.revokeObjectURL(url); dl.disabled = false;
      }).catch(function (e) { alert(e.message); dl.disabled = false; });
    } });
    return h('div', null, [box, dl]);
  }
  /* The Rise Circle follows the price of 10g of 24K gold: change it here and the Member Space shows it */
  function goldBox(now) {
    var inp = h('input', { type: 'number', min: '1000', step: '1', value: now || '', inputmode: 'numeric' });
    var msg = h('span', { class: 'w' });
    var save = h('button', { class: 'spg-btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: 'Save', onclick: function () {
      save.disabled = true; msg.textContent = '';
      api('admin/price', { gold: inp.value }).then(function (r) { msg.textContent = 'Saved ✓ ₹' + Number(r.prices.gold).toLocaleString('en-IN'); save.disabled = false; })
        .catch(function (e) { msg.textContent = e.message; save.disabled = false; });
    } });
    return h('div', null, [h('p', { class: 'lede', text: 'Benchmarked to 10g of 24K gold. Enter the new price in rupees when the gold rate moves.' }),
      h('div', { class: 'spg-memf' }, [inp, save, msg])]);
  }
  /* the site cannot use PHP mail on Hostinger: the owner types the mailbox password here, so it never travels in chat or git */
  function smtpBox(c, err) {
    function field(label, el) { return h('label', { style: 'display:block;margin:0 0 8px' }, [h('span', { class: 'w', text: label }), el]); }
    var host = h('input', { type: 'text', value: c.host || 'smtp.hostinger.com' });
    var port = h('input', { type: 'number', value: c.port || 465 });
    var secure = h('select', null, ['ssl', 'tls'].map(function (v) { return h('option', { value: v, text: v === 'ssl' ? 'SSL (port 465)' : 'TLS (port 587)', selected: (c.secure || 'ssl') === v ? 'selected' : null }); }));
    var user = h('input', { type: 'email', value: c.user || 'rrr@shashipallava.com', autocomplete: 'off' });
    var pass = h('input', { type: 'password', placeholder: c.ok ? 'Saved - type again only to change it' : 'Mailbox password', autocomplete: 'new-password' });
    var to = h('input', { type: 'email', value: 'shashipallava@gmail.com' });
    var msg = h('p', { class: 'w', style: 'margin-top:8px', text: c.ok ? 'Working ✓ - sending as ' + c.user + '. Sign-in by email code is on.' : (err ? 'Not working yet: ' + err.msg : 'Not set up yet.') });
    var save = h('button', { class: 'spg-btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: 'Save & send test email', onclick: function () {
      save.disabled = true; msg.textContent = 'Sending a test email…';
      api('admin/smtp', { host: host.value.trim(), port: port.value, secure: secure.value, user: user.value.trim(), pass: pass.value, from: user.value.trim(), test_to: to.value.trim() })
        .then(function (r) { msg.textContent = r.ok ? 'Working ✓ - test email sent to ' + to.value + '. Sign-in by email code is now on.' : 'Saved, but the test email failed: ' + (r.error || 'unknown error'); save.disabled = false; pass.value = ''; })
        .catch(function (e) { msg.textContent = e.message; save.disabled = false; });
    } });
    return h('div', null, [h('p', { class: 'lede', text: 'Hostinger mailbox details. The password is stored on the server only.' }),
      field('Mailbox (also the sender)', user), field('Password', pass), field('SMTP server', host), field('Port', port), field('Security', secure),
      field('Send the test email to', to), save, msg]);
  }
  /* find a member and set the plan that opens the missions */
  /* new accounts wait for Shashi: approve = Free member (+ welcome bonus, email), decline = email */
  function approvalsBox(list) {
    var box = h('div', { class: 'spg-list' });
    list.forEach(function (u) {
      var wa = 'https://wa.me/' + String(u.phone || '').replace(/\D/g, '');
      function act(a) {
        if (a === 'reject' && !confirm('Decline ' + u.name + '? She gets a polite email.')) return;
        api('admin/approve', { uid: u.uid, action: a }).then(viewAdmin).catch(function (e) { alert(e.message); });
      }
      box.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [
        h('p', null, [h('b', { text: u.name }), ' · ', h('a', { href: wa, target: '_blank', rel: 'noopener', style: 'color:inherit', text: u.phone })]),
        h('p', { class: 'w', text: [u.email, u.occupation, 'asked ' + when(u.at)].filter(Boolean).join(' · ') }),
        u.concern ? h('p', { class: 'w', html: '<b>Confidential:</b> ' }, [document.createTextNode(u.concern)]) : null]),
        h('span', null, [
          h('button', { class: 'spg-btn', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Approve', onclick: function () { act('approve'); } }), ' ',
          h('button', { class: 'spg-btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Decline', onclick: function () { act('reject'); } })])]));
    });
    if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'Nobody is waiting. New sign-ups appear here, and you get an email for each.' }));
    return box;
  }
  /* a member chose a membership: check the payment, then switch the plan on */
  function upgradesBox(list) {
    var names = { unpaid: 'Not paid yet', payment_sent: 'Check payment', paid: 'Active', rejected: 'Closed' };
    var box = h('div', { class: 'spg-list' });
    list.forEach(function (r) {
      var wa = 'https://wa.me/' + String(r.phone || '').replace(/\D/g, '');
      var open = r.status === 'unpaid' || r.status === 'payment_sent';
      var until = h('input', { type: 'date', title: 'Membership ends (empty = no end date)' });
      var acts = open ? h('div', { class: 'spg-memf' }, [until,
        h('button', { class: 'spg-btn', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Mark paid', onclick: function () {
          if (confirm('Switch on ' + r.label + ' for ' + r.name + (until.value ? ' until ' + until.value : ' with no end date') + '?'))
            api('admin/upgrade', { id: r.id, action: 'paid', until: until.value }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }),
        h('button', { class: 'spg-btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Close', onclick: function () {
          if (confirm('Close this request without switching the plan on?')) api('admin/upgrade', { id: r.id, action: 'reject' }).then(viewAdmin).catch(function (e) { alert(e.message); }); } })])
        : h('span', { class: 'spg-chip ' + (r.status === 'paid' ? 'done' : 'pending'), text: names[r.status] || r.status });
      box.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [
        h('p', null, [h('span', { class: 'spg-chip ' + (r.status === 'payment_sent' ? 'pending' : r.status === 'paid' ? 'done' : ''), text: names[r.status] || r.status }), ' ', h('b', { text: r.name }), ' · ' + r.label + ' · \u20B9' + Number(r.amount).toLocaleString('en-IN')]),
        h('p', { class: 'w' }, [r.id + ' · ' + (r.mode === 'bank' ? 'bank transfer - send her the details' : 'UPI') + (r.utr ? ' · ref ' + r.utr : '') + ' · ' + when(r.at) + ' · ',
          h('a', { href: wa, target: '_blank', rel: 'noopener', style: 'color:inherit', text: r.phone })])]), acts]));
    });
    if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No upgrade requests yet. Members upgrade from My Membership in the portal.' }));
    return box;
  }
  function membersBox(plans) {
    var q = h('input', { type: 'search', placeholder: 'Search by name, email or phone' });
    var list = h('div', { class: 'spg-list' });
    function row(u) {
      var sel = h('select', null, [h('option', { value: '', text: 'No plan' })].concat(Object.keys(plans).map(function (k) {
        return h('option', { value: k, text: plans[k], selected: u.plan === k ? 'selected' : null }); })));
      var until = h('input', { type: 'date', value: u.until || '', title: 'Paid till (empty = no end date)' });
      var msg = h('span', { class: 'w' });
      var save = h('button', { class: 'spg-btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: 'Save', onclick: function () {
        save.disabled = true; msg.textContent = '';
        api('admin/plan', { uid: u.uid, plan: sel.value, until: until.value }).then(function () { msg.textContent = 'Saved ✓'; save.disabled = false; })
          .catch(function (e) { msg.textContent = e.message; save.disabled = false; });
      } });
      return h('div', { class: 'spg-li spg-mem' }, [h('div', null, [h('p', null, [h('b', { text: u.name }), ' · ' + u.points + ' ★']),
        h('p', { class: 'w', text: u.email + (u.phone ? ' · ' + u.phone : '') + (u.occupation ? ' · ' + u.occupation : '') + (u.plan && !u.active ? ' · plan ended' : '') }),
        u.concern ? h('p', { class: 'w', html: '<b>Confidential:</b> ' }, [document.createTextNode(u.concern)]) : null]),
        h('div', { class: 'spg-memf' }, [sel, until, save, msg])]);
    }
    function load() {
      list.textContent = '';
      list.appendChild(h('p', { class: 'lede', style: 'padding:8px 0', text: 'Loading…' }));
      api('admin/users?q=' + encodeURIComponent(q.value.trim())).then(function (us) {
        list.textContent = '';
        if (!us.length) list.appendChild(h('p', { class: 'lede', style: 'padding:8px 0', text: q.value.trim() ? 'Nobody found.' : 'No paid members yet. Search for someone to add a plan.' }));
        us.forEach(function (u) { list.appendChild(row(u)); });
      }).catch(function (e) { list.textContent = e.message; });
    }
    var t;
    q.addEventListener('input', function () { clearTimeout(t); t = setTimeout(load, 350); });
    load();
    return h('div', null, [h('p', { class: 'lede', text: 'When someone pays, find them here and choose their plan - that opens the missions for them. Leave the date empty for no end date.' }), q, list]);
  }

  /* ---------------- entry points ---------------- */
  var HASH = { '#play': 'game', '#missions': 'missions', '#wallet': 'wallet', '#dashboard': 'home', '#account': 'account', '#admin': 'admin' };
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a) return;
    var href = a.getAttribute('href'), hash = href.slice(href.indexOf('#'));
    if (href.indexOf('#') === -1 || !HASH[hash]) return;
    var path = href.slice(0, href.indexOf('#'));
    if (path && path !== '/' && path !== location.pathname) return;
    e.preventDefault();
    var menuOpen = document.querySelector('.sp.menu-open .burger');
    if (menuOpen) menuOpen.click();
    open(HASH[hash]);
  });
  function fromHash() { if (HASH[location.hash]) open(HASH[location.hash]); }
  window.addEventListener('hashchange', fromHash);
  window.SPGame = { open: open, close: close };
  function boot() {
    fromHash();
    if (document.body.classList.contains('logged-in')) {
      if (!root) build();
      getNonce().then(loadMe).catch(function () {});
    }
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
