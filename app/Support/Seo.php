<?php

namespace App\Support;

use App\Models\Company;
use App\Models\JobListing;
use App\Models\Post;
use Illuminate\Support\Str;

/** يبني بيانات Schema.org (JSON-LD) لكل نوع صفحة */
class Seo
{
    /** اسم الموقع في نتايج جوجل بيتاخد من WebSite.name، والباقي بدائل */
    public const ALT_NAMES = ['Wazafna', 'Wazafna.com', 'wazafna.com', 'موقع وظفنا'];

    public static function organization(): array
    {
        return [
            '@type' => 'Organization',
            '@id' => url('/') . '#org',
            'name' => config('wazafna.name'),
            // كل الأسامي اللي الناس بتدوّر بيها علينا، عشان جوجل يربطها كلها بالموقع ده
            'alternateName' => self::ALT_NAMES,
            'url' => url('/'),
            'logo' => ['@type' => 'ImageObject', '@id' => url('/').'#logo', 'url' => asset('images/logo.png'), 'width' => 512, 'height' => 512, 'caption' => config('wazafna.name')],
            'image' => ['@id' => url('/').'#logo'],
            'description' => 'وظفنا موقع وظائف عربي بينشر وظائف السعودية والخليج ومصر يوميًا من الشركات مباشرة.',
            'areaServed' => array_map(fn ($c) => ['@type' => 'Country', 'name' => $c], ['السعودية', 'الإمارات', 'الكويت', 'قطر', 'البحرين', 'عُمان', 'مصر']),
            'sameAs' => array_values(array_filter(config('wazafna.social'))),
        ];
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => url('/') . '#website',
            'name' => config('wazafna.name'),
            'alternateName' => self::ALT_NAMES,
            'url' => url('/'),
            'inLanguage' => 'ar',
            'publisher' => ['@id' => url('/') . '#org'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => ['@type' => 'EntryPoint', 'urlTemplate' => route('jobs.index') . '?q={q}'],
                'query-input' => 'required name=q',
            ],
        ];
    }

    /** @param array<array{0:string,1:string}> $items [اسم, رابط] */
    public static function breadcrumbs(array $items): array
    {
        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($items)->values()->map(fn ($it, $i) => [
                '@type' => 'ListItem', 'position' => $i + 1, 'name' => $it[0], 'item' => $it[1],
            ])->all(),
        ];
    }

    /** JobPosting كاملة بكل الحقول اللي Google for Jobs بيحبها */
    /** عنوان قصير لتاب المتصفح ونتيجة جوجل (~55 حرف): الجزء الأول قبل | أو : لو الطويل */
    public static function shortTitle(string $title, int $max = 55): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', $title));
        if (mb_strlen($title) <= $max) {
            return $title;
        }
        $first = trim(preg_split('/\s*[|:–]\s*/u', $title)[0]);
        if (mb_strlen($first) >= 20 && mb_strlen($first) <= $max) {
            return $first;
        }

        return self::cutWords($first, $max, '');
    }

    /** قص على حدود كلمة (من غير ما نكسر كلمة في النص) */
    /** وصف من محتوى الصفحة: أول فقرة فيها كلام حقيقي (مش مسار التنقل أو العناوين) */
    public static function bodyDescription(?string $html, int $max = 155): string
    {
        preg_match_all('#<p\b[^>]*>(.*?)</p>#isu', (string) $html, $m);
        foreach ($m[1] as $p) {
            $t = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($p))));
            if (mb_strlen($t) >= 40) {
                return self::cutWords($t, $max);
            }
        }

        return self::cutWords(trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $html)))), $max);
    }

    public static function cutWords(string $text, int $max, string $end = '…'): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space > $max * 0.6 ? mb_substr($cut, 0, $space) : $cut, " ،,.-–|:").$end;
    }

    public static function jobPosting(JobListing $job): ?array
    {
        if ($job->isExpired()) return null; // وظيفة منتهية = من غير Schema

        $company = $job->company;
        $data = [
            '@type' => 'JobPosting',
            'title' => Str::of($job->title)->replaceMatches('/^وظيفة\s+/u', '')->limit(110, '')->toString(),
            'description' => $job->description ? Prose::clean($job->description, $job->title) : e($job->title),
            'identifier' => ['@type' => 'PropertyValue', 'name' => config('wazafna.name'), 'value' => (string) $job->id],
            'datePosted' => $job->published_at?->toIso8601String(),
            // تاريخ الإغلاق الحقيقي بس، مش الـ 30 يوم الافتراضية
            'validThrough' => $job->expires_at?->toIso8601String(),
            'employmentType' => $job->employment_type ?: 'FULL_TIME',
            'occupationalCategory' => $job->category?->name,
            'url' => $job->url(),
            'directApply' => (bool) ($job->apply_url || $job->apply_email || $job->apply_whatsapp),
            'hiringOrganization' => array_filter([
                '@type' => 'Organization',
                'name' => $company?->name ?? config('wazafna.name'),
                'sameAs' => $company ? ($company->website ?: $company->url()) : url('/'),
                'logo' => $company?->logo ?: asset('images/logo.png'),
            ]),
            'jobLocation' => [
                '@type' => 'Place',
                'address' => array_filter([
                    '@type' => 'PostalAddress',
                    'addressLocality' => $job->location?->name ?? $job->country?->name,
                    'addressRegion' => $job->location?->name ?? $job->country?->name,
                    'addressCountry' => $job->country?->code ?? 'SA',
                ]),
            ],
        ];

        if ($job->salary_min || $job->salary_max) {
            $data['baseSalary'] = [
                '@type' => 'MonetaryAmount',
                'currency' => $job->salary_currency ?? $job->country?->currency ?? 'SAR',
                'value' => array_filter([
                    '@type' => 'QuantitativeValue',
                    'minValue' => $job->salary_min ?: $job->salary_max,
                    'maxValue' => $job->salary_max ?: $job->salary_min,
                    'unitText' => $job->salary_period ?: 'MONTH',
                ]),
            ];
        }
        if ($exp = self::experience($job->experience)) {
            $data['experienceRequirements'] = $exp;
        }
        return array_filter($data, fn ($v) => $v !== null);
    }

    /** نص الخبرة الحر («3 سنوات»، «سنتين»، «بدون خبرة») لصيغة جوجل، أو null لو مش مفهوم */
    public static function experience(?string $text): array|string|null
    {
        $t = trim(strtr((string) $text, ['٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']));
        if ($t === '') return null;
        if (preg_match('/(بدون|بلا|لا ?يشترط|غير مطلوب|مش مطلوب|حديث|no experience|fresh)/iu', $t)) return 'no requirements';
        // عمر المتقدم («طلاب 17-23 سنة») مش خبرة
        if (preg_match('/(عمر|العمر|السن|سن |طلاب|طالب|age)/iu', $t)) return null;
        // الرقم لازم يكون جنب كلمة سنة/شهر، علشان «Microsoft 365» مايتحسبش
        $unit = '(سنوات|سنين|سنة|سنه|أعوام|اعوام|عام|years?|yrs?|أشهر|اشهر|شهور|شهر|months?)';
        if (preg_match('/(\d+(?:\.\d+)?)\s*(?:[-–إلىلحد ]+\s*\d+(?:\.\d+)?\s*)?\+?\s*'.$unit.'/iu', $t, $m)) {
            $n = (float) $m[1];
            $months = preg_match('/(شهر|أشهر|اشهر|شهور|month)/iu', $m[2]) ? $n : $n * 12;
        } elseif (preg_match('/(سنتين|سنتان|عامين|عامان)/u', $t)) {
            $months = 24;
        } elseif (preg_match('/^(سنة|سنه|عام)\b|خبرة سنة|year/iu', $t)) {
            $months = 12;
        } else {
            return null;
        }
        if ($months > 360) return null; // أكتر من 30 سنة = غالبًا قراية غلط
        if ($months <= 0) return 'no requirements';

        return ['@type' => 'OccupationalExperienceRequirements', 'monthsOfExperience' => (int) round($months)];
    }

    public static function article(Post $post): array
    {
        return array_filter([
            '@type' => 'Article',
            'headline' => Str::limit($post->title, 110, ''),
            'description' => $post->seo_description ?: Str::limit(strip_tags((string) $post->excerpt), 160),
            'image' => $post->cover,
            'datePublished' => $post->published_at?->toIso8601String(),
            'dateModified' => $post->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Organization', 'name' => config('wazafna.name'), 'url' => url('/')],
            'publisher' => ['@id' => url('/') . '#org'],
            'mainEntityOfPage' => $post->url(),
            'inLanguage' => 'ar',
        ]);
    }

    /** FAQPage من قسم الأسئلة الشائعة في المقال (لو موجود) */
    public static function faq(array $qa): ?array
    {
        if (count($qa) < 2) return null;

        return ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($x) => [
            '@type' => 'Question', 'name' => $x['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $x['a']],
        ], $qa)];
    }

    public static function company(Company $c): array
    {
        return array_filter([
            '@type' => 'Organization',
            'name' => $c->name,
            'url' => $c->url(),
            'logo' => $c->logo ? url($c->logo) : null,
            'sameAs' => $c->website,
            'description' => self::cutWords(html_entity_decode(strip_tags($c->aboutBody())), 300),
        ]);
    }

    /** قائمة الوظائف في صفحات القوائم (/jobs، /jobs/{place}، /field/{field}) */
    public static function itemList(iterable $jobs): ?array
    {
        $items = [];
        $pos = 1;
        foreach ($jobs as $job) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $pos++,
                'url' => $job->url(),
                'name' => $job->title,
            ];
        }
        if ($items === []) {
            return null;
        }

        return [
            '@type' => 'ItemList',
            'numberOfItems' => count($items),
            'itemListElement' => $items,
        ];
    }

    /** يجمع كل الأجزاء في @graph واحد */
    public static function graph(array ...$nodes): string
    {
        $nodes = array_values(array_filter($nodes));
        return json_encode(['@context' => 'https://schema.org', '@graph' => $nodes],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
    }
}
