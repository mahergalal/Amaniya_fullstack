<?php

namespace App\Application\Services;

use App\Application\Interfaces\CompanyServiceInterface;
use App\Domain\Entities\Company;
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
}
