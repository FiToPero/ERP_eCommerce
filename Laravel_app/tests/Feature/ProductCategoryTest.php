<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\FactoriesSeeders\ProductSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ProductCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
        Gate::before(fn (): bool => true);
    }

    public function test_create_selector_shows_all_categories_as_a_searchable_tree(): void
    {
        $root = Category::factory()->create(['name' => 'A']);
        $child = Category::factory()->childOf($root)->create(['name' => 'Child']);
        $leaf = Category::factory()->childOf($child)->create(['name' => 'Leaf']);
        $other = Category::factory()->create(['name' => 'A A']);
        $deleted = Category::factory()->create(['name' => 'Deleted']);
        DB::table('categories')->where('id', $deleted->id)->update(['deleted_at' => now()]);
        Category::factory()->count(55)->create();

        Livewire::test(CreateProduct::class)
            ->assertFormFieldExists('category_id', function (Select $field) use ($root, $child, $leaf, $other, $deleted): bool {
                $options = $field->getOptions();
                $ids = array_keys($options);

                return $options[$root->id] === 'A'
                    && $options[$child->id] === 'A → Child'
                    && $options[$leaf->id] === 'A → Child → Leaf'
                    && array_search($root->id, $ids, true) < array_search($child->id, $ids, true)
                    && array_search($child->id, $ids, true) < array_search($leaf->id, $ids, true)
                    && array_search($leaf->id, $ids, true) < array_search($other->id, $ids, true)
                    && ! isset($options[$deleted->id])
                    && count($options) === 59
                    && $field->getOptionsLimit() >= 59
                    && $field->isSearchable()
                    && $field->isRequired();
            });
    }

    public function test_create_and_edit_persist_categories_at_any_tree_level(): void
    {
        $root = Category::factory()->create(['name' => 'Electrónica']);
        $child = Category::factory()->childOf($root)->create(['name' => 'Computación']);
        $leaf = Category::factory()->childOf($child)->create(['name' => 'Portátiles']);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'category_id' => $leaf->id,
                'name' => 'Producto de prueba',
                'slug' => 'producto-de-prueba',
                'sku' => 'SKU-TEST',
                'short_description' => 'Descripción breve',
                'condition' => 'new',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::where('sku', 'SKU-TEST')->sole();
        $this->assertSame($leaf->id, $product->category_id);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertFormSet(['category_id' => $leaf->id])
            ->assertFormFieldExists('category_id', fn (Select $field): bool => $field->getOptions()[$leaf->id] === 'Electrónica → Computación → Portátiles')
            ->fillForm(['category_id' => $root->id])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($root->id, $product->fresh()->category_id);
    }

    public function test_product_details_are_created_and_updated_with_their_json_shapes(): void
    {
        $category = Category::factory()->create();
        $specifications = [
            ['section' => 'Fabric', 'attribute_name' => 'Composition', 'attribute_value' => 'Cotton'],
        ];

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'category_id' => $category->id,
                'name' => 'Product with details',
                'slug' => 'product-with-details',
                'sku' => 'DETAILS-TEST',
                'short_description' => 'Description',
                'condition' => 'new',
                'productDetail' => [
                    'color' => 'Blue',
                    'size_type' => 'regular',
                    'product_length' => '12.34',
                    'product_weight' => '2.50',
                    'product_dimension_unit' => 'in',
                    'product_weight_unit' => 'lb',
                    'specifications' => json_encode($specifications, JSON_THROW_ON_ERROR),
                    'product_highlights' => '["Soft", "Durable"]',
                    'custom_label_0' => 'Campaign',
                    'is_adult' => true,
                    'is_bundle' => true,
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::where('sku', 'DETAILS-TEST')->sole();
        $details = $product->productDetail;
        $this->assertSame('Blue', $details->color);
        $this->assertSame('12.34', $details->product_length);
        $this->assertSame('lb', $details->product_weight_unit);
        $this->assertSame($specifications, $details->specifications);
        $this->assertSame(['Soft', 'Durable'], $details->product_highlights);
        $this->assertTrue($details->is_adult);
        $this->assertTrue($details->is_bundle);
        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertFormSet([
                'productDetail.color' => 'Blue',
                'productDetail.custom_label_0' => 'Campaign',
                'productDetail.specifications' => json_encode($specifications, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
                'productDetail.product_highlights' => json_encode(['Soft', 'Durable'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ])
            ->fillForm(['productDetail.color' => 'Green'])
            ->call('save')
            ->assertHasNoFormErrors();

        $details->refresh();
        $this->assertSame($specifications, $details->specifications);
        $this->assertSame(['Soft', 'Durable'], $details->product_highlights);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm([
                'productDetail' => [
                    'color' => 'Red',
                    'specifications' => '[{"section":"Care","attribute_name":"Wash","attribute_value":"Cold"}]',
                    'product_highlights' => '["Recycled"]',
                    'is_bundle' => false,
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $details->refresh();
        $this->assertSame('Red', $details->color);
        $this->assertSame([['section' => 'Care', 'attribute_name' => 'Wash', 'attribute_value' => 'Cold']], $details->specifications);
        $this->assertSame(['Recycled'], $details->product_highlights);
        $this->assertFalse($details->is_bundle);
    }

    public function test_product_details_validate_dimensions_and_highlight_limit(): void
    {
        $product = Product::factory()->create();

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm([
                'productDetail.product_length' => '1000000',
                'productDetail.product_weight' => '1.234',
                'productDetail.product_highlights' => json_encode(array_fill(0, 101, 'Highlight'), JSON_THROW_ON_ERROR),
            ])
            ->call('save')
            ->assertHasFormErrors([
                'productDetail.product_length',
                'productDetail.product_weight',
                'productDetail.product_highlights',
            ]);

        $this->assertNull($product->fresh()->productDetail);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm([
                'productDetail.product_length' => '999999.99',
                'productDetail.product_weight' => '1.23',
                'productDetail.product_highlights' => json_encode(array_fill(0, 100, 'Highlight'), JSON_THROW_ON_ERROR),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $details = $product->fresh()->productDetail;
        $this->assertSame('999999.99', $details->product_length);
        $this->assertSame('cm', $details->product_dimension_unit);
        $this->assertSame('kg', $details->product_weight_unit);
        $this->assertCount(100, $details->product_highlights);
    }

    public function test_product_detail_json_rejects_invalid_values_and_allows_clearing(): void
    {
        $product = Product::factory()->create();
        $details = $product->productDetail()->create([
            'specifications' => [['section' => 'Care', 'attribute_name' => 'Wash', 'attribute_value' => 'Cold']],
            'product_highlights' => ['Original'],
        ]);

        foreach ([
            ['{invalid', '["Unclosed"'],
            ['{}', '{"highlight":"Text"}'],
            ['[{"attribute_name":"Name"}]', '[123]'],
        ] as [$specifications, $highlights]) {
            Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
                ->fillForm([
                    'productDetail.specifications' => $specifications,
                    'productDetail.product_highlights' => $highlights,
                ])
                ->call('save')
                ->assertHasFormErrors(['productDetail.specifications', 'productDetail.product_highlights']);

            $this->assertSame(['Original'], $details->fresh()->product_highlights);
            $this->assertSame('Wash', $details->fresh()->specifications[0]['attribute_name']);
        }

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm([
                'productDetail.specifications' => '[]',
                'productDetail.product_highlights' => '',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([], $details->fresh()->specifications);
        $this->assertNull($details->fresh()->product_highlights);
    }

    public function test_seeded_specifications_are_stored_as_a_json_array(): void
    {
        $product = Product::factory()->create(['brand' => 'Example']);
        $method = new \ReflectionMethod(ProductSeeder::class, 'productDetailAttributes');
        $attributes = $method->invoke(new ProductSeeder, $product);

        $product->productDetail()->create($attributes);

        $rawJson = DB::table('product_details')->where('product_id', $product->id)->value('specifications');
        $decoded = json_decode($rawJson, true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($attributes['specifications'], $decoded);
        $this->assertSame('Example', $decoded[0]['attribute_value']);
        $this->assertSame($decoded, $product->fresh()->productDetail->specifications);
    }

    public function test_specification_column_rename_preserves_existing_json(): void
    {
        $specifications = [['section' => 'General', 'attribute_name' => 'SKU', 'attribute_value' => 'SKU-1']];
        $originalConnection = DB::getDefaultConnection();
        config(['database.connections.specification_migration_test' => [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]]);
        DB::setDefaultConnection('specification_migration_test');

        try {
            Schema::create('product_details', function (Blueprint $table): void {
                $table->id();
                $table->json('product_details')->nullable();
            });
            DB::table('product_details')->insert(['product_details' => json_encode($specifications, JSON_THROW_ON_ERROR)]);

            $migration = require database_path('migrations/2026_01_20_004713_rename_product_details_column_to_specifications.php');
            $migration->up();
            $newJson = DB::table('product_details')->value('specifications');
            $this->assertSame($specifications, json_decode($newJson, true, flags: JSON_THROW_ON_ERROR));

            $migration->down();
            $oldJson = DB::table('product_details')->value('product_details');
            $this->assertSame($specifications, json_decode($oldJson, true, flags: JSON_THROW_ON_ERROR));
        } finally {
            DB::setDefaultConnection($originalConnection);
            DB::purge('specification_migration_test');
        }
    }

    public function test_invalid_or_deleted_categories_cannot_be_submitted(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['category_id' => $category->id]);
        $deleted = Category::factory()->create();
        DB::table('categories')->where('id', $deleted->id)->update(['deleted_at' => now()]);

        foreach ([$deleted->id, 999999, null] as $invalidId) {
            Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
                ->fillForm(['category_id' => $invalidId])
                ->call('save')
                ->assertHasFormErrors(['category_id']);

            $this->assertSame($category->id, $product->fresh()->category_id);
        }
    }

    public function test_edit_selector_reflects_category_reparenting(): void
    {
        $original = Category::factory()->create(['name' => 'Electrónica']);
        $newParent = Category::factory()->create(['name' => 'Hogar']);
        $child = Category::factory()->childOf($original)->create(['name' => 'Accesorios']);
        $product = Product::factory()->create(['category_id' => $child->id]);

        $child->update(['parent_id' => $newParent->id]);

        Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->assertFormSet(['category_id' => $child->id])
            ->assertFormFieldExists('category_id', fn (Select $field): bool => $field->getOptions()[$child->id] === 'Hogar → Accesorios');
    }
}
