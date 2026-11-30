<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SocialPost;
use App\Services\Social\Poster;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

/** مفاتيح السوشيال من اللوحة بدل .env (المدير بس) */
class SocialSettingsController extends Controller
{
    public function edit(Poster $poster)
    {
        $groups = [];
        foreach (Settings::FIELDS as $key => [$net, , $label, $secret, $hint]) {
            if ($net === 'mail') continue; // ليها صفحة لوحدها
            $groups[$net][$key] = compact('label', 'secret', 'hint') + [
                'value' => $secret ? null : Settings::current($key),
                'masked' => $secret ? Settings::masked($key) : null,
            ];
        }
        $enabled = collect($poster->networks())->map(fn ($n) => $n->enabled())->all();

        return view('admin.social.settings', ['groups' => $groups, 'enabled' => $enabled, 'names' => SocialPost::NETWORKS]);
    }

    public function update(Request $request)
    {
        $rules = [];
        foreach (Settings::FIELDS as $key => $f) {
            $rules["s.$key"] = 'nullable|string|max:2000';
        }
        $rules['s.whatsapp_channel_url'] = 'nullable|url|max:300';
        $rules['s.telegram_channel'] = ['nullable', 'string', 'max:100', 'regex:/^(@[A-Za-z0-9_]{4,}|-100\d+)$/'];
        $request->validate($rules, ['s.telegram_channel.regex' => 'القناة لازم تبدأ بـ @ زي @wazafnaa.'], ['s.whatsapp_channel_url' => 'رابط قناة الواتساب', 's.telegram_channel' => 'قناة تليجرام']);

        $in = $request->input('s', []);
        $clear = $request->input('clear', []);
        foreach (Settings::FIELDS as $key => [$net, , , $secret]) {
            if ($net === 'mail') continue;
            $v = trim((string) ($in[$key] ?? ''));
            if ($secret) {
                if (! empty($clear[$key])) {
                    Settings::put($key, null);
                } elseif ($v !== '') {
                    Settings::put($key, $v); // الفاضي معناه "سيبه زي ما هو"
                }
            } elseif ($v !== (string) Settings::current($key)) {
                Settings::put($key, $v);
            }
        }

        return back()->with('ok', 'اتحفظت. الشبكات اللي مفاتيحها كاملة هتبدأ تنشر مع أول وظيفة جديدة.');
    }

    /** يجرّب المفاتيح من غير ما ينشر حاجة */
    public function check(string $network)
    {
        try {
            [$ok, $msg] = $network === 'telegram' ? $this->checkTelegram() : $this->checkFacebook();
        } catch (\Throwable $e) {
            [$ok, $msg] = [false, 'مقدرتش أوصل للسيرفر بتاعهم: '.$e->getMessage()];
        }

        return back()->with($ok ? 'ok' : 'err', $msg);
    }

    private function checkTelegram(): array
    {
        $token = config('services.telegram.token');
        $channel = config('services.telegram.channel');
        if (blank($token) || blank($channel)) {
            return [false, 'حط توكن البوت والقناة الأول.'];
        }
        $api = 'https://api.telegram.org/bot'.$token;
        $me = Http::timeout(15)->get("$api/getMe");
        if (! $me->json('ok')) {
            return [false, 'التوكن غلط أو اتلغى: '.($me->json('description') ?? 'HTTP '.$me->status())];
        }
        $member = Http::timeout(15)->get("$api/getChatMember", ['chat_id' => $channel, 'user_id' => $me->json('result.id')]);
        if (! $member->json('ok')) {
            return [false, 'البوت @'.$me->json('result.username').' شغال، بس مش لاقي القناة '.$channel.': '.$member->json('description')];
        }
        $status = $member->json('result.status');
        if ($status !== 'administrator' || $member->json('result.can_post_messages') === false) {
            return [false, 'البوت @'.$me->json('result.username').' مش أدمن في '.$channel.' أو مالوش صلاحية النشر. خليه أدمن بصلاحية Post messages.'];
        }

        return [true, 'تليجرام تمام: البوت @'.$me->json('result.username').' أدمن في '.$channel.' ويقدر ينشر.'];
    }

    private function checkFacebook(): array
    {
        $page = config('services.facebook.page_id');
        $token = config('services.facebook.token');
        if (blank($page) || blank($token)) {
            return [false, 'حط رقم الصفحة والتوكن الأول.'];
        }
        $graph = 'https://graph.facebook.com/v21.0/';
        $me = Http::timeout(15)->get($graph.'me', ['fields' => 'id,name', 'access_token' => $token]);
        if ($me->failed()) {
            return [false, 'فيسبوك رفض التوكن: '.($me->json('error.message') ?? 'HTTP '.$me->status())];
        }
        if ((string) $me->json('id') === (string) $page) {
            return [true, 'فيسبوك تمام: ده توكن صفحة «'.$me->json('name').'».'];
        }
        // توكن مستخدم أو مستخدم نظام: نجيب منه توكن الصفحة
        $p = Http::timeout(15)->get($graph.$page, ['fields' => 'name,access_token', 'access_token' => $token]);
        if ($p->successful() && filled($p->json('access_token'))) {
            Settings::put('facebook_token', $p->json('access_token'));

            return [true, 'التوكن ده كان توكن مستخدم، فجبت منه توكن صفحة «'.$p->json('name').'» وحفظته مكانه. فيسبوك جاهز.'];
        }

        return [false, 'التوكن شغال بس مش تبع الصفحة '.$page.' ومش قادر أجيب توكنها. اتأكد إن مستخدم النظام متضاف على الصفحة بصلاحية Full control، وإن فيه صلاحية pages_manage_posts.'];
    }
}
