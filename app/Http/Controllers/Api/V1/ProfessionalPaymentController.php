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
            $frontendUrl = config('app.frontend_url');
            
            // Create checkout with Nomod Checkout API (POST /v1/checkout)
            // According to Nomod API documentation
            $response = Http::withHeaders([
                'X-API-KEY' => $apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json'
            ])->post('https://api.nomod.com/v1/checkout', [
                'reference_id' => 'subscription_' . $userId . '_' . $subscriptionPlan->id . '_' . time(),
                'amount' => (string) $amount, // Amount must be string according to API
                'currency' => 'AED',
                'items' => [
                    [
                        'item_id' => 'plan_' . $subscriptionPlan->id,
                        'name' => "Subscription: {$subscriptionPlan->name}",
                        'quantity' => 1,
                        'unit_amount' => (string) $amount,
                    ]
                ],
                'discount' => '0.00',
                'success_url' => url('/api/v1/payments/nomod/callback?type=worker&plan_id=' . $subscriptionPlan->id . '&user_id=' . $userId),
                'failure_url' => url('/api/v1/payments/nomod/callback?type=worker&plan_id=' . $subscriptionPlan->id . '&user_id=' . $userId . '&status=cancel'),
                'cancelled_url' => url('/api/v1/payments/nomod/callback?type=worker&plan_id=' . $subscriptionPlan->id . '&user_id=' . $userId . '&status=cancel'),
                'metadata' => [
                    'user_id' => (string) $userId,
                    'subscription_plan_id' => (string) $subscriptionPlan->id,
                    'plan_name' => $subscriptionPlan->name,
                ],
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                // Extract checkout_id (could be 'id', 'checkout_id', or 'payment_id' depending on Nomod API response)
                $checkoutId = $data['id'] ?? $data['checkout_id'] ?? $data['payment_id'] ?? null;
                
                // Store checkout_id in session and database for callback retrieval
                if ($checkoutId) {
                    // Store in session
                    session([
                        'nomod_checkout_id_' . $userId . '_' . $subscriptionPlan->id => $checkoutId,
                        'nomod_checkout_created_at_' . $userId . '_' . $subscriptionPlan->id => now()->toDateTimeString()
                    ]);
                    
                    // Store in database as fallback
                    try {
                        DB::table('nomod_payment_links')->updateOrInsert(
                            ['link_id' => $checkoutId],
                            [
                                'user_id' => $userId,
                                'subscription_plan_id' => $subscriptionPlan->id,
                                'reference_id' => 'subscription_' . $userId . '_' . $subscriptionPlan->id . '_' . time(),
                                'status' => 'created',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]
                        );
                    } catch (\Exception $e) {
                        Log::warning('Could not store checkout_id in database', [
                            'error' => $e->getMessage(),
                            'checkout_id' => $checkoutId
                        ]);
                    }
                }
                
                return response()->json([
                    'success' => true,
                    'data' => [
                        'payment_id' => $checkoutId,
                        'checkout_id' => $checkoutId, // Explicitly include checkout_id for frontend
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
     * Handle Nomod Callback - Called after payment redirect
     * This endpoint retrieves checkout/link details using Nomod's Retrieve Checkout API
     * Supports both checkout sessions and payment links
     */
    public function nomodCallback(Request $request)
    {
        try {
            // Get ID from query parameters - Nomod might use different parameter names
            $checkoutId = $request->query('checkout_id') 
                ?? $request->query('link_id') 
                ?? $request->query('id') 
                ?? $request->query('checkout')
                ?? $request->query('link')
                ?? $request->query('checkout_id')
                ?? $request->query('session_id');
            
            // Also check for link ID in the URL path if callback comes from link payment
            if (!$checkoutId && $request->has('l')) {
                $checkoutId = $request->query('l');
            }
            
            // Check if this is a company subscription (from query params) - needed before redirect
            $isCompanySubscription = $request->query('type') === 'company';
            $companyId = $request->query('company_id');
            $planId = $request->query('plan_id');
            $frontendUrl = config('app.frontend_url');

            // If user cancelled (failure_url adds status=cancel), redirect to cancel immediately.
            // Do not create subscription or treat as success.
            if ($request->query('status') === 'cancel') {
                Log::info('Nomod payment cancelled by user (status=cancel in callback)', [
                    'query_params' => $request->all()
                ]);
                if ($isCompanySubscription) {
                    return redirect($frontendUrl . '/en/company/products?payment=cancel');
                } else {
                    return redirect($frontendUrl . '/en/worker/dashboard?payment=cancel');
                }
            }
            
            // If no checkout_id, try to retrieve it from session (stored when creating payment)
            if (!$checkoutId) {
                $userId = $request->query('user_id');
                $subscriptionPlanId = $request->query('plan_id');
                
                if ($isCompanySubscription && $companyId && $planId) {
                    // Try to get link_id from session first
                    $sessionKey = 'nomod_link_id_' . $companyId . '_' . $planId;
                    $checkoutId = session($sessionKey);
                    
                    if ($checkoutId) {
                        Log::info('Retrieved Nomod link_id from session', [
                            'link_id' => $checkoutId,
                            'company_id' => $companyId,
                            'plan_id' => $planId
                        ]);
                    } else {
                        // Fallback: Try to get from database
                        try {
                            $linkRecord = DB::table('nomod_payment_links')
                                ->where('company_id', $companyId)
                                ->where('plan_id', $planId)
                                ->orderBy('created_at', 'desc')
                                ->first();
                            
                            if ($linkRecord && $linkRecord->link_id) {
                                $checkoutId = $linkRecord->link_id;
                                Log::info('Retrieved Nomod link_id from database', [
                                    'link_id' => $checkoutId,
                                    'company_id' => $companyId,
                                    'plan_id' => $planId
                                ]);
                            }
                        } catch (\Exception $e) {
                            Log::warning('Could not retrieve link_id from database', [
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                    
                    if (!$checkoutId) {
                        Log::warning('Nomod link_id not found in session, trying to find by querying payments', [
                            'company_id' => $companyId,
                            'plan_id' => $planId,
                            'query_params' => $request->all()
                        ]);
                        
                        // Try to find the link by querying recent payments for this company
                        // This is a fallback if session doesn't work
                        $apiKey = $this->getNomodApiKey();
                        try {
                            // Query payments API to find recent payment for this company
                            $paymentsResponse = Http::withHeaders([
                                'X-API-KEY' => $apiKey,
                                'Content-Type' => 'application/json'
                            ])->get("https://api.nomod.com/v1/payments", [
                                'limit' => 10
                            ]);
                            
                            if ($paymentsResponse->successful()) {
                                $paymentsData = $paymentsResponse->json();
                                $payments = $paymentsData['results'] ?? $paymentsData['data'] ?? [];
                                
                                // Look for a payment with matching metadata
                                foreach ($payments as $payment) {
                                    $paymentMetadata = $payment['metadata'] ?? [];
                                    if (isset($paymentMetadata['company_id']) && 
                                        (string)$paymentMetadata['company_id'] === (string)$companyId &&
                                        isset($paymentMetadata['company_subscription_plan_id']) &&
                                        (string)$paymentMetadata['company_subscription_plan_id'] === (string)$planId) {
                                        // Found matching payment, get the link_id
                                        $checkoutId = $payment['link_id'] ?? $payment['checkout_id'] ?? null;
                                        if ($checkoutId) {
                                            Log::info('Found Nomod link_id from payments API', [
                                                'link_id' => $checkoutId,
                                                'payment_id' => $payment['id'] ?? null
                                            ]);
                                            break;
                                        }
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            Log::error('Failed to query payments API for link_id', [
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                } elseif (!$isCompanySubscription && $userId && $subscriptionPlanId) {
                    // Worker subscription: Try to get checkout_id from session first
                    $sessionKey = 'nomod_checkout_id_' . $userId . '_' . $subscriptionPlanId;
                    $checkoutId = session($sessionKey);
                    
                    if ($checkoutId) {
                        Log::info('Retrieved Nomod checkout_id from session (worker subscription)', [
                            'checkout_id' => $checkoutId,
                            'user_id' => $userId,
                            'plan_id' => $subscriptionPlanId
                        ]);
                    } else {
                        // Fallback: Try to get from database
                        try {
                            $linkRecord = DB::table('nomod_payment_links')
                                ->where('user_id', $userId)
                                ->where('subscription_plan_id', $subscriptionPlanId)
                                ->orderBy('created_at', 'desc')
                                ->first();
                            
                            if ($linkRecord && $linkRecord->link_id) {
                                $checkoutId = $linkRecord->link_id;
                                Log::info('Retrieved Nomod checkout_id from database (worker subscription)', [
                                    'checkout_id' => $checkoutId,
                                    'user_id' => $userId,
                                    'plan_id' => $subscriptionPlanId
                                ]);
                            }
                        } catch (\Exception $e) {
                            Log::warning('Could not retrieve checkout_id from database', [
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                    
                    if (!$checkoutId) {
                        // Last resort: Query Nomod payments API to find recent payment for this user
                        $apiKey = $this->getNomodApiKey();
                        try {
                            $paymentsResponse = Http::withHeaders([
                                'X-API-KEY' => $apiKey,
                                'Content-Type' => 'application/json'
                            ])->get("https://api.nomod.com/v1/payments", [
                                'limit' => 10
                            ]);
                            
                            if ($paymentsResponse->successful()) {
                                $paymentsData = $paymentsResponse->json();
                                $payments = $paymentsData['results'] ?? $paymentsData['data'] ?? [];
                                
                                // Look for a payment with matching metadata
                                foreach ($payments as $payment) {
                                    $paymentMetadata = $payment['metadata'] ?? [];
                                    if (isset($paymentMetadata['user_id']) && 
                                        (string)$paymentMetadata['user_id'] === (string)$userId &&
                                        isset($paymentMetadata['subscription_plan_id']) &&
                                        (string)$paymentMetadata['subscription_plan_id'] === (string)$subscriptionPlanId) {
                                        // Found matching payment, get the checkout_id
                                        $checkoutId = $payment['checkout_id'] ?? $payment['link_id'] ?? $payment['id'] ?? null;
                                        if ($checkoutId) {
                                            Log::info('Found Nomod checkout_id from payments API (worker subscription)', [
                                                'checkout_id' => $checkoutId,
                                                'payment_id' => $payment['id'] ?? null
                                            ]);
                                            break;
                                        }
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            Log::error('Failed to query payments API for checkout_id', [
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
                
                // If still no checkout_id and status is cancel, redirect immediately
                if (!$checkoutId && $request->query('status') === 'cancel') {
                    Log::info('Nomod payment cancelled (no checkout_id found)', [
                        'query_params' => $request->all()
                    ]);
                    if ($isCompanySubscription) {
                        return redirect($frontendUrl . '/en/company/products?payment=cancel');
                    } else {
                        return redirect($frontendUrl . '/en/worker/dashboard?payment=cancel');
                    }
                }
                
                // If still no checkout_id, log error and redirect
                if (!$checkoutId) {
                    Log::error('Nomod callback: Unable to find checkout/link ID', [
                        'query_params' => $request->all(),
                        'full_url' => $request->fullUrl(),
                        'is_company' => $isCompanySubscription,
                        'company_id' => $companyId,
                        'plan_id' => $planId
                    ]);
                    
                    if ($isCompanySubscription) {
                        return redirect($frontendUrl . '/en/company/products?payment=error&message=' . urlencode('Unable to verify payment. Please contact support with your payment reference.'));
                    } else {
                        return redirect($frontendUrl . '/en/worker/dashboard?payment=error&message=' . urlencode('Unable to verify payment. Please contact support with your payment reference.'));
                    }
                }
            }

            $apiKey = $this->getNomodApiKey();
            $checkoutData = null;
            $status = 'unknown';
            $paymentId = null;
            $amount = null;
            
            // Try Retrieve Checkout endpoint first (for checkout sessions)
            $checkoutResponse = Http::withHeaders([
                'X-API-KEY' => $apiKey,
                'Content-Type' => 'application/json'
            ])->get("https://api.nomod.com/v1/checkout/{$checkoutId}");

            if ($checkoutResponse->successful()) {
                $checkoutData = $checkoutResponse->json();
                $status = $checkoutData['status'] ?? 'unknown';
                $amount = $checkoutData['amount'] ?? null;
                $paymentId = $checkoutData['id'] ?? $checkoutId;
                
                // Check charges array to verify payment status
                // According to Nomod API, charges array contains payment information
                $charges = $checkoutData['charges'] ?? [];
                if (!empty($charges) && is_array($charges)) {
                    // Find the latest paid charge
                    $paidCharge = null;
                    foreach ($charges as $charge) {
                        $chargeStatus = $charge['status'] ?? '';
                        if ($chargeStatus === 'paid' || $chargeStatus === 'authorised' || $chargeStatus === 'enabled') {
                            $paidCharge = $charge;
                            break; // Use first paid charge found
                        }
                    }
                    
                    if ($paidCharge) {
                        // Payment confirmed via charges array
                        // Preserve the original status if it's 'enabled', otherwise set to 'paid'
                        $status = ($status === 'enabled') ? 'enabled' : 'paid';
                        $paymentId = $paidCharge['id'] ?? $paymentId;
                        $amount = $paidCharge['amount'] ?? $amount;
                        
                        Log::info('Nomod payment confirmed via charges array', [
                            'checkout_id' => $checkoutId,
                            'charge_id' => $paidCharge['id'] ?? null,
                            'charge_status' => $paidCharge['status'] ?? null,
                            'amount' => $amount
                        ]);
                    } elseif ($status === 'paid' || $status === 'enabled') {
                        // Checkout status is paid or enabled but no charge found - still consider it paid
                        Log::info('Nomod checkout status is paid/enabled (no charges array)', [
                            'checkout_id' => $checkoutId,
                            'status' => $status
                        ]);
                    }
                }
                
                Log::info('Nomod checkout retrieved', [
                    'checkout_id' => $checkoutId,
                    'status' => $status,
                    'charges_count' => count($charges),
                    'checkout_data' => $checkoutData
                ]);
            } else {
                // Fallback: Try link endpoint (for payment links like /l/{link_id})
                $linkResponse = Http::withHeaders([
                    'X-API-KEY' => $apiKey,
                    'Content-Type' => 'application/json'
                ])->get("https://api.nomod.com/v1/links/{$checkoutId}");

                if ($linkResponse->successful()) {
                    $linkData = $linkResponse->json();
                    $checkoutData = $linkData;
                    
                    // For links, we need to check for payments associated with the link
                    $paymentsResponse = Http::withHeaders([
                        'X-API-KEY' => $apiKey,
                        'Content-Type' => 'application/json'
                    ])->get("https://api.nomod.com/v1/payments", [
                        'link_id' => $checkoutId,
                        'limit' => 1
                    ]);

                    if ($paymentsResponse->successful()) {
                        $paymentsData = $paymentsResponse->json();
                        if (isset($paymentsData['results']) && is_array($paymentsData['results']) && count($paymentsData['results']) > 0) {
                            $latestPayment = $paymentsData['results'][0];
                            $paymentId = $latestPayment['id'] ?? null;
                            $status = $latestPayment['status'] ?? $latestPayment['state'] ?? 'unknown';
                            $amount = $latestPayment['amount'] ?? null;
                        } elseif (isset($paymentsData['data']) && is_array($paymentsData['data']) && count($paymentsData['data']) > 0) {
                            $latestPayment = $paymentsData['data'][0];
                            $paymentId = $latestPayment['id'] ?? null;
                            $status = $latestPayment['status'] ?? $latestPayment['state'] ?? 'unknown';
                            $amount = $latestPayment['amount'] ?? null;
                        }
                    }
                    
                    // If no payment found, check link status. 'paid' or 'enabled' means payment received.
                    // Note: 'enabled' status from Nomod can indicate a successful payment
                    if (!$paymentId) {
                        $linkStatus = $linkData['status'] ?? 'unknown';
                        if ($linkStatus === 'paid' || $linkStatus === 'enabled') {
                            $status = $linkStatus; // Keep the original status ('paid' or 'enabled')
                            $paymentId = $checkoutId;
                            $amount = $linkData['amount'] ?? null;
                        } else {
                            $status = $linkStatus;
                        }
                    }
                    
                    Log::info('Nomod link retrieved', [
                        'link_id' => $checkoutId,
                        'status' => $status,
                        'link_data' => $linkData
                    ]);
                } else {
                    Log::error('Nomod checkout/link retrieval failed', [
                        'checkout_id' => $checkoutId,
                        'checkout_status' => $checkoutResponse->status(),
                        'checkout_response' => $checkoutResponse->body(),
                        'link_status' => $linkResponse->status() ?? 'N/A',
                        'link_response' => $linkResponse->body() ?? 'N/A'
                    ]);
                    $frontendUrl = config('app.frontend_url');
                    return redirect($frontendUrl . '/en/worker/dashboard?payment=error&message=' . urlencode('Failed to retrieve payment details'));
                }
            }

            // Extract metadata if available (according to Nomod API, metadata is in checkout response)
            $metadata = $checkoutData['metadata'] ?? [];
            
            // Check if this is a company subscription (from query params)
            $isCompanySubscription = $request->query('type') === 'company';
            
            // Get IDs from query params first (more reliable), then fallback to metadata
            // Note: Metadata values are strings, so convert to integers if needed
            $userId = $request->query('user_id') ?? ($metadata['user_id'] ?? null);
            $subscriptionPlanId = $request->query('plan_id') ?? ($metadata['subscription_plan_id'] ?? null);
            $companyPlanId = $request->query('plan_id') ?? ($metadata['company_subscription_plan_id'] ?? null);
            $companyId = $request->query('company_id') ?? ($metadata['company_id'] ?? null);
            
            // Convert string IDs to integers if they're strings
            if ($userId && is_string($userId)) {
                $userId = (int) $userId;
            }
            if ($subscriptionPlanId && is_string($subscriptionPlanId)) {
                $subscriptionPlanId = (int) $subscriptionPlanId;
            }
            if ($companyPlanId && is_string($companyPlanId)) {
                $companyPlanId = (int) $companyPlanId;
            }
            if ($companyId && is_string($companyId)) {
                $companyId = (int) $companyId;
            }
            
            // Log the retrieved data for debugging
            Log::info('Nomod callback processing', [
                'checkout_id' => $checkoutId,
                'status' => $status,
                'is_company' => $isCompanySubscription,
                'company_id' => $companyId,
                'company_plan_id' => $companyPlanId,
                'user_id' => $userId,
                'subscription_plan_id' => $subscriptionPlanId,
                'metadata' => $metadata,
                'query_params' => $request->all(),
                'charges_count' => isset($checkoutData['charges']) ? count($checkoutData['charges']) : 0
            ]);
            
            $frontendUrl = config('app.frontend_url');
            
            // Check payment status - According to Nomod API: status can be 'paid', 'enabled', 'created', 'cancelled', 'expired'
            // 'enabled' status also indicates a successful payment
            // Also check charges array for payment confirmation
            $hasPaidCharge = false;
            if (isset($checkoutData['charges']) && is_array($checkoutData['charges'])) {
                foreach ($checkoutData['charges'] as $charge) {
                    $chargeStatus = $charge['status'] ?? '';
                    if ($chargeStatus === 'paid' || $chargeStatus === 'authorised' || $chargeStatus === 'enabled') {
                        $hasPaidCharge = true;
                        break;
                    }
                }
            }
            
            // Payment is successful if: checkout status is 'paid' or 'enabled' OR there's a paid/authorised/enabled charge
            $isPaymentSuccessful = ($status === 'paid' || $status === 'enabled') || $hasPaidCharge;
            
            Log::info('Nomod payment status check', [
                'checkout_id' => $checkoutId,
                'checkout_status' => $status,
                'has_paid_charge' => $hasPaidCharge,
                'is_payment_successful' => $isPaymentSuccessful,
                'charges' => $checkoutData['charges'] ?? []
            ]);
            
            if ($isPaymentSuccessful) {
                // Payment successful - create subscription if not already created
                if ($isCompanySubscription && $companyPlanId && $companyId) {
                    // Handle company subscription
                    $company = \App\Domain\Entities\Company::find($companyId);
                    if ($company) {
                        // Check if subscription already exists
                        $existingSubscription = \App\Models\CompanySubscription::where('company_id', $company->id)
                            ->where('company_subscription_plan_id', $companyPlanId)
                            ->where('transaction_id', $paymentId ?? $checkoutId)
                            ->first();
                        
                        if (!$existingSubscription) {
                            try {
                                DB::beginTransaction();
                                
                                $plan = \App\Models\CompanySubscriptionPlan::findOrFail($companyPlanId);
                                $finalAmount = $amount ?? $checkoutData['amount'] ?? $plan->price;
                                
                                $subscriptionService = app(\App\Application\Services\CompanySubscriptionService::class);
                                $subscription = $subscriptionService->createSubscription(
                                    $company->id,
                                    $companyPlanId,
                                    [
                                        'starts_at' => now(),
                                        'expires_at' => now()->addMonth(),
                                        'status' => 'active',
                                        'amount_paid' => $finalAmount,
                                        'payment_method' => 'nomod',
                                        'transaction_id' => $paymentId ?? $checkoutId,
                                    ]
                                );

                                Log::info("Nomod payment confirmed via callback for company {$company->id}, subscription {$subscription->id}");
                                
                                DB::commit();
                            } catch (\Exception $e) {
                                DB::rollBack();
                                Log::error('Failed to create company subscription after Nomod callback: ' . $e->getMessage());
                            }
                        }
                    }
                    
                    return redirect($frontendUrl . '/en/company/products?payment=success&checkout_id=' . urlencode($checkoutId));
                } elseif ($userId && $subscriptionPlanId) {
                    // Handle worker subscription
                    // Check if subscription already exists (might have been created via webhook)
                    $existingSubscription = UserSubscription::where('user_id', $userId)
                        ->where('subscription_plan_id', $subscriptionPlanId)
                        ->where('transaction_id', $paymentId ?? $checkoutId)
                        ->first();
                    
                    if (!$existingSubscription) {
                        try {
                            DB::beginTransaction();
                            
                            $subscriptionPlan = SubscriptionPlan::findOrFail($subscriptionPlanId);
                            $finalAmount = $amount ?? $checkoutData['amount'] ?? $subscriptionPlan->price;
                            
                            $subscription = UserSubscription::create([
                                'user_id' => $userId,
                                'subscription_plan_id' => $subscriptionPlanId,
                                'starts_at' => now(),
                                'expires_at' => now()->addMonths($subscriptionPlan->duration_months),
                                'status' => 'active',
                                'amount_paid' => $finalAmount,
                                'payment_method' => 'nomod',
                                'transaction_id' => $paymentId ?? $checkoutId,
                            ]);

                            Log::info("Nomod payment confirmed via callback for user {$userId}, subscription {$subscription->id}", [
                                'subscription_id' => $subscription->id,
                                'user_id' => $userId,
                                'plan_id' => $subscriptionPlanId,
                                'amount' => $finalAmount,
                                'transaction_id' => $paymentId ?? $checkoutId
                            ]);
                            
                            DB::commit();
                        } catch (\Exception $e) {
                            DB::rollBack();
                            Log::error('Failed to create subscription after Nomod callback', [
                                'error' => $e->getMessage(),
                                'trace' => $e->getTraceAsString(),
                                'user_id' => $userId,
                                'plan_id' => $subscriptionPlanId,
                                'checkout_id' => $checkoutId
                            ]);
                            // Still redirect to success but log the error
                        }
                    } else {
                        Log::info("Subscription already exists for user {$userId}, plan {$subscriptionPlanId}", [
                            'existing_subscription_id' => $existingSubscription->id
                        ]);
                    }
                    
                    return redirect($frontendUrl . '/en/worker/dashboard?payment=success&checkout_id=' . urlencode($checkoutId));
                } else {
                    // No metadata or missing user_id/plan_id - log warning and redirect
                    Log::warning('Nomod payment successful but missing user_id or subscription_plan_id', [
                        'checkout_id' => $checkoutId,
                        'status' => $status,
                        'user_id' => $userId,
                        'subscription_plan_id' => $subscriptionPlanId,
                        'is_company' => $isCompanySubscription,
                        'metadata' => $metadata,
                        'query_params' => $request->all()
                    ]);
                    
                    // Redirect with checkout ID for frontend to handle
                    if ($isCompanySubscription) {
                        return redirect($frontendUrl . '/en/company/products?payment=success&checkout_id=' . urlencode($checkoutId));
                    } else {
                        return redirect($frontendUrl . '/en/worker/dashboard?payment=success&checkout_id=' . urlencode($checkoutId));
                    }
                }
            } elseif ($status === 'cancelled' || $status === 'expired' || $request->query('status') === 'cancel') {
                // According to Nomod API: 'cancelled' and 'expired' are the failure states
                Log::info('Nomod payment cancelled or expired', [
                    'checkout_id' => $checkoutId,
                    'status' => $status
                ]);
                if ($isCompanySubscription) {
                    // Include language prefix in redirect URL
                    return redirect($frontendUrl . '/en/company/products?payment=cancel' . ($checkoutId ? '&checkout_id=' . urlencode($checkoutId) : ''));
                } else {
                    return redirect($frontendUrl . '/en/worker/dashboard?payment=cancel' . ($checkoutId ? '&checkout_id=' . urlencode($checkoutId) : ''));
                }
            } else {
                // Status is 'created' or unknown - payment not yet completed
                // According to Nomod API: 'created' means checkout created but not paid yet
                Log::warning('Nomod payment status is not paid', [
                    'checkout_id' => $checkoutId,
                    'status' => $status,
                    'expected' => 'paid'
                ]);
                
                if ($isCompanySubscription) {
                    return redirect($frontendUrl . '/en/company/products?payment=pending&checkout_id=' . urlencode($checkoutId) . '&status=' . urlencode($status));
                } else {
                    return redirect($frontendUrl . '/en/worker/dashboard?payment=pending&checkout_id=' . urlencode($checkoutId) . '&status=' . urlencode($status));
                }
            }

        } catch (\Exception $e) {
            Log::error('Nomod callback error: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
                'request_params' => $request->all()
            ]);
            $frontendUrl = config('app.frontend_url');
            return redirect($frontendUrl . '/en/worker/dashboard?payment=error&message=' . urlencode('Payment verification failed'));
        }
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
        $transactionId = $request->transaction_id ?? $request->checkout_id;
        $paymentMethod = $request->payment_method;

        try {
            if ($paymentMethod === 'nomod') {
                // Verify payment with Nomod API using Retrieve Checkout endpoint
                $apiKey = $this->getNomodApiKey();
                
                // Try Retrieve Checkout endpoint first (recommended by Nomod)
                $response = Http::withHeaders([
                    'X-API-KEY' => $apiKey,
                    'Content-Type' => 'application/json'
                ])->get("https://api.nomod.com/v1/checkout/{$transactionId}");
                
                // If checkout endpoint fails, try payments endpoint as fallback
                if (!$response->successful()) {
                    $response = Http::withHeaders([
                        'X-API-KEY' => $apiKey,
                        'Content-Type' => 'application/json'
                    ])->get("https://api.nomod.com/v1/payments/{$transactionId}");
                }
                
                if ($response->successful()) {
                    $data = $response->json();
                    
                    return response()->json([
                        'success' => true,
                        'data' => [
                            'status' => $data['status'] ?? $data['state'] ?? 'unknown',
                            'amount' => $data['amount'] ?? 0,
                            'currency' => $data['currency'] ?? 'USD',
                            'checkout_id' => $data['id'] ?? $transactionId,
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
