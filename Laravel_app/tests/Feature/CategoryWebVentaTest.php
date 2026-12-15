<?php

namespace Tests\Feature;

use App\Filament\Resources\CategoryWebVentas\Pages\CreateCategoryWebVenta;
use App\Filament\Resources\CategoryWebVentas\Pages\EditCategoryWebVenta;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\CategoryWebEcommerce;
use App\Models\CategoryWebVenta;
use App\Models\ProductWebVenta;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryWebVentaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
        Gate::before(fn (): bool => true);
    }

    public function test_create_and_edit_a_category(): void
    {
        $parent = CategoryWebVenta::factory()->create();

        Livewire::test(CreateCategoryWebVenta::class)
            ->fillForm(['name' => 'Computación', 'slug' => 'computacion', 'parent_id' => $parent->id, 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = CategoryWebVenta::where('slug', 'computacion')->sole();
        $this->assertSame($parent->id, $category->parent_id);
        $this->assertTrue((bool) $category->is_active);

        Livewire::test(EditCategoryWebVenta::class, ['record' => $category->getRouteKey()])
            ->fillForm(['parent_id' => null, 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($category->fresh()->parent_id);
        $this->assertFalse((bool) $category->fresh()->is_active);
    }

    public function test_product_category_selector_uses_the_venta_tree(): void
    {
        $root = CategoryWebVenta::factory()->create(['name' => 'Electrónica']);
        $child = CategoryWebVenta::factory()->childOf($root)->create(['name' => 'Portátiles']);
        CategoryWebEcommerce::factory()->create(['name' => 'Ecommerce']);

        Livewire::test(CreateProduct::class)
            ->assertFormFieldExists('productWebVenta.category_web_venta_id', function (Select $field) use ($root, $child): bool {
                $options = $field->getOptions();

                return count($options) === 2
                    && $options[$root->id] === 'Electrónica'
                    && $options[$child->id] === 'Electrónica → Portátiles'
                    && $field->isSearchable()
                    && $field->isRequired();
            });
    }

    public function test_product_index_loads_active_venta_products_with_their_category(): void
    {
        $product = ProductWebVenta::factory()->active()->create();
        ProductWebVenta::factory()->create(['is_active' => false]);

        $this->getJson('/api/products/index?sitio=productWebVenta')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $product->product_id)
            ->assertJsonPath('0.product_web_venta.category.id', $product->category_web_venta_id);
    }

    public function test_category_api_returns_the_nested_tree(): void
    {
        $root = CategoryWebVenta::factory()->create(['name' => 'Root']);
        $child = CategoryWebVenta::factory()->childOf($root)->create(['name' => 'Child']);
        $leaf = CategoryWebVenta::factory()->childOf($child)->create(['name' => 'Leaf']);

        $this->getJson('/api/categories/venta')
            ->assertOk()
            ->assertJsonPath('0.id', $root->id)
            ->assertJsonPath('0.children.0.id', $child->id)
            ->assertJsonPath('0.children.0.children.0.id', $leaf->id);
    }
}
