@extends('mail.layout', ['title' => $n->subject])
@section('body')
<div style="font-size:16px;line-height:1.9">{!! $n->html() !!}</div>
@if($jobs->isNotEmpty())
<h3 style="margin:22px 0 10px;font-size:17px">أحدث الوظايف</h3>
@include('mail.jobs', ['jobs' => $jobs, 'medium' => 'newsletter'])
<p style="margin:10px 0 0"><a href="{{ route('jobs.index') }}?utm_source=email&amp;utm_medium=newsletter" style="color:#105DC7;font-weight:bold">كل الوظايف ←</a></p>
@endif
@endsection
