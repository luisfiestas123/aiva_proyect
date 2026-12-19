<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Configuración Global de AIVA Commerce SaaS Platform
    |--------------------------------------------------------------------------
    */

    'ai' => [
        'provider' => env('AI_PROVIDER', 'GROQ'),
        'groq' => [
            'key' => env('GROQ_API_KEY'),
            'model' => env('GROQ_MODEL', 'openai/gpt-oss-120b'),
        ],
        'openai' => [
            'key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
        ],
        // OpenRouter: compatible con la API de OpenAI. Permite usar cualquier modelo
        // del catálogo de OpenRouter definiendo OPENROUTER_MODEL (ej. "openai/gpt-4o",
        // "anthropic/claude-3.5-sonnet", "google/gemini-flash-1.5", etc.).
        'openrouter' => [
            'key' => env('OPENROUTER_API_KEY'),
            'model' => env('OPENROUTER_MODEL', 'openai/gpt-4o-mini'),
            'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        ],
        'gemini' => [
            'key' => env('GEMINI_API_KEY'),
            'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
        ],
        'ollama' => [
            'url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
            'model' => env('OLLAMA_MODEL', 'llama3.2'),
        ],
        'deepseek' => [
            'key' => env('DEEPSEEK_API_KEY'),
        ],
    ],

    'whatsapp' => [
        // R4-05B: Sin valores por defecto. Deben definirse en .env; si faltan,
        // la verificación de firma/token falla de forma cerrada (fail-closed).
        'app_secret' => env('WHATSAPP_APP_SECRET'),
        'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_PHONE_NUMBER_ID'),
        'business_account_id' => env('WHATSAPP_BUSINESS_ACCOUNT_ID'),
    ],

    'gateway' => [
        // URL del gateway de WhatsApp (whatsapp-qr-gateway) para que la plataforma
        // consulte el QR/estado y dispare la re-vinculación sin usar la terminal.
        'url' => env('GATEWAY_OUTBOUND_URL', 'http://127.0.0.1:3000'),
        // R4-05B: Sin secreto por defecto. Obligatorio en .env (GATEWAY_SECRET / AIVA_GATEWAY_SECRET).
        'secret' => env('GATEWAY_SECRET', env('AIVA_GATEWAY_SECRET')),
    ],

];
