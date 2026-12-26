<?php

namespace Database\Seeders;

use App\Enums\PlatformProductStatus;
use App\Enums\PlatformProductType;
use App\Models\PlatformCategory;
use App\Models\PlatformProduct;
use App\Models\PlatformProductImage;
use App\Models\PlatformProductVariant;
use App\Support\SocialEngagementCatalog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PlatformCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            PlatformProductType::VirtualPhone->value => [
                'US Virtual Number', 'UK Virtual Number', 'SMS-Ready Number',
            ],
            PlatformProductType::Email->value => [
                'Business Email Starter',
            ],
            PlatformProductType::SocialService->value => [
                ['title' => 'Instagram', 'slug' => 'instagram-growth-pack'],
                ['title' => 'TikTok', 'slug' => 'tiktok-engagement-boost'],
                ['title' => 'YouTube', 'slug' => 'youtube-views-lite'],
                ['title' => 'Twitter', 'slug' => 'twitter-audience-pack'],
                ['title' => 'Facebook', 'slug' => 'facebook-growth-pack'],
            ],
            PlatformProductType::Domain->value => [
                'Domain Registration',
            ],
            PlatformProductType::WebsitePackage->value => [
                'Online banking v1',
                'Online banking v2',
                'Online banking v3',
                'Shipment and logistics website',
                'Investment broker website',
                'Real estate website',
                'Law firm website',
                'Celebrity management website',
                'Pet website',
            ],
            PlatformProductType::Document->value => [
                'Employment Agreement', 'NDA Bundle', 'Sales Contract Pack',
                'Invoice & Receipt Set', 'Payment Receipt Template', 'Sales Receipt Pack',
            ],
        ];

        $categoryMap = [
            PlatformProductType::WebsitePackage->value => array_fill(0, 9, 'wp-starter'),
            PlatformProductType::Document->value => ['doc-hr', 'doc-legal', 'doc-contract', 'rc-invoice', 'rc-payment', 'rc-sales'],
            PlatformProductType::VirtualPhone->value => ['phone-us', 'phone-uk', 'phone-us'],
            PlatformProductType::Email->value => ['email-business'],
            PlatformProductType::SocialService->value => ['social-growth', 'social-engagement', 'social-growth', 'social-engagement', 'social-growth'],
            PlatformProductType::Domain->value => ['domain-registration'],
        ];

        $websiteIndustries = [
            'shipment-and-logistics-website' => 'Logistics',
            'real-estate-website' => 'Real Estate',
            'law-firm-website' => 'Legal',
            'celebrity-management-website' => 'Entertainment',
            'pet-website' => 'Pets',
        ];

        foreach ($catalog as $type => $titles) {
            foreach ($titles as $i => $entry) {
                $title = is_array($entry) ? (string) $entry['title'] : (string) $entry;
                $slug = is_array($entry)
                    ? (string) $entry['slug']
                    : ($type === PlatformProductType::Domain->value
                        ? 'domain-registration'
                        : Str::slug($title));
                $categoryId = null;
                if (Schema::hasTable('platform_categories') && isset($categoryMap[$type][$i])) {
                    $categoryId = PlatformCategory::where('slug', $categoryMap[$type][$i])->value('id');
                }

                $base = 5000 + ($i * 2500);
                if (in_array($type, [PlatformProductType::WebsitePackage->value, PlatformProductType::Vps->value], true)) {
                    $base = 15000 + ($i * 5000);
                }
                if ($type === PlatformProductType::Domain->value) {
                    $base = 0;
                }

                $attrs = [
                    'product_type' => $type,
                    'title' => $title,
                    'short_description' => $type === PlatformProductType::SocialService->value
                        ? (SocialEngagementCatalog::platforms()[$slug]['short_description'] ?? "Ready-to-use {$title} from 7th Trade Hub.")
                        : "Ready-to-use {$title} from 7th Trade Hub.",
                    'description' => "Get started quickly with {$title}. Includes setup guidance, support, and clear deliverables. Admin can edit or remove this seeded product anytime.",
                    'status' => PlatformProductStatus::Published,
                    'is_featured' => $i < 2,
                    'sort_order' => $i,
                    'hero_image' => null,
                    'demo_url' => $type === PlatformProductType::WebsitePackage->value ? 'https://example.com/demo/'.$slug : null,
                    'demo_username' => $type === PlatformProductType::WebsitePackage->value ? 'demo@7thtrade.local' : null,
                    'demo_password' => $type === PlatformProductType::WebsitePackage->value ? 'DemoPass123!' : null,
                    'industry' => $type === PlatformProductType::WebsitePackage->value
                        ? ($websiteIndustries[$slug] ?? 'Finance')
                        : null,
                    'framework' => $type === PlatformProductType::WebsitePackage->value ? 'Laravel' : null,
                    'is_responsive' => true,
                    'is_seo_ready' => $type === PlatformProductType::WebsitePackage->value,
                    'support_period' => $type === PlatformProductType::WebsitePackage->value ? '30 days' : null,
                    'features' => ['Fast setup', 'NGN wallet checkout', 'Email support'],
                    'requirements' => ['Active 7th Trade Hub account', 'Funded wallet for purchase'],
                    'whats_included' => ['Product access', 'Basic setup guide', 'Support window'],
                    'faqs' => [
                        ['q' => 'How fast is delivery?', 'a' => 'Most digital products are available right after payment.'],
                        ['q' => 'Can I get a refund?', 'a' => 'Refunds follow our support policy for unused digital goods.'],
                    ],
                    'support_text' => 'Open a support ticket from your dashboard if you need help.',
                    'base_price' => $base,
                    'meta' => $type === PlatformProductType::Domain->value ? [
                        'domain_markup_percent' => 15,
                        'domain_fx_policy' => ['usd_ngn_rate' => 1600],
                    ] : null,
                    'provider' => $type === PlatformProductType::Domain->value ? 'domain_provider' : 'manual',
                    'fulfillment_mode' => 'manual',
                    'auto_renew' => false,
                ];

                if (Schema::hasColumn('platform_products', 'platform_category_id')) {
                    $attrs['platform_category_id'] = $categoryId;
                }

                $product = PlatformProduct::query()->where('slug', $slug)->first();
                if (! $product) {
                    $product = new PlatformProduct;
                    $product->forceFill(array_merge(['slug' => $slug], $attrs))->save();
                }

                $this->seedVariants($product, $type, (float) $product->base_price);
                $this->seedGallery($product);
            }
        }
    }

    private function seedVariants(PlatformProduct $product, string $type, float $base): void
    {
        $needsDuration = in_array($type, [
            PlatformProductType::WebsitePackage->value,
            PlatformProductType::VirtualPhone->value,
            PlatformProductType::Email->value,
        ], true);

        if ($type === PlatformProductType::SocialService->value) {
            $platform = SocialEngagementCatalog::platforms()[$product->slug] ?? null;
            if (! $platform) {
                return;
            }

            foreach ($platform['variants'] as $index => $variant) {
                PlatformProductVariant::firstOrCreate(
                    ['sku' => $product->slug.'-'.$variant['sku_suffix']],
                    [
                        'platform_product_id' => $product->id,
                        'name' => $variant['name'],
                        'label' => $variant['name'],
                        'duration_months' => null,
                        'price' => round($base * $variant['price_multiplier'], 2),
                        'sort_order' => $index,
                        'is_default' => $index === 0,
                        'is_active' => true,
                    ]
                );
            }

            return;
        }

        if ($type === PlatformProductType::Domain->value) {
            PlatformProductVariant::firstOrCreate(
                ['sku' => $product->slug.'-std'],
                [
                    'platform_product_id' => $product->id,
                    'name' => 'Standard',
                    'label' => 'Standard',
                    'duration_months' => null,
                    'price' => 0,
                    'sort_order' => 0,
                    'is_default' => true,
                    'is_active' => true,
                ]
            );

            return;
        }

        if (! $needsDuration) {
            // Non-destructive: never overwrite admin-edited prices/names on re-seed.
            PlatformProductVariant::firstOrCreate(
                ['sku' => $product->slug.'-std'],
                [
                    'platform_product_id' => $product->id,
                    'name' => 'Standard',
                    'label' => 'Standard',
                    'duration_months' => null,
                    'price' => $base,
                    'sort_order' => 0,
                    'is_default' => true,
                    'is_active' => true,
                ]
            );

            return;
        }

        $plans = [
            [1, '1 Month', 1.0],
            [3, '3 Months', 2.7],
            [6, '6 Months', 5.0],
            [12, '1 Year', 9.0],
        ];

        foreach ($plans as $index => [$months, $label, $mult]) {
            PlatformProductVariant::firstOrCreate(
                ['sku' => $product->slug.'-'.$months.'m'],
                [
                    'platform_product_id' => $product->id,
                    'name' => $label,
                    'label' => $label,
                    'duration_months' => $months,
                    'price' => round($base * $mult, 2),
                    'sort_order' => $index,
                    'is_default' => $index === 0,
                    'is_active' => true,
                ]
            );
        }
    }

    private function seedGallery(PlatformProduct $product): void
    {
        if ($product->product_type !== PlatformProductType::WebsitePackage) {
            return;
        }

        foreach ([1, 2, 3] as $n) {
            PlatformProductImage::updateOrCreate(
                [
                    'platform_product_id' => $product->id,
                    'path' => '/assets/images/Image_ro410gro410gro41.png',
                    'sort_order' => $n,
                ],
                ['alt' => $product->title.' screenshot '.$n]
            );
        }
    }
}
