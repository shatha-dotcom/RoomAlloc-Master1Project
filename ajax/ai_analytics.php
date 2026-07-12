<?php
/**
 * AJAX: admin AI analytics console.
 * POST { question, provider? }. Computes the factual answer deterministically,
 * then (if provider=groq and configured) phrases it with the LLM.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/analytics.php';
require_once BASE_PATH . '/api/ai.php';

require_admin();
require_csrf();

$question = trim((string) ($_POST['question'] ?? ''));

// Resolve + PERSIST the chosen provider for the whole session, so the choice
// survives page navigation and every request uses the active model.
$provider = strtolower(trim((string) ($_POST['provider'] ?? '')));
if (!in_array($provider, ['groq', 'rule'], true)) {
    $provider = $_SESSION['ai_provider'] ?? AI_PROVIDER;
}
$_SESSION['ai_provider'] = $provider;

// A lightweight "remember my choice" ping fired when the toggle changes.
if (!empty($_POST['set_only'])) {
    json_ok(['provider' => ai_provider($provider)], 'Provider updated.');
}

if ($question === '') {
    json_error('Please type a question.', 422);
}

// 1) Deterministic, trustworthy answer to this specific question.
$ruleAnswer = an_rule_answer($question);

// 2) Full data snapshot as grounding context for the LLM.
$snapshot = an_snapshot_text();

$system = 'You are the scheduling analytics assistant for the Lebanese University '
    . 'room-allocation system. Answer the administrator concisely and professionally '
    . 'using ONLY the verified data provided. Never invent numbers. Prefer short '
    . 'paragraphs or bullet points. If asked to optimize, give concrete, actionable suggestions.';

$res = ai_answer($system, $ruleAnswer, $snapshot, $question, $provider);

json_ok([
    'answer'        => $res['text'],
    'provider_used' => $res['provider'],
    'rule_answer'   => $ruleAnswer,
    'note'          => $res['error'] ? 'AI unavailable, showing rule-based answer.' : null,
]);
