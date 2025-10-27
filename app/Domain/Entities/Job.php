<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use App\Enums\JobType;
use App\Enums\JobStatus;
use App\Enums\ApplicationStatus;
use App\Enums\Country;
use App\Enums\JobCategory;

/**
 * Job Entity
 * 
 * Represents a job posting with requirements, salary, and application management.
 * This follows Domain-Driven Design principles by encapsulating job business logic.
 */
class Job extends Model
{
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\JobFactory::new();
    }

    /**
     * The table associated with the model.
     */
    protected $table = 'jobs';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'company_id',
        'user_id',
        'title',
        'description',
        'requirements',
        'salary_min',
        'salary_max',
        'location',
        'country',
        'city',
        'type',
        'status',
        'category',
        'views_count',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'salary_min' => 'decimal:2',
        'salary_max' => 'decimal:2',
        'type' => JobType::class,
        'status' => JobStatus::class,
        'country' => Country::class,
        'category' => JobCategory::class,
    ];

    /**
     * Get the company that posted this job.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Get the user who created this job.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    /**
     * Get all applications for this job.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * Get pending applications for this job.
     */
    public function pendingApplications(): HasMany
    {
        return $this->hasMany(Application::class)->where('status', ApplicationStatus::APPLIED->value);
    }

    /**
     * Get accepted applications for this job.
     */
    public function acceptedApplications(): HasMany
    {
        return $this->hasMany(Application::class)->where('status', ApplicationStatus::ACCEPTED->value);
    }

    /**
     * Scope a query to only include active jobs.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', JobStatus::ACTIVE->value);
    }

    /**
     * Scope a query to filter by job type.
     */
    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /**
     * Scope a query to filter by job category.
     */
    public function scopeByCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category);
    }

    /**
     * Scope a query to search by category keywords.
     * Matches category enum values and their display names.
     */
    public function scopeByCategoryKeywords(Builder $query, string $keywords): Builder
    {
        $normalizedKeywords = strtolower(trim($keywords));
        
        return $query->where(function ($q) use ($normalizedKeywords) {
            // Search in category field (exact enum value match)
            $q->whereRaw('LOWER(category) LIKE ?', ["%{$normalizedKeywords}%"]);
            
            // Also search by category display names
            foreach (JobCategory::cases() as $category) {
                $categoryValue = strtolower($category->value);
                $categoryLabel = strtolower($category->getDisplayName());
                
                // If keywords match enum value or display name, include it
                if (str_contains($categoryValue, $normalizedKeywords) || 
                    str_contains($categoryLabel, $normalizedKeywords)) {
                    $q->orWhere('category', $category->value);
                }
            }
        });
    }

    /**
     * Scope a query to filter by location (searches in location, country, and city fields).
     * Also matches Country enum values and their human-readable labels.
     * Case-insensitive for all searches.
     */
    public function scopeByLocation(Builder $query, string $location): Builder
    {
        // Normalize the search term for better matching
        $normalizedSearch = strtolower(trim($location));
        
        return $query->where(function ($q) use ($location, $normalizedSearch) {
            // Search in location, country, and city fields using case-insensitive LIKE
            // Using LOWER() for case-insensitive matching
            $q->whereRaw('LOWER(location) LIKE ?', ["%{$normalizedSearch}%"])
              ->orWhereRaw('LOWER(country) LIKE ?', ["%{$normalizedSearch}%"])
              ->orWhereRaw('LOWER(city) LIKE ?', ["%{$normalizedSearch}%"]);
            
            // Also check Country enum values and labels for matches
            foreach (Country::cases() as $country) {
                $countryValue = strtolower($country->value);
                $countryLabel = strtolower($country->getLabel());
                
                // If search matches enum value or label, include it
                if (str_contains($countryValue, $normalizedSearch) || 
                    str_contains($countryLabel, $normalizedSearch)) {
                    $q->orWhere('country', $country->value);
                }
            }
        });
    }

    /**
     * Scope a query to filter by salary range.
     */
    public function scopeBySalaryRange(Builder $query, ?float $minSalary = null, ?float $maxSalary = null): Builder
    {
        if ($minSalary !== null) {
            $query->where('salary_max', '>=', $minSalary);
        }
        
        if ($maxSalary !== null) {
            $query->where('salary_min', '<=', $maxSalary);
        }
        
        return $query;
    }

    /**
     * Get the formatted salary range.
     */
    public function getSalaryRangeAttribute(): string
    {
        if (!$this->salary_min && !$this->salary_max) {
            return 'Salary not specified';
        }
        
        if ($this->salary_min && $this->salary_max) {
            return '$' . number_format($this->salary_min) . ' - $' . number_format($this->salary_max);
        }
        
        if ($this->salary_min) {
            return 'From $' . number_format($this->salary_min);
        }
        
        return 'Up to $' . number_format($this->salary_max);
    }

    /**
     * Get the formatted job type.
     */
    public function getFormattedTypeAttribute(): string
    {
        // If type is an enum, use its display name method
        if ($this->type instanceof JobType) {
            return $this->type->getDisplayName();
        }
        
        // Fallback for string values
        return match ($this->type) {
            'full_time' => 'Full Time',
            'part_time' => 'Part Time',
            'contract' => 'Contract',
            'freelance' => 'Freelance',
            'internship' => 'Internship',
            default => ucfirst(str_replace('_', ' ', $this->type))
        };
    }

    /**
     * Get the formatted country name.
     */
    public function getFormattedCountryAttribute(): string
    {
        // If country is an enum, use its display name method
        if ($this->country instanceof Country) {
            return $this->country->getLabel();
        }
        
        // Fallback for string values
        return $this->country ?? 'Not specified';
    }

    /**
     * Get the formatted category name.
     */
    public function getFormattedCategoryAttribute(): string
    {
        // If category is an enum, use its display name method
        if ($this->category instanceof JobCategory) {
            return $this->category->getDisplayName();
        }
        
        // Fallback for string values
        return $this->category ?? 'Not specified';
    }

    /**
     * Check if the job is currently accepting applications.
     */
    public function isAcceptingApplications(): bool
    {
        return $this->status === JobStatus::ACTIVE;
    }

    /**
     * Increment the view count for this job.
     */
    public function incrementViewCount(): void
    {
        $this->increment('views_count');
    }

    /**
     * Get the total number of applications for this job.
     */
    public function getApplicationsCountAttribute(): int
    {
        return $this->applications()->count();
    }

    /**
     * Check if a specific user has already applied to this job.
     */
    public function hasUserApplied(int $userId): bool
    {
        return $this->applications()->where('worker_id', $userId)->exists();
    }
}
