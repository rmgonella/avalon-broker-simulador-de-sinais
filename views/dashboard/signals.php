<?php ob_start(); ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Sinais ao Vivo (coluna principal) -->
    <div class="lg:col-span-2">
        <div class="card rounded-xl overflow-hidden">
            <div class="p-4 border-b border-gray-800 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <h3 class="text-white font-semibold">Sinais ao Vivo</h3>
                    <div class="flex items-center gap-1 text-xs text-green-400">
                        <div class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></div>
                        TEMPO REAL
                    </div>
                </div>
                <button onclick="runEngineNow()" class="text-xs bg-green-500 bg-opacity-10 border border-green-500 border-opacity-30 text-green-400 px-3 py-1.5 rounded-lg hover:bg-opacity-20 transition-all">
                    ⚡ Executar Motor
                </button>
            </div>

            <!-- Tabela de sinais -->
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-gray-800">
                            <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Par</th>
                            <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Tipo</th>
                            <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">TF</th>
                            <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Score</th>
                            <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Prob.</th>
                            <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Força</th>
                            <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Horário</th>
                        </tr>
                    </thead>
                    <tbody id="signals-table-body" class="divide-y divide-gray-800">
                        <?php foreach ($signals as $s): ?>
                        <tr class="hover:bg-gray-900 transition-colors">
                            <td class="px-4 py-3 text-white text-sm font-medium"><?= htmlspecialchars($s['par']) ?></td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold <?= $s['tipo'] === 'COMPRA' ? 'badge-compra' : 'badge-venda' ?>">
                                    <?= $s['tipo'] === 'COMPRA' ? '▲' : '▼' ?> <?= $s['tipo'] ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-400 text-sm"><?= htmlspecialchars($s['timeframe']) ?></td>
                            <td class="px-4 py-3">
                                <span class="font-bold text-sm" style="color: <?= $s['score'] >= 90 ? '#a855f7' : ($s['score'] >= 70 ? '#22c55e' : '#f59e0b') ?>"><?= $s['score'] ?></span>
                            </td>
                            <td class="px-4 py-3 text-gray-400 text-sm"><?= number_format($s['probabilidade'], 1) ?>%</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-1.5 py-0.5 rounded text-xs <?= $s['forca'] === 'MUITO FORTE' ? 'badge-muito-forte' : ($s['forca'] === 'FORTE' ? 'badge-forte' : 'badge-medio') ?>">
                                    <?= htmlspecialchars($s['forca']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-gray-500 text-xs"><?= date('H:i:s', strtotime($s['horario'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($signals)): ?>
                        <tr id="no-signals-row">
                            <td colspan="7" class="text-center text-gray-600 py-10">
                                <svg class="w-10 h-10 mx-auto mb-2 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                Aguardando sinais...
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Painel lateral -->
    <div class="space-y-4">
        <!-- Contador -->
        <div class="card rounded-xl p-4 text-center">
            <div class="text-4xl font-bold text-green-400 mb-1" id="signal-counter"><?= count($signals) ?></div>
            <div class="text-gray-500 text-xs">Sinais nas últimas 24h</div>
        </div>

        <!-- Filtro rápido por força -->
        <div class="card rounded-xl p-4">
            <div class="text-gray-400 text-xs uppercase tracking-wider mb-3">Filtrar por Força</div>
            <div class="space-y-2">
                <button onclick="filterByForca('')" class="w-full text-left px-3 py-2 rounded-lg text-sm text-gray-300 hover:bg-gray-800 transition-colors">Todos</button>
                <button onclick="filterByForca('MUITO FORTE')" class="w-full text-left px-3 py-2 rounded-lg text-sm text-purple-400 hover:bg-gray-800 transition-colors">MUITO FORTE (90+)</button>
                <button onclick="filterByForca('FORTE')" class="w-full text-left px-3 py-2 rounded-lg text-sm text-green-400 hover:bg-gray-800 transition-colors">FORTE (70-89)</button>
                <button onclick="filterByForca('MÉDIO')" class="w-full text-left px-3 py-2 rounded-lg text-sm text-yellow-400 hover:bg-gray-800 transition-colors">MÉDIO (50-69)</button>
            </div>
        </div>

        <!-- Legenda de cores -->
        <div class="card rounded-xl p-4">
            <div class="text-gray-400 text-xs uppercase tracking-wider mb-3">Legenda</div>
            <div class="space-y-2 text-xs">
                <div class="flex items-center gap-2"><div class="w-3 h-3 rounded bg-green-500"></div><span class="text-gray-400">COMPRA - Tendência de alta</span></div>
                <div class="flex items-center gap-2"><div class="w-3 h-3 rounded bg-red-500"></div><span class="text-gray-400">VENDA - Tendência de baixa</span></div>
                <div class="flex items-center gap-2"><div class="w-3 h-3 rounded bg-purple-500"></div><span class="text-gray-400">Score 90+ = Muito Forte</span></div>
                <div class="flex items-center gap-2"><div class="w-3 h-3 rounded bg-yellow-500"></div><span class="text-gray-400">Score 50-69 = Médio</span></div>
            </div>
        </div>
    </div>
</div>

<script>
let knownIds = new Set([<?= implode(',', array_column($signals, 'id')) ?>]);

async function pollSignals() {
    try {
        const r = await fetch('/api/live-signals');
        const d = await r.json();
        if (!d.success) return;

        const tbody = document.getElementById('signals-table-body');
        const noRow = document.getElementById('no-signals-row');

        let newCount = 0;
        d.data.forEach(s => {
            if (knownIds.has(parseInt(s.id))) return;
            knownIds.add(parseInt(s.id));
            newCount++;

            if (noRow) noRow.remove();

            const isCompra = s.tipo === 'COMPRA';
            const scoreColor = s.score >= 90 ? '#a855f7' : (s.score >= 70 ? '#22c55e' : '#f59e0b');
            const forcaClass = s.forca === 'MUITO FORTE' ? 'badge-muito-forte' : (s.forca === 'FORTE' ? 'badge-forte' : 'badge-medio');

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-gray-900 transition-colors signal-new';
            tr.dataset.forca = s.forca;
            tr.innerHTML = `
                <td class="px-4 py-3 text-white text-sm font-medium">${s.par}</td>
                <td class="px-4 py-3"><span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold ${isCompra ? 'badge-compra' : 'badge-venda'}">${isCompra ? '▲' : '▼'} ${s.tipo}</span></td>
                <td class="px-4 py-3 text-gray-400 text-sm">${s.timeframe}</td>
                <td class="px-4 py-3"><span class="font-bold text-sm" style="color:${scoreColor}">${s.score}</span></td>
                <td class="px-4 py-3 text-gray-400 text-sm">${parseFloat(s.probabilidade).toFixed(1)}%</td>
                <td class="px-4 py-3"><span class="inline-flex px-1.5 py-0.5 rounded text-xs ${forcaClass}">${s.forca}</span></td>
                <td class="px-4 py-3 text-gray-500 text-xs">${new Date(s.horario).toLocaleTimeString('pt-BR')}</td>
            `;
            tbody.insertBefore(tr, tbody.firstChild);
        });

        document.getElementById('signal-counter').textContent = knownIds.size;
    } catch(e) {}
}

function filterByForca(forca) {
    const rows = document.querySelectorAll('#signals-table-body tr[data-forca]');
    rows.forEach(row => {
        if (!forca || row.dataset.forca === forca) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
}

async function runEngineNow() {
    const r = await fetch('/api/run-engine');
    const d = await r.json();
    pollSignals();
}

setInterval(pollSignals, 2000);
</script>

<?php
$content = ob_get_clean();
include VIEWS_PATH . '/layouts/main.php';
?>
