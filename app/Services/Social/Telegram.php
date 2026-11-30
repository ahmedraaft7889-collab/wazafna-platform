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

    /**
     * قالب القناة: عنوان، بيانات، دعوة للتقديم، هاشتاجات المدينة والدولة.
     * html = تليجرام (الروابط زراير تحت)، whatsapp = نص عادي بنجوم للتعريض والروابط جوه النص.
     */
    public static function text(JobListing $job, Message $msg, string $format = 'html'): string
    {
        $job->loadMissing(['company', 'category']);
        $wa = $format === 'whatsapp';
        $e = fn (string $s) => $wa ? $s : e($s);
        $b = fn (string $s) => $wa ? '*'.$s.'*' : '<b>'.e($s).'</b>';
        $company = $job->company?->name;
        $line = '———————————————';
        $catTag = $job->category ? '#'.preg_replace('/[^\p{L}\p{N}_]/u', '', str_replace(' ', '_', 'وظائف '.$job->category->name)) : null;
        $tags = array_values(array_filter($msg->hashtags, fn ($t) => $t !== $catTag));

        return implode("\n", array_filter([
            $b('✨ وظيفة جديدة'.($company ? ' لدى '.$company : '')),
            '',
            $b('💼 '.$msg->title),
            $line,
            $company ? '🏢 الشركة: '.$b($company) : null,
            $job->placeLabel() ? '📍 المكان: '.$e($job->placeLabel()) : null,
            $job->salaryLabel() ? '💰 الراتب: '.$e($job->salaryLabel()) : null,
            '🕒 الدوام: '.$e($job->typeLabel()),
            $job->category ? '🗂 المجال: '.$e($job->category->name) : null,
            $line,
            '',
            $b('⚡ الفرص المميزة تنتهي بسرعة.. قدّم الآن قبل إغلاق التقديم!'),
            $wa ? '🚀 التفاصيل وطريقة التقديم:' : '👇 اضغط الزر بالأسفل لمعرفة التفاصيل وطريقة التقديم',
            $wa ? $msg->url : null,
            '',
            '🤝 تعرف أحدًا يبحث عن عمل؟ أرسل له الوظيفة، قد تغيّر حياته.',
            '',
            $e(implode(' ', $tags)),
        ], fn ($l) => $l !== null));
    }

    public function post(JobListing $job, Message $msg): string
    {
        $share = 'https://t.me/share/url?'.http_build_query(['url' => $msg->url, 'text' => $msg->title]);
        $res = Http::timeout(20)->post('https://api.telegram.org/bot'.config('services.telegram.token').'/sendMessage', [
            'chat_id' => config('services.telegram.channel'),
            'text' => self::text($job, $msg),
            'parse_mode' => 'HTML',
            // المعاينة بتاخد صورة الوظيفة، ولو مالهاش بتاخد صورة الموقع (og.jpg)
            'link_preview_options' => ['url' => $msg->url, 'prefer_large_media' => true],
            'reply_markup' => ['inline_keyboard' => [
                [['text' => '🚀 قدّم الآن', 'url' => $msg->url]],
                [['text' => '📤 شارك الوظيفة مع صاحبك', 'url' => $share]],
            ]],
        ]);
        if (! $res->json('ok')) {
            throw new \RuntimeException('Telegram: '.($res->json('description') ?? 'HTTP '.$res->status()));
        }

        return (string) $res->json('result.message_id');
    }
}
