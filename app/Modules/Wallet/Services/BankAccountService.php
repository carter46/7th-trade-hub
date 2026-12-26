<?php

namespace App\Modules\Wallet\Services;

use App\Models\User;
use App\Models\UserBankAccount;
use App\Models\Withdrawal;
use Illuminate\Validation\ValidationException;

class BankAccountService
{
    public function __construct(
        private SecurityVerificationService $security,
    ) {}

    public function hasOpenWithdrawal(User $user): bool
    {
        return Withdrawal::query()
            ->where('user_id', $user->id)
            ->where(function ($q) {
                $q->whereIn('status', Withdrawal::OPEN_STATUSES)
                    ->orWhereIn('internal_status', Withdrawal::OPEN_INTERNAL);
            })
            ->exists();
    }

    public function assertCanReplace(User $user): void
    {
        if ($this->hasOpenWithdrawal($user)) {
            throw ValidationException::withMessages([
                'bank' => __('You cannot replace your withdrawal bank while a withdrawal request is pending or being processed.'),
            ]);
        }
    }

    public function startReplace(User $user, string $password): void
    {
        throw ValidationException::withMessages([
            'bank' => __('Bank account changes are unavailable while withdrawals are disabled.'),
        ]);
    }

    public function verifyOtp(User $user, string $otp): void
    {
        $this->security->verify($user, SecurityVerificationService::PURPOSE_BANK_REPLACE, $otp);
    }

    /**
     * @return array{accountName: string, accountNumber: string, bankCode: string, bankName: string}
     */
    public function resolveNewBank(User $user, string $bankCode, string $bankName, string $accountNumber): array
    {
        throw ValidationException::withMessages([
            'bank' => __('Bank verification is unavailable while withdrawals are disabled.'),
        ]);
    }

    public function confirmReplace(
        User $user,
        string $bankCode,
        string $bankName,
        string $accountNumber,
        ?string $verifiedName = null,
        ?string $ip = null,
        ?string $userAgent = null,
    ): UserBankAccount {
        throw ValidationException::withMessages([
            'bank' => __('Bank verification is unavailable while withdrawals are disabled.'),
        ]);
    }
}
