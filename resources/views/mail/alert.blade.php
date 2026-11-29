@extends('mail.layout', ['title' => $s->label()])
@section('body')
<p style="margin:0 0 14px"><b>{{ $jobs->count() }} {{ $jobs->count() > 2 && $jobs->count() < 11 ? 'وظايف' : 'وظيفة' }} جديدة</b> من {{ $s->label() }}:</p>
@include('mail.jobs', ['jobs' => $jobs, 'medium' => 'alert'])
<p style="margin:14px 0 0;font-size:14px"><a href="{{ route('alerts.edit', $s->token) }}" style="color:#105DC7">غيّر المجال أو المدينة أو عدد مرات الإرسال</a></p>
@endsection
