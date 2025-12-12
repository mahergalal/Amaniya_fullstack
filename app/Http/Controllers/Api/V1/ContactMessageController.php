<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Http\Resources\ContactMessageResource;
use App\Domain\Entities\ContactMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

/**
 * ContactMessage Controller
 * 
 * Handles contact message operations including creation (public) and listing for SuperAdmin.
 */
class ContactMessageController extends BaseController
{
    /**
     * Store a newly created contact message (public endpoint).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        try {
            // Validate the request
            $validator = Validator::make($request->all(), [
                'full_name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'contact_number' => 'required|string|max:50',
                'country' => 'nullable|string|max:255',
                'subject' => 'required|string|in:general,support,sales,partnership,feedback,other',
                'message' => 'required|string|min:10|max:5000',
            ]);

            if ($validator->fails()) {
                return $this->validationError('Validation failed', $validator->errors()->toArray());
            }

            // Create the contact message
            $contactMessage = ContactMessage::create([
                'full_name' => $request->input('full_name'),
                'email' => $request->input('email'),
                'contact_number' => $request->input('contact_number'),
                'country' => $request->input('country'),
                'subject' => $request->input('subject'),
                'message' => $request->input('message'),
                'status' => 'new',
            ]);

            return $this->success(
                new ContactMessageResource($contactMessage),
                'Contact message submitted successfully',
                201
            );

        } catch (\Exception $e) {
            Log::error('Failed to submit contact message', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to submit contact message', $e->getMessage());
        }
    }

    /**
     * Display a listing of contact messages (SuperAdmin only).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            // Build query with filtering and pagination
            $query = ContactMessage::with('repliedBy')->latest();

            // Apply search
            if ($request->has('search')) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%")
                        ->orWhere('message', 'like', "%{$search}%");
                });
            }

            // Apply status filter
            if ($request->has('status')) {
                $query->where('status', $request->input('status'));
            }

            // Apply subject filter
            if ($request->has('subject')) {
                $query->where('subject', $request->input('subject'));
            }

            // Paginate results
            $perPage = $request->input('per_page', 15);
            $messages = $query->paginate($perPage);

            return $this->success(
                ContactMessageResource::collection($messages),
                'Contact messages retrieved successfully'
            );

        } catch (\Exception $e) {
            Log::error('Failed to retrieve contact messages', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to retrieve contact messages', $e->getMessage());
        }
    }

    /**
     * Display the specified contact message.
     *
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        try {
            $message = ContactMessage::with('repliedBy')->findOrFail($id);

            // Mark as read if it's new
            if ($message->status === 'new') {
                $message->update(['status' => 'read']);
            }

            return $this->success(
                new ContactMessageResource($message),
                'Contact message retrieved successfully'
            );

        } catch (\Exception $e) {
            Log::error('Failed to retrieve contact message', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->notFound('Contact message');
        }
    }

    /**
     * Update the status of a contact message.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function updateStatus(Request $request, int $id): JsonResponse
    {
        try {
            $validator = Validator::make($request->all(), [
                'status' => 'required|string|in:new,read,replied,archived',
                'admin_notes' => 'nullable|string|max:1000',
            ]);

            if ($validator->fails()) {
                return $this->validationError('Validation failed', $validator->errors()->toArray());
            }

            $message = ContactMessage::findOrFail($id);
            
            $updateData = [
                'status' => $request->input('status'),
                'admin_notes' => $request->input('admin_notes'),
            ];

            // If marking as replied, set replied_by and replied_at
            if ($request->input('status') === 'replied') {
                $updateData['replied_by'] = $request->user()->id;
                $updateData['replied_at'] = now();
            }

            $message->update($updateData);
            $message->load('repliedBy');

            return $this->success(
                new ContactMessageResource($message),
                'Contact message status updated successfully'
            );

        } catch (\Exception $e) {
            Log::error('Failed to update contact message status', [
                'id' => $id,
                'error' => $e->getMessage()
            ]);
            return $this->serverError('Failed to update contact message status', $e->getMessage());
        }
    }

    /**
     * Get statistics for contact messages.
     *
     * @return JsonResponse
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = [
                'total' => ContactMessage::count(),
                'new' => ContactMessage::where('status', 'new')->count(),
                'read' => ContactMessage::where('status', 'read')->count(),
                'replied' => ContactMessage::where('status', 'replied')->count(),
                'archived' => ContactMessage::where('status', 'archived')->count(),
            ];

            return $this->success($stats, 'Contact message statistics retrieved successfully');

        } catch (\Exception $e) {
            Log::error('Failed to retrieve contact message statistics', [
                'error' => $e->getMessage()
            ]);
            return $this->serverError('Failed to retrieve statistics', $e->getMessage());
        }
    }
}
