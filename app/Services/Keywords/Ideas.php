<?php

namespace App\Services\Keywords;

use App\Models\JobListing;
use App\Models\Post;
use App\Services\Google\GoogleApi;
use App\Services\Google\Reports;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * فرص الكلمات: 3 مصادر بتتخزن في google_reports (المفاتيح kw.*) والصفحة بتقرا منها بس.
 *  - trends:  ترند جوجل اليومي لكل دولة (RSS عام)، وبنعلّم اللي يخص الشغل.
 *  - suggest: اقتراحات بحث جوجل لكلمات أساسية في كل دولة (ترتيب الاقتراح = مؤشر شعبية).
 *  - gsc:     كلمات بنظهر فيها في سيرش كونسول وترتيبنا 4-20 (أقرب فرصة).
 */
class Ideas
{
    public const GEOS = ['SA', 'AE', 'KW', 'QA', 'BH', 'OM', 'EG'];

    public const SEEDS = [
        'وظائف', 'وظائف شركة', 'وظائف حكومية', 'وظائف عن بعد', 'وظائف بدون خبرة', 'وظيفة',
        'راتب', 'رواتب', 'كم راتب', 'سلم رواتب', 'موعد صرف', 'كيف اقدم على',
        'التقديم على', 'تقديم وظائف', 'دوام', 'اجازة', 'عطلة', 'نظام العمل',
        'مكافأة نهاية الخدمة', 'عقد عمل', 'تأشيرة عمل', 'اقامة', 'سيرة ذاتية', 'مقابلة عمل',
    ];

    /** كلمات بتقول إن الترند يخص الشغل والفلوس والإجازات */
    public const JOB_RE = '/وظ|وظائف|توظيف|راتب|رواتب|معاش|تقاعد|دوام|اجاز|إجاز|عطل|تأشير|اقام|إقام|كفيل|عمال|العمل|موارد بشرية|مساند|حافز|حساب المواطن|الضمان|التأمينات|مكافأ|بدل|نطاقات|قوى|تقديم|قبول|مسابق|تعيين|منح|ابتعاث|jobs?\b|salar|visa|holiday|recruit|hiring|career|vacanc|employ/iu';

    public static function sync(array $only = ['trends', 'suggest', 'gsc']): array
    {
        $errors = [];
        $map = ['trends' => fn () => self::syncTrends(), 'suggest' => fn () => self::syncSuggest(), 'gsc' => fn () => self::syncGsc()];
        foreach (array_intersect_key($map, array_flip($only)) as $src => $fn) {
            try {
                $fn();
                Reports::store("kw.$src.status", ['ok' => true]);
            } catch (\Throwable $e) {
                $msg = mb_substr($e->getMessage(), 0, 200);
                $errors[$src] = $msg;
                DB::table('google_reports')->updateOrInsert(['key' => "kw.$src.status"], ['error' => $msg, 'updated_at' => now(), 'created_at' => now()]);
            }
        }

        return $errors;
    }

    private static function http()
    {
        return Http::timeout(20)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; WazafnaAdmin/1.0; +https://wazafna.com)', 'Accept-Language' => 'ar']);
    }

    /* ---------------- الترند اليومي ---------------- */

    public static function syncTrends(): void
    {
        $out = [];
        $failed = 0;
        foreach (self::GEOS as $geo) {
            $res = self::http()->get('https://trends.google.com/trending/rss', ['geo' => $geo]);
            if (! $res->ok() || ! str_contains($res->body(), '<item>')) { $failed++; continue; }
            $xml = @simplexml_load_string($res->body());
            if (! $xml) { $failed++; continue; }
            foreach ($xml->channel->item as $item) {
                $ht = $item->children('https://trends.google.com/trending/rss');
                $news = [];
                foreach ($ht->news_item as $n) {
                    $news[] = ['t' => html_entity_decode((string) $n->news_item_title, ENT_QUOTES), 'u' => (string) $n->news_item_url, 's' => (string) $n->news_item_source];
                }
                $title = trim((string) $item->title);
                $hay = $title.' '.implode(' ', array_column($news, 't'));
                $out[] = [
                    'q' => $title, 'geo' => $geo,
                    'traffic' => (int) preg_replace('/\D/', '', (string) $ht->approx_traffic),
                    'at' => strtotime((string) $item->pubDate) ?: time(),
                    'job' => (bool) preg_match(self::JOB_RE, $hay),
                    'news' => array_slice($news, 0, 2),
                ];
            }
            self::pause(300000);
        }
        if (! $out && $failed) throw new \RuntimeException('جوجل تريندز مارجعش بيانات دلوقتي، هنحاول تاني الساعة الجاية.');
        usort($out, fn ($a, $b) => [$b['job'], $b['traffic']] <=> [$a['job'], $a['traffic']]);
        Reports::store('kw.trends', $out);
    }

    private static function pause(int $us): void
    {
        if (! app()->runningUnitTests()) usleep($us);
    }

    /* ---------------- اقتراحات البحث ---------------- */

    public static function suggest(string $q, string $geo): array
    {
        $res = self::http()->get('https://suggestqueries.google.com/complete/search', ['client' => 'firefox', 'hl' => 'ar', 'gl' => strtolower($geo), 'q' => $q]);
        $j = json_decode($res->body(), true);

        return is_array($j[1] ?? null) ? array_values(array_filter($j[1], 'is_string')) : [];
    }

    public static function syncSuggest(): void
    {
        $kw = [];
        $ok = 0;
        foreach (self::SEEDS as $seed) {
            foreach (self::GEOS as $geo) {
                $list = self::suggest($seed.' ', $geo);
                if ($list) $ok++;
                foreach ($list as $i => $s) {
                    $s = trim(preg_replace('/\s+/u', ' ', $s));
                    if ($s === '' || $s === $seed || mb_strlen($s) > 80) continue;
                    $k = self::norm($s);
                    $kw[$k] ??= ['q' => $s, 'seed' => $seed, 'geos' => [], 'score' => 0];
                    $kw[$k]['geos'][$geo] = min($kw[$k]['geos'][$geo] ?? 99, $i + 1);
                    $kw[$k]['score'] += max(1, 11 - ($i + 1));
                }
                self::pause(250000);
            }
        }
        if (! $ok) throw new \RuntimeException('اقتراحات جوجل مارجعتش حاجة دلوقتي، هنحاول تاني بكرة.');
        $kw = array_values($kw);
        usort($kw, fn ($a, $b) => $b['score'] <=> $a['score']);
        Reports::store('kw.suggest', array_slice($kw, 0, 600));
    }

    /* ---------------- فرص سيرش كونسول ---------------- */

    public static function syncGsc(): void
    {
        if (! GoogleApi::configured()) return;
        $tz = 'Asia/Riyadh';
        $rows = Reports::gsc(['query', 'page'], now($tz)->subDays(27)->toDateString(), now($tz)->toDateString(), 2000);
        $by = [];
        foreach ($rows as $r) {
            $q = $r['k'][0];
            if (! isset($by[$q]) || $r['impr'] > $by[$q]['impr']) {
                $by[$q] = ['q' => $q, 'page' => $r['k'][1], 'clicks' => 0, 'impr' => 0, 'pos' => $r['pos'], 'top' => $r['impr']];
            }
        }
        foreach ($rows as $r) {
            $q = $r['k'][0];
            $by[$q]['clicks'] += $r['clicks'];
            $by[$q]['impr'] += $r['impr'];
        }
        $out = [];
        foreach ($by as $o) {
            if ($o['pos'] < 4 || $o['pos'] > 20 || $o['impr'] < 10) continue;
            // لو طلعنا التالت: CTR تقريبًا 10%
            $o['gain'] = max(0, (int) round($o['impr'] * 0.10) - $o['clicks']);
            unset($o['top']);
            $out[] = $o;
        }
        usort($out, fn ($a, $b) => $b['gain'] <=> $a['gain'] ?: $b['impr'] <=> $a['impr']);
        Reports::store('kw.gsc', array_slice($out, 0, 300));

        // الصفحات اللي نازلة: آخر 28 يوم مقارنة بالـ 28 اللي قبلهم
        $now = collect(Reports::gsc(['page'], now($tz)->subDays(27)->toDateString(), now($tz)->toDateString(), 1000))->keyBy(fn ($r) => $r['k'][0]);
        $prev = collect(Reports::gsc(['page'], now($tz)->subDays(55)->toDateString(), now($tz)->subDays(28)->toDateString(), 1000))->keyBy(fn ($r) => $r['k'][0]);
        $decay = [];
        foreach ($prev as $url => $p) {
            $n = $now[$url] ?? ['clicks' => 0, 'impr' => 0, 'pos' => 0];
            $drop = $p['clicks'] ? round(($p['clicks'] - $n['clicks']) / $p['clicks'] * 100) : 0;
            $posLoss = $n['pos'] && $p['pos'] ? round($n['pos'] - $p['pos'], 1) : 0;
            if (($p['clicks'] >= 10 && $drop >= 30) || ($p['impr'] >= 100 && $posLoss >= 3)) {
                $decay[] = ['url' => $url, 'clicks' => $n['clicks'], 'prev_clicks' => $p['clicks'], 'drop' => $drop, 'pos' => $n['pos'], 'prev_pos' => $p['pos']];
            }
        }
        usort($decay, fn ($a, $b) => ($b['prev_clicks'] - $b['clicks']) <=> ($a['prev_clicks'] - $a['clicks']));
        Reports::store('kw.decay', array_slice($decay, 0, 100));
    }

    /* ---------------- مطابقة مع محتوى الموقع ---------------- */

    public static function norm(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $s);
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي']);

        return preg_replace('/\s+/u', ' ', $s);
    }

    private const STOP = ['وظائف', 'وظايف', 'وظيفه', 'وظيفة', 'في', 'من', 'على', 'علي', 'الى', 'الي', 'عن', 'كم', 'كيف', 'هل', 'ما', 'متى', 'موعد', 'اقدم', 'التقديم', 'تقديم', 'راتب', 'رواتب', 'شركه', 'شركة', '2026', '2027', 'بدون', 'خبره', 'خبرة', 'للنساء', 'للرجال', 'جديده', 'اليوم'];

    /** كلمات المعنى في الجملة بعد شيل كلمات البحث العامة */
    public static function core(string $q): array
    {
        $stop = array_map([self::class, 'norm'], self::STOP);
        $w = preg_split('/[\s\-،,؟?]+/u', self::norm($q), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter($w, fn ($x) => mb_strlen($x) >= 3 && ! in_array($x, $stop, true)));
    }

    /** كلمات عامة مابتميّزش موضوع (بتتشال قبل المطابقة مع العناوين) */
    private const GENERIC = ['وظائف', 'وظايف', 'وظيفه', 'وظيف', 'توظيف', 'عمل', 'شغل', 'مقابله', 'مقابلات', 'كيف', 'كيفيه', 'طريقه', 'شروط',
        'في', 'من', 'علي', 'الي', 'عن', 'مع', 'او', 'و', 'كم', 'هل', 'ما', 'ماهي', 'متي', 'موعد', 'اقدم', 'تقديم', 'تقدم',
        'شركه', 'شركات', 'بدون', 'خبره', 'للنساء', 'للرجال', 'جديده', 'جديد', 'اليوم', 'افضل', 'اهم', 'دليل',
        '2025', '2026', '2027', 'job', 'jobs', 'work', 'how', 'to', 'the', 'in', 'for', 'of'];

    /** كلمة على صيغة مقارنة: من غير ال/وال/بال وبصيغة مفرد تقريبية (المعلمين = معلم، الرواتب = رواتب) */
    private static function tok(string $w): string
    {
        $w = preg_replace('/^(وال|بال|فال|كال|لل|ال)(?=\p{L}{2,})/u', '', $w);
        if (mb_strlen($w) >= 6) {
            foreach (['ين', 'ون', 'ات'] as $suf) {
                if (str_ends_with($w, $suf)) return mb_substr($w, 0, -2);
            }
        }
        if (mb_strlen($w) >= 5 && str_ends_with($w, 'ه')) return mb_substr($w, 0, -1);

        return $w;
    }

    /** الجملة → كلمات مقارنة بالترتيب */
    private static function toks(string $s): array
    {
        return array_map([self::class, 'tok'], preg_split('/[^\p{L}\p{N}]+/u', self::norm($s), -1, PREG_SPLIT_NO_EMPTY));
    }

    /** الكلمات المميزة بس (من غير العامة والقصيرة) */
    private static function distinct(array $toks): array
    {
        static $generic;
        $generic ??= array_flip(array_map(fn ($w) => self::tok(self::norm($w)), self::GENERIC));

        return array_values(array_unique(array_filter($toks, fn ($t) => mb_strlen($t) >= 3 && ! isset($generic[$t]))));
    }

    /** العبارة كاملة موجودة بنفس الترتيب؟ */
    private static function phraseIn(array $needle, array $hay): bool
    {
        $n = count($needle);
        if (! $n || $n > count($hay)) return false;

        return str_contains(' '.implode(' ', $hay).' ', ' '.implode(' ', $needle).' ');
    }

    /** بيجهّز فهرس صغير لمحتوى الموقع (وظايف مفتوحة + مقالات: العنوان والرابط المختصر) علشان نقول جنب كل كلمة عندنا إيه */
    public static function index(): array
    {
        $jobs = JobListing::query()->open()->with(['location:id,name', 'country:id,name', 'company:id,name'])
            ->get(['id', 'title', 'location_id', 'country_id', 'company_id'])
            ->map(fn ($j) => self::toks(implode(' ', [$j->title, $j->location?->name, $j->country?->name, $j->company?->name])))->all();
        $posts = Post::query()->published()->get(['id', 'title', 'slug'])
            ->map(fn ($p) => ['t' => self::toks($p->title), 's' => self::toks(str_replace('-', ' ', (string) $p->slug)), 'url' => $p->url(), 'title' => $p->title])->all();

        return ['jobs' => $jobs, 'posts' => $posts];
    }

    /**
     * [عدد الوظايف المطابقة، المقالة المطابقة أو null]
     * المقالة: العبارة كاملة في العنوان أو الرابط المختصر، أو كلمتين مميزتين على الأقل (ومايفوتش غير كلمة واحدة من الكلمات المميزة).
     * الوظيفة: العبارة كاملة، أو كل الكلمات المميزة ناقص واحدة (كلمة واحدة لو الجملة فيها كلمة مميزة واحدة زي «وظائف أرامكو»).
     */
    public static function coverage(string $q, array $idx): array
    {
        $phrase = self::toks($q);
        $core = self::distinct($phrase);
        // كلمة عامة لوحدها (زي «وظائف») مش عبارة تتطابق
        if (! $core && count($phrase) < 2) return [0, null];
        $hits = fn (array $hay) => count(array_intersect($core, $hay));

        $jobs = count(array_filter($idx['jobs'], fn ($hay) => self::phraseIn($phrase, $hay)
            || ($core && $hits($hay) >= max(1, count($core) - 1))));

        $post = null;
        foreach ($idx['posts'] as $p) {
            $hay = array_merge($p['t'], $p['s']);
            if (self::phraseIn($phrase, $p['t']) || self::phraseIn($phrase, $p['s'])
                || (count($core) >= 2 && $hits($hay) >= max(2, count($core) - 1))) {
                $post = $p;
                break;
            }
        }

        return [$jobs, $post];
    }
}
