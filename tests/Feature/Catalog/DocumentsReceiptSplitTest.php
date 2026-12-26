<?php

namespace Tests\Feature\Catalog;

use App\Enums\PlatformProductType;
use App\Models\PlatformProduct;
use App\Models\ProductType;
use App\Models\ServiceCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DocumentsReceiptSplitTest extends TestCase
{
    use RefreshDatabase;

    public function test_receipts_are_listed_inside_the_documents_service(): void
    {
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);
        Artisan::call('catalog:backfill-hierarchy');

        $category = ServiceCategory::query()->where('slug', 'business-documents')->firstOrFail();
        $document = ProductType::query()->where('slug', 'document')->firstOrFail();

        $this->assertSame($category->id, $document->service_category_id);
        $this->assertSame('Documents', $document->name);
        $this->assertDatabaseMissing('product_types', ['slug' => 'receipt']);
        $this->assertDatabaseMissing('product_types', ['slug' => 'document_template']);

        $receiptProduct = PlatformProduct::query()->where('slug', 'invoice-receipt-set')->firstOrFail();
        $this->assertSame(PlatformProductType::Document, $receiptProduct->product_type);
        $this->assertSame($document->id, $receiptProduct->product_type_id);
    }

    public function test_documents_category_lists_documents_service_only(): void
    {
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);
        Artisan::call('catalog:backfill-hierarchy');

        $this->get(route('services.segment', 'business-documents'))
            ->assertOk()
            ->assertSee('Documents')
            ->assertDontSee('Document Templates')
            ->assertDontSee('Receipt Templates');
    }

    public function test_documents_page_includes_receipt_products(): void
    {
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);
        Artisan::call('catalog:backfill-hierarchy');

        $this->get(route('services.type', [
            'category' => 'business-documents',
            'service' => 'document',
        ]))
            ->assertOk()
            ->assertSee('Invoice & Receipt Set')
            ->assertSee('Payment Receipt Template')
            ->assertSee('Employment Agreement');
    }

    public function test_legacy_receipt_urls_redirect_to_documents(): void
    {
        $this->seed(\Database\Seeders\PlatformCatalogSeeder::class);
        Artisan::call('catalog:backfill-hierarchy');

        $this->get('/services/business-documents/receipt')
            ->assertRedirect(route('services.type', [
                'category' => 'business-documents',
                'service' => 'document',
            ]));

        $this->get('/templates')
            ->assertRedirect(route('services.type', [
                'category' => 'business-documents',
                'service' => 'document',
            ]));

        $this->get('/templates/invoice-receipt-set')
            ->assertRedirect(route('services.nested.show', [
                'category' => 'business-documents',
                'service' => 'document',
                'productSlug' => 'invoice-receipt-set',
            ]));

        $this->get('/document-templates')
            ->assertRedirect('/services/business-documents/document');
    }
}
