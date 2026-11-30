<?php

namespace App\Support;

/**
 * تنضيف HTML المحتوى المنقول قبل العرض:
 * - أي <h1> جوه النص يبقى <h2> (عنوان الصفحة هو الـ H1 الوحيد)
 * - أي صورة من غير alt (أو alt فاضي) تاخد عنوان الصفحة
 */
class Prose
{
    /** $keepFirstH1: للصفحات اللي عنوانها جوه المحتوى نفسه (من غير H1 في القالب) */
    public static function clean(?string $html, string $alt = '', bool $keepFirstH1 = false): string
    {
        $html = (string) $html;
        if ($html === '') {
            return '';
        }

        $seen = 0;
        $html = preg_replace_callback('#<h1(\s[^>]*)?>(.*?)</h1>#isu', function ($m) use (&$seen, $keepFirstH1) {
            return ($keepFirstH1 && $seen++ === 0) ? $m[0] : '<h2'.($m[1] ?? '').'>'.$m[2].'</h2>';
        }, $html);

        $alt = e(trim($alt));

        return preg_replace_callback('#<img\b[^>]*>#iu', function ($m) use ($alt) {
            $tag = $m[0];
            if (preg_match('#\salt\s*=\s*(["\'])\s*\S#u', $tag)) {
                return $tag;
            }
            $tag = preg_replace('#\salt\s*=\s*(["\'])\s*\1#u', '', $tag);

            return preg_replace('#^<img#iu', '<img alt="'.$alt.'"', $tag);
        }, $html);
    }
}
