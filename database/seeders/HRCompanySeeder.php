<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use Spatie\Permission\Models\Role;

class HRCompanySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get the first company to assign the HR user to
        $company = \App\Domain\Entities\Company::first();
        
        if (!$company) {
            $this->command->warn('No companies found. Please create a company first before creating HR users.');
            return;
        }

        // Create only ONE HR Company user account
        $hrCompany = User::firstOrCreate(
            ['email' => 'hrcompany@amaniya.com'],
            [
                'name' => 'HR Company',
                'email' => 'hrcompany@amaniya.com',
                'password' => Hash::make('hrcompany123'),
                'email_verified_at' => now(),
                'role' => UserRole::HR_COMPANY,
                'status' => UserStatus::ACTIVE,
                'company_id' => $company->id, // Assign to the first company
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        $hrCompany->forceFill(['status' => UserStatus::ACTIVE])->save();

        // Update company_id if it wasn't set during creation
        if (!$hrCompany->company_id) {
            $hrCompany->update(['company_id' => $company->id]);
        }

        // Assign the HR Company role to the user
        $hrRole = Role::where('name', 'hr_company')->first();
        if ($hrRole && !$hrCompany->hasRole('hr_company')) {
            $hrCompany->assignRole($hrRole);
        }

        $this->command->info('✅ Single HR Company user created successfully!');
        $this->command->info('📧 Email: hrcompany@amaniya.com');
        $this->command->info('🔑 Password: hrcompany123');
        $this->command->info('👤 Role: HR Company');
        $this->command->info('🏢 Assigned to Company: ' . $company->name);
        $this->command->info('🎯 Permissions: View applications, post/update/delete jobs, accept/refuse applications, view worker profiles');
    }
}
