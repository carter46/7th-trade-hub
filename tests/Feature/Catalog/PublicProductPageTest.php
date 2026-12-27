<?php

namespace Tests\Feature\Catalog;

use App\Enums\PlatformProductStatus;
use App\Enums\PlatformProductType;
use App\Models\PlatformProduct;
use App\Models\PlatformProductVariant;
use App\Models\ProductType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PublicProductPageTest extends TestCase
{
    use RefreshDatabase;

    private function seedProduct(): array
    {
        Artisan::call('catalog:backfill-hierarchy');
        $service = ProductType::query()->where('slug', 'website_package')->firstOrFail();

        $product = $this->forceCreatePlatformProduct([
            'product_type_id' => $service->id,
            'product_type' => PlatformProductType::WebsitePackage,
            'title' => 'Plan Picker Site',
            'slug' => 'plan-picker-site',
            'short_description' => 'Hosted website package',
            'description' => 'Longer details about this package',
            'status' => PlatformProductStatus::Published,
            'base_price' => 10000,
            'sort_order' => 1,
            'provider' => 'manual',
            'fulfillment_mode' => 'manual',
        ]);

        $variants = [];
        foreach ([3 => 10000, 6 => 18000, 12 => 32000] as $months => $price) {
            $variants[$months] = PlatformProductVariant::create([
                'platform_product_id' => $product->id,
                'name' => $months.' months',
                'label' => $months.' months',
                'sku' => 'plan-picker-'.$months,
                'duration_months' => $months,
                'price' => $price,
                'is_default' => $months === 3,
                'is_active' => true,
            ]);
        }

        return [$product, $variants];
    }

    public function test_public_product_page_offers_selectable_plans_and_buy_now(): void
    {
        [$product, $variants] = $this->seedProduct();

        $response = $this->get(route('services.type', [
            'category' => 'website-services',
            'service' => $product->slug,
        ]));

        $response->assertOk()
            ->assertSee('Buy Now')
            ->assertDontSee('Log in to buy')
            ->assertDontSee('About this service')
            ->assertDontSee('Pricing tiers')
            ->assertDontSee('aria-label="Breadcrumb"', false)
            ->assertSee('action="'.route('dashboard.services.checkout', $product->slug).'"', false)
            ->assertSee('form="product-buy-form"', false);

        foreach ($variants as $variant) {
            $response->assertSee('value="'.$variant->id.'"', false);
        }
    }

    public function test_selected_plan_survives_login(): void
    {
        [$product, $variants] = $this->seedProduct();
        $user = User::factory()->create();
        $checkout = $this->checkoutUrl($product, $variants[6]);

        $this->get($checkout)->assertRedirect(route('login'));

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect($checkout);

        $this->assertCheckoutPlan($checkout, $variants[6]);
    }

    public function test_selected_plan_survives_registration_and_verification(): void
    {
        [$product, $variants] = $this->seedProduct();
        $checkout = $this->checkoutUrl($product, $variants[12]);

        $this->get($checkout)->assertRedirect(route('login'));
        $this->get('/register')->assertOk();

        $this->post('/register', [
            'name' => 'New Buyer',
            'username' => 'newbuyer',
            'email' => 'newbuyer@example.com',
            'phone' => '08012345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'terms' => '1',
        ])->assertRedirect(route('verification.notice', absolute: false));

        $this->get(route('verification.notice'))->assertOk();

        $user = User::query()->where('email', 'newbuyer@example.com')->firstOrFail();
        DB::table('email_verification_codes')->where('user_id', $user->id)->update([
            'code_hash' => Hash::make('123456'),
        ]);

        $this->post('/verify-email', ['otp' => '123456'])->assertRedirect($checkout);

        $this->assertCheckoutPlan($checkout, $variants[12]);
    }

    private function checkoutUrl(PlatformProduct $product, PlatformProductVariant $variant): string
    {
        return route('dashboard.services.checkout', [$product->slug, 'variant' => $variant->id]);
    }

    private function assertCheckoutPlan(string $checkout, PlatformProductVariant $variant): void
    {
        $this->get($checkout)
            ->assertOk()
            ->assertViewHas('defaultVariantId', $variant->id)
            ->assertViewHas('showPlanSummary', true);
    }
}
