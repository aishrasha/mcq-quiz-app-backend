<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QuizAttempt;
use App\Models\UserProgress;
use App\Models\Question;
use App\Models\Level;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuizController extends Controller
{
    /**
     * Submit quiz attempt (Exam mode)
     */
    public function submitQuiz(Request $request)
    {
        $request->validate([
            'category' => 'required|in:car,motorcycle',
            'level_id' => 'required|exists:levels,id',
            'mode' => 'required|in:practice,exam',
            'answers' => 'required|array',
            'answers.*.question_id' => 'required|exists:questions,id',
            'answers.*.selected_answer' => 'required|integer|min:0|max:3',
            'time_taken_seconds' => 'nullable|integer',
            'started_at' => 'required|date',
        ]);

        $lang = $request->lang
        ?? $request->user()?->lang
        ?? 'es';

        $user = $request->user();
        $answers = $request->answers;
        $questionIds = collect($answers)->pluck('question_id');

        // Get all questions
        $questions = Question::whereIn('id', $questionIds)->get()->keyBy('id');

        // Calculate results
        $correctAnswers = 0;
        $wrongAnswers = 0;
        $processedAnswers = [];

        foreach ($answers as $answer) {
            $question = $questions->get($answer['question_id']);
            if (!$question) continue;

            $isCorrect = $question->isCorrect($answer['selected_answer']);

            if ($isCorrect) {
                $correctAnswers++;
            } else {
                $wrongAnswers++;
            }

            $processedAnswers[] = [
                'question_id' => $question->id,
                'selected_answer' => $answer['selected_answer'],
                'correct_answer' => $question->correct_answer,
                'is_correct' => $isCorrect,
            ];
        }

        $totalQuestions = count($answers);
        $scorePercentage = ($correctAnswers / $totalQuestions) * 100;

        // Determine pass/fail for exam mode
        $isPassed = null;
        if ($request->mode === 'exam') {
            $passingPercentage = 70; // Can be configurable
            $isPassed = $scorePercentage >= $passingPercentage;
        }

        // Create quiz attempt
        $attempt = QuizAttempt::create([
            'user_id' => $user->id,
            'level_id' => $request->level_id,
            'category' => $request->category,
            'mode' => $request->mode,
            'total_questions' => $totalQuestions,
            'correct_answers' => $correctAnswers,
            'wrong_answers' => $wrongAnswers,
            'unanswered' => 0,
            'score_percentage' => round($scorePercentage, 2),
            'is_passed' => $isPassed,
            'time_taken_seconds' => $request->time_taken_seconds,
            'answers' => $processedAnswers,
            'started_at' => $request->started_at,
            'completed_at' => now(),
        ]);

        // Update user progress
        $progress = UserProgress::firstOrCreate(
            [
                'user_id' => $user->id,
                'category' => $request->category,
            ],
            [
                'total_attempts' => 0,
                'total_questions_answered' => 0,
                'total_correct' => 0,
                'accuracy_percentage' => 0,
            ]
        );

        $progress->updateProgress($attempt);
        $progress->analyzeTopics($processedAnswers);

        return response()->json([
            'success' => true,
            // 'message' => 'Quiz submitted successfully',
            'message' => $lang == 'en'
            ? 'Quiz submitted successfully'
            : 'Cuestionario enviado con éxito',
            'data' => [
                'attempt_id' => $attempt->id,
                'total_questions' => $totalQuestions,
                'correct_answers' => $correctAnswers,
                'wrong_answers' => $wrongAnswers,
                'score_percentage' => round($scorePercentage, 2),
                'is_passed' => $isPassed,
                'grade' => $attempt->getGrade(),
                'time_taken' => $attempt->getFormattedTime(),
                'answers' => $processedAnswers,
            ]
        ], 201);
    }

    /**
     * Get quiz history
     */
    public function getHistory(Request $request)
    {
        $request->validate([
            'category' => 'nullable|in:car,motorcycle',
            'mode' => 'nullable|in:practice,exam',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $user = $request->user();
        $query = QuizAttempt::where('user_id', $user->id);

        if ($request->category) {
            $query->category($request->category);
        }

        if ($request->mode) {
            $query->where('mode', $request->mode);
        }

        $limit = $request->limit ?? 20;

        $attempts = $query->latest()
            ->limit($limit)
            ->get()
            ->map(function ($attempt) {
                return [
                    'id' => $attempt->id,
                    'category' => $attempt->category,
                    'mode' => $attempt->mode,
                    'total_questions' => $attempt->total_questions,
                    'correct_answers' => $attempt->correct_answers,
                    'score_percentage' => $attempt->score_percentage,
                    'is_passed' => $attempt->is_passed,
                    'grade' => $attempt->getGrade(),
                    'time_taken' => $attempt->getFormattedTime(),
                    'completed_at' => $attempt->completed_at->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'attempts' => $attempts,
                'total' => $attempts->count(),
            ]
        ]);
    }

    /**
     * Get detailed quiz result
     */

    public function getResult(Request $request, $attemptId)
    {
        $lang = $request->lang
            ?? Auth::user()->lang
            ?? 'es';
        $user = $request->user();

        $attempt = QuizAttempt::where('user_id', $user->id)
            ->findOrFail($attemptId);

        $level = null;

if ($attempt->level_id) {

    $level = Level::find($attempt->level_id);
}

        $questionIds = collect($attempt->answers)->pluck('question_id')->toArray();
        // IMPORTANT
        $questions = Question::with('quiz_images')
            ->whereIn('id', $questionIds)
            ->get();

        // make normal array indexed by id
        $questionsData = [];

        foreach ($questions as $question) {
            $questionsData[$question->id] = $question;
        }
        $detailedAnswers = [];

        foreach ($attempt->answers as $answer) {

            if (!isset($questionsData[$answer['question_id']])) {
                continue;
            }

            $question = $questionsData[$answer['question_id']];
            // echo json_encode($questionsData[$answer['question_id']]); 
            // foreach($question as $que){
            //     echo $que->question_id;
            // }
            //echo print_r($question->images);

            $questionText = $lang == 'en'
                ? ($question->question_en ?? $question->question_text)
                : $question->question_text;

            $options = $lang == 'en'
                ? ($question->options_en ?? $question->options)
                : $question->options;

            $explanation = $lang == 'en'
                ? ($question->explanation_en ?? $question->explanation)
                : $question->explanation;

            $images = [];
            // SAFE IMAGE LOOP
            /*if (isset($question->images)) {

            foreach ($question->images->toArray() as $image) {

                $images[] = [
                    'id' => $image['id'],
                    'question_id' => $image['question_id'],
                    'image' => $image['image'],
                    'image_url' => asset('storage/' . $image['image']),
                ];
            }
        }*/
            // $images = $question->images->map(function ($image) {
            //     return [
            //         'id'          => $image->id,
            //         'question_id' => $image->question_id,
            //         'image'       => $image->image,
            //         'image_url'   => asset('storage/' . $image->image),
            //     ];
            // })->values()->toArray();

            if ($question->relationLoaded('quiz_images') && $question->quiz_images !== null) {
                $images = $question->quiz_images->map(function ($image) {
                    return [
                        'id'          => $image->id,
                        'question_id' => $image->question_id,
                        'image'       => $image->image,
                        'image_url'   => asset('storage/' . $image->image),
                    ];
                })->values()->toArray();
            }

            $detailedAnswers[] = [
                'question_id' => $answer['question_id'],
                // 'question_text' => $question->question_text,
                'question_text' => $questionText,
                'options' => $question->options,
                'selected_answer' => $answer['selected_answer'],
                'correct_answer' => $answer['correct_answer'],
                'is_correct' => $answer['is_correct'],
                // 'explanation' => $question->explanation,
                'explanation' => $explanation,
                'images' => $images,
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $attempt->id,
                'category' => $attempt->category,
                'mode' => $attempt->mode,
                'total_questions' => $attempt->total_questions,
                'correct_answers' => $attempt->correct_answers,
                'wrong_answers' => $attempt->wrong_answers,
                'score_percentage' => $attempt->score_percentage,
                'is_passed' => $attempt->is_passed,
                'grade' => $attempt->getGrade(),
                'time_taken' => $attempt->getFormattedTime(),
                'completed_at' => $attempt->completed_at,
                'answers' => $detailedAnswers,
            ]
        ]);
    }

    /**
     * Get user progress statistics
     */
    public function getProgress(Request $request)
    {
        $request->validate([
            'category' => 'nullable|in:car,motorcycle',
        ]);

        $user = $request->user();

        if ($request->category) {
            $progress = UserProgress::where('user_id', $user->id)
                ->where('category', $request->category)
                ->first();

            if (!$progress) {
                return response()->json([
                    'success' => true,
                    'data' => $this->getEmptyProgress(),
                ]);
            }

            return response()->json([
                'success' => true,
                'data' => $this->formatProgress($progress),
            ]);
        } else {
            // Get progress for both categories
            $carProgress = UserProgress::where('user_id', $user->id)
                ->where('category', 'car')
                ->first();

            $motorcycleProgress = UserProgress::where('user_id', $user->id)
                ->where('category', 'motorcycle')
                ->first();

            return response()->json([
                'success' => true,
                'data' => [
                    'car' => $carProgress ? $this->formatProgress($carProgress) : $this->getEmptyProgress(),
                    'motorcycle' => $motorcycleProgress ? $this->formatProgress($motorcycleProgress) : $this->getEmptyProgress(),
                ]
            ]);
        }
    }

    private function formatProgress($progress)
    {
        return [
            'category' => $progress->category,
            'total_attempts' => $progress->total_attempts,
            'total_questions_answered' => $progress->total_questions_answered,
            'total_correct' => $progress->total_correct,
            'accuracy_percentage' => $progress->accuracy_percentage,
            'current_streak' => $progress->current_streak,
            'best_streak' => $progress->best_streak,
            'weak_topics' => $progress->weak_topics ?? [],
            'strong_topics' => $progress->strong_topics ?? [],
            'last_activity_at' => $progress->last_activity_at,
        ];
    }

    private function getEmptyProgress()
    {
        return [
            'total_attempts' => 0,
            'total_questions_answered' => 0,
            'total_correct' => 0,
            'accuracy_percentage' => 0,
            'current_streak' => 0,
            'best_streak' => 0,
            'weak_topics' => [],
            'strong_topics' => [],
            'last_activity_at' => null,
        ];
    }
}
