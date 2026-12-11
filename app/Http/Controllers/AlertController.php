<?php

namespace App\Http\Controllers;

use App\Mail\ConfirmSubscription;
use App\Models\Category;
use App\Models\Country;
use App\Models\Location;
use App\Models\Subscriber;
use App\Support\MailBudget;
use App\Support\SpamGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;

/** تنبيهات الوظايف بالإيميل + النشرة البريدية (اشتراك بتأكيد، وإلغاء بضغطة) */
class AlertController extends Controller
{
    public function create(Request $request)
    {
        return view('alerts.form', $this->formData() + [
            's' => new Subscriber($request->only('country_id', 'location_id', 'category_id') + ['frequency' => 'daily', 'newsletter' => false]),
            'manage' => false,
        ]);
    }

    public function store(Request $request)
    {
        if ($spam = SpamGuard::check($request, (string) $request->input('email'))) {
            return $spam['silent'] ? $this->backToBox('اتسجل طلبك. شوف الإيميل عشان تأكّد.') : $this->backToBox($spam['msg'], false);
        }
        $key = 'alerts:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return $this->backToBox('طلبات كتير ورا بعض. جرّب كمان شوية.', false);
        }
        RateLimiter::hit($key, 600);

        $data = $this->validated($request, ['email' => 'required|email:rfc|max:190']);
        $email = mb_strtolower(trim($data['email']));
        $sub = Subscriber::firstWhere('email', $email);

        if ($sub && $sub->confirmed_at && ! $sub->unsubscribed_at) {
            return $this->backToBox('إنت مشترك بالفعل بالإيميل ده. وتقدر تغيّر المجال أو المدينة من اللينك اللي في آخر أي إيميل مننا.');
        }

        // نفس الإيميل مستني تأكيد واتبعتله من أقل من 24 ساعة: مانبعتش تاني (حماية لسمعة الإرسال ومن إغراق حد بالإيميلات)
        if ($sub && ! $sub->confirmed_at && ! $sub->canResendConfirmation()) {
            return $this->backToBox('بعتنالك إيميل التأكيد على '.$sub->email.' قبل كده. دوّر عليه في الـ Inbox والـ Spam ودوس «أكّد الاشتراك».');
        }

        $sub ??= new Subscriber(['email' => $email]);
        $sub->fill($this->criteria($data) + ['confirmed_at' => null, 'unsubscribed_at' => null, 'ip' => $request->ip()])->save();
        try {
            $sub->sendConfirmation();
        } catch (\Throwable $e) {
            report($e);
            return $this->backToBox('سجّلنا طلبك، بس إيميل التأكيد ماتبعتش دلوقتي بسبب مشكلة عندنا. جرّب تاني بعد شوية.', false);
        }

        return $this->backToBox('فاضل خطوة واحدة: بعتنالك إيميل على '.$sub->email.'، دوس فيه على «أكّد الاشتراك». (لو مش لاقيه بص في الـ Spam)');
    }

    public function confirm(string $token)
    {
        $sub = Subscriber::where('token', $token)->firstOrFail();
        if (! $sub->confirmed_at || $sub->unsubscribed_at) {
            $sub->update(['confirmed_at' => now(), 'unsubscribed_at' => null, 'last_sent_at' => now(), 'checked_at' => now()]);
        }

        return view('alerts.message', [
            'title' => 'اشتراكك اتأكد ✓',
            'text' => $sub->alerts
                ? 'هنبعتلك '.$sub->label().' '.(Subscriber::FREQUENCIES[$sub->frequency] ?? '').' أول ما تنزل.'
                : 'هيوصلك جديد وظفنا على إيميلك.',
            'sub' => $sub,
        ]);
    }

    public function edit(string $token)
    {
        $sub = Subscriber::where('token', $token)->firstOrFail();

        return view('alerts.form', $this->formData() + ['s' => $sub, 'manage' => true]);
    }

    public function update(Request $request, string $token)
    {
        $sub = Subscriber::where('token', $token)->firstOrFail();
        $data = $this->validated($request);
        $sub->update($this->criteria($data) + ['unsubscribed_at' => null, 'confirmed_at' => $sub->confirmed_at ?? now()]);

        return redirect()->route('alerts.edit', $token)->with('ok', 'اتحفظ. التنبيهات الجاية هتبقى عن '.$sub->label().'.');
    }

    public function unsubscribePage(string $token)
    {
        return view('alerts.unsubscribe', ['sub' => Subscriber::where('token', $token)->firstOrFail()]);
    }

    /** بيشتغل من الزرار في الصفحة، ومن زرار "إلغاء الاشتراك" في جيميل (List-Unsubscribe-Post) */
    public function unsubscribe(string $token)
    {
        $sub = Subscriber::where('token', $token)->firstOrFail();
        $sub->update(['unsubscribed_at' => now()]);

        return view('alerts.message', ['title' => 'اتلغى اشتراكك', 'text' => 'مش هيوصلك مننا أي إيميلات تاني على '.$sub->email.'.', 'sub' => $sub, 'resubscribe' => true]);
    }

    private function validated(Request $request, array $extra = []): array
    {
        return $request->validate($extra + [
            'country_id' => 'nullable|exists:countries,id',
            'location_id' => 'nullable|exists:locations,id',
            'category_id' => 'nullable|exists:categories,id',
            'frequency' => ['nullable', Rule::in(array_keys(Subscriber::FREQUENCIES))],
            'alerts' => 'nullable|boolean',
            'newsletter' => 'nullable|boolean',
        ], [], ['email' => 'الإيميل']);
    }

    private function criteria(array $d): array
    {
        $location = filled($d['location_id'] ?? null) ? Location::find($d['location_id']) : null;

        return [
            'location_id' => $location?->id,
            // المدينة بتحدد الدولة لوحدها
            'country_id' => $location?->country_id ?? ($d['country_id'] ?? null),
            'category_id' => $d['category_id'] ?? null,
            'frequency' => $d['frequency'] ?? 'daily',
            'alerts' => (bool) ($d['alerts'] ?? true),
            'newsletter' => (bool) ($d['newsletter'] ?? false),
        ];
    }

    private function formData(): array
    {
        return [
            'countries' => Country::where('active', true)->orderBy('sort')->get(['id', 'name']),
            'locations' => Location::with('country:id,name,sort')->get(['id', 'name', 'country_id'])
                ->sortBy(fn ($l) => [$l->country?->sort, $l->name])->groupBy(fn ($l) => $l->country?->name ?? 'أخرى'),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ];
    }

    private function backToBox(string $msg, bool $ok = true)
    {
        return redirect()->to(url()->previous(route('alerts.create')).'#alert-box')->with($ok ? 'alert_ok' : 'alert_bad', $msg);
    }
}
