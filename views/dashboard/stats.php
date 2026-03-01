<?php ob_start(); ?>

<!-- Cards de Resumo -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card rounded-xl p-4 text-center">
        <div class="text-3xl font-bold text-green-400 mb-1"><?= number_format($general['winrate'] ?? 0, 1) ?>%</div>
        <div class="text-gray-500 text-xs uppercase tracking-wider">Win Rate Geral</div>
    </div>
    <div class="card rounded-xl p-4 text-center">
        <div class="text-3xl font-bold text-white mb-1"><?= $general['total'] ?? 0 ?></div>
        <div class="text-gray-500 text-xs uppercase tracking-wider">Total Sinais</div>
    </div>
    <div class="card rounded-xl p-4 text-center">
        <div class="text-3xl font-bold text-green-400 mb-1"><?= $general['wins'] ?? 0 ?></div>
        <div class="text-gray-500 text-xs uppercase tracking-wider">Wins</div>
    </div>
    <div class="card rounded-xl p-4 text-center">
        <div class="text-3xl font-bold text-red-400 mb-1"><?= $general['losses'] ?? 0 ?></div>
        <div class="text-gray-500 text-xs uppercase tracking-wider">Losses</div>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <!-- Melhor e Pior Par -->
    <div class="card rounded-xl p-4">
        <h3 class="text-white font-semibold mb-4">Destaques</h3>
        <?php if ($bestPar): ?>
        <div class="flex items-center justify-between p-3 bg-green-500 bg-opacity-10 border border-green-500 border-opacity-20 rounded-lg mb-3">
            <div>
                <div class="text-xs text-gray-500 mb-1">Melhor Par</div>
                <div class="text-white font-medium"><?= htmlspecialchars($bestPar['par']) ?></div>
            </div>
            <div class="text-right">
                <div class="text-2xl font-bold text-green-400"><?= number_format($bestPar['winrate'], 1) ?>%</div>
                <div class="text-xs text-gray-500"><?= $bestPar['total'] ?> sinais</div>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($worstPar): ?>
        <div class="flex items-center justify-between p-3 bg-red-500 bg-opacity-10 border border-red-500 border-opacity-20 rounded-lg">
            <div>
                <div class="text-xs text-gray-500 mb-1">Pior Par</div>
                <div class="text-white font-medium"><?= htmlspecialchars($worstPar['par']) ?></div>
            </div>
            <div class="text-right">
                <div class="text-2xl font-bold text-red-400"><?= number_format($worstPar['winrate'], 1) ?>%</div>
                <div class="text-xs text-gray-500"><?= $worstPar['total'] ?> sinais</div>
            </div>
        </div>
        <?php endif; ?>
        <?php if (!$bestPar && !$worstPar): ?>
        <p class="text-gray-600 text-sm text-center py-4">Dados insuficientes (mínimo 5 sinais por par)</p>
        <?php endif; ?>
    </div>

    <!-- Por Timeframe -->
    <div class="card rounded-xl p-4">
        <h3 class="text-white font-semibold mb-4">Assertividade por Timeframe</h3>
        <?php if (!empty($byTimeframe)): ?>
        <div class="space-y-3">
            <?php foreach ($byTimeframe as $tf): ?>
            <div>
                <div class="flex justify-between items-center mb-1">
                    <span class="text-white text-sm font-medium"><?= htmlspecialchars($tf['timeframe']) ?></span>
                    <span class="text-sm font-bold <?= $tf['winrate'] >= 70 ? 'text-green-400' : ($tf['winrate'] >= 50 ? 'text-yellow-400' : 'text-red-400') ?>">
                        <?= number_format($tf['winrate'], 1) ?>%
                    </span>
                </div>
                <div class="score-bar">
                    <div class="score-fill <?= $tf['winrate'] >= 70 ? 'bg-green-500' : ($tf['winrate'] >= 50 ? 'bg-yellow-500' : 'bg-red-500') ?>"
                         style="width: <?= min(100, $tf['winrate']) ?>%"></div>
                </div>
                <div class="text-xs text-gray-600 mt-0.5"><?= $tf['wins'] ?>W / <?= $tf['losses'] ?>L (<?= $tf['total'] ?> total)</div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="text-gray-600 text-sm text-center py-4">Nenhum dado disponível ainda.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Tabela por Par -->
<div class="card rounded-xl overflow-hidden">
    <div class="p-4 border-b border-gray-800">
        <h3 class="text-white font-semibold">Assertividade por Par</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="border-b border-gray-800">
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Par</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Win Rate</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Wins</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Losses</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Total</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Barra</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-800">
                <?php foreach ($allStats as $stat): ?>
                <tr class="hover:bg-gray-900 transition-colors">
                    <td class="px-4 py-3 text-white font-medium"><?= htmlspecialchars($stat['par']) ?></td>
                    <td class="px-4 py-3">
                        <span class="text-lg font-bold <?= $stat['winrate'] >= 70 ? 'text-green-400' : ($stat['winrate'] >= 50 ? 'text-yellow-400' : 'text-red-400') ?>">
                            <?= number_format($stat['winrate'], 1) ?>%
                        </span>
                    </td>
                    <td class="px-4 py-3 text-green-400"><?= $stat['wins'] ?></td>
                    <td class="px-4 py-3 text-red-400"><?= $stat['losses'] ?></td>
                    <td class="px-4 py-3 text-gray-400"><?= $stat['total'] ?></td>
                    <td class="px-4 py-3 w-32">
                        <div class="score-bar">
                            <div class="score-fill <?= $stat['winrate'] >= 70 ? 'bg-green-500' : ($stat['winrate'] >= 50 ? 'bg-yellow-500' : 'bg-red-500') ?>"
                                 style="width: <?= min(100, $stat['winrate']) ?>%"></div>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($allStats)): ?>
                <tr><td colspan="6" class="text-center text-gray-600 py-8">Nenhuma estatística disponível.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
include VIEWS_PATH . '/layouts/main.php';
?>
