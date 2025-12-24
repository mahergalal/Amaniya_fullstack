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
        'accommodation_provided',
        'food_provided',
        'expected_salary',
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
    public function startSession(int $userId): ChatbotSession
    {
        $sessionId = Str::uuid()->toString();

        // Send initial greeting
        $initialMessage = $this->getInitialGreeting();
        
        $session = ChatbotSession::create([
            'user_id' => $userId,
            'session_id' => $sessionId,
            'status' => 'in_progress',
            'collected_data' => [],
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
    public function processMessage(string $sessionId, string $userMessage): array
    {
        $session = ChatbotSession::where('session_id', $sessionId)->firstOrFail();

        if ($session->isCompleted()) {
            return [
                'message' => 'This session is already completed. Please start a new session.',
                'completed' => true,
            ];
        }

        // Add user message
        $session->addMessage('user', $userMessage);

        // Extract data from user message
        $this->extractDataFromMessage($session, $userMessage);

        // Refresh session to get updated data
        $session->refresh();

        // Get bot response
        $botResponse = $this->getBotResponse($session);

        // Add bot response
        $session->addMessage('assistant', $botResponse['message']);

        // Check if all data is collected
        if ($botResponse['completed'] ?? false) {
            $session->markAsCompleted();
        }

        return $botResponse;
    }

    /**
     * Get bot response using OpenAI
     */
    private function getBotResponse(ChatbotSession $session): array
    {
        $collectedData = $session->collected_data ?? [];
        $messages = $session->messages ?? [];

        // If user explicitly said the information is NOT correct, do not complete the flow
        if (array_key_exists('info_confirmed', $collectedData) && $collectedData['info_confirmed'] === false) {
            return [
                'message' => 'Thanks for your honesty. Since the information is not correct, please start a new conversation to enter your details again. This session will not be used to update your profile.',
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
                'message' => $this->getCompletionMessage($firstName),
                'completed' => true,
                'collected_data' => $collectedData,
            ];
        }
        
        // If all fields collected but not confirmed yet, ask for confirmation
        if (empty($missingFields) && (!isset($collectedData['info_confirmed']) || $collectedData['info_confirmed'] !== true)) {
            // All data collected but not confirmed - ask for confirmation
            return [
                'message' => 'Lastly, please confirm that all the information you provided is correct. Just reply with "yes" or "no."',
                'completed' => false,
                'collected_data' => $collectedData,
            ];
        }

        // Build system prompt
        $systemPrompt = $this->buildSystemPrompt($collectedData, $missingFields);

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

            return [
                'message' => $response['content'] ?? 'I apologize, but I received an empty response. Please try again.',
                'completed' => false,
            ];
        } catch (\Exception $e) {
            Log::error('Chatbot OpenAI Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'session_id' => $session->session_id,
                'messages_count' => count($openAIMessages),
            ]);

            // Check if it's a quota/billing error
            if (str_contains($e->getMessage(), 'quota') || str_contains($e->getMessage(), 'billing') || str_contains($e->getMessage(), 'insufficient_quota')) {
                // Use fallback response when OpenAI quota is exceeded
                return $this->getFallbackResponse($collectedData, $missingFields);
            }

            // Return a more helpful error message for other errors
            $errorMessage = 'I apologize, but I encountered a technical issue. ';
            if (str_contains($e->getMessage(), 'API key') || str_contains($e->getMessage(), '401')) {
                $errorMessage .= 'There seems to be an authentication issue. Please contact support.';
            } elseif (str_contains($e->getMessage(), 'timeout') || str_contains($e->getMessage(), '504')) {
                $errorMessage .= 'The service is taking too long to respond. Please try again in a moment.';
            } else {
                $errorMessage .= 'Please try again or contact support if the problem persists.';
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
    private function buildSystemPrompt(array $collectedData, array $missingFields): string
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
18. Accommodation Provided (accommodation_provided: company if yes, not_required if no - ask yes/no)
19. Food Provided (food_provided: company if yes, not_required if no - ask yes/no)
20. Driving License (has_driver_license - boolean: yes/no)

UAE & Availability:
21. Visa Type (visa_type - employment, visit, or other). Only ask this after knowing the worker is in United Arab Emirates. Question example:
   \"Are you currently on Employment visa or Visit visa in the UAE? If you are not in UAE, you can answer N/A.\"
22. Joining Time (can_join_within_30_days - boolean: yes/no). Ask:
   \"Can you join a new job within 30 days or less? (Please answer yes or no)\"

Salary & Languages:
23. Expected Salary in AED (expected_salary - number)
24. Languages (languages - array, e.g., Arabic, English (Basic), Other)

Final Confirmation:
25. Information Confirmation (info_confirmed - boolean: yes/no). Ask:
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
- Use Arabic or English based on user's language preference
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
            if (stripos($lastAssistantMessage, 'phone') !== false) {
                // Remove all non-digit characters except +
                $phone = preg_replace('/[^\d+]/', '', $trimmedMessage);
                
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
            if (stripos($lastAssistantMessage, 'country code') !== false) {
                $phone = preg_replace('/[^\d+]/', '', $trimmedMessage);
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

        // Extract accommodation provided
        if (empty($collectedData['accommodation_provided'])) {
            if (stripos($lastAssistantMessage, 'accommodation') !== false || 
                stripos($lastAssistantMessage, 'housing') !== false) {
                $lowerMsg = $lowerMessage;

                // Yes => needs accommodation from company
                if (stripos($lowerMsg, 'yes') !== false ||
                    stripos($lowerMsg, 'y') !== false ||
                    stripos($lowerMsg, 'need') !== false ||
                    stripos($lowerMsg, 'required') !== false ||
                    stripos($lowerMsg, 'company') !== false) {
                    $collectedData['accommodation_provided'] = 'company';
                }
                // No => does not need accommodation
                elseif (stripos($lowerMsg, 'no') !== false || 
                        stripos($lowerMsg, 'n') !== false ||
                        stripos($lowerMsg, 'not required') !== false || 
                        stripos($lowerMsg, 'not needed') !== false ||
                        stripos($lowerMsg, 'not_required') !== false ||
                        stripos($lowerMsg, "don't") !== false ||
                        stripos($lowerMsg, 'do not') !== false) {
                    $collectedData['accommodation_provided'] = 'not_required';
                }
            }
        }

        // Extract food provided
        if (empty($collectedData['food_provided'])) {
            if (stripos($lastAssistantMessage, 'food') !== false) {
                $lowerMsg = $lowerMessage;

                // Yes => needs food from company
                if (stripos($lowerMsg, 'yes') !== false ||
                    stripos($lowerMsg, 'y') !== false ||
                    stripos($lowerMsg, 'need') !== false ||
                    stripos($lowerMsg, 'required') !== false ||
                    stripos($lowerMsg, 'company') !== false) {
                    $collectedData['food_provided'] = 'company';
                }
                // No => does not need food
                elseif (stripos($lowerMsg, 'no') !== false || 
                        stripos($lowerMsg, 'n') !== false ||
                        stripos($lowerMsg, 'not required') !== false || 
                        stripos($lowerMsg, 'not needed') !== false ||
                        stripos($lowerMsg, 'not_required') !== false ||
                        stripos($lowerMsg, "don't") !== false ||
                        stripos($lowerMsg, 'do not') !== false) {
                    $collectedData['food_provided'] = 'not_required';
                }
            }
        }

        // Extract expected salary
        if (empty($collectedData['expected_salary'])) {
            if (stripos($lastAssistantMessage, 'salary') !== false || 
                stripos($lastAssistantMessage, 'expected') !== false) {
                if (preg_match('/(\d+)/', $message, $matches)) {
                    $collectedData['expected_salary'] = (int) $matches[1];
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
            if (stripos($lastAssistantMessage, 'confirm') !== false && stripos($lastAssistantMessage, 'information') !== false) {
                if (stripos($lowerMessage, 'yes') !== false) {
                    $collectedData['info_confirmed'] = true;
                } elseif (stripos($lowerMessage, 'no') !== false) {
                    $collectedData['info_confirmed'] = false;
                }
            }
        }

        $session->updateCollectedData($collectedData);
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
    private function getInitialGreeting(): string
    {
        return "Hello! 👋 I'm your recruitment assistant. I'm here to help you complete your profile step by step. 

Let's start! What is your full name? (First name and last name)";
    }

    /**
     * Get completion message
     */
    private function getCompletionMessage(string $firstName = ''): string
    {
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
    private function getFallbackResponse(array $collectedData, array $missingFields): array
    {
        // Only mark as completed if all fields are collected AND user has confirmed
        if (empty($missingFields) && isset($collectedData['info_confirmed']) && $collectedData['info_confirmed'] === true) {
            $firstName = $collectedData['first_name'] ?? '';
            return [
                'message' => $this->getCompletionMessage($firstName),
                'completed' => true,
            ];
        }
        
        // If all fields collected but not confirmed yet, ask for confirmation
        if (empty($missingFields) && (!isset($collectedData['info_confirmed']) || $collectedData['info_confirmed'] !== true)) {
            return [
                'message' => 'Lastly, please confirm that all the information you provided is correct. Just reply with "yes" or "no."',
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
                    return [
                        'message' => 'Perfect! 🎉 I\'ve collected all the necessary information. Your profile will be updated shortly.',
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
                    return [
                        'message' => 'Thank you! What was the name of your previous employer/company?',
                        'completed' => false,
                    ];
                } elseif (empty($currentExperience['country'])) {
                    return [
                        'message' => 'Thank you for that! Now, could you please tell me the country where you gained your work experience?',
                        'completed' => false,
                    ];
                } elseif (empty($currentExperience['responsibilities'])) {
                    return [
                        'message' => 'What were your main responsibilities / achievements?',
                        'completed' => false,
                    ];
                } elseif (empty($currentExperience['job_title'])) {
                    return [
                        'message' => 'What was your job title?',
                        'completed' => false,
                    ];
                } elseif (empty($currentExperience['from_date']) || empty($currentExperience['to_date'])) {
                    return [
                        'message' => 'What was the duration of this job? Please provide the dates in format: From YYYY-MM to YYYY-MM (e.g., From 2020-01 to 2022-12)',
                        'completed' => false,
                    ];
                } else {
                    // All fields collected, ask if they want to add another
                    $nextField = 'work_experience_more';
                }
            }
        }
        
        if ($nextField === 'work_experience_more') {
            return [
                'message' => 'Do you want to add another experience? (Please answer yes or no)',
                'completed' => false,
            ];
        }

        // Skip education detail fields if highest_education is basic
        $educationDetailFields = ['education_degree', 'education_university', 'education_year', 'education_country'];
        if ($highestEducation === 'basic' && in_array($nextField, $educationDetailFields)) {
            $missingFields = array_filter($missingFields, fn($f) => !in_array($f, $educationDetailFields));
            if (empty($missingFields)) {
                return [
                    'message' => 'Perfect! 🎉 I\'ve collected all the necessary information. Your profile will be updated shortly.',
                    'completed' => true,
                ];
            }
            $nextField = $missingFields[0];
        }
        
        $questions = [
            'first_name' => 'What is your first name?',
            'last_name' => 'What is your last name?',
            'phone_number' => 'Now, could you please provide your phone number with the country code? For example, +966 for Saudi Arabia, +971 for UAE, +974 for Qatar, etc. Please include the country code followed by your phone number.',
            'phone_country_code' => 'What is your phone country code? (e.g., +966, +971, +974)',
            'nationality' => 'What is your nationality?',
            'current_country' => 'Now, in which country are you currently located?',
            'birth_date' => 'What is your date of birth? (Format: YYYY-MM-DD, e.g., 1990-05-15)',
            //'marital_status' => 'What is your marital status? (single, married, divorced, or widowed)',
            // Passport questions removed as requested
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
            'accommodation_provided' => 'Now, can you tell me about accommodation? Will you need accommodation provided by the company, or is it not required? Please answer with "yes" or "no".',
            'food_provided' => 'Now, could you please let me know if food will be provided by the company or if it\'s not required? Please answer with "yes" or "no".',
            'has_driver_license' => 'Do you have a valid driving license? (Please answer yes or no)',
            'expected_salary' => 'What is your expected salary in AED? (Please provide a number)',
            'languages' => 'What languages do you speak? (e.g., Arabic, English (Basic), Other)',
            'visa_type' => 'Are you currently on Employment visa or Visit visa in the UAE? If you are not in UAE, you can answer N/A.',
            'can_join_within_30_days' => 'Can you join a new job within 30 days or less? (Please answer yes or no)',
            'info_confirmed' => 'Please confirm that all the information you provided is correct. (Please answer yes or no)',
        ];

        $question = $questions[$nextField] ?? 'Please provide the following information: ' . $nextField;
        
        return [
            'message' => $question,
            'completed' => false,
        ];
    }
}

