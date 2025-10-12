<?php

namespace App\Enums;

enum Profession: string
{
    // Information Technology & Software Development
    case SOFTWARE_ENGINEER = 'software_engineer';
    case WEB_DEVELOPER = 'web_developer';
    case MOBILE_DEVELOPER = 'mobile_developer';
    case FULL_STACK_DEVELOPER = 'full_stack_developer';
    case FRONTEND_DEVELOPER = 'frontend_developer';
    case BACKEND_DEVELOPER = 'backend_developer';
    case DEVOPS_ENGINEER = 'devops_engineer';
    case DATA_SCIENTIST = 'data_scientist';
    case DATA_ANALYST = 'data_analyst';
    case MACHINE_LEARNING_ENGINEER = 'machine_learning_engineer';
    case AI_ENGINEER = 'ai_engineer';
    case CYBERSECURITY_ANALYST = 'cybersecurity_analyst';
    case NETWORK_ADMINISTRATOR = 'network_administrator';
    case SYSTEM_ADMINISTRATOR = 'system_administrator';
    case DATABASE_ADMINISTRATOR = 'database_administrator';
    case QA_ENGINEER = 'qa_engineer';
    case TESTING_ENGINEER = 'testing_engineer';
    case TECHNICAL_ARCHITECT = 'technical_architect';
    case SOLUTIONS_ARCHITECT = 'solutions_architect';
    case CLOUD_ARCHITECT = 'cloud_architect';

    // Business & Management
    case BUSINESS_ANALYST = 'business_analyst';
    case PROJECT_MANAGER = 'project_manager';
    case PRODUCT_MANAGER = 'product_manager';
    case PROGRAM_MANAGER = 'program_manager';
    case SCRUM_MASTER = 'scrum_master';
    case BUSINESS_DEVELOPMENT_MANAGER = 'business_development_manager';
    case OPERATIONS_MANAGER = 'operations_manager';
    case GENERAL_MANAGER = 'general_manager';
    case CHIEF_EXECUTIVE_OFFICER = 'chief_executive_officer';
    case CHIEF_TECHNOLOGY_OFFICER = 'chief_technology_officer';
    case CHIEF_OPERATING_OFFICER = 'chief_operating_officer';
    case CHIEF_MARKETING_OFFICER = 'chief_marketing_officer';
    case CHIEF_FINANCIAL_OFFICER = 'chief_financial_officer';

    // Sales & Marketing
    case SALES_REPRESENTATIVE = 'sales_representative';
    case SALES_MANAGER = 'sales_manager';
    case ACCOUNT_MANAGER = 'account_manager';
    case BUSINESS_DEVELOPMENT_REPRESENTATIVE = 'business_development_representative';
    case MARKETING_SPECIALIST = 'marketing_specialist';
    case DIGITAL_MARKETING_SPECIALIST = 'digital_marketing_specialist';
    case SOCIAL_MEDIA_MANAGER = 'social_media_manager';
    case CONTENT_MARKETER = 'content_marketer';
    case BRAND_MANAGER = 'brand_manager';
    case MARKETING_MANAGER = 'marketing_manager';
    case SEO_SPECIALIST = 'seo_specialist';
    case PPC_SPECIALIST = 'ppc_specialist';

    // Finance & Accounting
    case ACCOUNTANT = 'accountant';
    case FINANCIAL_ANALYST = 'financial_analyst';
    case FINANCIAL_ADVISOR = 'financial_advisor';
    case INVESTMENT_BANKER = 'investment_banker';
    case RISK_ANALYST = 'risk_analyst';
    case AUDITOR = 'auditor';
    case TAX_ADVISOR = 'tax_advisor';
    case TREASURY_ANALYST = 'treasury_analyst';
    case BUDGET_ANALYST = 'budget_analyst';
    case CREDIT_ANALYST = 'credit_analyst';
    case FINANCE_MANAGER = 'finance_manager';
    case CONTROLLER = 'controller';

    // Human Resources
    case HR_SPECIALIST = 'hr_specialist';
    case HR_MANAGER = 'hr_manager';
    case RECRUITER = 'recruiter';
    case TALENT_ACQUISITION_SPECIALIST = 'talent_acquisition_specialist';
    case COMPENSATION_ANALYST = 'compensation_analyst';
    case TRAINING_SPECIALIST = 'training_specialist';
    case ORGANIZATIONAL_DEVELOPMENT_SPECIALIST = 'organizational_development_specialist';

    // Healthcare & Medical
    case DOCTOR = 'doctor';
    case NURSE = 'nurse';
    case PHARMACIST = 'pharmacist';
    case DENTIST = 'dentist';
    case PHYSIOTHERAPIST = 'physiotherapist';
    case PSYCHOLOGIST = 'psychologist';
    case MEDICAL_TECHNICIAN = 'medical_technician';
    case RADIOLOGIST = 'radiologist';
    case SURGEON = 'surgeon';
    case PEDIATRICIAN = 'pediatrician';
    case CARDIOLOGIST = 'cardiologist';
    case NEUROLOGIST = 'neurologist';
    case DERMATOLOGIST = 'dermatologist';

    // Engineering
    case CIVIL_ENGINEER = 'civil_engineer';
    case MECHANICAL_ENGINEER = 'mechanical_engineer';
    case ELECTRICAL_ENGINEER = 'electrical_engineer';
    case CHEMICAL_ENGINEER = 'chemical_engineer';
    case AEROSPACE_ENGINEER = 'aerospace_engineer';
    case BIOMEDICAL_ENGINEER = 'biomedical_engineer';
    case ENVIRONMENTAL_ENGINEER = 'environmental_engineer';
    case INDUSTRIAL_ENGINEER = 'industrial_engineer';
    case PETROLEUM_ENGINEER = 'petroleum_engineer';
    case NUCLEAR_ENGINEER = 'nuclear_engineer';

    // Education & Training
    case TEACHER = 'teacher';
    case PROFESSOR = 'professor';
    case PRINCIPAL = 'principal';
    case EDUCATION_COORDINATOR = 'education_coordinator';
    case CURRICULUM_DEVELOPER = 'curriculum_developer';
    case TRAINER = 'trainer';
    case INSTRUCTOR = 'instructor';
    case TUTOR = 'tutor';
    case LIBRARIAN = 'librarian';
    case RESEARCHER = 'researcher';

    // Legal & Compliance
    case LAWYER = 'lawyer';
    case PARALEGAL = 'paralegal';
    case JUDGE = 'judge';
    case PROSECUTOR = 'prosecutor';
    case LEGAL_ADVISOR = 'legal_advisor';
    case COMPLIANCE_OFFICER = 'compliance_officer';
    case CONTRACT_MANAGER = 'contract_manager';

    // Media & Communications
    case JOURNALIST = 'journalist';
    case EDITOR = 'editor';
    case WRITER = 'writer';
    case COPYWRITER = 'copywriter';
    case GRAPHIC_DESIGNER = 'graphic_designer';
    case UI_UX_DESIGNER = 'ui_ux_designer';
    case WEB_DESIGNER = 'web_designer';
    case VIDEO_EDITOR = 'video_editor';
    case PHOTOGRAPHER = 'photographer';
    case PRODUCER = 'producer';
    case DIRECTOR = 'director';
    case VISUAL_DESIGNER = 'visual_designer';
    case DATA_VISUALIZATION_SPECIALIST = 'data_visualization_specialist';
    case BRAND_DESIGNER = 'brand_designer';
    case CREATIVE_DIRECTOR = 'creative_director';
    case MOTION_GRAPHICS_DESIGNER = 'motion_graphics_designer';
    case PRINT_DESIGNER = 'print_designer';
    case PACKAGING_DESIGNER = 'packaging_designer';
    case ILLUSTRATOR = 'illustrator';
    case INFOGRAPHICS_DESIGNER = 'infographics_designer';

    // Customer Service & Support
    case CUSTOMER_SERVICE_REPRESENTATIVE = 'customer_service_representative';
    case CUSTOMER_SUCCESS_MANAGER = 'customer_success_manager';
    case TECHNICAL_SUPPORT_SPECIALIST = 'technical_support_specialist';
    case HELP_DESK_ANALYST = 'help_desk_analyst';
    case CALL_CENTER_AGENT = 'call_center_agent';

    // Supply Chain & Logistics
    case LOGISTICS_COORDINATOR = 'logistics_coordinator';
    case SUPPLY_CHAIN_MANAGER = 'supply_chain_manager';
    case PROCUREMENT_SPECIALIST = 'procurement_specialist';
    case INVENTORY_MANAGER = 'inventory_manager';
    case WAREHOUSE_MANAGER = 'warehouse_manager';
    case PURCHASING_MANAGER = 'purchasing_manager';

    // Hospitality & Tourism
    case HOTEL_MANAGER = 'hotel_manager';
    case RESTAURANT_MANAGER = 'restaurant_manager';
    case CHEF = 'chef';
    case EVENT_COORDINATOR = 'event_coordinator';
    case TRAVEL_AGENT = 'travel_agent';
    case TOUR_GUIDE = 'tour_guide';

    // Real Estate & Construction
    case REAL_ESTATE_AGENT = 'real_estate_agent';
    case REAL_ESTATE_BROKER = 'real_estate_broker';
    case PROPERTY_MANAGER = 'property_manager';
    case ARCHITECT = 'architect';
    case CONSTRUCTION_MANAGER = 'construction_manager';
    case PROJECT_COORDINATOR = 'project_coordinator';
    case SITE_ENGINEER = 'site_engineer';

    // Retail & Sales
    case RETAIL_MANAGER = 'retail_manager';
    case STORE_SUPERVISOR = 'store_supervisor';
    case SALES_ASSOCIATE = 'sales_associate';
    case MERCHANDISER = 'merchandiser';
    case BUYER = 'buyer';
    case VISUAL_MERCHANDISER = 'visual_merchandiser';

    // Manufacturing & Production
    case PRODUCTION_MANAGER = 'production_manager';
    case QUALITY_CONTROL_INSPECTOR = 'quality_control_inspector';
    case MANUFACTURING_ENGINEER = 'manufacturing_engineer';
    case MAINTENANCE_TECHNICIAN = 'maintenance_technician';
    case OPERATOR = 'operator';

    // Transportation & Logistics
    case PILOT = 'pilot';
    case FLIGHT_ATTENDANT = 'flight_attendant';
    case TRUCK_DRIVER = 'truck_driver';
    case DELIVERY_DRIVER = 'delivery_driver';
    case SHIP_CAPTAIN = 'ship_captain';
    case MARINE_ENGINEER = 'marine_engineer';

    // Government & Public Service
    case GOVERNMENT_OFFICIAL = 'government_official';
    case POLICY_ANALYST = 'policy_analyst';
    case PUBLIC_ADMINISTRATOR = 'public_administrator';
    case DIPLOMAT = 'diplomat';
    case POLICE_OFFICER = 'police_officer';
    case FIREFIGHTER = 'firefighter';
    case EMERGENCY_MEDICAL_TECHNICIAN = 'emergency_medical_technician';

    // Arts & Entertainment
    case ARTIST = 'artist';
    case MUSICIAN = 'musician';
    case ACTOR = 'actor';
    case DANCER = 'dancer';
    case COMEDIAN = 'comedian';
    case ANIMATOR = 'animator';
    case GAME_DESIGNER = 'game_designer';
    case SOUND_ENGINEER = 'sound_engineer';
    case DIGITAL_ARTIST = 'digital_artist';
    case CONCEPT_ARTIST = 'concept_artist';
    case PATTERN_DESIGNER = 'pattern_designer';
    case TEXTILE_DESIGNER = 'textile_designer';
    case SURFACE_DESIGNER = 'surface_designer';
    case COLOR_SPECIALIST = 'color_specialist';
    case TYPOGRAPHY_DESIGNER = 'typography_designer';

    // Agriculture & Environment
    case AGRICULTURAL_ENGINEER = 'agricultural_engineer';
    case ENVIRONMENTAL_SCIENTIST = 'environmental_scientist';
    case CONSERVATIONIST = 'conservationist';
    case VETERINARIAN = 'veterinarian';
    case ANIMAL_TRAINER = 'animal_trainer';

    // Other Professional Services
    case CONSULTANT = 'consultant';
    case FREELANCER = 'freelancer';
    case ENTREPRENEUR = 'entrepreneur';
    case INVESTOR = 'investor';
    case INSURANCE_AGENT = 'insurance_agent';
    case BANK_TELLER = 'bank_teller';
    case FINANCIAL_PLANNER = 'financial_planner';
    case SOCIAL_WORKER = 'social_worker';
    case COUNSELOR = 'counselor';
    case THERAPIST = 'therapist';

    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', array_column(self::cases(), 'value'));
    }

    public static function getAllValues(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function getLabel(): string
    {
        return match($this) {
            // Information Technology & Software Development
            self::SOFTWARE_ENGINEER => 'Software Engineer',
            self::WEB_DEVELOPER => 'Web Developer',
            self::MOBILE_DEVELOPER => 'Mobile Developer',
            self::FULL_STACK_DEVELOPER => 'Full Stack Developer',
            self::FRONTEND_DEVELOPER => 'Frontend Developer',
            self::BACKEND_DEVELOPER => 'Backend Developer',
            self::DEVOPS_ENGINEER => 'DevOps Engineer',
            self::DATA_SCIENTIST => 'Data Scientist',
            self::DATA_ANALYST => 'Data Analyst',
            self::MACHINE_LEARNING_ENGINEER => 'Machine Learning Engineer',
            self::AI_ENGINEER => 'AI Engineer',
            self::CYBERSECURITY_ANALYST => 'Cybersecurity Analyst',
            self::NETWORK_ADMINISTRATOR => 'Network Administrator',
            self::SYSTEM_ADMINISTRATOR => 'System Administrator',
            self::DATABASE_ADMINISTRATOR => 'Database Administrator',
            self::QA_ENGINEER => 'QA Engineer',
            self::TESTING_ENGINEER => 'Testing Engineer',
            self::TECHNICAL_ARCHITECT => 'Technical Architect',
            self::SOLUTIONS_ARCHITECT => 'Solutions Architect',
            self::CLOUD_ARCHITECT => 'Cloud Architect',

            // Business & Management
            self::BUSINESS_ANALYST => 'Business Analyst',
            self::PROJECT_MANAGER => 'Project Manager',
            self::PRODUCT_MANAGER => 'Product Manager',
            self::PROGRAM_MANAGER => 'Program Manager',
            self::SCRUM_MASTER => 'Scrum Master',
            self::BUSINESS_DEVELOPMENT_MANAGER => 'Business Development Manager',
            self::OPERATIONS_MANAGER => 'Operations Manager',
            self::GENERAL_MANAGER => 'General Manager',
            self::CHIEF_EXECUTIVE_OFFICER => 'Chief Executive Officer',
            self::CHIEF_TECHNOLOGY_OFFICER => 'Chief Technology Officer',
            self::CHIEF_OPERATING_OFFICER => 'Chief Operating Officer',
            self::CHIEF_MARKETING_OFFICER => 'Chief Marketing Officer',
            self::CHIEF_FINANCIAL_OFFICER => 'Chief Financial Officer',

            // Sales & Marketing
            self::SALES_REPRESENTATIVE => 'Sales Representative',
            self::SALES_MANAGER => 'Sales Manager',
            self::ACCOUNT_MANAGER => 'Account Manager',
            self::BUSINESS_DEVELOPMENT_REPRESENTATIVE => 'Business Development Representative',
            self::MARKETING_SPECIALIST => 'Marketing Specialist',
            self::DIGITAL_MARKETING_SPECIALIST => 'Digital Marketing Specialist',
            self::SOCIAL_MEDIA_MANAGER => 'Social Media Manager',
            self::CONTENT_MARKETER => 'Content Marketer',
            self::BRAND_MANAGER => 'Brand Manager',
            self::MARKETING_MANAGER => 'Marketing Manager',
            self::SEO_SPECIALIST => 'SEO Specialist',
            self::PPC_SPECIALIST => 'PPC Specialist',

            // Finance & Accounting
            self::ACCOUNTANT => 'Accountant',
            self::FINANCIAL_ANALYST => 'Financial Analyst',
            self::FINANCIAL_ADVISOR => 'Financial Advisor',
            self::INVESTMENT_BANKER => 'Investment Banker',
            self::RISK_ANALYST => 'Risk Analyst',
            self::AUDITOR => 'Auditor',
            self::TAX_ADVISOR => 'Tax Advisor',
            self::TREASURY_ANALYST => 'Treasury Analyst',
            self::BUDGET_ANALYST => 'Budget Analyst',
            self::CREDIT_ANALYST => 'Credit Analyst',
            self::FINANCE_MANAGER => 'Finance Manager',
            self::CONTROLLER => 'Controller',

            // Human Resources
            self::HR_SPECIALIST => 'HR Specialist',
            self::HR_MANAGER => 'HR Manager',
            self::RECRUITER => 'Recruiter',
            self::TALENT_ACQUISITION_SPECIALIST => 'Talent Acquisition Specialist',
            self::COMPENSATION_ANALYST => 'Compensation Analyst',
            self::TRAINING_SPECIALIST => 'Training Specialist',
            self::ORGANIZATIONAL_DEVELOPMENT_SPECIALIST => 'Organizational Development Specialist',

            // Healthcare & Medical
            self::DOCTOR => 'Doctor',
            self::NURSE => 'Nurse',
            self::PHARMACIST => 'Pharmacist',
            self::DENTIST => 'Dentist',
            self::PHYSIOTHERAPIST => 'Physiotherapist',
            self::PSYCHOLOGIST => 'Psychologist',
            self::MEDICAL_TECHNICIAN => 'Medical Technician',
            self::RADIOLOGIST => 'Radiologist',
            self::SURGEON => 'Surgeon',
            self::PEDIATRICIAN => 'Pediatrician',
            self::CARDIOLOGIST => 'Cardiologist',
            self::NEUROLOGIST => 'Neurologist',
            self::DERMATOLOGIST => 'Dermatologist',

            // Engineering
            self::CIVIL_ENGINEER => 'Civil Engineer',
            self::MECHANICAL_ENGINEER => 'Mechanical Engineer',
            self::ELECTRICAL_ENGINEER => 'Electrical Engineer',
            self::CHEMICAL_ENGINEER => 'Chemical Engineer',
            self::AEROSPACE_ENGINEER => 'Aerospace Engineer',
            self::BIOMEDICAL_ENGINEER => 'Biomedical Engineer',
            self::ENVIRONMENTAL_ENGINEER => 'Environmental Engineer',
            self::INDUSTRIAL_ENGINEER => 'Industrial Engineer',
            self::PETROLEUM_ENGINEER => 'Petroleum Engineer',
            self::NUCLEAR_ENGINEER => 'Nuclear Engineer',

            // Education & Training
            self::TEACHER => 'Teacher',
            self::PROFESSOR => 'Professor',
            self::PRINCIPAL => 'Principal',
            self::EDUCATION_COORDINATOR => 'Education Coordinator',
            self::CURRICULUM_DEVELOPER => 'Curriculum Developer',
            self::TRAINER => 'Trainer',
            self::INSTRUCTOR => 'Instructor',
            self::TUTOR => 'Tutor',
            self::LIBRARIAN => 'Librarian',
            self::RESEARCHER => 'Researcher',

            // Legal & Compliance
            self::LAWYER => 'Lawyer',
            self::PARALEGAL => 'Paralegal',
            self::JUDGE => 'Judge',
            self::PROSECUTOR => 'Prosecutor',
            self::LEGAL_ADVISOR => 'Legal Advisor',
            self::COMPLIANCE_OFFICER => 'Compliance Officer',
            self::CONTRACT_MANAGER => 'Contract Manager',

            // Media & Communications
            self::JOURNALIST => 'Journalist',
            self::EDITOR => 'Editor',
            self::WRITER => 'Writer',
            self::COPYWRITER => 'Copywriter',
            self::GRAPHIC_DESIGNER => 'Graphic Designer',
            self::UI_UX_DESIGNER => 'UI/UX Designer',
            self::WEB_DESIGNER => 'Web Designer',
            self::VIDEO_EDITOR => 'Video Editor',
            self::PHOTOGRAPHER => 'Photographer',
            self::PRODUCER => 'Producer',
            self::DIRECTOR => 'Director',
            self::VISUAL_DESIGNER => 'Visual Designer',
            self::DATA_VISUALIZATION_SPECIALIST => 'Data Visualization Specialist',
            self::BRAND_DESIGNER => 'Brand Designer',
            self::CREATIVE_DIRECTOR => 'Creative Director',
            self::MOTION_GRAPHICS_DESIGNER => 'Motion Graphics Designer',
            self::PRINT_DESIGNER => 'Print Designer',
            self::PACKAGING_DESIGNER => 'Packaging Designer',
            self::ILLUSTRATOR => 'Illustrator',
            self::INFOGRAPHICS_DESIGNER => 'Infographics Designer',

            // Customer Service & Support
            self::CUSTOMER_SERVICE_REPRESENTATIVE => 'Customer Service Representative',
            self::CUSTOMER_SUCCESS_MANAGER => 'Customer Success Manager',
            self::TECHNICAL_SUPPORT_SPECIALIST => 'Technical Support Specialist',
            self::HELP_DESK_ANALYST => 'Help Desk Analyst',
            self::CALL_CENTER_AGENT => 'Call Center Agent',

            // Supply Chain & Logistics
            self::LOGISTICS_COORDINATOR => 'Logistics Coordinator',
            self::SUPPLY_CHAIN_MANAGER => 'Supply Chain Manager',
            self::PROCUREMENT_SPECIALIST => 'Procurement Specialist',
            self::INVENTORY_MANAGER => 'Inventory Manager',
            self::WAREHOUSE_MANAGER => 'Warehouse Manager',
            self::PURCHASING_MANAGER => 'Purchasing Manager',

            // Hospitality & Tourism
            self::HOTEL_MANAGER => 'Hotel Manager',
            self::RESTAURANT_MANAGER => 'Restaurant Manager',
            self::CHEF => 'Chef',
            self::EVENT_COORDINATOR => 'Event Coordinator',
            self::TRAVEL_AGENT => 'Travel Agent',
            self::TOUR_GUIDE => 'Tour Guide',

            // Real Estate & Construction
            self::REAL_ESTATE_AGENT => 'Real Estate Agent',
            self::REAL_ESTATE_BROKER => 'Real Estate Broker',
            self::PROPERTY_MANAGER => 'Property Manager',
            self::ARCHITECT => 'Architect',
            self::CONSTRUCTION_MANAGER => 'Construction Manager',
            self::PROJECT_COORDINATOR => 'Project Coordinator',
            self::SITE_ENGINEER => 'Site Engineer',

            // Retail & Sales
            self::RETAIL_MANAGER => 'Retail Manager',
            self::STORE_SUPERVISOR => 'Store Supervisor',
            self::SALES_ASSOCIATE => 'Sales Associate',
            self::MERCHANDISER => 'Merchandiser',
            self::BUYER => 'Buyer',
            self::VISUAL_MERCHANDISER => 'Visual Merchandiser',

            // Manufacturing & Production
            self::PRODUCTION_MANAGER => 'Production Manager',
            self::QUALITY_CONTROL_INSPECTOR => 'Quality Control Inspector',
            self::MANUFACTURING_ENGINEER => 'Manufacturing Engineer',
            self::MAINTENANCE_TECHNICIAN => 'Maintenance Technician',
            self::OPERATOR => 'Operator',

            // Transportation & Logistics
            self::PILOT => 'Pilot',
            self::FLIGHT_ATTENDANT => 'Flight Attendant',
            self::TRUCK_DRIVER => 'Truck Driver',
            self::DELIVERY_DRIVER => 'Delivery Driver',
            self::SHIP_CAPTAIN => 'Ship Captain',
            self::MARINE_ENGINEER => 'Marine Engineer',

            // Government & Public Service
            self::GOVERNMENT_OFFICIAL => 'Government Official',
            self::POLICY_ANALYST => 'Policy Analyst',
            self::PUBLIC_ADMINISTRATOR => 'Public Administrator',
            self::DIPLOMAT => 'Diplomat',
            self::POLICE_OFFICER => 'Police Officer',
            self::FIREFIGHTER => 'Firefighter',
            self::EMERGENCY_MEDICAL_TECHNICIAN => 'Emergency Medical Technician',

            // Arts & Entertainment
            self::ARTIST => 'Artist',
            self::MUSICIAN => 'Musician',
            self::ACTOR => 'Actor',
            self::DANCER => 'Dancer',
            self::COMEDIAN => 'Comedian',
            self::ANIMATOR => 'Animator',
            self::GAME_DESIGNER => 'Game Designer',
            self::SOUND_ENGINEER => 'Sound Engineer',
            self::DIGITAL_ARTIST => 'Digital Artist',
            self::CONCEPT_ARTIST => 'Concept Artist',
            self::PATTERN_DESIGNER => 'Pattern Designer',
            self::TEXTILE_DESIGNER => 'Textile Designer',
            self::SURFACE_DESIGNER => 'Surface Designer',
            self::COLOR_SPECIALIST => 'Color Specialist',
            self::TYPOGRAPHY_DESIGNER => 'Typography Designer',

            // Agriculture & Environment
            self::AGRICULTURAL_ENGINEER => 'Agricultural Engineer',
            self::ENVIRONMENTAL_SCIENTIST => 'Environmental Scientist',
            self::CONSERVATIONIST => 'Conservationist',
            self::VETERINARIAN => 'Veterinarian',
            self::ANIMAL_TRAINER => 'Animal Trainer',

            // Other Professional Services
            self::CONSULTANT => 'Consultant',
            self::FREELANCER => 'Freelancer',
            self::ENTREPRENEUR => 'Entrepreneur',
            self::INVESTOR => 'Investor',
            self::INSURANCE_AGENT => 'Insurance Agent',
            self::BANK_TELLER => 'Bank Teller',
            self::FINANCIAL_PLANNER => 'Financial Planner',
            self::SOCIAL_WORKER => 'Social Worker',
            self::COUNSELOR => 'Counselor',
            self::THERAPIST => 'Therapist',
        };
    }

    public static function getOptions(): array
    {
        return array_map(function (self $profession) {
            return [
                'value' => $profession->value,
                'label' => $profession->getLabel()
            ];
        }, self::cases());
    }
}
