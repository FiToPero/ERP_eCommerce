<?php

namespace Tests\Feature;

use App\Models\CategoryWebEcommerce;
use App\Models\CategoryWebVenta;
use App\Services\CategoryHierarchy;
use Database\Seeders\FactoriesSeeders\CategoryWebEcommerceSeeder;
use Database\Seeders\FactoriesSeeders\CategoryWebVentaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CategoryHierarchyTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_options_show_full_paths_without_a_50_option_limit(): void
    {
        $root = CategoryWebEcommerce::factory()->create(['name' => 'Electrónica']);
        $child = CategoryWebEcommerce::factory()->childOf($root)->create(['name' => 'Computación']);
        $leaf = CategoryWebEcommerce::factory()->childOf($child)->create(['name' => 'Portátiles']);
        CategoryWebEcommerce::factory()->count(55)->create();

        $options = app(CategoryHierarchy::class)->parentOptions();
        $this->assertSame('Electrónica', $options[$root->id]);
        $this->assertSame('Electrónica → Computación', $options[$child->id]);
        $this->assertSame('Electrónica → Computación → Portátiles', $options[$leaf->id]);
        $this->assertCount(58, $options);
    }

    public function test_parent_options_exclude_own_branch(): void
    {
        $root = CategoryWebEcommerce::factory()->create(['name' => 'Root']);
        $child = CategoryWebEcommerce::factory()->childOf($root)->create(['name' => 'Child']);
        $leaf = CategoryWebEcommerce::factory()->childOf($child)->create(['name' => 'Leaf']);
        $other = CategoryWebEcommerce::factory()->create(['name' => 'Other']);

        $options = app(CategoryHierarchy::class)->parentOptions($child);
        $this->assertArrayHasKey($root->id, $options);
        $this->assertArrayHasKey($other->id, $options);
        $this->assertArrayNotHasKey($child->id, $options);
        $this->assertArrayNotHasKey($leaf->id, $options);
    }

    public function test_model_rejects_cycles_and_missing_or_deleted_parents(): void
    {
        $root = CategoryWebEcommerce::factory()->create();
        $child = CategoryWebEcommerce::factory()->childOf($root)->create();
        $leaf = CategoryWebEcommerce::factory()->childOf($child)->create();
        $deleted = CategoryWebEcommerce::factory()->create();
        DB::table('category_web_ecommerces')->where('id', $deleted->id)->update(['deleted_at' => now()]);

        foreach ([$root->id, $leaf->id, $deleted->id, 999999, ''] as $invalidId) {
            try {
                $root->update(['parent_id' => $invalidId]);
                $this->fail('The invalid parent should have been rejected.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('parent_id', $exception->errors());
                $this->assertNull($root->fresh()->parent_id);
            }
        }
    }

    public function test_channel_category_seeders_preserve_nested_categories_and_are_idempotent(): void
    {
        $this->seed(CategoryWebEcommerceSeeder::class);
        $this->seed(CategoryWebVentaSeeder::class);

        $ecommerceCount = CategoryWebEcommerce::count();
        $ventaCount = CategoryWebVenta::count();
        $iphone = CategoryWebEcommerce::where('slug', 'iphone')->sole();
        $options = app(CategoryHierarchy::class)->parentOptions();
        $this->assertSame('Electrónica → Smartphones → iPhone', $options[$iphone->id]);

        $iphone->update(['parent_id' => CategoryWebEcommerce::where('slug', 'hogar')->sole()->id]);
        $this->seed(CategoryWebEcommerceSeeder::class);
        $this->seed(CategoryWebVentaSeeder::class);

        $this->assertSame($ecommerceCount, CategoryWebEcommerce::count());
        $this->assertSame($ventaCount, CategoryWebVenta::count());
        $this->assertSame('hogar', $iphone->fresh()->parent->slug);
    }

    public function test_category_api_keeps_its_nested_response(): void
    {
        $root = CategoryWebEcommerce::factory()->create(['name' => 'Root']);
        $child = CategoryWebEcommerce::factory()->childOf($root)->create(['name' => 'Child']);
        $leaf = CategoryWebEcommerce::factory()->childOf($child)->create(['name' => 'Leaf']);

        $this->getJson('/api/categories/ecommerce')
            ->assertOk()
            ->assertJsonPath('0.id', $root->id)
            ->assertJsonPath('0.children.0.id', $child->id)
            ->assertJsonPath('0.children.0.children.0.id', $leaf->id);
    }
}
