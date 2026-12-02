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
    var menuTimer = null;
    var menuReduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    $$('a.m, .lang', mnav).forEach(function (el, i) { el.style.setProperty('--i', i); });
    var setMenu = function (open) {
      clearTimeout(menuTimer);
      burger.setAttribute('aria-expanded', open ? 'true' : 'false');
      document.body.style.overflow = open ? 'hidden' : '';
      if (open) {
        mnav.hidden = false;
        document.body.classList.add('menu-open');
        void mnav.offsetWidth; // Startzustand festhalten, damit die Einblendung animiert
        mnav.classList.add('open');
        document.body.classList.add('menu-shown');
        var c = $('.mclose', mnav); if (c) c.focus();
      } else {
        mnav.classList.remove('open');
        document.body.classList.remove('menu-shown');
        // Menü erst nach dem Ausblenden wirklich verbergen
        menuTimer = setTimeout(function () { mnav.hidden = true; document.body.classList.remove('menu-open'); }, menuReduce ? 0 : 420);
        burger.focus();
      }
    };
    burger.addEventListener('click', function () { setMenu(!mnav.classList.contains('open')); });
    $('.mclose', mnav).addEventListener('click', function () { setMenu(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && mnav.classList.contains('open')) setMenu(false); });
  }

  // Nach oben: Kreis mit Scrollfortschritt (erscheint nach etwa einer Bildschirmhöhe)
  (function () {
    var btn = $('.totop');
    if (!btn) return;
    var ring = $('.tt-p', btn), len = 138.23, shown = false, tick = false;
    ring.style.strokeDasharray = len;
    var update = function () {
      tick = false;
      var max = document.documentElement.scrollHeight - window.innerHeight;
      var p = max > 0 ? Math.min(1, Math.max(0, window.scrollY / max)) : 0;
      ring.style.strokeDashoffset = len * (1 - p);
      var on = window.scrollY > window.innerHeight * 0.8;
      if (on !== shown) {
        shown = on;
        if (on) { btn.hidden = false; requestAnimationFrame(function () { btn.classList.add('on'); }); }
        else { btn.classList.remove('on'); setTimeout(function () { if (!shown) btn.hidden = true; }, 300); }
      }
    };
    window.addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(update); } }, { passive: true });
    window.addEventListener('resize', update);
    btn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    });
    update();
  })();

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
    // Wischen (Touch): nach links = nächste, nach rechts = vorherige Stimme; senkrechtes Scrollen bleibt unberührt
    var tx = 0, ty = 0, tracking = false;
    qs.addEventListener('touchstart', function (e) {
      if (e.touches.length !== 1) { tracking = false; return; }
      tracking = true; tx = e.touches[0].clientX; ty = e.touches[0].clientY; clearInterval(timer);
    }, { passive: true });
    qs.addEventListener('touchend', function (e) {
      if (!tracking) return;
      tracking = false;
      var t = e.changedTouches[0], dx = t.clientX - tx, dy = t.clientY - ty;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.5) show(cur + (dx < 0 ? 1 : -1));
      restart();
    }, { passive: true });
    qs.addEventListener('touchcancel', function () { tracking = false; restart(); }, { passive: true });
    qs.addEventListener('mouseenter', function () { clearInterval(timer); });
    qs.addEventListener('mouseleave', restart);
    restart();
  });

  // Tabs (Repertoire)
  $$('[data-tabs]').forEach(function (box) {
    var tabs = $$('[role=tab]', box), panels = $$('[role=tabpanel]', box);
    if (!tabs.length) return;
    var select = function (t, focus, animate) {
      tabs.forEach(function (x, i) {
        var on = x === t;
        x.setAttribute('aria-selected', on ? 'true' : 'false');
        x.tabIndex = on ? 0 : -1;
        panels[i].hidden = !on;
        if (on && animate) {
          // Wechsel mit Effekt: Liste blendet ein, die Zeilen laufen gestaffelt nach
          $$('tr', panels[i]).forEach(function (r, n) { r.style.setProperty('--i', Math.min(n, 18)); });
          panels[i].classList.toggle('tab-in', false);
          void panels[i].offsetWidth;
          panels[i].classList.toggle('tab-in', true);
        }
      });
      // Beim Wechsel mit festgeklebten Reitern: zurück an den Anfang der neuen Liste, damit man nicht mitten in der Liste landet
      var stk = $('[data-sticky]', box), hdEl = $('[data-hd]');
      if (animate && stk && hdEl) {
        var top = stk.getBoundingClientRect().top;
        var off = hdEl.getBoundingClientRect().top < window.innerHeight / 2 ? hdEl.offsetHeight : 0; // Kopfleiste oben oder (Handy) unten
        if (top <= off + 4) { window.scrollTo(0, Math.max(0, window.scrollY + top - off - 4)); }
      }
      if (focus) t.focus();
      try { history.replaceState(null, '', '#' + t.id.replace('tab-', '')); } catch (e) { /* ignorieren */ }
    };
    tabs.forEach(function (t, i) {
      t.addEventListener('click', function () { if (t.getAttribute('aria-selected') !== 'true') select(t, false, true); });
      t.addEventListener('keydown', function (e) {
        var n = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : -1;
        if (n >= 0) { e.preventDefault(); select(tabs[(n + tabs.length) % tabs.length], true, true); }
      });
    });
    // Schatten unter den Reitern, sobald sie oben festkleben
    var sticky = $('[data-sticky]', box), hdRef = $('[data-hd]');
    if (sticky && hdRef) {
      var onStick = function () {
        var off = hdRef.getBoundingClientRect().top < window.innerHeight / 2 ? hdRef.offsetHeight : 0;
        sticky.classList.toggle('stuck', sticky.getBoundingClientRect().top <= off + 1);
      };
      window.addEventListener('scroll', onStick, { passive: true });
      onStick();
    }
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

  // ---- Anonyme Zählung (ohne Cookies, ohne Kennung; „Do Not Track“ wird respektiert) ----
  var statUrl = document.body.getAttribute('data-stat');
  var send = function (type, key, extra) {
    if (!statUrl || navigator.doNotTrack === '1' || !navigator.sendBeacon) return;
    try {
      var fd = new FormData();
      fd.append('e', type); fd.append('k', key);
      if (extra) Object.keys(extra).forEach(function (n) { fd.append(n, extra[n]); });
      navigator.sendBeacon(statUrl, fd);
    } catch (e) { /* ignorieren */ }
  };
  // „Echter Besuch“: erst nach Scrollen, Tippen oder Klicken (unterscheidet Menschen von automatischen Abrufen)
  var humanSent = false;
  var human = function () {
    if (humanSent) return;
    humanSent = true;
    var ref = ''; try { ref = document.referrer ? new URL(document.referrer).host : ''; } catch (e) { ref = ''; }
    send('human', document.body.getAttribute('data-page') || 'home', { r: ref === location.host ? '' : ref });
  };
  ['scroll', 'click', 'keydown', 'touchstart'].forEach(function (ev) { window.addEventListener(ev, human, { once: true, passive: true }); });
  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('[data-ev]') : null;
    if (!a) return;
    var p = a.getAttribute('data-ev').split(':');
    send(p[0], p.slice(1).join(':'));
  });

  // ---- Einwilligung für externe Medien (YouTube, Spotify): nichts wird vorher geladen, nichts wird an Server gesendet ----
  var KEY = 'mk-consent';
  var store = function (area) {
    return {
      get: function () { try { return JSON.parse(window[area].getItem(KEY) || '{}') || {}; } catch (e) { return {}; } },
      set: function (o) { try { window[area].setItem(KEY, JSON.stringify(o)); } catch (e) { /* ignorieren */ } }
    };
  };
  var persist = store('localStorage'), session = store('sessionStorage');
  var allowed = function (s) { return !!(persist.get()[s] || session.get()[s]); };
  var allow = function (s, always) {
    var st = always ? persist : session, o = st.get(); o[s] = 1; st.set(o);
    send('consent', s);
    apply(s);
  };
  var revoke = function (s) {
    [persist, session].forEach(function (st) { var o = st.get(); delete o[s]; st.set(o); });
    apply(s);
  };

  var YT = 'https://www.youtube-nocookie.com/embed/';
  var mkFrame = function (src, title, extra) {
    var f = document.createElement('iframe');
    f.src = src; f.title = title || ''; f.loading = 'lazy'; f.referrerPolicy = 'strict-origin-when-cross-origin';
    f.setAttribute('allow', extra || 'autoplay; encrypted-media; picture-in-picture; fullscreen');
    f.setAttribute('allowfullscreen', '');
    return f;
  };
  var playVideo = function (box, id, title, autoplay) {
    var stage = $('[data-stage]', box), old = $('iframe', stage);
    var f = mkFrame(YT + encodeURIComponent(id) + '?rel=0&modestbranding=1' + (autoplay ? '&autoplay=1' : ''), title);
    if (old) stage.replaceChild(f, old); else stage.appendChild(f);
    box.classList.add('loaded');
  };
  function apply(svc) {
    var on = allowed(svc);
    $$('[data-consent="' + svc + '"]').forEach(function (box) {
      var ov = $('[data-ov]', box);
      if (ov) ov.classList.toggle('off', on);
      if (svc === 'youtube') {
        var cur = $('.vid-it.on', box) || $('.vid-it', box);
        var stage = $('[data-stage]', box), fr = stage && $('iframe', stage);
        if (on && cur && !fr) playVideo(box, cur.getAttribute('data-id'), cur.getAttribute('data-title'), false);
        if (!on && fr) { stage.removeChild(fr); box.classList.remove('loaded'); }
      }
      if (svc === 'spotify') {
        var sf = $('iframe', box);
        if (on && !sf) {
          var a = box.getAttribute('data-spotify');
          box.appendChild(mkFrame('https://open.spotify.com/embed/artist/' + encodeURIComponent(a) + '?utm_source=generator&theme=0', 'Spotify', 'autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture'));
        }
        if (!on && sf) box.removeChild(sf);
      }
    });
    $$('#consent-dlg .crow[data-svc="' + svc + '"]').forEach(function (row) {
      var st = $('[data-state]', row), bt = $('[data-toggle]', row);
      st.textContent = on ? st.getAttribute('data-on') : st.getAttribute('data-off');
      bt.textContent = on ? bt.getAttribute('data-revoke') : bt.getAttribute('data-allow');
    });
  }
  ['youtube', 'spotify'].forEach(apply);

  $$('[data-ov]').forEach(function (ov) {
    var box = ov.parentNode, svc = box.getAttribute('data-consent');
    $('[data-yes]', ov).addEventListener('click', function () { allow(svc, $('[data-always]', ov).checked); });
    $('[data-no]', ov).addEventListener('click', function () { ov.classList.add('declined'); $('[data-again]', ov).hidden = false; $('[data-again]', ov).focus(); });
    $('[data-again]', ov).addEventListener('click', function () { ov.classList.remove('declined'); $('[data-yes]', ov).focus(); });
  });

  // Playlist: ein Klick wählt das Video (nach Einwilligung spielt es sofort)
  $$('[data-videos]').forEach(function (box) {
    var items = $$('.vid-it', box), cap = $('[data-cap]', box), th = $('[data-thumb]', box);
    items.forEach(function (it) {
      it.addEventListener('click', function () {
        items.forEach(function (x) { x.classList.toggle('on', x === it); if (x === it) x.setAttribute('aria-current', 'true'); else x.removeAttribute('aria-current'); });
        if (cap) cap.textContent = it.getAttribute('data-title');
        if (th && it.getAttribute('data-img')) th.src = it.getAttribute('data-img');
        if (allowed('youtube')) {
          playVideo(box, it.getAttribute('data-id'), it.getAttribute('data-title'), true);
          // Auf dem Handy liegt der Player über der Liste: in den sichtbaren Bereich holen, sonst läuft das Video unbemerkt
          var stg = $('[data-stage]', box);
          if (stg) {
            var rr = stg.getBoundingClientRect();
            if (rr.top < 60 || rr.bottom > window.innerHeight) {
              stg.scrollIntoView({ behavior: window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center' });
            }
          }
          send('video', it.getAttribute('data-id').toLowerCase());
        }
      });
    });
  });

  // Dialog „Externe Medien“ im Footer
  var dlg = $('#consent-dlg');
  $$('[data-consent-open]').forEach(function (b) {
    b.addEventListener('click', function () { if (dlg && dlg.showModal) dlg.showModal(); });
  });
  if (dlg) {
    $$('.crow', dlg).forEach(function (row) {
      $('[data-toggle]', row).addEventListener('click', function () {
        var svc = row.getAttribute('data-svc');
        if (allowed(svc)) revoke(svc); else allow(svc, true);
      });
    });
    ['youtube', 'spotify'].forEach(apply);
  }

  // Lightbox für die Galerie
  $$('[data-gallery]').forEach(function (g) {
    var links = $$('a', g), cur = 0, lb = null, img, cap, strip = null;
    var t = (document.body.getAttribute('data-lb') || 'Bild vergrößern|Vorheriges Foto|Nächstes Foto|Foto schließen|von').split('|');
    var show = function (n) {
      cur = (n + links.length) % links.length;
      var a = links[cur];
      img.src = a.getAttribute('href'); img.alt = a.getAttribute('data-alt') || '';
      cap.textContent = (cur + 1) + ' ' + t[4] + ' ' + links.length + (a.getAttribute('data-credit') ? ' · ' + a.getAttribute('data-credit') : '') + (img.alt ? ' · ' + img.alt : '');
      // Vorschau-Leiste: aktuelles Foto hervorheben und in die Mitte rücken
      if (strip) {
        $$('.lb-t', strip).forEach(function (b, i) {
          b.classList.toggle('on', i === cur);
          if (i === cur) { b.setAttribute('aria-current', 'true'); strip.scrollLeft = b.offsetLeft - strip.clientWidth / 2 + b.offsetWidth / 2; } else { b.removeAttribute('aria-current'); }
        });
      }
    };
    var build = function () {
      lb = document.createElement('dialog'); lb.className = 'lb'; lb.setAttribute('aria-label', t[0]);
      lb.innerHTML = '<div class="lb-in"><img alt=""><button type="button" class="lb-x"></button><button type="button" class="lb-p"></button><button type="button" class="lb-n"></button><div class="lb-cap" aria-live="polite"></div></div>';
      document.body.appendChild(lb);
      img = $('img', lb); cap = $('.lb-cap', lb);
      // Vorschau-Leiste mit allen Fotos (die kleinen Bilder der Galerie werden wiederverwendet, es wird nichts nachgeladen)
      if (links.length > 1) {
        strip = document.createElement('div'); strip.className = 'lb-strip';
        links.forEach(function (a, i) {
          var th = $('img', a), b = document.createElement('button'), im = document.createElement('img');
          b.type = 'button'; b.className = 'lb-t'; b.setAttribute('aria-label', (i + 1) + ' ' + t[4] + ' ' + links.length);
          im.alt = ''; im.src = th ? (th.currentSrc || th.src) : a.getAttribute('href'); im.loading = 'lazy'; im.decoding = 'async';
          b.appendChild(im); b.addEventListener('click', function () { show(i); });
          strip.appendChild(b);
        });
        $('.lb-in', lb).appendChild(strip);
      }
      var x = $('.lb-x', lb), p = $('.lb-p', lb), n = $('.lb-n', lb);
      x.textContent = '×'; x.setAttribute('aria-label', t[3]); p.textContent = '‹'; p.setAttribute('aria-label', t[1]); n.textContent = '›'; n.setAttribute('aria-label', t[2]);
      x.addEventListener('click', function () { lb.close(); });
      p.addEventListener('click', function () { show(cur - 1); });
      n.addEventListener('click', function () { show(cur + 1); });
      lb.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') show(cur - 1); if (e.key === 'ArrowRight') show(cur + 1); });
      lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('lb-in')) lb.close(); });
      var sx = 0;
      lb.addEventListener('touchstart', function (e) { sx = e.changedTouches[0].clientX; }, { passive: true });
      lb.addEventListener('touchend', function (e) { var d = e.changedTouches[0].clientX - sx; if (Math.abs(d) > 50) show(cur + (d < 0 ? 1 : -1)); }, { passive: true });
    };
    links.forEach(function (a, i) {
      a.addEventListener('click', function (e) {
        if (!window.HTMLDialogElement) return;
        e.preventDefault();
        if (!lb) build();
        show(i); lb.showModal();
      });
    });
  });

  // ---- Zeitstrahl auf der Seite „Auftritte“: Punkte wählen den Termin, Pfeile und Wischen verschieben die Monate ----
  $$('[data-tls]').forEach(function (box) {
    var vp = $('[data-vp]', box), track = $('.tls-track', box);
    var dots = $$('.tls-dot', box), panes = $$('.tls-card', box);
    var prev = $('[data-prev]', box), next = $('[data-next]', box), range = $('[data-range]', box);
    var n = parseInt(box.getAttribute('data-n'), 10), names = [];
    try { names = JSON.parse(box.getAttribute('data-names') || '[]'); } catch (e) { names = []; }
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function pick(i) {
      dots.forEach(function (d, k) { d.classList.toggle('on', k === i); });
      panes.forEach(function (p, k) { p.hidden = k !== i; });
    }
    dots.forEach(function (d, i) {
      d.addEventListener('click', function () { pick(i); });
      d.addEventListener('mouseenter', function () { if (window.matchMedia('(hover: hover)').matches) pick(i); });
      d.addEventListener('focus', function () { pick(i); });
    });
    function monthW() { return track.scrollWidth / n; }
    function vis() { return Math.max(1, Math.round(vp.clientWidth / monthW())); }
    function update() {
      var mw = monthW(), first = Math.max(0, Math.min(n - 1, Math.round(vp.scrollLeft / mw))), last = Math.min(n - 1, first + vis() - 1);
      if (range && names.length) range.textContent = names[first] + (last > first ? ' – ' + names[last] : '');
      prev.disabled = vp.scrollLeft <= 2;
      next.disabled = vp.scrollLeft >= vp.scrollWidth - vp.clientWidth - 2;
    }
    function step(dir) {
      var by = monthW() * (vis() >= 3 ? 3 : 1) * dir;
      vp.scrollBy({ left: by, behavior: reduce ? 'auto' : 'smooth' });
    }
    prev.addEventListener('click', function () { step(-1); });
    next.addEventListener('click', function () { step(1); });
    var tick = 0;
    vp.addEventListener('scroll', function () { cancelAnimationFrame(tick); tick = requestAnimationFrame(update); }, { passive: true });
    window.addEventListener('resize', update);
    update();
  });

  // ---- Einblenden beim Scrollen (nur Elemente unterhalb des sichtbaren Bereichs; ohne JavaScript bleibt alles sichtbar) ----
  (function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('IntersectionObserver' in window)) { return; }
    var sel = '.rv, .sec-h, .about-h, .about-b, .qs-list, .qs-ctl, .next-card, .ev-s a, .vita-side, .vita-blk, .vita-lead, .tabs, .rep-panel, .ag, .gal a, .vid, .sp, .cal, .ev-month, .ev-r, .direct, .legal > *';
    var seen = [], todo = [];
    $$(sel).forEach(function (el) {
      if (seen.indexOf(el) > -1 || el.closest('.hero') || el.closest('.ft')) { return; }
      seen.push(el);
      var r = el.getBoundingClientRect();
      if (r.top < window.innerHeight * 0.92) { return; } // schon sichtbar: kommt über die Ladeanimation
      todo.push([el, el.parentNode ? Array.prototype.indexOf.call(el.parentNode.children, el) : 0]);
    });
    // erst alles lesen (oben), dann alles schreiben: vermeidet wiederholte Layout-Berechnungen
    todo.forEach(function (x) {
      x[0].style.setProperty('--d', (Math.min(x[1], 5) * 0.08).toFixed(2) + 's');
      x[0].classList.add('rv-h');
    });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
    $$('.rv-h').forEach(function (el) { io.observe(el); });
  })();

  // Zeitstrahl „Alle Auftritte“: baut sich beim Erscheinen nacheinander auf
  (function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (reduce || !('IntersectionObserver' in window)) { return; }
    var lists = $$('.tl');
    if (!lists.length) { return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (e) {
        if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
      });
    }, { rootMargin: '0px 0px -10% 0px', threshold: 0.05 });
    lists.forEach(function (ol) {
      var items = $$('.tl-i', ol);
      ol.style.setProperty('--n', Math.min(items.length, 12));
      items.forEach(function (li, i) { li.style.setProperty('--td', (Math.min(i, 12) * 0.13).toFixed(2) + 's'); });
      ol.classList.add('tl-anim');
      var h = ol.parentNode && $('.tl-h', ol.parentNode);
      if (h) { h.classList.add('tl-h-anim'); io.observe(h); }
      io.observe(ol);
    });
  })();

  // Pressestimmen: gleiche Animation wie die Terminliste. Die Einträge laufen nacheinander von links ein, die Trennlinien zeichnen sich.
  (function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var items = $$('.pl-i');
    if (reduce || !items.length || !('IntersectionObserver' in window)) { return; }
    var io = new IntersectionObserver(function (entries) {
      var k = 0;
      entries.forEach(function (e) {
        if (!e.isIntersecting) { return; }
        e.target.style.setProperty('--td', (Math.min(k, 6) * 0.12).toFixed(2) + 's');
        e.target.classList.add('in');
        io.unobserve(e.target);
        k++;
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
    items.forEach(function (el) { el.classList.add('pl-anim'); io.observe(el); });
  })();

  // Repertoire: Tabellenzeilen gleiten beim Erscheinen sanft von oben nach unten ein (kleiner Versatz zwischen den Zeilen)
  (function () {
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var rows = $$('table.rep tbody tr');
    if (reduce || !rows.length || !('IntersectionObserver' in window)) { return; }
    var io = new IntersectionObserver(function (entries) {
      var k = 0;
      entries.forEach(function (e) {
        if (!e.isIntersecting) { return; }
        e.target.style.setProperty('--td', (Math.min(k, 12) * 0.045).toFixed(3) + 's');
        e.target.classList.add('in');
        io.unobserve(e.target);
        k++;
      });
    }, { rootMargin: '0px 0px -6% 0px', threshold: 0.1 });
    rows.forEach(function (tr) { tr.classList.add('rp-anim'); io.observe(tr); });
  })();

  // Kontaktformular: unsichtbare Rechenaufgabe gegen Spam-Programme. Startet beim ersten Tippen, beim Absenden wird bei Bedarf kurz gewartet.
  (function () {
    var form = $('#formular');
    if (!form || !window.crypto || !crypto.subtle) return;
    var tok = $('input[name=bot_t]', form), out = $('input[name=bot_n]', form);
    if (!tok || !out) return;
    var bits = 14, state = 0, waiters = [];
    var okBits = function (b) { return b[0] === 0 && (b[1] >> (16 - bits)) === 0; };
    function solve() {
      if (state) return;
      state = 1;
      var enc = new TextEncoder();
      setTimeout(async function () {
        for (var n = 0; n < 5000000; n++) {
          var h = new Uint8Array(await crypto.subtle.digest('SHA-256', enc.encode(tok.value + ':' + n)));
          if (okBits(h)) { out.value = String(n); break; }
        }
        state = 2;
        waiters.splice(0).forEach(function (f) { f(); });
      }, 1100);
    }
    form.addEventListener('focusin', solve);
    form.addEventListener('submit', function (e) {
      if (state === 2) return;
      e.preventDefault();
      solve();
      waiters.push(function () { form.submit(); });
    });
  })();
})();
