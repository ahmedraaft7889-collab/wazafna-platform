{{-- حالة الربط: مش متربط / خطأ / آخر تحديث --}}
@if(! $ready)
  <section class="card" style="text-align:center;padding:36px 20px">
    <span class="k-ic" style="display:inline-grid;place-items:center;width:52px;height:52px;border-radius:14px;background:var(--blue-50);color:var(--blue);margin-bottom:12px"><i class="i i-{{ $icon }}" style="width:26px;height:26px"></i></span>
    <h2 style="margin:0 0 6px">لسه ماربطناش {{ $name }}</h2>
    <p class="muted" style="max-width:460px;margin:0 auto 16px">اربط حساب جوجل مرة واحدة، وبعدها الأرقام هتتسحب لوحدها كل ساعة وتظهر هنا من غير ما تفتح مواقع جوجل.</p>
    <a class="btn" href="{{ route('admin.google.settings') }}">اربط جوجل</a>
  </section>
@else
  @if($error)<div class="flash bad"><i class="i i-alert"></i><span>{{ $error }} <a href="{{ route('admin.google.settings') }}" style="color:inherit;text-decoration:underline">الإعدادات</a></span></div>@endif
  @if(! $at && ! $error)<div class="flash"><i class="i i-clock"></i>الأرقام لسه ماتسحبتش. دوس «حدّث من جوجل» فوق.</div>@endif
@endif
