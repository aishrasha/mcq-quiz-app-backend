<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('plan_type', ['car', 'motorcycle', 'both']);
            $table->enum('platform', ['ios', 'android', 'web']);
            $table->string('transaction_id')->unique();
            $table->string('product_id');
            $table->dateTime('purchase_date');
            $table->dateTime('expiry_date');
            $table->boolean('is_active')->default(true);
            $table->boolean('auto_renew')->default(true);
            $table->json('receipt_data')->nullable();
            $table->timestamps();
            
            $table->index(['user_id', 'is_active']);
            $table->index('expiry_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
