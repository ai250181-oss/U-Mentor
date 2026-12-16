<?php
/**
 * Optional Server-Side Gemini AI Configuration for AI Micro-Tutor
 *
 * Leave GEMINI_API_KEY empty to run in Demonstration Mode using structured
 * keyword-based academic explanations. To enable live Gemini AI responses,
 * set the GEMINI_API_KEY environment variable in Apache/PHP or create
 * config/ai.local.php returning ['gemini_api_key' => 'YOUR_KEY'].
 * Never expose API keys in frontend JavaScript.
 */

$aiConfig = [
    'gemini_api_key' => getenv('GEMINI_API_KEY') ?: '',
    'gemini_model'   => getenv('GEMINI_MODEL') ?: 'gemini-2.0-flash',
];

$localAiFile = __DIR__ . '/ai.local.php';
if (is_file($localAiFile)) {
    $local = require $localAiFile;
    if (is_array($local)) {
        $aiConfig = array_merge($aiConfig, $local);
    }
}

define('UMENTOR_GEMINI_API_KEY', trim((string)($aiConfig['gemini_api_key'] ?? '')));
define('UMENTOR_GEMINI_MODEL', trim((string)($aiConfig['gemini_model'] ?? 'gemini-2.0-flash')));
