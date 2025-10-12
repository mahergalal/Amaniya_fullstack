<?php

namespace App\Enums;

enum Interest: string
{
    // Technology & Development
    case WEB_DEVELOPMENT = 'web_development';
    case MOBILE_DEVELOPMENT = 'mobile_development';
    case GAME_DEVELOPMENT = 'game_development';
    case ARTIFICIAL_INTELLIGENCE = 'artificial_intelligence';
    case MACHINE_LEARNING = 'machine_learning';
    case DATA_SCIENCE = 'data_science';
    case BLOCKCHAIN = 'blockchain';
    case CYBERSECURITY = 'cybersecurity';
    case CLOUD_COMPUTING = 'cloud_computing';
    case DEVOPS = 'devops';
    case IOT = 'iot';
    case AR_VR = 'ar_vr';
    case QUANTUM_COMPUTING = 'quantum_computing';

    // Business & Entrepreneurship
    case STARTUPS = 'startups';
    case ENTREPRENEURSHIP = 'entrepreneurship';
    case BUSINESS_DEVELOPMENT = 'business_development';
    case PRODUCT_MANAGEMENT = 'product_management';
    case STRATEGY = 'strategy';
    case CONSULTING = 'consulting';
    case INVESTMENT = 'investment';
    case VENTURE_CAPITAL = 'venture_capital';
    case E_COMMERCE = 'e_commerce';
    case SAAS = 'saas';

    // Design & Creative
    case UI_UX_DESIGN = 'ui_ux_design';
    case GRAPHIC_DESIGN = 'graphic_design';
    case BRANDING = 'branding';
    case DIGITAL_ART = 'digital_art';
    case PHOTOGRAPHY = 'photography';
    case VIDEO_PRODUCTION = 'video_production';
    case ANIMATION = 'animation';
    case GAME_DESIGN = 'game_design';
    case INTERIOR_DESIGN = 'interior_design';
    case FASHION_DESIGN = 'fashion_design';

    // Marketing & Communication
    case DIGITAL_MARKETING = 'digital_marketing';
    case CONTENT_CREATION = 'content_creation';
    case SOCIAL_MEDIA = 'social_media';
    case BRAND_MARKETING = 'brand_marketing';
    case INFLUENCER_MARKETING = 'influencer_marketing';
    case PR = 'pr';
    case COMMUNICATION = 'communication';
    case JOURNALISM = 'journalism';
    case COPYWRITING = 'copywriting';
    case SEO_MARKETING = 'seo_marketing';

    // Finance & Economics
    case FINANCIAL_TECHNOLOGY = 'financial_technology';
    case INVESTMENT_BANKING = 'investment_banking';
    case PERSONAL_FINANCE = 'personal_finance';
    case CRYPTOCURRENCY = 'cryptocurrency';
    case TRADING = 'trading';
    case ECONOMICS = 'economics';
    case RISK_MANAGEMENT = 'risk_management';
    case INSURANCE = 'insurance';
    case REAL_ESTATE = 'real_estate';
    case WEALTH_MANAGEMENT = 'wealth_management';

    // Healthcare & Life Sciences
    case HEALTHCARE_TECH = 'healthcare_tech';
    case BIOTECHNOLOGY = 'biotechnology';
    case PHARMACEUTICALS = 'pharmaceuticals';
    case MEDICAL_RESEARCH = 'medical_research';
    case PUBLIC_HEALTH = 'public_health';
    case MENTAL_HEALTH = 'mental_health';
    case FITNESS = 'fitness';
    case NUTRITION = 'nutrition';
    case WELLNESS = 'wellness';

    // Education & Learning
    case EDUCATION_TECHNOLOGY = 'education_technology';
    case ONLINE_LEARNING = 'online_learning';
    case TRAINING = 'training';
    case CURRICULUM_DEVELOPMENT = 'curriculum_development';
    case LANGUAGE_LEARNING = 'language_learning';
    case TEACHING = 'teaching';
    case RESEARCH = 'research';
    case ACADEMIA = 'academia';

    // Sustainability & Environment
    case SUSTAINABILITY = 'sustainability';
    case CLEAN_ENERGY = 'clean_energy';
    case ENVIRONMENTAL_SCIENCE = 'environmental_science';
    case CLIMATE_CHANGE = 'climate_change';
    case GREEN_TECHNOLOGY = 'green_technology';
    case RECYCLING = 'recycling';
    case CONSERVATION = 'conservation';

    // Entertainment & Media
    case GAMING = 'gaming';
    case STREAMING = 'streaming';
    case PODCASTING = 'podcasting';
    case MUSIC_PRODUCTION = 'music_production';
    case FILM_PRODUCTION = 'film_production';
    case ENTERTAINMENT_TECH = 'entertainment_tech';
    case SPORTS_TECH = 'sports_tech';

    // Travel & Hospitality
    case TRAVEL_TECH = 'travel_tech';
    case HOSPITALITY = 'hospitality';
    case TOURISM = 'tourism';
    case HOTEL_MANAGEMENT = 'hotel_management';
    case EVENT_MANAGEMENT = 'event_management';

    // Transportation & Logistics
    case AUTOMOTIVE_TECH = 'automotive_tech';
    case AUTONOMOUS_VEHICLES = 'autonomous_vehicles';
    case LOGISTICS = 'logistics';
    case SUPPLY_CHAIN = 'supply_chain';
    case SHIPPING = 'shipping';

    // Agriculture & Food Tech
    case AGRICULTURE_TECH = 'agriculture_tech';
    case FOOD_TECHNOLOGY = 'food_technology';
    case SUSTAINABLE_FARMING = 'sustainable_farming';
    case FOOD_SAFETY = 'food_safety';

    // Manufacturing & Industrial
    case INDUSTRIAL_AUTOMATION = 'industrial_automation';
    case ROBOTICS = 'robotics';
    case MANUFACTURING = 'manufacturing';
    case QUALITY_CONTROL = 'quality_control';
    case PROCUREMENT = 'procurement';

    // Government & Public Sector
    case GOVERNMENT_TECH = 'government_tech';
    case PUBLIC_POLICY = 'public_policy';
    case CIVIC_TECH = 'civic_tech';
    case URBAN_PLANNING = 'urban_planning';
    case LAW_ENFORCEMENT_TECH = 'law_enforcement_tech';

    // Non-Profit & Social Impact
    case SOCIAL_IMPACT = 'social_impact';
    case NON_PROFIT = 'non_profit';
    case CHARITY_WORK = 'charity_work';
    case COMMUNITY_DEVELOPMENT = 'community_development';
    case HUMANITARIAN_WORK = 'humanitarian_work';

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
            self::WEB_DEVELOPMENT => 'Web Development',
            self::MOBILE_DEVELOPMENT => 'Mobile Development',
            self::GAME_DEVELOPMENT => 'Game Development',
            self::ARTIFICIAL_INTELLIGENCE => 'Artificial Intelligence',
            self::MACHINE_LEARNING => 'Machine Learning',
            self::DATA_SCIENCE => 'Data Science',
            self::BLOCKCHAIN => 'Blockchain',
            self::CYBERSECURITY => 'Cybersecurity',
            self::CLOUD_COMPUTING => 'Cloud Computing',
            self::DEVOPS => 'DevOps',
            self::IOT => 'Internet of Things (IoT)',
            self::AR_VR => 'Augmented & Virtual Reality (AR/VR)',
            self::QUANTUM_COMPUTING => 'Quantum Computing',
            self::STARTUPS => 'Startups',
            self::ENTREPRENEURSHIP => 'Entrepreneurship',
            self::BUSINESS_DEVELOPMENT => 'Business Development',
            self::PRODUCT_MANAGEMENT => 'Product Management',
            self::STRATEGY => 'Strategy',
            self::CONSULTING => 'Consulting',
            self::INVESTMENT => 'Investment',
            self::VENTURE_CAPITAL => 'Venture Capital',
            self::E_COMMERCE => 'E-commerce',
            self::SAAS => 'Software as a Service (SaaS)',
            self::UI_UX_DESIGN => 'UI/UX Design',
            self::GRAPHIC_DESIGN => 'Graphic Design',
            self::BRANDING => 'Branding',
            self::DIGITAL_ART => 'Digital Art',
            self::PHOTOGRAPHY => 'Photography',
            self::VIDEO_PRODUCTION => 'Video Production',
            self::ANIMATION => 'Animation',
            self::GAME_DESIGN => 'Game Design',
            self::INTERIOR_DESIGN => 'Interior Design',
            self::FASHION_DESIGN => 'Fashion Design',
            self::DIGITAL_MARKETING => 'Digital Marketing',
            self::CONTENT_CREATION => 'Content Creation',
            self::SOCIAL_MEDIA => 'Social Media',
            self::BRAND_MARKETING => 'Brand Marketing',
            self::INFLUENCER_MARKETING => 'Influencer Marketing',
            self::PR => 'Public Relations (PR)',
            self::COMMUNICATION => 'Communication',
            self::JOURNALISM => 'Journalism',
            self::COPYWRITING => 'Copywriting',
            self::SEO_MARKETING => 'SEO Marketing',
            self::FINANCIAL_TECHNOLOGY => 'Financial Technology (FinTech)',
            self::INVESTMENT_BANKING => 'Investment Banking',
            self::PERSONAL_FINANCE => 'Personal Finance',
            self::CRYPTOCURRENCY => 'Cryptocurrency',
            self::TRADING => 'Trading',
            self::ECONOMICS => 'Economics',
            self::RISK_MANAGEMENT => 'Risk Management',
            self::INSURANCE => 'Insurance',
            self::REAL_ESTATE => 'Real Estate',
            self::WEALTH_MANAGEMENT => 'Wealth Management',
            self::HEALTHCARE_TECH => 'Healthcare Technology',
            self::BIOTECHNOLOGY => 'Biotechnology',
            self::PHARMACEUTICALS => 'Pharmaceuticals',
            self::MEDICAL_RESEARCH => 'Medical Research',
            self::PUBLIC_HEALTH => 'Public Health',
            self::MENTAL_HEALTH => 'Mental Health',
            self::FITNESS => 'Fitness',
            self::NUTRITION => 'Nutrition',
            self::WELLNESS => 'Wellness',
            self::EDUCATION_TECHNOLOGY => 'Education Technology (EdTech)',
            self::ONLINE_LEARNING => 'Online Learning',
            self::TRAINING => 'Training',
            self::CURRICULUM_DEVELOPMENT => 'Curriculum Development',
            self::LANGUAGE_LEARNING => 'Language Learning',
            self::TEACHING => 'Teaching',
            self::RESEARCH => 'Research',
            self::ACADEMIA => 'Academia',
            self::SUSTAINABILITY => 'Sustainability',
            self::CLEAN_ENERGY => 'Clean Energy',
            self::ENVIRONMENTAL_SCIENCE => 'Environmental Science',
            self::CLIMATE_CHANGE => 'Climate Change',
            self::GREEN_TECHNOLOGY => 'Green Technology',
            self::RECYCLING => 'Recycling',
            self::CONSERVATION => 'Conservation',
            self::GAMING => 'Gaming',
            self::STREAMING => 'Streaming',
            self::PODCASTING => 'Podcasting',
            self::MUSIC_PRODUCTION => 'Music Production',
            self::FILM_PRODUCTION => 'Film Production',
            self::ENTERTAINMENT_TECH => 'Entertainment Technology',
            self::SPORTS_TECH => 'Sports Technology',
            self::TRAVEL_TECH => 'Travel Technology',
            self::HOSPITALITY => 'Hospitality',
            self::TOURISM => 'Tourism',
            self::HOTEL_MANAGEMENT => 'Hotel Management',
            self::EVENT_MANAGEMENT => 'Event Management',
            self::AUTOMOTIVE_TECH => 'Automotive Technology',
            self::AUTONOMOUS_VEHICLES => 'Autonomous Vehicles',
            self::LOGISTICS => 'Logistics',
            self::SUPPLY_CHAIN => 'Supply Chain',
            self::SHIPPING => 'Shipping',
            self::AGRICULTURE_TECH => 'Agriculture Technology',
            self::FOOD_TECHNOLOGY => 'Food Technology',
            self::SUSTAINABLE_FARMING => 'Sustainable Farming',
            self::FOOD_SAFETY => 'Food Safety',
            self::INDUSTRIAL_AUTOMATION => 'Industrial Automation',
            self::ROBOTICS => 'Robotics',
            self::MANUFACTURING => 'Manufacturing',
            self::QUALITY_CONTROL => 'Quality Control',
            self::PROCUREMENT => 'Procurement',
            self::GOVERNMENT_TECH => 'Government Technology',
            self::PUBLIC_POLICY => 'Public Policy',
            self::CIVIC_TECH => 'Civic Technology',
            self::URBAN_PLANNING => 'Urban Planning',
            self::LAW_ENFORCEMENT_TECH => 'Law Enforcement Technology',
            self::SOCIAL_IMPACT => 'Social Impact',
            self::NON_PROFIT => 'Non-Profit',
            self::CHARITY_WORK => 'Charity Work',
            self::COMMUNITY_DEVELOPMENT => 'Community Development',
            self::HUMANITARIAN_WORK => 'Humanitarian Work',
        };
    }

    public static function getOptions(): array
    {
        return array_map(function (self $interest) {
            return [
                'value' => $interest->value,
                'label' => $interest->getLabel()
            ];
        }, self::cases());
    }
}
