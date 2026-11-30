<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * فحص اللينكات المكسورة في المقالات والصفحات المنشورة (من الكرون كل يوم).
 * مكسور = 404/410 أو الدومين مش موجود. 403/429/5xx مش بنعتبرهم مكسورين (ممكن الموقع بيمنع البوتات أو واقع مؤقتًا).
 */
class LinkChecker
{
    public static function absolute(string $href): string
    {
        $href = trim(html_entity_decode($href));
        if ($href === '' || preg_match('#^(mailto:|tel:|javascript:|\#|whatsapp:|data:)#i', $href)) return '';
        if (str_starts_with($href, '//')) return 'https:'.$href;
        if (str_starts_with($href, '/')) return rtrim(config('app.url'), '/').$href;
        if (! preg_match('#^https?://#i', $href)) return '';

        return preg_replace('/#.*$/', '', $href);
    }

    /** [url => [[type, id, title], ...]] لكل لينك في المحتوى المنشور */
    public static function sources(): array
    {
        $map = [];
        $scan = function ($items, string $type) use (&$map) {
            foreach ($items as $it) {
                preg_match_all('#<a\s[^>]*href=["\']([^"\']+)["\']#i', (string) $it->body, $m);
                foreach (array_unique(array_filter(array_map([self::class, 'absolute'], $m[1]))) as $u) {
                    $map[$u][] = [$type, $it->id, $it->title];
                }
            }
        };
        $scan(Post::published()->get(['id', 'title', 'body']), 'post');
        $scan(Page::query()->get(['id', 'title', 'body']), 'page');

        return $map;
    }

    /** بيفحص لحد $limit لينك ماتفحصش آخر 7 أيام. بيرجع عدد اللي اتفحص. */
    public static function run(int $limit = 150): int
    {
        $urls = array_keys(self::sources());
        $fresh = DB::table('link_checks')->where('checked_at', '>=', now()->subDays(7))->pluck('hash')->flip();
        $todo = array_slice(array_values(array_filter($urls, fn ($u) => ! isset($fresh[md5($u)]))), 0, $limit);
        foreach ($todo as $u) {
            [$status, $broken] = self::probe($u);
            DB::table('link_checks')->updateOrInsert(['hash' => md5($u)], ['url' => $u, 'status' => $status, 'broken' => $broken, 'checked_at' => now()]);
            if (! app()->runningUnitTests()) usleep(200000);
        }

        return count($todo);
    }

    /** [status, broken] */
    public static function probe(string $url): array
    {
        $http = fn () => Http::timeout(12)->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; WazafnaLinkCheck/1.0; +https://wazafna.com)'])->withOptions(['allow_redirects' => ['max' => 5]]);
        try {
            $res = $http()->head($url);
            if (in_array($res->status(), [403, 405, 400, 501], true)) $res = $http()->get($url);
            $s = $res->status();

            return [$s, in_array($s, [404, 410], true)];
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            // الدومين مش موجود = مكسور أكيد، غير كده (timeout) مش متأكدين
            return [null, (bool) preg_match('/resolve host|Could not resolve|getaddrinfo/i', $e->getMessage())];
        }
    }

    /** المكسور مع أماكنه، للوحة */
    public static function broken(): array
    {
        $rows = DB::table('link_checks')->where('broken', true)->get();
        if ($rows->isEmpty()) return [];
        $src = self::sources();

        return $rows->map(fn ($r) => ['url' => $r->url, 'status' => $r->status, 'in' => $src[$r->url] ?? []])
            ->filter(fn ($r) => $r['in'])->values()->all();
    }
}
