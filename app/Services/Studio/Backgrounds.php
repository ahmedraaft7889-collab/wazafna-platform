<?php

namespace App\Services\Studio;

use Illuminate\Support\Facades\Http;

/**
 * خلفيات استوديو البوستات من مصادر مجانية. السيرفر بيجيب الصورة ويرجعها data URL
 * عشان الـ Canvas مايتقفلش (CORS)، والكلام العربي بيترسم فوقها في المتصفح.
 */
class Backgrounds
{
    public const SOURCES = ['pexels' => 'صورة حقيقية (Pexels)', 'cloudflare' => 'ذكاء اصطناعي (Cloudflare)', 'pollinations' => 'ذكاء اصطناعي (Pollinations)'];

    /** كلمات البحث بالإنجليزي حسب slug التخصص */
    private const SCENES = [
        'education' => 'classroom teacher school', 'engineering' => 'engineers construction site', 'it' => 'software developer laptop office',
        'medical' => 'hospital doctor nurse', 'sales' => 'retail store sales', 'accounting' => 'accountant finance office',
        'management' => 'business meeting office', 'marketing' => 'marketing team creative office', 'hospitality' => 'hotel lobby',
        'drivers' => 'delivery driver car', 'logistics' => 'warehouse logistics', 'security' => 'security guard building',
        'customer-service' => 'call center customer service', 'design' => 'graphic designer studio', 'law' => 'law office',
    ];

    /** @return array<string, bool> */
    public static function available(): array
    {
        return [
            'pexels' => filled(config('services.pexels.key')),
            'cloudflare' => filled(config('services.cf_ai.account')) && filled(config('services.cf_ai.token')),
            'pollinations' => true,
        ];
    }

    /** @param array<string, mixed> $job */
    public static function scene(array $job): string
    {
        $slug = (string) ($job['category_slug'] ?? '');
        foreach (self::SCENES as $k => $v) {
            if ($slug === $k || str_contains($slug, $k)) return $v;
        }

        return $slug !== '' ? str_replace('-', ' ', $slug).' workplace' : 'modern office workplace';
    }

    /** @param array<string, mixed> $job */
    private static function prompt(array $job): string
    {
        return 'Professional cinematic photo of '.self::scene($job).' in the Middle East, Gulf region, modern and clean, '
            .'soft depth of field, deep navy and blue color grading, calm negative space for text overlay, high quality. '
            .'No text, no letters, no words, no logos, no watermark.';
    }

    /**
     * @param array<string, mixed> $job
     * @return array{image: string, credit?: string}
     */
    public static function fetch(string $source, array $job, string $size, int $n): array
    {
        $story = $size === 'story';

        return match ($source) {
            'pexels' => self::pexels($job, $story, $n),
            'cloudflare' => self::cloudflare($job, $story, $n),
            'pollinations' => self::pollinations($job, $story, $n),
            default => throw new \InvalidArgumentException('مصدر مش معروف'),
        };
    }

    private static function pexels(array $job, bool $story, int $n): array
    {
        $res = Http::timeout(20)->withHeaders(['Authorization' => config('services.pexels.key')])
            ->get('https://api.pexels.com/v1/search', ['query' => self::scene($job), 'orientation' => $story ? 'portrait' : 'square', 'per_page' => 15])->throw();
        $photos = $res->json('photos', []);
        if (! $photos) {
            $res = Http::timeout(20)->withHeaders(['Authorization' => config('services.pexels.key')])
                ->get('https://api.pexels.com/v1/search', ['query' => 'modern office', 'orientation' => $story ? 'portrait' : 'square', 'per_page' => 15])->throw();
            $photos = $res->json('photos', []);
        }
        if (! $photos) throw new \RuntimeException('Pexels مالقاش صور.');
        $p = $photos[$n % count($photos)];
        $url = $story ? ($p['src']['portrait'] ?? $p['src']['large2x']) : ($p['src']['large2x'] ?? $p['src']['large']);

        return ['image' => self::dataUrl(Http::timeout(30)->get($url)->throw()), 'credit' => 'تصوير: '.($p['photographer'] ?? '').' (Pexels)'];
    }

    private static function cloudflare(array $job, bool $story, int $n): array
    {
        $url = 'https://api.cloudflare.com/client/v4/accounts/'.rawurlencode((string) config('services.cf_ai.account')).'/ai/run/'.config('services.cf_ai.model');
        $res = Http::timeout(60)->withToken((string) config('services.cf_ai.token'))
            ->post($url, ['prompt' => self::prompt($job).($story ? ' Vertical portrait composition.' : ''), 'steps' => 6, 'seed' => random_int(1, 999999)])->throw();
        $b64 = $res->json('result.image');
        if (! $b64) throw new \RuntimeException('Cloudflare مارجعش صورة.');

        return ['image' => 'data:image/jpeg;base64,'.$b64];
    }

    private static function pollinations(array $job, bool $story, int $n): array
    {
        $q = ['width' => 1080, 'height' => $story ? 1920 : 1080, 'nologo' => 'true', 'seed' => random_int(1, 999999), 'model' => 'flux'];
        $req = Http::timeout(90);
        if ($t = config('services.pollinations.token')) $req = $req->withToken((string) $t);

        return ['image' => self::dataUrl($req->get('https://image.pollinations.ai/prompt/'.rawurlencode(self::prompt($job)), $q)->throw())];
    }

    private static function dataUrl(\Illuminate\Http\Client\Response $r): string
    {
        $type = strtok((string) $r->header('Content-Type'), ';') ?: 'image/jpeg';
        if (! str_starts_with($type, 'image/')) throw new \RuntimeException('الرد مش صورة.');

        return 'data:'.$type.';base64,'.base64_encode($r->body());
    }
}
