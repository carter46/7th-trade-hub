<?php

namespace Tests\Feature\Admin;

use App\Enums\PlatformProductStatus;
use App\Enums\PlatformProductType;
use App\Enums\UserToolStatus;
use App\Models\AuditLog;
use App\Models\DomainConnection;
use App\Models\DomainRegistration;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PlatformProduct;
use App\Models\PlatformProductVariant;
use App\Models\SiteLaunchToken;
use App\Models\User;
use App\Models\UserTool;
use App\Models\UserToolIntegration;
use App\Services\SiteIntegrations\OwnedAdminCredentialSyncService;
use App\Services\SiteIntegrations\ProtocolV1Signer;
use App\Services\SiteIntegrations\UserToolTransferService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserToolTransferTest extends TestCase
{
    use RefreshDatabase;

    private const PROTECTED_TOOL_FIELDS = [
        'public_id', 'site_url', 'admin_login_url', 'admin_email', 'admin_password', 'has_admin_auth',
        'livechat_name', 'livechat_url', 'livechat_email', 'livechat_password',
        'status', 'expires_at', 'duration_months', 'purchased_at', 'configured_at',
        'order_id', 'order_item_id', 'platform_product_id', 'platform_product_variant_id',
    ];

    private const INTEGRATION_FIELDS = [
        'integration_id', 'client_id', 'client_secret', 'webhook_secret', 'capabilities',
        'connection_status', 'last_checked_at', 'meta', 'updated_at',
    ];

    private function member(string $email): User
    {
        $user = User::factory()->create(['email' => $email, 'email_verified_at' => now()]);
        $user->assignRole('user');

        return $user;
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');
        $admin->givePermissionTo('users.manage');

        return $admin;
    }

    private function websiteProduct(): PlatformProduct
    {
        \Illuminate\Support\Facades\Artisan::call('catalog:backfill-hierarchy');

        $service = \App\Models\ProductType::query()->where('slug', 'website_package')->first();

        $product = $this->forceCreatePlatformProduct([
            'title' => 'Online Banking website',
            'slug' => 'online-banking-transfer-'.Str::lower(Str::random(4)),
            'product_type' => PlatformProductType::WebsitePackage,
            'product_type_id' => $service?->id,
            'status' => PlatformProductStatus::Published,
            'base_price' => 10000,
            'sort_order' => 1,
            'provider' => 'manual',
            'fulfillment_mode' => 'manual',
        ]);

        PlatformProductVariant::query()->create([
            'platform_product_id' => $product->id,
            'name' => '3 Months',
            'label' => '3 Months',
            'sku' => $product->slug.'-3m',
            'duration_months' => 3,
            'price' => 27000,
            'sort_order' => 0,
            'is_default' => true,
            'is_active' => true,
        ]);

        return $product->fresh('activeVariants');
    }

    /**
     * @return array{tool: UserTool, integration: UserToolIntegration, order: Order, item: OrderItem, client_secret: string, webhook_secret: string}
     */
    private function ownedTool(User $owner, PlatformProduct $product, string $fqdn = 'bank-site.com', string $mode = 'connect'): array
    {
        $order = Order::query()->create([
            'source' => 'platform',
            'user_id' => $owner->id,
            'reference' => 'PLT-'.Str::upper(Str::random(6)),
            'amount' => 27000,
            'total_amount' => 27000,
            'status' => 'paid',
            'payment_method' => 'wallet',
        ]);

        $item = OrderItem::query()->create([
            'order_id' => $order->id,
            'item_type' => 'platform_product',
            'item_id' => $product->id,
            'variant_id' => $product->activeVariants->first()->id,
            'quantity' => 1,
            'unit_price' => 27000,
            'line_total' => 27000,
            'options' => ['domain_mode' => $mode, 'domain_fqdn' => $fqdn, 'product_title' => $product->title],
        ]);

        $tool = UserTool::query()->create([
            'user_id' => $owner->id,
            'order_id' => $order->id,
            'order_item_id' => $item->id,
            'platform_product_id' => $product->id,
            'platform_product_variant_id' => $product->activeVariants->first()->id,
            'instance_sequence' => 1,
            'display_name' => $product->title,
            'status' => UserToolStatus::Active,
            'site_url' => 'https://'.$fqdn,
            'admin_login_url' => 'https://'.$fqdn.'/admin',
            'admin_email' => 'site-admin@'.$fqdn,
            'admin_password' => 'SitePass123!',
            'livechat_name' => 'Bank Chat',
            'livechat_url' => 'https://chat.example.com/bank',
            'livechat_email' => 'chat@'.$fqdn,
            'livechat_password' => 'ChatPass123!',
            'purchased_at' => now()->subMonth(),
            'configured_at' => now()->subMonth(),
            'expires_at' => now()->addMonths(2)->startOfSecond(),
            'duration_months' => 3,
        ]);

        $clientSecret = 'client-secret-'.Str::random(12);
        $webhookSecret = 'webhook-secret-'.Str::random(12);
        $integration = UserToolIntegration::query()->create([
            'user_tool_id' => $tool->id,
            'integration_id' => (string) Str::uuid(),
            'client_id' => 'th_'.Str::lower(Str::random(8)),
            'client_secret' => $clientSecret,
            'webhook_secret' => $webhookSecret,
            'capabilities' => UserToolIntegration::defaultCapabilities(),
            'connection_status' => 'ok',
            'last_checked_at' => now()->subDay()->startOfSecond(),
            'meta' => ['site_version' => '1.2.3'],
        ]);

        return [
            'tool' => $tool->fresh(),
            'integration' => $integration->fresh(),
            'order' => $order,
            'item' => $item,
            'client_secret' => $clientSecret,
            'webhook_secret' => $webhookSecret,
        ];
    }

    private function transfer(User $admin, User $from, UserTool $tool, string $toEmail, array $extra = [])
    {
        return $this->actingAs($admin)->post(route('admin.users.tools.transfer', [$from, $tool]), array_merge([
            'new_owner_email' => $toEmail,
            'note' => 'Sold the site.',
            'confirm' => '1',
        ], $extra));
    }

    /**
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function snapshot($model, array $fields): array
    {
        $raw = $model->getRawOriginal();

        return array_intersect_key($raw, array_flip($fields));
    }

    public function test_transfer_moves_ownership_and_leaves_integration_untouched(): void
    {
        Http::fake();
        $product = $this->websiteProduct();
        $old = $this->member('old@example.com');
        $new = $this->member('new@example.com');
        $admin = $this->admin();
        $owned = $this->ownedTool($old, $product);

        $toolBefore = $this->snapshot($owned['tool']->fresh(), self::PROTECTED_TOOL_FIELDS);
        $integrationBefore = $this->snapshot($owned['integration']->fresh(), self::INTEGRATION_FIELDS);

        $this->actingAs($admin)
            ->get(route('admin.users.tools.show', [$old, $owned['tool']]))
            ->assertOk()
            ->assertSee('Change ownership');

        $this->transfer($admin, $old, $owned['tool'], 'NEW@example.com')
            ->assertRedirect(route('admin.users.tools.show', [$new, $owned['tool']]))
            ->assertSessionHas('status', fn (string $s) => str_contains($s, 'new@example.com') && str_contains($s, 'unchanged'));

        $tool = $owned['tool']->fresh();
        $this->assertSame($new->id, (int) $tool->user_id);
        $this->assertSame($toolBefore, $this->snapshot($tool, self::PROTECTED_TOOL_FIELDS));
        $this->assertSame($integrationBefore, $this->snapshot($owned['integration']->fresh(), self::INTEGRATION_FIELDS));
        $this->assertSame('SitePass123!', $tool->admin_password);
        $this->assertSame('ChatPass123!', $tool->livechat_password);

        Http::assertNothingSent();

        $this->assertSame($old->id, (int) $owned['order']->fresh()->user_id);

        $log = AuditLog::query()->where('action', UserToolTransferService::AUDIT_ACTION)->firstOrFail();
        $this->assertSame($old->id, $log->old_values['user_id']);
        $this->assertSame($new->id, $log->new_values['user_id']);
        $this->assertSame('Sold the site.', $log->new_values['note']);

        $this->actingAs($admin)
            ->get(route('admin.users.tools.show', [$new, $tool]))
            ->assertOk()
            ->assertSee('Ownership history')
            ->assertSee('old@example.com');
        $this->actingAs($admin)
            ->get(route('admin.users.tools.show', [$old, $tool]))
            ->assertNotFound();

        $this->actingAs($new)->get(route('dashboard.my-tools.show', $tool))->assertOk();
        $this->actingAs($old)->get(route('dashboard.my-tools.show', $tool))->assertNotFound();

        $this->assertTrue($tool->fresh(['integration'])->canLaunchAdmin());
    }

    public function test_site_webhooks_still_accepted_with_unchanged_keys_after_transfer(): void
    {
        $product = $this->websiteProduct();
        $old = $this->member('old@example.com');
        $new = $this->member('new@example.com');
        $owned = $this->ownedTool($old, $product);

        $this->transfer($this->admin(), $old, $owned['tool'], 'new@example.com')->assertRedirect();

        $integration = $owned['integration']->fresh();

        $this->postJson('/webhooks/site-integrations/'.$integration->integration_id, ['event' => 'ping'], [
            'X-7TH-Webhook-Secret' => $owned['webhook_secret'],
        ])->assertOk()->assertJson(['ok' => true]);

        $payload = app(ProtocolV1Signer::class)->sign([
            'integration_id' => $integration->integration_id,
            'context' => 'owned_tool',
            'role' => 'credential_sync',
            'event' => OwnedAdminCredentialSyncService::EVENT,
            'event_id' => (string) Str::uuid(),
            'request_id' => (string) Str::uuid(),
            'nonce' => Str::random(24),
            'issued_at' => now()->toIso8601String(),
            'expires_at' => now()->addMinutes(3)->toIso8601String(),
            'identity' => ['email' => 'new-site-admin@bank-site.com'],
        ], $owned['client_secret']);

        $this->postJson('/webhooks/site-integrations/'.$integration->integration_id, $payload, [
            'X-7TH-Webhook-Secret' => $owned['webhook_secret'],
            'X-7TH-Client-Id' => $integration->client_id,
        ])->assertOk()->assertJson(['ok' => true]);

        $tool = $owned['tool']->fresh();
        $this->assertSame($new->id, (int) $tool->user_id);
        $this->assertSame('new-site-admin@bank-site.com', $tool->admin_email);
    }

    public function test_connected_domain_moves_and_stays_verified(): void
    {
        $product = $this->websiteProduct();
        $old = $this->member('old@example.com');
        $new = $this->member('new@example.com');
        $owned = $this->ownedTool($old, $product);

        $connection = DomainConnection::query()->create([
            'user_id' => $old->id,
            'order_id' => $owned['order']->id,
            'order_item_id' => $owned['item']->id,
            'user_tool_id' => $owned['tool']->id,
            'fqdn' => 'bank-site.com',
            'claim_key' => 'bank-site.com',
            'required_nameservers' => ['ns1.platform.test', 'ns2.platform.test'],
            'verification_status' => DomainConnection::STATUS_VERIFIED,
            'acknowledged_at' => now(),
            'verified_at' => now()->subDay()->startOfSecond(),
        ]);
        $before = $this->snapshot($connection->fresh(), ['fqdn', 'claim_key', 'verification_status', 'verified_at', 'required_nameservers']);

        $this->transfer($this->admin(), $old, $owned['tool'], 'new@example.com')->assertRedirect();

        $connection->refresh();
        $this->assertSame($new->id, (int) $connection->user_id);
        $this->assertSame($before, $this->snapshot($connection, ['fqdn', 'claim_key', 'verification_status', 'verified_at', 'required_nameservers']));

        $this->actingAs($new)->get(route('dashboard.my-domains.connections.show', $connection))->assertOk();
        $this->actingAs($old)->get(route('dashboard.my-domains.connections.show', $connection))->assertNotFound();
    }

    public function test_bundled_purchased_domain_moves_but_order_stays_with_buyer(): void
    {
        $product = $this->websiteProduct();
        $old = $this->member('old@example.com');
        $new = $this->member('new@example.com');
        $owned = $this->ownedTool($old, $product, 'bought-site.com', 'buy');

        $domainItem = OrderItem::query()->create([
            'order_id' => $owned['order']->id,
            'item_type' => 'platform_product',
            'item_id' => 999,
            'quantity' => 1,
            'unit_price' => 15000,
            'line_total' => 15000,
            'options' => ['domain_mode' => 'buy', 'domain_fqdn' => 'bought-site.com', 'domain_quote_id' => 1],
        ]);
        $registration = DomainRegistration::query()->create([
            'order_id' => $owned['order']->id,
            'order_item_id' => $domainItem->id,
            'fqdn' => 'bought-site.com',
            'provider_key' => 'manual',
            'status' => DomainRegistration::STATUS_REGISTERED,
            'registered_at' => now(),
        ]);
        $otherRegistration = DomainRegistration::query()->create([
            'order_id' => $owned['order']->id,
            'fqdn' => 'unrelated-extra.com',
            'provider_key' => 'manual',
            'status' => DomainRegistration::STATUS_REGISTERED,
            'registered_at' => now(),
        ]);

        $this->transfer($this->admin(), $old, $owned['tool'], 'new@example.com')->assertRedirect();

        $registration->refresh();
        $this->assertSame($new->id, (int) $registration->owner_user_id);
        $this->assertSame('bought-site.com', $registration->fqdn);
        $this->assertSame(DomainRegistration::STATUS_REGISTERED, $registration->status);
        $this->assertNull($otherRegistration->fresh()->owner_user_id);
        $this->assertSame($old->id, (int) $owned['order']->fresh()->user_id);

        $this->assertTrue(DomainRegistration::query()->forUser($new->id)->whereKey($registration->id)->exists());
        $this->assertFalse(DomainRegistration::query()->forUser($old->id)->whereKey($registration->id)->exists());
        $this->assertTrue(DomainRegistration::query()->forUser($old->id)->whereKey($otherRegistration->id)->exists());

        $this->actingAs($new)->get(route('dashboard.my-domains.show', $registration))->assertOk();
        $this->actingAs($old)->get(route('dashboard.my-domains.show', $registration))->assertNotFound();

        $admin = $this->admin();
        $newOwnerDomainUrl = route('admin.users.domains.registrations.show', [$new, $registration]);
        $this->actingAs($admin)->get($newOwnerDomainUrl)->assertOk();
        $this->actingAs($admin)->get(route('admin.users.domains.registrations.show', [$old, $registration]))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.users.tools.show', [$new, $owned['tool']]))
            ->assertOk()
            ->assertSee($newOwnerDomainUrl, false);
    }

    public function test_tool_page_renders_working_transfer_form_with_customer_picker(): void
    {
        $product = $this->websiteProduct();
        $old = $this->member('old@example.com');
        $this->member('new@example.com');
        $admin = $this->admin();
        $owned = $this->ownedTool($old, $product, 'picker-site.com', 'connect');

        $this->actingAs($admin)->get(route('admin.users.tools.show', [$old, $owned['tool']]))
            ->assertOk()
            ->assertSee('action="'.route('admin.users.tools.transfer', [$old, $owned['tool']]).'"', false)
            ->assertSee('name="new_owner_email"', false)
            ->assertSee('name="confirm"', false)
            ->assertSee('<option value="new@example.com">', false)
            ->assertDontSee('<option value="old@example.com">', false)
            ->assertDontSee('<option value="'.$admin->email.'">', false);
    }

    public function test_old_owner_launch_tokens_are_revoked(): void
    {
        $product = $this->websiteProduct();
        $old = $this->member('old@example.com');
        $this->member('new@example.com');
        $owned = $this->ownedTool($old, $product);

        $token = SiteLaunchToken::query()->create([
            'token_hash' => hash('sha256', Str::random(40)),
            'context' => 'owned_tool',
            'role' => 'admin',
            'integration_id' => $owned['integration']->integration_id,
            'bound_email' => $owned['tool']->admin_email,
            'hub_user_id' => $old->id,
            'user_tool_id' => $owned['tool']->id,
            'nonce' => Str::random(32),
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->transfer($this->admin(), $old, $owned['tool'], 'new@example.com')->assertRedirect();

        $this->assertNotNull($token->fresh()->consumed_at);
        $this->assertFalse($token->fresh()->isUsable());
    }

    public function test_renewal_follows_the_new_owner(): void
    {
        $product = $this->websiteProduct();
        $old = $this->member('old@example.com');
        $new = $this->member('new@example.com');
        $owned = $this->ownedTool($old, $product);

        $this->transfer($this->admin(), $old, $owned['tool'], 'new@example.com')->assertRedirect();

        foreach ([$old, $new] as $user) {
            \App\Models\Wallet::factory()->create(['user_id' => $user->id, 'balance' => 100000, 'locked_balance' => 0]);
        }

        $url = route('dashboard.services.checkout', ['slug' => $product->slug, 'renew' => $owned['tool']->public_id]);

        $this->actingAs($new)->get($url)->assertOk()->assertSee('Renewing');
        $this->actingAs($old)->get($url)->assertDontSee('Renewing');
    }

    public function test_transferred_tool_gets_next_instance_number_for_new_owner(): void
    {
        $product = $this->websiteProduct();
        $old = $this->member('old@example.com');
        $new = $this->member('new@example.com');
        $this->ownedTool($new, $product, 'already-owned.com');
        $owned = $this->ownedTool($old, $product);

        $this->transfer($this->admin(), $old, $owned['tool'], 'new@example.com')->assertRedirect();

        $tool = $owned['tool']->fresh();
        $this->assertSame(2, (int) $tool->instance_sequence);
        $this->assertSame($product->title.' #2', $tool->display_name);
    }

    public function test_transfer_refuses_invalid_targets(): void
    {
        $product = $this->websiteProduct();
        $old = $this->member('old@example.com');
        $admin = $this->admin();
        $otherAdmin = $this->admin();
        $owned = $this->ownedTool($old, $product);
        $integrationBefore = $this->snapshot($owned['integration']->fresh(), self::INTEGRATION_FIELDS);

        $this->transfer($admin, $old, $owned['tool'], 'old@example.com')->assertSessionHasErrors('new_owner_email');
        $this->transfer($admin, $old, $owned['tool'], $otherAdmin->email)->assertSessionHasErrors('new_owner_email');
        $this->transfer($admin, $old, $owned['tool'], 'nobody@example.com')->assertSessionHasErrors('new_owner_email');
        $this->transfer($admin, $old, $owned['tool'], 'new@example.com', ['confirm' => null])->assertSessionHasErrors('confirm');

        $this->assertSame($old->id, (int) $owned['tool']->fresh()->user_id);
        $this->assertSame($integrationBefore, $this->snapshot($owned['integration']->fresh(), self::INTEGRATION_FIELDS));
        $this->assertSame(0, AuditLog::query()->where('action', UserToolTransferService::AUDIT_ACTION)->count());
    }
}
