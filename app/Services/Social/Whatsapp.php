<?php

namespace App\Services\Social;

use App\Models\JobListing;
use Illuminate\Support\Facades\Http;

/**
 * قناة واتساب عن طريق WAHA (WhatsApp HTTP API مفتوح المصدر) شغال على سيرفر لوحده.
 * واتساب الرسمي مالوش API للقنوات، فـ WAHA بيشتغل كأنه واتساب ويب على رقم أدمن في القناة.
 * النص نفس قالب تليجرام بصيغة واتساب، والرابط جوه النص بيعمل معاينة بصورة الوظيفة.
 */
class Whatsapp implements Network
{
    public function enabled(): bool
    {
        return filled(config('services.waha.url')) && filled(config('services.waha.key')) && filled(config('services.waha.channel'));
    }

    public static function api(string $path): string
    {
        return rtrim((string) config('services.waha.url'), '/').'/api/'.ltrim($path, '/');
    }

    public static function http()
    {
        return Http::timeout(30)->withHeaders(['X-Api-Key' => (string) config('services.waha.key')])->acceptJson();
    }

    public static function session(): string
    {
        return config('services.waha.session') ?: 'default';
    }

    public function post(JobListing $job, Message $msg): string
    {
        $res = self::http()->post(self::api('sendText'), [
            'session' => self::session(),
            'chatId' => config('services.waha.channel'),
            'text' => Telegram::text($job, $msg, 'whatsapp'),
            'linkPreview' => true,
        ]);
        if ($res->failed()) {
            throw new \RuntimeException('WhatsApp (WAHA): '.($res->json('message') ?? $res->json('error') ?? 'HTTP '.$res->status()));
        }
        $id = $res->json('id');

        return (string) (is_array($id) ? ($id['_serialized'] ?? $id['id'] ?? '') : ($id ?? $res->json('key.id') ?? ''));
    }
}
