/* The profile card above "About You" (landing) and "About me" (My Webinar): her picture -
 * a ready-made avatar or her own photo - and how much of the profile is filled in.
 * Owner, 21 Dec 2026. A photo is made small here, in the browser; only that small copy is
 * sent, and it is shown only to her and in Admin.
 */
(function () {
  'use strict';
  var AV = [['w1', 'Woman with long hair'], ['w2', 'Woman in a saree'], ['w3', 'Woman with glasses'], ['m1', 'Man in a kurta'], ['m2', 'Man in a turban'], ['m3', 'Man with glasses']];
  var PARTS = ['age', 'gender', 'marital', 'city', 'occupation', 'about', 'topics', 'concern'];
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text) e.textContent = text; return e; }
  function src(p) { return p.avatar === 'photo' ? p.photo : p.avatar ? '/webinar/img/av-' + p.avatar + '.webp' : ''; }
  /* her picture, or her first letter until there is one */
  function face(p, cls) {
    var f = el('span', 'face' + (cls ? ' ' + cls : '')), s = src(p);
    if (s) { var i = el('img'); i.src = s; i.alt = ''; f.appendChild(i); } else { f.textContent = (p.first || '?').charAt(0).toUpperCase(); }
    return f;
  }
  /* name, number and email came with the registration: 3 parts of 12 are done already */
  function pct(have, pic) {
    var n = 3 + (pic ? 1 : 0);
    PARTS.forEach(function (k) { var v = have[k]; if (Array.isArray(v) ? v.length : String(v || '').trim()) n++; });
    return Math.round(n * 100 / (PARTS.length + 4));
  }
  function meter(n) {
    var m = el('div', 'meter'), i = el('i'); m.appendChild(i); m.setAttribute('role', 'progressbar'); m.setAttribute('aria-label', 'Profile complete'); m.setAttribute('aria-valuemin', '0'); m.setAttribute('aria-valuemax', '100');
    m.set = function (v) { i.style.width = v + '%'; m.setAttribute('aria-valuenow', v); }; m.set(n); return m;
  }
  function small(file) {
    return new Promise(function (ok, no) {
      var u = URL.createObjectURL(file), im = new Image();
      im.onload = function () {
        var s = Math.min(im.naturalWidth, im.naturalHeight), c = document.createElement('canvas'), z = Math.min(320, s); c.width = c.height = z;
        c.getContext('2d').drawImage(im, (im.naturalWidth - s) / 2, (im.naturalHeight - s) / 3, s, s, 0, 0, z, z);
        URL.revokeObjectURL(u); ok(c.toDataURL('image/jpeg', 0.82));
      };
      im.onerror = function () { URL.revokeObjectURL(u); no(new Error('This photo could not be opened. Please try another one, or choose an avatar.')); };
      im.src = u;
    });
  }
  /* p: {id, key, first, name, avatar, photo}; changed(p) when the picture is saved */
  function mount(form, p, changed) {
    var card = el('div', 'prof'), top = el('div', 'prof-top'), slot = el('span'), side = el('div', 'prof-side'), say = el('p', 'prof-pct'), bar = meter(0);
    var row = el('div', 'prof-av'), msg = el('p', 'msg'), chosen = !!p.avatar, turn = 0;
    row.setAttribute('role', 'group'); row.setAttribute('aria-label', 'Choose your picture'); msg.setAttribute('role', 'alert'); say.setAttribute('aria-live', 'polite');
    side.appendChild(el('b', '', p.name || p.first)); side.appendChild(say); side.appendChild(bar); top.appendChild(slot); top.appendChild(side);
    var up = el('label', 'prof-up'), file = el('input'); file.type = 'file'; file.accept = 'image/*'; file.setAttribute('aria-label', 'Add your own photo');
    up.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/></svg><span>My photo</span>'; up.appendChild(file); row.appendChild(up);
    var btns = AV.map(function (a) {
      var b = el('button'), i = el('img'); b.type = 'button'; b.setAttribute('aria-label', a[1]); i.src = '/webinar/img/av-' + a[0] + '.webp'; i.alt = ''; i.width = i.height = 48; b.appendChild(i);
      b.onclick = function () { chosen = true; save({ avatar: a[0] }); }; b.dataset.a = a[0]; row.appendChild(b); return b;
    });
    card.appendChild(top); card.appendChild(row); card.appendChild(el('p', 'small', 'Choose an avatar or add your photo, if you like. Only you and Shashi see it.')); card.appendChild(msg);
    form.parentNode.insertBefore(card, form);
    function paint() {
      slot.textContent = ''; slot.appendChild(face(p, 'big'));
      btns.forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.a === p.avatar)); }); up.classList.toggle('on', p.avatar === 'photo');
      count();
    }
    function count() {
      var have = { topics: [] };
      PARTS.forEach(function (k) { if (k !== 'topics' && form.elements[k]) have[k] = form.elements[k].value; });
      have.topics = [].slice.call(form.querySelectorAll('.chips input:checked'));
      var n = pct(have, p.avatar); bar.set(n);
      say.textContent = n >= 100 ? 'Your profile is complete. Send it to Shashi.' : 'Your profile is ' + n + '% complete';
    }
    function save(what) {
      var mine = ++turn, was = { avatar: p.avatar, photo: p.photo };
      msg.textContent = ''; p.avatar = what.photo ? 'photo' : what.avatar; p.photo = what.photo || ''; paint();
      return fetch('/wp-json/sp/v1/webinar/picture', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ id: p.id, key: p.key }, what)) })
        .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.message || 'The picture was not saved. Please try again.'); }); })
        .then(function () { if (mine === turn && changed) changed(p); })
        .catch(function (x) { if (mine !== turn) return; p.avatar = was.avatar; p.photo = was.photo; paint(); msg.textContent = x.message; });
    }
    file.onchange = function () {
      var f = file.files[0]; file.value = ''; if (!f) return;
      small(f).then(function (d) { chosen = true; return save({ photo: d }); }).catch(function (x) { msg.textContent = x.message; });
    };
    form.addEventListener('input', count);
    form.addEventListener('change', function (e) {
      // an avatar is there from the start: it follows the gender until she chooses one herself
      if (e.target.name === 'gender' && !chosen) { var a = { Woman: 'w1', Man: 'm1' }[e.target.value]; if (a && a !== p.avatar) save({ avatar: a }); }
      count();
    });
    paint();
  }
  window.SPProfile = { mount: mount, face: face, pct: pct, meter: meter };
})();
