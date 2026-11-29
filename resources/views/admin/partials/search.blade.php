<form class="filters" method="get">
  <input type="search" name="q" value="{{ $q }}" placeholder="{{ $placeholder ?? 'دوّر بالعنوان' }}" aria-label="بحث">
  @isset($statuses)
  <select name="status" aria-label="الحالة" onchange="this.form.submit()">
    <option value="">كل الحالات</option>
    @foreach($statuses as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
  </select>
  @endisset
  @if(request('seo'))<input type="hidden" name="seo" value="{{ request('seo') }}"><a class="btn ghost" href="{{ url()->current() }}">شيل فلتر السيو ✕</a>@endif
  <button class="btn ghost">بحث</button>
</form>
