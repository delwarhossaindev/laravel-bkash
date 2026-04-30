<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('bkash.table_name', 'bkash_payments'), function (Blueprint $table) {
            $table->id();

            $table->string('payment_id')->unique()->comment('bKash paymentID');
            $table->string('trx_id')->nullable()->comment('bKash trxID after execute');
            $table->string('invoice_number')->index()->comment('Your invoice/order number');

            $table->decimal('amount', 10, 2);
            $table->string('currency', 10)->default('BDT');
            $table->string('intent', 20)->default('sale');

            // Initiated | Completed | Failed | Cancelled | Refunded
            $table->string('status', 30)->default('Initiated')->index();

            $table->string('payer_reference')->nullable();

            // Full API response stored for reference
            $table->json('create_response')->nullable();
            $table->json('execute_response')->nullable();
            $table->json('refund_response')->nullable();

            $table->timestamp('paid_at')->nullable();

            // Optionally link to your user table
            $table->nullableMorphs('payable');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('bkash.table_name', 'bkash_payments'));
    }
};
