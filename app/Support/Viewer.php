<?php

namespace App\Support;

use App\Http\Middleware\MarkLoggedIn;
use App\Models\User;

/**
 * المستخدم اللي ينفع نخصّص له الصفحة العامة.
 *
 * Cloudflare بيكاش الصفحات العامة لكل الناس، وبيعدّي من غير كاش بس الطلبات اللي فيها كوكي wz_user.
 * لو حد داخل بحساب وطلبه مفيهوش الكوكي (اتمسحت أو لسه ماوصلتش)، الصفحة اللي هتترسم له ممكن تتكاش
 * وتظهر لكل الزوار بزرار «لوحة التحكم» كأنهم داخلين بحسابه. فبنخصّص الصفحة بس لما الكوكي موجودة،
 * وإلا بنرسمها زي الزائر.
 */
class Viewer
{
    public static function user(): ?User
    {
        $user = auth()->user();

        return $user && request()->cookies->has(MarkLoggedIn::COOKIE) ? $user : null;
    }
}
