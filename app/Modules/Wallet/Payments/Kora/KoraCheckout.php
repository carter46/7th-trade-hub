<?php

namespace App\Modules\Wallet\Payments\Kora;

use InvalidArgumentException;
use RuntimeException;

class KoraCheckout
{
    public function __construct(private KoraClient $client) {}

    public function isConfigured(): bool
    {
        return $this->client->isConfigured();
    }

    /**
     * @param  array{amount: string|float, paymentReference: string, customerName: string, customerEmail: string, redirectUrl: string, paymentDescription?: string}  $payload
     * @return array{checkoutUrl: string, transactionReference: string, paymentReference: string, amount: string}
     */
    public function initialize(array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new InvalidArgumentException('Kora Pay checkout is not available right now.');
        }

        $reference = (string) $payload['paymentReference'];
        if (strlen($reference) < 8) {
            throw new InvalidArgumentException('Payment reference is too short.');
        }

        $amount = number_format((float) $payload['amount'], 2, '.', '');
        $data = $this->client->initializeCharge([
            'amount' => str_contains($amount, '.') && ! str_ends_with($amount, '.00') ? (float) $amount : (int) $amount,
            'currency' => 'NGN',
            'reference' => $reference,
            'redirect_url' => $payload['redirectUrl'],
            'notification_url' => url('/webhooks/korapay'),
            'narration' => (string) ($payload['paymentDescription'] ?? 'Payment'),
            'channels' => ['card', 'bank_transfer', 'pay_with_bank'],
            'merchant_bears_cost' => true,
            'customer' => [
                'email' => $payload['customerEmail'],
                'name' => $payload['customerName'],
            ],
        ]);

        $checkoutUrl = (string) ($data['checkout_url'] ?? '');
        if (! KoraClient::checkoutUrlIsSafe($checkoutUrl)) {
            throw new RuntimeException('Kora Pay returned an unexpected checkout URL.');
        }

        if (isset($data['amount']) && bccomp((string) $data['amount'], $amount, 2) !== 0) {
            throw new RuntimeException('Kora Pay returned a different amount than requested.');
        }

        $returnedReference = (string) ($data['reference'] ?? $reference);
        if ($returnedReference !== '' && $returnedReference !== $reference && ! str_starts_with(strtoupper($returnedReference), 'KPY')) {
            throw new RuntimeException('Kora Pay returned a different payment reference.');
        }

        return [
            'checkoutUrl' => $checkoutUrl,
            'transactionReference' => $returnedReference !== '' ? $returnedReference : $reference,
            'paymentReference' => $reference,
            'amount' => $amount,
        ];
    }

    /**
     * @return array{reference: string, status: string, currency: string, amount: string, amount_paid: ?string, amount_accepted: ?string, raw: array<string, mixed>}
     */
    public function verify(string $reference): array
    {
        $data = $this->client->verifyCharge($reference);

        return [
            'reference' => (string) ($data['reference'] ?? ''),
            'status' => strtolower((string) ($data['status'] ?? '')),
            'currency' => strtoupper((string) ($data['currency'] ?? '')),
            'amount' => isset($data['amount']) ? (string) $data['amount'] : '',
            'amount_paid' => array_key_exists('amount_paid', $data) ? (string) $data['amount_paid'] : null,
            'amount_accepted' => array_key_exists('amount_accepted', $data) ? (string) $data['amount_accepted'] : null,
            'raw' => $data,
        ];
    }

    /**
     * @param  array{reference: string, status: string, currency: string, amount: string, amount_paid: ?string, amount_accepted: ?string}  $verified
     */
    public function matchesExpectedPayment(array $verified, string $expectedReference, string $expectedAmount): bool
    {
        if ($verified['status'] !== 'success' || $verified['currency'] !== 'NGN') {
            return false;
        }

        // Verify is queried with our reference. Kora may echo that reference or its own KPY id.
        $responseReference = $verified['reference'];
        if ($responseReference !== '' && $responseReference !== $expectedReference && ! str_starts_with(strtoupper($responseReference), 'KPY')) {
            return false;
        }

        if ($verified['amount'] === '' || bccomp($verified['amount'], $expectedAmount, 2) !== 0) {
            return false;
        }

        if ($verified['amount_accepted'] !== null && bccomp($verified['amount_accepted'], $expectedAmount, 2) !== 0) {
            return false;
        }

        if ($verified['amount_paid'] !== null && bccomp($verified['amount_paid'], $expectedAmount, 2) !== 0) {
            return false;
        }

        return true;
    }

    public function isOpenStatus(string $status): bool
    {
        return in_array(strtolower($status), ['pending', 'processing', 'ongoing'], true);
    }

    public function isFailedStatus(string $status): bool
    {
        return in_array(strtolower($status), ['failed', 'expired', 'cancelled', 'canceled'], true);
    }
}
