<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('platform_products')) {
            return;
        }

        $documentServiceId = Schema::hasTable('product_types')
            ? DB::table('product_types')->where('slug', 'document')->value('id')
            : null;

        if (Schema::hasTable('platform_categories')) {
            DB::table('platform_categories')
                ->where('product_type', 'receipt')
                ->update([
                    'product_type' => 'document',
                    'updated_at' => now(),
                ]);
        }

        $receiptSlugs = [
            'invoice-receipt-set',
            'payment-receipt-template',
            'sales-receipt-pack',
        ];

        $productUpdate = [
            'product_type' => 'document',
            'updated_at' => now(),
        ];
        if ($documentServiceId && Schema::hasColumn('platform_products', 'product_type_id')) {
            $productUpdate['product_type_id'] = $documentServiceId;
        }

        DB::table('platform_products')
            ->where(function ($query) use ($receiptSlugs) {
                $query->where('product_type', 'receipt')
                    ->orWhereIn('slug', $receiptSlugs);
            })
            ->update($productUpdate);

        if (Schema::hasTable('service_categories')) {
            $category = DB::table('service_categories')->where('slug', 'business-documents')->first();
            if ($category) {
                $updates = ['updated_at' => now()];
                if (in_array($category->name, ['Documents & Receipts', 'Documents and Receipts'], true)) {
                    $updates['name'] = 'Documents';
                }
                if (($category->short_description ?? null) === 'Receipt templates and editable business documents.') {
                    $updates['short_description'] = 'Receipts and editable business documents.';
                }
                if (($category->hero_title ?? null) === 'Documents & Receipts') {
                    $updates['hero_title'] = 'Documents';
                }
                if (($category->hero_subtitle ?? null) === 'Receipt templates and business documents ready to edit.') {
                    $updates['hero_subtitle'] = 'Receipts and business documents ready to edit.';
                }
                if (count($updates) > 1) {
                    DB::table('service_categories')->where('id', $category->id)->update($updates);
                }
            }
        }

        if (Schema::hasTable('product_types')) {
            $document = DB::table('product_types')->where('slug', 'document')->first();
            if ($document && ($document->short_description ?? null) === 'Contracts, HR, and legal document templates ready to customize.') {
                DB::table('product_types')->where('id', $document->id)->update([
                    'short_description' => 'Receipts, contracts, HR, and legal document templates ready to customize.',
                    'hero_subtitle' => 'Receipts, agreements, contracts, and HR templates you can edit after purchase.',
                    'updated_at' => now(),
                ]);
            }

            DB::table('product_types')->where('slug', 'receipt')->delete();
        }

        if (Schema::hasTable('catalog_page_contents')) {
            DB::table('catalog_page_contents')
                ->where('scope', 'group')
                ->where('key', 'business-documents')
                ->where('hero_title', 'Documents & Receipts')
                ->update([
                    'hero_title' => 'Documents',
                    'updated_at' => now(),
                ]);

            DB::table('catalog_page_contents')
                ->where('scope', 'type')
                ->where('key', 'receipt')
                ->delete();
        }
    }

    public function down(): void
    {
        // Receipt products stay inside Documents.
    }
};
