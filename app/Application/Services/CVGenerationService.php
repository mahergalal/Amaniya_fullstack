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
    public function generatePDF(array $collectedData, int $userId, string $language = 'en'): string
    {
        try {
            // Configure Dompdf options
            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);
            // Use Arabic font for Arabic language
            $options->set('defaultFont', $language === 'ar' ? 'DejaVu Sans' : 'DejaVu Sans');

            $dompdf = new Dompdf($options);

            // Generate HTML content from collected data
            $html = $this->generateHTML($collectedData, $language);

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
    private function generateHTML(array $data, string $language = 'en'): string
    {
        $dir = $language === 'ar' ? 'rtl' : 'ltr';
        $lang = $language === 'ar' ? 'ar' : 'en';
        
        $html = '<!DOCTYPE html>
<html dir="' . $dir . '" lang="' . $lang . '">
<head>
    <meta charset="UTF-8">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #000;
            padding: 20px;
            background: #fff;
        }
        .cv-container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
        }
        .cv-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 20px;
            text-decoration: underline;
        }
        .section {
            margin-bottom: 20px;
            page-break-inside: avoid;
        }
        .section-title {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 10px;
            text-decoration: underline;
        }
        .section-content {
            padding-left: 5px;
        }
        .personal-info-row {
            display: table;
            width: 100%;
            margin-bottom: 8px;
        }
        .personal-info-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .personal-info-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            text-align: right;
        }
        .info-line {
            margin-bottom: 5px;
        }
        .info-label {
            font-weight: bold;
            display: inline;
        }
        .info-value {
            display: inline;
            margin-left: 5px;
        }
        .separator {
            margin: 0 10px;
            color: #333;
        }
        .summary-text {
            margin-top: 5px;
            text-align: justify;
        }
        .skills-list {
            margin-top: 5px;
        }
        .skill-item {
            margin-bottom: 3px;
            margin-left: 15px;
        }
        .skill-item:before {
            content: "• ";
            margin-right: 5px;
        }
        .experience-item {
            margin-bottom: 15px;
        }
        .experience-header {
            margin-bottom: 5px;
            line-height: 1.8;
        }
        .experience-company {
            display: inline;
        }
        .experience-job-title {
            display: inline;
            margin-left: 10px;
        }
        .experience-period {
            display: inline;
            margin-left: 10px;
        }
        .responsibilities {
            margin-top: 5px;
            margin-left: 15px;
        }
        .responsibility-item {
            margin-bottom: 3px;
        }
        .responsibility-item:before {
            content: "• ";
            margin-right: 5px;
        }
        .education-row {
            margin-bottom: 5px;
        }
        .education-degree {
            display: inline;
            font-weight: bold;
        }
        .blank-line {
            height: 15px;
            margin-bottom: 5px;
            border-bottom: 1px solid #ddd;
        }
        .languages-row {
            margin-bottom: 5px;
        }
        .availability-row {
            margin-bottom: 5px;
        }
        @media print {
            body { padding: 10px; }
            .section { page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="cv-container">
';

        // Personal Information Section
        $html .= $this->generatePersonalInfoSection($data, $language);

        // Professional Summary Section
        $html .= $this->generateProfessionalSummarySection($data, $language);

        // Core Skills Section
        $html .= $this->generateCoreSkillsSection($data, $language);

        // Professional Experience Section
        $html .= $this->generateProfessionalExperienceSection($data, $language);

        // Education Section
        $html .= $this->generateEducationSection($data, $language);

        // Certifications & Licenses Section
        $html .= $this->generateCertificationsSection($data, $language);

        // Technical Skills Section
        $html .= $this->generateTechnicalSkillsSection($data, $language);

        // Languages Section
        $html .= $this->generateLanguagesSection($data, $language);

        // Availability Section
        $html .= $this->generateAvailabilitySection($data, $language);

        $html .= '
    </div>
</body>
</html>';

        return $html;
    }

    /**
     * Generate Personal Information Section
     */
    private function generatePersonalInfoSection(array $data, string $language = 'en'): string
    {
        $sectionTitle = $language === 'ar' ? 'المعلومات الشخصية' : 'Personal Information';
        $fullNameLabel = $language === 'ar' ? 'الاسم الكامل:' : 'Full Name:';
        $jobTitleLabel = $language === 'ar' ? 'المسمى الوظيفي:' : 'Job Title:';
        $mobileLabel = $language === 'ar' ? 'الجوال:' : 'Mobile:';
        $emailLabel = $language === 'ar' ? 'البريد الإلكتروني:' : 'Email:';
        $locationLabel = $language === 'ar' ? 'الموقع:' : 'Location:';
        $visaStatusLabel = $language === 'ar' ? 'حالة التأشيرة:' : 'Visa Status:';
        
        $html = '<div class="section">
            <div class="section-title">' . $sectionTitle . '</div>
            <div class="section-content">';

        $fullName = trim(($data['first_name'] ?? '') . ' ' . ($data['last_name'] ?? ''));
        $mobile = trim(($data['phone_country_code'] ?? '') . ' ' . ($data['phone_number'] ?? ''));
        $location = $data['current_country'] ?? '';
        $jobTitle = $data['trade_category'] ?? '';
        $email = ''; // Email is not collected in chatbot, but we'll leave space for it
        $visaStatus = $data['visa_type'] ?? '';

        // First row: Full Name (left) | Job Title (right)
        $html .= '<div class="personal-info-row">
            <div class="personal-info-left">
                <div class="info-line">
                    <span class="info-label">' . $fullNameLabel . '</span>
                    <span class="info-value">' . htmlspecialchars($fullName) . '</span>
                </div>
            </div>
            <div class="personal-info-right">
                <div class="info-line">
                    <span class="info-label">' . $jobTitleLabel . '</span>
                    <span class="info-value">' . htmlspecialchars($jobTitle) . '</span>
                </div>
            </div>
        </div>';

        // Second row: Mobile (left) | Email (right)
        $html .= '<div class="personal-info-row">
            <div class="personal-info-left">
                <div class="info-line">
                    <span class="info-label">' . $mobileLabel . '</span>
                    <span class="info-value">' . htmlspecialchars($mobile) . '</span>
                </div>
            </div>
            <div class="personal-info-right">
                <div class="info-line">
                    <span class="info-label">' . $emailLabel . '</span>
                    <span class="info-value">' . htmlspecialchars($email) . '</span>
                </div>
            </div>
        </div>';

        // Third row: Location (left) | Visa Status (right)
        $html .= '<div class="personal-info-row">
            <div class="personal-info-left">
                <div class="info-line">
                    <span class="info-label">' . $locationLabel . '</span>
                    <span class="info-value">' . htmlspecialchars($location) . '</span>
                </div>
            </div>
            <div class="personal-info-right">
                <div class="info-line">
                    <span class="info-label">' . $visaStatusLabel . '</span>
                    <span class="info-value">' . htmlspecialchars($this->formatVisaStatus($visaStatus, $language)) . '</span>
                </div>
            </div>
        </div>';

        $html .= '</div></div>';
        return $html;
    }

    /**
     * Generate Professional Summary Section
     */
    private function generateProfessionalSummarySection(array $data, string $language = 'en'): string
    {
        $sectionTitle = $language === 'ar' ? 'الملخص المهني' : 'Professional Summary';
        
        $html = '<div class="section">
            <div class="section-title">' . $sectionTitle . '</div>
            <div class="section-content">
                <div class="summary-text">';

        // Create a professional summary from available data
        $summaryParts = [];
        
        if ($language === 'ar') {
            if (!empty($data['trade_category'])) {
                $summaryParts[] = 'خبير في ' . htmlspecialchars($data['trade_category']);
            }
            
            if (!empty($data['experience'])) {
                $summaryParts[] = 'مع ' . $data['experience'] . ' سنوات من الخبرة';
            }
            
            if (!empty($data['current_country'])) {
                $summaryParts[] = 'مقيم حاليًا في ' . htmlspecialchars($data['current_country']);
            }
        } else {
            if (!empty($data['trade_category'])) {
                $summaryParts[] = 'Experienced ' . htmlspecialchars($data['trade_category']);
            }
            
            if (!empty($data['experience'])) {
                $summaryParts[] = 'with ' . $data['experience'] . ' years of experience';
            }
            
            if (!empty($data['current_country'])) {
                $summaryParts[] = 'currently based in ' . htmlspecialchars($data['current_country']);
            }
        }

        $summary = !empty($summaryParts) ? implode(' ', $summaryParts) . '.' : '';
        $html .= htmlspecialchars($summary);

        $html .= '</div></div></div>';
        return $html;
    }

    /**
     * Generate Core Skills Section
     */
    private function generateCoreSkillsSection(array $data, string $language = 'en'): string
    {
        $sectionTitle = $language === 'ar' ? 'المهارات الأساسية' : 'Core Skills';
        
        $html = '<div class="section">
            <div class="section-title">' . $sectionTitle . '</div>
            <div class="section-content">
                <div class="skills-list">';

        $skills = $data['keyskills'] ?? [];
        
        if (!empty($skills)) {
            foreach ($skills as $skill) {
                $html .= '<div class="skill-item">' . htmlspecialchars($skill) . '</div>';
            }
        }

        $html .= '</div></div></div>';
        return $html;
    }

    /**
     * Generate Professional Experience Section
     */
    private function generateProfessionalExperienceSection(array $data, string $language = 'en'): string
    {
        $sectionTitle = $language === 'ar' ? 'الخبرة المهنية' : 'Professional Experience';
        $previousExpTitle = $language === 'ar' ? 'الخبرة السابقة (إن وجدت)' : 'Previous Experience (if any)';
        
        $html = '<div class="section">
            <div class="section-title">' . $sectionTitle . '</div>
            <div class="section-content">';

        $workExperiences = $data['work_experiences'] ?? [];
        
        // If we have work experiences array, use it
        if (!empty($workExperiences) && is_array($workExperiences)) {
            foreach ($workExperiences as $index => $exp) {
                if ($index === 0) {
                    // First experience goes in "Professional Experience"
                    $html .= $this->formatExperienceItem($exp, false, $language);
                } else {
                    // Additional experiences go in "Previous Experience" section
                }
            }
        }

        $html .= '</div></div>';

        // Previous Experience Section (if any additional experiences)
        if (!empty($workExperiences) && count($workExperiences) > 1) {
            $html .= '<div class="section">
                <div class="section-title"><em>' . $previousExpTitle . '</em></div>
                <div class="section-content">';
            
            for ($i = 1; $i < count($workExperiences); $i++) {
                $html .= $this->formatExperienceItem($workExperiences[$i], true, $language);
            }
            
            $html .= '</div></div>';
        }

        return $html;
    }

    /**
     * Format a single experience item
     */
    private function formatExperienceItem(array $exp, bool $isPrevious = false, string $language = 'en'): string
    {
        $html = '<div class="experience-item">';
        
        $companyName = $exp['employer'] ?? '';
        $jobTitle = $exp['job_title'] ?? '';
        $fromDate = $exp['from_date'] ?? '';
        $toDate = $exp['to_date'] ?? '';
        $responsibilities = $exp['responsibilities'] ?? '';

        // Experience header: Company Name | Job Title | From – To
        $html .= '<div class="experience-header">';
        
        if ($language === 'ar') {
            $html .= '<span class="experience-company">اسم الشركة: ' . htmlspecialchars($companyName) . '</span>';
            
            if (!empty($jobTitle)) {
                $html .= '<span class="experience-job-title">| المسمى الوظيفي: ' . htmlspecialchars($jobTitle) . '</span>';
            }
            
            if (!empty($fromDate) && !empty($toDate)) {
                $html .= '<span class="experience-period">| من – إلى: ' . htmlspecialchars($fromDate) . ' إلى ' . htmlspecialchars($toDate) . '</span>';
            }
        } else {
            $html .= '<span class="experience-company">Company Name: ' . htmlspecialchars($companyName) . '</span>';
            
            if (!empty($jobTitle)) {
                $html .= '<span class="experience-job-title">| Job Title: ' . htmlspecialchars($jobTitle) . '</span>';
            }
            
            if (!empty($fromDate) && !empty($toDate)) {
                $html .= '<span class="experience-period">| From – To: ' . htmlspecialchars($fromDate) . ' to ' . htmlspecialchars($toDate) . '</span>';
            }
        }
        
        $html .= '</div>';

        // Responsibilities
        if (!empty($responsibilities)) {
            $html .= '<div class="responsibilities">';
            if ($language === 'ar') {
                if ($isPrevious) {
                    $html .= '<div><strong>المسؤوليات / الإنجازات:</strong></div>';
                } else {
                    $html .= '<div><strong>المسؤوليات الرئيسية / الإنجازات:</strong></div>';
                }
            } else {
                if ($isPrevious) {
                    $html .= '<div><strong>Responsibilities / Achievements:</strong></div>';
                } else {
                    $html .= '<div><strong>Main Responsibilities / Achievements:</strong></div>';
                }
            }
            
            // Split responsibilities by newlines or bullet points
            $responsibilityList = preg_split('/[\n\r•\-]+/', $responsibilities, -1, PREG_SPLIT_NO_EMPTY);
            
            foreach ($responsibilityList as $resp) {
                $resp = trim($resp);
                if (!empty($resp)) {
                    $html .= '<div class="responsibility-item">' . htmlspecialchars($resp) . '</div>';
                }
            }
            
            $html .= '</div>';
        }

        $html .= '</div>';
        return $html;
    }

    /**
     * Generate Education Section
     */
    private function generateEducationSection(array $data, string $language = 'en'): string
    {
        $sectionTitle = $language === 'ar' ? 'التعليم' : 'Education';
        
        $html = '<div class="section">
            <div class="section-title">' . $sectionTitle . '</div>
            <div class="section-content">
                <div class="education-row">';

        $degree = $data['education_degree'] ?? '';
        $university = $data['education_university'] ?? '';
        $year = $data['education_year'] ?? '';

        if (!empty($degree) || !empty($university) || !empty($year)) {
            if ($language === 'ar') {
                $html .= '<span class="education-degree">الدرجة / المؤهل: ' . htmlspecialchars($degree) . '</span>';
                
                if (!empty($university)) {
                    $html .= '<span class="separator">|</span>';
                    $html .= '<span>الجامعة / المعهد: ' . htmlspecialchars($university) . '</span>';
                }
                
                if (!empty($year)) {
                    $html .= '<span class="separator">|</span>';
                    $html .= '<span>السنة: ' . htmlspecialchars($year) . '</span>';
                }
            } else {
                $html .= '<span class="education-degree">Degree / Qualification: ' . htmlspecialchars($degree) . '</span>';
                
                if (!empty($university)) {
                    $html .= '<span class="separator">|</span>';
                    $html .= '<span>University / Institute: ' . htmlspecialchars($university) . '</span>';
                }
                
                if (!empty($year)) {
                    $html .= '<span class="separator">|</span>';
                    $html .= '<span>Year: ' . htmlspecialchars($year) . '</span>';
                }
            }
        } else {
            // Show blank lines if no education data
            $html .= '<div class="blank-line"></div>';
        }

        $html .= '</div></div></div>';
        return $html;
    }

    /**
     * Generate Certifications & Licenses Section
     */
    private function generateCertificationsSection(array $data, string $language = 'en'): string
    {
        $sectionTitle = $language === 'ar' ? 'الشهادات والتراخيص' : 'Certifications & Licenses';
        
        $html = '<div class="section">
            <div class="section-title">' . $sectionTitle . '</div>
            <div class="section-content">';

        // Show blank lines for certifications (not collected in chatbot)
        for ($i = 0; $i < 3; $i++) {
            $html .= '<div class="blank-line"></div>';
        }

        $html .= '</div></div>';
        return $html;
    }

    /**
     * Generate Technical Skills Section
     */
    private function generateTechnicalSkillsSection(array $data, string $language = 'en'): string
    {
        $sectionTitle = $language === 'ar' ? 'المهارات التقنية' : 'Technical Skills';
        
        $html = '<div class="section">
            <div class="section-title">' . $sectionTitle . '</div>
            <div class="section-content">
                <div class="skills-list">';

        // Use keyskills as technical skills (same as core skills in this case)
        $skills = $data['keyskills'] ?? [];
        
        if (!empty($skills)) {
            foreach ($skills as $skill) {
                $html .= '<div class="skill-item">' . htmlspecialchars($skill) . '</div>';
            }
        }

        $html .= '</div></div></div>';
        return $html;
    }

    /**
     * Generate Languages Section
     */
    private function generateLanguagesSection(array $data, string $language = 'en'): string
    {
        $sectionTitle = $language === 'ar' ? 'اللغات' : 'Languages';
        $arabicLabel = $language === 'ar' ? 'العربية:' : 'Arabic:';
        $englishLabel = $language === 'ar' ? 'الإنجليزية:' : 'English:';
        $otherLabel = $language === 'ar' ? 'أخرى:' : 'Other:';
        
        $html = '<div class="section">
            <div class="section-title">' . $sectionTitle . '</div>
            <div class="section-content">';

        $languages = $data['languages'] ?? [];
        
        // Extract Arabic, English, and Other from languages array
        $arabic = '';
        $english = '';
        $other = [];

        if (!empty($languages) && is_array($languages)) {
            foreach ($languages as $lang) {
                $langLower = strtolower($lang);
                if (strpos($langLower, 'arabic') !== false) {
                    $arabic = $lang;
                } elseif (strpos($langLower, 'english') !== false) {
                    $english = $lang;
                } else {
                    $other[] = $lang;
                }
            }
        }

        $html .= '<div class="languages-row">';
        $html .= '<span class="info-label">' . $arabicLabel . '</span>';
        $html .= '<span class="info-value">' . htmlspecialchars($arabic) . '</span>';
        $html .= '</div>';

        $html .= '<div class="languages-row">';
        $html .= '<span class="info-label">' . $englishLabel . '</span>';
        $html .= '<span class="info-value">' . htmlspecialchars($english) . '</span>';
        $html .= '</div>';

        $html .= '<div class="languages-row">';
        $html .= '<span class="info-label">' . $otherLabel . '</span>';
        $html .= '<span class="info-value">' . htmlspecialchars(implode(', ', $other)) . '</span>';
        $html .= '</div>';

        $html .= '</div></div>';
        return $html;
    }

    /**
     * Generate Availability Section
     */
    private function generateAvailabilitySection(array $data, string $language = 'en'): string
    {
        $sectionTitle = $language === 'ar' ? 'التوفر' : 'Availability';
        $availableLabel = $language === 'ar' ? 'متاح للانضمام:' : 'Available to Join:';
        
        $html = '<div class="section">
            <div class="section-title">' . $sectionTitle . '</div>
            <div class="section-content">';

        $availableToJoin = $this->formatBoolean($data['can_join_within_30_days'] ?? null, $language);

        $html .= '<div class="availability-row">';
        $html .= '<span class="info-label">' . $availableLabel . '</span>';
        $html .= '<span class="info-value">' . htmlspecialchars($availableToJoin) . '</span>';
        $html .= '</div>';

        $html .= '</div></div>';
        return $html;
    }

    /**
     * Format boolean value
     */
    private function formatBoolean(?bool $value, string $language = 'en'): string
    {
        if ($value === null) {
            return '';
        }
        if ($language === 'ar') {
            return $value ? 'نعم' : 'لا';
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

    /**
     * Format visa status
     */
    private function formatVisaStatus(string $value, string $language = 'en'): string
    {
        if (empty($value) || $value === 'n/a' || $value === 'N/A') {
            return 'N/A';
        }
        if ($language === 'ar') {
            // Translate visa types to Arabic
            $visaTypes = [
                'employment' => 'تأشيرة عمل',
                'visit' => 'تأشيرة زيارة',
                'other' => 'أخرى',
            ];
            $valueLower = strtolower($value);
            return $visaTypes[$valueLower] ?? ucfirst($value);
        }
        return ucfirst($value);
    }
}

