<?php

namespace App\Support;

use App\Models\Country;
use App\Models\JobListing;
use Illuminate\Support\Facades\Cache;

/**
 * دليل الرواتب (/salaries): متوسطات من الرواتب المكتوبة في الوظايف المنشورة آخر سنة.
 * الحساب كله على السيرفر (من غير JavaScript)، والبيانات متكاشة ساعة كمصفوفات عادية.
 */
class SalaryGuide
{
    /** تحويل تقريبي للدولار، للمقارنة بين الدول بس */
    public const USD = ['SAR' => 0.2667, 'AED' => 0.2723, 'KWD' => 3.25, 'QAR' => 0.2747, 'BHD' => 2.65, 'OMR' => 2.6, 'EGP' => 0.0205];

    public const EXP = [[0, 11, 'أقل من سنة'], [12, 47, '1 إلى 3 سنين'], [48, 107, '4 إلى 8 سنين'], [108, 9999, '9 سنين وأكتر']];

    /** @return array<int, array> كل وظيفة فيها راتب، بالراتب الشهري */
    public static function rows(): array
    {
        return Cache::remember('salary_guide_rows', 3600, function () {
            return JobListing::published()->where('published_at', '>=', now()->subYear())
                ->where(fn ($q) => $q->whereNotNull('salary_min')->orWhereNotNull('salary_max'))
                ->with(['country:id,code,name,currency', 'location:id,name', 'category:id,name', 'company:id,name'])
                ->latest('published_at')->get()
                ->filter(fn ($j) => $j->country)
                ->map(function ($j) {
                    $exp = Seo::experience($j->experience);
                    $months = is_array($exp) ? $exp['monthsOfExperience'] : ($exp === 'no requirements' ? 0 : null);

                    return [
                        'title' => $j->title,
                        'key' => ArabicSearch::normalize(mb_strtolower($j->title.' '.($j->category?->name ?? ''))),
                        'field' => $j->category?->name,
                        'city' => $j->location?->name,
                        'country' => $j->country->code,
                        'currency' => $j->salary_currency ?: $j->country->currency,
                        'monthly' => self::monthly($j),
                        'exp' => $months,
                        'open' => ! $j->isExpired(),
                        'url' => $j->url(),
                        'company' => $j->company?->name,
                    ];
                })
                ->filter(fn ($r) => $r['monthly'] > 0)
                ->values()->all();
        });
    }

    public static function monthly(JobListing $j): int
    {
        $v = (($j->salary_min ?: $j->salary_max) + ($j->salary_max ?: $j->salary_min)) / 2;

        return (int) round(match ($j->salary_period) {
            'YEAR' => $v / 12, 'WEEK' => $v * 4.33, 'DAY' => $v * 22, 'HOUR' => $v * 176, default => $v,
        });
    }

    /** @return array<string, string> code => name */
    public static function countries(): array
    {
        return Cache::remember('salary_guide_countries', 3600, fn () => Country::where('active', true)->orderBy('sort')->pluck('name', 'code')->all());
    }

    public static function matches(array $row, string $q): bool
    {
        if ($q === '') {
            return true;
        }
        foreach (ArabicSearch::variants($q) as $v) {
            if (str_contains($row['key'], ArabicSearch::normalize(mb_strtolower($v)))) {
                return true;
            }
        }

        return false;
    }

    public static function stats(array $rows): ?array
    {
        if (! $rows) {
            return null;
        }
        $vals = array_column($rows, 'monthly');
        sort($vals);
        $n = count($vals);

        return [
            'n' => $n,
            'avg' => (int) round(array_sum($vals) / $n, -1),
            'median' => (int) round($vals[intdiv($n, 2)], -1),
            'low' => (int) round($vals[(int) floor(($n - 1) * 0.25)], -1),
            'high' => (int) round($vals[(int) ceil(($n - 1) * 0.75)], -1),
            'min' => $vals[0],
            'max' => $vals[$n - 1],
        ];
    }

    /** متوسط لكل مجموعة، مترتب من الأعلى، والمجموعة لازم فيها وظيفة واحدة على الأقل */
    public static function groupAvg(array $rows, callable $key, int $take = 8): array
    {
        $g = [];
        foreach ($rows as $r) {
            if (($k = $key($r)) !== null && $k !== '') {
                $g[$k][] = $r['monthly'];
            }
        }
        $out = [];
        foreach ($g as $k => $v) {
            $out[] = ['label' => $k, 'avg' => (int) round(array_sum($v) / count($v), -1), 'n' => count($v)];
        }
        usort($out, fn ($a, $b) => [$b['n'], $b['avg']] <=> [$a['n'], $a['avg']]);

        return array_slice($out, 0, $take);
    }

    public static function lookup(string $q, string $code): array
    {
        $all = self::rows();
        $q = trim(mb_substr($q, 0, 60));
        $inCountry = array_values(array_filter($all, fn ($r) => $r['country'] === $code));
        $hit = array_values(array_filter($inCountry, fn ($r) => self::matches($r, $q)));
        $currency = $hit[0]['currency'] ?? $inCountry[0]['currency'] ?? null;

        $byExp = [];
        foreach (self::EXP as [$from, $to, $label]) {
            $v = array_filter($hit, fn ($r) => $r['exp'] !== null && $r['exp'] >= $from && $r['exp'] <= $to);
            if ($v) {
                $byExp[] = ['label' => $label, 'avg' => (int) round(array_sum(array_column($v, 'monthly')) / count($v), -1), 'n' => count($v)];
            }
        }

        $byCountry = [];
        if ($q !== '') {
            foreach (self::countries() as $c => $name) {
                $v = array_filter($all, fn ($r) => $r['country'] === $c && self::matches($r, $q));
                if ($v) {
                    $cur = reset($v)['currency'];
                    $avg = (int) round(array_sum(array_column($v, 'monthly')) / count($v), -1);
                    $byCountry[] = ['label' => $name, 'code' => $c, 'avg' => $avg, 'currency' => $cur, 'usd' => (int) round($avg * (self::USD[$cur] ?? 0), -1), 'n' => count($v)];
                }
            }
            usort($byCountry, fn ($a, $b) => $b['usd'] <=> $a['usd']);
        }

        return [
            'q' => $q,
            'code' => $code,
            'currency' => $currency,
            'stats' => self::stats($hit),
            'byExp' => count($byExp) > 1 ? $byExp : [],
            'byCity' => self::groupAvg($hit, fn ($r) => $r['city']),
            'byCountry' => count($byCountry) > 1 ? $byCountry : [],
            'jobs' => array_slice(array_values(array_filter($hit, fn ($r) => $r['open'])), 0, 6),
            'fields' => self::groupAvg($inCountry, fn ($r) => $r['field'], 12),
            'countryTotal' => count($inCountry),
        ];
    }

    /** اقتراحات خانة البحث: التخصصات + أشهر الكلمات الأولى في المسميات */
    public static function suggestions(): array
    {
        $rows = self::rows();
        $fields = array_filter(array_unique(array_column($rows, 'field')));
        $words = [];
        foreach ($rows as $r) {
            $t = preg_replace('/^(وظيفة|وظائف|مطلوب|مطلوبة)\s+/u', '', $r['title']);
            $w = preg_split('/\s+/u', trim((string) $t))[0] ?? '';
            if (mb_strlen($w) > 2) {
                $words[$w] = ($words[$w] ?? 0) + 1;
            }
        }
        arsort($words);

        return array_values(array_unique([...array_keys(array_slice($words, 0, 20, true)), ...$fields]));
    }
}
