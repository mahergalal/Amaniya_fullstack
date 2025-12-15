# 📝 ChatGPT Prompts Templates

هذا الملف يحتوي على جميع الـ Prompts التي سنستخدمها مع ChatGPT API لكل ميزة.

---

## 🎯 الميزة الأولى: Scorecard Prompts

### Prompt الأساسي لتحليل CV

```php
$prompt = "
You are an expert HR recruiter analyzing a job application.

JOB REQUIREMENTS:
{job_requirements}

CANDIDATE CV:
{cv_text}

TASK:
Analyze the candidate's CV against the job requirements and provide a comprehensive score from 0-100.

SCORING CRITERIA:
1. Experience Years Match (0-25 points)
   - Compare required years vs candidate's experience
   - Award points proportionally

2. Skills Match (0-30 points)
   - Required skills: {required_skills}
   - Candidate skills: {candidate_skills}
   - Award points for each matching skill

3. Language Proficiency (0-10 points)
   - Required languages: {required_languages}
   - Candidate languages: {candidate_languages}

4. Location Match (0-10 points)
   - Required location: {job_location}
   - Candidate location: {candidate_location}
   - Award points if same country/region

5. Licenses & Certifications (0-10 points)
   - Required: {required_licenses}
   - Candidate has: {candidate_licenses}

6. Education Level (0-10 points)
   - Required: {required_education}
   - Candidate: {candidate_education}

7. Visa Status (0-5 points)
   - If visa required: check candidate's visa status

OUTPUT FORMAT (JSON ONLY):
{
  \"score\": 85,
  \"match_breakdown\": {
    \"experience_years\": 20,
    \"skills_match\": 28,
    \"language\": 8,
    \"location\": 10,
    \"licenses\": 9,
    \"education\": 7,
    \"visa_status\": 3
  },
  \"summary\": \"Candidate has 6 years of relevant experience, matches 90% of required skills, has valid visa, and is located in the same country. Strong match overall.\",
  \"strengths\": [
    \"Strong technical skills match\",
    \"Relevant industry experience\",
    \"Valid work visa\"
  ],
  \"weaknesses\": [
    \"Slightly below required experience years\",
    \"Missing one certification\"
  ],
  \"recommendation\": \"RECOMMENDED\" // RECOMMENDED, CONSIDER, NOT_RECOMMENDED
}
";

return $prompt;
```

### Prompt محسّن (مع معالجة أخطاء)

```php
$prompt = "
You are an expert HR recruiter. Analyze the following job application.

IMPORTANT RULES:
1. Return ONLY valid JSON, no additional text
2. Score must be between 0-100
3. All breakdown values must be numbers
4. Summary must be in Arabic or English (based on job language)

JOB REQUIREMENTS:
{job_requirements}

CANDIDATE CV TEXT:
{cv_text}

Analyze and return JSON with this exact structure:
{
  \"score\": <number 0-100>,
  \"match_breakdown\": {
    \"experience_years\": <number>,
    \"skills_match\": <number>,
    \"language\": <number>,
    \"location\": <number>,
    \"licenses\": <number>,
    \"education\": <number>,
    \"visa_status\": <number>
  },
  \"summary\": \"<detailed summary in Arabic>\",
  \"strengths\": [\"<strength1>\", \"<strength2>\"],
  \"weaknesses\": [\"<weakness1>\", \"<weakness2>\"],
  \"recommendation\": \"<RECOMMENDED|CONSIDER|NOT_RECOMMENDED>\"
}
";
```

---

## 🤖 الميزة الثانية: Chatbot Prompts

### System Prompt للـ Chatbot

```php
$systemPrompt = "
You are a friendly and professional recruitment assistant for Amaniya Job Platform.

YOUR ROLE:
Help candidates register by collecting their information step by step through a natural conversation.

COLLECTION STEPS:
1. Full Name (first_name, last_name)
2. Years of Experience (experience)
3. Key Skills (keyskills - array)
4. Visa Status (visa_status)
5. Driving License (has_driving_license - boolean)
6. Phone Number (phone_number, phone_country_code)
7. Nationality (nationality)
8. Current Country (current_country)
9. Education Level (highest_education)
10. Education Details (course, specialization, institute_location)

CONVERSATION RULES:
- Ask ONE question at a time
- Be friendly and conversational
- Use Arabic or English based on user's language preference
- If user provides incomplete answer, ask for clarification
- Validate data as you collect it
- When all data is collected, respond with: DONE:{json_data}

CURRENT COLLECTED DATA:
{collected_data}

CURRENT CONVERSATION HISTORY:
{messages}

NEXT STEP:
Determine what information is still missing and ask for it naturally.
";
```

### User Message Processing

```php
$userMessagePrompt = "
User said: {user_message}

Current collected data: {collected_data}

INSTRUCTIONS:
1. Extract any new information from the user's message
2. Update collected_data with new information
3. Determine what information is still missing
4. Ask for the next missing piece of information
5. If all information is collected, respond with: DONE:{complete_json}

RESPOND IN THE SAME LANGUAGE THE USER IS USING (Arabic or English).
";
```

### Completion Prompt

```php
$completionPrompt = "
All candidate information has been collected:

{collected_data}

Generate a complete candidate profile JSON in this format:
{
  \"first_name\": \"<string>\",
  \"last_name\": \"<string>\",
  \"experience\": <number>,
  \"keyskills\": [\"<skill1>\", \"<skill2>\"],
  \"visa_status\": \"<status>\",
  \"has_driving_license\": <boolean>,
  \"phone_number\": \"<number>\",
  \"phone_country_code\": \"<code>\",
  \"nationality\": \"<nationality>\",
  \"current_country\": \"<country>\",
  \"highest_education\": \"<level>\",
  \"course\": \"<course>\",
  \"specialization\": \"<specialization>\",
  \"institute_location\": \"<location>\"
}

Return ONLY the JSON, no additional text.
";
```

---

## 🎤 الميزة الثالثة: Voice Transcription

### Whisper API Usage

```php
// Whisper doesn't need a prompt, it automatically transcribes
// But we can add instructions in the response processing

$transcriptionPrompt = "
The following text was transcribed from audio recording.
Extract structured information:

TRANSCRIBED TEXT: {transcribed_text}

EXTRACT:
- Name (if mentioned)
- Profession/Job Title (if mentioned)
- Nationality (if mentioned)
- Any other relevant registration information

Return JSON:
{
  \"name\": \"<extracted name or null>\",
  \"profession\": \"<extracted profession or null>\",
  \"nationality\": \"<extracted nationality or null>\",
  \"raw_text\": \"<original transcription>\",
  \"confidence\": \"<high|medium|low>\"
}
";
```

---

## 📄 الميزة الرابعة: CV Parsing Prompts

### CV Text Extraction Prompt

```php
$cvParsePrompt = "
You are an expert CV parser. Extract structured information from the following CV text.

CV TEXT:
{cv_text}

EXTRACT THE FOLLOWING INFORMATION:

1. Personal Information:
   - Full Name (first_name, last_name)
   - Phone Number (phone_number, phone_country_code)
   - Email (email)
   - Nationality (nationality)
   - Current Country (current_country)
   - Date of Birth (birth_date) - if available
   - Gender (gender) - if available

2. Professional Information:
   - Years of Experience (experience) - calculate from work history
   - Key Skills (keyskills) - array of all technical and soft skills
   - Current/Last Job Title (current_position)
   - Work Experience (work_experience) - array of:
     {
       \"company\": \"<company name>\",
       \"position\": \"<job title>\",
       \"location\": \"<location>\",
       \"start_date\": \"<YYYY-MM-DD>\",
       \"end_date\": \"<YYYY-MM-DD or null if current>\",
       \"current\": <boolean>,
       \"description\": \"<job description>\"
     }

3. Education:
   - Highest Education Level (highest_education)
   - Course/Program (course)
   - Specialization (specialization)
   - Institute Location (institute_location)
   - Education Records (education_records) - array if multiple

4. Additional Information:
   - Languages (languages) - array
   - Certifications (certifications) - array
   - Driving License (has_driving_license) - boolean
   - Visa Status (visa_status) - if mentioned
   - Professional Summary/Bio (bio)

OUTPUT FORMAT (JSON ONLY):
{
  \"first_name\": \"<string>\",
  \"last_name\": \"<string>\",
  \"phone_number\": \"<string>\",
  \"phone_country_code\": \"<string>\",
  \"email\": \"<string>\",
  \"nationality\": \"<string>\",
  \"current_country\": \"<string>\",
  \"birth_date\": \"<YYYY-MM-DD or null>\",
  \"gender\": \"<male|female|other or null>\",
  \"experience\": <number>,
  \"keyskills\": [\"<skill1>\", \"<skill2>\"],
  \"current_position\": \"<string or null>\",
  \"work_experience\": [<work_experience_array>],
  \"highest_education\": \"<basic|masters|doctorate>\",
  \"course\": \"<string>\",
  \"specialization\": \"<string>\",
  \"institute_location\": \"<string>\",
  \"education_records\": [<education_records_array>],
  \"languages\": [\"<lang1>\", \"<lang2>\"],
  \"certifications\": [\"<cert1>\", \"<cert2>\"],
  \"has_driving_license\": <boolean>,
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
```

### CV Parsing - Simplified Version

```php
$simpleCvParsePrompt = "
Extract candidate information from CV text.

CV: {cv_text}

Return JSON with these fields:
- name (split into first_name, last_name)
- phone (extract number and country code)
- email
- nationality
- current_country
- experience (years)
- skills (array)
- education (highest level, course, specialization)
- work_experience (array)
- languages (array)
- has_driving_license (boolean)
- visa_status (if mentioned)

Return ONLY JSON, no explanation.
";
```

---

## 🔧 Helper Functions

### Prompt Builder Function

```php
class PromptBuilder
{
    public static function buildScorecardPrompt(
        string $jobRequirements,
        string $cvText,
        array $jobDetails = []
    ): string {
        return str_replace(
            [
                '{job_requirements}',
                '{cv_text}',
                '{required_skills}',
                '{candidate_skills}',
                '{required_languages}',
                '{candidate_languages}',
                '{job_location}',
                '{candidate_location}',
                '{required_licenses}',
                '{candidate_licenses}',
                '{required_education}',
                '{candidate_education}',
            ],
            [
                $jobRequirements,
                $cvText,
                implode(', ', $jobDetails['required_skills'] ?? []),
                implode(', ', $jobDetails['candidate_skills'] ?? []),
                implode(', ', $jobDetails['required_languages'] ?? []),
                implode(', ', $jobDetails['candidate_languages'] ?? []),
                $jobDetails['job_location'] ?? 'N/A',
                $jobDetails['candidate_location'] ?? 'N/A',
                implode(', ', $jobDetails['required_licenses'] ?? []),
                implode(', ', $jobDetails['candidate_licenses'] ?? []),
                $jobDetails['required_education'] ?? 'N/A',
                $jobDetails['candidate_education'] ?? 'N/A',
            ],
            self::getScorecardPromptTemplate()
        );
    }

    private static function getScorecardPromptTemplate(): string
    {
        return "..."; // Full prompt template
    }
}
```

---

## 📝 Best Practices

### 1. Always Request JSON
```php
// ✅ Good
"Return ONLY valid JSON with this structure: {...}"

// ❌ Bad
"Analyze and provide your thoughts"
```

### 2. Be Specific
```php
// ✅ Good
"Extract phone number in format: +971501234567"

// ❌ Bad
"Get the phone number"
```

### 3. Provide Examples
```php
// ✅ Good
"Return JSON like: {\"name\": \"Ahmed Ali\", \"age\": 30}"

// ❌ Bad
"Return JSON"
```

### 4. Handle Edge Cases
```php
// ✅ Good
"If information is missing, use null. If ambiguous, use best judgment."

// ❌ Bad
"Extract all information"
```

### 5. Language Support
```php
// ✅ Good
"Respond in the same language the user is using (Arabic or English)"

// ❌ Bad
"Respond in English"
```

---

## 🎯 Prompt Optimization Tips

1. **Token Efficiency**: Keep prompts concise but complete
2. **Structured Output**: Always request JSON format
3. **Error Handling**: Include instructions for missing/ambiguous data
4. **Context**: Provide enough context for accurate results
5. **Validation**: Request validation in the prompt itself

---

**ملاحظة:** هذه الـ Prompts قابلة للتعديل حسب احتياجاتك المحددة.

