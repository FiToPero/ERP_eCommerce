<?php

namespace App\Http\Controllers;

use App\Models\CartItem;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function prepare(Request $request): JsonResponse
    {
        // El cliente se obtiene de la sesión/Sanctum; el endpoint no acepta un customer_id del frontend.
        $customerId = $request->user()->id;
        
        $result = DB::transaction(function () use ($customerId) {
            // Bloquea al cliente para serializar la preparación del checkout.
            Customer::query()->whereKey($customerId)->lockForUpdate()->firstOrFail();

            // Solo procesa los ítems seleccionados. Los soft deletes quedan excluidos automáticamente.
            $cartItems = CartItem::query()
                ->with('product')
                ->where('customer_id', $customerId)
                ->where('selected', true)
                ->lockForUpdate()
                ->get();

            // Rechaza iniciar el checkout sin una selección válida.
            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages([
                    'cart' => 'No hay productos seleccionados en el carrito.',
                ]);
            }

            ///// Bloquea los productos relacionados para construir una foto consistente del stock.
            $productIds = $cartItems->pluck('product_id')->unique()->values();
            $products = Product::query()
                ->whereKey($productIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $stockErrors = [];
            $preparedItems = [];
            $subtotal = 0.0;
            $discountTotal = 0.0;

            foreach ($cartItems as $item) {
                $product = $products->get($item->product_id);

                // Un producto eliminado o inexistente se informa como producto no disponible.
                if (! $product) {
                    $stockErrors[] = [
                        'product_id' => $item->product_id,
                        'requested' => (int) $item->quantity,
                        'available' => 0,
                        'message' => 'El producto ya no está disponible.',
                    ];
                    continue;
                }

                // Suma entradas menos salidas de todos los movimientos ERP del producto.
                $availableStock = (float) $product->stockMovements()
                    ->selectRaw("COALESCE(SUM(CASE WHEN direction = 'in' THEN quantity ELSE -quantity END), 0) as total")
                    ->value('total');
                $requestedQuantity = (int) $item->quantity;

                if ($availableStock < $requestedQuantity) {
                    $stockErrors[] = [
                        'product_id' => $item->product_id,
                        'requested' => $requestedQuantity,
                        'available' => max(0, $availableStock),
                        'message' => 'No hay stock suficiente para la cantidad solicitada.',
                    ];
                    continue;
                }

                // Conserva los valores unit_price y discount ya guardados en el carrito: congelan el precio.
                $unitPrice = (float) $item->unit_price;
                $discount = (float) $item->discount;
                $lineSubtotal = round($unitPrice * $requestedQuantity, 2);
                $lineDiscount = round($discount * $requestedQuantity, 2);
                $lineTotal = round($lineSubtotal - $lineDiscount, 2);

                $subtotal += $lineSubtotal;
                $discountTotal += $lineDiscount;

                $preparedItems[] = [
                    'cart_item_id' => $item->id,
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'quantity' => $requestedQuantity,
                    'unit_price' => round($unitPrice, 2),
                    'discount' => round($discount, 2),
                    'line_subtotal' => $lineSubtotal,
                    'line_discount' => $lineDiscount,
                    'line_total' => $lineTotal,
                    'available_stock' => $availableStock,
                    'options' => $item->options,
                ];
            }

            // Rechaza todo el checkout si aunque sea un solo ítem no tiene stock suficiente.
            if ($stockErrors !== []) {
                throw ValidationException::withMessages([
                    'stock' => array_column($stockErrors, 'message'),
                    'stock_errors' => $stockErrors,
                ]);
            }

            $subtotal = round($subtotal, 2);
            $discountTotal = round($discountTotal, 2);

            // Obtiene direcciones activas y prioriza la dirección predeterminada de envío.
            $addresses = CustomerAddress::query()
                ->where('customer_id', $customerId)
                ->where('is_active', true)
                ->whereIn('type', ['shipping', 'both'])
                ->orderByDesc('is_default_shipping')
                ->orderBy('id')
                ->get();

            return [
                'cart' => [
                    'items' => $preparedItems,
                    'item_count' => count($preparedItems),
                    'quantity_count' => array_sum(array_column($preparedItems, 'quantity')),
                    'subtotal' => $subtotal,
                    'discount' => $discountTotal,
                    'total' => round($subtotal - $discountTotal, 2),
                    'currency' => 'ARS',
                    'prices_frozen' => true,
                ],
                'addresses' => $addresses,
            ];
        });

        // Devuelve el snapshot del carrito y las direcciones para continuar con el checkout.
        return response()->json($result);
    }

    public function shippingOptions()
    {

    }

    public function orders()
    {

    }

    public function pay()
    {

    }

    public function status()
    {

    }



}
