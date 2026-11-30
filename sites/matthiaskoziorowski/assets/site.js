/* matthiaskoziorowski.de – kleine Verbesserungen; ohne JavaScript bleibt alles lesbar. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  // Kopfzeile: auf der Startseite transparent, beim Scrollen dunkel und schmal
  var hd = $('[data-hd]');
  if (hd) {
    var onScroll = function () { hd.classList.toggle('stuck', window.scrollY > 40); };
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
  }

  // Handy-Menü
  var burger = $('.burger'), mnav = $('#mnav');
  if (burger && mnav) {
    var setMenu = function (open) {
      mnav.hidden = !open;
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.style.overflow = open ? 'hidden' : '';
      if (open) { var c = $('.mclose', mnav); if (c) c.focus(); } else { burger.focus(); }
    };
    burger.addEventListener('click', function () { setMenu(mnav.hidden); });
    $('.mclose', mnav).addEventListener('click', function () { setMenu(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !mnav.hidden) setMenu(false); });
  }

  // Zitat-Slider
  $$('[data-qs]').forEach(function (qs) {
    var items = $$('.q', qs), dots = $$('[data-go]', qs), cur = 0, timer = null;
    if (items.length < 2) return;
    var show = function (n) {
      cur = (n + items.length) % items.length;
      items.forEach(function (el, i) { el.classList.toggle('on', i === cur); el.setAttribute('aria-hidden', i === cur ? 'false' : 'true'); });
      dots.forEach(function (d, i) { d.classList.toggle('on', i === cur); });
    };
    var restart = function () {
      clearInterval(timer);
      if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      timer = setInterval(function () { show(cur + 1); }, 9000);
    };
    var prev = $('[data-prev]', qs), next = $('[data-next]', qs);
    if (prev) prev.addEventListener('click', function () { show(cur - 1); restart(); });
    if (next) next.addEventListener('click', function () { show(cur + 1); restart(); });
    dots.forEach(function (d) { d.addEventListener('click', function () { show(+d.getAttribute('data-go')); restart(); }); });
    qs.addEventListener('mouseenter', function () { clearInterval(timer); });
    qs.addEventListener('mouseleave', restart);
    restart();
  });

  // Tabs (Repertoire)
  $$('[data-tabs]').forEach(function (box) {
    var tabs = $$('[role=tab]', box), panels = $$('[role=tabpanel]', box);
    if (!tabs.length) return;
    var select = function (t, focus) {
      tabs.forEach(function (x, i) {
        var on = x === t;
        x.setAttribute('aria-selected', on ? 'true' : 'false');
        x.tabIndex = on ? 0 : -1;
        panels[i].hidden = !on;
      });
      if (focus) t.focus();
      try { history.replaceState(null, '', '#' + t.id.replace('tab-', '')); } catch (e) { /* ignorieren */ }
    };
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { select(t, false); });
      t.addEventListener('keydown', function (e) {
        var n = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : -1;
        if (n >= 0) { e.preventDefault(); select(tabs[(n + tabs.length) % tabs.length], true); }
      });
    });
    var h = location.hash.replace('#', ''), start = tabs.filter(function (t) { return t.id === 'tab-' + h; })[0] || tabs[0];
    select(start, false);
  });

  // Geschützte E-Mail-Adressen: Namen und Domain stehen rückwärts und Base64-kodiert im Quelltext
  $$('.am').forEach(function (el) {
    try {
      var rev = function (s) { return atob(s).split('').reverse().join(''); };
      var addr = rev(el.getAttribute('data-p')) + '@' + rev(el.getAttribute('data-q'));
      var a = document.createElement('a');
      a.href = 'mailto:' + addr;
      var t = $('.am-t', el);
      a.textContent = t ? t.textContent : addr;
      el.textContent = '';
      el.appendChild(a);
    } catch (e) { /* Rückfallanzeige bleibt */ }
  });
})();
