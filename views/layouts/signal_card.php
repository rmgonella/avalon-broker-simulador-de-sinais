<?php
// Partial: signal_card.php
// Variável esperada: $signal (array)
$isCompra = ($signal['tipo'] ?? '') === 'COMPRA';
$forcaClass = match($signal['forca'] ?? '') {
    'MUITO FORTE' => 'badge-muito-forte',
    'FORTE'       => 'badge-forte',
    default       => 'badge-medio',
};
$scoreColor = ($signal['score'] ?? 0) >= 90 ? '#a855f7' : (($signal['score'] ?? 0) >= 70 ? '#22c55e' : '#f59e0b');
?>
<div class="card signal-card <?= $isCompra ? 'compra' : 'venda' ?> rounded-lg p-3 card-hover">
    <div class="flex items-center justify-between mb-2">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold <?= $isCompra ? 'badge-compra' : 'badge-venda' ?>">
                <?= $isCompra ? '▲' : '▼' ?> <?= htmlspecialchars($signal['tipo']) ?>
            </span>
            <span class="text-white text-xs font-medium"><?= htmlspecialchars($signal['par']) ?></span>
        </div>
        <span class="text-xs font-bold" style="color: <?= $scoreColor ?>"><?= $signal['score'] ?></span>
    </div>
    <div class="flex items-center justify-between text-xs text-gray-500">
        <span><?= htmlspecialchars($signal['timeframe']) ?> • <?= number_format($signal['probabilidade'], 1) ?>%</span>
        <span class="inline-flex px-1.5 py-0.5 rounded text-xs <?= $forcaClass ?>"><?= htmlspecialchars($signal['forca']) ?></span>
    </div>
    <div class="flex items-center justify-between mt-1">
        <span class="text-xs text-gray-600"><?= date('H:i:s', strtotime($signal['horario'])) ?></span>
        <?php if (($signal['resultado'] ?? 'PENDENTE') !== 'PENDENTE'): ?>
        <span class="inline-flex px-1.5 py-0.5 rounded text-xs <?= $signal['resultado'] === 'WIN' ? 'badge-win' : 'badge-loss' ?>">
            <?= $signal['resultado'] ?>
        </span>
        <?php else: ?>
        <span class="inline-flex px-1.5 py-0.5 rounded text-xs badge-pendente">PENDENTE</span>
        <?php endif; ?>
    </div>
</div>
