<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use Illuminate\Support\Facades\Log;
use App\Models\User;
use App\Models\PurchasePlan;
use App\Models\Level;
use App\Models\QuestionImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Stichoza\GoogleTranslate\GoogleTranslate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    /**
     * Get all questions with filters
     */

    public function getQuestions(Request $request)
    {
        $lang = $request->lang
            ?? Auth::user()->lang
            ?? 'es';

        $query = Question::with(['quiz_images', 'level']);

        if ($request->has('category')) {

            $query->category($request->category);
        }

        if ($request->has('is_free')) {

            if ($request->is_free == '1') {

                $query->free();
            } else {

                $query->premium();
            }
        }

        if ($request->has('topic')) {

            if ($lang == 'en') {

                $query->where('topic_en', $request->topic);
            } else {

                $query->where('topic', $request->topic);
            }
        }

        if ($request->has('level_id')) {
            $query->where('level_id', $request->level_id);
        }
        if ($request->has('search')) {

            if ($lang == 'en') {

                $query->where('question_en', 'like', '%' . $request->search . '%');
            } else {

                $query->where('question_text', 'like', '%' . $request->search . '%');
            }
        }

        $perPage = $request->per_page ?? 20;

        $questions = $query->orderBy('order')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $questions->getCollection()->transform(function ($question) use ($lang) {

            if ($lang == 'en') {

                $question->question_text =
                    $question->question_en
                    ?? $question->question_text;

                $question->options =
                    $question->options_en
                    ?? $question->options;

                $question->explanation =
                    $question->explanation_en
                    ?? $question->explanation;

                $question->topic =
                    $question->topic_en
                    ?? $question->topic;
            }

            unset(
                $question->question_en,
                $question->options_en,
                $question->explanation_en,
                $question->topic_en
            );

            $question->images = $question->quiz_images ?? [];

            foreach ($question->images as $image) {

                $image->image_url = asset('storage/' . $image->image);
            }

            return $question;
        });

        return response()->json([

            'success' => true,

            'data' => [

                'questions' => $questions->items(),

                'pagination' => [
                    'current_page' => $questions->currentPage(),
                    'total_pages' => $questions->lastPage(),
                    'per_page' => $questions->perPage(),
                    'total' => $questions->total(),
                ]
            ]
        ]);
    }


    public function createQuestion(Request $request)
    {
        $validator = Validator::make($request->all(), [

            'question_text' => 'required|string',
            'options' => 'required|array|size:4',
            'options.*' => 'required|string',
            'correct_answer' => 'required|integer|min:0|max:3',
            'explanation' => 'required|string',
            'category' => 'required|in:car,motorcycle',
            'is_free' => 'nullable|boolean',
            'topic' => 'nullable|string|max:100',
            'difficulty' => 'nullable|in:easy,medium,hard',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp',
            'image_url' => 'nullable|url',
            'level_id' => 'required|exists:levels,id',
            'type' => 'required|in:practice,exam',
        ]);

        if ($validator->fails()) {

            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {

            $questionEs = $request->question_text;
            $optionsEs = $request->options;
            $explanationEs = $request->explanation;
            $topicEs = $request->topic;

            try {

                $questionEn = GoogleTranslate::trans(
                    $questionEs,
                    'en',
                    'es'
                );
            } catch (\Exception $e) {

                $questionEn = $questionEs;
            }

            $optionsEn = [];

            foreach ($optionsEs as $option) {

                try {

                    $optionsEn[] = GoogleTranslate::trans(
                        $option,
                        'en',
                        'es'
                    );
                } catch (\Exception $e) {

                    $optionsEn[] = $option;
                }
            }

            try {

                $explanationEn = GoogleTranslate::trans(
                    $explanationEs,
                    'en',
                    'es'
                );
            } catch (\Exception $e) {

                $explanationEn = $explanationEs;
            }

            try {

                $topicEn = !empty($topicEs)
                    ? GoogleTranslate::trans(
                        $topicEs,
                        'en',
                        'es'
                    )
                    : null;
            } catch (\Exception $e) {

                $topicEn = $topicEs;
            }

            $question = Question::create([
                'question_text' => $questionEs,
                'options' => $optionsEs,
                'explanation' => $explanationEs,
                'topic' => $topicEs,
                'question_en' => $questionEn,
                'options_en' => $optionsEn,
                'explanation_en' => $explanationEn,
                'topic_en' => $topicEn,
                'correct_answer' => $request->correct_answer,
                'category' => $request->category,
                'is_free' => $request->is_free ?? false,
                'difficulty' => $request->difficulty ?? 'medium',
                'image_url' => $request->image_url,
                'is_active' => true,
                'level_id' => $request->level_id,
                'type' => $request->type,
            ]);

            if ($request->hasFile('images')) {

                foreach ($request->file('images') as $image) {

                    $path = $image->store('questions', 'public');

                    QuestionImage::create([
                        'question_id' => $question->id,
                        'image' => $path,
                    ]);
                }
            }

            $question = $question->load(['quiz_images', 'level']);

            unset(
                $question->question_en,
                $question->options_en,
                $question->explanation_en,
                $question->topic_en
            );

            $question->images = $question->quiz_images ?? [];

            foreach ($question->images as $image) {

                $image->image_url = asset('storage/' . $image->image);
            }

            return response()->json([

                'success' => true,

                'message' => 'Question created successfully',

                'data' => $question

            ], 201);
        } catch (\Exception $e) {

            return response()->json([

                'success' => false,

                'message' => $e->getMessage()

            ], 500);
        }
    }

    /**
     * Update question
     */
    public function updateQuestion(Request $request, $id)
    {

         $lang = $request->lang
        ?? Auth::user()->lang
        ?? 'es';
        $question = Question::findOrFail($id);

        $validator = Validator::make($request->all(), [

            'question_text' => 'nullable|string',
            'options' => 'nullable|array|size:4',
            'options.*' => 'nullable|string',
            'correct_answer' => 'nullable|integer|min:0|max:3',
            'explanation' => 'nullable|string',
            'category' => 'nullable|in:car,motorcycle',
            'is_free' => 'nullable|boolean',
            'topic' => 'nullable|string|max:100',
            'difficulty' => 'nullable|in:easy,medium,hard',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp',
            'image_ids' => 'nullable|array',
            'image_ids.*' => 'nullable|integer',
            'image_url' => 'nullable|url',
            'is_active' => 'nullable|boolean',
            'level_id' => 'required|exists:levels,id',
            'type' => 'nullable|in:practice,exam',
        ]);

        if ($validator->fails()) {

            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {

            $questionEs = $request->question_text
                ?? $question->question_text;

            $optionsEs = $request->options
                ?? $question->options;

            $explanationEs = $request->explanation
                ?? $question->explanation;

            $topicEs = $request->topic
                ?? $question->topic;

            try {

                $questionEn = GoogleTranslate::trans(
                    $questionEs,
                    'en',
                    'es'
                );
            } catch (\Exception $e) {

                $questionEn = $questionEs;
            }

            $optionsEn = [];

            foreach ($optionsEs as $option) {

                try {

                    $optionsEn[] = GoogleTranslate::trans(
                        $option,
                        'en',
                        'es'
                    );
                } catch (\Exception $e) {

                    $optionsEn[] = $option;
                }
            }

            try {

                $explanationEn = GoogleTranslate::trans(
                    $explanationEs,
                    'en',
                    'es'
                );
            } catch (\Exception $e) {

                $explanationEn = $explanationEs;
            }

            try {

                $topicEn = !empty($topicEs)
                    ? GoogleTranslate::trans(
                        $topicEs,
                        'en',
                        'es'
                    )
                    : null;
            } catch (\Exception $e) {

                $topicEn = $topicEs;
            }

            if ($request->hasFile('images')) {

                foreach ($request->file('images') as $key => $image) {
                    $path = $image->store('questions', 'public');
                    $imageId = $request->image_ids[$key] ?? null;

                    if ($imageId) {

                        QuestionImage::where('id', $imageId)
                            ->where('question_id', $question->id)
                            ->update([
                                'image' => $path,
                            ]);
                    } else {
                        QuestionImage::create([
                            'question_id' => $question->id,
                            'image' => $path,
                        ]);
                    }
                }
            }

            $question->update([

                // Spanish Original
                'question_text' => $questionEs,
                'options' => $optionsEs,
                'explanation' => $explanationEs,
                'topic' => $topicEs,

                // English Translation
                'question_en' => $questionEn,
                'options_en' => $optionsEn,
                'explanation_en' => $explanationEn,
                'topic_en' => $topicEn,

                // Other Fields
                'correct_answer' => $request->correct_answer
                    ?? $question->correct_answer,

                'category' => $request->category
                    ?? $question->category,

                'is_free' => $request->is_free
                    ?? $question->is_free,

                'difficulty' => $request->difficulty
                    ?? $question->difficulty,

                'image_url' => $request->image_url
                    ?? $question->image_url,

                'is_active' => $request->is_active
                    ?? $question->is_active,
                'level_id' => $request->level_id
                    ?? $question->level_id,
                'type' => $request->type
                    ?? $question->type
            ]);

            $question = $question->load(['quiz_images', 'level']);

            unset(
                $question->question_en,
                $question->options_en,

                $question->explanation_en,
                $question->topic_en
            );

            $question->images = $question->quiz_images ?? [];
            foreach ($question->images as $image) {
                $image->image_url = asset('storage/' . $image->image);
            }

            return response()->json([
                'success' => true,
                // 'message' => 'Question updated successfully',
                'message' => $lang == 'en'
                ? 'Question updated successfully'
                : 'Pregunta actualizada con éxito',
                'data' => $question

            ]);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete question
     */
    public function deleteQuestion($id)
    {
         $lang = $request->lang
        ?? Auth::user()->lang
        ?? 'es';
        $question = Question::findOrFail($id);
        if ($question->quiz_images->count() > 0) {

            foreach ($question->quiz_images as $image) {

                // delete image from storage
                if (Storage::disk('public')->exists($image->image)) {

                    Storage::disk('public')->delete($image->image);
                }

                // delete image record
                $image->delete();
            }
        }


        $question->delete();

        return response()->json([
            'success' => true,
            // 'message' => 'Question deleted successfully'
            'message' => $lang == 'en'
            ? 'Question deleted successfully'
            : 'Pregunta eliminada con éxito'
        ]);
    }

    /**
     * Bulk upload questions (CSV/JSON)
     */
    public function bulkUpload(Request $request)
    {
        $lang = $request->lang
            ?? Auth::user()->lang
            ?? 'es';

        $validator = Validator::make($request->all(), [
            'questions' => 'required|array',
            'questions.*.question_text' => 'required|string',
            'questions.*.options' => 'required|array|size:4',
            'questions.*.correct_answer' => 'required|integer|min:0|max:3',
            'questions.*.explanation' => 'required|string',
            'questions.*.category' => 'required|in:car,motorcycle',
            'questions.*.is_free' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $created = 0;
        $failed = 0;
        $errors = [];

        foreach ($request->questions as $index => $questionData) {
            try {
                Question::create([
                    'question_text' => $questionData['question_text'],
                    'options' => $questionData['options'],
                    'correct_answer' => $questionData['correct_answer'],
                    'explanation' => $questionData['explanation'],
                    'category' => $questionData['category'],
                    'is_free' => $questionData['is_free'] ?? false,
                    'topic' => $questionData['topic'] ?? null,
                    'difficulty' => $questionData['difficulty'] ?? 'medium',
                    'image_url' => $questionData['image_url'] ?? null,
                    'is_active' => true,
                ]);
                $created++;
            } catch (\Exception $e) {
                $failed++;
                $errors[] = [
                    'index' => $index,
                    'error' => $e->getMessage()
                ];
            }
        }

        return response()->json([
            'success' => true,
            // 'message' => 'Bulk upload completed',
            'message' => $lang == 'en'
            ? 'Bulk upload completed'
            : 'Carga masiva completada',
            'data' => [
                'created' => $created,
                'failed' => $failed,
                'errors' => $errors,
            ]
        ], 201);
    }

    /**
     * Get statistics
     */
    public function getStatistics()
    {
        $stats = [
            'total_questions' => Question::count(),
            'active_questions' => Question::active()->count(),
            'free_questions' => Question::free()->count(),
            'premium_questions' => Question::premium()->count(),
            'car_questions' => Question::category('car')->count(),
            'motorcycle_questions' => Question::category('motorcycle')->count(),
            'total_users' => User::count(),
            'admin_users' => User::where('role', 'admin')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get all users (basic listing)
     */
    public function getUsers(Request $request)
    {
        $perPage = $request->per_page ?? 20;

        $users = User::with(['subscriptions' => function ($query) {
            $query->active()->latest();
        }])
            ->withCount('quizAttempts')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $formattedUsers = $users->getCollection()->map(function ($user) {
            $activeSubscription = $user->subscriptions->first();

            $lang = auth()->user()->lang ?? 'es';

            $purchasePlans = PurchasePlan::with('plan')
                ->where('user_id', $user->id)
                ->where('expiry_time', '>=', now())
                ->latest()
                ->get();

            return [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'total_attempts' => $user->quiz_attempts_count,
                'has_subscription' => $activeSubscription ? true : false,
                'subscription_plan' => $activeSubscription ? $activeSubscription->plan_type : null,
                'subscription_expiry' => $activeSubscription ? $activeSubscription->expiry_date->format('Y-m-d') : null,

                'purchase_plan' => $purchasePlans->map(function ($purchasePlan) use ($lang) {

                    return [
                        'purchase_id' => $purchasePlan->id,
                        'plan_id' => $purchasePlan->plan->id,
                        'category' => $purchasePlan->plan->category,
                        // 'title' => $purchasePlan->plan->title,
                        // 'subtitle' => $purchasePlan->plan->subtitle,
                        // 'description' => $purchasePlan->plan->description,
                        'title' => $lang == 'en'
                            ? ($purchasePlan->plan->title_en ?? $purchasePlan->plan->title)
                            : $purchasePlan->plan->title,

                        'subtitle' => $lang == 'en'
                            ? ($purchasePlan->plan->subtitle_en ?? $purchasePlan->plan->subtitle)
                            : $purchasePlan->plan->subtitle,

                        'description' => $lang == 'en'
                            ? ($purchasePlan->plan->description_en ?? $purchasePlan->plan->description)
                            : $purchasePlan->plan->description,
                        'amount' => '€' . number_format($purchasePlan->plan->amount, 2),

                        'is_purchase' => $purchasePlan->expiry_time >= now() ? 1 : 0,

                        'purchase_time' => $purchasePlan->purchase_time->format('Y-m-d H:i:s'),
                        'expiry_time' => $purchasePlan->expiry_time->format('Y-m-d H:i:s'),
                    ];
                }),
                'created_at' => $user->created_at->format('Y-m-d'),
            ];
        });

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $formattedUsers,
                'pagination' => [
                    'current_page' => $users->currentPage(),
                    'total_pages' => $users->lastPage(),
                    'per_page' => $users->perPage(),
                    'total' => $users->total(),
                ]
            ]
        ]);
    }

    /**
     * Toggle user admin status
     */
    public function toggleAdmin(Request $request, $userId)
    {
        $user = User::findOrFail($userId);

        // Prevent removing yourself as admin
        if ($user->id === $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot change your own admin status'
            ], 403);
        }

        $user->role = $user->role === 'admin' ? 'user' : 'admin';
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'User role updated successfully',
            'data' => [
                'user_id' => $user->id,
                'new_role' => $user->role,
            ]
        ]);
    }


    public function destroy(Request $request, $id)
    {
        $lang = $request->lang
            ?? $request->user()?->lang
            ?? 'es';
        $level = Level::find($id);

        if (!$level) {
            return response()->json([
                'success' => false,
                // 'message' => 'Level not found'
                'message' => $lang == 'en'
                    ? 'Level not found'
                    : 'Nivel no encontrado'
            ], 404);
        }

        $level->delete();

        return response()->json([
            'success' => true,
            // 'message' => 'Level deleted successfully'
            'message' => $lang == 'en'
                ? 'Level deleted successfully'
                : 'Nivel eliminado con éxito'
        ]);
    }
}
