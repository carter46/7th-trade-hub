<?php

namespace App\Modules\Wallet\Services;

use App\Models\PaymentTimelineEvent;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\WalletFunding;
use App\Modules\Wallet\Payments\Kora\KoraCheckout;
use App\Modules\Wallet\Payments\Kora\KoraClient;
use App\Services\Notifications\AdminPaymentAlertNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class DepositCheckoutService
{
    public function __construct(
        private KoraCheckout $kora,
        private WalletService $wallets,
        private AdminPaymentAlertNotifier $paymentAlerts,
    ) {}

    public function checkoutEnabled(): bool
    {
        return $this->kora->isConfigured();
    }

    public function assertDepositKyc(User $user): void
    {
        if (! SystemSetting::kycRequired()) {
            return;
        }

        $minLevel = SystemSetting::kycRequiredLevel('deposit', 1);
        if (! $user->hasApprovedKyc($minLevel)) {
            throw new InvalidArgumentException(
                'Complete KYC verification (level '.$minLevel.') before depositing.'
            );
        }
    }

    public function startCheckout(User $user, float $amount, string $redirectUrl): WalletFunding
    {
        if (! $user->wallet) {
            throw new InvalidArgumentException('Create a wallet first.');
        }

        $this->assertDepositKyc($user);

        if (! $this->checkoutEnabled()) {
            throw new InvalidArgumentException('Card/transfer checkout is not available right now.');
        }

        $depositMin = (float) SystemSetting::get('deposit_min_amount', 100);
        if ($amount < $depositMin) {
            throw new InvalidArgumentException('Amount is below the minimum deposit.');
        }

        $amountStr = number_format($amount, 2, '.', '');

        $funding = DB::transaction(function () use ($user, $amountStr) {
            $open = WalletFunding::query()
                ->where('user_id', $user->id)
                ->where('method', 'korapay_checkout')
                ->where('provider', 'korapay')
                ->whereIn('status', ['pending', 'processing'])
                ->where('amount', $amountStr)
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($open && filled($open->checkout_url) && ! $open->isCheckoutExpired()) {
                return $open;
            }

            if ($open && filled($open->provider_payment_reference)) {
                return $open;
            }

            $paymentReference = 'DEP-'.strtoupper((string) Str::ulid());

            $funding = WalletFunding::create([
                'user_id' => $user->id,
                'wallet_id' => $user->wallet->id,
                'method' => 'korapay_checkout',
                'amount' => $amountStr,
                'currency' => 'NGN',
                'status' => 'pending',
                'internal_status' => 'pending',
                'provider' => 'korapay',
                'provider_payment_reference' => $paymentReference,
                'reference' => $paymentReference,
            ]);

            PaymentTimelineEvent::record($funding, 'created', 'Created');

            return $funding;
        });

        if (in_array($funding->status, ['approved'], true) || $funding->internal_status === 'completed') {
            return $funding;
        }

        if (filled($funding->checkout_url) && ! $funding->isCheckoutExpired() && KoraClient::checkoutUrlIsSafe((string) $funding->checkout_url)) {
            return $funding;
        }

        if ($funding->isCheckoutExpired() && filled($funding->provider_payment_reference)) {
            try {
                $verified = $this->kora->verify((string) $funding->provider_payment_reference);
            } catch (\App\Modules\Wallet\Payments\Kora\KoraApiException $e) {
                if (! $e->notFound()) {
                    return $funding;
                }
                $verified = null;
            }

            if (is_array($verified) && $verified['status'] === 'success') {
                return $this->completeFromReturn((string) $funding->provider_payment_reference, (int) $user->id);
            }

            if (is_array($verified) && ! $this->kora->isFailedStatus($verified['status'])) {
                return $funding;
            }

            $nextReference = 'DEP-'.strtoupper((string) Str::ulid());
            $funding->update([
                'provider_payment_reference' => $nextReference,
                'reference' => $nextReference,
                'checkout_url' => null,
            ]);
            $funding->refresh();
        }

        $init = $this->kora->initialize([
            'amount' => $amountStr,
            'paymentReference' => (string) $funding->provider_payment_reference,
            'customerName' => $user->name,
            'customerEmail' => $user->email,
            'redirectUrl' => $redirectUrl,
            'paymentDescription' => 'Wallet funding '.$funding->reference,
        ]);

        $funding->update([
            'checkout_url' => $init['checkoutUrl'],
            'provider_transaction_reference' => $init['transactionReference'],
            'checkout_expires_at' => now()->addMinutes(40),
            'internal_status' => 'processing',
            'status' => 'processing',
            'provider_status' => 'pending',
        ]);

        PaymentTimelineEvent::record($funding, 'sent_to_provider', 'Sent to Kora Pay');

        return $funding->fresh();
    }

    public function completeFromReturn(string $paymentReference, ?int $userId = null): WalletFunding
    {
        $query = WalletFunding::query()->where('provider_payment_reference', $paymentReference);
        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $funding = $query->firstOrFail();

        if ($funding->provider !== 'korapay') {
            throw new InvalidArgumentException('This deposit cannot be verified with Kora Pay.');
        }

        if ($funding->status === 'approved' || $funding->internal_status === 'completed') {
            return $funding;
        }

        $verified = $this->kora->verify($paymentReference);
        $funding->update([
            'provider_status' => $verified['status'],
            'provider_transaction_reference' => $verified['reference'] ?: $funding->provider_transaction_reference,
        ]);

        if ($verified['status'] !== 'success') {
            return $funding->fresh();
        }

        if (! $this->kora->matchesExpectedPayment($verified, $paymentReference, (string) $funding->amount)) {
            $this->paymentAlerts->amountMismatch(
                'Kora Pay wallet funding '.$funding->reference,
                (string) $funding->amount,
                (string) ($verified['amount_paid'] ?? $verified['amount_accepted'] ?? $verified['amount']),
                ['funding_id' => $funding->id, 'reference' => $paymentReference],
            );

            throw new InvalidArgumentException('Paid amount does not match funding amount.');
        }

        PaymentTimelineEvent::record($funding, 'verified', 'Payment verified with Kora Pay');
        $this->wallets->creditFromFunding($funding);

        return $funding->fresh();
    }
}
