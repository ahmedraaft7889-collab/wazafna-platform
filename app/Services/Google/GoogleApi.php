<?php

namespace App\Services\Google;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * اتصال بجوجل بحساب خدمة (service account) من غير مكتبات:
 * JWT موقّع بـ openssl ← access token (بيتكاش لحد ما يخلص) ← طلبات قراءة بس.
 */
class GoogleApi
{
    public const SCOPES = 'https://www.googleapis.com/auth/webmasters.readonly https://www.googleapis.com/auth/analytics.readonly';

    /** المفتاح متفكوك: [client_email, private_key] أو null لو مش موجود/غلط */
    public static function key(): ?array
    {
        $k = json_decode((string) config('services.google.key'), true);

        return is_array($k) && filled($k['client_email'] ?? null) && filled($k['private_key'] ?? null) ? $k : null;
    }

    public static function configured(): bool
    {
        return self::key() !== null;
    }

    public static function email(): ?string
    {
        return self::key()['client_email'] ?? null;
    }

    public static function token(): string
    {
        $key = self::key() ?? throw new GoogleError('مفيش مفتاح حساب خدمة محفوظ.');
        $cacheKey = 'google.token.'.md5($key['client_email'].$key['private_key']);
        if (is_array($c = Cache::get($cacheKey)) && ($c['exp'] ?? 0) > time() + 60) {
            return $c['token'];
        }

        $now = time();
        $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $unsigned = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])).'.'.$b64(json_encode([
            'iss' => $key['client_email'], 'scope' => self::SCOPES,
            'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600,
        ]));
        $pk = openssl_pkey_get_private($key['private_key']);
        if (! $pk || ! openssl_sign($unsigned, $sig, $pk, OPENSSL_ALGO_SHA256)) {
            throw new GoogleError('ملف المفتاح فيه private_key مش سليم. انسخ الملف كله تاني.');
        }

        $r = Http::asForm()->timeout(15)->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $unsigned.'.'.$b64($sig),
        ]);
        if (! $r->successful() || ! $r->json('access_token')) {
            throw new GoogleError('جوجل رفض المفتاح ('.($r->json('error_description') ?? $r->json('error') ?? $r->status()).'). اتأكد إنه مفتاح حساب الخدمة الصح ومامتمسحش.');
        }
        Cache::put($cacheKey, ['token' => $r->json('access_token'), 'exp' => $now + (int) $r->json('expires_in', 3600)], (int) $r->json('expires_in', 3600));

        return $r->json('access_token');
    }

    public static function post(string $url, array $body): array
    {
        $r = Http::withToken(self::token())->acceptJson()->timeout(20)->post($url, $body);
        if (! $r->successful()) {
            throw GoogleError::fromResponse($r->status(), (string) $r->json('error.message', $r->body()), $url);
        }

        return $r->json() ?? [];
    }
}
