<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** بيانات إرسال الإيميل (SMTP) من اللوحة، متشفّرة. المدير بس. */
class MailSettingsController extends Controller
{
    /** نفس إعدادات WP Mail SMTP في الووردبريس */
    private const DEFAULTS = ['mail_host' => 'smtp-relay.brevo.com', 'mail_port' => '587', 'mail_from_address' => 'info@wazafna.com', 'mail_from_name' => 'وظفنا'];

    public function edit()
    {
        $fields = [];
        foreach (Settings::FIELDS as $key => [$net, , $label, $secret, $hint]) {
            if ($net !== 'mail') continue;
            $saved = Settings::has($key);
            $fields[$key] = compact('label', 'secret', 'hint') + [
                'value' => $secret ? null : ($saved ? Settings::current($key) : (self::DEFAULTS[$key] ?? Settings::current($key))),
                'masked' => $secret && $saved ? Settings::masked($key) : null,
            ];
        }

        return view('admin.mail.settings', [
            'fields' => $fields,
            'mailer' => config('mail.default'),
            'ready' => Settings::has('mail_username') && Settings::has('mail_password'),
        ]);
    }

    public function update(Request $request)
    {
        $request->validate([
            's.mail_host' => 'nullable|string|max:190', 's.mail_port' => 'nullable|integer|min:1|max:65535',
            's.mail_username' => 'nullable|string|max:190', 's.mail_password' => 'nullable|string|max:500',
            's.mail_from_address' => 'nullable|email|max:190', 's.mail_from_name' => 'nullable|string|max:100',
        ], [], ['s.mail_from_address' => 'الإيميل اللي بنبعت منه', 's.mail_port' => 'البورت']);

        $in = $request->input('s', []);
        foreach (Settings::FIELDS as $key => [$net, , , $secret]) {
            if ($net !== 'mail') continue;
            $v = trim((string) ($in[$key] ?? ''));
            if ($secret) {
                if ($request->boolean("clear.$key")) Settings::put($key, null);
                elseif ($v !== '') Settings::put($key, $v); // الفاضي = سيبه زي ما هو
            } else {
                Settings::put($key, $v);
            }
        }

        return back()->with('ok', 'اتحفظت إعدادات الإيميل. ابعت إيميل تجربة عشان تتأكد.');
    }

    public function test(Request $request)
    {
        Settings::useSmtpIfReady();
        try {
            Mail::raw("ده إيميل تجربة من وظفنا.\nلو وصلك يبقى الإيميلات (التنبيهات، تأكيد الاشتراك، نسيت كلمة المرور) شغالة.", function ($m) use ($request) {
                $m->to($request->user()->email)->subject('تجربة الإيميل من وظفنا');
            });
        } catch (\Throwable $e) {
            report($e);
            return back()->with('err', 'الإيميل ماتبعتش: '.\Illuminate\Support\Str::limit($e->getMessage(), 220));
        }

        return back()->with('ok', 'اتبعت إيميل تجربة على '.$request->user()->email.'. لو مش لاقيه بص في الـ Spam.');
    }
}
