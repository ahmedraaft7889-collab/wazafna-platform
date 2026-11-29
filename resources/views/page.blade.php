@extends('layouts.app', ['title' => $page->seo_title ?: $page->title, 'description' => $page->seo_description, 'canonical' => $page->url()])

@section('content')
<h1>{{ $page->title }}</h1>
<div class="prose">{!! $page->body !!}</div>
@endsection
