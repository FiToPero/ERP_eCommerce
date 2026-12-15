<?php

namespace Tests\Feature;

use App\Filament\Resources\CategoryWebEcommerces\Pages\CreateCategoryWebEcommerce;
use App\Filament\Resources\CategoryWebEcommerces\Pages\EditCategoryWebEcommerce;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Models\CategoryWebEcommerce;
use App\Models\CategoryWebVenta;
use App\Models\ProductWebEcommerce;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryWebEcommerceTest extends TestCase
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
        $parent = CategoryWebEcommerce::factory()->create();

        Livewire::test(CreateCategoryWebEcommerce::class)
            ->fillForm(['name' => 'Computación', 'slug' => 'computacion', 'parent_id' => $parent->id, 'is_active' => true])
            ->call('create')
            ->assertHasNoFormErrors();

        $category = CategoryWebEcommerce::where('slug', 'computacion')->sole();
        $this->assertSame($parent->id, $category->parent_id);
        $this->assertTrue((bool) $category->is_active);

        Livewire::test(EditCategoryWebEcommerce::class, ['record' => $category->getRouteKey()])
            ->fillForm(['parent_id' => null, 'is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($category->fresh()->parent_id);
        $this->assertFalse((bool) $category->fresh()->is_active);
    }

    public function test_product_category_selector_uses_the_ecommerce_tree(): void
    {
        $root = CategoryWebEcommerce::factory()->create(['name' => 'Electrónica']);
        $child = CategoryWebEcommerce::factory()->childOf($root)->create(['name' => 'Portátiles']);
        CategoryWebVenta::factory()->create(['name' => 'Venta']);

        Livewire::test(CreateProduct::class)
            ->assertFormFieldExists('productWebEcommerce.category_web_ecommerce_id', function (Select $field) use ($root, $child): bool {
                $options = $field->getOptions();

                return count($options) === 2
                    && $options[$root->id] === 'Electrónica'
                    && $options[$child->id] === 'Electrónica → Portátiles'
                    && $field->isSearchable()
                    && $field->isRequired();
            });
    }

    public function test_product_index_loads_active_ecommerce_products_with_their_category(): void
    {
        $product = ProductWebEcommerce::factory()->active()->create();
        ProductWebEcommerce::factory()->create(['is_active' => false]);

        $this->getJson('/api/products/index?sitio=productWebEcommerce')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $product->product_id)
            ->assertJsonPath('0.product_web_ecommerce.category.id', $product->category_web_ecommerce_id);
    }
}
