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
        Schema::table('questions', function (Blueprint $table) {
            $table->longText('question_en')->nullable()->after('question_text');
            $table->json('options_en')->nullable()->after('options');
            $table->longText('explanation_en')->nullable()->after('explanation');
            $table->string('topic_en')->nullable()->after('topic');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('questions', function (Blueprint $table) {
              $table->dropColumn([
                'question_en',
                'options_en',
                'explanation_en',
                'topic_en',
          
            ]);
        });
    }
};
