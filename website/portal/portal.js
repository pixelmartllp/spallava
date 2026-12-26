/* Member Portal - members.shashipallava.com
 *
 * A separate front end on the same WordPress accounts: every number comes from
 * SP Game's REST API (/sp/v1/...). On the members subdomain it calls the main
 * site across subdomains (needs COOKIE_DOMAIN=.shashipallava.com and the CORS
 * origin in SP Game); on shashipallava.com/portal/ it is same-origin.
 *
 * Modules that do not exist yet (courses, live classes, recordings,
 * certificates) say so plainly. There is no demo data anywhere.
 */
(function () {
  'use strict';
  var MAIN = 'https://shashipallava.com';
  var CROSS = location.hostname !== 'shashipallava.com' && location.hostname !== 'www.shashipallava.com';
  var API = (CROSS ? MAIN : '') + '/wp-json/sp/v1/';
  var AJAX = (CROSS ? MAIN : '') + '/wp-admin/admin-ajax.php?action=rest-nonce';
  var LOGO = 'https://shashipallava.com/wp-content/uploads/2026/10/sp-logo-rrr-dark.png';
  var COMMUNITY = 'https://chat.whatsapp.com/C2tCs8KDwiYCEmvj9CLXNy';
  var WA = 'https://wa.me/919876732099';
  var app = document.getElementById('app');
  var S = { me: null, nonce: '', missions: null, otp: { email: '', via: '' } };

  /* ---------- tiny helpers ---------- */
  function h(tag, attrs, kids) {
    var n = document.createElement(tag);
    if (attrs) Object.keys(attrs).forEach(function (k) {
      var v = attrs[k];
      if (v == null || v === false) return;
      if (k === 'text') n.textContent = v;
      else if (k === 'html') n.innerHTML = v;
      else if (k.slice(0, 2) === 'on') n.addEventListener(k.slice(2), v);
      else n.setAttribute(k, v === true ? '' : v);
    });
    (kids || []).forEach(function (c) { if (c != null) n.appendChild(typeof c === 'string' ? document.createTextNode(c) : c); });
    return n;
  }
  var P = {
    grid: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    book: '<path d="M3 5h7a2 2 0 0 1 2 2v13a2 2 0 0 0-2-2H3zM21 5h-7a2 2 0 0 0-2 2v13a2 2 0 0 1 2-2h7z"/>',
    video: '<rect x="3" y="6" width="13" height="12" rx="2"/><path d="M16 10l5-3v10l-5-3"/>',
    play: '<circle cx="12" cy="12" r="9"/><path d="M10 8.5l5 3.5-5 3.5z"/>',
    users: '<circle cx="9" cy="8" r="3.2"/><circle cx="17" cy="9" r="2.4"/><path d="M3 19c.8-3.2 3.1-5 6-5s5.2 1.8 6 5M15 14.6c2.6-.3 4.6 1.2 5.4 4.4"/>',
    cal: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
    user: '<circle cx="12" cy="8" r="4"/><path d="M4.5 21a7.5 7.5 0 0 1 15 0"/>',
    clip: '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4V3h6v1M9 11l2 2 4-4M9 17h6"/>',
    award: '<circle cx="12" cy="9" r="6"/><path d="M8.5 14L7 22l5-3 5 3-1.5-8"/>',
    gift: '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8a3 3 0 1 1 3-3c0 2-3 3-3 3zm0 0a3 3 0 1 0-3-3c0 2 3 3 3 3"/>',
    crown: '<path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5z"/>',
    help: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.5a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6V14M12 17h.01"/>',
    gear: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1A1.7 1.7 0 0 0 4.6 9a1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    out: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
    moon: '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
    menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
    brain: '<path d="M9 3a3 3 0 0 0-3 3 3 3 0 0 0-2 5 3 3 0 0 0 2 5 3 3 0 0 0 6 1V5a2 2 0 0 0-3-2zM15 3a3 3 0 0 1 3 3 3 3 0 0 1 2 5 3 3 0 0 1-2 5 3 3 0 0 1-6 1"/>',
    star: '<path d="M12 3l2.7 5.6 6.2.9-4.5 4.3 1.1 6.1L12 17l-5.5 2.9 1.1-6.1L3.1 9.5l6.2-.9z"/>',
    wa: '<path d="M20 12a8 8 0 0 1-11.8 7L4 20l1.1-4.1A8 8 0 1 1 20 12z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1-1.5-2-1-1 1c-1-.5-2-1.5-2.5-2.5l1-1-1-2z"/>'
  };
  function ic(name) { var s = document.createElementNS('http://www.w3.org/2000/svg', 'svg'); s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('class', 'ic'); s.innerHTML = P[name] || ''; return s; }
  function inr(n) { return '₹' + Number(n || 0).toLocaleString('en-IN'); }
  function day(ts) { return new Date(ts * 1000).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }); }
  function first(name) { return String(name || '').split(' ')[0] || 'there'; }

  function api(path, body) {
    var opt = { credentials: 'include', headers: {} };
    if (S.nonce) opt.headers['X-WP-Nonce'] = S.nonce;
    if (body) { opt.method = 'POST'; opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(body); }
    return fetch(API + path, opt).then(function (r) {
      return r.json().catch(function () { return {}; }).then(function (j) {
        if (!r.ok) throw new Error((j && j.message) || 'Something went wrong. Please try again.');
        return j;
      });
    });
  }
  function getNonce() {
    return fetch(AJAX, { credentials: 'include' }).then(function (r) { return r.ok ? r.text() : ''; })
      .then(function (t) { S.nonce = /^[a-f0-9]{10}$/.test(t.trim()) ? t.trim() : ''; }).catch(function () { S.nonce = ''; });
  }
  function load() {
    return getNonce().then(function () { return api('me'); }).then(function (me) {
      S.me = me;
      if (!me.member) return null;
      return api('missions').then(function (m) { S.missions = m; }).catch(function () { S.missions = null; });
    });
  }

  /* ---------- navigation ---------- */
  var NAV = [
    ['dashboard', 'Dashboard', 'grid'], ['learning', 'My Learning', 'book'], ['live', 'Live Classes & Webinars', 'video'],
    ['recordings', 'Recorded Classes', 'play', 'soon'], ['community', 'My Community', 'users'], ['schedule', 'My Schedule', 'cal'],
    ['mentorship', 'Personal Mentorship', 'user'], ['assignments', 'Assignments & Assessments', 'clip'], ['certificates', 'My Certificates', 'award', 'soon'],
    ['rewards', 'My Rewards & Points', 'gift'], ['membership', 'My Membership', 'crown'], ['help', 'Help & Support', 'help']
  ];
  var BOTTOM = [['dashboard', 'Home', 'grid'], ['learning', 'Learning', 'book'], ['live', 'Live', 'video'], ['rewards', 'Rewards', 'gift']];
  /* an administrator's own menu; the pages are in admin.js, loaded only then */
  var ADMIN = [['admin', 'Admin Dashboard', 'grid'], ['admin-webinar', 'Webinar', 'video'], ['live', 'Zoom Workspace', 'play'], ['admin-leads', 'Website Leads', 'wa'], ['admin-requests', 'Call-backs & Requests', 'clip'],
    ['admin-members', 'Members', 'users'], ['admin-privacy', 'Privacy Requests', 'help'], ['admin-settings', 'Website Settings', 'gear']];
  var ABOTTOM = [['admin', 'Admin', 'grid'], ['admin-webinar', 'Webinar', 'video'], ['live', 'Zoom', 'play'], ['admin-members', 'Members', 'users']];
  function route() {
    var r = (location.hash || '').replace('#/', ''), staff = S.me && S.me.is_admin;
    if (staff && ADMIN.some(function (a) { return a[0] === r; })) return r;
    return VIEWS[r] ? r : staff ? 'admin' : 'dashboard';
  }
  function link(id) { return '#/' + id; }

  function sidebar(cur) {
    var side = h('nav', { class: 'side', 'aria-label': 'Member portal' }, [
      h('a', { class: 'brand', href: link('dashboard') }, [h('img', { src: LOGO, alt: '' }), h('div', null, [h('b', { text: 'COACH SHASHI PALLAVA' }), h('span', { text: 'REVIVE. RISE. RELIVE.' })])]),
      h('p', { class: 'lab', text: S.me.is_admin ? 'ADMIN' : 'MAIN MENU' })]);
    (S.me.is_admin ? ADMIN.concat([null], NAV.filter(function (n) { return n[0] !== 'live'; })) : NAV).forEach(function (n) {
      if (!n) return side.appendChild(h('p', { class: 'lab', text: 'WHAT MEMBERS SEE' }));
      side.appendChild(h('a', { class: 'it' + (n[0] === cur ? ' on' : ''), href: link(n[0]), 'aria-current': n[0] === cur ? 'page' : null },
        [ic(n[2]), h('span', { text: n[1] }), n[3] ? h('span', { class: 'soon', text: 'Soon' }) : null]));
    });
    side.appendChild(h('div', { class: 'foot' }, [
      h('a', { class: 'it' + (cur === 'settings' ? ' on' : ''), href: link('settings') }, [ic('gear'), h('span', { text: 'Account Settings' })]),
      h('a', { class: 'it', href: '#', onclick: function (e) { e.preventDefault(); logout(); } }, [ic('out'), h('span', { text: 'Logout' })])]));
    return side;
  }
  function themeBtn() {
    var lt = document.documentElement.classList.contains('lt');
    return h('button', { class: 'iconbtn', type: 'button', 'aria-label': lt ? 'Dark mode' : 'Light mode', onclick: function () {
      SPTheme.toggle();
      render();
    } }, [ic(lt ? 'moon' : 'sun')]);
  }

  function shell(cur, title, kids) {
    var me = S.me;
    var drawer = h('div', { class: 'drawer', onclick: function (e) { if (e.target === drawer) drawer.classList.remove('on'); } }, [sidebar(cur)]);
    var top = h('header', { class: 'top' }, [
      h('button', { class: 'iconbtn menu', type: 'button', 'aria-label': 'Menu', onclick: function () { drawer.classList.add('on'); } }, [ic('menu')]),
      h('img', { class: 'logo', src: LOGO, alt: '' }),
      h('h1', { text: title }),
      h('a', { class: 'pts', href: link('rewards'), title: 'Your points' }, [ic('star'), String(me.points || 0)]),
      themeBtn(),
      h('a', { class: 'avatar', href: link('settings'), title: me.name, text: first(me.name).slice(0, 1).toUpperCase(), style: 'text-decoration:none' })]);
    var bnav = h('nav', { class: 'bnav', 'aria-label': 'Quick' }, (me.is_admin ? ABOTTOM : BOTTOM).map(function (b) {
      return h('a', { href: link(b[0]), class: b[0] === cur ? 'on' : null }, [ic(b[2]), h('span', { text: b[1] })]);
    }).concat([h('a', { href: '#', onclick: function (e) { e.preventDefault(); drawer.classList.add('on'); } }, [ic('menu'), h('span', { text: 'More' })])]));
    app.textContent = '';
    app.appendChild(h('div', { class: 'shell' }, [sidebar(cur), h('div', { class: 'main' }, [top, h('main', { class: 'page' }, kids)])]));
    app.appendChild(bnav);
    app.appendChild(drawer);
    document.title = title + ' - Shashi Pallava Member Portal';
    window.scrollTo(0, 0);
  }
  function empty(icon, title, text, kids) {
    return h('div', { class: 'empty' }, [h('div', { class: 'ring' }, [ic(icon)]), h('b', { text: title }), h('p', { text: text })].concat(kids || []));
  }
  function card(title, sub, kids, cls) {
    return h('section', { class: 'card' + (cls ? ' ' + cls : '') }, [title ? h('h3', { text: title }) : null, sub ? h('p', { class: 'sub', text: sub }) : null].concat(kids || []));
  }

  /* ---------- the pages ---------- */
  function progressOf(p) {
    if (!p || !p.correct) return { solved: 0, level: 1 };
    var solved = 0;
    Object.keys(p.correct).forEach(function (k) { solved += p.correct[k]; });
    return { solved: solved, level: p.open || p.unlocked || 1 };
  }
  function missionStats() {
    var m = S.missions;
    if (!m || !m.weeks) return { done: 0, total: 0 };
    return { done: m.weeks.filter(function (w) { return w.done; }).length, total: m.weeks.length };
  }

  var VIEWS = {
    dashboard: function () {
      var me = S.me, iq = progressOf(me.progress), ms = missionStats();
      var active = !!me.plan;
      shell('dashboard', 'Dashboard', [
        h('div', { class: 'hello' }, [h('div', null, [h('span', { class: 'eyebrow', text: 'Welcome back' }),
          h('h2', null, ['Hello, ', h('span', { text: first(me.name) }), '!']), h('p', { text: 'Your transformation journey continues here.' })])]),
        h('div', { class: 'stats' }, [
          h('div', { class: 'stat' }, [h('span', { class: 'k', text: 'Membership' }), h('b', { text: active ? me.plan.replace(/ \(.*\)$/, '') : 'Staff' }), h('span', { class: 's', text: active ? (me.plan_until ? 'until ' + me.plan_until : 'active') : 'no membership needed' })]),
          h('div', { class: 'stat' }, [h('span', { class: 'k', text: 'Reward points' }), h('b', { text: String(me.points || 0) }), h('span', { class: 's', text: '1 point = ₹1' })]),
          h('div', { class: 'stat' }, [h('span', { class: 'k', text: 'Missions done' }), h('b', { text: String(me.missions_done || 0) }), h('span', { class: 's', text: ms.total ? ms.done + ' of ' + ms.total + ' this month' : 'this month' })]),
          h('div', { class: 'stat' }, [h('span', { class: 'k', text: 'Brain Game' }), h('b', { text: String(iq.solved) }), h('span', { class: 's', text: 'questions solved' })])]),
        h('div', { class: 'grid g2' }, [
          me.is_admin ? card('Zoom workspace', 'Start the webinar or a meeting, schedule one, and check your camera.', [h('div', { class: 'row' }, [h('a', { class: 'btn', href: link('live') }, [ic('video'), 'Open the workspace'])])], 'gold')
          : card('Next live class', null, [empty('video', 'No live class is scheduled yet', 'When Shashi schedules a live class or webinar for your membership, it appears here with a countdown and a Join button.', [
            h('a', { class: 'btn ghost', href: MAIN + '/webinar/', target: '_blank', rel: 'noopener', text: 'Live webinar details' })])], 'gold'),
          card('Quick access', null, [h('div', { class: 'quick' }, [
            h('a', { href: link('assignments') }, [ic('clip'), 'This month’s missions']),
            h('a', { href: MAIN + '/#play', target: '_blank', rel: 'noopener' }, [ic('brain'), 'Brain Game']),
            h('a', { href: link('mentorship') }, [ic('user'), 'Book a 1:1 session']),
            h('a', { href: COMMUNITY, target: '_blank', rel: 'noopener' }, [ic('users'), 'Join the community']),
            h('a', { href: link('rewards') }, [ic('gift'), 'My points']),
            h('a', { href: link('membership') }, [ic('crown'), 'Memberships'])])])]),
        h('div', { class: 'grid g2', style: 'margin-top:14px' }, [
          card('Recent activity', 'Points you earned and used', [ledger(6)]),
          card('Your membership', null, [membershipSummary()])])
      ]);
    },

    learning: function () {
      var iq = progressOf(S.me.progress), mind = progressOf(S.me.progress_mind);
      shell('learning', 'My Learning', [
        h('div', { class: 'grid g2' }, [
          card('Courses', null, [empty('book', 'Courses are being prepared', 'Recorded courses, lessons and worksheets from Shashi will appear here, with your progress saved as you go.')]),
          h('div', { class: 'grid' }, [
            card('Brain Game', iq.solved + ' questions solved · level ' + iq.level + ' open', [h('div', { class: 'bar' }, [h('i', { style: 'width:' + Math.min(100, iq.level * 10) + '%' })]),
              h('div', { class: 'row' }, [h('a', { class: 'btn', href: MAIN + '/#play', target: '_blank', rel: 'noopener', text: 'Continue playing' })])]),
            card('Mindset Challenge', mind.solved + ' answers · level ' + mind.level + ' open', [h('div', { class: 'bar' }, [h('i', { style: 'width:' + Math.min(100, mind.level * 20) + '%' })]),
              h('div', { class: 'row' }, [h('a', { class: 'btn ghost', href: MAIN + '/#play', target: '_blank', rel: 'noopener', text: 'Open the challenge' })])])])])]);
    },

    live: function () {
      if (S.me.is_admin) return workspace();
      shell('live', 'Live Classes & Webinars', [card(null, null, [empty('video', 'No live classes scheduled yet', 'Live classes and webinars for your membership will be listed here with the date, time, a countdown and the Join buttons - in the Zoom app or right inside this portal.', [
        h('div', { class: 'row', style: 'justify-content:center' }, [h('a', { class: 'btn', href: MAIN + '/webinar/', target: '_blank', rel: 'noopener', text: 'Register for the live webinar' })])])])]);
    },
    recordings: function () { shell('recordings', 'Recorded Classes', [card(null, null, [empty('play', 'No recordings yet', 'Recordings of live classes and webinars will be added here after each session, for the memberships they belong to.')])]); },
    certificates: function () { shell('certificates', 'My Certificates', [card(null, null, [empty('award', 'No certificates yet', 'When you complete a course and its assessment, your completion certificate appears here to download.')])]); },

    community: function () {
      shell('community', 'My Community', [h('div', { class: 'grid g2' }, [
        card('The WhatsApp community', '400+ women on the same journey - a thought every morning and a place to share your wins.', [
          h('div', { class: 'row' }, [h('a', { class: 'btn', href: COMMUNITY, target: '_blank', rel: 'noopener' }, [ic('wa'), 'Open the community'])])], 'gold'),
        card('Member circles', null, [empty('users', 'Private circles are coming', 'Separate spaces for The Rise Circle and The Elite Inner Circle will open here for their members.')])])]);
    },

    schedule: function () {
      shell('schedule', 'My Schedule', [card('Upcoming', 'Times are India time (IST).', [empty('cal', 'Nothing on your calendar yet', 'Live classes you are eligible for and 1:1 sessions Shashi confirms will show here in date order.', [
        h('a', { class: 'btn ghost', href: link('mentorship'), text: 'Book a 1:1 session' })])])]);
    },

    mentorship: function () {
      var price = (S.me.conf && S.me.conf.prices) ? S.me.conf.prices.mentor : 14999;
      shell('mentorship', 'Personal Mentorship', [h('div', { class: 'grid g2' }, [
        card('Book a 1:1 session', 'Tell Shashi a little about you and pick a day. She confirms the time with you on WhatsApp.', [contactForm('book')]),
        card('Personal Breakthrough with Shashi', 'One-to-one mentorship', [
          h('p', { style: 'font-size:1.6rem;font-weight:900;margin:8px 0', text: inr(price) }),
          h('ul', { style: 'padding-left:18px;color:var(--dim);margin:0' }, ['Personal Breakthrough', 'The Power Session', 'Transform With Shashi', 'Inner Shift Intensive'].map(function (t) { return h('li', { text: t }); })),
          h('p', { class: 'sub', style: 'margin-top:10px', text: 'Use your reward points: 1 point = ₹1 off.' })], 'gold')])]);
    },

    assignments: function () {
      var m = S.missions, me = S.me;
      var body = [];
      if (!m || !m.weeks || !m.weeks.length) body.push(empty('clip', 'No missions this month yet', 'Shashi’s weekly missions appear here at the start of each month.'));
      else {
        body.push(h('p', { class: 'sub', text: (m.theme ? m.theme + ' · ' : '') + m.month }));
        m.weeks.forEach(function (w) {
          body.push(h('div', { class: 'wk' + (w.done ? ' done' : '') }, [h('span', { class: 'n', text: w.done ? '✓' : String(w.week) }),
            h('div', { class: 't' }, [h('b', { text: w.title || w.label }), h('small', { text: w.done ? 'Completed' : (w.locked ? 'For members' : (w.open ? 'Open now' : 'Opens on day ' + w.opens)) + ' · +' + w.points + ' points' })]),
            h('a', { class: 'btn ' + (w.done ? 'ghost' : ''), href: MAIN + '/#missions', target: '_blank', rel: 'noopener', text: w.done ? 'View' : (w.locked ? 'See plans' : 'Open') })]));
        });
        if (!me.member) body.push(h('p', { class: 'sub', style: 'margin-top:12px', text: 'Missions open with any membership or the Revive,\u00a0Rise\u00a0&\u00a0Relive program.' }));
      }
      shell('assignments', 'Assignments & Assessments', [h('div', { class: 'grid g2' }, [
        card('This month’s missions', null, body),
        card('Quizzes and assessments', null, [empty('clip', 'Coming with the courses', 'Course quizzes, assignments and Shashi’s feedback will be listed here.')])])]);
    },

    rewards: function () {
      var me = S.me;
      var reqs = h('div', { class: 'list' });
      (me.requests || []).forEach(function (r) {
        reqs.appendChild(h('div', { class: 'li' }, [h('div', null, [h('b', { text: r.item }), h('div', { class: 'w', text: r.id + ' · ' + day(r.at) })]),
          h('span', { class: 'chip ' + (r.status === 'done' ? 'ok' : (r.status === 'pending' ? '' : 'mute')), text: r.points + ' pts · ' + r.status })]));
      });
      if (!(me.requests || []).length) reqs.appendChild(h('p', { class: 'sub', style: 'padding:10px 0', text: 'No redeem requests yet.' }));
      shell('rewards', 'My Rewards & Points', [
        h('div', { class: 'stats' }, [
          h('div', { class: 'stat' }, [h('span', { class: 'k', text: 'Balance' }), h('b', { text: String(me.points || 0) }), h('span', { class: 's', text: 'worth ' + inr(me.points) })]),
          h('div', { class: 'stat' }, [h('span', { class: 'k', text: 'Earned' }), h('b', { text: String(sum(true)) }), h('span', { class: 's', text: 'in your recent history' })]),
          h('div', { class: 'stat' }, [h('span', { class: 'k', text: 'Used' }), h('b', { text: String(sum(false)) }), h('span', { class: 's', text: 'redeemed or on hold' })]),
          h('div', { class: 'stat' }, [h('span', { class: 'k', text: 'Today' }), h('b', { text: String(me.day_left == null ? '-' : me.day_left) }), h('span', { class: 's', text: 'Brain Game points left' })])]),
        h('div', { class: 'grid g2' }, [card('Points history', null, [ledger(40)]),
          card('Redeem', 'From ' + ((me.conf && me.conf.min_redeem) || 100) + ' points, against a membership or a 1:1 session.', [redeemForm(), h('h3', { style: 'margin-top:18px', text: 'Your requests' }), reqs])])]);
    },

    membership: function () {
      var me = S.me, pr = (me.conf && me.conf.prices) || {};
      var plans = [
        ['starter', '01 · Starter Membership', 'Unlocking Power', ['Unleash Within', 'The Awakening', 'Rise & Reclaim', 'Limitless Woman']],
        ['gold', '02 · Gold Membership', 'The Rise Circle', ['Inner Circle', 'Rise Together', 'Radiance Circle', 'The Growth Collective']],
        ['diamond', '03 · Diamond Membership', 'The Elite Inner Circle', ['Legacy Circle', 'Limitless Elite', 'The Ascend Society', 'Beyond Boundaries']],
        ['mentor', '04 · One-to-One Mentorship', 'Personal Breakthrough with Shashi', ['Personal Breakthrough', 'The Power Session', 'Transform With Shashi', 'Inner Shift Intensive']]];
      shell('membership', 'My Membership', [
        card('Your plan', null, [membershipSummary()], 'gold'),
        h('h3', { style: 'margin:22px 0 10px', text: 'Memberships' }),
        h('div', { class: 'plans' }, plans.map(function (p) {
          var mine = me.plan && me.plan.indexOf(p[2]) === 0;
          return h('div', { class: 'plan' + (mine ? ' me' : '') }, [h('span', { class: 'k', text: p[1] }), h('b', { text: p[2] }), h('span', { class: 'pr', text: inr(pr[p[0]]) }),
            p[0] === 'gold' ? h('span', { class: 'sub', text: 'Benchmarked to 10g of 24K gold' }) : null,
            h('ul', null, p[3].map(function (t) { return h('li', { text: t }); })),
            mine ? h('span', { class: 'chip ok', text: 'Your plan' }) : h('button', { class: 'btn', type: 'button', text: me.plan ? 'Switch to this' : 'Choose', onclick: function () { upgrade(p[0]); } }),
            mine ? null : h('a', { class: 'sub', style: 'display:block;text-align:center;margin-top:8px', href: WA + '?text=' + encodeURIComponent('Hi Shashi, I have a question about ' + p[2] + '.'), target: '_blank', rel: 'noopener', text: 'Questions? WhatsApp' })]);
        })),
        (me.upgrades || []).length ? card('Your membership requests', null, [upgradesList()]) : null]);
      if (S.pay) { var pay = S.pay; S.pay = null; upgradeStep(pay); }
    },

    help: function () {
      shell('help', 'Help & Support', [h('div', { class: 'grid g2' }, [
        card('Request a call back', 'A question about the portal, a payment or your plan? Shashi’s team will call you.', [contactForm('call')]),
        card('Other ways to reach us', null, [h('div', { class: 'quick', style: 'grid-template-columns:1fr' }, [
          h('a', { href: WA, target: '_blank', rel: 'noopener' }, [ic('wa'), 'WhatsApp +91 98767 32099']),
          h('a', { href: 'mailto:shashipallava@gmail.com' }, [ic('help'), 'shashipallava@gmail.com']),
          h('a', { href: MAIN + '/policy/#your-rights', target: '_blank', rel: 'noopener' }, [ic('user'), 'Your data and privacy'])])])])]);
    },

    settings: function () {
      var me = S.me;
      shell('settings', 'Account Settings', [h('div', { class: 'grid g2' }, [
        card('Your details', 'To change your name, email or number, send a request - we update it for you.', [h('div', { class: 'list' }, [
          ['Name', me.name], ['Email', me.email], ['WhatsApp', me.phone || '-'], ['Occupation', me.occupation || '-'], ['Member since', me.joined ? day(me.joined) : '-'], ['Sign-in', me.otp ? (me.otp_wa ? 'One-time code by WhatsApp or email' : 'One-time code by email') : 'Password']].map(function (r) {
            return h('div', { class: 'li' }, [h('span', { class: 'w', text: r[0] }), h('b', { text: r[1] })]); })),
          h('div', { class: 'row' }, [h('a', { class: 'btn ghost', href: MAIN + '/policy/#your-rights', target: '_blank', rel: 'noopener', text: 'Correct or delete my data' })])]),
        card('Preferences', null, [h('div', { class: 'list' }, [
          h('div', { class: 'li' }, [h('span', null, ['Appearance', h('div', { class: 'w', text: document.documentElement.classList.contains('lt') ? 'Light' : 'Dark' })]), themeBtn()]),
          h('div', { class: 'li' }, [h('span', null, ['Time zone', h('div', { class: 'w', text: 'India (IST)' })])])]),
          h('div', { class: 'row' }, [h('button', { class: 'btn ghost', type: 'button', onclick: logout }, [ic('out'), 'Log out'])])])])]);
    }
  };

  /* ---------- shared pieces ---------- */
  function sum(plus) { return (S.me.ledger || []).reduce(function (a, l) { return a + (plus ? Math.max(0, l.d) : Math.max(0, -l.d)); }, 0); }
  function ledger(n) {
    var box = h('div', { class: 'list' });
    (S.me.ledger || []).slice(0, n).forEach(function (l) {
      box.appendChild(h('div', { class: 'li' }, [h('div', null, [h('span', { text: l.n }), h('div', { class: 'w', text: day(l.t) })]),
        h('span', { class: l.d < 0 ? 'minus' : 'plus', text: (l.d > 0 ? '+' : '') + l.d })]));
    });
    if (!(S.me.ledger || []).length) box.appendChild(h('p', { class: 'sub', style: 'padding:10px 0', text: 'No points yet - play the Brain Game or finish a mission to start.' }));
    return box;
  }
  function membershipSummary() {
    var me = S.me;
    if (me.plan) return h('div', null, [h('p', { style: 'font-size:1.3rem;font-weight:900;margin:4px 0', text: me.plan }),
      h('p', { class: 'sub', text: me.plan_until ? 'Active until ' + me.plan_until : 'Active, no end date' }), h('span', { class: 'chip ok', style: 'margin-top:8px', text: 'Active' })]);
    return h('div', null, [h('p', { style: 'font-size:1.3rem;font-weight:900;margin:4px 0', text: 'Staff account' }),
      h('p', { class: 'sub', text: 'You see the portal as members do, without a membership of your own.' })]);
  }
  /* ---------- upgrade: pick a membership, pay, send the transaction ID ---------- */
  var NAMES = { unpaid: 'Waiting for payment', payment_sent: 'Payment being checked', paid: 'Active', rejected: 'Closed' };
  function upgradesList() {
    return h('div', { class: 'list' }, (S.me.upgrades || []).map(function (u) {
      return h('div', { class: 'li' }, [h('div', null, [h('b', { text: u.label }), h('div', { class: 'w', text: u.id + ' · ' + inr(u.amount) + ' · ' + day(u.at) })]),
        h('span', { class: 'chip' + (u.status === 'paid' ? ' ok' : ''), text: NAMES[u.status] || u.status })]);
    }));
  }
  function upgrade(plan) {
    api('upgrade', { plan: plan }).then(function (r) { S.pay = r; return load(); }).then(function () {
      if (route() === 'membership') VIEWS.membership(); else location.hash = link('membership');
    }).catch(function (x) { alert(x.message); });
  }
  function qrLib() {
    if (window.QRCode) return Promise.resolve();
    return new Promise(function (ok, bad) {
      var s = document.createElement('script'); s.src = 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js';
      s.onload = ok; s.onerror = bad; document.head.appendChild(s);
    });
  }
  /* the payment itself, used while joining and from My Membership */
  function payKids(r, sent) {
    var msg = h('p', { class: 'msg', role: 'status' });
    var kids = [h('p', { style: 'font-size:1.6rem;font-weight:900;margin:2px 0', text: inr(r.amount) }),
      h('p', { class: 'sub', text: r.label + ' · request ' + r.id })];
    if (r.mode === 'bank') {
      kids.push(h('p', { class: 'lede', text: 'For this amount the payment is a bank transfer - UPI apps stop at ₹1 lakh a day. Shashi has your request and will send you the bank details on WhatsApp personally.' }));
      kids.push(h('div', { class: 'row' }, [h('a', { class: 'btn', href: WA + '?text=' + encodeURIComponent('Hi Shashi, please send me the bank details for ' + r.label + ' (' + r.id + ').'), target: '_blank', rel: 'noopener' }, [ic('wa'), 'Ask for bank details'])]));
    } else {
      var upi = 'upi://pay?pa=' + r.upi + '&pn=' + encodeURIComponent(r.payee) + '&am=' + r.amount + '&cu=INR&tn=' + encodeURIComponent(r.id);
      var qr = h('div', { style: 'background:#fff;padding:10px;border-radius:12px;display:inline-block;margin:10px 0' });
      kids.push(h('p', { class: 'lede', text: 'On your phone, tap the button. On a computer, scan the code with GPay, PhonePe, Paytm or your bank app.' }));
      kids.push(h('div', { class: 'row', style: 'justify-content:center' }, [h('a', { class: 'btn', href: upi, text: 'Pay ' + inr(r.amount) + ' in my UPI app' })]));
      kids.push(h('div', { style: 'text-align:center' }, [qr]));
      kids.push(h('p', { class: 'sub', style: 'text-align:center', text: 'UPI ID: ' + r.upi + ' (' + r.payee + ') · note: ' + r.id }));
      qrLib().then(function () { new window.QRCode(qr, { text: upi, width: 180, height: 180, correctLevel: window.QRCode.CorrectLevel.M }); }).catch(function () { qr.textContent = 'Use the UPI ID below'; });
    }
    var utr = h('input', { type: 'text', inputmode: 'numeric', placeholder: r.mode === 'bank' ? 'Bank reference number' : 'UPI transaction ID / UTR (12 digits)', maxlength: '30' });
    var send = h('button', { class: 'btn', type: 'submit', text: 'I have paid' });
    var f = h('form', { class: 'form', style: 'margin-top:14px' }, [h('label', null, [r.mode === 'bank' ? 'After the transfer: its reference number' : 'After paying: the transaction ID', utr]), send, msg]);
    f.addEventListener('submit', function (e) {
      e.preventDefault(); send.disabled = true; msg.className = 'msg'; msg.textContent = 'Sending…';
      api('upgrade/paid', { id: r.id, utr: utr.value }).then(function () {
        msg.className = 'msg good'; msg.textContent = 'Thank you! Shashi checks the payment and switches your membership on - you will get an email.';
        return load();
      }).then(sent).catch(function (x) { msg.textContent = x.message; send.disabled = false; });
    });
    kids.push(f);
    return kids;
  }
  function upgradeStep(r) {
    var page = app.querySelector('.page');
    if (!page) return;
    var kids = payKids(r, function () { setTimeout(function () { VIEWS.membership(); }, 2200); });
    var c = card('Pay for ' + r.label, null, kids, 'gold');
    c.id = 'pay';
    page.insertBefore(c, page.firstChild);
    c.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  function contactForm(kind) {
    var me = S.me, f = h('form', { class: 'form' });
    var topic = h('select', null, (kind === 'book' ? ['1:1 coaching session', 'Membership', 'Something else'] : ['Portal or account', 'Payment or membership', 'Something else']).map(function (t) { return h('option', { value: t, text: t }); }));
    var date = h('input', { type: 'date', min: new Date().toISOString().slice(0, 10), value: new Date(Date.now() + 2 * 864e5).toISOString().slice(0, 10) });
    var slot = h('select', null, ['Morning (9 am - 12 pm)', 'Afternoon (12 - 4 pm)', 'Evening (4 - 8 pm)'].map(function (t) { return h('option', { value: t, text: t }); }));
    var note = h('textarea', { placeholder: kind === 'book' ? 'What would you like to work on? (optional)' : 'How can we help? (optional)' });
    var ok = h('input', { type: 'checkbox' }), msg = h('p', { class: 'msg', role: 'status' });
    var btn = h('button', { class: 'btn', type: 'submit', text: kind === 'book' ? 'Send booking request' : 'Request a call back' });
    var phone = String(me.phone || '').replace(/^\+/, '').split(' ');
    [h('label', null, ['About', topic]),
      kind === 'book' ? h('div', { class: 'two' }, [h('label', null, ['Preferred date', date]), h('label', null, ['Preferred time', slot])]) : null,
      h('label', null, ['Message', note]),
      h('label', { class: 'ok' }, [ok, h('span', { html: 'I agree that Shashi Pallava may use my name, number and email to contact me about this request, as set out in the <a href="' + MAIN + '/policy/" target="_blank" rel="noopener">privacy notice</a>.' })]),
      btn, msg].forEach(function (k) { if (k) f.appendChild(k); });
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!ok.checked) { msg.className = 'msg'; msg.textContent = 'Please tick the box to agree.'; return; }
      btn.disabled = true; msg.className = 'msg'; msg.textContent = 'Sending…';
      var body = { kind: kind, name: me.name, cc: phone[0] || '91', phone: phone.slice(1).join('') || '', email: me.email, topic: topic.value, message: note.value.trim(), consent: 1, website: '' };
      if (kind === 'book') { body.date = date.value; body.slot = slot.value; }
      api('contact', body).then(function (r) {
        f.reset(); msg.className = 'msg good';
        msg.textContent = 'Sent - reference ' + r.id + '. Shashi will confirm with you on WhatsApp.';
      }).catch(function (x) { msg.className = 'msg'; msg.textContent = x.message; }).then(function () { btn.disabled = false; });
    });
    return f;
  }
  function redeemForm() {
    var me = S.me, f = h('form', { class: 'form' });
    var item = h('select', null, ((me.conf && me.conf.items) || []).map(function (i) { return h('option', { value: i, text: i }); }));
    var amt = h('input', { type: 'number', min: String((me.conf && me.conf.min_redeem) || 100), max: String(me.points || 0), step: '1', inputmode: 'numeric', placeholder: 'Points to use' });
    var msg = h('p', { class: 'msg', role: 'status' }), btn = h('button', { class: 'btn', type: 'submit', text: 'Redeem points' });
    [h('label', null, ['Use them for', item]), h('label', null, ['Points', amt]), btn, msg].forEach(function (k) { f.appendChild(k); });
    if ((me.points || 0) < ((me.conf && me.conf.min_redeem) || 100)) { btn.disabled = true; msg.textContent = 'You need at least ' + ((me.conf && me.conf.min_redeem) || 100) + ' points to redeem.'; msg.className = 'msg'; }
    f.addEventListener('submit', function (e) {
      e.preventDefault(); btn.disabled = true; msg.className = 'msg'; msg.textContent = 'Sending…';
      api('redeem', { item: item.value, points: parseInt(amt.value, 10) || 0 }).then(function (r) {
        msg.className = 'msg good'; msg.textContent = 'Request ' + r.code + ' sent. Your points are on hold until Shashi confirms.';
        return load();
      }).then(function () { setTimeout(render, 1400); }).catch(function (x) { msg.className = 'msg'; msg.textContent = x.message; btn.disabled = false; });
    });
    return f;
  }

  /* ---------- joining and signing in (owner, 16 Dec 2026) ----------
     WhatsApp number -> code -> (new here: details and membership -> payment ->
     Shashi confirms) -> portal. Members can also get the code by email. */
  var JOIN = [['rrr', 'Revive,\u00a0Rise\u00a0&\u00a0Relive', 'Online program'], ['starter', 'Unlocking Power', 'Starter Membership'], ['gold', 'The Rise Circle', 'Gold Membership'],
    ['diamond', 'The Elite Inner Circle', 'Diamond Membership'], ['mentor', 'Personal Breakthrough with Shashi', 'One-to-One Mentorship']];
  function planPick(cur) {
    var pr = (S.me.conf && S.me.conf.prices) || {};
    var box = h('div', { class: 'pick', role: 'radiogroup', 'aria-label': 'Program or membership' }, JOIN.map(function (p) {
      return h('label', null, [h('input', { type: 'radio', name: 'plan', value: p[0], checked: cur === p[0] }),
        h('span', { class: 't' }, [h('b', { text: p[1] }), h('small', { text: p[2] })]), h('span', { class: 'pr', text: inr(pr[p[0]]) })]);
    }));
    return { el: box, value: function () { var c = box.querySelector('input:checked'); return c ? c.value : ''; } };
  }
  function steps(n) {
    return h('ol', { class: 'steps' }, ['Number', 'Details', 'Payment', 'Confirmation'].map(function (t, i) {
      return h('li', { class: i + 1 < n ? 'done' : (i + 1 === n ? 'on' : null), 'aria-current': i + 1 === n ? 'step' : null }, [h('i', { text: i + 1 < n ? '\u2713' : String(i + 1) }), t]);
    }));
  }
  function gateShow(title, kids) {
    app.textContent = '';
    app.appendChild(h('div', { class: 'gate' }, [h('div', { class: 'card' }, [h('img', { class: 'logo', src: LOGO, alt: 'Shashi Pallava' }), h('h2', { text: title })].concat(kids, [
      h('div', { class: 'row', style: 'justify-content:center' }, [h('button', { class: 'btn ghost', type: 'button', onclick: logout }, [ic('out'), 'Log out'])]),
      h('p', { class: 'sub', style: 'text-align:center;margin-top:16px' }, [h('a', { href: MAIN, text: '\u2190 Back to shashipallava.com' })])]))]));
    document.title = 'Member Portal - Shashi Pallava';
    window.scrollTo(0, 0);
  }
  /* step 3: pay. The request is saved, so she can close the page and come back by signing in */
  function payGate(r) {
    gateShow('Complete your payment', [steps(3)].concat(payKids(Object.assign({}, S.me.pay, r), render), [
      h('p', { class: 'sub', style: 'text-align:center;margin-top:14px' }, [h('a', { href: '#', text: 'Choose a different membership', onclick: function (e) { e.preventDefault(); chooseGate(r.plan); } })])]));
  }
  /* she is joining and changed her mind, or her membership has ended */
  function chooseGate(cur) {
    var pick = planPick(cur), msg = h('p', { class: 'msg', role: 'status' }), btn = h('button', { class: 'btn', type: 'submit', text: 'Continue to payment' });
    var f = h('form', { class: 'form' }, [pick.el, btn, msg]);
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!pick.value()) { msg.textContent = 'Please choose one.'; return; }
      btn.disabled = true; msg.textContent = '';
      api('upgrade', { plan: pick.value() }).then(load).then(render).catch(function (x) { msg.textContent = x.message; btn.disabled = false; });
    });
    gateShow('Choose your membership', [h('p', { class: 'lede', text: 'Hi ' + first(S.me.name) + ', your Member Portal opens with an active program or membership.' }), f]);
  }

  function otpTo() { var o = S.otp; return o.via === 'wa' ? { cc: o.cc, phone: o.phone } : { email: o.email }; }
  function ccList() { return [['91', '+91 IN'], ['1', '+1 US/CA'], ['44', '+44 UK'], ['61', '+61 AU'], ['971', '+971 AE'], ['65', '+65 SG']].map(function (c) { return h('option', { value: c[0], text: c[1] }); }); }
  function gate(step, err) {
    var box = h('div', { class: 'card' }, [h('img', { class: 'logo', src: LOGO, alt: 'Shashi Pallava' }), h('h2', { text: 'Member Portal' }), h('p', { class: 'tag', text: 'REVIVE. RISE. RELIVE.' })]);
    var f = h('form', { class: 'form' }), msg = h('p', { class: 'msg', role: 'status', text: err || '' });
    if (!S.me.otp) {
      box.appendChild(h('p', { class: 'lede', text: 'Please log in on the main website first, then come back here.' }));
      box.appendChild(h('div', { class: 'row', style: 'justify-content:center' }, [h('a', { class: 'btn', href: MAIN + '/#account', text: 'Log in on shashipallava.com' })]));
    } else if (step === 'code') {
      var code = h('input', { type: 'text', inputmode: 'numeric', autocomplete: 'one-time-code', maxlength: '6', placeholder: '6-digit code' });
      box.appendChild(h('p', { class: 'lede', html: S.otp.via === 'wa' ? 'A code is on its way to <b></b> on WhatsApp. It works for 10 minutes. Already a member and nothing on WhatsApp? Check your email too.' : 'We sent a code to <b></b>. It works for 10 minutes.' }));
      box.lastChild.querySelector('b').textContent = S.otp.via === 'wa' ? '+' + S.otp.cc + ' ' + S.otp.phone : S.otp.email;
      [h('label', null, ['Code', code]), h('button', { class: 'btn', type: 'submit', text: 'Verify and continue' }), msg,
        h('button', { class: 'btn ghost', type: 'button', text: S.otp.via === 'wa' ? 'Change number, or use email' : 'Go back', onclick: function () { gate('email'); } })].forEach(function (k) { f.appendChild(k); });
      f.addEventListener('submit', function (e) {
        e.preventDefault(); msg.textContent = 'Checking…';
        api('otp/verify', Object.assign(otpTo(), { code: code.value.trim() })).then(function (r) {
          if (r.need_profile) { S.otp.ticket = r.ticket || ''; return gate('profile'); }
          return getNonce().then(load).then(render);
        }).catch(function (x) { msg.textContent = x.message; });
      });
      box.appendChild(f);
      setTimeout(function () { code.focus(); }, 50);
    } else if (step === 'profile') {
      var fn = h('input', { type: 'text', autocomplete: 'given-name' });
      var ln = h('input', { type: 'text', autocomplete: 'family-name' });
      var occ = h('input', { type: 'text', autocomplete: 'organization-title', placeholder: 'For example teacher, homemaker, business' });
      var con = h('textarea', { placeholder: 'Confidential – Only Shashi can read this. Your response helps us make this webinar/community more meaningful and supportive for you.' });
      var byWa = !!S.otp.ticket, pick = planPick('');
      var mail = h('input', { type: 'email', autocomplete: 'email', inputmode: 'email', placeholder: 'you@example.com' });
      var cc = h('select', null, ccList());
      var num = h('input', { type: 'tel', inputmode: 'tel', autocomplete: 'tel-national', placeholder: '98765 43210' });
      var ok = h('input', { type: 'checkbox' });
      box.appendChild(steps(2));
      box.appendChild(h('p', { class: 'lede', text: (byWa ? '+' + S.otp.cc + ' ' + S.otp.phone : S.otp.email) + ' is verified. Welcome! Tell us about you and choose how you want to begin.' }));
      [h('div', { class: 'two' }, [h('label', null, ['First name *', fn]), h('label', null, ['Last name *', ln])]),
        byWa ? h('label', null, ['Email *', mail]) : h('label', null, ['Mobile (WhatsApp) number *', h('span', { class: 'ph' }, [cc, num])]),
        h('label', null, ['Occupation (optional)', occ]),
        h('label', null, ['What emotional difficulty are you going through? (optional - confidential to Shashi)', con]),
        h('p', { class: 'lbl', text: 'Program or membership *' }), pick.el,
        h('label', { class: 'ok' }, [ok, h('span', { html: 'I am 18 or older and agree that Shashi Pallava may use my name, email and WhatsApp number to run my account and contact me about it, as set out in the <a href="' + MAIN + '/policy/" target="_blank" rel="noopener">privacy notice</a>.' })]),
        h('button', { class: 'btn', type: 'submit', text: 'Continue to payment' }), msg].forEach(function (k) { f.appendChild(k); });
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!ok.checked) { msg.textContent = 'Please tick the box to agree.'; return; }
        if (fn.value.trim().length < 2) { msg.textContent = 'Please enter your first name.'; return; }
        if (!ln.value.trim()) { msg.textContent = 'Please enter your last name.'; return; }
        if (byWa && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(mail.value.trim())) { msg.textContent = 'Please enter your email address.'; return; }
        if (!byWa && num.value.replace(/\D/g, '').length < 6) { msg.textContent = 'Please enter your mobile number.'; return; }
        if (!pick.value()) { msg.textContent = 'Please choose a program or membership.'; return; }
        var go = f.querySelector('button[type=submit]'); go.disabled = true; msg.textContent = 'Saving\u2026';
        api('otp/profile', { ticket: S.otp.ticket || '', plan: pick.value(), email: byWa ? mail.value.trim() : S.otp.email, first_name: fn.value.trim(), last_name: ln.value.trim(), cc: cc.value, phone: num.value.trim(),
          occupation: occ.value.trim(), concern: con.value.trim(), consent: 1 })
          .then(function () { S.otp.ticket = ''; return getNonce().then(load).then(render); }).catch(function (x) { go.disabled = false; msg.textContent = x.message; });
      });
      box.appendChild(f);
    } else if (S.me.otp_wa && S.otp.via !== 'email') {
      S.otp.via = 'wa';
      var wcc = h('select', { 'aria-label': 'Country code' }, ccList()); wcc.value = S.otp.cc || '91';
      var wnum = h('input', { type: 'tel', inputmode: 'tel', autocomplete: 'tel-national', placeholder: '98765 43210', value: S.otp.phone || null });
      var whp = h('input', { class: 'hp', type: 'text', tabindex: '-1', autocomplete: 'off', 'aria-hidden': 'true' });
      var wok = h('input', { type: 'checkbox' });
      box.appendChild(h('p', { class: 'lede', text: 'Enter your WhatsApp number and we will send you a one-time code there. Members go straight in. New here? The same code starts your membership.' }));
      [h('label', null, ['WhatsApp number', h('span', { class: 'ph' }, [wcc, wnum])]), whp,
        h('label', { class: 'ok' }, [wok, h('span', { html: 'I am 18 or older and agree that Shashi Pallava may send me a sign-in code on WhatsApp and run my member account, as set out in the <a href="' + MAIN + '/policy/" target="_blank" rel="noopener">privacy notice</a>.' })]),
        h('button', { class: 'btn', type: 'submit', text: 'Send code on WhatsApp' }), msg,
        h('button', { class: 'btn ghost', type: 'button', text: 'Member? Log in with email', onclick: function () { S.otp.via = 'email'; gate('email'); } })].forEach(function (k) { f.appendChild(k); });
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        if (wnum.value.replace(/\D/g, '').length < 6) { msg.textContent = 'Please enter your WhatsApp number.'; return; }
        if (!wok.checked) { msg.textContent = 'Please tick the box to agree before we send you a code.'; return; }
        S.otp.cc = wcc.value; S.otp.phone = wnum.value.trim(); msg.textContent = 'Sending\u2026';
        api('otp/send', Object.assign(otpTo(), { hp_x7: whp.value })).then(function () { gate('code'); }).catch(function (x) { msg.textContent = x.message; });
      });
      box.appendChild(f);
    } else {
      S.otp.via = 'email';
      var email = h('input', { type: 'email', autocomplete: 'email', inputmode: 'email', placeholder: 'you@example.com', value: S.otp.email || null });
      var hp = h('input', { class: 'hp', type: 'text', tabindex: '-1', autocomplete: 'off', 'aria-hidden': 'true' });
      box.appendChild(h('p', { class: 'lede', text: S.me.otp_wa ? 'For members: enter the email of your account and we will send you a one-time code.' : 'Enter your email and we will send you a one-time code. New here? The same code starts your membership.' }));
      var agree = h('input', { type: 'checkbox' });
      [h('label', null, ['Email', email]), hp,
        h('label', { class: 'ok' }, [agree, h('span', { html: 'I am 18 or older and agree that Shashi Pallava may use my email to send me a sign-in code and run my member account, as set out in the <a href="' + MAIN + '/policy/" target="_blank" rel="noopener">privacy notice</a>.' })]),
        h('button', { class: 'btn', type: 'submit', text: 'Send my code' }), msg,
        S.me.otp_wa ? h('button', { class: 'btn ghost', type: 'button', text: 'Use my WhatsApp number', onclick: function () { S.otp.via = 'wa'; gate('email'); } }) : null].filter(Boolean).forEach(function (k) { f.appendChild(k); });
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!agree.checked) { msg.textContent = 'Please tick the box to agree before we email you a code.'; return; }
        S.otp.email = email.value.trim(); msg.textContent = 'Sending\u2026';
        api('otp/send', { email: S.otp.email, hp_x7: hp.value }).then(function () { gate('code'); }).catch(function (x) { msg.textContent = x.message; });
      });
      box.appendChild(f);
    }
    box.appendChild(h('p', { class: 'sub', style: 'text-align:center;margin-top:16px' }, [h('a', { href: MAIN, text: '\u2190 Back to shashipallava.com' }), ' \u00B7 ',
      h('a', { href: MAIN + '/policy/', target: '_blank', rel: 'noopener', text: 'Privacy notice' })]));
    app.textContent = '';
    app.appendChild(h('div', { class: 'gate' }, [box]));
  }

  function logout() {
    api('logout', {}).catch(function () {}).then(function () { S.me = null; S.nonce = ''; return load(); }).then(render);
  }
  function render() {
    if (!S.me) return;
    if (!S.me.logged_in) return gate('email');
    if (S.me.status === 'rejected') return waiting();
    if (!S.me.member) {
      /* no free membership: the portal opens once Shashi has confirmed a payment */
      var ups = S.me.upgrades || [];
      if (ups.some(function (u) { return u.status === 'payment_sent'; })) return waiting();
      var open = ups.filter(function (u) { return u.status === 'unpaid'; })[0];
      return open ? payGate(open) : chooseGate('');
    }
    var r = route();
    if (r.indexOf('admin') === 0) return adminPage(r);
    VIEWS[r]();
  }
  /* admins only: files of their own, so members never download them */
  function lazy(box, name, src, run) {
    if (window[name]) return run();
    var s = h('script', { src: src });
    s.onload = run;
    s.onerror = function () { s.remove(); box.textContent = 'This page could not load. Please refresh.'; };
    document.head.appendChild(s);
  }
  function workspace() {
    var box = h('div', null, [h('p', { class: 'sub', text: 'Loading the workspace…' })]);
    shell('live', 'Zoom workspace', [box]);
    lazy(box, 'SPZoom', 'zoom.js?v=2', function () { window.SPZoom(box, h, ic, api, card); });
  }
  function adminPage(r) {
    var box = h('div', null, [h('p', { class: 'sub', text: 'Loading…' })]);
    shell(r, ADMIN.filter(function (a) { return a[0] === r; })[0][1], [box]);
    lazy(box, 'SPAdmin', 'admin.js?v=3', function () { window.SPAdmin(box, h, api, r.replace(/^admin-?/, '') || 'overview'); });
  }
  /* she has paid: Shashi checks it and confirms the account - or could not */
  function waiting() {
    var me = S.me, no = me.status === 'rejected', paid = (me.upgrades || []).filter(function (u) { return u.status === 'payment_sent'; })[0];
    gateShow(no ? 'We could not approve this request' : 'Thank you, ' + first(me.name) + '!', [
      no ? null : steps(4),
      h('p', { class: 'lede', text: no
        ? 'Shashi was not able to approve this membership request for now. If you have already paid, think this is a mistake, or would like to talk, message her on WhatsApp.'
        : 'We have your payment details. Shashi checks the payment herself and then opens your account. You will get an email at ' + me.email + ' as soon as you can come in.' }),
      no || !paid ? null : h('div', { class: 'list', style: 'margin:14px 0;text-align:left' }, [
        h('div', { class: 'li' }, [h('span', { class: 'w', text: 'Membership' }), h('b', { text: paid.label })]),
        h('div', { class: 'li' }, [h('span', { class: 'w', text: 'Amount' }), h('b', { text: inr(paid.amount) + ' \u00B7 ' + paid.id })]),
        h('div', { class: 'li' }, [h('span', { class: 'w', text: 'Status' }), h('span', { class: 'chip', text: 'Waiting for confirmation' })])]),
      h('div', { class: 'row', style: 'justify-content:center' }, [
        h('a', { class: 'btn', href: WA + '?text=' + encodeURIComponent('Hi Shashi, I have a question about my membership request' + (paid ? ' ' + paid.id : '') + '.'), target: '_blank', rel: 'noopener' }, [ic('wa'), 'Message Shashi']),
        no ? null : h('button', { class: 'btn ghost', type: 'button', text: 'Check again', onclick: function () { load().then(render); } })])]);
  }
  window.addEventListener('hashchange', render);
  load().then(render).catch(function (e) {
    app.textContent = '';
    app.appendChild(h('div', { class: 'gate' }, [h('div', { class: 'card' }, [h('h2', { text: 'Could not load the portal' }), h('p', { class: 'msg', text: e.message }),
      h('div', { class: 'row' }, [h('button', { class: 'btn', type: 'button', text: 'Try again', onclick: function () { location.reload(); } })])])]));
  });
})();
