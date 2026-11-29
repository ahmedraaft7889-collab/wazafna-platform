<?php

return [
    'name' => env('WAZAFNA_NAME', 'وظفنا'),
    // أقصى عدد إيميلات في الساعة (حد الاستضافة المشتركة)، للتنبيهات والنشرة مع بعض
    'mail_per_hour' => (int) env('MAIL_PER_HOUR', 100),

    // true على نسخة التجربة: robots.txt بيمنع كل حاجة والصفحات noindex
    'staging' => (bool) env('SITE_STAGING', false),

    'tagline' => 'وظائف السعودية والخليج ومصر في مكان واحد',
    'description' => 'وظفنا: وظائف حقيقية من شركات موثّقة في السعودية والإمارات والكويت وقطر ودول الخليج ومصر. دوّر على وظيفتك بالمدينة والتخصص وقدّم مجانًا.',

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
    'ga4_id' => env('GA4_ID'),                     // G-XXXX
    'per_page' => 20,
];
