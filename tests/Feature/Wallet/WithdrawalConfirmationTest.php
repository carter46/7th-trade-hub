<?php

namespace Tests\Feature\Wallet;

use App\Models\User;
use App\Models\UserBankAccount;
use App\Modules\Wallet\Services\WalletProvisioningService;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WithdrawalConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_withdrawal_create_is_blocked(): void
    {
        $user = User::factory()->kycApproved()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('password-123'),
        ]);
        $user->assignRole('user');
        app(WalletProvisioningService::class)->createWallet($user);
        app(WalletService::class)->adminAdjust($user->fresh()->wallet, 5000, 'Test', 1);

        UserBankAccount::create([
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
            ->assertRedirect(route('dashboard.wallet'));

        foreach (['dashboard.withdrawal.index', 'dashboard.banks.index', 'dashboard.banks.replace'] as $route) {
            $this->actingAs($user)
                ->get(route($route))
                ->assertRedirect(route('dashboard.wallet'));
        }

        $this->actingAs($user)
            ->get(route('dashboard.wallet'))
            ->assertOk()
            ->assertSee('Deposit Money')
            ->assertDontSee('Withdraw to Bank')
            ->assertDontSee('My Bank');
    }
}
