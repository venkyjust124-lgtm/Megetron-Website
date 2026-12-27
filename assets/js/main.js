(function () {
  'use strict';
  var doc = document, root = doc.documentElement;
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var fine = window.matchMedia && window.matchMedia('(hover:hover) and (pointer:fine)').matches;
  var $ = function (s, c) { return (c || doc).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || doc).querySelectorAll(s)); };

  /* ---------- mobile menu ---------- */
  var b = $('.burger'), m = $('.menu');
  if (b && m) {
    b.addEventListener('click', function () { var o = m.classList.toggle('open'); b.setAttribute('aria-expanded', o); });
    m.addEventListener('click', function (e) { if (e.target.tagName === 'A') m.classList.remove('open'); });
  }

  /* ---------- split text helpers ---------- */
  function splitWords(el) {
    var n = 0;
    (function walk(node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (c) {
        if (c.nodeType === 3) {
          var frag = doc.createDocumentFragment();
          c.textContent.split(/(\s+)/).forEach(function (t) {
            if (!t) return;
            if (/^\s+$/.test(t)) { frag.appendChild(doc.createTextNode(' ')); return; }
            var w = doc.createElement('span'); w.className = 'w';
            var i = doc.createElement('span'); i.style.setProperty('--d', n++); i.textContent = t;
            w.appendChild(i); frag.appendChild(w);
          });
          c.parentNode.replaceChild(frag, c);
        } else if (c.nodeType === 1 && c.tagName !== 'BR') walk(c);
      });
    })(el);
  }
  function splitChars(el) {
    var n = 0;
    (function walk(node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (c) {
        if (c.nodeType === 3) {
          var frag = doc.createDocumentFragment();
          c.textContent.split('').forEach(function (ch) {
            var s = doc.createElement('span'); s.className = 'ch'; s.style.setProperty('--d', n++); s.textContent = ch; frag.appendChild(s);
          });
          c.parentNode.replaceChild(frag, c);
        } else if (c.nodeType === 1) walk(c);
      });
    })(el);
  }
  $$('.sec-head h2, .proc h2, .faqw h2, .cgrid h2, .about h2, .vision h2, .ctab h2').forEach(function (h) { h.classList.add('split'); });
  $$('.split').forEach(splitWords);
  $$('.foot-logo .big').forEach(splitChars);

  /* ---------- reveal on scroll ---------- */
  var targets = $$('.rv, .split, .foot-logo .big');
  if ('IntersectionObserver' in window && !reduce) {
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
    }, { threshold: .15, rootMargin: '0px 0px -6% 0px' });
    targets.forEach(function (el) { io.observe(el); });
  } else targets.forEach(function (el) { el.classList.add('in'); });

  /* ---------- counters ---------- */
  var cs = $$('[data-count]');
  function runCount(el) {
    var end = +el.dataset.count, suf = el.dataset.suffix || '', t0 = null, dur = 1600;
    function f(t) { if (!t0) t0 = t; var p = Math.min(1, (t - t0) / dur), e = 1 - Math.pow(1 - p, 3); el.textContent = Math.round(end * e) + suf; if (p < 1) requestAnimationFrame(f); }
    requestAnimationFrame(f);
  }
  if ('IntersectionObserver' in window) {
    var co = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { runCount(e.target); co.unobserve(e.target); } }); }, { threshold: .6 });
    cs.forEach(function (el) { co.observe(el); });
  } else cs.forEach(function (el) { el.textContent = el.dataset.count + (el.dataset.suffix || ''); });

  /* ---------- year ---------- */
  $$('[data-year]').forEach(function (el) { el.textContent = new Date().getFullYear(); });

  /* ---------- preloader (home page, once per session) ---------- */
  var pre = $('#pre'), isHome = !!$('#hero'), seen = false;
  try { seen = sessionStorage.getItem('mgt-pre') === '1'; } catch (e) {}
  function ready() { root.classList.add('is-ready'); doc.body.classList.add('ready'); }
  if (pre && isHome && !seen && !reduce) {
    pre.classList.add('on'); doc.body.style.overflow = 'hidden';
    setTimeout(function () {
      pre.classList.add('done'); doc.body.style.overflow = '';
      try { sessionStorage.setItem('mgt-pre', '1'); } catch (e) {}
      setTimeout(ready, 350);
      setTimeout(function () { pre.classList.remove('on'); }, 1000);
    }, 600);
  } else ready();

  /* ---------- scroll progress + parallax ---------- */
  var prog = $('.prog i'), bandTrack = $('.bandw .track'), shapes = $$('.vision .sq');
  var ticking = false;
  function onScroll() {
    var y = window.pageYOffset, h = doc.documentElement.scrollHeight - window.innerHeight;
    if (prog) prog.style.transform = 'scaleX(' + (h > 0 ? y / h : 0) + ')';
    if (!reduce) {
      if (bandTrack) {
        var r = bandTrack.parentNode.getBoundingClientRect();
        if (r.bottom > 0 && r.top < window.innerHeight) bandTrack.style.transform = 'translateX(' + (-(window.innerHeight - r.top) * .6) + 'px)';
      }
      shapes.forEach(function (s, i) {
        var r = s.parentNode.getBoundingClientRect();
        if (r.bottom > 0 && r.top < window.innerHeight) { var o = (r.top - window.innerHeight / 2) * (i ? -.12 : .12); s.style.transform = (i ? 'rotate(180deg) ' : '') + 'translateY(' + o + 'px)'; }
      });
    }
    ticking = false;
  }
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
  onScroll();

  /* ---------- rotating headline word ---------- */
  var rot = $('.rot');
  if (rot && !reduce) {
    var words = rot.dataset.words.split(','), wi = 0;
    setInterval(function () {
      rot.classList.add('out');
      setTimeout(function () {
        wi = (wi + 1) % words.length; rot.textContent = words[wi];
        rot.classList.remove('out'); rot.classList.add('in2');
        void rot.offsetWidth; rot.classList.remove('in2');
      }, 500);
    }, 2600);
  }

  /* ---------- live ROAS ticker ---------- */
  var roas = $('.roas');
  if (roas && !reduce) {
    var base = parseFloat(roas.dataset.base);
    setInterval(function () { roas.textContent = (base + (Math.random() * .8 - .2)).toFixed(1) + 'x'; }, 1800);
  }

  /* ---------- cursor, spotlight, magnetic buttons, tilt ---------- */
  if (fine && !reduce) {
    var dot = $('.cur'), ring = $('.cur-ring'), mx = -100, my = -100, rx = -100, ry = -100;
    window.addEventListener('mousemove', function (e) { mx = e.clientX; my = e.clientY; dot.style.transform = 'translate(' + mx + 'px,' + my + 'px)'; }, { passive: true });
    (function loop() { rx += (mx - rx) * .16; ry += (my - ry) * .16; ring.style.transform = 'translate(' + rx + 'px,' + ry + 'px)'; requestAnimationFrame(loop); })();
    doc.addEventListener('mouseover', function (e) { ring.classList.toggle('big', !!e.target.closest('a,button,summary,.panel,.pod,[data-tilt]')); });

    var hero = $('#hero');
    if (hero) hero.addEventListener('mousemove', function (e) { var r = hero.getBoundingClientRect(); hero.style.setProperty('--mx', (e.clientX - r.left) + 'px'); hero.style.setProperty('--my', (e.clientY - r.top) + 'px'); });

    $$('.btn').forEach(function (btn) {
      btn.addEventListener('mousemove', function (e) { var r = btn.getBoundingClientRect(); btn.style.transform = 'translate(' + ((e.clientX - r.left - r.width / 2) * .22) + 'px,' + ((e.clientY - r.top - r.height / 2) * .35) + 'px)'; });
      btn.addEventListener('mouseleave', function () { btn.style.transform = ''; });
    });
    $$('[data-tilt],.pl,.post,.n-side,.col').forEach(function (c) {
      c.setAttribute('data-tilt', '');
      c.addEventListener('mousemove', function (e) { var r = c.getBoundingClientRect(), px = (e.clientX - r.left) / r.width - .5, py = (e.clientY - r.top) / r.height - .5; c.style.transform = 'perspective(900px) rotateY(' + (px * 8) + 'deg) rotateX(' + (-py * 8) + 'deg) translateY(-4px)'; });
      c.addEventListener('mouseleave', function () { c.style.transform = ''; });
    });
  }

  /* ---------- hero neural network (the "tron": electrons on a circuit) ---------- */
  var cv = $('#net');
  if (cv && cv.getContext) {
    var ctx = cv.getContext('2d'), W = 0, H = 0, dpr = Math.min(window.devicePixelRatio || 1, 2), nodes = [], pulses = [], mouse = { x: -999, y: -999 }, run = true;
    function size() {
      var r = cv.parentNode.getBoundingClientRect(); W = r.width; H = r.height;
      cv.width = W * dpr; cv.height = H * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
      var n = Math.max(24, Math.min(80, Math.round(W * H / 17000))); nodes = [];
      for (var i = 0; i < n; i++) nodes.push({ x: Math.random() * W, y: Math.random() * H, vx: (Math.random() - .5) * .35, vy: (Math.random() - .5) * .35, r: Math.random() * 1.6 + 1.2 });
    }
    function draw() {
      ctx.clearRect(0, 0, W, H);
      var i, j, a, c, d, link = 150;
      for (i = 0; i < nodes.length; i++) {
        a = nodes[i];
        if (!reduce) { a.x += a.vx; a.y += a.vy; if (a.x < 0 || a.x > W) a.vx *= -1; if (a.y < 0 || a.y > H) a.vy *= -1; }
        var mdx = mouse.x - a.x, mdy = mouse.y - a.y, md = Math.sqrt(mdx * mdx + mdy * mdy);
        if (md < 160 && md > 1 && !reduce) { a.x += mdx / md * .6; a.y += mdy / md * .6; }
        for (j = i + 1; j < nodes.length; j++) {
          c = nodes[j]; d = Math.hypot(a.x - c.x, a.y - c.y);
          if (d < link) { ctx.strokeStyle = 'rgba(3,7,18,' + (.16 * (1 - d / link)) + ')'; ctx.lineWidth = 1; ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(c.x, c.y); ctx.stroke(); if (!reduce && pulses.length < 26 && Math.random() < .0009) pulses.push({ a: a, b: c, t: 0 }); }
        }
        if (md < 190) { ctx.strokeStyle = 'rgba(60,200,0,' + (.55 * (1 - md / 190)) + ')'; ctx.lineWidth = 1.4; ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(mouse.x, mouse.y); ctx.stroke(); }
        ctx.fillStyle = 'rgba(3,7,18,.55)'; ctx.beginPath(); ctx.arc(a.x, a.y, a.r, 0, 6.283); ctx.fill();
      }
      for (i = pulses.length - 1; i >= 0; i--) {
        var p = pulses[i]; p.t += .018;
        if (p.t >= 1) { pulses.splice(i, 1); continue; }
        var x = p.a.x + (p.b.x - p.a.x) * p.t, y = p.a.y + (p.b.y - p.a.y) * p.t;
        ctx.fillStyle = 'rgba(132,255,0,.35)'; ctx.beginPath(); ctx.arc(x, y, 9, 0, 6.283); ctx.fill();
        ctx.fillStyle = '#84FF00'; ctx.strokeStyle = '#030712'; ctx.lineWidth = 1.5; ctx.beginPath(); ctx.arc(x, y, 3.6, 0, 6.283); ctx.fill(); ctx.stroke();
      }
    }
    function frame() { if (run) draw(); if (!reduce) requestAnimationFrame(frame); }
    size(); draw();
    window.addEventListener('resize', function () { size(); draw(); });
    cv.parentNode.addEventListener('mousemove', function (e) { var r = cv.getBoundingClientRect(); mouse.x = e.clientX - r.left; mouse.y = e.clientY - r.top; });
    cv.parentNode.addEventListener('mouseleave', function () { mouse.x = mouse.y = -999; });
    if ('IntersectionObserver' in window) new IntersectionObserver(function (es) { run = es[0].isIntersecting; }, { threshold: 0 }).observe(cv.parentNode);
    if (!reduce) requestAnimationFrame(frame);
  }


  /* ---------- connected agent network ---------- */
  var net = $('.agentnet');
  if (net) {
    var ids = $$('.atab', net).map(function (t) { return t.getAttribute('data-a'); }), cur = 0, touched = false, timer;
    var show = function (id) {
      $$('.atab', net).forEach(function (t) { t.classList.toggle('on', t.getAttribute('data-a') === id); });
      $$('.ap', net).forEach(function (t) { t.classList.toggle('on', t.getAttribute('data-a') === id); });
      $$('.ag', net).forEach(function (t) { t.classList.toggle('on', t.getAttribute('data-a') === id); });
      $$('.lka', net).forEach(function (t) { t.classList.toggle('on', t.getAttribute('data-a') === id); });
      cur = ids.indexOf(id);
    };
    var pick = function (id) { touched = true; clearInterval(timer); show(id); };
    $$('.atab', net).forEach(function (t) { t.addEventListener('click', function () { pick(t.getAttribute('data-a')); }); });
    $$('.ag', net).forEach(function (t) {
      var id = t.getAttribute('data-a');
      t.addEventListener('mouseenter', function () { pick(id); });
      t.addEventListener('click', function () { pick(id); });
      t.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); pick(id); } });
    });
    show(ids[0]);
    if (!reduce) timer = setInterval(function () { if (!touched) show(ids[(cur + 1) % ids.length]); }, 4200);
  }

  /* ---------- hero console typewriter ---------- */
  var term = $('[data-term]');
  if (term) {
    var lines = ["› AdTron  ingest · google_ads, meta_ads, crm  [3 sources]", "› AdTron  anomaly · CPL +18%  ‘Gachibowli · WhatsApp leads’", "› AdTron  propose · shift 15% budget → ‘Hitech City · Search’  conf 0.82", "› Core    route → strategist review · status: awaiting approval", "› RankTron  gap · ‘best clinic near Madhapur’ · impact: high", "› FlowTron  lead #2841 qualified · routed · reply sent in 41s"], li = 0, line = $('.tl', term), buf = [];
    var colour = function (t) { return t.replace(/^(› \w+)/, '<b>$1</b>'); };
    var type = function () {
      var txt = lines[li % lines.length], k = 0;
      var tick = function () {
        k += 2;
        line.innerHTML = buf.map(colour).concat([colour(txt.slice(0, k))]).join('<br>') + '<span class="cur-b"></span>';
        if (k < txt.length) { setTimeout(tick, 22); }
        else { buf.push(txt); if (buf.length > 3) buf.shift(); li++; setTimeout(type, 1300); }
      };
      tick();
    };
    line.style.whiteSpace = 'normal';
    if (reduce) { line.innerHTML = lines.slice(0, 3).map(colour).join('<br>'); } else { setTimeout(type, 1200); }
  }

  /* ---------- scroll trace along the frame edge ---------- */
  var tr = $('.trace');
  if (tr) {
    var upd = function () { var h = doc.documentElement.scrollHeight - innerHeight; tr.style.setProperty('--sp', h > 0 ? Math.min(1, scrollY / h) : 0); };
    addEventListener('scroll', upd, { passive: true }); upd();
  }

  /* ---------- GA4 key events: phone, WhatsApp, lead form ---------- */
  function trackEvent(name, params) {
    if (typeof gtag === 'function') gtag('event', name, params || {});
  }
  doc.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[href]') : null;
    if (!a) return;
    var href = a.getAttribute('href') || '';
    if (href.indexOf('tel:') === 0) {
      trackEvent('phone_call_click', { link_url: href, page_path: window.location.pathname });
    } else if (href.indexOf('https://wa.me/') === 0 || href.indexOf('http://wa.me/') === 0) {
      trackEvent('whatsapp_click', { link_url: href, page_path: window.location.pathname });
    }
  });

  /* ---------- contact form: lead.php emails the lead; show its result ---------- */
  var f = $('#contact-form');
  if (f) {
    f.addEventListener('submit', function () {
      trackEvent('generate_lead', { form_id: 'contact-form', page_path: window.location.pathname });
    });
    var leadStatus = new URLSearchParams(window.location.search).get('lead');
    if (leadStatus === 'sent' || leadStatus === 'error') {
      var note = doc.createElement('p');
      note.setAttribute('role', 'status');
      note.style.cssText = 'margin:0 0 18px;padding:14px 16px;border-radius:12px;font-weight:600;' +
        (leadStatus === 'sent'
          ? 'background:#eaffd6;color:#173d00;border:1px solid #84ff00'
          : 'background:#ffe9e9;color:#6b0000;border:1px solid #ffb3b3');
      note.textContent = leadStatus === 'sent'
        ? 'Thank you. Your request has been sent. We will reply within one business day.'
        : 'Sorry, your request could not be sent. Please call or WhatsApp us on +91 63050 80106.';
      f.parentNode.insertBefore(note, f);
    }
  }
})();
