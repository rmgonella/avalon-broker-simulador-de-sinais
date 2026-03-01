<?php ob_start(); ?>

<!-- Stats Cards Admin -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card rounded-xl p-4">
        <div class="text-gray-500 text-xs uppercase tracking-wider mb-2">Win Rate</div>
        <div class="text-2xl font-bold text-green-400"><?= number_format($generalStats['winrate'] ?? 0, 1) ?>%</div>
        <div class="text-xs text-gray-600 mt-1"><?= $generalStats['total'] ?? 0 ?> sinais</div>
    </div>
    <div class="card rounded-xl p-4">
        <div class="text-gray-500 text-xs uppercase tracking-wider mb-2">Usuários</div>
        <div class="text-2xl font-bold text-white"><?= $totalUsers ?></div>
        <div class="text-xs text-gray-600 mt-1">cadastrados</div>
    </div>
    <div class="card rounded-xl p-4">
        <div class="text-gray-500 text-xs uppercase tracking-wider mb-2">Motor</div>
        <div class="text-2xl font-bold <?= $engineAtivo ? 'text-green-400' : 'text-red-400' ?>" id="engine-status-text">
            <?= $engineAtivo ? 'ATIVO' : 'PAUSADO' ?>
        </div>
        <button onclick="toggleEngine()" class="text-xs text-gray-500 hover:text-white mt-1 transition-colors" id="toggle-btn">
            <?= $engineAtivo ? 'Pausar' : 'Ativar' ?>
        </button>
    </div>
    <div class="card rounded-xl p-4">
        <div class="text-gray-500 text-xs uppercase tracking-wider mb-2">Melhor Par</div>
        <div class="text-lg font-bold text-white"><?= $bestPar ? htmlspecialchars($bestPar['par']) : 'N/A' ?></div>
        <div class="text-xs text-green-400 mt-1"><?= $bestPar ? number_format($bestPar['winrate'], 1) . '%' : '' ?></div>
    </div>
</div>

<!-- Controles Rápidos -->
<div class="card rounded-xl p-4 mb-6">
    <h3 class="text-white font-semibold mb-4">Controles Rápidos</h3>
    <div class="flex flex-wrap gap-3">
        <button onclick="toggleEngine()" id="btn-toggle-engine"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-all
                       <?= $engineAtivo ? 'bg-red-500 bg-opacity-10 border border-red-500 border-opacity-30 text-red-400 hover:bg-opacity-20' : 'bg-green-500 bg-opacity-10 border border-green-500 border-opacity-30 text-green-400 hover:bg-opacity-20' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.636 18.364a9 9 0 010-12.728m12.728 0a9 9 0 010 12.728M12 8v4l3 3"/></svg>
            <?= $engineAtivo ? 'Pausar Motor' : 'Ativar Motor' ?>
        </button>

        <button onclick="runEngine()"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium bg-blue-500 bg-opacity-10 border border-blue-500 border-opacity-30 text-blue-400 hover:bg-opacity-20 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Executar Motor
        </button>

        <button onclick="clearSignals()"
                class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium bg-red-500 bg-opacity-10 border border-red-500 border-opacity-30 text-red-400 hover:bg-opacity-20 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            Limpar Sinais
        </button>

        <a href="/admin/settings"
           class="flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium bg-yellow-500 bg-opacity-10 border border-yellow-500 border-opacity-30 text-yellow-400 hover:bg-opacity-20 transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
            Configurações
        </a>
    </div>
    <div id="action-result" class="mt-3 text-sm hidden"></div>
</div>

<!-- Grid: Sinais Recentes + Stats por Par -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Sinais Recentes -->
    <div class="card rounded-xl overflow-hidden">
        <div class="p-4 border-b border-gray-800 flex justify-between items-center">
            <h3 class="text-white font-semibold">Sinais Recentes</h3>
            <a href="/admin/signals" class="text-green-400 text-xs hover:text-green-300">Ver todos →</a>
        </div>
        <div class="divide-y divide-gray-800">
            <?php foreach ($liveSignals as $s): ?>
            <div class="p-3 flex items-center justify-between hover:bg-gray-900 transition-colors">
                <div class="flex items-center gap-3">
                    <span class="inline-flex px-2 py-0.5 rounded text-xs font-bold <?= $s['tipo'] === 'COMPRA' ? 'badge-compra' : 'badge-venda' ?>">
                        <?= $s['tipo'] ?>
                    </span>
                    <div>
                        <div class="text-white text-sm"><?= htmlspecialchars($s['par']) ?></div>
                        <div class="text-gray-500 text-xs"><?= $s['timeframe'] ?> • <?= date('H:i', strtotime($s['horario'])) ?></div>
                    </div>
                </div>
                <div class="text-right">
                    <div class="text-sm font-bold" style="color: <?= $s['score'] >= 90 ? '#a855f7' : ($s['score'] >= 70 ? '#22c55e' : '#f59e0b') ?>"><?= $s['score'] ?></div>
                    <span class="inline-flex px-1.5 py-0.5 rounded text-xs <?= $s['resultado'] === 'WIN' ? 'badge-win' : ($s['resultado'] === 'LOSS' ? 'badge-loss' : 'badge-pendente') ?>">
                        <?= $s['resultado'] ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($liveSignals)): ?>
            <div class="text-center text-gray-600 py-8 text-sm">Nenhum sinal gerado ainda.</div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Stats por Par -->
    <div class="card rounded-xl overflow-hidden">
        <div class="p-4 border-b border-gray-800 flex justify-between items-center">
            <h3 class="text-white font-semibold">Estatísticas por Par</h3>
            <a href="/admin/stats" class="text-green-400 text-xs hover:text-green-300">Detalhes →</a>
        </div>
        <div class="p-4 space-y-3">
            <?php foreach ($allStats as $stat): ?>
            <?php if ($stat['par'] === 'GERAL') continue; ?>
            <div>
                <div class="flex justify-between items-center mb-1">
                    <span class="text-white text-sm"><?= htmlspecialchars($stat['par']) ?></span>
                    <span class="text-sm font-bold <?= $stat['winrate'] >= 70 ? 'text-green-400' : ($stat['winrate'] >= 50 ? 'text-yellow-400' : 'text-red-400') ?>">
                        <?= number_format($stat['winrate'], 1) ?>%
                    </span>
                </div>
                <div class="score-bar">
                    <div class="score-fill <?= $stat['winrate'] >= 70 ? 'bg-green-500' : ($stat['winrate'] >= 50 ? 'bg-yellow-500' : 'bg-red-500') ?>"
                         style="width: <?= min(100, $stat['winrate']) ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (count(array_filter($allStats, fn($s) => $s['par'] !== 'GERAL')) === 0): ?>
            <p class="text-gray-600 text-sm text-center py-4">Sem dados suficientes.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
async function toggleEngine() {
    const r = await fetch('/admin/toggle-engine');
    const d = await r.json();
    const statusText = document.getElementById('engine-status-text');
    const toggleBtn  = document.getElementById('btn-toggle-engine');
    const badge      = document.getElementById('engine-status-badge');

    if (d.engine_ativo) {
        statusText.textContent = 'ATIVO';
        statusText.className = 'text-2xl font-bold text-green-400';
        toggleBtn.textContent = '⏸ Pausar Motor';
        if (badge) badge.innerHTML = '<div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div><span class="text-xs text-green-400">ATIVO</span>';
    } else {
        statusText.textContent = 'PAUSADO';
        statusText.className = 'text-2xl font-bold text-red-400';
        toggleBtn.textContent = '▶ Ativar Motor';
        if (badge) badge.innerHTML = '<div class="w-2 h-2 rounded-full bg-red-500"></div><span class="text-xs text-red-400">PAUSADO</span>';
    }
    showResult('Status do motor atualizado!', 'green');
}

async function runEngine() {
    showResult('Executando motor...', 'blue');
    const r = await fetch('/api/run-engine');
    const d = await r.json();
    showResult(`Motor executado! ${(d.signals||[]).length} sinal(is) gerado(s).`, 'green');
}

async function clearSignals() {
    if (!confirm('Tem certeza que deseja excluir TODOS os sinais?')) return;
    const r = await fetch('/admin/clear-signals');
    const d = await r.json();
    showResult(`${d.deleted} sinais removidos.`, 'red');
    setTimeout(() => location.reload(), 1500);
}

function showResult(msg, color) {
    const el = document.getElementById('action-result');
    el.textContent = msg;
    el.className = `mt-3 text-sm text-${color}-400`;
    el.classList.remove('hidden');
    setTimeout(() => el.classList.add('hidden'), 4000);
}
</script>

<?php
$content = ob_get_clean();
include VIEWS_PATH . '/layouts/main.php';
?>
