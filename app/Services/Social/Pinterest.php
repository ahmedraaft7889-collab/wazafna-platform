<?php

namespace App\Services\Social;

use App\Models\JobListing;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/** بنترست محتاج صورة: صورة الوظيفة أو لوجو الشركة أو صورة الموقع */
class Pinterest implements Network
{
    public function enabled(): bool
    {
        return filled(config('services.pinterest.token')) && filled(config('services.pinterest.board'));
    }

    public function post(JobListing $job, Message $msg): string
    {
        $image = $msg->image ?? (file_exists(public_path('images/og.png')) ? asset('images/og.png') : null);
        if (! $image) {
            throw new SkipPost('مفيش صورة للوظيفة');
        }
        $res = Http::timeout(20)->withToken(config('services.pinterest.token'))->post('https://api.pinterest.com/v5/pins', [
            'board_id' => (string) config('services.pinterest.board'),
            'title' => Str::limit($msg->title, 95, '…'),
            'description' => Str::limit($msg->text(false), 480, '…'),
            'link' => $msg->url,
            'media_source' => ['source_type' => 'image_url', 'url' => $image],
        ]);
        if (! $res->successful() || ! $res->json('id')) {
            throw new \RuntimeException('Pinterest: '.($res->json('message') ?? 'HTTP '.$res->status()));
        }

        return (string) $res->json('id');
    }
}
