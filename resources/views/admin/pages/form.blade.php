@extends('admin.layout', ['title' => $page->exists ? 'تعديل صفحة' : 'صفحة جديدة'])
@section('actions')@if($page->exists && $page->status === 'published')<a class="btn ghost" href="{{ $page->url() }}" target="_blank" rel="noopener">عرض ↗</a>@endif @endsection
@section('content')
<form method="post" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}" data-guard>
  @csrf @if($page->exists) @method('put') @endif
  <div class="edit-grid">
    <div class="card">
      @include('admin.partials.input', ['name' => 'title', 'label' => 'عنوان الصفحة', 'value' => $page->title, 'required' => true])
      @include('admin.partials.input', ['name' => 'slug', 'label' => 'الرابط', 'value' => $page->slug, 'ltr' => true,
        'hint' => 'مثلًا about أو employers. ينفع مسار زي guides/cv.',
        'attrs' => 'data-slug-from="title" data-url="'.route('admin.seo.slug').'"'])
      <label>المحتوى</label>
      @include('admin.partials.editor', ['name' => 'body', 'value' => old('body', $page->body), 'label' => 'محتوى الصفحة'])
    </div>
    <div class="sticky">
      <div class="card">
        @include('admin.partials.input', ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => ['published' => 'منشورة', 'draft' => 'مسودة'], 'value' => $page->status])
        <button class="btn" style="width:100%;justify-content:center">احفظ</button>
      </div>
      @include('admin.partials.seo-panel', ['type' => 'page', 'model' => $page])
      @if($page->exists)<button class="btn danger" form="delete-form" style="width:100%;justify-content:center">امسح الصفحة</button>@endif
    </div>
  </div>
</form>
@if($page->exists)
<form id="delete-form" method="post" action="{{ route('admin.pages.destroy', $page) }}" data-confirm="هتمسح الصفحة «{{ $page->title }}» نهائي؟">@csrf @method('delete')</form>
@endif
@endsection
