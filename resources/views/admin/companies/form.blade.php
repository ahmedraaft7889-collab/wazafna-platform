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
        @include('admin.partials.input', ['name' => 'logo', 'label' => 'اللوجو', 'value' => $company->logo, 'ltr' => true, 'upload' => 400])
        <label class="check"><input type="hidden" name="verified" value="0"><input type="checkbox" name="verified" value="1" @checked(old('verified', $company->verified))> شركة موثقة (وظايفها بتتنشر من غير مراجعة)</label>
        @include('admin.partials.input', ['name' => 'status', 'label' => 'الحساب', 'type' => 'select', 'options' => ['active' => 'شغال', 'blocked' => 'موقوف'], 'value' => $company->status ?? 'active'])
        <button class="btn" style="width:100%;justify-content:center;margin-top:10px">احفظ</button>
      </div>
      @include('admin.partials.seo-panel', ['type' => 'company', 'model' => $company])
      @if($company->exists)<button class="btn danger" form="delete-form" style="width:100%;justify-content:center">امسح الشركة</button>@endif
    </div>
  </div>
</form>
@if($company->exists && auth()->user()->isAdmin())
<div class="card" style="max-width:760px;margin-top:16px">
  <h2>الباقة</h2>
  <p>@if($sub)<b>{{ $sub->plan->name }}</b>: استخدمت {{ $sub->jobs_used }} من {{ $sub->plan->job_limit }} وظيفة، لحد {{ $sub->ends_at->format('Y-m-d') }}.@else مفيش باقة شغالة (هتاخد المجانية أول ما تدخل).@endif</p>
  <form method="post" action="{{ route('admin.companies.plan', $company) }}" style="display:flex;gap:8px;align-items:end" data-confirm="هتفعّل باقة جديدة تبدأ من النهارده وتلغي الحالية؟">
    @csrf
    <div class="field" style="margin:0;flex:1"><label for="plan_id">تفعيل باقة يدوي (تحويل بنكي مثلًا)</label>
      <select id="plan_id" name="plan_id">@foreach($plans as $pl)<option value="{{ $pl->id }}">{{ $pl->name }} ({{ $pl->price }} ريال)</option>@endforeach</select></div>
    <button class="btn">فعّل</button>
  </form>
  @if($users->isNotEmpty())<p class="small muted">حسابات الشركة: {{ $users->map(fn ($u) => $u->name.' ('.$u->email.')')->implode('، ') }}</p>@endif
</div>
@endif
@if($company->exists)
<form id="delete-form" method="post" action="{{ route('admin.companies.destroy', $company) }}" data-confirm="هتمسح شركة «{{ $company->name }}»؟ وظايفها هتفضل من غير شركة.">@csrf @method('delete')</form>
@endif
@endsection
