<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CompanySubscriptionPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price',
        'job_posts_limit',
        'profile_views_limit',
        'cv_downloads_limit',
        'priority_order',
        'is_active',
        'plan_type',
        'plan_color',
        'features',
        'profile_viewing_type',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'features' => 'array',
            'job_posts_limit' => 'integer',
            'profile_views_limit' => 'integer',
            'cv_downloads_limit' => 'integer',
            'priority_order' => 'integer',
            'profile_viewing_type' => 'string',
        ];
    }

    public function companySubscriptions(): HasMany
    {
        return $this->hasMany(CompanySubscription::class, 'company_subscription_plan_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByPriority($query)
    {
        return $query->orderBy('priority_order', 'desc');
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'AED ' . number_format($this->price, 2) . '/month';
    }

    public function getPlanTypeAttribute(): string
    {
        return match($this->slug) {
            'platinum' => 'premium',
            'gold' => 'standard',
            'silver' => 'basic',
            'demo' => 'trial',
            default => 'standard'
        };
    }

    public function getPlanColorAttribute(): string
    {
        return match($this->slug) {
            'platinum' => '#8B5CF6', // Purple
            'gold' => '#F59E0B',     // Amber
            'silver' => '#6B7280',   // Gray
            'demo' => '#10B981',     // Emerald
            default => '#6B7280'
        };
    }
}