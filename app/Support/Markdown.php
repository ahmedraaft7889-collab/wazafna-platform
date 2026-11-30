<?php

namespace App\Support;

use App\Models\JobListing;
use App\Models\Post;

/**
 * نسخ Markdown نضيفة للصفحات (للذكاء الاصطناعي: /blog/x.md و /jobs/riyadh/x-1.md و llms-full.txt).
 * من غير تصميم ولا قوايم ولا إعلانات، المحتوى بس مع المصدر والتاريخ.
 */
class Markdown
{
    /** HTML بسيط ← Markdown */
    public static function fromHtml(?string $html): string
    {
        $h = (string) $html;
        if ($h === '') return '';
        $h = preg_replace('#<(script|style)\b.*?</\1>#is', '', $h);
        $h = preg_replace_callback('#<h([1-6])[^>]*>(.*?)</h\1>#isu', fn ($m) => "\n\n".str_repeat('#', max(2, (int) $m[1]))
            .' '.trim(strip_tags($m[2]))."\n\n", $h);
        $h = preg_replace_callback('#<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>#isu', function ($m) {
            $t = trim(strip_tags($m[2]));
            $u = LinkChecker::absolute($m[1]) ?: $m[1];

            return $t === '' ? '' : "[{$t}]({$u})";
        }, $h);
        $h = preg_replace('#<(strong|b)>(.*?)</\1>#isu', '**$2**', $h);
        $h = preg_replace('#<li[^>]*>#iu', "\n- ", $h);
        $h = preg_replace('#<br\s*/?>#iu', "\n", $h);
        $h = preg_replace('#</(p|div|ul|ol|table|tr|blockquote)>#iu', "\n\n", $h);
        $h = preg_replace('#</t[dh]>#iu', ' | ', $h);
        $h = html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $h = preg_replace("/[ \t]+/u", ' ', $h);
        $h = preg_replace("/ *\n */u", "\n", $h);

        return trim(preg_replace("/\n{3,}/u", "\n\n", $h));
    }

    public static function post(Post $p): string
    {
        $updated = $p->updated_at && $p->updated_at->gt($p->published_at ?? $p->updated_at) ? $p->updated_at : $p->published_at;

        return implode("\n", array_filter([
            '# '.$p->title, '',
            '> المصدر: '.config('wazafna.name').' ('.$p->url().')',
            '> نُشر: '.$p->published_at?->toDateString().($updated ? ' · آخر تحديث: '.$updated->toDateString() : ''), '',
            $p->excerpt ? '**الخلاصة:** '.trim(strip_tags($p->excerpt))."\n" : null,
            self::fromHtml($p->body),
        ], fn ($l) => $l !== null))."\n";
    }

    public static function job(JobListing $j): string
    {
        $j->loadMissing(['company', 'location', 'country', 'category']);
        $list = fn ($title, $items) => $items ? "\n## {$title}\n\n".implode("\n", array_map(fn ($i) => '- '.trim(strip_tags((string) $i)), (array) $items))."\n" : '';
        $facts = array_filter([
            'الشركة' => $j->company?->name,
            'المكان' => $j->placeLabel(),
            'التخصص' => $j->category?->name,
            'نوع الدوام' => $j->typeLabel(),
            'الراتب' => $j->salaryLabel(),
            'الخبرة' => $j->experience,
            'تاريخ النشر' => $j->published_at?->toDateString(),
            'آخر موعد' => $j->expires_at?->toDateString(),
            'الحالة' => ! $j->isExpired() ? 'مفتوحة للتقديم' : 'انتهى التقديم',
        ]);

        return '# '.$j->title."\n\n> المصدر: ".config('wazafna.name').' ('.$j->url().")\n\n"
            .implode("\n", array_map(fn ($k, $v) => "- **{$k}:** {$v}", array_keys($facts), $facts))."\n\n"
            .self::fromHtml($j->description)."\n"
            .$list('المهام', $j->tasks).$list('المتطلبات', $j->requirements).$list('المزايا', $j->perks)
            ."\n## طريقة التقديم\n\nالتفاصيل وزر التقديم على صفحة الوظيفة: ".$j->url()."\n";
    }

    public static function response(string $md)
    {
        return response($md, 200, ['Content-Type' => 'text/markdown; charset=UTF-8', 'X-Robots-Tag' => 'noindex']);
    }
}
