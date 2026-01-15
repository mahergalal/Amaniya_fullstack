<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\BaseController;
use App\Models\SystemSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SystemSettingController extends BaseController
{
    /**
     * Get all system settings.
     * 
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        $settings = SystemSetting::all()->map(function ($setting) {
            return [
                'key' => $setting->key,
                'value' => SystemSetting::castValue($setting->value, $setting->type),
                'type' => $setting->type,
                'description' => $setting->description,
            ];
        });

        return $this->success($settings, 'System settings retrieved successfully');
    }

    /**
     * Get a specific system setting by key.
     * 
     * @param string $key
     * @return JsonResponse
     */
    public function show(string $key): JsonResponse
    {
        $setting = SystemSetting::where('key', $key)->first();

        if (!$setting) {
            return $this->notFound('Setting');
        }

        return $this->success([
            'key' => $setting->key,
            'value' => SystemSetting::castValue($setting->value, $setting->type),
            'type' => $setting->type,
            'description' => $setting->description,
        ], 'System setting retrieved successfully');
    }

    /**
     * Update a system setting.
     * 
     * @param Request $request
     * @param string $key
     * @return JsonResponse
     */
    public function update(Request $request, string $key): JsonResponse
    {
        $request->validate([
            'value' => 'required',
        ]);

        $setting = SystemSetting::where('key', $key)->first();

        if (!$setting) {
            return $this->notFound('Setting');
        }

        $value = $request->input('value');
        $type = $setting->type;

        // Cast value based on type
        if ($type === 'boolean') {
            $value = filter_var($value, FILTER_VALIDATE_BOOLEAN);
        } elseif ($type === 'integer') {
            $value = (int) $value;
        } elseif ($type === 'float') {
            $value = (float) $value;
        }

        SystemSetting::set($key, $value, $type, $setting->description);

        return $this->success([
            'key' => $key,
            'value' => $value,
            'type' => $type,
            'description' => $setting->description,
        ], 'System setting updated successfully');
    }

    /**
     * Get company job posting setting.
     * 
     * @return JsonResponse
     */
    public function getCompanyJobPostingSetting(): JsonResponse
    {
        $requiresSubscription = SystemSetting::companyJobPostingRequiresSubscription();

        return $this->success([
            'key' => 'company_job_posting_requires_subscription',
            'value' => $requiresSubscription,
            'type' => 'boolean',
            'description' => 'If true, companies must have an active subscription to post jobs. If false, all companies can post jobs without subscription.',
        ], 'Company job posting setting retrieved successfully');
    }

    /**
     * Update company job posting setting.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function updateCompanyJobPostingSetting(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'requires_subscription' => 'required|boolean',
            ]);

            $requiresSubscription = $request->boolean('requires_subscription');
            SystemSetting::setCompanyJobPostingRequiresSubscription($requiresSubscription);

            return $this->success([
                'key' => 'company_job_posting_requires_subscription',
                'value' => $requiresSubscription,
                'type' => 'boolean',
                'description' => 'If true, companies must have an active subscription to post jobs. If false, all companies can post jobs without subscription.',
            ], 'Company job posting setting updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors(), 'Validation failed');
        } catch (\Exception $e) {
            \Log::error('Failed to update company job posting setting', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to update job posting setting', $e->getMessage());
        }
    }

    /**
     * Get company subscription payment mode setting.
     * 
     * @return JsonResponse
     */
    public function getCompanySubscriptionPaymentMode(): JsonResponse
    {
        $asRequest = SystemSetting::companySubscriptionAsRequest();

        return $this->success([
            'key' => 'company_subscription_as_request',
            'value' => $asRequest,
            'type' => 'boolean',
            'description' => 'If true, companies submit subscription requests that require admin approval. If false, companies can pay automatically and get subscription immediately.',
        ], 'Company subscription payment mode setting retrieved successfully');
    }

    /**
     * Update company subscription payment mode setting.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function updateCompanySubscriptionPaymentMode(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'as_request' => 'required|boolean',
            ]);

            $asRequest = $request->boolean('as_request');
            SystemSetting::setCompanySubscriptionAsRequest($asRequest);

            return $this->success([
                'key' => 'company_subscription_as_request',
                'value' => $asRequest,
                'type' => 'boolean',
                'description' => 'If true, companies submit subscription requests that require admin approval. If false, companies can pay automatically and get subscription immediately.',
            ], 'Company subscription payment mode setting updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors(), 'Validation failed');
        } catch (\Exception $e) {
            \Log::error('Failed to update company subscription payment mode setting', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to update subscription payment mode setting', $e->getMessage());
        }
    }

    /**
     * Get worker subscription payment mode setting.
     * 
     * @return JsonResponse
     */
    public function getWorkerSubscriptionPaymentMode(): JsonResponse
    {
        $asRequest = SystemSetting::workerSubscriptionAsRequest();

        return $this->success([
            'key' => 'worker_subscription_as_request',
            'value' => $asRequest,
            'type' => 'boolean',
            'description' => 'If true, workers submit subscription requests that require admin approval. If false, workers can pay automatically and get subscription immediately.',
        ], 'Worker subscription payment mode setting retrieved successfully');
    }

    /**
     * Update worker subscription payment mode setting.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function updateWorkerSubscriptionPaymentMode(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'as_request' => 'required|boolean',
            ]);

            $asRequest = $request->boolean('as_request');
            SystemSetting::setWorkerSubscriptionAsRequest($asRequest);

            return $this->success([
                'key' => 'worker_subscription_as_request',
                'value' => $asRequest,
                'type' => 'boolean',
                'description' => 'If true, workers submit subscription requests that require admin approval. If false, workers can pay automatically and get subscription immediately.',
            ], 'Worker subscription payment mode setting updated successfully');
        } catch (\Illuminate\Validation\ValidationException $e) {
            return $this->validationError($e->errors(), 'Validation failed');
        } catch (\Exception $e) {
            \Log::error('Failed to update worker subscription payment mode setting', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return $this->serverError('Failed to update subscription payment mode setting', $e->getMessage());
        }
    }
}
