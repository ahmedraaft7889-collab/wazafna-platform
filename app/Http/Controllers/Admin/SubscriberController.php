<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use App\Support\MailBudget;
use App\Support\SpamGuard;
use Illuminate\Http\Request;

/** المشتركين في التنبيهات والنشرة */
class SubscriberController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');
        $subs = Subscriber::with(['category', 'location', 'country'])
            ->when($q !== '', fn ($w) => $w->where('email', 'like', "%{$q}%"))
            ->when($status === 'active', fn ($w) => $w->active())
            ->when($status === 'pending', fn ($w) => $w->whereNull('confirmed_at'))
            ->when($status === 'unsubscribed', fn ($w) => $w->whereNotNull('unsubscribed_at'))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.subscribers.index', [
            'subs' => $subs, 'q' => $q,
            'stats' => [
                'active' => Subscriber::active()->count(),
                'alerts' => Subscriber::active()->where('alerts', true)->count(),
                'newsletter' => Subscriber::active()->where('newsletter', true)->count(),
                'pending' => Subscriber::whereNull('confirmed_at')->count(),
                'total' => Subscriber::count(),
                'stale' => self::stale()->count(),
                'resendable' => self::resendable()->count(),
                'spam' => SpamGuard::blockedToday(),
                'budget' => MailBudget::left(),
                'week' => Subscriber::active()->where('confirmed_at', '>=', now()->subWeek())->count(),
            ],
            // أكتر المجالات والمدن اللي الناس بتطلبها: بتوري فين الطلب أعلى
            'topCategories' => Subscriber::active()->whereNotNull('category_id')->with('category')
                ->selectRaw('category_id, count(*) as n')->groupBy('category_id')->orderByDesc('n')->take(8)->get(),
            'topPlaces' => Subscriber::active()->whereNotNull('location_id')->with('location')
                ->selectRaw('location_id, count(*) as n')->groupBy('location_id')->orderByDesc('n')->take(8)->get(),
        ]);
    }

    /** مستنيين تأكيد من أكتر من 7 أيام: فرصة إنهم يأكدوا شبه معدومة ووجودهم بيضر سمعة الإرسال */
    private static function stale()
    {
        return Subscriber::whereNull('confirmed_at')->where('updated_at', '<', now()->subDays(7));
    }

    /** مستنيين تأكيد وآخر إيميل تفعيل ليهم من أكتر من 24 ساعة (التشييك الدقيق في canResendConfirmation) */
    private static function resendable()
    {
        return Subscriber::whereNull('confirmed_at')->where('updated_at', '<=', now()->subDay());
    }

    public function resend(Subscriber $subscriber)
    {
        if ($subscriber->confirmed_at) {
            return back()->with('error', 'المشترك ده مأكد بالفعل.');
        }
        if (! $subscriber->canResendConfirmation()) {
            return back()->with('error', 'اتبعتله إيميل تفعيل من أقل من 24 ساعة. تقدر تعيد الإرسال '.$subscriber->nextConfirmationAt()->diffForHumans().'.');
        }
        if (MailBudget::left() < 1) {
            return back()->with('error', 'وصلنا لحد الإيميلات في الساعة دي. جرّب الساعة الجاية.');
        }
        try {
            $subscriber->sendConfirmation();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'الإيميل ماتبعتش: '.$e->getMessage());
        }

        return back()->with('ok', 'اتبعت إيميل التفعيل تاني لـ '.$subscriber->email.'.');
    }

    public function resendAll()
    {
        $sent = 0;
        $waiting = 0;
        foreach (self::resendable()->orderBy('id')->cursor() as $s) {
            if (! $s->canResendConfirmation()) {
                continue;
            }
            if (MailBudget::left() < 1) {
                $waiting++;
                continue;
            }
            try {
                $s->sendConfirmation();
                $sent++;
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $msg = $sent ? "اتبعت إيميل التفعيل تاني لـ {$sent} مشترك." : 'مفيش حد ينفع نعيدله الإرسال دلوقتي (كل اللي مستنيين اتبعتلهم من أقل من 24 ساعة).';
        if ($waiting) {
            $msg .= " وفاضل {$waiting} ماتبعتلهمش عشان حد الإيميلات في الساعة، دوس تاني الساعة الجاية.";
        }

        return back()->with('ok', $msg);
    }

    public function purgeStale()
    {
        $n = self::stale()->delete();

        return back()->with('ok', "اتمسح {$n} مشترك كانوا مستنيين تأكيد من أكتر من 7 أيام.");
    }

    public function destroy(Subscriber $subscriber)
    {
        $subscriber->delete();

        return back()->with('ok', 'اتمسح المشترك.');
    }
}
