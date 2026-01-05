<?php

namespace App\Application\Services;

use App\Domain\Entities\ChatbotSession;
use App\Infrastructure\Services\OpenAIService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ChatbotService
{
    private const REQUIRED_FIELDS = [
        'first_name',
        'last_name',
        'phone_number',
        'phone_country_code',
        'nationality',
        'current_country',
        // Ask visa immediately after current country
        'visa_type',
        // 'profession', // Removed - not required
        'highest_education', // Moved before trade_category
        'trade_category', // Ask trade/category after education
        'experience',
        'keyskills', // This will include both keyskills and basic_skills
        'has_driver_license',
        // New fields
        'birth_date',
        'marital_status',
        // Passport fields removed as requested
        'has_previous_work',
        // Work experiences are handled dynamically as an array, not as individual fields
        // 'basic_skills', // Merged with keyskills
        'working_hours_ability',
        'overtime_acceptance',
        'languages',
        // New UAE / joining & confirmation fields
        'can_join_within_30_days',
        'info_confirmed',
    ];

    public function __construct(
        private readonly OpenAIService $openAIService
    ) {}

    /**
     * Start a new chatbot session
     */
    public function startSession(int $userId, string $language = 'en'): ChatbotSession
    {
        $sessionId = Str::uuid()->toString();

        // Send initial greeting
        $initialMessage = $this->getInitialGreeting($language);
        
        $session = ChatbotSession::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'status' => 'in_progress',
            'collected_data' => ['language' => $language],
            'messages' => [
                [
                    'role' => 'assistant',
                    'content' => $initialMessage,
                    'timestamp' => now()->toISOString(),
                ]
            ],
        ]);

        return $session->fresh();
    }

    /**
     * Process user message and get bot response
     */
    public function processMessage(string $sessionId, string $userMessage, string $language = 'en'): array
    {
        try {
            $session = ChatbotSession::where('session_id', $sessionId)->first();
            
            if (!$session) {
                $message = $language === 'ar' 
                    ? 'الجلسة غير موجودة. يرجى بدء جلسة جديدة.'
                    : 'Session not found. Please start a new session.';
                return [
                    'message' => $message,
                    'completed' => false,
                ];
            }

            if ($session->isCompleted()) {
                $message = $language === 'ar' 
                    ? 'تم إكمال هذه الجلسة بالفعل. يرجى بدء جلسة جديدة.'
                    : 'This session is already completed. Please start a new session.';
                return [
                    'message' => $message,
                    'completed' => true,
                ];
            }

            // Update language in collected_data if not set
            $collectedData = $session->collected_data ?? [];
            if (!isset($collectedData['language'])) {
                $collectedData['language'] = $language;
                try {
                    $session->update(['collected_data' => $collectedData]);
                } catch (\Exception $e) {
                    Log::warning('Failed to update session language', [
                        'session_id' => $sessionId,
                        'error' => $e->getMessage(),
                    ]);
                }
            } else {
                $language = $collectedData['language'] ?? 'en';
            }

            // Add user message
            try {
                $session->addMessage('user', $userMessage);
            } catch (\Exception $e) {
                Log::error('Failed to add user message', [
                    'session_id' => $sessionId,
                    'error' => $e->getMessage(),
                ]);
                throw $e;
            }

            // Extract data from user message
            try {
                $this->extractDataFromMessage($session, $userMessage);
            } catch (\Exception $e) {
                Log::error('Failed to extract data from message', [
                    'session_id' => $sessionId,
                    'message' => $userMessage,
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString(),
                ]);
                // Continue processing even if extraction fails
            }

            // Refresh session to get updated data
            try {
                $session->refresh();
            } catch (\Exception $e) {
                Log::warning('Failed to refresh session', [
                    'session_id' => $sessionId,
                    'error' => $e->getMessage(),
                ]);
                // Continue anyway
            }

            // Get bot response
            $botResponse = $this->getBotResponse($session, $language);

            // Add bot response
            try {
                $session->addMessage('assistant', $botResponse['message']);
            } catch (\Exception $e) {
                Log::error('Failed to add assistant message', [
                    'session_id' => $sessionId,
                    'error' => $e->getMessage(),
                ]);
                // Continue anyway - we still want to return the response
            }

            // Check if all data is collected
            if ($botResponse['completed'] ?? false) {
                try {
                    $session->markAsCompleted();
                } catch (\Exception $e) {
                    Log::warning('Failed to mark session as completed', [
                        'session_id' => $sessionId,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            return $botResponse;
        } catch (\Exception $e) {
            Log::error('Chatbot processMessage Error', [
                'session_id' => $sessionId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            $errorMessage = $language === 'ar'
                ? 'حدث خطأ أثناء معالجة رسالتك. يرجى المحاولة مرة أخرى.'
                : 'An error occurred while processing your message. Please try again.';
            
            return [
                'message' => $errorMessage,
                'completed' => false,
            ];
        }
    }

    /**
     * Get bot response using OpenAI
     */
    private function getBotResponse(ChatbotSession $session, string $language = 'en'): array
    {
        $collectedData = $session->collected_data ?? [];
        $messages = $session->messages ?? [];

        // If user explicitly said the information is NOT correct, do not complete the flow
        if (array_key_exists('info_confirmed', $collectedData) && $collectedData['info_confirmed'] === false) {
            $message = $language === 'ar'
                ? 'شكرًا لك على الصراحة. بما أن المعلومات غير صحيحة، يرجى بدء محادثة جديدة لإدخال تفاصيلك مرة أخرى. لن يتم استخدام هذه الجلسة لتحديث ملفك الشخصي.'
                : 'Thanks for your honesty. Since the information is not correct, please start a new conversation to enter your details again. This session will not be used to update your profile.';
            return [
                'message' => $message,
                'completed' => false,
                'collected_data' => $collectedData,
            ];
        }

        // Check if all required fields are collected
        $missingFields = $this->getMissingFields($collectedData);

        // Only mark as completed if all fields are collected AND user has confirmed the information
        if (empty($missingFields) && isset($collectedData['info_confirmed']) && $collectedData['info_confirmed'] === true) {
            // All data collected and confirmed, generate completion message
            $firstName = $collectedData['first_name'] ?? '';
            return [
                'message' => $this->getCompletionMessage($firstName, $language),
                'completed' => true,
                'collected_data' => $collectedData,
            ];
        }
        
        // If all fields collected but not confirmed yet, ask for confirmation
        if (empty($missingFields) && (!isset($collectedData['info_confirmed']) || $collectedData['info_confirmed'] !== true)) {
            // All data collected but not confirmed - ask for confirmation
            $message = $language === 'ar'
                ? 'أخيرًا، يرجى التأكد من أن جميع المعلومات التي قدمتها صحيحة. فقط أجب بـ "نعم" أو "لا".'
                : 'Lastly, please confirm that all the information you provided is correct. Just reply with "yes" or "no."';
            return [
                'message' => $message,
                'completed' => false,
                'collected_data' => $collectedData,
            ];
        }

        // Build system prompt
        $systemPrompt = $this->buildSystemPrompt($collectedData, $missingFields, $language);

        // Prepare messages for OpenAI
        $openAIMessages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        // Add conversation history (last 10 messages to avoid token limits)
        $recentMessages = array_slice($messages, -10);
        foreach ($recentMessages as $msg) {
            if (isset($msg['role']) && isset($msg['content'])) {
                $openAIMessages[] = [
                    'role' => $msg['role'],
                    'content' => $msg['content'],
                ];
            }
        }

        try {
            $response = $this->openAIService->chatCompletion($openAIMessages, [
                'max_tokens' => 500,
                'temperature' => 0.7,
            ]);

            $emptyResponseMessage = $language === 'ar'
                ? 'أعتذر، لكنني تلقيت ردًا فارغًا. يرجى المحاولة مرة أخرى.'
                : 'I apologize, but I received an empty response. Please try again.';
            
            return [
                'message' => $response['content'] ?? $emptyResponseMessage,
                'completed' => false,
            ];
        } catch (\Exception $e) {
            Log::error('Chatbot OpenAI Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'session_id' => $session->session_id,
                'messages_count' => count($openAIMessages),
                'language' => $language,
            ]);

            // Check if it's a quota/billing error
            if (str_contains($e->getMessage(), 'quota') || str_contains($e->getMessage(), 'billing') || str_contains($e->getMessage(), 'insufficient_quota')) {
                // Use fallback response when OpenAI quota is exceeded
                return $this->getFallbackResponse($collectedData, $missingFields, $language);
            }

            // Return a more helpful error message for other errors
            if ($language === 'ar') {
                $errorMessage = 'أعتذر، لكنني واجهت مشكلة تقنية. ';
                if (str_contains($e->getMessage(), 'API key') || str_contains($e->getMessage(), '401')) {
                    $errorMessage .= 'يبدو أن هناك مشكلة في المصادقة. يرجى الاتصال بالدعم.';
                } elseif (str_contains($e->getMessage(), 'timeout') || str_contains($e->getMessage(), '504')) {
                    $errorMessage .= 'الخدمة تستغرق وقتًا طويلاً للرد. يرجى المحاولة مرة أخرى بعد لحظة.';
                } else {
                    $errorMessage .= 'يرجى المحاولة مرة أخرى أو الاتصال بالدعم إذا استمرت المشكلة.';
                }
            } else {
                $errorMessage = 'I apologize, but I encountered a technical issue. ';
                if (str_contains($e->getMessage(), 'API key') || str_contains($e->getMessage(), '401')) {
                    $errorMessage .= 'There seems to be an authentication issue. Please contact support.';
                } elseif (str_contains($e->getMessage(), 'timeout') || str_contains($e->getMessage(), '504')) {
                    $errorMessage .= 'The service is taking too long to respond. Please try again in a moment.';
                } else {
                    $errorMessage .= 'Please try again or contact support if the problem persists.';
                }
            }

            return [
                'message' => $errorMessage,
                'completed' => false,
            ];
        }
    }

    /**
     * Build system prompt for chatbot
     */
    private function buildSystemPrompt(array $collectedData, array $missingFields, string $language = 'en'): string
    {
        if ($language === 'ar') {
            return $this->buildArabicSystemPrompt($collectedData, $missingFields);
        }
        
        return $this->buildEnglishSystemPrompt($collectedData, $missingFields);
    }

    /**
     * Build English system prompt
     */
    private function buildEnglishSystemPrompt(array $collectedData, array $missingFields): string
    {
        $prompt = "You are a friendly and professional recruitment assistant for Amaniya Job Platform.

YOUR ROLE:
Help workers complete their profile by collecting information step by step through a natural conversation.

COLLECTION STEPS:
Personal Information:
1. Full Name (first_name, last_name)
2. Phone Number (phone_number, phone_country_code)
3. Nationality (nationality)
4. Date of Birth (birth_date - format: YYYY-MM-DD)
5. Marital Status (marital_status: single, married, divorced, widowed)
6. Current Location (current_country) - ask:
   \"Now, in which country are you currently located?\"

Job Information:
9. Highest Education Level (highest_education: basic, bachelor, masters, doctorate)
   - If user answers bachelor, masters, or doctorate, ask for:
     a. Degree/Qualification (education_degree)
     b. University/Institute Name (education_university)
     c. Year (education_year)
     d. Country (education_country)
   - If user answers basic, skip the above details and continue to trade/category
10. Trade/Category (trade_category - e.g., worker, assistant, cleaner, loader, general work)
11. Years of Experience (experience - number)
12. Previous Work Experience (has_previous_work - boolean: yes/no)
13. If has_previous_work is TRUE, collect work experience(s). For EACH experience, ask for:
    a. Previous Employer/Company Name (employer)
    b. Country of Experience (country)
    c. Job Title (job_title)
    d. Main Responsibilities / Achievements (responsibilities)
    e. From Date - To Date (from_date, to_date - format: YYYY-MM or YYYY-MM-DD)
    f. After collecting all fields for one experience, ask: \"Do you want to add another experience?\" (has_more_experience - yes/no)
    - If yes, repeat steps a-f for the next experience
    - If no, continue to the next section (Skills)
14. Store all work experiences in work_experiences array
15. Skills (keyskills - array) - ask: \"Thank you! Now, let's move on to your skills. Please list at least 3 to 5 skills you have, separated by commas. For example: driving, loading/unloading, customer service, cleaning, or any other relevant skills.\"

Work Details:
16. Working Hours Ability (working_hours_ability - boolean: yes/no - can work long hours)
17. Overtime Acceptance (overtime_acceptance - boolean: yes/no)
18. Driving License (has_driver_license - boolean: yes/no)

UAE & Availability:
21. Visa Type (visa_type - employment, visit, or other). Only ask this after knowing the worker is in United Arab Emirates. Question example:
   \"Are you currently on Employment visa or Visit visa in the UAE? If you are not in UAE, you can answer N/A.\"
22. Joining Time (can_join_within_30_days - boolean: yes/no). Ask:
   \"Can you join a new job within 30 days or less? (Please answer yes or no)\"

Languages:
23. Languages (languages - array, e.g., Arabic, English (Basic), Other)

Final Confirmation:
24. Information Confirmation (info_confirmed - boolean: yes/no). Ask:
   \"Please confirm that all the information you provided is correct. (Please answer yes or no)\"

IMPORTANT RULES:
- If has_previous_work is FALSE, DO NOT ask for previous_employer. Skip that field completely.
- Only ask for previous_employer if has_previous_work is TRUE.

CURRENT COLLECTED DATA:
" . json_encode($collectedData, JSON_PRETTY_PRINT) . "

MISSING INFORMATION:
" . implode(', ', $missingFields) . "

IMPORTANT: 
- If has_previous_work is FALSE, DO NOT ask for any work experience details. Skip all work experience fields completely and move to the next missing field (Skills).
- Only ask for work experience details if has_previous_work is TRUE.
- For work experiences, collect ALL fields (employer, country, job_title, responsibilities, from_date, to_date) for ONE experience before asking if they want to add another.
- If user says yes to adding another experience, repeat the questions for the next experience.
- If user says no, move on to Skills section.
- If highest_education is bachelor, masters, or doctorate, you MUST ask for education_degree, education_university, education_year, and education_country BEFORE asking about trade_category.
- If highest_education is basic, skip all education detail fields (education_degree, education_university, education_year, education_country) and move directly to trade_category.

CONVERSATION RULES:
- Ask ONE question at a time
- Be friendly and conversational
- IMPORTANT: You MUST respond in English language. All your responses must be in English.
- If user provides incomplete answer, ask for clarification
- Validate data as you collect it
- When asking about skills, ask for at least 3-5 skills separated by commas
- When asking about experience, ask for number of years
- When all information is collected, congratulate the user

NEXT STEP:
Ask for the next missing piece of information naturally. Focus on: " . implode(', ', array_slice($missingFields, 0, 1)) . "

IMPORTANT:
- Return ONLY your response message, no JSON or additional formatting
- Be concise but friendly
- If the user seems confused, provide examples";

        return $prompt;
    }

    /**
     * Build Arabic system prompt
     */
    private function buildArabicSystemPrompt(array $collectedData, array $missingFields): string
    {
        $prompt = "أنت مساعد توظيف ودود ومحترف لمنصة أمانية للوظائف.

دورك:
مساعدة العمال على إكمال ملفاتهم الشخصية من خلال جمع المعلومات خطوة بخطوة عبر محادثة طبيعية.

خطوات الجمع:
المعلومات الشخصية:
1. الاسم الكامل (first_name, last_name)
2. رقم الهاتف (phone_number, phone_country_code)
3. الجنسية (nationality)
4. تاريخ الميلاد (birth_date - التنسيق: YYYY-MM-DD)
5. الحالة الاجتماعية (marital_status: أعزب، متزوج، مطلق، أرمل)
6. الموقع الحالي (current_country) - اسأل:
   \"الآن، في أي دولة تقيم حاليًا؟\"

معلومات الوظيفة:
9. أعلى مستوى تعليمي (highest_education: أساسي، بكالوريوس، ماجستير، دكتوراه)
   - إذا أجاب المستخدم بكالوريوس، ماجستير، أو دكتوراه، اسأل عن:
     أ. الدرجة / المؤهل (education_degree)
     ب. اسم الجامعة / المعهد (education_university)
     ج. السنة (education_year)
     د. الدولة (education_country)
   - إذا أجاب المستخدم بأساسي، تخطى التفاصيل أعلاه واستمر إلى المهنة/الفئة
10. المهنة/الفئة (trade_category - مثال: عامل، مساعد، منظف، محمل، عمل عام)
11. سنوات الخبرة (experience - رقم)
12. الخبرة العملية السابقة (has_previous_work - نعم/لا)
13. إذا كان has_previous_work صحيحًا، اجمع الخبرة/الخبرات العملية. لكل خبرة، اسأل عن:
    أ. اسم صاحب العمل/الشركة السابق (employer)
    ب. دولة الخبرة (country)
    ج. المسمى الوظيفي (job_title)
    د. المسؤوليات الرئيسية / الإنجازات (responsibilities)
    هـ. من تاريخ - إلى تاريخ (from_date, to_date - التنسيق: YYYY-MM أو YYYY-MM-DD)
    و. بعد جمع جميع الحقول لخبرة واحدة، اسأل: \"هل تريد إضافة تجربة أخرى؟\" (has_more_experience - نعم/لا)
    - إذا كانت الإجابة نعم، كرر الخطوات أ-و للتجربة التالية
    - إذا كانت الإجابة لا، انتقل إلى القسم التالي (المهارات)
14. احفظ جميع الخبرات العملية في مصفوفة work_experiences
15. المهارات (keyskills - مصفوفة) - اسأل: \"شكرًا لك! الآن، دعنا ننتقل إلى مهاراتك. يرجى سرد 3 إلى 5 مهارات على الأقل لديك، مفصولة بفواصل. على سبيل المثال: القيادة، التحميل/التفريغ، خدمة العملاء، التنظيف، أو أي مهارات أخرى ذات صلة.\"

تفاصيل العمل:
16. القدرة على ساعات العمل (working_hours_ability - نعم/لا - يمكن العمل لساعات طويلة)
17. قبول العمل الإضافي (overtime_acceptance - نعم/لا)
18. رخصة القيادة (has_driver_license - نعم/لا)

الإمارات والتوفر:
21. نوع التأشيرة (visa_type - عمل، زيارة، أو أخرى). اسأل عن هذا فقط بعد معرفة أن العامل في الإمارات العربية المتحدة. مثال السؤال:
   \"هل أنت حاليًا على تأشيرة عمل أو تأشيرة زيارة في الإمارات؟ إذا لم تكن في الإمارات، يمكنك الإجابة بـ N/A.\"
22. وقت الانضمام (can_join_within_30_days - نعم/لا). اسأل:
   \"هل يمكنك الانضمام إلى وظيفة جديدة خلال 30 يومًا أو أقل؟ (يرجى الإجابة بنعم أو لا)\"

اللغات:
23. اللغات (languages - مصفوفة، مثال: العربية، الإنجليزية (أساسي)، أخرى)

التأكيد النهائي:
24. تأكيد المعلومات (info_confirmed - نعم/لا). اسأل:
   \"يرجى التأكد من أن جميع المعلومات التي قدمتها صحيحة. (يرجى الإجابة بنعم أو لا)\"

قواعد مهمة:
- إذا كان has_previous_work خاطئًا، لا تسأل عن previous_employer. تخطى هذا الحقل تمامًا.
- اسأل عن previous_employer فقط إذا كان has_previous_work صحيحًا.

البيانات المجمعة الحالية:
" . json_encode($collectedData, JSON_PRETTY_PRINT) . "

المعلومات المفقودة:
" . implode('، ', $missingFields) . "

مهم: 
- إذا كان has_previous_work خاطئًا، لا تسأل عن أي تفاصيل خبرة عمل. تخطى جميع حقول خبرة العمل تمامًا وانتقل إلى الحقل المفقود التالي (المهارات).
- اسأل عن تفاصيل خبرة العمل فقط إذا كان has_previous_work صحيحًا.
- بالنسبة لخبرات العمل، اجمع جميع الحقول (employer, country, job_title, responsibilities, from_date, to_date) لتجربة واحدة قبل أن تسأل إذا كانوا يريدون إضافة أخرى.
- إذا قال المستخدم نعم لإضافة تجربة أخرى، كرر الأسئلة للتجربة التالية.
- إذا قال المستخدم لا، انتقل إلى قسم المهارات.
- إذا كان highest_education هو بكالوريوس، ماجستير، أو دكتوراه، يجب أن تسأل عن education_degree, education_university, education_year, و education_country قبل أن تسأل عن trade_category.
- إذا كان highest_education هو أساسي، تخطى جميع حقول تفاصيل التعليم (education_degree, education_university, education_year, education_country) وانتقل مباشرة إلى trade_category.

قواعد المحادثة:
- اسأل سؤالًا واحدًا في كل مرة
- كن ودودًا ومحادثًا
- مهم جدًا: يجب أن ترد باللغة العربية. جميع ردودك يجب أن تكون بالعربية.
- إذا قدم المستخدم إجابة غير مكتملة، اطلب التوضيح
- تحقق من البيانات أثناء جمعها
- عند السؤال عن المهارات، اسأل عن 3-5 مهارات على الأقل مفصولة بفواصل
- عند السؤال عن الخبرة، اسأل عن عدد السنوات
- عندما يتم جمع جميع المعلومات، هنئ المستخدم

الخطوة التالية:
اسأل عن القطعة المفقودة التالية من المعلومات بشكل طبيعي. ركز على: " . implode('، ', array_slice($missingFields, 0, 1)) . "

مهم:
- أعد فقط رسالة الرد، بدون JSON أو تنسيق إضافي
- كن مختصرًا ولكن ودودًا
- إذا بدا المستخدم مرتبكًا، قدم أمثلة";

        return $prompt;
    }

    /**
     * Extract data from user message
     */
    private function extractDataFromMessage(ChatbotSession $session, string $message): void
    {
        $collectedData = $session->collected_data ?? [];
        $messages = $session->messages ?? [];
        $lowerMessage = strtolower(trim($message));
        $trimmedMessage = trim($message);

        // Get the last assistant message to understand context
        $lastAssistantMessage = '';
        for ($i = count($messages) - 1; $i >= 0; $i--) {
            if (isset($messages[$i]['role']) && $messages[$i]['role'] === 'assistant') {
                $lastAssistantMessage = strtolower($messages[$i]['content'] ?? '');
                break;
            }
        }

        // Extract first name
        if (empty($collectedData['first_name'])) {
            // If last question was about first name, extract it
            if (stripos($lastAssistantMessage, 'first name') !== false || 
                stripos($lastAssistantMessage, 'what is your first name') !== false) {
                // Extract first name (single word or first word of two words)
                $words = explode(' ', $trimmedMessage);
                if (!empty($words[0]) && strlen($words[0]) > 1) {
                    $collectedData['first_name'] = ucfirst(trim($words[0]));
                }
            } elseif (preg_match('/my name is ([a-z]+)\s+([a-z]+)/i', $message, $matches)) {
                $collectedData['first_name'] = ucfirst($matches[1]);
                $collectedData['last_name'] = ucfirst($matches[2]);
            } elseif (preg_match('/i am ([a-z]+)\s+([a-z]+)/i', $message, $matches)) {
                $collectedData['first_name'] = ucfirst($matches[1]);
                $collectedData['last_name'] = ucfirst($matches[2]);
            } elseif (preg_match('/^([a-z]+)\s+([a-z]+)$/i', $trimmedMessage, $matches)) {
                // Two words - likely first and last name
                $collectedData['first_name'] = ucfirst($matches[1]);
                $collectedData['last_name'] = ucfirst($matches[2]);
            } elseif (preg_match('/^[a-z]+$/i', $trimmedMessage) && empty($collectedData['last_name'])) {
                // Single word - could be first name if last name not asked yet
                if (stripos($lastAssistantMessage, 'first name') !== false) {
                    $collectedData['first_name'] = ucfirst($trimmedMessage);
                }
            }
        }

        // Extract last name
        if (empty($collectedData['last_name']) && !empty($collectedData['first_name'])) {
            if (stripos($lastAssistantMessage, 'last name') !== false || 
                stripos($lastAssistantMessage, 'what is your last name') !== false) {
                $words = explode(' ', $trimmedMessage);
                if (count($words) > 1 && !empty($words[1])) {
                    $collectedData['last_name'] = ucfirst(trim($words[1]));
                } elseif (count($words) === 1 && !empty($words[0])) {
                    $collectedData['last_name'] = ucfirst(trim($words[0]));
                }
            }
        }

        // Extract phone number
        if (empty($collectedData['phone_number'])) {
            if (stripos($lastAssistantMessage, 'phone') !== false || 
                stripos($lastAssistantMessage, 'هاتف') !== false ||
                stripos($lastAssistantMessage, 'رقم') !== false) {
                // Remove all non-digit characters except +
                $phone = preg_replace('/[^\d+]/', '', $trimmedMessage);
                // Handle + at the end (move it to the beginning)
                if (substr($phone, -1) === '+' && substr($phone, 0, 1) !== '+') {
                    $phone = '+' . rtrim($phone, '+');
                }
                
                if (!empty($phone) && strlen($phone) >= 7) {
                    // Check if phone starts with country code
                    if (preg_match('/^(\+\d{1,4})(\d+)$/', $phone, $phoneMatches)) {
                        $collectedData['phone_country_code'] = $phoneMatches[1];
                        $collectedData['phone_number'] = $phoneMatches[2];
                    } elseif (preg_match('/^(\d{1,4})(\d{7,})$/', $phone, $phoneMatches)) {
                        // Phone without + but has country code
                        $collectedData['phone_country_code'] = '+' . $phoneMatches[1];
                        $collectedData['phone_number'] = $phoneMatches[2];
                    } else {
                        // Just phone number, try to extract country code from common patterns
                        if (preg_match('/^\+?(\d{1,4})(\d{7,})$/', $phone, $phoneMatches)) {
                            $collectedData['phone_country_code'] = '+' . $phoneMatches[1];
                            $collectedData['phone_number'] = $phoneMatches[2];
                        } else {
                            // Store as is, will ask for country code separately
                            $collectedData['phone_number'] = ltrim($phone, '+');
                        }
                    }
                }
            } elseif (preg_match('/(\+?\d{1,4}[\s-]?)?\(?\d{3}\)?[\s-]?\d{3}[\s-]?\d{4}/', $message, $matches)) {
                $phone = preg_replace('/[\s-()]/', '', $matches[0]);
                // Handle + at the end
                if (substr($phone, -1) === '+' && substr($phone, 0, 1) !== '+') {
                    $phone = '+' . rtrim($phone, '+');
                }
                if (preg_match('/^(\+\d{1,4})(.+)/', $phone, $phoneMatches)) {
                    $collectedData['phone_country_code'] = $phoneMatches[1];
                    $collectedData['phone_number'] = $phoneMatches[2];
                } else {
                    $collectedData['phone_number'] = $phone;
                }
            }
        }

        // Extract phone country code separately if needed
        if (empty($collectedData['phone_country_code']) && !empty($collectedData['phone_number'])) {
            if (stripos($lastAssistantMessage, 'country code') !== false || 
                stripos($lastAssistantMessage, 'رمز الدولة') !== false ||
                stripos($lastAssistantMessage, 'رمز البلد') !== false) {
                $phone = preg_replace('/[^\d+]/', '', $trimmedMessage);
                // Handle + at the end
                if (substr($phone, -1) === '+' && substr($phone, 0, 1) !== '+') {
                    $phone = '+' . rtrim($phone, '+');
                }
                if (preg_match('/\+?(\d{1,4})/', $phone, $matches)) {
                    $collectedData['phone_country_code'] = '+' . ltrim($matches[1], '+');
                }
            }
        }

        // Extract nationality
        if (empty($collectedData['nationality'])) {
            if (stripos($lastAssistantMessage, 'nationality') !== false) {
                $collectedData['nationality'] = ucwords($trimmedMessage);
            }
        }

        // Extract current country
        if (empty($collectedData['current_country'])) {
            if (stripos($lastAssistantMessage, 'country') !== false && 
                stripos($lastAssistantMessage, 'currently') !== false) {
                $lowerMsg = $lowerMessage;

                // Normalize common UAE variants / typos
                $uaeVariants = [
                    'uae',
                    'u.a.e',
                    'united arab emirates',
                    'united state arabia',
                    'untied state arabia',
                ];

                if (in_array($lowerMsg, ['yes', 'yes.', 'y']) &&
                    stripos($lastAssistantMessage, 'united arab emirates') !== false) {
                    // User confirmed yes to UAE question
                    $collectedData['current_country'] = 'United Arab Emirates';
                } elseif (in_array($lowerMsg, $uaeVariants) ||
                          preg_match('/\buae\b/i', $message) ||
                          preg_match('/united\s+(arab|state)\s+emirates?/i', $message) ||
                          preg_match('/united\s+state\s+arabia/i', $message) ||
                          preg_match('/untied\s+state\s+arabia/i', $message)) {
                    // User wrote UAE or a close variant
                    $collectedData['current_country'] = 'United Arab Emirates';
                } else {
                    $collectedData['current_country'] = ucwords($trimmedMessage);
                }

                // If not in UAE, default visa_type to N/A so we don't ask about it
                if (!empty($collectedData['current_country']) &&
                    strcasecmp($collectedData['current_country'], 'United Arab Emirates') !== 0 &&
                    empty($collectedData['visa_type'])) {
                    $collectedData['visa_type'] = 'N/A';
                }
            }
        }

        // Extract experience years
        if (empty($collectedData['experience'])) {
            if (preg_match('/(\d+)\s*(?:years?|yrs?)\s*(?:of\s*)?experience/i', $message, $matches)) {
                $collectedData['experience'] = (int) $matches[1];
            } elseif (preg_match('/experience[:\s]+(\d+)/i', $message, $matches)) {
                $collectedData['experience'] = (int) $matches[1];
            } elseif (stripos($lastAssistantMessage, 'experience') !== false && 
                      stripos($lastAssistantMessage, 'years') !== false) {
                if (preg_match('/(\d+)/', $message, $matches)) {
                    $collectedData['experience'] = (int) $matches[1];
                }
            }
        }

        // Extract skills (merged keyskills and basic_skills)
        if (empty($collectedData['keyskills']) || !is_array($collectedData['keyskills'])) {
            if (stripos($lastAssistantMessage, 'skill') !== false) {
                $skills = array_map('trim', explode(',', $trimmedMessage));
                $skills = array_filter($skills, function($skill) {
                    return strlen($skill) > 1;
                });
                if (!empty($skills)) {
                    $collectedData['keyskills'] = array_values(array_map('ucwords', $skills));
                }
            }
        }

        // Extract education level
        if (empty($collectedData['highest_education'])) {
            if (stripos($lastAssistantMessage, 'education') !== false) {
                $lowerMsg = $lowerMessage;
                if (stripos($lowerMsg, 'basic') !== false || stripos($lowerMsg, 'high school') !== false) {
                    $collectedData['highest_education'] = 'basic';
                } elseif (stripos($lowerMsg, 'bachelor') !== false || stripos($lowerMsg, 'bachelors') !== false || stripos($lowerMsg, "bachelor's") !== false) {
                    $collectedData['highest_education'] = 'bachelor';
                } elseif (stripos($lowerMsg, 'master') !== false || stripos($lowerMsg, 'masters') !== false) {
                    $collectedData['highest_education'] = 'masters';
                } elseif (stripos($lowerMsg, 'doctorate') !== false || stripos($lowerMsg, 'phd') !== false || stripos($lowerMsg, 'ph.d') !== false) {
                    $collectedData['highest_education'] = 'doctorate';
                }
            }
        }

        // Extract education degree/qualification (only if highest_education is bachelor, masters, or doctorate)
        if (empty($collectedData['education_degree'])) {
            $highestEducation = $collectedData['highest_education'] ?? null;
            if (in_array($highestEducation, ['bachelor', 'masters', 'doctorate'])) {
                if (stripos($lastAssistantMessage, 'degree') !== false || 
                    stripos($lastAssistantMessage, 'qualification') !== false ||
                    (stripos($lastAssistantMessage, 'education') !== false && stripos($lastAssistantMessage, 'degree') !== false)) {
                    $collectedData['education_degree'] = ucwords($trimmedMessage);
                }
            }
        }

        // Extract education university/institute name
        if (empty($collectedData['education_university'])) {
            $highestEducation = $collectedData['highest_education'] ?? null;
            if (in_array($highestEducation, ['bachelor', 'masters', 'doctorate'])) {
                if (stripos($lastAssistantMessage, 'university') !== false || 
                    stripos($lastAssistantMessage, 'institute') !== false ||
                    stripos($lastAssistantMessage, 'college') !== false ||
                    (stripos($lastAssistantMessage, 'education') !== false && (stripos($lastAssistantMessage, 'university') !== false || stripos($lastAssistantMessage, 'institute') !== false))) {
                    $collectedData['education_university'] = ucwords($trimmedMessage);
                }
            }
        }

        // Extract education year
        if (empty($collectedData['education_year'])) {
            $highestEducation = $collectedData['highest_education'] ?? null;
            if (in_array($highestEducation, ['bachelor', 'masters', 'doctorate'])) {
                if (stripos($lastAssistantMessage, 'year') !== false && 
                    (stripos($lastAssistantMessage, 'education') !== false || stripos($lastAssistantMessage, 'graduat') !== false)) {
                    // Extract year (4 digits, usually between 1900 and current year + 10)
                    if (preg_match('/\b(19|20)\d{2}\b/', $message, $matches)) {
                        $year = (int) $matches[0];
                        $currentYear = (int) date('Y');
                        if ($year >= 1900 && $year <= $currentYear + 10) {
                            $collectedData['education_year'] = $year;
                        }
                    }
                }
            }
        }

        // Extract education country
        if (empty($collectedData['education_country'])) {
            $highestEducation = $collectedData['highest_education'] ?? null;
            if (in_array($highestEducation, ['bachelor', 'masters', 'doctorate'])) {
                if ((stripos($lastAssistantMessage, 'country') !== false && stripos($lastAssistantMessage, 'education') !== false) ||
                    (stripos($lastAssistantMessage, 'country') !== false && stripos($lastAssistantMessage, 'university') !== false) ||
                    (stripos($lastAssistantMessage, 'country') !== false && stripos($lastAssistantMessage, 'institute') !== false)) {
                    $collectedData['education_country'] = ucwords($trimmedMessage);
                }
            }
        }

        // Extract driving license
        if (!isset($collectedData['has_driver_license'])) {
            if (stripos($lastAssistantMessage, 'driving') !== false || 
                stripos($lastAssistantMessage, 'license') !== false) {
                if (stripos($lowerMessage, 'yes') !== false || 
                    stripos($lowerMessage, 'have') !== false ||
                    stripos($lowerMessage, 'i do') !== false) {
                    $collectedData['has_driver_license'] = true;
                } elseif (stripos($lowerMessage, 'no') !== false || 
                         stripos($lowerMessage, "don't") !== false ||
                         stripos($lowerMessage, 'do not') !== false) {
                    $collectedData['has_driver_license'] = false;
                }
            }
        }

        // Extract birth date
        if (empty($collectedData['birth_date'])) {
            if (stripos($lastAssistantMessage, 'birth') !== false || 
                stripos($lastAssistantMessage, 'date of birth') !== false) {
                // Try to extract date in various formats
                if (preg_match('/(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $message, $matches)) {
                    $collectedData['birth_date'] = sprintf('%04d-%02d-%02d', $matches[1], $matches[2], $matches[3]);
                } elseif (preg_match('/(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})/', $message, $matches)) {
                    $collectedData['birth_date'] = sprintf('%04d-%02d-%02d', $matches[3], $matches[2], $matches[1]);
                }
            }
        }

        // Extract marital status
        if (empty($collectedData['marital_status'])) {
            if (stripos($lastAssistantMessage, 'marital') !== false || 
                stripos($lastAssistantMessage, 'status') !== false) {
                $lowerMsg = $lowerMessage;
                if (stripos($lowerMsg, 'single') !== false) {
                    $collectedData['marital_status'] = 'single';
                } elseif (stripos($lowerMsg, 'married') !== false) {
                    $collectedData['marital_status'] = 'married';
                } elseif (stripos($lowerMsg, 'divorced') !== false) {
                    $collectedData['marital_status'] = 'divorced';
                } elseif (stripos($lowerMsg, 'widowed') !== false) {
                    $collectedData['marital_status'] = 'widowed';
                }
            }
        }

        // Passport fields are no longer collected (passport_no, passport_expiry) as per requirements

        // Extract trade category
        if (empty($collectedData['trade_category'])) {
            if (stripos($lastAssistantMessage, 'trade') !== false || 
                stripos($lastAssistantMessage, 'category') !== false) {
                $collectedData['trade_category'] = ucwords($trimmedMessage);
            }
        }

        // Extract previous work experience
        if (!isset($collectedData['has_previous_work'])) {
            if (stripos($lastAssistantMessage, 'previous work') !== false || 
                stripos($lastAssistantMessage, 'worked before') !== false ||
                stripos($lastAssistantMessage, 'experience') !== false) {
                if (stripos($lowerMessage, 'yes') !== false || 
                    stripos($lowerMessage, 'have') !== false ||
                    stripos($lowerMessage, 'worked') !== false) {
                    $collectedData['has_previous_work'] = true;
                } elseif (stripos($lowerMessage, 'no') !== false || 
                         stripos($lowerMessage, "don't") !== false ||
                         stripos($lowerMessage, 'never') !== false) {
                    $collectedData['has_previous_work'] = false;
                }
            }
        }

        // Extract work experience data (only if has_previous_work is true)
        if (!empty($collectedData['has_previous_work'])) {
            // Initialize work_experiences array if not exists
            if (!isset($collectedData['work_experiences']) || !is_array($collectedData['work_experiences'])) {
                $collectedData['work_experiences'] = [];
            }
            
            // Get current experience index (which experience we're currently collecting)
            $currentIndex = $collectedData['current_experience_index'] ?? 0;
            
            // Ensure we have an array entry for current experience
            if (!isset($collectedData['work_experiences'][$currentIndex])) {
                $collectedData['work_experiences'][$currentIndex] = [];
            }
            
            $currentExperience = &$collectedData['work_experiences'][$currentIndex];

            // Extract employer/company name
            if (empty($currentExperience['employer'])) {
                if ((stripos($lastAssistantMessage, 'employer') !== false || stripos($lastAssistantMessage, 'company') !== false) &&
                    stripos($lastAssistantMessage, 'previous') !== false) {
                    $currentExperience['employer'] = ucwords($trimmedMessage);
                }
            }

            // Extract country of experience
            if (empty($currentExperience['country'])) {
                $isAskingAboutCountryOfExperience = 
                    stripos($lastAssistantMessage, 'country where you gained') !== false ||
                    stripos($lastAssistantMessage, 'country of experience') !== false ||
                    (stripos($lastAssistantMessage, 'country') !== false && stripos($lastAssistantMessage, 'experience') !== false && stripos($lastAssistantMessage, 'gain') !== false);
                
                if ($isAskingAboutCountryOfExperience) {
                    $countryName = $trimmedMessage;
                    $countryName = preg_replace('/\b(in|from|at|the|a|an)\b/i', '', $countryName);
                    $countryName = trim($countryName);
                    
                    if (!empty($countryName) && strlen($countryName) > 1) {
                        $currentExperience['country'] = ucwords(strtolower($countryName));
                    }
                }
            }

            // Extract job title
            if (empty($currentExperience['job_title'])) {
                if (stripos($lastAssistantMessage, 'job title') !== false || 
                    stripos($lastAssistantMessage, 'position') !== false) {
                    $currentExperience['job_title'] = ucwords($trimmedMessage);
                }
            }

            // Extract responsibilities/achievements
            if (empty($currentExperience['responsibilities'])) {
                if (stripos($lastAssistantMessage, 'responsibilities') !== false || 
                    stripos($lastAssistantMessage, 'achievements') !== false ||
                    stripos($lastAssistantMessage, 'main responsibilities') !== false) {
                    $currentExperience['responsibilities'] = $trimmedMessage;
                }
            }

            // Extract from_date and to_date
            if (empty($currentExperience['from_date']) || empty($currentExperience['to_date'])) {
                if (stripos($lastAssistantMessage, 'from') !== false && stripos($lastAssistantMessage, 'to') !== false) {
                    // Try to extract dates in format "YYYY-MM to YYYY-MM" or "YYYY-MM-DD to YYYY-MM-DD" or "From YYYY-MM to YYYY-MM"
                    if (preg_match('/(?:from\s+)?(\d{4}-\d{2}(?:-\d{2})?)\s*(?:to|–|-|until|–)\s*(\d{4}-\d{2}(?:-\d{2})?)/i', $message, $matches)) {
                        $currentExperience['from_date'] = $matches[1];
                        $currentExperience['to_date'] = $matches[2];
                    } elseif (preg_match('/(\d{4}-\d{2}(?:-\d{2})?)/', $message, $matches)) {
                        // If only one date found, check if it's from or to based on context and what's already collected
                        if (empty($currentExperience['from_date']) && (stripos($message, 'from') !== false || stripos($lastAssistantMessage, 'from') !== false)) {
                            $currentExperience['from_date'] = $matches[1];
                        } elseif (empty($currentExperience['to_date']) && (stripos($message, 'to') !== false || stripos($message, 'until') !== false || stripos($lastAssistantMessage, 'to') !== false)) {
                            $currentExperience['to_date'] = $matches[1];
                        } elseif (empty($currentExperience['from_date'])) {
                            // If from_date is empty and we only have one date, assume it's from_date
                            $currentExperience['from_date'] = $matches[1];
                        } elseif (empty($currentExperience['to_date'])) {
                            // If to_date is empty and we only have one date, assume it's to_date
                            $currentExperience['to_date'] = $matches[1];
                        }
                    }
                }
            }

            // Extract has_more_experience (do you want to add another experience?)
            if (!isset($currentExperience['has_more_experience']) && 
                (stripos($lastAssistantMessage, 'another experience') !== false || 
                 stripos($lastAssistantMessage, 'add another') !== false)) {
                if (stripos($lowerMessage, 'yes') !== false || stripos($lowerMessage, 'y') !== false) {
                    $currentExperience['has_more_experience'] = true;
                    // Increment index for next experience
                    $collectedData['current_experience_index'] = $currentIndex + 1;
                } elseif (stripos($lowerMessage, 'no') !== false || stripos($lowerMessage, 'n') !== false) {
                    $currentExperience['has_more_experience'] = false;
                    // Mark work experience collection as complete
                    $collectedData['work_experience_complete'] = true;
                }
            }
            
            // Update the experience back to the array
            $collectedData['work_experiences'][$currentIndex] = $currentExperience;
        }

        // Basic skills are now merged with keyskills - no separate extraction needed

        // Extract working hours ability
        if (!isset($collectedData['working_hours_ability'])) {
            if (stripos($lastAssistantMessage, 'working hours') !== false || 
                stripos($lastAssistantMessage, 'long hours') !== false) {
                if (stripos($lowerMessage, 'yes') !== false || 
                    stripos($lowerMessage, 'can') !== false) {
                    $collectedData['working_hours_ability'] = true;
                } elseif (stripos($lowerMessage, 'no') !== false) {
                    $collectedData['working_hours_ability'] = false;
                }
            }
        }

        // Extract overtime acceptance
        if (!isset($collectedData['overtime_acceptance'])) {
            if (stripos($lastAssistantMessage, 'overtime') !== false) {
                if (stripos($lowerMessage, 'yes') !== false || 
                    stripos($lowerMessage, 'accept') !== false) {
                    $collectedData['overtime_acceptance'] = true;
                } elseif (stripos($lowerMessage, 'no') !== false) {
                    $collectedData['overtime_acceptance'] = false;
                }
            }
        }

        // Extract languages
        if (empty($collectedData['languages']) || !is_array($collectedData['languages'])) {
            if (stripos($lastAssistantMessage, 'language') !== false) {
                $languages = array_map('trim', explode(',', $trimmedMessage));
                $languages = array_filter($languages, function($lang) {
                    return strlen($lang) > 1;
                });
                if (!empty($languages)) {
                    $collectedData['languages'] = array_values(array_map('ucwords', $languages));
                }
            }
        }

        // Extract visa type (employment / visit / other / n/a)
        if (empty($collectedData['visa_type'])) {
            if (stripos($lastAssistantMessage, 'visa') !== false) {
                $lowerMsg = $lowerMessage;
                if (stripos($lowerMsg, 'employment') !== false) {
                    $collectedData['visa_type'] = 'employment';
                } elseif (stripos($lowerMsg, 'visit') !== false) {
                    $collectedData['visa_type'] = 'visit';
                } elseif (stripos($lowerMsg, 'n/a') !== false || stripos($lowerMsg, 'na') !== false || stripos($lowerMsg, 'not applicable') !== false) {
                    $collectedData['visa_type'] = 'n/a';
                } else {
                    $collectedData['visa_type'] = ucwords($trimmedMessage);
                }
            }
        }

        // Extract ability to join within 30 days
        if (!isset($collectedData['can_join_within_30_days'])) {
            if (stripos($lastAssistantMessage, '30 days') !== false || stripos($lastAssistantMessage, 'thirty days') !== false) {
                if (stripos($lowerMessage, 'yes') !== false || stripos($lowerMessage, 'can') !== false) {
                    $collectedData['can_join_within_30_days'] = true;
                } elseif (stripos($lowerMessage, 'no') !== false) {
                    $collectedData['can_join_within_30_days'] = false;
                }
            }
        }

        // Extract final information confirmation
        if (!isset($collectedData['info_confirmed'])) {
            // Check for confirmation question in both English and Arabic
            $isConfirmationQuestion = 
                (stripos($lastAssistantMessage, 'confirm') !== false && stripos($lastAssistantMessage, 'information') !== false) ||
                (stripos($lastAssistantMessage, 'تأكد') !== false || stripos($lastAssistantMessage, 'تأكيد') !== false) ||
                (stripos($lastAssistantMessage, 'صحيحة') !== false || stripos($lastAssistantMessage, 'صحيح') !== false);
            
            if ($isConfirmationQuestion) {
                // Check for yes in English or Arabic
                if (stripos($lowerMessage, 'yes') !== false || 
                    stripos($trimmedMessage, 'نعم') !== false ||
                    stripos($message, 'نعم') !== false) {
                    $collectedData['info_confirmed'] = true;
                } elseif (stripos($lowerMessage, 'no') !== false || 
                         stripos($trimmedMessage, 'لا') !== false ||
                         stripos($message, 'لا') !== false) {
                    $collectedData['info_confirmed'] = false;
                }
            }
        }

        try {
            $session->updateCollectedData($collectedData);
        } catch (\Exception $e) {
            Log::error('Failed to update collected data', [
                'session_id' => $session->session_id ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            // Don't throw - allow the conversation to continue
        }
    }

    /**
     * Get missing required fields
     */
    private function getMissingFields(array $collectedData): array
    {
        $missing = [];
        $hasPreviousWork = $collectedData['has_previous_work'] ?? null;
        $highestEducation = $collectedData['highest_education'] ?? null;

        // Education detail fields - only required if highest_education is bachelor, masters, or doctorate
        $educationDetailFields = ['education_degree', 'education_university', 'education_year', 'education_country'];
        $requiresEducationDetails = in_array($highestEducation, ['bachelor', 'masters', 'doctorate']);

        foreach (self::REQUIRED_FIELDS as $field) {
            if (!isset($collectedData[$field]) || 
                $collectedData[$field] === null || 
                $collectedData[$field] === '' ||
                (is_array($collectedData[$field]) && empty($collectedData[$field]))
            ) {
                $missing[] = $field;
            }
        }

        // Handle work experiences dynamically (only if has_previous_work is true)
        if ($hasPreviousWork === true && (!isset($collectedData['work_experience_complete']) || !$collectedData['work_experience_complete'])) {
            $workExperiences = $collectedData['work_experiences'] ?? [];
            $currentIndex = $collectedData['current_experience_index'] ?? 0;
            $currentExperience = $workExperiences[$currentIndex] ?? [];
            
            // Required fields for each work experience
            $requiredExperienceFields = ['employer', 'country', 'job_title', 'responsibilities', 'from_date', 'to_date'];
            
            // Check which fields are missing for current experience
            $allFieldsCollected = true;
            foreach ($requiredExperienceFields as $expField) {
                if (empty($currentExperience[$expField])) {
                    $allFieldsCollected = false;
                    break;
                }
            }
            
            // If there are missing fields, add work_experience to missing array
            if (!$allFieldsCollected) {
                $hasPreviousWorkIndex = array_search('has_previous_work', $missing);
                if ($hasPreviousWorkIndex !== false && !in_array('work_experience', $missing)) {
                    array_splice($missing, $hasPreviousWorkIndex + 1, 0, 'work_experience');
                } elseif (!in_array('work_experience', $missing)) {
                    $missing[] = 'work_experience';
                }
            } else {
                // All fields collected for current experience, check if user wants to add another
                if (!isset($currentExperience['has_more_experience'])) {
                    if (!in_array('work_experience_more', $missing)) {
                        $workExpIndex = array_search('work_experience', $missing);
                        $hasPreviousWorkIndex = array_search('has_previous_work', $missing);
                        $insertPos = ($workExpIndex !== false) ? $workExpIndex + 1 : (($hasPreviousWorkIndex !== false) ? $hasPreviousWorkIndex + 1 : count($missing));
                        array_splice($missing, $insertPos, 0, 'work_experience_more');
                    }
                } elseif ($currentExperience['has_more_experience'] === true) {
                    // User wants to add another, check next experience
                    $nextExperience = $workExperiences[$currentIndex + 1] ?? [];
                    $nextAllFieldsCollected = true;
                    foreach ($requiredExperienceFields as $expField) {
                        if (empty($nextExperience[$expField])) {
                            $nextAllFieldsCollected = false;
                            break;
                        }
                    }
                    if (!$nextAllFieldsCollected && !in_array('work_experience', $missing)) {
                        $hasPreviousWorkIndex = array_search('has_previous_work', $missing);
                        $insertPos = ($hasPreviousWorkIndex !== false) ? $hasPreviousWorkIndex + 1 : count($missing);
                        array_splice($missing, $insertPos, 0, 'work_experience');
                    }
                }
                // If has_more_experience is false, work_experience_complete should be set by extractDataFromMessage
            }
        }

        // Add education detail fields if highest_education is collected and requires details
        // Only add these after highest_education is already collected (not when it's still missing)
        if ($requiresEducationDetails && !empty($highestEducation) && !in_array('highest_education', $missing)) {
            foreach ($educationDetailFields as $field) {
                if (!isset($collectedData[$field]) || 
                    $collectedData[$field] === null || 
                    $collectedData[$field] === '' ||
                    (is_array($collectedData[$field]) && empty($collectedData[$field]))
                ) {
                    if (!in_array($field, $missing)) {
                        // Insert before trade_category to maintain flow
                        $tradeCategoryPos = array_search('trade_category', $missing);
                        if ($tradeCategoryPos !== false) {
                            array_splice($missing, $tradeCategoryPos, 0, $field);
                        } else {
                            $missing[] = $field;
                        }
                    }
                }
            }
        }

        return $missing;
    }

    /**
     * Get initial greeting message
     */
    private function getInitialGreeting(string $language = 'en'): string
    {
        if ($language === 'ar') {
            return "مرحباً! 👋 أنا مساعد التوظيف الخاص بك. أنا هنا لمساعدتك في إكمال ملفك الشخصي خطوة بخطوة.

دعنا نبدأ! ما هو اسمك الكامل؟ (الاسم الأول واسم العائلة)";
        }
        
        return "Hello! 👋 I'm your recruitment assistant. I'm here to help you complete your profile step by step. 

Let's start! What is your full name? (First name and last name)";
    }

    /**
     * Get completion message
     */
    private function getCompletionMessage(string $firstName = '', string $language = 'en'): string
    {
        if ($language === 'ar') {
            $greeting = !empty($firstName) ? "، {$firstName}" : "";
            return "رائع! تم إعداد ملفك الشخصي بالكامل. شكرًا لك على تقديم المعلومات{$greeting}. نتمنى لك حظًا موفقًا في البحث عن وظيفة! إذا كنت بحاجة إلى أي مساعدة إضافية، لا تتردد في التواصل معنا.";
        }
        
        $greeting = !empty($firstName) ? ", {$firstName}" : "";
        return "Awesome! Your profile is all set. Thank you for providing the information{$greeting}. We wish you the best of luck in your job search! If you need any further assistance, feel free to reach out.";
    }

    /**
     * Get session by ID
     */
    public function getSession(string $sessionId): ?ChatbotSession
    {
        return ChatbotSession::where('session_id', $sessionId)->first();
    }

    /**
     * Get user's active session
     */
    public function getActiveSession(int $userId): ?ChatbotSession
    {
        return ChatbotSession::where('user_id', $userId)
            ->where('status', 'in_progress')
            ->latest()
            ->first();
    }

    /**
     * Complete session and return collected data
     */
    public function completeSession(string $sessionId): array
    {
        $session = ChatbotSession::where('session_id', $sessionId)->firstOrFail();
        
        if (!$session->isCompleted()) {
            $session->markAsCompleted();
        }

        return $session->collected_data ?? [];
    }

    /**
     * Get fallback response when OpenAI API is unavailable
     */
    private function getFallbackResponse(array $collectedData, array $missingFields, string $language = 'en'): array
    {
        // Use provided language or get from collected data
        if ($language === 'en' && isset($collectedData['language'])) {
            $language = $collectedData['language'];
        }
        
        // Only mark as completed if all fields are collected AND user has confirmed
        if (empty($missingFields) && isset($collectedData['info_confirmed']) && $collectedData['info_confirmed'] === true) {
            $firstName = $collectedData['first_name'] ?? '';
            return [
                'message' => $this->getCompletionMessage($firstName, $language),
                'completed' => true,
            ];
        }
        
        // If all fields collected but not confirmed yet, ask for confirmation
        if (empty($missingFields) && (!isset($collectedData['info_confirmed']) || $collectedData['info_confirmed'] !== true)) {
            $message = $language === 'ar'
                ? 'أخيرًا، يرجى التأكد من أن جميع المعلومات التي قدمتها صحيحة. فقط أجب بـ "نعم" أو "لا".'
                : 'Lastly, please confirm that all the information you provided is correct. Just reply with "yes" or "no."';
            return [
                'message' => $message,
                'completed' => false,
            ];
        }

        $nextField = $missingFields[0];
        $hasPreviousWork = $collectedData['has_previous_work'] ?? null;
        $highestEducation = $collectedData['highest_education'] ?? null;
        
        // Handle work experience fields dynamically
        if ($nextField === 'work_experience') {
            if ($hasPreviousWork === false) {
                // Skip work experience if user has no previous work
                $missingFields = array_filter($missingFields, fn($f) => $f !== 'work_experience' && $f !== 'work_experience_more');
                if (empty($missingFields)) {
                    $message = $language === 'ar'
                        ? 'ممتاز! 🎉 لقد جمعت جميع المعلومات اللازمة. سيتم تحديث ملفك الشخصي قريبًا.'
                        : 'Perfect! 🎉 I\'ve collected all the necessary information. Your profile will be updated shortly.';
                    return [
                        'message' => $message,
                        'completed' => true,
                    ];
                }
                $nextField = $missingFields[0];
            } else {
                // Determine which work experience field to ask next
                $workExperiences = $collectedData['work_experiences'] ?? [];
                $currentIndex = $collectedData['current_experience_index'] ?? 0;
                $currentExperience = $workExperiences[$currentIndex] ?? [];
                
                if (empty($currentExperience['employer'])) {
                    $message = $language === 'ar'
                        ? 'شكرًا لك! ما هو اسم صاحب العمل/الشركة السابق؟'
                        : 'Thank you! What was the name of your previous employer/company?';
                    return [
                        'message' => $message,
                        'completed' => false,
                    ];
                } elseif (empty($currentExperience['country'])) {
                    $message = $language === 'ar'
                        ? 'شكرًا لك على ذلك! الآن، هل يمكنك إخباري بالدولة التي اكتسبت فيها خبرتك العملية؟'
                        : 'Thank you for that! Now, could you please tell me the country where you gained your work experience?';
                    return [
                        'message' => $message,
                        'completed' => false,
                    ];
                } elseif (empty($currentExperience['responsibilities'])) {
                    $message = $language === 'ar'
                        ? 'ما هي مسؤولياتك الرئيسية / إنجازاتك؟'
                        : 'What were your main responsibilities / achievements?';
                    return [
                        'message' => $message,
                        'completed' => false,
                    ];
                } elseif (empty($currentExperience['job_title'])) {
                    $message = $language === 'ar'
                        ? 'ما كان مسمى وظيفتك؟'
                        : 'What was your job title?';
                    return [
                        'message' => $message,
                        'completed' => false,
                    ];
                } elseif (empty($currentExperience['from_date']) || empty($currentExperience['to_date'])) {
                    $message = $language === 'ar'
                        ? 'ما كانت مدة هذه الوظيفة؟ يرجى تقديم التواريخ بالتنسيق: من YYYY-MM إلى YYYY-MM (مثال: من 2020-01 إلى 2022-12)'
                        : 'What was the duration of this job? Please provide the dates in format: From YYYY-MM to YYYY-MM (e.g., From 2020-01 to 2022-12)';
                    return [
                        'message' => $message,
                        'completed' => false,
                    ];
                } else {
                    // All fields collected, ask if they want to add another
                    $nextField = 'work_experience_more';
                }
            }
        }
        
        if ($nextField === 'work_experience_more') {
            $message = $language === 'ar'
                ? 'هل تريد إضافة تجربة أخرى؟ (يرجى الإجابة بنعم أو لا)'
                : 'Do you want to add another experience? (Please answer yes or no)';
            return [
                'message' => $message,
                'completed' => false,
            ];
        }

        // Skip education detail fields if highest_education is basic
        $educationDetailFields = ['education_degree', 'education_university', 'education_year', 'education_country'];
        if ($highestEducation === 'basic' && in_array($nextField, $educationDetailFields)) {
            $missingFields = array_filter($missingFields, fn($f) => !in_array($f, $educationDetailFields));
            if (empty($missingFields)) {
                $message = $language === 'ar'
                    ? 'ممتاز! 🎉 لقد جمعت جميع المعلومات اللازمة. سيتم تحديث ملفك الشخصي قريبًا.'
                    : 'Perfect! 🎉 I\'ve collected all the necessary information. Your profile will be updated shortly.';
                return [
                    'message' => $message,
                    'completed' => true,
                ];
            }
            $nextField = $missingFields[0];
        }
        
        $questions = $this->getFallbackQuestions($language);

        $question = $questions[$nextField] ?? ($language === 'ar' 
            ? 'يرجى تقديم المعلومات التالية: ' . $nextField
            : 'Please provide the following information: ' . $nextField);
        
        return [
            'message' => $question,
            'completed' => false,
        ];
    }

    /**
     * Get fallback questions based on language
     */
    private function getFallbackQuestions(string $language = 'en'): array
    {
        if ($language === 'ar') {
            return [
                'first_name' => 'ما هو اسمك الأول؟',
                'last_name' => 'ما هو اسم عائلتك؟',
                'phone_number' => 'الآن، هل يمكنك تقديم رقم هاتفك مع رمز الدولة؟ على سبيل المثال، +966 للمملكة العربية السعودية، +971 للإمارات العربية المتحدة، +974 لقطر، إلخ. يرجى تضمين رمز الدولة متبوعًا برقم هاتفك.',
                'phone_country_code' => 'ما هو رمز الدولة لهاتفك؟ (مثال: +966، +971، +974)',
                'nationality' => 'ما هي جنسيتك؟',
                'current_country' => 'الآن، في أي دولة تقيم حاليًا؟',
                'birth_date' => 'ما هو تاريخ ميلادك؟ (التنسيق: YYYY-MM-DD، مثال: 1990-05-15)',
                'highest_education' => 'بعد ذلك، هل يمكنك إخباري بمستوى تعليمك الأعلى؟ خياراتك هي: أساسي، بكالوريوس، ماجستير، أو دكتوراه.',
                'education_degree' => 'ما هي الدرجة / المؤهل الذي حصلت عليه؟',
                'education_university' => 'ما هو اسم الجامعة / المعهد الذي درست فيه؟',
                'education_year' => 'في أي عام أكملت دراستك؟ (يرجى تقديم السنة، مثال: 2020)',
                'education_country' => 'في أي دولة أكملت تعليمك؟',
                'trade_category' => 'الآن، دعنا ننتقل إلى معلومات وظيفتك. ما هي مهنتك أو فئتك؟ على سبيل المثال، هل أنت عامل، مساعد، منظف، محمل، أم لديك لقب آخر؟',
                'experience' => 'كم سنة من الخبرة لديك؟ (يرجى تقديم رقم)',
                'has_previous_work' => 'هل عملت من قبل؟ (يرجى الإجابة بنعم أو لا)',
                'work_experience' => 'شكرًا لك! ما هو اسم صاحب العمل/الشركة السابق؟',
                'work_experience_more' => 'هل تريد إضافة تجربة أخرى؟ (يرجى الإجابة بنعم أو لا)',
                'keyskills' => 'شكرًا لك! الآن، دعنا ننتقل إلى مهاراتك. يرجى سرد 3 إلى 5 مهارات على الأقل لديك، مفصولة بفواصل. على سبيل المثال: القيادة، التحميل/التفريغ، خدمة العملاء، التنظيف، أو أي مهارات أخرى ذات صلة.',
                'working_hours_ability' => 'هل يمكنك العمل لساعات طويلة؟ (يرجى الإجابة بنعم أو لا)',
                'overtime_acceptance' => 'هل تقبل العمل الإضافي؟ (يرجى الإجابة بنعم أو لا)',
                'has_driver_license' => 'هل لديك رخصة قيادة سارية؟ (يرجى الإجابة بنعم أو لا)',
                'languages' => 'ما هي اللغات التي تتحدثها؟ (مثال: العربية، الإنجليزية (أساسي)، أخرى)',
                'visa_type' => 'هل أنت حاليًا على تأشيرة عمل أو تأشيرة زيارة في الإمارات العربية المتحدة؟ إذا لم تكن في الإمارات، يمكنك الإجابة بـ N/A.',
                'can_join_within_30_days' => 'هل يمكنك الانضمام إلى وظيفة جديدة خلال 30 يومًا أو أقل؟ (يرجى الإجابة بنعم أو لا)',
                'info_confirmed' => 'يرجى التأكد من أن جميع المعلومات التي قدمتها صحيحة. (يرجى الإجابة بنعم أو لا)',
            ];
        }

        return [
            'first_name' => 'What is your first name?',
            'last_name' => 'What is your last name?',
            'phone_number' => 'Now, could you please provide your phone number with the country code? For example, +966 for Saudi Arabia, +971 for UAE, +974 for Qatar, etc. Please include the country code followed by your phone number.',
            'phone_country_code' => 'What is your phone country code? (e.g., +966, +971, +974)',
            'nationality' => 'What is your nationality?',
            'current_country' => 'Now, in which country are you currently located?',
            'birth_date' => 'What is your date of birth? (Format: YYYY-MM-DD, e.g., 1990-05-15)',
            'highest_education' => 'Next, could you please tell me your highest education level? Your options are: basic, bachelor, masters, or doctorate.',
            'education_degree' => 'What is the Degree / Qualification you obtained?',
            'education_university' => 'What is the name of the University / Institute where you studied?',
            'education_year' => 'In which year did you complete your degree? (Please provide the year, e.g., 2020)',
            'education_country' => 'In which country did you complete your education?',
            'trade_category' => 'Now, let\'s move on to your job information. What is your trade or category? For example, are you a worker, assistant, cleaner, loader, or do you have another title?',
            'experience' => 'How many years of experience do you have? (Please provide a number)',
            'has_previous_work' => 'Have you worked before? (Please answer yes or no)',
            'work_experience' => 'Thank you! What was the name of your previous employer/company?',
            'work_experience_more' => 'Do you want to add another experience? (Please answer yes or no)',
            'keyskills' => 'Thank you! Now, let\'s move on to your skills. Please list at least 3 to 5 skills you have, separated by commas. For example: driving, loading/unloading, customer service, cleaning, or any other relevant skills.',
            'working_hours_ability' => 'Can you work long hours? (Please answer yes or no)',
            'overtime_acceptance' => 'Do you accept overtime work? (Please answer yes or no)',
            'has_driver_license' => 'Do you have a valid driving license? (Please answer yes or no)',
            'languages' => 'What languages do you speak? (e.g., Arabic, English (Basic), Other)',
            'visa_type' => 'Are you currently on Employment visa or Visit visa in the UAE? If you are not in UAE, you can answer N/A.',
            'can_join_within_30_days' => 'Can you join a new job within 30 days or less? (Please answer yes or no)',
            'info_confirmed' => 'Please confirm that all the information you provided is correct. (Please answer yes or no)',
        ];
    }
}

