<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Level;
use App\Models\QuizAttempt;
use Illuminate\Http\Request;
use Stichoza\GoogleTranslate\GoogleTranslate;

class LevelController extends Controller
{
    // GET ALL LEVELS

    public function index(Request $request)
    {
        $user = $request->user();

        $lang = $request->lang
            ?? $user?->lang
            ?? 'es';

        $levels = Level::query()

            ->when($request->category, function ($query) use ($request) {

                $query->where('category', $request->category);
            })

            ->when($request->type, function ($query) use ($request) {

                $query->where('type', $request->type);
            })

            ->get()

            ->map(function ($level) use ($user, $lang) {

                // Get latest attempt of this user for this level
                $attempt = QuizAttempt::where('user_id', $user->id)

                    ->where('level_id', $level->id)

                    ->latest()

                    ->first();

                return [

                    'id' => $level->id,

                    // 'name' => $level->name,
                    'name' => $lang == 'en'
                        ? ($level->name_en ?? $level->name)
                        : $level->name,

                    'category' => $level->category,

                    'type' => $level->type,

                    // 'description' => $level->description,
                    'description' => $lang == 'en'
                        ? ($level->description_en ?? $level->description)
                        : $level->description,

                    // Quiz Result Data
                    'quiz_result' => $attempt ? [
                        // 'attempt_id' => $attempt->id,
                        'total_questions' =>
                        $attempt->total_questions,
                        'correct_answers' =>
                        $attempt->correct_answers,

                        'wrong_answers' =>
                        $attempt->wrong_answers,

                        'score_percentage' =>
                        $attempt->score_percentage,

                        'is_passed' =>
                        $attempt->is_passed,

                        'completed_at' =>
                        $attempt->completed_at,

                    ] : (object)[]
                ];
            });

        return response()->json([

            'success' => true,

            'data' => $levels
        ]);
    }


    // STORE LEVEL
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'category' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:255',
        ]);

        $lang = $request->lang ?? 'es';

        // CHECK DUPLICATE
        $exists = Level::where('name', $request->name)
            ->where('category', $request->category)
            ->where('type', $request->type)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                // 'message' => 'Level name already exists in this category'
                'message' => $lang == 'en'
                    ? 'Level name already exists in this category'
                    : 'El nombre del nivel ya existe en esta categoría'
            ], 422);
        }

        $translator = new GoogleTranslate('en');

        $nameEn = $translator->translate($request->name);

        $descriptionEn = $request->description
            ? $translator->translate($request->description)
            : null;


        $level = Level::create([
            'name' => $request->name,
            'name_en' => $nameEn,
            'description' => $request->description,
            'description_en' => $descriptionEn,
            'status' => true,
            'category' => $request->category,
            'type' => $request->type,
        ]);

        $responseData = [
            'name' => $lang == 'en'
                ? ($level->name_en ?? $level->name)
                : $level->name,

            'description' => $lang == 'en'
                ? ($level->description_en ?? $level->description)
                : $level->description,

            'status' => $level->status,
            'category' => $level->category,
            'type' => $level->type,
            'updated_at' => $level->updated_at,
            'created_at' => $level->created_at,
            'id' => $level->id,

        ];

        return response()->json([
            'success' => true,
            // 'message' => 'Level created successfully',
            'message' => $lang == 'en'
                ? 'Level created successfully'
                : 'Nivel creado con éxito',
            'data' => $responseData
        ]);
    }

    // SHOW SINGLE LEVEL
    public function show(Request $request, $id)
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

        $responseData = [
            'id' => $level->id,
            'name' => $lang == 'en'
                ? ($level->name_en ?? $level->name)
                : $level->name,
            'type' => $level->type,
            'category' => $level->category,
            'description' => $lang == 'en'
                ? ($level->description_en ?? $level->description)
                : $level->description,
            'status' => $level->status,
            'created_at' => $level->created_at,
            'updated_at' => $level->updated_at,
        ];

        return response()->json([
            'success' => true,
            'data' => $responseData
        ]);
    }

    // UPDATE LEVEL
    public function update(Request $request, $id)
    {
        $lang = $request->lang ?? 'es';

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

        $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'status' => 'nullable|boolean',
            'category' => 'nullable|string|max:255',
            'type' => 'nullable|string|max:255',
        ]);

        // CHECK DUPLICATE EXCEPT CURRENT ID
        $exists = Level::where('name', $request->name)
            ->where('category', $request->category)
            ->where('id', '!=', $id)
            ->where('type', $request->type)
            ->exists();

        if ($exists) {
            return response()->json([
                'success' => false,
                // 'message' => 'Level name already exists in this category'
                'message' => $lang == 'en'
                    ? 'Level name already exists in this category'
                    : 'El nombre del nivel ya existe en esta categoría'
            ], 422);
        }

        $translator = new GoogleTranslate('en');

        $nameEn = $translator->translate($request->name);

        $descriptionEn = $request->description
            ? $translator->translate($request->description)
            : null;


        // $level->update($request->all());

        $level->update([
            'name' => $request->name,
            'name_en' => $nameEn,

            'description' => $request->description,
            'description_en' => $descriptionEn,

            'status' => $request->status ?? $level->status,
            'category' => $request->category,
            'type' => $request->type,
        ]);


        $responseData = [

            'id' => $level->id,
            'name' => $lang == 'en'
                ? ($level->name_en ?? $level->name)
                : $level->name,
            'type' => $level->type,
            'category' => $level->category,
            'description' => $lang == 'en'
                ? ($level->description_en ?? $level->description)
                : $level->description,
            'status' => $level->status,
            'created_at' => $level->created_at,
            'updated_at' => $level->updated_at,
        ];

        return response()->json([
            'success' => true,
            // 'message' => 'Level updated successfully',
            'message' => $lang == 'en'
            ? 'Level updated successfully'
            : 'Nivel actualizado con éxito',
            'data' => $responseData
        ]);
    }

    // DELETE LEVEL
    public function destroy(Request $request,$id)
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
