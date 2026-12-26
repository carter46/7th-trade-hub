<?php

namespace Database\Seeders;

use App\Enums\PlatformProductType;
use App\Models\PlatformCategory;
use Illuminate\Database\Seeder;

class PlatformCategorySeeder extends Seeder
{
    public function run(): void
    {
        $trees = [
            PlatformProductType::WebsiteTemplate->value => [
                ['name' => 'Corporate', 'slug' => 'wt-corporate'],
                ['name' => 'Agency', 'slug' => 'wt-agency'],
                ['name' => 'Law', 'slug' => 'wt-law'],
                ['name' => 'Restaurant', 'slug' => 'wt-restaurant'],
                ['name' => 'Medical', 'slug' => 'wt-medical'],
            ],
            PlatformProductType::WebsitePackage->value => [
                ['name' => 'Starter Sites', 'slug' => 'wp-starter'],
                ['name' => 'Business Sites', 'slug' => 'wp-business'],
                ['name' => 'E-commerce Sites', 'slug' => 'wp-ecommerce'],
            ],
            PlatformProductType::Document->value => [
                ['name' => 'Invoice', 'slug' => 'rc-invoice'],
                ['name' => 'Payment', 'slug' => 'rc-payment'],
                ['name' => 'Sales', 'slug' => 'rc-sales'],
                ['name' => 'HR', 'slug' => 'doc-hr'],
                ['name' => 'Legal', 'slug' => 'doc-legal'],
                ['name' => 'Contracts', 'slug' => 'doc-contract'],
            ],
            PlatformProductType::VirtualPhone->value => [
                ['name' => 'US Numbers', 'slug' => 'phone-us'],
                ['name' => 'UK Numbers', 'slug' => 'phone-uk'],
                ['name' => 'NG Numbers', 'slug' => 'phone-ng'],
            ],
            PlatformProductType::Email->value => [
                ['name' => 'Business Mail', 'slug' => 'email-business'],
                ['name' => 'Team Mail', 'slug' => 'email-team'],
            ],
            PlatformProductType::SocialService->value => [
                ['name' => 'Growth', 'slug' => 'social-growth'],
                ['name' => 'Engagement', 'slug' => 'social-engagement'],
            ],
            PlatformProductType::Domain->value => [
                ['name' => 'Registration', 'slug' => 'domain-registration'],
                ['name' => 'Transfer', 'slug' => 'domain-transfer'],
            ],
        ];

        foreach ($trees as $type => $children) {
            $sort = 0;
            foreach ($children as $child) {
                PlatformCategory::firstOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'name' => $child['name'],
                        'product_type' => $type,
                        'parent_id' => null,
                        'sort_order' => $sort++,
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
