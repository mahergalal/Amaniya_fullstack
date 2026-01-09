<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProcessPaymentRequest;
use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
// STRIPE IMPORTS COMMENTED OUT - USING NOMOD INSTEAD
// use Stripe\Stripe;
// use Stripe\PaymentIntent;
// use Stripe\Webhook;
use PayPal\Api\Amount;
use PayPal\Api\Payer;
use PayPal\Api\Payment;
use PayPal\Api\PaymentExecution;
use PayPal\Api\RedirectUrls;
use PayPal\Api\Transaction;
use PayPal\Rest\ApiContext;
use PayPal\Auth\OAuthTokenCredential;

class ProfessionalPaymentController extends Controller
{
    /**
     * Initialize Stripe with API key
     * COMMENTED OUT - USING NOMOD INSTEAD
     */
    private function initializeStripe(): void
    {
        // STRIPE CODE COMMENTED OUT - USING NOMOD INSTEAD
        // Stripe::setApiKey(env('STRIPE_SECRET_KEY'));
    }

    /**
     * Get Nomod API Key
     */
    private function getNomodApiKey(): string
    {
        return 'sk_live_T6oDxp3f.IvDETQJKj1hjhPC7JeP7cwqeRyEBTuO2';
    }

    /**
     * Get PayPal API Context
     */
    private function getPayPalApiContext(): ApiContext
    {
        $apiContext = new ApiContext(
            new OAuthTokenCredential(
                env('PAYPAL_CLIENT_ID'),
                env('PAYPAL_SECRET')
            )
        );
        $apiContext->setConfig(['mode' => env('PAYPAL_MODE', 'sandbox')]);
        return $apiContext;
    }

    /**
     * Create Stripe Payment Intent for Visa/MasterCard
     * COMMENTED OUT - USING NOMOD INSTEAD
     * Now using createNomodPayment method
     */
    public function createStripePayment(Request $request): JsonResponse
    {
        // STRIPE CODE COMMENTED OUT - USING NOMOD INSTEAD
        // Redirecting to Nomod payment method
        return $this->createNomodPayment($request);
        
        /* COMMENTED OUT STRIPE CODE:
        try {
            $subscriptionPlan = SubscriptionPlan::findOrFail($request->subscription_plan_id);
            
            // Check if user already has an active subscription
            $userId = Auth::id();
            $existingSubscription = UserSubscription::where('user_id', $userId)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->first();
            
            if ($existingSubscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have an active subscription. You can only have one active subscription at a time.',
                    'data' => [
                        'current_subscription' => [
                            'plan_name' => $existingSubscription->subscriptionPlan->name,
                            'expires_at' => $existingSubscription->expires_at,
                            'status' => $existingSubscription->status
                        ]
                    ]
                ], 400);
            }
            
            // Real Stripe implementation:
            $this->initializeStripe();
            $amount = (float) $subscriptionPlan->price * 100; // Convert to cents

            $intent = PaymentIntent::create([
                'amount' => $amount,
                'currency' => 'usd',
                'payment_method_types' => ['card'],
                'metadata' => [
                    'user_id' => Auth::id(),
                    'subscription_plan_id' => $subscriptionPlan->id,
                    'plan_name' => $subscriptionPlan->name,
                ],
                'description' => "Subscription: {$subscriptionPlan->name}",
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'client_secret' => $intent->client_secret,
                    'payment_intent_id' => $intent->id,
                ],
                'message' => 'Stripe payment intent created successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('Stripe payment creation failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment intent: ' . $e->getMessage()
            ], 500);
        }
        */
    }

    /**
     * Create Nomod Payment for Visa/MasterCard
     */
    public function createNomodPayment(Request $request): JsonResponse
    {
        try {
            $subscriptionPlan = SubscriptionPlan::findOrFail($request->subscription_plan_id);
            
            // Check if user already has an active subscription
            $userId = Auth::id();
            $existingSubscription = UserSubscription::where('user_id', $userId)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->first();
            
            if ($existingSubscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have an active subscription. You can only have one active subscription at a time.',
                    'data' => [
                        'current_subscription' => [
                            'plan_name' => $existingSubscription->subscriptionPlan->name,
                            'expires_at' => $existingSubscription->expires_at,
                            'status' => $existingSubscription->status
                        ]
                    ]
                ], 400);
            }
            
            $amount = (float) $subscriptionPlan->price;
            $apiKey = $this->getNomodApiKey();
            
            // Create payment with Nomod API
            // Note: Update the endpoint URL based on Nomod's actual API documentation
            $response = Http::withHeaders([
                'X-API-KEY' => $apiKey,
                'Content-Type' => 'application/json'
            ])->post('https://api.nomod.com/v1/payments/create', [
                'amount' => $amount,
                'currency' => 'USD',
                'description' => "Subscription: {$subscriptionPlan->name}",
                'metadata' => [
                    'user_id' => $userId,
                    'subscription_plan_id' => $subscriptionPlan->id,
                    'plan_name' => $subscriptionPlan->name,
                ],
                'callback_url' => url('/api/v1/payments/nomod/callback'),
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                return response()->json([
                    'success' => true,
                    'data' => [
                        'payment_id' => $data['id'] ?? $data['payment_id'] ?? null,
                        'checkout_url' => $data['checkout_url'] ?? $data['url'] ?? null,
                        'client_secret' => $data['client_secret'] ?? $data['secret'] ?? null,
                    ],
                    'message' => 'Nomod payment created successfully'
                ]);
            } else {
                Log::error('Nomod payment creation failed', [
                    'status' => $response->status(),
                    'response' => $response->body()
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to create payment: ' . ($response->json()['message'] ?? 'Unknown error')
                ], 500);
            }

        } catch (\Exception $e) {
            Log::error('Nomod payment creation failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Create PayPal Payment
     */
    public function createPayPalPayment(Request $request): JsonResponse
    {
        try {
            $subscriptionPlan = SubscriptionPlan::findOrFail($request->subscription_plan_id);
            
            // Check if user already has an active subscription
            $userId = Auth::id();
            $existingSubscription = UserSubscription::where('user_id', $userId)
                ->where('status', 'active')
                ->where('expires_at', '>', now())
                ->first();
            
            if ($existingSubscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have an active subscription. You can only have one active subscription at a time.',
                    'data' => [
                        'current_subscription' => [
                            'plan_name' => $existingSubscription->subscriptionPlan->name,
                            'expires_at' => $existingSubscription->expires_at,
                            'status' => $existingSubscription->status
                        ]
                    ]
                ], 400);
            }
            
            // Real PayPal implementation:
            $amount = (float) $subscriptionPlan->price;

            $payer = new Payer();
            $payer->setPaymentMethod('paypal');

            $amountObj = new Amount();
            $amountObj->setCurrency('USD')->setTotal($amount);

            $transaction = new Transaction();
            $transaction->setAmount($amountObj)
                       ->setDescription("Subscription: {$subscriptionPlan->name}")
                       ->setCustom($request->subscription_plan_id);

            $redirectUrls = new RedirectUrls();
            $redirectUrls->setReturnUrl(url('/api/v1/payments/paypal/success'))
                         ->setCancelUrl(url('/api/v1/payments/paypal/cancel'));

            $payment = new Payment();
            $payment->setIntent('sale')
                    ->setPayer($payer)
                    ->setTransactions([$transaction])
                    ->setRedirectUrls($redirectUrls);

            $payment->create($this->getPayPalApiContext());

            // Store payment info in session for later verification
            session([
                'paypal_payment_id' => $payment->getId(),
                'subscription_plan_id' => $request->subscription_plan_id,
                'user_id' => Auth::id()
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'approval_url' => $payment->getApprovalLink(),
                    'payment_id' => $payment->getId(),
                ],
                'message' => 'PayPal payment created successfully'
            ]);

        } catch (\Exception $e) {
            Log::error('PayPal payment creation failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to create PayPal payment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Handle Stripe Webhook - Payment Confirmation
     * COMMENTED OUT - USING NOMOD INSTEAD
     * Now using nomodWebhook method
     */
    public function stripeWebhook(Request $request): JsonResponse
    {
        // STRIPE WEBHOOK COMMENTED OUT - USING NOMOD INSTEAD
        return $this->nomodWebhook($request);
        
        /* COMMENTED OUT STRIPE WEBHOOK CODE:
        try {
            $this->initializeStripe();
            
            $payload = $request->getContent();
            $event = json_decode($payload);

            // Verify webhook signature (in production, use proper signature verification)
            if ($event->type === 'payment_intent.succeeded') {
                $paymentIntent = $event->data->object;

                $userId = $paymentIntent->metadata->user_id;
                $subscriptionPlanId = $paymentIntent->metadata->subscription_plan_id;

                DB::beginTransaction();
                try {
                    // Create active subscription
                    $subscription = UserSubscription::create([
                        'user_id' => $userId,
                        'subscription_plan_id' => $subscriptionPlanId,
                        'starts_at' => now(),
                        'expires_at' => now()->addMonths(SubscriptionPlan::find($subscriptionPlanId)->duration_months),
                        'status' => 'active',
                        'amount_paid' => $paymentIntent->amount / 100, // Convert from cents
                        'payment_method' => 'stripe',
                        'transaction_id' => $paymentIntent->id,
                    ]);

                    Log::info("Stripe payment confirmed for user {$userId}, subscription {$subscription->id}");
                    
                    DB::commit();
                } catch (\Exception $e) {
                    DB::rollBack();
                    Log::error('Failed to create subscription after Stripe payment: ' . $e->getMessage());
                }
            }

            return response()->json(['status' => 'success'], 200);

        } catch (\Exception $e) {
            Log::error('Stripe webhook error: ' . $e->getMessage());
            return response()->json(['status' => 'error'], 400);
        }
        */
    }

    /**
     * Handle Nomod Webhook - Payment Confirmation
     */
    public function nomodWebhook(Request $request): JsonResponse
    {
        try {
            $payload = $request->all();
            Log::info('Nomod webhook received', ['payload' => $payload]);

            // Handle Nomod webhook events
            // Update this based on Nomod's actual webhook structure
            if (isset($payload['event']) && $payload['event'] === 'payment.succeeded') {
                $paymentData = $payload['data'] ?? $payload;
                
                $userId = $paymentData['metadata']['user_id'] ?? null;
                $subscriptionPlanId = $paymentData['metadata']['subscription_plan_id'] ?? null;
                $paymentId = $paymentData['id'] ?? $paymentData['payment_id'] ?? null;
                $amount = $paymentData['amount'] ?? 0;

                if ($userId && $subscriptionPlanId) {
                    DB::beginTransaction();
                    try {
                        $subscription = UserSubscription::create([
                            'user_id' => $userId,
                            'subscription_plan_id' => $subscriptionPlanId,
                            'starts_at' => now(),
                            'expires_at' => now()->addMonths(SubscriptionPlan::find($subscriptionPlanId)->duration_months),
                            'status' => 'active',
                            'amount_paid' => $amount,
                            'payment_method' => 'nomod',
                            'transaction_id' => $paymentId,
                        ]);

                        Log::info("Nomod payment confirmed for user {$userId}, subscription {$subscription->id}");
                        
                        DB::commit();
                    } catch (\Exception $e) {
                        DB::rollBack();
                        Log::error('Failed to create subscription after Nomod payment: ' . $e->getMessage());
                    }
                }
            }

            return response()->json(['status' => 'success'], 200);

        } catch (\Exception $e) {
            Log::error('Nomod webhook error: ' . $e->getMessage());
            return response()->json(['status' => 'error'], 400);
        }
    }

    /**
     * Handle PayPal Success Callback
     */
    public function paypalSuccess(Request $request): JsonResponse
    {
        try {
            $paymentId = $request->paymentId;
            $payerId = $request->PayerID;

            if (!$paymentId || !$payerId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Missing payment information'
                ], 400);
            }

            $payment = Payment::get($paymentId, $this->getPayPalApiContext());
            $execution = new PaymentExecution();
            $execution->setPayerId($payerId);

            $result = $payment->execute($execution, $this->getPayPalApiContext());

            if ($result->getState() == 'approved') {
                $subscriptionPlanId = session('subscription_plan_id');
                $userId = session('user_id');

                if ($subscriptionPlanId && $userId) {
                    DB::beginTransaction();
                    try {
                        $subscriptionPlan = SubscriptionPlan::findOrFail($subscriptionPlanId);
                        
                        $subscription = UserSubscription::create([
                            'user_id' => $userId,
                            'subscription_plan_id' => $subscriptionPlanId,
                            'starts_at' => now(),
                            'expires_at' => now()->addMonths($subscriptionPlan->duration_months),
                            'status' => 'active',
                            'amount_paid' => $subscriptionPlan->price,
                            'payment_method' => 'paypal',
                            'transaction_id' => $paymentId,
                        ]);

                        Log::info("PayPal payment confirmed for user {$userId}, subscription {$subscription->id}");
                        
                        DB::commit();

                        // Clear session data
                        session()->forget(['paypal_payment_id', 'subscription_plan_id', 'user_id']);

                        return response()->json([
                            'success' => true,
                            'message' => 'Payment completed successfully',
                            'data' => [
                                'subscription_id' => $subscription->id,
                                'plan_name' => $subscriptionPlan->name,
                            ]
                        ]);

                    } catch (\Exception $e) {
                        DB::rollBack();
                        Log::error('Failed to create subscription after PayPal payment: ' . $e->getMessage());
                        return response()->json([
                            'success' => false,
                            'message' => 'Payment verification failed'
                        ], 500);
                    }
                }
            }

            return response()->json([
                'success' => false,
                'message' => 'Payment was not approved'
            ], 400);

        } catch (\Exception $e) {
            Log::error('PayPal success callback error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed'
            ], 500);
        }
    }

    /**
     * Handle PayPal Cancel
     */
    public function paypalCancel(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Payment was cancelled by user'
        ], 400);
    }

    /**
     * Get Payment Methods Available
     */
    public function getPaymentMethods(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                [
                    'id' => 'nomod', // Changed from 'stripe' to 'nomod'
                    'name' => 'Visa / MasterCard',
                    'icon' => 'pi pi-credit-card',
                    'description' => 'Pay securely with your credit or debit card',
                    'enabled' => true
                ],
                [
                    'id' => 'paypal',
                    'name' => 'PayPal',
                    'icon' => 'pi pi-paypal',
                    'description' => 'Pay securely with PayPal',
                    'enabled' => true
                ]
            ],
            'message' => 'Payment methods retrieved successfully'
        ]);
    }

    /**
     * Verify Payment Status
     */
    public function verifyPayment(Request $request): JsonResponse
    {
        $transactionId = $request->transaction_id;
        $paymentMethod = $request->payment_method;

        try {
            if ($paymentMethod === 'nomod') {
                // Verify payment with Nomod API
                $apiKey = $this->getNomodApiKey();
                
                $response = Http::withHeaders([
                    'X-API-KEY' => $apiKey,
                    'Content-Type' => 'application/json'
                ])->get("https://api.nomod.com/v1/payments/{$transactionId}");
                
                if ($response->successful()) {
                    $data = $response->json();
                    
                    return response()->json([
                        'success' => true,
                        'data' => [
                            'status' => $data['status'] ?? $data['state'] ?? 'unknown',
                            'amount' => $data['amount'] ?? 0,
                            'currency' => $data['currency'] ?? 'USD',
                        ]
                    ]);
                } else {
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to verify payment'
                    ], 500);
                }
            } elseif ($paymentMethod === 'stripe') {
                // STRIPE VERIFICATION COMMENTED OUT - USING NOMOD INSTEAD
                /* COMMENTED OUT STRIPE CODE:
                $this->initializeStripe();
                $paymentIntent = PaymentIntent::retrieve($transactionId);
                
                return response()->json([
                    'success' => true,
                    'data' => [
                        'status' => $paymentIntent->status,
                        'amount' => $paymentIntent->amount / 100,
                        'currency' => $paymentIntent->currency,
                    ]
                ]);
                */
                return response()->json([
                    'success' => false,
                    'message' => 'Stripe payment method is no longer supported. Please use Nomod.'
                ], 400);
            } elseif ($paymentMethod === 'paypal') {
                $payment = Payment::get($transactionId, $this->getPayPalApiContext());
                
                return response()->json([
                    'success' => true,
                    'data' => [
                        'status' => $payment->getState(),
                        'amount' => $payment->getTransactions()[0]->getAmount()->getTotal(),
                        'currency' => $payment->getTransactions()[0]->getAmount()->getCurrency(),
                    ]
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => 'Invalid payment method'
            ], 400);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get Payment History for User
     */
    public function getPaymentHistory(): JsonResponse
    {
        $subscriptions = UserSubscription::where('user_id', Auth::id())
            ->with('subscriptionPlan')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $subscriptions,
            'message' => 'Payment history retrieved successfully'
        ]);
    }
}
