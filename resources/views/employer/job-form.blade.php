@extends('employer.layout', ['title' => $job->exists ? 'تعديل وظيفة' : 'انشر وظيفة جديدة'])
@php
  $lines = fn ($k) => old($k, implode("\n", (array) ($job->$k ?? [])));
  $desc = old('description', trim(html_entity_decode(strip_tags(str_replace(['</p>', '<br>'], ["\n\n", "\n"], (string) $job->description)))));
@endphp
@section('body')
<form method="post" action="{{ $job->exists ? route('employer.jobs.update', $job) : route('employer.jobs.store') }}">
  @csrf @if($job->exists) @method('put') @endif
  <div class="layout">
    <div>
      <div class="card">
        <h1>{{ $job->exists ? 'تعديل وظيفة' : 'انشر وظيفة جديدة' }}</h1>
        @include('admin.partials.input', ['name' => 'title', 'label' => 'المسمى الوظيفي', 'value' => $job->title, 'required' => true, 'placeholder' => 'مثلًا: محاسب عام في الرياض', 'hint' => 'اكتب المسمى والمدينة. العناوين الواضحة بتجيب متقدمين أكتر.'])
        @include('admin.partials.input', ['name' => 'description', 'label' => 'وصف الوظيفة', 'type' => 'textarea', 'rows' => 8, 'value' => $desc, 'required' => true, 'hint' => 'عن الشركة والوظيفة ومكان الشغل. سطر فاضي بين كل فقرة.'])
        <div class="row">
          @include('admin.partials.input', ['name' => 'tasks', 'label' => 'المهام (كل سطر مهمة)', 'type' => 'textarea', 'rows' => 5, 'value' => $lines('tasks')])
          @include('admin.partials.input', ['name' => 'requirements', 'label' => 'الشروط (كل سطر شرط)', 'type' => 'textarea', 'rows' => 5, 'value' => $lines('requirements')])
        </div>
        @include('admin.partials.input', ['name' => 'perks', 'label' => 'المزايا (سكن، مواصلات، تأمين...)', 'type' => 'textarea', 'rows' => 3, 'value' => $lines('perks')])
      </div>
      <div class="card" style="margin-top:14px">
        <h2 style="margin-top:0">التفاصيل</h2>
        <div class="row">
          @include('admin.partials.input', ['name' => 'category_id', 'label' => 'التخصص', 'type' => 'select', 'empty' => '— اختار —', 'options' => $categories->pluck('name', 'id'), 'value' => $job->category_id])
          <div class="field">
            <label for="f_location_id">المدينة</label>
            <select id="f_location_id" name="location_id">
              <option value="">— كل الدولة —</option>
              @foreach($locations->groupBy(fn ($l) => $l->country?->name) as $country => $locs)<optgroup label="{{ $country }}">@foreach($locs as $l)<option value="{{ $l->id }}" @selected((string) old('location_id', $job->location_id) === (string) $l->id)>{{ $l->name }}</option>@endforeach</optgroup>@endforeach
            </select>
          </div>
          @include('admin.partials.input', ['name' => 'country_id', 'label' => 'الدولة', 'type' => 'select', 'options' => $countries->pluck('name', 'id'), 'value' => $job->country_id])
          @include('admin.partials.input', ['name' => 'employment_type', 'label' => 'نوع الدوام', 'type' => 'select', 'options' => \App\Models\JobListing::TYPES, 'value' => $job->employment_type])
          @include('admin.partials.input', ['name' => 'experience', 'label' => 'الخبرة', 'value' => $job->experience, 'placeholder' => 'مثلًا: سنتين'])
          @include('admin.partials.input', ['name' => 'gender', 'label' => 'متاحة لـ', 'type' => 'select', 'empty' => 'الكل', 'options' => ['male' => 'رجال', 'female' => 'سيدات'], 'value' => $job->gender])
        </div>
        <h2>الراتب</h2>
        <div class="row">
          @include('admin.partials.input', ['name' => 'salary_min', 'label' => 'من', 'type' => 'number', 'value' => $job->salary_min, 'attrs' => 'min="0" inputmode="numeric"'])
          @include('admin.partials.input', ['name' => 'salary_max', 'label' => 'إلى', 'type' => 'number', 'value' => $job->salary_max, 'attrs' => 'min="0" inputmode="numeric"'])
          @include('admin.partials.input', ['name' => 'salary_period', 'label' => 'كل', 'type' => 'select', 'options' => ['MONTH' => 'شهر', 'YEAR' => 'سنة'], 'value' => $job->salary_period])
        </div>
        @include('admin.partials.input', ['name' => 'salary_text', 'label' => 'أو اكتبه كلام', 'value' => $job->salary_text, 'placeholder' => 'يحدد بعد المقابلة', 'hint' => 'الوظايف اللي فيها راتب بالأرقام بتجيب متقدمين أكتر بكتير وبتظهر أعلى في جوجل.'])
      </div>
    </div>
    <aside>
      <div class="card">
        <h2 style="margin-top:0">إزاي يقدّموا؟</h2>
        @include('admin.partials.input', ['name' => 'apply_whatsapp', 'label' => 'واتساب', 'type' => 'tel', 'value' => $job->apply_whatsapp, 'ltr' => true, 'placeholder' => '9665xxxxxxxx'])
        @include('admin.partials.input', ['name' => 'apply_email', 'label' => 'إيميل', 'type' => 'email', 'value' => $job->apply_email, 'ltr' => true])
        @include('admin.partials.input', ['name' => 'apply_url', 'label' => 'أو رابط تقديم', 'type' => 'url', 'value' => $job->apply_url, 'ltr' => true])
        @if(!$job->exists && $sub)
          @if($sub->featuredLeft() > 0)
            <label class="check"><input type="checkbox" name="featured" value="1" @checked(old('featured'))> وظيفة مميزة (تظهر في الأول) · فاضل {{ $sub->featuredLeft() }}</label>
          @endif
          <p class="small muted">هتتخصم وظيفة من باقتك (فاضل {{ $sub->jobsLeft() }}) وتفضل ظاهرة {{ $sub->plan->job_duration_days }} يوم.</p>
        @endif
        <button class="btn" style="width:100%">{{ $job->exists ? 'احفظ التعديل' : 'انشر الوظيفة' }}</button>
      </div>
    </aside>
  </div>
</form>
@endsection
