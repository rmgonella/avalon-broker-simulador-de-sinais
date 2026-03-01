<?php ob_start(); ?>

<!-- Filtros -->
<div class="card rounded-xl p-4 mb-6">
    <form method="GET" action="/admin/signals" class="flex flex-wrap gap-3 items-end">
        <div>
            <label class="block text-gray-500 text-xs mb-1">Par</label>
            <select name="par" class="bg-gray-900 border border-gray-700 text-gray-300 text-sm rounded-lg px-3 py-2">
                <option value="">Todos</option>
                <option value="USD/TRY OTC" <?= $par === 'USD/TRY OTC' ? 'selected' : '' ?>>USD/TRY OTC</option>
                <option value="EUR/USD OTC" <?= $par === 'EUR/USD OTC' ? 'selected' : '' ?>>EUR/USD OTC</option>
                <option value="GBP/USD OTC" <?= $par === 'GBP/USD OTC' ? 'selected' : '' ?>>GBP/USD OTC</option>
                <option value="USD/JPY OTC" <?= $par === 'USD/JPY OTC' ? 'selected' : '' ?>>USD/JPY OTC</option>
                <option value="AUD/USD OTC" <?= $par === 'AUD/USD OTC' ? 'selected' : '' ?>>AUD/USD OTC</option>
            </select>
        </div>
        <div>
            <label class="block text-gray-500 text-xs mb-1">Resultado</label>
            <select name="resultado" class="bg-gray-900 border border-gray-700 text-gray-300 text-sm rounded-lg px-3 py-2">
                <option value="">Todos</option>
                <option value="WIN" <?= $resultado === 'WIN' ? 'selected' : '' ?>>WIN</option>
                <option value="LOSS" <?= $resultado === 'LOSS' ? 'selected' : '' ?>>LOSS</option>
                <option value="PENDENTE" <?= $resultado === 'PENDENTE' ? 'selected' : '' ?>>PENDENTE</option>
            </select>
        </div>
        <button type="submit" class="bg-green-500 text-white text-sm px-4 py-2 rounded-lg hover:bg-green-600">Filtrar</button>
        <a href="/admin/signals" class="text-gray-500 text-sm px-4 py-2 rounded-lg border border-gray-700 hover:border-gray-500">Limpar</a>
    </form>
</div>

<!-- Tabela -->
<div class="card rounded-xl overflow-hidden">
    <div class="p-4 border-b border-gray-800 flex items-center justify-between">
        <h3 class="text-white font-semibold">Gerenciar Sinais</h3>
        <span class="text-gray-500 text-sm"><?= $total ?> registros</span>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full">
            <thead>
                <tr class="border-b border-gray-800">
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">ID</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Par</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Tipo</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">TF</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Score</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Prob.</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Resultado</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Horário</th>
                    <th class="text-left text-gray-500 text-xs uppercase tracking-wider px-4 py-3">Ações</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-800">
                <?php if (empty($signals)): ?>
                <tr><td colspan="9" class="text-center text-gray-600 py-10">Nenhum sinal encontrado.</td></tr>
                <?php endif; ?>
                <?php foreach ($signals as $s): ?>
                <tr class="hover:bg-gray-900 transition-colors">
                    <td class="px-4 py-3 text-gray-500 text-xs">#<?= $s['id'] ?></td>
                    <td class="px-4 py-3 text-white text-sm font-medium"><?= htmlspecialchars($s['par']) ?></td>
                    <td class="px-4 py-3">
                        <span class="inline-flex px-2 py-0.5 rounded text-xs font-bold <?= $s['tipo'] === 'COMPRA' ? 'badge-compra' : 'badge-venda' ?>">
                            <?= $s['tipo'] === 'COMPRA' ? '▲' : '▼' ?> <?= $s['tipo'] ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-gray-400 text-sm"><?= htmlspecialchars($s['timeframe']) ?></td>
                    <td class="px-4 py-3">
                        <span class="font-bold text-sm" style="color: <?= $s['score'] >= 90 ? '#a855f7' : ($s['score'] >= 70 ? '#22c55e' : '#f59e0b') ?>"><?= $s['score'] ?></span>
                    </td>
                    <td class="px-4 py-3 text-gray-400 text-sm"><?= number_format($s['probabilidade'], 1) ?>%</td>
                    <td class="px-4 py-3">
                        <form method="POST" action="/admin/update-result" class="inline-flex items-center gap-1">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <select name="resultado" onchange="this.form.submit()"
                                    class="bg-gray-900 border border-gray-700 text-xs rounded px-1 py-0.5
                                           <?= $s['resultado'] === 'WIN' ? 'text-green-400' : ($s['resultado'] === 'LOSS' ? 'text-red-400' : 'text-yellow-400') ?>">
                                <option value="PENDENTE" <?= $s['resultado'] === 'PENDENTE' ? 'selected' : '' ?>>PENDENTE</option>
                                <option value="WIN" <?= $s['resultado'] === 'WIN' ? 'selected' : '' ?>>WIN</option>
                                <option value="LOSS" <?= $s['resultado'] === 'LOSS' ? 'selected' : '' ?>>LOSS</option>
                            </select>
                        </form>
                    </td>
                    <td class="px-4 py-3 text-gray-500 text-xs"><?= date('d/m H:i', strtotime($s['horario'])) ?></td>
                    <td class="px-4 py-3">
                        <form method="POST" action="/admin/delete-signal" onsubmit="return confirm('Excluir sinal #<?= $s['id'] ?>?')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="id" value="<?= $s['id'] ?>">
                            <button type="submit" class="text-red-500 hover:text-red-400 text-xs transition-colors">Excluir</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
    <div class="p-4 border-t border-gray-800 flex items-center justify-between">
        <span class="text-gray-500 text-sm">Página <?= $page ?> de <?= $pages ?></span>
        <div class="flex gap-2">
            <?php if ($page > 1): ?>
            <a href="?page=<?= $page-1 ?>&par=<?= urlencode($par) ?>&resultado=<?= urlencode($resultado) ?>"
               class="px-3 py-1 bg-gray-800 text-gray-300 rounded text-sm hover:bg-gray-700">← Anterior</a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
            <a href="?page=<?= $page+1 ?>&par=<?= urlencode($par) ?>&resultado=<?= urlencode($resultado) ?>"
               class="px-3 py-1 bg-gray-800 text-gray-300 rounded text-sm hover:bg-gray-700">Próxima →</a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php
$content = ob_get_clean();
include VIEWS_PATH . '/layouts/main.php';
?>
