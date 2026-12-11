<?php

namespace App\Support;

use App\Models\JobListing;
use Illuminate\Support\Facades\Cache;

/**
 * «أرقام سوق العمل»: إحصائيات حقيقية من الوظايف المنشورة على وظفنا، بتتحدث كل ساعة.
 * الذكاء الاصطناعي بيحب يقتبس أرقام ليها مصدر وتاريخ، فدي صفحة مرجع (/jobs-stats).
 */
class MarketStats
{
    /** أقل عدد وظايف علشان نعرض متوسط أو وسيط راتب (أقل من كده الرقم مضلل) */
    public const MIN_SAMPLE = 20;

    public static function get(): array
    {
        return Cache::remember('market_stats.v2', 3600, fn () => self::build());
    }

    public static function build(): array
    {
        $open = JobListing::open()->with(['company:id,name', 'location:id,name', 'country:id,name,currency', 'category:id,name'])->get();
        $recent = JobListing::published()->where('published_at', '>=', now()->subDays(180))
            ->where(fn ($q) => $q->whereNotNull('salary_min')->orWhereNotNull('salary_max'))
            ->with(['country:id,name,currency', 'category:id,name'])->get();

        $count = fn ($items, $key) => $items->filter(fn ($j) => $key($j))->groupBy($key)->map->count()->sortDesc();

        // متوسط الراتب الشهري لكل دولة + تخصص (MIN_SAMPLE وظيفة على الأقل علشان الرقم يبقى له معنى)
        $monthly = fn ($j) => (($j->salary_min ?: $j->salary_max) + ($j->salary_max ?: $j->salary_min)) / 2 / ($j->salary_period === 'YEAR' ? 12 : 1);
        $salaries = [];
        foreach ($recent->filter(fn ($j) => $j->country)->groupBy(fn ($j) => $j->country->name) as $country => $jobs) {
            $cur = JobListing::CURRENCIES[$jobs->first()->salary_currency ?? $jobs->first()->country->currency ?? 'SAR'] ?? '';
            $rows = [];
            foreach ($jobs->filter(fn ($j) => $j->category)->groupBy(fn ($j) => $j->category->name) as $cat => $g) {
                if ($g->count() >= self::MIN_SAMPLE) {
                    $vals = $g->map($monthly)->sort()->values();
                    $rows[] = ['field' => $cat, 'avg' => (int) round($vals->avg(), -1), 'min' => (int) $vals->first(), 'max' => (int) $vals->last(), 'n' => $g->count()];
                }
            }
            // الدولة بتظهر دايمًا، بس الوسيط مايتحسبش غير لو العينة كفاية (null = «البيانات مش كافية لحد الآن»)
            $vals = $jobs->map($monthly)->sort()->values();
            usort($rows, fn ($a, $b) => $b['n'] <=> $a['n']);
            $enough = $jobs->count() >= self::MIN_SAMPLE;
            $salaries[] = ['country' => $country, 'currency' => $cur, 'median' => $enough ? (int) round($vals[intdiv($vals->count(), 2)], -1) : null, 'n' => $jobs->count(), 'fields' => array_slice($rows, 0, 10)];
        }
        usort($salaries, fn ($a, $b) => $b['n'] <=> $a['n']);

        return [
            'updated' => now()->toIso8601String(),
            'open' => $open->count(),
            'new7' => JobListing::published()->where('published_at', '>=', now()->subDays(7))->count(),
            'new30' => JobListing::published()->where('published_at', '>=', now()->subDays(30))->count(),
            'with_salary' => $open->filter(fn ($j) => $j->salary_min || $j->salary_max)->count(),
            'countries' => $count($open, fn ($j) => $j->country?->name)->all(),
            'cities' => $count($open, fn ($j) => $j->location?->name)->take(15)->all(),
            'fields' => $count($open, fn ($j) => $j->category?->name)->take(15)->all(),
            'companies' => $count($open, fn ($j) => $j->company?->name)->take(10)->all(),
            'types' => $count($open, fn ($j) => $j->typeLabel())->all(),
            'salaries' => $salaries,
        ];
    }

    public static function markdown(?array $s = null): string
    {
        $s ??= self::get();
        $date = substr($s['updated'], 0, 10);
        $list = fn ($title, $rows) => $rows ? "\n## {$title}\n\n".implode("\n", array_map(fn ($k, $v) => "- {$k}: {$v} وظيفة", array_keys($rows), $rows))."\n" : '';
        $md = "# أرقام سوق العمل في الخليج ومصر (وظفنا)\n\n> من الوظائف المنشورة على وظفنا، آخر تحديث {$date}. المصدر: ".route('stats')."\n\n"
            ."- الوظائف المفتوحة الآن: {$s['open']}\n- وظائف جديدة آخر 7 أيام: {$s['new7']}\n- وظائف جديدة آخر 30 يوم: {$s['new30']}\n"
            .$list('الوظائف المفتوحة حسب الدولة', $s['countries']).$list('أكثر المدن توظيفًا', $s['cities'])
            .$list('أكثر التخصصات طلبًا', $s['fields']).$list('أكثر الشركات توظيفًا', $s['companies']);
        foreach ($s['salaries'] as $c) {
            $md .= "\n## متوسط الرواتب الشهرية في {$c['country']} ({$c['currency']})\n\n".($c['median'] === null
                ? 'البيانات مش كافية لحد الآن (أقل من '.self::MIN_SAMPLE." وظيفة براتب معلن آخر 6 شهور)\n\n"
                : 'الوسيط لكل الوظائف: '.number_format($c['median'])." {$c['currency']} (من {$c['n']} وظيفة آخر 6 شهور)\n\n");
            foreach ($c['fields'] as $f) {
                $md .= "- {$f['field']}: متوسط ".number_format($f['avg'])." (من ".number_format($f['min']).' إلى '.number_format($f['max']).") من {$f['n']} وظيفة\n";
            }
        }

        return $md;
    }

    public static function schema(array $s): string
    {
        return Seo::graph(Seo::organization(), [
            '@type' => 'Dataset',
            'name' => 'أرقام سوق العمل في السعودية والخليج ومصر',
            'description' => 'عدد الوظائف المفتوحة حسب الدولة والمدينة والتخصص، وأكثر الشركات توظيفًا، ومتوسط الرواتب الشهرية، من الوظائف المنشورة على وظفنا. بيتحدث كل ساعة.',
            'url' => route('stats'),
            'inLanguage' => 'ar',
            'creator' => ['@id' => url('/').'#org'],
            'license' => 'https://creativecommons.org/licenses/by/4.0/',
            'isAccessibleForFree' => true,
            'dateModified' => $s['updated'],
            'spatialCoverage' => ['السعودية', 'الإمارات', 'الكويت', 'قطر', 'البحرين', 'عُمان', 'مصر'],
            'variableMeasured' => ['عدد الوظائف المفتوحة', 'متوسط الراتب الشهري'],
            'distribution' => [['@type' => 'DataDownload', 'encodingFormat' => 'text/plain', 'contentUrl' => url('/llms-full.txt')]],
        ]);
    }
}
