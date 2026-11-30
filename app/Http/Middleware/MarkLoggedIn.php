<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * كوكي wz_user للي داخلين بحساب، عشان قاعدة الكاش في Cloudflare تعدّيهم من غير كاش
 * (زي wordpress_logged_in في الووردبريس). مفيهاش أي بيانات، هي علامة بس.
 */
class MarkLoggedIn
{
    public const COOKIE = 'wz_user';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $has = $request->cookies->has(self::COOKIE);

        if ($request->user() && ! $has) {
            $response->headers->setCookie(cookie(self::COOKIE, '1', 60 * 24 * 30));
        } elseif (! $request->user() && $has) {
            $response->headers->setCookie(cookie()->forget(self::COOKIE));
        }

        return $response;
    }
}
