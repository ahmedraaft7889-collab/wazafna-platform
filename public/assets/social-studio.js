/* استوديو البوستات: بيرسم صورة الوظيفة على Canvas (المتصفح بيشكّل العربي صح) ويكتب نص البوست */
(function () {
  var J = window.STUDIO; if (!J) return;
  var cv = document.getElementById('st-c'), ctx = cv.getContext('2d');
  var st = { size: 'sq', tpl: 'navy', v: 0 };
  var F = 'PlexS, Plex, "IBM Plex Sans Arabic", Tahoma, sans-serif';
  var T = {
    navy: { bg: ['#0F244E', '#163A7A'], ink: '#fff', sub: '#B9CCF0', acc: '#3C9AE9', chip: 'rgba(255,255,255,.10)', chipInk: '#fff', cta: '#105DC7', ctaInk: '#fff', dot: 'rgba(255,255,255,.06)', logoBox: '#fff' },
    blue: { bg: ['#105DC7', '#0B4A9F'], ink: '#fff', sub: '#D9E6FA', acc: '#FFD166', chip: 'rgba(255,255,255,.14)', chipInk: '#fff', cta: '#fff', ctaInk: '#0F244E', dot: 'rgba(255,255,255,.07)', logoBox: '#fff' },
    light: { bg: ['#F4F8FE', '#E3EDFB'], ink: '#0F244E', sub: '#475569', acc: '#105DC7', chip: '#fff', chipInk: '#0F244E', cta: '#105DC7', ctaInk: '#fff', dot: 'rgba(16,93,199,.07)', logoBox: '#fff' },
    bold: { bg: ['#0B1220', '#1E293B'], ink: '#fff', sub: '#CBD5E1', acc: '#F97316', chip: 'rgba(255,255,255,.10)', chipInk: '#fff', cta: '#F97316', ctaInk: '#fff', dot: 'rgba(255,255,255,.05)', logoBox: '#fff' }
  };
  function img(src) { return new Promise(function (ok) { if (!src) return ok(null); var i = new Image(); i.onload = function () { ok(i); }; i.onerror = function () { ok(null); }; i.src = src; }); }
  var assets = Promise.all([img('/images/logo-email.png'), img(J.logo), document.fonts ? Promise.all([document.fonts.load('700 40px PlexS'), document.fonts.load('400 40px PlexS')]) : null]);

  function rr(x, y, w, h, r) { ctx.beginPath(); ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r); ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath(); }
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
    var W = 1080, H = st.size === 'story' ? 1920 : 1080, t = T[st.tpl], P = 80;
    cv.width = W; cv.height = H; ctx.direction = 'rtl'; ctx.textAlign = 'right';
    var g = ctx.createLinearGradient(0, 0, W, H); g.addColorStop(0, t.bg[0]); g.addColorStop(1, t.bg[1]); ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = t.dot; for (var x = 30; x < W; x += 44) for (var y = 30; y < H; y += 44) { ctx.beginPath(); ctx.arc(x, y, 3, 0, 7); ctx.fill(); }
    ctx.fillStyle = t.acc; ctx.globalAlpha = .18; ctx.beginPath(); ctx.arc(W - 40, H * 0.62, 260, 0, 7); ctx.fill(); ctx.globalAlpha = 1;

    var top = st.size === 'story' ? 160 : P;
    // لوجو وظفنا
    ctx.fillStyle = t.logoBox; rr(W - P - 300, top, 300, 96, 22); ctx.fill();
    if (a[0]) { var lh = 60, lw = a[0].width * lh / a[0].height; ctx.drawImage(a[0], W - P - 150 - lw / 2, top + 16, lw, lh); }
    // شارة
    var badge = J.urgent ? 'عاجل' : 'وظيفة جديدة';
    ctx.font = '700 34px ' + F; var bw = ctx.measureText(badge).width + 56;
    ctx.fillStyle = J.urgent ? '#EF4444' : t.acc; rr(P, top + 18, bw, 60, 30); ctx.fill();
    ctx.fillStyle = '#fff'; ctx.textAlign = 'center'; ctx.fillText(badge, P + bw / 2, top + 60); ctx.textAlign = 'right';

    var story = st.size === 'story', y0 = story ? 460 : 290;
    var by = H - (story ? 260 : 130), bh = story ? 120 : 100;
    var chips = [J.place && '📍 ' + J.place, J.type && '🕒 ' + J.type, J.salary && '💰 ' + J.salary].filter(Boolean), ch = 66;
    function chipRows() { ctx.font = '600 30px ' + F; var rows = 1, xr = W - P; chips.forEach(function (c) { var w = ctx.measureText(c).width + 60 + 14; if (xr - w < P) { rows++; xr = W - P; } xr -= w; }); return chips.length ? rows : 0; }
    var rows = chipRows(), limit = by - (J.company ? 170 : 50) - rows * (ch + 16) - y0 - 90, ft;
    for (var sz = story ? 100 : 84; sz >= 48; sz -= 4) { ctx.font = '700 ' + sz + 'px ' + F; var ls = wrap(J.title, W - P * 2, 99); ft = { s: sz, l: ls }; if (ls.length <= (story ? 4 : 3) && ls.length * sz * 1.32 <= (story ? 700 : limit)) break; }
    if (ft.l.length > (story ? 4 : 3)) { ctx.font = '700 ' + ft.s + 'px ' + F; ft.l = wrap(J.title, W - P * 2, story ? 4 : 3); }
    ctx.fillStyle = t.acc; ctx.font = '700 40px ' + F; ctx.fillText(wrap(J.company ? 'مطلوب لدى ' + J.company : 'مطلوب', W - P * 2, 1)[0], W - P, y0);
    ctx.fillStyle = t.ink; ctx.font = '700 ' + ft.s + 'px ' + F;
    var y = y0 + 30; ft.l.forEach(function (l) { y += ft.s * 1.32; ctx.fillText(l, W - P, y); });

    y += 44; var xr = W - P;
    chips.forEach(function (c) {
      ctx.font = '600 30px ' + F; var w = ctx.measureText(c).width + 60; if (xr - w < P) { xr = W - P; y += ch + 16; }
      xr -= chip(xr, y, c, t, ch) + 14;
    });
    if (chips.length) y += ch;

    if (story) {
      var items = (J.reqs.length ? J.reqs : J.tasks.length ? J.tasks : ['التقديم مجاني ومباشر مع صاحب الشغل', 'من غير تسجيل ولا رسوم', 'وظايف جديدة كل يوم على وظفنا']).slice(0, 4), maxY = by - 260;
      if (items.length) {
        y += 90; ctx.fillStyle = t.ink; ctx.font = '700 46px ' + F; ctx.fillText(J.reqs.length ? 'المطلوب:' : J.tasks.length ? 'المهام:' : 'ليه تقدّم من وظفنا؟', W - P, y);
        ctx.font = '400 38px ' + F; ctx.fillStyle = t.sub;
        items.forEach(function (it) { wrap(it, W - P * 2 - 40, 2).forEach(function (l, i) { if (y + 62 > maxY) return; y += 62; ctx.fillText((i ? '   ' : '•  ') + l, W - P, y); }); y += 10; });
      }
    }

    // الشركة
    var cy = story ? by - 200 : Math.min(y + 44, by - 140);
    if (J.company) {
      ctx.fillStyle = '#fff'; rr(W - P - 100, cy, 100, 100, 22); ctx.fill();
      if (a[1]) { var s = Math.min(80 / a[1].width, 80 / a[1].height), iw = a[1].width * s, ih = a[1].height * s; ctx.drawImage(a[1], W - P - 50 - iw / 2, cy + 50 - ih / 2, iw, ih); }
      else { ctx.fillStyle = '#105DC7'; ctx.font = '700 48px ' + F; ctx.textAlign = 'center'; ctx.fillText(J.company.trim().charAt(0), W - P - 50, cy + 68); ctx.textAlign = 'right'; }
      ctx.fillStyle = t.ink; ctx.font = '700 38px ' + F; ctx.fillText(wrap(J.company, W - P * 2 - 140, 1)[0], W - P - 128, cy + 48);
      ctx.fillStyle = t.sub; ctx.font = '400 30px ' + F; ctx.fillText(J.category ? 'مجال ' + J.category : 'التقديم مجاني', W - P - 128, cy + 90);
    }
    // زرار
    ctx.fillStyle = t.cta; rr(P, by, W - P * 2, bh, bh / 2); ctx.fill();
    ctx.fillStyle = t.ctaInk; ctx.font = '700 ' + (bh * 0.4 | 0) + 'px ' + F; ctx.textAlign = 'center';
    ctx.fillText('قدّم مجانًا على wazafna.com', W / 2, by + bh * 0.64); ctx.textAlign = 'right';
  }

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
  document.querySelectorAll('[data-size]').forEach(function (b) { b.onclick = function () { st.size = b.dataset.size; document.querySelectorAll('[data-size]').forEach(function (x) { x.classList.toggle('on', x === b); }); render(); }; });
  document.getElementById('st-next').onclick = function () { st.v++; setText(); };
  document.getElementById('st-copy').onclick = function () { var b = this; (navigator.clipboard ? navigator.clipboard.writeText(ta.value) : Promise.reject()).catch(function () { ta.select(); document.execCommand('copy'); }).then(function () { b.textContent = 'اتنسخ ✓'; setTimeout(function () { b.textContent = 'نسخ النص'; }, 2000); }); };
  document.getElementById('st-dl').onclick = function () { cv.toBlob(function (bl) { var a = document.createElement('a'); a.href = URL.createObjectURL(bl); a.download = 'wazafna-job-' + st.size + '.png'; a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000); }, 'image/png'); };
  if (J.urgent) st.tpl = 'navy';
  setText(); render();
})();
