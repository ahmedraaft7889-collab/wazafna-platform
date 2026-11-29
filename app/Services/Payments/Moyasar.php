<?php

namespace App\Services\Payments;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Moyasar (مدى، فيزا، ماستركارد، Apple Pay، STC Pay) عن طريق الفواتير:
 * بنعمل فاتورة ونودّي العميل لصفحة الدفع بتاعتهم، وبعدين بنتأكد من حالتها من الـ API بالمفتاح السري.
 * مابنصدقش أي بيانات جاية من المتصفح أو الإشعار من غير ما نسأل Moyasar بنفسنا.
 */
class Moyasar
{
    private const API = 'https://api.moyasar.com/v1';

    public function configured(): bool
    {
        return (string) config('services.moyasar.secret') !== '';
    }

    /** @return array{id:string,url:string,status:string} */
    public function createInvoice(Payment $payment, string $description): array
    {
        $res = $this->http()->post(self::API.'/invoices', [
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'description' => $description,
            'success_url' => route('employer.payments.return', $payment),
            'back_url' => route('employer.billing'),
            'callback_url' => route('webhooks.moyasar'),
            'expired_at' => now()->addDay()->toIso8601String(),
        ]);
        if (! $res->successful() || ! $res->json('id') || ! $res->json('url')) {
            throw new RuntimeException('Moyasar create invoice failed: HTTP '.$res->status().' '.$res->json('message'));
        }

        return ['id' => $res->json('id'), 'url' => $res->json('url'), 'status' => $res->json('status')];
    }

    /** @return array<string,mixed> */
    public function fetchInvoice(string $id): array
    {
        $res = $this->http()->get(self::API.'/invoices/'.rawurlencode($id));
        if (! $res->successful()) {
            throw new RuntimeException('Moyasar fetch invoice failed: HTTP '.$res->status());
        }

        return $res->json();
    }

    private function http()
    {
        return Http::withBasicAuth((string) config('services.moyasar.secret'), '')
            ->acceptJson()->asJson()->timeout(20)->retry(2, 500, throw: false);
    }
}
