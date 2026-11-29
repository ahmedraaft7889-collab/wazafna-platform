@extends('employer.layout', ['title' => 'دخول الشركات'])
@section('body')
<form class="card" style="max-width:440px;margin:0 auto" method="post" action="{{ route('employer.login.post') }}">
  @csrf
  <h1>دخول الشركات</h1>
  @include('admin.partials.input', ['name' => 'email', 'label' => 'الإيميل', 'type' => 'email', 'value' => '', 'required' => true, 'ltr' => true, 'attrs' => 'autocomplete="username" autofocus'])
  @include('admin.partials.input', ['name' => 'password', 'label' => 'الباسورد', 'type' => 'password', 'value' => '', 'required' => true, 'ltr' => true, 'attrs' => 'autocomplete="current-password"'])
  <label class="check" style="margin-bottom:14px"><input type="checkbox" name="remember" value="1"> افتكرني</label>
  <button class="btn" style="width:100%">دخول</button>
  <p class="small muted" style="text-align:center">لسه مسجلتش؟ <a href="{{ route('employer.register') }}">سجّل شركتك مجانًا</a></p>
</form>
@endsection
