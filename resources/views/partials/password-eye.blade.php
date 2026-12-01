{{-- زرار العين جنب أي خانة باسورد: يظهر/يخفي الكلام اللي بيتكتب --}}
<style>.pw-wrap{position:relative;display:block}.pw-wrap input{padding-left:46px!important;width:100%}.pw-eye{position:absolute;left:4px;top:50%;transform:translateY(-50%);width:38px;height:38px;border:0;background:none;border-radius:8px;cursor:pointer;color:#6B7A90;display:grid;place-items:center;padding:0}.pw-eye:hover{color:#105DC7}.pw-eye:focus-visible{outline:2px solid #3C9AE9;outline-offset:1px}.pw-eye svg{width:20px;height:20px}</style>
<script>
(function () {
  var eye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg>';
  var off = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c4.97 0 8.4 3.6 9.94 6.65a1 1 0 0 1 0 .7 10.5 10.5 0 0 1-1.62 2.4M6.6 6.6a10.75 10.75 0 0 0-4.54 5.05 1 1 0 0 0 0 .7A10.75 10.75 0 0 0 12 19c1.9 0 3.66-.5 5.2-1.36M9.9 9.9a3 3 0 0 0 4.2 4.2M2 2l20 20"/></svg>';
  function add(input) {
    if (input.dataset.pwEye) return;
    input.dataset.pwEye = 1;
    var wrap = document.createElement('span');
    wrap.className = 'pw-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'pw-eye'; b.innerHTML = eye;
    b.setAttribute('aria-label', 'إظهار كلمة المرور'); b.setAttribute('aria-pressed', 'false');
    b.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      b.innerHTML = show ? off : eye;
      b.setAttribute('aria-label', show ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور');
      b.setAttribute('aria-pressed', show ? 'true' : 'false');
      input.focus();
    });
    wrap.appendChild(b);
  }
  function run() { document.querySelectorAll('input[type=password]').forEach(add); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
  // الفورم بيتبعت والخانة باسورد تاني، علشان المتصفح يعرض حفظ كلمة المرور
  document.addEventListener('submit', function (e) { e.target.querySelectorAll('input[data-pw-eye]').forEach(function (i) { i.type = 'password'; }); }, true);
})();
</script>
