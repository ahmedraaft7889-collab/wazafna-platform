<?php

namespace App\Support;

/**
 * تنضيف HTML المحتوى المنقول قبل العرض:
 * - أي <h1> جوه النص يبقى <h2> (عنوان الصفحة هو الـ H1 الوحيد)
 * - أي صورة من غير alt (أو alt فاضي) تاخد عنوان الصفحة
 */
class Prose
{
    /**
     * $keepFirstH1: للصفحات اللي عنوانها جوه المحتوى نفسه (من غير H1 في القالب)
     * $trusted: محتوى كاتبه فريق الموقع بس (جدول pages) زي أداة الرواتب، فالسكربت والستايل بتوعه بيفضلوا.
     * الوظايف والشركات والمقالات دايمًا بتتنضف.
     */
    public static function clean(?string $html, string $alt = '', bool $keepFirstH1 = false, bool $trusted = false): string
    {
        $html = (string) $html;
        if ($html === '') {
            return '';
        }

        if (! $trusted) {
        // تنضيف XSS: شيل التاجات الخطرة (script, iframe, svg...) وخصائص on*= وروابط javascript:
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|applet|svg|math|base|meta|link)\b[^>]*>.*?</\1>#is', '', $html);
        $html = (string) preg_replace('#<(script|style|iframe|object|embed|applet|svg|math|base|meta|link)\b[^>]*/?>#is', '', $html);
        $html = (string) preg_replace('#\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)#iu', '', $html);
        $html = (string) preg_replace('#\s+(href|src|action|formaction)\s*=\s*(["\'])\s*(?:javascript|vbscript|data\s*:\s*text/html)\s*:[^"\']*\2#iu', ' $1=$2#$2', $html);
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

    /**
     * جدول محتويات: بيدي كل H2 id ثابت وبيرجع [html, [[id, text], ...]].
     * بيظهر بس لو فيه 3 عناوين فرعية أو أكتر.
     */
    public static function toc(string $html): array
    {
        $items = [];
        $used = [];
        $html = preg_replace_callback('#<h2(\s[^>]*)?>(.*?)</h2>#isu', function ($m) use (&$items, &$used) {
            $text = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES));
            if ($text === '') return $m[0];
            $attrs = $m[1] ?? '';
            if (preg_match('#\sid\s*=\s*["\']([^"\']+)["\']#u', $attrs, $idm)) {
                $id = $idm[1];
            } else {
                $base = 's-'.(count($items) + 1);
                $id = $base;
                $attrs .= ' id="'.$id.'"';
            }
            $used[$id] = true;
            $items[] = [$id, $text];

            return '<h2'.$attrs.'>'.$m[2].'</h2>';
        }, $html);

        return [$html, count($items) >= 3 ? $items : []];
    }

    /**
     * الأسئلة الشائعة: قسم عنوانه فيه "أسئلة" أو "FAQ"، وجواه كل سؤال H3 (أو سطر عريض بينتهي بـ ؟) وبعده الإجابة.
     * بيرجع [['q' => ..., 'a' => ...], ...] علشان FAQPage schema.
     */
    public static function faq(string $html): array
    {
        if (! preg_match('#<h2[^>]*>[^<]*(?:أسئلة|اسئلة|الأسئله|الاسئلة|سؤال|FAQ)[^<]*</h2>(.*?)(?=<h2\b|$)#isu', $html, $m)) {
            return [];
        }
        $sec = preg_replace('#<p>\s*<(strong|b)>([^<]+[؟?])\s*</\1>\s*</p>#iu', '<h3>$2</h3>', $m[1]);
        $parts = preg_split('#<h3[^>]*>(.*?)</h3>#isu', $sec, -1, PREG_SPLIT_DELIM_CAPTURE);
        $out = [];
        for ($i = 1; $i + 1 < count($parts); $i += 2) {
            $q = trim(html_entity_decode(strip_tags($parts[$i]), ENT_QUOTES));
            $a = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($parts[$i + 1]), ENT_QUOTES)));
            if ($q !== '' && $a !== '') $out[] = ['q' => $q, 'a' => mb_substr($a, 0, 1000)];
        }

        return $out;
    }
}
