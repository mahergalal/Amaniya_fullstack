<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\CompanySubscriptionRequestRequest;
use App\Http\Resources\CompanySubscriptionRequestResource;
use App\Models\CompanySubscriptionRequest;
use App\Application\Services\CompanySubscriptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CompanySubscriptionRequestController extends BaseController
{
    protected CompanySubscriptionService $subscriptionService;

    public function __construct(CompanySubscriptionService $subscriptionService)
    {
        $this->subscriptionService = $subscriptionService;
    }

    /**
     * Get all subscription requests (Admin only)
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $perPage = $request->input('per_page', 15);
            $status = $request->input('status');

            $query = CompanySubscriptionRequest::with(['company', 'subscriptionPlan', 'reviewer'])
                ->orderBy('created_at', 'desc');

            if ($status) {
                $query->where('status', $status);
            }

            $requests = $query->paginate($perPage);

            return $this->success([
                'requests' => CompanySubscriptionRequestResource::collection($requests->items()),
                'pagination' => [
                    'current_page' => $requests->currentPage(),
                    'per_page' => $requests->perPage(),
                    'total' => $requests->total(),
                    'last_page' => $requests->lastPage(),
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to fetch subscription requests', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to fetch subscription requests', $e->getMessage());
        }
    }

    /**
     * Get requests for the authenticated company
     */
    public function myRequests(Request $request): JsonResponse
    {
        try {
            $user = $request->user();
            
            // Get company ID
            $companyId = null;
            if ($user->isCompanyAdmin() || $user->isHRCompany()) {
                $ownedCompany = \App\Domain\Entities\Company::where('user_id', $user->id)->first();
                if ($ownedCompany) {
                    $companyId = $ownedCompany->id;
                } else {
                    $companyId = $user->company_id;
                }
            }

            if (!$companyId) {
                return $this->forbidden('Company not found');
            }

            $requests = CompanySubscriptionRequest::with(['subscriptionPlan', 'reviewer'])
                ->where('company_id', $companyId)
                ->orderBy('created_at', 'desc')
                ->get();

            return $this->success(CompanySubscriptionRequestResource::collection($requests));
        } catch (\Exception $e) {
            Log::error('Failed to fetch company requests', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to fetch requests', $e->getMessage());
        }
    }

    /**
     * Create a new subscription request
     */
    public function store(CompanySubscriptionRequestRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            // Check if company already has a pending request for this plan
            $existingRequest = CompanySubscriptionRequest::where('company_id', $request->company_id)
                ->where('company_subscription_plan_id', $request->company_subscription_plan_id)
                ->where('status', 'pending')
                ->first();

            if ($existingRequest) {
                return $this->error('You already have a pending request for this plan', 400);
            }

            $subscriptionRequest = CompanySubscriptionRequest::create($request->validated());
            $subscriptionRequest->load(['company', 'subscriptionPlan']);

            DB::commit();

            return $this->success(
                new CompanySubscriptionRequestResource($subscriptionRequest),
                'Subscription request submitted successfully',
                201
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to create subscription request', [
                'error' => $e->getMessage(),
                'data' => $request->validated(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to submit subscription request', $e->getMessage());
        }
    }

    /**
     * Approve a subscription request (Admin only)
     */
    public function approve(Request $request, int $id): JsonResponse
    {
        try {
            DB::beginTransaction();

            $subscriptionRequest = CompanySubscriptionRequest::with(['company', 'subscriptionPlan'])
                ->findOrFail($id);

            if (!$subscriptionRequest->isPending()) {
                return $this->error('Only pending requests can be approved', 400);
            }

            // Create the actual subscription
            $this->subscriptionService->createSubscription(
                $subscriptionRequest->company_id,
                $subscriptionRequest->company_subscription_plan_id,
                [
                    'status' => 'active',
                    'starts_at' => now()->toDateString(),
                    'expires_at' => now()->addMonth()->toDateString(),
                    'amount_paid' => $subscriptionRequest->subscriptionPlan->price,
                    'payment_method' => 'admin_approved',
                    'transaction_id' => 'REQ-' . $subscriptionRequest->id,
                ]
            );

            // Update request status
            $subscriptionRequest->update([
                'status' => 'approved',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'admin_notes' => $request->input('admin_notes'),
            ]);

            $subscriptionRequest->load(['reviewer']);

            DB::commit();

            return $this->success(
                new CompanySubscriptionRequestResource($subscriptionRequest),
                'Subscription request approved and subscription created successfully'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to approve subscription request', [
                'request_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to approve subscription request', $e->getMessage());
        }
    }

    /**
     * Reject a subscription request (Admin only)
     */
    public function reject(Request $request, int $id): JsonResponse
    {
        try {
            $subscriptionRequest = CompanySubscriptionRequest::findOrFail($id);

            if (!$subscriptionRequest->isPending()) {
                return $this->error('Only pending requests can be rejected', 400);
            }

            $subscriptionRequest->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'admin_notes' => $request->input('admin_notes', 'Request rejected by administrator'),
            ]);

            $subscriptionRequest->load(['reviewer']);

            return $this->success(
                new CompanySubscriptionRequestResource($subscriptionRequest),
                'Subscription request rejected'
            );
        } catch (\Exception $e) {
            Log::error('Failed to reject subscription request', [
                'request_id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to reject subscription request', $e->getMessage());
        }
    }

    /**
     * Get subscription request statistics (Admin only)
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = [
                'total' => CompanySubscriptionRequest::count(),
                'pending' => CompanySubscriptionRequest::pending()->count(),
                'approved' => CompanySubscriptionRequest::approved()->count(),
                'rejected' => CompanySubscriptionRequest::rejected()->count(),
            ];

            return $this->success($stats);
        } catch (\Exception $e) {
            Log::error('Failed to fetch request stats', [
                'error' => $e->getMessage()
            ]);
            return $this->serverError('Failed to fetch statistics', $e->getMessage());
        }
    }
}
