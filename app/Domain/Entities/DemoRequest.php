<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Enums\Country;

/**
 * DemoRequest Entity
 * 
 * Represents a demo request from employers interested in the platform.
 * This follows Domain-Driven Design principles by encapsulating demo request business logic.
 */
class DemoRequest extends Model
{
    use HasFactory;


    /**
     * The table associated with the model.
     */
    protected $table = 'demo_requests';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'full_name',
        'contact_number',
        'email',
        'city',
        'country',
        'organization_name',
        'industry',
        'status',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'country' => Country::class,
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the formatted country label.
     */
    public function getCountryLabelAttribute(): ?string
    {
        return $this->country?->getLabel();
    }

    /**
     * Get the formatted industry label.
     */
    public function getIndustryLabelAttribute(): ?string
    {
        $industries = [
            'it' => 'IT & Software',
            'construction' => 'Construction',
            'healthcare' => 'Healthcare',
            'retail' => 'Retail',
        ];

        return $industries[$this->industry] ?? $this->industry;
    }
}

