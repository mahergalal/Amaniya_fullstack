<?php

namespace App\Application\DTOs;

/**
 * Update Company Data Transfer Object
 * 
 * Encapsulates data required for updating a company profile.
 */
class UpdateCompanyDTO
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly ?string $industry = null,
        public readonly ?string $size = null,
        public readonly ?string $location = null,
        public readonly ?string $description = null,
        public readonly ?string $logoPath = null,
        public readonly ?string $city = null,
        public readonly ?string $country = null,
        public readonly ?string $address = null,
        public readonly ?string $postalCode = null,
        public readonly ?string $contactPersonName = null,
        public readonly ?string $contactPersonDesignation = null,
        public readonly ?string $contactPhone = null,
        public readonly ?string $contactEmail = null,
        public readonly ?string $websiteUrl = null,
        public readonly ?string $companyType = null
    ) {}

    /**
     * Create DTO from array.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'] ?? null,
            industry: $data['industry'] ?? null,
            size: $data['size'] ?? null,
            location: $data['location'] ?? null,
            description: $data['description'] ?? null,
            logoPath: $data['logo_path'] ?? null,
            city: $data['city'] ?? null,
            country: $data['country'] ?? null,
            address: $data['address'] ?? null,
            postalCode: $data['postal_code'] ?? null,
            contactPersonName: $data['contact_person_name'] ?? null,
            contactPersonDesignation: $data['contact_person_designation'] ?? null,
            contactPhone: $data['contact_phone'] ?? null,
            contactEmail: $data['contact_email'] ?? null,
            websiteUrl: $data['website_url'] ?? null,
            companyType: $data['company_type'] ?? null
        );
    }

    /**
     * Convert to array (excluding null values).
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'industry' => $this->industry,
            'size' => $this->size,
            'location' => $this->location,
            'description' => $this->description,
            'logo_path' => $this->logoPath,
            'city' => $this->city,
            'country' => $this->country,
            'address' => $this->address,
            'postal_code' => $this->postalCode,
            'contact_person_name' => $this->contactPersonName,
            'contact_person_designation' => $this->contactPersonDesignation,
            'contact_phone' => $this->contactPhone,
            'contact_email' => $this->contactEmail,
            'website_url' => $this->websiteUrl,
            'company_type' => $this->companyType,
        ], fn($value) => $value !== null);
    }
}
