/* /webinar/ masterclass landing: theme switch, header, sticky bar, accordions, P.E.A.C.E.,
 * photo gallery with lightbox, video gallery with modal. Registration, cart, payment and the
 * countdown stay in webinar.js.
 *
 * To add photos or videos, edit GALLERY or VIDEOS below and upload the files to /webinar/img/
 * or /webinar/vid/. Only real photographs and real videos: no stock or AI image presented as a
 * past Shashi Pallava event.
 *   video: { title, text, poster, src (self-hosted mp4) } or { title, text, poster, youtube: 'VIDEO_ID' }
 */
(function () {
  'use strict';
  var GALLERY = [
    { s: 'g-purple-400.webp', l: 'g-purple-900.webp', c: 'Shashi Pallava' },
    { s: 'g-mic-400.webp', l: 'g-mic-900.webp', c: 'Shashi Pallava speaking' },
    { s: 'g-saree1-400.webp', l: 'g-saree1-576.webp', c: 'Shashi Pallava' },
    { s: 'g-red-400.webp', l: 'g-red-835.webp', c: 'Shashi Pallava' },
    { s: 'g-saree2-400.webp', l: 'g-saree2-576.webp', c: 'Shashi Pallava' },
    { s: 'g-head-400.webp', l: 'g-head-900.webp', c: 'Shashi Pallava' }
  ];
  var VIDEOS = [
    { title: 'Meet Shashi Pallava', text: 'A one-minute film about Shashi and Revive \u2022 Rise \u2022 Relive.', poster: 'mc-film-1280.webp', src: '/webinar/vid/about-film-720.mp4' }
  ];
  var IMG = '/webinar/img/';
  var $ = function (id) { return document.getElementById(id); };
  var track = function (ev, data) { if (window.fbq) window.fbq('trackCustom', ev, data || {}); };

  /* theme switch, the same choice as the website (localStorage "sp-mode") */
  var th = $('theme');
  if (th) th.addEventListener('click', function () { if (window.SPTheme) window.SPTheme.toggle(); });

  /* header gets a translucent background once she scrolls */
  var bar = document.querySelector('.m-bar');
  var onScroll = function () { bar.classList.toggle('on', window.scrollY > 24); };
  window.addEventListener('scroll', onScroll, { passive: true }); onScroll();

  /* sticky bar appears after the hero (webinar.js hides it near the form and after registering) */
  var sticky = $('sticky'), hero = $('hero');
  if (sticky && hero && 'IntersectionObserver' in window) {
    new IntersectionObserver(function (es) { es.forEach(function (en) { sticky.classList.toggle('show', !en.isIntersecting); }); }, { threshold: 0 }).observe(hero);
  } else if (sticky) { sticky.classList.add('show'); }

  /* accordions: one open at a time */
  document.querySelectorAll('[data-one]').forEach(function (box) {
    box.querySelectorAll('details').forEach(function (d) {
      d.addEventListener('toggle', function () {
        if (!d.open) return;
        box.querySelectorAll('details[open]').forEach(function (o) { if (o !== d) o.open = false; });
        if (box.classList.contains('m-faq')) track('FAQOpen', { q: d.querySelector('summary').textContent.slice(0, 60) });
      });
    });
  });

  /* P.E.A.C.E.: the chosen step is highlighted */
  var pk = $('pk');
  if (pk) pk.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    pk.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
  });

  /* gallery + lightbox */
  var gal = $('gal'), lb = $('lb'), at = 0;
  if (gal) {
    GALLERY.forEach(function (g, i) {
      var b = document.createElement('button'); b.type = 'button'; b.setAttribute('aria-label', 'Open photo ' + (i + 1) + ' of ' + GALLERY.length);
      var im = document.createElement('img'); im.src = IMG + (i === 0 ? g.l : g.s); im.alt = g.c; im.loading = 'lazy'; im.decoding = 'async';
      var sp = document.createElement('span'); sp.textContent = g.c;
      b.appendChild(im); b.appendChild(sp); b.addEventListener('click', function () { openLb(i, b); }); gal.appendChild(b);
    });
  }
  var lastFocus = null;
  function showLb() { var g = GALLERY[at], im = lb.querySelector('img'); im.src = IMG + g.l; im.alt = g.c; lb.querySelector('.ct').textContent = g.c + '  \u00b7  ' + (at + 1) + ' / ' + GALLERY.length; }
  function openLb(i, from) { if (!lb.showModal) return; at = i; lastFocus = from; showLb(); lb.showModal(); document.body.style.overflow = 'hidden'; track('GalleryOpen', { photo: i + 1 }); }
  function step(d) { at = (at + d + GALLERY.length) % GALLERY.length; showLb(); }
  if (lb) {
    lb.querySelector('.p').addEventListener('click', function () { step(-1); });
    lb.querySelector('.n').addEventListener('click', function () { step(1); });
    lb.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') step(-1); if (e.key === 'ArrowRight') step(1); });
    var x0 = null;
    lb.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) step(dx < 0 ? 1 : -1); x0 = null; });
  }

  /* videos + modal (the player is created only when she presses play, and removed on close) */
  var vids = $('vids'), vm = $('vm');
  if (vids) {
    VIDEOS.forEach(function (v, i) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'm-vid';
      b.setAttribute('aria-label', 'Play video: ' + v.title);
      b.innerHTML = '<img alt="" loading="lazy"><span class="play"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 4.5v15l12.5-7.5Z"/></svg></span><span class="cap"><b></b><span></span></span>';
      b.querySelector('img').src = IMG + v.poster; b.querySelector('.cap b').textContent = v.title; b.querySelector('.cap span').textContent = v.text;
      b.addEventListener('click', function () { openVid(v, b); });
      vids.appendChild(b);
    });
  }
  function openVid(v, from) {
    if (!vm.showModal) { if (v.src) location.href = v.src; return; }
    lastFocus = from; var box = vm.querySelector('.vb'); box.innerHTML = '';
    if (v.youtube) {
      var f = document.createElement('iframe'); f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(v.youtube) + '?rel=0';
      f.title = v.title; f.allow = 'encrypted-media; picture-in-picture; fullscreen'; f.style.cssText = 'width:100%;aspect-ratio:16/9;border:0;border-radius:14px';
      box.appendChild(f);
    } else {
      var el = document.createElement('video'); el.src = v.src; el.controls = true; el.playsInline = true; el.preload = 'metadata'; el.poster = IMG + v.poster;
      box.appendChild(el); setTimeout(function () { el.play().catch(function () {}); }, 50);
    }
    vm.showModal(); document.body.style.overflow = 'hidden'; track('VideoPlay', { video: v.title });
  }

  /* closing either dialog: button, Escape or a tap outside */
  [lb, vm].forEach(function (dlg) {
    if (!dlg) return;
    dlg.querySelector('[data-close]').addEventListener('click', function () { dlg.close(); });
    dlg.addEventListener('click', function (e) { if (e.target === dlg) dlg.close(); });
    dlg.addEventListener('close', function () {
      document.body.style.overflow = '';
      if (dlg === vm) vm.querySelector('.vb').innerHTML = '';
      if (lastFocus) lastFocus.focus();
    });
  });

  var yr = $('yr'); if (yr) yr.textContent = new Date().getFullYear();
  /* webinar.js names the tab after the event record; this page keeps its own SEO title */
  var tt = document.querySelector("title[data-keep]"), T0 = tt && tt.getAttribute("data-t");
  if (tt && window.MutationObserver) new MutationObserver(function () { if (document.title !== T0) document.title = T0; }).observe(tt, { childList: true });
  if (T0 && document.title !== T0) document.title = T0;
})();

/* "Reserve My Seat" / "Register Now": webinar.js has just put the seat in the cart, so bring the
   whole ticket into view, Pay Now included, instead of stopping at the heading (29 Dec 2026). */
(function () {
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href="#register"]');
    var shop = document.getElementById('shop'), reg = document.getElementById('register');
    if (!a || !shop || !reg || shop.offsetParent === null || shop.classList.contains('paying')) return;
    e.preventDefault();
    setTimeout(function () {
      var bar = 72, y0 = window.scrollY;
      var top = reg.getBoundingClientRect().top + y0 - bar;
      var cardTop = shop.getBoundingClientRect().top + y0 - bar;
      var end = shop.getBoundingClientRect().bottom + y0 - window.innerHeight + 20;
      window.scrollTo({ top: end <= top ? top : Math.min(end, cardTop), behavior: 'smooth' });
    }, 40);
  });
})();

/* HyperFrames motion loops: load and play only while on screen; reduced motion keeps the poster */
(function () {
  var vs = document.querySelectorAll('.m-mo video[data-src]');
  if (!vs.length || !('IntersectionObserver' in window)) return;
  if (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var io = new IntersectionObserver(function (es) {
    es.forEach(function (e) {
      var v = e.target;
      if (e.isIntersecting) { if (!v.src) v.src = v.getAttribute('data-src'); var p = v.play(); if (p && p.catch) p.catch(function () {}); }
      else if (v.src) v.pause();
    });
  }, { threshold: 0.25 });
  vs.forEach(function (v) { io.observe(v); });
})();
