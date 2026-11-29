<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\Settle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Moyasar بيبعت POST هنا لما الفاتورة تتدفع. مابنصدقش الـ payload:
 * بناخد رقم الفاتورة بس، ونسأل الـ API بالمفتاح السري عن حالتها الحقيقية.
 */
class MoyasarController extends Controller
{
    public function __invoke(Request $request, Settle $settle)
    {
        $id = (string) ($request->input('id') ?? $request->input('data.id') ?? '');
        $payment = $id !== '' ? Payment::where('provider', 'moyasar')->where('provider_id', $id)->first() : null;
        if (! $payment) {
            return response()->noContent();
        }
        try {
            $settle($payment);
        } catch (\Throwable $e) {
            Log::error('Moyasar webhook: '.$e->getMessage(), ['payment' => $payment->id]);

            return response('retry later', 503);
        }

        return response()->noContent();
    }
}
