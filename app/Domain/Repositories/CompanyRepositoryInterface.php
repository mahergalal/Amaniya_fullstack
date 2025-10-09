<?php

namespace App\Domain\Repositories;

use App\Domain\Entities\Company;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Company Repository Interface
 * 
 * Defines the contract for company data access operations.
 */
interface CompanyRepositoryInterface
{
    /**
     * Find a company by ID.
     */
    public function findById(int $id): ?Company;

    /**
     * Find a company by user ID.
     */
    public function findByUserId(int $userId): ?Company;

    /**
     * Get all companies.
     */
    public function getAll(): Collection;

    /**
     * Create a new company.
     */
    public function create(array $data): Company;

    /**
     * Update a company.
     */
    public function update(Company $company, array $data): Company;

    /**
     * Delete a company.
     */
    public function delete(Company $company): bool;

    /**
     * Find companies by industry.
     */
    public function findByIndustry(string $industry): Collection;

    /**
     * Find companies by location.
     */
    public function findByLocation(string $location): Collection;

    /**
     * Find companies by size.
     */
    public function findBySize(string $size): Collection;

    /**
     * Search companies by multiple criteria.
     */
    public function search(array $criteria): Collection;

    /**
     * Get companies with their jobs loaded.
     */
    public function getAllWithJobs(): Collection;

    /**
     * Get companies with active jobs count.
     */
    public function getAllWithActiveJobsCount(): Collection;

    /**
     * Get paginated companies with optional filtering.
     */
    public function getPaginated(array $filters = [], int $perPage = 15): LengthAwarePaginator;
}
