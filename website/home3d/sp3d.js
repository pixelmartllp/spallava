/* Shashi Pallava - 3D layer for the homepage (1 Jan 2027).
   Loaded by one <script src="/sp3d/sp3d.js" defer> at the end of page 4.
   Kept outside the post content on purpose: WordPress escapes & and < inside
   page content, which has killed inline scripts on this page before.
   Preview gate: ?3d=1 turns it on for this browser, ?3d=0 turns it off.
   Set LIVE = true to show it to every visitor. */
(function () {
  var LIVE = false;
  var q = location.search, ls = window.localStorage;
  try {
    if (/[?&]3d=1/.test(q)) ls.setItem('sp3d', '1');
    if (/[?&]3d=0/.test(q)) ls.removeItem('sp3d');
  } catch (e) {}
  var on = LIVE;
  try { on = on || ls.getItem('sp3d') === '1'; } catch (e) {}
  if (!on) return;

  var root = document.documentElement;
  root.classList.add('sp3d');
  var base = '/sp3d/', ver = "?v=9";
  var css = document.createElement('link');
  css.rel = 'stylesheet'; css.href = base + 'sp3d.css' + ver;
  document.head.appendChild(css);

  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = window.matchMedia && matchMedia('(hover: hover) and (pointer: fine)').matches;

  /* ---- CSS 3D tilt on cards and the portrait (desktop pointer only) ---- */
  if (fine && !reduce) {
    var sel = '.card, .pcard, .hero-ph';
    document.addEventListener('pointermove', function (ev) {
      var el = ev.target.closest ? ev.target.closest(sel) : null;
      if (!el) return;
      var r = el.getBoundingClientRect();
      var x = (ev.clientX - r.left) / r.width - 0.5;
      var y = (ev.clientY - r.top) / r.height - 0.5;
      var k = el.classList.contains('hero-ph') ? 14 : 9;
      el.style.setProperty('--rx', (-y * k).toFixed(2) + 'deg');
      el.style.setProperty('--ry', (x * k).toFixed(2) + 'deg');
      el.style.setProperty('--mx', ((x + 0.5) * 100).toFixed(1) + '%');
      el.style.setProperty('--my', ((y + 0.5) * 100).toFixed(1) + '%');
      el.classList.add('sp3d-t');
    }, { passive: true });
    document.addEventListener('pointerout', function (ev) {
      var el = ev.target.closest ? ev.target.closest(sel) : null;
      if (!el || (ev.relatedTarget && el.contains(ev.relatedTarget))) return;
      el.style.setProperty('--rx', '0deg'); el.style.setProperty('--ry', '0deg');
      el.classList.remove('sp3d-t');
    }, { passive: true });
  }

})();
