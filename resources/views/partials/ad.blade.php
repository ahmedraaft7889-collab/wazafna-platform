{{-- مكان إعلان: بيحجز مساحته مقدمًا فمفيش قفز في الصفحة، ومابيظهرش خالص لو مقفول من اللوحة --}}
@php($slot = \App\Models\AdSlot::live($key))
@if($slot)
  @php(\App\Models\AdSlot::$rendered = true)
  <div class="ad" style="min-height:{{ $slot->min_height }}px" data-slot="{{ $slot->key }}" @if($slot->provider === 'direct') data-click @endif>
    @if($slot->provider === 'adsense')
      {!! $slot->code !!}
    @elseif($slot->provider === 'direct' && $slot->image)
      <a href="{{ $slot->url }}" rel="sponsored noopener" target="_blank"><img src="{{ $slot->image }}" alt="{{ $slot->name }}" loading="lazy"></a>
    @elseif($slot->provider === 'direct')
      {!! $slot->code !!}
    @endif
  </div>
@endif
