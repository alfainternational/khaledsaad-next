/* الرئيسية: تصفية الأدوات والمسارات والقوالب داخل الصفحة. بدونه تبقى كل البطاقات ظاهرة وروابطها تعمل. */
(function () {
  'use strict';
  function plain(s) { return s.toLowerCase().replace(/[\u064B-\u0652]/g, '').replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي'); }
  document.querySelectorAll('[data-catalog]').forEach(function (box) {
    var items = Array.prototype.slice.call(box.querySelectorAll('.home-grid > *')), limit = +box.dataset.limit || items.length;
    var chips = box.querySelector('[data-filters]'), search = box.querySelector('[data-search]'), more = box.querySelector('[data-more]'), empty = box.querySelector('[data-empty]');
    var filter = 'الكل', open = false, moreText = more && more.textContent;
    function render() {
      var q = search ? plain(search.value.trim()) : '', hits = 0, narrowed = filter !== 'الكل' || q;
      items.forEach(function (item) {
        var hit = (filter === 'الكل' || item.dataset.cat === filter) && (!q || plain(item.textContent).indexOf(q) >= 0);
        if (hit) hits++;
        item.hidden = !hit || (!narrowed && !open && hits > limit);
        item.removeAttribute('data-extra');
      });
      if (empty) empty.hidden = hits > 0;
      if (more) { more.hidden = !!narrowed || items.length <= limit; more.textContent = open ? more.dataset.less : moreText; more.setAttribute('aria-expanded', String(open)); }
    }
    if (chips) ['الكل'].concat(JSON.parse(chips.dataset.filters)).forEach(function (name) {
      var b = document.createElement('button'); b.type = 'button'; b.className = 'chip'; b.textContent = name; b.setAttribute('aria-pressed', String(name === filter));
      b.addEventListener('click', function () { filter = name; chips.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', String(x === b)); }); render(); });
      chips.appendChild(b);
    });
    if (search) { search.hidden = false; search.addEventListener('input', render); }
    if (more) more.addEventListener('click', function () { open = !open; render(); });
    render();
  });
})();
