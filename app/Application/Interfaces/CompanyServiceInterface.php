<?php

namespace App\Application\Interfaces;

use App\Domain\Entities\Company;
use App\Application\DTOs\CreateCompanyDTO;
use App\Application\DTOs\UpdateCompanyDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Company Service Interface
 * 
 * Defines the contract for company business operations.
 */
interface CompanyServiceInterface
{
    /**
     * Create a new company profile.
     */
    public function createCompany(CreateCompanyDTO $dto): Company;

    /**
     * Update a company profile.
     */
    public function updateCompany(int $companyId, UpdateCompanyDTO $dto): Company;

    /**
     * Get company by user ID.
     */
    public function getCompanyByUserId(int $userId): ?Company;

    /**
     * Get company by ID.
     */
    public function getCompanyById(int $companyId): ?Company;

    /**
     * Delete a company.
     */
    public function deleteCompany(int $companyId): bool;

    /**
     * Search companies by criteria.
     */
    public function searchCompanies(array $criteria): Collection;

    /**
     * Get paginated companies with optional filtering.
     */
    public function getCompaniesPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;

    /**
     * Get all companies with job statistics.
     */
    public function getCompaniesWithStats(): Collection;

    /**
     * Upload and store company logo.
     */
    public function uploadLogo(int $companyId, $file): string;

    /**
     * Get company's job statistics.
     */
    public function getCompanyStats(int $companyId): array;

    /**
     * Get companies by industry.
     */
    public function getCompaniesByIndustry(string $industry): Collection;
}
