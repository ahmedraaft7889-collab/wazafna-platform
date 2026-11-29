<?php

namespace App\Services\Social;

use App\Models\JobListing;
use Illuminate\Support\Facades\Http;

/** صفحة فيسبوك: Page Access Token طويل المدة فيه صلاحية pages_manage_posts */
class Facebook implements Network
{
    public function enabled(): bool
    {
        return filled(config('services.facebook.page_id')) && filled(config('services.facebook.token'));
    }

    public function post(JobListing $job, Message $msg): string
    {
        $res = Http::timeout(20)->asForm()->post('https://graph.facebook.com/v21.0/'.config('services.facebook.page_id').'/feed', [
            'message' => $msg->text(false),
            'link' => $msg->url,
            'access_token' => config('services.facebook.token'),
        ]);
        if (! $res->successful() || ! $res->json('id')) {
            throw new \RuntimeException('Facebook: '.($res->json('error.message') ?? 'HTTP '.$res->status()));
        }

        return (string) $res->json('id');
    }
}
