<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // الدفع: https://dashboard.moyasar.com > Settings > API Keys (المفتاح السري sk_...)
    'moyasar' => [
        'secret' => env('MOYASAR_SECRET_KEY'),
    ],

    // النشر التلقائي على السوشيال (كل شبكة بتشتغل لما مفاتيحها تتحط)
    'telegram' => ['token' => env('TELEGRAM_BOT_TOKEN'), 'channel' => env('TELEGRAM_CHANNEL', '@wazafnaa')],
    'facebook' => ['page_id' => env('FACEBOOK_PAGE_ID', '604448860211828'), 'token' => env('FACEBOOK_PAGE_TOKEN')],
    'x' => [
        'consumer_key' => env('X_API_KEY'), 'consumer_secret' => env('X_API_SECRET'),
        'token' => env('X_ACCESS_TOKEN'), 'token_secret' => env('X_ACCESS_SECRET'),
    ],
    'linkedin' => ['token' => env('LINKEDIN_TOKEN'), 'organization' => env('LINKEDIN_ORGANIZATION_ID'), 'version' => env('LINKEDIN_VERSION', '202501')],
    'pinterest' => ['token' => env('PINTEREST_TOKEN'), 'board' => env('PINTEREST_BOARD_ID')],
    // WAHA: سيرفر واتساب مفتوح المصدر للنشر في القناة (الرسمي مالوش API للقنوات)
    'waha' => ['url' => env('WAHA_URL'), 'key' => env('WAHA_API_KEY'), 'session' => env('WAHA_SESSION', 'default'), 'channel' => env('WAHA_CHANNEL')],
    'whatsapp' => ['channel_url' => env('SOCIAL_WHATSAPP', 'https://whatsapp.com/channel/0029VbEaLtvGpLHIpfvbF52R')],


    // استوديو البوستات: جيميناي بيكتب نص البوست. المفتاح من /admin/social/settings
    // خلفيات استوديو البوستات (مجانية)
    'pixabay' => ['key' => env('PIXABAY_KEY')],
    'cf_ai' => ['account' => env('CF_ACCOUNT_ID'), 'token' => env('CF_AI_TOKEN'), 'model' => env('CF_AI_MODEL', '@cf/black-forest-labs/flux-1-schnell')],
    'pollinations' => ['token' => env('POLLINATIONS_TOKEN')],
    'gemini' => ['key' => env('GEMINI_API_KEY'), 'text_model' => env('GEMINI_TEXT_MODEL', 'gemini-2.5-flash'), 'image_model' => env('GEMINI_IMAGE_MODEL', 'gemini-2.5-flash-image')],

    // تقارير اللوحة: حساب خدمة جوجل (قراءة بس). المفتاح بيتحط من /admin/google/settings
    'google' => [
        'key' => env('GOOGLE_SERVICE_KEY'),
        'gsc_site' => env('GSC_SITE', 'sc-domain:wazafna.com'),
        'ga4_property' => env('GA4_PROPERTY', '558117515'),
    ],

];
