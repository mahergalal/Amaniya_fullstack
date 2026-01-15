<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Repositories\WorkerProfileRepositoryInterface;
use App\Domain\Entities\WorkerProfile;
use App\Application\Services\BooleanSearchParser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;

/**
 * Worker Profile Repository Implementation
 * 
 * Concrete implementation of WorkerProfileRepositoryInterface using Eloquent ORM.
 */
class WorkerProfileRepository implements WorkerProfileRepositoryInterface
{
    /**
     * Find a worker profile by ID.
     */
    public function findById(int $id): ?WorkerProfile
    {
        return WorkerProfile::with('user')->find($id);
    }

    /**
     * Find a worker profile by user ID.
     */
    public function findByUserId(int $userId): ?WorkerProfile
    {
        return WorkerProfile::where('user_id', $userId)->first();
    }

    /**
     * Get all worker profiles.
     */
    public function getAll(): Collection
    {
        return WorkerProfile::all();
    }

    /**
     * Create a new worker profile.
     */
    public function create(array $data): WorkerProfile
    {
        return WorkerProfile::create($data);
    }

    /**
     * Update a worker profile.
     */
    public function update(WorkerProfile $profile, array $data): WorkerProfile
    {
        $profile->update($data);
        return $profile->fresh();
    }

    /**
     * Delete a worker profile.
     */
    public function delete(WorkerProfile $profile): bool
    {
        return $profile->delete();
    }

    /**
     * Find profiles by skills.
     */
    public function findBySkills(array $skills): Collection
    {
        $query = WorkerProfile::query();
        
        foreach ($skills as $skill) {
            $query->whereJsonContains('skills', $skill);
        }
        
        return $query->with('user')->get();
    }

    /**
     * Find profiles by experience level.
     */
    public function findByExperienceLevel(int $minYears, int $maxYears): Collection
    {
        return WorkerProfile::whereBetween('experience', [$minYears, $maxYears])
            ->with('user')
            ->get();
    }

    /**
     * Find profiles by nationality.
     */
    public function findByNationality(string $nationality): Collection
    {
        return WorkerProfile::where('nationality', $nationality)
            ->with('user')
            ->get();
    }

    /**
     * Search profiles by multiple criteria.
     */
    public function search(array $criteria): Collection
    {
        $query = WorkerProfile::query()->with('user');

        // Filter by show_to_companies - only show profiles that are visible to companies
        if (Schema::hasColumn('worker_profiles', 'show_to_companies')) {
            $query->where('show_to_companies', true);
        }

        // Filter by ID if provided
        if (isset($criteria['id'])) {
            $query->where('id', $criteria['id']);
        }

        if (isset($criteria['skills']) && is_array($criteria['skills'])) {
            foreach ($criteria['skills'] as $skill) {
                $query->whereJsonContains('skills', $skill);
            }
        }

        if (isset($criteria['min_experience'])) {
            $query->where('experience', '>=', $criteria['min_experience']);
        }

        if (isset($criteria['max_experience'])) {
            $query->where('experience', '<=', $criteria['max_experience']);
        }

        if (isset($criteria['nationality'])) {
            $query->where('nationality', $criteria['nationality']);
        }

        if (isset($criteria['education'])) {
            $query->where('education', 'like', '%' . $criteria['education'] . '%');
        }

        return $query->get();
    }

    /**
     * Get profiles with user relationship loaded.
     */
    public function getAllWithUsers(): Collection
    {
        return WorkerProfile::with('user')->get();
    }

    /**
     * Search profiles by multiple criteria with pagination.
     */
    public function searchPaginated(array $criteria, int $perPage = 15): LengthAwarePaginator
    {
        $query = WorkerProfile::query()
            ->with(['user', 'user.activeSubscription', 'user.activeSubscription.subscriptionPlan'])
            ->leftJoin(\DB::raw('(SELECT DISTINCT ON (user_subscriptions.user_id) 
                     user_subscriptions.* 
                     FROM user_subscriptions 
                     WHERE user_subscriptions.status = \'active\' 
                     AND user_subscriptions.expires_at > NOW() 
                     ORDER BY user_subscriptions.user_id, user_subscriptions.id DESC) as user_subscriptions'), function ($join) {
                $join->on('worker_profiles.user_id', '=', 'user_subscriptions.user_id');
            })
            ->leftJoin('subscription_plans', 'user_subscriptions.subscription_plan_id', '=', 'subscription_plans.id')
            ->selectRaw('worker_profiles.*, 
                     user_subscriptions.id as has_active_subscription,
                     subscription_plans.name as subscription_plan_name,
                     subscription_plans.slug as subscription_plan_slug,
                     subscription_plans.priority_order as subscription_priority_order,
                     CASE 
                         WHEN subscription_plans.priority_order = 100 THEN 0 
                         WHEN subscription_plans.priority_order = 50 THEN 1 
                         ELSE 2 
                     END as subscription_tier_sort');

        // Filter by show_to_companies - only show profiles that are visible to companies
        // This ensures privacy: workers who set show_to_companies to false won't appear in company searches
        // Check if column exists to prevent errors if migration hasn't been run yet
        if (Schema::hasColumn('worker_profiles', 'show_to_companies')) {
            $query->where('worker_profiles.show_to_companies', true);
        }

        // Filter by ID if provided
        if (isset($criteria['id'])) {
            $query->where('id', $criteria['id']);
        }

        // Apply skills filter - handle both string and array inputs
        if (!empty($criteria['skills'])) {
            $skills = is_array($criteria['skills']) ? $criteria['skills'] : explode(',', $criteria['skills']);
            $skills = array_map('trim', $skills);
            $skills = array_filter($skills); // Remove empty values
            
            if (!empty($skills)) {
                $query->where(function ($q) use ($skills) {
                    foreach ($skills as $skill) {
                        $q->orWhereJsonContains('skills', $skill);
                    }
                });
            }
        }

        // Apply experience filters
        if (isset($criteria['min_experience']) && is_numeric($criteria['min_experience'])) {
            $query->where('experience', '>=', (int)$criteria['min_experience']);
        }

        if (isset($criteria['max_experience']) && is_numeric($criteria['max_experience'])) {
            $query->where('experience', '<=', (int)$criteria['max_experience']);
        }

        // Apply nationality filter - comprehensive search (supports single value or array)
        if (!empty($criteria['nationality'])) {
            $nationalities = is_array($criteria['nationality']) ? $criteria['nationality'] : [$criteria['nationality']];
            $nationalities = array_filter($nationalities); // Remove empty values
            
            if (!empty($nationalities)) {
                // Check if any of the nationalities are UAE-related
                $hasUaeRelated = false;
                $uaeVariations = ['uae', 'united arab emirates', 'emirati', 'united arab emirates (uae)'];
                foreach ($nationalities as $nationality) {
                    $normalized = strtolower(trim($nationality));
                    if (in_array($normalized, $uaeVariations)) {
                        $hasUaeRelated = true;
                        break;
                    }
                }
                
                $query->where(function ($q) use ($nationalities, $hasUaeRelated) {
                    foreach ($nationalities as $nationality) {
                        $nationalityValue = $this->getNationalityEnumValue($nationality);
                        $countryValue = $this->getCountryEnumValue($nationality);
                        
                        $q->orWhere(function ($subQ) use ($nationality, $nationalityValue, $countryValue) {
                            // Try exact match with nationality enum value first
                            if ($nationalityValue) {
                                $subQ->where('nationality', $nationalityValue);
                            }
                            
                            // Also try country enum value (for backward compatibility)
                            if ($countryValue) {
                                $subQ->orWhere('nationality', $countryValue);
                            }
                            
                            // Also try exact match with the original nationality string
                            $subQ->orWhere('nationality', $nationality)
                                // Partial match for free text search
                                ->orWhere('nationality', 'LIKE', "%{$nationality}%");
                        });
                    }
                    
                    // If any UAE-related nationality is searched, also match all UAE variations
                    if ($hasUaeRelated) {
                        $q->orWhere(function ($uaeQ) {
                            $uaeQ->where('nationality', 'emirati') // Nationality enum value
                                ->orWhere('nationality', 'uae')
                                ->orWhere('nationality', 'United Arab Emirates')
                                ->orWhere('nationality', 'Emirati')
                                ->orWhere('nationality', 'LIKE', '%emirati%')
                                ->orWhere('nationality', 'LIKE', '%Emirati%')
                                ->orWhere('nationality', 'LIKE', '%UAE%')
                                ->orWhere('nationality', 'LIKE', '%United Arab Emirates%');
                        });
                    }
                });
            }
        }

        // Apply location filter - comprehensive search for country_of_residence
        if (!empty($criteria['location'])) {
            $location = $criteria['location'];
            $locationValue = $this->getCountryEnumValue($location);
            
            \Log::info('Location search criteria', [
                'original_location' => $location,
                'enum_value' => $locationValue,
                'criteria' => $criteria
            ]);
            
            $query->where(function ($q) use ($location, $locationValue) {
                // Search in worker_profiles.country_of_residence only
                // Try exact match with enum value first
                if ($locationValue) {
                    $q->where('country_of_residence', $locationValue);
                }
                
                // Also try exact match with the original location string
                $q->orWhere('country_of_residence', $location)
                  // Partial match for free text search
                  ->orWhere('country_of_residence', 'LIKE', "%{$location}%");
            });
            
            \Log::info('Location search SQL', [
                'sql' => $query->toSql(),
                'bindings' => $query->getBindings()
            ]);
        }

        // Apply profession filter - convert label to enum value
        if (!empty($criteria['profession'])) {
            $professionValue = $this->getProfessionEnumValue($criteria['profession']);
            \Log::info('Profession search', [
                'original' => $criteria['profession'],
                'converted' => $professionValue
            ]);
            if ($professionValue) {
                $query->where('profession', $professionValue);
                \Log::info('Added profession where clause', [
                    'value' => $professionValue,
                    'sql' => $query->toSql(),
                    'bindings' => $query->getBindings()
                ]);
            }
        }

        // Apply profession type filter (skilled vs unskilled)
        if (!empty($criteria['profession_type'])) {
            $this->applyProfessionTypeFilter($query, $criteria['profession_type']);
        }

        // Apply exclusion filters for unskilled workers
        if (!empty($criteria['exclude_profession_types'])) {
            $this->applyExclusionFilters($query, $criteria);
        }

        // Apply worker_type filter - handle both labels and values
        if (!empty($criteria['worker_type'])) {
            $workerTypeValue = $this->getWorkerTypeEnumValue($criteria['worker_type']);
            
            // If no enum conversion found, try using the value directly
            if (!$workerTypeValue) {
                $workerTypeValue = $criteria['worker_type'];
            }
            
            \Log::info('Worker type search', [
                'original' => $criteria['worker_type'],
                'converted' => $workerTypeValue
            ]);
            
            if ($workerTypeValue) {
                $query->where('worker_type', $workerTypeValue);
                \Log::info('Added worker_type where clause', [
                    'value' => $workerTypeValue,
                    'sql' => $query->toSql(),
                    'bindings' => $query->getBindings()
                ]);
            }
        }

        // Apply education filter
        if (!empty($criteria['education'])) {
            $query->where(function ($q) use ($criteria) {
                $education = $criteria['education'];
                $q->where('education', 'LIKE', "%{$education}%")
                  ->orWhere('highest_education', 'LIKE', "%{$education}%")
                  ->orWhere('course', 'LIKE', "%{$education}%");
            });
        }

        // Apply category filter (map to profession/specialization)
        if (!empty($criteria['category'])) {
            $query->where(function ($q) use ($criteria) {
                $category = $criteria['category'];
                $q->where('profession', 'LIKE', "%{$category}%")
                  ->orWhere('specialization', 'LIKE', "%{$category}%")
                  ->orWhere('course', 'LIKE', "%{$category}%");
            });
        }

        // Apply general search filter
        if (!empty($criteria['search'])) {
            $searchTerm = $criteria['search'];
            $useBooleanSearch = !empty($criteria['boolean_search']) && filter_var($criteria['boolean_search'], FILTER_VALIDATE_BOOLEAN);
            
            if ($useBooleanSearch) {
                // Use boolean search parser
                $parser = new BooleanSearchParser();
                $parser->applyBooleanSearch($query, $searchTerm);
            } else {
                // Use simple search
                $query->where(function ($q) use ($searchTerm) {
                    // Search in worker profile name fields (first_name, last_name, and full name combination)
                    // Use ILIKE for case-insensitive search (PostgreSQL)
                    $q->whereRaw("first_name ILIKE ?", ["%{$searchTerm}%"])
                      ->orWhereRaw("last_name ILIKE ?", ["%{$searchTerm}%"])
                      // Search for full name by combining first and last name (PostgreSQL syntax)
                      ->orWhereRaw("(COALESCE(first_name, '') || ' ' || COALESCE(last_name, '')) ILIKE ?", ["%{$searchTerm}%"])
                      // Search in worker profile fields
                      ->orWhere('nationality', 'ILIKE', "%{$searchTerm}%")
                      ->orWhere('education', 'ILIKE', "%{$searchTerm}%")
                      ->orWhere('country_of_residence', 'ILIKE', "%{$searchTerm}%")
                      ->orWhere('profession', 'ILIKE', "%{$searchTerm}%")
                      ->orWhere('worker_type', 'ILIKE', "%{$searchTerm}%")
                      ->orWhere('specialization', 'ILIKE', "%{$searchTerm}%")
                      ->orWhere('course', 'ILIKE', "%{$searchTerm}%")
                      ->orWhere('highest_education', 'ILIKE', "%{$searchTerm}%")
                      ->orWhere('institute_location', 'ILIKE', "%{$searchTerm}%")
                      ->orWhere('bio', 'ILIKE', "%{$searchTerm}%")
                      // Search in user fields (email and name as fallback)
                      ->orWhereHas('user', function ($userQuery) use ($searchTerm) {
                          $userQuery->where('name', 'ILIKE', "%{$searchTerm}%")
                                   ->orWhere('email', 'ILIKE', "%{$searchTerm}%");
                      })
                      // Search in skills (JSON array) - safer approach
                      ->orWhere(function ($skillQuery) use ($searchTerm) {
                          $skillQuery->whereJsonContains('skills', $searchTerm)
                                    ->orWhereJsonContains('keyskills', $searchTerm)
                                    ->orWhereJsonContains('languages', $searchTerm);
                      });
                });
            }
        }

        // Apply availability filter
        if (isset($criteria['availability'])) {
            $query->where('availability', $criteria['availability']);
        }

        // Apply sorting with optimization - prioritize subscribed workers
        $sortBy = $criteria['sort_by'] ?? 'created_at';
        $sortDirection = $criteria['sort_direction'] ?? 'desc';
        
        // Validate sort field and add index hints for performance
        $allowedSortFields = ['created_at', 'updated_at', 'experience', 'nationality'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'created_at';
        }

        // Always sort by subscription tier first (Platinum > Gold > Non-subscribed), then by the requested field
        $query->orderBy('subscription_tier_sort')
              ->orderBy($sortBy, $sortDirection);

        // Add index hints for better performance
        // Note: select is already defined above with subscription status

        return $query->paginate($perPage);
    }

    /**
     * Convert nationality label to enum value
     */
    private function getNationalityEnumValue(string $label): ?string
    {
        try {
            $nationalities = \App\Enums\Nationality::getOptions();
            foreach ($nationalities as $nationality) {
                if (strtolower($nationality['label']) === strtolower($label) || 
                    $nationality['value'] === strtolower($label)) {
                    return $nationality['value'];
                }
            }
        } catch (\Exception $e) {
            // If Nationality enum doesn't exist, return null
        }
        return null;
    }

    /**
     * Convert country label to enum value
     */
    private function getCountryEnumValue(string $label): ?string
    {
        $countries = \App\Enums\Country::getOptions();
        foreach ($countries as $country) {
            if ($country['label'] === $label) {
                return $country['value'];
            }
        }
        return null;
    }

    /**
     * Convert profession label to enum value
     */
    private function getProfessionEnumValue(string $label): ?string
    {
        $skilledProfessionals = \App\Enums\SkilledProfessional::getOptions();
        $unskilledWorkers = \App\Enums\UnskilledWorker::getOptions();
        $professions = array_merge($skilledProfessionals, $unskilledWorkers);
        
        // Sort alphabetically by label
        usort($professions, function($a, $b) {
            return strcmp($a['label'], $b['label']);
        });
        foreach ($professions as $profession) {
            if ($profession['label'] === $label) {
                return $profession['value'];
            }
        }
        return null;
    }

    /**
     * Convert worker type label to enum value
     */
    private function getWorkerTypeEnumValue(string $label): ?string
    {
        $workerTypes = \App\Enums\WorkerType::getOptions();
        foreach ($workerTypes as $workerType) {
            if ($workerType['label'] === $label) {
                return $workerType['value'];
            }
        }
        return null;
    }

    /**
     * Apply profession type filter (skilled vs unskilled)
     * Now uses profession_type field for efficient filtering
     */
    private function applyProfessionTypeFilter($query, string $professionType): void
    {
        // Check if profession_type column exists
        if (!\Schema::hasColumn('worker_profiles', 'profession_type')) {
            // Column doesn't exist yet - use enum-based filtering only
            if ($professionType === 'skilled') {
                $skilledProfessions = \App\Enums\SkilledProfessional::getOptions();
                $skilledValues = array_column($skilledProfessions, 'value');
                if (!empty($skilledValues)) {
                    $query->whereIn('profession', $skilledValues);
                }
            } elseif ($professionType === 'unskilled') {
                $unskilledProfessions = \App\Enums\UnskilledWorker::getOptions();
                $unskilledValues = array_column($unskilledProfessions, 'value');
                if (!empty($unskilledValues)) {
                    $query->whereIn('profession', $unskilledValues);
                }
            }
            return;
        }

        // Column exists - use profession_type field with fallback to enum check
        if ($professionType === 'skilled') {
            $query->where(function($q) {
                $q->where('profession_type', 'skilled')
                  ->orWhere(function($subQ) {
                      // Fallback: check if profession is in skilled enum
                      $skilledProfessions = \App\Enums\SkilledProfessional::getOptions();
                      $skilledValues = array_column($skilledProfessions, 'value');
                      if (!empty($skilledValues)) {
                          $subQ->whereIn('profession', $skilledValues)
                               ->whereNull('profession_type');
                      }
                  });
            });
        } elseif ($professionType === 'unskilled') {
            $query->where(function($q) {
                $q->where('profession_type', 'unskilled')
                  ->orWhere(function($subQ) {
                      // Fallback: check if profession is in unskilled enum
                      $unskilledProfessions = \App\Enums\UnskilledWorker::getOptions();
                      $unskilledValues = array_column($unskilledProfessions, 'value');
                      if (!empty($unskilledValues)) {
                          $subQ->whereIn('profession', $unskilledValues)
                               ->whereNull('profession_type');
                      }
                  });
            });
        }
    }

    /**
     * Apply exclusion filters for unskilled workers
     */
    private function applyExclusionFilters($query, array $criteria): void
    {
        // Check if profession_type column exists
        $hasProfessionTypeColumn = Schema::hasColumn('worker_profiles', 'profession_type');
        
        // Exclude unskilled profession types
        if (!empty($criteria['exclude_profession_types'])) {
            $excludeTypes = $criteria['exclude_profession_types'];
            
            // Handle both string and array inputs
            if (is_string($excludeTypes)) {
                $excludeTypes = [$excludeTypes];
            }
            
            if (in_array('unskilled', $excludeTypes)) {
                if ($hasProfessionTypeColumn) {
                    // Exclude unskilled workers using profession_type field
                    $query->where(function($q) {
                        $q->where('profession_type', '!=', 'unskilled')
                          ->orWhereNull('profession_type')
                          ->orWhere(function($subQ) {
                              // Fallback: exclude unskilled enum values if profession_type is null
                              $unskilledProfessions = \App\Enums\UnskilledWorker::getOptions();
                              $unskilledValues = array_column($unskilledProfessions, 'value');
                              if (!empty($unskilledValues)) {
                                  $subQ->whereNotIn('profession', $unskilledValues);
                              }
                          });
                    });
                } else {
                    // Column doesn't exist - use enum-based filtering only
                    $unskilledProfessions = \App\Enums\UnskilledWorker::getOptions();
                    $unskilledValues = array_column($unskilledProfessions, 'value');
                    if (!empty($unskilledValues)) {
                        $query->whereNotIn('profession', $unskilledValues);
                    }
                }
            }
            
            if (in_array('skilled', $excludeTypes)) {
                if ($hasProfessionTypeColumn) {
                    // Exclude skilled professionals using profession_type field
                    $query->where(function($q) {
                        $q->where('profession_type', '!=', 'skilled')
                          ->orWhereNull('profession_type')
                          ->orWhere(function($subQ) {
                              // Fallback: exclude skilled enum values if profession_type is null
                              $skilledProfessions = \App\Enums\SkilledProfessional::getOptions();
                              $skilledValues = array_column($skilledProfessions, 'value');
                              if (!empty($skilledValues)) {
                                  $subQ->whereNotIn('profession', $skilledValues);
                              }
                          });
                    });
                } else {
                    // Column doesn't exist - use enum-based filtering only
                    $skilledProfessions = \App\Enums\SkilledProfessional::getOptions();
                    $skilledValues = array_column($skilledProfessions, 'value');
                    if (!empty($skilledValues)) {
                        $query->whereNotIn('profession', $skilledValues);
                    }
                }
            }
        }

        // Exclude specific work types
        if (!empty($criteria['exclude_work_types'])) {
            $excludeWorkTypes = $criteria['exclude_work_types'];
            
            // Handle both string and array inputs
            if (is_string($excludeWorkTypes)) {
                $excludeWorkTypes = explode(',', $excludeWorkTypes);
                $excludeWorkTypes = array_map('trim', $excludeWorkTypes);
            }
            
            $excludeWorkTypeValues = [];
            foreach ($excludeWorkTypes as $workType) {
                $workTypeValue = $this->getWorkerTypeEnumValue($workType);
                if ($workTypeValue) {
                    $excludeWorkTypeValues[] = $workTypeValue;
                }
            }
            
            if (!empty($excludeWorkTypeValues)) {
                $query->whereNotIn('worker_type', $excludeWorkTypeValues);
            }
        }

        // Exclude specific categories (only if they actually exist in the database)
        if (!empty($criteria['exclude_categories'])) {
            $excludeCategories = $criteria['exclude_categories'];
            
            // Handle both string and array inputs
            if (is_string($excludeCategories)) {
                $excludeCategories = explode(',', $excludeCategories);
                $excludeCategories = array_map('trim', $excludeCategories);
            }
            
            // Only apply exclusions for categories that actually exist in the database
            $existingCategories = [];
            foreach ($excludeCategories as $category) {
                $count = WorkerProfile::where('profession', 'LIKE', "%{$category}%")->count();
                if ($count > 0) {
                    $existingCategories[] = $category;
                }
            }
            
            if (!empty($existingCategories)) {
                $query->where(function ($q) use ($existingCategories) {
                    foreach ($existingCategories as $category) {
                        $q->where('profession', 'NOT LIKE', "%{$category}%");
                    }
                });
            }
        }
    }
}
