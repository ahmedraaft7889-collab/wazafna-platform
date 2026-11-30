<?php

namespace App\Services\Google;

/** خطأ برسالة عربي مفهومة تتعرض في اللوحة */
class GoogleError extends \RuntimeException
{
    public static function fromResponse(int $status, string $msg, string $url): self
    {
        $gsc = str_contains($url, 'webmasters');
        $where = $gsc ? 'Search Console' : 'Google Analytics';
        if (str_contains($msg, 'has not been used') || str_contains($msg, 'is disabled')) {
            return new self('الـ API بتاع '.$where.' مش متفعّل في مشروع Google Cloud. فعّله من APIs & Services ← Library.');
        }
        if ($status === 403 || $status === 401) {
            return new self('حساب الخدمة مالوش صلاحية على '.$where.'. ضيف إيميله كمستخدم هناك (قراءة بس).');
        }
        if ($status === 404 || ($status === 400 && ! $gsc)) {
            return new self($gsc ? 'موقع سيرش كونسول ده مش لاقيه. اتأكد من الاسم (مثلًا sc-domain:wazafna.com).' : 'رقم الـ Property في أناليتكس غلط.');
        }

        return new self($where.' رجّع خطأ '.$status.': '.mb_substr($msg, 0, 200));
    }
}
