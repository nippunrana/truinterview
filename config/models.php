<?php
// AI provider + per-task model registry. To change a task's model, edit here.
// Uses Google AI Studio (Gemini API) OpenAI-compatible endpoint.
return [
    'provider' => [
        'base_url'    => 'https://generativelanguage.googleapis.com/v1beta/openai',
        'api_key_env' => 'GEMINI_API_KEY',
    ],
    'tasks' => [
        // Live interview room (latency-critical)
        'interview_chat'        => ['model' => 'gemini-3.5-flash-lite'],
        'interview_chat_vision' => ['model' => 'gemini-3.5-flash-lite'],
        'intent_classification' => ['model' => 'gemini-3.5-flash-lite'],

        // Background monitoring & grading
        // (max_tokens is generous where reasoning models spend completion tokens thinking
        //  before answering, or where outputs are long documents)
        'proctor_vision'        => ['model' => 'gemini-3.5-flash-lite', 'max_tokens' => 4096],
        'evaluation'            => ['model' => 'gemini-3.5-flash-lite', 'max_tokens' => 8192],
        'evaluation_vision'     => ['model' => 'gemini-3.5-flash-lite', 'max_tokens' => 4096],

        // Preparation & taxonomy (reasoning-critical)
        'question_generation'   => ['model' => 'gemini-3.5-flash-lite', 'temperature' => 0.7, 'max_tokens' => 8192],
        'taxonomy_match'        => ['model' => 'gemini-3.5-flash-lite'],

        // Resume pipeline
        'pdf_extract'           => ['model' => 'gemini-3.5-flash-lite', 'max_tokens' => 8192],
        'resume_qa'             => ['model' => 'gemini-3.5-flash-lite', 'max_tokens' => 4096],
        'resume_fix'            => ['model' => 'gemini-3.5-flash-lite', 'max_tokens' => 8192],
        'optimizer_analysis'    => ['model' => 'gemini-3.5-flash-lite', 'max_tokens' => 4096],
        'resume_rewrite'        => ['model' => 'gemini-3.5-flash-lite', 'max_tokens' => 8192],
    ],
];
