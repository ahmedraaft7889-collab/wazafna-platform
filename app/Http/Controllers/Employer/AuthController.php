<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Services\Billing;
use App\Support\Slugger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function showRegister(Request $request)
    {
        // صفحة التسجيل الموحّدة (باحث / شركة)
        return redirect()->route('register', array_filter(['type' => 'company', 'plan' => $request->query('plan')]));
    }

    public function register(Request $request, Billing $billing)
    {
        if ($spam = \App\Support\SpamGuard::check($request, (string) $request->input('email'))) {
            throw \Illuminate\Validation\ValidationException::withMessages($spam['silent'] ? ['website' => 'حصلت مشكلة، جرّب تاني.'] : ['email' => $spam['msg']]);
        }
        $data = $request->validate([
            'company' => 'required|string|max:120',
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\s]{8,20}$/'],
            'country_id' => 'required|exists:countries,id',
            'password' => ['required', 'confirmed', Password::min(8)],
            'website' => 'nullable|max:0', // فخ للبوتات
        ], [], ['company' => 'اسم الشركة', 'name' => 'الاسم بالكامل', 'email' => 'البريد الإلكتروني', 'phone' => 'رقم الجوال', 'password' => 'كلمة المرور']);

        $key = 'register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'حسابات كتير من نفس الجهاز. جرّب بعد ساعة.']);
        }
        RateLimiter::hit($key, 3600);

        $user = DB::transaction(function () use ($data) {
            $company = Company::create([
                'name' => $data['company'],
                'slug' => Slugger::unique(Company::class, Slugger::make($data['company'], 4)),
                'email' => Str::lower($data['email']),
                'phone' => $data['phone'],
                'country_id' => $data['country_id'],
                'verified' => false,
            ]);

            return User::create([
                'name' => $data['name'], 'email' => Str::lower($data['email']), 'password' => $data['password'],
                'role' => 'company', 'company_id' => $company->id,
            ]);
        });
        $billing->current($user->company); // الباقة المجانية

        Auth::login($user);
        $request->session()->regenerate();

        $plan = $request->input('plan');

        return $plan && $plan !== 'free'
            ? redirect()->route('employer.billing')->with('ok', 'اتعمل حسابك. كمّل الاشتراك في الباقة.')
            : redirect()->route('employer.dashboard')->with('ok', 'أهلًا بيك في وظفنا! تقدر تنزّل أول وظيفة دلوقتي.');
    }

    public function showLogin()
    {
        return redirect()->route('login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'login:'.Str::lower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'محاولات كتير. جرّب تاني بعد '.RateLimiter::availableIn($key).' ثانية.']);
        }
        if (! Auth::attempt(['email' => Str::lower($data['email']), 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['email' => 'البريد الإلكتروني أو كلمة المرور غلط.']);
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();

        if ($request->user()->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        if (! $request->user()->isEmployer()) {
            Auth::logout();
            throw ValidationException::withMessages(['email' => 'الحساب ده مش حساب شركة.']);
        }

        return redirect()->intended(route('employer.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
