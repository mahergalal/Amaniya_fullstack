<?php

namespace App\Enums;

/**
 * Job Category Enum
 * 
 * Defines the different categories of jobs available in the platform.
 * These categories help organize jobs and improve search functionality.
 * 
 * @OA\Schema(
 *     schema="JobCategory",
 *     type="string",
 *     enum={"top_management", "accounts_tax", "banking_financial", "construction", "hr_industrial", "it_software", "sales_business", "marketing", "healthcare", "education", "engineering", "customer_service"},
 *     description="Categories of jobs available in the platform",
 *     example="it_software"
 * )
 */
enum JobCategory: string
{
    case TOP_MANAGEMENT = 'top_management';
    case ACCOUNTS_TAX = 'accounts_tax';
    case BANKING_FINANCIAL = 'banking_financial';
    case CONSTRUCTION = 'construction';
    case HR_INDUSTRIAL = 'hr_industrial';
    case IT_SOFTWARE = 'it_software';
    case SALES_BUSINESS = 'sales_business';
    case MARKETING = 'marketing';
    case HEALTHCARE = 'healthcare';
    case EDUCATION = 'education';
    case ENGINEERING = 'engineering';
    case CUSTOMER_SERVICE = 'customer_service';

    /**
     * Get all job category values as an array.
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Get the display name for the job category.
     */
    public function getDisplayName(): string
    {
        return match ($this) {
            self::TOP_MANAGEMENT => 'Top Management',
            self::ACCOUNTS_TAX => 'Accounts / Tax',
            self::BANKING_FINANCIAL => 'Banking / Financial Services',
            self::CONSTRUCTION => 'Construction',
            self::HR_INDUSTRIAL => 'HR / Industrial Relations',
            self::IT_SOFTWARE => 'IT / Software',
            self::SALES_BUSINESS => 'Sales / Business Development',
            self::MARKETING => 'Marketing',
            self::HEALTHCARE => 'Healthcare',
            self::EDUCATION => 'Education',
            self::ENGINEERING => 'Engineering',
            self::CUSTOMER_SERVICE => 'Customer Service',
        };
    }

    /**
     * Get the description for the job category.
     */
    public function getDescription(): string
    {
        return match ($this) {
            self::TOP_MANAGEMENT => 'Executive and senior management positions',
            self::ACCOUNTS_TAX => 'Accounting, finance, and tax-related positions',
            self::BANKING_FINANCIAL => 'Banking, investment, and financial services',
            self::CONSTRUCTION => 'Construction, engineering, and infrastructure',
            self::HR_INDUSTRIAL => 'Human resources and industrial relations',
            self::IT_SOFTWARE => 'Information technology and software development',
            self::SALES_BUSINESS => 'Sales, business development, and client relations',
            self::MARKETING => 'Marketing, advertising, and brand management',
            self::HEALTHCARE => 'Healthcare, medical, and wellness positions',
            self::EDUCATION => 'Teaching, training, and educational services',
            self::ENGINEERING => 'Engineering, technical, and design roles',
            self::CUSTOMER_SERVICE => 'Customer support and service positions',
        };
    }

    /**
     * Get popular categories for quick filtering.
     */
    public static function getPopularCategories(): array
    {
        return [
            self::IT_SOFTWARE,
            self::SALES_BUSINESS,
            self::MARKETING,
            self::HEALTHCARE,
            self::EDUCATION,
            self::ENGINEERING,
            self::CUSTOMER_SERVICE,
            self::ACCOUNTS_TAX,
        ];
    }

    /**
     * Get categories suitable for entry-level positions.
     */
    public static function getEntryLevelCategories(): array
    {
        return [
            self::CUSTOMER_SERVICE,
            self::SALES_BUSINESS,
            self::MARKETING,
            self::EDUCATION,
        ];
    }

    /**
     * Get categories suitable for experienced professionals.
     */
    public static function getProfessionalCategories(): array
    {
        return [
            self::TOP_MANAGEMENT,
            self::IT_SOFTWARE,
            self::ENGINEERING,
            self::HEALTHCARE,
            self::BANKING_FINANCIAL,
            self::ACCOUNTS_TAX,
        ];
    }

    /**
     * Get enum values for validation rules.
     */
    public static function getValidationRule(): string
    {
        return 'in:' . implode(',', self::values());
    }
}
