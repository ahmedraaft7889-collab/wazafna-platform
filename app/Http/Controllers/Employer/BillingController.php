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
        ]);
    }

    public function checkout(Request $request, Plan $plan, Moyasar $moyasar)
    {
        abort_unless($plan->active && $plan->price > 0, 404);
        if (! $moyasar->configured()) {
            return back()->with('bad', 'الدفع أونلاين لسه مش متفعّل. كلّمنا على واتساب ونفعّلك الباقة يدوي.');
        }
        $company = $request->user()->company;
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
