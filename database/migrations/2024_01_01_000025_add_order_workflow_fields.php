<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('call_status', 20)->nullable();          // null=কল হয়নি, no_answer, callback
            $table->string('source', 20)->default('website');       // website, facebook, phone, whatsapp
            $table->string('cancel_reason', 100)->nullable();
            $table->timestamp('packed_at')->nullable();
            $table->timestamp('label_printed_at')->nullable();
            $table->timestamp('return_received_at')->nullable();
            $table->timestamp('payment_settled_at')->nullable();    // COD টাকা কুরিয়ার থেকে হাতে পাওয়া
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['call_status', 'source', 'cancel_reason', 'packed_at', 'label_printed_at', 'return_received_at', 'payment_settled_at']);
        });
    }
};
