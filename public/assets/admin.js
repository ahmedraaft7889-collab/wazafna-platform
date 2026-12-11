/* وظفنا: محرر المحتوى + تحليل السيو اللايف. من غير مكتبات. */
(function () {
  'use strict';
  var csrf = (document.querySelector('meta[name=csrf-token]') || {}).content;
  var lastRange = null;
  var activeEditor = null;

  // ------------------------------------------------------------------ تنظيف اللصق
  var ALLOWED = { P: 1, H2: 1, H3: 1, H4: 1, UL: 1, OL: 1, LI: 1, A: 1, STRONG: 1, B: 1, EM: 1, I: 1, BR: 1, IMG: 1, BLOCKQUOTE: 1, TABLE: 1, THEAD: 1, TBODY: 1, TR: 1, TH: 1, TD: 1 };
  var KEEP_ATTR = { href: 1, src: 1, alt: 1, title: 1 };
  function clean(html) {
    var doc = new DOMParser().parseFromString('<div>' + html + '</div>', 'text/html');
    var root = doc.body.firstChild;
    (function walk(node) {
      Array.prototype.slice.call(node.childNodes).forEach(function (n) {
        if (n.nodeType === 8) { n.remove(); return; }
        if (n.nodeType !== 1) return;
        if (/^(SCRIPT|STYLE|META|LINK|IFRAME|OBJECT|NOSCRIPT)$/.test(n.tagName)) { n.remove(); return; }
        walk(n);
        if (n.tagName === 'H1') { var h = doc.createElement('h2'); while (n.firstChild) h.appendChild(n.firstChild); n.replaceWith(h); n = h; }
        if (!ALLOWED[n.tagName]) {
          if (n.tagName === 'DIV' && n.textContent.trim()) { var p = doc.createElement('p'); while (n.firstChild) p.appendChild(n.firstChild); n.replaceWith(p); return; }
          while (n.firstChild) n.parentNode.insertBefore(n.firstChild, n); n.remove(); return;
        }
        Array.prototype.slice.call(n.attributes).forEach(function (a) {
          if (!KEEP_ATTR[a.name] || /^\s*javascript:/i.test(a.value)) n.removeAttribute(a.name);
        });
      });
    })(root);
    return root.innerHTML;
  }

  // ------------------------------------------------------------------ المحرر
  function Editor(box) {
    var area = box.querySelector('.editor-area');
    var src = box.querySelector('.editor-src');
    var words = box.querySelector('[data-words]');
    var sourceMode = false;
    var self = this;
    this.box = box; this.area = area; this.src = src;

    function sync() {
      if (!sourceMode) src.value = area.innerHTML.replace(/<p><br><\/p>/g, '').trim();
      var t = (sourceMode ? src.value.replace(/<[^>]+>/g, ' ') : area.innerText).trim();
      words.textContent = t ? t.split(/\s+/).length : 0;
      src.dispatchEvent(new Event('input', { bubbles: true }));
    }
    this.sync = sync;
    function saveRange() {
      var s = window.getSelection();
      if (s.rangeCount && area.contains(s.anchorNode)) { lastRange = s.getRangeAt(0).cloneRange(); activeEditor = self; }
    }
    function restore() {
      area.focus();
      if (lastRange && activeEditor === self) { var s = window.getSelection(); s.removeAllRanges(); s.addRange(lastRange); }
    }
    this.restore = restore;

    document.execCommand('defaultParagraphSeparator', false, 'p');
    area.addEventListener('input', sync);
    area.addEventListener('keyup', saveRange);
    area.addEventListener('mouseup', saveRange);
    area.addEventListener('blur', saveRange);
    area.addEventListener('focus', function () {
      activeEditor = self;
      // محرر فاضي: ابدأ بفقرة عشان النص مايتكتبش برا <p>
      if (!area.textContent.trim() && !area.querySelector('img')) {
        area.innerHTML = '<p><br></p>';
        var r = document.createRange(); r.setStart(area.firstChild, 0); r.collapse(true);
        var s = window.getSelection(); s.removeAllRanges(); s.addRange(r);
      }
    });
    area.addEventListener('paste', function (e) {
      var cd = e.clipboardData; if (!cd) return;
      e.preventDefault();
      var html = cd.getData('text/html');
      if (html) document.execCommand('insertHTML', false, clean(html));
      else document.execCommand('insertText', false, cd.getData('text/plain'));
    });
    area.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); saveRange(); link(); }
    });
    src.addEventListener('input', function (e) { if (sourceMode && e.isTrusted) area.innerHTML = src.value; });

    function link(url) {
      restore();
      url = url || window.prompt('الرابط (لصفحة في وظفنا اكتب المسار بس، زي /jobs/riyadh):', '/');
      if (!url) return;
      var sel = window.getSelection();
      if (sel.isCollapsed) document.execCommand('insertHTML', false, '<a href="' + url.replace(/"/g, '&quot;') + '">' + (arguments[1] || url) + '</a>&nbsp;');
      else document.execCommand('createLink', false, url);
      sync();
    }
    this.link = link;
    this.insert = function (html) { restore(); document.execCommand('insertHTML', false, html); sync(); };

    box.querySelector('.editor-bar').addEventListener('click', function (e) {
      var b = e.target.closest('button'); if (!b) return;
      e.preventDefault();
      if (b.dataset.act === 'source') {
        sourceMode = !sourceMode;
        if (sourceMode) { src.value = area.innerHTML; } else { area.innerHTML = clean(src.value); }
        src.hidden = !sourceMode; area.hidden = sourceMode; b.classList.toggle('on', sourceMode);
        sync(); return;
      }
      if (sourceMode) return;
      restore();
      if (b.dataset.act === 'link') { link(); return; }
      if (b.dataset.act === 'upload') {
        var fi = document.createElement('input'); fi.type = 'file'; fi.accept = 'image/*';
        fi.onchange = function () {
          if (!fi.files[0]) return;
          b.disabled = true; b.textContent = '⏳ بيترفع...';
          upload(box.dataset.uploadUrl, fi.files[0], 1600).then(function (j) {
            var alt = window.prompt('وصف الصورة (alt) — مهم للسيو:', '') || '';
            area.focus(); restore();
            document.execCommand('insertHTML', false, '<img src="' + j.url + '" alt="' + alt.replace(/"/g, '&quot;') + '" loading="lazy">');
            sync();
          }).catch(function (e) { window.alert(e.message); }).finally(function () { b.disabled = false; b.textContent = '⬆ ارفع صورة'; });
        };
        fi.click(); return;
      }
      if (b.dataset.act === 'image') {
        var u = window.prompt('رابط الصورة:'); if (!u) return;
        var alt = window.prompt('وصف الصورة (alt) — مهم للسيو:', '') || '';
        document.execCommand('insertHTML', false, '<img src="' + u.replace(/"/g, '&quot;') + '" alt="' + alt.replace(/"/g, '&quot;') + '" loading="lazy">');
      } else {
        document.execCommand(b.dataset.cmd, false, b.dataset.arg ? '<' + b.dataset.arg + '>' : null);
      }
      sync();
    });
    sync();
  }

  var editors = Array.prototype.map.call(document.querySelectorAll('[data-editor]'), function (b) { return new Editor(b); });

  // ------------------------------------------------------------------ تحليل السيو
  var panel = document.querySelector('[data-seo-panel]');
  var form = panel && panel.closest('form');
  if (form) setupSeo(panel, form);

  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }

  function setupSeo(panel, form) {
    var type = panel.dataset.type, timer, ctrl;
    var $ = function (s) { return panel.querySelector(s); };
    var ranges = { seo_title: [30, 65], seo_description: [110, 160] };

    function payload() {
      var fd = new FormData(form), o = { type: type, id: panel.dataset.id || null };
      fd.forEach(function (v, k) { if (k[0] !== '_' && typeof v === 'string') o[k] = v; });
      o.title = o.title || o.name || '';
      // المحتوى: المحرر + قوائم الوظيفة (المهام والشروط والمزايا) زي ما بتظهر في الصفحة
      var html = editors.map(function (e) { return e.src.value; }).join('\n');
      form.querySelectorAll('[data-seo-list]').forEach(function (t) {
        var lines = t.value.split('\n').map(function (l) { return l.trim(); }).filter(Boolean);
        if (lines.length) html += '<h2>' + esc(t.dataset.seoList) + '</h2><ul>' + lines.map(function (l) { return '<li>' + esc(l) + '</li>'; }).join('') + '</ul>';
      });
      o.content = html;
      return o;
    }

    function meters() {
      Object.keys(ranges).forEach(function (k) {
        var el = form.elements[k]; if (!el) return;
        var v = el.value.trim() || (k === 'seo_title' ? (form.elements.title || form.elements.name || {}).value || '' : '');
        var n = v.length, r = ranges[k], m = $('[data-meter="' + k + '"]');
        $('[data-count="' + k + '"]').textContent = '(' + n + ' / ' + r[1] + ')';
        m.style.width = Math.min(100, n / r[1] * 100) + '%';
        m.className = n >= r[0] && n <= r[1] ? 'good' : (n ? 'warn' : '');
      });
    }

    function render(d) {
      var ring = $('[data-ring]');
      ring.style.setProperty('--p', d.score);
      ring.className = 'ring ' + (d.score >= 80 ? 'good' : d.score >= 50 ? 'warn' : '');
      $('[data-score]').textContent = d.score;
      var bad = d.checks.filter(function (c) { return c.status !== 'good'; }).length;
      $('[data-verdict]').textContent = d.score >= 90 ? 'ممتاز، جاهزة للنشر' : d.score >= 80 ? 'كويسة، فاضل ' + bad + ' حاجة' : d.score >= 50 ? 'محتاجة شغل: ' + bad + ' ملاحظة' : 'ضعيفة: ابدأ بالنقط الحمرا';
      $('[data-prev-title]').textContent = d.preview.title;
      $('[data-prev-url]').textContent = d.preview.url;
      $('[data-prev-desc]').textContent = d.preview.description;
      var s = d.stats;
      $('[data-stats]').innerHTML = '<span>' + s.words + ' كلمة</span><span>' + s.headings + ' عنوان فرعي</span><span>' + s.internal_links + ' رابط داخلي</span><span>' + s.external_links + ' رابط خارجي</span><span>' + s.images + ' صورة</span>';
      $('[data-checks]').innerHTML = d.checks.map(function (c) { return '<li class="' + c.status + '">' + esc(c.message) + '</li>'; }).join('');
      var links = d.links || [];
      $('[data-links]').innerHTML = links.length ? links.map(function (l, i) {
        return '<li class="' + (l.linked ? 'done' : '') + '"><span class="badge">' + esc(l.type) + '</span><span><a href="' + esc(l.url) + '" target="_blank" rel="noopener">' + esc(l.title) + '</a></span>' +
          (l.linked ? '<span class="badge good">مربوط</span>' : '<button type="button" class="btn ghost sm" data-link="' + i + '">اربط</button>') + '</li>';
      }).join('') : '<li class="muted small">مفيش اقتراحات لسه. اكتب الكلمة المفتاحية.</li>';
      var ins = d.insights || {}, box = $('[data-insights]');
      if (box) {
        var q = ins.queries || [], t = ins.terms || [], qs = ins.questions || [], h = '';
        if (q.length) {
          h += '<h3>بتظهر في جوجل بالكلمات دي</h3><p class="muted small">من سيرش كونسول آخر 28 يوم. اللي مش موجودة في المحتوى ضيفها في عنوان فرعي أو فقرة.</p><ul class="ins">' + q.slice(0, 12).map(function (x) {
            return '<li class="' + (x.in ? 'ok' : 'miss') + '"><span>' + esc(x.q) + '</span><span class="muted small">' + x.impr + ' ظهور · ترتيب ' + x.pos + '</span>' + (x.in ? '' : '<span class="badge warn">مش موجودة</span>') + '</li>';
          }).join('') + '</ul>';
        }
        if (t.length) {
          h += '<h3>كلمات قريبة الناس بتدور بيها</h3><p class="muted small">من اقتراحات جوجل للكلمة المفتاحية. اذكر اللي يناسب المقالة بشكل طبيعي.</p><div class="chips">' + t.map(function (x) {
            return '<span class="chip ' + (x.in ? 'ok' : '') + '">' + (x.in ? '✓ ' : '') + esc(x.t) + '</span>';
          }).join('') + '</div>';
        }
        if (qs.length) {
          h += '<h3>أسئلة الناس بتسألها</h3><p class="muted small">دوس على السؤال يتحط في المحتوى كعنوان H3 تكتب تحته الإجابة. حطهم تحت عنوان «الأسئلة الشائعة».</p><ul class="ins">' + qs.map(function (x, i) {
            return '<li><span>' + esc(x) + '</span><button type="button" class="btn ghost sm" data-q="' + i + '">ضيف</button></li>';
          }).join('') + '</ul>';
        }
        box.innerHTML = h || '<p class="muted small">اكتب الكلمة المفتاحية علشان تظهر الكلمات القريبة والأسئلة. كلمات سيرش كونسول بتظهر للصفحات المنشورة بس.</p>';
        box.onclick = function (e) {
          var b = e.target.closest('[data-q]'), ed = activeEditor || editors[0]; if (!b || !ed) return;
          ed.insert('<h3>' + esc(qs[+b.dataset.q]) + '</h3><p>الإجابة…</p>');
          b.textContent = 'اتضاف ✓'; b.disabled = true;
        };
      }
      $('[data-links]').onclick = function (e) {
        var b = e.target.closest('[data-link]'); if (!b) return;
        var l = links[+b.dataset.link], ed = activeEditor || editors[0]; if (!ed) return;
        var path = l.url.replace(/^https?:\/\/[^/]+/, '');
        ed.link(path, l.title);
      };
    }

    function run() {
      meters();
      if (ctrl) ctrl.abort();
      ctrl = window.AbortController ? new AbortController() : null;
      fetch(panel.dataset.url, {
        method: 'POST', credentials: 'same-origin', signal: ctrl && ctrl.signal,
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify(payload())
      }).then(function (r) { return r.ok ? r.json() : Promise.reject(r.status); })
        .then(render)
        .catch(function (e) { if (e && e.name === 'AbortError') return; $('[data-verdict]').textContent = 'التحليل وقف مؤقتًا (' + e + '). كمّل كتابة وهيحاول تاني.'; });
    }
    function later() { clearTimeout(timer); timer = setTimeout(run, 400); }

    form.addEventListener('input', later);
    form.addEventListener('change', later);
    run();
  }

  // ------------------------------------------------------------------ اقتراح الرابط من العنوان
  function slugBody(slug, src) {
    var b = { title: src.value }, f = slug.form;
    if (slug.dataset.slugType === 'job' && f) {
      b.type = 'job';
      b.id = slug.dataset.slugId || null;
      b.company_id = f.elements.company_id ? f.elements.company_id.value : null;
    }
    return b;
  }
  document.querySelectorAll('[data-slug-from]').forEach(function (slug) {
    var src = document.getElementsByName(slug.dataset.slugFrom)[0], t;
    if (!src || !slug.dataset.url) return;
    src.addEventListener('input', function () {
      clearTimeout(t);
      t = setTimeout(function () {
        fetch(slug.dataset.url, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: JSON.stringify(slugBody(slug, src)) })
          .then(function (r) { return r.json(); }).then(function (d) { slug.placeholder = d.slug || ''; });
      }, 500);
    });
  });

  // ------------------------------------------------------------------ حفظ: Ctrl+S + تحذير لو فيه تعديل مش متحفظ
  document.querySelectorAll('form[data-guard]').forEach(function (f) {
    var dirty = false;
    f.addEventListener('input', function () { dirty = true; });
    f.addEventListener('submit', function () { editors.forEach(function (e) { e.sync(); }); dirty = false; });
    window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    document.addEventListener('keydown', function (e) {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); editors.forEach(function (x) { x.sync(); }); dirty = false; f.requestSubmit ? f.requestSubmit() : f.submit(); }
    });
  });

  // ------------------------------------------------------------------ رفع الصور (بتتحول WebP على السيرفر)
  function upload(url, file, max) {
    var fd = new FormData(); fd.append('file', file); fd.append('max', max || 1600);
    return fetch(url, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: fd })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error((j.errors && j.errors.file && j.errors.file[0]) || j.message || 'الرفع فشل'); return j; }); });
  }
  document.querySelectorAll('input[data-upload]').forEach(function (inp) {
    inp.addEventListener('change', function () {
      if (!inp.files[0]) return;
      var box = inp.closest('.field'), msg = box.querySelector('[data-upload-msg]');
      msg.textContent = 'بيترفع...';
      upload(inp.dataset.upload, inp.files[0], inp.dataset.max).then(function (j) {
        var t = document.getElementById(inp.dataset.target); t.value = j.url; t.dispatchEvent(new Event('input', { bubbles: true }));
        var p = box.querySelector('[data-preview]'); if (p) { p.src = j.url; p.hidden = false; }
        msg.textContent = 'اترفعت (' + Math.round(j.size / 1024) + ' KB). متنساش تحفظ.';
      }).catch(function (e) { msg.textContent = e.message; });
    });
  });

  // تأكيد المسح باسم العنصر
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.dataset.confirm && !window.confirm(f.dataset.confirm)) e.preventDefault();
  }, true);
})();
