<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Employer\AuthController as EmployerAuth;
use App\Models\Country;
use App\Models\JobListing;
use App\Models\User;
use App\Services\Billing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** دخول وتسجيل الموقع العام: باحث عن عمل أو شركة. الشركة بس هي اللي بتنزّل وظايف. */
class AccountController extends Controller
{
    public function showLogin()
    {
        return view('account.login');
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
        $user = $request->user();

        return match (true) {
            $user->isStaff() => redirect()->route('admin.dashboard'),
            $user->isEmployer() => redirect()->intended(route('employer.dashboard')),
            default => redirect()->intended(route('account')),
        };
    }

    public function showRegister(Request $request)
    {
        return view('account.register', [
            'type' => $request->query('type') === 'company' ? 'company' : 'seeker',
            'plan' => $request->query('plan'),
            'countries' => Country::where('active', true)->orderBy('sort')->get(),
        ]);
    }

    public function register(Request $request, Billing $billing)
    {
        if ($request->input('type') === 'company') {
            return app(EmployerAuth::class)->register($request, $billing);
        }

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)],
            'website' => 'nullable|max:0', // فخ للبوتات
        ], [], ['name' => 'الاسم بالكامل', 'email' => 'البريد الإلكتروني', 'password' => 'كلمة المرور']);

        $key = 'register:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => 'حسابات كتير من نفس الجهاز. جرّب بعد ساعة.']);
        }
        RateLimiter::hit($key, 3600);

        $user = User::create([
            'name' => $data['name'], 'email' => Str::lower($data['email']),
            'password' => $data['password'], 'role' => 'seeker',
        ]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('account')->with('ok', 'أهلًا بيك في وظفنا! فعّل تنبيه علشان توصلك الوظايف الجديدة.');
    }

    public function show(Request $request)
    {
        $user = $request->user();
        if ($user->isStaff()) {
            return redirect()->route('admin.dashboard');
        }
        if ($user->isEmployer()) {
            return redirect()->route('employer.dashboard');
        }

        return view('account.show', [
            'user' => $user,
            'jobs' => JobListing::open()->with(['company', 'location', 'country', 'category'])->latest('published_at')->take(6)->get(),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
