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
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();

            $table->string('code', 3)->unique(); // USD, EUR, PKR
            $table->string('name'); // US Dollar, Euro, Pakistani Rupee
            $table->string('symbol', 10); // $, €, ₨
            $table->decimal('exchange_rate', 15, 6)->default(1); // Rate to base currency
            $table->boolean('is_base')->default(false); // Is this the base currency?
            $table->boolean('is_active')->default(true);
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('currencies');
    }
};
