<?php

namespace App\Http\Controllers;

use App\Support\MailBudget;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** فورم صفحة تواصل معنا: بيبعت الرسالة على إيميل الموقع */
class ContactController extends Controller
{
    public function send(Request $request)
    {
        if ($spam = \App\Support\SpamGuard::check($request, (string) $request->input('email'))) {
            throw \Illuminate\Validation\ValidationException::withMessages($spam['silent'] ? ['website' => 'حصلت مشكلة، جرّب تاني.'] : ['email' => $spam['msg']]);
        }
        $data = $request->validate([
            'topic' => 'required|in:باحث عن عمل,صاحب عمل,إعلانات وشراكات,بلاغ عن وظيفة',
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:255',
            'job_link' => 'nullable|url|max:500',
            'subject' => 'nullable|string|max:200',
            'message' => 'required|string|min:10|max:2000',
            'website' => 'nullable|max:0', // فخ للبوتات
        ], [], ['name' => 'الاسم بالكامل', 'email' => 'البريد الإلكتروني', 'job_link' => 'رابط الوظيفة', 'message' => 'الرسالة']);

        $cleanHeader = fn (?string $v) => trim((string) preg_replace('/[\r\n\0]+/', ' ', (string) $v));
        $data['name'] = $cleanHeader($data['name']);
        $data['subject'] = $cleanHeader($data['subject'] ?? '');

        $dupKey = 'contact_dup:'.sha1(mb_strtolower($data['email']).'|'.$data['message']);
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($dupKey, 1)) {
            return back()->with('contact_ok', true);
        }
        \Illuminate\Support\Facades\RateLimiter::hit($dupKey, 600);

        $body = "النوع: {$data['topic']}\nالاسم: {$data['name']}\nالبريد: {$data['email']}\n"
            .(! empty($data['job_link']) ? "رابط الوظيفة: {$data['job_link']}\n" : '')
            ."\n{$data['message']}\n";

        try {
            Mail::raw($body, function ($m) use ($data) {
                $m->to(config('wazafna.contact_email'))
                    ->replyTo($data['email'], $data['name'])
                    ->subject('[وظفنا - تواصل] '.($data['subject'] ?: $data['topic']));
            });
            MailBudget::spend();
        } catch (\Throwable $e) {
            report($e);
            return back()->withInput()->withErrors(['message' => 'رسالتك ماتبعتتش بسبب مشكلة عندنا. جرّب تاني بعد شوية، أو كلّمنا على تليجرام.']);
        }

        return back()->with('contact_ok', true);
    }
}
