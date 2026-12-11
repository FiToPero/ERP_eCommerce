<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartAddTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_customer_adds_and_increments_an_item(): void
    {
        $customer = $this->createCustomer('customer@example.test');
        $other = $this->createCustomer('other@example.test');
        $product = Product::factory()->create(['category_id' => null]);
        $payload = [
            'customer_id' => $other->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => '10.50',
            'discount' => '1.25',
            'options' => ['color' => 'azul'],
        ];

        $token = $customer->createToken('test')->plainTextToken;
        $this->withToken($token)->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 2);
        $this->withToken($token)->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 4);

        $this->assertDatabaseCount('carts', 1);
        $cart = Cart::query()->sole();
        $this->assertSame($customer->id, $cart->customer_id);
        $item = CartItem::query()->sole();
        $this->assertSame(4, $item->quantity);
        $this->assertSame('37.00', $item->subtotal);
        $this->assertSame(['color' => 'azul'], $item->options);
    }

    public function test_soft_deleted_item_is_restored_without_its_old_quantity(): void
    {
        $customer = $this->createCustomer('customer@example.test');
        $product = Product::factory()->create(['category_id' => null]);
        $cart = Cart::create(['customer_id' => $customer->id, 'status' => 'active']);
        $item = CartItem::create([
            'cart_id' => $cart->id, 'product_id' => $product->id, 'quantity' => 5,
            'unit_price' => 10, 'discount' => 0, 'subtotal' => 50,
        ]);
        $item->delete();

        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', [
            'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10, 'discount' => 0,
        ])->assertCreated();

        $this->assertDatabaseCount('cart_items', 1);
        $this->assertSame(1, $item->fresh()->quantity);
        $this->assertNull($item->fresh()->deleted_at);
    }

    public function test_rejects_unauthenticated_and_invalid_requests(): void
    {
        $this->postJson('/api/products/addCart', [])->assertUnauthorized();

        $customer = $this->createCustomer('customer@example.test');
        $product = Product::factory()->create(['category_id' => null]);
        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', [
            'product_id' => $product->id, 'quantity' => 0, 'unit_price' => 10, 'discount' => 11,
        ])->assertUnprocessable()->assertJsonValidationErrors(['quantity', 'discount']);
        $this->assertDatabaseCount('carts', 0);
    }

    public function test_different_options_do_not_replace_an_existing_item(): void
    {
        $customer = $this->createCustomer('customer@example.test');
        $product = Product::factory()->create(['category_id' => null]);
        $payload = [
            'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10,
            'discount' => 0, 'options' => ['color' => 'azul'],
        ];
        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', $payload)->assertCreated();
        $payload['options'] = ['color' => 'rojo'];
        $this->postJson('/api/products/addCart', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('options');
        $this->assertSame(1, CartItem::query()->sole()->quantity);
    }

    private function createCustomer(string $email): Customer
    {
        return Customer::create([
            'customer_name' => 'Cliente',
            'web' => 'https://example.test',
            'email' => $email,
            'password' => 'password123',
        ]);
    }
}
