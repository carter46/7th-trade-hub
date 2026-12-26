<?php

namespace Tests\Feature\Catalog;

use App\Enums\PlatformProductType;
use App\Models\PlatformProduct;
use App\Models\ProductType;
use App\Models\ServiceCategory;
use App\Support\PlatformCatalogTrim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class PlatformCatalogTrimTest extends TestCase
{
    use RefreshDatabase;

    public function test_retires_disallowed_domain_and_website_package_products(): void
    {
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);

        foreach ([
            ['slug' => 'com-domain-registration', 'title' => '.com Domain Registration', 'type' => PlatformProductType::Domain],
            ['slug' => 'io-domain-registration', 'title' => '.io Domain Registration', 'type' => PlatformProductType::Domain],
            ['slug' => 'co-domain-registration', 'title' => '.co Domain Registration', 'type' => PlatformProductType::Domain],
            ['slug' => 'ng-domain-registration', 'title' => '.ng Domain Registration', 'type' => PlatformProductType::Domain],
            ['slug' => 'domain-transfer-assist', 'title' => 'Domain Transfer Assist', 'type' => PlatformProductType::Domain],
            ['slug' => 'agency-showcase-site', 'title' => 'Agency Showcase Site', 'type' => PlatformProductType::WebsitePackage],
        ] as $row) {
            $product = new PlatformProduct;
            $product->forceFill([
                'slug' => $row['slug'],
                'title' => $row['title'],
                'product_type' => $row['type'],
                'short_description' => 'Test product',
                'description' => 'Test product',
                'status' => 'published',
                'base_price' => 10000,
                'provider' => 'manual',
                'fulfillment_mode' => 'manual',
            ])->save();
        }

        PlatformCatalogTrim::apply();

        $this->assertDatabaseHas('platform_products', ['slug' => 'com-domain-registration', 'status' => 'draft']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'io-domain-registration', 'status' => 'draft']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'co-domain-registration', 'status' => 'draft']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'online-banking-v1']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'online-banking-v2']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'online-banking-v3']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'online-banking-website']);
        foreach (['shipment-and-logistics-website', 'investment-broker-website', 'real-estate-website', 'law-firm-website', 'celebrity-management-website', 'pet-website'] as $slug) {
            $this->assertDatabaseHas('platform_products', ['slug' => $slug]);
        }

        $this->assertDatabaseHas('platform_products', ['slug' => 'ng-domain-registration', 'status' => 'draft']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'agency-showcase-site']);

        $this->assertDatabaseHas('platform_products', ['slug' => 'domain-registration', 'status' => 'published']);
        $this->assertSame(1, PlatformProduct::query()->ofType(PlatformProductType::Domain)->where('status', 'published')->count());
        $this->assertSame(9, PlatformProduct::query()->ofType(PlatformProductType::WebsitePackage)->count());
    }

    public function test_retires_website_templates_and_network_products(): void
    {
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);
        Artisan::call('catalog:backfill-hierarchy');

        foreach ([
            ['slug' => 'corporate-landing-kit', 'title' => 'Corporate Landing Kit', 'type' => PlatformProductType::WebsiteTemplate],
            ['slug' => 'starter-vps-1gb', 'title' => 'Starter VPS 1GB', 'type' => PlatformProductType::Vps],
            ['slug' => 'residential-vpn-pro', 'title' => 'Residential VPN Pro', 'type' => PlatformProductType::Vpn],
            ['slug' => 'datacenter-proxy-pack', 'title' => 'Datacenter Proxy Pack', 'type' => PlatformProductType::Proxy],
            ['slug' => 'smtp-starter-10k', 'title' => 'SMTP Starter 10k', 'type' => PlatformProductType::Smtp],
            ['slug' => 'dedicated-ip-vpn', 'title' => 'Dedicated IP VPN', 'type' => PlatformProductType::Vpn],
            ['slug' => 'isp-proxy-bundle', 'title' => 'ISP Proxy Bundle', 'type' => PlatformProductType::Proxy],
            ['slug' => 'dedicated-smtp-ip', 'title' => 'Dedicated SMTP IP', 'type' => PlatformProductType::Smtp],
        ] as $row) {
            $product = new PlatformProduct;
            $product->forceFill([
                'slug' => $row['slug'],
                'title' => $row['title'],
                'product_type' => $row['type'],
                'short_description' => 'Test product',
                'description' => 'Test product',
                'status' => 'published',
                'base_price' => 10000,
                'provider' => 'manual',
                'fulfillment_mode' => 'manual',
            ])->save();
        }

        $website = ServiceCategory::query()->where('slug', 'website-services')->firstOrFail();

        $retiredTemplate = new ProductType;
        $retiredTemplate->forceFill([
            'slug' => 'website_template',
            'service_category_id' => $website->id,
            'name' => 'Website Templates',
            'sort_order' => 99,
            'is_active' => true,
        ])->save();

        PlatformCatalogTrim::apply();

        $this->assertDatabaseMissing('platform_products', ['slug' => 'dedicated-ip-vpn']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'isp-proxy-bundle']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'dedicated-smtp-ip']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'corporate-landing-kit']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'starter-vps-1gb']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'residential-vpn-pro']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'datacenter-proxy-pack']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'smtp-starter-10k']);

        $this->assertDatabaseMissing('product_types', ['slug' => 'website_template']);
        $this->assertDatabaseMissing('product_types', ['slug' => 'vps']);
        $this->assertDatabaseMissing('product_types', ['slug' => 'vpn']);
        $this->assertDatabaseMissing('product_types', ['slug' => 'proxy']);
        $this->assertDatabaseMissing('product_types', ['slug' => 'smtp']);

        $this->assertSame(0, PlatformProduct::query()->ofType(PlatformProductType::Vpn)->count());
        $this->assertSame(0, PlatformProduct::query()->ofType(PlatformProductType::Proxy)->count());
        $this->assertSame(0, PlatformProduct::query()->ofType(PlatformProductType::Smtp)->count());
        $this->assertSame(0, PlatformProduct::query()->ofType(PlatformProductType::WebsiteTemplate)->count());
        $this->assertSame(0, PlatformProduct::query()->ofType(PlatformProductType::Vps)->count());
    }

    public function test_retires_disallowed_email_virtual_phone_receipt_and_document_products(): void
    {
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);

        foreach ([
            ['slug' => 'team-email-5-seats', 'title' => 'Team Email 5 Seats', 'type' => PlatformProductType::Email],
            ['slug' => 'ng-virtual-number', 'title' => 'NG Virtual Number', 'type' => PlatformProductType::VirtualPhone],
            ['slug' => 'hr-policy-pack', 'title' => 'HR Policy Pack', 'type' => PlatformProductType::Document],
        ] as $row) {
            $product = new PlatformProduct;
            $product->forceFill([
                'slug' => $row['slug'],
                'title' => $row['title'],
                'product_type' => $row['type'],
                'short_description' => 'Test product',
                'description' => 'Test product',
                'status' => 'published',
                'base_price' => 10000,
                'provider' => 'manual',
                'fulfillment_mode' => 'manual',
            ])->save();
        }

        PlatformCatalogTrim::apply();

        $this->assertDatabaseHas('platform_products', ['slug' => 'business-email-starter']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'us-virtual-number']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'uk-virtual-number']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'sms-ready-number']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'employment-agreement']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'invoice-receipt-set']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'payment-receipt-template']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'nda-bundle']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'sales-contract-pack']);

        $this->assertDatabaseMissing('platform_products', ['slug' => 'team-email-5-seats']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'ng-virtual-number']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'hr-policy-pack']);

        $this->assertSame(1, PlatformProduct::query()->ofType(PlatformProductType::Email)->count());
        $this->assertSame(3, PlatformProduct::query()->ofType(PlatformProductType::VirtualPhone)->count());
        $this->assertSame(0, PlatformProduct::query()->ofType(PlatformProductType::Receipt)->count());
        $this->assertSame(6, PlatformProduct::query()->ofType(PlatformProductType::Document)->count());
    }

    public function test_retires_disallowed_social_media_products(): void
    {
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);

        foreach ([
            ['slug' => 'linkedin-lead-boost', 'title' => 'LinkedIn Lead Boost'],
            ['slug' => 'multi-platform-starter', 'title' => 'Multi-Platform Starter'],
        ] as $row) {
            $product = new PlatformProduct;
            $product->forceFill([
                'slug' => $row['slug'],
                'title' => $row['title'],
                'product_type' => PlatformProductType::SocialService,
                'short_description' => 'Test product',
                'description' => 'Test product',
                'status' => 'published',
                'base_price' => 10000,
                'provider' => 'manual',
                'fulfillment_mode' => 'manual',
            ])->save();
        }

        PlatformCatalogTrim::apply();

        $this->assertDatabaseHas('platform_products', ['slug' => 'instagram-growth-pack']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'tiktok-engagement-boost']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'youtube-views-lite']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'twitter-audience-pack']);
        $this->assertDatabaseHas('platform_products', ['slug' => 'facebook-growth-pack']);

        $this->assertDatabaseMissing('platform_products', ['slug' => 'linkedin-lead-boost']);
        $this->assertDatabaseMissing('platform_products', ['slug' => 'multi-platform-starter']);

        $this->assertSame(5, PlatformProduct::query()->ofType(PlatformProductType::SocialService)->count());
    }
}
