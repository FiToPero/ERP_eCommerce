<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sale_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->string('order_number', 50)->unique();
            $table->enum('order_type', ['webEcommerce', 'webVentas', 'shop_name'])->default('webEcommerce');
            $table->foreignId('user_id')->constrained('users')->nullable();

            // Estados independientes
            $table->enum('status', ['pending', 'confirmed', 'processing', 'ready_to_ship', 'shipped', 'cancelled', 'returned', 'delivered', 'refunded'])->default('pending');
            $table->enum('payment_status', ['pending', 'paid', 'partially_paid', 'refunded', 'failed'])->default('pending');
            $table->enum('shipping_status', ['pending', 'processing', 'shipped', 'partially_shipped', 'delivered', 'partially_delivered', 'returned', 'cancelled'])->default('pending');

            // address shipping ?

            // Moneda
            $table->char('currency', 3)->default('ARS');

            // Notas
            $table->text('customer_notes')->nullable();
            $table->text('internal_notes')->nullable();

            // Fechas
            $table->timestamp('pending_at')->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('processing_at')->nullable();
            $table->timestamp('ready_to_ship_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('refunded_at')->nullable();

            // Indexes
            $table->index(['customer_id', 'status']);
            $table->index(['payment_status']);
            $table->index(['shipping_status']);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_orders');
    }
};
