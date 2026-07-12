<?php
/**
 * Local secrets — COPY THIS FILE to "secrets.php" and fill in your key.
 *
 *   config/secrets.example.php  ->  config/secrets.php
 *
 * config/secrets.php is git-ignored and loaded automatically by config.php.
 * Leaving it absent is fine — the app defaults to the offline rule-based AI.
 *
 * Get a FREE Groq API key (no credit card) at: https://console.groq.com/keys
 */

declare(strict_types=1);

// Paste your free Groq key here to enable the generative AI assistant.
define('GROQ_API_KEY', 'gsk_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx');

// Optional overrides:
// define('GROQ_MODEL', 'llama-3.3-70b-versatile'); // larger/smarter, a bit slower
// define('AI_PROVIDER', 'groq');                   // make Groq the default backend
