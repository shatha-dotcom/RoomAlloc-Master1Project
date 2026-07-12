<?php
/**
 * AI provider abstraction.
 *
 * Two interchangeable backends:
 *   'rule' — deterministic. Callers pass a pre-computed factual answer; we just
 *            return it. Always available, offline, never hallucinated.
 *   'groq' — free cloud LLM (OpenAI-compatible chat completions). Used to phrase
 *            answers fluently. Given the SAME computed facts as context and told
 *            to rely only on them, so numbers stay correct.
 *
 * Design rule: the deterministic layer is the source of truth for all data.
 * Groq only rewrites it into natural language. If Groq is unconfigured or the
 * call fails, we transparently fall back to the rule-based text.
 *
 * This file only defines functions (no output) — safe to include anywhere.
 */

declare(strict_types=1);

/** Is a Groq key configured? */
function ai_groq_ready(): bool
{
    return defined('GROQ_API_KEY') && GROQ_API_KEY !== '' && !str_starts_with(GROQ_API_KEY, 'gsk_xxxx');
}

/**
 * Resolve the provider to actually use, honoring a per-request request but
 * downgrading 'groq' -> 'rule' when no key is present.
 */
function ai_provider(?string $requested = null): string
{
    $p = $requested ?: (defined('AI_PROVIDER') ? AI_PROVIDER : 'rule');
    $p = in_array($p, ['groq', 'rule'], true) ? $p : 'rule';
    if ($p === 'groq' && !ai_groq_ready()) {
        return 'rule';
    }
    return $p;
}

/** Status payload for the UI (which backends are available). */
function ai_status(): array
{
    return [
        'groq_ready' => ai_groq_ready(),
        'default'    => defined('AI_PROVIDER') ? AI_PROVIDER : 'rule',
        'model'      => defined('GROQ_MODEL') ? GROQ_MODEL : '',
    ];
}

/**
 * Produce a natural-language answer.
 *
 * The clean deterministic $answer is what a user sees in rule mode. The extra
 * $context (data snapshot) is only ever sent to the LLM as grounding — it is
 * never shown directly, keeping rule-mode output tidy.
 *
 * @param string $system   instruction / role for the assistant
 * @param string $answer    the deterministic, trustworthy answer (shown as-is in rule mode)
 * @param string $context   extra factual grounding for the LLM only (optional)
 * @param string $question  the user's question (optional; for analytics)
 * @param string $provider  'groq' | 'rule'
 * @return array{text:string, provider:string, error:?string}
 */
function ai_answer(string $system, string $answer, string $context = '', string $question = '', string $provider = 'rule'): array
{
    $provider = ai_provider($provider);

    if ($provider === 'rule') {
        return ['text' => $answer, 'provider' => 'rule', 'error' => null];
    }

    // Groq: hand it the verified answer + context, ask it to answer using ONLY those.
    $grounding = "Verified answer to rely on:\n{$answer}";
    if ($context !== '') { $grounding .= "\n\nAdditional live data context:\n{$context}"; }
    $userContent = $question !== ''
        ? "Question: {$question}\n\n{$grounding}"
        : $grounding;

    try {
        $text = ai_groq_chat([
            ['role' => 'system', 'content' => $system],
            ['role' => 'user',   'content' => $userContent],
        ]);
        $text = trim($text);
        if ($text === '') {
            return ['text' => $answer, 'provider' => 'rule', 'error' => 'Empty AI response.'];
        }
        return ['text' => $text, 'provider' => 'groq', 'error' => null];
    } catch (Throwable $e) {
        // Graceful fallback — the user still gets the correct factual answer.
        return ['text' => $answer, 'provider' => 'rule', 'error' => $e->getMessage()];
    }
}

/**
 * Low-level Groq chat call (OpenAI-compatible). Throws on any failure.
 *
 * @param array<int,array{role:string,content:string}> $messages
 */
function ai_groq_chat(array $messages, float $temperature = 0.4, int $maxTokens = 800): string
{
    if (!ai_groq_ready()) {
        throw new RuntimeException('Groq API key not configured.');
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('PHP cURL extension is not enabled.');
    }

    $payload = json_encode([
        'model'       => defined('GROQ_MODEL') ? GROQ_MODEL : 'llama-3.1-8b-instant',
        'messages'    => $messages,
        'temperature' => $temperature,
        'max_tokens'  => $maxTokens,
    ], JSON_UNESCAPED_UNICODE);

    $ch = curl_init(GROQ_ENDPOINT);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . GROQ_API_KEY,
        ],
        CURLOPT_SSL_VERIFYPEER => AI_SSL_VERIFY,
        CURLOPT_SSL_VERIFYHOST => AI_SSL_VERIFY ? 2 : 0,
    ]);

    $body = curl_exec($ch);
    $errno = curl_errno($ch);
    $err  = curl_error($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    // (curl_close is a no-op on modern PHP; the handle frees itself.)

    if ($errno) {
        throw new RuntimeException("Network error contacting Groq: {$err}");
    }
    if ($code !== 200) {
        $msg = '';
        $j = json_decode((string) $body, true);
        if (isset($j['error']['message'])) { $msg = ' — ' . $j['error']['message']; }
        throw new RuntimeException("Groq returned HTTP {$code}{$msg}");
    }

    $data = json_decode((string) $body, true);
    $text = $data['choices'][0]['message']['content'] ?? '';
    if ($text === '') {
        throw new RuntimeException('Groq returned no content.');
    }
    return $text;
}
