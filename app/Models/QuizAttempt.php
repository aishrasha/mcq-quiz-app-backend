<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuizAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category',
        'mode',
        'total_questions',
        'correct_answers',
        'wrong_answers',
        'unanswered',
        'score_percentage',
        'is_passed',
        'time_taken_seconds',
        'answers',
        'started_at',
        'completed_at',
        'level_id',
    ];

    protected $casts = [
        'total_questions' => 'integer',
        'correct_answers' => 'integer',
        'wrong_answers' => 'integer',
        'unanswered' => 'integer',
        'score_percentage' => 'decimal:2',
        'is_passed' => 'boolean',
        'time_taken_seconds' => 'integer',
        'answers' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Scopes
    public function scopeExam($query)
    {
        return $query->where('mode', 'exam');
    }

    public function scopePractice($query)
    {
        return $query->where('mode', 'practice');
    }

    public function scopeCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    public function scopePassed($query)
    {
        return $query->where('is_passed', true);
    }

    // Helper methods
    public function isPassed(): bool
    {
        return $this->is_passed ?? false;
    }

    public function getFormattedTime(): string
    {
        $minutes = floor($this->time_taken_seconds / 60);
        $seconds = $this->time_taken_seconds % 60;
        return sprintf('%02d:%02d', $minutes, $seconds);
    }

    public function getGrade(): string
    {
        $percentage = $this->score_percentage;
        
        if ($percentage >= 90) return 'A+';
        if ($percentage >= 80) return 'A';
        if ($percentage >= 70) return 'B';
        if ($percentage >= 60) return 'C';
        if ($percentage >= 50) return 'D';
        return 'F';
    }
}
