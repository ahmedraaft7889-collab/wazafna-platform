<?php

namespace App\Services\Seo;

use App\Services\Google\GoogleApi;
use App\Services\Google\Reports;
use App\Services\Keywords\Ideas;
use Illuminate\Support\Facades\Cache;

/**
 * بيانات حقيقية جنب محلل السيو:
 *  - queries(): الكلمات اللي الصفحة دي ظاهرة بيها في جوجل فعلًا (سيرش كونسول، آخر 28 يوم، كاش 6 ساعات)
 *  - related(): كلمات وأسئلة بيدور عليها الناس مع الكلمة المفتاحية (اقتراحات جوجل، كاش أسبوع)
 */
class Insights
{
    public static function queries(string $url): array
    {
        if (! GoogleApi::configured() || $url === '') return [];

        return Cache::remember('seo.gsc.'.md5($url), now()->addHours(6), function () use ($url) {
            try {
                $tz = 'Asia/Riyadh';
                $rows = Reports::gsc(['query'], now($tz)->subDays(27)->toDateString(), now($tz)->toDateString(), 25,
                    [['dimension' => 'page', 'operator' => 'equals', 'expression' => $url]]);
            } catch (\Throwable) {
                return [];
            }
            usort($rows, fn ($a, $b) => $b['impr'] <=> $a['impr']);

            return array_map(fn ($r) => ['q' => $r['k'][0], 'impr' => $r['impr'], 'clicks' => $r['clicks'], 'pos' => $r['pos']], $rows);
        });
    }

    private const QUESTION = '/^(كيف|ما|ماهي|ماهو|هل|متى|كم|اين|أين|لماذا|طريقة|شروط)\s/u';

    /** ['terms' => [[word, example], ...], 'questions' => [...]] */
    public static function related(string $kw): array
    {
        $kw = trim(preg_replace('/\s+/u', ' ', $kw));
        if (mb_strlen($kw) < 3) return ['terms' => [], 'questions' => []];

        $phrases = Cache::remember('seo.sug.'.md5($kw), now()->addDays(7), function () use ($kw) {
            $out = [];
            foreach ([[$kw.' ', 'SA'], [$kw.' ', 'EG'], ['كيف '.$kw, 'SA'], ['شروط '.$kw, 'SA']] as [$q, $geo]) {
                try {
                    $out = array_merge($out, Ideas::suggest($q, $geo));
                } catch (\Throwable) {
                }
            }

            return array_values(array_unique($out));
        });

        // من اقتراحات اليوم المخزنة كمان: أي جملة فيها كلمات الكلمة المفتاحية
        $core = Ideas::core($kw);
        if ($core) {
            foreach (Reports::get('kw.suggest') ?? [] as $s) {
                $n = Ideas::norm($s['q']);
                if (count(array_filter($core, fn ($w) => str_contains($n, $w))) === count($core)) $phrases[] = $s['q'];
            }
        }

        $kwWords = array_flip(array_map([Ideas::class, 'norm'], preg_split('/\s+/u', $kw)));
        $stop = array_flip(['في', 'من', 'على', 'الى', 'عن', 'و', 'او', 'مع', 'لل', 'ال', 'هل', 'كيف', 'ما', 'كم', 'متى', 'هي', 'هو', '2025', '2026', '2027']);
        $count = [];
        $example = [];
        $questions = [];
        foreach (array_unique($phrases) as $p) {
            if (preg_match(self::QUESTION, Ideas::norm($p)) && count($questions) < 8) $questions[] = $p;
            foreach (preg_split('/\s+/u', $p) as $w) {
                $n = Ideas::norm($w);
                if (mb_strlen($n) < 3 || isset($kwWords[$n]) || isset($stop[$n])) continue;
                $count[$n] = ($count[$n] ?? 0) + 1;
                $example[$n] ??= $w;
            }
        }
        arsort($count);
        $terms = [];
        foreach (array_slice($count, 0, 14, true) as $n => $c) $terms[] = $example[$n];

        return ['terms' => $terms, 'questions' => array_values(array_unique($questions))];
    }
}
