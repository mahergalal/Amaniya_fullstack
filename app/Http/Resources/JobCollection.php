<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Job Collection Resource
 * 
 * Transforms collections of Job models with additional metadata.
 * Includes pagination info and collection-level statistics.
 */
class JobCollection extends ResourceCollection
{
    /**
     * Transform the resource collection into an array.
     *
     * @return array<int|string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => JobResource::collection($this->collection),
            'meta' => [
                'total_jobs' => $this->collection->count(),
                'active_jobs' => $this->collection->where('status', 'active')->count(),
                'recent_jobs' => $this->collection->filter(function ($job) {
                    return $job->created_at && $job->created_at->isAfter(now()->subDays(7));
                })->count(),
                'has_remote_jobs' => $this->collection->contains(function ($job) {
                    return str_contains(strtolower($job->location ?? ''), 'remote');
                }),
                'salary_ranges' => $this->getSalaryRanges(),
                'job_types' => $this->getJobTypes(),
                'locations' => $this->getUniqueLocations(),
            ],
        ];
    }

    /**
     * Get salary range statistics.
     */
    private function getSalaryRanges(): array
    {
        $jobsWithSalary = $this->collection->filter(function ($job) {
            return $job->salary_min || $job->salary_max;
        });

        if ($jobsWithSalary->isEmpty()) {
            return [];
        }

        // Filter out null values before calculating min/max/avg
        $minSalaries = $jobsWithSalary->pluck('salary_min')->filter()->values();
        $maxSalaries = $jobsWithSalary->pluck('salary_max')->filter()->values();

        if ($minSalaries->isEmpty() && $maxSalaries->isEmpty()) {
            return [];
        }

        return [
            'min_salary' => $minSalaries->isNotEmpty() ? $minSalaries->min() : null,
            'max_salary' => $maxSalaries->isNotEmpty() ? $maxSalaries->max() : null,
            'avg_min_salary' => $minSalaries->isNotEmpty() ? round($minSalaries->avg(), 2) : null,
            'avg_max_salary' => $maxSalaries->isNotEmpty() ? round($maxSalaries->avg(), 2) : null,
        ];
    }

    /**
     * Get job type distribution.
     */
    private function getJobTypes(): array
    {
        return $this->collection->groupBy('type')->map->count()->toArray();
    }

    /**
     * Get unique locations.
     */
    private function getUniqueLocations(): array
    {
        return $this->collection
            ->pluck('location')
            ->filter()
            ->unique()
            ->values()
            ->take(10)
            ->toArray();
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @return array<string, mixed>
     */
    public function with(Request $request): array
    {
        return [
            'filters' => [
                'available_types' => ['full_time', 'part_time', 'contract', 'freelance', 'internship'],
                'available_statuses' => ['active', 'inactive', 'closed'],
            ],
            'links' => [
                'search' => '/api/v1/jobs/search',
                'create' => '/api/v1/jobs',
            ],
        ];
    }
}
