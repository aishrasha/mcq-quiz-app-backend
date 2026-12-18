<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->enum('category', ['car', 'motorcycle']);
            $table->enum('mode', ['practice', 'exam']);
            $table->integer('total_questions');
            $table->integer('correct_answers');
            $table->integer('wrong_answers');
            $table->integer('unanswered')->default(0);
            $table->decimal('score_percentage', 5, 2);
            $table->boolean('is_passed')->nullable(); // Only for exam mode
            $table->integer('time_taken_seconds')->nullable();
            $table->json('answers'); // Array of {question_id, selected_answer, is_correct}
            $table->dateTime('started_at');
            $table->dateTime('completed_at');
            $table->timestamps();
            
            $table->index(['user_id', 'created_at']);
            $table->index(['category', 'mode']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
