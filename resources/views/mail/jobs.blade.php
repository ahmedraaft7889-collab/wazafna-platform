@foreach($jobs as $j)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:10px;margin:0 0 10px"><tr><td style="padding:12px 14px" align="right">
  <a href="{{ $j->url() }}?utm_source=email&amp;utm_medium={{ $medium }}" style="color:#105DC7;font-weight:bold;font-size:16px;text-decoration:none">{{ $j->title }}</a>
  <div style="font-size:14px;color:#475569">{{ collect([$j->company?->name, $j->location?->name ?? $j->country?->name, $j->salaryLabel()])->filter()->implode(' · ') }}</div>
</td></tr></table>
@endforeach
