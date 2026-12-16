<?php

return [
    // Gemini AI Configuration (loaded from .env / server environment)
    'gemini_api_key' => getenv('GEMINI_API_KEY') ?: '',
    'gemini_model' => getenv('GEMINI_MODEL') ?: 'gemini-3.8-flash',
    'gemini_api_name' => 'Gemini API Key Siakad',
    'gemini_project_id' => getenv('GEMINI_PROJECT_ID') ?: '',
];
