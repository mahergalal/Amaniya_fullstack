<?php

namespace App\Application\Services;

use App\Infrastructure\Services\OpenAIService;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;

class CVParseService
{
    public function __construct(
        private readonly OpenAIService $openAIService
    ) {}

    /**
     * Parse CV file and extract structured data
     */
    public function parseCV(UploadedFile $cvFile): array
    {
        try {
            // Let OpenAI read the PDF file directly and return structured data
            return $this->parseCVWithOpenAI($cvFile);
        } catch (\Exception $e) {
            Log::error('CV Parse Service Error', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Let OpenAI read the uploaded file (PDF, Word, or text) and extract structured data
     */
    private function parseCVWithOpenAI(UploadedFile $cvFile): array
    {
        $prompt = "
You are an expert CV/resume parser. Your task is to carefully read the CV text below and extract ALL available information. Be thorough and extract as much information as possible.

CRITICAL INSTRUCTIONS:
1. Read the ENTIRE CV text carefully
2. Extract EVERY piece of information you can find
3. Do NOT skip any sections - extract everything available
4. For missing information, use null (not empty strings)
5. Return ONLY valid JSON - no explanations, no markdown, just pure JSON

EXTRACT THE FOLLOWING INFORMATION (be thorough):

1. PERSONAL INFORMATION (extract all available):
   - Full Name: Split into first_name and last_name
   - Phone Number: Extract phone_number and phone_country_code (e.g., +966, +971, +1)
   - Email: Extract email address
   - Nationality: Extract nationality/citizenship
   - Current Country: Extract current country of residence
   - Date of Birth: Extract in YYYY-MM-DD format if available
   - Gender: Extract if mentioned (male/female/other)

2. PROFESSIONAL INFORMATION (extract all):
   - Years of Experience: Calculate total years from all work experiences
   - Key Skills: Extract ALL skills mentioned (technical, soft skills, tools, technologies, programming languages, etc.)
   - Current/Last Position: Extract current or most recent job title
   - Work Experiences: Extract ALL work experiences with:
     * job_title (required)
     * company_name (required)
     * company_industry (if mentioned)
     * job_location or city (if mentioned)
     * start_date (YYYY-MM-DD format, estimate if only year given)
     * end_date (YYYY-MM-DD or null if current)
     * is_current_job (true if current/present, false otherwise)
     * description (job responsibilities and achievements)

3. EDUCATION (extract all education records):
   - Highest Education Level: Determine from all education (basic/masters/doctorate)
   - Course/Program: Extract degree program name
   - Specialization: Extract major/specialization
   - Institute Location: Extract university/institute location
   - Education Records: Extract ALL education entries with:
     * education_level (e.g., Bachelor's, Master's, PhD, Diploma)
     * university (university/institute name)
     * major (field of study)
     * education_country (country where education was obtained)
     * graduation_date (YYYY-MM-DD format if available)

4. ADDITIONAL INFORMATION:
   - Languages: Extract ALL languages mentioned
   - Certifications: Extract ALL certifications, licenses, or professional qualifications
   - Driving License: Extract if mentioned (true/false/null)
   - Visa Status: Extract if mentioned
   - Professional Summary/Bio: Extract professional summary, objective, or bio section

OUTPUT FORMAT - Return ONLY this JSON structure (no markdown, no code blocks):
{
  \"first_name\": \"string or null\",
  \"last_name\": \"string or null\",
  \"phone_number\": \"string or null\",
  \"phone_country_code\": \"string or null\",
  \"email\": \"string or null\",
  \"nationality\": \"string or null\",
  \"current_country\": \"string or null\",
  \"birth_date\": \"YYYY-MM-DD or null\",
  \"gender\": \"male|female|other or null\",
  \"experience\": number or null,
  \"keyskills\": [\"skill1\", \"skill2\", \"skill3\"],
  \"current_position\": \"string or null\",
  \"work_experiences\": [{
    \"job_title\": \"string\",
    \"company_name\": \"string\",
    \"company_industry\": \"string or null\",
    \"job_location\": \"string or null\",
    \"city\": \"string or null\",
    \"start_date\": \"YYYY-MM-DD\",
    \"end_date\": \"YYYY-MM-DD or null\",
    \"is_current_job\": boolean,
    \"description\": \"string or null\"
  }],
  \"highest_education\": \"basic|masters|doctorate or null\",
  \"course\": \"string or null\",
  \"specialization\": \"string or null\",
  \"institute_location\": \"string or null\",
  \"education_records\": [{
    \"education_level\": \"string\",
    \"university\": \"string\",
    \"major\": \"string\",
    \"education_country\": \"string\",
    \"graduation_date\": \"YYYY-MM-DD or null\"
  }],
  \"languages\": [\"language1\", \"language2\"],
  \"certifications\": [\"cert1\", \"cert2\"],
  \"has_driver_license\": boolean or null,
  \"visa_status\": \"string or null\",
  \"bio\": \"string or null\"
}

EXTRACTION RULES:
- Extract EVERYTHING you can find - be comprehensive
- For dates: If only year is given (e.g., \"2020\"), use \"2020-01-01\" for start dates and \"2020-12-31\" for end dates
- For experience: Calculate total years from all work experiences (sum of all durations)
- For skills: Extract ALL skills mentioned anywhere in the CV (technical skills, soft skills, tools, software, languages, frameworks, etc.)
- For education: Extract ALL education records, not just the highest one
- For work experience: Extract ALL jobs mentioned, even if dates are incomplete
- If a field is truly not mentioned in the CV, use null
- Do NOT use empty strings - use null for missing data
- Return ONLY the JSON object - no markdown formatting, no code blocks, no explanations
";

        try {
            // Validate file type
            $allowedMimeTypes = [
                'application/pdf',
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'text/plain',
                'text/rtf',
            ];
            
            $mimeType = $cvFile->getMimeType();
            $fileExtension = strtolower($cvFile->getClientOriginalExtension());
            
            $allowedExtensions = ['pdf', 'doc', 'docx', 'txt', 'rtf'];
            
            if (!in_array($mimeType, $allowedMimeTypes) && !in_array($fileExtension, $allowedExtensions)) {
                throw new \Exception("Unsupported file type. Please upload a PDF, Word document, or text file.");
            }

            // Use OpenAI to read the file and extract structured data
            $rawContent = $this->openAIService->chatWithFile(
                $cvFile->getRealPath(),
                $cvFile->getClientOriginalName(),
                $prompt
            );

            if (empty($rawContent)) {
                throw new \Exception('OpenAI returned empty response. Please try again.');
            }

            // Parse JSON returned by the model
            return $this->openAIService->parseJsonResponse($rawContent);
        } catch (\Exception $e) {
            Log::error('CV Text Parsing Error (OpenAI file-based)', [
                'error' => $e->getMessage(),
                'file_type' => $cvFile->getMimeType(),
                'file_extension' => $cvFile->getClientOriginalExtension(),
            ]);
            
            // Provide user-friendly error messages
            $message = $e->getMessage();
            if (str_contains($message, 'insufficient_quota') || str_contains($message, 'quota')) {
                throw new \Exception('OpenAI API quota exceeded. Please check your OpenAI billing or try again later.');
            }
            
            throw $e;
        }
    }
}

