@extends('employer.layout', ['title' => 'بيانات الشركة'])
@php $about = old('about', trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>'], ["\n\n", "\n"], (string) $company->about))))); @endphp
@section('body')
<form class="card" style="max-width:820px" method="post" action="{{ route('employer.company.update') }}" enctype="multipart/form-data">
  @csrf @method('put')
  <h1>بيانات الشركة</h1>
  <div style="display:flex;gap:14px;align-items:center;margin-bottom:14px">
    @if($company->logo)<img src="{{ $company->logo }}" alt="لوجو {{ $company->name }}" width="72" height="72" style="border-radius:12px;object-fit:contain;background:#f1f5f9">@endif
    <div class="field" style="flex:1;margin:0">
      <label for="logo">اللوجو</label>
      <input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp">
      <div class="hint">PNG أو JPG، مربع، أقل من 1 ميجا.</div>
      @error('logo')<div class="err">{{ $message }}</div>@enderror
    </div>
  </div>
  @include('admin.partials.input', ['name' => 'name', 'label' => 'اسم الشركة', 'value' => $company->name, 'required' => true])
  @include('admin.partials.input', ['name' => 'about', 'label' => 'نبذة عن الشركة', 'type' => 'textarea', 'rows' => 6, 'value' => $about, 'hint' => 'بتظهر في صفحة شركتك وتحت كل وظيفة.'])
  <div class="row">
    @include('admin.partials.input', ['name' => 'website', 'label' => 'الموقع', 'type' => 'url', 'value' => $company->website, 'ltr' => true])
    @include('admin.partials.input', ['name' => 'email', 'label' => 'إيميل الشركة', 'type' => 'email', 'value' => $company->email, 'ltr' => true])
    @include('admin.partials.input', ['name' => 'phone', 'label' => 'التليفون', 'type' => 'tel', 'value' => $company->phone, 'ltr' => true])
    @include('admin.partials.input', ['name' => 'country_id', 'label' => 'الدولة', 'type' => 'select', 'options' => $countries->pluck('name', 'id'), 'value' => $company->country_id])
  </div>
  <button class="btn">احفظ</button>
</form>
@endsection
