@extends('admin.layout', ['title' => $post->exists ? 'تعديل مقال' : 'مقال جديد'])
@section('actions')@if($post->exists && $post->status === 'published')<a class="btn ghost" href="{{ $post->url() }}" target="_blank" rel="noopener">عرض ↗</a>@endif @endsection
@section('content')
<form method="post" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" data-guard>
  @csrf @if($post->exists) @method('put') @endif
  <div class="edit-grid">
    <div>
      <div class="card">
        @include('admin.partials.input', ['name' => 'title', 'label' => 'عنوان المقال', 'value' => $post->title, 'required' => true])
        @include('admin.partials.input', ['name' => 'slug', 'label' => 'الرابط', 'value' => $post->slug, 'ltr' => true,
          'hint' => 'الرابط: /blog/الرابط. لو غيّرته بعد النشر، القديم بيتحوّل 301 تلقائي.',
          'attrs' => 'data-slug-from="title" data-url="'.route('admin.seo.slug').'"'])
        <label>المحتوى</label>
        @include('admin.partials.editor', ['name' => 'body', 'value' => old('body', $post->body), 'label' => 'محتوى المقال'])
        @error('body')<div class="err">{{ $message }}</div>@enderror
      </div>
      <div class="card">
        @include('admin.partials.input', ['name' => 'excerpt', 'label' => 'مقدمة قصيرة', 'type' => 'textarea', 'rows' => 3, 'value' => $post->excerpt, 'hint' => 'بتظهر في صفحة المقالات وكارت المقال'])
      </div>
    </div>
    <div class="sticky">
      <div class="card">
        <div class="row" style="grid-template-columns:1fr 1fr">
          @include('admin.partials.input', ['name' => 'status', 'label' => 'الحالة', 'type' => 'select', 'options' => ['published' => 'منشور', 'draft' => 'مسودة'], 'value' => $post->status])
          @include('admin.partials.input', ['name' => 'post_category_id', 'label' => 'القسم', 'type' => 'select', 'empty' => '—', 'options' => $categories->pluck('name', 'id'), 'value' => $post->post_category_id])
        </div>
        @include('admin.partials.input', ['name' => 'published_at', 'label' => 'وقت النشر', 'type' => 'datetime-local', 'value' => $post->published_at])
        @include('admin.partials.input', ['name' => 'cover', 'label' => 'الصورة البارزة', 'value' => $post->cover, 'ltr' => true, 'upload' => 1600, 'placeholder' => '/wp-content/uploads/...'])
        <button class="btn" style="width:100%;justify-content:center">{{ $post->exists ? 'احفظ التعديلات' : 'انشر المقال' }}</button>
        <div class="hint" style="text-align:center">Ctrl+S للحفظ السريع</div>
      </div>
      @include('admin.partials.seo-panel', ['type' => 'post', 'model' => $post])
      @if($post->exists)<button class="btn danger" form="delete-form" style="width:100%;justify-content:center">امسح المقال</button>@endif
    </div>
  </div>
</form>
@if($post->exists)
<form id="delete-form" method="post" action="{{ route('admin.posts.destroy', $post) }}" data-confirm="هتمسح المقال «{{ $post->title }}» نهائي؟">@csrf @method('delete')</form>
@endif
@endsection
