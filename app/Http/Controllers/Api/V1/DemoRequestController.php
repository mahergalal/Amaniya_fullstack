<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Resources\DemoRequestResource;
use App\Domain\Entities\DemoRequest;
use App\Enums\Country;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * DemoRequest Controller
 * 
 * Handles demo request operations including creation and listing for SuperAdmin.
 * Follows clean architecture by using resources for API responses.
 */
class DemoRequestController extends BaseController
{
    /**
     * Store a newly created demo request (public endpoint).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // Prepare data - convert empty strings to null
            $data = $request->all();
            if (isset($data['city']) && $data['city'] === '') {
                $data['city'] = null;
            }
            if (isset($data['country']) && $data['country'] === '') {
                $data['country'] = null;
            }

            // Validate the request
            $validator = Validator::make($data, [
                'full_name' => 'required|string|max:255',
                'contact_number' => 'required|string|max:50',
                'email' => 'required|email|max:255',
                'city' => 'nullable|string|max:255',
                'country' => ['nullable', 'string', 'max:255', Rule::enum(Country::class)],
                'organization_name' => 'required|string|max:255',
                'industry' => 'required|string|in:it,construction,healthcare,retail',
            ]);

            if ($validator->fails()) {
                return $this->validationError('Validation failed', $validator->errors()->toArray());
            }

            // Create the demo request
            $demoRequest = DemoRequest::create([
                'full_name' => $data['full_name'],
                'contact_number' => $data['contact_number'],
                'email' => $data['email'],
                'city' => $data['city'],
                'country' => $data['country'],
                'organization_name' => $data['organization_name'],
                'industry' => $data['industry'],
                'status' => 'pending',
            ]);

            return $this->success(
                new DemoRequestResource($demoRequest),
                'Demo request submitted successfully',
                201
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to submit demo request', $e->getMessage());
        }
    }

    /**
     * Display a listing of demo requests (SuperAdmin only).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Build query with filtering and pagination
            $query = DemoRequest::query();

            // Apply search
            if ($request->has('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('organization_name', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%");
                });
            }

            // Apply status filter
            if ($request->has('status')) {
                $query->where('status', $request->input('status'));
            }

            // Apply date range filter
            if ($request->has('date_from')) {
                $query->whereDate('created_at', '>=', $request->input('date_from'));
            }
            if ($request->has('date_to')) {
                $query->whereDate('created_at', '<=', $request->input('date_to'));
            }

            // Apply sorting
            $sortBy = $request->input('sort_by', 'created_at');
            $sortDirection = $request->input('sort_direction', 'desc');
            $query->orderBy($sortBy, $sortDirection);

            // Apply pagination
            $perPage = min(max(1, $request->input('per_page', 15)), 100);
            $demoRequests = $query->paginate($perPage);

            return $this->success(
                DemoRequestResource::collection($demoRequests->items()),
                'Demo requests retrieved successfully',
                200,
                $this->createPaginationMetadata($demoRequests)
            );

        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve demo requests', $e->getMessage());
        }
    }

    /**
     * Display the specified demo request (SuperAdmin only).
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $demoRequest = DemoRequest::findOrFail($id);

            return $this->success(
                new DemoRequestResource($demoRequest),
                'Demo request retrieved successfully'
            );

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->notFound('Demo request not found');
        } catch (\Exception $e) {
            return $this->serverError('Failed to retrieve demo request', $e->getMessage());
        }
    }

    /**
     * Update the specified demo request status (SuperAdmin only).
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|string|in:pending,contacted,completed,cancelled',
                'notes' => 'nullable|string|max:1000',
            ]);

            if ($validator->fails()) {
                return $this->validationError('Validation failed', $validator->errors()->toArray());
            }

            $demoRequest = DemoRequest::findOrFail($id);
            $demoRequest->status = $request->input('status');
            
            if ($request->has('notes')) {
                $demoRequest->notes = $request->input('notes');
            }
            
            $demoRequest->save();

            return $this->success(
                new DemoRequestResource($demoRequest),
                'Demo request status updated successfully'
            );

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->notFound('Demo request not found');
        } catch (\Exception $e) {
            return $this->serverError('Failed to update demo request', $e->getMessage());
        }
    }
}

