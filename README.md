# وظفنا: المنصة الجديدة

بديل كامل لموقع wazafna.com المبني على ووردبريس: أسرع، وروابط أقصر، وسيو مبني من الأساس للوظائف.

## اللي موجود في المرحلة الأولى
- **قاعدة البيانات**: وظائف، شركات، مقالات، صفحات، دول، مدن، تخصصات، باقات، اشتراكات، تحويلات 301، أماكن إعلانات.
- **الصفحات العامة**: الرئيسية، كل الوظائف + البحث، وظائف مدينة/دولة، وظائف تخصص في مدينة، صفحة الوظيفة، الشركات، المقالات، الصفحات الثابتة.
- **السيو**: JobPosting كاملة (فيها validThrough والراتب)، BreadcrumbList، Article، Organization، Sitemap مقسمة، robots.txt و llms.txt مفتوحين للذكاء الاصطناعي، canonical و noindex تلقائي للصفحات الفاضية والوظائف المنتهية.
- **الروابط**: `wazafna.com/jobs/riyadh/teacher-arabic-islamic-riyadh-kg-10405` وكل رابط قديم بيتحول 301.
- **الريلز**: `/wp-json/wazafna/v1/reel-jobs` بنفس شكل الموقع القديم.
- **النقل**: أمر واحد ينقل كل حاجة من الووردبريس.

## المرحلة التانية: لوحة التحكم `/admin`
- **الدخول**: مدير (كل حاجة) ومحرر (وظائف ومقالات وصفحات وشركات وتصنيفات). أول حساب: `php artisan wazafna:make-admin you@example.com`.
- **المحتوى**: إضافة وتعديل ومسح الوظائف والمقالات والصفحات والشركات والمدن والتخصصات، ونسخ وظيفة بضغطة.
- **محلل السيو اللايف**: جنب المحرر، بيحلل وإنت بتكتب (درجة من 100، معاينة جوجل، كثافة الكلمة المفتاحية بالعربي، فحوص Google for Jobs، كشف تكرار الكلمة المفتاحية، واقتراحات روابط داخلية تتحط بضغطة).
- **الروابط**: أي تغيير في رابط مقال أو صفحة أو شركة أو مدينة أو تخصص بيعمل 301 تلقائي من غير سلاسل. المسح بيحوّل لأقرب صفحة.
- **للمدير**: التحويلات 301، أماكن الإعلانات (AdSense أو مباشر بمدة)، أسعار الباقات، فريق العمل.

## التشغيل محليًا
```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed
php artisan wazafna:make-admin you@example.com   # حساب لوحة التحكم
php artisan wazafna:import-wp          # ينقل المحتوى من wazafna.com
php artisan serve
```

## الرفع على Namecheap (Stellar Plus)
1. من cPanel: اعمل قاعدة بيانات MySQL ومستخدم، واختار PHP 8.3 من **Select PHP Version**.
2. ارفع المشروع في فولدر جنب `public_html` (مثلًا `~/wazafna`)، وخلي الدومين يشاور على `~/wazafna/public` (من **Domains**).
3. من **Terminal** في cPanel: `composer install --no-dev -o` ثم `php artisan migrate --seed --force` ثم `php artisan optimize`.
4. Cron كل دقيقة: `php ~/wazafna/artisan schedule:run >> /dev/null 2>&1`.
5. في Cloudflare: Cache Rule للصفحات العامة (غير `/admin` و `/dashboard`) عشان الصفحات تتخدم من الكاش.

## الاختبارات
```bash
php artisan test
```
