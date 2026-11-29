@extends('employer.layout', ['title' => 'سجّل شركتك وانشر وظايفك'])
@section('body')
<div class="layout">
<form class="card" method="post" action="{{ route('employer.register.post') }}">
  @csrf
  <h1>سجّل شركتك مجانًا</h1>
  <p class="muted">وظيفتين مجانًا كل شهر، وتقدر ترقّي الباقة في أي وقت.</p>
  <input type="hidden" name="plan" value="{{ $plan }}">
  <div style="position:absolute;left:-9999px" aria-hidden="true"><input name="website" tabindex="-1" autocomplete="off"></div>
  <div class="row">
    @include('admin.partials.input', ['name' => 'company', 'label' => 'اسم الشركة', 'value' => '', 'required' => true, 'attrs' => 'autocomplete="organization"'])
    @include('admin.partials.input', ['name' => 'name', 'label' => 'اسمك', 'value' => '', 'required' => true, 'attrs' => 'autocomplete="name"'])
  </div>
  <div class="row">
    @include('admin.partials.input', ['name' => 'email', 'label' => 'إيميل الشغل', 'type' => 'email', 'value' => '', 'required' => true, 'ltr' => true, 'attrs' => 'autocomplete="email"'])
    @include('admin.partials.input', ['name' => 'phone', 'label' => 'رقم الجوال', 'type' => 'tel', 'value' => '', 'required' => true, 'ltr' => true, 'placeholder' => '9665xxxxxxxx', 'attrs' => 'autocomplete="tel" inputmode="tel"'])
  </div>
  @include('admin.partials.input', ['name' => 'country_id', 'label' => 'الدولة', 'type' => 'select', 'options' => $countries->pluck('name', 'id'), 'value' => $countries->first()?->id])
  <div class="row">
    @include('admin.partials.input', ['name' => 'password', 'label' => 'الباسورد', 'type' => 'password', 'value' => '', 'required' => true, 'ltr' => true, 'hint' => '8 حروف على الأقل', 'attrs' => 'autocomplete="new-password"'])
    @include('admin.partials.input', ['name' => 'password_confirmation', 'label' => 'أكّد الباسورد', 'type' => 'password', 'value' => '', 'required' => true, 'ltr' => true, 'attrs' => 'autocomplete="new-password"'])
  </div>
  <button class="btn" style="width:100%">اعمل الحساب</button>
  <p class="small muted" style="text-align:center">عندك حساب؟ <a href="{{ route('employer.login') }}">ادخل</a></p>
</form>
<aside class="card">
  <h2 style="margin-top:0">ليه وظفنا؟</h2>
  <ul class="prose" style="font-size:16px">
    <li>وظيفتك بتظهر في Google for Jobs.</li>
    <li>بتتنشر لوحدها على تليجرام وفيسبوك وX ولينكد إن.</li>
    <li>المتقدمين بيكلموك على طول بالواتساب أو الإيميل.</li>
    <li>صفحة خاصة لشركتك فيها كل وظايفها.</li>
  </ul>
  <a href="{{ route('employers') }}">شوف الباقات والأسعار</a>
</aside>
</div>
@endsection
