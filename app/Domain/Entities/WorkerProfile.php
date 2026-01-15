<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;
use App\Enums\Country;
use App\Enums\Gender;
use App\Enums\ProfessionalLevel;
use App\Enums\SkilledProfessional;
use App\Enums\UnskilledWorker;
use App\Enums\WorkerType;

/**
 * WorkerProfile Entity
 * 
 * Represents a worker's profile information including skills, experience, and CV.
 * This follows Domain-Driven Design principles by encapsulating worker profile business logic.
 */
class WorkerProfile extends Model
{
    use HasFactory;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\WorkerProfileFactory::new();
    }

    /**
     * The table associated with the model.
     */
    protected $table = 'worker_profiles';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'birth_date',
        'country_of_residence',
        'gender',
        'phone_number',
        'phone_country_code',
        'nationality',
        'profession',
        'profession_type',
        'worker_type',
        'education',
        'highest_education',
        'course',
        'specialization',
        'institute_location',
        'education_records',
        'experience',
        'work_experiences',
        'skills',
        'keyskills',
        'interests',
        'languages',
        'desired_professional_level',
        'desired_job_titles',
        'desired_countries',
        'desired_work_type',
        'expected_salary',
        'bio',
        'cv_path',
        'profile_photo_path',
        'cover_photo_path',
        'has_driver_license',
        'show_to_companies',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'birth_date' => 'date',
        'gender' => Gender::class,
        'profession' => 'string', // Will be either SkilledProfessional or UnskilledWorker
        'worker_type' => WorkerType::class,
        'skills' => 'array',
        'keyskills' => 'array',
        'interests' => 'array',
        'languages' => 'array',
        'education_records' => 'array',
        'work_experiences' => 'array',
        'desired_job_titles' => 'array',
        'desired_countries' => 'array',
        'desired_professional_level' => ProfessionalLevel::class,
        'experience' => 'integer',
        'has_driver_license' => 'boolean',
        'show_to_companies' => 'boolean',
    ];

    /**
     * Get the user that owns the worker profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get all job applications for this worker.
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'worker_id', 'user_id');
    }

    /**
     * Check if the worker has a specific skill.
     */
    public function hasSkill(string $skill): bool
    {
        return in_array($skill, $this->skills ?? []);
    }

    /**
     * Add a skill to the worker's skill set.
     */
    public function addSkill(string $skill): void
    {
        $skills = $this->skills ?? [];
        if (!in_array($skill, $skills)) {
            $skills[] = $skill;
            $this->skills = $skills;
        }
    }

    /**
     * Get the worker's experience level as a string.
     */
    public function getExperienceLevelAttribute(): string
    {
        $years = $this->experience ?? 0;
        
        return match (true) {
            $years === 0 => 'Entry Level',
            $years <= 2 => 'Junior',
            $years <= 5 => 'Mid-Level',
            $years <= 10 => 'Senior',
            default => 'Expert'
        };
    }

    /**
     * Get the full name of the worker.
     */
    public function getFullNameAttribute(): string
    {
        return trim($this->first_name . ' ' . $this->last_name);
    }

    /**
     * Get the formatted phone number.
     */
    public function getFormattedPhoneAttribute(): ?string
    {
        if (!$this->phone_number || !$this->phone_country_code) {
            return null;
        }
        
        return $this->phone_country_code . ' ' . $this->phone_number;
    }

    /**
     * Add a work experience to the worker's profile.
     */
    public function addWorkExperience(array $experience): void
    {
        $experiences = $this->work_experiences ?? [];
        $experiences[] = $experience;
        $this->work_experiences = $experiences;
    }

    /**
     * Add an education record to the worker's profile.
     */
    public function addEducationRecord(array $education): void
    {
        $educations = $this->education_records ?? [];
        $educations[] = $education;
        $this->education_records = $educations;
    }

    /**
     * Remove a work experience by index.
     */
    public function removeWorkExperience(int $index): void
    {
        $experiences = $this->work_experiences ?? [];
        if (isset($experiences[$index])) {
            unset($experiences[$index]);
            $this->work_experiences = array_values($experiences); // Re-index array
        }
    }

    /**
     * Remove an education record by index.
     */
    public function removeEducationRecord(int $index): void
    {
        $educations = $this->education_records ?? [];
        if (isset($educations[$index])) {
            unset($educations[$index]);
            $this->education_records = array_values($educations); // Re-index array
        }
    }

    /**
     * Add a desired job title.
     */
    public function addDesiredJobTitle(string $jobTitle): void
    {
        $titles = $this->desired_job_titles ?? [];
        if (!in_array($jobTitle, $titles)) {
            $titles[] = $jobTitle;
            $this->desired_job_titles = $titles;
        }
    }

    /**
     * Add a desired country.
     */
    public function addDesiredCountry(string $country): void
    {
        $countries = $this->desired_countries ?? [];
        if (!in_array($country, $countries)) {
            $countries[] = $country;
            $this->desired_countries = $countries;
        }
    }
}
