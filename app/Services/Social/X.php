<?php

namespace App\Services\Social;

use App\Models\JobListing;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** X (تويتر): API v2 بتوقيع OAuth 1.0a لحساب وظفنا */
class X implements Network
{
    private const URL = 'https://api.x.com/2/tweets';

    public function enabled(): bool
    {
        $c = config('services.x');

        return filled($c['consumer_key'] ?? null) && filled($c['consumer_secret'] ?? null) && filled($c['token'] ?? null) && filled($c['token_secret'] ?? null);
    }

    public function post(JobListing $job, Message $msg): string
    {
        $res = Http::timeout(20)->withHeaders(['Authorization' => $this->authHeader('POST', self::URL)])
            ->post(self::URL, ['text' => $msg->short()]);
        if (! $res->successful() || ! $res->json('data.id')) {
            throw new \RuntimeException('X: '.($res->json('detail') ?? $res->json('title') ?? 'HTTP '.$res->status()));
        }

        return (string) $res->json('data.id');
    }

    /** توقيع OAuth 1.0a (جسم JSON مش بيدخل في التوقيع) */
    public function authHeader(string $method, string $url, ?string $nonce = null, ?int $time = null): string
    {
        $c = config('services.x');
        $oauth = [
            'oauth_consumer_key' => $c['consumer_key'],
            'oauth_nonce' => $nonce ?? Str::random(32),
            'oauth_signature_method' => 'HMAC-SHA1',
            'oauth_timestamp' => (string) ($time ?? time()),
            'oauth_token' => $c['token'],
            'oauth_version' => '1.0',
        ];
        ksort($oauth);
        $params = implode('&', array_map(fn ($k, $v) => rawurlencode($k).'='.rawurlencode($v), array_keys($oauth), $oauth));
        $base = strtoupper($method).'&'.rawurlencode($url).'&'.rawurlencode($params);
        $key = rawurlencode($c['consumer_secret']).'&'.rawurlencode($c['token_secret']);
        $oauth['oauth_signature'] = base64_encode(hash_hmac('sha1', $base, $key, true));

        return 'OAuth '.implode(', ', array_map(fn ($k, $v) => rawurlencode($k).'="'.rawurlencode($v).'"', array_keys($oauth), $oauth));
    }
}
