<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** حاجات حساسة (الباقات، الإعلانات، المستخدمين) للمدير بس */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->isAdmin(), 403, 'الصفحة دي للمدير بس');

        return $next($request);
    }
}
