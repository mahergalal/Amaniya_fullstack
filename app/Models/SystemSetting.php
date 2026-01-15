<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SystemSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'type',
        'description',
    ];

    /**
     * Get a system setting value by key.
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        return Cache::remember("system_setting_{$key}", 3600, function () use ($key, $default) {
            $setting = self::where('key', $key)->first();
            
            if (!$setting) {
                return $default;
            }

            return self::castValue($setting->value, $setting->type);
        });
    }

    /**
     * Set a system setting value by key.
     * 
     * @param string $key
     * @param mixed $value
     * @param string $type
     * @param string|null $description
     * @return self
     */
    public static function set(string $key, $value, string $type = 'string', ?string $description = null): self
    {
        $setting = self::updateOrCreate(
            ['key' => $key],
            [
                'value' => self::serializeValue($value, $type),
                'type' => $type,
                'description' => $description ?? self::where('key', $key)->value('description'),
            ]
        );

        Cache::forget("system_setting_{$key}");
        
        return $setting;
    }

    /**
     * Cast value based on type.
     * 
     * @param mixed $value
     * @param string $type
     * @return mixed
     */
    public static function castValue($value, string $type)
    {
        return match($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            'float' => (float) $value,
            'json' => json_decode($value, true),
            default => $value,
        };
    }

    /**
     * Serialize value based on type.
     * 
     * @param mixed $value
     * @param string $type
     * @return string
     */
    protected static function serializeValue($value, string $type): string
    {
        return match($type) {
            'boolean' => $value ? 'true' : 'false',
            'json' => json_encode($value),
            default => (string) $value,
        };
    }

    /**
     * Check if company job posting requires subscription.
     * 
     * @return bool
     */
    public static function companyJobPostingRequiresSubscription(): bool
    {
        return self::get('company_job_posting_requires_subscription', false);
    }

    /**
     * Set if company job posting requires subscription.
     * 
     * @param bool $requires
     * @return self
     */
    public static function setCompanyJobPostingRequiresSubscription(bool $requires): self
    {
        return self::set(
            'company_job_posting_requires_subscription',
            $requires,
            'boolean',
            'If true, companies must have an active subscription to post jobs. If false, all companies can post jobs without subscription.'
        );
    }

    /**
     * Check if company subscriptions work as request (require admin approval).
     * If false, companies can pay automatically and get subscription immediately.
     * 
     * @return bool
     */
    public static function companySubscriptionAsRequest(): bool
    {
        return self::get('company_subscription_as_request', true);
    }

    /**
     * Set if company subscriptions work as request (require admin approval).
     * 
     * @param bool $asRequest If true, companies submit requests that need admin approval. If false, companies can pay automatically.
     * @return self
     */
    public static function setCompanySubscriptionAsRequest(bool $asRequest): self
    {
        return self::set(
            'company_subscription_as_request',
            $asRequest,
            'boolean',
            'If true, companies submit subscription requests that require admin approval. If false, companies can pay automatically and get subscription immediately.'
        );
    }

    /**
     * Check if worker subscriptions work as request (require admin approval).
     * 
     * @return bool
     */
    public static function workerSubscriptionAsRequest(): bool
    {
        return self::get('worker_subscription_as_request', true);
    }

    /**
     * Set whether worker subscriptions work as request or with automatic payment.
     * 
     * @param bool $asRequest
     * @return self
     */
    public static function setWorkerSubscriptionAsRequest(bool $asRequest): self
    {
        return self::set(
            'worker_subscription_as_request',
            $asRequest,
            'boolean',
            'If true, workers submit subscription requests that require admin approval. If false, workers can pay automatically and get subscription immediately.'
        );
    }
}
