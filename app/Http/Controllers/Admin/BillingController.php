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
                'month_sar' => Payment::where('status', 'paid')->where('currency', 'SAR')->where('paid_at', '>=', now()->startOfMonth())->sum('amount') / 100,
                'month_egp' => Payment::where('status', 'paid')->where('currency', 'EGP')->where('paid_at', '>=', now()->startOfMonth())->sum('amount') / 100,
            ],
            'review' => Payment::with(['company', 'plan', 'user'])->where('status', 'review')->oldest()->get(),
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

    /** صورة إيصال المحفظة (مش متاحة للعامة) */
    public function receipt(Payment $payment)
    {
        abort_unless($payment->receipt && \Illuminate\Support\Facades\Storage::disk('local')->exists($payment->receipt), 404);

        return \Illuminate\Support\Facades\Storage::disk('local')->response($payment->receipt, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'",
        ]);
    }

    /** موافقة أو رفض تحويل المحفظة */
    public function review(Request $request, Payment $payment, Billing $billing)
    {
        abort_unless($payment->status === 'review', 404);
        $data = $request->validate(['decision' => 'required|in:approve,reject', 'note' => 'nullable|string|max:500']);
        $payment->update(['reviewed_by' => $request->user()->id, 'note' => $data['note'] ?? null]);
        if ($data['decision'] === 'approve') {
            $billing->markPaid($payment);

            return back()->with('ok', "اتفعّلت باقة {$payment->plan->name} لـ {$payment->company->name}.");
        }
        $payment->update(['status' => 'failed']);

        return back()->with('ok', 'اترفض التحويل.');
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
