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
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();

            $table->string('legal_name');
            $table->string('trade_name')->nullable();
            $table->string('company')->nullable();
            $table->string('cuit')->nullable();
            $table->string('tax_condition')->nullable();
            $table->string('gross_income_number')->nullable();
            $table->string('email')->unique();
            $table->string('phone')->nullable();

            // $table->foreignId('payment_terms_id')->nullable()->constrained('payment_terms');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_registered')->default(false);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
