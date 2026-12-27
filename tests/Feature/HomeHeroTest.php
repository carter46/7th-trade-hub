<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeHeroTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_hero_uses_three_fading_background_images(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('assets/images/homeslider1.jpg', false)
            ->assertSee('assets/images/homeslider2.jpg', false)
            ->assertSee('assets/images/homeslider3.jpg', false)
            ->assertSee('transition-opacity duration-1000', false)
            ->assertSee(route('services'), false)
            ->assertSee('id="marketing-services-menu"', false)
            ->assertSee(route('about'), false)
            ->assertSee(route('help'), false)
            ->assertSee('Website Services')
            ->assertSee('Social Media')
            ->assertSee('Scripts, templates, and custom websites.');
    }

    public function test_website_service_explanation_replaces_legacy_catalog_copy(): void
    {
        \Illuminate\Support\Facades\Artisan::call('catalog:backfill-hierarchy');

        \App\Models\ServiceCategory::query()->where('slug', 'website-services')->update([
            'short_description' => 'Online banking, Consignment website, broker and more',
            'hero_subtitle' => 'Online banking, Consignment website, broker and more',
        ]);
        \App\Models\ProductType::query()->where('slug', 'website_package')->update([
            'short_description' => 'All types of hosted websites and landing pages',
            'hero_subtitle' => 'All types of hosted websites and landing pages',
        ]);

        $migration = require database_path('migrations/2026_12_26_220000_update_website_service_explanations.php');
        $migration->up();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Scripts, templates, and custom websites.')
            ->assertDontSee('Online banking, Consignment website, broker and more');

        $this->get(route('services'))
            ->assertOk()
            ->assertSee('Scripts, templates, and custom websites.')
            ->assertDontSee('Online banking, Consignment website, broker and more');

        $this->get(route('services.segment', 'website-services'))
            ->assertOk()
            ->assertSee('Scripts, templates, and custom websites.')
            ->assertDontSee('Online banking, Consignment website, broker and more')
            ->assertDontSee('All types of hosted websites and landing pages');
    }

    public function test_home_ecosystem_uses_catalog_service_names_not_hardcoded_categories(): void
    {
        \Illuminate\Support\Facades\Artisan::call('catalog:backfill-hierarchy');
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);
        \Illuminate\Support\Facades\Artisan::call('catalog:backfill-hierarchy');

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertDontSee('Crypto Cash Exchange', false)
            ->assertDontSee('Marketplace', false)
            ->assertSee('Website Services', false)
            ->assertSee('Scripts, templates, and custom websites.', false)
            ->assertDontSee('Website Listings', false)
            ->assertDontSee('Buy or sell websites with escrow to protect both sides.', false);

        $cards = substr_count($response->getContent(), 'data-home-service=');
        $this->assertGreaterThan(0, $cards);
        $this->assertLessThanOrEqual(
            \App\Modules\Catalog\Services\CatalogBrowseService::HOME_ECOSYSTEM_LIMIT,
            $cards
        );
        $response->assertDontSee('Learn More')
            ->assertDontSee('What we do')
            ->assertDontSee('View all')
            ->assertDontSee('Browse, order and pay securely in one place.')
            ->assertSee('Explore our services')
            ->assertSee('home-hero-actions', false);
    }

    public function test_home_service_cards_rotate_product_images_from_their_own_service(): void
    {
        \Illuminate\Support\Facades\Artisan::call('catalog:backfill-hierarchy');
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);
        \Illuminate\Support\Facades\Artisan::call('catalog:backfill-hierarchy');

        $products = \App\Models\PlatformProduct::query()
            ->visibleToPublic()
            ->with('productType.serviceCategory')
            ->get()
            ->groupBy(fn ($product) => $product->productType->serviceCategory->slug);

        $website = $products->get('website-services', collect())->take(2)->values();
        $communication = $products->get('communication', collect())->first();
        $this->assertCount(2, $website);
        $this->assertNotNull($communication);

        \App\Models\PlatformProduct::query()->update(['hero_image' => null, 'hero_media_id' => null]);
        \App\Models\PlatformProductImage::query()->delete();

        $website[0]->forceFill(['hero_image' => 'https://cdn.test/website-a.jpg'])->save();
        $website[1]->forceFill(['hero_image' => 'https://cdn.test/website-b.jpg'])->save();
        $communication->forceFill(['hero_image' => 'https://cdn.test/communication.jpg'])->save();

        $imageFor = function (string $slug): string {
            $items = collect($this->get(route('home'))->assertOk()->viewData('ecosystemItems'));

            return $items->firstWhere('slug', $slug)['image'];
        };

        $first = $imageFor('website-services');
        $second = $imageFor('website-services');

        $this->assertContains($first, ['https://cdn.test/website-a.jpg', 'https://cdn.test/website-b.jpg']);
        $this->assertContains($second, ['https://cdn.test/website-a.jpg', 'https://cdn.test/website-b.jpg']);
        $this->assertNotSame($first, $second);
        $this->assertSame('https://cdn.test/communication.jpg', $imageFor('communication'));
    }

    public function test_home_ecosystem_catalog_services_follow_admin_sort_order(): void
    {
        \Illuminate\Support\Facades\Artisan::call('catalog:backfill-hierarchy');
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);
        \Illuminate\Support\Facades\Artisan::call('catalog:backfill-hierarchy');

        $communication = \App\Models\ServiceCategory::query()->where('slug', 'communication')->firstOrFail();
        $website = \App\Models\ServiceCategory::query()->where('slug', 'website-services')->firstOrFail();

        $communication->forceFill(['sort_order' => 1])->save();
        $website->forceFill(['sort_order' => 2])->save();

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringNotContainsString('Network Services', $html);
        $this->assertStringNotContainsString('VPN', $html);
        $this->assertLessThan(
            strpos($html, 'Website Services'),
            strpos($html, 'Communication')
        );
        $this->assertStringNotContainsString('Crypto Cash Exchange', $html);
    }

    public function test_home_shows_pwa_install_section(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Your hub, anywhere', false)
            ->assertSee('Download Mobile app', false)
            ->assertSee('Download Desktop app', false)
            ->assertSee('No APK file required', false)
            ->assertSee('rounded-[2.5rem]', false)
            ->assertSee('lg:hidden', false)
            ->assertSee('hidden lg:block', false)
            ->assertSee('data-reveal="fade-up"', false)
            ->assertSee('reveal-fade-up', false)
            ->assertDontSee('Download APK', false)
            ->assertSee('data-pwa-install="mobile"', false)
            ->assertSee('data-pwa-install="desktop"', false)
            ->assertSee('tablet-black copy.png', false)
            ->assertSee('pwa-install-modal', false);
    }
}
