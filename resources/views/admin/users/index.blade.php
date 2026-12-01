@extends('admin.layout', ['title' => 'فريق لوحة التحكم'])
@section('content')
<div class="edit-grid">
  <div class="tbl"><table>
    <tr><th>الاسم</th><th>الإيميل</th><th>الصلاحية</th><th></th></tr>
    @foreach($users as $u)
      <tr>
        <td><b>{{ $u->name }}</b></td><td dir="ltr" style="text-align:left">{{ $u->email }}</td>
        <td>
          @if($u->isOwner())<span class="badge good">صاحب الموقع</span>@if($u->is(auth()->user())) <span class="muted small">(إنت)</span>@endif
          @elseif($u->is(auth()->user())){{ \App\Models\User::ROLES[$u->role] }} (إنت)
          @else
          <form method="post" action="{{ route('admin.users.update', $u) }}" style="display:flex;gap:6px">@csrf @method('put')
            <select name="role" aria-label="الصلاحية" style="width:auto"><option value="admin" @selected($u->role === 'admin')>مدير</option><option value="editor" @selected($u->role === 'editor')>محرر</option></select>
            <button class="btn ghost sm">غيّر</button>
          </form>
          @endif
        </td>
        <td>@unless($u->is(auth()->user()) || $u->isOwner())<form method="post" action="{{ route('admin.users.destroy', $u) }}" data-confirm="هتمسح حساب {{ $u->name }}؟ مش هيقدر يدخل تاني، والإيميل هيبقى متاح يتسجل بيه من جديد.">@csrf @method('delete')<button class="btn danger sm">امسحه</button></form>@endunless</td>
      </tr>
    @endforeach
  </table></div>
  <form class="card" method="post" action="{{ route('admin.users.store') }}">
    @csrf
    <h2>ضيف حد للفريق</h2>
    @include('admin.partials.input', ['name' => 'name', 'label' => 'الاسم', 'value' => '', 'required' => true])
    @include('admin.partials.input', ['name' => 'email', 'label' => 'الإيميل', 'type' => 'email', 'value' => '', 'required' => true, 'ltr' => true])
    @include('admin.partials.input', ['name' => 'password', 'label' => 'باسورد مبدئي', 'type' => 'password', 'value' => '', 'required' => true, 'ltr' => true, 'hint' => '10 حروف على الأقل'])
    @include('admin.partials.input', ['name' => 'role', 'label' => 'الصلاحية', 'type' => 'select', 'options' => ['editor' => 'محرر: وظائف ومقالات وصفحات', 'admin' => 'مدير: كل حاجة'], 'value' => 'editor'])
    <button class="btn">ضيف</button>
  </form>
</div>
@endsection
