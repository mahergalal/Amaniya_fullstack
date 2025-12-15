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

    'api_key' => env('OPENAI_API_KEY', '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'),

    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),

    'whisper_model' => env('OPENAI_WHISPER_MODEL', 'whisper-1'),

    'max_tokens' => env('OPENAI_MAX_TOKENS', 2000),

    'temperature' => env('OPENAI_TEMPERATURE', 0.7),

    'timeout' => env('OPENAI_TIMEOUT', 60),

];

