/* Light or dark, for the whole site. The source: an inline copy sits in the head of every
   WordPress page (seo/sp-seo.php), the webinar and join pages, and the member portal.
   Default is the visitor's own phone or computer setting, followed live. The toggle saves
   a choice only while it differs from that setting. ("sp-theme", the key used while dark
   was the default, is ignored on purpose, so everyone starts from their system setting.)
   html.spl (WordPress) and html.lt (static pages) both mean light. */
(function(w,d){
var K='sp-mode',E=d.documentElement,q=w.matchMedia('(prefers-color-scheme: dark)');
function sys(){return q.matches?'dark':'light';}
function mode(){var s=null;try{s=w.localStorage.getItem(K);}catch(e){}return s==='light'||s==='dark'?s:sys();}
function bar(){var m=d.querySelector('meta[name="theme-color"]');if(m){m.setAttribute('content',mode()==='light'?'#F6EEE0':'#0A0A0B');}}
function paint(m){var l=(m||mode())==='light';E.classList.toggle('spl',l);E.classList.toggle('lt',l);bar();w.dispatchEvent(new Event('sp-theme'));}
w.SPTheme={mode:mode,toggle:function(){var n=mode()==='light'?'dark':'light';try{if(n===sys()){w.localStorage.removeItem(K);}else{w.localStorage.setItem(K,n);}}catch(e){}paint();}};
if(q.addEventListener){q.addEventListener('change',function(){paint();});}
w.addEventListener('storage',function(e){if(e.key===K){paint();}});
d.addEventListener('DOMContentLoaded',bar);
paint();
})(window,document);
