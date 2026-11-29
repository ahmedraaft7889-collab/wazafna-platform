{{-- صندوق "ابعتلي الوظايف دي على الإيميل". $alertFor: country_id / location_id / category_id / label --}}
@php($af = $alertFor ?? [])
<form class="card alert-box" id="alert-box" method="post" action="{{ route('alerts.store') }}">
  @csrf
  <span class="ico" aria-hidden="true"><i class="ic i-bell"></i></span>
  <b>ابعتلي {{ $af['label'] ?? 'الوظايف الجديدة' }} على الإيميل</b>
  <p class="small muted" style="margin:0">مجانًا، وتقدر تلغيه بضغطة واحدة.</p>
  @if(session('alert_ok'))<p class="small" role="status" style="color:var(--green);margin:0 0 8px">{{ session('alert_ok') }}</p>@endif
  @if(session('alert_bad'))<p class="small" role="alert" style="color:#b91c1c;margin:0 0 8px">{{ session('alert_bad') }}</p>@endif
  @error('email')<p class="small" role="alert" style="color:#b91c1c;margin:0 0 8px">{{ $message }}</p>@enderror
  @foreach(['country_id', 'location_id', 'category_id'] as $k)@if(!empty($af[$k]))<input type="hidden" name="{{ $k }}" value="{{ $af[$k] }}">@endif @endforeach
  <input type="hidden" name="newsletter" value="0">
  <div class="search">
    <label for="alert-email" class="sr">الإيميل</label>
    <input id="alert-email" type="email" name="email" required autocomplete="email" dir="ltr" placeholder="name@gmail.com">
    <input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" class="sr">
    <button class="btn">فعّل التنبيه</button>
  </div>
  <a class="small" href="{{ route('alerts.create', array_filter(\Illuminate\Support\Arr::only($af, ['country_id', 'location_id', 'category_id']))) }}">اختار المجال والمدينة بنفسك</a>
</form>
