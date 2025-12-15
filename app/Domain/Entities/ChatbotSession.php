<?php

namespace App\Domain\Entities;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\User;

/**
 * ChatbotSession Entity
 * 
 * Represents a chatbot conversation session for collecting worker profile data.
 */
class ChatbotSession extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     */
    protected $table = 'chatbot_sessions';

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'user_id',
        'session_id',
        'status',
        'collected_data',
        'messages',
        'completed_at',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'collected_data' => 'array',
        'messages' => 'array',
        'completed_at' => 'datetime',
    ];

    /**
     * Get the user that owns this chatbot session.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if the session is completed.
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Mark session as completed.
     */
    public function markAsCompleted(): void
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * Add a message to the conversation.
     */
    public function addMessage(string $role, string $content): void
    {
        $messages = $this->messages ?? [];
        $messages[] = [
            'role' => $role,
            'content' => $content,
            'timestamp' => now()->toISOString(),
        ];
        
        $this->update(['messages' => $messages]);
    }

    /**
     * Update collected data.
     */
    public function updateCollectedData(array $data): void
    {
        $currentData = $this->collected_data ?? [];
        $this->update([
            'collected_data' => array_merge($currentData, $data),
        ]);
    }
}

