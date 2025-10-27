<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\SubscriptionPlan;

class SubscriptionPlanSeeder extends Seeder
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
                'description' => 'Premium visibility for 3 months with top priority placement',
                'price' => 45.00,
                'duration_months' => 3,
                'priority_order' => 100,
                'is_active' => true,
                'features' => [
                    'Top priority placement in job listings',
                    '3 months visibility',
                    'Premium profile highlighting',
                    'Priority customer support',
                    'Advanced analytics dashboard',
                    'Unlimited job applications',
                    'Featured profile badge'
                ]
            ],
            [
                'name' => 'Gold',
                'slug' => 'gold',
                'description' => 'Enhanced visibility for 1 month with priority placement',
                'price' => 20.00,
                'duration_months' => 1,
                'priority_order' => 50,
                'is_active' => true,
                'features' => [
                    'Priority placement in job listings',
                    '1 month visibility',
                    'Profile highlighting',
                    'Standard customer support',
                    'Basic analytics dashboard',
                    'Unlimited job applications',
                    'Gold profile badge'
                ]
            ]
        ];

        foreach ($plans as $planData) {
            SubscriptionPlan::updateOrCreate(
                ['slug' => $planData['slug']],
                $planData
            );
        }
    }
}
