<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;
use App\Enums\CompanySize;
use App\Enums\CompanyType;
use App\Enums\Country;
use App\Enums\JobStatus;

/**
 * Company Entity
 * 
 * Represents a company profile with business information and job postings.
 * This follows Domain-Driven Design principles by encapsulating company business logic.
 */
class Company extends Model
{
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\CompanyFactory::new();
    }

    /**
     * The table associated with the model.
     */
    protected $table = 'companies';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'name',
        'industry',
        'size',
        'location',
        'description',
        'logo_path',
        'cover_photo_path',
        // New contact and location fields
        'city',
        'country',
        'address',
        'postal_code',
        'contact_person_name',
        'contact_person_designation',
        'contact_phone',
        'contact_email',
        'website_url',
        'company_type',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'size' => CompanySize::class,
        'company_type' => CompanyType::class,
        'country' => Country::class,
    ];

    /**
     * Get the user that owns the company.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all jobs posted by this company.
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    /**
     * Get active jobs posted by this company.
     */
    public function activeJobs(): HasMany
    {
        return $this->hasMany(Job::class)->where('status', JobStatus::ACTIVE->value);
    }

    /**
     * Get the total number of applications for all company jobs.
     */
    public function getTotalApplicationsAttribute(): int
    {
        return $this->jobs()->withCount('applications')->get()->sum('applications_count');
    }

    /**
     * Get the company size as a formatted string.
     */
    public function getFormattedSizeAttribute(): string
    {
        return $this->size ? $this->size->getEmployeeRange() : 'Not specified';
    }

    /**
     * Check if the company is in a specific industry.
     */
    public function isInIndustry(string $industry): bool
    {
        return strtolower($this->industry) === strtolower($industry);
    }

    /**
     * Get the company's logo URL or default.
     */
    public function getLogoUrlAttribute(): string
    {
        return $this->logo_path 
            ? asset('storage/' . $this->logo_path)
            : asset('images/default-company-logo.png');
    }

    /**
     * Get the company type label.
     */
    public function getCompanyTypeLabelAttribute(): string
    {
        return $this->company_type ? $this->company_type->getLabel() : 'Not specified';
    }

    /**
     * Get the country label.
     */
    public function getCountryLabelAttribute(): string
    {
        return $this->country ? $this->country->getLabel() : 'Not specified';
    }

    /**
     * Get formatted address.
     */
    public function getFormattedAddressAttribute(): string
    {
        $parts = array_filter([
            $this->address,
            $this->city,
            $this->postal_code,
            $this->country ? $this->country->getLabel() : null
        ]);

        return implode(', ', $parts) ?: 'No address provided';
    }

    /**
     * Get contact information.
     */
    public function getContactInfoAttribute(): array
    {
        return [
            'person' => $this->contact_person_name,
            'designation' => $this->contact_person_designation,
            'phone' => $this->contact_phone,
            'email' => $this->contact_email,
        ];
    }

    /**
     * Check if company has complete contact information.
     */
    public function hasCompleteContactInfo(): bool
    {
        return !empty($this->contact_person_name) && 
               !empty($this->contact_phone) && 
               !empty($this->contact_email);
    }
}
