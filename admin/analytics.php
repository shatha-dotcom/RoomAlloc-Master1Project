<?php
/** Admin · AI Analytics Console (Groq or rule-based, user's choice) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/api/ai.php';
require_admin();

$ai = ai_status();

// Provider selected earlier this session wins over the config default.
$activeProvider = $_SESSION['ai_provider'] ?? $ai['default'];
if ($activeProvider === 'groq' && !$ai['groq_ready']) { $activeProvider = 'rule'; }

$presets = [
    'Show overall room utilization.',
    'Which rooms are underused?',
    'Which professor has the busiest schedule?',
    'How many empty seats are wasted this semester?',
    'Are there any scheduling conflicts?',
    'Suggest better room allocations.',
];

$pageTitle = 'AI Analytics';
require BASE_PATH . '/includes/header.php';
?>
<div class="page-hero mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
        <h2 class="h3 fw-bold mb-1"><i class="bi bi-stars"></i> AI Scheduling Assistant</h2>
        <p class="mb-0 opacity-75">Ask about utilization, workload, conflicts and optimization — grounded in live data.</p>
    </div>
    <div class="text-end">
        <label class="small opacity-75 d-block mb-1">Answer engine</label>
        <div class="btn-group" role="group" id="providerToggle">
            <input type="radio" class="btn-check" name="prov" id="provRule" value="rule" <?= $activeProvider !== 'groq' ? 'checked' : '' ?>>
            <label class="btn btn-light btn-sm" for="provRule"><i class="bi bi-cpu"></i> Rule-based</label>
            <input type="radio" class="btn-check" name="prov" id="provGroq" value="groq" <?= $activeProvider === 'groq' && $ai['groq_ready'] ? 'checked' : '' ?> <?= $ai['groq_ready'] ? '' : 'disabled' ?>>
            <label class="btn btn-light btn-sm" for="provGroq"><i class="bi bi-lightning-charge"></i> Groq AI</label>
        </div>
    </div>
</div>

<?php if (!$ai['groq_ready']): ?>
<div class="alert alert-light border small d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-info-circle text-danger fs-5"></i>
    <div><strong>Rule-based mode is active</strong> — it works fully offline. To enable the generative <em>Groq AI</em> engine,
    copy <code>config/secrets.example.php</code> to <code>config/secrets.php</code> and paste a free key from
    <a href="https://console.groq.com/keys" target="_blank" rel="noopener">console.groq.com/keys</a>.</div>
</div>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-lightbulb text-danger"></i> Try asking</h3>
            <div class="d-grid gap-2">
                <?php foreach ($presets as $q): ?>
                <button class="btn btn-lu-outline text-start small preset" data-q="<?= e($q) ?>"><?= e($q) ?></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-lu p-3 h-100 d-flex flex-column">
            <div id="chat" class="flex-grow-1 mb-3" style="min-height:340px;max-height:460px;overflow-y:auto;">
                <div class="text-center text-muted py-5" id="chatEmpty">
                    <i class="bi bi-robot" style="font-size:2.5rem;color:var(--lu-red)"></i>
                    <p class="mb-0 mt-2">Ask a question or pick a suggestion to get started.</p>
                </div>
            </div>
            <form id="askForm" class="d-flex gap-2">
                <input class="form-control" id="question" placeholder="Ask about the schedule…" autocomplete="off">
                <button class="btn btn-lu" type="submit" id="askBtn"><i class="bi bi-send"></i></button>
            </form>
        </div>
    </div>
</div>

<?php
$pageInlineJs = <<<'JS'
const chat = document.getElementById('chat');
function currentProvider() { return document.querySelector('input[name=prov]:checked').value; }

// Persist the chosen engine to the session the moment it changes (no refresh).
document.querySelectorAll('input[name=prov]').forEach(radio =>
    radio.addEventListener('change', async () => {
        try {
            const res = await LU.post('ajax/ai_analytics.php', { provider: currentProvider(), set_only: 1 });
            if (res.success) LU.toast('Switched to ' + (res.data.provider === 'groq' ? 'Groq AI' : 'Rule-based') + '.', 'info', 1800);
        } catch (e) { LU.toast('Could not switch engine.', 'danger'); }
    }));

function bubble(text, who, providerUsed) {
    document.getElementById('chatEmpty')?.remove();
    const wrap = document.createElement('div');
    wrap.className = 'mb-3 d-flex ' + (who === 'user' ? 'justify-content-end' : '');
    const badge = who === 'ai' && providerUsed
        ? `<div class="small mt-1 ${providerUsed==='groq'?'text-success':'text-muted'}">
             <i class="bi ${providerUsed==='groq'?'bi-lightning-charge':'bi-cpu'}"></i> ${providerUsed==='groq'?'Groq AI':'Rule-based'}</div>` : '';
    wrap.innerHTML = `<div class="p-3 rounded-3 ${who==='user'?'text-white':''}" style="max-width:82%;white-space:pre-wrap;${who==='user'?'background:var(--grad-red)':'background:#f4f6fb'}">
        ${text.replace(/</g,'&lt;')}${badge}</div>`;
    chat.appendChild(wrap);
    chat.scrollTop = chat.scrollHeight;
    return wrap;
}

async function ask(q) {
    if (!q.trim()) return;
    bubble(q, 'user');
    const thinking = bubble('…', 'ai');
    const btn = document.getElementById('askBtn');
    LU.loading(btn, true, '');
    try {
        const res = await LU.post('ajax/ai_analytics.php', { question: q, provider: currentProvider() });
        thinking.remove();
        if (res.success) {
            bubble(res.data.answer, 'ai', res.data.provider_used);
            if (res.data.note) LU.toast(res.data.note, 'warning');
        } else bubble('Sorry — ' + (res.message || 'something went wrong.'), 'ai', 'rule');
    } catch (e) { thinking.remove(); bubble('Server error. Please retry.', 'ai', 'rule'); }
    LU.loading(btn, false);
}

document.getElementById('askForm').addEventListener('submit', e => {
    e.preventDefault();
    const inp = document.getElementById('question');
    const q = inp.value; inp.value = '';
    ask(q);
});
document.querySelectorAll('.preset').forEach(b => b.addEventListener('click', () => ask(b.dataset.q)));
JS;
require BASE_PATH . '/includes/footer.php';
?>
