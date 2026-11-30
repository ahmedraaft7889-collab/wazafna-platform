<?php

namespace App\Support;

/** بيقسم نص المقال نصين عند نهاية فقرة قريبة من النص، عشان إعلان «نص المقال» */
class AdSplit
{
    public static function half(string $html): array
    {
        // بنقسم بس قبل عنوان فرعي، عشان نضمن إن القطع برّه أي قائمة أو جدول
        preg_match_all('~</(?:p|ul|ol|table|figure)>\s*(?=<h[23][\s>])~i', $html, $m, PREG_OFFSET_CAPTURE);
        $ends = array_map(fn ($x) => $x[1] + strlen($x[0]), $m[0]);
        if (count($ends) < 2) return [$html, ''];
        $mid = strlen($html) / 2;
        usort($ends, fn ($a, $b) => abs($a - $mid) <=> abs($b - $mid));
        $cut = $ends[0];
        return [substr($html, 0, $cut), substr($html, $cut)];
    }
}
