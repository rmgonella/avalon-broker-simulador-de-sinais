<?php ob_start(); ?>

<?php if ($success): ?>
<div class="bg-green-500 bg-opacity-10 border border-green-500 border-opacity-30 rounded-xl p-4 mb-6 text-green-400 text-sm">✅ <?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error): ?>
<div class="bg-red-500 bg-opacity-10 border border-red-500 border-opacity-30 rounded-xl p-4 mb-6 text-red-400 text-sm">❌ <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Gerar Candles Simulados -->
    <div class="card rounded-xl p-6">
        <h3 class="text-white font-semibold mb-1">Gerar Candles Simulados</h3>
        <p class="text-gray-500 text-xs mb-5">Popula o banco com dados de demonstração para testar o motor de sinais</p>

        <div class="space-y-4">
            <div>
                <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Par</label>
                <select id="sim-par" class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm">
                    <option value="USD/TRY OTC">USD/TRY OTC</option>
                    <option value="EUR/USD OTC">EUR/USD OTC</option>
                    <option value="GBP/USD OTC">GBP/USD OTC</option>
                    <option value="USD/JPY OTC">USD/JPY OTC</option>
                    <option value="AUD/USD OTC">AUD/USD OTC</option>
                </select>
            </div>
            <div>
                <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Timeframe</label>
                <select id="sim-tf" class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm">
                    <option value="1m">1 minuto</option>
                    <option value="5m">5 minutos</option>
                    <option value="15m">15 minutos</option>
                </select>
            </div>
            <div>
                <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Quantidade de Candles</label>
                <input type="number" id="sim-count" value="200" min="50" max="1000"
                       class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
            </div>
            <button onclick="generateSimulated()" class="w-full bg-green-500 hover:bg-green-600 text-white font-semibold py-2.5 rounded-lg text-sm transition-colors">
                ⚡ Gerar Candles
            </button>
            <div id="sim-result" class="text-sm hidden"></div>
        </div>
    </div>

    <!-- Importar CSV/JSON -->
    <div class="card rounded-xl p-6">
        <h3 class="text-white font-semibold mb-1">Importar via API</h3>
        <p class="text-gray-500 text-xs mb-5">Envie candles via POST para a API REST</p>

        <div class="bg-gray-900 rounded-lg p-4 text-xs font-mono text-gray-400 mb-4">
            <div class="text-green-400 mb-2">POST /api/candles</div>
            <div class="text-gray-500">Content-Type: application/json</div>
            <div class="text-gray-500">X-Api-Key: <?= substr(APP_KEY, 0, 20) ?>...</div>
            <br>
            <div>{</div>
            <div class="ml-4">"candles": [</div>
            <div class="ml-8">{</div>
            <div class="ml-12">"par": "USD/TRY OTC",</div>
            <div class="ml-12">"timeframe": "1m",</div>
            <div class="ml-12">"open": 32.50,</div>
            <div class="ml-12">"high": 32.55,</div>
            <div class="ml-12">"low": 32.48,</div>
            <div class="ml-12">"close": 32.52,</div>
            <div class="ml-12">"timestamp": 1700000000</div>
            <div class="ml-8">}</div>
            <div class="ml-4">]</div>
            <div>}</div>
        </div>

        <div class="p-3 bg-blue-500 bg-opacity-10 border border-blue-500 border-opacity-20 rounded-lg text-xs text-blue-400">
            <strong>Endpoints disponíveis:</strong><br>
            GET /api/candles?par=USD/TRY OTC&timeframe=1m<br>
            GET /api/signals<br>
            GET /api/stats<br>
            GET /api/live-signals<br>
            GET /api/chart-data<br>
            GET /api/run-engine
        </div>
    </div>

    <!-- Pares com dados -->
    <div class="card rounded-xl p-6 lg:col-span-2">
        <h3 class="text-white font-semibold mb-4">Pares com Dados no Banco</h3>
        <?php if (!empty($pares)): ?>
        <div class="flex flex-wrap gap-2">
            <?php foreach ($pares as $p): ?>
            <span class="bg-gray-800 border border-gray-700 text-gray-300 text-sm px-3 py-1.5 rounded-lg">
                <?= htmlspecialchars($p['par']) ?>
            </span>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="text-gray-600 text-sm">Nenhum par com dados. Gere candles simulados para começar.</p>
        <?php endif; ?>
    </div>
</div>

<script>
async function generateSimulated() {
    const par   = document.getElementById('sim-par').value;
    const tf    = document.getElementById('sim-tf').value;
    const count = document.getElementById('sim-count').value;
    const result = document.getElementById('sim-result');

    result.textContent = 'Gerando candles...';
    result.className = 'text-sm text-blue-400';
    result.classList.remove('hidden');

    try {
        // Usar o endpoint de run-engine que também gera candles simulados
        const r = await fetch(`/api/chart-data?par=${encodeURIComponent(par)}&timeframe=${tf}&limit=${count}`);
        const d = await r.json();

        if (d.success) {
            result.textContent = `✅ ${d.candles.length} candles carregados para ${par} (${tf})`;
            result.className = 'text-sm text-green-400';
        } else {
            result.textContent = '❌ Erro ao gerar candles.';
            result.className = 'text-sm text-red-400';
        }
    } catch(e) {
        result.textContent = '❌ Erro de conexão.';
        result.className = 'text-sm text-red-400';
    }
}
</script>

<?php
$content = ob_get_clean();
include VIEWS_PATH . '/layouts/main.php';
?>
