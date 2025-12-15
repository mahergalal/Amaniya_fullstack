<?php

return [
    /*
    |--------------------------------------------------------------------------
    | OpenAI API Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration for OpenAI API integration including API key, model,
    | and other settings.
    |
    */

    'api_key' => env('OPENAI_API_KEY'),

    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),

    'whisper_model' => env('OPENAI_WHISPER_MODEL', 'whisper-1'),

    'max_tokens' => env('OPENAI_MAX_TOKENS', 2000),

    'temperature' => env('OPENAI_TEMPERATURE', 0.7),

    'timeout' => env('OPENAI_TIMEOUT', 60),

];

