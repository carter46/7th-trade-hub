<?php

namespace Tests\Feature\Catalog;

use App\Enums\PlatformProductStatus;
use App\Enums\PlatformProductType;
use App\Models\PlatformProduct;
use App\Models\PlatformProductVariant;
use App\Models\ProductType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class ServicesHubTest extends TestCase
{
    use RefreshDatabase;

    private function seedEmailProduct(string $slug = 'business-email-demo', bool $featured = false): PlatformProduct
    {
        Artisan::call('catalog:backfill-hierarchy');
        $service = ProductType::query()->where('slug', 'email')->firstOrFail();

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
            'name' => 'Standard',
            'label' => 'Standard',
            'sku' => $slug.'-std',
            'price' => 3500,
            'is_default' => true,
            'is_active' => true,
        ]);

        return $product;
    }

    public function test_services_landing_shows_products_grouped_by_service(): void
    {
        $this->seedEmailProduct();

        $response = $this->get(route('services'));
        $html = $response->getContent();
        $start = strpos($html, 'data-service-section="communication"');
        $this->assertNotFalse($start);
        $section = substr($html, $start, strpos($html, '</section>', $start) - $start);
        $this->assertStringContainsString('data-service-product="business-email-demo"', $section);
        $this->assertStringContainsString('/services/communication/business-email-demo', $section);

        $response
            ->assertOk()
            ->assertSee('Website Services')
            ->assertSee('Communication')
            ->assertSee('Social Media')
            ->assertSee('Documents')
            ->assertSee('data-service-section="website-services"', false)
            ->assertSee('data-service-section="social-media"', false)
            ->assertSee('data-service-section="business-documents"', false)
            ->assertDontSee('Browse Categories')
            ->assertSee('assets/images/services_1.jpg', false)
            ->assertDontSee('Network Services')
            ->assertDontSee('Trust & Escrow')
            ->assertSee('Business Email Demo')
            ->assertSee('Scripts, templates, and custom websites.')
            ->assertDontSee('Online banking, Consignment website, broker and more');
    }

    public function test_group_page_lists_products(): void
    {
        $this->seedEmailProduct();

        $this->get(route('services.segment', 'communication'))
            ->assertOk()
            ->assertSee('Communication')
            ->assertSee('Business Email Demo');
    }

    public function test_type_page_shows_featured_and_products(): void
    {
        $this->seedEmailProduct(featured: true);

        $this->get(route('services.segment', 'email'))
            ->assertRedirect('/services/communication');

        $this->get('/services/communication/email')
            ->assertRedirect('/services/communication');

        $this->get('/services/communication')
            ->assertOk()
            ->assertSee('Business Email Demo');
    }

    public function test_product_show_url_and_legacy_redirect(): void
    {
        $this->seedEmailProduct('legacy-email-slug');

        $this->get('/services/communication/legacy-email-slug')
            ->assertOk()
            ->assertSee('Business Email Demo');

        $this->get(route('services.nested.show', [
            'category' => 'communication',
            'service' => 'email',
            'productSlug' => 'legacy-email-slug',
        ]))
            ->assertRedirect('/services/communication/legacy-email-slug');

        $this->get(route('services.show', ['type' => 'email', 'productSlug' => 'legacy-email-slug']))
            ->assertRedirect('/services/communication/legacy-email-slug');

        $this->get('/services/legacy-email-slug')
            ->assertRedirect('/services/communication/legacy-email-slug');
    }

    public function test_services_search_finds_products(): void
    {
        $this->seedEmailProduct();

        $product = PlatformProduct::query()->where('slug', 'business-email-demo')->firstOrFail();

        $response = $this->get(route('services', ['q' => 'Business Email']))
            ->assertOk()
            ->assertSee('Search results')
            ->assertSee('Business Email Demo')
            ->assertSee('id="services-suggestions"', false);

        $this->assertArrayHasKey($product->id, $response->viewData('matchedIds'));
        $this->assertContains('Business Email Demo', array_column($response->viewData('searchIndex'), 'title'));

        $miss = $this->get(route('services', ['q' => 'zzzz-no-such-product']))->assertOk();
        $this->assertSame([], $miss->viewData('matchedIds'));
        $this->assertNotEmpty($miss->viewData('searchIndex'));
    }

    public function test_unknown_segment_returns_404(): void
    {
        Artisan::call('catalog:backfill-hierarchy');

        $this->get('/services/not-a-real-group-or-type')
            ->assertNotFound();
    }

    public function test_legacy_division_redirects_to_group(): void
    {
        Artisan::call('catalog:backfill-hierarchy');

        $this->get('/services/digital-services')
            ->assertStatus(301)
            ->assertRedirect('/services');

        $this->get('/services/network-services')
            ->assertStatus(301)
            ->assertRedirect('/services');

        $this->get('/services/vpn')
            ->assertStatus(301)
            ->assertRedirect('/services');
    }

    public function test_retired_trust_and_escrow_segment_redirects_to_services(): void
    {
        Artisan::call('catalog:backfill-hierarchy');

        $this->get('/services/trust-escrow')
            ->assertStatus(301)
            ->assertRedirect(route('services'));
    }

    public function test_wrong_type_in_product_url_redirects_to_canonical(): void
    {
        $this->seedEmailProduct('canonical-email-slug');

        $this->get('/services/document/canonical-email-slug')
            ->assertRedirect('/services/communication/canonical-email-slug');
    }
}
