<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Support\Facades\DB;

/** الاشتراكات: تفعيل باقة، الباقة المجانية، وخصم الوظائف من الرصيد */
class Billing
{
    /** باقة جديدة تبدأ دلوقتي وتلغي اللي قبلها */
    public function subscribe(Company $company, Plan $plan, ?Payment $payment = null): Subscription
    {
        return DB::transaction(function () use ($company, $plan, $payment) {
            $company->subscriptions()->where('status', 'active')->update(['status' => 'replaced']);
            $sub = $company->subscriptions()->create([
                'plan_id' => $plan->id,
                'starts_at' => now(),
                'ends_at' => $plan->period === 'year' ? now()->addYear() : now()->addMonth(),
                'status' => 'active',
            ]);
            $payment?->update(['subscription_id' => $sub->id]);

            return $sub;
        });
    }

    /** أي شركة جديدة بتاخد الباقة المجانية، وبتتجدد لوحدها لما تخلص */
    public function current(Company $company): ?Subscription
    {
        $sub = $company->activeSubscription();
        if (! $sub && ($free = Plan::where('price', 0)->where('active', true)->orderBy('sort')->first())) {
            $sub = $this->subscribe($company, $free);
        }

        return $sub?->loadMissing('plan');
    }

    /** يخصم وظيفة (ومميزة لو طلبها وفاضل له) بشكل ذري. بيرجع هل اتخصمت مميزة */
    public function consume(Subscription $sub, bool $wantsFeatured): bool
    {
        return DB::transaction(function () use ($sub, $wantsFeatured) {
            $fresh = Subscription::with('plan')->lockForUpdate()->findOrFail($sub->id);
            abort_unless($fresh->canPostJob(), 403, 'خلص رصيد الوظائف في باقتك.');
            $featured = $wantsFeatured && $fresh->featuredLeft() > 0;
            $fresh->increment('jobs_used');
            if ($featured) {
                $fresh->increment('featured_used');
            }

            return $featured;
        });
    }

    /** الدفع اتأكد: فعّل الباقة مرة واحدة بس حتى لو الإشعار وصل مرتين */
    public function markPaid(Payment $payment, array $meta = []): void
    {
        DB::transaction(function () use ($payment, $meta) {
            $p = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($p->status === 'paid') {
                return;
            }
            $p->update(['status' => 'paid', 'paid_at' => now(), 'meta' => array_merge($p->meta ?? [], $meta)]);
            $this->subscribe($p->company, $p->plan, $p);
        });
    }
}
