<?php

namespace App\Application\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class CVGenerationService
{
    /**
     * Generate PDF CV from collected chatbot data
     */
    public function generatePDF(array $collectedData, int $userId): string
    {
        try {
            // Configure Dompdf options
            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');

            $dompdf = new Dompdf($options);

            // Generate HTML content from collected data
            $html = $this->generateHTML($collectedData);

            // Load HTML into Dompdf
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();

            // Generate filename
            $filename = 'cv_' . $userId . '_' . time() . '.pdf';
            $path = 'cvs/' . $filename;

            // Save PDF to storage
            Storage::disk('public')->put($path, $dompdf->output());

            return $path;
        } catch (\Exception $e) {
            Log::error('CV Generation Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $userId,
            ]);
            throw $e;
        }
    }

    /**
     * Generate HTML content for CV
     */
    private function generateHTML(array $data): string
    {
        $html = '<!DOCTYPE html>
<html dir="ltr" lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            color: #333;
            padding: 20px;
            background: #fff;
        }
        .cv-container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
        }
        .header {
            text-align: center;
            border-bottom: 3px solid #2563eb;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #2563eb;
            font-size: 28px;
            margin-bottom: 10px;
        }
        .header .contact-info {
            font-size: 11px;
            color: #666;
            margin-top: 10px;
        }
        .section {
            margin-bottom: 25px;
            page-break-inside: avoid;
        }
        .section-title {
            background: #2563eb;
            color: white;
            padding: 8px 15px;
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 15px;
            border-radius: 4px;
        }
        .section-content {
            padding: 0 15px;
        }
        .info-row {
            display: flex;
            margin-bottom: 10px;
            padding: 8px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-label {
            font-weight: bold;
            width: 200px;
            color: #374151;
        }
        .info-value {
            flex: 1;
            color: #1f2937;
        }
        .skills-list, .languages-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }
        .skill-tag, .language-tag {
            background: #e0e7ff;
            color: #3730a3;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 11px;
        }
        .two-column {
            display: flex;
            gap: 20px;
        }
        .column {
            flex: 1;
        }
        @media print {
            body { padding: 10px; }
            .section { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="cv-container">
        <div class="header">
            <h1>' . htmlspecialchars(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? '')) . '</h1>
            <div class="contact-info">
                ' . $this->formatContactInfo($data) . '
            </div>
        </div>';

        // Personal Information Section
        $html .= $this->generatePersonalInfoSection($data);

        // Job Information Section
        $html .= $this->generateJobInfoSection($data);

        // Work Details Section
        $html .= $this->generateWorkDetailsSection($data);

        // Skills Section
        $html .= $this->generateSkillsSection($data);

        // Languages Section
        $html .= $this->generateLanguagesSection($data);

        $html .= '
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Format contact information
     */
    private function formatContactInfo(array $data): string
    {
        $info = [];
        
        if (!empty($data['phone_number'])) {
            $phone = ($data['phone_country_code'] ?? '') . ' ' . $data['phone_number'];
            $info[] = '📱 ' . htmlspecialchars($phone);
        }
        
        if (!empty($data['current_country'])) {
            $info[] = '📍 ' . htmlspecialchars($data['current_country']);
        }
        
        if (!empty($data['nationality'])) {
            $info[] = '🌍 ' . htmlspecialchars($data['nationality']);
        }

        return implode(' | ', $info);
    }

    /**
     * Generate Personal Information Section
     */
    private function generatePersonalInfoSection(array $data): string
    {
        $html = '<div class="section">
            <div class="section-title">Personal Information</div>
            <div class="section-content">';

        $fields = [
            'Full Name' => ($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''),
            'Nationality' => $data['nationality'] ?? '',
            'Date of Birth' => $data['birth_date'] ?? '',
            'Marital Status' => $this->formatMaritalStatus($data['marital_status'] ?? ''),
            // Passport fields removed as requested
            'Current Location' => $data['current_country'] ?? '',
            'Contact Number' => ($data['phone_country_code'] ?? '') . ' ' . ($data['phone_number'] ?? ''),
        ];

        foreach ($fields as $label => $value) {
            if (!empty($value)) {
                $html .= '<div class="info-row">
                    <div class="info-label">' . htmlspecialchars($label) . ':</div>
                    <div class="info-value">' . htmlspecialchars($value) . '</div>
                </div>';
            }
        }

        $html .= '</div></div>';
        return $html;
    }

    /**
     * Generate Job Information Section
     */
    private function generateJobInfoSection(array $data): string
    {
        $html = '<div class="section">
            <div class="section-title">Job Information</div>
            <div class="section-content">';

        $fields = [
            'Trade / Category' => $data['trade_category'] ?? '',
            'Years of Experience' => ($data['experience'] ?? '') . ' years',
            'Previous Employer' => $data['previous_employer'] ?? ($data['has_previous_work'] ? 'N/A' : 'No previous work'),
            'Country of Experience' => $data['country_of_experience'] ?? '',
        ];

        foreach ($fields as $label => $value) {
            if (!empty($value)) {
                $html .= '<div class="info-row">
                    <div class="info-label">' . htmlspecialchars($label) . ':</div>
                    <div class="info-value">' . htmlspecialchars($value) . '</div>
                </div>';
            }
        }

        // Skills are rendered only in the dedicated Skills section to avoid duplicates

        $html .= '</div></div>';
        return $html;
    }

    /**
     * Generate Work Details Section
     */
    private function generateWorkDetailsSection(array $data): string
    {
        $html = '<div class="section">
            <div class="section-title">Work Details</div>
            <div class="section-content">';

        $fields = [
            'Working Hours Ability' => $this->formatBoolean($data['working_hours_ability'] ?? null),
            'Overtime Acceptance' => $this->formatBoolean($data['overtime_acceptance'] ?? null),
            'Accommodation Provided' => $this->formatAccommodation($data['accommodation_provided'] ?? ''),
            'Food Provided' => $this->formatFood($data['food_provided'] ?? ''),
            'Driving License' => $this->formatBoolean($data['has_driver_license'] ?? null),
            'Visa Type' => $data['visa_type'] ?? '',
            'Can Join Within 30 Days' => $this->formatBoolean($data['can_join_within_30_days'] ?? null),
            'Expected Salary (AED)' => !empty($data['expected_salary']) ? number_format($data['expected_salary']) . ' AED' : '',
        ];

        foreach ($fields as $label => $value) {
            if (!empty($value) || $value === 'No') {
                $html .= '<div class="info-row">
                    <div class="info-label">' . htmlspecialchars($label) . ':</div>
                    <div class="info-value">' . htmlspecialchars($value) . '</div>
                </div>';
            }
        }

        $html .= '</div></div>';
        return $html;
    }

    /**
     * Generate Skills Section
     */
    private function generateSkillsSection(array $data): string
    {
        if (empty($data['keyskills']) && empty($data['basic_skills'])) {
            return '';
        }

        $html = '<div class="section">
            <div class="section-title">Skills</div>
            <div class="section-content">
                <div class="skills-list">';

        // Use keyskills (which now includes all skills)
        $skills = $data['keyskills'] ?? [];

        foreach ($skills as $skill) {
            $html .= '<span class="skill-tag">' . htmlspecialchars($skill) . '</span>';
        }

        $html .= '</div></div></div>';
        return $html;
    }

    /**
     * Generate Languages Section
     */
    private function generateLanguagesSection(array $data): string
    {
        if (empty($data['languages']) || !is_array($data['languages'])) {
            return '';
        }

        $html = '<div class="section">
            <div class="section-title">Languages</div>
            <div class="section-content">
                <div class="languages-list">';

        foreach ($data['languages'] as $language) {
            $html .= '<span class="language-tag">' . htmlspecialchars($language) . '</span>';
        }

        $html .= '</div></div></div>';
        return $html;
    }

    /**
     * Format boolean value
     */
    private function formatBoolean(?bool $value): string
    {
        if ($value === null) {
            return '';
        }
        return $value ? 'Yes' : 'No';
    }

    /**
     * Format marital status
     */
    private function formatMaritalStatus(string $status): string
    {
        $statuses = [
            'single' => 'Single',
            'married' => 'Married',
            'divorced' => 'Divorced',
            'widowed' => 'Widowed',
        ];
        return $statuses[$status] ?? ucfirst($status);
    }

    /**
     * Format accommodation
     */
    private function formatAccommodation(string $value): string
    {
        if ($value === 'company') {
            return 'From Company';
        } elseif ($value === 'not_required') {
            return 'Not Required';
        }
        return ucfirst($value);
    }

    /**
     * Format food
     */
    private function formatFood(string $value): string
    {
        if ($value === 'company') {
            return 'From Company';
        } elseif ($value === 'not_required') {
            return 'Not Required';
        }
        return ucfirst($value);
    }
}

