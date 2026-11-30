<?php

namespace App\Http\Middleware;

use App\Support\AdminLog;
use Closure;
use Illuminate\Http\Request;

/** بيسجل كل حركة في لوحة التحكم بعد ما تخلص (عشان نعرف نجحت ولا لأ) */
class LogAdminActivity
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        try {
            AdminLog::record($request, $response);
        } catch (\Throwable $e) {
            report($e); // السجل مايوقعش اللوحة
        }

        return $response;
    }
}
