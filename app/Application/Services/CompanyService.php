<?php

namespace App\Application\Services;

use App\Application\Interfaces\CompanyServiceInterface;
use App\Domain\Entities\Company;
use App\Domain\Entities\Application;
use App\Domain\Repositories\CompanyRepositoryInterface;
use App\Application\DTOs\CreateCompanyDTO;
use App\Application\DTOs\UpdateCompanyDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Company Service
 * 
 * Handles company business logic and coordinates between controllers and repositories.
 * Implements the CompanyServiceInterface contract.
 */
class CompanyService implements CompanyServiceInterface
{
    public function __construct(
        private readonly CompanyRepositoryInterface $companyRepository
    ) {}

    /**
     * Create a new company profile.
     */
    public function createCompany(CreateCompanyDTO $dto): Company
    {
        try {
            DB::beginTransaction();
            
            $company = $this->companyRepository->create($dto->toArray());

            // Ensure the owning user references this company (needed for frontend routing & permissions)
            if ($company->user && $company->user->company_id !== $company->id) {
                $company->user->forceFill(['company_id' => $company->id])->save();
            }

            DB::commit();
            
            Log::info('Company created successfully', [
                'company_id' => $company->id,
                'name' => $company->name,
                'user_id' => $company->user_id
            ]);
            
            return $company;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to create company', [
                'error' => $e->getMessage(),
                'dto' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Update a company profile.
     */
    public function updateCompany(int $companyId, UpdateCompanyDTO $dto): Company
    {
        $company = $this->getCompanyById($companyId);
        
        if (!$company) {
            throw new \Exception("Company with ID {$companyId} not found");
        }

        try {
            DB::beginTransaction();
            
            $updatedCompany = $this->companyRepository->update($company, $dto->toArray());
            
            DB::commit();
            
            Log::info('Company updated successfully', [
                'company_id' => $updatedCompany->id,
                'changes' => $dto->toArray()
            ]);
            
            return $updatedCompany;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to update company', [
                'company_id' => $companyId,
                'error' => $e->getMessage(),
                'dto' => $dto->toArray()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get company by user ID.
     */
    public function getCompanyByUserId(int $userId): ?Company
    {
        try {
            return $this->companyRepository->getByUserId($userId);
        } catch (\Exception $e) {
            Log::error('Failed to get company by user ID', [
                'user_id' => $userId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get company by ID.
     */
    public function getCompanyById(int $companyId): ?Company
    {
        try {
            return $this->companyRepository->findById($companyId);
        } catch (\Exception $e) {
            Log::error('Failed to get company by ID', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Delete a company.
     */
    public function deleteCompany(int $companyId): bool
    {
        $company = $this->getCompanyById($companyId);
        
        if (!$company) {
            throw new \Exception("Company with ID {$companyId} not found");
        }

        try {
            DB::beginTransaction();
            
            $result = $this->companyRepository->delete($company);
            
            DB::commit();
            
            Log::info('Company deleted successfully', [
                'company_id' => $companyId,
                'name' => $company->name
            ]);
            
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            
            Log::error('Failed to delete company', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Search companies by criteria.
     */
    public function searchCompanies(array $criteria): Collection
    {
        try {
            return $this->companyRepository->search($criteria);
        } catch (\Exception $e) {
            Log::error('Failed to search companies', [
                'error' => $e->getMessage(),
                'criteria' => $criteria
            ]);
            
            throw $e;
        }
    }

    /**
     * Get paginated companies with optional filtering.
     */
    public function getCompaniesPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        try {
            return $this->companyRepository->getPaginated($filters, $perPage);
        } catch (\Exception $e) {
            Log::error('Failed to get paginated companies', [
                'error' => $e->getMessage(),
                'filters' => $filters,
                'per_page' => $perPage
            ]);
            
            throw $e;
        }
    }

    /**
     * Get all companies with job statistics.
     */
    public function getCompaniesWithStats(): Collection
    {
        try {
            return $this->companyRepository->getAllWithStats();
        } catch (\Exception $e) {
            Log::error('Failed to get companies with stats', [
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Upload and store company logo.
     */
    public function uploadLogo(int $companyId, $file): string
    {
        $company = $this->getCompanyById($companyId);
        
        if (!$company) {
            throw new \Exception("Company with ID {$companyId} not found");
        }

        try {
            // Delete old logo if exists
            if ($company->logo_path) {
                Storage::disk('public')->delete($company->logo_path);
            }

            // Store new logo
            $path = $file->store('logos', 'public');
            
            // Update company with new logo path
            $this->companyRepository->update($company, ['logo_path' => $path]);
            
            Log::info('Company logo uploaded successfully', [
                'company_id' => $companyId,
                'logo_path' => $path
            ]);
            
            return $path;
        } catch (\Exception $e) {
            Log::error('Failed to upload company logo', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Upload and store company cover photo.
     */
    public function uploadCoverPhoto(int $companyId, $file): string
    {
        $company = $this->getCompanyById($companyId);
        
        if (!$company) {
            throw new \Exception("Company with ID {$companyId} not found");
        }

        try {
            // Delete old cover photo if exists
            if ($company->cover_photo_path) {
                Storage::disk('public')->delete($company->cover_photo_path);
            }

            // Store new cover photo
            $path = $file->store('cover-photos', 'public');
            
            // Update company with new cover photo path
            $this->companyRepository->update($company, ['cover_photo_path' => $path]);
            
            Log::info('Company cover photo uploaded successfully', [
                'company_id' => $companyId,
                'cover_photo_path' => $path
            ]);
            
            return $path;
        } catch (\Exception $e) {
            Log::error('Failed to upload company cover photo', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get company's job statistics.
     */
    public function getCompanyStats(int $companyId): array
    {
        $company = $this->getCompanyById($companyId);
        
        if (!$company) {
            throw new \Exception("Company with ID {$companyId} not found");
        }

        try {
            return [
                'total_jobs' => $company->jobs()->count(),
                'active_jobs' => $company->jobs()->where('status', 'active')->count(),
                'inactive_jobs' => $company->jobs()->where('status', 'inactive')->count(),
                'closed_jobs' => $company->jobs()->where('status', 'closed')->count(),
                'total_applications' => $company->jobs()->withCount('applications')->get()->sum('applications_count'),
                'pending_applications' => $company->jobs()->withCount([
                    'applications as pending_count' => function ($query) {
                        $query->where('status', 'applied');
                    }
                ])->get()->sum('pending_count'),
                'created_at' => $company->created_at,
                'updated_at' => $company->updated_at,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get company statistics', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get companies by industry.
     */
    public function getCompaniesByIndustry(string $industry): Collection
    {
        try {
            return $this->companyRepository->getByIndustry($industry);
        } catch (\Exception $e) {
            Log::error('Failed to get companies by industry', [
                'industry' => $industry,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }

    /**
     * Get dashboard statistics for a company with percentage changes and success rate.
     */
    public function getDashboardStatistics(int $companyId): array
    {
        $company = $this->getCompanyById($companyId);
        
        if (!$company) {
            throw new \Exception("Company with ID {$companyId} not found");
        }

        try {
            $now = now();
            
            // Calculate date ranges
            $currentMonthStart = $now->copy()->startOfMonth();
            $lastMonthStart = $now->copy()->subMonth()->startOfMonth();
            $lastMonthEnd = $now->copy()->subMonth()->endOfMonth();
            
            $currentWeekStart = $now->copy()->startOfWeek();
            $lastWeekStart = $now->copy()->subWeek()->startOfWeek();
            $lastWeekEnd = $now->copy()->subWeek()->endOfWeek();

            // Total jobs
            $totalJobs = $company->jobs()->count();
            $jobsThisMonth = $company->jobs()
                ->where('created_at', '>=', $currentMonthStart)
                ->count();
            $jobsLastMonth = $company->jobs()
                ->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])
                ->count();
            
            // Calculate jobs percentage change (month-over-month)
            $jobsChangePercent = 0;
            if ($jobsLastMonth > 0) {
                $jobsChangePercent = round((($jobsThisMonth - $jobsLastMonth) / $jobsLastMonth) * 100, 1);
            } elseif ($jobsThisMonth > 0) {
                $jobsChangePercent = 100; // Infinite growth from 0
            }

            // Total applications - get all job IDs first, then count applications
            $jobIds = $company->jobs()->pluck('id');
            $totalApplications = Application::whereIn('job_id', $jobIds)->count();
            
            // Applications this week
            $applicationsThisWeek = Application::whereIn('job_id', $jobIds)
                ->where('created_at', '>=', $currentWeekStart)
                ->count();
            
            // Applications last week
            $applicationsLastWeek = Application::whereIn('job_id', $jobIds)
                ->whereBetween('created_at', [$lastWeekStart, $lastWeekEnd])
                ->count();
            
            // Calculate applications percentage change (week-over-week)
            $applicationsChangePercent = 0;
            if ($applicationsLastWeek > 0) {
                $applicationsChangePercent = round((($applicationsThisWeek - $applicationsLastWeek) / $applicationsLastWeek) * 100, 1);
            } elseif ($applicationsThisWeek > 0) {
                $applicationsChangePercent = 100; // Infinite growth from 0
            }

            // Pending applications
            $pendingApplications = Application::whereIn('job_id', $jobIds)
                ->where('status', 'applied')
                ->count();

            // Success rate calculation (accepted applications / total applications)
            $acceptedApplications = Application::whereIn('job_id', $jobIds)
                ->where('status', 'accepted')
                ->count();
            
            $successRate = 0;
            if ($totalApplications > 0) {
                $successRate = round(($acceptedApplications / $totalApplications) * 100, 1);
            }

            // Determine success rate performance text
            $successRatePerformance = 'Needs improvement';
            if ($successRate >= 90) {
                $successRatePerformance = 'Excellent performance';
            } elseif ($successRate >= 70) {
                $successRatePerformance = 'Good performance';
            } elseif ($successRate >= 50) {
                $successRatePerformance = 'Average performance';
            }

            // Hiring Funnel Data
            $jobViews = $company->jobs()->sum('views_count');
            $interviews = Application::whereIn('job_id', $jobIds)
                ->where('status', 'under_review')
                ->count();
            $hires = $acceptedApplications; // Already calculated above

            // Calculate progress percentages for funnel (relative to job views)
            $viewsProgress = 100; // Job views is the base (100%)
            $applicationsProgress = $jobViews > 0 ? round(($totalApplications / $jobViews) * 100, 1) : 0;
            $interviewsProgress = $jobViews > 0 ? round(($interviews / $jobViews) * 100, 1) : 0;
            $hiresProgress = $jobViews > 0 ? round(($hires / $jobViews) * 100, 1) : 0;

            // Application Trends - Last 6 months
            $applicationTrends = [];
            for ($i = 5; $i >= 0; $i--) {
                $monthStart = $now->copy()->subMonths($i)->startOfMonth();
                $monthEnd = $now->copy()->subMonths($i)->endOfMonth();
                
                $monthApplications = Application::whereIn('job_id', $jobIds)
                    ->whereBetween('created_at', [$monthStart, $monthEnd])
                    ->count();
                
                $applicationTrends[] = [
                    'label' => $monthStart->format('M'),
                    'count' => $monthApplications
                ];
            }

            return [
                'total_jobs' => $totalJobs,
                'jobs_change_percent' => $jobsChangePercent,
                'total_applications' => $totalApplications,
                'applications_change_percent' => $applicationsChangePercent,
                'pending_applications' => $pendingApplications,
                'success_rate' => $successRate,
                'success_rate_performance' => $successRatePerformance,
                'accepted_applications' => $acceptedApplications,
                'active_jobs' => $company->jobs()->where('status', 'active')->count(),
                // Hiring Funnel
                'hiring_funnel' => [
                    'job_views' => $jobViews,
                    'applications' => $totalApplications,
                    'interviews' => $interviews,
                    'hires' => $hires,
                    'applications_progress' => $applicationsProgress,
                    'interviews_progress' => $interviewsProgress,
                    'hires_progress' => $hiresProgress,
                ],
                // Application Trends
                'application_trends' => $applicationTrends,
            ];
        } catch (\Exception $e) {
            Log::error('Failed to get dashboard statistics', [
                'company_id' => $companyId,
                'error' => $e->getMessage()
            ]);
            
            throw $e;
        }
    }
}
