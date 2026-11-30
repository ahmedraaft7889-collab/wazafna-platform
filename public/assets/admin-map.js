/* خريطة الزوار في صفحة أناليتكس: SVG من غير مكتبات.
 * الخريطة نفسها (public/assets/world-map.svg) بتتحمل مرة، والنقط من <script id="geo-data"> اللي بيتحدث مع الصفحة. */
(function () {
  var W = 2000, k = W / (2 * Math.PI), merc = function (lat) { return Math.log(Math.tan(Math.PI / 4 + lat * Math.PI / 360)); };
  var Y0 = k * merc(80);
  function xy(lat, lon) { lat = Math.max(-58, Math.min(80, lat)); return [(lon + 180) / 360 * W, Y0 - k * merc(lat)]; }
  var REGIONS = { gulf: [[34, 32], [58, 15]], me: [[22, 40], [62, 11]], world: [[-170, 78], [190, -56]] };
  var NS = 'http://www.w3.org/2000/svg';
  var state = { mode: 'range', vb: null, svg: null, H: 1173 };
  var host, svg, gC, gP, tip, mapText = null;
  var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

  function el(n, a, p) { var e = document.createElementNS(NS, n); for (var i in a) e.setAttribute(i, a[i]); if (p) p.appendChild(e); return e; }
  function data() { try { return JSON.parse(document.getElementById('geo-data').textContent); } catch (e) { return { range: [], live: [] }; } }
  function fmt(n) { return Number(n).toLocaleString('en-US'); }

  function setVB(v, animate) {
    var ar = host.clientWidth / Math.max(1, host.clientHeight);
    // نحافظ على نسبة العرض للطول بتاعة المربع
    var cx = v[0] + v[2] / 2, cy = v[1] + v[3] / 2, w = v[2], h = v[3];
    if (w / h > ar) h = w / ar; else w = h * ar;
    w = Math.min(Math.max(w, 60), W * 1.2); h = w / ar;
    var nv = [cx - w / 2, cy - h / 2, w, h];
    if (animate && state.vb && !reduce) {
      var from = state.vb.slice(), t0 = performance.now();
      (function step(t) {
        var p = Math.min(1, (t - t0) / 450), e = 1 - Math.pow(1 - p, 3);
        state.vb = from.map(function (f, i) { return f + (nv[i] - f) * e; }); apply();
        if (p < 1) requestAnimationFrame(step);
      })(t0);
    } else { state.vb = nv; apply(); }
  }
  function apply() { svg.setAttribute('viewBox', state.vb.join(' ')); sizeMarks(); }
  function unit() { return state.vb[2] / Math.max(1, host.clientWidth); }
  function fit(box) { var a = xy(box[0][1], box[0][0]), b = xy(box[1][1], box[1][0]); return [a[0], a[1], b[0] - a[0], b[1] - a[1]]; }

  function sizeMarks() {
    var u = unit();
    Array.prototype.forEach.call(gP.querySelectorAll('[data-r]'), function (c) { c.setAttribute('r', c.getAttribute('data-r') * u); });
    Array.prototype.forEach.call(gP.querySelectorAll('.pulse'), function (c) { c.setAttribute('r', c.getAttribute('data-r0') * u); c.style.strokeWidth = 2 * u; });
    // الأسامي: الأكبر الأول، ولو قريبة من اسم ظاهر بتستخبى
    var shown = [];
    Array.prototype.slice.call(gP.querySelectorAll('text')).sort(function (a, b) { return b.__n - a.__n; }).forEach(function (t) {
      t.setAttribute('font-size', 12 * u); t.setAttribute('dy', -(+t.getAttribute('data-off') + 5) * u); t.style.strokeWidth = 3 * u;
      var x = t.__x / u, y = t.__y / u, hit = shown.some(function (s) { return Math.abs(s[0] - x) < 56 && Math.abs(s[1] - y) < 22; });
      t.style.display = hit ? 'none' : ''; if (!hit) shown.push([x, y]);
    });
    gC.style.strokeWidth = 0.7 * u;
  }

  function render() {
    if (!svg) return;
    var d = data(), pts = state.mode === 'live' ? d.live : d.range, total = 0, byC = {};
    pts.forEach(function (p) { total += p.n; byC[p.cc] = (byC[p.cc] || 0) + p.n; });
    var cmax = Math.max.apply(null, Object.keys(byC).map(function (c) { return byC[c]; }).concat([1]));
    // تلوين الدول حسب عدد الزوار
    Array.prototype.forEach.call(gC.children, function (c) {
      var n = byC[(c.id || '').slice(2)] || 0;
      c.setAttribute('class', n ? 'has s' + Math.min(4, Math.ceil(Math.sqrt(n / cmax) * 4)) : '');
      c.__n = n;
    });
    gP.textContent = '';
    var max = Math.max.apply(null, pts.map(function (p) { return p.n; }).concat([1]));
    pts.slice().reverse().forEach(function (p, iRev) {
      var i = pts.length - 1 - iRev, q = xy(p.lat, p.lon), r = 4 + Math.sqrt(p.n / max) * 22;
      var g = el('g', { class: 'pt' + (p.city ? '' : ' cc'), tabindex: 0, transform: 'translate(' + q[0] + ' ' + q[1] + ')' }, gP);
      if (state.mode === 'live' && !reduce) el('circle', { class: 'pulse', 'data-r0': r }, g);
      el('circle', { 'data-r': r, class: 'dot' }, g);
      if (i < 10 && (p.city || p.country)) { var t = el('text', { 'data-off': r, 'text-anchor': 'middle' }, g); t.textContent = p.city || p.country; t.__n = p.n; t.__x = q[0]; t.__y = q[1]; }
      g.__p = p; g.__pct = total ? Math.round(p.n / total * 100) : 0;
    });
    sizeMarks();
    var sum = document.getElementById('geo-sum');
    if (sum) sum.textContent = pts.length ? fmt(total) + ' زائر · ' + Object.keys(byC).length + ' دولة · ' + pts.filter(function (p) { return p.city; }).length + ' مدينة' : 'مفيش زوار في الفترة دي';
    list(pts, total);
  }

  function list(pts, total) {
    var ol = document.getElementById('geo-list'); if (!ol) return;
    ol.textContent = '';
    var max = pts.length ? pts[0].n : 1;
    pts.slice(0, 12).forEach(function (p) {
      var li = document.createElement('li'), b = document.createElement('button');
      b.type = 'button'; b.className = 'geo-row';
      b.innerHTML = '<span class="nm"></span><span class="ct"></span><span class="bar"><i style="width:' + Math.max(3, Math.round(p.n / max * 100)) + '%"></i></span><b></b>';
      b.querySelector('.nm').textContent = p.city || p.country;
      b.querySelector('.ct').textContent = p.city ? p.country : 'المدينة مش معروفة';
      b.querySelector('b').textContent = fmt(p.n);
      b.title = (total ? Math.round(p.n / total * 100) : 0) + '% من الزوار';
      b.onclick = function () { var q = xy(p.lat, p.lon), w = 260; setVB([q[0] - w / 2, q[1] - w / 3, w, w / 1.6], true); };
      li.appendChild(b); ol.appendChild(li);
    });
  }

  function showTip(e, html) {
    tip.innerHTML = html; tip.hidden = false;
    var r = host.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
    tip.style.left = Math.min(Math.max(x, 80), r.width - 80) + 'px'; tip.style.top = (y - 12) + 'px';
  }
  function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  function build(text) {
    host.innerHTML = '';
    var tmp = new DOMParser().parseFromString(text, 'image/svg+xml').documentElement;
    state.H = +tmp.getAttribute('viewBox').split(' ')[3];
    svg = el('svg', { class: 'geo-svg', role: 'img', 'aria-label': 'خريطة أماكن الزوار' }, host);
    gC = el('g', { class: 'geo-c' }, svg);
    Array.prototype.forEach.call(tmp.querySelectorAll('path'), function (p) { gC.appendChild(document.importNode(p, true)); });
    gP = el('g', { class: 'geo-p' }, svg);
    tip = document.createElement('div'); tip.className = 'geo-tip'; tip.hidden = true; host.appendChild(tip);
    var z = document.createElement('div'); z.className = 'geo-zoom';
    z.innerHTML = '<button type="button" data-z="in" aria-label="قرّب">+</button><button type="button" data-z="out" aria-label="بعّد">−</button>';
    host.appendChild(z);
    z.onclick = function (e) { var b = e.target.closest('button'); if (b) zoom(b.dataset.z === 'in' ? 0.6 : 1.6); };

    svg.addEventListener('mousemove', function (e) {
      var g = e.target.closest('.pt');
      if (g) return showTip(e, '<b>' + esc(g.__p.city || g.__p.country) + '</b>' + (g.__p.city ? '<span>' + esc(g.__p.country) + '</span>' : '<span>المدينة مش معروفة</span>') + '<em>' + fmt(g.__p.n) + ' زائر · ' + g.__pct + '%</em>');
      var c = e.target.closest('path');
      if (c && c.__n) return showTip(e, '<b>' + esc(c.getAttribute('data-n')) + '</b><em>' + fmt(c.__n) + ' زائر</em>');
      if (c) return showTip(e, '<b>' + esc(c.getAttribute('data-n')) + '</b><span>مفيش زوار</span>');
      tip.hidden = true;
    });
    svg.addEventListener('mouseleave', function () { tip.hidden = true; });

    // تقريب بالعجلة وسحب بالماوس/الصباع
    svg.addEventListener('wheel', function (e) { e.preventDefault(); zoom(e.deltaY > 0 ? 1.25 : 0.8, e); }, { passive: false });
    var drag = null, pts = {};
    svg.addEventListener('pointerdown', function (e) { pts[e.pointerId] = e; svg.setPointerCapture(e.pointerId); drag = { x: e.clientX, y: e.clientY, vb: state.vb.slice(), d: null }; tip.hidden = true; });
    svg.addEventListener('pointermove', function (e) {
      if (!drag || !pts[e.pointerId]) return;
      pts[e.pointerId] = e;
      var ids = Object.keys(pts);
      if (ids.length === 2) {
        var a = pts[ids[0]], b = pts[ids[1]], d = Math.hypot(a.clientX - b.clientX, a.clientY - b.clientY);
        if (drag.d) zoom(drag.d / d, { clientX: (a.clientX + b.clientX) / 2, clientY: (a.clientY + b.clientY) / 2 });
        drag.d = d; return;
      }
      var u = drag.vb[2] / host.clientWidth;
      state.vb = [drag.vb[0] - (e.clientX - drag.x) * u, drag.vb[1] - (e.clientY - drag.y) * u, drag.vb[2], drag.vb[3]]; apply();
      host.classList.add('dragging');
    });
    function up(e) { delete pts[e.pointerId]; if (!Object.keys(pts).length) { drag = null; host.classList.remove('dragging'); } else drag = { x: e.clientX, y: e.clientY, vb: state.vb.slice(), d: null }; }
    svg.addEventListener('pointerup', up); svg.addEventListener('pointercancel', up);

    var start = state.vb || fit(REGIONS.me);
    state.vb = null; setVB(start); render();
  }

  function zoom(f, e) {
    var v = state.vb, r = host.getBoundingClientRect();
    var px = e ? (e.clientX - r.left) / r.width : 0.5, py = e ? (e.clientY - r.top) / r.height : 0.5;
    var w = Math.min(Math.max(v[2] * f, 60), W * 1.2), h = w * v[3] / v[2];
    setVB([v[0] + (v[2] - w) * px, v[1] + (v[3] - h) * py, w, h], !e);
  }

  function controls() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-geo-mode]'), function (b) {
      b.setAttribute('aria-pressed', b.dataset.geoMode === state.mode);
      b.onclick = function () { state.mode = b.dataset.geoMode; controls(); render(); };
    });
    Array.prototype.forEach.call(document.querySelectorAll('[data-geo-region]'), function (b) {
      b.onclick = function () { setVB(fit(REGIONS[b.dataset.geoRegion]), true); };
    });
  }

  function init() {
    host = document.getElementById('geo-map');
    if (!host) return;
    controls();
    if (mapText) { if (!host.querySelector('svg')) build(mapText); else render(); return; }
    fetch(host.dataset.src).then(function (r) { return r.text(); }).then(function (t) { mapText = t; build(t); })
      .catch(function () { host.innerHTML = '<p class="empty">الخريطة ماتحمّلتش. اعمل ريفريش.</p>'; });
  }
  document.addEventListener('DOMContentLoaded', init);
  // التحديث اللحظي بيبدّل محتوى الصفحة: الخريطة نفسها بتفضل (data-live-keep) وإحنا نرسم النقط الجديدة
  document.addEventListener('live:swap', function () { controls(); render(); });
  window.addEventListener('resize', function () { if (svg && state.vb) setVB(state.vb); });
})();
