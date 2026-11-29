<?php

namespace App\Services\Social;

use App\Models\JobListing;
use Illuminate\Support\Facades\Http;

class Telegram implements Network
{
    public function enabled(): bool
    {
        return filled(config('services.telegram.token')) && filled(config('services.telegram.channel'));
    }

    public function post(JobListing $job, Message $msg): string
    {
        $text = '<b>'.e('📢 '.$msg->title).'</b>'."\n\n".e(implode("\n", $msg->lines))
            ."\n\n".'<a href="'.e($msg->url).'">التفاصيل والتقديم ←</a>'."\n\n".e(implode(' ', $msg->hashtags));
        $res = Http::timeout(20)->post('https://api.telegram.org/bot'.config('services.telegram.token').'/sendMessage', [
            'chat_id' => config('services.telegram.channel'),
            'text' => $text,
            'parse_mode' => 'HTML',
            'link_preview_options' => ['url' => $msg->url, 'prefer_large_media' => true],
        ]);
        if (! $res->json('ok')) {
            throw new \RuntimeException('Telegram: '.($res->json('description') ?? 'HTTP '.$res->status()));
        }

        return (string) $res->json('result.message_id');
    }
}
