<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Plan;
use App\Models\PurchasePlan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;

class PlanController extends Controller
{
    public function getPlans()
    {
        try {

            $user = auth()->user();

            $lang = $user->lang ?? 'es';

            $plans = Plan::latest()->get();

            $data = $plans->map(function ($plan) use ($user, $lang) {

                $purchase = PurchasePlan::where('user_id', $user->id)
                    ->where('plan_id', $plan->id)
                    ->where('expiry_time', '>=', now())
                    ->first();

                return [
                    'id' => $plan->id,
                    'category' => $plan->category,
                    // 'title' => $plan->title,
                    // 'subtitle' => $plan->subtitle,
                    // 'description' => $plan->description,
                    'title' => $lang == 'en'
                        ? ($plan->title_en ?? $plan->title)
                        : $plan->title,

                    'subtitle' => $lang == 'en'
                        ? ($plan->subtitle_en ?? $plan->subtitle)
                        : $plan->subtitle,

                    'description' => $lang == 'en'
                        ? ($plan->description_en ?? $plan->description)
                        : $plan->description,
                    'amount' => '€' . number_format($plan->amount, 2),
                    'is_purchase' => $purchase ? 1 : 0,
                    'expiry_time' => $purchase
                        ? $purchase->expiry_time->format('Y-m-d H:i:s')
                        : null,
                    'created_at' => $plan->created_at->format('Y-m-d H:i:s'),
                ];
            });

            return response()->json([
                'success' => true,
                // 'message' => 'Plans fetched successfully',
                'message' => $lang == 'en'
                    ? 'Plans fetched successfully'
                    : 'Planes obtenidos con éxito',
                'data' => $data,
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                // 'message' => 'Something went wrong',
                'message' => $lang == 'en'
                    ? 'Something went wrong'
                    : 'Algo salió mal',
                'error' => $e->getMessage(),
            ], 500);
        }
    }


    public function purchasePlan(Request $request)
    {
        try {

            $validator = Validator::make($request->all(), [
                'plan_id' => 'required|exists:plans,id',
                'purchase_time' => 'required|date_format:Y-m-d H:i:s',
            ]);

            if ($validator->fails()) {

                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }

            // Logged In User
            $user = auth()->user();

            $lang = $user->lang ?? 'es';

            // Get Plan
            $plan = Plan::find($request->plan_id);

            // ==================================================
            // CHECK IF USER ALREADY PURCHASED ACTIVE PLAN
            // ==================================================
            $alreadyPurchased = PurchasePlan::where('user_id', $user->id)
                ->where('plan_id', $request->plan_id)
                ->where('expiry_time', '>=', now())
                ->exists();

            if ($alreadyPurchased) {

                return response()->json([
                    'success' => false,
                    // 'message' => 'You have already purchased this plan',
                    'message' => $lang == 'en'
                        ? 'You have already purchased this plan'
                        : 'Ya has comprado este plan',
                ], 422);
            }

            // Purchase Time
            $purchaseTime = Carbon::parse($request->purchase_time);

            // Expiry Time (30 Days)
            $expiryTime = Carbon::parse($request->purchase_time)->addDays(30);

            // Create Purchase Plan
            $purchasePlan = PurchasePlan::create([
                'user_id' => $user->id,
                'plan_id' => $request->plan_id,
                'purchase_time' => $purchaseTime,
                'expiry_time' => $expiryTime,
            ]);

            return response()->json([
                'success' => true,
                // 'message' => 'Plan purchased successfully',
                'message' => $lang == 'en'
                    ? 'Plan purchased successfully'
                    : 'Plan comprado con éxito',
                'data' => [
                    'purchase_id' => $purchasePlan->id,
                    'user_id' => $purchasePlan->user_id,
                    'plan_id' => $purchasePlan->plan_id,
                    // 'title' => $plan->title,
                    'title' => $lang == 'en'
                        ? ($plan->title_en ?? $plan->title)
                        : $plan->title,
                    'category' => $plan->category,
                    'amount' => '€' . number_format($plan->amount, 2),
                    'purchase_time' => $purchasePlan->purchase_time->format('Y-m-d H:i:s'),
                    'expiry_time' => $purchasePlan->expiry_time->format('Y-m-d H:i:s'),
                ]
            ], 200);
        } catch (\Exception $e) {

            return response()->json([
                'success' => false,
                // 'message' => 'Something went wrong',
                'message' => $lang == 'en'
                    ? 'Something went wrong'
                    : 'Algo salió mal',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
