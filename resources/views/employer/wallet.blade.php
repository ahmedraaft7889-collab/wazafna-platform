@extends('employer.layout', ['title' => 'الدفع بالمحفظة: باقة '.$plan->name])
@section('body')
<div class="layout">
<form class="card" method="post" action="{{ route('employer.wallet.submit', $plan->slug) }}" enctype="multipart/form-data">
  @csrf
  <h1>اشترك في باقة {{ $plan->name }}</h1>
  <ol class="prose" style="font-size:17px;padding-right:22px">
    <li>حوّل <b>{{ number_format($plan->price_egp) }} جنيه</b> على رقم المحفظة:
      <div style="display:flex;gap:8px;align-items:center;margin:8px 0">
        <b dir="ltr" id="wallet" style="font-size:24px;letter-spacing:1px">{{ $number }}</b>
        <button type="button" class="btn ghost" style="padding:4px 12px" onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $number }}').then(() => this.textContent = 'اتنسخ ✓')">انسخ الرقم</button>
      </div>
      <span class="small muted">من فودافون كاش أو أي محفظة تانية أو إنستاباي.</span></li>
    <li>صوّر رسالة أو شاشة التحويل الناجح.</li>
    <li>اكتب الرقم اللي حوّلت منه وارفع الصورة هنا.</li>
  </ol>
  @include('admin.partials.input', ['name' => 'payer', 'label' => 'رقم المحفظة اللي حوّلت منها', 'type' => 'tel', 'value' => '', 'required' => true, 'ltr' => true, 'placeholder' => '01xxxxxxxxx', 'attrs' => 'inputmode="tel" maxlength="11"'])
  <div class="field">
    <label for="receipt">صورة إيصال التحويل <span style="color:#b91c1c">*</span></label>
    <input id="receipt" type="file" name="receipt" accept="image/*" required>
    <div class="hint">صورة لحد 4 ميجا.</div>
    @error('receipt')<div class="err">{{ $message }}</div>@enderror
  </div>
  <button class="btn" style="width:100%">ابعت الإيصال</button>
  <p class="small muted">بنراجع التحويل ونفعّل الباقة خلال ساعات في أيام الشغل. الباقة الجديدة بتبدأ من وقت التفعيل.</p>
</form>
<aside class="card">
  <h2 style="margin-top:0">باقة {{ $plan->name }}</h2>
  <div style="font-size:28px;font-weight:800">{{ number_format($plan->price_egp) }} <small class="muted" style="font-size:15px">جنيه / {{ $plan->period === 'year' ? 'سنة' : 'شهر' }}</small></div>
  <ul>@foreach((array) $plan->features as $f)<li>{{ $f }}</li>@endforeach</ul>
  <a href="{{ route('employer.billing') }}">← رجوع للباقات</a>
</aside>
</div>
@endsection
