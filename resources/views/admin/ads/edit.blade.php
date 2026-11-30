@extends('admin.layout', ['title' => 'مكان إعلان: '.$slot->name])
@section('content')
<form class="card" style="max-width:820px" method="post" action="{{ route('admin.ads.update', $slot) }}">
  @csrf @method('put')
  @include('admin.partials.input', ['name' => 'name', 'label' => 'الاسم', 'value' => $slot->name, 'required' => true])
  <div class="row">
    @include('admin.partials.input', ['name' => 'provider', 'label' => 'النوع', 'type' => 'select', 'options' => ['none' => 'مقفول', 'adsense' => 'Google AdSense', 'direct' => 'إعلان مباشر (صورة + رابط)'], 'value' => $slot->provider])
    @include('admin.partials.input', ['name' => 'min_height', 'label' => 'الارتفاع المحجوز (px)', 'type' => 'number', 'value' => $slot->min_height, 'hint' => 'عادة 90 للبانر و 250 للمربع'])
    @include('admin.partials.input', ['name' => 'starts_at', 'label' => 'يبدأ', 'type' => 'date', 'value' => $slot->starts_at])
    @include('admin.partials.input', ['name' => 'ends_at', 'label' => 'ينتهي', 'type' => 'date', 'value' => $slot->ends_at, 'hint' => 'للإعلانات المدفوعة لمدة'])
  </div>
  @include('admin.partials.input', ['name' => 'code', 'label' => 'كود AdSense', 'type' => 'textarea', 'rows' => 5, 'value' => $slot->code, 'attrs' => 'dir="ltr" spellcheck="false"', 'hint' => 'الصق كود الوحدة (ins) بس. السكريبت الأساسي بيتحمل لوحده.'])
  <div class="row">
    @include('admin.partials.input', ['name' => 'image', 'label' => 'صورة الإعلان المباشر', 'value' => $slot->image, 'ltr' => true, 'upload' => 1200])
    @include('admin.partials.input', ['name' => 'url', 'label' => 'رابط الإعلان المباشر', 'type' => 'url', 'value' => $slot->url, 'ltr' => true])
  </div>
  <label class="check"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active', $slot->active))> شغّال</label>
  <p><button class="btn">احفظ</button> <a class="btn ghost" href="{{ route('admin.ads.index') }}">رجوع</a></p>
</form>
@endsection
