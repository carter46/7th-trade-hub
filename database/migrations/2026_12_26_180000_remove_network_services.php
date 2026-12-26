<?php

use App\Models\PlatformProduct;
use App\Support\PlatformCatalogTrim;
use App\Support\SortOrder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var list<string> */
    private array $retiredTypes = ['vpn', 'proxy', 'smtp', 'vps', 'rdp'];

    public function up(): void
    {
        PlatformCatalogTrim::apply();

        if (Schema::hasTable('platform_categories')) {
            DB::table('platform_categories')
                ->whereIn('product_type', $this->retiredTypes)
                ->delete();
        }

        if (Schema::hasTable('catalog_page_contents')) {
            DB::table('catalog_page_contents')
                ->where('scope', 'group')
                ->where('key', 'network-services')
                ->delete();

            DB::table('catalog_page_contents')
                ->where('scope', 'type')
                ->whereIn('key', $this->retiredTypes)
                ->delete();
        }

        if (Schema::hasTable('product_types')) {
            DB::table('product_types')
                ->whereIn('slug', $this->retiredTypes)
                ->delete();
        }

        if (Schema::hasTable('service_categories')) {
            DB::table('service_categories')
                ->where(function ($query) {
                    $query->where('slug', 'network-services');
                    if (Schema::hasColumn('service_categories', 'key')) {
                        $query->orWhere('key', 'network');
                    }
                })
                ->delete();

            $website = DB::table('service_categories')->where('slug', 'website-services')->first();
            if ($website) {
                $updates = ['updated_at' => now()];
                if (in_array($website->short_description ?? null, [
                    'Hosted packages and domain services.',
                    'Hosted website packages and domain services.',
                ], true)) {
                    $updates['short_description'] = 'Scripts, templates, and custom websites.';
                }
                if (in_array($website->hero_subtitle ?? null, [
                    'From hosted packages to domains, build your web presence.',
                    'Hosted packages and domain services.',
                ], true)) {
                    $updates['hero_subtitle'] = 'Scripts, templates, and custom websites, plus domain services.';
                }
                if (count($updates) > 1) {
                    DB::table('service_categories')->where('id', $website->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('product_types')) {
            $packages = DB::table('product_types')->where('slug', 'website_package')->first();
            if ($packages && in_array($packages->short_description ?? null, [
                'Hosted website packages with demos and support windows.',
            ], true)) {
                DB::table('product_types')->where('id', $packages->id)->update([
                    'short_description' => 'Scripts, templates, and custom websites with demos and support windows.',
                    'hero_subtitle' => 'Choose from scripts, templates, and custom websites.',
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('platform_products')) {
            SortOrder::normalize(
                PlatformProduct::query()
                    ->whereHas('productType.serviceCategory', fn ($q) => $q->system())
            );
        }

        if (Schema::hasTable('product_types')) {
            SortOrder::normalize(
                \App\Models\ProductType::query()->whereHas('serviceCategory', fn ($q) => $q->system())
            );
        }

        if (Schema::hasTable('service_categories')) {
            SortOrder::normalize(
                \App\Models\ServiceCategory::query()->system()
            );
        }
    }

    public function down(): void
    {
        // Network services are intentionally not restored.
    }
};
