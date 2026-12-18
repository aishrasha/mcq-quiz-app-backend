<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\DeviceToken;
use App\Models\PurchasePlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Register a new user
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => ['required', 'confirmed', Password::min(8)],
            'lang' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $lang = $request->lang ?? 'es';

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'user',
            'lang' => $lang,
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'success' => true,
            // 'message' => 'Registration successful',
            'message' => $lang == 'en'
            ? 'Registration successful'
            : 'Registro exitoso',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'avatar' => $user->avatar,
                ],
                'token' => $token,
            ]
        ], 201);
    }

    /**
     * Login user
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
            'lang' => 'nullable|string',

        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                // 'message' => 'Invalid credentials'
                'message' => $request->lang == 'en'
            ? 'Invalid credentials'
            : 'Credenciales inválidas'
            ], 401);
        }

        if ($request->filled('lang')) {
            $user->lang = $request->lang;
            $user->save();
        }

        $lang = $user->lang ?? 'es';

        $token = $user->createToken('auth-token')->plainTextToken;

        // Store device token if provided
        if ($request->has('fcm_token')) {
            $this->updateDeviceToken($user, $request);
        }

        $purchasePlans = PurchasePlan::with('plan')
            ->where('user_id', $user->id)
            ->where('expiry_time', '>=', now())
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            // 'message' => 'Login successful',
            'message' => $request->lang == 'en'
                ? 'Login successful'
                : 'Inicio de sesión exitoso',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'avatar' => $user->avatar,
                    'lang' => $user->lang,
                    'has_subscription' => $user->hasActiveSubscription(),
                ],

                'purchase_plan' => $purchasePlans->map(function ($purchasePlan) use ($lang) {

                    return [
                        'purchase_id' => $purchasePlan->id,
                        'plan_id' => $purchasePlan->plan->id,
                        'category' => $purchasePlan->plan->category,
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
                'token' => $token,
            ]
        ]);
    }

    /**
     * Social login (Google/Apple)
     */
    public function socialLogin(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'provider' => 'required|in:google,apple',
            'provider_id' => 'required',
            'email' => 'required|email',
            'name' => 'required',
            'avatar' => 'nullable|url',
            'lang' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $lang = $request->lang ?? 'es';

        $user = User::where('email', $request->email)
            ->orWhere(function ($query) use ($request) {
                $query->where('provider', $request->provider)
                    ->where('provider_id', $request->provider_id);
            })
            ->first();

        if ($user) {
            // Update provider info if needed
            if (!$user->provider) {
                $user->update([
                    'provider' => $request->provider,
                    'provider_id' => $request->provider_id,
                    'avatar' => $request->avatar,
                ]);
            }
        } else {
            // Create new user
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make(uniqid()), // Random password
                'provider' => $request->provider,
                'provider_id' => $request->provider_id,
                'avatar' => $request->avatar,
                'email_verified_at' => now(),
            ]);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        // Store device token if provided
        if ($request->has('fcm_token')) {
            $this->updateDeviceToken($user, $request);
        }

        return response()->json([
            'success' => true,
            // 'message' => 'Login successful',
            'message' => $lang == 'en'
            ? 'Login successful'
            : 'Inicio de sesión exitoso',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'avatar' => $user->avatar,
                    'has_subscription' => $user->hasActiveSubscription(),
                ],
                'token' => $token,
            ]
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        // Deactivate device token
        if ($request->has('fcm_token')) {
            DeviceToken::where('user_id', $request->user()->id)
                ->where('fcm_token', $request->fcm_token)
                ->update(['is_active' => false]);
        }

        $lang = $request->user()->lang ?? 'es';


        return response()->json([
            'success' => true,
            // 'message' => 'Logged out successfully'
            'message' => $lang == 'en'
            ? 'Logged out successfully'
            : 'Cierre de sesión exitoso'
        ]);
    }

    /**
     * Get current user profile
     */
    public function profile(Request $request)
    {
        $user = $request->user();

        $lang = $user->lang ?? 'es';

        $purchasePlans = PurchasePlan::with('plan')
            ->where('user_id', $user->id)
            ->where('expiry_time', '>=', now())
            ->latest()
            ->get();
        $subscription = $user->getActiveSubscription();

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'avatar' => $user->avatar,
                'has_subscription' => $user->hasActiveSubscription(),
                'subscription' => $subscription ? [
                    'plan_type' => $subscription->plan_type,
                    'expiry_date' => $subscription->expiry_date,
                    'days_remaining' => $subscription->daysRemaining(),
                    'auto_renew' => $subscription->auto_renew,
                ] : null,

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
                'created_at' => $user->created_at,
            ]
        ]);
    }

    /**
     * Update device token for push notifications
     */
    private function updateDeviceToken($user, $request)
    {
        DeviceToken::updateOrCreate(
            [
                'user_id' => $user->id,
                'fcm_token' => $request->fcm_token,
            ],
            [
                'platform' => $request->platform ?? 'android',
                'device_id' => $request->device_id,
                'is_active' => true,
                'last_used_at' => now(),
            ]
        );
    }

    public function updateLanguage(Request $request)
    {

        $request->validate([
            'lang' => 'required|in:en,es',
        ]);

        $user = $request->user();

        if (!$user) {

            return response()->json([
                'success' => false,
                // 'message' => 'User not authenticated'
                'message' => $request->lang == 'en'
                    ? 'User not authenticated'
                    : 'Usuario no autenticado'

            ], 400);
        }

        $user->lang = $request->lang;
        $user->save();

        return response()->json([

            'success' => true,
            // 'message' => 'Language updated successfully',
            'message' => $request->lang == 'en'
                ? 'Language updated successfully'
                : 'Idioma actualizado con éxito',
            'data' => [
                'language' => $user->lang,
            ]
        ]);
    }
}
