<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('channel', 20);            // messenger | whatsapp
            $table->string('external_id');            // Messenger PSID / WhatsApp নম্বর
            $table->string('customer_name')->nullable();
            $table->json('history')->nullable();      // শেষ কয়েকটা টেক্সট মেসেজ [{role, text}]
            $table->boolean('human_mode')->default(false); // true হলে বট চুপ, মানুষ উত্তর দেবে
            $table->foreignId('last_order_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->unique(['channel', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_conversations');
    }
};
