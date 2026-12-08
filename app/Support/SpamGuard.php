<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * حماية فورمات التسجيل (التنبيهات، الحساب، الشركات، تواصل معنا) من البوتات:
 * 1) فخ مخفي (website) البوت بيملاه.
 * 2) خانة _h بيملاها JavaScript بعد أول تفاعل حقيقي (لمس/كيبورد/تركيز)، والبوتات اللي بتبعت الفورم مباشرة مابتملاهاش.
 * 3) الإيميل: دومينات الإيميل المؤقت ممنوعة، وجيميل بنقط كتير (أشهر حيلة سبام)، والدومين لازم يكون ليه MX.
 * الصفحات متكاشة في Cloudflare، فمافيش توكن بيتغير مع كل زيارة.
 */
class SpamGuard
{
    public const DISPOSABLE = [
        'mailinator.com', 'guerrillamail.com', 'guerrillamailblock.com', 'grr.la', 'sharklasers.com', '10minutemail.com',
        'tempmail.com', 'temp-mail.org', 'temp-mail.io', 'tempmail.net', 'tempail.com', 'yopmail.com', 'yopmail.net', 'trashmail.com',
        'getnada.com', 'nada.email', 'dispostable.com', 'maildrop.cc', 'throwawaymail.com', 'fakeinbox.com', 'mintemail.com',
        'mohmal.com', 'emailondeck.com', 'moakt.com', 'mailnesia.com', 'spamgourmet.com', 'burnermail.io', 'tempr.email',
        'discard.email', 'mail.tm', '1secmail.com', '1secmail.org', 'minuteinbox.com', 'mytemp.email', 'inboxkitten.com',
        'emailfake.com', 'pokemail.net', 'spam4.me', 'mailcatch.com', 'tempinbox.com', 'fakemail.net', 'mailpoof.com',
        'emailtemporanea.com', 'luxusmail.org', 'cmail.club', 'tmpmail.org', 'tmpmail.net', 'dropmail.me', 'mailto.plus',
    ];

    public static function token(): string
    {
        return substr(hash_hmac('sha256', 'wazafna-human', (string) config('app.key')), 0, 16);
    }

    /** null = تمام، وإلا رسالة للزائر. $silent = true لو بوت أكيد (نرجّع نجاح وهمي) */
    public static function check(Request $request, ?string $email = null): ?array
    {
        if (filled($request->input('website'))) {
            return self::block(['silent' => true, 'msg' => '']);
        }
        if (! hash_equals(self::token(), (string) $request->input('_h'))) {
            return self::block(['silent' => false, 'msg' => 'مانقدرناش نتأكد إنك مش بوت. حدّث الصفحة وجرّب تاني (ولو الـ JavaScript مقفول في المتصفح شغّله).']);
        }
        if ($email !== null && ($reason = self::badEmail($email))) {
            return self::block(['silent' => false, 'msg' => $reason]);
        }

        return null;
    }

    public static function badEmail(string $email): ?string
    {
        $email = mb_strtolower(trim($email));
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        if ($domain === '') {
            return 'اكتب إيميل صحيح.';
        }
        if (in_array($domain, self::DISPOSABLE, true)) {
            return 'إيميلات الاستخدام المؤقت مش مقبولة. استخدم إيميلك الحقيقي.';
        }
        if (in_array($domain, ['gmail.com', 'googlemail.com'], true) && substr_count(explode('+', $local)[0], '.') >= 3) {
            return 'الإيميل ده شكله مش حقيقي. اكتب إيميلك من غير نقط زيادة.';
        }
        if (! app()->environment('testing') && ! self::domainAcceptsMail($domain)) {
            return 'الدومين بتاع الإيميل ده مابيستقبلش رسايل. اتأكد إنه مكتوب صح.';
        }

        return null;
    }

    private static function domainAcceptsMail(string $domain): bool
    {
        return Cache::remember('mx:'.$domain, 86400, fn () => checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A'));
    }

    private static function block(array $r): array
    {
        $key = 'spam_blocked:'.now()->format('Ymd');
        Cache::add($key, 0, 172800);
        Cache::increment($key);

        return $r;
    }

    public static function blockedToday(): int
    {
        return (int) Cache::get('spam_blocked:'.now()->format('Ymd'), 0);
    }
}
