<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * IndexNow: بنبلّغ Bing (ومنه ChatGPT وCopilot) وYandex وNaver بأي صفحة اتنشرت أو اتعدلت أول بأول.
 * الصفحات بتتجمع في طابور (كاش) والكرون بيبعتها كل 10 دقايق في طلب واحد.
 */
class IndexNow
{
    /** مفتاح ثابت للموقع، متاح على /{key}.txt (عام بطبيعته) */
    public static function key(): string
    {
        return (string) (config('wazafna.indexnow_key') ?: substr(hash('sha256', 'indexnow|'.config('app.key')), 0, 32));
    }

    public static function queue(string $url): void
    {
        if (config('wazafna.staging') || (app()->runningUnitTests() && ! config('wazafna.indexnow_in_tests'))) return;
        $q = Cache::get('indexnow.queue', []);
        $q[$url] = true;
        Cache::put('indexnow.queue', array_slice($q, -5000, null, true), now()->addDays(3));
    }

    /** بيرجع عدد اللينكات اللي اتبعتت */
    public static function flush(): int
    {
        $urls = array_keys(Cache::pull('indexnow.queue', []));
        if (! $urls) return 0;
        $host = parse_url(config('app.url'), PHP_URL_HOST);
        foreach (array_chunk($urls, 1000) as $chunk) {
            $res = Http::timeout(20)->post('https://api.indexnow.org/indexnow', [
                'host' => $host, 'key' => self::key(), 'keyLocation' => url('/'.self::key().'.txt'), 'urlList' => $chunk,
            ]);
            if (! $res->successful() && $res->status() !== 202) {
                // نرجّعهم للطابور ونحاول المرة الجاية
                foreach ($chunk as $u) self::queue($u);
                throw new \RuntimeException('IndexNow: HTTP '.$res->status());
            }
        }
        Cache::put('indexnow.last', ['at' => now()->toIso8601String(), 'count' => count($urls)], now()->addDays(30));

        return count($urls);
    }
}
