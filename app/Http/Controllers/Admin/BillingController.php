<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Billing;
use App\Services\Payments\Settle;
use Illuminate\Http\Request;

/** المدفوعات والاشتراكات (للمدير) */
class BillingController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.billing.index', [
            'payments' => Payment::with(['company', 'plan'])->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
                ->latest()->paginate(30)->withQueryString(),
            'revenue' => [
                'month' => Payment::where('status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('amount') / 100,
                'total' => Payment::where('status', 'paid')->sum('amount') / 100,
            ],
            'active' => Subscription::with(['company', 'plan'])->where('status', 'active')->where('ends_at', '>', now())
                ->whereHas('plan', fn ($q) => $q->where('price', '>', 0))->orderBy('ends_at')->get(),
        ]);
    }

    /** يسأل Moyasar تاني عن دفعة متعلقة */
    public function refresh(Payment $payment, Settle $settle)
    {
        try {
            $settle($payment);
        } catch (\Throwable $e) {
            return back()->with('ok', 'Moyasar مارَدّش: '.$e->getMessage());
        }

        return back()->with('ok', 'حالة الدفعة دلوقتي: '.(Payment::STATUSES[$payment->fresh()->status] ?? $payment->status));
    }

    /** تفعيل باقة يدوي (تحويل بنكي مثلًا) */
    public function assign(Request $request, Company $company, Billing $billing)
    {
        $data = $request->validate(['plan_id' => 'required|exists:plans,id']);
        $plan = Plan::findOrFail($data['plan_id']);
        $billing->subscribe($company, $plan);

        return back()->with('ok', "اتفعّلت باقة {$plan->name} لـ {$company->name}.");
    }
}
