<?php
ob_start();
$generalStats = $generalStats ?? null;
$liveSignals  = $liveSignals ?? [];
$allStats     = $allStats ?? [];
$settings     = $settings ?? [];
$engineAtivo  = $engineAtivo ?? true;
?>

<!-- Stats Cards -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <!-- Win Rate -->
    <div class="card rounded-xl p-4">
        <div class="flex items-center justify-between mb-2">
            <span class="text-gray-500 text-xs uppercase tracking-wider">Win Rate Geral</span>
            <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div class="text-2xl font-bold text-green-400"><?= number_format($generalStats['winrate'] ?? 0, 1) ?>%</div>
        <div class="text-xs text-gray-600 mt-1"><?= ($generalStats['total'] ?? 0) ?> sinais analisados</div>
    </div>

    <!-- Total Wins -->
    <div class="card rounded-xl p-4">
        <div class="flex items-center justify-between mb-2">
            <span class="text-gray-500 text-xs uppercase tracking-wider">Wins</span>
            <svg class="w-4 h-4 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
        </div>
        <div class="text-2xl font-bold text-white"><?= $generalStats['wins'] ?? 0 ?></div>
        <div class="text-xs text-gray-600 mt-1">Operações vencedoras</div>
    </div>

    <!-- Total Losses -->
    <div class="card rounded-xl p-4">
        <div class="flex items-center justify-between mb-2">
            <span class="text-gray-500 text-xs uppercase tracking-wider">Losses</span>
            <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/></svg>
        </div>
        <div class="text-2xl font-bold text-white"><?= $generalStats['losses'] ?? 0 ?></div>
        <div class="text-xs text-gray-600 mt-1">Operações perdedoras</div>
    </div>

    <!-- Engine Status -->
    <div class="card rounded-xl p-4">
        <div class="flex items-center justify-between mb-2">
            <span class="text-gray-500 text-xs uppercase tracking-wider">Motor</span>
            <div class="w-2 h-2 rounded-full <?= $engineAtivo ? 'bg-green-500 animate-pulse' : 'bg-red-500' ?>"></div>
        </div>
        <div class="text-2xl font-bold <?= $engineAtivo ? 'text-green-400' : 'text-red-400' ?>">
            <?= $engineAtivo ? 'ATIVO' : 'PAUSADO' ?>
        </div>
        <div class="text-xs text-gray-600 mt-1">Score mín: <?= $settings['score_minimo'] ?? 50 ?></div>
    </div>
</div>

<!-- Main Grid: Gráfico + Sinais -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">

    <!-- Gráfico (2/3) -->
    <div class="xl:col-span-2 card rounded-xl p-4">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <h3 class="text-white font-semibold">Gráfico em Tempo Real</h3>
                <div class="flex items-center gap-1 text-xs text-green-400">
                    <div class="w-1.5 h-1.5 rounded-full bg-green-500 animate-pulse"></div>
                    AO VIVO
                </div>
            </div>
            <div class="flex items-center gap-2">
                <select id="chart-par" class="bg-gray-900 border border-gray-700 text-gray-300 text-xs rounded-lg px-2 py-1">
                    <option value="USD/TRY OTC">USD/TRY OTC</option>
                    <option value="EUR/USD OTC">EUR/USD OTC</option>
                    <option value="GBP/USD OTC">GBP/USD OTC</option>
                    <option value="USD/JPY OTC">USD/JPY OTC</option>
                    <option value="AUD/USD OTC">AUD/USD OTC</option>
                </select>
                <select id="chart-tf" class="bg-gray-900 border border-gray-700 text-gray-300 text-xs rounded-lg px-2 py-1">
                    <option value="1m">1m</option>
                    <option value="5m">5m</option>
                    <option value="15m">15m</option>
                </select>
            </div>
        </div>

        <!-- Legenda EMAs -->
        <div class="flex items-center gap-4 mb-3 text-xs">
            <span class="flex items-center gap-1"><span class="w-3 h-0.5 bg-yellow-400 inline-block"></span>EMA <?= $settings['ema1'] ?? 5 ?></span>
            <span class="flex items-center gap-1"><span class="w-3 h-0.5 bg-blue-400 inline-block"></span>EMA <?= $settings['ema2'] ?? 9 ?></span>
            <span class="flex items-center gap-1"><span class="w-3 h-0.5 bg-purple-400 inline-block"></span>EMA <?= $settings['ema3'] ?? 21 ?></span>
            <span class="flex items-center gap-1"><span class="w-3 h-0.5 bg-green-500 inline-block border-dashed"></span>Suporte</span>
            <span class="flex items-center gap-1"><span class="w-3 h-0.5 bg-red-500 inline-block border-dashed"></span>Resistência</span>
        </div>

        <div id="chart-container" style="height: 380px; width: 100%;"></div>
    </div>

    <!-- Sinais ao Vivo (1/3) -->
    <div class="card rounded-xl p-4 flex flex-col">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-white font-semibold">Sinais ao Vivo</h3>
            <span class="text-xs text-gray-500" id="signals-count">0 sinais</span>
        </div>

        <div id="live-signals-list" class="space-y-2 flex-1 overflow-y-auto" style="max-height: 400px;">
            <?php foreach ($liveSignals as $signal): ?>
            <?php include __DIR__ . '/../layouts/signal_card.php'; ?>
            <?php endforeach; ?>
            <?php if (empty($liveSignals)): ?>
            <div class="text-center text-gray-600 py-8" id="no-signals-msg">
                <svg class="w-10 h-10 mx-auto mb-2 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <p class="text-sm">Aguardando sinais...</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- Botão executar engine manualmente -->
        <button onclick="runEngineNow()" class="mt-4 w-full bg-green-500 bg-opacity-10 border border-green-500 border-opacity-30 text-green-400 text-xs py-2 rounded-lg hover:bg-opacity-20 transition-all">
            ⚡ Executar Motor Agora
        </button>
    </div>
</div>

<!-- Stats por Par -->
<?php if (!empty($allStats)): ?>
<div class="card rounded-xl p-4">
    <h3 class="text-white font-semibold mb-4">Assertividade por Par</h3>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        <?php foreach ($allStats as $stat): ?>
        <?php if ($stat['par'] === 'GERAL') continue; ?>
        <div class="bg-gray-900 rounded-lg p-3">
            <div class="flex justify-between items-center mb-2">
                <span class="text-white text-sm font-medium"><?= htmlspecialchars($stat['par']) ?></span>
                <span class="text-<?= $stat['winrate'] >= 70 ? 'green' : ($stat['winrate'] >= 50 ? 'yellow' : 'red') ?>-400 text-sm font-bold">
                    <?= number_format($stat['winrate'], 1) ?>%
                </span>
            </div>
            <div class="score-bar">
                <div class="score-fill bg-<?= $stat['winrate'] >= 70 ? 'green' : ($stat['winrate'] >= 50 ? 'yellow' : 'red') ?>-500"
                     style="width: <?= min(100, $stat['winrate']) ?>%"></div>
            </div>
            <div class="flex justify-between text-xs text-gray-600 mt-1">
                <span><?= $stat['wins'] ?>W / <?= $stat['losses'] ?>L</span>
                <span><?= $stat['total'] ?> total</span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<script>
// ============================================================
// GRÁFICO LIGHTWEIGHT CHARTS (TradingView-like)
// ============================================================
let chart, candleSeries, ema1Series, ema2Series, ema3Series;
let supportLine, resistanceLine;
let lastSignalTime = 0;
let firstChartLoad = true;

function initChart() {
    const container = document.getElementById('chart-container');
    chart = LightweightCharts.createChart(container, {
        width: container.offsetWidth,
        height: 380,
        layout: {
            background: { color: '#0a0e1a' },
            textColor: '#8b949e',
        },
        grid: {
            vertLines: { color: '#161b27' },
            horzLines: { color: '#161b27' },
        },
        crosshair: {
            mode: LightweightCharts.CrosshairMode.Normal,
        },
        rightPriceScale: {
            borderColor: '#21262d',
        },
        timeScale: {
            borderColor: '#21262d',
            timeVisible: true,
            secondsVisible: false,
        },
    });

    candleSeries = chart.addCandlestickSeries({
        upColor: '#22c55e',
        downColor: '#ef4444',
        borderUpColor: '#22c55e',
        borderDownColor: '#ef4444',
        wickUpColor: '#22c55e',
        wickDownColor: '#ef4444',
    });

    ema1Series = chart.addLineSeries({ color: '#fbbf24', lineWidth: 1, title: 'EMA5' });
    ema2Series = chart.addLineSeries({ color: '#60a5fa', lineWidth: 1, title: 'EMA9' });
    ema3Series = chart.addLineSeries({ color: '#c084fc', lineWidth: 1.5, title: 'EMA21' });

    window.addEventListener('resize', () => {
        chart.applyOptions({ width: container.offsetWidth });
    });

    loadChartData();
}

async function loadChartData() {
    const par = document.getElementById('chart-par').value;
    const tf  = document.getElementById('chart-tf').value;

    try {
        const r = await fetch(`/api/chart-data?par=${encodeURIComponent(par)}&timeframe=${tf}&limit=80`);
        const d = await r.json();

        if (!d.success || !d.candles.length) return;

        // Candles
        const candles = d.candles.map(c => ({
            time: parseInt(c.timestamp),
            open: parseFloat(c.open),
            high: parseFloat(c.high),
            low:  parseFloat(c.low),
            close: parseFloat(c.close),
        }));
        candleSeries.setData(candles);

        // EMAs
        if (d.ema1.length) {
            const ema1Data = d.ema1.map((v, i) => v ? { time: candles[i]?.time, value: v } : null).filter(Boolean);
            ema1Series.setData(ema1Data);
        }
        if (d.ema2.length) {
            const ema2Data = d.ema2.map((v, i) => v ? { time: candles[i]?.time, value: v } : null).filter(Boolean);
            ema2Series.setData(ema2Data);
        }
        if (d.ema3.length) {
            const ema3Data = d.ema3.map((v, i) => v ? { time: candles[i]?.time, value: v } : null).filter(Boolean);
            ema3Series.setData(ema3Data);
        }

        // Marcadores de sinais
        if (d.signals.length) {
            const markers = d.signals.map(s => ({
                time: Math.floor(new Date(s.horario).getTime() / 1000),
                position: s.tipo === 'COMPRA' ? 'belowBar' : 'aboveBar',
                color: s.tipo === 'COMPRA' ? '#22c55e' : '#ef4444',
                shape: s.tipo === 'COMPRA' ? 'arrowUp' : 'arrowDown',
                text: `${s.tipo} ${s.score}`,
            }));
            candleSeries.setMarkers(markers);
        }

        if (firstChartLoad) {
            chart.timeScale().fitContent();
            firstChartLoad = false;
        } else {
            chart.timeScale().scrollToRealTime();
        }
    } catch(e) {
        console.error('Erro ao carregar gráfico:', e);
    }
}

// Atualizar gráfico quando mudar par/timeframe
document.getElementById('chart-par').addEventListener('change', loadChartData);
document.getElementById('chart-tf').addEventListener('change', loadChartData);

// ============================================================
// POLLING DE SINAIS AO VIVO (1 segundo)
// ============================================================
let signalIds = new Set();

async function pollLiveSignals() {
    try {
        const r = await fetch(`/api/live-signals?since=${lastSignalTime}`);
        const d = await r.json();

        if (!d.success) return;

        const list = document.getElementById('live-signals-list');
        const noMsg = document.getElementById('no-signals-msg');

        if (d.data.length > 0) {
            if (noMsg) noMsg.remove();

            d.data.forEach(signal => {
                if (signalIds.has(signal.id)) return;
                signalIds.add(signal.id);

                if (lastSignalTime < parseInt(signal.id)) {
                    lastSignalTime = parseInt(signal.id);
                }

                const card = createSignalCard(signal);
                list.insertBefore(card, list.firstChild);

                // Limitar a 20 cards
                while (list.children.length > 20) {
                    list.removeChild(list.lastChild);
                }

                // Atualizar gráfico com novo marcador
                updateChartMarker(signal);
            });

            document.getElementById('signals-count').textContent = `${signalIds.size} sinais`;
        }

        // Atualizar status do engine
        const dot = document.getElementById('connection-dot');
        const txt = document.getElementById('connection-text');
        if (d.engine_ativo) {
            dot.className = 'w-2 h-2 rounded-full bg-green-500 animate-pulse';
            txt.textContent = 'AO VIVO';
        } else {
            dot.className = 'w-2 h-2 rounded-full bg-yellow-500';
            txt.textContent = 'PAUSADO';
        }

    } catch(e) {
        const dot = document.getElementById('connection-dot');
        if (dot) dot.className = 'w-2 h-2 rounded-full bg-red-500';
    }
}

function createSignalCard(s) {
    const isCompra = s.tipo === 'COMPRA';
    const div = document.createElement('div');
    div.className = `card signal-card ${isCompra ? 'compra' : 'venda'} rounded-lg p-3 signal-new card-hover`;

    const forcaClass = s.forca === 'MUITO FORTE' ? 'badge-muito-forte' : (s.forca === 'FORTE' ? 'badge-forte' : 'badge-medio');
    const scoreColor = s.score >= 90 ? '#a855f7' : (s.score >= 70 ? '#22c55e' : '#f59e0b');

    div.innerHTML = `
        <div class="flex items-center justify-between mb-2">
            <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold ${isCompra ? 'badge-compra' : 'badge-venda'}">
                    ${isCompra ? '▲' : '▼'} ${s.tipo}
                </span>
                <span class="text-white text-xs font-medium">${s.par}</span>
            </div>
            <span class="text-xs font-bold" style="color: ${scoreColor}">${s.score}</span>
        </div>
        <div class="flex items-center justify-between text-xs text-gray-500">
            <span>${s.timeframe} • ${s.probabilidade}%</span>
            <span class="inline-flex px-1.5 py-0.5 rounded text-xs ${forcaClass}">${s.forca}</span>
        </div>
        <div class="text-xs text-gray-600 mt-1">${new Date(s.horario).toLocaleTimeString('pt-BR')}</div>
    `;
    return div;
}

function updateChartMarker(signal) {
    try {
        const time = Math.floor(new Date(signal.horario).getTime() / 1000);
        // Adicionar marcador ao gráfico
        const existing = candleSeries.markers() || [];
        existing.push({
            time,
            position: signal.tipo === 'COMPRA' ? 'belowBar' : 'aboveBar',
            color: signal.tipo === 'COMPRA' ? '#22c55e' : '#ef4444',
            shape: signal.tipo === 'COMPRA' ? 'arrowUp' : 'arrowDown',
            text: `${signal.tipo} ${signal.score}`,
        });
        candleSeries.setMarkers(existing);
    } catch(e) {}
}

async function runEngineNow() {
    const btn = document.getElementById('btn-run-engine');
    if (btn) btn.disabled = true;
    
    try {
        // Tente usar o caminho absoluto para evitar erros de pasta
        const r = await fetch('/index.php?url=api/run-engine'); 
        const d = await r.json();
        
        if (d.status === 'running') {
            alert('Motor executado com sucesso! ' + (d.signals.length) + ' sinais gerados.');
            // Recarregar os sinais na tela
            if (typeof pollSignals === 'function') pollSignals();
        }
    } catch(e) {
        console.error('Erro ao rodar motor:', e);
        alert('Erro ao conectar com o motor. Tente atualizar a página.');
    } finally {
        if (btn) btn.disabled = false;
    }
}


// Inicializar
document.addEventListener('DOMContentLoaded', () => {
    initChart();
    pollLiveSignals();
    setInterval(pollLiveSignals, 3000);
    setInterval(loadChartData, 30000); // Atualizar gráfico a cada 30s
});
</script>

<?php
$content = ob_get_clean();
$pageTitle = $pageTitle ?? 'Dashboard';
include VIEWS_PATH . '/layouts/main.php';
?>
