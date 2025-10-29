<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\CompanySubscriptionPlan;

class CompanySubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $plans = [
            [
                'name' => 'Platinum',
                'slug' => 'platinum',
                'description' => 'Premium plan with maximum features for large companies',
                'price' => 500.00,
                'duration_months' => 1,
                'priority_order' => 4,
                'is_active' => true,
                'features' => [
                    'Post up to 50 jobs per month',
                    'View up to 50 worker profiles',
                    'Download up to 50 unique CVs',
                    'Priority job placement',
                    'Advanced analytics dashboard',
                    'Dedicated account manager',
                    '24/7 premium support',
                ],
                'job_posts_limit' => 50,
                'profile_views_limit' => 50,
                'cv_downloads_limit' => 50,
            ],
            [
                'name' => 'Gold',
                'slug' => 'gold',
                'description' => 'Professional plan for growing companies',
                'price' => 300.00,
                'duration_months' => 1,
                'priority_order' => 3,
                'is_active' => true,
                'features' => [
                    'Post up to 30 jobs per month',
                    'View up to 30 worker profiles',
                    'Download up to 30 unique CVs',
                    'Priority job placement',
                    'Analytics dashboard',
                    'Email support',
                ],
                'job_posts_limit' => 30,
                'profile_views_limit' => 30,
                'cv_downloads_limit' => 30,
            ],
            [
                'name' => 'Silver',
                'slug' => 'silver',
                'description' => 'Standard plan for small to medium companies',
                'price' => 100.00,
                'duration_months' => 1,
                'priority_order' => 2,
                'is_active' => true,
                'features' => [
                    'Post up to 10 jobs per month',
                    'View up to 10 worker profiles',
                    'Download up to 10 unique CVs',
                    'Basic analytics',
                    'Email support',
                ],
                'job_posts_limit' => 10,
                'profile_views_limit' => 10,
                'cv_downloads_limit' => 10,
            ],
            [
                'name' => 'Demo',
                'slug' => 'demo',
                'description' => 'Free trial plan to test our platform',
                'price' => 0.00,
                'duration_months' => 1,
                'priority_order' => 1,
                'is_active' => true,
                'features' => [
                    'Post up to 5 jobs per month',
                    'View up to 5 worker profiles',
                    'Download up to 5 unique CVs',
                    'Basic features only',
                    'Community support',
                ],
                'job_posts_limit' => 5,
                'profile_views_limit' => 5,
                'cv_downloads_limit' => 5,
            ],
        ];

        foreach ($plans as $plan) {
            CompanySubscriptionPlan::updateOrCreate(
                ['slug' => $plan['slug']],
                $plan
            );
        }
    }
}
