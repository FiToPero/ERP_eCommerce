<?php

namespace Tests\Feature;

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
        $product = Product::factory()->create();
        $payload = [
            'customer_id' => $other->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => '10.50',
            'discount' => '1.25',
            'options' => ['color' => 'azul'],
            'selected' => true,
        ];

        $token = $customer->createToken('test')->plainTextToken;
        $this->withToken($token)->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 2)
            ->assertJsonPath('item.selected', true);
        $this->withToken($token)->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 4);

        $this->assertDatabaseCount('cart_items', 1);
        $item = CartItem::query()->sole();
        $this->assertSame($customer->id, $item->customer_id);
        $this->assertSame($product->id, $item->product_id);
        $this->assertSame(4, $item->quantity);
        $this->assertSame('10.50', $item->unit_price);
        $this->assertSame('1.25', $item->discount);
        $this->assertSame(['color' => 'azul'], $item->options);
        $this->assertTrue($item->selected);
    }

    public function test_adding_a_soft_deleted_item_creates_a_new_item_without_its_old_quantity(): void
    {
        $customer = $this->createCustomer('customer@example.test');
        $product = Product::factory()->create();
        $item = CartItem::create([
            'customer_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 5,
            'unit_price' => 10, 'discount' => 0,
        ]);
        $item->delete();

        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', [
            'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10, 'discount' => 0, 'selected' => false,
        ])->assertCreated()->assertJsonPath('item.selected', false);

        $this->assertDatabaseCount('cart_items', 2);
        $this->assertSoftDeleted($item);
        $newItem = CartItem::query()->sole();
        $this->assertNotSame($item->id, $newItem->id);
        $this->assertSame($customer->id, $newItem->customer_id);
        $this->assertSame($product->id, $newItem->product_id);
        $this->assertSame(1, $newItem->quantity);
        $this->assertFalse($newItem->selected);
    }

    public function test_rejects_unauthenticated_and_invalid_requests(): void
    {
        $this->postJson('/api/products/addCart', [])->assertUnauthorized();

        $customer = $this->createCustomer('customer@example.test');
        $product = Product::factory()->create();
        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', [
            'product_id' => $product->id, 'quantity' => 0, 'unit_price' => 10, 'discount' => 11, 'selected' => 'invalid',
        ])->assertUnprocessable()->assertJsonValidationErrors(['quantity', 'discount', 'selected']);
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_different_options_replace_the_existing_options_and_increment_quantity(): void
    {
        $customer = $this->createCustomer('customer@example.test');
        $product = Product::factory()->create();
        $payload = [
            'product_id' => $product->id, 'quantity' => 1, 'unit_price' => 10,
            'discount' => 0, 'options' => ['color' => 'azul'], 'selected' => true,
        ];
        $this->actingAs($customer, 'api')->postJson('/api/products/addCart', $payload)->assertCreated();
        $payload['options'] = ['color' => 'rojo'];
        $this->postJson('/api/products/addCart', $payload)
            ->assertCreated()->assertJsonPath('item.quantity', 2)
            ->assertJsonPath('item.options.color', 'rojo');
        $this->assertDatabaseCount('cart_items', 1);
        $item = CartItem::query()->sole();
        $this->assertSame(2, $item->quantity);
        $this->assertSame(['color' => 'rojo'], $item->options);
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
