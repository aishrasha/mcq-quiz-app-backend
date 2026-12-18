<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Question extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'question_text',
        'question_en',
        'options',
        'options_en',
        'correct_answer',
        'explanation',
        'explanation_en',
        'category',
        'is_free',
        'topic',
        'topic_en',
        'difficulty',
        'image_url',
        'is_active',
        'order',
        'level_id',
        'type',
    ];

    protected $casts = [
        'options' => 'array',
        'options_en' => 'array',
        'correct_answer' => 'integer',
        'is_free' => 'boolean',
        'is_active' => 'boolean',
        'order' => 'integer',
    ];

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopeFree($query)
    {
        return $query->where('is_free', true);
    }

    public function scopePremium($query)
    {
        return $query->where('is_free', false);
    }

    public function scopeForUser($query, $user)
    {
        if ($user->hasActiveSubscription()) {
            return $query->active();
        }
        return $query->active()->free();
    }

    // Helper methods
    public function isCorrect($selectedAnswer): bool
    {
        return $selectedAnswer === $this->correct_answer;
    }

    public function toQuizFormat(): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question_text,
            'options' => $this->options,
            'image_url' => $this->image_url,
            'topic' => $this->topic,
            'difficulty' => $this->difficulty,
            // 'images' => $this->quiz_images() ?? [],
        ];
    }

    public function toAnswerFormat(): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question_text,
            'options' => $this->options,
            'correct_answer' => $this->correct_answer,
            'explanation' => $this->explanation,
        ];
    }

    public function quiz_images()
    {
        return $this->hasMany(QuestionImage::class, 'question_id', 'id');
    }

    public function level()
    {
        return $this->belongsTo(Level::class);
    }
}
