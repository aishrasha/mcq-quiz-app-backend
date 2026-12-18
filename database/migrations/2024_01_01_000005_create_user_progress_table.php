<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('category', ['car', 'motorcycle']);
            $table->integer('total_attempts')->default(0);
            $table->integer('total_questions_answered')->default(0);
            $table->integer('total_correct')->default(0);
            $table->decimal('accuracy_percentage', 5, 2)->default(0);
            $table->integer('current_streak')->default(0);
            $table->integer('best_streak')->default(0);
            $table->json('weak_topics')->nullable();
            $table->json('strong_topics')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            
            $table->unique(['user_id', 'category']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_progress');
    }
};
