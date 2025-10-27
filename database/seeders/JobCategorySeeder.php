<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Domain\Entities\Job;
use App\Enums\JobCategory;

class JobCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get all existing jobs
        $jobs = Job::all();
        
        // Define category mappings based on job titles and descriptions
        $categoryMappings = [
            'manager' => JobCategory::TOP_MANAGEMENT,
            'director' => JobCategory::TOP_MANAGEMENT,
            'ceo' => JobCategory::TOP_MANAGEMENT,
            'executive' => JobCategory::TOP_MANAGEMENT,
            'accountant' => JobCategory::ACCOUNTS_TAX,
            'finance' => JobCategory::ACCOUNTS_TAX,
            'tax' => JobCategory::ACCOUNTS_TAX,
            'banking' => JobCategory::BANKING_FINANCIAL,
            'financial' => JobCategory::BANKING_FINANCIAL,
            'investment' => JobCategory::BANKING_FINANCIAL,
            'construction' => JobCategory::CONSTRUCTION,
            'civil' => JobCategory::CONSTRUCTION,
            'engineer' => JobCategory::ENGINEERING,
            'hr' => JobCategory::HR_INDUSTRIAL,
            'human resources' => JobCategory::HR_INDUSTRIAL,
            'software' => JobCategory::IT_SOFTWARE,
            'developer' => JobCategory::IT_SOFTWARE,
            'programmer' => JobCategory::IT_SOFTWARE,
            'it' => JobCategory::IT_SOFTWARE,
            'sales' => JobCategory::SALES_BUSINESS,
            'business development' => JobCategory::SALES_BUSINESS,
            'marketing' => JobCategory::MARKETING,
            'nurse' => JobCategory::HEALTHCARE,
            'doctor' => JobCategory::HEALTHCARE,
            'medical' => JobCategory::HEALTHCARE,
            'healthcare' => JobCategory::HEALTHCARE,
            'teacher' => JobCategory::EDUCATION,
            'education' => JobCategory::EDUCATION,
            'customer service' => JobCategory::CUSTOMER_SERVICE,
            'support' => JobCategory::CUSTOMER_SERVICE,
        ];
        
        foreach ($jobs as $job) {
            // Skip if job already has a category
            if ($job->category) {
                continue;
            }
            
            $title = strtolower($job->title);
            $description = strtolower($job->description ?? '');
            $combined = $title . ' ' . $description;
            
            $assignedCategory = null;
            
            // Find matching category
            foreach ($categoryMappings as $keyword => $category) {
                if (str_contains($combined, $keyword)) {
                    $assignedCategory = $category;
                    break;
                }
            }
            
            // If no specific category found, assign a random popular category
            if (!$assignedCategory) {
                $popularCategories = [
                    JobCategory::IT_SOFTWARE,
                    JobCategory::SALES_BUSINESS,
                    JobCategory::MARKETING,
                    JobCategory::HEALTHCARE,
                    JobCategory::EDUCATION,
                    JobCategory::ENGINEERING,
                    JobCategory::CUSTOMER_SERVICE,
                    JobCategory::ACCOUNTS_TAX,
                ];
                $assignedCategory = $popularCategories[array_rand($popularCategories)];
            }
            
            $job->update(['category' => $assignedCategory]);
        }
        
        $this->command->info('Job categories assigned successfully!');
    }
}