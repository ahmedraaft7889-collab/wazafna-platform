{{-- لوحة السيو اللايف: بتحلل الصفحة كل ما الكاتب يوقف كتابة --}}
@php $m = $model; @endphp
<div class="card seo" data-seo-panel data-type="{{ $type }}" data-id="{{ $m->id }}" data-url="{{ route('admin.seo.analyze') }}">
  <div class="seo-head">
    <div class="ring" data-ring style="--p:0"><b data-score>–</b><small>/100</small></div>
    <div>
      <h2 style="margin:0">تحليل السيو</h2>
      <div class="muted small" data-verdict>اكتب عشان يبدأ التحليل</div>
    </div>
  </div>

  @if($type !== 'page')
  <div class="field">
    <label for="focus_keyword">الكلمة المفتاحية</label>
    <input id="focus_keyword" type="text" name="focus_keyword" value="{{ old('focus_keyword', $m->focus_keyword) }}" placeholder="مثلًا: وظائف محاسب في الرياض">
    <div class="hint">الجملة اللي الناس بتكتبها في جوجل وعايز الصفحة دي تطلع فيها.</div>
  </div>
  @endif
  <div class="field">
    <label for="seo_title">عنوان السيو <span class="muted small" data-count="seo_title"></span></label>
    <input id="seo_title" type="text" name="seo_title" value="{{ old('seo_title', $m->seo_title) }}" placeholder="لو فاضي هياخد عنوان الصفحة">
    <div class="meter"><i data-meter="seo_title"></i></div>
  </div>
  <div class="field">
    <label for="seo_description">وصف السيو <span class="muted small" data-count="seo_description"></span></label>
    <textarea id="seo_description" name="seo_description" rows="3" maxlength="320" placeholder="110 لـ 160 حرف فيهم الكلمة المفتاحية">{{ old('seo_description', $m->seo_description) }}</textarea>
    <div class="meter"><i data-meter="seo_description"></i></div>
  </div>

  <div class="serp" aria-label="معاينة جوجل">
    <div class="serp-url" data-prev-url dir="ltr"></div>
    <div class="serp-title" data-prev-title></div>
    <div class="serp-desc" data-prev-desc></div>
  </div>

  <div class="seo-stats small muted" data-stats></div>
  <ul class="checks" data-checks></ul>

  <h2 style="margin-top:16px">بيانات جوجل</h2>
  <div class="insights" data-insights><p class="muted small">بتحمل…</p></div>

  <h2 style="margin-top:16px">روابط داخلية مقترحة</h2>
  <div class="muted small" style="margin-bottom:6px">حدد كلمة في المحتوى ودوس "اربط"، أو دوس من غير تحديد يتحط في مكان المؤشر.</div>
  <ul class="links" data-links><li class="muted small">هتظهر لما تكتب الكلمة المفتاحية أو العنوان.</li></ul>
</div>
@once
@push('head')
<style>
.seo-head{display:flex;gap:14px;align-items:center;margin-bottom:14px}
.ring{--c:#b91c1c;width:74px;height:74px;border-radius:50%;flex:none;display:grid;place-items:center;align-content:center;
  background:radial-gradient(closest-side,#fff 78%,transparent 80% 100%),conic-gradient(var(--c) calc(var(--p)*1%),#e2e8f0 0)}
.ring b{font-size:22px;line-height:1}.ring small{font-size:11px;color:var(--muted)}
.ring.warn{--c:#d97706}.ring.good{--c:#15803d}
.meter{height:4px;background:#e2e8f0;border-radius:4px;margin-top:4px;overflow:hidden}.meter i{display:block;height:100%;width:0;background:#b91c1c;transition:width .2s}
.meter i.good{background:#15803d}.meter i.warn{background:#d97706}
.serp{border:1px solid var(--line);border-radius:10px;padding:10px 12px;margin:4px 0 12px;background:#fff;font-family:arial,sans-serif}
.serp-url{font-size:12px;color:#202124;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.serp-title{color:#1a0dab;font-size:18px;line-height:1.3;margin:2px 0}.serp-desc{color:#4d5156;font-size:13px;line-height:1.5}
.checks{list-style:none;padding:0;margin:10px 0 0}.checks li{display:flex;gap:8px;padding:6px 0;border-top:1px solid #f1f5f9;font-size:14px}
.checks li:before{content:"";flex:none;width:10px;height:10px;border-radius:50%;margin-top:7px;background:#15803d}
.checks li.warn:before{background:#d97706}.checks li.bad:before{background:#b91c1c}
.checks li.good{color:var(--muted)}
.links{list-style:none;padding:0;margin:0}.links li{display:flex;gap:8px;align-items:center;padding:5px 0;border-top:1px solid #f1f5f9;font-size:14px}
.links li span{flex:1;min-width:0}.links li .badge{flex:none}.links li.done span{color:var(--muted);text-decoration:line-through}
.seo-stats{display:flex;flex-wrap:wrap;gap:4px 12px}
.insights h3{font-size:14px;margin:12px 0 2px}.insights p{margin:0 0 6px}
.ins{list-style:none;padding:0;margin:0}.ins li{display:flex;gap:8px;align-items:center;flex-wrap:wrap;padding:5px 0;border-top:1px solid #f1f5f9;font-size:14px}
.ins li>span:first-child{flex:1;min-width:0}.ins li.ok>span:first-child{color:var(--muted)}
.chips{display:flex;flex-wrap:wrap;gap:6px}.chip{font-size:13px;padding:3px 9px;border-radius:999px;background:#f1f5f9;color:var(--ink)}.chip.ok{background:#e8f6ee;color:#0f7a3d}
</style>
@endpush
@push('scripts')
<script src="{{ asset('assets/admin.js') }}?v={{ @filemtime(public_path('assets/admin.js')) }}" defer></script>
@endpush
@endonce
