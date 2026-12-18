<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserProgress extends Model
{
    use HasFactory;

    protected $table = 'user_progress';

    protected $fillable = [
        'user_id',
        'category',
        'total_attempts',
        'total_questions_answered',
        'total_correct',
        'accuracy_percentage',
        'current_streak',
        'best_streak',
        'weak_topics',
        'strong_topics',
        'last_activity_at',
    ];

    protected $casts = [
        'total_attempts' => 'integer',
        'total_questions_answered' => 'integer',
        'total_correct' => 'integer',
        'accuracy_percentage' => 'decimal:2',
        'current_streak' => 'integer',
        'best_streak' => 'integer',
        'weak_topics' => 'array',
        'strong_topics' => 'array',
        'last_activity_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Helper methods
    public function updateProgress(QuizAttempt $attempt)
    {
        $this->total_attempts++;
        $this->total_questions_answered += $attempt->total_questions;
        $this->total_correct += $attempt->correct_answers;
        
        $this->accuracy_percentage = ($this->total_correct / $this->total_questions_answered) * 100;
        
        // Update streak
        if ($attempt->score_percentage >= 70) {
            $this->current_streak++;
            if ($this->current_streak > $this->best_streak) {
                $this->best_streak = $this->current_streak;
            }
        } else {
            $this->current_streak = 0;
        }
        
        $this->last_activity_at = now();
        $this->save();
    }

    public function analyzeTopics(array $answers)
    {
        $topicPerformance = [];
        
        foreach ($answers as $answer) {
            $question = Question::find($answer['question_id']);
            if ($question && $question->topic) {
                if (!isset($topicPerformance[$question->topic])) {
                    $topicPerformance[$question->topic] = [
                        'correct' => 0,
                        'total' => 0,
                    ];
                }
                $topicPerformance[$question->topic]['total']++;
                if ($answer['is_correct']) {
                    $topicPerformance[$question->topic]['correct']++;
                }
            }
        }
        
        $weak = [];
        $strong = [];
        
        foreach ($topicPerformance as $topic => $performance) {
            $accuracy = ($performance['correct'] / $performance['total']) * 100;
            if ($accuracy < 60) {
                $weak[] = $topic;
            } elseif ($accuracy >= 80) {
                $strong[] = $topic;
            }
        }
        
        $this->weak_topics = $weak;
        $this->strong_topics = $strong;
        $this->save();
    }
}
