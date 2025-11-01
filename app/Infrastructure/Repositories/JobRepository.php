<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Repositories\JobRepositoryInterface;
use App\Domain\Entities\Job;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Job Repository Implementation
 * 
 * Concrete implementation of JobRepositoryInterface using Eloquent ORM.
 */
class JobRepository implements JobRepositoryInterface
{
    /**
     * Find a job by ID.
     */
    public function findById(int $id): ?Job
    {
        return Job::with(['company', 'applications'])->find($id);
    }

    /**
     * Get all jobs.
     */
    public function getAll(): Collection
    {
        return Job::with('company')->get();
    }

    /**
     * Get paginated jobs.
     */
    public function getPaginated(int $perPage = 15): LengthAwarePaginator
    {
        return Job::with(['company', 'applications'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Get paginated jobs with filters.
     */
    public function getPaginatedJobs(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Job::with(['company', 'applications']);

        // Apply filters
        if (isset($filters['company_id'])) {
            $query->where('company_id', $filters['company_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (isset($filters['location'])) {
            $query->where('location', 'like', '%' . $filters['location'] . '%');
        }

        if (isset($filters['search'])) {
            $query->where(function($q) use ($filters) {
                $q->where('title', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('description', 'like', '%' . $filters['search'] . '%');
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Create a new job.
     */
    public function create(array $data): Job
    {
        return Job::create($data);
    }

    /**
     * Update a job.
     */
    public function update(Job $job, array $data): Job
    {
        $job->update($data);
        return $job->fresh(['company', 'applications']);
    }

    /**
     * Delete a job.
     */
    public function delete(Job $job): bool
    {
        return $job->delete();
    }

    /**
     * Get active jobs.
     */
    public function getActive(): Collection
    {
        return Job::active()
            ->with(['company', 'applications'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get jobs by company ID.
     */
    public function getByCompanyId(int $companyId): Collection
    {
        return Job::where('company_id', $companyId)
            ->with(['company', 'applications'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Find jobs by type.
     */
    public function findByType(string $type): Collection
    {
        return Job::byType($type)
            ->active()
            ->with(['company', 'applications'])
            ->get();
    }

    /**
     * Find jobs by location.
     */
    public function findByLocation(string $location): Collection
    {
        return Job::byLocation($location)
            ->active()
            ->with(['company', 'applications'])
            ->get();
    }

    /**
     * Find jobs by salary range.
     */
    public function findBySalaryRange(?float $minSalary = null, ?float $maxSalary = null): Collection
    {
        return Job::bySalaryRange($minSalary, $maxSalary)
            ->active()
            ->with(['company', 'applications'])
            ->get();
    }

    /**
     * Find jobs by category keywords.
     */
    public function findByCategoryKeywords(string $keywords): Collection
    {
        return Job::byCategoryKeywords($keywords)
            ->active()
            ->with(['company', 'applications'])
            ->get();
    }

    /**
     * Search jobs by multiple criteria with pagination.
     */
    public function search(array $criteria, int $perPage = 15): LengthAwarePaginator
    {
        $query = Job::query()->with(['company', 'applications']);

        // Only show active jobs by default, unless it's a company jobs request
        if (!isset($criteria['include_inactive']) && !isset($criteria['company_id'])) {
            $query->active();
        }

        if (isset($criteria['type'])) {
            $query->byType($criteria['type']);
        }

        if (isset($criteria['category'])) {
            $query->byCategory($criteria['category']);
        }

        if (isset($criteria['location'])) {
            $query->byLocation($criteria['location']);
        }

        if (isset($criteria['min_salary']) || isset($criteria['max_salary'])) {
            $query->bySalaryRange($criteria['min_salary'] ?? null, $criteria['max_salary'] ?? null);
        }

        if (isset($criteria['company_id'])) {
            $query->where('company_id', $criteria['company_id']);
        }

        if (isset($criteria['status'])) {
            $query->where('status', $criteria['status']);
        }

        if (isset($criteria['title'])) {
            $query->where(function ($q) use ($criteria) {
                $q->where('title', 'like', '%' . $criteria['title'] . '%')
                  ->orWhere('description', 'like', '%' . $criteria['title'] . '%')
                  ->orWhere('requirements', 'like', '%' . $criteria['title'] . '%')
                  ->orWhere('location', 'like', '%' . $criteria['title'] . '%');
            });
            
            // Also search by category keywords
            $query->orWhere(function ($q) use ($criteria) {
                $q->byCategoryKeywords($criteria['title']);
            });
        }

        if (isset($criteria['description'])) {
            $query->where('description', 'like', '%' . $criteria['description'] . '%');
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Search jobs with cursor-based pagination for better performance.
     */
    public function searchWithCursor(array $criteria, int $perPage = 15, ?int $cursor = null): array
    {
        $query = Job::query()->with(['company', 'applications']);

        // Only show active jobs by default, unless it's a company jobs request
        if (!isset($criteria['include_inactive']) && !isset($criteria['company_id'])) {
            $query->active();
        }

        if (isset($criteria['type'])) {
            $query->byType($criteria['type']);
        }

        if (isset($criteria['category'])) {
            $query->byCategory($criteria['category']);
        }

        if (isset($criteria['location'])) {
            $query->byLocation($criteria['location']);
        }

        if (isset($criteria['min_salary']) || isset($criteria['max_salary'])) {
            $query->bySalaryRange($criteria['min_salary'] ?? null, $criteria['max_salary'] ?? null);
        }

        if (isset($criteria['company_id'])) {
            $query->where('company_id', $criteria['company_id']);
        }

        if (isset($criteria['status'])) {
            $query->where('status', $criteria['status']);
        }

        if (isset($criteria['title'])) {
            $query->where(function ($q) use ($criteria) {
                $q->where('title', 'like', '%' . $criteria['title'] . '%')
                  ->orWhere('description', 'like', '%' . $criteria['title'] . '%')
                  ->orWhere('requirements', 'like', '%' . $criteria['title'] . '%')
                  ->orWhere('location', 'like', '%' . $criteria['title'] . '%');
            });
            
            // Also search by category keywords
            $query->orWhere(function ($q) use ($criteria) {
                $q->byCategoryKeywords($criteria['title']);
            });
        }

        if (isset($criteria['description'])) {
            $query->where('description', 'like', '%' . $criteria['description'] . '%');
        }

        // Apply cursor-based pagination
        if ($cursor) {
            $query->where('id', '<', $cursor);
        }

        // Get one extra record to check if there are more pages
        $jobs = $query->orderBy('id', 'desc')
                     ->limit($perPage + 1)
                     ->get();

        $hasMore = $jobs->count() > $perPage;
        if ($hasMore) {
            $jobs = $jobs->take($perPage);
        }

        $nextCursor = $hasMore ? $jobs->last()->id : null;

        return [
            'data' => $jobs,
            'next_cursor' => $nextCursor,
            'has_more' => $hasMore,
            'per_page' => $perPage
        ];
    }

    /**
     * Get jobs with company and applications count.
     */
    public function getAllWithRelations(): Collection
    {
        return Job::with(['company', 'applications'])
            ->withCount('applications')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get recent jobs (created within last N days).
     */
    public function getRecent(int $days = 7): Collection
    {
        return Job::where('created_at', '>=', now()->subDays($days))
            ->active()
            ->with(['company', 'applications'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get jobs that match worker skills and profession.
     */
    public function getMatchingJobs(array $skills, ?string $profession = null): Collection
    {
        $query = Job::active()->with(['company', 'applications']);

        // Build matching conditions
        $query->where(function ($q) use ($skills, $profession) {
            // Match by skills
            if (!empty($skills)) {
                $q->where(function ($skillQuery) use ($skills) {
                    foreach ($skills as $skill) {
                        $skillQuery->orWhere('requirements', 'like', '%' . $skill . '%')
                                  ->orWhere('description', 'like', '%' . $skill . '%')
                                  ->orWhere('title', 'like', '%' . $skill . '%');
                    }
                });
            }
            
            // Match by profession/category
            if ($profession) {
                $professionCategories = $this->getProfessionCategories($profession);
                if (!empty($professionCategories)) {
                    $q->orWhereIn('category', $professionCategories);
                }
            }
        });

        return $query->orderBy('created_at', 'desc')->get();
    }

    /**
     * Map worker profession to relevant job categories.
     */
    private function getProfessionCategories(string $profession): array
    {
        $profession = strtolower($profession);
        $categories = [];
        
        // IT & Software professions -> IT_SOFTWARE category
        $itProfessions = [
            'programmer', 'developer', 'software', 'web_developer', 'software_developer',
            'computer_programmer', 'systems_analyst', 'system_administrator',
            'database_designer', 'database_administrator', 'network_administrator',
            'computer_network_analyst', 'ict_security', 'information_technology',
            'full_stack', 'frontend', 'backend', 'devops', 'qa_engineer', 'testing',
            'data_scientist', 'data_analyst', 'ai_engineer', 'cybersecurity',
            'cloud_architect', 'solutions_architect', 'technical_architect',
            'ict_operations', 'ict_user_support', 'multimedia_developer'
        ];
        
        // Engineering professions -> ENGINEERING category
        $engineeringProfessions = [
            'engineer', 'electrical_engineer', 'electronic_engineer', 'mechanical_engineer',
            'civil_engineer', 'chemical_engineer', 'quality_engineer', 'quantity_surveyor',
            'computer_engineer', 'telecommunication_engineer'
        ];
        
        // Construction professions -> CONSTRUCTION category
        $constructionProfessions = [
            'construction', 'civil', 'building_architect', 'landscape_architect',
            'surveyor', 'urban_planner', 'traffic_planner'
        ];
        
        // Accounting & Finance -> ACCOUNTS_TAX category
        $accountingProfessions = [
            'accountant', 'finance', 'tax', 'finance_director', 'financial_advisor',
            'government_tax', 'auditor'
        ];
        
        // Banking & Financial -> BANKING_FINANCIAL category
        $bankingProfessions = [
            'banking', 'investment', 'financial_services', 'banker', 'loan_officer'
        ];
        
        // Healthcare -> HEALTHCARE category
        $healthcareProfessions = [
            'doctor', 'nurse', 'medical', 'healthcare', 'dentist', 'pharmacist',
            'veterinarian', 'health_affairs', 'medical_practitioner'
        ];
        
        // Education -> EDUCATION category
        $educationProfessions = [
            'teacher', 'education', 'professor', 'instructor', 'trainer', 'education_affairs'
        ];
        
        // Marketing & Sales
        $marketingProfessions = [
            'marketing', 'advertising', 'public_relations', 'marketing_specialist'
        ];
        
        $salesProfessions = [
            'sales', 'business_development', 'sales_representative', 'commercial'
        ];
        
        // HR & Management
        $hrProfessions = [
            'hr', 'human_resources', 'personnel', 'recruiter'
        ];
        
        $managementProfessions = [
            'manager', 'director', 'executive', 'ceo', 'chief', 'supervisor',
            'admin', 'general_manager', 'operations_manager'
        ];
        
        // Customer Service
        $customerServiceProfessions = [
            'customer_service', 'support', 'customer_support', 'service_representative'
        ];
        
        // Check which categories the profession belongs to
        foreach ($itProfessions as $itProf) {
            if (str_contains($profession, $itProf)) {
                $categories[] = \App\Enums\JobCategory::IT_SOFTWARE->value;
                break;
            }
        }
        
        foreach ($engineeringProfessions as $engProf) {
            if (str_contains($profession, $engProf)) {
                $categories[] = \App\Enums\JobCategory::ENGINEERING->value;
                break;
            }
        }
        
        foreach ($constructionProfessions as $constProf) {
            if (str_contains($profession, $constProf)) {
                $categories[] = \App\Enums\JobCategory::CONSTRUCTION->value;
                break;
            }
        }
        
        foreach ($accountingProfessions as $accProf) {
            if (str_contains($profession, $accProf)) {
                $categories[] = \App\Enums\JobCategory::ACCOUNTS_TAX->value;
                break;
            }
        }
        
        foreach ($bankingProfessions as $bankProf) {
            if (str_contains($profession, $bankProf)) {
                $categories[] = \App\Enums\JobCategory::BANKING_FINANCIAL->value;
                break;
            }
        }
        
        foreach ($healthcareProfessions as $healthProf) {
            if (str_contains($profession, $healthProf)) {
                $categories[] = \App\Enums\JobCategory::HEALTHCARE->value;
                break;
            }
        }
        
        foreach ($educationProfessions as $eduProf) {
            if (str_contains($profession, $eduProf)) {
                $categories[] = \App\Enums\JobCategory::EDUCATION->value;
                break;
            }
        }
        
        foreach ($marketingProfessions as $markProf) {
            if (str_contains($profession, $markProf)) {
                $categories[] = \App\Enums\JobCategory::MARKETING->value;
                break;
            }
        }
        
        foreach ($salesProfessions as $salesProf) {
            if (str_contains($profession, $salesProf)) {
                $categories[] = \App\Enums\JobCategory::SALES_BUSINESS->value;
                break;
            }
        }
        
        foreach ($hrProfessions as $hrProf) {
            if (str_contains($profession, $hrProf)) {
                $categories[] = \App\Enums\JobCategory::HR_INDUSTRIAL->value;
                break;
            }
        }
        
        foreach ($managementProfessions as $mgmtProf) {
            if (str_contains($profession, $mgmtProf)) {
                $categories[] = \App\Enums\JobCategory::TOP_MANAGEMENT->value;
                break;
            }
        }
        
        foreach ($customerServiceProfessions as $csProf) {
            if (str_contains($profession, $csProf)) {
                $categories[] = \App\Enums\JobCategory::CUSTOMER_SERVICE->value;
                break;
            }
        }
        
        return array_unique($categories);
    }
}
