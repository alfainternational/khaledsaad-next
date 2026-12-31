/* خريطة النمو: العجلة واللوحة الجانبية. الصفحة تعمل بدونه: القائمة نفسها روابط عادية. */
(function () {
  'use strict';
  var root = document.getElementById('map'), data = document.getElementById('gmap-data');
  if (!root || !data) return;
  var paths = JSON.parse(data.textContent), $ = function (s) { return root.querySelector(s); };
  var stage = $('.gmap-stage'), panel = $('.gmap-panel'), wheel = $('.gmap-wheel'), svg = $('svg'), tabs = $('.gmap-tabs'), goals = $('.gmap-goals'), crumbs = $('.gmap-crumbs'), find = $('.gmap-find');
  var intro = { title: $('[data-title]').textContent, text: $('[data-description]').textContent };
  var STORE = 'athar-map', turn = 0, at = { path: null, goal: null, item: null }, opener = null;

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
  // المنتجات المدفوعة تظهر للاختيار فقط، ولا تُحسب خطوةً ينقص التقدّمُ بدونها.
  function steps(items) { return items.filter(function (i) { return i.type !== 'مدفوع'; }); }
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
    save(refs, done).catch(function () { marks = before; refresh(); panel.querySelector('[data-note]').textContent = 'لم يُحفظ التغيير. تحقق من الاتصال وحاول مرة أخرى.'; });
  }

  /* العجلة: كل خط في العمود أداة أو مادة، ويمتلئ حين تنهيها. */
  var CX = 600, CY = 500, STEP = 42, groups = {};
  function point(r, deg) { var a = (deg - 90) * Math.PI / 180; return [CX + r * Math.cos(a), CY + r * Math.sin(a)]; }
  function buildWheel() {
    [150, 232, 408].forEach(function (r) { draw('circle', { cx: CX, cy: CY, r: r, class: 'gmap-ring' }, svg); });
    paths.forEach(function (p) {
      var g = draw('g', { class: 'gmap-sector', style: 'color:' + color(p) }, svg), node = point(150, 0), n = p.goals.length;
      var a = point(408, -STEP / 2 + 1.5), b = point(408, STEP / 2 - 1.5);
      draw('path', { d: 'M' + point(0, 0) + ' L' + point(445, -STEP / 2) + ' A445 445 0 0 1 ' + point(445, STEP / 2) + ' Z', class: 'gmap-hit' }, g);
      draw('line', { x1: CX, y1: CY, x2: node[0], y2: node[1], class: 'gmap-link' }, g);
      draw('path', { d: 'M' + a + ' A408 408 0 0 1 ' + b, class: 'gmap-arc' }, g);
      p.goals.forEach(function (goal, i) {
        var deg = (i - (n - 1) / 2) * (n > 4 ? 7.6 : 9), foot = point(232, deg), c1 = point(195, 0), c2 = point(190, deg);
        var col = draw('g', { class: 'gmap-col', 'data-goal': goal.key }, g);
        draw('path', { d: 'M' + node + ' C' + c1 + ' ' + c2 + ' ' + foot, class: 'gmap-link' }, col);
        draw('rect', { x: CX - 16, y: CY - 400, width: 32, height: 165, transform: 'rotate(' + deg + ' ' + CX + ' ' + CY + ')', class: 'gmap-hit' }, col);
        draw('title', {}, col).textContent = goal.title;
        goal.items.forEach(function (item, j) {
          var y = CY - 246 - j * 25;
          // مربع: أداة تعمل هنا. دائرة: مادة للقراءة.
          var cell = draw('rect', { x: CX - (item.inside ? 11 : 9), y: y - 18, width: item.inside ? 22 : 18, height: 18, rx: item.inside ? 4 : 9, transform: 'rotate(' + deg + ' ' + CX + ' ' + CY + ')', class: 'gmap-cell', 'data-ref': item.ref }, col);
          draw('title', {}, cell).textContent = item.type + ': ' + item.title;
        });
        col.addEventListener('click', function (e) { if (at.path === p.key || current() === p.key) { e.stopPropagation(); go(p.key, goal.key); } });
      });
      draw('circle', { cx: node[0], cy: node[1], r: 22, class: 'gmap-halo' }, g);
      draw('circle', { cx: node[0], cy: node[1], r: 12, class: 'gmap-node' }, g);
      draw('text', { x: CX, y: CY - 422, 'text-anchor': 'middle', class: 'gmap-label' }, g).textContent = p.title;
      g.addEventListener('click', function () { go(p.key); });
      groups[p.key] = g;
    });
    draw('circle', { cx: CX, cy: CY, r: 52, class: 'gmap-core' }, svg);
    draw('text', { x: CX, y: CY + 7, 'text-anchor': 'middle', class: 'gmap-core-label' }, svg).textContent = 'مشروعي';
  }
  function current() { return paths[turn].key; }
  function spin() {
    paths.forEach(function (p, i) {
      var half = Math.floor(paths.length / 2), slot = ((i - turn + half) % paths.length + paths.length) % paths.length - half, g = groups[p.key];
      // الاتجاه عربي: المسار التالي على اليسار.
      g.style.transform = 'rotate(' + (-slot * STEP) + 'deg)';
      g.classList.toggle('is-on', slot === 0);
      g.style.opacity = slot === 0 ? 1 : Math.abs(slot) === 1 ? .75 : .45;
    });
  }

  function refresh() {
    var all = {}; paths.forEach(function (p) { itemsOf(p).forEach(function (i) { all[i.ref] = i; }); });
    all = Object.keys(all).map(function (k) { return all[k]; });
    var done = count(all);
    $('[data-done]').textContent = done;
    $('.gmap-progress u').style.width = (all.length ? done / all.length * 100 : 0) + '%';
    svg.querySelectorAll('.gmap-cell').forEach(function (c) { c.classList.toggle('is-done', marks.indexOf(c.dataset.ref) >= 0); });
    svg.querySelectorAll('.gmap-col').forEach(function (c) { c.classList.toggle('is-on', c.dataset.goal === at.goal && c.parentNode === groups[at.path]); });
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

  function renderHead() {
    var p = at.path ? pathOf(at.path) : null, shown = paths[turn];
    $('[data-title]').textContent = p ? p.title : intro.title;
    $('[data-description]').textContent = p ? p.description : intro.text;
    $('.gmap-help').hidden = !!p;
    root.style.setProperty('--map-now', color(shown));
    tabs.replaceChildren.apply(tabs, paths.map(function (x) { return el('button', { type: 'button', style: '--dot:' + color(x), 'aria-pressed': String(x === (p || (wheelShown() ? shown : null))), text: x.title, onclick: function () { go(x.key); } }); }));
    goals.hidden = !wheelShown();
    goals.replaceChildren.apply(goals, shown.goals.map(function (g) { return el('button', { type: 'button', 'aria-pressed': String(at.path === shown.key && at.goal === g.key), onclick: function () { go(shown.key, g.key); } }, [document.createTextNode(g.title + ' '), el('small', { text: String(g.items.length) })]); }));
    var goal = goalOf(p, at.goal), item = goal && goal.items.filter(function (i) { return i.ref === at.item; })[0];
    var trail = p ? [['الخريطة', null], [p.title, [p.key]], goal && [goal.title, [p.key, goal.key]], item && [item.title, []]].filter(Boolean) : [];
    crumbs.replaceChildren.apply(crumbs, trail.map(function (c, i) { return i === trail.length - 1 ? el('b', { text: c[0], 'aria-current': 'true' }) : el('button', { type: 'button', text: c[0], onclick: function () { go.apply(null, c[1] || []); } }); }));
    root.querySelectorAll('.gmap-card').forEach(function (c) { c.classList.toggle('is-on', c.dataset.path === at.path); });
  }
  function wheelShown() { return getComputedStyle(wheel).display !== 'none'; }

  function renderPanel() {
    var p = pathOf(at.path);
    if (!p) { panel.hidden = true; panel.replaceChildren(); root.classList.remove('is-open', 'is-tool'); document.documentElement.classList.remove('gmap-locked'); return; }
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
        return el('li', {}, [i.type === 'مدفوع' ? el('i', { class: 'gmap-paid', 'aria-hidden': 'true' }) : check([i], i.title), i.inside ? el('button', { type: 'button', onclick: function () { go(p.key, goal.key, i.ref); } }, inner) : el('a', { href: i.url }, inner)]);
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
    document.documentElement.classList.toggle('gmap-locked', !wheelShown());
    title.focus({ preventScroll: true });
  }

  function show(path, goal, item) {
    var p = pathOf(path), g = goalOf(p, goal), i = g && g.items.filter(function (x) { return x.ref === item && x.inside; })[0];
    if (p && !at.path) opener = document.activeElement;
    at = { path: p ? p.key : null, goal: g ? g.key : null, item: i ? i.ref : null };
    if (p) turn = paths.indexOf(p);
    spin(); renderPanel(); renderHead(); refresh();
    if (!p && opener && document.contains(opener)) opener.focus({ preventScroll: true });
  }
  function go(path, goal, item) {
    show(path, goal, item);
    var hash = at.path ? '#map/' + [at.path, at.goal, at.item].filter(Boolean).map(encodeURIComponent).join('/') : location.pathname + location.search;
    if (at.path ? location.hash !== hash : location.hash) history.pushState(null, '', hash);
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

  buildWheel();
  [tabs, wheel, $('.gmap-progress'), $('[data-find]')].forEach(function (n) { n.hidden = false; });
  root.classList.add('is-live');
  $('[data-find]').addEventListener('click', openFind);
  find.querySelector('[data-close]').addEventListener('click', function () { find.close(); });
  find.addEventListener('click', function (e) { if (e.target === find) find.close(); });
  find.querySelector('input').addEventListener('input', function (e) { results(e.target.value); });
  function step(by) { turn = (turn + by + paths.length) % paths.length; if (at.path) go(paths[turn].key); else { spin(); renderHead(); } }
  root.querySelectorAll('[data-turn]').forEach(function (b) { b.addEventListener('click', function () { step(+b.dataset.turn); }); });
  var from = null;
  wheel.addEventListener('pointerdown', function (e) { from = e.clientX; });
  wheel.addEventListener('pointerup', function (e) { if (from !== null && Math.abs(e.clientX - from) > 60) { step(e.clientX > from ? 1 : -1); wheel.dataset.dragged = '1'; setTimeout(function () { delete wheel.dataset.dragged; }, 0); } from = null; });
  wheel.addEventListener('click', function (e) { if (wheel.dataset.dragged) { e.stopPropagation(); e.preventDefault(); } }, true);
  $('.gmap-list').addEventListener('click', function (e) { var s = e.target.closest('summary'); if (!s) return; e.preventDefault(); go(s.closest('[data-path]').dataset.path, s.parentNode.dataset.goal); });
  document.addEventListener('keydown', function (e) {
    if (e.ctrlKey || e.metaKey || e.altKey || find.open || /^(INPUT|TEXTAREA|SELECT)$/.test(e.target.tagName) && e.target.type !== 'checkbox') return;
    if (e.key === 'Escape' && at.path) back();
    else if (e.code === 'KeyF' && root.getBoundingClientRect().bottom > 80) { e.preventDefault(); openFind(); }
  });
  window.addEventListener('popstate', fromUrl);
  var wide = wheelShown(); window.addEventListener('resize', function () { if (wide !== wheelShown()) { wide = !wide; renderHead(); document.documentElement.classList.toggle('gmap-locked', !!at.path && !wide); } });
  fromUrl();
})();
