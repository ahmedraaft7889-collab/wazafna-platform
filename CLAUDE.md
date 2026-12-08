# وظفنا (wazafna-platform)

منصة وظائف عربية (السعودية والخليج ومصر) بديلة لموقع الووردبريس wazafna.com.
Claude هو اللي بيطوّر ويصون الكود. صاحب المشروع: أحمد (بيتكلم مصري، والرد عليه بالمصري).

## التقنيات
- Laravel 13 + PHP 8.3 + MySQL. صفحات Blade من السيرفر، من غير JavaScript framework ومن غير build step.
- الاستضافة Namecheap Stellar Plus (مشتركة، cPanel)، والدومين على Cloudflare. ماينفعش Redis أو Node أو workers دايمة؛ المهام الخلفية بـ cron.
- CSS مكتوب يدوي في `public/assets/site.css` (بيتكاش، والرابط فيه `?v=filemtime`)، والأيقونات CSS masks (`<i class="ic i-pin"></i>`). نظام التصميم في `DESIGN.md`. الخط IBM Plex Sans Arabic من `public/fonts`. صفحة الـ HTML لازم تفضل أقل من ~20KB تقريبًا (الرئيسية ~32KB بسبب عدد الكروت).
- صور الدول `public/images/countries/{country-slug}.avif` و `public/images/seeker.avif` مرفوعة على السيرفر بس (من ثيم الووردبريس، مش في الريبو). الرئيسية بتستخدمها لو موجودة وإلا بتظهر الخلفية الكحلي.

## قواعد
- الروابط: `/jobs/{city-or-country}/{slug}-{id}`، والـ slug إنجليزي قصير من `App\Support\Slugger`. أي تغيير في رابط لازم يعمل 301 (جدول `redirects`).
- `/wp-json/wazafna/v1/reel-jobs` لازم يفضل بنفس الحقول، ريبو `wazafna-reels` بيعتمد عليه.
- بوتات الذكاء الاصطناعي مفتوحة في robots.txt (قرار أحمد)، و `/llms.txt` بيتولد تلقائي.
- الإعلانات والتحليلات بتتحمل بعد تفاعل المستخدم (`partials/deferred-scripts`)، وكل مكان إعلان بيحجز ارتفاعه.
- الوظيفة المنتهية: الصفحة تفضل، بس من غير JobPosting و noindex.
- لوحة التحكم `/admin` (routes/admin.php): Blade + `public/assets/admin.js` من غير مكتبات. محلل السيو في `App\Support\SeoAnalyzer`، وأي تغيير slug من اللوحة لازم يعدي على `Redirect::moved()`.
- حسابات الشركات `/employer` (routes/employer.php، role=company). الرصيد بيتخصم من `App\Services\Billing::consume()`. الدفع Moyasar: مابنصدقش المتصفح ولا الـ webhook، دايمًا `Settle` بيسأل الـ API.
- استوديو البوستات `/admin/social/studio`: صورة الوظيفة بتترسم في المتصفح (Canvas، `public/assets/social-studio.js`) عشان العربي يتشكّل صح، والنص من قوالب في نفس الملف. جيميناي (`App\Services\Studio\Gemini`) بيكتب النص بس. الخلفيات من `App\Services\Studio\Backgrounds` (Pixabay، Cloudflare Workers AI، Pollinations من غير مفتاح)، والسيرفر بيرجّعها data URL عشان الـ Canvas، والعربي دايمًا بيترسم فوقها بالكود.
- السوشيال: `App\Services\Social\Poster` من الـ cron (`wazafna:social-post`). الوظايف اللي ليها `wp_id` (منقولة) مابتتنشرش. قناة واتساب: `Whatsapp` عن طريق سيرفر WAHA برا الاستضافة (إعداداته في مفاتيح الشبكات، حد أقصى 2 كل تشغيلة)، ومن غيره الوظايف بتروح طابور نشر يدوي.
- مفاتيح السوشيال بتتحط من `/admin/social/settings` (جدول `settings` متشفّر بـ APP_KEY، `App\Support\Settings`) وبتغلب على `.env`. لو APP_KEY اتغير لازم تتحط تاني.
- التنبيهات والنشرة: جدول `subscribers` (تأكيد بالإيميل، إلغاء بضغطة بـ List-Unsubscribe). الإرسال من الـ cron (`wazafna:send-alerts` كل ساعة، `wazafna:send-newsletter` كل 10 دقايق) في حدود `MAIL_PER_HOUR` عن طريق `App\Support\MailBudget`.
- سيرش كونسول وأناليتكس في اللوحة (`/admin/search-console`, `/admin/analytics`): حساب خدمة جوجل (قراءة بس) مفتاحه من `/admin/google/settings` (متشفّر في `settings`). `wazafna:google-sync` (أناليتكس كل 10 دقايق، سيرش كونسول كل ساعة) بيخزّن في جدول `google_reports`، والصفحات بتقرا منه بس. «الزوار دلوقتي» بيتسحب وقت الفتح بكاش 30 ثانية. خريطة الزوار: `public/assets/admin-map.js` + `public/assets/world-map.svg`، ومراكز الدول في `app/Support/geo-data.php`، والمدن في جدول `geo_places` (من `database/data/geo-cities.csv.gz`، والملفات دي متولّدة من `tools/build-geo.cjs`). المدن اللي مش لاقيينها بندوّر عليها في OpenStreetMap وقت المزامنة وبتتحفظ. أي عنصر في اللوحة عليه `data-live-keep` بيفضل زي ما هو وقت التحديث اللحظي.
- فرص الكلمات `/admin/keywords` (`App\Services\Keywords\Ideas`): ترند جوجل اليومي (RSS عام لكل دولة، كل ساعة) + اقتراحات بحث جوجل لكلمات أساسية × 7 دول (كل يوم الفجر) + كلمات سيرش كونسول ترتيبها 4-20 (كل يوم). كله بيتخزن في `google_reports` بمفاتيح `kw.*` من `wazafna:keywords`. مفيش API رسمي لـ Trends ولا حجم بحث دقيق (ده محتاج Google Ads API).
- محلل السيو: صيغ الكلمة العربية بتتوحد (`SeoAnalyzer::lemma`، وظائف=وظايف=وظيفة، مهندسين=مهندس). لوحة السيو فيها «بيانات جوجل» (`App\Services\Seo\Insights`): كلمات سيرش كونسول للصفحة (كاش 6 ساعات) + كلمات وأسئلة قريبة من اقتراحات جوجل (كاش أسبوع). المقالات: جدول محتويات تلقائي لو فيه 3 H2، و FAQPage schema من قسم «الأسئلة الشائعة» (H2 وتحته H3 لكل سؤال) عن طريق `Prose::toc/faq`. اللينكات المكسورة: `wazafna:check-links` كل يوم الفجر (جدول `link_checks`). تبويب «محتاجة تحديث» في فرص الكلمات (صفحات ضغطاتها نازلة `kw.decay` + مقالات قديمة + لينكات مكسورة). الاختبارات بتمنع أي طلب HTTP حقيقي (`Http::preventStrayRequests`).
- GEO (الظهور في الذكاء الاصطناعي): IndexNow (`App\Support\IndexNow`، مفتاح على `/{key}.txt`، طابور بيتبعت كل 10 دقايق من `wazafna:indexnow`، و`--all` يبعت كل حاجة). نسخ Markdown لكل وظيفة ومقالة (ضيف `.md` للرابط) + `/llms-full.txt` من `App\Support\Markdown`. صفحة `/jobs-stats` «أرقام سوق العمل» من `App\Support\MarketStats` (Dataset schema، كاش ساعة). زيارات الذكاء الاصطناعي في أناليتكس (`ga.ai`). المحلل فيه geo_summary (المقتطف = «الخلاصة» أول المقالة) و geo_facts.
- دليل الرواتب `/salaries`: صفحة من الكود (`ToolController::salaries` + `App\Support\SalaryGuide`)، فورم GET من غير JavaScript، والأرقام من رواتب الوظايف آخر 12 شهر (كاش ساعة). صفحة `salaries` القديمة في جدول pages مابقتش بتظهر.
- الإعلانات: المشاهدات والضغطات بتتعد بـ sendBeacon على `/ad-event` (جدول `ad_stats` يوم بيوم)، والتقرير في `/admin/ads/report`.
- الموبايل (≤900px): شريط تطبيق ثابت تحت `.tabbar` في layouts/app (الهيدر من غير `.acts`)، وزرار التقديم مرة واحدة آخر تفاصيل الوظيفة (`.apply-end`) من غير شريط ثابت. الـ manifest بـ display standalone.
- حماية السبام: أي فورم تسجيل عام بيحط `@include('partials.human-check')` والكونترولر بينادي `App\Support\SpamGuard::check()` (فخ website + خانة `_h` بيملاها JS بعد أول تفاعل + منع الإيميل المؤقت وجيميل بنقط كتير + MX). الاختبارات بتبعت `_h` تلقائي من `Tests\TestCase::call`.
- إيميل تفعيل الاشتراك: مرة كل 24 ساعة بالكتير لنفس الإيميل (`Subscriber::sendConfirmation/canResendConfirmation`). اللوحة فيها إعادة إرسال لواحد أو للكل، ومسح اللي مستنيين أكتر من 7 أيام.
- الـ honeypot والعناصر المخفية: استخدم class `sr`، مش `left:-9999px` (في RTL بيعمل سكرول أفقي).
- `preg_split` على نص عربي لازم يبقى بـ `/u` (من غيرها بيكسر الحروف).
- الكاش: خزّن مصفوفات عادية مش Models (Laravel 13 بيمنع unserialize للكلاسات).

## أوامر
- `php artisan test`
- `php artisan wazafna:make-admin {email}`
- `php artisan wazafna:import-wp [--only=terms,companies,jobs,posts,pages,links] [--download-media]`
