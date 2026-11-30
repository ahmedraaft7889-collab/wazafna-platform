  <nav class="seg" aria-label="المصدر">
    <a href="{{ route('admin.keywords', ['tab' => 'suggest']) }}" @if($tab==='suggest') aria-current="page" @endif>الناس بتدوّر على إيه <small>{{ $counts['suggest'] }}</small></a>
    <a href="{{ route('admin.keywords', ['tab' => 'trends']) }}" @if($tab==='trends') aria-current="page" @endif>ترند النهارده <small>{{ $counts['trends'] }}</small></a>
    <a href="{{ route('admin.keywords', ['tab' => 'gsc']) }}" @if($tab==='gsc') aria-current="page" @endif>قريبين من الصفحة الأولى <small>{{ $counts['gsc'] }}</small></a>
    <a href="{{ route('admin.keywords', ['tab' => 'refresh']) }}" @if($tab==='refresh') aria-current="page" @endif>محتاجة تحديث</a>
  </nav>
