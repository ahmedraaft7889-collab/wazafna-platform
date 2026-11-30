<?php

namespace App\Support;

/** أسماء عربي لأكواد جوجل (دول، أجهزة، مصادر الزيارات) */
class GoogleLabels
{
    /** alpha-2 => [alpha-3, الاسم] */
    private const COUNTRIES = [
        'SA' => ['sau', 'السعودية'], 'EG' => ['egy', 'مصر'], 'AE' => ['are', 'الإمارات'], 'KW' => ['kwt', 'الكويت'],
        'QA' => ['qat', 'قطر'], 'BH' => ['bhr', 'البحرين'], 'OM' => ['omn', 'عُمان'], 'JO' => ['jor', 'الأردن'],
        'IQ' => ['irq', 'العراق'], 'YE' => ['yem', 'اليمن'], 'SY' => ['syr', 'سوريا'], 'LB' => ['lbn', 'لبنان'],
        'PS' => ['pse', 'فلسطين'], 'SD' => ['sdn', 'السودان'], 'LY' => ['lby', 'ليبيا'], 'TN' => ['tun', 'تونس'],
        'DZ' => ['dza', 'الجزائر'], 'MA' => ['mar', 'المغرب'], 'US' => ['usa', 'أمريكا'], 'GB' => ['gbr', 'بريطانيا'],
        'DE' => ['deu', 'ألمانيا'], 'TR' => ['tur', 'تركيا'], 'IN' => ['ind', 'الهند'], 'PK' => ['pak', 'باكستان'],
        'PH' => ['phl', 'الفلبين'], 'FR' => ['fra', 'فرنسا'], 'NL' => ['nld', 'هولندا'], 'CA' => ['can', 'كندا'],
    ];

    public static function country(string $code, ?string $fallback = null): string
    {
        $code = trim($code);
        if (strlen($code) === 2) {
            return self::COUNTRIES[strtoupper($code)][1] ?? ($fallback ?: $code);
        }
        foreach (self::COUNTRIES as [$a3, $name]) {
            if ($a3 === strtolower($code)) return $name;
        }

        return $fallback ?: ($code === 'zzz' ? 'غير معروف' : strtoupper($code));
    }

    public static function device(string $d): string
    {
        return ['mobile' => 'موبايل', 'desktop' => 'كمبيوتر', 'tablet' => 'تابلت', 'smart tv' => 'شاشة'][strtolower($d)] ?? $d;
    }

    public static function channel(string $c): string
    {
        return [
            'Organic Search' => 'بحث جوجل وغيره', 'Direct' => 'مباشر (كتبوا الرابط)', 'Referral' => 'من مواقع تانية',
            'Organic Social' => 'السوشيال', 'Paid Social' => 'إعلانات سوشيال', 'Paid Search' => 'إعلانات بحث',
            'Email' => 'الإيميل', 'Organic Video' => 'فيديو (يوتيوب)', 'Unassigned' => 'غير محدد', 'Display' => 'إعلانات بانر',
            'Cross-network' => 'إعلانات جوجل', 'Organic Shopping' => 'تسوق',
        ][$c] ?? $c;
    }

    /** نسبة التغيير بين فترتين، null لو مفيش فترة قبلها */
    public static function change(float $now, float $prev): ?int
    {
        return $prev > 0 ? (int) round(($now - $prev) / $prev * 100) : null;
    }
}
