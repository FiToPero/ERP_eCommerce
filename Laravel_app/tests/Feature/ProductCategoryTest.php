<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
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
