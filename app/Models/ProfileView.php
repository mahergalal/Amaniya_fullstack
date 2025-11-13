<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfileView extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'profile_views';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'worker_profile_id',
        'company_id',
        'viewed_by_user_id',
        'viewed_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    /**
     * Get the worker profile that was viewed.
     */
    public function workerProfile(): BelongsTo
    {
        return $this->belongsTo(WorkerProfile::class, 'worker_profile_id');
    }

    /**
     * Get the company that viewed the profile.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    /**
     * Get the user who viewed the profile.
     */
    public function viewedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'viewed_by_user_id');
    }
}
