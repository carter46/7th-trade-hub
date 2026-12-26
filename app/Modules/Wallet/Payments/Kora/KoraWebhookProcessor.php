<?php

namespace App\Modules\Wallet\Payments\Kora;

use App\Jobs\ProcessKoraWebhook;
use App\Models\Order;
use App\Models\PaymentWebhook;
use App\Models\WalletFunding;
use App\Modules\Catalog\Services\PlatformCheckoutService;
use App\Modules\Wallet\Services\DepositCheckoutService;
use App\Services\Notifications\AdminPaymentAlertNotifier;
use Illuminate\Support\Facades\Log;

class KoraWebhookProcessor
{
    public function __construct(
        private KoraClient $client,
        private PlatformCheckoutService $checkout,
        private DepositCheckoutService $deposits,
        private AdminPaymentAlertNotifier $paymentAlerts,
    ) {}

    public function receive(string $rawBody, ?string $signature, ?string $ip): PaymentWebhook
    {
        $payload = json_decode($rawBody, true);
        $payload = is_array($payload) ? $payload : [];
        $event = (string) ($payload['event'] ?? 'unknown');
        $reference = (string) (data_get($payload, 'data.reference') ?: data_get($payload, 'data.payment_reference', ''));
        $signatureValid = $this->client->signatureIsValid($rawBody, $signature);
        $idempotency = $signatureValid
            ? $event.':'.($reference !== '' ? $reference : md5($rawBody))
            : 'invalid:'.hash('sha256', $rawBody.'|'.(string) $signature);

        $existing = PaymentWebhook::query()
            ->where('provider', 'korapay')
            ->where('idempotency_key', $idempotency)
            ->first();

        if ($existing) {
            $this->redispatchIfUnfinished($existing);

            return $existing;
        }

        try {
            $webhook = PaymentWebhook::create([
            'provider' => 'korapay',
            'event' => $event,
            'payload' => $payload,
            'headers' => [
                'ip' => $ip,
                'signature_present' => filled($signature),
            ],
            'signature_valid' => $signatureValid,
            'idempotency_key' => $idempotency,
            'status' => 'received',
            'received_at' => now(),
            ]);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            $existing = PaymentWebhook::query()
                ->where('provider', 'korapay')
                ->where('idempotency_key', $idempotency)
                ->first();

            if ($existing) {
                $this->redispatchIfUnfinished($existing);

                return $existing;
            }

            throw $e;
        }

        if (! $signatureValid) {
            $webhook->update([
                'status' => 'ignored',
                'error' => 'Invalid Kora Pay signature',
                'processed_at' => now(),
            ]);

            return $webhook;
        }

        ProcessKoraWebhook::dispatch($webhook->id);

        return $webhook;
    }

    public function process(PaymentWebhook $webhook): void
    {
        if (in_array($webhook->status, ['processed', 'ignored'], true)) {
            return;
        }

        try {
            $event = (string) $webhook->event;
            $reference = (string) (data_get($webhook->payload, 'data.reference') ?: data_get($webhook->payload, 'data.payment_reference', ''));

            if ($event !== 'charge.success' || $reference === '') {
                $webhook->update([
                    'status' => 'ignored',
                    'processed_at' => now(),
                ]);

                return;
            }

            $funding = WalletFunding::query()
                ->where('provider_payment_reference', $reference)
                ->where('provider', 'korapay')
                ->first();

            if ($funding) {
                try {
                    $completed = $this->deposits->completeFromReturn($reference);
                } catch (\InvalidArgumentException $e) {
                    $webhook->update([
                        'status' => 'ignored',
                        'error' => mb_substr($e->getMessage(), 0, 2000),
                        'processed_at' => now(),
                    ]);

                    return;
                }
                if ($completed->status !== 'approved' && $completed->internal_status !== 'completed') {
                    $webhook->update([
                        'status' => 'failed',
                        'error' => 'Kora Pay funding was not credited after verification.',
                    ]);

                    return;
                }
                $webhook->update(['status' => 'processed', 'processed_at' => now(), 'error' => null]);

                return;
            }

            $order = Order::query()
                ->where('provider_payment_reference', $reference)
                ->where('source', 'platform')
                ->where('payment_method', 'gateway')
                ->where('payment_provider', 'korapay')
                ->first();

            if ($order) {
                $settled = $this->checkout->settleGatewayOrder($order);
                if ($settled->status !== 'paid') {
                    $webhook->update([
                        'status' => 'failed',
                        'error' => 'Kora Pay order was not credited after verification.',
                    ]);

                    return;
                }
                $webhook->update(['status' => 'processed', 'processed_at' => now(), 'error' => null]);

                return;
            }

            $this->paymentAlerts->gatewayUnmatched($reference, ['webhook_id' => $webhook->id]);
            $webhook->update([
                'status' => 'ignored',
                'error' => 'No Kora Pay order or funding matched this reference.',
                'processed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $webhook->update([
                'status' => 'failed',
                'error' => mb_substr($e->getMessage(), 0, 2000),
            ]);
            Log::error('Kora Pay webhook processing failed', [
                'webhook_id' => $webhook->id,
                'message' => $e->getMessage(),
            ]);

            throw $e;
        }
    }

    private function redispatchIfUnfinished(PaymentWebhook $webhook): void
    {
        if (! $webhook->signature_valid) {
            return;
        }

        if (in_array($webhook->status, ['received', 'failed'], true)) {
            ProcessKoraWebhook::dispatch($webhook->id);
        }
    }
}
