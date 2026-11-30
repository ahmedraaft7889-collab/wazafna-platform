<?php

namespace App\Support;

/**
 * صفحات الووردبريس المصممة (من نحن، تواصل معنا، الخصوصية، الشروط) جاية بـ HTML جاهز (class wz-static).
 * بنعرضها زي ما هي بس: اللينكات بقت على موقعنا، وفورم Contact Form 7 اتبدّل بفورم Laravel.
 */
class StaticPage
{
    public static function is(?string $html): bool
    {
        return str_contains((string) $html, 'wz-static');
    }

    public static function render(string $html, string $formHtml = ''): string
    {
        // https://wazafna.com/about/ → /about
        $html = preg_replace_callback('~https?://(?:www\.)?wazafna\.com(/[^"\'\s<>]*)?~i', function ($m) {
            if (str_starts_with($m[1] ?? '', '/wp-content/')) {
                return $m[0]; // الصور فاضلة على الموقع القديم لحد النقل
            }
            $path = rtrim($m[1] ?? '/', '/');

            return $path === '' ? '/' : $path;
        }, $html);

        // الـ layout فيه <main> بالفعل
        $html = preg_replace('~<main(\s[^>]*)?>~', '<div$1>', $html);
        $html = str_replace('</main>', '</div>', $html);

        // فورم CF7: من <div class="wpcf7 ..."> لحد آخر </form></div>
        if ($formHtml !== '') {
            $html = preg_replace('~<div class="wpcf7[^"]*"[^>]*>.*?</form>\s*</div>~s', $formHtml, $html, 1);
        }

        return $html;
    }
}
