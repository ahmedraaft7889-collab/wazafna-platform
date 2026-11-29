<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Plan;
use App\Services\Billing;
use App\Services\Payments\Moyasar;
use App\Services\Payments\Settle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BillingController extends Controller
{
    public function index(Request $request, Billing $billing)
    {
        $company = $request->user()->company;

        return view('employer.billing', [
            'sub' => $billing->current($company),
            'plans' => Plan::where('active', true)->orderBy('sort')->get(),
            'payments' => $company->payments()->with('plan')->latest()->take(20)->get(),
            'egypt' => $company->isEgyptian(),
            'gulfOnline' => $this->gulfOnline(),
            'inReview' => $company->payments()->where('status', 'review')->exists(),
        ]);
    }

    public function checkout(Request $request, Plan $plan, Moyasar $moyasar)
    {
        abort_unless($plan->active && $plan->price > 0, 404);
        $company = $request->user()->company;
        if ($company->isEgyptian()) {
            return redirect()->route('employer.wallet', $plan->slug);
        }
        if (! $this->gulfOnline() || ! $moyasar->configured()) {
            return back()->with('bad', 'الدفع أونلاين لدول الخليج قريبًا.');
        }
        $payment = Payment::create([
            'company_id' => $company->id, 'plan_id' => $plan->id, 'user_id' => $request->user()->id,
            'amount' => $plan->price * 100, 'currency' => $plan->currency, 'provider' => 'moyasar',
        ]);

        try {
            $inv = $moyasar->createInvoice($payment, "اشتراك باقة {$plan->name} في وظفنا: {$company->name}");
        } catch (\Throwable $e) {
            Log::error($e->getMessage(), ['payment' => $payment->id]);
            $payment->update(['status' => 'failed', 'meta' => ['error' => 'create_failed']]);

            return back()->with('bad', 'صفحة الدفع مافتحتش دلوقتي. جرّب كمان شوية، ولو فضلت كلّمنا.');
        }
        $payment->update(['provider_id' => $inv['id'], 'pay_url' => $inv['url']]);

        return redirect()->away($inv['url']);
    }

    /** مصر: صفحة التحويل على المحفظة */
    public function wallet(Request $request, Plan $plan)
    {
        abort_unless($plan->active && $plan->price_egp > 0 && $request->user()->company->isEgyptian(), 404);

        return view('employer.wallet', ['plan' => $plan, 'number' => config('wazafna.payments.wallet_number')]);
    }

    /** الشركة رفعت إيصال التحويل: بيستنى موافقة الأدمن */
    public function walletSubmit(Request $request, Plan $plan)
    {
        $company = $request->user()->company;
        abort_unless($plan->active && $plan->price_egp > 0 && $company->isEgyptian(), 404);
        if ($company->payments()->where('status', 'review')->exists()) {
            return redirect()->route('employer.billing')->with('bad', 'عندك تحويل لسه بنراجعه. استنى لما نأكده الأول.');
        }
        $data = $request->validate([
            'payer' => ['required', 'regex:/^01[0125][0-9]{8}$/'],
            'receipt' => 'required|image|mimes:png,jpg,jpeg,webp|max:4096',
        ], ['payer.regex' => 'اكتب رقم المحفظة اللي حوّلت منها (11 رقم يبدأ بـ 01).'], ['payer' => 'رقم المحفظة', 'receipt' => 'صورة الإيصال']);

        Payment::create([
            'company_id' => $company->id, 'plan_id' => $plan->id, 'user_id' => $request->user()->id,
            'amount' => $plan->price_egp * 100, 'currency' => 'EGP', 'provider' => 'wallet', 'status' => 'review',
            'payer' => $data['payer'],
            'receipt' => $request->file('receipt')->store('receipts', 'local'), // مش public
        ]);

        return redirect()->route('employer.billing')->with('ok', 'استلمنا إيصال التحويل. هنراجعه ونفعّل الباقة خلال ساعات، وهتلاقيها هنا أول ما تتفعّل.');
    }

    private function gulfOnline(): bool
    {
        return (bool) config('wazafna.payments.gulf_online');
    }

    /** العميل راجع من صفحة الدفع: بنسأل Moyasar بنفسنا عن الحالة */
    public function return(Request $request, Payment $payment, Settle $settle)
    {
        abort_unless($payment->company_id === $request->user()->company_id, 404);
        try {
            $payment = $settle($payment);
        } catch (\Throwable $e) {
            Log::error($e->getMessage(), ['payment' => $payment->id]);
        }

        return redirect()->route('employer.billing')->with(...match ($payment->status) {
            'paid' => ['ok', "اتفعّلت باقة {$payment->plan->name}. تقدر تنزّل وظايفك دلوقتي."],
            'initiated' => ['ok', 'لسه مستنيين تأكيد الدفع. هتتفعّل الباقة لوحدها أول ما يوصل، حدّث الصفحة بعد دقيقة.'],
            default => ['bad', 'الدفع ماتمش. ماتخصمش منك حاجة، تقدر تجرب تاني.'],
        });
    }
}
