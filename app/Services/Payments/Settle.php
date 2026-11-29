<?php

namespace App\Services\Payments;

use App\Models\Payment;
use App\Services\Billing;
use Illuminate\Support\Facades\Log;

/** بيسأل Moyasar عن حالة الفاتورة ويحدّث الدفع. آمن لو اتنادى أكتر من مرة */
class Settle
{
    public function __construct(private Moyasar $moyasar, private Billing $billing) {}

    public function __invoke(Payment $payment): Payment
    {
        if ($payment->status === 'paid' || ! $payment->provider_id) {
            return $payment;
        }
        $inv = $this->moyasar->fetchInvoice($payment->provider_id);
        $status = $inv['status'] ?? null;

        if ($status === 'paid') {
            // لازم المبلغ والعملة يطابقوا اللي إحنا طلبناه
            if ((int) ($inv['amount'] ?? 0) !== (int) $payment->amount || strtoupper($inv['currency'] ?? '') !== $payment->currency) {
                Log::warning('Moyasar amount mismatch', ['payment' => $payment->id, 'invoice' => $inv['id'] ?? null]);
                $payment->update(['status' => 'failed', 'meta' => ['error' => 'amount_mismatch']]);

                return $payment->refresh();
            }
            $this->billing->markPaid($payment, ['invoice_status' => $status, 'payments' => collect($inv['payments'] ?? [])->map(fn ($p) => [
                'id' => $p['id'] ?? null, 'status' => $p['status'] ?? null, 'source' => $p['source']['type'] ?? ($p['source']['company'] ?? null),
            ])->all()]);
        } elseif (in_array($status, ['failed', 'expired', 'canceled', 'voided'], true)) {
            $payment->update(['status' => $status === 'failed' ? 'failed' : 'expired']);
        }

        return $payment->refresh();
    }
}
