<?php

namespace Tests\Feature\Api\V1\Catalog;

use App\Enums\CategorySegment;
use App\Enums\ErrorCode;
use App\Enums\FileCollection;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoredFile;
use App\Models\Unit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_categories_tree_and_slug_detail_exclude_inactive(): void
    {
        $industrialRoot = Category::factory()->create([
            'segment' => CategorySegment::Industrial,
            'title' => 'پیچ صنعتی',
            'slug' => 'industrial-bolts',
            'display_order' => 1,
        ]);
        $industrialChild = Category::factory()->create([
            'parent_id' => $industrialRoot->id,
            'segment' => CategorySegment::Industrial,
            'title' => 'پیچ آلن',
            'slug' => 'allen-bolts',
        ]);
        Category::factory()->inactive()->create([
            'parent_id' => $industrialRoot->id,
            'segment' => CategorySegment::Industrial,
            'slug' => 'inactive-child',
        ]);
        Category::factory()->automotive()->create(['slug' => 'auto-parts']);

        $this->getJson('/api/v1/categories?segment=industrial')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'industrial-bolts')
            ->assertJsonCount(1, 'data.0.children')
            ->assertJsonPath('data.0.children.0.id', $industrialChild->id);

        $this->getJson('/api/v1/categories/industrial-bolts')
            ->assertOk()
            ->assertJsonPath('data.slug', 'industrial-bolts')
            ->assertJsonCount(1, 'data.children');

        $this->getJson('/api/v1/categories/inactive-child')
            ->assertNotFound()
            ->assertJsonPath('error.code', ErrorCode::NotFound->value);
    }

    public function test_products_support_multi_category_deduplication_spec_filter_normalization_and_sorting(): void
    {
        $parentCat = Category::factory()->create(['segment' => CategorySegment::Industrial, 'slug' => 'bolts']);
        $childCatA = Category::factory()->create(['parent_id' => $parentCat->id, 'slug' => 'hex-bolts']);
        $childCatB = Category::factory()->create(['parent_id' => $parentCat->id, 'slug' => 'flange-bolts']);
        $unit = Unit::factory()->create(['title' => 'عدد']);

        // Product attached to TWO child categories under the same parent
        $bolt = Product::factory()->create([
            'code' => '4018',
            'name' => 'پیچ شش‌گوش صنعتی',
            'slug' => 'hex-bolt-4018',
            'specs' => ['grade' => '8.8', 'standard' => 'DIN 933'],
        ]);
        $bolt->categories()->attach([
            $childCatA->id => ['is_primary' => true],
            $childCatB->id => ['is_primary' => false],
        ]);
        $bolt->units()->attach($unit->id, ['is_default' => true, 'conversion_rate' => 1]);

        $autoCat = Category::factory()->automotive()->create(['slug' => 'auto-nuts']);
        $nut = Product::factory()->create([
            'code' => 'AUTO-100',
            'name' => 'مهره چرخ خودرویی',
            'slug' => 'auto-nut-100',
            'specs' => ['grade' => '10', 'vehicle_model' => 'پراید'],
        ]);
        $nut->categories()->attach($autoCat->id, ['is_primary' => true]);
        $nut->units()->attach($unit->id, ['is_default' => true, 'conversion_rate' => 1]);

        Product::factory()->inactive()->create(['code' => 'HIDDEN', 'slug' => 'hidden-prod'])
            ->categories()->attach($parentCat->id, ['is_primary' => true]);

        // Acceptance #17: dual-category product appears in both child categories AND only ONCE in parent with include_children=true
        $this->getJson('/api/v1/products?category=hex-bolts')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?category=flange-bolts')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?category=bolts&include_children=true')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bolt->id)
            ->assertJsonPath('meta.total', 1);

        // include_children=false excludes child-only product from parent
        $this->getJson('/api/v1/products?category=bolts&include_children=false')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        // Persian digits search + spec[grade] JSONB filter + sort
        $this->getJson('/api/v1/products?q=۴۰۱۸&spec[grade]=8.8&sort=-code&per_page=10')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'hex-bolt-4018')
            ->assertJsonMissingPath('data.0.price')
            ->assertJsonMissingPath('data.0.unit_price');

        // Invalid sort parameter
        $this->getJson('/api/v1/products?sort=price')
            ->assertUnprocessable()
            ->assertJsonPath('error.code', ErrorCode::ValidationError->value)
            ->assertJsonStructure(['error' => ['fields' => ['sort']]]);
    }

    public function test_product_detail_by_slug_returns_categories_media_and_units_without_prices(): void
    {
        $category = Category::factory()->create(['slug' => 'fasteners']);
        $mainImage = StoredFile::factory()->create(['disk' => 'public', 'path' => 'products/main.jpg']);
        $datasheet = StoredFile::factory()->create(['disk' => 'public', 'path' => 'products/spec.pdf', 'mime' => 'application/pdf']);

        $product = Product::factory()->create([
            'slug' => 'bolt-din933-m10',
            'image_file_id' => $mainImage->id,
        ]);
        $product->categories()->attach($category->id, ['is_primary' => true]);
        $product->files()->attach($datasheet->id, [
            'collection' => FileCollection::Datasheet->value,
            'display_order' => 1,
        ]);

        $unit = Unit::factory()->create(['title' => 'بسته', 'is_active' => true]);
        $product->units()->attach($unit->id, ['is_default' => true, 'conversion_rate' => 50]);

        $this->getJson('/api/v1/products/bolt-din933-m10')
            ->assertOk()
            ->assertJsonPath('data.slug', 'bolt-din933-m10')
            ->assertJsonPath('data.categories.0.is_primary', true)
            ->assertJsonPath('data.image.uuid', $mainImage->uuid)
            ->assertJsonPath('data.datasheets.0.uuid', $datasheet->uuid)
            ->assertJsonPath('data.units.0.is_default', true)
            ->assertJsonMissingPath('data.price');

        $inactive = Product::factory()->inactive()->create(['slug' => 'inactive-bolt']);
        $inactive->categories()->attach($category->id, ['is_primary' => true]);

        $this->getJson('/api/v1/products/inactive-bolt')
            ->assertNotFound()
            ->assertJsonPath('error.code', ErrorCode::NotFound->value);
    }
}
