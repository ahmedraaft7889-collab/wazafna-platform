<?php

namespace App\Services\Social;

use App\Models\JobListing;
use App\Models\SocialPost;
use Illuminate\Support\Facades\Log;

/** بينشر الوظايف الجديدة على كل الشبكات المتفعّلة. بيشتغل من الـ cron كل 5 دقايق */
class Poster
{
    public const MAX_ATTEMPTS = 3;

    /** @return array<string,Network> */
    public function networks(): array
    {
        return ['telegram' => new Telegram, 'facebook' => new Facebook, 'x' => new X, 'linkedin' => new LinkedIn, 'pinterest' => new Pinterest, 'whatsapp' => new Whatsapp];
    }

    /** الوظايف اللي تستاهل تتنشر: منشورة، مفتوحة، اتنشرت آخر يومين، ومش جاية من الموقع القديم */
    public function candidates()
    {
        return JobListing::open()->whereNull('wp_id')->where('published_at', '>=', now()->subDays(2))->orderBy('published_at');
    }

    /** @return array<string,int> عدد اللي اتنشر لكل شبكة */
    public function run(int $perNetwork = 5): array
    {
        $done = [];
        foreach ($this->networks() as $key => $net) {
            if (! $net->enabled()) {
                continue;
            }
            $done[$key] = 0;
            // واتساب: اللي في طابور النشر اليدوي (pending) بيتنشر تلقائي، وبحد أقل عشان الرقم مايتقفلش
            $open = $key === 'whatsapp' ? ['failed', 'pending'] : ['failed'];
            $jobs = $this->candidates()->whereDoesntHave('socialPosts', fn ($q) => $q->where('network', $key)
                ->where(fn ($w) => $w->whereNotIn('status', $open)->orWhere('attempts', '>=', self::MAX_ATTEMPTS)))
                ->take($key === 'whatsapp' ? min($perNetwork, 2) : $perNetwork)->get();
            foreach ($jobs as $job) {
                $this->postOne($job, $key, $net) && $done[$key]++;
            }
        }
        if (! (new Whatsapp)->enabled()) {
            $this->queueWhatsapp();
        }

        return $done;
    }

    public function postOne(JobListing $job, string $key, Network $net): bool
    {
        $row = SocialPost::firstOrNew(['job_listing_id' => $job->id, 'network' => $key]);
        $row->attempts++;
        try {
            $row->fill(['external_id' => $net->post($job, new Message($job)), 'status' => 'sent', 'error' => null, 'sent_at' => now()])->save();

            return true;
        } catch (SkipPost $e) {
            $row->fill(['status' => 'skipped', 'error' => $e->getMessage()])->save();
        } catch (\Throwable $e) {
            Log::warning("Social {$key} failed for job {$job->id}: ".$e->getMessage());
            $row->fill(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 1000)])->save();
        }

        return false;
    }

    /** من غير سيرفر WAHA: بنحط الوظيفة في طابور ينشره الأدمن بضغطة */
    public function queueWhatsapp(): void
    {
        $this->candidates()->whereDoesntHave('socialPosts', fn ($q) => $q->where('network', 'whatsapp'))->take(50)->get()
            ->each(fn ($job) => SocialPost::create(['job_listing_id' => $job->id, 'network' => 'whatsapp', 'status' => 'pending']));
    }
}
