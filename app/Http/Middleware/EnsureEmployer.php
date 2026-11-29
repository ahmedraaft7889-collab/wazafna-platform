<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureEmployer
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user?->isEmployer(), 403, 'الصفحة دي لحسابات الشركات بس.');
        abort_if($user->company?->status === 'blocked', 403, 'حساب الشركة موقوف. كلّمنا لو فيه غلط.');

        return $next($request);
    }
}
