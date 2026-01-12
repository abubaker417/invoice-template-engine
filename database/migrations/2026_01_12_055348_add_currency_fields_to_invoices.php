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
        Schema::table('invoices', function (Blueprint $table) {
            // Currency information
            $table->string('currency', 3)->default('USD')->change(); // Invoice currency
            
            // Exchange rate at time of creation (frozen)
            $table->decimal('exchange_rate', 15, 6)->default(1)->after('currency');
            
            // Base currency amounts (for reporting)
            $table->decimal('subtotal_base', 10, 2)->default(0)->after('exchange_rate');
            $table->decimal('tax_base', 10, 2)->default(0)->after('subtotal_base');
            $table->decimal('total_base', 10, 2)->default(0)->after('tax_base');
            $table->string('base_currency', 3)->default('USD')->after('total_base');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'exchange_rate',
                'subtotal_base',
                'tax_base',
                'total_base',
                'base_currency'
            ]);
        });
    }
};
