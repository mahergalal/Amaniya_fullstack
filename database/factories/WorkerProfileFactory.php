<?php

namespace Database\Factories;

use App\Domain\Entities\WorkerProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domain\Entities\WorkerProfile>
 */
class WorkerProfileFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = WorkerProfile::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $skills = [
            'PHP', 'Laravel', 'JavaScript', 'Vue.js', 'React', 'Node.js', 
            'Python', 'Django', 'MySQL', 'PostgreSQL', 'MongoDB', 'Redis',
            'Docker', 'AWS', 'Git', 'HTML', 'CSS', 'Bootstrap', 'Tailwind CSS',
            'REST APIs', 'GraphQL', 'Microservices', 'Agile', 'Scrum'
        ];

        $jobTitles = [
            'Senior Software Developer',
            'Full Stack Developer',
            'Backend Developer',
            'Frontend Developer',
            'PHP Developer',
            'Laravel Developer',
            'JavaScript Developer',
            'Web Developer',
            'Software Engineer',
            'Lead Developer'
        ];

        $locations = [
            'New York, NY',
            'San Francisco, CA',
            'Los Angeles, CA',
            'Chicago, IL',
            'Austin, TX',
            'Seattle, WA',
            'Boston, MA',
            'Denver, CO',
            'Atlanta, GA',
            'Remote'
        ];

        // Get enum values for countries and professions
        $countryValues = array_column(\App\Enums\Country::getOptions(), 'value');
        $skilledProfessions = \App\Enums\SkilledProfessional::values();
        $unskilledProfessions = \App\Enums\UnskilledWorker::values();
        $workerTypes = \App\Enums\WorkerType::values();
        
        // Determine if this should be a skilled or unskilled worker (50/50 split)
        $isSkilled = rand(0, 1) === 1;
        
        return [
            'user_id' => User::factory(),
            'nationality' => $this->faker->randomElement($countryValues),
            'country_of_residence' => $this->faker->randomElement($countryValues),
            'profession' => $isSkilled ? 
                $this->faker->randomElement($skilledProfessions) : 
                $this->faker->randomElement($unskilledProfessions),
            'worker_type' => $this->faker->randomElement($workerTypes),
            'education' => $isSkilled ? 
                $this->faker->randomElement([
                    'Bachelor\'s Degree in Computer Science',
                    'Bachelor\'s Degree in Engineering',
                    'Master\'s Degree in Computer Science',
                    'Master\'s Degree in Software Engineering',
                    'PhD in Computer Science',
                    'Master\'s Degree in Business Administration',
                    'Bachelor\'s Degree in Medicine',
                    'Master\'s Degree in Finance'
                ]) :
                $this->faker->randomElement([
                    'High School Diploma',
                    'Technical Certificate',
                    'Vocational Training',
                    'Secondary Education',
                    'Trade School Certificate',
                    'On-the-job Training',
                    'Apprenticeship Program',
                    'Basic Education'
                ]),
            'experience' => $isSkilled ? 
                $this->faker->numberBetween(2, 15) : 
                $this->faker->numberBetween(1, 8),
            'skills' => $isSkilled ? 
                $this->faker->randomElements($skills, $this->faker->numberBetween(4, 8)) :
                $this->faker->randomElements([
                    'Manual Labor', 'Customer Service', 'Teamwork', 'Safety', 'Communication',
                    'Problem Solving', 'Time Management', 'Physical Fitness', 'Attention to Detail',
                    'Equipment Operation', 'Quality Control', 'Maintenance', 'Organization'
                ], $this->faker->numberBetween(3, 6)),
            'interests' => $isSkilled ? 
                $this->faker->randomElements([
                    'Web Development', 'Mobile Development', 'Machine Learning', 
                    'Data Science', 'DevOps', 'Cloud Computing', 'Cybersecurity',
                    'UI/UX Design', 'Game Development', 'Blockchain', 'Leadership',
                    'Innovation', 'Strategic Planning', 'Team Management'
                ], $this->faker->numberBetween(3, 6)) :
                $this->faker->randomElements([
                    'Physical Work', 'Team Collaboration', 'Safety', 'Reliability',
                    'Customer Service', 'Communication', 'Problem Solving', 'Flexibility',
                    'Hands-on Work', 'Quality Control', 'Efficiency', 'Attention to Detail',
                    'Community Service', 'Helping Others', 'Practical Skills', 'Work-Life Balance'
                ], $this->faker->numberBetween(3, 5)),
            'cv_path' => null,
            
            // Comprehensive Profile Fields
            'education_records' => $this->generateEducationRecords(),
            'work_experiences' => $this->generateWorkExperiences(),
            'desired_professional_level' => $isSkilled ? 
                $this->faker->randomElement(['mid_level', 'senior', 'lead', 'executive']) :
                $this->faker->randomElement(['entry', 'junior']),
            'expected_salary' => $isSkilled ? 
                $this->faker->numberBetween(12000, 35000) : 
                $this->faker->numberBetween(3000, 12000),
            'desired_job_titles' => $this->faker->randomElements($jobTitles, $this->faker->numberBetween(1, 3)),
            'desired_countries' => $this->faker->randomElements([
                'United States', 'Canada', 'United Kingdom', 'Germany', 'France', 
                'Australia', 'Netherlands', 'Sweden', 'Norway', 'Denmark', 'Remote'
            ], $this->faker->numberBetween(1, 3)),
            'bio' => $this->faker->paragraph(3),
        ];
    }

    /**
     * Indicate that the worker profile has extensive experience.
     */
    public function experienced(): static
    {
        return $this->state(fn (array $attributes) => [
            'experience' => $this->faker->numberBetween(5, 15),
            'education' => $this->faker->randomElement([
                'Bachelor\'s Degree in Computer Science',
                'Master\'s Degree in Computer Science',
                'Master\'s Degree in Software Engineering',
            ]),
        ]);
    }

    /**
     * Indicate that the worker profile has a CV uploaded.
     */
    public function withCV(): static
    {
        return $this->state(fn (array $attributes) => [
            'cv_path' => 'cvs/' . $this->faker->uuid() . '.pdf',
        ]);
    }

    /**
     * Create a senior developer profile.
     */
    public function senior(): static
    {
        return $this->state(fn (array $attributes) => [
            'experience' => $this->faker->numberBetween(5, 15),
            'education' => 'Master\'s Degree in Computer Science',
            'skills' => ['PHP', 'Laravel', 'JavaScript', 'Vue.js', 'MySQL', 'Docker', 'AWS', 'Git'],
            'interests' => ['Web Development', 'Cloud Computing', 'DevOps'],
        ]);
    }

    /**
     * Create a junior developer profile.
     */
    public function junior(): static
    {
        return $this->state(fn (array $attributes) => [
            'experience' => $this->faker->numberBetween(0, 2),
            'education' => $this->faker->randomElement(['Bachelor\'s Degree in Computer Science', 'Bootcamp Graduate']),
            'skills' => ['PHP', 'JavaScript', 'HTML', 'CSS', 'MySQL'],
            'interests' => ['Web Development', 'Mobile Development'],
        ]);
    }

    /**
     * Generate education records.
     */
    private function generateEducationRecords(): array
    {
        $educationLevels = ['high_school', 'diploma', 'bachelor', 'masters', 'doctorate'];
        $universities = [
            'Harvard University', 'Stanford University', 'MIT', 'University of California, Berkeley',
            'Carnegie Mellon University', 'University of Washington', 'Georgia Institute of Technology',
            'University of Illinois at Urbana-Champaign', 'University of Texas at Austin',
            'University of Michigan', 'Cornell University', 'Princeton University',
            'University of Cambridge', 'University of Oxford', 'ETH Zurich',
            'Technical University of Munich', 'Delft University of Technology'
        ];
        
        $majors = [
            'Computer Science', 'Software Engineering', 'Information Technology',
            'Computer Engineering', 'Data Science', 'Cybersecurity',
            'Artificial Intelligence', 'Web Development', 'Mobile Development'
        ];
        
        $countries = [
            'United States', 'Canada', 'United Kingdom', 'Germany', 'France',
            'Netherlands', 'Sweden', 'Australia', 'Japan', 'Singapore'
        ];

        $records = [];
        $recordCount = $this->faker->numberBetween(1, 3);
        
        for ($i = 0; $i < $recordCount; $i++) {
            $level = $this->faker->randomElement($educationLevels);
            $graduationYear = $this->faker->numberBetween(2010, 2024);
            
            $records[] = [
                'education_level' => $level,
                'university' => $this->faker->randomElement($universities),
                'major' => $this->faker->randomElement($majors),
                'education_country' => $this->faker->randomElement($countries),
                'graduation_date' => $this->faker->date('Y-m-d', $graduationYear . '-12-31'),
            ];
        }
        
        return $records;
    }

    /**
     * Generate work experiences.
     */
    private function generateWorkExperiences(): array
    {
        $jobTitles = [
            'Software Engineer', 'Senior Software Engineer', 'Full Stack Developer',
            'Backend Developer', 'Frontend Developer', 'DevOps Engineer',
            'Data Scientist', 'Machine Learning Engineer', 'Product Manager',
            'Technical Lead', 'Software Architect', 'QA Engineer',
            'Mobile Developer', 'Web Developer', 'System Administrator'
        ];
        
        $companies = [
            'Google', 'Microsoft', 'Apple', 'Amazon', 'Meta', 'Netflix', 'Uber',
            'Airbnb', 'Spotify', 'Slack', 'Salesforce', 'Adobe', 'Oracle',
            'IBM', 'Intel', 'NVIDIA', 'Tesla', 'SpaceX', 'Palantir',
            'Stripe', 'Square', 'PayPal', 'Shopify', 'Zoom', 'Dropbox'
        ];
        
        $industries = [
            'Technology', 'Software', 'E-commerce', 'Fintech', 'Healthcare',
            'Education', 'Entertainment', 'Automotive', 'Aerospace', 'Gaming',
            'Social Media', 'Cloud Computing', 'Artificial Intelligence'
        ];
        
        $cities = [
            'San Francisco', 'New York', 'Seattle', 'Los Angeles', 'Austin',
            'Boston', 'Chicago', 'Denver', 'Atlanta', 'Miami', 'Remote'
        ];
        
        $countries = [
            'United States', 'Canada', 'United Kingdom', 'Germany', 'France',
            'Netherlands', 'Sweden', 'Australia', 'Japan', 'Singapore'
        ];

        $experiences = [];
        $experienceCount = $this->faker->numberBetween(1, 4);
        
        for ($i = 0; $i < $experienceCount; $i++) {
            $startYear = $this->faker->numberBetween(2015, 2023);
            $duration = $this->faker->numberBetween(6, 36); // months
            $isCurrent = $i === 0 && $this->faker->boolean(30); // 30% chance first job is current
            
            $startDate = $this->faker->date('Y-m-d', $startYear . '-12-31');
            $endDate = $isCurrent ? null : date('Y-m-d', strtotime($startDate . " +{$duration} months"));
            
            $experiences[] = [
                'job_title' => $this->faker->randomElement($jobTitles),
                'company_name' => $this->faker->randomElement($companies),
                'company_industry' => $this->faker->randomElement($industries),
                'job_location' => $this->faker->randomElement($countries),
                'city' => $this->faker->randomElement($cities),
                'start_date' => $startDate,
                'is_current_job' => $isCurrent,
                'end_date' => $endDate,
                'description' => $this->faker->paragraph(2),
            ];
        }
        
        return $experiences;
    }
}