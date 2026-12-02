/* استوديو البوستات: بيرسم صورة الوظيفة على Canvas (المتصفح بيشكّل العربي صح) ويكتب نص البوست */
(function () {
  var J = window.STUDIO; if (!J) return;
  var cv = document.getElementById('st-c'), ctx = cv.getContext('2d');
  var st = { tc: 'white', size: 'sq', tpl: 'navy', v: 0, bg: 'plain', aiImg: null };
  var F = 'PlexS, Plex, "IBM Plex Sans Arabic", Tahoma, sans-serif';
  /* لون العنوان: [على خلفية غامقة، على الفاتح] */
  var TC = { white: ['#FFFFFF', '#0F244E'], sky: ['#9CC8FF', '#105DC7'], gold: ['#FFD27A', '#B7791F'], mint: ['#8EE3C8', '#0E7A3E'] };
  var T = {
    navy: { bg: ['#0F244E', '#163A7A'], ink: '#fff', sub: '#D6E2F5', acc: '#6CB4FF', chip: 'rgba(255,255,255,.10)', chipInk: '#fff', cta: '#105DC7', ctaInk: '#fff', dot: 'rgba(255,255,255,.06)', logoBox: '#fff' },
    blue: { bg: ['#105DC7', '#0B4A9F'], ink: '#fff', sub: '#D9E6FA', acc: '#FFD166', chip: 'rgba(255,255,255,.14)', chipInk: '#fff', cta: '#fff', ctaInk: '#0F244E', dot: 'rgba(255,255,255,.07)', logoBox: '#fff' },
    light: { bg: ['#F4F8FE', '#E3EDFB'], ink: '#0F244E', sub: '#475569', acc: '#105DC7', chip: '#fff', chipInk: '#0F244E', cta: '#105DC7', ctaInk: '#fff', dot: 'rgba(16,93,199,.07)', logoBox: '#fff' },
    bold: { bg: ['#0B1220', '#1E293B'], ink: '#fff', sub: '#E2E8F0', acc: '#FB923C', chip: 'rgba(255,255,255,.10)', chipInk: '#fff', cta: '#F97316', ctaInk: '#fff', dot: 'rgba(255,255,255,.05)', logoBox: '#fff' }
  };
  function img(src) { return new Promise(function (ok) { if (!src) return ok(null); var i = new Image(); i.onload = function () { ok(i); }; i.onerror = function () { ok(null); }; i.src = src; }); }
  var assets = Promise.all([img('/images/logo-email.png'), img(J.logo), img(J.photo), document.fonts ? Promise.all([document.fonts.load('700 40px PlexS'), document.fonts.load('600 40px PlexS'), document.fonts.load('400 40px PlexS')]) : null]);

  function rr(x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }

  var IC = {
    pin: ['M20 10c0 4.993-5.539 10.193-7.399 11.799a1 1 0 0 1-1.202 0C9.539 20.193 4 14.993 4 10a8 8 0 0 1 16 0', 'M9 10a3 3 0 1 0 6 0a3 3 0 1 0 -6 0'],
    clock: ['M2 12a10 10 0 1 0 20 0a10 10 0 1 0 -20 0', 'M12 6v6l4 2'],
    cash: ['M4 6h16a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z', 'M10 12a2 2 0 1 0 4 0a2 2 0 1 0 -4 0', 'M6 12h.01M18 12h.01'],
    brief: ['M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16', 'M4 6h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2z'],
    check: ['M20 6 9 17l-5-5'],
    arrow: ['m12 19-7-7 7-7', 'M19 12H5']
  };
  function icon(name, x, y, size, color) {
    ctx.save(); ctx.translate(x, y); ctx.scale(size / 24, size / 24); ctx.strokeStyle = color; ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.lineJoin = 'round';
    IC[name].forEach(function (d) { ctx.stroke(new Path2D(d)); }); ctx.restore();
  }
  function cover(im, W, H) { var s = Math.max(W / im.width, H / im.height), w = im.width * s, h = im.height * s; ctx.drawImage(im, (W - w) / 2, (H - h) / 2, w, h); }
  function wrap(text, maxW, maxLines) {
    var words = String(text).split(/\s+/), lines = [], cur = '';
    words.forEach(function (w) { var t = cur ? cur + ' ' + w : w; if (ctx.measureText(t).width > maxW && cur) { lines.push(cur); cur = w; } else cur = t; });
    if (cur) lines.push(cur);
    if (lines.length > maxLines) { lines = lines.slice(0, maxLines); lines[maxLines - 1] += '…'; }
    return lines;
  }
  function _fitTitle(maxW, maxLines, big, small) {
    for (var s = big; s >= small; s -= 4) { ctx.font = '700 ' + s + 'px ' + F; var l = wrap(J.title, maxW, 99); if (l.length <= maxLines) return { s: s, l: l }; }
    ctx.font = '700 ' + small + 'px ' + F; return { s: small, l: wrap(J.title, maxW, maxLines) };
  }
  function chip(xRight, y, text, t, h) {
    ctx.font = '600 ' + Math.round(h * 0.46) + 'px ' + F; var w = ctx.measureText(text).width + h * 0.9;
    ctx.fillStyle = t.chip; rr(xRight - w, y, w, h, h / 2); ctx.fill();
    ctx.fillStyle = t.chipInk; ctx.textAlign = 'center'; ctx.fillText(text, xRight - w / 2, y + h * 0.66); ctx.textAlign = 'right';
    return w;
  }

  function draw(a) {
    var story = st.size === 'story', W = 1080, H = story ? 1920 : 1080, P = 80;
    var bgImg = REMOTE[st.bg] ? st.aiImg : st.bg === 'photo' ? a[2] : null;
    var t = T[bgImg && st.tpl === 'light' ? 'navy' : st.tpl];
    // على الصور: ألوان أفتح عشان الكلام يبان
    if (bgImg) t = Object.assign({}, t, { sub: '#E8EEF8', acc: t === T.bold ? '#FFB37A' : t === T.blue ? '#FFE08A' : '#9CC8FF', chip: 'rgba(6,14,34,.55)' });
    cv.width = W; cv.height = H; ctx.direction = 'rtl'; ctx.textAlign = 'right';

    // الخلفية
    var g = ctx.createLinearGradient(0, 0, W, H); g.addColorStop(0, t.bg[0]); g.addColorStop(1, t.bg[1]); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    if (bgImg) {
      cover(bgImg, W, H);
      var o = ctx.createLinearGradient(0, 0, 0, H);
      o.addColorStop(0, hexA(t.bg[0], .72)); o.addColorStop(.45, hexA(t.bg[0], .86)); o.addColorStop(1, hexA(t.bg[0], .97));
      ctx.fillStyle = o; ctx.fillRect(0, 0, W, H);
    } else {
      ctx.fillStyle = t.dot; for (var dx = 30; dx < W; dx += 44) for (var dy = 30; dy < H; dy += 44) { ctx.beginPath(); ctx.arc(dx, dy, 2.6, 0, 7); ctx.fill(); }
      var rg = ctx.createRadialGradient(W * .12, H * .78, 10, W * .12, H * .78, 620); rg.addColorStop(0, hexA(t.acc, .35)); rg.addColorStop(1, hexA(t.acc, 0)); ctx.fillStyle = rg; ctx.fillRect(0, 0, W, H);
    }
    if (bgImg) { var ft0 = ctx.fillText; ctx.fillText = function () { ctx.save(); ctx.shadowColor = 'rgba(0,0,0,.6)'; ctx.shadowBlur = 14; ctx.shadowOffsetY = 2; ft0.apply(ctx, arguments); ctx.restore(); }; }
    else delete ctx.fillText;
    // شريط علوي رفيع بلون مميز
    ctx.fillStyle = t.acc; ctx.fillRect(0, 0, W, 10);

    var top = story ? 150 : 70;
    ctx.fillStyle = '#fff'; rr(W - P - 290, top, 290, 92, 22); ctx.fill();
    if (a[0]) { var lh = 58, lw = a[0].width * lh / a[0].height; ctx.drawImage(a[0], W - P - 145 - lw / 2, top + 17, lw, lh); }
    var badge = J.urgent ? 'توظيف عاجل' : 'وظيفة جديدة';
    ctx.font = '700 32px ' + F; var bw = ctx.measureText(badge).width + 60;
    ctx.fillStyle = J.urgent ? '#EF4444' : hexA('#ffffff', t === T.light ? 0 : .12); rr(P, top + 16, bw, 60, 30); ctx.fill();
    if (!J.urgent && t === T.light) { ctx.strokeStyle = t.acc; ctx.lineWidth = 2; rr(P, top + 16, bw, 60, 30); ctx.stroke(); }
    ctx.fillStyle = J.urgent ? '#fff' : t.ink; ctx.textAlign = 'center'; ctx.fillText(badge, P + bw / 2, top + 57); ctx.textAlign = 'right';

    var by = H - (story ? 250 : 120), bh = story ? 116 : 96;
    var facts = [J.place && ['pin', J.place], J.type && ['clock', J.type], J.salary && ['cash', J.salary]].filter(Boolean);
    var factsH = facts.length ? facts.length * 70 + 40 : 0, compH = J.company ? 130 : 0;
    var y0 = story ? 470 : 250;
    var room = (story ? 760 : by - 40 - compH - factsH - 40 - y0 - 60);
    var ft; for (var sz = story ? 80 : 64; sz >= 44; sz -= 4) { ctx.font = '600 ' + sz + 'px ' + F; ft = { s: sz, l: wrap(J.title, W - P * 2, 99) }; if (ft.l.length <= (story ? 4 : 3) && ft.l.length * sz * 1.45 <= room) break; }
    if (ft.l.length > (story ? 4 : 3)) { ctx.font = '600 ' + ft.s + 'px ' + F; ft.l = wrap(J.title, W - P * 2, story ? 4 : 3); }

    ctx.fillStyle = t.acc; ctx.fillRect(W - P - 70, y0 - 46, 70, 8);
    ctx.font = '600 38px ' + F; ctx.fillText(wrap(J.company ? 'مطلوب لدى ' + J.company : 'مطلوب للعمل فورًا', W - P * 2, 1)[0], W - P, y0 + 10);
    ctx.fillStyle = TC[st.tc] ? TC[st.tc][t === T.light ? 1 : 0] : t.ink; ctx.font = '600 ' + ft.s + 'px ' + F;
    var y = y0 + 20; ft.l.forEach(function (l) { y += ft.s * 1.45; ctx.fillText(l, W - P, y); });

    // كارت التفاصيل
    if (facts.length) {
      y += 40; ctx.fillStyle = t === T.light ? '#fff' : bgImg ? 'rgba(6,14,34,.55)' : 'rgba(255,255,255,.09)'; rr(P, y, W - P * 2, factsH, 26); ctx.fill();
      if (t !== T.light) { ctx.strokeStyle = 'rgba(255,255,255,.14)'; ctx.lineWidth = 2; rr(P, y, W - P * 2, factsH, 26); ctx.stroke(); }
      var fy = y + 20;
      facts.forEach(function (f) {
        ctx.fillStyle = hexA(t.acc, .22); ctx.beginPath(); ctx.arc(W - P - 58, fy + 35, 26, 0, 7); ctx.fill();
        icon(f[0], W - P - 58 - 15, fy + 20, 30, t.acc);
        ctx.fillStyle = t.ink; ctx.font = '600 36px ' + F; ctx.fillText(wrap(f[1], W - P * 2 - 140, 1)[0], W - P - 106, fy + 48);
        fy += 70;
      });
      y += factsH;
    }

    if (story) {
      var items = (J.reqs.length ? J.reqs : J.tasks.length ? J.tasks : ['التقديم مجاني ومباشر مع صاحب الشغل', 'من غير تسجيل ولا رسوم', 'وظايف جديدة كل يوم على وظفنا']).slice(0, 4), maxY = by - 210;
      y += 90; ctx.fillStyle = t.ink; ctx.font = '700 46px ' + F; ctx.fillText(J.reqs.length ? 'المطلوب' : J.tasks.length ? 'المهام' : 'ليه تقدّم من وظفنا؟', W - P, y);
      ctx.font = '400 38px ' + F;
      items.forEach(function (it) { wrap(it, W - P * 2 - 60, 2).forEach(function (l, i) { if (y + 64 > maxY) return; y += 64; if (!i) icon('check', W - P - 34, y - 32, 34, t.acc); ctx.fillStyle = t.sub; ctx.fillText(l, W - P - 56, y); }); y += 8; });
    }

    // الشركة
    if (J.company) {
      var cy = by - 40 - 100;
      ctx.fillStyle = '#fff'; rr(W - P - 100, cy, 100, 100, 24); ctx.fill();
      if (a[1]) { var sc = Math.min(78 / a[1].width, 78 / a[1].height); ctx.drawImage(a[1], W - P - 50 - a[1].width * sc / 2, cy + 50 - a[1].height * sc / 2, a[1].width * sc, a[1].height * sc); }
      else { ctx.fillStyle = '#105DC7'; ctx.font = '700 48px ' + F; ctx.textAlign = 'center'; ctx.fillText(J.company.trim().charAt(0), W - P - 50, cy + 68); ctx.textAlign = 'right'; }
      ctx.fillStyle = t.ink; ctx.font = '700 38px ' + F; ctx.fillText(wrap(J.company, W - P * 2 - 140, 1)[0], W - P - 128, cy + 46);
      ctx.fillStyle = t.sub; ctx.font = '400 30px ' + F; ctx.fillText(J.category ? 'مجال ' + J.category : 'التقديم مجاني', W - P - 128, cy + 88);
    }

    // زرار التقديم
    ctx.fillStyle = t.cta; rr(P, by, W - P * 2, bh, bh / 2); ctx.fill();
    ctx.fillStyle = t.ctaInk; ctx.font = '700 ' + (bh * 0.38 | 0) + 'px ' + F; ctx.textAlign = 'center';
    var label = 'قدّم مجانًا على wazafna.com', lw2 = ctx.measureText(label).width;
    ctx.fillText(label, W / 2 + 22, by + bh * 0.63); ctx.textAlign = 'right';
    icon('arrow', W / 2 - lw2 / 2 - 30, by + bh / 2 - 17, 34, t.ctaInk);
  }
  function hexA(h, al) { if (h.charAt(0) !== '#') return h; var n = parseInt(h.slice(1), 16); return 'rgba(' + (n >> 16) + ',' + (n >> 8 & 255) + ',' + (n & 255) + ',' + al + ')'; }

  /* ===== النص ===== */
  var where = J.city || J.country || '';
  var hooks = [
    '🔥 فرصة شغل جديدة' + (where ? ' في ' + where : '') + '!',
    '📢 مطلوب ' + J.title,
    '💼 بتدوّر على شغل' + (where ? ' في ' + where : '') + '؟ الفرصة دي ليك',
    '✨ ' + (J.company ? J.company + ' بتوظّف دلوقتي' : 'وظيفة جديدة متاحة دلوقتي'),
    '🚀 خطوتك الجاية في مشوارك تبدأ من هنا'
  ];
  var ctas = [
    '👈 قدّم مجانًا من هنا:',
    '📝 التفاصيل والتقديم المباشر:',
    '✅ التقديم مجاني ومباشر مع صاحب الشغل:',
    '🔗 شوف الوظيفة كاملة وقدّم:'
  ];
  var closers = ['شارك البوست مع حد محتاج الفرصة دي 🤝', 'منشن صاحبك اللي بيدوّر على شغل 👇', 'تابعنا عشان توصلك الوظايف أول بأول 🔔', ''];
  function list(h, arr) { return arr.length ? '\n' + h + '\n' + arr.slice(0, 3).map(function (x) { return '▫️ ' + x; }).join('\n') + '\n' : ''; }
  function text(v) {
    var info = [J.company && '🏢 الشركة: ' + J.company, J.place && '📍 المكان: ' + J.place, J.type && '🕒 الدوام: ' + J.type, J.salary && '💰 الراتب: ' + J.salary].filter(Boolean).join('\n');
    var body = hooks[v % hooks.length] + '\n\n' + (v % hooks.length === 1 ? '' : '«' + J.title + '»\n\n') + info + '\n';
    if (v % 2 === 0) body += list('📌 المطلوب:', J.reqs) + list('🎁 المميزات:', J.perks);
    else body += list('📋 المهام:', J.tasks) + list('📌 المطلوب:', J.reqs);
    body += '\n' + ctas[v % ctas.length] + '\n' + J.url + '\n';
    var c = closers[v % closers.length]; if (c) body += '\n' + c + '\n';
    return (body + '\n' + J.tags.concat(['#وظائف', '#فرص_عمل']).filter(function (x, i, a) { return a.indexOf(x) === i; }).join(' ')).replace(/\n{3,}/g, '\n\n');
  }
  var ta = document.getElementById('st-t');
  function setText() { ta.value = text(st.v); }

  function render() { assets.then(function (a) { draw(a); }); }
  document.querySelectorAll('[data-tpl]').forEach(function (b) { b.onclick = function () { st.tpl = b.dataset.tpl; document.querySelectorAll('[data-tpl]').forEach(function (x) { x.classList.toggle('on', x === b); }); render(); }; });
  document.querySelectorAll('[data-tc]').forEach(function (b) { b.onclick = function () { st.tc = b.dataset.tc; document.querySelectorAll('[data-tc]').forEach(function (x) { x.classList.toggle('on', x === b); }); render(); }; });
  document.querySelectorAll('[data-size]').forEach(function (b) { b.onclick = function () { st.size = b.dataset.size; document.querySelectorAll('[data-size]').forEach(function (x) { x.classList.toggle('on', x === b); }); if (REMOTE[st.bg]) setBg(st.bg); else render(); }; });
  document.getElementById('st-next').onclick = function () { st.v++; setText(); };
  document.getElementById('st-copy').onclick = function () { var b = this; (navigator.clipboard ? navigator.clipboard.writeText(ta.value) : Promise.reject()).catch(function () { ta.select(); document.execCommand('copy'); }).then(function () { b.textContent = 'اتنسخ ✓'; setTimeout(function () { b.textContent = 'نسخ النص'; }, 2000); }); };
  var cp = document.getElementById('st-cpimg');
  if (cp) cp.onclick = function () {
    if (!window.ClipboardItem || !navigator.clipboard || !navigator.clipboard.write) { cp.textContent = 'المتصفح مش بيدعم النسخ، حمّلها'; return; }
    navigator.clipboard.write([new ClipboardItem({ 'image/png': new Promise(function (ok) { cv.toBlob(ok, 'image/png'); }) })])
      .then(function () { cp.textContent = 'اتنسخت ✓'; }, function () { cp.textContent = 'مقدرتش أنسخ، حمّلها'; })
      .then(function () { setTimeout(function () { cp.textContent = 'نسخ الصورة'; }, 2500); });
  };
  var cpb = document.getElementById('st-cpboth');
  if (cpb) cpb.onclick = function () {
    if (!window.ClipboardItem || !navigator.clipboard || !navigator.clipboard.write) { cpb.textContent = 'المتصفح مش بيدعم النسخ، حمّلها'; return; }
    var imgP = new Promise(function (ok) { cv.toBlob(ok, 'image/png'); });
    var txtB = new Blob([ta.value], { type: 'text/plain' });
    navigator.clipboard.write([new ClipboardItem({ 'image/png': imgP, 'text/plain': txtB })])
      .then(function () { cpb.textContent = 'اتنسخوا سوا ✓'; })
      .catch(function () {
        return navigator.clipboard.write([new ClipboardItem({ 'image/png': new Promise(function (ok) { cv.toBlob(ok, 'image/png'); }) })])
          .then(function () { cpb.textContent = 'اتنسخت الصورة بس (انسخ النص لوحده)'; })
          .catch(function () { cpb.textContent = 'مقدرتش أنسخ، حمّلها'; });
      })
      .then(function () { setTimeout(function () { cpb.textContent = '📋 نسخ الصورة + النص'; }, 3000); });
  };
  document.getElementById('st-dl').onclick = function () { cv.toBlob(function (bl) { var a = document.createElement('a'); a.href = URL.createObjectURL(bl); a.download = 'wazafna-job-' + st.size + '.png'; a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000); }, 'image/png'); };
  function post(kind, body) {
    var tok = (document.querySelector('meta[name=csrf-token]') || {}).content;
    return fetch(J.ai.replace('__K__', kind), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tok }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok) throw new Error(j.error || 'حصلت مشكلة'); return j; }); });
  }
  function msg(id, text) { var m = document.getElementById(id); m.hidden = !text; m.textContent = text || ''; }
  var REMOTE = { pixabay: 1, cloudflare: 1, pollinations: 1 }, cache = {}, nth = {};
  function api(url, body) {
    var tok = (document.querySelector('meta[name=csrf-token]') || {}).content;
    return fetch(url, { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': tok }, body: JSON.stringify(body) })
      .then(function (r) { return r.json().catch(function () { throw new Error('السيرفر رجّع رد غريب (' + r.status + ')'); }).then(function (j) { if (!r.ok) throw new Error(j.error || j.message || 'حصلت مشكلة (' + r.status + ')'); return j; }); });
  }
  function mark(b) { document.querySelectorAll('[data-bg]').forEach(function (x) { x.classList.toggle('on', x.dataset.bg === b); }); }
  function setBg(b, fresh) {
    mark(b); st.bg = b; msg('st-bgmsg', '');
    if (!REMOTE[b]) return render();
    var key = b + ':' + st.size;
    if (cache[key] && !fresh) { st.aiImg = cache[key].img; render(); return msg('st-bgmsg', cache[key].note); }
    nth[b] = fresh ? (nth[b] || 0) + 1 : (nth[b] || 0);
    var size = st.size, label = document.querySelector('[data-bg=' + b + ']').textContent;
    msg('st-bgmsg', 'بجيب الخلفية من ' + label + '… (ممكن تاخد لحد 30 ثانية)');
    api(J.bgUrl.replace('__S__', b), { size: size, n: nth[b] }).then(function (j) { return img(j.image).then(function (im) { return [im, j.credit]; }); }).then(function (r) {
      if (!r[0]) throw new Error('الصورة مافتحتش');
      var note = (r[1] ? r[1] + ' · ' : '') + 'دوس تاني على نفس الزرار عشان صورة تانية.';
      cache[b + ':' + size] = { img: r[0], note: note };
      if (st.size === size && st.bg === b) { st.aiImg = r[0]; render(); msg('st-bgmsg', note); }
    }).catch(function (e) { if (st.bg === b) { st.bg = 'plain'; mark('plain'); render(); } msg('st-bgmsg', e.message); });
  }
  document.querySelectorAll('[data-bg]').forEach(function (b) { b.onclick = function () { setBg(b.dataset.bg, REMOTE[b.dataset.bg] && st.bg === b.dataset.bg); }; });
  var aiBtn = document.getElementById('st-ai');
  if (aiBtn) aiBtn.onclick = function () {
    aiBtn.disabled = true; msg('st-aimsg', 'جيميناي بيكتب…');
    post('text', { style: document.getElementById('st-style').value }).then(function (j) { ta.value = j.text; msg('st-aimsg', 'راجع النص قبل النشر.'); })
      .catch(function (e) { msg('st-aimsg', e.message); }).then(function () { aiBtn.disabled = false; });
  };
  if (J.urgent) st.tpl = 'navy';
  setText(); render();
})();
