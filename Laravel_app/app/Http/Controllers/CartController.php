<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $customerId = $request->user()->id;
        $cart_items = CartItem::with('product.images')->where('customer_id', $customerId)->get();
        return response()->json(['cart' => $cart_items]);
    }
    
    public function addCart(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999.99'],
            'discount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'lte:unit_price'],
            'options' => ['nullable', 'array'],
            'mode' => ['sometimes', Rule::in(['add', 'replace'])],
            'selected' => ['sometimes', 'boolean'],
        ]);

        $item = DB::transaction(function () use ($request, $data) {
            $customerId = $request->user()->id;
            Customer::query()->whereKey($customerId)->lockForUpdate()->firstOrFail();

            $item = CartItem::query()
                ->where('customer_id', $customerId)
                ->where('product_id', $data['product_id'])
                ->first();

            $quantity = (int) $data['quantity'];
            if (($data['mode'] ?? 'add') === 'add') {
                $quantity += $item?->quantity ?? 0;
            }
            if ($quantity > 4294967295) {
                throw ValidationException::withMessages(['quantity' => 'La cantidad total es demasiado grande.']);
            }

            $item ??= new CartItem(['customer_id' => $customerId, 'product_id' => $data['product_id']]);
            $item->fill([
                'quantity' => $quantity,
                'unit_price' => $data['unit_price'],
                'discount' => $data['discount'],
                'options' => $data['options'] ?? null,
                'selected' => $data['selected'],
            ]);
            $item->save();

            return $item;
        });
        
        return response()->json(['item' => $item], 201);
    }

    public function setItemSelected(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'selected' => ['required', 'boolean'],
        ]);

        $customerId = $request->user()->id;

        $item = CartItem::query()->where('customer_id', $customerId)->where('product_id', $data['product_id'])->lockForUpdate()->first();

        if (! $item || $item->trashed()) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $item->selected = $data['selected'];
        $item->save();

        return response()->json(['item' => $item], 200);
    }

    public function updateQuantity(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:0', 'max:4294967295'],
        ]);

        $customerId = $request->user()->id;

        $item = CartItem::query()->where('customer_id', $customerId)->where('product_id', $data['product_id'])->lockForUpdate()->first();

        if (! $item || $item->trashed()) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        if ($data['quantity'] <= 0) {
            $item->delete();
            return response()->json(['message' => 'Item removed'], 200);
        }

        $item->quantity = $data['quantity'];
        $item->save();

        return response()->json(['item' => $item], 200);
    }

    public function deleteItem(Request $request): JsonResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
        ]);

        $customerId = $request->user()->id;

        $item = CartItem::query()->where('customer_id', $customerId)->where('product_id', $data['product_id'])->lockForUpdate()->first();

        if (! $item || $item->trashed()) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $item->delete();

        return response()->json(['message' => 'Item removed'], 200);
    }

    public function clearCart(Request $request): JsonResponse
    {
        $customerId = $request->user()->id;

        CartItem::query()->where('customer_id', $customerId)->delete();

        return response()->json(['message' => 'Cart cleared'], 200);
    }
}
