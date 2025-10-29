<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CompanySubscription;
use App\Models\CompanySubscriptionPlan;
use Carbon\Carbon;

class CompanySubscriptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get subscription plans by slug
        $platinumPlan = CompanySubscriptionPlan::where('slug', 'platinum')->first();
        $goldPlan = CompanySubscriptionPlan::where('slug', 'gold')->first();
        $silverPlan = CompanySubscriptionPlan::where('slug', 'silver')->first();
        $demoPlan = CompanySubscriptionPlan::where('slug', 'demo')->first();

        if (!$platinumPlan || !$goldPlan || !$silverPlan || !$demoPlan) {
            $this->command->error('Subscription plans not found! Please run CompanySubscriptionPlanSeeder first.');
            return;
        }

        // Company 1: Platinum Plan
        CompanySubscription::updateOrCreate(
            [
                'company_id' => 1,
                'company_subscription_plan_id' => $platinumPlan->id,
            ],
            [
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonth(),
                'status' => 'active',
                'amount_paid' => $platinumPlan->price,
                'payment_method' => 'manual',
                'transaction_id' => 'SEED-' . time() . '-1',
                'jobs_posted_count' => 0,
                'profile_views_count' => 0,
                'cv_downloads_count' => 0,
                'downloaded_cv_ids' => []
            ]
        );

        // Company 2: Gold Plan
        CompanySubscription::updateOrCreate(
            [
                'company_id' => 2,
                'company_subscription_plan_id' => $goldPlan->id,
            ],
            [
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonth(),
                'status' => 'active',
                'amount_paid' => $goldPlan->price,
                'payment_method' => 'manual',
                'transaction_id' => 'SEED-' . time() . '-2',
                'jobs_posted_count' => 0,
                'profile_views_count' => 0,
                'cv_downloads_count' => 0,
                'downloaded_cv_ids' => []
            ]
        );

        // Company 3: Silver Plan
        CompanySubscription::updateOrCreate(
            [
                'company_id' => 3,
                'company_subscription_plan_id' => $silverPlan->id,
            ],
            [
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonth(),
                'status' => 'active',
                'amount_paid' => $silverPlan->price,
                'payment_method' => 'manual',
                'transaction_id' => 'SEED-' . time() . '-3',
                'jobs_posted_count' => 0,
                'profile_views_count' => 0,
                'cv_downloads_count' => 0,
                'downloaded_cv_ids' => []
            ]
        );

        // Company 4: Demo Plan
        CompanySubscription::updateOrCreate(
            [
                'company_id' => 4,
                'company_subscription_plan_id' => $demoPlan->id,
            ],
            [
                'starts_at' => Carbon::now(),
                'expires_at' => Carbon::now()->addMonth(),
                'status' => 'active',
                'amount_paid' => $demoPlan->price,
                'payment_method' => 'manual',
                'transaction_id' => 'SEED-' . time() . '-4',
                'jobs_posted_count' => 0,
                'profile_views_count' => 0,
                'cv_downloads_count' => 0,
                'downloaded_cv_ids' => []
            ]
        );

        $this->command->info('Company subscriptions created successfully!');
        $this->command->info('Company 1: Platinum Plan');
        $this->command->info('Company 2: Gold Plan');
        $this->command->info('Company 3: Silver Plan');
        $this->command->info('Company 4: Demo Plan');
    }
}

