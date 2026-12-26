<?php

namespace Tests\Feature\Catalog;

use App\Enums\PlatformProductStatus;
use App\Enums\PlatformProductType;
use App\Models\PlatformProduct;
use App\Models\PlatformProductVariant;
use App\Models\ProductType;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class FlattenCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_social_products_are_platforms_with_priced_engagement_variants(): void
    {
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);
        Artisan::call('catalog:backfill-hierarchy');

        $instagram = PlatformProduct::query()->where('slug', 'instagram-growth-pack')->firstOrFail();
        $this->assertSame('Instagram', $instagram->title);
        $this->assertEqualsCanonicalizing(
            ['Likes', 'Followers', 'Views'],
            $instagram->activeVariants()->pluck('name')->all()
        );
        $this->assertGreaterThan(1, $instagram->activeVariants()->distinct()->count('price'));

        $tiktok = PlatformProduct::query()->where('slug', 'tiktok-engagement-boost')->firstOrFail();
        $this->assertSame('TikTok', $tiktok->title);
        $this->assertEqualsCanonicalizing(
            ['Likes', 'Followers'],
            $tiktok->activeVariants()->pluck('name')->all()
        );

        $youtube = PlatformProduct::query()->where('slug', 'youtube-views-lite')->firstOrFail();
        $this->assertSame('YouTube', $youtube->title);
        $this->assertEqualsCanonicalizing(
            ['Views', 'Likes'],
            $youtube->activeVariants()->pluck('name')->all()
        );

        $this->get('/services/social-media')
            ->assertOk()
            ->assertSee('Instagram')
            ->assertSee('TikTok')
            ->assertSee('YouTube')
            ->assertSee('Twitter')
            ->assertSee('Facebook')
            ->assertDontSee('Instagram Growth Pack');

        $this->get('/services/social-media/instagram-growth-pack')
            ->assertOk()
            ->assertSee('Instagram')
            ->assertSee('Likes')
            ->assertSee('Followers')
            ->assertSee('Views');

        $this->get('/services/social-media/social_service')
            ->assertRedirect('/services/social-media');
    }

    public function test_standard_variant_referenced_by_an_order_stays_inactive(): void
    {
        Artisan::call('catalog:backfill-hierarchy');
        $service = ProductType::query()->where('slug', 'social_service')->firstOrFail();

        $product = PlatformProduct::query()->where('slug', 'instagram-growth-pack')->first();
        if (! $product) {
            $product = $this->forceCreatePlatformProduct([
                'product_type_id' => $service->id,
                'product_type' => PlatformProductType::SocialService,
                'title' => 'Instagram Growth Pack',
                'slug' => 'instagram-growth-pack',
                'status' => PlatformProductStatus::Published,
                'base_price' => 5000,
                'provider' => 'manual',
                'fulfillment_mode' => 'manual',
            ]);
        } else {
            $product->forceFill([
                'title' => 'Instagram Growth Pack',
                'status' => PlatformProductStatus::Published,
                'base_price' => 5000,
            ])->save();
            $product->variants()->delete();
        }

        $standard = PlatformProductVariant::query()->create([
            'platform_product_id' => $product->id,
            'name' => 'Standard',
            'label' => 'Standard',
            'sku' => 'instagram-growth-pack-std',
            'price' => 5000,
            'is_default' => true,
            'is_active' => true,
        ]);

        $orderId = \Illuminate\Support\Facades\DB::table('orders')->insertGetId([
            'user_id' => User::factory()->create()->id,
            'reference' => 'ORD-SOCIAL-STD-1',
            'status' => 'paid',
            'amount' => 5000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \Illuminate\Support\Facades\DB::table('order_items')->insert([
            'order_id' => $orderId,
            'item_type' => 'platform_product',
            'item_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 5000,
            'line_total' => 5000,
            'platform_product_variant_id' => $standard->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require database_path('migrations/2026_12_26_230000_flatten_social_products_to_platforms.php');
        $migration->up();

        $this->assertSame('Instagram', $product->fresh()->title);
        $this->assertFalse((bool) $standard->fresh()->is_active);
        $this->assertTrue(
            $product->fresh()->activeVariants()->where('name', 'Likes')->exists()
        );
    }

    public function test_admin_catalog_shows_services_and_products_only(): void
    {
        Artisan::call('catalog:backfill-hierarchy');
        $admin = User::factory()->admin()->create(['email_verified_at' => now()]);

        $this->actingAs($admin)
            ->get(route('admin.service-categories'))
            ->assertOk()
            ->assertSee('Services')
            ->assertDontSee('Service Categories');

        $html = $this->actingAs($admin)
            ->get(route('admin'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Services', $html);
        $this->assertStringNotContainsString('Service Categories', $html);
        $this->assertStringNotContainsString(route('admin.services'), $html);
    }

    public function test_dashboard_browse_lists_products_for_a_service(): void
    {
        Artisan::call('catalog:backfill-hierarchy');
        $service = ProductType::query()->where('slug', 'email')->firstOrFail();
        $this->forceCreatePlatformProduct([
            'product_type_id' => $service->id,
            'product_type' => PlatformProductType::Email,
            'title' => 'Dashboard Email Product',
            'slug' => 'dashboard-email-product',
            'status' => PlatformProductStatus::Published,
            'base_price' => 3500,
            'provider' => 'manual',
            'fulfillment_mode' => 'manual',
        ]);
        PlatformProductVariant::query()->create([
            'platform_product_id' => PlatformProduct::query()->where('slug', 'dashboard-email-product')->value('id'),
            'name' => '1 Month',
            'label' => '1 Month',
            'sku' => 'dashboard-email-product-1m',
            'price' => 3500,
            'is_default' => true,
            'is_active' => true,
        ]);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('user');

        $this->actingAs($user)
            ->get(route('dashboard.services.browse', 'communication'))
            ->assertOk()
            ->assertSee('Dashboard Email Product');

        $this->actingAs($user)
            ->get(route('dashboard.services.browse', 'email'))
            ->assertRedirect(route('dashboard.services.browse', 'communication'));
    }
}
