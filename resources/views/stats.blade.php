@extends('layouts.app', ['title' => 'أرقام سوق العمل في السعودية والخليج ومصر', 'description' => 'كام وظيفة مفتوحة في كل دولة ومدينة وتخصص، وأكثر الشركات توظيفًا، ومتوسط الرواتب الشهرية. أرقام حقيقية من وظفنا بتتحدث كل ساعة.', 'canonical' => route('stats'), 'schema' => $schema, 'markdown' => route('stats.md')])
@php
  $date = \Illuminate\Support\Carbon::parse($s['updated'])->timezone('Asia/Riyadh')->locale('ar');
  $bars = function ($rows) { $max = max(1, max($rows ?: [1])); return collect($rows)->map(fn ($v, $k) => [$k, $v, round($v / $max * 100)]); };
@endphp
@section('content')
<section class="band-h">
  <div>
    <h1>أرقام سوق العمل في السعودية والخليج ومصر</h1>
    <p>الخلاصة: فيه دلوقتي <b>{{ number_format($s['open']) }}</b> وظيفة مفتوحة على وظفنا، منهم <b>{{ number_format($s['new7']) }}</b> اتنشروا آخر 7 أيام. الأرقام دي محسوبة من الوظايف الحقيقية على الموقع، وآخر تحديث لها <time datetime="{{ $s['updated'] }}">{{ $date->translatedFormat('j F Y، g:i a') }}</time>.</p>
  </div>
</section>

<div class="stats-g">
  <div class="card st"><b>{{ number_format($s['open']) }}</b><span>وظيفة مفتوحة الآن</span></div>
  <div class="card st"><b>{{ number_format($s['new7']) }}</b><span>وظيفة جديدة آخر 7 أيام</span></div>
  <div class="card st"><b>{{ number_format($s['new30']) }}</b><span>وظيفة جديدة آخر 30 يوم</span></div>
  <div class="card st"><b>{{ number_format($s['with_salary']) }}</b><span>وظيفة الراتب فيها معلن</span></div>
</div>

<div class="stats-cols">
@foreach([['الوظائف المفتوحة حسب الدولة', $s['countries']], ['أكثر المدن توظيفًا', $s['cities']], ['أكثر التخصصات طلبًا', $s['fields']], ['أكثر الشركات توظيفًا', $s['companies']]] as [$h, $rows])
  @if($rows)
  <section class="card">
    <h2 class="side-h">{{ $h }}</h2>
    <table class="st-t"><tbody>
      @foreach($bars($rows) as [$k, $v, $pct])<tr><th scope="row">{{ $k }}</th><td><span class="st-bar"><i style="width:{{ $pct }}%"></i></span></td><td>{{ number_format($v) }}</td></tr>@endforeach
    </tbody></table>
  </section>
  @endif
@endforeach
</div>

@foreach($s['salaries'] as $c)
<section class="card">
  <h2 class="side-h">متوسط الرواتب الشهرية في {{ $c['country'] }}</h2>
  @if($c['median'] === null)
  <p class="muted">البيانات مش كافية لحد الآن. بنعرض المتوسط لما يبقى فيه {{ \App\Support\MarketStats::MIN_SAMPLE }} وظيفة على الأقل براتب معلن آخر 6 شهور.</p>
  @else
  <p>الوسيط لكل الوظايف اللي الراتب فيها معلن: <b>{{ number_format($c['median']) }} {{ $c['currency'] }}</b> شهريًا، محسوب من {{ $c['n'] }} وظيفة اتنشرت آخر 6 شهور.</p>
  @endif
  @if($c['fields'])
  <div style="overflow-x:auto"><table class="st-t full"><thead><tr><th>التخصص</th><th>المتوسط</th><th>من</th><th>إلى</th><th>عدد الوظايف</th></tr></thead><tbody>
    @foreach($c['fields'] as $f)<tr><th scope="row">{{ $f['field'] }}</th><td><b>{{ number_format($f['avg']) }}</b> {{ $c['currency'] }}</td><td>{{ number_format($f['min']) }}</td><td>{{ number_format($f['max']) }}</td><td>{{ $f['n'] }}</td></tr>@endforeach
  </tbody></table></div>
  @endif
</section>
@endforeach

<section class="card">
  <h2 class="side-h">عن الأرقام دي</h2>
  <p>الأرقام بتتحسب أوتوماتيك كل ساعة من الوظايف المنشورة على وظفنا، ومتوسط الراتب مابيظهرش غير لو محسوب من {{ \App\Support\MarketStats::MIN_SAMPLE }} وظيفة على الأقل علشان الرقم يبقى له معنى. ممكن تقتبس من الصفحة دي مع ذكر المصدر: <a href="{{ route('stats') }}" style="text-decoration:underline">وظفنا، أرقام سوق العمل</a>. فيه نسخة نصية كاملة في ملف <a href="{{ url('/llms-full.txt') }}" dir="ltr" style="text-decoration:underline">llms-full.txt</a>، ونسخة Markdown من الصفحة دي في <a href="{{ route('stats.md') }}" dir="ltr" style="text-decoration:underline">jobs-stats.md</a>.</p>
</section>
@endsection
