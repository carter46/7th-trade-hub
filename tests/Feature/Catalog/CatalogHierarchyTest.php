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

class CatalogHierarchyTest extends TestCase
{
    use RefreshDatabase;

    private function seedHierarchy(): ProductType
    {
        Artisan::call('catalog:backfill-hierarchy');

        return ProductType::query()->where('slug', 'email')->firstOrFail();
    }

    private function seedEmailProduct(string $slug = 'business-email-demo', bool $featured = false): PlatformProduct
    {
        $service = $this->seedHierarchy();

        $product = $this->forceCreatePlatformProduct([
            'product_type_id' => $service->id,
            'product_type' => PlatformProductType::Email,
            'title' => 'Business Email Demo',
            'slug' => $slug,
            'short_description' => 'Test email product',
            'description' => 'A test email',
            'status' => PlatformProductStatus::Published,
            'is_featured' => $featured,
            'base_price' => 3500,
            'sort_order' => 1,
            'provider' => 'manual',
            'fulfillment_mode' => 'manual',
            'auto_renew' => false,
        ]);

        PlatformProductVariant::create([
            'platform_product_id' => $product->id,
            'name' => '1 Month',
            'label' => '1 Month',
            'sku' => $slug.'-1m',
            'price' => 3500,
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);

        return $product;
    }

    public function test_backfill_is_idempotent_and_links_products(): void
    {
        if (! PlatformProduct::query()->where('slug', 'business-email-starter')->exists()) {
            $this->forceCreatePlatformProduct([
                'product_type' => PlatformProductType::Email,
                'title' => 'Business Email Starter',
                'slug' => 'business-email-starter',
                'status' => PlatformProductStatus::Draft,
                'base_price' => 1000,
            ]);
        }

        Artisan::call('catalog:backfill-hierarchy');
        $first = ServiceCategory::count();
        $services = ProductType::count();

        Artisan::call('catalog:backfill-hierarchy');

        $this->assertSame($first, ServiceCategory::count());
        $this->assertSame($services, ProductType::count());
        $this->assertGreaterThanOrEqual(4, $first);
        $this->assertFalse(ServiceCategory::where('slug', 'network-services')->exists());
        $this->assertFalse(ProductType::where('slug', 'vpn')->exists());
        $this->assertFalse(ServiceCategory::where('slug', 'trust-escrow')->exists());
        $this->assertFalse(ProductType::where('slug', 'escrow_service')->exists());

        $product = PlatformProduct::where('slug', 'business-email-starter')->first();
        $this->assertNotNull($product);
        $this->assertNotNull($product->product_type_id);
        $this->assertSame('email', ProductType::find($product->product_type_id)?->slug);
        $this->assertSame('manual', $product->provider);
        $this->assertSame('manual', $product->fulfillment_mode);
        $this->assertFalse($product->auto_renew);
    }

    public function test_services_index_uses_db_service_categories(): void
    {
        $this->seedEmailProduct();

        $this->get(route('services'))
            ->assertOk()
            ->assertSee('Communication')
            ->assertSee('Website Services')
            ->assertSee('Documents')
            ->assertSee('data-service-section="communication"', false)
            ->assertDontSee('Network Services')
            ->assertSee('Business Email Demo');
    }

    public function test_group_page_lists_products(): void
    {
        $this->seedEmailProduct();

        $this->get(route('services.segment', 'network-services'))
            ->assertStatus(301)
            ->assertRedirect(route('services'));

        $this->get(route('services.segment', 'communication'))
            ->assertOk()
            ->assertSee('Communication')
            ->assertSee('Business Email Demo')
            ->assertDontSee('VPN');
    }

    public function test_service_page_lists_products(): void
    {
        $this->seedEmailProduct(featured: true);

        $this->get(route('services.segment', 'vpn'))
            ->assertStatus(301)
            ->assertRedirect(route('services'));

        $this->get(route('services.segment', 'email'))
            ->assertRedirect('/services/communication');

        $this->get('/services/communication/email')
            ->assertRedirect('/services/communication');

        $this->get(route('services.segment', 'communication'))
            ->assertOk()
            ->assertSee('Business Email Demo');
    }

    public function test_service_category_rename_and_toggle_smoke(): void
    {
        Artisan::call('catalog:backfill-hierarchy');
        $admin = User::factory()->admin()->create(['email_verified_at' => now()]);
        $category = ServiceCategory::query()->where('key', 'communication')->firstOrFail();
        $slug = $category->slug;

        $this->actingAs($admin)
            ->put(route('admin.service-categories.update', $category), [
                'name' => 'Communication Hub Renamed',
                'is_active' => 1,
                'sort_order' => $category->sort_order,
            ])
            ->assertRedirect(route('admin.service-categories'));

        $category->refresh();
        $this->assertSame('Communication Hub Renamed', $category->name);
        $this->assertSame($slug, $category->slug);

        $this->actingAs($admin)
            ->get(route('admin.service-categories'))
            ->assertOk()
            ->assertSee('Communication Hub Renamed')
            ->assertDontSee('Add category');
    }

    public function test_product_filters_by_service_and_status(): void
    {
        $admin = User::factory()->admin()->create(['email_verified_at' => now()]);
        $email = $this->seedEmailProduct('filter-email');
        $phoneService = ProductType::query()->where('slug', 'virtual_phone')->firstOrFail();

        $this->forceCreatePlatformProduct([
            'product_type_id' => $phoneService->id,
            'product_type' => PlatformProductType::VirtualPhone,
            'title' => 'Phone Only Product',
            'slug' => 'phone-only-filter',
            'status' => PlatformProductStatus::Draft,
            'base_price' => 2000,
            'provider' => 'manual',
            'fulfillment_mode' => 'manual',
        ]);

        $communication = ServiceCategory::query()->where('key', 'communication')->firstOrFail();
        $website = ServiceCategory::query()->where('key', 'website')->firstOrFail();
        $websiteService = ProductType::query()->where('slug', 'website_package')->firstOrFail();

        $this->forceCreatePlatformProduct([
            'product_type_id' => $websiteService->id,
            'product_type' => PlatformProductType::WebsitePackage,
            'title' => 'Website Only Product',
            'slug' => 'website-only-filter',
            'status' => PlatformProductStatus::Published,
            'base_price' => 20000,
            'provider' => 'manual',
            'fulfillment_mode' => 'manual',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.platform-products', [
                'category' => $communication->id,
                'status' => 'published',
            ]))
            ->assertOk()
            ->assertSee('Business Email Demo')
            ->assertDontSee('Website Only Product')
            ->assertSee('All services');

        $this->actingAs($admin)
            ->get(route('admin.platform-products', [
                'category' => $website->id,
                'status' => 'published',
            ]))
            ->assertOk()
            ->assertSee('Website Only Product')
            ->assertDontSee('Business Email Demo');
    }

    public function test_legacy_platform_categories_redirect(): void
    {
        $admin = User::factory()->admin()->create(['email_verified_at' => now()]);

        $this->actingAs($admin)
            ->get(route('admin.platform-categories'))
            ->assertRedirect(route('admin.service-categories'));
    }
}
