<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureStaff
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if ($user && ! $user->isStaff() && $request->isMethod("GET")) {
            // داخل بحساب باحث أو شركة: نخرّجه ونوديه لدخول الإدارة بدل صفحة 403
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('admin.login')->withErrors(['email' => "كنت داخل بحساب {$user->email}، وده مالوش صلاحية على لوحة التحكم. ادخل بإيميل الإدارة."]);
        }

        abort_unless($user?->isStaff(), 403, 'مش مسموح لك تدخل لوحة التحكم');

        return $next($request);
    }
}
