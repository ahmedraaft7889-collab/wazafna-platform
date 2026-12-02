@extends('admin.layout', ['title' => 'استوديو البوستات'])
@push('head')
<style>
@font-face{font-family:PlexS;src:url(/fonts/plex-arabic-400.woff2) format("woff2");font-weight:400}
@font-face{font-family:PlexS;src:url(/fonts/plex-arabic-600.woff2) format("woff2");font-weight:600}
@font-face{font-family:PlexS;src:url(/fonts/plex-arabic-700.woff2) format("woff2");font-weight:700}
.st{display:grid;grid-template-columns:280px 1fr;gap:16px;align-items:start}
.st-list{max-height:75vh;overflow:auto;padding:0}.st-list a{display:block;padding:10px 12px;border-top:1px solid var(--line);color:inherit;text-decoration:none;font-size:14px}.st-list a.on{background:#EEF4FD;font-weight:700}.st-list small{display:block;color:#64748b}
.st-main{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:16px;align-items:start}
.st canvas{width:100%;height:auto;border-radius:10px;border:1px solid var(--line);display:block;background:#0F244E}
.st-tpl,.st-size{display:flex;gap:6px;flex-wrap:wrap;margin:0 0 10px}.st-tpl button.on,.st-size button.on{outline:2px solid #105DC7;outline-offset:1px}
.st textarea{width:100%;min-height:420px;font:inherit;font-size:15px;line-height:1.8;padding:12px;border:1px solid var(--line);border-radius:10px;resize:vertical}
#st-bgmsg,#st-aimsg{overflow-wrap:anywhere}
.st-acts{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
@media(max-width:1100px){.st,.st-main{grid-template-columns:1fr}.st-list{max-height:260px}}
</style>
@endpush
@section('content')
<p><a href="{{ route('admin.social.index') }}">‹ رجوع للسوشيال</a></p>
<div class="st">
  <div class="card st-list">
    <form method="get" style="padding:10px"><input name="q" value="{{ $q }}" placeholder="دوّر على وظيفة…" style="width:100%"></form>
    @forelse($jobs as $j)
      <a href="{{ route('admin.social.studio', ['job' => $j->id, 'q' => $q ?: null]) }}" class="{{ $job && $job->id === $j->id ? 'on' : '' }}">{{ $j->title }}<small>{{ $j->company?->name }} · {{ $j->placeLabel() }}</small></a>
    @empty <p class="muted" style="padding:10px">مفيش نتايج.</p>
    @endforelse
  </div>
  @if($data)
  <div class="st-main">
    <div class="card">
      <h2 style="margin-top:0">الصورة</h2>
      <div class="st-size"><button type="button" class="btn ghost sm on" data-size="sq">مربع (فيسبوك/انستجرام)</button><button type="button" class="btn ghost sm" data-size="story">ستوري</button></div>
      <div class="st-tpl"><button type="button" class="btn ghost sm on" data-tpl="navy">كحلي</button><button type="button" class="btn ghost sm" data-tpl="blue">أزرق</button><button type="button" class="btn ghost sm" data-tpl="light">فاتح</button><button type="button" class="btn ghost sm" data-tpl="bold">عاجل/قوي</button></div>
      <div class="st-size"><span class="small muted" style="align-self:center">لون العنوان:</span><button type="button" class="btn ghost sm on" data-tc="white">أبيض</button><button type="button" class="btn ghost sm" data-tc="sky">أزرق سماوي</button><button type="button" class="btn ghost sm" data-tc="gold">ذهبي</button><button type="button" class="btn ghost sm" data-tc="mint">أخضر نعناعي</button></div>
      <div class="st-size" id="st-bgs"><button type="button" class="btn ghost sm on" data-bg="plain">خلفية سادة</button>@if($data['photo'])<button type="button" class="btn ghost sm" data-bg="photo">صورة الدولة</button>@endif @foreach(\App\Services\Studio\Backgrounds::SOURCES as $k => $label)<button type="button" class="btn ghost sm" data-bg="{{ $k }}" @unless($bgs[$k]) disabled title="حط المفاتيح من «مفاتيح الشبكات»" @endunless >{{ $label }}</button>@endforeach</div>
      <p class="muted small" id="st-bgmsg" hidden></p>@unless($bgs['pixabay'] && $bgs['cloudflare'])<p class="muted small">مفاتيح Pixabay و Cloudflare بتتحط من <a href="{{ route('admin.social.settings') }}">مفاتيح الشبكات</a>. Pollinations شغال من غير مفتاح.</p>@endunless
      <canvas id="st-c" width="1080" height="1080"></canvas>
      <div class="st-acts"><button type="button" class="btn" id="st-dl">⬇ تحميل الصورة</button><button type="button" class="btn ghost" id="st-cpimg">نسخ الصورة</button><button type="button" class="btn ghost" id="st-cpboth">📋 نسخ الصورة + النص</button></div>
    </div>
    <div class="card">
      <h2 style="margin-top:0">نص البوست</h2>
      <textarea id="st-t" spellcheck="false"></textarea>
      <div class="st-acts"><button type="button" class="btn" id="st-copy">نسخ النص</button><button type="button" class="btn ghost" id="st-next">↻ صيغة تانية</button></div>
      <div class="st-acts" style="align-items:center">@if($ai)<select id="st-style"><option value="friendly">ودود بالمصري</option><option value="pro">احترافي فصحى</option><option value="urgent">حماسي ومستعجل</option></select><button type="button" class="btn ghost" id="st-ai">✨ اكتبه بجيميناي</button>@else<span class="muted small">عشان جيميناي يكتب النص، حط مفتاحه من <a href="{{ route('admin.social.settings') }}">مفاتيح الشبكات</a>.</span>@endif</div>
      <p class="muted small" id="st-aimsg" hidden></p>
      <p class="muted small">تقدر تعدّل في النص قبل النسخ.</p>
    </div>
  </div>
  @else <div class="card"><p class="muted">اختار وظيفة من القايمة.</p></div>
  @endif
</div>
@if($data)
<script>window.STUDIO={!! json_encode($data + ['ai' => $ai ? route('admin.social.studio.ai', [$job, '__K__']) : null, 'bgUrl' => route('admin.social.studio.bg', [$job, '__S__'])], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!};</script>
<script src="{{ asset('assets/social-studio.js') }}?v={{ @filemtime(public_path('assets/social-studio.js')) }}" defer></script>
@endif
@endsection
