/*
 * بيولّد خريطة العالم (public/assets/world-map.svg) وإحداثيات المدن والدول (app/Support/geo-data.php)
 * لصفحة أناليتكس في اللوحة. أداة تطوير بس، مش جزء من الموقع:
 *   npm i world-atlas@2 topojson-client@3 all-the-cities@3 i18n-iso-countries@7
 *   node tools/build-geo.cjs
 * البيانات: Natural Earth (ملكية عامة) عن طريق world-atlas (ISC)، والمدن من GeoNames (CC BY 4.0).
 */
const fs = require('fs');
const path = require('path');
const topo = require('topojson-client');
const atlas = require('world-atlas/countries-50m.json');
const cities = require('all-the-cities');
const iso = require('i18n-iso-countries');
iso.registerLocale(require('i18n-iso-countries/langs/ar.json'));

const ROOT = path.join(__dirname, '..');
const W = 2000, LAT_TOP = 80, LAT_BOTTOM = -58;
const merc = (lat) => Math.log(Math.tan(Math.PI / 4 + (lat * Math.PI) / 360));
const k = W / (2 * Math.PI);
const Y0 = k * merc(LAT_TOP), H = Math.round(Y0 - k * merc(LAT_BOTTOM));
const proj = ([lon, lat]) => {
  lat = Math.max(LAT_BOTTOM, Math.min(LAT_TOP, lat));
  return [((lon + 180) / 360) * W, Y0 - k * merc(lat)];
};
const unproj = ([x, y]) => [(x / W) * 360 - 180, (2 * Math.atan(Math.exp((Y0 - y) / k)) - Math.PI / 2) * 180 / Math.PI];

// Douglas-Peucker (الحلقة المقفولة بتتقسم نصين من أبعد نقطة)
function simplify(pts, tol) {
  const [x0, y0] = pts[0], [xn, yn] = pts[pts.length - 1];
  if (pts.length > 3 && x0 === xn && y0 === yn) {
    let m = 1, md = 0;
    pts.forEach((p, i) => { const d = Math.hypot(p[0] - x0, p[1] - y0); if (d > md) { md = d; m = i; } });
    return [...simplifyOpen(pts.slice(0, m + 1), tol).slice(0, -1), ...simplifyOpen(pts.slice(m), tol)];
  }
  return simplifyOpen(pts, tol);
}
function simplifyOpen(pts, tol) {
  if (pts.length < 4) return pts;
  const keep = new Uint8Array(pts.length); keep[0] = keep[pts.length - 1] = 1;
  const stack = [[0, pts.length - 1]];
  while (stack.length) {
    const [a, b] = stack.pop(); let max = 0, idx = -1;
    const [ax, ay] = pts[a], [bx, by] = pts[b], dx = bx - ax, dy = by - ay, len = Math.hypot(dx, dy) || 1e-9;
    for (let i = a + 1; i < b; i++) {
      const d = Math.abs(dy * pts[i][0] - dx * pts[i][1] + bx * ay - by * ax) / len;
      if (d > max) { max = d; idx = i; }
    }
    if (max > tol) { keep[idx] = 1; stack.push([a, idx], [idx, b]); }
  }
  return pts.filter((_, i) => keep[i]);
}
const area = (r) => r.reduce((s, p, i) => { const q = r[(i + 1) % r.length]; return s + p[0] * q[1] - q[0] * p[1]; }, 0) / 2;
const centroid = (r) => {
  let a = 0, cx = 0, cy = 0;
  r.forEach((p, i) => { const q = r[(i + 1) % r.length], f = p[0] * q[1] - q[0] * p[1]; a += f; cx += (p[0] + q[0]) * f; cy += (p[1] + q[1]) * f; });
  return a ? [cx / (3 * a), cy / (3 * a)] : r[0];
};
const f1 = (n) => (Math.round(n * 10) / 10).toString();

const fc = topo.feature(atlas, atlas.objects.countries);
const paths = [], countries = {};
for (const f of fc.features) {
  const a2 = f.id === '-99' || !f.id ? null : iso.numericToAlpha2(f.id);
  if (f.id === '010' || !f.geometry) continue; // أنتاركتيكا
  const polys = f.geometry.type === 'Polygon' ? [f.geometry.coordinates] : f.geometry.coordinates;
  let d = '', best = null, bestA = 0;
  for (const poly of polys) {
    for (const [ri, ring] of poly.entries()) {
      const p = simplify(ring.map(proj), 0.5);
      const A = Math.abs(area(p));
      if (A < 0.4 && !(ri === 0 && polys.length === 1)) continue;
      if (ri === 0 && A > bestA) { bestA = A; best = p; }
      d += 'M' + p.map((q) => f1(q[0]) + ' ' + f1(q[1])).join('L') + 'Z';
    }
  }
  if (!d) continue;
  const name = (a2 && iso.getName(a2, 'ar')) || f.properties.name;
  paths.push(`<path${a2 ? ` id="c-${a2}"` : ''} data-n="${name}" d="${d}"/>`);
  if (a2 && best) {
    const [lon, lat] = unproj(centroid(best));
    countries[a2] = [+lat.toFixed(2), +lon.toFixed(2), name];
  }
}
fs.writeFileSync(path.join(ROOT, 'public/assets/world-map.svg'),
  `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${W} ${H}"><!-- Natural Earth via world-atlas; tools/build-geo.cjs -->${paths.join('')}</svg>`);

// المدن: كل مدينة 50 ألف+ في العالم، و10 آلاف+ في الدول العربية
const ARAB = new Set(['SA', 'EG', 'AE', 'KW', 'QA', 'BH', 'OM', 'JO', 'IQ', 'LB', 'SY', 'PS', 'YE', 'SD', 'LY', 'TN', 'DZ', 'MA']);
const norm = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/^(al|el|ad|ar|as|at|az|ash)[\s-]+/, '').replace(/[^a-z]/g, '');
const out = {}, pop = {};
for (const c of cities) {
  if (c.population < (ARAB.has(c.country) ? 10000 : 50000)) continue;
  const [lon, lat] = c.loc.coordinates;
  for (const n of [c.name, ...(c.altName ? c.altName.split(',') : [])]) {
    const key = c.country + '|' + norm(n);
    if (norm(n) && (pop[key] ?? -1) < c.population) { out[key] = [+lat.toFixed(3), +lon.toFixed(3)]; pop[key] = c.population; }
  }
}
const php = (v) => JSON.stringify(v).replace(/\[/g, '[').replace(/"([A-Z]{2}\|[a-z]+)":/g, "'$1'=>").replace(/"([A-Z]{2})":/g, "'$1'=>").replace(/\{/g, '[').replace(/\}/g, ']');
fs.writeFileSync(path.join(ROOT, 'app/Support/geo-data.php'),
  `<?php\n// اتولّد من tools/build-geo.cjs (GeoNames CC BY 4.0 + Natural Earth). ماتعدلوش بإيدك.\nreturn ['countries' => ${php(countries)}, 'cities' => ${php(out)}];\n`);
console.log('paths', paths.length, 'svg KB', Math.round(fs.statSync(path.join(ROOT, 'public/assets/world-map.svg')).size / 1024), 'cities', Object.keys(out).length, 'H', H);
