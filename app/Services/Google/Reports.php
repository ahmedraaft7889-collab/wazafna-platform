<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * تقارير سيرش كونسول وأناليتكس: بتتسحب من الكرون كل ساعة وبتتخزن في google_reports،
 * فالصفحات بتقرا من الداتابيز بس. "الزوار دلوقتي" بس هو اللي بيتسحب وقت الفتح (كاش دقيقة).
 */
class Reports
{
    public const DAYS = 28;

    /** بيسحب كل حاجة. بيرجع الأخطاء [source => message] */
    public static function sync(array $only = ['gsc', 'ga']): array
    {
        $errors = [];
        foreach (array_intersect_key(['gsc' => fn () => self::syncGsc(), 'ga' => fn () => self::syncGa()], array_flip($only)) as $src => $fn) {
            try {
                $fn();
                self::store($src.'.status', ['ok' => true]);
            } catch (\Throwable $e) {
                $msg = $e instanceof GoogleError ? $e->getMessage() : 'حصلت مشكلة في الاتصال بجوجل: '.mb_substr($e->getMessage(), 0, 160);
                if (! $e instanceof GoogleError) report($e);
                $errors[$src] = $msg;
                DB::table('google_reports')->updateOrInsert(['key' => $src.'.status'], ['error' => $msg, 'updated_at' => now(), 'created_at' => now()]);
            }
        }

        return $errors;
    }

    public static function get(string $key): ?array
    {
        $v = DB::table('google_reports')->where('key', $key)->value('data');

        return $v ? json_decode($v, true) : null;
    }

    /** [fetched_at, error] لمصدر (gsc / ga) */
    public static function status(string $src): array
    {
        $r = DB::table('google_reports')->where('key', $src.'.status')->first();

        return [$r?->fetched_at ? \Illuminate\Support\Carbon::parse($r->fetched_at) : null, $r?->error];
    }

    public static function store(string $key, array $data): void
    {
        DB::table('google_reports')->updateOrInsert(['key' => $key], [
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'error' => null,
            'fetched_at' => now(), 'updated_at' => now(), 'created_at' => now(),
        ]);
    }

    /* ---------------- Search Console ---------------- */

    public static function gsc(array $dims, string $start, string $end, int $limit = 25, array $filters = []): array
    {
        $site = rawurlencode((string) config('services.google.gsc_site'));
        $res = GoogleApi::post("https://www.googleapis.com/webmasters/v3/sites/{$site}/searchAnalytics/query", array_filter([
            'startDate' => $start, 'endDate' => $end, 'dimensions' => $dims ?: null,
            'rowLimit' => $limit, 'dataState' => 'all',
            'dimensionFilterGroups' => $filters ? [['filters' => $filters]] : null,
        ]));

        return array_map(fn ($r) => [
            'k' => $r['keys'] ?? [], 'clicks' => (int) $r['clicks'], 'impr' => (int) $r['impressions'],
            'ctr' => round($r['ctr'] * 100, 1), 'pos' => round($r['position'], 1),
        ], $res['rows'] ?? []);
    }

    private static function syncGsc(): void
    {
        $tz = 'Asia/Riyadh';
        $end = now($tz)->toDateString();
        $start = now($tz)->subDays(self::DAYS - 1)->toDateString();
        $pEnd = now($tz)->subDays(self::DAYS)->toDateString();
        $pStart = now($tz)->subDays(self::DAYS * 2 - 1)->toDateString();
        $empty = ['clicks' => 0, 'impr' => 0, 'ctr' => 0, 'pos' => 0];

        self::store('gsc.totals', [
            'now' => self::gsc([], $start, $end, 1)[0] ?? $empty,
            'prev' => self::gsc([], $pStart, $pEnd, 1)[0] ?? $empty,
            'range' => [$start, $end],
        ]);
        $daily = collect(self::gsc(['date'], $start, $end, 100))->keyBy(fn ($r) => $r['k'][0]);
        $days = [];
        for ($d = now($tz)->subDays(self::DAYS - 1); $d->toDateString() <= $end; $d->addDay()) {
            $r = $daily[$d->toDateString()] ?? null;
            $days[] = ['date' => $d->toDateString(), 'clicks' => $r['clicks'] ?? 0, 'impr' => $r['impr'] ?? 0];
        }
        self::store('gsc.daily', $days);
        self::store('gsc.queries', self::gsc(['query'], $start, $end, 50));
        self::store('gsc.pages', self::gsc(['page'], $start, $end, 50));
        self::store('gsc.countries', self::gsc(['country'], $start, $end, 10));
        self::store('gsc.devices', self::gsc(['device'], $start, $end, 5));
    }

    /** مصادر الذكاء الاصطناعي: الاسم اللي بيظهر ← نمط المصدر في أناليتكس */
    public const AI_SOURCES = [
        'ChatGPT' => '/chatgpt|openai/i', 'Perplexity' => '/perplexity/i', 'Gemini' => '/gemini|bard/i',
        'Copilot' => '/copilot|bing\.com\/chat|edgeservices/i', 'Claude' => '/claude\.ai|anthropic/i',
        'DeepSeek' => '/deepseek/i', 'Grok' => '/grok|x\.ai/i', 'Meta AI' => '/meta\.ai/i', 'You.com' => '/you\.com/i',
    ];

    /** زيارات جاية من الذكاء الاصطناعي آخر 28 يوم: لكل أداة + أكتر صفحات بتوصلها */
    private static function aiTraffic(): array
    {
        $rows = self::ga(['sessionSource', 'landingPage'], ['sessions'], limit: 2000, orderMetric: 'sessions');
        $tools = [];
        $pages = [];
        $total = 0;
        foreach ($rows as $r) {
            [$src, $page] = $r['d'] + [null, null];
            $name = null;
            foreach (self::AI_SOURCES as $label => $re) {
                if (preg_match($re, (string) $src)) { $name = $label; break; }
            }
            if (! $name) continue;
            $n = (int) ($r['m'][0] ?? 0);
            $total += $n;
            $tools[$name] = ($tools[$name] ?? 0) + $n;
            $pages[$page] = ($pages[$page] ?? 0) + $n;
        }
        arsort($tools);
        arsort($pages);

        return ['total' => $total, 'tools' => $tools, 'pages' => array_slice($pages, 0, 15, true)];
    }

    /* ---------------- Analytics (GA4) ---------------- */

    private static function ga(array $dims, array $metrics, string $start = '27daysAgo', string $end = 'today', int $limit = 25, ?string $orderMetric = null, string $method = 'runReport'): array
    {
        $prop = preg_replace('/\D/', '', (string) config('services.google.ga4_property'));
        $body = [
            'dimensions' => array_map(fn ($d) => ['name' => $d], $dims),
            'metrics' => array_map(fn ($m) => ['name' => $m], $metrics),
            'limit' => $limit,
        ];
        if ($method === 'runReport') {
            $body['dateRanges'] = [['startDate' => $start, 'endDate' => $end]];
        }
        if ($orderMetric) {
            $body['orderBys'] = [['metric' => ['metricName' => $orderMetric], 'desc' => true]];
        }
        $res = GoogleApi::post("https://analyticsdata.googleapis.com/v1beta/properties/{$prop}:{$method}", array_filter($body, fn ($v) => $v !== []));

        return array_map(fn ($r) => [
            'd' => array_column($r['dimensionValues'] ?? [], 'value'),
            'm' => array_map(fn ($v) => (float) $v['value'], $r['metricValues'] ?? []),
        ], $res['rows'] ?? []);
    }

    public const GA_TOTALS = ['activeUsers', 'newUsers', 'sessions', 'screenPageViews', 'averageSessionDuration', 'engagementRate'];

    private static function syncGa(): void
    {
        $n = self::DAYS;
        $totals = fn ($s, $e) => array_combine(self::GA_TOTALS, self::ga([], self::GA_TOTALS, $s, $e, 1)[0]['m'] ?? array_fill(0, count(self::GA_TOTALS), 0));
        self::store('ga.totals', ['now' => $totals(($n - 1).'daysAgo', 'today'), 'prev' => $totals(($n * 2 - 1).'daysAgo', $n.'daysAgo')]);
        // فترات أقصر لفلتر الصفحة: النهارده (مقارنة بإمبارح)، إمبارح، آخر 7 أيام
        self::store('ga.periods', [
            'today' => ['now' => $totals('today', 'today'), 'prev' => $totals('yesterday', 'yesterday')],
            'yesterday' => ['now' => $totals('yesterday', 'yesterday'), 'prev' => $totals('2daysAgo', '2daysAgo')],
            '7d' => ['now' => $totals('6daysAgo', 'today'), 'prev' => $totals('13daysAgo', '7daysAgo')],
        ]);

        $rows = collect(self::ga(['date'], ['activeUsers', 'sessions', 'screenPageViews'], ($n - 1).'daysAgo', 'today', 100))->keyBy(fn ($r) => $r['d'][0]);
        $tz = 'Asia/Riyadh';
        $days = [];
        for ($d = now($tz)->subDays($n - 1); $d->lte(now($tz)); $d->addDay()) {
            $r = $rows[$d->format('Ymd')] ?? null;
            $days[] = ['date' => $d->toDateString(), 'users' => (int) ($r['m'][0] ?? 0), 'sessions' => (int) ($r['m'][1] ?? 0), 'views' => (int) ($r['m'][2] ?? 0)];
        }
        self::store('ga.daily', $days);
        self::store('ga.sources', self::ga(['sessionDefaultChannelGroup'], ['sessions', 'activeUsers'], limit: 10, orderMetric: 'sessions'));
        self::store('ga.referrers', self::ga(['sessionSource'], ['sessions'], limit: 10, orderMetric: 'sessions'));
        self::store('ga.ai', self::aiTraffic());
        self::store('ga.pages', self::ga(['pagePath', 'pageTitle'], ['screenPageViews', 'activeUsers'], limit: 30, orderMetric: 'screenPageViews'));
        self::store('ga.countries', self::ga(['countryId', 'country'], ['activeUsers'], limit: 10, orderMetric: 'activeUsers'));
        $cities = self::ga(['city', 'countryId'], ['activeUsers'], limit: 250, orderMetric: 'activeUsers');
        \App\Support\Geo::resolveMissing($cities);
        self::store('ga.cities', \App\Support\Geo::points($cities));
        self::store('ga.devices', self::ga(['deviceCategory'], ['activeUsers'], limit: 5, orderMetric: 'activeUsers'));
    }

    /** الزوار في كل دقيقة من آخر 30 دقيقة (الأقدم الأول) */
    private static function realtimeMinutes(): array
    {
        $rows = collect(self::ga(['minutesAgo'], ['activeUsers'], limit: 30, method: 'runRealtimeReport'))
            ->mapWithKeys(fn ($r) => [(int) $r['d'][0] => (int) $r['m'][0]]);

        return array_map(fn ($m) => $rows[$m] ?? 0, range(29, 0));
    }

    /** الزوار اللي على الموقع دلوقتي (آخر 30 دقيقة). null لو مش متاح */
    public static function realtime(): ?array
    {
        if (! GoogleApi::configured()) {
            return null;
        }

        $r = Cache::remember('google.realtime', 30, function () {
            try {
                $rt = fn ($dims, $limit) => self::ga($dims, ['activeUsers'], limit: $limit, orderMetric: $dims ? 'activeUsers' : null, method: 'runRealtimeReport');
                $total = (int) ($rt([], 1)[0]['m'][0] ?? 0);

                return [
                    'total' => $total,
                    'pages' => $rt(['unifiedScreenName'], 8),
                    'countries' => $rt(['countryId', 'country'], 5),
                    'devices' => $rt(['deviceCategory'], 3),
                    'minutes' => self::realtimeMinutes(),
                    'cities' => \App\Support\Geo::points($rt(['city', 'countryId'], 100)),
                ];
            } catch (\Throwable) {
                return ['failed' => true]; // بيتكاش برضه عشان مانضربش جوجل كل 8 ثواني
            }
        });

        return isset($r['failed']) ? null : $r;
    }
}
