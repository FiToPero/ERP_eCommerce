<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Tests\TestCase;

class ProductInfolistTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create());
        Gate::before(fn (): bool => true);
    }

    public function test_product_details_and_website_prices_are_displayed(): void
    {
        $product = Product::factory()->create();
        $specifications = [['section' => 'General', 'attribute_name' => 'Material', 'attribute_value' => 'Algodón']];
        $product->productDetail()->create([
            'color' => 'Blue',
            'size_type' => 'maternity',
            'age_group' => 'newborn',
            'product_length' => 12.5,
            'product_weight_unit' => 'lb',
            'specifications' => $specifications,
            'product_highlights' => ['Suave', 'Lavable'],
            'custom_label_3' => 'Campaign',
            'is_adult' => true,
            'is_bundle' => false,
        ]);
        $product->productWebEcommerce()->create(['sale_price' => 100, 'offer_price' => 80]);
        $product->productWebVenta()->create(['sale_price' => 200, 'offer_price' => 150]);
        app()->setLocale('es');

        $view = Livewire::test(ViewProduct::class, ['record' => $product->getRouteKey()])
            ->assertOk()
            ->assertSchemaComponentExists('productDetail.color', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === 'Blue')
            ->assertSchemaComponentExists('productDetail.size_type', checkComponentUsing: fn (TextEntry $entry): bool => $entry->formatState($entry->getState()) === 'Maternidad')
            ->assertSchemaComponentExists('productDetail.age_group', checkComponentUsing: fn (TextEntry $entry): bool => $entry->formatState($entry->getState()) === 'Recién nacido')
            ->assertSchemaComponentExists('productDetail.product_length', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === '12.50')
            ->assertSchemaComponentExists('productDetail.product_weight_unit', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === 'lb')
            ->assertSchemaComponentExists('productDetail.specifications', checkComponentUsing: fn (TextEntry $entry): bool => json_decode($entry->getState(), true, flags: JSON_THROW_ON_ERROR) === $specifications)
            ->assertSchemaComponentExists('productDetail.product_highlights', checkComponentUsing: fn (TextEntry $entry): bool => json_decode($entry->getState(), true, flags: JSON_THROW_ON_ERROR) === ['Suave', 'Lavable'])
            ->assertSchemaComponentExists('productDetail.custom_label_3')
            ->assertSchemaComponentExists('productDetail.is_adult')
            ->assertSchemaComponentExists('productDetail.is_bundle')
            ->assertSchemaComponentExists('productWebEcommerce.sale_price', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === '100.00' && $entry->getLabel() === __('Sale price'))
            ->assertSchemaComponentExists('productWebEcommerce.offer_price', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === '80.00' && $entry->getLabel() === __('Offer price'))
            ->assertSchemaComponentExists('productWebVenta.sale_price', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === '200.00')
            ->assertSchemaComponentExists('productWebVenta.offer_price', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === '150.00')
            ->assertSchemaComponentDoesNotExist('productWebEcommerce.status')
            ->assertSchemaComponentDoesNotExist('productWebVenta.product_type');

        $view->assertSee('Algodón')->assertSee('Suave')->assertSee('Lavable');
    }

    public function test_missing_and_empty_product_details_render_safely(): void
    {
        $product = Product::factory()->create();

        Livewire::test(ViewProduct::class, ['record' => $product->getRouteKey()])
            ->assertOk()
            ->assertSchemaComponentExists('productDetail.specifications', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === null)
            ->assertSchemaComponentExists('productDetail.product_highlights', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === null);

        $product->productDetail()->create(['specifications' => [], 'product_highlights' => []]);

        Livewire::test(ViewProduct::class, ['record' => $product->getRouteKey()])
            ->assertOk()
            ->assertSchemaComponentExists('productDetail.specifications', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === '[]')
            ->assertSchemaComponentExists('productDetail.product_highlights', checkComponentUsing: fn (TextEntry $entry): bool => $entry->getState() === '[]');
    }
}
