<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'login:'.Str::lower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            AdminLog::failedLogin($request, $data['email'], 'محاولات كتير');
            throw ValidationException::withMessages(['email' => 'محاولات كتير. جرّب تاني بعد '.RateLimiter::availableIn($key).' ثانية.']);
        }
        if (! Auth::attempt(['email' => Str::lower($data['email']), 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);
            AdminLog::failedLogin($request, $data['email']);
            throw ValidationException::withMessages(['email' => 'الإيميل أو الباسورد غلط.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();

        if (! $request->user()->isStaff()) {
            AdminLog::failedLogin($request, $data['email'], 'حساب مالوش صلاحية');
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'الحساب ده مالوش صلاحية على لوحة التحكم.']);
        }
        AdminLog::start($request, $request->user());

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        AdminLog::logout($request);
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
