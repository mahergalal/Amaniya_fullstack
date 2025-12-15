<?php

namespace App\Application\Services;

use App\Infrastructure\Services\OpenAIService;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\UploadedFile;
use Spatie\PdfToText\Pdf;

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
            // Extract text from PDF
            $cvText = $this->extractTextFromPDF($cvFile);

            if (empty($cvText)) {
                throw new \Exception('Failed to extract text from CV');
            }

            // Parse CV text using GPT
            $parsedData = $this->parseCVText($cvText);

            return $parsedData;
        } catch (\Exception $e) {
            Log::error('CV Parse Service Error', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Extract text from PDF file
     */
    private function extractTextFromPDF(UploadedFile $file): string
    {
        try {
            $extension = strtolower($file->getClientOriginalExtension());
            
            if ($extension === 'pdf') {
                $pdf = new Pdf();
                $text = $pdf->setPdf($file->getRealPath())->text();
                return $text;
            } elseif (in_array($extension, ['doc', 'docx'])) {
                // For DOC/DOCX files, you might need additional library
                // For now, return empty and handle in frontend
                throw new \Exception('DOC/DOCX files are not yet supported. Please convert to PDF.');
            } else {
                throw new \Exception('Unsupported file format. Please upload PDF.');
            }
        } catch (\Exception $e) {
            Log::error('PDF Text Extraction Error', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }

    /**
     * Parse CV text using GPT and extract structured data
     */
    private function parseCVText(string $cvText): array
    {
        // Limit CV text to avoid token limits (first 8000 characters)
        $cvText = substr($cvText, 0, 8000);

        $prompt = "
You are an expert CV parser. Extract structured information from the following CV text.

CV TEXT:
{$cvText}

EXTRACT THE FOLLOWING INFORMATION:

1. Personal Information:
   - Full Name (first_name, last_name)
   - Phone Number (phone_number, phone_country_code)
   - Email (email)
   - Nationality (nationality)
   - Current Country (current_country or country_of_residence)
   - Date of Birth (birth_date) - if available in YYYY-MM-DD format
   - Gender (gender) - if available

2. Professional Information:
   - Years of Experience (experience) - calculate from work history
   - Key Skills (keyskills) - array of all technical and soft skills
   - Current/Last Job Title (current_position)
   - Work Experience (work_experiences) - array of work experiences

3. Education:
   - Highest Education Level (highest_education: basic, masters, doctorate)
   - Course/Program (course)
   - Specialization (specialization)
   - Institute Location (institute_location)
   - Education Records (education_records) - array if multiple

4. Additional Information:
   - Languages (languages) - array
   - Certifications (certifications) - array if mentioned
   - Driving License (has_driver_license) - boolean
   - Visa Status (visa_status) - if mentioned
   - Professional Summary/Bio (bio)

OUTPUT FORMAT (JSON ONLY):
{
  \"first_name\": \"<string or null>\",
  \"last_name\": \"<string or null>\",
  \"phone_number\": \"<string or null>\",
  \"phone_country_code\": \"<string or null>\",
  \"email\": \"<string or null>\",
  \"nationality\": \"<string or null>\",
  \"current_country\": \"<string or null>\",
  \"birth_date\": \"<YYYY-MM-DD or null>\",
  \"gender\": \"<male|female|other or null>\",
  \"experience\": <number or null>,
  \"keyskills\": [\"<skill1>\", \"<skill2>\"],
  \"current_position\": \"<string or null>\",
  \"work_experiences\": [{
    \"job_title\": \"<string>\",
    \"company_name\": \"<string>\",
    \"company_industry\": \"<string or null>\",
    \"job_location\": \"<string or null>\",
    \"city\": \"<string or null>\",
    \"start_date\": \"<YYYY-MM-DD>\",
    \"end_date\": \"<YYYY-MM-DD or null>\",
    \"is_current_job\": <boolean>,
    \"description\": \"<string or null>\"
  }],
  \"highest_education\": \"<basic|masters|doctorate or null>\",
  \"course\": \"<string or null>\",
  \"specialization\": \"<string or null>\",
  \"institute_location\": \"<string or null>\",
  \"education_records\": [{
    \"education_level\": \"<string>\",
    \"university\": \"<string>\",
    \"major\": \"<string>\",
    \"education_country\": \"<string>\",
    \"graduation_date\": \"<YYYY-MM-DD or null>\"
  }],
  \"languages\": [\"<lang1>\", \"<lang2>\"],
  \"certifications\": [\"<cert1>\", \"<cert2>\"],
  \"has_driver_license\": <boolean or null>,
  \"visa_status\": \"<string or null>\",
  \"bio\": \"<string or null>\"
}

IMPORTANT:
- Return ONLY valid JSON
- Use null for missing information
- Extract dates in YYYY-MM-DD format
- Calculate experience years from work history
- Extract all skills mentioned (technical and soft)
- If information is ambiguous, use your best judgment
";

        try {
            $response = $this->openAIService->chatCompletion([
                [
                    'role' => 'user',
                    'content' => $prompt,
                ],
            ], [
                'max_tokens' => 3000,
                'temperature' => 0.3,
            ]);

            $parsedData = $this->openAIService->parseJsonResponse($response['content']);
            
            return $parsedData;
        } catch (\Exception $e) {
            Log::error('CV Text Parsing Error', [
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}

