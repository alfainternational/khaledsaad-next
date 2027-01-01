/* خريطة النمو: العجلة واللوحة الجانبية. الصفحة تعمل بدونه: القائمة نفسها روابط عادية. */
(function () {
  'use strict';
  var root = document.getElementById('map'), data = document.getElementById('gmap-data');
  if (!root || !data) return;
  var paths = JSON.parse(data.textContent), $ = function (s) { return root.querySelector(s); };
  var stage = $('.gmap-stage'), panel = $('.gmap-panel'), wheel = $('.gmap-wheel'), lines = $('[data-lines]'), find = $('.gmap-find');
  var STORE = 'athar-map', at = { path: null, goal: null, item: null }, opener = null;

  function el(tag, props, children) {
    var n = document.createElement(tag);
    Object.keys(props || {}).forEach(function (k) {
      if (k === 'text') n.textContent = props[k];
      else if (k.slice(0, 2) === 'on') n.addEventListener(k.slice(2), props[k]);
      else if (props[k] !== null && props[k] !== undefined) n.setAttribute(k, props[k]);
    });
    (children || []).forEach(function (c) { if (c) n.appendChild(c); });
    return n;
  }
  function draw(tag, props, parent) { var n = document.createElementNS('http://www.w3.org/2000/svg', tag); Object.keys(props).forEach(function (k) { n.setAttribute(k, props[k]); }); if (parent) parent.appendChild(n); return n; }
  function pathOf(key) { return paths.filter(function (p) { return p.key === key; })[0]; }
  function goalOf(p, key) { return p && p.goals.filter(function (g) { return g.key === key; })[0]; }
  // منتجات المتجر تظهر للاختيار فقط، ولا تُحسب خطوةً ينقص التقدّمُ بدونها.
  function fromStore(i) { return i.ref.indexOf('store:') === 0; }
  function steps(items) { return items.filter(function (i) { return !fromStore(i); }); }
  function itemsOf(p) { return steps(p.goals.reduce(function (all, g) { return all.concat(g.items); }, [])); }
  function color(p) { return 'var(--map-' + p.key + ')'; }

  /* التقدّم: في الحساب للعضو، وفي متصفح الزائر لغيره. */
  var marks = JSON.parse(root.dataset.marks || '[]'), local = [];
  try { local = JSON.parse(localStorage.getItem(STORE) || '[]'); } catch (e) { local = []; }
  if (!Array.isArray(local)) local = [];
  function save(items, done) {
    if (!root.dataset.save) { try { localStorage.setItem(STORE, JSON.stringify(marks)); } catch (e) { /* التخزين مقفول */ } return Promise.resolve(); }
    return fetch(root.dataset.save, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': root.dataset.token }, body: JSON.stringify({ items: items, done: done }) }).then(function (r) { if (!r.ok) throw r; });
  }
  if (!root.dataset.save) marks = local;
  else if (local.length) {
    var known = local.filter(function (ref) { return paths.some(function (p) { return itemsOf(p).some(function (i) { return i.ref === ref; }); }); });
    marks = marks.concat(known.filter(function (r) { return marks.indexOf(r) < 0; }));
    (known.length ? save(known, true) : Promise.resolve()).then(function () { try { localStorage.removeItem(STORE); } catch (e) { /* تبقى للزيارة القادمة */ } }).catch(function () {});
  }
  function isDone(i) { return marks.indexOf(i.ref) >= 0; }
  function count(items) { return items.filter(isDone).length; }
  function toggle(items, done) {
    var refs = items.map(function (i) { return i.ref; }), before = marks.slice();
    marks = marks.filter(function (r) { return refs.indexOf(r) < 0; }).concat(done ? refs : []);
    refresh();
    save(refs, done).catch(function () { marks = before; refresh(); var note=panel.querySelector('[data-note]');if(note)note.textContent = 'لم يُحفظ التغيير. تحقق من الاتصال وحاول مرة أخرى.'; });
  }

  /* الخريطة: مشروعي في الوسط، ومسار في كل جهة، وكل هدف زر يفتح أدواته. الإحداثيات على لوحة 1280×600. */
  var LAYOUT = {
    pricing: { en: '01 / PROFIT', hub: [803, 178], label: [1085, 18], first: [1085, 73], gap: [0, 49], arc: 'M771 88 Q851 115 894 176' },
    marketing: { en: '02 / REACH', hub: [475, 178], label: [195, 18], first: [195, 62], gap: [0, 43], arc: 'M509 88 Q429 115 386 176' },
    customer: { en: '03 / TRUST', hub: [838, 350], label: [1085, 283], first: [1085, 333], gap: [0, 49], arc: 'M921 277 Q940 362 886 406' },
    operations: { en: '04 / SYSTEMS', hub: [442, 350], label: [195, 283], first: [195, 333], gap: [0, 49], arc: 'M359 277 Q339 362 394 406' },
    learning: { en: '05 / FOUNDATIONS', hub: [640, 431], label: [640, 491], first: [370, 557], gap: [180, 0], arc: 'M520 444 Q640 498 760 444' }
  };
  function place(node, xy) { node.style.left = xy[0] / 12.8 + '%'; node.style.top = xy[1] / 6 + '%'; return node; }
  function buildMap() {
    paths.forEach(function (p) {
      var L = LAYOUT[p.key]; if (!L) return;
      var hx = L.hub[0], hy = L.hub[1], below = p.key === 'learning';
      var g = draw('g', { 'data-branch': p.key, style: 'color:' + color(p) }, lines);
      draw('path', { d: 'M640 258 Q' + (hx + 640) / 2 + ' ' + hy + ' ' + hx + ' ' + hy, class: 'gmap-trunk' }, g);
      draw('circle', { cx: hx, cy: hy, r: 23, class: 'gmap-halo' }, g);
      draw('circle', { cx: hx, cy: hy, r: 10.5, class: 'gmap-node' }, g);
      draw('circle', { cx: hx, cy: hy, r: 3, class: 'gmap-dot' }, g);
      draw('path', { d: L.arc, class: 'gmap-arc' }, g);
      var icon = draw('svg', { viewBox: '0 0 24 24', 'aria-hidden': 'true' }); draw('path', { d: p.icon }, icon);
      wheel.appendChild(place(el('button', { type: 'button', class: 'gmap-label', 'data-branch': p.key, style: '--c:' + color(p), onclick: function () { go(p.key); } }, [icon, el('span', {}, [el('b', { text: p.title }), el('small', { text: L.en, lang: 'en', 'aria-hidden': 'true' })])]), L.label));
      p.goals.forEach(function (goal, i) {
        var x = L.first[0] + L.gap[0] * i, y = L.first[1] + L.gap[1] * i, ex = below ? x : x + (x > 640 ? -84 : 84), ey = below ? y - 21 : y;
        draw('path', { class: 'gmap-link', d: below ? 'M' + hx + ' ' + hy + ' C' + hx + ' ' + (hy + 50) + ' ' + x + ' ' + (ey - 38) + ' ' + ex + ' ' + ey : 'M' + hx + ' ' + hy + ' C' + (hx + (ex - hx) * .42) + ' ' + hy + ' ' + (ex - (ex - hx) * .27) + ' ' + ey + ' ' + ex + ' ' + ey }, g);
        draw('circle', { cx: ex, cy: ey, r: 3.5, class: 'gmap-node' }, g);
        // كل خط صغير أداة (طويل) أو مادة (متوسط) أو خدمة من المتجر (قصير)، ويمتلئ لونه حين تنهيه.
        var bars = el('span', { class: 'gmap-bars', 'aria-hidden': 'true' }, goal.items.map(function (it) { return el('i', { 'data-ref': it.ref, title: it.type + ': ' + it.title, style: 'height:' + (fromStore(it) ? 5 : it.inside ? 13 : 9) + 'px' }); }));
        wheel.appendChild(place(el('button', { type: 'button', class: 'gmap-goal', 'data-branch': p.key, 'data-goal': goal.key, style: '--c:' + color(p), onclick: function () { go(p.key, goal.key); } }, [el('span', { text: goal.title }), bars]), [x, y]));
      });
    });
  }

  function finished(goal) { var need = steps(goal.items); return need.length > 0 && count(need) === need.length; }
  function refresh() {
    var total = 0, done = 0;
    paths.forEach(function (p) { p.goals.forEach(function (g) {
      var ok = finished(g); total++; if (ok) done++;
      root.querySelectorAll('.gmap-goal[data-branch="' + p.key + '"][data-goal="' + g.key + '"],[data-path="' + p.key + '"] details[data-goal="' + g.key + '"]').forEach(function (n) { n.classList.toggle('is-done', ok); });
    }); });
    $('[data-done]').textContent = done;
    $('[data-ring]').setAttribute('stroke-dasharray', (total ? done / total * 126 : 0) + ' 126');
    wheel.querySelectorAll('[data-ref]').forEach(function (b) { b.classList.toggle('is-done', marks.indexOf(b.dataset.ref) >= 0); });
    wheel.querySelectorAll('[data-branch]').forEach(function (b) { b.classList.toggle('is-dim', !!at.path && b.dataset.branch !== at.path); b.classList.toggle('is-on', !!at.goal && b.dataset.branch === at.path && b.dataset.goal === at.goal); });
    panel.querySelectorAll('[data-refs]').forEach(function (box) {
      var refs = JSON.parse(box.dataset.refs), n = refs.filter(function (r) { return marks.indexOf(r) >= 0; }).length;
      if (box.type === 'checkbox') { box.checked = n === refs.length; box.indeterminate = n > 0 && n < refs.length; }
      else if (box.tagName === 'BUTTON') box.textContent = n === refs.length ? 'تم إنجازه. أعد فتحه' : 'خلّصت هذا';
      else box.textContent = n + ' من ' + refs.length;
    });
  }
  function refs(items) { return JSON.stringify(items.map(function (i) { return i.ref; })); }
  function check(items, label) { return el('input', { type: 'checkbox', 'data-refs': refs(items), 'aria-label': 'أنجزت: ' + label, onchange: function (e) { toggle(items, e.target.checked); } }); }
  function doneButton(items) { return el('button', { type: 'button', class: 'gmap-done', 'data-refs': refs(items), onclick: function () { toggle(items, count(items) !== items.length); } }); }

  /* اللوحة نافذة فوق الصفحة: ما تحتها لا يستقبل التركيز ما دامت مفتوحة. */
  function lock(on) {
    document.documentElement.classList.toggle('gmap-locked', on);
    document.querySelectorAll('.site-header,.site-footer,.sale-banner,.home-quick,.home-body,.gmap-stage').forEach(function (n) { n.inert = on; });
  }

  function renderPanel() {
    var p = pathOf(at.path);
    if (!p) { panel.hidden = true; panel.replaceChildren(); root.classList.remove('is-open', 'is-tool'); lock(false); return; }
    var goal = goalOf(p, at.goal), item = goal && goal.items.filter(function (i) { return i.ref === at.item; })[0], body = [];
    var head = el('div', { class: 'gmap-panel-bar' }, [el('button', { type: 'button', class: 'gmap-btn', onclick: back }, [document.createTextNode('رجوع '), el('kbd', { text: 'Esc' })]), item && el('a', { class: 'gmap-btn', href: item.url, text: 'افتح في صفحة كاملة' })]);
    var title = el('h2', { tabindex: '-1', text: (item || goal || p).title });
    if (item) {
      var frame = el('iframe', { src: item.url, title: item.title, class: 'is-loading' });
      frame.addEventListener('load', function () {
        frame.classList.remove('is-loading');
        // الدخول والمتجر وكل ما ليس أداة يفتح في الصفحة نفسها، لا داخل اللوحة.
        try { var l = frame.contentWindow.location; if (l.href !== 'about:blank' && !/^\/tools\//.test(l.pathname)) window.location.href = l.href; } catch (e) { /* صفحة خارجية */ }
      });
      body = [title, frame];
    } else if (goal) {
      body = [title, el('p', { class: 'gmap-lead', text: goal.question }), el('ul', { class: 'gmap-items' }, goal.items.map(function (i) {
        var inner = [el('b', { text: i.title }), el('span', { class: 'gmap-type', text: i.type }), el('small', { text: i.description })];
        return el('li', {}, [fromStore(i) ? el('i', { class: 'gmap-paid', 'aria-hidden': 'true' }) : check([i], i.title), i.inside ? el('button', { type: 'button', onclick: function () { go(p.key, goal.key, i.ref); } }, inner) : el('a', { href: i.url }, inner)]);
      }))];
    } else {
      body = [title, el('p', { class: 'gmap-lead' }, [document.createTextNode(p.description + ' أنجزت '), el('b', { 'data-refs': refs(itemsOf(p)) })]), el('ul', { class: 'gmap-items' }, p.goals.map(function (g) {
        return el('li', {}, [check(steps(g.items), g.title), el('button', { type: 'button', onclick: function () { go(p.key, g.key); } }, [el('b', { text: g.title }), el('span', { class: 'gmap-type', 'data-refs': refs(steps(g.items)) }), el('small', { text: g.question })])]);
      }))];
    }
    panel.style.setProperty('--map-now', color(p));
    panel.replaceChildren.apply(panel, [head].concat(body, [el('p', { class: 'gmap-note small', 'data-note': '', role: 'status', text: root.dataset.save ? '' : 'تقدّمك محفوظ في هذا المتصفح. مع حساب مجاني تجده في أي جهاز.' }), item || goal ? doneButton(item ? [item] : steps(goal.items)) : null].filter(Boolean)));
    panel.hidden = false; panel.scrollTop = 0;
    root.classList.add('is-open'); root.classList.toggle('is-tool', !!item);
    lock(true);
    title.focus({ preventScroll: true });
  }

  var previousAnimatedPath = null;
  function animateSelection() {
    if (at.path !== previousAnimatedPath && at.path && window.gsap && !(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) {
      var branch = lines.querySelector('[data-branch="' + at.path + '"]');
      if (branch) window.gsap.fromTo(branch.querySelectorAll('.gmap-trunk,.gmap-link'), {opacity:.12}, {opacity:1,duration:.36,stagger:.035,ease:'power2.out',clearProps:'opacity',overwrite:true});
    }
    previousAnimatedPath = at.path;
  }
  function show(path, goal, item) {
    var p = pathOf(path), g = goalOf(p, goal), i = g && g.items.filter(function (x) { return x.ref === item && x.inside; })[0];
    if (p && !at.path) opener = document.activeElement;
    at = { path: p ? p.key : null, goal: g ? g.key : null, item: i ? i.ref : null };
    renderPanel(); refresh(); animateSelection();
    if (!p && opener && document.contains(opener)) opener.focus({ preventScroll: true });
  }
  function go(path, goal, item) {
    show(path, goal, item);
    var hash = at.path ? '#map/' + [at.path, at.goal, at.item].filter(Boolean).map(encodeURIComponent).join('/') : location.pathname + location.search;
    if (at.path ? location.hash !== hash : location.hash.indexOf('#map/') === 0) history.pushState(null, '', hash);
    if (at.goal && window.atharEvent) window.atharEvent(at.item ? 'map.tool' : 'map.goal', { path: at.path, goal: at.goal, item: at.item });
  }
  function back() { if (at.item) go(at.path, at.goal); else if (at.goal) go(at.path); else go(); }
  function fromUrl() { var h = location.hash.indexOf('#map/') === 0 ? location.hash.slice(5).split('/') : []; try { show.apply(null, h.map(decodeURIComponent)); } catch (e) { show(); } }

  /* البحث يتجاهل الهمزات والتاء المربوطة. */
  function plain(s) { return s.toLowerCase().replace(/[\u064B-\u0652]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي'); }
  function results(q) {
    var box = find.querySelector('[data-results]'), words = plain(q).split(/\s+/).filter(Boolean), out = [], seen = {};
    paths.forEach(function (p) { p.goals.forEach(function (g) {
      var hit = function (s) { return words.every(function (w) { return plain(s).indexOf(w) >= 0; }); };
      if (!words.length || hit(g.title + ' ' + g.question)) out.push([g.title, p.title, function () { go(p.key, g.key); }, null]);
      if (words.length) g.items.forEach(function (i) { if (!seen[i.ref] && hit(i.title + ' ' + i.description)) { seen[i.ref] = 1; out.push([i.title, i.type, function () { go(p.key, g.key, i.ref); }, i.inside ? null : i.url]); } });
    }); });
    box.replaceChildren.apply(box, out.length ? out.slice(0, 8).map(function (r) { var kids = [el('b', { text: r[0] }), el('small', { text: r[1] })]; return r[3] ? el('a', { href: r[3] }, kids) : el('button', { type: 'button', onclick: function () { find.close(); r[2](); } }, kids); }) : [el('p', { class: 'muted', text: 'لا شيء في الخريطة بهذا الاسم.' })]);
  }
  function openFind() { var i = find.querySelector('input'); i.value = ''; results(''); find.showModal(); i.focus(); }

  buildMap();
  [$('.gmap-progress'), $('[data-find]')].forEach(function (n) { n.hidden = false; });
  root.classList.add('is-live');
  $('[data-center]').addEventListener('click', function () { go('learning', 'start'); });
  $('[data-find]').addEventListener('click', openFind);
  find.querySelector('[data-close]').addEventListener('click', function () { find.close(); });
  find.addEventListener('click', function (e) { if (e.target === find) find.close(); });
  find.querySelector('input').addEventListener('input', function (e) { results(e.target.value); });
  // الضغط خارج اللوحة يغلقها.
  root.addEventListener('click', function (e) { if (e.target === root && at.path) go(); });
  $('.gmap-list').addEventListener('click', function (e) { var s = e.target.closest('summary'); if (!s) return; e.preventDefault(); go(s.closest('[data-path]').dataset.path, s.parentNode.dataset.goal); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Tab' && at.path && !find.open) {
      var controls = Array.from(panel.querySelectorAll('a[href],button,input,iframe,[tabindex="0"]')).filter(function(n){return !n.disabled&&!n.hidden;});
      if (controls.length && e.shiftKey && (document.activeElement === controls[0] || document.activeElement === panel.querySelector('h2'))) { e.preventDefault(); controls[controls.length-1].focus(); }
      else if (controls.length && !e.shiftKey && document.activeElement === controls[controls.length-1]) { e.preventDefault(); controls[0].focus(); }
    }
    if (e.ctrlKey || e.metaKey || e.altKey || find.open || /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) && e.target.type !== 'checkbox') return;
    if (e.key === 'Escape' && at.path) back();
    else if (e.code === 'KeyF' && root.getBoundingClientRect().bottom > 80) { e.preventDefault(); openFind(); }
  });
  window.addEventListener('popstate', fromUrl);
  fromUrl();
})();

