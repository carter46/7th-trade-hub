<?php

namespace Tests\Feature\Payments;

use App\Enums\PlatformProductStatus;
use App\Enums\PlatformProductType;
use App\Enums\TransactionType;
use App\Models\IntegrationProvider;
use App\Models\Order;
use App\Models\PaymentWebhook;
use App\Models\PlatformProduct;
use App\Models\PlatformProductVariant;
use App\Models\ProductType;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserBankAccount;
use App\Models\Wallet;
use App\Models\WalletFunding;
use App\Modules\Wallet\Services\WalletProvisioningService;
use App\Modules\Wallet\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class KoraPayCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function enableKora(bool $enabled = true): void
    {
        $row = IntegrationProvider::forProvider(IntegrationProvider::KORAPAY);
        $row->enabled = $enabled;
        $row->mergeCredentials(['secret_key' => 'sk_test_example']);
        $row->status = $enabled ? 'connected' : 'idle';
        $row->save();
    }

    private function seedProduct(): PlatformProduct
    {
        Artisan::call('catalog:backfill-hierarchy');
        $service = ProductType::query()->where('slug', 'email')->firstOrFail();

        $product = $this->forceCreatePlatformProduct([
            'title' => 'Kora Hosting',
            'slug' => 'kora-hosting-'.Str::lower(Str::random(4)),
            'product_type' => PlatformProductType::Email,
            'product_type_id' => $service->id,
            'status' => PlatformProductStatus::Published,
            'base_price' => 2500,
            'sort_order' => 1,
            'provider' => 'manual',
            'fulfillment_mode' => 'manual',
        ]);

        PlatformProductVariant::query()->create([
            'platform_product_id' => $product->id,
            'name' => 'Monthly',
            'label' => 'Monthly',
            'sku' => $product->slug.'-m',
            'duration_months' => 1,
            'price' => 2500,
            'sort_order' => 0,
            'is_default' => true,
            'is_active' => true,
        ]);

        return $product->fresh('activeVariants');
    }

    private function buyer(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('user');
        Wallet::factory()->create([
            'user_id' => $user->id,
            'balance' => 0,
            'locked_balance' => 0,
        ]);

        return $user;
    }

    /** @var array<string, mixed>|null */
    private ?array $koraVerify = null;

    private ?string $koraCheckoutUrl = null;

    private function fakeKora(?array $verify = null, ?string $checkoutUrl = null): void
    {
        $this->koraVerify = $verify;
        $this->koraCheckoutUrl = $checkoutUrl;

        Http::fake(function ($request) {
            $verify = $this->koraVerify;
            $checkoutUrl = $this->koraCheckoutUrl;
            if (str_contains($request->url(), '/charges/initialize')) {
                $reference = (string) $request['reference'];

                return Http::response([
                    'status' => true,
                    'data' => [
                        'reference' => $reference,
                        'checkout_url' => $checkoutUrl ?? 'https://checkout.korapay.com/'.$reference.'/pay',
                        'amount' => $request['amount'],
                    ],
                ], 200);
            }

            $reference = basename(parse_url($request->url(), PHP_URL_PATH) ?: '');

            return Http::response([
                'status' => true,
                'data' => $verify ?? [
                    'reference' => $reference,
                    'status' => 'success',
                    'amount' => '2500.00',
                    'amount_paid' => '2500.00',
                    'currency' => 'NGN',
                ],
            ], 200);
        });
    }

    public function test_kora_checkout_and_funding_appear_only_when_enabled(): void
    {
        $product = $this->seedProduct();
        $user = $this->buyer();
        $this->enableKora(false);

        $html = $this->actingAs($user)
            ->get(route('dashboard.services.checkout', $product->slug))
            ->assertOk()
            ->getContent();
        $this->assertStringNotContainsString('Pay with Kora Pay', $html);

        $funded = User::factory()->kycApproved()->create(['email_verified_at' => now()]);
        $funded->assignRole('user');
        app(WalletProvisioningService::class)->createWallet($funded);

        $this->actingAs($funded)
            ->get(route('dashboard.deposit.create-checkout'))
            ->assertOk()
            ->assertDontSee('Pay with Kora Pay', false);

        $this->enableKora(true);

        $this->actingAs($user)
            ->get(route('dashboard.services.checkout', $product->slug))
            ->assertOk()
            ->assertSee('Pay with Kora Pay', false);

        $this->actingAs($funded)
            ->get(route('dashboard.deposit.create-checkout'))
            ->assertOk()
            ->assertSee('Pay with Kora Pay', false);
    }

    public function test_checkout_redirects_only_to_kora_checkout_host(): void
    {
        $this->enableKora();
        $product = $this->seedProduct();
        $user = $this->buyer();
        $this->fakeKora(checkoutUrl: 'https://evil.example/pay');

        $this->actingAs($user)
            ->from(route('dashboard.services.checkout', $product->slug))
            ->post(route('dashboard.services.purchase', $product->slug), [
                'variant_id' => $product->activeVariants->first()->id,
                'quantity' => 1,
                'payment_method' => 'gateway',
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertRedirect(route('dashboard.services.checkout', $product->slug));

        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'payment_provider' => 'korapay',
            'status' => 'pending',
        ]);
    }

    public function test_successful_initialize_redirects_to_kora(): void
    {
        $this->enableKora();
        $product = $this->seedProduct();
        $user = $this->buyer();
        $this->fakeKora();

        $response = $this->actingAs($user)
            ->post(route('dashboard.services.purchase', $product->slug), [
                'variant_id' => $product->activeVariants->first()->id,
                'quantity' => 1,
                'payment_method' => 'gateway',
                'idempotency_key' => (string) Str::uuid(),
            ]);

        $order = Order::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($order);
        $response->assertRedirect($order->checkout_url);
        $this->assertTrue(str_starts_with((string) $order->checkout_url, 'https://checkout.korapay.com/'));
        $this->assertSame('korapay', $order->payment_provider);
        $this->assertSame('processing', $order->status);
    }

    public function test_callback_fulfills_only_when_verified_amount_matches(): void
    {
        $this->enableKora();
        $product = $this->seedProduct();
        $user = $this->buyer();
        $order = $this->processingOrder($user, $product, 'PLT-PAY-MATCH0001', '2500.00');
        $this->fakeKora([
            'reference' => 'PLT-PAY-MATCH0001',
            'status' => 'success',
            'amount' => '2500.00',
            'amount_paid' => '2500.00',
            'currency' => 'NGN',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard.services.payment-callback', [
                'slug' => $product->slug,
                'reference' => 'PLT-PAY-MATCH0001',
            ]))
            ->assertRedirect();

        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_amount_mismatch_does_not_fulfill_order(): void
    {
        $this->enableKora();
        $product = $this->seedProduct();
        $user = $this->buyer();
        $order = $this->processingOrder($user, $product, 'PLT-PAY-MISMATCH1', '2500.00');
        $this->fakeKora([
            'reference' => 'PLT-PAY-MISMATCH1',
            'status' => 'success',
            'amount' => '2500.00',
            'amount_paid' => '1000.00',
            'currency' => 'NGN',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard.services.payment-callback', [
                'slug' => $product->slug,
                'reference' => 'PLT-PAY-MISMATCH1',
            ]))
            ->assertRedirect();

        $this->assertSame('processing', $order->fresh()->status);
    }

    public function test_webhook_rejects_bad_signature_and_duplicate_success_credits_once(): void
    {
        $this->enableKora();
        $product = $this->seedProduct();
        $user = $this->buyer();
        $order = $this->processingOrder($user, $product, 'PLT-PAY-WEBHOOK01', '2500.00');

        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'PLT-PAY-WEBHOOK01',
                'currency' => 'NGN',
                'amount' => 2500,
                'status' => 'success',
            ],
        ];
        $raw = json_encode($payload, JSON_UNESCAPED_SLASHES);

        $this->call('POST', '/webhooks/korapay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KORAPAY_SIGNATURE' => 'bad-signature',
        ], $raw)->assertOk();

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame('ignored', PaymentWebhook::query()->where('provider', 'korapay')->value('status'));

        $this->fakeKora([
            'reference' => 'PLT-PAY-WEBHOOK01',
            'status' => 'success',
            'amount' => '2500.00',
            'amount_paid' => '2500.00',
            'currency' => 'NGN',
        ]);

        $previous = ini_get('serialize_precision');
        ini_set('serialize_precision', '-1');
        $signature = hash_hmac('sha256', json_encode($payload['data']), 'sk_test_example');
        if (is_string($previous)) {
            ini_set('serialize_precision', $previous);
        }

        $this->call('POST', '/webhooks/korapay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KORAPAY_SIGNATURE' => $signature,
        ], $raw)->assertOk();

        $this->assertSame('paid', $order->fresh()->status);

        $this->call('POST', '/webhooks/korapay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KORAPAY_SIGNATURE' => $signature,
        ], $raw)->assertOk();

        $this->assertSame(1, PaymentWebhook::query()->where('provider', 'korapay')->where('status', 'processed')->count());
        $this->assertSame(1, app(WalletService::class)->getPlatformWallet()->transactions()->where('order_id', $order->id)->where('type', TransactionType::Purchase->value)->count());
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_callback_then_webhook_does_not_credit_order_twice(): void
    {
        $this->enableKora();
        $product = $this->seedProduct();
        $user = $this->buyer();
        $order = $this->processingOrder($user, $product, 'PLT-PAY-DOUBLE001', '2500.00');
        $this->fakeKora([
            'reference' => 'PLT-PAY-DOUBLE001',
            'status' => 'success',
            'amount' => '2500.00',
            'amount_paid' => '2500.00',
            'currency' => 'NGN',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard.services.payment-callback', [
                'slug' => $product->slug,
                'reference' => 'PLT-PAY-DOUBLE001',
            ]))
            ->assertRedirect();

        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'PLT-PAY-DOUBLE001',
                'currency' => 'NGN',
                'amount' => 2500,
                'status' => 'success',
            ],
        ];
        $raw = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $signature = hash_hmac('sha256', json_encode($payload['data']), 'sk_test_example');

        $this->call('POST', '/webhooks/korapay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KORAPAY_SIGNATURE' => $signature,
        ], $raw)->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame(1, app(WalletService::class)->getPlatformWallet()->transactions()->where('order_id', $order->id)->count());
    }

    public function test_wallet_funding_credits_after_verified_callback(): void
    {
        $this->enableKora();
        $user = User::factory()->kycApproved()->create(['email_verified_at' => now()]);
        $user->assignRole('user');
        $wallet = app(WalletProvisioningService::class)->createWallet($user);

        $funding = WalletFunding::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'method' => 'korapay_checkout',
            'amount' => 1500,
            'currency' => 'NGN',
            'status' => 'processing',
            'internal_status' => 'processing',
            'provider' => 'korapay',
            'provider_payment_reference' => 'DEP-KORATEST0001',
            'reference' => 'DEP-KORATEST0001',
        ]);

        $this->fakeKora([
            'reference' => 'DEP-KORATEST0001',
            'status' => 'success',
            'amount' => '1500.00',
            'amount_paid' => '1500.00',
            'currency' => 'NGN',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard.deposit.callback', ['reference' => 'DEP-KORATEST0001']))
            ->assertRedirect();

        $this->assertSame('approved', $funding->fresh()->status);
        $this->assertEquals(1500.0, (float) $wallet->fresh()->balance);

        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'DEP-KORATEST0001',
                'currency' => 'NGN',
                'amount' => 1500,
                'status' => 'success',
            ],
        ];
        $raw = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $signature = hash_hmac('sha256', json_encode($payload['data']), 'sk_test_example');

        $this->call('POST', '/webhooks/korapay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KORAPAY_SIGNATURE' => $signature,
        ], $raw)->assertOk();

        $this->assertEquals(1500.0, (float) $wallet->fresh()->balance);
        $this->assertSame(1, $wallet->transactions()->where('type', TransactionType::Funding->value)->count());
    }

    public function test_wallet_funding_amount_mismatch_does_not_credit(): void
    {
        $this->enableKora();
        $user = User::factory()->kycApproved()->create(['email_verified_at' => now()]);
        $user->assignRole('user');
        $wallet = app(WalletProvisioningService::class)->createWallet($user);

        $funding = WalletFunding::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'method' => 'korapay_checkout',
            'amount' => 1500,
            'currency' => 'NGN',
            'status' => 'processing',
            'internal_status' => 'processing',
            'provider' => 'korapay',
            'provider_payment_reference' => 'DEP-KORAMISMATCH1',
            'reference' => 'DEP-KORAMISMATCH1',
        ]);

        $this->fakeKora([
            'reference' => 'DEP-KORAMISMATCH1',
            'status' => 'success',
            'amount' => '1500.00',
            'amount_paid' => '500.00',
            'currency' => 'NGN',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard.deposit.callback', ['reference' => 'DEP-KORAMISMATCH1']))
            ->assertRedirect();

        $this->assertSame('processing', $funding->fresh()->status);
        $this->assertEquals(0.0, (float) $wallet->fresh()->balance);
    }

    public function test_expired_open_charge_does_not_rotate_reference(): void
    {
        $this->enableKora();
        $product = $this->seedProduct();
        $user = $this->buyer();
        $order = $this->processingOrder($user, $product, 'PLT-PAY-OPEN00001', '2500.00');
        $order->update([
            'checkout_url' => 'https://checkout.korapay.com/PLT-PAY-OPEN00001/pay',
            'checkout_expires_at' => now()->subMinute(),
            'idempotency_key' => (string) Str::uuid(),
        ]);

        $this->fakeKora([
            'reference' => 'PLT-PAY-OPEN00001',
            'status' => 'pending',
            'amount' => '2500.00',
            'currency' => 'NGN',
        ]);

        $this->actingAs($user)
            ->post(route('dashboard.services.purchase', $product->slug), [
                'variant_id' => $product->activeVariants->first()->id,
                'quantity' => 1,
                'payment_method' => 'gateway',
                'idempotency_key' => $order->idempotency_key,
            ])
            ->assertRedirect('https://checkout.korapay.com/PLT-PAY-OPEN00001/pay');

        $this->assertSame('PLT-PAY-OPEN00001', $order->fresh()->provider_payment_reference);
    }

    public function test_manual_bank_transfer_checkout_still_works(): void
    {
        SystemSetting::set('manual_bank_transfer_enabled', true);
        SystemSetting::set('manual_bank_transfer_bank_name', 'Test Bank');
        SystemSetting::set('manual_bank_transfer_account_number', '0123456789');
        SystemSetting::set('manual_bank_transfer_account_name', '7th Trade Hub');

        $product = $this->seedProduct();
        $user = $this->buyer();

        $this->actingAs($user)
            ->post(route('dashboard.services.purchase', $product->slug), [
                'variant_id' => $product->activeVariants->first()->id,
                'quantity' => 1,
                'payment_method' => Order::PAYMENT_MANUAL_BANK_TRANSFER,
                'idempotency_key' => (string) Str::uuid(),
            ])
            ->assertRedirect();

        $order = Order::query()->where('user_id', $user->id)->first();
        $this->assertNotNull($order);
        $this->assertSame(Order::PAYMENT_MANUAL_BANK_TRANSFER, $order->payment_method);
        $this->assertSame('pending', $order->status);
    }

    public function test_bank_replace_and_new_withdrawals_are_rejected(): void
    {
        $user = User::factory()->kycApproved()->create(['email_verified_at' => now()]);
        $user->assignRole('user');
        app(WalletProvisioningService::class)->createWallet($user);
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
            ->get(route('dashboard.banks.replace'))
            ->assertRedirect(route('dashboard.banks.index'));

        $this->actingAs($user)
            ->post(route('dashboard.banks.replace.confirm'), [
                'bank_code' => '058',
                'bank_name' => 'GTBank',
                'account_number' => '0123456789',
            ])
            ->assertRedirect(route('dashboard.banks.index'));

        $this->actingAs($user)
            ->get(route('dashboard.withdrawal.create'))
            ->assertRedirect(route('dashboard.withdrawal.index'));
    }

    public function test_monnify_routes_are_gone(): void
    {
        $this->post('/webhooks/monnify')->assertNotFound();
        $this->get('/dashboard/deposit/reserved')->assertRedirect();
    }

    public function test_admin_approve_does_not_credit_unverified_kora_funding(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');
        $user = User::factory()->kycApproved()->create(['email_verified_at' => now()]);
        $user->assignRole('user');
        $wallet = app(WalletProvisioningService::class)->createWallet($user);

        $funding = WalletFunding::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'method' => 'korapay_checkout',
            'amount' => 1500,
            'currency' => 'NGN',
            'status' => 'pending',
            'internal_status' => 'pending',
            'provider' => 'korapay',
            'provider_payment_reference' => 'DEP-KORAAPPROVE01',
            'reference' => 'DEP-KORAAPPROVE01',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.fundings.approve', $funding))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('pending', $funding->fresh()->status);
        $this->assertEquals(0.0, (float) $wallet->fresh()->balance);
    }

    public function test_failed_webhook_is_retried_and_credits_once(): void
    {
        $this->enableKora();
        $product = $this->seedProduct();
        $user = $this->buyer();
        $order = $this->processingOrder($user, $product, 'PLT-PAY-RETRY0001', '2500.00');

        $payload = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'PLT-PAY-RETRY0001',
                'currency' => 'NGN',
                'amount' => 2500,
                'status' => 'success',
            ],
        ];
        $raw = json_encode($payload);
        $signature = hash_hmac('sha256', json_encode($payload['data']), 'sk_test_example');

        $this->fakeKora([
            'reference' => 'PLT-PAY-RETRY0001',
            'status' => 'pending',
            'amount' => '2500.00',
            'currency' => 'NGN',
        ]);

        $this->call('POST', '/webhooks/korapay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KORAPAY_SIGNATURE' => $signature,
        ], $raw)->assertOk();

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame('failed', PaymentWebhook::query()->where('provider', 'korapay')->value('status'));

        $this->fakeKora([
            'reference' => 'PLT-PAY-RETRY0001',
            'status' => 'success',
            'amount' => '2500.00',
            'amount_paid' => '2500.00',
            'currency' => 'NGN',
        ]);

        $this->call('POST', '/webhooks/korapay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_KORAPAY_SIGNATURE' => $signature,
        ], $raw)->assertOk();

        $this->assertSame('paid', $order->fresh()->status);
        $this->assertSame('processed', PaymentWebhook::query()->where('provider', 'korapay')->value('status'));
    }

    public function test_expired_previous_gateway_order_is_not_reopened_on_kora(): void
    {
        $this->enableKora();
        $product = $this->seedProduct();
        $user = $this->buyer();
        $idempotency = (string) Str::uuid();

        $order = $this->processingOrder($user, $product, 'MNFY-OLDORDER0001', '2500.00');
        $order->update([
            'payment_provider' => 'monnify',
            'checkout_url' => 'https://checkout.monnify.com/pay/old',
            'checkout_expires_at' => now()->subMinute(),
            'idempotency_key' => $idempotency,
        ]);

        $this->fakeKora();

        $this->actingAs($user)
            ->from(route('dashboard.services.checkout', $product->slug))
            ->post(route('dashboard.services.purchase', $product->slug), [
                'variant_id' => $product->activeVariants->first()->id,
                'quantity' => 1,
                'payment_method' => 'gateway',
                'idempotency_key' => $idempotency,
            ])
            ->assertRedirect(route('dashboard.services.checkout', $product->slug))
            ->assertSessionHas('error');

        $order->refresh();
        $this->assertSame('monnify', $order->payment_provider);
        $this->assertSame('MNFY-OLDORDER0001', $order->provider_payment_reference);
        $this->assertSame('processing', $order->status);
        Http::assertNothingSent();
    }

    public function test_restarting_verified_wallet_funding_does_not_reopen_checkout(): void
    {
        $this->enableKora();
        $user = User::factory()->kycApproved()->create(['email_verified_at' => now()]);
        $user->assignRole('user');
        $wallet = app(WalletProvisioningService::class)->createWallet($user);

        $funding = WalletFunding::create([
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'method' => 'korapay_checkout',
            'amount' => 1500,
            'currency' => 'NGN',
            'status' => 'processing',
            'internal_status' => 'processing',
            'provider' => 'korapay',
            'provider_payment_reference' => 'DEP-KORARESTART01',
            'reference' => 'DEP-KORARESTART01',
            'checkout_url' => 'https://checkout.korapay.com/DEP-KORARESTART01/pay',
            'checkout_expires_at' => now()->subMinute(),
        ]);

        $this->fakeKora([
            'reference' => 'KPY-PAY-RESTART01',
            'status' => 'success',
            'amount' => '1500.00',
            'amount_paid' => '1500.00',
            'currency' => 'NGN',
        ]);

        $this->actingAs($user)
            ->post(route('dashboard.deposit.store-checkout'), ['amount' => 1500])
            ->assertRedirect(route('dashboard.deposit.show', $funding));

        $this->assertSame('approved', $funding->fresh()->status);
        $this->assertEquals(1500.0, (float) $wallet->fresh()->balance);
    }

    public function test_admin_can_save_kora_settings_without_clearing_blank_secret(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');
        $this->enableKora(true);

        $this->actingAs($admin)
            ->post(route('admin.settings.korapay'), [
                'korapay_enabled' => '1',
                'korapay_secret_key' => '',
                'korapay_public_key' => '',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $row = IntegrationProvider::forProvider(IntegrationProvider::KORAPAY);
        $this->assertTrue($row->enabled);
        $this->assertSame('sk_test_example', $row->credential('secret_key'));
    }

    private function processingOrder(User $user, PlatformProduct $product, string $reference, string $amount): Order
    {
        $order = Order::create([
            'source' => 'platform',
            'user_id' => $user->id,
            'reference' => 'PLT-'.strtoupper(Str::random(8)),
            'amount' => $amount,
            'total_amount' => $amount,
            'status' => 'processing',
            'payment_method' => 'gateway',
            'payment_provider' => 'korapay',
            'provider_payment_reference' => $reference,
            'checkout_url' => 'https://checkout.korapay.com/'.$reference.'/pay',
            'checkout_expires_at' => now()->addMinutes(30),
        ]);

        $order->items()->create([
            'item_type' => 'platform_product',
            'item_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $amount,
            'line_total' => $amount,
            'platform_product_variant_id' => $product->activeVariants->first()->id,
        ]);

        return $order;
    }
}
