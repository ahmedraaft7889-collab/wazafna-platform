{{-- التحليلات والإعلانات بتتحمل بعد ما الصفحة تظهر، عشان ماتبطّأش الموقع --}}
@php($ga = config('wazafna.ga4_id'))
@php($ads = config('wazafna.adsense_client'))
@if($ga || $ads)
<script>
(function(){var done=false;function load(){if(done)return;done=true;
@if($ga)var g=document.createElement('script');g.async=true;g.src='https://www.googletagmanager.com/gtag/js?id={{ $ga }}';document.head.appendChild(g);
window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments)};gtag('js',new Date());gtag('config','{{ $ga }}');@endif
@if($ads)if(document.querySelector('ins.adsbygoogle')){var a=document.createElement('script');a.async=true;a.crossOrigin='anonymous';a.src='https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $ads }}';document.head.appendChild(a);
document.querySelectorAll('ins.adsbygoogle').forEach(function(){(window.adsbygoogle=window.adsbygoogle||[]).push({})});}@endif
}
['scroll','pointerdown','keydown','touchstart'].forEach(function(e){addEventListener(e,load,{once:true,passive:true})});setTimeout(load,3500);})();
</script>
@endif
@if(\App\Models\AdSlot::$rendered)
{{-- عدّاد الإعلانات: ظهور = نص المكان على الأقل ظهر في الشاشة، وضغطة = ضغط على إعلان مباشر --}}
<script>
(function(){if(!navigator.sendBeacon||!('IntersectionObserver' in window))return;var u='{{ route('ads.event', [], false) }}';
function send(k,t){var f=new FormData();f.append('k',k);f.append('t',t);navigator.sendBeacon(u,f)}
var seen={},io=new IntersectionObserver(function(es){es.forEach(function(e){var k=e.target.dataset.slot;if(e.isIntersecting&&!seen[k]){seen[k]=1;io.unobserve(e.target);send(k,'i')}})},{threshold:.5});
document.querySelectorAll('[data-slot]').forEach(function(el){io.observe(el);if(el.hasAttribute('data-click'))el.addEventListener('click',function(){send(el.dataset.slot,'c')},{once:true})});})();
</script>
@endif
