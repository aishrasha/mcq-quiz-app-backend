<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\Admin\AdminController;
use App\Http\Controllers\Api\LevelController;
use App\Http\Controllers\Api\PlanController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/social-login', [AuthController::class, 'socialLogin']);

// Protected routes (require authentication)
Route::middleware('auth:sanctum')->group(function () {
    
    // Authentication
    Route::post('/update-language', [AuthController::class, 'updateLanguage']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [AuthController::class, 'profile']);
    
    // Questions
    Route::prefix('questions')->group(function () {
        Route::post('/practice', [QuestionController::class, 'getPracticeQuestions']);
        Route::post('/exam', [QuestionController::class, 'getExamQuestions']);
        Route::post('/practice/submit', [QuestionController::class, 'submitPracticeAnswer']);
        Route::get('/topics', [QuestionController::class, 'getTopics']);
    });
    
    // Quiz
    Route::prefix('quiz')->group(function () {
        Route::post('/submit', [QuizController::class, 'submitQuiz']);
        Route::get('/history', [QuizController::class, 'getHistory']);
        Route::get('/result/{attemptId}', [QuizController::class, 'getResult']);
        Route::get('/progress', [QuizController::class, 'getProgress']);
    });
    
    // Subscriptions
    Route::prefix('subscription')->group(function () {
        Route::post('/validate', [SubscriptionController::class, 'validatePurchase']);
        Route::get('/status', [SubscriptionController::class, 'getStatus']);
        Route::post('/restore', [SubscriptionController::class, 'restorePurchases']);
        Route::delete('/{subscriptionId}/cancel', [SubscriptionController::class, 'cancel']);
    });

    Route::post('admin/get_levels',[LevelController::class, 'index']);
    Route::get('admin/levels/{id}', [LevelController::class, 'show']);
    Route::get('/get-plans', [PlanController::class, 'getPlans']);
    Route::post('/purchase-plan', [PlanController::class, 'purchasePlan']);
    
    // Admin routes (require admin role)
    Route::middleware('admin')->prefix('admin')->group(function () {
        
        // Questions management
        Route::get('/questions', [AdminController::class, 'getQuestions']);
        Route::post('/questions', [AdminController::class, 'createQuestion']);
        Route::put('/questions/{id}', [AdminController::class, 'updateQuestion']);
        Route::delete('/questions/{id}', [AdminController::class, 'deleteQuestion']);
        Route::post('/questions/bulk-upload', [AdminController::class, 'bulkUpload']);
        
        // User management
        Route::get('/users', [AdminController::class, 'getUsers']);
        Route::post('/users/{userId}/toggle-admin', [AdminController::class, 'toggleAdmin']);
        
        // Statistics
        Route::get('/statistics', [AdminController::class, 'getStatistics']);

        // Route::apiResource('levels', LevelController::class);
        Route::post('levels', [LevelController::class, 'store']);
        // Route::get('get_levels/{slug}', [LevelController::class, 'index']);
        
        Route::put('levels/{id}', [LevelController::class, 'update']);
        Route::delete('/levels/{id}', [AdminController::class, 'destroy']);
        Route::post('/upload-csv', [QuestionController::class, 'uploadCsv']);
    });
});

Route::get('/admin/download-sample-csv',[QuestionController::class, 'downloadSampleCsv']);



// Health check
Route::get('/health', function () {
    return response()->json([
        'success' => true,
        'message' => 'API is running',
        'timestamp' => now()->toIso8601String(),
    ]);
});
