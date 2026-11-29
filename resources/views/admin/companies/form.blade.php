@extends('admin.layout', ['title' => $company->exists ? 'تعديل شركة' : 'شركة جديدة'])
@section('actions')@if($company->exists)<a class="btn ghost" href="{{ $company->url() }}" target="_blank" rel="noopener">عرض ↗</a>@endif @endsection
@section('content')
<form method="post" action="{{ $company->exists ? route('admin.companies.update', $company) : route('admin.companies.store') }}" data-guard>
  @csrf @if($company->exists) @method('put') @endif
  <div class="edit-grid">
    <div>
      <div class="card">
        @include('admin.partials.input', ['name' => 'name', 'label' => 'اسم الشركة', 'value' => $company->name, 'required' => true])
        @include('admin.partials.input', ['name' => 'slug', 'label' => 'الرابط', 'value' => $company->slug, 'ltr' => true, 'hint' => 'الرابط: /companies/الرابط',
          'attrs' => 'data-slug-from="name" data-url="'.route('admin.seo.slug').'"'])
        <label>عن الشركة</label>
        @include('admin.partials.editor', ['name' => 'about', 'value' => old('about', $company->about), 'label' => 'عن الشركة'])
      </div>
      <div class="card">
        <div class="row">
          @include('admin.partials.input', ['name' => 'website', 'label' => 'الموقع', 'type' => 'url', 'value' => $company->website, 'ltr' => true])
          @include('admin.partials.input', ['name' => 'email', 'label' => 'الإيميل', 'type' => 'email', 'value' => $company->email, 'ltr' => true])
          @include('admin.partials.input', ['name' => 'phone', 'label' => 'التليفون', 'value' => $company->phone, 'ltr' => true])
          @include('admin.partials.input', ['name' => 'country_id', 'label' => 'الدولة', 'type' => 'select', 'empty' => '—', 'options' => $countries->pluck('name', 'id'), 'value' => $company->country_id])
        </div>
      </div>
    </div>
    <div class="sticky">
      <div class="card">
        @include('admin.partials.input', ['name' => 'logo', 'label' => 'اللوجو', 'value' => $company->logo, 'ltr' => true])
        <label class="check"><input type="hidden" name="verified" value="0"><input type="checkbox" name="verified" value="1" @checked(old('verified', $company->verified))> شركة موثقة</label>
        <button class="btn" style="width:100%;justify-content:center;margin-top:10px">احفظ</button>
      </div>
      @include('admin.partials.seo-panel', ['type' => 'company', 'model' => $company])
      @if($company->exists)<button class="btn danger" form="delete-form" style="width:100%;justify-content:center">امسح الشركة</button>@endif
    </div>
  </div>
</form>
@if($company->exists)
<form id="delete-form" method="post" action="{{ route('admin.companies.destroy', $company) }}" data-confirm="هتمسح شركة «{{ $company->name }}»؟ وظايفها هتفضل من غير شركة.">@csrf @method('delete')</form>
@endif
@endsection
