@extends('layouts.app', ['title' => 'الصفحة مش موجودة', 'noindex' => true])

@section('content')
<h1>الصفحة دي مش موجودة</h1>
<p>ممكن تكون الوظيفة اتشالت أو الرابط اتغير. جرّب تدور:</p>
<form class="search" action="{{ route('jobs.index') }}" method="get" style="max-width:560px">
  <input name="q" type="search" placeholder="مسمى الوظيفة أو الشركة"><button class="btn">ابحث</button>
</form>
<p style="margin-top:16px"><a class="btn ghost" href="{{ route('jobs.index') }}">أحدث الوظائف</a></p>
@endsection
