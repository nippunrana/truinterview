<?php
// AI provider + per-task model registry. To change a task's model, edit here.
// Uses Google AI Studio (Gemini API) OpenAI-compatible endpoint.
// 'group' lets users with their own API key override the model for that group of tasks;
// tasks without a group always use the model below (but still run on the user's key).
return [
    'provider' => [
        'base_url'    => 'https://generativelanguage.googleapis.com/v1beta/openai',
        'models_url'  => 'https://generativelanguage.googleapis.com/v1beta/models',
        'api_key_env' => 'GEMINI_API_KEY',
    ],
    // User-selectable model groups (key => label shown in AI settings)
    'groups' => [
        'interview'  => 'Live interview & question prep',
        'proctoring' => 'Proctoring (webcam vision)',
        'evaluation' => 'Evaluation & grading',
        'resume'     => 'Resume tools',
    ],
    'tasks' => [
        // Live interview room (latency-critical)
        'interview_chat'        => ['model' => 'gemini-3.5-flash-lite', 'group' => 'interview'],
        'interview_chat_vision' => ['model' => 'gemini-3.5-flash-lite', 'group' => 'interview'],
        'intent_classification' => ['model' => 'gemini-3.5-flash-lite', 'group' => 'interview'],

        // Background monitoring & grading
        // (max_tokens is generous where reasoning models spend completion tokens thinking
        //  before answering, or where outputs are long documents)
        'proctor_vision'        => ['model' => 'gemini-3.5-flash-lite', 'group' => 'proctoring', 'max_tokens' => 4096],
        'evaluation'            => ['model' => 'gemini-3.5-flash-lite', 'group' => 'evaluation', 'max_tokens' => 8192],
        'evaluation_vision'     => ['model' => 'gemini-3.5-flash-lite', 'group' => 'evaluation', 'max_tokens' => 4096],

        // Preparation & taxonomy (reasoning-critical)
        'question_generation'   => ['model' => 'gemini-3.5-flash-lite', 'group' => 'interview', 'temperature' => 0.7, 'max_tokens' => 8192],
        'taxonomy_match'        => ['model' => 'gemini-3.5-flash-lite'],

        // Resume pipeline
        'pdf_extract'           => ['model' => 'gemini-3.5-flash-lite', 'group' => 'resume', 'max_tokens' => 8192],
        'resume_qa'             => ['model' => 'gemini-3.5-flash-lite', 'group' => 'resume', 'max_tokens' => 4096],
        'resume_fix'            => ['model' => 'gemini-3.5-flash-lite', 'group' => 'resume', 'max_tokens' => 8192],
        'optimizer_analysis'    => ['model' => 'gemini-3.5-flash-lite', 'group' => 'resume', 'max_tokens' => 4096],
        'resume_rewrite'        => ['model' => 'gemini-3.5-flash-lite', 'group' => 'resume', 'max_tokens' => 8192],
    ],
];
