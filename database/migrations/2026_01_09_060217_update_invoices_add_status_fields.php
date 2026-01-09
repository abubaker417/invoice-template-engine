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

            // Change status column to support all statuses
            $table->enum('status', [
                'draft',
                'sent', 
                'paid',
                'overdue',
                'cancelled',
                'refunded'
            ])->default('draft')->change();

            // Add timestamp fields for tracking
            $table->timestamp('sent_at')->nullable()->after('due_date');
            $table->timestamp('paid_at')->nullable()->after('sent_at');
            $table->timestamp('cancelled_at')->nullable()->after('paid_at');
            $table->timestamp('refunded_at')->nullable()->after('cancelled_at');
            
            // Add payment tracking
            $table->decimal('amount_paid', 10, 2)->default(0)->after('total');
            $table->string('payment_method')->nullable()->after('amount_paid');
            $table->string('payment_reference')->nullable()->after('payment_method');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->enum('status', [
                'draft',
                'sent', 
                'paid',
                'overdue',
                'cancelled',
                'refunded'
            ])->default('draft')->change();
            $table->dropColumn([
                'sent_at',
                'paid_at', 
                'cancelled_at',
                'refunded_at',
                'amount_paid',
                'payment_method',
                'payment_reference'
            ]);
        });
    }
};
