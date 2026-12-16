<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\CategoryWebEcommerceController;
use App\Http\Controllers\CategoryWebVentaController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;




// Public auth routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login',    [AuthController::class, 'login']);
    Route::get('email/verify/{id}/{hash}', [AuthController::class, 'verifyEmail'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/resend', [AuthController::class, 'resendVerification'])
        ->middleware('throttle:6,1');
    // Password recovery
    Route::post('forgot-password', [PasswordResetController::class, 'sendResetLink']);
    Route::post('reset-password',  [PasswordResetController::class, 'reset']);
});

// Protected routes (require Sanctum token)
Route::middleware('auth:api')->group(function () {
    Route::post('auth/logout', [AuthController::class, 'logout']);
    Route::get('auth/me',      [AuthController::class, 'me']);  ///////////////   delete next

    Route::get('products/cart', [CartController::class, 'index']);
    Route::post('products/addCart', [CartController::class, 'addCart']);
    Route::post('products/setItemSelected', [CartController::class, 'setItemSelected']);
    Route::post('products/updateCartQuantity', [CartController::class, 'updateQuantity']);
    Route::post('products/deleteCartItem', [CartController::class, 'deleteItem']);
    Route::post('products/clearCart', [CartController::class, 'clearCart']);


    ///// (Se dispara al hacer clic en "Continuar con la compra")
    // • Función: Verifica que los ítems del carrito en DB sigan teniendo stock en el ERP, bloquea/congela los precios actuales y devuelve el resumen del carrito junto con las direcciones guardadas del cliente.
    // • Payload: Vacío (toma el user_id de la sesión).
    Route::post('checkout/prepare', [OrderController::class, 'prepare']);
    // • Función: Calcula el costo de envío según la dirección seleccionada y el peso/dimensiones de los productos en el carrito.
    // • Payload: { "address_id": 12 }
    Route::post('checkout/shipping-options', [OrderController::class, 'shippingOptions']);

    //// • Se dispara al confirmar los datos y elegir el método de pago)
    // • Función: Ejecuta una transacción en DB (DB::transaction):
    //     1. Crea la orden en estado pending_payment y copia los ítems del carrito.
    //     2. Reserva el stock en el ERP (evita que otro compre el último producto mientras el cliente pone su tarjeta).
    //     3. Marca el carrito como converted o lo vacía.
    // • Payload: { "address_id": 12, "shipping_method_id": 2, "payment_provider": "mercadopago" | "stripe" }
    // • Respuesta: Devuelve el order_id recién creado.
    Route::post('checkout/orders', [OrderController::class, 'orders']);
    // • Función: Genera la sesión de pago en la pasarela elegida usando el total exacto de la orden creada:
    // • Si es Mercado Pago: Crea una Preference (Checkout Pro) o un Payment (Checkout API) enviando el order_id en el campo external_reference. Devuelve el preference_id o init_point.
    // • Si es Stripe: Crea un PaymentIntent enviando el order_id dentro de metadata. Devuelve el client_secret.
    Route::post('checkout/orders/{order}/pay', [OrderController::class, 'pay']);
    
    // • Función: El frontend consulta este endpoint en la pantalla de "Gracias por tu compra" (o mediante polling breve) para mostrar si el pago ya impactó o sigue procesándose.
    // • Respuesta: Devuelve el estado actual del pago (e.g., pending, paid, failed).
    Route::get('checkout/orders/{order}/status', [OrderController::class, 'status']);
});


// Endpoints Públicos (Webhooks de Pasarelas)

// Estas rutas no llevan middleware de autenticación de usuario, pero deben validar la firma criptográfica de cada pasarela para evitar fraudes.
// • POST /api/webhooks/mercadopago
// 	• Función: Recibe la notificación payment.updated o payment.created. Consulta la API de Mercado Pago con el ID recibido, lee el external_reference (order_id) y, si el estado es approved, marca la orden como paid y confirma la baja definitiva del stock en el ERP.
// • POST /api/webhooks/stripe
// 	• Función: Escucha el evento payment_intent.succeeded (validando el header Stripe-Signature). Lee metadata.order_id, actualiza la orden a paid y dispara la facturación/remito en el ERP.
Route::post('webhooks/mercadopago', [ProductController::class, 'mercadopagoWebhook']);
Route::post('webhooks/stripe', [ProductController::class, 'stripeWebhook']);


// Public routes that do not require authentication
Route::group(['prefix' => 'products', 'middleware' => 'throttle:api'], function () {
    Route::get('/index', [ProductController::class, 'index']);
});
Route::group(['prefix' => 'categories', 'middleware' => 'throttle:api'], function () {
    Route::get('/ecommerce', [CategoryWebEcommerceController::class, 'index']);
    Route::get('/venta', [CategoryWebVentaController::class, 'index']);
});
