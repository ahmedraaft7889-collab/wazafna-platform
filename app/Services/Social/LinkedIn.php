<?php

namespace App\Services\Social;

use App\Models\JobListing;
use Illuminate\Support\Facades\Http;

/** صفحة الشركة على لينكد إن (Community Management API، صلاحية w_organization_social) */
class LinkedIn implements Network
{
    public function enabled(): bool
    {
        return filled(config('services.linkedin.token')) && filled(config('services.linkedin.organization'));
    }

    public function post(JobListing $job, Message $msg): string
    {
        $res = Http::timeout(20)->withToken(config('services.linkedin.token'))->withHeaders([
            'LinkedIn-Version' => config('services.linkedin.version'),
            'X-Restli-Protocol-Version' => '2.0.0',
        ])->post('https://api.linkedin.com/rest/posts', [
            'author' => 'urn:li:organization:'.config('services.linkedin.organization'),
            'commentary' => $this->escape($msg->text(false)),
            'visibility' => 'PUBLIC',
            'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []],
            'content' => ['article' => ['source' => $msg->url, 'title' => $msg->title]],
            'lifecycleState' => 'PUBLISHED',
            'isReshareDisabledByAuthor' => false,
        ]);
        if (! $res->successful()) {
            throw new \RuntimeException('LinkedIn: '.($res->json('message') ?? 'HTTP '.$res->status()));
        }

        return (string) ($res->header('x-restli-id') ?: $res->header('x-linkedin-id') ?: 'ok');
    }

    /** لينكد إن بيعتبر الرموز دي تنسيق، لازم تتهرب */
    private function escape(string $s): string
    {
        return preg_replace('/([\\\\|{}@\[\]()<>#*_~])/u', '\\\\$1', $s);
    }
}
