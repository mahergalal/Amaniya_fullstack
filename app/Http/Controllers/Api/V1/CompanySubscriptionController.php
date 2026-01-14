<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Application\Services\CompanySubscriptionService;
use App\Http\Requests\CompanySubscriptionRequest;
use App\Http\Resources\CompanySubscriptionResource;
use App\Models\CompanySubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
// STRIPE IMPORTS COMMENTED OUT - USING NOMOD INSTEAD
// use Stripe\Stripe;
// use Stripe\PaymentIntent;
// use Stripe\PaymentMethod;

class CompanySubscriptionController extends Controller
{
    public function __construct(
        private CompanySubscriptionService $subscriptionService
    ) {}

    /**
     * Display a listing of company subscriptions.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        try {
            $perPage = $request->get('per_page', 15);
            $subscriptions = $this->subscriptionService->getPaginatedSubscriptions($perPage);
            
            return CompanySubscriptionResource::collection($subscriptions);
        } catch (\Exception $e) {
            \Log::error('Error loading company subscriptions', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }

    /**
     * Display active subscriptions.
     */
    public function active(): AnonymousResourceCollection
    {
        $subscriptions = $this->subscriptionService->getActiveSubscriptions();
        return CompanySubscriptionResource::collection($subscriptions);
    }

    /**
     * Get subscriptions for a specific company.
     */
    public function companySubscriptions(int $companyId): AnonymousResourceCollection
    {
        $subscriptions = $this->subscriptionService->getCompanySubscriptions($companyId);
        return CompanySubscriptionResource::collection($subscriptions);
    }

    /**
     * Get active subscription for a company.
     */
    public function companyActiveSubscription(int $companyId): JsonResponse
    {
        $subscription = $this->subscriptionService->getCompanyActiveSubscription($companyId);
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'No active subscription found for this company'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Store a newly created subscription.
     */
    public function store(CompanySubscriptionRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            
            $subscription = $this->subscriptionService->createSubscription(
                $data['company_id'],
                $data['company_subscription_plan_id'],
                $data
            );
            
            // Load relationships for the resource
            $subscription->load(['company', 'subscriptionPlan']);
            
            return response()->json([
                'success' => true,
                'message' => 'Subscription created successfully',
                'data' => new CompanySubscriptionResource($subscription)
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Error creating company subscription', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'data' => $request->all()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to create subscription: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified subscription.
     */
    public function show(int $id): JsonResponse
    {
        $subscription = $this->subscriptionService->getSubscriptionById($id);
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found'
            ], 404);
        }

        // Ensure relationships are loaded
        if (!$subscription->relationLoaded('subscriptionPlan')) {
            $subscription->load('subscriptionPlan');
        }
        if (!$subscription->relationLoaded('company')) {
            $subscription->load('company');
        }

        return response()->json([
            'success' => true,
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Update the specified subscription.
     */
    public function update(CompanySubscriptionRequest $request, int $id): JsonResponse
    {
        $subscription = $this->subscriptionService->updateSubscription($id, $request->validated());
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription updated successfully',
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Cancel a subscription.
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $reason = $request->get('reason');
        $subscription = $this->subscriptionService->cancelSubscription($id, $reason);
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription cancelled successfully',
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Renew a subscription.
     */
    public function renew(int $id): JsonResponse
    {
        $subscription = $this->subscriptionService->renewSubscription($id);
        
        if (!$subscription) {
            return response()->json([
                'success' => false,
                'message' => 'Subscription not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Subscription renewed successfully',
            'data' => new CompanySubscriptionResource($subscription)
        ]);
    }

    /**
     * Get subscription statistics.
     */
    public function stats(): JsonResponse
    {
        $stats = $this->subscriptionService->getSubscriptionStats();
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get usage statistics for a company.
     */
    public function usageStats(int $companyId): JsonResponse
    {
        $stats = $this->subscriptionService->getCompanyUsageStats($companyId);
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Check if company can perform an action.
     */
    public function checkPermission(Request $request, int $companyId): JsonResponse
    {
        try {
            $action = $request->get('action');
            $workerId = $request->get('worker_id');
            $jobId = $request->get('job_id');

            $canPerform = match($action) {
                'post_job' => $this->subscriptionService->canCompanyPostJob($companyId),
                'view_profile' => $this->subscriptionService->canCompanyViewProfile($companyId),
                'view_worker_profile' => $workerId ? $this->subscriptionService->canCompanyViewWorkerProfile($companyId, $workerId, $jobId) : false,
                'contact_worker' => $workerId ? $this->subscriptionService->canCompanyContactWorker($companyId, $workerId) : false,
                'view_applications' => $this->subscriptionService->canCompanyViewApplications($companyId),
                'download_cv' => $workerId ? $this->subscriptionService->canCompanyDownloadCV($companyId, $workerId) : false,
                default => false
            };

            \Log::info('Permission check result', [
                'company_id' => $companyId,
                'action' => $action,
                'worker_id' => $workerId,
                'job_id' => $jobId,
                'can_perform' => $canPerform
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'can_perform' => $canPerform,
                    'action' => $action
                ]
            ]);
        } catch (\Exception $e) {
            \Log::error('Error checking permission', [
                'company_id' => $companyId,
                'action' => $request->get('action'),
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to check permission',
                'data' => [
                    'can_perform' => false,
                    'action' => $request->get('action')
                ]
            ], 500);
        }
    }

    /**
     * Record usage for a company.
     */
    public function recordUsage(Request $request, int $companyId): JsonResponse
    {
        $action = $request->get('action');
        $workerId = $request->get('worker_id');

        $recorded = match($action) {
            'job_post' => $this->subscriptionService->recordJobPost($companyId),
            'profile_view' => $this->subscriptionService->recordProfileView($companyId),
            'cv_download' => $workerId ? $this->subscriptionService->recordCvDownload($companyId, $workerId) : false,
            default => false
        };

        if (!$recorded) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to record usage. Check subscription limits.'
            ], 400);
        }

        return response()->json([
            'success' => true,
            'message' => 'Usage recorded successfully'
        ]);
    }

    /**
     * Get subscriptions expiring soon.
     */
    public function expiringSoon(Request $request): AnonymousResourceCollection
    {
        $days = $request->get('days', 7);
        $subscriptions = $this->subscriptionService->getExpiringSoon($days);
        
        return CompanySubscriptionResource::collection($subscriptions);
    }

    /**
     * Initialize Stripe with API key
     * COMMENTED OUT - USING NOMOD INSTEAD
     */
    private function initializeStripe(): void
    {
        // STRIPE CODE COMMENTED OUT - USING NOMOD INSTEAD
        // Stripe::setApiKey(env('STRIPE_SECRET_KEY', 'sk_test_51ShX3R6aP1417JajZMnVHdRZls8skItSgTKHKvPCXVrOLRrvXiwVnqzz8HUTMYMmSyzTu7B67isqPzdBWhBTgFZG00MHQDgKt4'));
    }

    /**
     * Get Nomod API Key
     * Supports both test and live modes
     */
    private function getNomodApiKey(): string
    {
        // Check if test mode is enabled
        $isTestMode = env('NOMOD_TEST_MODE', false);
        
        if ($isTestMode) {
            // Use test API key if test mode is enabled
            return env('NOMOD_TEST_API_KEY', env('NOMOD_API_KEY', 'sk_live_T6oDxp3f.IvDETQJKj1hjhPC7JeP7cwqeRyEBTuO2'));
        }
        
        // Use live API key
        return env('NOMOD_API_KEY', 'sk_live_T6oDxp3f.IvDETQJKj1hjhPC7JeP7cwqeRyEBTuO2');
    }
    
    /**
     * Check if Nomod is in test mode
     */
    private function isNomodTestMode(): bool
    {
        return (bool) env('NOMOD_TEST_MODE', false);
    }

    /**
     * Get frontend URL for redirects
     */
    private function getFrontendUrl(string $path = ''): string
    {
        $frontendUrl = env('FRONTEND_URL', 'http://localhost:4200');
        // Remove trailing slash from frontend URL and add path
        $frontendUrl = rtrim($frontendUrl, '/');
        $path = ltrim($path, '/');
        return $frontendUrl . ($path ? '/' . $path : '');
    }

    /**
     * Get Nomod API Base URL
     */
    private function getNomodApiBaseUrl(): string
    {
        return env('NOMOD_API_BASE_URL', 'https://api.nomod.com');
    }

    /**
     * Get Nomod Payment Create Endpoint
     * Nomod uses "Create Link" API - the endpoint is POST /v1/links
     */
    private function getNomodPaymentCreateEndpoint(): string
    {
        // Nomod API uses POST /v1/links for creating payment links
        $endpoint = env('NOMOD_PAYMENT_ENDPOINT', '/v1/links');
        return $this->getNomodApiBaseUrl() . $endpoint;
    }

    /**
     * Create Stripe Payment Intent for company subscription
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
            $request->validate([
                'company_subscription_plan_id' => 'required|integer|exists:company_subscription_plans,id',
            ]);

            $plan = CompanySubscriptionPlan::findOrFail($request->company_subscription_plan_id);
            
            // Get company ID from authenticated user
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get company ID
            $companyId = null;
            if ($user->isCompanyAdmin()) {
                $company = \App\Domain\Entities\Company::where('user_id', $user->id)->first();
                if ($company) {
                    $companyId = $company->id;
                }
            }

            if (!$companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company not found for this user'
                ], 404);
            }

            // Check if company already has an active subscription
            $existingSubscription = $this->subscriptionService->getCompanyActiveSubscription($companyId);
            
            if ($existingSubscription) {
                return response()->json([
                    'success' => false,
                    'message' => 'You already have an active subscription. You can only have one active subscription at a time.',
                    'data' => [
                        'current_subscription' => [
                            'plan_name' => $existingSubscription->subscriptionPlan->name ?? 'Unknown',
                            'expires_at' => $existingSubscription->expires_at,
                            'status' => $existingSubscription->status
                        ]
                    ]
                ], 400);
            }
            
            // Initialize Stripe
            $this->initializeStripe();
            $amount = (float) $plan->price * 100; // Convert to cents

            $intent = PaymentIntent::create([
                'amount' => $amount,
                'currency' => 'aed', // AED for UAE
                'payment_method_types' => ['card'],
                'metadata' => [
                    'company_id' => $companyId,
                    'company_subscription_plan_id' => $plan->id,
                    'plan_name' => $plan->name,
                    'user_id' => $user->id,
                ],
                'description' => "Company Subscription: {$plan->name}",
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'client_secret' => $intent->client_secret,
                    'payment_intent_id' => $intent->id,
                ],
                'message' => 'Stripe payment intent created successfully'
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Stripe payment creation failed for company subscription', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment intent: ' . $e->getMessage()
            ], 500);
        }
        */
    }

    /**
     * Create Nomod Payment for company subscription
     */
    public function createNomodPayment(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'company_subscription_plan_id' => 'required|integer|exists:company_subscription_plans,id',
            ]);

            $planId = $request->company_subscription_plan_id;
            $plan = CompanySubscriptionPlan::find($planId);
            
            if (!$plan) {
                Log::error('Company subscription plan not found', [
                    'plan_id' => $planId
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Subscription plan not found'
                ], 404);
            }
            
            // Get company ID from authenticated user
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get company ID
            $companyId = null;
            try {
                // Check if user is company admin
                $isCompanyAdmin = false;
                try {
                    $isCompanyAdmin = $user->isCompanyAdmin();
                } catch (\Exception $e) {
                    Log::error('Error checking company admin role', [
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                }

                if ($isCompanyAdmin) {
                    // Try to get company via relationship first
                    try {
                        if (!$user->relationLoaded('company')) {
                            $user->load('company');
                        }
                        
                        if ($user->company && isset($user->company->id)) {
                            $companyId = $user->company->id;
                        }
                    } catch (\Exception $e) {
                        Log::warning('Error loading company via relationship', [
                            'user_id' => $user->id,
                            'error' => $e->getMessage()
                        ]);
                    }
                    
                    // Fallback to direct query if relationship didn't work
                    if (!$companyId) {
                        try {
                            $company = \App\Domain\Entities\Company::where('user_id', $user->id)->first();
                            if ($company && isset($company->id)) {
                                $companyId = $company->id;
                            }
                        } catch (\Exception $e) {
                            Log::error('Error fetching company via direct query', [
                                'user_id' => $user->id,
                                'error' => $e->getMessage(),
                                'trace' => $e->getTraceAsString()
                            ]);
                        }
                    }
                }
            } catch (\Exception $e) {
                Log::error('Unexpected error fetching company for user', [
                    'user_id' => $user->id ?? null,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }

            if (!$companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company not found for this user'
                ], 404);
            }

            // Check if company already has an active subscription
            try {
                $existingSubscription = $this->subscriptionService->getCompanyActiveSubscription($companyId);
                
                if ($existingSubscription) {
                    // Ensure subscriptionPlan relationship is loaded safely
                    try {
                        if (!$existingSubscription->relationLoaded('subscriptionPlan')) {
                            $existingSubscription->load('subscriptionPlan');
                        }
                    } catch (\Exception $e) {
                        Log::warning('Error loading subscription plan relationship', [
                            'subscription_id' => $existingSubscription->id ?? null,
                            'error' => $e->getMessage()
                        ]);
                    }
                    
                    $planName = 'Unknown';
                    try {
                        if ($existingSubscription->subscriptionPlan && isset($existingSubscription->subscriptionPlan->name)) {
                            $planName = $existingSubscription->subscriptionPlan->name;
                        }
                    } catch (\Exception $e) {
                        Log::warning('Error accessing subscription plan name', [
                            'error' => $e->getMessage()
                        ]);
                    }
                    
                    return response()->json([
                        'success' => false,
                        'message' => 'You already have an active subscription. You can only have one active subscription at a time.',
                        'data' => [
                            'current_subscription' => [
                                'plan_name' => $planName,
                                'expires_at' => $existingSubscription->expires_at ?? null,
                                'status' => $existingSubscription->status ?? 'unknown'
                            ]
                        ]
                    ], 400);
                }
            } catch (\Illuminate\Database\QueryException $e) {
                Log::error('Database error checking existing subscription', [
                    'company_id' => $companyId,
                    'error' => $e->getMessage(),
                    'sql' => $e->getSql() ?? null
                ]);
                // Continue with payment creation even if subscription check fails
            } catch (\Exception $e) {
                Log::error('Error checking existing subscription', [
                    'company_id' => $companyId,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                // Continue with payment creation even if subscription check fails
            }
            
            // Get plan price safely
            $amount = 0;
            try {
                $amount = (float) ($plan->price ?? 0);
                if ($amount <= 0) {
                    Log::error('Invalid plan price', [
                        'plan_id' => $plan->id,
                        'price' => $plan->price ?? null
                    ]);
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid subscription plan price'
                    ], 400);
                }
            } catch (\Exception $e) {
                Log::error('Error accessing plan price', [
                    'plan_id' => $plan->id ?? null,
                    'error' => $e->getMessage()
                ]);
                return response()->json([
                    'success' => false,
                    'message' => 'Error processing subscription plan'
                ], 500);
            }
            
            $apiKey = $this->getNomodApiKey();
            $endpoint = $this->getNomodPaymentCreateEndpoint();
            
            // Prepare link data based on Nomod API requirements
            // Nomod uses POST /v1/links endpoint
            // Amount in items should be a STRING (not number)
            // Amount is in the main currency unit (AED), not smallest unit
            $paymentData = [
                'currency' => 'AED',
                'items' => [
                    [
                        'name' => "Company Subscription: {$plan->name}",
                        'amount' => (string)$amount, // Amount as STRING in main currency unit
                        'quantity' => 1,
                    ],
                ],
                'title' => "Company Subscription: {$plan->name}",
                'note' => "Subscription plan for company ID: {$companyId}",
                'metadata' => [
                    'company_id' => $companyId,
                    'company_subscription_plan_id' => $planId,
                    'plan_name' => $plan->name,
                ],
                // Use backend callback handler to retrieve full payment details before redirecting
                'success_url' => url('/api/v1/payments/nomod/callback?type=company&plan_id=' . $planId . '&company_id=' . $companyId),
                'failure_url' => url('/api/v1/payments/nomod/callback?type=company&plan_id=' . $planId . '&company_id=' . $companyId . '&status=cancel'),
                'allow_tabby' => true,
                'allow_tamara' => true,
                'allow_service_fee' => true,
                'shipping_address_required' => false,
                'allow_tip' => false,
            ];
            
            $isTestMode = $this->isNomodTestMode();
            
            Log::info('Creating Nomod payment', [
                'endpoint' => $endpoint,
                'company_id' => $companyId,
                'plan_id' => $plan->id,
                'amount' => $amount,
                'test_mode' => $isTestMode,
                'payment_data' => $paymentData
            ]);
            
            // Create payment with Nomod API
            // Use POST /v1/links endpoint (confirmed from Nomod API documentation)
            $customEndpoint = env('NOMOD_PAYMENT_ENDPOINT');
            
            // If custom endpoint is set, only try that one
            if ($customEndpoint) {
                $alternativeEndpoints = [$customEndpoint];
            } else {
                // Primary endpoint is POST /v1/links for creating payment links
                $alternativeEndpoints = [
                    '/v1/links',        // Primary - Create Payment Link
                ];
            }
            
            $endpointToTry = $endpoint;
            $response = null;
            $lastError = null;
            
            foreach ($alternativeEndpoints as $tryEndpoint) {
                $fullEndpoint = $this->getNomodApiBaseUrl() . $tryEndpoint;
                
                try {
                    Log::info('Trying Nomod endpoint', [
                        'endpoint' => $fullEndpoint,
                        'attempt' => array_search($tryEndpoint, $alternativeEndpoints) + 1
                    ]);
                    
                    $response = Http::timeout(30)->withHeaders([
                        'X-API-KEY' => $apiKey, // Note: Nomod uses X-API-KEY (not X-API-KEY-Param)
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json'
                    ])->post($fullEndpoint, $paymentData);
                    
                    // If successful or not a 404, break the loop
                    if ($response->successful() || $response->status() !== 404) {
                        $endpointToTry = $fullEndpoint;
                        break;
                    }
                    
                    $lastError = [
                        'status' => $response->status(),
                        'endpoint' => $fullEndpoint,
                        'response' => $response->body()
                    ];
                    
                } catch (\Exception $e) {
                    $lastError = [
                        'endpoint' => $fullEndpoint,
                        'error' => $e->getMessage()
                    ];
                    continue;
                }
            }
            
            // If we tried multiple endpoints and all failed, use the last response
            if (!$response) {
                throw new \Exception('Failed to connect to Nomod API. Please check your endpoint configuration.');
            }

            try {
                if ($response->successful()) {
                    $data = $response->json();
                    
                    // Nomod link API returns: { "id": "...", "url": "...", "title": "...", "amount": "...", ... }
                    // The 'url' field contains the payment link to share with customers
                    $paymentUrl = $data['url'] ?? null;
                    $linkId = $data['id'] ?? null;
                    $referenceId = $data['reference_id'] ?? null;
                    
                    if (!$paymentUrl) {
                        Log::error('Nomod link created but no URL in response', [
                            'response' => $data,
                            'company_id' => $companyId
                        ]);
                        return response()->json([
                            'success' => false,
                            'message' => 'Payment link created but URL not found in response'
                        ], 500);
                    }
                    
                    // Store link_id in session AND database for callback retrieval (Nomod might not pass it in redirect)
                    if ($linkId) {
                        // Store in session (for immediate use)
                        session([
                            'nomod_link_id_' . $companyId . '_' . $planId => $linkId,
                            'nomod_link_created_at_' . $companyId . '_' . $planId => now()->toDateTimeString()
                        ]);
                        
                        // Also store in database as fallback (in case session expires)
                        try {
                            DB::table('nomod_payment_links')->updateOrInsert(
                                ['link_id' => $linkId],
                                [
                                    'company_id' => $companyId,
                                    'plan_id' => $planId,
                                    'reference_id' => $referenceId,
                                    'status' => 'created',
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]
                            );
                        } catch (\Exception $e) {
                            // If table doesn't exist or error occurs, just log and continue (session will be used)
                            Log::warning('Could not store link_id in database', [
                                'error' => $e->getMessage(),
                                'link_id' => $linkId
                            ]);
                        }
                    }
                    
                    return response()->json([
                        'success' => true,
                        'data' => [
                            'payment_id' => $linkId,
                            'payment_intent_id' => $linkId,
                            'checkout_id' => $linkId, // Include checkout_id for Retrieve Checkout API
                            'reference_id' => $referenceId,
                            'checkout_url' => $paymentUrl,
                            'url' => $paymentUrl, // For compatibility
                            'client_secret' => null, // Nomod links don't use client_secret
                        ],
                        'message' => 'Nomod payment link created successfully'
                    ]);
                } else {
                    $errorBody = $response->body();
                    $errorData = $response->json();
                    
                    Log::error('Nomod payment creation failed for company subscription', [
                        'status' => $response->status(),
                        'endpoint' => $endpointToTry,
                        'response' => $errorBody,
                        'company_id' => $companyId,
                        'plan_id' => $plan->id,
                        'amount' => $amount,
                        'headers_sent' => [
                            'X-API-KEY' => substr($apiKey, 0, 10) . '...', // Log partial key for security
                        ]
                    ]);
                    
                    // Extract error message from nested structure
                    $errorMessage = 'Unknown error from payment provider';
                    if (isset($errorData['error']['message'])) {
                        $errorMessage = $errorData['error']['message'];
                    } elseif (isset($errorData['error']) && is_string($errorData['error'])) {
                        $errorMessage = $errorData['error'];
                    } elseif (isset($errorData['message']) && is_string($errorData['message'])) {
                        $errorMessage = $errorData['message'];
                    } elseif (isset($errorData['error']) && is_array($errorData['error'])) {
                        $errorMessage = $errorData['error']['message'] ?? 'Payment provider error';
                    }
                    
                    // Provide helpful error message based on status code
                    if ($response->status() === 404) {
                        $errorMessage = 'Nomod API endpoint not found. Please verify the NOMOD_PAYMENT_ENDPOINT in your .env file matches the correct Nomod API endpoint.';
                    } elseif ($response->status() === 401 || $response->status() === 403) {
                        $errorMessage = 'Nomod API authentication failed. Please verify your NOMOD_API_KEY in your .env file.';
                    }
                    
                    return response()->json([
                        'success' => false,
                        'message' => 'Failed to create payment: ' . $errorMessage,
                        'error_details' => [
                            'status' => $response->status(),
                            'endpoint' => $endpointToTry,
                            'nomod_error' => $errorData['error'] ?? null
                        ]
                    ], 500);
                }
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::error('Nomod API connection failed', [
                    'error' => $e->getMessage(),
                    'company_id' => $companyId,
                    'plan_id' => $plan->id
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Unable to connect to payment provider. Please try again later.'
                ], 500);
            } catch (\Exception $e) {
                Log::error('Nomod API request exception', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                    'company_id' => $companyId,
                    'plan_id' => $plan->id
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => 'Payment creation failed: ' . $e->getMessage()
                ], 500);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            Log::error('Company subscription plan not found', [
                'plan_id' => $request->company_subscription_plan_id ?? null,
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Subscription plan not found'
            ], 404);
        } catch (\Exception $e) {
            Log::error('Nomod payment creation failed for company subscription', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->all()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to create payment: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Confirm Stripe payment and create subscription
     * COMMENTED OUT - USING NOMOD INSTEAD
     * Now using confirmNomodPayment method
     */
    public function confirmStripePayment(Request $request): JsonResponse
    {
        // STRIPE CODE COMMENTED OUT - USING NOMOD INSTEAD
        // Redirecting to Nomod payment confirmation method
        return $this->confirmNomodPayment($request);
        
        /* COMMENTED OUT - ENTIRE STRIPE CONFIRMATION CODE:
        All the Stripe payment confirmation code below has been commented out.
        Please refer to git history if you need to see the original implementation.
        The original method was very large (around 250 lines) and handled Stripe PaymentIntent confirmation.
        */
        /*
        try {
            $request->validate([
                'payment_intent_id' => 'required|string',
                'company_subscription_plan_id' => 'required|integer|exists:company_subscription_plans,id',
                'card_number' => 'required|string',
                'expiry_date' => 'required|string',
                'cvv' => 'required|string',
                'cardholder_name' => 'required|string',
            ]);

            $this->initializeStripe();
            $paymentIntent = PaymentIntent::retrieve($request->payment_intent_id);

            // Parse expiry date (MM/YY format)
            $expiryParts = explode('/', $request->expiry_date);
            $expMonth = isset($expiryParts[0]) ? (int)trim($expiryParts[0]) : null;
            $expYear = isset($expiryParts[1]) ? (int)trim($expiryParts[1]) : null;
            
            if (!$expMonth || !$expYear) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid expiry date format. Use MM/YY'
                ], 400);
            }

            // Convert YY to YYYY
            $expYear = 2000 + $expYear;

            // Create payment method with card details
            // Note: In production, use Stripe.js Elements to securely collect card details
            // For testing, Stripe requires "Allow unsafe raw card data" to be enabled in dashboard
            // Settings > Payment methods > Card > Allow unsafe raw card data (Test mode only)
            try {
                // Clean card number - remove spaces and dashes
                $cardNumber = preg_replace('/[\s-]/', '', $request->card_number);
                
                // Validate card number format (basic check)
                if (strlen($cardNumber) < 13 || strlen($cardNumber) > 19 || !is_numeric($cardNumber)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid card number format. Please check your card number and try again.'
                    ], 400);
                }

                // Validate expiry month
                if ($expMonth < 1 || $expMonth > 12) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Invalid expiry month. Month must be between 01 and 12.'
                    ], 400);
                }

                // Validate expiry year (not in the past)
                $currentYear = (int)date('Y');
                if ($expYear < $currentYear || ($expYear == $currentYear && $expMonth < (int)date('m'))) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Card has expired. Please use a valid expiry date.'
                    ], 400);
                }

                // For test mode, Stripe allows raw card data if enabled in dashboard
                // For production, you MUST use Stripe.js Elements
                $paymentMethod = PaymentMethod::create([
                    'type' => 'card',
                    'card' => [
                        'number' => $cardNumber,
                        'exp_month' => $expMonth,
                        'exp_year' => $expYear,
                        'cvc' => $request->cvv,
                    ],
                    'billing_details' => [
                        'name' => $request->cardholder_name,
                    ],
                ]);

                // Update payment intent with payment method
                $paymentIntent->update([
                    'payment_method' => $paymentMethod->id,
                ]);

                // Attach payment method to payment intent and confirm
                $paymentIntent->confirm([
                    'payment_method' => $paymentMethod->id,
                ]);

                // Refresh payment intent to get updated status
                $paymentIntent = PaymentIntent::retrieve($request->payment_intent_id);

                if ($paymentIntent->status !== 'succeeded') {
                    $errorMessage = 'Payment could not be processed';
                    if (isset($paymentIntent->last_payment_error)) {
                        $errorMessage = $paymentIntent->last_payment_error->message ?? $errorMessage;
                    }
                    return response()->json([
                        'success' => false,
                        'message' => $errorMessage,
                        'payment_intent_status' => $paymentIntent->status
                    ], 400);
                }
            } catch (\Stripe\Exception\CardException $e) {
                Log::error('Stripe card error', [
                    'error' => $e->getMessage(),
                    'code' => $e->getStripeCode(),
                    'decline_code' => $e->getDeclineCode() ?? null
                ]);
                
                $userMessage = 'Card payment failed';
                $errorMessage = strtolower($e->getMessage());
                
                if ($e->getDeclineCode()) {
                    $userMessage = 'Your card was declined. Please check your card details or try a different card.';
                } elseif (str_contains($errorMessage, 'raw card data') || str_contains($errorMessage, 'unsafe') || str_contains($errorMessage, 'unexpected error')) {
                    // Stripe is blocking raw card data - need to enable in dashboard
                    $userMessage = 'Card processing is temporarily unavailable. Please ensure you are using a valid Stripe test card (e.g., 4242 4242 4242 4242) with a future expiry date and valid CVC. If this persists, contact support.';
                } else {
                    // Show user-friendly message, hide technical details
                    $userMessage = 'Card payment failed. Please verify your card details and try again.';
                }
                
                return response()->json([
                    'success' => false,
                    'message' => $userMessage,
                    'error_code' => $e->getStripeCode(),
                    'decline_code' => $e->getDeclineCode() ?? null
                ], 400);
            } catch (\Stripe\Exception\InvalidRequestException $e) {
                Log::error('Stripe invalid request', [
                    'error' => $e->getMessage(),
                    'param' => $e->getStripeParam() ?? null
                ]);
                
                $errorMessage = strtolower($e->getMessage());
                $userMessage = 'Invalid payment information. Please check your card details.';
                
                if (str_contains($errorMessage, 'raw card data') || str_contains($errorMessage, 'unsafe')) {
                    $userMessage = 'Card processing error. Please use a valid Stripe test card: 4242 4242 4242 4242, any future expiry date (e.g., 12/25), and any 3-digit CVC.';
                } elseif (str_contains($errorMessage, 'invalid number')) {
                    $userMessage = 'Invalid card number. Please check your card number and try again. For testing, use: 4242 4242 4242 4242';
                } elseif (str_contains($errorMessage, 'invalid expiry')) {
                    $userMessage = 'Invalid expiry date. Please use a valid future date in MM/YY format.';
                } elseif (str_contains($errorMessage, 'invalid cvc')) {
                    $userMessage = 'Invalid CVC. Please check the 3-digit security code on your card.';
                }
                
                return response()->json([
                    'success' => false,
                    'message' => $userMessage,
                    'error_code' => $e->getStripeCode()
                ], 400);
            } catch (\Exception $e) {
                Log::error('Stripe payment method creation failed', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                
                $errorMessage = strtolower($e->getMessage());
                $userMessage = 'Failed to process payment. Please try again or contact support.';
                
                if (str_contains($errorMessage, 'raw card data') || str_contains($errorMessage, 'unsafe')) {
                    $userMessage = 'Card processing temporarily unavailable. Please use Stripe test card: 4242 4242 4242 4242, any future expiry, and any 3-digit CVC.';
                }
                
                return response()->json([
                    'success' => false,
                    'message' => $userMessage
                ], 400);
            }

            // Get company ID from metadata or request
            $companyId = $paymentIntent->metadata->company_id ?? null;
            
            // If company_id is not in metadata, get it from the authenticated user
            if (!$companyId) {
                $user = Auth::user();
                if ($user && $user->isCompanyAdmin()) {
                    $company = \App\Domain\Entities\Company::where('user_id', $user->id)->first();
                    if ($company) {
                        $companyId = $company->id;
                    }
                }
            }
            
            if (!$companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company not found'
                ], 404);
            }
            
            $planId = $request->company_subscription_plan_id;
            $plan = CompanySubscriptionPlan::findOrFail($planId);

            DB::beginTransaction();
            try {
                // Calculate dates
                $startsAt = now();
                $expiresAt = now()->addMonth(); // 1 month subscription

                $subscription = $this->subscriptionService->createSubscription(
                    $companyId,
                    $planId,
                    [
                        'starts_at' => $startsAt,
                        'expires_at' => $expiresAt,
                        'status' => 'active',
                        'amount_paid' => $paymentIntent->amount / 100, // Convert from cents
                        'payment_method' => 'stripe',
                        'transaction_id' => $paymentIntent->id,
                    ]
                );

                DB::commit();

                Log::info('Company subscription created via Stripe payment', [
                    'company_id' => $companyId,
                    'subscription_id' => $subscription->id,
                    'payment_intent_id' => $paymentIntent->id
                ]);

                $subscription->load(['company', 'subscriptionPlan']);

                return response()->json([
                    'success' => true,
                    'message' => 'Payment successful and subscription created',
                    'data' => new CompanySubscriptionResource($subscription)
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Failed to create subscription after Stripe payment', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('Stripe payment confirmation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm payment: ' . $e->getMessage()
            ], 500);
        }
        */
    }

    /**
     * Confirm Nomod payment and create subscription
     */
    public function confirmNomodPayment(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'payment_intent_id' => 'required|string',
                'company_subscription_plan_id' => 'required|integer|exists:company_subscription_plans,id',
            ]);

            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get company ID
            $companyId = null;
            if ($user->isCompanyAdmin()) {
                $company = \App\Domain\Entities\Company::where('user_id', $user->id)->first();
                if ($company) {
                    $companyId = $company->id;
                }
            }

            if (!$companyId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Company not found for this user'
                ], 404);
            }

            $planId = $request->company_subscription_plan_id;
            $plan = CompanySubscriptionPlan::findOrFail($planId);
            $checkoutId = $request->payment_intent_id ?? $request->checkout_id; // Could be checkout_id or link_id
            $apiKey = $this->getNomodApiKey();

            // According to Nomod documentation, we should use Retrieve Checkout endpoint
            // Try Retrieve Checkout endpoint first (recommended by Nomod)
            $checkoutResponse = Http::withHeaders([
                'X-API-KEY' => $apiKey,
                'Content-Type' => 'application/json'
            ])->get("https://api.nomod.com/v1/checkout/{$checkoutId}");

            $checkoutData = null;
            $paymentStatus = 'unknown';
            $paymentId = null;
            $amount = null;

            if ($checkoutResponse->successful()) {
                // Successfully retrieved checkout details
                $checkoutData = $checkoutResponse->json();
                $paymentStatus = $checkoutData['status'] ?? 'unknown';
                $paymentId = $checkoutData['id'] ?? $checkoutId;
                $amount = $checkoutData['amount'] ?? null;
                
                Log::info('Nomod checkout retrieved for company subscription', [
                    'checkout_id' => $checkoutId,
                    'status' => $paymentStatus,
                    'checkout_data' => $checkoutData
                ]);
            } else {
                // Fallback: Try link endpoint (for older implementations)
                $linkResponse = Http::withHeaders([
                    'X-API-KEY' => $apiKey,
                    'Content-Type' => 'application/json'
                ])->get("https://api.nomod.com/v1/links/{$checkoutId}");

                if ($linkResponse->successful()) {
                    $linkData = $linkResponse->json();
                    $checkoutData = $linkData;
                    
                    // Try to get payments for this link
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
                            $paymentStatus = $latestPayment['status'] ?? $latestPayment['state'] ?? 'unknown';
                            $amount = $latestPayment['amount'] ?? null;
                        } elseif (isset($paymentsData['data']) && is_array($paymentsData['data']) && count($paymentsData['data']) > 0) {
                            $latestPayment = $paymentsData['data'][0];
                            $paymentId = $latestPayment['id'] ?? null;
                            $paymentStatus = $latestPayment['status'] ?? $latestPayment['state'] ?? 'unknown';
                            $amount = $latestPayment['amount'] ?? null;
                        }
                    }

                    // If no payment found, check link status directly
                    if (!$paymentId) {
                        $linkStatus = $linkData['status'] ?? 'unknown';
                        if (isset($linkData['amount']) && $linkData['amount'] > 0) {
                            $paymentStatus = 'paid';
                            $paymentId = $checkoutId;
                            $amount = $linkData['amount'];
                        } else {
                            Log::error('Nomod payment verification failed - no payment found', [
                                'checkout_id' => $checkoutId,
                                'link_data' => $linkData
                            ]);
                            return response()->json([
                                'success' => false,
                                'message' => 'No payment found for this checkout/link'
                            ], 400);
                        }
                    }
                } else {
                    Log::error('Nomod checkout/link verification failed', [
                        'checkout_id' => $checkoutId,
                        'checkout_status' => $checkoutResponse->status(),
                        'checkout_response' => $checkoutResponse->body(),
                        'link_status' => $linkResponse->status() ?? 'N/A',
                        'link_response' => $linkResponse->body() ?? 'N/A'
                    ]);
                    return response()->json([
                        'success' => false,
                        'message' => 'Payment verification failed. Please check the checkout ID.'
                    ], 400);
                }
            }

            // Validate payment status
            if ($paymentStatus !== 'succeeded' && $paymentStatus !== 'paid' && $paymentStatus !== 'completed') {
                return response()->json([
                    'success' => false,
                    'message' => 'Payment not completed. Status: ' . $paymentStatus
                ], 400);
            }

            DB::beginTransaction();
            try {
                // Get amount from checkout data, payment data, or plan
                if (!$amount) {
                    if ($checkoutData) {
                        $amount = $checkoutData['amount'] ?? null;
                    }
                    
                    // Fallback: try to get payment details if we have a payment ID
                    if (!$amount && $paymentId && $paymentId !== $checkoutId) {
                        $paymentDetailResponse = Http::withHeaders([
                            'X-API-KEY' => $apiKey,
                            'Content-Type' => 'application/json'
                        ])->get("https://api.nomod.com/v1/payments/{$paymentId}");
                        
                        if ($paymentDetailResponse->successful()) {
                            $paymentDetailData = $paymentDetailResponse->json();
                            $amount = $paymentDetailData['amount'] ?? null;
                        }
                    }
                    
                    // Final fallback to plan price
                    if (!$amount) {
                        $amount = $plan->price;
                    }
                }
                
                // Convert amount to float if it's a string
                if (is_string($amount)) {
                    $amount = (float) $amount;
                }
                $startsAt = now();
                $expiresAt = now()->addMonth(); // 1 month subscription

                $subscription = $this->subscriptionService->createSubscription(
                    $companyId,
                    $planId,
                    [
                        'starts_at' => $startsAt,
                        'expires_at' => $expiresAt,
                        'status' => 'active',
                        'amount_paid' => $amount,
                        'payment_method' => 'nomod',
                        'transaction_id' => $paymentId ?? $checkoutId, // Use payment ID or checkout ID as transaction reference
                    ]
                );

                DB::commit();

                Log::info('Company subscription created via Nomod payment', [
                    'company_id' => $companyId,
                    'subscription_id' => $subscription->id,
                    'payment_id' => $paymentId
                ]);

                $subscription->load(['company', 'subscriptionPlan']);

                return response()->json([
                    'success' => true,
                    'message' => 'Payment successful and subscription created',
                    'data' => new CompanySubscriptionResource($subscription)
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                Log::error('Failed to create subscription after Nomod payment', [
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
                throw $e;
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Nomod payment confirmation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to confirm payment: ' . $e->getMessage()
            ], 500);
        }
    }
}

