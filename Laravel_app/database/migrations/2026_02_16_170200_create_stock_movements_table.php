<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('storage_id')->constrained('storages')->cascadeOnDelete();

            $table->enum('in_out', ['in', 'out']);
            $table->enum('type', ['purchase', 'sale', 'adjust', 'refund', 'transfer']);
            $table->decimal('quantity', 10);

            $table->string('reference_type')->nullable(); // tiene que ser un enum[order, sale, purchase, transfer]
            $table->string('reference_id')->nullable();
            $table->timestamp('moved_at')->useCurrent();
            $table->text('note')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['product_id', 'storage_id']);
            $table->index(['product_id', 'moved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
