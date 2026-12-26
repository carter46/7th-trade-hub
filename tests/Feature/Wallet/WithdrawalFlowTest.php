<?php

namespace Tests\Feature\Wallet;

use App\Models\User;
use App\Models\UserBankAccount;
use App\Modules\Wallet\Services\WalletProvisioningService;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WithdrawalFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_withdrawal_requests_are_rejected(): void
    {
        $user = User::factory()->kycApproved()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('password-123'),
        ]);
        $user->assignRole('user');
        app(WalletProvisioningService::class)->createWallet($user);
        $user->refresh();
        app(WalletService::class)->adminAdjust($user->wallet, 10000, 'Test credit', 1);

        $bank = UserBankAccount::create([
            'user_id' => $user->id,
            'bank_name' => 'GTBank',
            'bank_code' => '058',
            'account_number' => '0123456789',
            'verified_name' => 'Test User',
            'verified_at' => now(),
            'verified_by' => 'manual',
            'active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard.withdrawal.create'))
            ->assertRedirect(route('dashboard.withdrawal.index'));

        $this->actingAs($user)
            ->post(route('dashboard.withdrawal.otp'), [
                'password' => 'password-123',
                'amount' => 3000,
                'user_bank_account_id' => $bank->id,
            ])
            ->assertRedirect();

        $user->wallet->refresh();
        $this->assertEquals(0.0, (float) $user->wallet->locked_balance);
        $this->assertDatabaseMissing('withdrawals', ['user_id' => $user->id]);
    }
}
