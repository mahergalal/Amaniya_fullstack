<?php

namespace App\Models;

use Spatie\Permission\Models\Permission as SpatiePermission;
use Illuminate\Database\Eloquent\Builder;

class Permission extends SpatiePermission
{
    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'resource',
        'action',
        'description',
        'guard_name',
    ];

    /**
     * Scope to filter permissions by resource.
     */
    public function scopeForResource(Builder $query, string $resource): Builder
    {
        return $query->where('resource', $resource);
    }

    /**
     * Scope to filter permissions by action.
     */
    public function scopeForAction(Builder $query, string $action): Builder
    {
        return $query->where('action', $action);
    }

    /**
     * Scope to filter permissions by resource and action.
     */
    public function scopeForResourceAndAction(Builder $query, string $resource, string $action): Builder
    {
        return $query->where('resource', $resource)->where('action', $action);
    }

    /**
     * Get permission by resource and action.
     */
    public static function findByResourceAndAction(string $resource, string $action): ?self
    {
        return static::forResourceAndAction($resource, $action)->first();
    }

    /**
     * Create or find permission by resource and action.
     */
    public static function firstOrCreateByResourceAndAction(string $resource, string $action, string $description = null): self
    {
        return static::firstOrCreate(
            [
                'resource' => $resource,
                'action' => $action,
                'guard_name' => 'web',
            ],
            [
                'description' => $description,
            ]
        );
    }

    /**
     * Get all unique resources.
     */
    public static function getResources(): array
    {
        return static::distinct()->pluck('resource')->filter()->sort()->values()->toArray();
    }

    /**
     * Get all unique actions for a resource.
     */
    public static function getActionsForResource(string $resource): array
    {
        return static::forResource($resource)->distinct()->pluck('action')->filter()->sort()->values()->toArray();
    }

    /**
     * Get formatted permission name (resource:action).
     */
    public function getFormattedNameAttribute(): string
    {
        return "{$this->resource}:{$this->action}";
    }

    /**
     * Get the permission name (resource:action format).
     * This is required for Spatie Permission compatibility.
     */
    public function getNameAttribute(): string
    {
        return "{$this->resource}:{$this->action}";
    }

    /**
     * Check if this is a system management permission.
     */
    public function isSystemManage(): bool
    {
        return $this->resource === 'system' && $this->action === 'manage';
    }
}
