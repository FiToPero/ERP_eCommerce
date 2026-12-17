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
        $product = Product::factory()->create();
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
            'discount' => 1, 'options' => ['color' => 'azul'], 'mode' => 'replace', 'selected' => false,
        ];

        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 3)->assertJsonPath('item.selected', false);
        $this->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 3)->assertJsonPath('item.selected', false);

        $this->assertSame(3, $item->fresh()->quantity);
        $this->assertSame(['color' => 'azul'], $item->fresh()->options);
        $this->assertFalse($item->fresh()->selected);
        $this->assertDatabaseHas('cart_items', ['customer_id' => $other->id, 'quantity' => 7, 'selected' => true]);
    }

    public function test_normal_add_still_sums_and_cart_returns_product_images(): void
    {
        $customer = $this->customer('add@example.test');
        $product = Product::factory()->create();
        $payload = ['product_id' => $product->id, 'quantity' => 2, 'unit_price' => 10, 'discount' => 0, 'selected' => true];

        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 2);
        $this->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 4);
        $this->getJson('/api/products/cart')
            ->assertOk()->assertJsonPath('cart.0.product.id', $product->id)
            ->assertJsonPath('cart.0.selected', true)
            ->assertJsonPath('cart.0.product.images', []);
        $this->postJson('/api/products/addCart', [...$payload, 'mode' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('mode');
    }

    public function test_adding_beyond_the_quantity_limit_does_not_change_the_cart(): void
    {
        $customer = $this->customer('limit@example.test');
        $product = Product::factory()->create();
        $item = CartItem::create([
            'customer_id' => $customer->id, 'product_id' => $product->id,
            'quantity' => 4294967295, 'unit_price' => 10, 'discount' => 0,
        ]);

        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', [
            'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10, 'discount' => 0, 'selected' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertSame(4294967295, $item->fresh()->quantity);
    }

    public function test_customer_can_change_selection_without_affecting_another_customer(): void
    {
        $customer = $this->customer('selection@example.test');
        $other = $this->customer('other@example.test');
        $product = Product::factory()->create();
        $item = CartItem::create([
            'customer_id' => $customer->id, 'product_id' => $product->id,
            'quantity' => 1, 'unit_price' => 10, 'discount' => 0, 'selected' => true,
        ]);
        $otherItem = CartItem::create([
            'customer_id' => $other->id, 'product_id' => $product->id,
            'quantity' => 1, 'unit_price' => 10, 'discount' => 0, 'selected' => true,
        ]);

        $this->actingAs($customer, 'api')->postJson('/api/products/setItemSelected', [
            'product_id' => $product->id, 'selected' => false,
        ])->assertOk()->assertJsonPath('item.selected', false);
        $this->getJson('/api/products/cart')->assertOk()->assertJsonPath('cart.0.selected', false);
        $this->assertFalse($item->fresh()->selected);
        $this->assertTrue($otherItem->fresh()->selected);

        $this->postJson('/api/products/setItemSelected', [
            'product_id' => $product->id, 'selected' => true,
        ])->assertOk()->assertJsonPath('item.selected', true);
        $this->assertTrue($item->fresh()->selected);
    }

    public function test_selection_requires_a_boolean_and_an_item_belonging_to_the_customer(): void
    {
        $customer = $this->customer('selection@example.test');
        $other = $this->customer('other@example.test');
        $product = Product::factory()->create();
        $otherItem = CartItem::create([
            'customer_id' => $other->id, 'product_id' => $product->id,
            'quantity' => 1, 'unit_price' => 10, 'discount' => 0, 'selected' => true,
        ]);

        $this->postJson('/api/products/setItemSelected', [
            'product_id' => $product->id, 'selected' => false,
        ])->assertUnauthorized();
        $this->actingAs($customer, 'api')->postJson('/api/products/setItemSelected', [
            'product_id' => $product->id, 'selected' => 'invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors('selected');
        $this->postJson('/api/products/setItemSelected', [
            'product_id' => $product->id, 'selected' => false,
        ])->assertNotFound();
        $this->assertTrue($otherItem->fresh()->selected);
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
