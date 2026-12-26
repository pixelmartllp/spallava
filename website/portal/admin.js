/* The admin pages of the Member Portal: #/admin and #/admin-..., administrators only.
 * Moved here from Play & Grow (website/game/game.js) on 21 Dec 2026; portal.js
 * loads this file only for an administrator, and the server checks every call.
 */
(function () {
  'use strict';
  var MAIN = 'https://shashipallava.com', partNow = 'people';
  window.SPAdmin = function (box, h, api, tab) {
    function when(t) { return new Date(t * 1000).toLocaleDateString('en-IN', { day: 'numeric', month: 'short' }); }
    function viewAdmin() {
      return api('admin/overview').then(function (o) {
        function mkReqs(n) {
        var reqs = h('div', { class: 'spg-list' });
        o.requests.slice(0, n || 9999).forEach(function (r) {
          var acts = r.status === 'pending' ? h('span', null, [
            h('button', { class: 'btn', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Done', onclick: function () { act(r.id, 'done'); } }), ' ',
            h('button', { class: 'btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Reject', onclick: function () { if (confirm('Reject and refund ' + r.points + ' points?')) act(r.id, 'reject'); } })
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
            l.status === 'new' ? h('button', { class: 'btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Done', onclick: function () {
              api('admin/lead', { id: l.id }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }) : h('span', { class: 'spg-chip done', text: 'done' })]));
        });
        if (!(o.leads || []).length) leads.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No call-back or booking requests yet.' }));
        return leads; }
        var leads = mkLeads();
        /* the dashboard: the numbers that say what needs doing; each opens its own page */
        var DAY = 86400, now = Date.now() / 1000;
        var newLeads = (o.leads || []).filter(function (l) { return l.status === 'new'; }).length;
        var openPriv = (o.privacy || []).filter(function (r) { return r.status === 'new'; }).length;
        var pendRed = o.requests.filter(function (r) { return r.status === 'pending'; }).length;
        var week = (o.visitors || []).filter(function (v) { return now - v.at < 7 * DAY; }).length;
        var mailOk = !!(o.smtp && o.smtp.ok);
        var toCheck = (o.webinar_regs || []).filter(function (r) { return r.status === 'payment_sent'; }).length;
        var waitN = (o.pending || []).length;
        var waitPaid = (o.pending || []).filter(function (u) { return u.request && u.request.status === 'payment_sent'; }).length;
        var joining = {}; (o.pending || []).forEach(function (u) { joining[u.uid] = 1; });
        o.upgrades = (o.upgrades || []).filter(function (r) { return !joining[r.uid]; }); // new members have their own list
        var upOpen = (o.upgrades || []).filter(function (r) { return r.status === 'unpaid' || r.status === 'payment_sent'; }).length;
        var cards = [
          ['members', 'New members', waitPaid ? waitPaid + ' to confirm' : '0', waitN - waitPaid ? (waitN - waitPaid) + ' not paid yet' : 'none waiting', waitPaid > 0],
          ['members', 'Renewals', upOpen ? upOpen + ' open' : '0', 'payments to check', upOpen > 0],
          ['webinar', 'Webinar', String(o.webinar_n || 0), toCheck ? toCheck + (toCheck === 1 ? ' payment' : ' payments') + ' to check' : 'registrations', toCheck > 0],
          ['leads', 'Website leads', String(o.visitors_n || 0), week + ' this week', false],
          ['members', 'Members', String(o.members), (o.paid || 0) + ' paid', false],
          ['requests', 'Call-backs & 1:1', newLeads ? newLeads + ' new' : '0', (o.leads || []).length + ' in all', newLeads > 0],
          ['privacy', 'Data requests', openPriv ? openPriv + ' open' : '0', 'answer within 30 days', openPriv > 0],
          ['requests', 'Redeem requests', pendRed ? pendRed + ' pending' : '0', 'points on hold', pendRed > 0],
          ['settings', 'Email', mailOk ? 'Working' : 'Off', mailOk ? o.smtp.user : 'set it up in Settings', !mailOk]
        ];
        var body = h('div', { class: 'spg-adm-body' });
        function sec(title, kid, note) { return h('section', { class: 'spg-acard' }, [h('div', { class: 'spg-acard-h' }, [h('h3', { text: title }), note ? h('span', { text: note }) : null]), kid]); }
        function latest(list, n) { var c = h('div', { class: 'spg-list' }); list.slice(0, n).forEach(function (x) { c.appendChild(x); }); return c; }
        function pane(t) {
          if (t === 'overview') {
            var vis = visitorsBox((o.visitors || []).slice(0, 5), o.visitors_n || 0);
            if (waitN) body.appendChild(sec('New members', approvalsBox(o.pending), waitPaid + ' paid, ' + (waitN - waitPaid) + ' not paid yet'));
            body.appendChild(h('div', { class: 'spg-agrid' }, [
              sec('Newest website leads', vis, 'last 5'),
              sec('Call-backs & 1:1 requests', mkLeads(4), newLeads ? newLeads + ' new' : 'all handled'),
              sec('Data requests', privacyBox((o.privacy || []).slice(0, 3)), openPriv ? openPriv + ' open' : 'none open'),
              sec('Redeem requests', mkReqs(3), pendRed ? pendRed + ' pending' : 'none pending')]));
          } else if (t === 'webinar') {
            body.appendChild(webinarTop(o));
            var parts = { people: ['Registrations', function () { return sec('Registrations', webinarBox(o.webinar_regs || [], o.webinar_n || 0, o.webinar_key)); }],
              details: ['Webinar details', function () { return sec('Webinar details', detailsBox(o), 'change it, or start the next one'); }],
              link: ['Zoom, reminders, WhatsApp', function () { return sec('Zoom, reminders and WhatsApp', linkBox(o)); }],
              pay: ['Online payment', function () { return sec('Online payment (PhonePe)', ppBox(), 'the UPI QR always works too'); }] };
            var bar = h('div', { class: 'spg-atabs', role: 'tablist' }), hold = h('div');
            var part = function (k) {
              partNow = k; hold.textContent = ''; hold.appendChild(parts[k][1]());
              bar.querySelectorAll('button').forEach(function (b) { b.classList.toggle('on', b.dataset.k === k); b.setAttribute('aria-selected', b.dataset.k === k ? 'true' : 'false'); });
            };
            Object.keys(parts).forEach(function (k) { bar.appendChild(h('button', { type: 'button', role: 'tab', 'data-k': k, text: parts[k][0], onclick: function () { part(k); } })); });
            body.appendChild(bar); body.appendChild(hold);
            part(partNow);
          } else if (t === 'leads') {
            body.appendChild(sec('Website leads', visitorsBox(o.visitors || [], o.visitors_n || 0), 'newest 50 · CSV has all'));
          } else if (t === 'requests') {
            body.appendChild(sec('Call-back & 1:1 requests', mkLeads()));
            body.appendChild(sec('Redeem requests', mkReqs(), 'points stay on hold until you decide'));
          } else if (t === 'members') {
            body.appendChild(sec('New members', approvalsBox(o.pending || []), waitN ? waitPaid + ' paid, ' + (waitN - waitPaid) + ' not paid yet' : 'none waiting'));
            body.appendChild(sec('Renewals and plan changes', upgradesBox(o.upgrades || []), upOpen ? upOpen + ' open' : 'none open'));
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
        var stats = h('div', { class: 'spg-stats' }, cards.map(function (c) {
          return h('button', { type: 'button', class: 'spg-stat' + (c[4] ? ' hot' : ''), onclick: function () { location.hash = '#/admin-' + c[0]; } }, [
            h('span', { class: 'k', text: c[1] }), h('b', { text: c[2] }), h('span', { class: 's', text: c[3] })]);
        }));
        if (!box.isConnected) return; // another page was opened meanwhile
        box.textContent = ''; box.className = 'adm';
        if (tab === 'overview') box.appendChild(stats);
        box.appendChild(body);
        pane(tab);
      }).catch(function (e) {
        if (box.className === 'adm') { alert(e.message); return; }
        box.textContent = '';
        box.appendChild(h('p', { class: 'err', text: e.message }));
        box.appendChild(h('button', { class: 'btn', type: 'button', text: 'Try again', onclick: viewAdmin }));
      });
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
          r.status === 'new' ? h('button', { class: 'btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Done', onclick: function () {
            api('admin/privacy', { id: r.id }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }) : h('span', { class: 'spg-chip done', text: 'done' })]));
      });
      if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No data requests. They come from the form on the privacy page.' }));
      return box;
    }
    /* the Zoom link goes only into the emails of people who are registered or paid */
    /* the webinar itself: title, date, time, length (owner, 21 Dec 2026). It writes the page
       Webinar Details, so the landing page, the messages and the Zoom meeting follow. */
    function detailsBox(o) {
      var wd = o.webinar || {}, st = o.webinar_start ? new Date(o.webinar_start * 1000) : null;
      var ist = st ? new Date(st.getTime() + 19800000).toISOString() : '';
      var f = function (lab, el) { return h('label', { class: 'spg-wdf' }, [lab, el]); };
      var title = h('input', { type: 'text', value: wd.title || '', maxlength: '120' });
      var day = h('input', { type: 'date', value: ist.slice(0, 10) });
      var at = h('input', { type: 'time', value: ist.slice(11, 16) || '11:00' });
      var len = h('select');
      [[60, '1 hour'], [90, '1 hour 30 minutes'], [120, '2 hours'], [150, '2 hours 30 minutes'], [180, '3 hours']].forEach(function (x) {
        len.appendChild(h('option', { value: String(x[0]), text: x[1], selected: (o.webinar_minutes || 120) === x[0] ? 'selected' : null }));
      });
      var where = h('input', { type: 'text', value: wd.where || '' });
      var msg = h('p', { class: 'w', style: 'margin-top:8px' });
      function send(mode, btn) {
        var d = { mode: mode, title: title.value.trim(), date: day.value, time: at.value, minutes: +len.value, where: where.value.trim() };
        if (mode === 'new' && !confirm('Start a new webinar "' + d.title + '"? Registrations start empty for it; the earlier ones stay in the list.')) return;
        btn.disabled = true; msg.textContent = 'Saving…';
        api('admin/webinar-details', d).then(function (r) {
          msg.textContent = (mode === 'new' ? 'New webinar saved ✓' : 'Saved ✓') + (r.moved ? ' ' + r.moved + ' registrations moved with it and keep their reminders.' : '') + ' The website shows it now.';
          setTimeout(viewAdmin, 1600);
        }).catch(function (e) { msg.textContent = e.message; btn.disabled = false; });
      }
      var upd = h('button', { class: 'btn', type: 'button', style: 'min-height:40px;padding:0 16px', text: 'Save changes', onclick: function () { send('update', upd); } });
      var add = h('button', { class: 'btn ghost', type: 'button', style: 'min-height:40px;padding:0 16px', text: '+ Start a new webinar', onclick: function () { send('new', add); } });
      return h('div', null, [
        h('p', { class: 'lede', text: 'Save changes: the same webinar with corrected details - people already registered move with it. Start a new webinar: for the next one, once this one is over.' }),
        h('div', { class: 'spg-memf', style: 'gap:10px;margin-top:10px' }, [f('Title', title)]),
        h('div', { class: 'spg-memf', style: 'gap:10px' }, [f('Date', day), f('Time (India)', at), f('Length', len)]),
        h('div', { class: 'spg-memf', style: 'gap:10px' }, [f('Where (shown on the page)', where)]),
        h('p', { class: 'w', style: 'margin-top:8px', text: 'Fee: ' + (wd.fee ? '\u20B9' + wd.fee : 'free' + (wd.usual ? ' for a limited time (usually \u20B9' + wd.usual + ')' : '')) + '. To change the fee, ask the website team - it is written on several pages.' }),
        h('div', { class: 'spg-memf', style: 'gap:10px;margin-top:12px' }, [upd, add]), msg]);
    }
    function linkBox(o) {
      var st = o.webinar_start ? new Date(o.webinar_start * 1000) : null;
      var fmt = function (d) { return d.toLocaleString('en-IN', { weekday: 'short', day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Kolkata' }); };
      var inp = h('input', { type: 'url', name: 'sp-zoom-link', autocomplete: 'off', placeholder: 'https://us06web.zoom.us/j/...', value: o.webinar_link || '' });
      var msg = h('span', { class: 'w' });
      var save = h('button', { class: 'btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: 'Save', onclick: function () {
        save.disabled = true; msg.textContent = '';
        api('admin/webinar-link', { link: inp.value.trim() }).then(function () { msg.textContent = 'Saved ✓'; save.disabled = false; })
          .catch(function (e) { msg.textContent = e.message; save.disabled = false; });
      } });
      var when = st ? 'Starts ' + fmt(st) + ' IST. Reminders: ' + fmt(new Date(st - 864e5)) + ', ' + fmt(new Date(st - 36e5)) + ' and ' + fmt(new Date(st - 6e5)) + '.'
        : 'Add Date: and Time: on the page Webinar Details to switch the reminders on.';
      /* Zoom: the meeting is made from the page, and everyone joins from her own link */
      var z = o.webinar_zoom || {}, m = z.meeting;
      var zmsg = h('span', { class: 'w' });
      var zbtn = h('button', { class: 'btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: m ? 'Update the Zoom meeting' : 'Create the Zoom meeting', onclick: function () {
        zbtn.disabled = true; zmsg.textContent = 'Talking to Zoom…';
        api('admin/webinar-zoom', {}).then(function () { zmsg.textContent = 'Done ✓'; viewAdmin(); })
          .catch(function (e) { zmsg.textContent = e.message; zbtn.disabled = false; });
      } });
      var zoomLine = !z.ready ? 'Zoom is not connected: add the keys in wp-admin › Zoom Events › Settings.'
        : m ? 'Zoom meeting ' + String(m.id).replace(/(\d{3})(\d{3,4})(\d+)/, '$1 $2 $3') + ' · ' + fmt(new Date(m.start * 1000)) + ' IST · ' + m.minutes + ' min. Start it with the button at the top.'
        : st ? 'No Zoom meeting yet - it is made automatically within 15 minutes, or press the button.' : 'The Zoom meeting is made once the date is on the page.';
      return h('div', null, [
        h('p', { class: 'lede', text: 'Emails and WhatsApp messages go out on registration, when you mark a payment as paid, 24 hours, 1 hour and 10 minutes before - to everyone registered or paid for this webinar. Each person gets their own joining link; it opens 30 minutes before the start, in the browser or the Zoom app.' }),
        h('p', { class: 'w', style: 'margin:6px 0 10px', text: when }),
        h('p', { class: 'w', style: 'margin:0 0 8px', text: zoomLine + (z.ready && !z.sdk ? ' Joining inside the browser needs the Meeting SDK keys too.' : '') }),
        z.ready ? h('div', { class: 'spg-memf', style: 'margin-bottom:14px' }, [zbtn, zmsg]) : null,
        h('p', { class: 'w', style: 'margin:0 0 6px', text: 'Only if you run the meeting outside this account: paste its link here instead.' }),
        h('div', { class: 'spg-memf' }, [inp, save, msg]),
        waBox(o.whatsapp || {})]);
    }
    /* PhonePe Payment Gateway keys (PhonePe Business dashboard > Developer Settings). The secret
       and the webhook password are never sent back; leave them empty to keep the saved ones. */
    function ppBox() {
      var box = h('div', null, [h('p', { class: 'w', text: 'Loading…' })]);
      var f = function (name, ph, secret) { return h('input', { type: 'text', name: 'sp-pp-' + name, autocomplete: 'off', spellcheck: 'false', placeholder: ph, style: secret ? '-webkit-text-security:disc' : null, 'aria-label': ph }); };
      api('admin/phonepe').then(function (c) {
        var id = f('id', 'Client ID'), sec2 = f('sec', c.has_secret ? 'Client Secret (saved - leave empty to keep)' : 'Client Secret', true), ver = f('ver', 'Client Version (usually 1)');
        var wu = f('wu', 'Webhook username'), wp = f('wp', c.has_wh_pass ? 'Webhook password (saved - leave empty to keep)' : 'Webhook password', true);
        var env = h('select', { 'aria-label': 'Mode' }, [h('option', { value: 'prod', text: 'Live (real money)' }), h('option', { value: 'uat', text: 'Test (PhonePe sandbox)' })]);
        id.value = c.client_id || ''; ver.value = c.client_version || '1'; wu.value = c.wh_user || ''; env.value = c.env || 'prod';
        var msg = h('p', { class: 'w', role: 'status', style: 'margin:8px 0 0' });
        var save = h('button', { class: 'btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: 'Save and check', onclick: function () {
          save.disabled = true; msg.textContent = 'Checking with PhonePe…';
          api('admin/phonepe', { client_id: id.value.trim(), client_secret: sec2.value.trim(), client_version: ver.value.trim(), env: env.value, wh_user: wu.value.trim(), wh_pass: wp.value.trim() })
            .then(function (r) { save.disabled = false; sec2.value = ''; wp.value = '';
              msg.textContent = r.error ? r.error : r.ready ? 'Connected ✓ PhonePe accepted the keys (' + (r.env === 'uat' ? 'test mode' : 'live') + '). The webinar page now offers "Pay with PhonePe".' : 'Removed. The webinar page offers only the UPI QR.'; })
            .catch(function (e) { save.disabled = false; msg.textContent = e.message; });
        } });
        box.textContent = '';
        [h('p', { class: 'lede', text: c.ready ? 'PhonePe is connected (' + (c.env === 'uat' ? 'test mode' : 'live') + ', Client ID ' + c.client_id + '). People can pay by UPI, card or net banking and their seat is confirmed automatically.' : 'Not connected yet - the webinar page offers only the UPI QR. Get the keys in the PhonePe Business dashboard › Developer Settings › API Keys and enter them here.' }),
          h('div', { class: 'spg-memf', style: 'flex-wrap:wrap;gap:8px' }, [id, sec2, ver, env]),
          h('p', { class: 'w', style: 'margin:12px 0 6px', text: 'Webhook (recommended): in the PhonePe dashboard › Developer Settings › Webhook, enter this URL and a username and password of your choice, then type the same username and password here. Events: checkout.order.completed and checkout.order.failed.' }),
          h('p', { class: 'w', style: 'margin:0 0 6px;word-break:break-all' }, [h('b', { text: c.webhook })]),
          h('div', { class: 'spg-memf', style: 'flex-wrap:wrap;gap:8px' }, [wu, wp, save]), msg].forEach(function (x) { box.appendChild(x); });
      }).catch(function (e) { box.textContent = e.message; });
      return box;
    }
    /* WhatsApp through piXelmart: the key is checked before it is saved, and is never shown again */
    function waBox(wa) {
      var msg = h('p', { class: 'w', style: 'margin:6px 0 0' });
      var inp = h('input', { type: 'text', name: 'sp-wa-key', autocomplete: 'off', spellcheck: 'false', style: '-webkit-text-security:disc', placeholder: 'pmwa_...', 'aria-label': 'piXelmart WhatsApp key' });
      var run = function (btn, key) {
        btn.disabled = true; msg.textContent = 'Checking…';
        api('admin/whatsapp', { key: key }).then(function (r) {
          btn.disabled = false; inp.value = '';
          msg.textContent = !r.on ? 'Disconnected. Only emails go out now.'
            : 'Connected ✓ ' + (r.phone || '') + ' · ' + r.left + ' messages left today. ' + (r.missing.length ? 'Going by email only: ' + r.missing.join(', ') + '.' : 'All messages are ready.');
        }).catch(function (e) { btn.disabled = false; msg.textContent = e.message; });
      };
      var btn = function (text, key) { var b = h('button', { class: 'btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: text, onclick: function () { run(b, key()); } }); return b; };
      return h('div', { style: 'margin-top:14px' }, [
        h('p', { class: 'w', style: 'margin:0 0 6px', text: wa.tail ? 'WhatsApp is connected through piXelmart: ' + (wa.phone || '') + ' (key ending ' + wa.tail + ').' : 'WhatsApp: paste the API key from piXelmart here. Their team makes it in wp-admin › Settings › WhatsApp leads › Client websites.' }),
        wa.err ? h('p', { class: 'w', style: 'margin:0 0 6px', text: 'Last WhatsApp problem: ' + wa.err.msg }) : null,
        h('div', { class: 'spg-memf' }, [inp, btn('Save', function () { return inp.value.trim() || 'empty'; }), wa.tail ? btn('Check', function () { return 'check'; }) : null, wa.tail ? btn('Disconnect', function () { return ''; }) : null]),
        msg]);
    }
    /* her answers in the webinar's second form */
    function aboutBox(a) {
      if (!a) return null;
      var rows = [['Age group', a.age], ['Gender', a.gender], ['Marital status', a.marital], ['Children', a.children], ['Wants to work on', (a.topics || []).join(', ')], ['Going on for', a.since],
        ['Coached before', a.coached], ['About them', a.about], ['Wants to change', a.change], ['Question for you', a.question]];
      return h('details', { style: 'margin-top:6px' }, [h('summary', { class: 'w', style: 'cursor:pointer;font-weight:700', text: 'Their answers (confidential)' })].concat(
        rows.filter(function (x) { return x[1]; }).map(function (x) { return h('p', { class: 'w' }, [h('b', { text: x[0] + ': ' }), document.createTextNode(String(x[1]))]); })));
    }
    /* webinar registrations from /webinar/: check UPI payments, mark them paid */
    function webinarTop(o) {
      var wd = o.webinar || {}, z = (o.webinar_zoom || {}).meeting, now = (o.webinar_regs || []).filter(function (r) { return r.webinar === o.webinar_key; });
      var good = now.filter(function (r) { return r.status === 'registered' || r.status === 'paid'; });
      var n = function (k, v) { return h('div', null, [h('b', { text: String(v) }), h('span', { text: k })]); };
      var msg = h('p', { class: 'w', role: 'status' });
      var go = z && o.webinar_start && Date.now() / 1000 < o.webinar_start + (o.webinar_minutes + 60) * 60 ? h('button', { class: 'btn', type: 'button', text: 'Start webinar on Zoom', onclick: function () {
        var w = window.open('', '_blank'); // inside the click, or the browser blocks it
        go.disabled = true; msg.textContent = 'Opening Zoom…';
        api('admin/zoom/do', { action: 'start', id: z.id }).then(function (r) {
          if (w) { w.opener = null; w.location.replace(r.start_url); } else location.href = r.start_url;
          msg.textContent = 'Zoom is opening in a new tab. Press "Open Zoom Meetings" there.';
        }).catch(function (e) { if (w) w.close(); msg.textContent = e.message; }).then(function () { go.disabled = false; });
      } }) : null;
      return h('section', { class: 'spg-acard adm-top' }, [h('p', { class: 'eyebrow', text: 'Current webinar' }), h('p', { class: 't', text: wd.title || 'No webinar yet' }),
        h('p', { class: 'w', text: [wd.date, wd.time, wd.duration, wd.fee ? '\u20B9' + wd.fee : 'free'].filter(Boolean).join(' · ') }),
        h('div', { class: 'adm-n' }, [n('registered', good.length), n('profiles filled', good.filter(function (r) { return r.about; }).length),
          n('payments to check', now.filter(function (r) { return r.status === 'payment_sent'; }).length), n('opened their link', good.filter(function (r) { return r.opened; }).length)]),
        h('div', { class: 'spg-memf' }, [go, h('a', { class: 'btn', href: '#/live', text: 'Camera check' }), h('a', { class: 'btn', href: MAIN + '/webinar/', target: '_blank', rel: 'noopener', text: 'See the webinar page' })]), msg]);
    }
    function webinarBox(all, total, key) {
      var q = h('input', { type: 'search', placeholder: 'Search by name, number, email or city', 'aria-label': 'Search registrations' }), out = h('div');
      var csv = webinarList([], total).lastChild;
      function paint() {
        var t = q.value.trim().toLowerCase();
        var list = all.filter(function (r) { return !t || [r.first, r.last, r.phone, r.email, r.city, r.id].join(' ').toLowerCase().indexOf(t) > -1; });
        var now = list.filter(function (r) { return r.webinar === key; }), old = list.filter(function (r) { return r.webinar !== key; });
        out.textContent = '';
        out.appendChild(now.length || !t ? webinarList(now, total).firstChild : h('p', { class: 'lede', style: 'padding:10px 0', text: 'Nobody found.' }));
        if (old.length) out.appendChild(h('details', { class: 'adm-old', open: !!t }, [h('summary', { text: 'Earlier webinars (' + old.length + ')' }), webinarList(old, total).firstChild]));
      }
      q.addEventListener('input', paint);
      paint();
      return h('div', null, [all.length > 5 ? q : null, out, csv]);
    }
    function removeBtn(r) {
      return h('button', { class: 'btn no', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Remove', onclick: function () {
        var on = r.status !== 'rejected';
        if (confirm('Remove ' + r.first + ' (' + r.id + ') for good? This cannot be undone.' + (on ? '\n\nTheir joining link and webinar login stop working, and their profile is deleted. They get no message about it.' : '')
          + (r.status === 'paid' || r.status === 'payment_sent' ? '\n\nThey have paid or sent a payment reference (' + (r.utr || 'none') + '). Note it down first if you owe a refund.' : '')
          + '\n\nThe same number and email can register again.')) api('admin/webinar', { id: r.id, action: 'remove', from: r.status }).then(viewAdmin).catch(function (e) { alert(e.message); });
      } });
    }
    function webinarList(list, total) {
      var names = { registered: 'Registered', unpaid: 'Not paid', payment_sent: 'Check payment', paid: 'Paid', rejected: 'Rejected' };
      var box = h('div', { class: 'spg-list' });
      list.forEach(function (r) {
        var wa = 'https://wa.me/' + String(r.phone || '').replace(/\D/g, '');
        var acts = r.status === 'payment_sent' || r.status === 'unpaid' ? h('span', null, [
          h('button', { class: 'btn', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Mark paid', onclick: function () {
            if (confirm('Mark ' + r.first + ' as paid? They get the confirmation by email and WhatsApp.')) api('admin/webinar', { id: r.id, action: 'paid' }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }), ' ',
          h('button', { class: 'btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Reject', onclick: function () {
            if (confirm('Reject this payment?')) api('admin/webinar', { id: r.id, action: 'reject' }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }), ' ', removeBtn(r)])
          : r.status === 'rejected' ? h('span', null, [
            h('button', { class: 'btn', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Register again', onclick: function () {
              if (confirm('Let ' + r.first + ' in again? The confirmation goes out on WhatsApp and by email, and logging in works again.')) api('admin/webinar', { id: r.id, action: 'restore' }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }), ' ',
  removeBtn(r)])
          : removeBtn(r);
        var pic = r.avatar ? h('img', { class: 'spg-wpic', alt: '', width: '44', height: '44', loading: 'lazy', src: r.avatar === 'photo' ? null : MAIN + '/webinar/img/av-' + r.avatar + '.webp' }) : null;
        if (r.avatar === 'photo') api('admin/webinar-picture?id=' + encodeURIComponent(r.id)).then(function (x) { if (x.photo) pic.src = x.photo; }).catch(function () {});
        box.appendChild(h('div', { class: 'spg-li' }, [pic, h('div', { style: pic ? 'flex:1' : null }, [
          h('p', null, [h('span', { class: 'spg-chip ' + (r.status === 'paid' || r.status === 'registered' ? 'done' : 'pending'), text: names[r.status] || r.status }), ' ', h('b', { text: r.first + ' ' + r.last }),
            ' · ', h('a', { href: wa, target: '_blank', rel: 'noopener', style: 'color:inherit', text: r.phone })]),
          h('p', { class: 'w', text: [r.id, r.email, r.city, r.occupation, r.age && !(r.about && r.about.age) ? 'age ' + r.age : '', r.challenge ? 'biggest challenge: ' + r.challenge : '', r.status !== 'registered' && r.fee ? '\u20B9' + r.fee : 'free', r.utr ? (/^phonepe/.test(r.via || '') ? 'paid by PhonePe, ref ' : 'UPI ref ') + r.utr : '', r.source ? 'from ' + r.source : '', when(r.at), r.opened ? 'opened their joining link ' + when(r.opened) : ''].filter(Boolean).join(' · ') }),
          r.concern ? h('p', { class: 'w', html: '<b>Confidential:</b> ' }, [document.createTextNode(r.concern)]) : null,
          aboutBox(r.about)]), acts]));
      });
      if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No registrations yet. The page is shashipallava.com/webinar/' }));
      var dl = h('button', { class: 'btn', type: 'button', style: 'min-height:38px;padding:0 14px;margin-top:10px', text: 'Download all ' + total + ' as CSV', onclick: function () {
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
          h('a', { class: 'btn ghost', href: wa, target: '_blank', rel: 'noopener', style: 'min-height:36px;padding:0 12px', text: 'WhatsApp' })]));
      });
      if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'No website leads yet. The form opens for visitors after 25 seconds or half-way down a page.' }));
      var dl = h('button', { class: 'btn', type: 'button', style: 'min-height:38px;padding:0 14px;margin-top:10px', text: 'Download all ' + total + ' as CSV', onclick: function () {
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
      var save = h('button', { class: 'btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: 'Save', onclick: function () {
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
      var save = h('button', { class: 'btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: 'Save & send test email', onclick: function () {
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
    /* new accounts: check the money has arrived, then Confirm = payment, membership and portal in one; decline = email */
    function approvalsBox(list) {
      var box = h('div', { class: 'spg-list' });
      list.forEach(function (u) {
        var wa = 'https://wa.me/' + String(u.phone || '').replace(/\D/g, '');
        var q = u.request, paid = q && q.status === 'payment_sent';
        var until = h('input', { type: 'date', title: 'Membership ends (empty = no end date)' });
        function act(a) {
          if (a === 'reject' && !confirm('Decline ' + u.name + '? She gets a polite email.')) return;
          if (a === 'approve' && !confirm((paid ? 'Has \u20B9' + Number(q.amount).toLocaleString('en-IN') + ' arrived (ref ' + q.utr + ')?' : u.name + ' has NOT sent a payment reference. Confirm only if you have the money.')
            + '\n\nThis opens ' + q.label + ' for ' + u.name + (until.value ? ' until ' + until.value : ' with no end date') + '.')) return;
          api('admin/approve', { uid: u.uid, action: a, until: until.value }).then(viewAdmin).catch(function (e) { alert(e.message); });
        }
        box.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [
          h('p', null, [h('b', { text: u.name }), ' · ', h('a', { href: wa, target: '_blank', rel: 'noopener', style: 'color:inherit', text: u.phone })]),
          h('p', null, [h('span', { class: 'spg-chip ' + (paid ? 'pending' : ''), text: paid ? 'Check payment' : 'Not paid yet' }),
            q ? ' ' + q.label + ' · \u20B9' + Number(q.amount).toLocaleString('en-IN') + (q.mode === 'bank' ? ' · bank transfer - send her the details' : '') + (q.utr ? ' · ref ' + q.utr : '') : ' no membership chosen']),
          h('p', { class: 'w', text: [u.email, u.occupation, 'asked ' + when(u.at)].filter(Boolean).join(' · ') }),
          u.concern ? h('p', { class: 'w', html: '<b>Confidential:</b> ' }, [document.createTextNode(u.concern)]) : null]),
          h('div', { class: 'spg-memf' }, [q ? until : null,
            q ? h('button', { class: 'btn' + (paid ? '' : ' ghost'), type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Confirm', onclick: function () { act('approve'); } }) : null,
            h('button', { class: 'btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Decline', onclick: function () { act('reject'); } })])]));
      });
      if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'Nobody is waiting. New members appear here, and you get an email for each.' }));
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
          h('button', { class: 'btn', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Mark paid', onclick: function () {
            if (confirm('Switch on ' + r.label + ' for ' + r.name + (until.value ? ' until ' + until.value : ' with no end date') + '?'))
              api('admin/upgrade', { id: r.id, action: 'paid', until: until.value }).then(viewAdmin).catch(function (e) { alert(e.message); }); } }),
          h('button', { class: 'btn ghost', type: 'button', style: 'min-height:36px;padding:0 12px', text: 'Close', onclick: function () {
            if (confirm('Close this request without switching the plan on?')) api('admin/upgrade', { id: r.id, action: 'reject' }).then(viewAdmin).catch(function (e) { alert(e.message); }); } })])
          : h('span', { class: 'spg-chip ' + (r.status === 'paid' ? 'done' : 'pending'), text: names[r.status] || r.status });
        box.appendChild(h('div', { class: 'spg-li' }, [h('div', null, [
          h('p', null, [h('span', { class: 'spg-chip ' + (r.status === 'payment_sent' ? 'pending' : r.status === 'paid' ? 'done' : ''), text: names[r.status] || r.status }), ' ', h('b', { text: r.name }), ' · ' + r.label + ' · \u20B9' + Number(r.amount).toLocaleString('en-IN')]),
          h('p', { class: 'w' }, [r.id + ' · ' + (r.mode === 'bank' ? 'bank transfer - send her the details' : 'UPI') + (r.utr ? ' · ref ' + r.utr : '') + ' · ' + when(r.at) + ' · ',
            h('a', { href: wa, target: '_blank', rel: 'noopener', style: 'color:inherit', text: r.phone })])]), acts]));
      });
      if (!list.length) box.appendChild(h('p', { class: 'lede', style: 'padding:10px 0', text: 'None yet. Members change or renew their plan in the portal.' }));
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
        var save = h('button', { class: 'btn', type: 'button', style: 'min-height:38px;padding:0 14px', text: 'Save', onclick: function () {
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
    return viewAdmin();
  };
})();
