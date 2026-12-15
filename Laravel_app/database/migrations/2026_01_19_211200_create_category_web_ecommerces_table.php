<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('category_web_ecommerces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('category_web_ecommerces')->cascadeOnDelete();
            $table->boolean('is_active')->nullable();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('category_web_ecommerces');
    }
};
