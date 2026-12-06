@extends('layouts.app', ['title' => $page->seo_title ?: $page->title, 'description' => $page->seo_description ?: \App\Support\Seo::cutWords(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $page->body)))), 155), 'canonical' => $page->url()])

@push('head')<link rel="stylesheet" href="{{ asset('assets/static.css') }}?v={{ filemtime(public_path('assets/static.css')) }}">@endpush
@section('content')
{!! \App\Support\StaticPage::render(\App\Support\Prose::clean($page->body, $page->title, true, true), str_contains($page->body, 'wpcf7') ? view('partials.contact-form')->render() : '') !!}
@endsection
