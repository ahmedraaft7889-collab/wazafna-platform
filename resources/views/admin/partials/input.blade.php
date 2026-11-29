@php
  $type = $type ?? 'text';
  $val = old($name, $value ?? '');
  if ($val instanceof \DateTimeInterface) { $val = $val->format($type === 'date' ? 'Y-m-d' : 'Y-m-d\TH:i'); }
  $fid = 'f_'.str_replace(['[', ']'], '_', $name);
@endphp
<div class="field">
  <label for="{{ $fid }}">{{ $label }}@if(!empty($required)) <span style="color:var(--red)">*</span>@endif</label>
  @if($type === 'textarea')
    <textarea id="{{ $fid }}" name="{{ $name }}" rows="{{ $rows ?? 4 }}" @isset($attrs){!! $attrs !!}@endisset>{{ $val }}</textarea>
  @elseif($type === 'select')
    <select id="{{ $fid }}" name="{{ $name }}" @isset($attrs){!! $attrs !!}@endisset>
      @isset($empty)<option value="">{{ $empty }}</option>@endisset
      @foreach($options as $k => $v)<option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $v }}</option>@endforeach
    </select>
  @else
    <input id="{{ $fid }}" type="{{ $type }}" name="{{ $name }}" value="{{ $val }}" @if(!empty($required)) required @endif @if(!empty($ltr)) dir="ltr" @endif @isset($placeholder) placeholder="{{ $placeholder }}" @endisset @isset($attrs){!! $attrs !!}@endisset>
  @endif
  @isset($hint)<div class="hint">{{ $hint }}</div>@endisset
  @error($name)<div class="err">{{ $message }}</div>@enderror
</div>
