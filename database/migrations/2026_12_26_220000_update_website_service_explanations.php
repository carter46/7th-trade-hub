<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $websiteDescription = 'Scripts, templates, and custom websites.';
        $packageDescription = 'Scripts, templates, and custom websites with demos and support windows.';

        if (Schema::hasTable('service_categories')) {
            $website = DB::table('service_categories')->where('slug', 'website-services')->first();
            if ($website) {
                DB::table('service_categories')->where('id', $website->id)->update([
                    'short_description' => $websiteDescription,
                    'hero_subtitle' => $websiteDescription,
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('product_types')) {
            $packages = DB::table('product_types')->where('slug', 'website_package')->first();
            if ($packages) {
                DB::table('product_types')->where('id', $packages->id)->update([
                    'short_description' => $packageDescription,
                    'hero_subtitle' => $packageDescription,
                    'updated_at' => now(),
                ]);
            }
        }

        if (Schema::hasTable('catalog_page_contents')) {
            DB::table('catalog_page_contents')
                ->where('scope', 'group')
                ->where('key', 'website-services')
                ->update([
                    'short_description' => $websiteDescription,
                    'hero_subtitle' => $websiteDescription,
                    'updated_at' => now(),
                ]);

            DB::table('catalog_page_contents')
                ->where('scope', 'type')
                ->where('key', 'website_package')
                ->update([
                    'short_description' => $packageDescription,
                    'hero_subtitle' => $packageDescription,
                    'updated_at' => now(),
                ]);
        }
    }

    public function down(): void
    {
        // Website service explanations stay on the corrected copy.
    }
};
