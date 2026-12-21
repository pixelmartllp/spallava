/* The Zoom workspace: Member Portal > Live Classes, admins only (loaded by portal.js).
 *
 * Meetings run in the Zoom app; this page starts, schedules and lists them
 * (/sp/v1/admin/zoom) and checks the camera. The camera check runs in the
 * browser only - no picture or sound leaves the computer. Pan, tilt and zoom
 * appear only when the camera offers them to the browser (Chrome and Edge).
 */
(function () {
  'use strict';
  window.SPZoom = function (box, h, ic, api, card) {
    var D = null, cam = { v: null, a: null, ctx: null, tick: 0 };
    var msg = h('p', { class: 'msg', role: 'status' });
    function say(t, good) { msg.className = good ? 'msg good' : 'msg'; msg.textContent = t || ''; if (t) msg.scrollIntoView({ block: 'center' }); }
    function when(ts) { return new Date(ts * 1000).toLocaleString('en-IN', { weekday: 'short', day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit', timeZone: 'Asia/Kolkata' }) + ' IST'; }
    function mins(m) { return m < 60 || m % 30 ? m + ' minutes' : m / 60 + (m === 60 ? ' hour' : ' hours'); }

    /* open the window inside the click, or the browser blocks it; the host link arrives a moment later */
    function host(btn, body) {
      var w = window.open('', '_blank');
      if (w) w.document.write('<title>Opening Zoom</title><p style="font:16px sans-serif;padding:24px">Opening Zoom…</p>');
      btn.disabled = true; say('');
      stopCam(); // Zoom needs the camera free
      return api('admin/zoom/do', body).then(function (r) {
        if (w) { w.opener = null; w.location.replace(r.start_url); } else location.href = r.start_url;
        say('Zoom is opening in a new tab. Press "Open Zoom Meetings" there.', true);
        if (body.action === 'now') load();
      }).catch(function (x) { if (w) w.close(); say(x.message); }).then(function () { btn.disabled = false; });
    }
    function startBtn(id, text) { return h('button', { class: 'btn', type: 'button', onclick: function () { host(this, { action: 'start', id: id }); } }, [ic('video'), text]); }

    function webinar() {
      var w = D.webinar;
      if (!w) return card('Webinar', null, [h('p', { class: 'sub', text: 'No upcoming webinar. Add one on the main site: Play & Grow, Admin, Webinar.' })], 'gold');
      return card(null, null, [h('span', { class: 'eyebrow', text: 'Webinar' }), h('div', { class: 'zw-t', text: w.title }),
        h('p', { class: 'sub', text: when(w.start) + ' · ' + mins(w.minutes) + ' · ' + w.people + ' registered' }),
        h('div', { class: 'row' }, [w.id ? startBtn(w.id, 'Start webinar') : null,
          h('a', { class: 'btn ghost', href: 'https://shashipallava.com/#admin-webinar', target: '_blank', rel: 'noopener', text: 'Registrations' })]),
        h('p', { class: 'sub', style: 'margin-top:10px', text: w.id ? 'You enter as host. Start 10 to 15 minutes early; people join from their own links.' : 'This webinar has no Zoom meeting yet. Create it under Registrations.' })], 'gold');
    }
    function meeting(m) {
      var copy = h('button', { class: 'btn ghost', type: 'button', text: 'Copy link', onclick: function () {
        navigator.clipboard.writeText(m.join_url).then(function () { copy.textContent = 'Copied'; setTimeout(function () { copy.textContent = 'Copy link'; }, 1600); }, function () { window.prompt('Joining link', m.join_url); });
      } });
      var text = m.topic + '\n' + (m.now ? '' : when(m.start) + '\n') + 'Join on Zoom: ' + m.join_url;
      return h('div', { class: 'zw-m' }, [h('div', { class: 't' }, [h('b', { text: m.topic }), h('span', { text: m.now ? 'Started ' + when(m.start) : when(m.start) + ' · ' + mins(m.minutes) })]),
        h('div', { class: 'row' }, [startBtn(m.id, m.now ? 'Open again' : 'Start'), copy,
          h('a', { class: 'btn ghost', href: 'https://wa.me/?text=' + encodeURIComponent(text), target: '_blank', rel: 'noopener', text: 'Share on WhatsApp' }),
          h('button', { class: 'btn ghost', type: 'button', text: 'Cancel', onclick: function () {
            if (!window.confirm('Cancel "' + m.topic + '"?')) return;
            say('');
            api('admin/zoom/do', { action: 'cancel', id: m.id }).then(load, function (x) { say(x.message); });
          } })])]);
    }
    function quick() {
      var topic = h('input', { type: 'text', maxlength: 150, placeholder: 'e.g. 1:1 session' });
      return card('Meet now', 'A new meeting, straight away. People wait until you let them in.', [h('div', { class: 'form' }, [h('label', null, ['Name (optional)', topic]),
        h('button', { class: 'btn', type: 'button', onclick: function () { host(this, { action: 'now', topic: topic.value }); } }, [ic('video'), 'Start a new meeting'])])]);
    }
    function schedule() {
      var topic = h('input', { type: 'text', maxlength: 150, required: true, placeholder: 'e.g. Group class' }), at = h('input', { type: 'datetime-local', required: true });
      var len = h('select', null, [30, 45, 60, 90, 120, 180].map(function (m) { return h('option', { value: m, selected: m === 60, text: mins(m) }); }));
      var go = h('button', { class: 'btn', type: 'submit', text: 'Schedule' });
      var f = h('form', { class: 'form' }, [h('label', null, ['Name', topic]), h('label', null, ['Date and time (IST)', at]), h('label', null, ['Length', len]), go]);
      f.addEventListener('submit', function (e) {
        e.preventDefault(); go.disabled = true; say('');
        api('admin/zoom/do', { action: 'schedule', topic: topic.value, start: at.value.slice(0, 16), minutes: +len.value }).then(load).then(function () {
          say('Scheduled. Copy the link from the list and send it.', true);
        }).catch(function (x) { say(x.message); }).then(function () { go.disabled = false; });
      });
      return card('Schedule a meeting', null, [f]);
    }

    /* ---- camera check ---- */
    var video = h('video', { autoplay: true, playsinline: true, class: 'flip', hidden: true }), hint = h('span', { text: 'Your camera is off.' });
    var pick = h('select', { 'aria-label': 'Camera' }), pickL = h('label', { hidden: true }, ['Camera', pick]), ptz = h('div', { class: 'zw-ptz' }), note = h('p', { class: 'sub', style: 'margin-top:10px' });
    var level = h('i', { style: 'width:0' }), mic = h('div', { class: 'zw-mic', hidden: true, style: 'margin-top:12px' }, [h('p', { class: 'sub', text: 'Microphone: speak, and the bar should move.' }), h('div', { class: 'bar' }, [level])]);
    var onoff = h('button', { class: 'btn', type: 'button', text: 'Check my camera', onclick: function () { if (cam.v) stopCam(); else openCam(''); } });
    pick.addEventListener('change', function () { openCam(pick.value); });
    video.muted = true;

    function stopCam() {
      [cam.v, cam.a].forEach(function (s) { if (s) s.getTracks().forEach(function (t) { t.stop(); }); });
      if (cam.ctx) cam.ctx.close();
      clearInterval(cam.tick);
      cam = { v: null, a: null, ctx: null, tick: 0 };
      video.srcObject = null; video.hidden = true; hint.hidden = false; hint.textContent = 'Your camera is off.';
      pickL.hidden = true; mic.hidden = true; ptz.textContent = ''; note.textContent = ''; onoff.textContent = 'Check my camera';
    }
    function openCam(id) {
      if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) { hint.textContent = 'This browser cannot show the camera. Please use Chrome or Edge.'; return; }
      stopCam(); hint.textContent = 'Press Allow when the browser asks.'; onoff.disabled = true;
      var want = { width: { ideal: 1280 }, height: { ideal: 720 }, pan: true, tilt: true, zoom: true };
      if (id) want.deviceId = { exact: id };
      return navigator.mediaDevices.getUserMedia({ video: want }).then(function (s) {
        cam.v = s;
        if (!video.isConnected) { stopCam(); return; } // she left while the browser was asking
        return navigator.mediaDevices.enumerateDevices().then(function (all) {
          var list = all.filter(function (d) { return d.kind === 'videoinput'; }), track = s.getVideoTracks()[0], cur = track.getSettings().deviceId;
          var pixy = list.filter(function (d) { return /pixy|emeet/i.test(d.label); })[0];
          if (!id && pixy && pixy.deviceId !== cur) return openCam(pixy.deviceId); // the PIXY first, when it is plugged in
          pick.textContent = '';
          list.forEach(function (d, i) { pick.appendChild(h('option', { value: d.deviceId, selected: d.deviceId === cur, text: d.label || 'Camera ' + (i + 1) })); });
          pickL.hidden = false; video.hidden = false; hint.hidden = true; video.srcObject = s; onoff.textContent = 'Turn the camera off';
          controls(track, /pixy|emeet/i.test(track.label));
          cam.tick = setInterval(function () { if (!video.isConnected) stopCam(); }, 1000); // she went to another page
          return sound();
        });
      }).catch(function (x) {
        stopCam();
        hint.textContent = x.name === 'NotAllowedError' ? 'The browser is not allowed to use the camera. Press the camera icon in the address bar and choose Allow.'
          : x.name === 'NotFoundError' || x.name === 'OverconstrainedError' ? 'No camera found. Plug it in and try again.'
          : x.name === 'NotReadableError' ? 'Another app is using the camera. Close Zoom or EMEET Studio and try again.' : 'The camera could not open: ' + x.message;
      }).then(function () { onoff.disabled = false; });
    }
    function controls(track, pixy) {
      var cap = track.getCapabilities ? track.getCapabilities() : {}, now = track.getSettings(), some = false;
      [['pan', 'Left / right'], ['tilt', 'Up / down'], ['zoom', 'Zoom']].forEach(function (k) {
        var c = cap[k[0]];
        if (!c || typeof c.max !== 'number' || c.max <= c.min) return;
        some = true;
        var r = h('input', { type: 'range', min: c.min, max: c.max, step: c.step || 'any', value: now[k[0]] });
        r.addEventListener('input', function () { var o = {}; o[k[0]] = +r.value; track.applyConstraints({ advanced: [o] }).catch(function () {}); });
        ptz.appendChild(h('label', null, [k[1], r]));
      });
      note.textContent = some ? 'Point the camera here, then start Zoom.'
        : pixy ? 'This browser cannot move the PIXY. Use its hand gesture, or EMEET Studio.' : '';
    }
    function sound() {
      return navigator.mediaDevices.getUserMedia({ audio: true }).then(function (s) {
        if (!cam.v) { s.getTracks().forEach(function (t) { t.stop(); }); return; }
        cam.a = s; cam.ctx = new (window.AudioContext || window.webkitAudioContext)();
        var an = cam.ctx.createAnalyser(), buf = new Uint8Array(512), me = cam.ctx;
        an.fftSize = 512; me.createMediaStreamSource(s).connect(an); mic.hidden = false;
        (function draw() {
          if (cam.ctx !== me) return;
          an.getByteTimeDomainData(buf);
          var p = 0; for (var i = 0; i < buf.length; i++) p = Math.max(p, Math.abs(buf[i] - 128));
          level.style.width = Math.min(100, p * 1.6) + '%';
          setTimeout(draw, 100);
        })();
      }).catch(function () { /* the picture is enough; no microphone, no bar */ });
    }
    var camera = card('Camera check', 'Only you see this. It turns off by itself when you start a meeting here.', [h('div', { class: 'zw-cam' }, [hint, video]), ptz, note, mic,
      h('div', { class: 'form' }, [pickL, onoff]),
      h('details', null, [h('summary', { text: 'Using the EMEET PIXY in Zoom' }), h('ol', null, [
        h('li', { text: 'Plug the PIXY into the computer.' }),
        h('li', { text: 'In the Zoom app: Settings, Video, Camera, choose EMEET PIXY.' }),
        h('li', { text: 'Raise your open palm to the camera to turn face tracking on or off.' }),
        h('li', { text: 'EMEET Studio is only for extra settings. It does not need to be open.' })])])]);

    function draw() {
      box.textContent = ''; box.className = 'zw';
      if (!D.ready) box.appendChild(h('div', { class: 'zw-warn', text: 'Zoom is not connected. Add the keys in wp-admin, Zoom Events, Settings.' }));
      if (D.plan === 'free') box.appendChild(h('div', { class: 'zw-warn' }, [h('b', { text: 'Zoom is on the free plan: ' }), 'meetings are cut at 40 minutes. ' + (D.webinar && D.webinar.minutes > 40 ? 'The webinar is ' + mins(D.webinar.minutes) + ' long, so upgrade to Zoom Pro before it. ' : ''),
        h('a', { href: 'https://zoom.us/pricing', target: '_blank', rel: 'noopener', text: 'See Zoom plans' })]));
      box.appendChild(msg);
      box.appendChild(h('div', { class: 'grid g2' }, [h('div', { class: 'grid', style: 'align-content:start' }, [webinar(),
        card('Your meetings', D.meetings.length ? null : 'Meetings you start or schedule here are listed with their joining link.', D.meetings.map(meeting)), camera]),
        h('div', { class: 'grid', style: 'align-content:start' }, [quick(), schedule()])]));
      if (cam.v) video.play().catch(function () {}); // moving the element pauses it
    }
    function load() { return api('admin/zoom').then(function (d) { D = d; draw(); }).catch(function (x) { if (D) say(x.message); else { box.textContent = ''; box.appendChild(h('p', { class: 'msg', text: x.message })); } }); }
    return load();
  };
})();
