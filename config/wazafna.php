<?php

return [
    'name' => env('WAZAFNA_NAME', 'وظفنا'),
    // أقصى عدد إيميلات في الساعة (حد الاستضافة المشتركة)، للتنبيهات والنشرة مع بعض
    'mail_per_hour' => (int) env('MAIL_PER_HOUR', 100),

    // true على نسخة التجربة: robots.txt بيمنع كل حاجة والصفحات noindex
    'staging' => (bool) env('SITE_STAGING', false),

    'tagline' => 'وظائف السعودية والخليج ومصر في مكان واحد',
    'description' => 'وظفنا: وظائف حقيقية من شركات موثّقة في السعودية والإمارات والكويت وقطر ودول الخليج ومصر. دوّر على وظيفتك بالمدينة والتخصص وقدّم مجانًا.',

    // فورم تواصل معنا بيوصل هنا
    'contact_email' => env('CONTACT_EMAIL', 'info@wazafna.com'),
    // صاحب الموقع: مدير على طول، ومفيش مدير تاني يقدر يشيله أو يغيّر صلاحيته
    'owner_email' => env('OWNER_EMAIL'),

    // صفحات ووردبريس قديمة مالهاش مقابل (حسابات الثيم، صفحات SEO للقوائم): بتتحوّل 301
    'legacy_pages' => [
        'home' => '/', 'login-register' => '/login', 'register-candidate' => '/register', 'register-employer' => '/register?type=company',
        'submit-job' => '/employer/jobs/create', 'my-jobs' => '/employer', 'applicants-jobs' => '/employer', 'shortlist-candidates' => '/employer',
        'meetings-employer' => '/employer', 'meetings-candidate' => '/account', 'user-dashboard' => '/account', 'profile' => '/account',
        'my-resume' => '/account', 'my-applied' => '/account', 'shortlist-jobs' => '/account', 'following-employers' => '/account',
        'messages' => '/account', 'change-password' => '/account', 'delete-profile' => '/contact', 'candidate-alerts' => '/alerts',
        'alerts-jobs' => '/alerts', 'candidates' => '/jobs', 'employers-2' => '/companies', 'cart' => '/employers', 'my-account' => '/account', 'منصة-وظائف-أبوظبي' => '/jobs/abu-dhabi', 'register-company' => '/register?type=company',
        'jobs-government' => '/field/government', 'jobs-teachers-saudi-arabia' => '/jobs/saudi-arabia/education',
        'jobs-aviation-qatar' => '/jobs/qatar/aviation', 'jobs-hospitality-kuwait' => '/jobs/kuwait/hospitality',
        'jobs-it-doha' => '/jobs/doha/it', 'jobs-engineering-dubai' => '/jobs/dubai/engineering',
        'jobs-management-uae' => '/jobs/uae/management', 'jobs-hospitality-uae' => '/jobs/uae/hospitality',
        'jobs-engineering-uae' => '/jobs/uae/engineering', 'jobs-accounting-saudi-arabia' => '/jobs/saudi-arabia/accounting',
        'jobs-management-saudi-arabia' => '/jobs/saudi-arabia/management', 'jobs-hospitality-saudi-arabia' => '/jobs/saudi-arabia/hospitality',
        'jobs-sales-saudi-arabia' => '/jobs/saudi-arabia/sales', 'jobs-engineering-saudi-arabia' => '/jobs/saudi-arabia/engineering',
    ],

    // الموقع القديم (للنقل)
    'wp_url' => env('WP_SOURCE_URL', 'https://wazafna.com'),

    'social' => [
        'telegram' => env('SOCIAL_TELEGRAM', 'https://t.me/wazafnaa'),
        'whatsapp' => env('SOCIAL_WHATSAPP', 'https://whatsapp.com/channel/0029VbEaLtvGpLHIpfvbF52R'),
        'facebook' => env('SOCIAL_FACEBOOK', 'https://www.facebook.com/604448860211828'),
        'x' => env('SOCIAL_X'),
        'linkedin' => env('SOCIAL_LINKEDIN'),
        'pinterest' => env('SOCIAL_PINTEREST'),
    ],

    // الدفع: مصر بتحويل على المحفظة (موافقة يدوية)، والخليج أونلاين بـ Moyasar لما يتفعّل
    'payments' => [
        'gulf_online' => (bool) env('PAYMENTS_GULF_ONLINE', false),
        'wallet_number' => env('WALLET_NUMBER', '01033714121'),
    ],

    'adsense_client' => env('ADSENSE_CLIENT'),     // ca-pub-xxxx
    'indexnow_key' => env('INDEXNOW_KEY'),         // فاضي = مفتاح ثابت من APP_KEY
    'ga4_id' => env('GA4_ID'),                     // G-XXXX
    'per_page' => 20,
];
