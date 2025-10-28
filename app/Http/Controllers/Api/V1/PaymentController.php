<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProcessPaymentRequest;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    public function __construct(
        private PaymentService $paymentService
    ) {}

    /**
     * Test endpoint to check if payment controller is working
     */
    public function test(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Payment controller is working',
            'timestamp' => now()
        ]);
    }

    /**
     * Process payment for subscription
     */
    public function processPayment(ProcessPaymentRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $user = Auth::user();
            $subscriptionPlan = SubscriptionPlan::findOrFail($request->subscription_plan_id);

            // Validate payment method
            $paymentResult = $this->paymentService->processPayment([
                'amount' => $subscriptionPlan->price,
                'currency' => 'USD',
                'payment_method' => $request->payment_method,
                'payment_data' => $request->payment_data,
                'user_id' => $user->id,
                'subscription_plan_id' => $subscriptionPlan->id
            ]);

            if (!$paymentResult['success']) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Payment processing failed',
                    'error' => $paymentResult['error']
                ], 400);
            }

            // Create user subscription
            $userSubscription = UserSubscription::create([
                'user_id' => $user->id,
                'subscription_plan_id' => $subscriptionPlan->id,
                'starts_at' => now(),
                'expires_at' => now()->addMonths($subscriptionPlan->duration_months),
                'status' => 'active',
                'amount_paid' => $subscriptionPlan->price,
                'payment_method' => $request->payment_method,
                'transaction_id' => $paymentResult['transaction_id']
            ]);

            DB::commit();

            Log::info('Subscription payment processed successfully', [
                'user_id' => $user->id,
                'subscription_plan_id' => $subscriptionPlan->id,
                'transaction_id' => $paymentResult['transaction_id'],
                'amount' => $subscriptionPlan->price
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Payment processed successfully',
                'data' => [
                    'subscription' => $userSubscription->load('subscriptionPlan'),
                    'transaction_id' => $paymentResult['transaction_id']
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Payment processing failed', [
                'user_id' => Auth::id(),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Payment processing failed',
                'error' => 'An unexpected error occurred'
            ], 500);
        }
    }

    /**
     * Get payment methods
     */
    public function getPaymentMethods(): JsonResponse
    {
        $paymentMethods = [
            [
                'id' => 'paypal',
                'name' => 'PayPal',
                'icon' => 'pi pi-paypal',
                'description' => 'Pay securely with PayPal',
                'enabled' => true
            ],
            [
                'id' => 'stripe',
                'name' => 'Credit/Debit Card',
                'icon' => 'pi pi-credit-card',
                'description' => 'Pay with Visa, MasterCard, or other cards',
                'enabled' => true
            ],
            [
                'id' => 'bank_transfer',
                'name' => 'Bank Transfer',
                'icon' => 'pi pi-building',
                'description' => 'Direct bank transfer',
                'enabled' => false
            ]
        ];

        return response()->json([
            'success' => true,
            'data' => $paymentMethods
        ]);
    }

    /**
     * Verify payment status
     */
    public function verifyPayment(Request $request): JsonResponse
    {
        $request->validate([
            'transaction_id' => 'required|string'
        ]);

        try {
            $verificationResult = $this->paymentService->verifyPayment($request->transaction_id);

            return response()->json([
                'success' => true,
                'data' => $verificationResult
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    /**
     * Get user's payment history
     */
    public function getPaymentHistory(): JsonResponse
    {
        $user = Auth::user();
        
        $payments = UserSubscription::where('user_id', $user->id)
            ->with('subscriptionPlan')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    /**
     * Cancel subscription
     */
    public function cancelSubscription(Request $request): JsonResponse
    {
        $request->validate([
            'subscription_id' => 'required|exists:user_subscriptions,id',
            'reason' => 'nullable|string|max:500'
        ]);

        try {
            $user = Auth::user();
            $subscription = UserSubscription::where('id', $request->subscription_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->firstOrFail();

            $subscription->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $request->reason
            ]);

            // Process refund if applicable
            $refundResult = $this->paymentService->processRefund([
                'transaction_id' => $subscription->transaction_id,
                'amount' => $subscription->amount_paid,
                'reason' => $request->reason
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Subscription cancelled successfully',
                'data' => [
                    'subscription' => $subscription->fresh(),
                    'refund_processed' => $refundResult['success'] ?? false
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel subscription',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}