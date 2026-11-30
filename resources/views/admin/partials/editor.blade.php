{{-- محرر عربي خفيف: contenteditable + شريط أدوات + عرض HTML. القيمة بتتزامن مع textarea مخفي --}}
@php $eid = 'ed_'.$name; @endphp
<div class="editor" data-editor data-upload-url="{{ route('admin.media.store') }}">
  <div class="editor-bar" role="toolbar" aria-label="أدوات التنسيق">
    <button type="button" data-cmd="formatBlock" data-arg="h2" title="عنوان فرعي H2">H2</button>
    <button type="button" data-cmd="formatBlock" data-arg="h3" title="عنوان أصغر H3">H3</button>
    <button type="button" data-cmd="formatBlock" data-arg="p" title="فقرة عادية">¶</button>
    <span class="sep"></span>
    <button type="button" data-cmd="bold" title="عريض (Ctrl+B)"><b>B</b></button>
    <button type="button" data-cmd="italic" title="مائل (Ctrl+I)"><i>I</i></button>
    <button type="button" data-cmd="insertUnorderedList" title="قائمة نقط">• قائمة</button>
    <button type="button" data-cmd="insertOrderedList" title="قائمة مرقمة">1. قائمة</button>
    <button type="button" data-cmd="formatBlock" data-arg="blockquote" title="اقتباس">❝</button>
    <span class="sep"></span>
    <button type="button" data-act="link" title="رابط (Ctrl+K)">🔗 رابط</button>
    <button type="button" data-cmd="unlink" title="شيل الرابط">⛓ شيل</button>
    <button type="button" data-act="image" title="صورة من رابط">🖼 صورة</button>
    <button type="button" data-act="upload" title="ارفع صورة من جهازك (بتتحول WebP)">⬆ ارفع صورة</button>
    <button type="button" data-cmd="removeFormat" title="امسح التنسيق">⌫ تنسيق</button>
    <span class="sep"></span>
    <button type="button" data-act="source" title="عرض وتعديل HTML">&lt;/&gt; HTML</button>
  </div>
  <div class="editor-area prose" id="{{ $eid }}" contenteditable="true" role="textbox" aria-multiline="true" aria-label="{{ $label ?? 'المحتوى' }}">{!! $value !!}</div>
  <textarea name="{{ $name }}" class="editor-src" data-seo-content dir="ltr" spellcheck="false" hidden>{{ $value }}</textarea>
  <div class="editor-foot muted small"><span data-words>0</span> كلمة · اسحب الروابط من اقتراحات السيو على الجنب</div>
</div>
@once
@push('head')
<style>
.editor{border:1px solid #cbd5e1;border-radius:10px;background:#fff}
.editor-bar{display:flex;flex-wrap:wrap;gap:4px;padding:6px;border-bottom:1px solid var(--line);background:#f8fafc;border-radius:10px 10px 0 0;position:sticky;top:0;z-index:3}
.editor-bar button{font:inherit;font-size:13px;background:#fff;border:1px solid var(--line);border-radius:6px;padding:3px 9px;cursor:pointer;color:var(--ink)}
.editor-bar button:hover,.editor-bar button.on{background:var(--blue-50);border-color:#93c5fd}
.editor-bar .sep{width:1px;background:var(--line);margin:0 3px}
.editor-area{min-height:360px;padding:14px 16px;font-size:17px;line-height:1.85;outline:none}
.editor-area h2{font-size:21px;margin:18px 0 8px}.editor-area h3{font-size:18px;margin:14px 0 6px}.editor-area p{margin:0 0 10px}
.editor-area ul,.editor-area ol{padding-right:22px}.editor-area img{max-width:100%;border-radius:8px}
.editor-area blockquote{border-right:4px solid #93c5fd;margin:10px 0;padding:4px 14px;background:#f8fafc}
.editor-area a{text-decoration:underline}
.editor-src[hidden]{display:none}
.editor-src{display:block;width:100%;min-height:360px;border:0;border-radius:0;font:13px/1.6 ui-monospace,Consolas,monospace;padding:12px}
.editor-foot{padding:6px 12px;border-top:1px solid var(--line)}
</style>
@endpush
@endonce
