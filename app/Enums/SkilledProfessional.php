<?php

namespace App\Enums;

/**
 * Skilled Professional Enum
 * 
 * Defines skilled professional occupations for job seekers.
 * These are high-skill positions requiring specialized knowledge and training.
 * 
 * @OA\Schema(
 *     schema="SkilledProfessional",
 *     type="string",
 *     description="Skilled professional occupations",
 *     example="government_minister"
 * )
 */
enum SkilledProfessional: string
{
    // Government & Leadership
    case GOVERNMENT_MINISTER = 'government_minister';
    case SENIOR_GOVERNMENT_OFFICIAL = 'senior_government_official';
    case UNDERSECRETARY = 'undersecretary';
    case ASSISTANT_UNDERSECRETARY = 'assistant_undersecretary';
    case CHAIRMAN_OF_THE_BOARD = 'chairman_of_the_board';
    case VICE_CHAIRMAN = 'vice_chairman';
    case CHAIRMAN = 'chairman';
    case CHIEF_EXECUTIVE = 'chief_executive';
    case CHIEF_EXECUTIVE_OFFICER = 'chief_executive_officer';
    case MANAGING_DIRECTOR = 'managing_director';
    case DIRECTOR = 'director';
    case EXECUTIVE_DIRECTOR = 'executive_director';
    case AIRPORT_DIRECTOR = 'airport_director';
    case FINANCE_DIRECTOR = 'finance_director';
    case INDUSTRIAL_AFFAIRS_DIRECTOR = 'industrial_affairs_director';
    case AIR_TRANSPORT_DIRECTOR = 'air_transport_director';
    case ROAD_TRANSPORT_DIRECTOR = 'road_transport_director';
    case SEA_TRANSPORT_DIRECTOR = 'sea_transport_director';
    case RAILWAY_STATION_DIRECTOR = 'railway_station_director';
    case TELECOMMUNICATION_DIRECTOR = 'telecommunication_director';
    case HEALTH_AFFAIRS_DIRECTOR = 'health_affairs_director';
    case VETERINARIAN_HOSPITAL_DIRECTOR = 'veterinarian_hospital_director';
    case ELECTRICITY_DIRECTOR = 'electricity_director';
    case INSTITUTE_DIRECTOR = 'institute_director';
    case INFORMATION_DIRECTOR = 'information_director';
    case HOSPITAL_DIRECTOR = 'hospital_director';
    case EDUCATION_AFFAIRS_DIRECTOR = 'education_affairs_director';
    case NURSERY_DIRECTOR = 'nursery_director';
    case KINDERGARTEN_DIRECTOR = 'kindergarten_director';
    case ADMINISTRATION_DIRECTOR = 'administration_director';
    case CULTURAL_INFORMATION_DIRECTOR = 'cultural_information_director';
    case HISTORIC_MONUMENTS_DIRECTOR = 'historic_monuments_director';
    case SEAPORT_DIRECTOR = 'seaport_director';
    case WATER_AND_SEWAGE_SYSTEM_DIRECTOR = 'water_and_sewage_system_director';
    case SOCIAL_SERVICES_DIRECTOR = 'social_services_director';
    case CENTRAL_SERVICE_DIRECTOR = 'central_service_director';
    case DIPLOMATIC_CORP_DIRECTOR = 'diplomatic_corp_director';
    case MUNICIPAL_DIRECTOR = 'municipal_director';

    // Management Positions
    case FINANCE_MANAGER = 'finance_manager';
    case INTERNAL_AUDITING_MANAGER = 'internal_auditing_manager';
    case ACCOUNTS_MANAGER = 'accounts_manager';
    case HUMAN_RESOURCE_MANAGER = 'human_resource_manager';
    case HUMAN_RESOURCE_COORDINATOR = 'human_resource_coordinator';
    case CUSTOMER_SERVICE_MANAGER = 'customer_service_manager';
    case INDUSTRIAL_RELATIONS_MANAGER = 'industrial_relations_manager';
    case POLICY_AND_PLANNING_MANAGER = 'policy_and_planning_manager';
    case ADMINISTRATION_MANAGER = 'administration_manager';
    case OFFICE_MANAGER = 'office_manager';
    case HEAD_OF_SECTION = 'head_of_section';
    case PURCHASING_MANAGER = 'purchasing_manager';
    case CONTRACTS_AND_SERVICE_MANAGER = 'contracts_and_service_manager';
    case AREA_MANAGER = 'area_manager';
    case BUSINESS_SERVICE_MANAGER = 'business_service_manager';
    case QUALITY_CONTROL_MANAGER = 'quality_control_manager';
    case PROJECT_MANAGER = 'project_manager';
    case SECURITY_MANAGER = 'security_manager';
    case MARKETING_MANAGER = 'marketing_manager';
    case SALES_MANAGER = 'sales_manager';
    case COMMERCIAL_MANAGER = 'commercial_manager';
    case PUBLIC_RELATIONS_MANAGER = 'public_relations_manager';
    case PROMOTIONS_MANAGER = 'promotions_manager';
    case RESEARCH_AND_DEVELOPMENT_MANAGER = 'research_and_development_manager';
    case RESEARCH_STUDIES_MANAGER = 'research_studies_manager';
    case DEVELOPMENT_MANAGER = 'development_manager';

    // Agricultural Management
    case AGRICULTURAL_MANAGER = 'agricultural_manager';
    case AGRICULTURAL_SUPERVISOR = 'agricultural_supervisor';
    case FARM_MANAGER = 'farm_manager';
    case LIVESTOCK_FARM_MANAGER = 'livestock_farm_manager';
    case POULTRY_FARM_MANAGER = 'poultry_farm_manager';
    case AQUACULTURE_PRODUCTION_MANAGER = 'aquaculture_production_manager';
    case PISCICULTURIST = 'pisciculturist';

    // Production & Manufacturing Management
    case PRODUCTION_MANAGER = 'production_manager';
    case MANUFACTURING_MANAGER = 'manufacturing_manager';
    case OPERATIONS_MANAGER = 'operations_manager';
    case FOLLOW_UP_MANAGER = 'follow_up_manager';
    case PLANT_MANAGER = 'plant_manager';
    case FACTORY_MANAGER = 'factory_manager';
    case OIL_AND_GAS_PRODUCTION_MANAGER = 'oil_and_gas_production_manager';

    // Construction & Contracts Management
    case CONSTRUCTION_MANAGER = 'construction_manager';
    case CONTRACTS_MANAGER = 'contracts_manager';
    case CONTRACTS_OFFICER = 'contracts_officer';

    // Supply & Distribution Management
    case SUPPLY_AND_DISTRIBUTION_MANAGER = 'supply_and_distribution_manager';
    case WAREHOUSE_MANAGER = 'warehouse_manager';
    case TRANSPORTATION_MANAGER = 'transportation_manager';
    case TRANSPORTATION_SUPERVISOR = 'transportation_supervisor';
    case SUPPLY_CHAIN_MANAGER = 'supply_chain_manager';

    // IT & Technology Management
    case COMPUTER_SYSTEMS_MANAGER = 'computer_systems_manager';
    case IT_MANAGER = 'it_manager';
    case ICT_SERVICE_MANAGER = 'ict_service_manager';

    // Healthcare Services Management
    case CHILD_CARE_SERVICES_MANAGER = 'child_care_services_manager';
    case HEALTH_SERVICES_MANAGER = 'health_services_manager';
    case CLINIC_MANAGER = 'clinic_manager';
    case AGED_CARE_SERVICES_MANAGER = 'aged_care_services_manager';
    case SOCIAL_WELFARE_MANAGER = 'social_welfare_manager';

    // Education Management
    case SCHOOL_PRINCIPAL = 'school_principal';
    case UNIVERSITY_PRESIDENT = 'university_president';
    case UNIVERSITY_VICE_PRESIDENT = 'university_vice_president';
    case COLLEGE_DEAN = 'college_dean';
    case TRAINING_MANAGER = 'training_manager';
    case SCHOOL_DEPUTY_PRINCIPAL = 'school_deputy_principal';
    case CHIEF_OF_TEACHERS = 'chief_of_teachers';
    case SCHOOL_DEPARTMENT_HEAD = 'school_department_head';
    case SECONDARY_EDUCATION_SUPERVISOR = 'secondary_education_supervisor';
    case PRIMARY_EDUCATION_SUPERVISOR = 'primary_education_supervisor';
    case KINDERGARTEN_EDUCATION_SUPERVISOR = 'kindergarten_education_supervisor';

    // Banking & Finance Management
    case BANKING_OPERATIONS_MANAGER = 'banking_operations_manager';
    case BANKING_CONSULTANT = 'banking_consultant';
    case CREDIT_MANAGER = 'credit_manager';
    case CREDIT_SUPERVISOR = 'credit_supervisor';

    // Insurance Management
    case INSURANCE_MANAGER = 'insurance_manager';
    case CLAIMS_DEPARTMENT_MANAGER = 'claims_department_manager';
    case CAR_INSURANCE_MANAGER = 'car_insurance_manager';
    case HEALTH_INSURANCE_MANAGER = 'health_insurance_manager';
    case LIFE_INSURANCE_MANAGER = 'life_insurance_manager';
    case LIFE_CLAIMS_MANAGER = 'life_claims_manager';
    case INVESTMENT_MANAGER = 'investment_manager';

    // Emergency Services
    case CHIEF_FIRE_OFFICER = 'chief_fire_officer';

    // Hospitality Management
    case HOTEL_MANAGER = 'hotel_manager';
    case RESTAURANT_MANAGER = 'restaurant_manager';
    case FOOD_AND_BEVERAGE_MANAGER = 'food_and_beverage_manager';
    case COFFEE_SHOP_MANAGER = 'coffee_shop_manager';
    case CATERING_MANAGER = 'catering_manager';
    case CATERING_SUPERVISOR = 'catering_supervisor';

    // Retail & Commercial Management
    case WHOLESALE_MANAGER = 'wholesale_manager';
    case RETAIL_STORE_MANAGER = 'retail_store_manager';
    case GENERAL_MANAGER = 'general_manager';
    case ASSISTANT_GENERAL_MANAGER = 'assistant_general_manager';
    case SERVICE_STATION_MANAGER = 'service_station_manager';
    case CLUB_MANAGER = 'club_manager';
    case STADIUM_OFFICIAL = 'stadium_official';
    case LIBRARY_MANAGER = 'library_manager';
    case YOUTH_SPORT_MANAGER = 'youth_sport_manager';
    case CINEMA_MANAGER = 'cinema_manager';

    // Tourism Management
    case TRAVEL_AGENCY_MANAGER = 'travel_agency_manager';
    case TOURIST_INFORMATION_MANAGER = 'tourist_information_manager';
    case TOURIST_SUPERVISOR = 'tourist_supervisor';

    // Science & Research
    case NUCLEAR_PHYSICIST = 'nuclear_physicist';
    case PHYSICIST = 'physicist';
    case SOUND_PHYSICIST = 'sound_physicist';
    case ASTRONOMER = 'astronomer';
    case METEOROLOGIST = 'meteorologist';
    case WEATHER_FORECASTER = 'weather_forecaster';
    case CHEMIST = 'chemist';
    case ORGANIC_CHEMIST = 'organic_chemist';
    case INORGANIC_CHEMIST = 'inorganic_chemist';
    case INDUSTRIAL_CHEMIST = 'industrial_chemist';
    case WATER_CHEMIST = 'water_chemist';
    case NUTRITIONAL_CHEMIST = 'nutritional_chemist';
    case CHEMICAL_ANALYST = 'chemical_analyst';
    case GEOLOGIST = 'geologist';
    case PETROLEUM_GEOLOGIST = 'petroleum_geologist';
    case MATHEMATICIAN = 'mathematician';
    case STATISTICIAN = 'statistician';
    case BIOLOGIST = 'biologist';
    case BIOCHEMIST = 'biochemist';
    case BOTANIST = 'botanist';
    case ZOOLOGIST = 'zoologist';
    case CYTOLOGIST = 'cytologist';
    case PHARMACOLOGIST = 'pharmacologist';
    case ENVIRONMENTAL_PROTECTION_OFFICER = 'environmental_protection_officer';

    // Engineering
    case INDUSTRIAL_ENGINEER = 'industrial_engineer';
    case PRODUCTION_ENGINEER = 'production_engineer';
    case MECHANICAL_PRODUCTION_ENGINEER = 'mechanical_production_engineer';
    case MANUFACTURING_ENGINEER = 'manufacturing_engineer';
    case SUPPLY_CHAIN_ANALYST = 'supply_chain_analyst';
    case CIVIL_ENGINEER = 'civil_engineer';
    case METAL_CONSTRUCTION_ENGINEER = 'metal_construction_engineer';
    case DAM_ENGINEER = 'dam_engineer';
    case HIGHWAY_ENGINEER = 'highway_engineer';
    case AIRPORT_ENGINEER = 'airport_engineer';
    case RAILWAYS_ENGINEER = 'railways_engineer';
    case IRRIGATION_ENGINEER = 'irrigation_engineer';
    case FACTORY_PLANNING_ENGINEER = 'factory_planning_engineer';
    case PORTS_ENGINEER = 'ports_engineer';
    case BUILDING_ENGINEER = 'building_engineer';
    case PROJECT_ENGINEER = 'project_engineer';
    case SURVEY_ENGINEER = 'survey_engineer';
    case CONSULTANT_ENGINEER = 'consultant_engineer';
    case ENVIRONMENT_ENGINEER = 'environment_engineer';
    case MECHANICAL_ENGINEER = 'mechanical_engineer';
    case MECHANICAL_MAINTENANCE_ENGINEER = 'mechanical_maintenance_engineer';
    case MECHANICAL_MACHINERY_ENGINEER = 'mechanical_machinery_engineer';
    case MECHANICAL_EQUIPMENT_ENGINEER = 'mechanical_equipment_engineer';
    case MARINE_ENGINEER = 'marine_engineer';
    case CHEMICAL_ENGINEER = 'chemical_engineer';
    case MINING_ENGINEER = 'mining_engineer';
    case PETROLEUM_ENGINEER = 'petroleum_engineer';
    case WELL_DRILLING_ENGINEER = 'well_drilling_engineer';
    case MATERIAL_ENGINEER = 'material_engineer';
    case CONSTRUCTION_MATERIAL_ENGINEER = 'construction_material_engineer';
    case DEVELOPMENT_AND_SPECIFICATION_ENGINEER = 'development_and_specification_engineer';
    case AGRICULTURE_ENGINEER = 'agriculture_engineer';
    case NUCLEAR_POWER_ENGINEER = 'nuclear_power_engineer';
    case QUALITY_ENGINEER = 'quality_engineer';
    case QUALITY_CONTROL_ENGINEER = 'quality_control_engineer';
    case HEALTH_AND_SAFETY_ENGINEER = 'health_and_safety_engineer';
    case QUANTITY_SURVEYOR = 'quantity_surveyor';
    case QUANTITIES_AND_CALCULATION_ENGINEER = 'quantities_and_calculation_engineer';
    case ELECTRICAL_ENGINEER = 'electrical_engineer';
    case ELECTRICAL_MONITOR_ENGINEER = 'electrical_monitor_engineer';
    case ELECTRICAL_MEDICAL_ENGINEER = 'electrical_medical_engineer';
    case POWER_DISTRIBUTION_ENGINEER = 'power_distribution_engineer';
    case ELECTRICAL_PRECISION_ENGINEER = 'electrical_precision_engineer';
    case ELECTRICAL_TRANSMISSION_ENGINEER = 'electrical_transmission_engineer';
    case ELECTRONIC_ENGINEER = 'electronic_engineer';
    case COMPUTER_ENGINEER = 'computer_engineer';
    case TELECOMMUNICATION_ENGINEER = 'telecommunication_engineer';

    // Architecture & Design
    case BUILDING_ARCHITECT = 'building_architect';
    case LANDSCAPE_ARCHITECT = 'landscape_architect';
    case LANDSCAPE_DESIGNER = 'landscape_designer';
    case FASHION_DESIGNER = 'fashion_designer';
    case MODEL_MAKER = 'model_maker';
    case URBAN_PLANNER = 'urban_planner';
    case TRAFFIC_PLANNER = 'traffic_planner';
    case SURVEYOR = 'surveyor';
    case LAND_SURVEYOR = 'land_surveyor';
    case HIGHWAY_AND_ROAD_SURVEYOR = 'highway_and_road_surveyor';
    case ACCIDENT_SURVEYOR = 'accident_surveyor';
    case PUBLICATION_DESIGNER = 'publication_designer';
    case CINEMATOGRAPHER = 'cinematographer';
    case GRAPHIC_AND_MULTIMEDIA_DESIGNER = 'graphic_and_multimedia_designer';
    case GRAPHIC_ARTIST = 'graphic_artist';
    case TECHNICAL_MANAGER = 'technical_manager';
    case DESIGN_MANAGER = 'design_manager';
    case TECHNICAL_ADVISOR = 'technical_advisor';

    // Medical Professionals
    case GENERAL_MEDICAL_PRACTITIONER = 'general_medical_practitioner';
    case ANAESTHETIST = 'anaesthetist';
    case CARDIOLOGIST = 'cardiologist';
    case SURGEON = 'surgeon';
    case DERMATOLOGIST = 'dermatologist';
    case GYNAECOLOGIST = 'gynaecologist';
    case NEUROLOGIST = 'neurologist';
    case PATHOLOGIST = 'pathologist';
    case RADIOLOGIST = 'radiologist';
    case SPECIALIST_PHYSICIAN = 'specialist_physician';
    case CONSULTING_PHYSICIAN = 'consulting_physician';
    case PAEDIATRICIAN = 'paediatrician';
    case PULMONOLOGIST = 'pulmonologist';
    case RHEUMATOLOGIST = 'rheumatologist';
    case GASTROENTEROLOGIST = 'gastroenterologist';
    case NEPHROLOGIST = 'nephrologist';
    case OBSTETRICIAN = 'obstetrician';
    case OPHTHALMOLOGIST = 'ophthalmologist';
    case OTOLARYNGOLOGIST = 'otolaryngologist';
    case VENEREOLOGIST = 'venereologist';
    case NOSOLOGIST = 'nosologist';
    case ORTHOPAEDIC = 'orthopaedic';
    case UROLOGIST = 'urologist';
    case PROCTOLOGIST = 'proctologist';
    case PHLEBOLOGIST = 'phlebologist';
    case HAEMATOLOGIST = 'haematologist';
    case ENDOCRINOLOGIST = 'endocrinologist';
    case ALLERGIST = 'allergist';
    case OCCUPATIONAL_PHYSICIAN = 'occupational_physician';
    case TROPICAL_MEDICINE_DOCTOR = 'tropical_medicine_doctor';
    case PLASTIC_SURGEON = 'plastic_surgeon';
    case NURSE = 'nurse';
    case MALE_NURSE = 'male_nurse';
    case EMERGENCY_NURSE = 'emergency_nurse';
    case CLINIC_NURSE = 'clinic_nurse';
    case SCHOOL_HEALTH_NURSE = 'school_health_nurse';
    case PRIVATE_NURSE = 'private_nurse';
    case MIDWIFE = 'midwife';
    case PARAMEDIC = 'paramedic';
    case VETERINARIAN = 'veterinarian';
    case DENTIST = 'dentist';
    case DENTAL_SURGEON = 'dental_surgeon';
    case PHARMACIST = 'pharmacist';
    case OCCUPATIONAL_HEALTH_ADVISOR = 'occupational_health_advisor';
    case PHYSIOTHERAPIST = 'physiotherapist';
    case PHYSIOTHERAPY_SPECIALIST = 'physiotherapy_specialist';
    case ORTHOPAEDIC_PHYSIOTHERAPIST = 'orthopaedic_physiotherapist';
    case DIETICIAN = 'dietician';
    case SPEECH_THERAPIST = 'speech_therapist';
    case OPTOMETRIST = 'optometrist';
    case CHIROPRACTOR = 'chiropractor';

    // Academic Professors
    case UNIVERSITY_PROFESSOR = 'university_professor';
    case ASSISTANT_PROFESSOR = 'assistant_professor';
    case ANTHROPOLOGY_PROFESSOR = 'anthropology_professor';
    case BOTANY_PROFESSOR = 'botany_professor';
    case CHEMICAL_ENGINEERING_PROFESSOR = 'chemical_engineering_professor';
    case CHEMISTRY_PROFESSOR = 'chemistry_professor';
    case COMPUTER_SCIENCE_PROFESSOR = 'computer_science_professor';
    case DENTISTRY_PROFESSOR = 'dentistry_professor';
    case ECONOMIC_SCIENCES_PROFESSOR = 'economic_sciences_professor';
    case ELECTRICAL_ENGINEER_PROFESSOR = 'electrical_engineer_professor';
    case ELECTRONIC_ENGINEER_PROFESSOR = 'electronic_engineer_professor';
    case ENVIRONMENTAL_ENGINEER_PROFESSOR = 'environmental_engineer_professor';
    case FINANCE_COMMERCE_PROFESSOR = 'finance_commerce_professor';
    case GEOLOGY_PROFESSOR = 'geology_professor';
    case HISTORY_PROFESSOR = 'history_professor';
    case INFORMATION_SYSTEMS_PROFESSOR = 'information_systems_professor';
    case LANGUAGES_PROFESSOR = 'languages_professor';
    case MATHEMATICS_PROFESSOR = 'mathematics_professor';
    case MECHANICAL_ENGINEER_PROFESSOR = 'mechanical_engineer_professor';
    case MEDICAL_SCIENCES_PROFESSOR = 'medical_sciences_professor';
    case MUSIC_PROFESSOR = 'music_professor';
    case PATHOLOGY_PROFESSOR = 'pathology_professor';
    case PHYSICAL_EDUCATION_PROFESSOR = 'physical_education_professor';
    case PHYSICS_PROFESSOR = 'physics_professor';
    case PLASTIC_ARTS_PROFESSOR = 'plastic_arts_professor';
    case POLITICAL_SCIENCES_PROFESSOR = 'political_sciences_professor';
    case PSYCHOLOGY_PROFESSOR = 'psychology_professor';
    case RELIGIOUS_SCIENCES_PROFESSOR = 'religious_sciences_professor';
    case STATISTICS_PROFESSOR = 'statistics_professor';
    case GEOGRAPHY_PROFESSOR = 'geography_professor';
    case ARCHITECTURE_PROFESSOR = 'architecture_professor';
    case DRAMA_PROFESSOR = 'drama_professor';
    case NAVIGATION_PROFESSOR = 'navigation_professor';
    case ARCHAEOLOGY_PROFESSOR = 'archaeology_professor';
    case ASTRONOMY_PROFESSOR = 'astronomy_professor';
    case CIVIL_ENGINEER_PROFESSOR = 'civil_engineer_professor';
    case INDUSTRIAL_ENGINEER_PROFESSOR = 'industrial_engineer_professor';
    case LAW_PROFESSOR = 'law_professor';
    case METEOROLOGY_PROFESSOR = 'meteorology_professor';
    case PHARMACOLOGY_PROFESSOR = 'pharmacology_professor';
    case SOCIOLOGY_PROFESSOR = 'sociology_professor';
    case VETERINARY_PROFESSOR = 'veterinary_professor';
    case ZOOLOGY_PROFESSOR = 'zoology_professor';
    case AGRICULTURE_PROFESSOR = 'agriculture_professor';
    case HORTICULTURE_PROFESSOR = 'horticulture_professor';
    case SCIENCE_PROFESSOR = 'science_professor';

    // Vocational Teachers
    case VOCATIONAL_TEACHER = 'vocational_teacher';
    case VOCATIONAL_INDUSTRY_TEACHER = 'vocational_industry_teacher';
    case VOCATIONAL_AGRICULTURE_TEACHER = 'vocational_agriculture_teacher';
    case VOCATIONAL_COMMERCE_TEACHER = 'vocational_commerce_teacher';
    case VOCATIONAL_HOTELS_TEACHER = 'vocational_hotels_teacher';
    case VOCATIONAL_NURSING_TEACHER = 'vocational_nursing_teacher';
    case VOCATIONAL_TRAINER = 'vocational_trainer';
    case AIR_NAVIGATION_TRAINER = 'air_navigation_trainer';
    case INDUSTRY_TRAINER = 'industry_trainer';
    case COMMERCE_TRAINER = 'commerce_trainer';
    case HOTELIER_TRAINER = 'hotelier_trainer';
    case NURSING_TRAINER = 'nursing_trainer';

    // Secondary Education Teachers
    case SECONDARY_EDUCATION_TEACHER = 'secondary_education_teacher';
    case ACCOUNTING_TEACHER = 'accounting_teacher';
    case ARTS_TEACHER = 'arts_teacher';
    case BIOLOGY_TEACHER = 'biology_teacher';
    case CHEMISTRY_TEACHER = 'chemistry_teacher';
    case COMMERCE_TEACHER = 'commerce_teacher';
    case COMPUTER_TEACHER = 'computer_teacher';
    case DOMESTIC_SCIENCE_TEACHER = 'domestic_science_teacher';
    case DRAMA_TEACHER = 'drama_teacher';
    case ECONOMICS_TEACHER = 'economics_teacher';
    case GEOGRAPHY_TEACHER = 'geography_teacher';
    case GEOLOGY_TEACHER = 'geology_teacher';
    case HISTORY_TEACHER = 'history_teacher';
    case LANGUAGES_TEACHER = 'languages_teacher';
    case MANAGEMENT_TEACHER = 'management_teacher';
    case MATHEMATICS_TEACHER = 'mathematics_teacher';
    case PHYSICAL_EDUCATION_TEACHER = 'physical_education_teacher';
    case PHYSICS_TEACHER = 'physics_teacher';
    case PROJECTS_AND_TECHNOLOGY_TEACHER = 'projects_and_technology_teacher';
    case PSYCHOLOGY_TEACHER = 'psychology_teacher';
    case RELIGIOUS_EDUCATION_TEACHER = 'religious_education_teacher';
    case SOCIOLOGY_TEACHER = 'sociology_teacher';

    // Primary School Teachers
    case PRIMARY_SCHOOL_TEACHER = 'primary_school_teacher';
    case ARABIC_PRIMARY_TEACHER = 'arabic_primary_teacher';
    case ARTS_PRIMARY_TEACHER = 'arts_primary_teacher';
    case MATHEMATICS_PRIMARY_TEACHER = 'mathematics_primary_teacher';
    case PHYSICAL_EDUCATION_PRIMARY_TEACHER = 'physical_education_primary_teacher';
    case RELIGIOUS_PRIMARY_TEACHER = 'religious_primary_teacher';
    case SCIENCES_PRIMARY_TEACHER = 'sciences_primary_teacher';
    case SOCIAL_PRIMARY_TEACHER = 'social_primary_teacher';

    // Kindergarten Teachers
    case KINDERGARTEN_TEACHER = 'kindergarten_teacher';

    // Specialized Education
    case EDUCATION_EXPERT = 'education_expert';
    case EDUCATION_METHODS_SPECIALIST = 'education_methods_specialist';
    case EDUCATIONAL_MEANS_SPECIALIST = 'educational_means_specialist';
    case SPECIAL_EDUCATION_NEEDS_TEACHER = 'special_education_needs_teacher';
    case ARABIC_LANGUAGE_TEACHER = 'arabic_language_teacher';
    case FOREIGN_LANGUAGE_TEACHER = 'foreign_language_teacher';
    case ENGLISH_LANGUAGE_TEACHER = 'english_language_teacher';
    case MUSIC_INSTRUCTOR = 'music_instructor';
    case ICT_TRAINER = 'ict_trainer';
    case STUDENT_AFFAIRS_SUPERVISOR = 'student_affairs_supervisor';
    case PRIVATE_TEACHER = 'private_teacher';

    // Finance & Accounting
    case ACCOUNTANT = 'accountant';
    case COST_ACCOUNTANT = 'cost_accountant';
    case FINANCIAL_CONTROLLER = 'financial_controller';
    case FINANCIAL_AUDITOR = 'financial_auditor';
    case TAX_ADVISOR = 'tax_advisor';
    case FINANCIAL_ADVISOR = 'financial_advisor';
    case FINANCIAL_OFFICER = 'financial_officer';
    case INVESTOR = 'investor';
    case FINANCIAL_ANALYST = 'financial_analyst';
    case CREDIT_ANALYST = 'credit_analyst';
    case MANAGEMENT_CONSULTANT = 'management_consultant';
    case POLITICAL_ADVISOR = 'political_advisor';

    // Administrative & Personnel
    case ADMINISTRATIVE_OFFICER = 'administrative_officer';
    case PERSONNEL_OFFICER = 'personnel_officer';
    case PERSONNEL_AFFAIRS_SUPERVISOR = 'personnel_affairs_supervisor';

    // Marketing & Advertising
    case ADVERTISING_REPRESENTATIVE = 'advertising_representative';
    case COMMERCIAL_ADVERTISING_SPECIALIST = 'commercial_advertising_specialist';
    case PUBLICITY_ADVERTISING_AGENT = 'publicity_advertising_agent';
    case MARKETING_SPECIALIST = 'marketing_specialist';
    case ADVERTISING_DESIGNER = 'advertising_designer';
    case PUBLIC_RELATIONS_OFFICER = 'public_relations_officer';
    case MEDICAL_SALES_REPRESENTATIVE = 'medical_sales_representative';
    case MEDICAL_INSTRUMENTS_SALES_REPRESENTATIVE = 'medical_instruments_sales_representative';
    case ICT_SALES_REPRESENTATIVE = 'ict_sales_representative';

    // Information Technology
    case SYSTEMS_ANALYST = 'systems_analyst';
    case INFORMATION_TECHNOLOGY_CONSULTANT = 'information_technology_consultant';
    case SOFTWARE_DEVELOPER = 'software_developer';
    case WEB_DEVELOPER = 'web_developer';
    case MULTIMEDIA_DEVELOPER = 'multimedia_developer';
    case COMPUTER_PROGRAMMER = 'computer_programmer';
    case DATABASE_DESIGNER = 'database_designer';
    case SYSTEM_ADMINISTRATOR = 'system_administrator';
    case COMPUTER_NETWORK_ANALYST = 'computer_network_analyst';
    case ICT_SECURITY_SPECIALIST = 'ict_security_specialist';

    // Legal Professionals
    case LAWYER = 'lawyer';
    case LEGAL_ADVISOR = 'legal_advisor';
    case LEGAL_DIRECTOR = 'legal_director';
    case JUDGE = 'judge';
    case NOTARY = 'notary';

    // Cultural & Information Services
    case ARCHIVIST = 'archivist';
    case MUSEUM_CURATOR = 'museum_curator';
    case LIBRARIAN = 'librarian';

    // Social Sciences
    case ECONOMIST = 'economist';
    case ECONOMIC_ANALYST = 'economic_analyst';
    case GEOGRAPHER = 'geographer';
    case SOCIOLOGIST = 'sociologist';
    case ARCHAEOLOGIST = 'archaeologist';
    case ANTHROPOLOGIST = 'anthropologist';
    case POLITICAL_SCIENTIST = 'political_scientist';
    case PSYCHOLOGIST = 'psychologist';
    case PSYCHOANALYST = 'psychoanalyst';
    case SOCIAL_WORKER = 'social_worker';
    case SOCIAL_SERVICES_SPECIALIST = 'social_services_specialist';

    // Religious Services
    case HOLLY_QURAN_READER = 'holly_quran_reader';
    case MUEZZIN = 'muezzin';
    case IMAN = 'iman';
    case PRIEST = 'priest';

    // Media & Communications
    case LITERARY_WRITER = 'literary_writer';
    case POET = 'poet';
    case JOURNALIST = 'journalist';
    case EDITOR_IN_CHIEF = 'editor_in_chief';
    case PRESS_EDITOR = 'press_editor';
    case ADVERTISING_EDITOR = 'advertising_editor';
    case CRITIC = 'critic';
    case ART_CRITIC = 'art_critic';
    case MUSIC_CRITIC = 'music_critic';
    case INTERPRETER = 'interpreter';
    case LINGUIST = 'linguist';
    case TRANSLATOR = 'translator';

    // Arts & Creative
    case CARTOONIST = 'cartoonist';
    case SCULPTOR = 'sculptor';
    case ARTISTIC_PAINTER = 'artistic_painter';
    case PAINTING_RESTORER = 'painting_restorer';
    case COMPOSER = 'composer';
    case INSTRUMENTALIST = 'instrumentalist';
    case MUSICIAN = 'musician';
    case SINGER = 'singer';
    case CHOREOGRAPHER = 'choreographer';
    case DANCER = 'dancer';
    case TELEVISION_DIRECTOR = 'television_director';
    case THEATRE_DIRECTOR = 'theatre_director';
    case MOVIE_PRODUCER = 'movie_producer';
    case BROADCASTING_DIRECTOR = 'broadcasting_director';
    case ACTOR = 'actor';
    case MEDIA_PRESENTER = 'media_presenter';
    case SPORTS_COMMENTATOR = 'sports_commentator';
    case NEWS_PRESENTER = 'news_presenter';
    case PUPPET_ARTIST = 'puppet_artist';
    case CIRCUS_PERFORMER = 'circus_performer';
    case CLOWN = 'clown';
    case MAGICIAN = 'magician';

    // Technical Specialists
    case GEOLOGY_TECHNICIAN = 'geology_technician';
    case GEOLOGY_LABORATORY_TECHNICIAN = 'geology_laboratory_technician';
    case CHEMICAL_TECHNICIAN = 'chemical_technician';
    case CHEMICAL_LABORATORY_TECHNICIAN = 'chemical_laboratory_technician';
    case PETROLEUM_TECHNICIAN = 'petroleum_technician';
    case PESTICIDES_TECHNICIAN = 'pesticides_technician';
    case PAINTING_INDUSTRIES_TECHNICIAN = 'painting_industries_technician';
    case PHYSICS_TECHNICIAN = 'physics_technician';
    case PHYSICS_LABORATORY_TECHNICIAN = 'physics_laboratory_technician';
    case NUCLEAR_TECHNICIAN = 'nuclear_technician';
    case RADIATION_PROTECTION_TECHNICIAN = 'radiation_protection_technician';
    case CIVIL_ENGINEER_TECHNICIAN = 'civil_engineer_technician';
    case ROAD_MAINTENANCE_TECHNICIAN = 'road_maintenance_technician';
    case BUILDING_CONTROL_SURVEYOR = 'building_control_surveyor';
    case CONSTRUCTION_SAFETY_OFFICER = 'construction_safety_officer';
    case ELECTRICAL_ENGINEER_TECHNICIAN = 'electrical_engineer_technician';
    case TRANSMISSION_ENGINEER_TECHNICIAN = 'transmission_engineer_technician';
    case POWER_PLANT_TECHNICIAN = 'power_plant_technician';
    case ELECTRICAL_CONTROLLER = 'electrical_controller';
    case ELECTRONICS_ENGINEER_TECHNICIAN = 'electronics_engineer_technician';
    case MECHANICAL_ENGINEER_TECHNICIAN = 'mechanical_engineer_technician';
    case TRANSMISSION_ENGINEER = 'transmission_engineer';
    case MECHANICAL_PRODUCTION_TECHNICIAN = 'mechanical_production_technician';
    case INDUSTRIAL_MAINTENANCE_SUPERVISOR = 'industrial_maintenance_supervisor';
    case MECHANICAL_MAINTENANCE_SUPERVISOR = 'mechanical_maintenance_supervisor';
    case MACHINERY_MAINTENANCE_SUPERVISOR = 'machinery_maintenance_supervisor';
    case CHEMICAL_ENGINEER_TECHNICIAN = 'chemical_engineer_technician';
    case MINING_TECHNICIAN = 'mining_technician';
    case MECHANICAL_DRAFTSPERSON = 'mechanical_draftsperson';
    case ELECTRICAL_DRAFTSPERSON = 'electrical_draftsperson';
    case ELECTRONIC_DRAFTSPERSON = 'electronic_draftsperson';
    case ARCHITECTURE_DRAFTSPERSON = 'architecture_draftsperson';
    case BUILDING_DRAFTSPERSON = 'building_draftsperson';
    case ROADS_DRAFTSPERSON = 'roads_draftsperson';
    case FIRE_INVESTIGATOR = 'fire_investigator';
    case QUARRY_SUPERVISOR = 'quarry_supervisor';
    case MANUFACTURING_SUPERVISOR = 'manufacturing_supervisor';
    case PRODUCTION_SUPERVISOR = 'production_supervisor';
    case CONSTRUCTION_SUPERVISOR = 'construction_supervisor';
    case SITE_SUPERVISOR = 'site_supervisor';
    case BUILDING_CONSTRUCTION_SUPERVISOR = 'building_construction_supervisor';
    case HIGHWAY_CONSTRUCTION_SUPERVISOR = 'highway_construction_supervisor';
    case SEWAGE_SUPERVISOR = 'sewage_supervisor';

    // Power Plant Operators
    case TURBINE_OPERATOR = 'turbine_operator';
    case TURBINE_OPERATION_SUPERVISOR = 'turbine_operation_supervisor';
    case HYDRAULIC_TURBINE_OPERATOR = 'hydraulic_turbine_operator';
    case STEAM_TURBINE_OPERATOR = 'steam_turbine_operator';
    case GAS_TURBINE_OPERATOR = 'gas_turbine_operator';
    case POWER_PRODUCTION_PLANT_OPERATOR = 'power_production_plant_operator';
    case NUCLEAR_REACTOR_OPERATOR = 'nuclear_reactor_operator';
    case WATER_TREATMENT_PLANT_OPERATOR = 'water_treatment_plant_operator';
    case DESULPHURISATION_UNIT_OPERATOR = 'desulphurisation_unit_operator';
    case WATER_PLANT_TECHNICIAN = 'water_plant_technician';
    case CHEMICAL_PROCESSING_PLANT_CONTROLLER = 'chemical_processing_plant_controller';
    case PETROLEUM_AND_NATURAL_GAS_REFINING_PLANT_OPERATOR = 'petroleum_and_natural_gas_refining_plant_operator';
    case REFINERY_OPERATOR = 'refinery_operator';
    case CONTROL_ROOM_OPERATOR = 'control_room_operator';
    case METAL_FURNACE_OPERATOR = 'metal_furnace_operator';
    case ALUMINIUM_FURNACE_OPERATOR = 'aluminium_furnace_operator';
    case SMELTING_FURNACE_OPERATOR = 'smelting_furnace_operator';
    case METAL_PRODUCTION_PROCESS_CONTROLLER = 'metal_production_process_controller';

    // Life Sciences & Agriculture
    case LIFE_SCIENCE_TECHNICIAN = 'life_science_technician';
    case SCIENTIFIC_LABORATORY_TECHNICIAN = 'scientific_laboratory_technician';
    case AGRICULTURAL_TECHNICIAN = 'agricultural_technician';
    case HORTICULTURE_TECHNICIAN = 'horticulture_technician';
    case IRRIGATION_TECHNICIAN = 'irrigation_technician';
    case FORESTRY_TECHNICIAN = 'forestry_technician';

    // Maritime & Aviation
    case SHIP_ENGINEER = 'ship_engineer';
    case SHIP_MECHANICAL_ENGINEER = 'ship_mechanical_engineer';
    case BOAT_MECHANIC = 'boat_mechanic';
    case SHIP_CAPTAIN = 'ship_captain';
    case CRUISE_SHIP_CAPTAIN = 'cruise_ship_captain';
    case TANKER_CAPTAIN = 'tanker_captain';
    case FERRYBOAT_CAPTAIN = 'ferryboat_captain';
    case CARGO_SHIP_CAPTAIN = 'cargo_ship_captain';
    case PILOT_CAPTAIN = 'pilot_captain';
    case DECK_OFFICER = 'deck_officer';
    case SHIP_CAPTAIN_ASSISTANT = 'ship_captain_assistant';
    case AIRCRAFT_PILOT = 'aircraft_pilot';
    case TEST_PILOT = 'test_pilot';
    case COMMERCIAL_PILOT = 'commercial_pilot';
    case FLIGHT_INSTRUCTOR = 'flight_instructor';
    case HELICOPTER_PILOT = 'helicopter_pilot';
    case AIR_TRAFFIC_CONTROLLER = 'air_traffic_controller';
    case MARINE_TRAFFIC_CONTROLLER = 'marine_traffic_controller';
    case AIR_TRAFFIC_SAFETY_ELECTRONICS_TECHNICIAN = 'air_traffic_safety_electronics_technician';

    // Medical Technology
    case MEDICAL_IMAGING_TECHNICIAN = 'medical_imaging_technician';
    case RADIOGRAPHER = 'radiographer';
    case X_RAY_TECHNICIAN = 'x_ray_technician';
    case MEDICAL_LABORATORY_TECHNICIAN = 'medical_laboratory_technician';
    case ANAESTHESIA_TECHNICIAN = 'anaesthesia_technician';
    case SCIENCE_TECHNICIAN = 'science_technician';
    case SCHOOL_LABORATORY_TECHNICIAN = 'school_laboratory_technician';
    case OPERATING_THEATRE_TECHNICIAN = 'operating_theatre_technician';
    case MEDICAL_LABORATORY_ASSISTANT = 'medical_laboratory_assistant';
    case LABORATORY_TECHNICIAN_ASSISTANT = 'laboratory_technician_assistant';
    case PHARMACIST_ASSISTANT = 'pharmacist_assistant';
    case PHARMACIST_TECHNICIAN = 'pharmacist_technician';
    case DENTAL_TECHNICIAN = 'dental_technician';
    case PROSTHESIS_TECHNICIAN = 'prosthesis_technician';
    case DENTAL_PROSTHESIS_TECHNICIAN = 'dental_prosthesis_technician';
    case NURSE_ASSISTANT = 'nurse_assistant';
    case ASSISTANT_MIDWIFE = 'assistant_midwife';
    case COMPLEMENTARY_MEDICINE_ASSOCIATE = 'complementary_medicine_associate';
    case ACUPUNCTURE_TECHNICIAN = 'acupuncture_technician';
    case VETERINARY_TECHNICIAN = 'veterinary_technician';
    case VETERINARY_NURSE = 'veterinary_nurse';
    case DENTAL_ASSISTANT = 'dental_assistant';
    case MEDICAL_RECORDS_CLERK = 'medical_records_clerk';
    case OPTICIAN = 'optician';
    case MEDICAL_ASSISTANT = 'medical_assistant';
    case HEALTHCARE_TECHNICIAN = 'healthcare_technician';
    case OCCUPATIONAL_HEALTH_AND_SAFETY_INSPECTOR = 'occupational_health_and_safety_inspector';
    case OCCUPATION_HEALTH_AND_SAFETY_TECHNICIAN = 'occupation_health_and_safety_technician';
    case EMERGENCY_AMBULANCE_DRIVER = 'emergency_ambulance_driver';

    // Financial Services
    case STOCK_BROKER = 'stock_broker';
    case FOREIGN_CURRENCY_TRADER = 'foreign_currency_trader';
    case CREDIT_OFFICER = 'credit_officer';
    case BANK_OFFICER = 'bank_officer';
    case ASSISTANT_ACCOUNTANT = 'assistant_accountant';
    case COST_ACCOUNT_CLERK = 'cost_account_clerk';
    case TAX_ACCOUNT_CLERK = 'tax_account_clerk';
    case BOOKKEEPER = 'bookkeeper';
    case STATISTICAL_ASSISTANT = 'statistical_assistant';
    case VALUER_AND_LOSS_ASSESSOR = 'valuer_and_loss_assessor';
    case PROPERTY_APPRAISER = 'property_appraiser';
    case INSURANCE_AGENT = 'insurance_agent';
    case INSURANCE_SPECIALIST = 'insurance_specialist';
    case REINSURANCE_SPECIALIST = 'reinsurance_specialist';
    case HAZARD_INSURANCE_SPECIALIST = 'hazard_insurance_specialist';
    case CARGO_INSURANCE_AGENT = 'cargo_insurance_agent';
    case VEHICLE_INSURANCE_AGENT = 'vehicle_insurance_agent';
    case FACTORY_INSURANCE_AGENT = 'factory_insurance_agent';
    case REAL_ESTATE_INSURANCE_AGENT = 'real_estate_insurance_agent';
    case LIFE_INSURANCE_AGENT = 'life_insurance_agent';

    // Sales Representatives
    case COMMERCIAL_SALES_REPRESENTATIVE = 'commercial_sales_representative';
    case COMMERCIAL_AGENTS = 'commercial_agents';
    case MARINES_TOOL_SALESPERSON = 'marines_tool_salesperson';
    case BUILDING_MATERIALS_SALESPERSON = 'building_materials_salesperson';
    case AIR_CONDITIONING_SUPPLY_SALESPERSON = 'air_conditioning_supply_salesperson';
    case INDUSTRIAL_EQUIPMENT_SALESPERSON = 'industrial_equipment_salesperson';
    case AGRICULTURE_SALESPERSON = 'agriculture_salesperson';
    case SANITARY_SALESPERSON = 'sanitary_salesperson';
    case FOOD_SUPPLIES_SALESPERSON = 'food_supplies_salesperson';
    case DAIRY_PRODUCTS_SALESPERSON = 'dairy_products_salesperson';
    case TEXTILES_SALESPERSON = 'textiles_salesperson';
    case METAL_SALESPERSON = 'metal_salesperson';
    case PLASTIC_MATERIALS_SALESPERSON = 'plastic_materials_salesperson';
    case ELECTRICAL_SUPPLIES_SALESPERSON = 'electrical_supplies_salesperson';
    case OFFICE_EQUIPMENT_SALESPERSON = 'office_equipment_salesperson';
    case WOOD_SUPPLIES_SALESPERSON = 'wood_supplies_salesperson';
    case GAS_SALESPERSON = 'gas_salesperson';
    case CONSTRUCTION_SUPPLIES_SALESPERSON = 'construction_supplies_salesperson';
    case SALES_SUPERVISOR = 'sales_supervisor';
    case AUTOMOTIVE_SALES_REPRESENTATIVE = 'automotive_sales_representative';
    case PURCHASING_REPRESENTATIVE = 'purchasing_representative';
    case PURCHASING_SUPERVISOR = 'purchasing_supervisor';
    case COMMODITY_BROKER = 'commodity_broker';
    case COMMERCIAL_BROKER = 'commercial_broker';
    case SHIPPING_AGENT = 'shipping_agent';
    case CARGO_AGENT = 'cargo_agent';
    case CARGO_SUPERVISOR = 'cargo_supervisor';
    case CUSTOMS_CLEARANCE_AGENT = 'customs_clearance_agent';
    case FREIGHT_FORWARDER = 'freight_forwarder';
    case EXHIBITION_DESIGNER = 'exhibition_designer';
    case CONFERENCE_SUPERVISOR = 'conference_supervisor';
    case EVENT_PLANNER = 'event_planner';
    case EMPLOYMENT_AGENT = 'employment_agent';
    case REAL_ESTATE_AGENT = 'real_estate_agent';
    case REAL_ESTATE_BROKER = 'real_estate_broker';
    case REAL_ESTATE_PROPERTY_MANAGER = 'real_estate_property_manager';
    case AUCTIONEER = 'auctioneer';

    // Administrative & Office Management
    case OFFICE_SUPERVISOR = 'office_supervisor';
    case DATA_PROCESSING_SUPERVISOR = 'data_processing_supervisor';
    case ADMINISTRATIVE_SUPERVISOR = 'administrative_supervisor';
    case LEGAL_SECRETARY = 'legal_secretary';
    case CIVIL_REGISTRAR = 'civil_registrar';
    case EXECUTIVE_SECRETARY = 'executive_secretary';
    case PRIVATE_REPRESENTATIVE = 'private_representative';
    case MEDICAL_SECRETARY = 'medical_secretary';
    case CUSTOM_AND_BORDER_INSPECTOR = 'custom_and_border_inspector';
    case GOVERNMENT_TAX_OFFICIAL = 'government_tax_official';
    case SOCIAL_SECURITY_CLERK = 'social_security_clerk';
    case GOVERNMENT_LICENSING_OFFICIAL = 'government_licensing_official';
    case POLICE_INSPECTOR = 'police_inspector';
    case POLICE_DETECTIVE = 'police_detective';
    case COURT_CLERK = 'court_clerk';
    case LEGAL_ASSISTANT = 'legal_assistant';
    case LAWYER_CLERK = 'lawyer_clerk';
    case LEGAL_RESEARCHER = 'legal_researcher';
    case DISABLED_CARE_SPECIALIST = 'disabled_care_specialist';
    case PRIVATE_COACH = 'private_coach';
    case SPORTS_REFEREE = 'sports_referee';
    case SPORTS_TRAINER = 'sports_trainer';
    case PERSONAL_TRAINER = 'personal_trainer';
    case PHOTOGRAPHER = 'photographer';
    case DECORATOR = 'decorator';
    case INTERIOR_DESIGNER = 'interior_designer';
    case HEAD_CHEF = 'head_chef';
    case SOUS_CHEF = 'sous_chef';
    case HENNA_APPLICATOR = 'henna_applicator';
    case LIGHTING_TECHNICIAN = 'lighting_technician';
    case ICT_OPERATIONS_TECHNICIAN = 'ict_operations_technician';
    case ICT_USER_SUPPORT_TECHNICIAN = 'ict_user_support_technician';
    case COMPUTER_NETWORK_AND_SYSTEMS_TECHNICIAN = 'computer_network_and_systems_technician';
    case COMPUTER_NETWORKING_SUPERVISOR = 'computer_networking_supervisor';
    case WEB_TECHNICIAN = 'web_technician';
    case SOUND_TECHNICIAN = 'sound_technician';
    case PROJECTIONIST = 'projectionist';
    case BROADCASTING_TECHNICIAN = 'broadcasting_technician';
    case TELECOMMUNICATIONS_ENGINEERING_TECHNICIAN = 'telecommunications_engineering_technician';

    // Office & Administrative Clerks
    case OFFICE_CLERK = 'office_clerk';
    case IDENTITY_DOCUMENTS_CLERK = 'identity_documents_clerk';
    case DOCUMENTATION_AUTHENTICATION_CLERK = 'documentation_authentication_clerk';
    case REAL_ESTATE_REGISTRATION_CLERK = 'real_estate_registration_clerk';
    case ADMINISTRATION_CLERK = 'administration_clerk';
    case SCHOOL_ATTENDANCE_CLERK = 'school_attendance_clerk';
    case STUDENT_AFFAIRS_CLERK = 'student_affairs_clerk';
    case PUBLIC_RELATIONS_CLERK = 'public_relations_clerk';
    case SECRETARY = 'secretary';
    case TYPIST = 'typist';
    case DATA_ENTRY_CLERK = 'data_entry_clerk';
    case BANK_TELLER = 'bank_teller';
    case COUNTING_CLERK = 'counting_clerk';
    case DEBT_COLLECTOR = 'debt_collector';
    case TRAVEL_AGENT = 'travel_agent';
    case TOURIST_AGENT = 'tourist_agent';
    case RESERVATION_CLERK = 'reservation_clerk';
    case TRAVEL_TICKETS_CLERK = 'travel_tickets_clerk';
    case PASSENGER_SERVICE_CLERK = 'passenger_service_clerk';
    case TOURIST_INFORMATION_CLERK = 'tourist_information_clerk';
    case AIRPORT_CHECK_IN_AGENT = 'airport_check_in_agent';
    case TELEPHONE_SWITCHBOARD_OPERATOR = 'telephone_switchboard_operator';
    case TELECOMMUNICATIONS_CLERK = 'telecommunications_clerk';
    case HOTEL_RECEPTIONIST = 'hotel_receptionist';
    case INFORMATION_CLERK = 'information_clerk';
    case CORRESPONDENCE_CLERK = 'correspondence_clerk';
    case CUSTOMER_SERVICE_CLERK = 'customer_service_clerk';
    case HAPPINESS_CONSULTANT = 'happiness_consultant';
    case RECEPTIONIST = 'receptionist';
    case SURVEY_AND_MARKET_RESEARCH_INTERVIEWER = 'survey_and_market_research_interviewer';
    case SAMPLE_COLLECTOR = 'sample_collector';
    case HOSPITAL_ADMISSIONS_CLERK = 'hospital_admissions_clerk';
    case HOTEL_CONCIERGE = 'hotel_concierge';
    case ACCOUNTING_CLERK = 'accounting_clerk';
    case AUDITING_CLERK = 'auditing_clerk';
    case BROKERAGE_CLERK = 'brokerage_clerk';
    case INSURANCE_CLAIMS_CLERK = 'insurance_claims_clerk';
    case WAGES_CLERK = 'wages_clerk';
    case STOCK_CLERK = 'stock_clerk';
    case GOODS_RECEIVING_AND_DELIVERY_CLERK = 'goods_receiving_and_delivery_clerk';
    case WEIGHTING_CLERK = 'weighting_clerk';
    case PRODUCTION_CLERK = 'production_clerk';
    case FOLLOW_UP_CLERK = 'follow_up_clerk';
    case SHIPPING_SERVICES_CLERK = 'shipping_services_clerk';
    case AIR_FREIGHT_CLERK = 'air_freight_clerk';
    case TRANSPORT_CLERK = 'transport_clerk';
    case LIBRARY_CLERK = 'library_clerk';
    case MAILING_CLERK = 'mailing_clerk';
    case POSTMAN = 'postman';
    case FILING_CLERK = 'filing_clerk';
    case ARCHIVE_CLERK = 'archive_clerk';
    case STAFF_CLERK = 'staff_clerk';
    case PERSONAL_AFFAIRS_CLERK = 'personal_affairs_clerk';
    case EMPLOYMENT_SERVICES_CLERK = 'employment_services_clerk';

    // Service & Hospitality
    case FLIGHT_ATTENDANT = 'flight_attendant';
    case STEWARD_STEWARDESS = 'steward_stewardess';
    case TICKET_CONDUCTOR = 'ticket_conductor';
    case TOUR_GUIDE = 'tour_guide';
    case MUSEUM_GUIDE = 'museum_guide';
    case RELIGIOUS_GUIDE = 'religious_guide';
    case VISITORS_GUIDE = 'visitors_guide';
    case ARABIC_FOOD_COOK = 'arabic_food_cook';
    case FOREIGN_FOOD_COOK = 'foreign_food_cook';
    case FISH_COOK = 'fish_cook';
    case COOK = 'cook';
    case WAITER = 'waiter';
    case HEAD_WAITER = 'head_waiter';
    case BARTENDER = 'bartender';
    case HAIRSTYLIST = 'hairstylist';
    case HAIRDRESSER = 'hairdresser';
    case BARBER = 'barber';
    case BEAUTICIAN = 'beautician';
    case MAKE_UP_ARTIST = 'make_up_artist';
    case MANICURIST = 'manicurist';
    case MASSEUR = 'masseur';
    case CLEANING_SUPERVISOR = 'cleaning_supervisor';
    case HOUSEKEEPING_SUPERVISOR = 'housekeeping_supervisor';
    case HOUSEKEEPER = 'housekeeper';
    case BUILDING_CARETAKER = 'building_caretaker';
    case PERSONAL_COMPANION = 'personal_companion';
    case CORPSE_WASHER = 'corpse_washer';
    case GRAVE_DIGGER = 'grave_digger';
    case UNDERTAKER = 'undertaker';
    case HORSE_TRAINER = 'horse_trainer';
    case STABLE_GROOM = 'stable_groom';
    case HUNTING_DOGS_TRAINER = 'hunting_dogs_trainer';
    case FALCONIST = 'falconist';
    case JOCKEY = 'jockey';
    case TAMER = 'tamer';
    case DRIVING_EXAMINER = 'driving_examiner';
    case DRIVING_INSTRUCTOR = 'driving_instructor';

    // Retail Sales
    case STALL_AND_MARKET_SALESPERSON = 'stall_and_market_salesperson';
    case GIFTS_AND_CURIOUS_SALES = 'gifts_and_curious_sales';
    case GROCER = 'grocer';
    case STOREKEEPER = 'storekeeper';
    case SUPERMARKET_SUPERVISOR = 'supermarket_supervisor';
    case SHOP_SUPERVISOR = 'shop_supervisor';
    case SHOP_ASSISTANT = 'shop_assistant';
    case VEGETABLE_AND_FRUIT_ASSISTANT = 'vegetable_and_fruit_assistant';
    case MEAT_COUNTER_SALES_ASSISTANT = 'meat_counter_sales_assistant';
    case CHEMIST_SALES_ASSISTANT = 'chemist_sales_assistant';
    case RETAIL_SALES_ASSISTANT = 'retail_sales_assistant';
    case PERFUME_AND_COSMETIC_SALES_ASSISTANT = 'perfume_and_cosmetic_sales_assistant';
    case RUGS_AND_CARPETS_SALES_ASSISTANT = 'rugs_and_carpets_sales_assistant';
    case PAINT_AND_DECORATING_SALES_ASSISTANT = 'paint_and_decorating_sales_assistant';
    case CLOTHES_SALES_ASSISTANT = 'clothes_sales_assistant';
    case FOOTWEAR_SALES_ASSISTANT = 'footwear_sales_assistant';
    case BAGS_AND_ACCESSORIES_SALES_ASSISTANT = 'bags_and_accessories_sales_assistant';
    case FURNITURE_SALES_ASSISTANT = 'furniture_sales_assistant';
    case ELECTRICAL_PRODUCTS_SALES_ASSISTANT = 'electrical_products_sales_assistant';
    case HOUSEHOLD_SALES_ASSISTANT = 'household_sales_assistant';
    case JEWELLERY_SALES_ASSISTANT = 'jewellery_sales_assistant';
    case TOYS_SALES_ASSISTANT = 'toys_sales_assistant';
    case ELECTRONIC_SALES_ASSISTANT = 'electronic_sales_assistant';
    case BOOKS_SALES_ASSISTANT = 'books_sales_assistant';
    case SPORTS_EQUIPMENT_SALES_ASSISTANT = 'sports_equipment_sales_assistant';
    case HARDWARE_SALES_ASSISTANT = 'hardware_sales_assistant';
    case AUTOMOTIVE_PARTS_SALES_ASSISTANT = 'automotive_parts_sales_assistant';
    case BUILDING_MATERIALS_SALES_ASSISTANT = 'building_materials_sales_assistant';
    case GARDEN_SALES_ASSISTANT = 'garden_sales_assistant';
    case WATER_SALESPERSON = 'water_salesperson';
    case PET_SHOP_SALESPERSON = 'pet_shop_salesperson';
    case MUSICAL_EQUIPMENT_SALESPERSON = 'musical_equipment_salesperson';
    case BAKERY_SALES_ASSISTANT = 'bakery_sales_assistant';
    case PASTRIES_SALES_ASSISTANT = 'pastries_sales_assistant';
    case CASHIER = 'cashier';
    case CASH_DESK_CLERK = 'cash_desk_clerk';
    case SERVICE_STATION_CASHIER = 'service_station_cashier';
    case FASHION_MODEL = 'fashion_model';
    case SALES_DEMONSTRATOR = 'sales_demonstrator';
    case COMMERCIAL_PROMOTER = 'commercial_promoter';
    case GAS_STATION_ATTENDANT = 'gas_station_attendant';
    case MARINA_ATTENDANT = 'marina_attendant';
    case AIRCRAFT_DEPORT_OPERATOR = 'aircraft_deport_operator';
    case FOOD_SERVICE_COUNTER_ATTENDANT = 'food_service_counter_attendant';
    case FOOD_SERVICE_SUPERVISOR = 'food_service_supervisor';
    case VEHICLE_RENTAL_AGENT = 'vehicle_rental_agent';
    case BABYSITTER = 'babysitter';
    case NANNY = 'nanny';
    case NURSERY_SUPERVISOR = 'nursery_supervisor';
    case ASSISTANT_TEACHER = 'assistant_teacher';
    case HEALTH_CARE_ASSISTANT = 'health_care_assistant';
    case HOSPITAL_PORTER = 'hospital_porter';
    case FIRE_FIGHTER = 'fire_fighter';
    case FIRE_FIGHTER_INSTRUCTOR = 'fire_fighter_instructor';
    case POLICE_OFFICER = 'police_officer';
    case PRISON_GUARD = 'prison_guard';
    case SECURITY_GUARD = 'security_guard';
    case DOORMAN = 'doorman';
    case LIFE_GUARD = 'life_guard';

    /**
     * Get all skilled professional values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the skilled professional.
     */
    public function getDisplayName(): string
    {
        return str_replace('_', ' ', ucwords($this->value, '_'));
    }

    /**
     * Get the description for the skilled professional.
     */
    public function getDescription(): string
    {
        return "Skilled professional position: " . $this->getDisplayName();
    }

    /**
     * Get all available skilled professionals with their details.
     */
    public static function getOptions(): array
    {
        return array_map(
            fn(self $profession) => [
                'value' => $profession->value,
                'label' => $profession->getDisplayName(),
                'description' => $profession->getDescription(),
            ],
            self::cases()
        );
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }
}
