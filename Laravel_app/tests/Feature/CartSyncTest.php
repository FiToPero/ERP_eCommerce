<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_replace_mode_prioritizes_guest_values_and_is_repeatable(): void
    {
        $customer = $this->customer('sync@example.test');
        $other = $this->customer('other@example.test');
        $product = Product::factory()->create(['category_id' => null]);
        $item = CartItem::create([
            'customer_id' => $customer->id, 'product_id' => $product->id,
            'quantity' => 8, 'unit_price' => 15, 'discount' => 0,
        ]);
        CartItem::create([
            'customer_id' => $other->id, 'product_id' => $product->id,
            'quantity' => 7, 'unit_price' => 15, 'discount' => 0,
        ]);
        $payload = [
            'product_id' => $product->id, 'quantity' => 3, 'unit_price' => 10,
            'discount' => 1, 'options' => ['color' => 'azul'], 'mode' => 'replace',
        ];

        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 3);
        $this->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 3);

        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertSame(['color' => 'azul'], $item->fresh()->options);
        $this->assertDatabaseHas('cart_items', ['customer_id' => $other->id, 'quantity' => 7]);
    }

    public function test_normal_add_still_sums_and_cart_returns_product_images(): void
    {
        $customer = $this->customer('add@example.test');
        $product = Product::factory()->create(['category_id' => null]);
        $payload = ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 10, 'discount' => 0];

        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 2);
        $this->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 4);
        $this->getJson('/api/products/cart')
            ->assertOk()->assertJsonPath('cart.0.product.id', $product->id)
            ->assertJsonPath('cart.0.product.images', []);
        $this->postJson('/api/products/addCart', [...$payload, 'mode' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('mode');
    }

    public function test_adding_beyond_the_quantity_limit_does_not_change_the_cart(): void
    {
        $customer = $this->customer('limit@example.test');
        $product = Product::factory()->create(['category_id' => null]);
        $item = CartItem::create([
            'customer_id' => $customer->id, 'product_id' => $product->id,
            'quantity' => 4294967295, 'unit_price' => 10, 'discount' => 0,
        ]);

        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', [
            'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10, 'discount' => 0,
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertSame(4294967295, $item->fresh()->quantity);
    }

    private function customer(string $email): Customer
    {
        return Customer::create([
            'customer_name' => 'Cliente',
            'web' => 'https://example.test',
            'email' => $email,
            'password' => 'password123',
        ]);
    }
}
