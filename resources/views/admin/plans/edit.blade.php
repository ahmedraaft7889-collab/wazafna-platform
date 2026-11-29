@extends('admin.layout', ['title' => 'باقة: '.$plan->name])
@section('content')
<form class="card" style="max-width:760px" method="post" action="{{ route('admin.plans.update', $plan) }}">
  @csrf @method('put')
  <div class="row">
    @include('admin.partials.input', ['name' => 'name', 'label' => 'الاسم', 'value' => $plan->name, 'required' => true])
    @include('admin.partials.input', ['name' => 'price', 'label' => 'السعر (الخليج)', 'type' => 'number', 'value' => $plan->price])
    @include('admin.partials.input', ['name' => 'price_egp', 'label' => 'السعر لمصر (جنيه)', 'type' => 'number', 'value' => $plan->price_egp])
    @include('admin.partials.input', ['name' => 'currency', 'label' => 'العملة', 'value' => $plan->currency, 'ltr' => true])
    @include('admin.partials.input', ['name' => 'period', 'label' => 'كل', 'type' => 'select', 'options' => ['month' => 'شهر', 'year' => 'سنة'], 'value' => $plan->period])
    @include('admin.partials.input', ['name' => 'job_limit', 'label' => 'عدد الوظائف', 'type' => 'number', 'value' => $plan->job_limit])
    @include('admin.partials.input', ['name' => 'job_duration_days', 'label' => 'مدة ظهور الوظيفة (يوم)', 'type' => 'number', 'value' => $plan->job_duration_days])
    @include('admin.partials.input', ['name' => 'featured_limit', 'label' => 'وظائف مميزة', 'type' => 'number', 'value' => $plan->featured_limit])
    @include('admin.partials.input', ['name' => 'sort', 'label' => 'الترتيب', 'type' => 'number', 'value' => $plan->sort])
  </div>
  @include('admin.partials.input', ['name' => 'features', 'label' => 'المميزات (كل سطر ميزة)', 'type' => 'textarea', 'rows' => 5, 'value' => implode("\n", (array) $plan->features)])
  <label class="check"><input type="hidden" name="active" value="0"><input type="checkbox" name="active" value="1" @checked(old('active', $plan->active))> ظاهرة في صفحة الأسعار</label>
  <p><button class="btn">احفظ</button> <a class="btn ghost" href="{{ route('admin.plans.index') }}">رجوع</a></p>
</form>
@endsection
