<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Level;
use App\Models\QuestionImage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use App\Models\PurchasePlan;
use Illuminate\Support\Facades\Auth;
use Stichoza\GoogleTranslate\GoogleTranslate;
use Illuminate\Http\Request;

class QuestionController extends Controller
{
    /**
     * Get questions for practice mode
     */
    // public function getPracticeQuestions(Request $request)
    // {
    //     $request->validate([
    //         'category' => 'required|in:car,motorcycle',
    //         'topic' => 'nullable|string',
    //         'limit' => 'nullable|integer|min:1|max:100',
    //     ]);

    //     $lang = $request->lang
    //         ?? Auth::user()->lang
    //         ?? 'es';


    //     $user = $request->user();
    //     $category = $request->category;
    //     $limit = $request->limit ?? 20;

    //     $query = Question::active()->category($category);

    //     // Check user access
    //     if (!$user || !$user->hasActiveSubscription($category)) {
    //         $query->free();
    //     }

    //     // Filter by topic if provided
    //     if ($request->topic) {
    //         $query->where('topic', $request->topic);
    //     }

    //     $questions = $query->with('quiz_images')
    //         ->inRandomOrder()
    //         ->limit($limit)
    //         ->get()
    //         ->map(function ($question) use ($lang) {

    //             if ($lang == 'en') {

    //                 $question->question_text =
    //                     $question->question_en
    //                     ?? $question->question_text;

    //                 $question->options =
    //                     $question->options_en
    //                     ?? $question->options;

    //                 $question->explanation =
    //                     $question->explanation_en
    //                     ?? $question->explanation;

    //                 $question->topic =
    //                     $question->topic_en
    //                     ?? $question->topic;
    //             }

    //             unset(
    //                 $question->question_en,
    //                 $question->options_en,
    //                 $question->explanation_en,
    //                 $question->topic_en
    //             );

    //             $question->images = $question->quiz_images ?? [];

    //             foreach ($question->images as $image) {

    //                 $image->image_url = asset('storage/' . $image->image);
    //             }

    //             $data = $question->toQuizFormat();

    //             $data['quiz_images'] = $question->images;

    //             return $data;


    //             // return $question->toQuizFormat();
    //         });

    //     return response()->json([
    //         'success' => true,
    //         'data' => [
    //             'questions' => $questions,
    //             'total' => $questions->count(),
    //         ]
    //     ]);
    // }

    public function getPracticeQuestions(Request $request)
    {
        $request->validate([

            'level_id' => 'required|exists:levels,id',
            'topic' => 'nullable|string',
            'category' => 'nullable|string',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $lang = $request->lang
            ?? Auth::user()->lang
            ?? 'es';

        $user = $request->user();

        $levelId = $request->level_id;
        $category = $request->category;


        $limit = $request->limit ?? 20;

        // =========================
        // GET LEVEL
        // =========================
        $level = Level::find($levelId);

        if (!$level) {

            return response()->json([
                'success' => false,
                // 'message' => 'Level not found'
                'message' => $lang == 'en'
                    ? 'Level not found'
                    : 'Nivel no encontrado'
            ], 404);
        }

        if ($level->type != 'practice') {

            return response()->json([
                'success' => false,
                // 'message' => 'Selected level is not a practice type'
                'message' => $lang == 'en'
                    ? 'Selected level is not a practice type'
                    : 'El nivel seleccionado no es de tipo práctica',
            ], 422);
        }

        // =========================
        // GET QUESTIONS
        // =========================
        $query = Question::active()

            ->where('level_id', $levelId);

        $hasPurchasePlan = PurchasePlan::where('user_id', $user?->id)
            ->where('expiry_time', '>=', now())
            ->exists();


        if (!$hasPurchasePlan) {
            $query->where('is_free', 1);
        }


        // if (!$user || !$user->hasActiveSubscription()) {

        //     $query->free();
        // }

        // =========================
        // FILTER BY TOPIC
        // =========================
        if ($request->topic) {

            $query->where('topic', $request->topic);
        }

        if ($request->filled('category')) {

            $query->where('category', $request->category);
        }

        // =========================
        // GET QUESTIONS
        // =========================
        $questions = $query->with('quiz_images')

            ->inRandomOrder()

            ->limit($limit)

            ->get()

            ->map(function ($question) use ($lang) {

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

                $question->images =
                    $question->quiz_images ?? [];

                foreach ($question->images as $image) {

                    $image->image_url =
                        asset('storage/' . $image->image);
                }

                $data = $question->toQuizFormat();

                $data['quiz_images'] =
                    $question->images;

                return $data;
            });

        return response()->json([

            'success' => true,

            'data' => [

                // 'level' => $levelId,

                // 'category' => $category,

                'questions' => $questions,

                'total' => $questions->count(),
            ]
        ]);
    }

    /**
     * Get questions for exam mode
     */
    // public function getExamQuestions(Request $request)
    // {
    //     $request->validate([
    //         'category' => 'required|in:car,motorcycle',
    //     ]);

    //     $lang = $request->lang
    //         ?? Auth::user()->lang
    //         ?? 'es';

    //     $user = $request->user();
    //     if (!$user) {
    //         return response()->json([
    //             'success' => false,
    //             'message' => 'Authentication required for exam mode'
    //         ], 401);
    //     }

    //     $category = $request->category;
    //     $examConfig = $this->getExamConfig($category);
    //     $query = Question::active()->category($category);

    //     // Check subscription
    //     if (!$user->hasActiveSubscription($category)) {
    //         $query->free();
    //     }

    //     $questions = $query->with('quiz_images')
    //         ->inRandomOrder()
    //         ->limit($examConfig['question_count'])
    //         ->get()
    //         ->map(function ($question) use ($lang) {

    //             if ($lang == 'en') {

    //                 $question->question_text =
    //                     $question->question_en
    //                     ?? $question->question_text;

    //                 $question->options =
    //                     $question->options_en
    //                     ?? $question->options;

    //                 $question->explanation =
    //                     $question->explanation_en
    //                     ?? $question->explanation;

    //                 $question->topic =
    //                     $question->topic_en
    //                     ?? $question->topic;
    //             }

    //             unset(
    //                 $question->question_en,
    //                 $question->options_en,
    //                 $question->explanation_en,
    //                 $question->topic_en
    //             );

    //             $question->images = $question->quiz_images ?? [];

    //             foreach ($question->images as $image) {

    //                 $image->image_url = asset('storage/' . $image->image);
    //             }

    //             $data = $question->toQuizFormat();

    //             $data['quiz_images'] = $question->images;

    //             return $data;
    //         });

    //     return response()->json([
    //         'success' => true,
    //         'data' => [
    //             'questions' => $questions,
    //             'total_questions' => $questions->count(),
    //             'time_limit_minutes' => $examConfig['time_limit'],
    //             'passing_percentage' => $examConfig['passing_percentage'],
    //         ]
    //     ]);
    // }

    public function getExamQuestions(Request $request)
    {
        $request->validate([
            'category' => 'nullable|string',
            'level_id' => 'required|exists:levels,id',
        ]);

        $lang = $request->lang
            ?? Auth::user()->lang
            ?? 'es';

        $user = $request->user();

        if (!$user) {

            return response()->json([
                'success' => false,
                // 'message' => 'Authentication required for exam mode'
                'message' => $lang == 'en'
                    ? 'Authentication required for exam mode'
                    : 'Se requiere autenticación para el modo examen',
            ], 401);
        }

        $category = $request->category;
        $levelId = $request->level_id;

        // =========================
        // GET LEVEL
        // =========================
        $level = Level::find($levelId);

        if (!$level) {

            return response()->json([
                'success' => false,
                // 'message' => 'Level not found'
                'message' => $lang == 'en'
                    ? 'Level not found'
                    : 'Nivel no encontrado',
            ], 404);
        }

        // =========================
        // ALLOW ONLY EXAM TYPE
        // =========================
        if ($level->type != 'exam') {

            return response()->json([
                'success' => false,
                // 'message' => 'Selected level is not an exam type'
                'message' => $lang == 'en'
                    ? 'Selected level is not an exam type'
                    : 'El nivel seleccionado no es de tipo examen',
            ], 422);
        }

        // =========================
        // EXAM CONFIG
        // =========================
        $examConfig = $this->getExamConfig(
            $level->category
        );

        // =========================
        // GET QUESTIONS
        // =========================
        $query = Question::active()

            ->where('level_id', $levelId);



        if ($request->filled('category')) {

            $query->where('category', $request->category);
        }

        $hasPurchasePlan = PurchasePlan::where('user_id', $user->id)
            ->where('expiry_time', '>=', now())
            ->exists();

        if (!$hasPurchasePlan) {
            $query->where('is_free', 1);
        }

        // if (!$user->hasActiveSubscription()) {

        //     $query->free();
        // }

        // =========================
        // GET QUESTIONS
        // =========================
        $questions = $query->with('quiz_images')

            ->inRandomOrder()

            ->limit($examConfig['question_count'])

            ->get()

            ->map(function ($question) use ($lang) {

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

                $question->images =
                    $question->quiz_images ?? [];

                foreach ($question->images as $image) {

                    $image->image_url =
                        asset('storage/' . $image->image);
                }

                $data = $question->toQuizFormat();

                $data['quiz_images'] =
                    $question->images;

                return $data;
            });

        return response()->json([

            'success' => true,

            'data' => [

                // 'level' => $levelId,
                'questions' => $questions,

                'total_questions' => $questions->count(),

                'time_limit_minutes' =>
                $examConfig['time_limit'],

                'passing_percentage' =>
                $examConfig['passing_percentage'],
            ]
        ]);
    }

    /**
     * Submit answer and get immediate feedback (Practice mode)
     */
    public function submitPracticeAnswer(Request $request)
    {
        $request->validate([
            'question_id' => 'required|exists:questions,id',
            'selected_answer' => 'required|integer|min:0|max:3',
        ]);

        $lang = $request->lang
            ?? Auth::user()->lang
            ?? 'es';

        $question = Question::findOrFail($request->question_id);
        $isCorrect = $question->isCorrect($request->selected_answer);

        $explanation = $lang == 'en'
            ? ($question->explanation_en ?? $question->explanation)
            : $question->explanation;

        return response()->json([
            'success' => true,
            'data' => [
                'is_correct' => $isCorrect,
                'correct_answer' => $question->correct_answer,
                // 'explanation' => $question->explanation,
                'explanation' => $explanation,
                'selected_answer' => $request->selected_answer,
            ]
        ]);
    }

    /**
     * Get available topics for a category
     */
    public function getTopics(Request $request)
    {
        $request->validate([
            'category' => 'required|in:car,motorcycle',
        ]);

        $lang = $request->lang
            ?? Auth::user()->lang
            ?? 'es';

        // $topics = Question::active()
        //     ->category($request->category)
        //     ->whereNotNull('topic')
        //     ->distinct()
        //     ->pluck('topic')
        //     ->filter()
        //     ->values();

        $topics = Question::active()
            ->category($request->category)
            ->whereNotNull('topic')
            ->distinct()
            ->get()
            ->map(function ($question) use ($lang) {

                /*
            |--------------------------------------------------------------------------
            | ENGLISH RESPONSE ONLY
            |--------------------------------------------------------------------------
            */

                if ($lang == 'en') {

                    return $question->topic_en ?? $question->topic;
                }

                return $question->topic;
            })
            ->filter()
            ->unique()
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'topics' => $topics,
            ]
        ]);
    }

    /**
     * Get exam configuration
     */
    private function getExamConfig($category)
    {
        // You can make this configurable via database/config
        return [
            'question_count' => 20,
            'time_limit' => 30, // minutes
            'passing_percentage' => 70,
        ];
    }


    public function uploadCsv(Request $request)
    {
        Log::info('CSV Upload API Started');

        $lang = $request->lang
            ?? Auth::user()->lang
            ?? 'es';

        $validator = Validator::make($request->all(), [

            'type' => 'required|in:question,level',

            'file' => 'required|mimes:csv,txt',

            'images' => 'nullable|array',

            'images.*' => 'image|mimes:jpg,jpeg,png,webp',

        ]);

        if ($validator->fails()) {

            Log::error('Validation Failed', [
                'errors' => $validator->errors()
            ]);

            return response()->json([

                'success' => false,

                'message' => $lang == 'en'
                    ? 'Validation failed'
                    : 'Validación fallida',

                'errors' => $validator->errors()

            ], 422);
        }

        try {

            Log::info('Validation Passed');

            $file = $request->file('file');

            Log::info('File Received', [
                'file_name' => $file->getClientOriginalName()
            ]);

            $csvLines = file($file->getRealPath());

            $csvLines = array_map(function ($line) {

                return mb_convert_encoding(
                    $line,
                    'UTF-8',
                    'UTF-8, ISO-8859-1, ISO-8859-15'
                );
            }, $csvLines);

            $csvData = array_map('str_getcsv', $csvLines);

            Log::info('CSV Read Successfully', [

                'total_rows' => count($csvData)

            ]);

            if (count($csvData) <= 1) {

                return response()->json([

                    'success' => false,

                    'message' => $lang == 'en'
                        ? 'CSV file is empty'
                        : 'El archivo CSV está vacío'

                ], 422);
            }


            $header = array_map(function ($value) {

                $value = trim($value);

                $value = preg_replace(
                    '/^\xEF\xBB\xBF/',
                    '',
                    $value
                );

                $value = str_replace(
                    'ï»¿',
                    '',
                    $value
                );

                return trim($value);
            }, $csvData[0]);

            Log::info('Clean Header', [

                'header' => $header

            ]);

            unset($csvData[0]);

            $inserted = [];

            $failed = [];

            $imageMap = [];

            if (
                $request->type == 'question' &&
                $request->hasFile('images')
            ) {

                Log::info(
                    'Multiple Images Upload Started'
                );

                foreach (
                    $request->file('images')
                    as $image
                ) {

                    $originalName =
                        $image->getClientOriginalName();

                    $imageMap[$originalName] = $image;

                    Log::info('Image Loaded', [

                        'image' => $originalName

                    ]);
                }
            }


            foreach ($csvData as $index => $row) {

                Log::info('Processing Row', [

                    'row_number' => $index + 1

                ]);

                try {

                    if (
                        count(array_filter($row)) == 0
                    ) {

                        continue;
                    }

                    $rowData = array_combine(
                        $header,
                        $row
                    );

                    Log::info('Row Data', [

                        'data' => $rowData

                    ]);


                    if ($request->type == 'level') {

                        $requiredFields = [

                            'name',
                            'category',
                            'type'

                        ];

                        foreach (
                            $requiredFields
                            as $field
                        ) {

                            if (!array_key_exists($field, $rowData)) {

                                $failed[] = [

                                    'row' => $index + 1,

                                    // 'error' =>
                                    // $field .
                                    //     ' column/header is missing'
                                    'error' => $lang == 'en'
                                        ? $field . ' column/header is missing'
                                        : 'Falta la columna/header ' . $field

                                ];

                                continue 2;
                            }


                            if (
                                trim($rowData[$field]) === ''
                            ) {

                                $failed[] = [

                                    'row' => $index + 1,

                                    // 'error' =>
                                    // $field .
                                    //     ' field is required'
                                    'error' => $lang == 'en'
                                        ? $field . ' field is required'
                                        : 'El campo ' . $field . ' es obligatorio'

                                ];

                                continue 2;
                            }
                        }


                        $exists = Level::where(

                            'name',
                            trim($rowData['name'])

                        )
                            ->where(

                                'category',
                                trim($rowData['category'])

                            )
                            ->where(

                                'type',
                                trim($rowData['type'])

                            )
                            ->exists();

                        if ($exists) {

                            $failed[] = [

                                'row' => $index + 1,

                                // 'error' =>
                                // 'Level already exists'
                                'error' => $lang == 'en'
                                    ? 'Level already exists'
                                    : 'El nivel ya existe'


                            ];

                            continue;
                        }


                        $translator =
                            new GoogleTranslate('en');

                        try {

                            $nameEn =
                                $translator->translate(
                                    $rowData['name']
                                );
                        } catch (\Exception $e) {

                            $nameEn =
                                $rowData['name'];
                        }

                        try {

                            $descriptionEn = !empty($rowData['description'])
                                ? $translator->translate(
                                    $rowData['description']
                                )
                                : null;
                        } catch (\Exception $e) {

                            $descriptionEn =
                                $rowData['description'];
                        }


                        $level = Level::create([

                            'name' =>
                            trim($rowData['name']),

                            'name_en' => $nameEn,

                            'description' =>
                            $rowData['description']
                                ?? null,

                            'description_en' =>
                            $descriptionEn,

                            'status' => true,

                            'category' =>
                            trim(
                                $rowData['category']
                            ),

                            'type' =>
                            trim($rowData['type']),
                        ]);

                        $inserted[] = [

                            'row' => $index + 1,

                            'level_id' => $level->id,

                            'message' => $lang == 'en'
                                ? 'Level created successfully'
                                : 'Nivel creado con éxito'
                        ];
                    }

                    /*
                |--------------------------------------------------------------------------
                | QUESTION CSV
                |--------------------------------------------------------------------------
                */

                    if ($request->type == 'question') {

                        $requiredFields = [

                            'question_text',
                            'option_1',
                            'option_2',
                            'option_3',
                            'option_4',
                            'correct_answer',
                            'explanation',
                            'category',
                            'level_id',
                            'type',
                            // 'images'

                        ];

                        foreach (
                            $requiredFields
                            as $field
                        ) {

                            if (
                                !isset($rowData[$field]) ||
                                trim($rowData[$field]) === ''
                            ) {

                                $failed[] = [

                                    'row' => $index + 1,


                                    'error' => $lang == 'en'
                                        ? $field . ' field is required'
                                        : 'El campo ' . $field . ' es obligatorio'

                                ];

                                continue 2;
                            }
                        }


                        $level = Level::find(
                            $rowData['level_id']
                        );

                        if (!$level) {

                            $failed[] = [

                                'row' => $index + 1,

                                // 'error' =>
                                // 'Level ID ' .
                                //     $rowData['level_id'] .
                                //     ' does not exist'
                                'error' => $lang == 'en'
                                    ? 'Level ID ' . $rowData['level_id'] . ' does not exist'
                                    : 'El ID de nivel ' . $rowData['level_id'] . ' no existe'

                            ];

                            continue;
                        }


                        if (
                            trim($level->category)
                            != trim(
                                $rowData['category']
                            )
                        ) {

                            $failed[] = [

                                'row' => $index + 1,

                                'error' => $lang == 'en'
                                    ? 'Category mismatch'
                                    : 'La categoría no coincide'

                            ];

                            continue;
                        }

                        /*
                    |--------------------------------------------------------------------------
                    | TYPE MATCH
                    |--------------------------------------------------------------------------
                    */

                        if (
                            trim($level->type)
                            != trim(
                                $rowData['type']
                            )
                        ) {

                            $failed[] = [

                                'row' => $index + 1,

                                // 'error' =>
                                // 'Type mismatch'
                                'error' => $lang == 'en'
                                    ? 'Type mismatch'
                                    : 'El tipo no coincide'

                            ];

                            continue;
                        }

                        /*
                    |--------------------------------------------------------------------------
                    | DUPLICATE QUESTION
                    |--------------------------------------------------------------------------
                    */

                        $exists = Question::where(

                            'question_text',
                            trim(
                                $rowData['question_text']
                            )

                        )
                            ->where(

                                'level_id',
                                $rowData['level_id']

                            )
                            ->exists();

                        if ($exists) {

                            $failed[] = [

                                'row' => $index + 1,

                                // 'error' =>
                                // 'Question already exists'
                                'error' => $lang == 'en'
                                    ? 'Question already exists'
                                    : 'La pregunta ya existe'

                            ];

                            continue;
                        }

                        /*
                    |--------------------------------------------------------------------------
                    | OPTIONS
                    |--------------------------------------------------------------------------
                    */

                        $optionsEs = [

                            trim($rowData['option_1']),
                            trim($rowData['option_2']),
                            trim($rowData['option_3']),
                            trim($rowData['option_4']),
                        ];

                        $questionEs =
                            trim(
                                $rowData['question_text']
                            );

                        $explanationEs =
                            trim(
                                $rowData['explanation']
                            );

                        $topicEs =
                            trim(
                                $rowData['topic'] ?? ''
                            );

                        /*
                    |--------------------------------------------------------------------------
                    | TRANSLATIONS
                    |--------------------------------------------------------------------------
                    */

                        try {

                            $questionEn =
                                GoogleTranslate::trans(
                                    $questionEs,
                                    'en',
                                    'es'
                                );
                        } catch (\Exception $e) {

                            $questionEn =
                                $questionEs;
                        }

                        $optionsEn = [];

                        foreach (
                            $optionsEs
                            as $option
                        ) {

                            try {

                                $optionsEn[] =
                                    GoogleTranslate::trans(
                                        $option,
                                        'en',
                                        'es'
                                    );
                            } catch (\Exception $e) {

                                $optionsEn[] =
                                    $option;
                            }
                        }

                        try {

                            $explanationEn =
                                GoogleTranslate::trans(
                                    $explanationEs,
                                    'en',
                                    'es'
                                );
                        } catch (\Exception $e) {

                            $explanationEn =
                                $explanationEs;
                        }

                        try {

                            $topicEn =
                                !empty($topicEs)
                                ? GoogleTranslate::trans(
                                    $topicEs,
                                    'en',
                                    'es'
                                )
                                : null;
                        } catch (\Exception $e) {

                            $topicEn = $topicEs;
                        }

                        /*
                    |--------------------------------------------------------------------------
                    | CREATE QUESTION
                    |--------------------------------------------------------------------------
                    */

                        $question = Question::create([

                            'question_text' =>
                            $questionEs,

                            'options' =>
                            $optionsEs,

                            'explanation' =>
                            $explanationEs,

                            'topic' =>
                            $topicEs,

                            'question_en' =>
                            $questionEn,

                            'options_en' =>
                            $optionsEn,

                            'explanation_en' =>
                            $explanationEn,

                            'topic_en' =>
                            $topicEn,

                            'correct_answer' =>
                            $rowData['correct_answer'],

                            'category' =>
                            trim(
                                $rowData['category']
                            ),

                            'is_free' =>
                            $rowData['is_free']
                                ?? false,

                            'difficulty' =>
                            $rowData['difficulty']
                                ?? 'medium',

                            'image_url' =>
                            $rowData['image_url']
                                ?? null,

                            'is_active' => true,

                            'level_id' =>
                            $rowData['level_id'],

                            'type' =>
                            trim($rowData['type']),
                        ]);

                        /*
                    |--------------------------------------------------------------------------
                    | STORE MULTIPLE IMAGES
                    |--------------------------------------------------------------------------
                    */

                        if (
                            !empty($rowData['images'])
                        ) {

                            $images = explode(
                                '|',
                                $rowData['images']
                            );

                            foreach (
                                $images
                                as $imageName
                            ) {

                                $imageName =
                                    trim($imageName);

                                /*
                            |--------------------------------------------------------------------------
                            | CHECK IMAGE EXISTS
                            |--------------------------------------------------------------------------
                            */

                                if (
                                    !isset(
                                        $imageMap[$imageName]
                                    )
                                ) {

                                    $failed[] = [

                                        'row' =>
                                        $index + 1,

                                        'error' =>
                                        'Image not uploaded: ' .
                                            $imageName

                                    ];

                                    continue;
                                }

                                $imageFile =
                                    $imageMap[$imageName];

                                /*
                            |--------------------------------------------------------------------------
                            | GENERATE FILE NAME
                            |--------------------------------------------------------------------------
                            */

                                $newFileName =
                                    time() .
                                    '_' .
                                    uniqid() .
                                    '_' .
                                    $imageName;

                             

                                $imageFile->storeAs(

                                    'questions',

                                    $newFileName,

                                    'public'
                                );

                              

                                QuestionImage::create([

                                    'question_id' =>
                                    $question->id,

                                    'image' =>
                                    'questions/' .
                                        $newFileName,
                                ]);
                            }
                        }

                        $inserted[] = [

                            'row' => $index + 1,

                            'question_id' =>
                            $question->id,

                            // 'message' =>
                            // 'Question created successfully'
                            'message' => $lang == 'en'
                                ? 'Question created successfully'
                                : 'Pregunta creada con éxito'
                        ];
                    }
                } catch (\Exception $e) {

                    Log::error('Row Failed', [

                        'row' => $index + 1,

                        'error' =>
                        $e->getMessage()

                    ]);

                    $failed[] = [

                        'row' => $index + 1,

                        'error' =>
                        $e->getMessage()

                    ];
                }
            }


            $insertedCount =
                count($inserted);

            $failedCount =
                count($failed);

            if (
                $insertedCount > 0 &&
                $failedCount == 0
            ) {

                $success = true;

                $message = $lang == 'en'
                    ? 'CSV uploaded successfully'
                    : 'CSV subido correctamente';
            } elseif (
                $insertedCount > 0 &&
                $failedCount > 0
            ) {

                $success = true;


                $message = $lang == 'en'
                    ? 'CSV uploaded partially. Some rows failed'
                    : 'CSV subido parcialmente. Algunas filas fallaron';
            } else {

                $success = false;

                $message = $lang == 'en'
                    ? 'CSV upload failed. No records inserted'
                    : 'La carga del CSV falló. No se insertaron registros';
            }
            return response()->json([

                'success' => $success,

                'message' => $message,

                'inserted_count' =>
                $insertedCount,

                'failed_count' =>
                $failedCount,

                'inserted' => $inserted,

                'failed' => $failed

            ], $success ? 200 : 422);
        } catch (\Exception $e) {

            Log::error('CSV Upload Failed', [

                'error' => $e->getMessage()

            ]);

            return response()->json([

                'success' => false,

                'message' => $e->getMessage()

            ], 500);
        }
    }

    public function downloadSampleCsv(Request $request)
    {

        $lang = $request->lang
            ?? Auth::user()->lang
            ?? 'es';
        $validator = Validator::make($request->all(), [

            'type' => 'required|in:question,level',

        ]);

        if ($validator->fails()) {

            return response()->json([

                'success' => false,

                'message' => $lang == 'en'
                ? 'Validation failed'
                : 'Validación fallida',

                'errors' => $validator->errors()

            ], 422);
        }

        try {

            $type = $request->type;


            if ($type == 'question') {

                $fileName = 'sample_questions.csv';

                $columns = [

                    'question_text',
                    'option_1',
                    'option_2',
                    'option_3',
                    'option_4',
                    'correct_answer',
                    'explanation',
                    'category',
                    'is_free',
                    'topic',
                    'difficulty',
                    'level_id',
                    'type',
                    'images'
                ];

                $data = [

                    [
                        '¿Qué significa esta señal de stop?',
                        'Detener el vehículo',
                        'Acelerar',
                        'Girar a la izquierda',
                        'Ignorar señal',
                        0,
                        'Debe detener completamente el vehículo en la señal de stop',
                        'car',
                        1,
                        'Señales de tráfico',
                        'easy',
                        41,
                        'practice',
                        'q1.png|q1_2.png'
                    ],

                    [
                        '¿Qué debe hacer en un semáforo rojo?',
                        'Detenerse',
                        'Acelerar',
                        'Usar bocina',
                        'Adelantar',
                        0,
                        'El vehículo debe detenerse en el semáforo rojo',
                        'car',
                        1,
                        'Reglas de tráfico',
                        'easy',
                        41,
                        'practice',
                        'q2.png|q2_2.png'
                    ],

                    [
                        '¿Para quién es obligatorio el casco?',
                        'Motociclistas',
                        'Conductores de coche',
                        'Peatones',
                        'Solo pasajeros',
                        0,
                        'El casco es obligatorio para motociclistas',
                        'motorcycle',
                        1,
                        'Seguridad',
                        'medium',
                        42,
                        'practice',
                        'q3.png|q3_2.png'
                    ],

                    [
                        '¿Qué indica un paso de peatones?',
                        'Cruce peatonal',
                        'Reductor de velocidad',
                        'Zona de estacionamiento',
                        'Parada de autobús',
                        0,
                        'El paso de peatones es para cruzar la calle',
                        'car',
                        1,
                        'Señales viales',
                        'easy',
                        41,
                        'practice',
                        'q4.png|q4_2.png'
                    ],

                    [
                        '¿Qué debe revisar antes de cambiar de carril?',
                        'Los espejos',
                        'La música',
                        'El combustible',
                        'La bocina',
                        0,
                        'Siempre debe revisar los espejos antes de cambiar de carril',
                        'car',
                        1,
                        'Normas de conducción',
                        'medium',
                        41,
                        'practice',
                        'q5.png|q5_2.png'
                    ]
                ];
            }


            if ($type == 'level') {

                $fileName = 'sample_levels.csv';

                $columns = [

                    'name',
                    'description',
                    'category',
                    'type'
                ];

                $data = [

                    [
                        'Nivel 1',
                        'Nivel básico para práctica de conducción',
                        'car',
                        'practice',
                    ],

                    [
                        'Nivel 2',
                        'Nivel intermedio para señales de tráfico',
                        'car',
                        'practice',
                    ],

                    [
                        'Nivel 3',
                        'Nivel avanzado para examen final',
                        'car',
                        'exam',
                    ],

                    [
                        'Nivel Moto 1',
                        'Nivel básico para motocicleta',
                        'motorcycle',
                        'practice',
                    ],

                    [
                        'Nivel Moto 2',
                        'Nivel avanzado para examen de motocicleta',
                        'motorcycle',
                        'exam',
                    ]
                ];
            }


            $path = storage_path(
                'app/public/' . $fileName
            );

        

            $file = fopen($path, 'w');

            

            fprintf(
                $file,
                chr(0xEF) .
                    chr(0xBB) .
                    chr(0xBF)
            );

         

            fputcsv($file, $columns);

           

            foreach ($data as $row) {

                fputcsv($file, $row);
            }

            fclose($file);

          

            return response()->download(

                $path,

                $fileName,

                [
                    'Content-Type' =>
                    'text/csv; charset=UTF-8',
                ]

            )->deleteFileAfterSend(true);
        } catch (\Exception $e) {

            return response()->json([

                'success' => false,
                
                'message' => $e->getMessage()

            ], 500);
        }
    }
}
