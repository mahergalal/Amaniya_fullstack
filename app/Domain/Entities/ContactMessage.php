<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * ContactMessage Entity
 * 
 * Represents a contact message submitted through the contact form.
 */
class ContactMessage extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'contact_messages';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'full_name',
        'email',
        'contact_number',
        'country',
        'subject',
        'message',
        'status',
        'admin_notes',
        'replied_by',
        'replied_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'replied_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user who replied to this message.
     */
    public function repliedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'replied_by');
    }

    /**
     * Get the subject label.
     */
    public function getSubjectLabelAttribute(): string
    {
        $subjects = [
            'general' => 'General Inquiry',
            'support' => 'Support Request',
            'sales' => 'Sales Inquiry',
            'partnership' => 'Partnership',
            'feedback' => 'Feedback',
            'other' => 'Other',
        ];

        return $subjects[$this->subject] ?? ucfirst($this->subject);
    }

    /**
     * Get the status label.
     */
    public function getStatusLabelAttribute(): string
    {
        $statuses = [
            'new' => 'New',
            'read' => 'Read',
            'replied' => 'Replied',
            'archived' => 'Archived',
        ];

        return $statuses[$this->status] ?? ucfirst($this->status);
    }

    /**
     * Scope a query to only include new messages.
     */
    public function scopeNew($query)
    {
        return $query->where('status', 'new');
    }

    /**
     * Scope a query to only include read messages.
     */
    public function scopeRead($query)
    {
        return $query->where('status', 'read');
    }

    /**
     * Scope a query to only include replied messages.
     */
    public function scopeReplied($query)
    {
        return $query->where('status', 'replied');
    }
}
