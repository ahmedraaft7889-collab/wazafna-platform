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
        if ($spam = \App\Support\SpamGuard::check($request, (string) $request->input('email'))) {
            throw \Illuminate\Validation\ValidationException::withMessages($spam['silent'] ? ['website' => 'حصلت مشكلة، جرّب تاني.'] : ['email' => $spam['msg']]);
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

        $sub = \App\Models\Subscriber::with(['category', 'location', 'country'])->firstWhere('email', mb_strtolower($user->email));
        $jobs = JobListing::open()->with(['company', 'location', 'country', 'category'])
            ->when($sub?->category_id, fn ($q) => $q->inCategory([$sub->category_id]))
            ->when($sub?->country_id, fn ($q) => $q->where('country_id', $sub->country_id))
            ->latest('published_at')->take(6)->get();
        if ($jobs->count() < 3) {
            $jobs = JobListing::open()->with(['company', 'location', 'country', 'category'])->latest('published_at')->take(6)->get();
        }

        $with = ['company', 'location', 'country', 'category'];

        return view('account.show', [
            'user' => $user,
            'sub' => $sub,
            'jobs' => $jobs,
            'savedJobs' => $user->savedJobs()->with($with)->take(20)->get(),
            'appliedJobs' => $user->appliedJobs()->with($with)->take(20)->get(),
        ]);
    }

    public function toggleSave(Request $request, JobListing $job)
    {
        abort_unless($job->status === 'published', 404);
        $user = $request->user();
        $saved = $user->hasSavedJob($job->id);
        if ($saved) {
            $user->savedJobs()->detach($job->id);
        } else {
            $user->savedJobs()->syncWithoutDetaching([$job->id => ['created_at' => now()]]);
        }

        if ($request->expectsJson()) {
            return response()->json(['saved' => ! $saved]);
        }

        return back()->with('ok', $saved ? 'اتشالت الوظيفة من المحفوظات.' : 'اتحفظت الوظيفة في حسابك.');
    }

    public function toggleApply(Request $request, JobListing $job)
    {
        abort_unless($job->status === 'published', 404);
        $user = $request->user();
        $applied = $user->hasAppliedJob($job->id);
        if ($applied) {
            $user->appliedJobs()->detach($job->id);
        } else {
            $user->appliedJobs()->syncWithoutDetaching([$job->id => ['applied_at' => now()]]);
        }

        if ($request->expectsJson()) {
            return response()->json(['applied' => ! $applied]);
        }

        return back()->with('ok', $applied ? 'اتشالت علامة التقديم.' : 'اتسجّل إنك قدّمت على الوظيفة.');
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email:rfc|max:190|unique:users,email,'.$user->id,
        ], [], ['name' => 'الاسم بالكامل', 'email' => 'البريد الإلكتروني']);
        $user->update(['name' => trim($data['name']), 'email' => mb_strtolower(trim($data['email']))]);

        return redirect()->to(route('account').'#settings')->with('ok', 'اتحفظت بياناتك.');
    }

    public function updatePassword(Request $request)
    {
        $request->validateWithBag('pw', [
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)],
        ], ['current_password.current_password' => 'كلمة المرور الحالية مش صح.'], ['current_password' => 'كلمة المرور الحالية', 'password' => 'كلمة المرور الجديدة']);
        $request->user()->update(['password' => \Illuminate\Support\Facades\Hash::make($request->input('password'))]);

        return redirect()->to(route('account').'#settings')->with('ok', 'اتغيرت كلمة المرور.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
