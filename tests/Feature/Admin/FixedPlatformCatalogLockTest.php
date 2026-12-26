<?php

namespace Tests\Feature\Admin;

use App\Enums\PlatformProductStatus;
use App\Enums\PlatformProductType;
use App\Models\PlatformProduct;
use App\Models\PlatformProductVariant;
use App\Models\ProductType;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class FixedPlatformCatalogLockTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(): void
    {
        Artisan::call('catalog:backfill-hierarchy');

        $email = ProductType::query()->where('slug', 'email')->firstOrFail();
        $product = $this->forceCreatePlatformProduct([
            'product_type_id' => $email->id,
            'product_type' => PlatformProductType::Email,
            'title' => 'Business Email',
            'slug' => 'business-email-lock-test',
            'short_description' => 'Test email',
            'description' => 'Long description',
            'status' => PlatformProductStatus::Published,
            'base_price' => 5000,
            'sort_order' => 1,
            'provider' => 'manual',
            'fulfillment_mode' => 'manual',
            'auto_renew' => false,
        ]);
        PlatformProductVariant::query()->create([
            'platform_product_id' => $product->id,
            'name' => '1 Month',
            'price' => 5000,
            'duration_months' => 1,
            'is_default' => true,
            'is_active' => true,
            'sort_order' => 0,
        ]);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('admin');

        return $admin;
    }

    public function test_categories_receive_permanent_keys_from_backfill(): void
    {
        $this->seedCatalog();

        $this->assertDatabaseHas('service_categories', [
            'slug' => 'communication',
            'key' => 'communication',
        ]);
        $this->assertDatabaseHas('service_categories', [
            'slug' => 'website-services',
            'key' => 'website',
        ]);
        $this->assertDatabaseMissing('service_categories', ['slug' => 'network-services']);
        $this->assertSame(4, ServiceCategory::query()->system()->count());
    }

    public function test_admin_cannot_create_or_delete_category(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post('/admin/service-categories', [
                'name' => 'Fake Category',
                'mode' => 'catalog',
            ])
            ->assertStatus(405);

        $this->assertDatabaseMissing('service_categories', ['name' => 'Fake Category']);

        $category = ServiceCategory::query()->where('key', 'communication')->firstOrFail();
        $this->actingAs($admin)
            ->delete('/admin/service-categories/'.$category->id)
            ->assertStatus(405);

        $this->assertDatabaseHas('service_categories', ['id' => $category->id]);
    }

    public function test_admin_can_rename_and_toggle_category(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();
        $category = ServiceCategory::query()->where('key', 'communication')->firstOrFail();
        $slug = $category->slug;

        $this->actingAs($admin)
            ->put(route('admin.service-categories.update', $category), [
                'name' => 'Communication Hub',
                'is_active' => '1',
                'sort_order' => $category->sort_order,
            ])
            ->assertRedirect(route('admin.service-categories'));

        $category->refresh();
        $this->assertSame('Communication Hub', $category->name);
        $this->assertSame($slug, $category->slug);
        $this->assertSame('communication', $category->key);

        $this->actingAs($admin)
            ->post(route('admin.service-categories.toggle', $category))
            ->assertRedirect();

        $this->assertFalse($category->fresh()->is_active);
    }

    public function test_admin_can_rename_and_toggle_service(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();
        $service = ProductType::query()->where('slug', 'email')->firstOrFail();
        $categoryId = $service->service_category_id;

        $this->actingAs($admin)
            ->put(route('admin.services.update', $service), [
                'name' => 'Email Renamed',
                'is_active' => '1',
                'sort_order' => $service->sort_order,
                'slug' => 'hacked-slug',
                'service_category_id' => 999,
            ])
            ->assertRedirect(route('admin.services'));

        $service->refresh();
        $this->assertSame('Email Renamed', $service->name);
        $this->assertSame('email', $service->slug);
        $this->assertSame($categoryId, $service->service_category_id);

        $this->actingAs($admin)
            ->post(route('admin.services.toggle', $service))
            ->assertRedirect();

        $this->assertFalse($service->fresh()->is_active);
    }

    public function test_admin_cannot_create_or_delete_service_or_product(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();
        $service = ProductType::query()->where('slug', 'email')->firstOrFail();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/services', [
                'name' => 'Fake Service',
                'service_category_id' => 1,
            ])
            ->assertStatus(405);
        $this->assertDatabaseMissing('product_types', ['name' => 'Fake Service']);

        $this->actingAs($admin)
            ->delete('/admin/services/'.$service->id)
            ->assertStatus(405);
        $this->assertDatabaseHas('product_types', ['id' => $service->id]);

        $this->actingAs($admin)
            ->post('/admin/platform-products', [
                'title' => 'Fake Product',
            ])
            ->assertStatus(405);
        $this->assertDatabaseMissing('platform_products', ['title' => 'Fake Product']);

        $this->actingAs($admin)
            ->delete('/admin/platform-products/'.$product->id)
            ->assertStatus(405);
        $this->assertDatabaseHas('platform_products', ['id' => $product->id]);
    }

    public function test_admin_can_update_product_title_price_and_variant_price(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();
        $variant = $product->variants()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.platform-products.update', $product), [
                'title' => 'Business Email Plus',
                'short_description' => 'Updated short',
                'description' => 'Updated long',
                'status' => 'published',
                'sort_order' => $product->sort_order,
                'variants_sync' => '1',
                'variants' => [
                    ['id' => $variant->id, 'name' => $variant->name, 'price' => 5500, 'description' => 'Best for home use'],
                ],
            ])
            ->assertRedirect(route('admin.platform-products.edit', $product));

        $product->refresh();
        $this->assertSame('Business Email Plus', $product->title);
        $this->assertEquals(5500.0, (float) $product->base_price);
        $this->assertEquals(5500.0, (float) $variant->fresh()->price);
        $this->assertSame('Best for home use', $variant->fresh()->description);
        $this->assertSame('business-email-lock-test', $product->slug);
    }

    public function test_admin_can_toggle_product_featured_and_deactivate(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();
        $product->update(['is_featured' => true]);
        $variant = $product->variants()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.platform-products.update', $product), [
                'title' => $product->title,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'status' => 'published',
                'sort_order' => $product->sort_order,
                // is_featured omitted = unchecked on edit form
                'variants_sync' => '1',
                'variants' => [
                    ['id' => $variant->id, 'name' => $variant->name, 'price' => $variant->price],
                ],
            ])
            ->assertRedirect(route('admin.platform-products.edit', $product));

        $this->assertFalse($product->fresh()->is_featured);

        $this->actingAs($admin)
            ->put(route('admin.platform-products.update', $product->fresh()), [
                'title' => $product->title,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'status' => 'published',
                'sort_order' => $product->fresh()->sort_order,
                'is_featured' => '1',
                'variants_sync' => '1',
                'variants' => [
                    ['id' => $variant->id, 'name' => $variant->name, 'price' => $variant->price],
                ],
            ])
            ->assertRedirect(route('admin.platform-products.edit', $product));

        $this->assertTrue($product->fresh()->is_featured);

        $this->actingAs($admin)
            ->post(route('admin.platform-products.toggle', $product))
            ->assertRedirect();

        $this->assertSame(PlatformProductStatus::Draft, $product->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.platform-products.toggle', $product->fresh()))
            ->assertRedirect();

        $this->assertSame(PlatformProductStatus::Published, $product->fresh()->status);
    }

    public function test_admin_cannot_change_provider_or_reparent_product(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();
        $phone = ProductType::query()->where('slug', 'virtual_phone')->firstOrFail();
        $variant = $product->variants()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.platform-products.update', $product), [
                'title' => $product->title,
                'short_description' => $product->short_description,
                'description' => $product->description,
                'status' => 'published',
                'sort_order' => $product->sort_order,
                'provider' => 'hacked-provider',
                'provider_sku' => 'HACK',
                'fulfillment_mode' => 'api',
                'auto_renew' => '1',
                'product_type_id' => $phone->id,
                'slug' => 'hacked-slug',
                'variants_sync' => '1',
                'variants' => [
                    ['id' => $variant->id, 'name' => 'Hacked Name', 'price' => 5000],
                ],
            ])
            ->assertRedirect(route('admin.platform-products.edit', $product));

        $product->refresh();
        $this->assertSame('manual', $product->provider);
        $this->assertNull($product->provider_sku);
        $this->assertSame('manual', $product->fulfillment_mode);
        $this->assertFalse((bool) $product->auto_renew);
        $this->assertSame('business-email-lock-test', $product->slug);
        $this->assertNotSame($phone->id, $product->product_type_id);
        $this->assertSame('Hacked Name', $variant->fresh()->name);
    }

    public function test_unknown_variant_id_is_rejected(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();
        $variant = $product->variants()->firstOrFail();

        $this->actingAs($admin)
            ->from(route('admin.platform-products.edit', $product))
            ->put(route('admin.platform-products.update', $product), [
                'title' => $product->title,
                'status' => 'published',
                'sort_order' => $product->sort_order,
                'variants_sync' => '1',
                'variants' => [
                    ['id' => $variant->id, 'name' => $variant->name, 'price' => 5000],
                    ['id' => 999999, 'name' => 'Fake', 'price' => 100],
                ],
            ])
            ->assertSessionHasErrors('variants');

        $this->assertSame(1, $product->variants()->count());
    }

    public function test_admin_can_add_and_remove_product_variants(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();
        $keep = $product->variants()->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.platform-products.update', $product), [
                'title' => $product->title,
                'status' => 'published',
                'sort_order' => $product->sort_order,
                'variants_sync' => '1',
                'variants' => [
                    [
                        'id' => $keep->id,
                        'name' => '1 Month',
                        'price' => 5000,
                        'duration_months' => 1,
                    ],
                    [
                        'id' => '',
                        'name' => '3 Months',
                        'price' => 12000,
                        'duration_months' => 3,
                        'description' => 'Quarterly plan',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.platform-products.edit', $product));

        $product->refresh();
        $this->assertSame(2, $product->variants()->count());
        $this->assertEquals(5000.0, (float) $product->base_price);
        $added = $product->variants()->where('name', '3 Months')->first();
        $this->assertNotNull($added);
        $this->assertEquals(12000.0, (float) $added->price);
        $this->assertEquals(3, $added->duration_months);

        $this->actingAs($admin)
            ->put(route('admin.platform-products.update', $product->fresh()), [
                'title' => $product->title,
                'status' => 'published',
                'sort_order' => $product->fresh()->sort_order,
                'variants_sync' => '1',
                'variants' => [
                    [
                        'id' => $added->id,
                        'name' => '3 Months',
                        'price' => 11000,
                        'duration_months' => 3,
                    ],
                ],
            ])
            ->assertRedirect(route('admin.platform-products.edit', $product));

        $this->assertSame(1, $product->variants()->count());
        $this->assertNull(PlatformProductVariant::query()->find($keep->id));
        $this->assertEquals(11000.0, (float) $product->fresh()->base_price);
        $this->assertEquals(11000.0, (float) $added->fresh()->price);
    }

    public function test_inactive_category_hides_products_from_public(): void
    {
        $this->seedCatalog();
        $category = ServiceCategory::query()->where('key', 'communication')->firstOrFail();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();

        $this->get(route('services.nested.show', [
            'category' => 'communication',
            'service' => 'email',
            'productSlug' => $product->slug,
        ]))->assertOk();

        $category->update(['is_active' => false]);

        $this->get(route('services.segment', 'communication'))->assertNotFound();
        $this->get(route('services.nested.show', [
            'category' => 'communication',
            'service' => 'email',
            'productSlug' => $product->slug,
        ]))->assertNotFound();
    }

    public function test_inactive_service_hides_products_while_category_stays_active(): void
    {
        $this->seedCatalog();
        $service = ProductType::query()->where('slug', 'email')->firstOrFail();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();

        $service->update(['is_active' => false]);

        $this->get(route('services.segment', 'communication'))->assertOk();
        $this->get(route('services.type', [
            'category' => 'communication',
            'service' => 'email',
        ]))->assertNotFound();
        $this->get(route('services.show', [
            'type' => 'email',
            'productSlug' => $product->slug,
        ]))->assertNotFound();
    }

    public function test_draft_product_hidden_from_public_but_listed_in_admin(): void
    {
        $this->seedCatalog();
        $admin = $this->admin();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();

        $product->update(['status' => PlatformProductStatus::Draft]);

        $this->get(route('services.show', [
            'type' => 'email',
            'productSlug' => $product->slug,
        ]))->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.platform-products', ['status' => 'draft']))
            ->assertOk()
            ->assertSee('Business Email');
    }

    public function test_category_reactivation_does_not_reactivate_inactive_children(): void
    {
        $this->seedCatalog();
        $category = ServiceCategory::query()->where('key', 'communication')->firstOrFail();
        $service = ProductType::query()->where('slug', 'email')->firstOrFail();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();

        $service->update(['is_active' => false]);
        $product->update(['status' => PlatformProductStatus::Draft]);
        $category->update(['is_active' => false]);

        $category->update(['is_active' => true]);

        $this->assertFalse($service->fresh()->is_active);
        $this->assertSame(PlatformProductStatus::Draft, $product->fresh()->status);

        $this->get(route('services.show', [
            'type' => 'email',
            'productSlug' => $product->slug,
        ]))->assertNotFound();

        $service->update(['is_active' => true]);
        $this->get(route('services.show', [
            'type' => 'email',
            'productSlug' => $product->slug,
        ]))->assertNotFound();

        $product->update(['status' => PlatformProductStatus::Published]);
        $this->get(route('services.nested.show', [
            'category' => 'communication',
            'service' => 'email',
            'productSlug' => $product->slug,
        ]))->assertOk();
    }

    public function test_backfill_preserves_category_and_service_cms_names(): void
    {
        Artisan::call('catalog:backfill-hierarchy');
        $category = ServiceCategory::query()->where('key', 'communication')->firstOrFail();
        $service = ProductType::query()->where('slug', 'email')->firstOrFail();

        $category->update(['name' => 'Custom Communication Label']);
        $service->update(['name' => 'Custom Email Label']);

        Artisan::call('catalog:backfill-hierarchy');

        $this->assertSame('Custom Communication Label', $category->fresh()->name);
        $this->assertSame('Custom Email Label', $service->fresh()->name);
        $this->assertSame('communication', $category->fresh()->key);
        $this->assertSame('email', $service->fresh()->slug);
    }

    public function test_key_migration_aborts_on_slug_mismatch(): void
    {
        Artisan::call('catalog:backfill-hierarchy');
        DB::table('service_categories')->where('id', 1)->update(['slug' => 'tampered-slug']);

        $migration = require database_path('migrations/2026_08_29_000100_add_key_to_service_categories.php');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('preflight failed');
        $migration->up();
    }

    public function test_retired_trust_escrow_segment_permanently_redirects_to_services(): void
    {
        Artisan::call('catalog:backfill-hierarchy');

        $this->assertDatabaseMissing('service_categories', ['slug' => 'trust-escrow']);

        $this->get(route('services.segment', 'trust-escrow'))
            ->assertStatus(301)
            ->assertRedirect(route('services'));
    }

    public function test_mass_assignment_ignores_locked_identity_fields(): void
    {
        $this->seedCatalog();
        $product = PlatformProduct::query()->where('slug', 'business-email-lock-test')->firstOrFail();
        $phone = ProductType::query()->where('slug', 'virtual_phone')->firstOrFail();

        $product->update([
            'title' => 'Still Email',
            'slug' => 'should-not-change',
            'product_type_id' => $phone->id,
            'provider' => 'evil',
        ]);

        $product->refresh();
        $this->assertSame('Still Email', $product->title);
        $this->assertSame('business-email-lock-test', $product->slug);
        $this->assertNotSame($phone->id, $product->product_type_id);
        $this->assertSame('manual', $product->provider);
    }

    public function test_service_sort_shift_and_rejects_out_of_range(): void
    {
        Artisan::call('catalog:backfill-hierarchy');
        $admin = $this->admin();

        $email = ProductType::query()->where('slug', 'email')->firstOrFail();
        $social = ProductType::query()->where('slug', 'social_service')->firstOrFail();

        \App\Support\SortOrder::normalize(
            ProductType::query()->whereHas('serviceCategory', fn ($q) => $q->system())
        );
        $email->refresh();
        $social->refresh();

        $emailOrder = (int) $email->sort_order;
        $socialOrder = (int) $social->sort_order;
        $this->assertNotSame($emailOrder, $socialOrder);

        $siblingMax = ProductType::query()
            ->whereHas('serviceCategory', fn ($q) => $q->system())
            ->count();

        $orders = ProductType::query()
            ->whereHas('serviceCategory', fn ($q) => $q->system())
            ->pluck('sort_order')
            ->map(fn ($v) => (int) $v)
            ->sort()
            ->values()
            ->all();
        $this->assertSame(range(1, $siblingMax), $orders);

        $this->actingAs($admin)
            ->put(route('admin.services.update', $email), [
                'name' => $email->name,
                'is_active' => '1',
                'sort_order' => $socialOrder,
            ])
            ->assertRedirect(route('admin.services'));

        $this->assertSame($socialOrder, (int) $email->fresh()->sort_order);
        $this->assertNotSame($socialOrder, (int) $social->fresh()->sort_order);

        $this->actingAs($admin)
            ->from(route('admin.services.edit', $email))
            ->put(route('admin.services.update', $email), [
                'name' => $email->name,
                'is_active' => '1',
                'sort_order' => $siblingMax + 5,
            ])
            ->assertSessionHasErrors('sort_order');
    }

    public function test_product_sort_is_globally_unique_after_normalize(): void
    {
        Artisan::call('catalog:backfill-hierarchy');
        $email = ProductType::query()->where('slug', 'email')->firstOrFail();
        $phone = ProductType::query()->where('slug', 'virtual_phone')->firstOrFail();

        $this->forceCreatePlatformProduct([
            'product_type_id' => $email->id,
            'product_type' => PlatformProductType::Email,
            'title' => 'Email A',
            'slug' => 'email-a-global-sort',
            'status' => PlatformProductStatus::Published,
            'base_price' => 1000,
            'sort_order' => 0,
        ]);
        $this->forceCreatePlatformProduct([
            'product_type_id' => $phone->id,
            'product_type' => PlatformProductType::VirtualPhone,
            'title' => 'Phone A',
            'slug' => 'phone-a-global-sort',
            'status' => PlatformProductStatus::Published,
            'base_price' => 1000,
            'sort_order' => 0,
        ]);

        Artisan::call('catalog:backfill-hierarchy');

        $orders = PlatformProduct::query()
            ->whereHas('productType.serviceCategory', fn ($q) => $q->system())
            ->pluck('sort_order')
            ->map(fn ($v) => (int) $v)
            ->sort()
            ->values()
            ->all();

        $this->assertSame(range(1, count($orders)), $orders);
        $this->assertSame(count($orders), count(array_unique($orders)));
    }

    public function test_category_sort_shift_updates_public_hub_order(): void
    {
        Artisan::call('catalog:backfill-hierarchy');
        $admin = $this->admin();

        \App\Support\SortOrder::normalize(ServiceCategory::query()->system());

        $website = ServiceCategory::query()->where('key', 'website')->firstOrFail();
        $max = ServiceCategory::query()->system()->count();

        $this->actingAs($admin)
            ->put(route('admin.service-categories.update', $website), [
                'name' => $website->name,
                'is_active' => '1',
                'sort_order' => $max,
            ])
            ->assertRedirect(route('admin.service-categories'));

        $ordered = ServiceCategory::query()->system()->orderBy('sort_order')->pluck('key')->all();
        $this->assertSame('website', end($ordered));

        $response = $this->get(route('services'));
        $response->assertOk();
        $html = $response->getContent();
        $html = substr($html, (int) strpos($html, '<main'));
        $posCommunication = strpos($html, 'Communication');
        $posWebsite = strpos($html, 'Website Services');
        $this->assertNotFalse($posCommunication);
        $this->assertNotFalse($posWebsite);
        $this->assertStringNotContainsString('Network Services', $html);
        $this->assertLessThan($posWebsite, $posCommunication);
    }
}