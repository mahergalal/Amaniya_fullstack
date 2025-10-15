<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Domain\Entities\Company;
use App\Enums\CompanyType;
use App\Enums\Country;

class UpdateCompanyContactFieldsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Updates existing companies with new contact and location fields
     */
    public function run(): void
    {
        $this->command->info('🔄 Updating companies with new contact fields...');
        
        // Sample data for different companies
        $companyData = [
            [
                'city' => 'Dubai',
                'country' => Country::UAE,
                'address' => 'Sheikh Zayed Road, Business Bay, Tower 1, Floor 15',
                'postal_code' => '12345',
                'contact_person_name' => 'Ahmed Al-Rashid',
                'contact_person_designation' => 'HR Manager',
                'contact_phone' => '+971501234567',
                'contact_email' => 'hr@techcompany.ae',
                'website_url' => 'https://www.techcompany.ae',
                'company_type' => CompanyType::CORPORATE,
            ],
            [
                'city' => 'Riyadh',
                'country' => Country::SAUDI_ARABIA,
                'address' => 'King Fahd Road, Al Olaya District, Building 25',
                'postal_code' => '11564',
                'contact_person_name' => 'Sarah Al-Mahmoud',
                'contact_person_designation' => 'Talent Acquisition Specialist',
                'contact_phone' => '+966501234567',
                'contact_email' => 'recruitment@company.sa',
                'website_url' => 'https://www.company.sa',
                'company_type' => CompanyType::ENTERPRISE,
            ],
            [
                'city' => 'Doha',
                'country' => Country::QATAR,
                'address' => 'West Bay, Corniche Street, Qatar Tower',
                'postal_code' => '23456',
                'contact_person_name' => 'Mohammed Al-Thani',
                'contact_person_designation' => 'HR Director',
                'contact_phone' => '+974501234567',
                'contact_email' => 'hr@startupqatar.qa',
                'website_url' => 'https://www.startupqatar.qa',
                'company_type' => CompanyType::STARTUP,
            ],
            [
                'city' => 'Abu Dhabi',
                'country' => Country::UAE,
                'address' => 'Al Maryah Island, Abu Dhabi Global Market Square',
                'postal_code' => '54321',
                'contact_person_name' => 'Fatima Al-Kaabi',
                'contact_person_designation' => 'People Operations Manager',
                'contact_phone' => '+971501987654',
                'contact_email' => 'careers@corporation.ae',
                'website_url' => 'https://www.corporation.ae',
                'company_type' => CompanyType::CORPORATE,
            ],
            [
                'city' => 'Kuwait City',
                'country' => Country::KUWAIT,
                'address' => 'Abdullah Al-Salem Street, Al Mirqab',
                'postal_code' => '13001',
                'contact_person_name' => 'Khalid Al-Sabah',
                'contact_person_designation' => 'Recruitment Manager',
                'contact_phone' => '+965501234567',
                'contact_email' => 'jobs@sme-kuwait.kw',
                'website_url' => 'https://www.sme-kuwait.kw',
                'company_type' => CompanyType::SME,
            ],
            [
                'city' => 'Manama',
                'country' => Country::BAHRAIN,
                'address' => 'Diplomatic Area, Bahrain Financial Harbour',
                'postal_code' => '317',
                'contact_person_name' => 'Layla Al-Khalifa',
                'contact_person_designation' => 'Head of HR',
                'contact_phone' => '+973501234567',
                'contact_email' => 'hr@techbahrain.bh',
                'website_url' => 'https://www.techbahrain.bh',
                'company_type' => CompanyType::ENTERPRISE,
            ],
            [
                'city' => 'Muscat',
                'country' => Country::OMAN,
                'address' => 'Al Khuwair, Sultan Qaboos Street',
                'postal_code' => '100',
                'contact_person_name' => 'Ali Al-Busaidi',
                'contact_person_designation' => 'HR Coordinator',
                'contact_phone' => '+968501234567',
                'contact_email' => 'contact@omantech.om',
                'website_url' => 'https://www.omantech.om',
                'company_type' => CompanyType::CORPORATE,
            ],
            [
                'city' => 'Cairo',
                'country' => Country::EGYPT,
                'address' => 'Nile Corniche, Garden City',
                'postal_code' => '11511',
                'contact_person_name' => 'Yasmin Hassan',
                'contact_person_designation' => 'Recruitment Specialist',
                'contact_phone' => '+201001234567',
                'contact_email' => 'hr@egyptcorp.eg',
                'website_url' => 'https://www.egyptcorp.eg',
                'company_type' => CompanyType::CORPORATE,
            ],
            [
                'city' => 'Beirut',
                'country' => Country::LEBANON,
                'address' => 'Solidere, Downtown Beirut',
                'postal_code' => '2020',
                'contact_person_name' => 'Rami Khoury',
                'contact_person_designation' => 'Talent Manager',
                'contact_phone' => '+961701234567',
                'contact_email' => 'jobs@lebtech.lb',
                'website_url' => 'https://www.lebtech.lb',
                'company_type' => CompanyType::STARTUP,
            ],
            [
                'city' => 'Amman',
                'country' => Country::JORDAN,
                'address' => 'Abdali Boulevard, Al Abdali District',
                'postal_code' => '11183',
                'contact_person_name' => 'Lina Abdullah',
                'contact_person_designation' => 'HR Manager',
                'contact_phone' => '+962791234567',
                'contact_email' => 'careers@jordantech.jo',
                'website_url' => 'https://www.jordantech.jo',
                'company_type' => CompanyType::SME,
            ],
        ];

        // Get all existing companies
        $companies = Company::all();
        
        if ($companies->isEmpty()) {
            $this->command->warn('⚠️  No companies found in database. Please run company seeders first.');
            return;
        }

        $updated = 0;
        
        foreach ($companies as $index => $company) {
            // Use data from array, cycling through if more companies than sample data
            $data = $companyData[$index % count($companyData)];
            
            // Update the company with new fields
            $company->update([
                'city' => $data['city'],
                'country' => $data['country'],
                'address' => $data['address'],
                'postal_code' => $data['postal_code'],
                'contact_person_name' => $data['contact_person_name'],
                'contact_person_designation' => $data['contact_person_designation'],
                'contact_phone' => $data['contact_phone'],
                'contact_email' => $data['contact_email'],
                'website_url' => $data['website_url'],
                'company_type' => $data['company_type'],
            ]);
            
            $updated++;
            
            $this->command->info("✅ Updated: {$company->name}");
            $this->command->info("   📍 Location: {$data['city']}, {$data['country']->getLabel()}");
            $this->command->info("   👤 Contact: {$data['contact_person_name']} ({$data['contact_person_designation']})");
            $this->command->info("   📧 Email: {$data['contact_email']}");
            $this->command->info("   🌐 Website: {$data['website_url']}");
            $this->command->info('');
        }
        
        $this->command->info("🎉 Successfully updated {$updated} companies with new contact fields!");
        $this->command->info('');
        $this->command->info('📊 New fields added:');
        $this->command->info('   • City');
        $this->command->info('   • Country');
        $this->command->info('   • Address');
        $this->command->info('   • Postal Code');
        $this->command->info('   • Contact Person Name');
        $this->command->info('   • Contact Person Designation');
        $this->command->info('   • Contact Phone');
        $this->command->info('   • Contact Email');
        $this->command->info('   • Website URL');
        $this->command->info('   • Company Type');
    }
}
