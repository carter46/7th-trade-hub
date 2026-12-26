<?php

use App\Models\PlatformProduct;
use App\Models\PlatformProductVariant;
use App\Support\SocialEngagementCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_products') || ! Schema::hasTable('platform_product_variants')) {
            return;
        }

        foreach (SocialEngagementCatalog::platforms() as $slug => $platform) {
            $product = PlatformProduct::query()->where('slug', $slug)->first();
            if (! $product) {
                continue;
            }

            $product->forceFill([
                'title' => $platform['title'],
                'short_description' => $platform['short_description'],
            ])->save();

            $base = (float) $product->base_price;
            $keepSku = $slug.'-std';

            foreach ($platform['variants'] as $index => $variant) {
                $sku = $slug.'-'.$variant['sku_suffix'];
                $price = round($base * $variant['price_multiplier'], 2);

                PlatformProductVariant::query()->updateOrCreate(
                    [
                        'platform_product_id' => $product->id,
                        'sku' => $sku,
                    ],
                    [
                        'name' => $variant['name'],
                        'label' => $variant['name'],
                        'duration_months' => null,
                        'price' => $price,
                        'sort_order' => $index,
                        'is_default' => $index === 0,
                        'is_active' => true,
                    ]
                );
            }

            $standard = PlatformProductVariant::query()
                ->where('platform_product_id', $product->id)
                ->where(function ($query) use ($keepSku) {
                    $query->where('sku', $keepSku)
                        ->orWhere('name', 'Standard')
                        ->orWhere('label', 'Standard');
                })
                ->get();

            foreach ($standard as $variant) {
                if ($this->variantIsReferenced((int) $variant->id)) {
                    $variant->forceFill([
                        'is_active' => false,
                        'is_default' => false,
                    ])->save();
                } else {
                    $variant->delete();
                }
            }

            $lowest = $product->activeVariants()->orderBy('price')->value('price');
            if ($lowest !== null) {
                $product->forceFill(['base_price' => $lowest])->save();
            }
        }
    }

    public function down(): void
    {
        // Social platform names and engagement variants are the live catalog.
    }

    private function variantIsReferenced(int $variantId): bool
    {
        if (Schema::hasTable('order_items') && Schema::hasColumn('order_items', 'platform_product_variant_id')) {
            if (DB::table('order_items')->where('platform_product_variant_id', $variantId)->exists()) {
                return true;
            }
        }

        if (Schema::hasTable('user_tools') && Schema::hasColumn('user_tools', 'platform_product_variant_id')) {
            if (DB::table('user_tools')->where('platform_product_variant_id', $variantId)->exists()) {
                return true;
            }
        }

        return false;
    }
};
