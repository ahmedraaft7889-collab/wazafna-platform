<?php

namespace App\Services\Social;

use App\Models\JobListing;
use Illuminate\Support\Str;

/** نص البوست لكل الشبكات */
class Message
{
    public string $title;
    public string $url;
    public ?string $image;
    /** @var string[] */
    public array $lines;
    /** @var string[] */
    public array $hashtags;

    public function __construct(JobListing $job)
    {
        $job->loadMissing(['company', 'location', 'country', 'category']);
        $this->title = Str::limit($job->title, 110, '…');
        $this->url = $job->url();
        $img = $job->image ?: $job->company?->logo;
        $this->image = $img ? (str_starts_with($img, 'http') ? $img : url($img)) : null;
        $this->lines = array_values(array_filter([
            $job->company ? '🏢 '.$job->company->name : null,
            $job->placeLabel() ? '📍 '.$job->placeLabel() : null,
            $job->salaryLabel() ? '💰 '.$job->salaryLabel() : null,
            '🕒 '.$job->typeLabel(),
        ]));
        $tag = fn (?string $s) => $s ? '#'.preg_replace('/[^\p{L}\p{N}_]/u', '', str_replace(' ', '_', $s)) : null;
        $this->hashtags = array_values(array_unique(array_filter([
            $job->location ? $tag('وظائف '.$job->location->name) : null,
            $job->country ? $tag('وظائف '.$job->country->name) : null,
            $job->category ? $tag('وظائف '.$job->category->name) : null,
            '#وظفنا',
        ])));
    }

    /** النص الكامل (تليجرام وفيسبوك ولينكد إن) */
    public function text(bool $withUrl = true): string
    {
        return trim('📢 '.$this->title."\n\n".implode("\n", $this->lines)."\n\n"
            .($withUrl ? "للتفاصيل والتقديم:\n".$this->url."\n\n" : '').implode(' ', $this->hashtags));
    }

    /** نسخة قصيرة لـ X (الرابط بيتحسب 23 حرف) */
    public function short(): string
    {
        $tags = implode(' ', array_slice($this->hashtags, 0, 2));
        $body = '📢 '.$this->title."\n".implode("\n", array_slice($this->lines, 0, 3));
        $room = 280 - 23 - mb_strlen($tags) - 4;

        return Str::limit($body, $room, '…')."\n".$this->url."\n".$tags;
    }
}
