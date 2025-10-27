<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;
use Spatie\Permission\Traits\HasRoles;
use App\Domain\Entities\WorkerProfile;
use App\Domain\Entities\Company;
use App\Domain\Entities\Application;
use App\Enums\Gender;
use App\Enums\UserStatus;

/**
 * User Model
 * 
 * Represents a user in the Amaniya job platform system.
 * Users can have different roles: worker, company_admin, hr_company, or super_admin.
 */
class User extends Authenticatable implements JWTSubject
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'company_id',
        'google_id',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => UserStatus::class,
        ];
    }

    /**
     * Get the worker profile associated with the user.
     */
    public function workerProfile(): HasOne
    {
        return $this->hasOne(WorkerProfile::class);
    }

    /**
     * Get the company associated with the user (for company admins).
     */
    public function company(): HasOne
    {
        return $this->hasOne(Company::class);
    }

    /**
     * Get the company that the user belongs to (for HR users).
     */
    public function belongsToCompany(): HasOne
    {
        return $this->hasOne(Company::class, 'id', 'company_id');
    }

    /**
     * Get all job applications submitted by this user (if they are a worker).
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class, 'worker_id');
    }

    /**
     * Get all subscriptions for this user.
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    /**
     * Get the current active subscription for this user.
     */
    public function activeSubscription(): HasOne
    {
        return $this->hasOne(UserSubscription::class)
                    ->where('status', 'active')
                    ->where('expires_at', '>', now())
                    ->latest();
    }

    /**
     * Check if the user is a worker.
     */
    public function isWorker(): bool
    {
        return $this->hasRole('worker');
    }

    /**
     * Check if the user is a company admin.
     */
    public function isCompanyAdmin(): bool
    {
        return $this->hasRole('company_admin');
    }

    /**
     * Check if the user is an HR Company representative.
     */
    public function isHRCompany(): bool
    {
        return $this->hasRole('hr_company');
    }

    /**
     * Check if the user is a super admin (has system:manage permission).
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasPermissionTo('system:manage', 'web') || $this->hasRole('super_admin');
    }

    /**
     * Check if the user is an admin (super admin or has admin-level access).
     * Alias for isSuperAdmin() for backward compatibility.
     */
    public function isAdmin(): bool
    {
        return $this->isSuperAdmin();
    }

    /**
     * Check if the user is a company role (company admin or HR).
     */
    public function isCompanyRole(): bool
    {
        return $this->isCompanyAdmin() || $this->isHRCompany();
    }

    /**
     * Check if the user account is active.
     */
    public function isActive(): bool
    {
        return $this->status === UserStatus::ACTIVE;
    }

    /**
     * Check if the user account is inactive.
     */
    public function isInactive(): bool
    {
        return $this->status === UserStatus::INACTIVE;
    }

    /**
     * Check if the user account is pending approval.
     */
    public function isPending(): bool
    {
        return $this->status === UserStatus::PENDING;
    }

    /**
     * Check if the user can access the system based on their status.
     */
    public function canAccessSystem(): bool
    {
        return $this->status->canAccessSystem();
    }

    /**
     * Activate the user account.
     */
    public function activate(): void
    {
        $this->update(['status' => UserStatus::ACTIVE]);
    }

    /**
     * Deactivate the user account.
     */
    public function deactivate(): void
    {
        $this->update(['status' => UserStatus::INACTIVE]);
    }

    /**
     * Set the user account to pending status.
     */
    public function setPending(): void
    {
        $this->update(['status' => UserStatus::PENDING]);
    }

    /**
     * Get the user's display name based on their role and profile.
     */
    public function getDisplayNameAttribute(): string
    {
        if (($this->isCompanyAdmin() || $this->isHRCompany()) && $this->company) {
            return $this->company->name;
        }
        
        return $this->name;
    }

    /**
     * Get the user's primary role name.
     */
    public function getPrimaryRoleAttribute(): ?string
    {
        return $this->getRoleNames()->first();
    }

    /**
     * Get the identifier that will be stored in the subject claim of the JWT.
     */
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    /**
     * Return a key value array, containing any custom claims to be added to the JWT.
     */
    public function getJWTCustomClaims()
    {
        return [
            'role' => $this->getRoleNames()->first(),
            'email' => $this->email,
        ];
    }
}
