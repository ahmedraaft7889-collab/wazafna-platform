<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\MailBudget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as Rule;

/** نسيت كلمة المرور: لكل الحسابات (باحث، شركة، لوحة التحكم) */
class PasswordController extends Controller
{
    public function request()
    {
        return view('account.forgot');
    }

    public function email(Request $request)
    {
        $request->validate(['email' => 'required|email'], [], ['email' => 'البريد الإلكتروني']);
        try {
            Password::sendResetLink($request->only('email'));
            MailBudget::spend();
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['email' => 'الإيميل ماتبعتش بسبب مشكلة عندنا. جرّب تاني بعد شوية.']);
        }

        // نفس الرسالة سواء الإيميل موجود أو لأ، عشان محدش يعرف مين مسجّل
        return back()->with('ok', 'لو الإيميل ده عليه حساب عندنا، هيوصلك عليه لينك تغيير كلمة المرور خلال دقايق. (بص في الـ Spam كمان)');
    }

    public function edit(Request $request, string $token)
    {
        return view('account.reset', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => ['required', 'confirmed', Rule::min(8)],
        ], [], ['email' => 'البريد الإلكتروني', 'password' => 'كلمة المرور']);

        $status = Password::reset($request->only('email', 'password', 'password_confirmation', 'token'), function (User $user, string $password) {
            $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'اللينك ده انتهى أو اتستخدم قبل كده. اطلب لينك جديد.']);
        }

        $user = User::firstWhere('email', $request->input('email'));
        return redirect()->to($user?->isStaff() ? route('admin.login') : route('login'))
            ->with('ok', 'اتغيرت كلمة المرور. ادخل بالكلمة الجديدة.');
    }
}
