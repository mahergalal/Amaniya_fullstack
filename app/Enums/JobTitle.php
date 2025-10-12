<?php

namespace App\Enums;

enum JobTitle: string
{
    // Information Technology & Software Development
    case SOFTWARE_ENGINEER = 'software_engineer';
    case SENIOR_SOFTWARE_ENGINEER = 'senior_software_engineer';
    case LEAD_SOFTWARE_ENGINEER = 'lead_software_engineer';
    case PRINCIPAL_SOFTWARE_ENGINEER = 'principal_software_engineer';
    case SOFTWARE_ARCHITECT = 'software_architect';
    case FULL_STACK_DEVELOPER = 'full_stack_developer';
    case FRONTEND_DEVELOPER = 'frontend_developer';
    case BACKEND_DEVELOPER = 'backend_developer';
    case MOBILE_DEVELOPER = 'mobile_developer';
    case IOS_DEVELOPER = 'ios_developer';
    case ANDROID_DEVELOPER = 'android_developer';
    case REACT_DEVELOPER = 'react_developer';
    case ANGULAR_DEVELOPER = 'angular_developer';
    case VUE_DEVELOPER = 'vue_developer';
    case NODE_DEVELOPER = 'node_developer';
    case PYTHON_DEVELOPER = 'python_developer';
    case JAVA_DEVELOPER = 'java_developer';
    case PHP_DEVELOPER = 'php_developer';
    case DOTNET_DEVELOPER = 'dotnet_developer';
    case RUBY_DEVELOPER = 'ruby_developer';
    case GO_DEVELOPER = 'go_developer';
    case RUST_DEVELOPER = 'rust_developer';

    // DevOps & Cloud
    case DEVOPS_ENGINEER = 'devops_engineer';
    case SENIOR_DEVOPS_ENGINEER = 'senior_devops_engineer';
    case CLOUD_ENGINEER = 'cloud_engineer';
    case AWS_ENGINEER = 'aws_engineer';
    case AZURE_ENGINEER = 'azure_engineer';
    case GCP_ENGINEER = 'gcp_engineer';
    case KUBERNETES_ENGINEER = 'kubernetes_engineer';
    case DOCKER_ENGINEER = 'docker_engineer';
    case INFRASTRUCTURE_ENGINEER = 'infrastructure_engineer';
    case SITE_RELIABILITY_ENGINEER = 'site_reliability_engineer';
    case PLATFORM_ENGINEER = 'platform_engineer';

    // Data & AI
    case DATA_SCIENTIST = 'data_scientist';
    case SENIOR_DATA_SCIENTIST = 'senior_data_scientist';
    case LEAD_DATA_SCIENTIST = 'lead_data_scientist';
    case DATA_ANALYST = 'data_analyst';
    case SENIOR_DATA_ANALYST = 'senior_data_analyst';
    case MACHINE_LEARNING_ENGINEER = 'machine_learning_engineer';
    case AI_ENGINEER = 'ai_engineer';
    case ML_ENGINEER = 'ml_engineer';
    case DATA_ENGINEER = 'data_engineer';
    case BIG_DATA_ENGINEER = 'big_data_engineer';
    case BI_ANALYST = 'bi_analyst';
    case DATA_ARCHITECT = 'data_architect';

    // Quality Assurance & Testing
    case QA_ENGINEER = 'qa_engineer';
    case SENIOR_QA_ENGINEER = 'senior_qa_engineer';
    case TEST_AUTOMATION_ENGINEER = 'test_automation_engineer';
    case PERFORMANCE_ENGINEER = 'performance_engineer';
    case SECURITY_ENGINEER = 'security_engineer';
    case PENETRATION_TESTER = 'penetration_tester';
    case CYBERSECURITY_ANALYST = 'cybersecurity_analyst';

    // System Administration
    case SYSTEM_ADMINISTRATOR = 'system_administrator';
    case SENIOR_SYSTEM_ADMINISTRATOR = 'senior_system_administrator';
    case NETWORK_ADMINISTRATOR = 'network_administrator';
    case DATABASE_ADMINISTRATOR = 'database_administrator';
    case LINUX_ADMINISTRATOR = 'linux_administrator';
    case WINDOWS_ADMINISTRATOR = 'windows_administrator';

    // Product & Project Management
    case PRODUCT_MANAGER = 'product_manager';
    case SENIOR_PRODUCT_MANAGER = 'senior_product_manager';
    case LEAD_PRODUCT_MANAGER = 'lead_product_manager';
    case PRODUCT_OWNER = 'product_owner';
    case PROJECT_MANAGER = 'project_manager';
    case SENIOR_PROJECT_MANAGER = 'senior_project_manager';
    case PROGRAM_MANAGER = 'program_manager';
    case SCRUM_MASTER = 'scrum_master';
    case AGILE_COACH = 'agile_coach';
    case TECHNICAL_PRODUCT_MANAGER = 'technical_product_manager';

    // Business Analysis & Strategy
    case BUSINESS_ANALYST = 'business_analyst';
    case SENIOR_BUSINESS_ANALYST = 'senior_business_analyst';
    case TECHNICAL_BUSINESS_ANALYST = 'technical_business_analyst';
    case SOLUTIONS_ARCHITECT = 'solutions_architect';
    case ENTERPRISE_ARCHITECT = 'enterprise_architect';
    case STRATEGY_CONSULTANT = 'strategy_consultant';

    // Sales & Marketing
    case SALES_MANAGER = 'sales_manager';
    case SENIOR_SALES_MANAGER = 'senior_sales_manager';
    case SALES_DIRECTOR = 'sales_director';
    case ACCOUNT_MANAGER = 'account_manager';
    case BUSINESS_DEVELOPMENT_MANAGER = 'business_development_manager';
    case SALES_REPRESENTATIVE = 'sales_representative';
    case KEY_ACCOUNT_MANAGER = 'key_account_manager';
    case CHANNEL_MANAGER = 'channel_manager';
    case MARKETING_MANAGER = 'marketing_manager';
    case DIGITAL_MARKETING_MANAGER = 'digital_marketing_manager';
    case CONTENT_MARKETING_MANAGER = 'content_marketing_manager';
    case BRAND_MANAGER = 'brand_manager';
    case SEO_SPECIALIST = 'seo_specialist';
    case PPC_SPECIALIST = 'ppc_specialist';

    // Finance & Accounting
    case FINANCIAL_ANALYST = 'financial_analyst';
    case SENIOR_FINANCIAL_ANALYST = 'senior_financial_analyst';
    case FINANCE_MANAGER = 'finance_manager';
    case SENIOR_FINANCE_MANAGER = 'senior_finance_manager';
    case CFO = 'cfo';
    case ACCOUNTANT = 'accountant';
    case SENIOR_ACCOUNTANT = 'senior_accountant';
    case TAX_SPECIALIST = 'tax_specialist';
    case AUDITOR = 'auditor';
    case SENIOR_AUDITOR = 'senior_auditor';
    case TREASURY_ANALYST = 'treasury_analyst';
    case INVESTMENT_ANALYST = 'investment_analyst';

    // Human Resources
    case HR_MANAGER = 'hr_manager';
    case SENIOR_HR_MANAGER = 'senior_hr_manager';
    case HR_DIRECTOR = 'hr_director';
    case HR_SPECIALIST = 'hr_specialist';
    case RECRUITER = 'recruiter';
    case SENIOR_RECRUITER = 'senior_recruiter';
    case TALENT_ACQUISITION_SPECIALIST = 'talent_acquisition_specialist';
    case COMPENSATION_SPECIALIST = 'compensation_specialist';
    case LEARNING_AND_DEVELOPMENT_SPECIALIST = 'learning_and_development_specialist';

    // Operations & Management
    case OPERATIONS_MANAGER = 'operations_manager';
    case SENIOR_OPERATIONS_MANAGER = 'senior_operations_manager';
    case OPERATIONS_DIRECTOR = 'operations_director';
    case GENERAL_MANAGER = 'general_manager';
    case CEO = 'ceo';
    case COO = 'coo';
    case CTO = 'cto';
    case CMO = 'cmo';
    case VP_ENGINEERING = 'vp_engineering';
    case VP_SALES = 'vp_sales';
    case VP_MARKETING = 'vp_marketing';

    // Engineering
    case CIVIL_ENGINEER = 'civil_engineer';
    case SENIOR_CIVIL_ENGINEER = 'senior_civil_engineer';
    case MECHANICAL_ENGINEER = 'mechanical_engineer';
    case SENIOR_MECHANICAL_ENGINEER = 'senior_mechanical_engineer';
    case ELECTRICAL_ENGINEER = 'electrical_engineer';
    case SENIOR_ELECTRICAL_ENGINEER = 'senior_electrical_engineer';
    case CHEMICAL_ENGINEER = 'chemical_engineer';
    case SENIOR_CHEMICAL_ENGINEER = 'senior_chemical_engineer';
    case AEROSPACE_ENGINEER = 'aerospace_engineer';
    case BIOMEDICAL_ENGINEER = 'biomedical_engineer';
    case ENVIRONMENTAL_ENGINEER = 'environmental_engineer';
    case INDUSTRIAL_ENGINEER = 'industrial_engineer';
    case PETROLEUM_ENGINEER = 'petroleum_engineer';

    // Healthcare & Medical
    case DOCTOR = 'doctor';
    case NURSE = 'nurse';
    case SENIOR_NURSE = 'senior_nurse';
    case NURSE_MANAGER = 'nurse_manager';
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

    // Education & Training
    case TEACHER = 'teacher';
    case SENIOR_TEACHER = 'senior_teacher';
    case HEAD_TEACHER = 'head_teacher';
    case PROFESSOR = 'professor';
    case ASSOCIATE_PROFESSOR = 'associate_professor';
    case ASSISTANT_PROFESSOR = 'assistant_professor';
    case PRINCIPAL = 'principal';
    case VICE_PRINCIPAL = 'vice_principal';
    case EDUCATION_COORDINATOR = 'education_coordinator';
    case CURRICULUM_DEVELOPER = 'curriculum_developer';
    case TRAINER = 'trainer';
    case SENIOR_TRAINER = 'senior_trainer';
    case INSTRUCTOR = 'instructor';

    // Legal & Compliance
    case LAWYER = 'lawyer';
    case SENIOR_LAWYER = 'senior_lawyer';
    case PARTNER = 'partner';
    case PARALEGAL = 'paralegal';
    case JUDGE = 'judge';
    case PROSECUTOR = 'prosecutor';
    case LEGAL_ADVISOR = 'legal_advisor';
    case COMPLIANCE_OFFICER = 'compliance_officer';
    case COMPLIANCE_MANAGER = 'compliance_manager';

    // Design & Creative
    case GRAPHIC_DESIGNER = 'graphic_designer';
    case SENIOR_GRAPHIC_DESIGNER = 'senior_graphic_designer';
    case UI_UX_DESIGNER = 'ui_ux_designer';
    case SENIOR_UI_UX_DESIGNER = 'senior_ui_ux_designer';
    case WEB_DESIGNER = 'web_designer';
    case VISUAL_DESIGNER = 'visual_designer';
    case CREATIVE_DIRECTOR = 'creative_director';
    case ART_DIRECTOR = 'art_director';
    case BRAND_DESIGNER = 'brand_designer';
    case MOTION_GRAPHICS_DESIGNER = 'motion_graphics_designer';
    case ILLUSTRATOR = 'illustrator';

    // Customer Service & Support
    case CUSTOMER_SERVICE_MANAGER = 'customer_service_manager';
    case CUSTOMER_SERVICE_REPRESENTATIVE = 'customer_service_representative';
    case SENIOR_CUSTOMER_SERVICE_REPRESENTATIVE = 'senior_customer_service_representative';
    case CUSTOMER_SUCCESS_MANAGER = 'customer_success_manager';
    case TECHNICAL_SUPPORT_SPECIALIST = 'technical_support_specialist';
    case SENIOR_TECHNICAL_SUPPORT_SPECIALIST = 'senior_technical_support_specialist';
    case HELP_DESK_ANALYST = 'help_desk_analyst';

    // Supply Chain & Logistics
    case LOGISTICS_MANAGER = 'logistics_manager';
    case SENIOR_LOGISTICS_MANAGER = 'senior_logistics_manager';
    case SUPPLY_CHAIN_MANAGER = 'supply_chain_manager';
    case PROCUREMENT_MANAGER = 'procurement_manager';
    case INVENTORY_MANAGER = 'inventory_manager';
    case WAREHOUSE_MANAGER = 'warehouse_manager';
    case PURCHASING_MANAGER = 'purchasing_manager';

    // Hospitality & Tourism
    case HOTEL_MANAGER = 'hotel_manager';
    case RESTAURANT_MANAGER = 'restaurant_manager';
    case SENIOR_RESTAURANT_MANAGER = 'senior_restaurant_manager';
    case CHEF = 'chef';
    case SOUS_CHEF = 'sous_chef';
    case EVENT_COORDINATOR = 'event_coordinator';
    case TRAVEL_AGENT = 'travel_agent';
    case TOUR_GUIDE = 'tour_guide';

    // Real Estate & Construction
    case REAL_ESTATE_AGENT = 'real_estate_agent';
    case REAL_ESTATE_BROKER = 'real_estate_broker';
    case PROPERTY_MANAGER = 'property_manager';
    case ARCHITECT = 'architect';
    case SENIOR_ARCHITECT = 'senior_architect';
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
    case SENIOR_PRODUCTION_MANAGER = 'senior_production_manager';
    case QUALITY_CONTROL_MANAGER = 'quality_control_manager';
    case MANUFACTURING_ENGINEER = 'manufacturing_engineer';
    case MAINTENANCE_MANAGER = 'maintenance_manager';
    case PLANT_MANAGER = 'plant_manager';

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

    // Other Professional Services
    case CONSULTANT = 'consultant';
    case SENIOR_CONSULTANT = 'senior_consultant';
    case MANAGING_CONSULTANT = 'managing_consultant';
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
            self::SENIOR_SOFTWARE_ENGINEER => 'Senior Software Engineer',
            self::LEAD_SOFTWARE_ENGINEER => 'Lead Software Engineer',
            self::PRINCIPAL_SOFTWARE_ENGINEER => 'Principal Software Engineer',
            self::SOFTWARE_ARCHITECT => 'Software Architect',
            self::FULL_STACK_DEVELOPER => 'Full Stack Developer',
            self::FRONTEND_DEVELOPER => 'Frontend Developer',
            self::BACKEND_DEVELOPER => 'Backend Developer',
            self::MOBILE_DEVELOPER => 'Mobile Developer',
            self::IOS_DEVELOPER => 'iOS Developer',
            self::ANDROID_DEVELOPER => 'Android Developer',
            self::REACT_DEVELOPER => 'React Developer',
            self::ANGULAR_DEVELOPER => 'Angular Developer',
            self::VUE_DEVELOPER => 'Vue Developer',
            self::NODE_DEVELOPER => 'Node Developer',
            self::PYTHON_DEVELOPER => 'Python Developer',
            self::JAVA_DEVELOPER => 'Java Developer',
            self::PHP_DEVELOPER => 'PHP Developer',
            self::DOTNET_DEVELOPER => '.NET Developer',
            self::RUBY_DEVELOPER => 'Ruby Developer',
            self::GO_DEVELOPER => 'Go Developer',
            self::RUST_DEVELOPER => 'Rust Developer',

            // DevOps & Cloud
            self::DEVOPS_ENGINEER => 'DevOps Engineer',
            self::SENIOR_DEVOPS_ENGINEER => 'Senior DevOps Engineer',
            self::CLOUD_ENGINEER => 'Cloud Engineer',
            self::AWS_ENGINEER => 'AWS Engineer',
            self::AZURE_ENGINEER => 'Azure Engineer',
            self::GCP_ENGINEER => 'GCP Engineer',
            self::KUBERNETES_ENGINEER => 'Kubernetes Engineer',
            self::DOCKER_ENGINEER => 'Docker Engineer',
            self::INFRASTRUCTURE_ENGINEER => 'Infrastructure Engineer',
            self::SITE_RELIABILITY_ENGINEER => 'Site Reliability Engineer',
            self::PLATFORM_ENGINEER => 'Platform Engineer',

            // Data & AI
            self::DATA_SCIENTIST => 'Data Scientist',
            self::SENIOR_DATA_SCIENTIST => 'Senior Data Scientist',
            self::LEAD_DATA_SCIENTIST => 'Lead Data Scientist',
            self::DATA_ANALYST => 'Data Analyst',
            self::SENIOR_DATA_ANALYST => 'Senior Data Analyst',
            self::MACHINE_LEARNING_ENGINEER => 'Machine Learning Engineer',
            self::AI_ENGINEER => 'AI Engineer',
            self::ML_ENGINEER => 'ML Engineer',
            self::DATA_ENGINEER => 'Data Engineer',
            self::BIG_DATA_ENGINEER => 'Big Data Engineer',
            self::BI_ANALYST => 'BI Analyst',
            self::DATA_ARCHITECT => 'Data Architect',

            // Quality Assurance & Testing
            self::QA_ENGINEER => 'QA Engineer',
            self::SENIOR_QA_ENGINEER => 'Senior QA Engineer',
            self::TEST_AUTOMATION_ENGINEER => 'Test Automation Engineer',
            self::PERFORMANCE_ENGINEER => 'Performance Engineer',
            self::SECURITY_ENGINEER => 'Security Engineer',
            self::PENETRATION_TESTER => 'Penetration Tester',
            self::CYBERSECURITY_ANALYST => 'Cybersecurity Analyst',

            // System Administration
            self::SYSTEM_ADMINISTRATOR => 'System Administrator',
            self::SENIOR_SYSTEM_ADMINISTRATOR => 'Senior System Administrator',
            self::NETWORK_ADMINISTRATOR => 'Network Administrator',
            self::DATABASE_ADMINISTRATOR => 'Database Administrator',
            self::LINUX_ADMINISTRATOR => 'Linux Administrator',
            self::WINDOWS_ADMINISTRATOR => 'Windows Administrator',

            // Product & Project Management
            self::PRODUCT_MANAGER => 'Product Manager',
            self::SENIOR_PRODUCT_MANAGER => 'Senior Product Manager',
            self::LEAD_PRODUCT_MANAGER => 'Lead Product Manager',
            self::PRODUCT_OWNER => 'Product Owner',
            self::PROJECT_MANAGER => 'Project Manager',
            self::SENIOR_PROJECT_MANAGER => 'Senior Project Manager',
            self::PROGRAM_MANAGER => 'Program Manager',
            self::SCRUM_MASTER => 'Scrum Master',
            self::AGILE_COACH => 'Agile Coach',
            self::TECHNICAL_PRODUCT_MANAGER => 'Technical Product Manager',

            // Business Analysis & Strategy
            self::BUSINESS_ANALYST => 'Business Analyst',
            self::SENIOR_BUSINESS_ANALYST => 'Senior Business Analyst',
            self::TECHNICAL_BUSINESS_ANALYST => 'Technical Business Analyst',
            self::SOLUTIONS_ARCHITECT => 'Solutions Architect',
            self::ENTERPRISE_ARCHITECT => 'Enterprise Architect',
            self::STRATEGY_CONSULTANT => 'Strategy Consultant',

            // Sales & Marketing
            self::SALES_MANAGER => 'Sales Manager',
            self::SENIOR_SALES_MANAGER => 'Senior Sales Manager',
            self::SALES_DIRECTOR => 'Sales Director',
            self::ACCOUNT_MANAGER => 'Account Manager',
            self::BUSINESS_DEVELOPMENT_MANAGER => 'Business Development Manager',
            self::SALES_REPRESENTATIVE => 'Sales Representative',
            self::KEY_ACCOUNT_MANAGER => 'Key Account Manager',
            self::CHANNEL_MANAGER => 'Channel Manager',
            self::MARKETING_MANAGER => 'Marketing Manager',
            self::DIGITAL_MARKETING_MANAGER => 'Digital Marketing Manager',
            self::CONTENT_MARKETING_MANAGER => 'Content Marketing Manager',
            self::BRAND_MANAGER => 'Brand Manager',
            self::SEO_SPECIALIST => 'SEO Specialist',
            self::PPC_SPECIALIST => 'PPC Specialist',

            // Finance & Accounting
            self::FINANCIAL_ANALYST => 'Financial Analyst',
            self::SENIOR_FINANCIAL_ANALYST => 'Senior Financial Analyst',
            self::FINANCE_MANAGER => 'Finance Manager',
            self::SENIOR_FINANCE_MANAGER => 'Senior Finance Manager',
            self::CFO => 'CFO',
            self::ACCOUNTANT => 'Accountant',
            self::SENIOR_ACCOUNTANT => 'Senior Accountant',
            self::TAX_SPECIALIST => 'Tax Specialist',
            self::AUDITOR => 'Auditor',
            self::SENIOR_AUDITOR => 'Senior Auditor',
            self::TREASURY_ANALYST => 'Treasury Analyst',
            self::INVESTMENT_ANALYST => 'Investment Analyst',

            // Human Resources
            self::HR_MANAGER => 'HR Manager',
            self::SENIOR_HR_MANAGER => 'Senior HR Manager',
            self::HR_DIRECTOR => 'HR Director',
            self::HR_SPECIALIST => 'HR Specialist',
            self::RECRUITER => 'Recruiter',
            self::SENIOR_RECRUITER => 'Senior Recruiter',
            self::TALENT_ACQUISITION_SPECIALIST => 'Talent Acquisition Specialist',
            self::COMPENSATION_SPECIALIST => 'Compensation Specialist',
            self::LEARNING_AND_DEVELOPMENT_SPECIALIST => 'Learning and Development Specialist',

            // Operations & Management
            self::OPERATIONS_MANAGER => 'Operations Manager',
            self::SENIOR_OPERATIONS_MANAGER => 'Senior Operations Manager',
            self::OPERATIONS_DIRECTOR => 'Operations Director',
            self::GENERAL_MANAGER => 'General Manager',
            self::CEO => 'CEO',
            self::COO => 'COO',
            self::CTO => 'CTO',
            self::CMO => 'CMO',
            self::VP_ENGINEERING => 'VP Engineering',
            self::VP_SALES => 'VP Sales',
            self::VP_MARKETING => 'VP Marketing',

            // Engineering
            self::CIVIL_ENGINEER => 'Civil Engineer',
            self::SENIOR_CIVIL_ENGINEER => 'Senior Civil Engineer',
            self::MECHANICAL_ENGINEER => 'Mechanical Engineer',
            self::SENIOR_MECHANICAL_ENGINEER => 'Senior Mechanical Engineer',
            self::ELECTRICAL_ENGINEER => 'Electrical Engineer',
            self::SENIOR_ELECTRICAL_ENGINEER => 'Senior Electrical Engineer',
            self::CHEMICAL_ENGINEER => 'Chemical Engineer',
            self::SENIOR_CHEMICAL_ENGINEER => 'Senior Chemical Engineer',
            self::AEROSPACE_ENGINEER => 'Aerospace Engineer',
            self::BIOMEDICAL_ENGINEER => 'Biomedical Engineer',
            self::ENVIRONMENTAL_ENGINEER => 'Environmental Engineer',
            self::INDUSTRIAL_ENGINEER => 'Industrial Engineer',
            self::PETROLEUM_ENGINEER => 'Petroleum Engineer',

            // Healthcare & Medical
            self::DOCTOR => 'Doctor',
            self::NURSE => 'Nurse',
            self::SENIOR_NURSE => 'Senior Nurse',
            self::NURSE_MANAGER => 'Nurse Manager',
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

            // Education & Training
            self::TEACHER => 'Teacher',
            self::SENIOR_TEACHER => 'Senior Teacher',
            self::HEAD_TEACHER => 'Head Teacher',
            self::PROFESSOR => 'Professor',
            self::ASSOCIATE_PROFESSOR => 'Associate Professor',
            self::ASSISTANT_PROFESSOR => 'Assistant Professor',
            self::PRINCIPAL => 'Principal',
            self::VICE_PRINCIPAL => 'Vice Principal',
            self::EDUCATION_COORDINATOR => 'Education Coordinator',
            self::CURRICULUM_DEVELOPER => 'Curriculum Developer',
            self::TRAINER => 'Trainer',
            self::SENIOR_TRAINER => 'Senior Trainer',
            self::INSTRUCTOR => 'Instructor',

            // Legal & Compliance
            self::LAWYER => 'Lawyer',
            self::SENIOR_LAWYER => 'Senior Lawyer',
            self::PARTNER => 'Partner',
            self::PARALEGAL => 'Paralegal',
            self::JUDGE => 'Judge',
            self::PROSECUTOR => 'Prosecutor',
            self::LEGAL_ADVISOR => 'Legal Advisor',
            self::COMPLIANCE_OFFICER => 'Compliance Officer',
            self::COMPLIANCE_MANAGER => 'Compliance Manager',

            // Design & Creative
            self::GRAPHIC_DESIGNER => 'Graphic Designer',
            self::SENIOR_GRAPHIC_DESIGNER => 'Senior Graphic Designer',
            self::UI_UX_DESIGNER => 'UI/UX Designer',
            self::SENIOR_UI_UX_DESIGNER => 'Senior UI/UX Designer',
            self::WEB_DESIGNER => 'Web Designer',
            self::VISUAL_DESIGNER => 'Visual Designer',
            self::CREATIVE_DIRECTOR => 'Creative Director',
            self::ART_DIRECTOR => 'Art Director',
            self::BRAND_DESIGNER => 'Brand Designer',
            self::MOTION_GRAPHICS_DESIGNER => 'Motion Graphics Designer',
            self::ILLUSTRATOR => 'Illustrator',

            // Customer Service & Support
            self::CUSTOMER_SERVICE_MANAGER => 'Customer Service Manager',
            self::CUSTOMER_SERVICE_REPRESENTATIVE => 'Customer Service Representative',
            self::SENIOR_CUSTOMER_SERVICE_REPRESENTATIVE => 'Senior Customer Service Representative',
            self::CUSTOMER_SUCCESS_MANAGER => 'Customer Success Manager',
            self::TECHNICAL_SUPPORT_SPECIALIST => 'Technical Support Specialist',
            self::SENIOR_TECHNICAL_SUPPORT_SPECIALIST => 'Senior Technical Support Specialist',
            self::HELP_DESK_ANALYST => 'Help Desk Analyst',

            // Supply Chain & Logistics
            self::LOGISTICS_MANAGER => 'Logistics Manager',
            self::SENIOR_LOGISTICS_MANAGER => 'Senior Logistics Manager',
            self::SUPPLY_CHAIN_MANAGER => 'Supply Chain Manager',
            self::PROCUREMENT_MANAGER => 'Procurement Manager',
            self::INVENTORY_MANAGER => 'Inventory Manager',
            self::WAREHOUSE_MANAGER => 'Warehouse Manager',
            self::PURCHASING_MANAGER => 'Purchasing Manager',

            // Hospitality & Tourism
            self::HOTEL_MANAGER => 'Hotel Manager',
            self::RESTAURANT_MANAGER => 'Restaurant Manager',
            self::SENIOR_RESTAURANT_MANAGER => 'Senior Restaurant Manager',
            self::CHEF => 'Chef',
            self::SOUS_CHEF => 'Sous Chef',
            self::EVENT_COORDINATOR => 'Event Coordinator',
            self::TRAVEL_AGENT => 'Travel Agent',
            self::TOUR_GUIDE => 'Tour Guide',

            // Real Estate & Construction
            self::REAL_ESTATE_AGENT => 'Real Estate Agent',
            self::REAL_ESTATE_BROKER => 'Real Estate Broker',
            self::PROPERTY_MANAGER => 'Property Manager',
            self::ARCHITECT => 'Architect',
            self::SENIOR_ARCHITECT => 'Senior Architect',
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
            self::SENIOR_PRODUCTION_MANAGER => 'Senior Production Manager',
            self::QUALITY_CONTROL_MANAGER => 'Quality Control Manager',
            self::MANUFACTURING_ENGINEER => 'Manufacturing Engineer',
            self::MAINTENANCE_MANAGER => 'Maintenance Manager',
            self::PLANT_MANAGER => 'Plant Manager',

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

            // Other Professional Services
            self::CONSULTANT => 'Consultant',
            self::SENIOR_CONSULTANT => 'Senior Consultant',
            self::MANAGING_CONSULTANT => 'Managing Consultant',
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
        return array_map(function (self $jobTitle) {
            return [
                'value' => $jobTitle->value,
                'label' => $jobTitle->getLabel()
            ];
        }, self::cases());
    }
}
