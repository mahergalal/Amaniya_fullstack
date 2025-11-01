<?php

namespace App\Application\Services;

use App\Domain\Entities\Job;
use App\Domain\Entities\WorkerProfile;
use App\Domain\Repositories\WorkerProfileRepositoryInterface;
use App\Enums\JobCategory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Job Matching Service
 * 
 * Handles logic for finding workers whose profiles match job requirements.
 */
class JobMatchingService
{
    public function __construct(
        private readonly WorkerProfileRepositoryInterface $workerProfileRepository
    ) {}

    /**
     * Find workers whose profiles match a job based on:
     * 1. Skills matching - worker skills appear in job requirements/description
     * 2. Profession/Category matching - worker profession matches job category
     */
    public function findMatchingWorkers(Job $job): Collection
    {
        try {
            // Extract text from job for skill matching
            $jobText = strtolower(($job->requirements ?? '') . ' ' . ($job->description ?? '') . ' ' . ($job->title ?? ''));
            
            // Get job category for profession matching
            $jobCategory = $job->category?->value;
            
            Log::info('Starting job matching process', [
                'job_id' => $job->id,
                'job_title' => $job->title,
                'job_category' => $jobCategory,
                'job_text_length' => strlen($jobText),
                'has_requirements' => !empty($job->requirements),
                'has_description' => !empty($job->description)
            ]);
            
            // Get all worker profiles (excluding the job poster)
            $profiles = WorkerProfile::query()
                ->with('user')
                ->where('user_id', '!=', $job->user_id)
                ->get();
            
            Log::info('Worker profiles retrieved', [
                'job_id' => $job->id,
                'total_workers' => $profiles->count()
            ]);
            
            if ($profiles->isEmpty()) {
                Log::info('No worker profiles found for matching', [
                    'job_id' => $job->id
                ]);
                return new Collection();
            }
            
            // Filter workers who match the job
            $matchingProfiles = $profiles->filter(function ($profile) use ($jobText, $jobCategory, $job) {
                $matches = false;
                
                // Match 1: Check if worker's profession matches job category
                if ($jobCategory && $profile->profession) {
                    $workerProfessionCategories = $this->getProfessionCategories($profile->profession);
                    if (in_array($jobCategory, $workerProfessionCategories)) {
                        $matches = true;
                        Log::info('Worker matched by profession/category', [
                            'worker_id' => $profile->user_id,
                            'profession' => $profile->profession,
                            'job_category' => $jobCategory,
                            'job_id' => $job->id
                        ]);
                    }
                }
                
                // Match 2: Check if worker's skills appear in job text
                if (!$matches && !empty($profile->skills) && is_array($profile->skills)) {
                    foreach ($profile->skills as $skill) {
                        if (!empty($skill) && str_contains($jobText, strtolower($skill))) {
                            $matches = true;
                            Log::info('Worker matched by skill', [
                                'worker_id' => $profile->user_id,
                                'skill' => $skill,
                                'job_id' => $job->id
                            ]);
                            break;
                        }
                    }
                }
                
                // Match 3: If job has no category but worker has profession, check if profession keywords appear in job text
                if (!$matches && !$jobCategory && $profile->profession) {
                    $professionLower = strtolower($profile->profession);
                    // Extract profession keywords (e.g., "software_developer" -> ["software", "developer"])
                    $professionKeywords = array_filter(explode('_', $professionLower), function($word) {
                        return strlen($word) > 3;
                    });
                    
                    foreach ($professionKeywords as $keyword) {
                        if (str_contains($jobText, $keyword) || 
                            str_contains(strtolower($job->title ?? ''), $keyword)) {
                            $matches = true;
                            Log::info('Worker matched by profession keyword in job text', [
                                'worker_id' => $profile->user_id,
                                'profession' => $profile->profession,
                                'keyword' => $keyword,
                                'job_id' => $job->id
                            ]);
                            break;
                        }
                    }
                }
                
                // Match 4: If job has very minimal text and no category, match workers with any profession/skills
                // This is a fallback for testing jobs with minimal content
                if (!$matches && !$jobCategory && strlen(trim($jobText)) < 50 && ($profile->profession || !empty($profile->skills))) {
                    $matches = true;
                    Log::info('Worker matched by fallback (minimal job text - testing mode)', [
                        'worker_id' => $profile->user_id,
                        'profession' => $profile->profession,
                        'has_skills' => !empty($profile->skills),
                        'job_id' => $job->id,
                        'job_text_length' => strlen(trim($jobText))
                    ]);
                }
                
                return $matches;
            });
            
            Log::info('Job matching completed', [
                'job_id' => $job->id,
                'job_title' => $job->title,
                'job_category' => $jobCategory,
                'total_workers_checked' => $profiles->count(),
                'matched_workers' => $matchingProfiles->count()
            ]);
            
            return $matchingProfiles;

        } catch (\Exception $e) {
            Log::error('Failed to find matching workers', [
                'job_id' => $job->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return new Collection();
        }
    }

    /**
     * Map worker profession to relevant job categories.
     * Returns array of job categories that match the profession.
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
        
        // Marketing & Sales -> MARKETING or SALES_BUSINESS category
        $marketingProfessions = [
            'marketing', 'advertising', 'public_relations', 'marketing_specialist'
        ];
        
        $salesProfessions = [
            'sales', 'business_development', 'sales_representative', 'commercial'
        ];
        
        // HR & Management -> HR_INDUSTRIAL or TOP_MANAGEMENT
        $hrProfessions = [
            'hr', 'human_resources', 'personnel', 'recruiter'
        ];
        
        $managementProfessions = [
            'manager', 'director', 'executive', 'ceo', 'chief', 'supervisor',
            'admin', 'general_manager', 'operations_manager'
        ];
        
        // Customer Service -> CUSTOMER_SERVICE category
        $customerServiceProfessions = [
            'customer_service', 'support', 'customer_support', 'service_representative'
        ];
        
        // Check which categories the profession belongs to
        foreach ($itProfessions as $itProf) {
            if (str_contains($profession, $itProf)) {
                $categories[] = JobCategory::IT_SOFTWARE->value;
                break;
            }
        }
        
        foreach ($engineeringProfessions as $engProf) {
            if (str_contains($profession, $engProf)) {
                $categories[] = JobCategory::ENGINEERING->value;
                break;
            }
        }
        
        foreach ($constructionProfessions as $constProf) {
            if (str_contains($profession, $constProf)) {
                $categories[] = JobCategory::CONSTRUCTION->value;
                break;
            }
        }
        
        foreach ($accountingProfessions as $accProf) {
            if (str_contains($profession, $accProf)) {
                $categories[] = JobCategory::ACCOUNTS_TAX->value;
                break;
            }
        }
        
        foreach ($bankingProfessions as $bankProf) {
            if (str_contains($profession, $bankProf)) {
                $categories[] = JobCategory::BANKING_FINANCIAL->value;
                break;
            }
        }
        
        foreach ($healthcareProfessions as $healthProf) {
            if (str_contains($profession, $healthProf)) {
                $categories[] = JobCategory::HEALTHCARE->value;
                break;
            }
        }
        
        foreach ($educationProfessions as $eduProf) {
            if (str_contains($profession, $eduProf)) {
                $categories[] = JobCategory::EDUCATION->value;
                break;
            }
        }
        
        foreach ($marketingProfessions as $markProf) {
            if (str_contains($profession, $markProf)) {
                $categories[] = JobCategory::MARKETING->value;
                break;
            }
        }
        
        foreach ($salesProfessions as $salesProf) {
            if (str_contains($profession, $salesProf)) {
                $categories[] = JobCategory::SALES_BUSINESS->value;
                break;
            }
        }
        
        foreach ($hrProfessions as $hrProf) {
            if (str_contains($profession, $hrProf)) {
                $categories[] = JobCategory::HR_INDUSTRIAL->value;
                break;
            }
        }
        
        foreach ($managementProfessions as $mgmtProf) {
            if (str_contains($profession, $mgmtProf)) {
                $categories[] = JobCategory::TOP_MANAGEMENT->value;
                break;
            }
        }
        
        foreach ($customerServiceProfessions as $csProf) {
            if (str_contains($profession, $csProf)) {
                $categories[] = JobCategory::CUSTOMER_SERVICE->value;
                break;
            }
        }
        
        return array_unique($categories);
    }
}

