@php
  $title = $job->exists ? 'تعديل وظيفة' : 'وظيفة جديدة';
  $lines = fn ($k) => old($k, implode("\n", (array) ($job->$k ?? [])));
  $locOptions = $locations->groupBy(fn ($l) => $l->country?->name)->map(fn ($g) => $g->pluck('name', 'id'));
@endphp
@extends('admin.layout', ['title' => $title])
@section('actions')
  @if($job->exists)
    @if($job->status === 'published')<a class="btn ghost" href="{{ $job->url() }}" target="_blank" rel="noopener">عرض ↗</a>@endif
    <form method="post" action="{{ route('admin.jobs.duplicate', $job) }}">@csrf<button class="btn ghost">نسخة</button></form>
  @endif
@endsection
@section('content')
@if(!empty($duplicates) && $duplicates->isNotEmpty())
  <div class="card" style="margin-bottom:16px;background:#FFFBEB;border-color:#F59E0B;color:#92400E">
    <b>تنبيه تكرار:</b> فيه {{ $duplicates->count() }} وظيفة بنفس العنوان{{ $job->company_id ? ' والشركة' : '' }} خلال آخر 7 أيام:
    @foreach($duplicates as $d)
      <a href="{{ route('admin.jobs.edit', $d) }}" style="margin-inline-start:8px;text-decoration:underline">#{{ $d->id }} ({{ $d->status === 'published' ? 'منشورة' : 'مسودة/معلقة' }})</a>
    @endforeach
  </div>
@endif
<form method="post" action="{{ $job->exists ? route('admin.jobs.update', $job) : route('admin.jobs.store') }}" data-guard>
  @csrf @if($job->exists) @method('put') @endif
  <div class="edit-grid">
    <div>
      <div class="card">
        @include('admin.partials.input', ['name' => 'title', 'label' => 'عنوان الوظيفة', 'value' => $job->title, 'required' => true, 'placeholder' => 'مثلًا: مطلوب محاسب في الرياض براتب 7000'])
        @include('admin.partials.input', ['name' => 'slug', 'label' => 'الرابط', 'value' => $job->slug, 'ltr' => true,
          'hint' => 'إنجليزي قصير. لو سبته فاضي بيتعمل من العنوان. الرابط الكامل: /jobs/المدينة/الرابط-'.($job->id ?: 'الرقم'),
          'attrs' => 'data-slug-from="title" data-slug-type="job" data-slug-id="'.$job->id.'" data-url="'.route('admin.seo.slug').'"'])
        <label>وصف الوظيفة</label>
        @include('admin.partials.editor', ['name' => 'description', 'value' => old('description', $job->description), 'label' => 'وصف الوظيفة'])
        @error('description')<div class="err">{{ $message }}</div>@enderror
      </div>
      <div class="card">
        <h2>المهام والشروط والمزايا</h2>
        <p class="hint" style="margin-top:-6px">كل سطر = نقطة. بتظهر في صفحة الوظيفة وفي فيديو الريلز.</p>
        <div class="row">
          @include('admin.partials.input', ['name' => 'tasks', 'label' => 'المهام', 'type' => 'textarea', 'rows' => 6, 'value' => $lines('tasks'), 'attrs' => 'data-seo-list="المهام"'])
          @include('admin.partials.input', ['name' => 'requirements', 'label' => 'الشروط', 'type' => 'textarea', 'rows' => 6, 'value' => $lines('requirements'), 'attrs' => 'data-seo-list="الشروط"'])
          @include('admin.partials.input', ['name' => 'perks', 'label' => 'المزايا', 'type' => 'textarea', 'rows' => 6, 'value' => $lines('perks'), 'attrs' => 'data-seo-list="المزايا"'])
        </div>
      </div>
      <div class="card">
        <h2>تفاصيل الوظيفة</h2>
        <div class="row">
          @include('admin.partials.input', ['name' => 'company_id', 'label' => 'الشركة', 'type' => 'select', 'empty' => '— من غير شركة —', 'options' => $companies->pluck('name', 'id'), 'value' => $job->company_id])
          @include('admin.partials.input', ['name' => 'category_id', 'label' => 'التخصص', 'type' => 'select', 'empty' => '— اختار —', 'options' => $categories->pluck('name', 'id'), 'value' => $job->category_id])
          <div class="field" style="grid-column:1/-1">
            <span class="lbl">تخصصات إضافية <small class="muted">(الوظيفة هتظهر في صفحاتها كمان، زي «حكومية»)</small></span>
            @php($extra = $job->exists ? $job->categories->pluck('id')->all() : [])
            <div style="display:flex;flex-wrap:wrap;gap:6px 16px">@foreach($categories as $c)<label style="display:flex;gap:6px;align-items:center;font-weight:400"><input type="checkbox" name="extra_categories[]" value="{{ $c->id }}" @checked(in_array($c->id, $extra) && $c->id !== $job->category_id)> {{ $c->name }}</label>@endforeach</div>
          </div>
          <div class="field">
            <label for="f_location_id">المدينة</label>
            <select id="f_location_id" name="location_id">
              <option value="">— كل الدولة —</option>
              @foreach($locOptions as $country => $opts)<optgroup label="{{ $country }}">@foreach($opts as $id => $n)<option value="{{ $id }}" @selected((string) old('location_id', $job->location_id) === (string) $id)>{{ $n }}</option>@endforeach</optgroup>@endforeach
            </select>
            @error('location_id')<div class="err">{{ $message }}</div>@enderror
          </div>
          @include('admin.partials.input', ['name' => 'country_id', 'label' => 'الدولة', 'type' => 'select', 'options' => $countries->pluck('name', 'id'), 'value' => $job->country_id, 'hint' => 'بتتحدد تلقائي لو اخترت مدينة'])
          @include('admin.partials.input', ['name' => 'employment_type', 'label' => 'نوع الدوام', 'type' => 'select', 'options' => \App\Models\JobListing::TYPES, 'value' => $job->employment_type])
          @include('admin.partials.input', ['name' => 'experience', 'label' => 'الخبرة', 'value' => $job->experience, 'placeholder' => 'مثلًا: 3 سنين'])
          @include('admin.partials.input', ['name' => 'gender', 'label' => 'النوع', 'type' => 'select', 'empty' => 'الكل', 'options' => ['male' => 'رجال', 'female' => 'سيدات'], 'value' => $job->gender])
        </div>
        <h2>الراتب</h2>
        <div class="row">
          @include('admin.partials.input', ['name' => 'salary_min', 'label' => 'من', 'type' => 'number', 'value' => $job->salary_min, 'attrs' => 'min="0" inputmode="numeric"'])
          @include('admin.partials.input', ['name' => 'salary_max', 'label' => 'إلى', 'type' => 'number', 'value' => $job->salary_max, 'attrs' => 'min="0" inputmode="numeric"'])
          @include('admin.partials.input', ['name' => 'salary_currency', 'label' => 'العملة', 'type' => 'select', 'empty' => 'عملة الدولة', 'options' => \App\Models\JobListing::CURRENCIES, 'value' => $job->salary_currency])
          @include('admin.partials.input', ['name' => 'salary_period', 'label' => 'كل', 'type' => 'select', 'options' => ['MONTH' => 'شهر', 'YEAR' => 'سنة'], 'value' => $job->salary_period])
        </div>
        @include('admin.partials.input', ['name' => 'salary_text', 'label' => 'الراتب كتابة (لو مش معروف بالأرقام)', 'value' => $job->salary_text, 'placeholder' => 'يحدد بعد المقابلة'])
        <h2>طريقة التقديم</h2>
        <div class="row">
          @include('admin.partials.input', ['name' => 'apply_whatsapp', 'label' => 'واتساب', 'value' => $job->apply_whatsapp, 'ltr' => true, 'placeholder' => '9665xxxxxxxx'])
          @include('admin.partials.input', ['name' => 'apply_email', 'label' => 'إيميل', 'type' => 'email', 'value' => $job->apply_email, 'ltr' => true])
          @include('admin.partials.input', ['name' => 'apply_url', 'label' => 'رابط تقديم', 'type' => 'url', 'value' => $job->apply_url, 'ltr' => true])
        </div>
      </div>
    </div>

    <div class="sticky">
      <div class="card">
        <div class="row" style="grid-template-columns:1fr 1fr">
          @include('admin.partials.input', ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => ['published' => 'منشورة', 'pending' => 'مستنية مراجعة', 'draft' => 'مسودة'], 'value' => $job->status])
          @include('admin.partials.input', ['name' => 'expires_at', 'label' => 'تنتهي', 'type' => 'date', 'value' => $job->expires_at])
        </div>
        @include('admin.partials.input', ['name' => 'published_at', 'label' => 'وقت النشر', 'type' => 'datetime-local', 'value' => $job->published_at, 'hint' => 'لو حطيت وقت في المستقبل هتتنشر لوحدها ساعتها'])
        <label class="check"><input type="hidden" name="featured" value="0"><input type="checkbox" name="featured" value="1" @checked(old('featured', $job->featured))> مميزة (تظهر في الأول)</label>
        <label class="check" style="margin-top:6px"><input type="hidden" name="urgent" value="0"><input type="checkbox" name="urgent" value="1" @checked(old('urgent', $job->urgent))> عاجلة</label>
        @include('admin.partials.input', ['name' => 'image', 'label' => 'صورة (اختياري)', 'value' => $job->image, 'ltr' => true, 'upload' => 1200, 'hint' => 'لو فاضية بيتاخد لوجو الشركة'])
        <button class="btn" style="width:100%;justify-content:center;margin-top:6px">{{ $job->exists ? 'احفظ التعديلات' : 'انشر الوظيفة' }}</button>
        <div class="hint" style="text-align:center">Ctrl+S للحفظ السريع</div>
      </div>
      @include('admin.partials.seo-panel', ['type' => 'job', 'model' => $job])
      @if($job->exists)<button class="btn danger" form="delete-form" style="width:100%;justify-content:center">امسح الوظيفة</button>@endif
    </div>
  </div>
</form>
@if($job->exists)
<form id="delete-form" method="post" action="{{ route('admin.jobs.destroy', $job) }}" data-confirm="هتمسح الوظيفة «{{ $job->title }}» نهائي؟ رابطها هيحوّل لوظائف نفس المدينة.">@csrf @method('delete')</form>
@endif
@endsection
