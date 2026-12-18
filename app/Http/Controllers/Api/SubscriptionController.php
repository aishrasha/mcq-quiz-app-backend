<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SubscriptionController extends Controller
{
    /**
     * Validate and create subscription (after in-app purchase)
     */
    public function validatePurchase(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'platform' => 'required|in:ios,android,web',
            'transaction_id' => 'required|string',
            'product_id' => 'required|string',
            'plan_type' => 'required|in:car,motorcycle,both',
            'receipt_data' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        // Check if transaction already exists
        $existing = Subscription::where('transaction_id', $request->transaction_id)->first();
        if ($existing) {
            return response()->json([
                'success' => false,
                'message' => 'Transaction already processed'
            ], 409);
        }

        // Calculate expiry date based on plan
        $expiryDate = $this->calculateExpiryDate($request->product_id);

        // Create subscription
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_type' => $request->plan_type,
            'platform' => $request->platform,
            'transaction_id' => $request->transaction_id,
            'product_id' => $request->product_id,
            'purchase_date' => now(),
            'expiry_date' => $expiryDate,
            'is_active' => true,
            'auto_renew' => $request->auto_renew ?? true,
            'receipt_data' => $request->receipt_data,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Subscription activated successfully',
            'data' => [
                'subscription' => [
                    'id' => $subscription->id,
                    'plan_type' => $subscription->plan_type,
                    'purchase_date' => $subscription->purchase_date,
                    'expiry_date' => $subscription->expiry_date,
                    'days_remaining' => $subscription->daysRemaining(),
                    'is_active' => $subscription->is_active,
                    'auto_renew' => $subscription->auto_renew,
                ]
            ]
        ], 201);
    }

    /**
     * Get user's subscription status
     */
    public function getStatus(Request $request)
    {
        $user = $request->user();
        
        $activeSubscriptions = Subscription::where('user_id', $user->id)
            ->active()
            ->get()
            ->map(function ($sub) {
                return [
                    'id' => $sub->id,
                    'plan_type' => $sub->plan_type,
                    'platform' => $sub->platform,
                    'purchase_date' => $sub->purchase_date->format('Y-m-d'),
                    'expiry_date' => $sub->expiry_date->format('Y-m-d'),
                    'days_remaining' => $sub->daysRemaining(),
                    'is_active' => $sub->is_active,
                    'auto_renew' => $sub->auto_renew,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'has_active_subscription' => $activeSubscriptions->isNotEmpty(),
                'subscriptions' => $activeSubscriptions,
            ]
        ]);
    }

    /**
     * Restore purchases (iOS)
     */
    public function restorePurchases(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'transaction_ids' => 'required|array',
            'transaction_ids.*' => 'string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();
        
        // Find subscriptions by transaction IDs
        $subscriptions = Subscription::whereIn('transaction_id', $request->transaction_ids)
            ->get();

        if ($subscriptions->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'No purchases found to restore'
            ], 404);
        }

        // Update user_id for restored subscriptions
        $subscriptions->each(function ($subscription) use ($user) {
            if ($subscription->user_id !== $user->id) {
                $subscription->update(['user_id' => $user->id]);
            }
        });

        $activeSubscriptions = $subscriptions->filter(function ($sub) {
            return $sub->isValid();
        });

        return response()->json([
            'success' => true,
            'message' => 'Purchases restored successfully',
            'data' => [
                'restored_count' => $activeSubscriptions->count(),
                'subscriptions' => $activeSubscriptions->map(function ($sub) {
                    return [
                        'plan_type' => $sub->plan_type,
                        'expiry_date' => $sub->expiry_date,
                        'days_remaining' => $sub->daysRemaining(),
                    ];
                }),
            ]
        ]);
    }

    /**
     * Cancel subscription
     */
    public function cancel(Request $request, $subscriptionId)
    {
        $user = $request->user();
        
        $subscription = Subscription::where('user_id', $user->id)
            ->findOrFail($subscriptionId);

        $subscription->update([
            'auto_renew' => false,
            'is_active' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled successfully'
        ]);
    }

    /**
     * Calculate expiry date based on product ID
     */
    private function calculateExpiryDate($productId)
    {
        // Parse product ID to determine duration
        // Examples: 
        // - com.quizapp.car.monthly -> 1 month
        // - com.quizapp.motorcycle.yearly -> 1 year
        
        if (str_contains($productId, 'yearly')) {
            return now()->addYear();
        } elseif (str_contains($productId, 'monthly')) {
            return now()->addMonth();
        } else {
            // Default to 1 month
            return now()->addMonth();
        }
    }
}
