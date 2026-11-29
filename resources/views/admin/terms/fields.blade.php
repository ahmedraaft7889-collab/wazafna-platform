@include('admin.partials.input', ['name' => 'name', 'label' => 'الاسم', 'value' => $term->name, 'required' => true])
@include('admin.partials.input', ['name' => 'slug', 'label' => 'الرابط', 'value' => $term->slug, 'ltr' => true, 'hint' => 'إنجليزي. لو فاضي بيتعمل تلقائي.'])
@if($kind === 'locations')
  @include('admin.partials.input', ['name' => 'country_id', 'label' => 'الدولة', 'type' => 'select', 'options' => $countries->pluck('name', 'id'), 'value' => $term->country_id])
@endif
@if($kind !== 'post-categories')
  @include('admin.partials.input', ['name' => 'intro', 'label' => 'نص تعريفي للصفحة', 'type' => 'textarea', 'rows' => 5, 'value' => $term->intro, 'hint' => 'فقرة فوق الوظائف. بتفرق جامد في ترتيب صفحات المدن والتخصصات.'])
  @include('admin.partials.input', ['name' => 'seo_title', 'label' => 'عنوان السيو', 'value' => $term->seo_title])
  @include('admin.partials.input', ['name' => 'seo_description', 'label' => 'وصف السيو', 'type' => 'textarea', 'rows' => 2, 'value' => $term->seo_description])
@endif
