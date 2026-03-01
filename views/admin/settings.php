<?php ob_start(); ?>

<?php if ($success): ?>
<div class="bg-green-500 bg-opacity-10 border border-green-500 border-opacity-30 rounded-xl p-4 mb-6 text-green-400 text-sm">
    ✅ <?= htmlspecialchars($success) ?>
</div>
<?php endif; ?>

<?php if ($error): ?>
<div class="bg-red-500 bg-opacity-10 border border-red-500 border-opacity-30 rounded-xl p-4 mb-6 text-red-400 text-sm">
    ❌ <?= htmlspecialchars($error) ?>
</div>
<?php endif; ?>

<form method="POST" action="/admin/settings">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- EMAs -->
        <div class="card rounded-xl p-6">
            <h3 class="text-white font-semibold mb-1">Configuração de EMAs</h3>
            <p class="text-gray-500 text-xs mb-5">Períodos das Médias Móveis Exponenciais</p>

            <div class="grid grid-cols-2 gap-4">
                <?php foreach (['ema1' => 'EMA Rápida 1', 'ema2' => 'EMA Rápida 2', 'ema3' => 'EMA Média', 'ema4' => 'EMA Lenta'] as $key => $label): ?>
                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider"><?= $label ?></label>
                    <input type="number" name="<?= $key ?>" value="<?= htmlspecialchars($settings[$key] ?? '') ?>"
                           min="1" max="200" class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-4 p-3 bg-gray-900 rounded-lg text-xs text-gray-500">
                <strong class="text-gray-400">Lógica de Compra:</strong> EMA<?= $settings['ema1'] ?? 5 ?> &gt; EMA<?= $settings['ema2'] ?? 9 ?> &gt; EMA<?= $settings['ema3'] ?? 21 ?><br>
                <strong class="text-gray-400">Lógica de Venda:</strong> EMA<?= $settings['ema1'] ?? 5 ?> &lt; EMA<?= $settings['ema2'] ?? 9 ?> &lt; EMA<?= $settings['ema3'] ?? 21 ?>
            </div>
        </div>

        <!-- RSI e Score -->
        <div class="card rounded-xl p-6">
            <h3 class="text-white font-semibold mb-1">RSI e Score Mínimo</h3>
            <p class="text-gray-500 text-xs mb-5">Configurações do RSI e filtro de qualidade</p>

            <div class="space-y-4">
                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Período RSI</label>
                    <input type="number" name="rsi_periodo" value="<?= htmlspecialchars($settings['rsi_periodo'] ?? 14) ?>"
                           min="2" max="50" class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                </div>
                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Score Mínimo (0-100)</label>
                    <input type="number" name="score_minimo" value="<?= htmlspecialchars($settings['score_minimo'] ?? 50) ?>"
                           min="0" max="100" class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                    <p class="text-gray-600 text-xs mt-1">Sinais abaixo deste score são descartados</p>
                </div>
                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Máx. Sinais por Hora</label>
                    <input type="number" name="max_sinais_hora" value="<?= htmlspecialchars($settings['max_sinais_hora'] ?? 20) ?>"
                           min="1" max="100" class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                </div>
            </div>
        </div>

        <!-- Pares e Timeframes -->
        <div class="card rounded-xl p-6">
            <h3 class="text-white font-semibold mb-1">Pares e Timeframes</h3>
            <p class="text-gray-500 text-xs mb-5">Ativos monitorados pelo motor</p>

            <div class="space-y-4">
                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Pares Ativos (separados por vírgula)</label>
                    <textarea name="pares_ativos" rows="3"
                              class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500 resize-none"><?= htmlspecialchars($settings['pares_ativos'] ?? '') ?></textarea>
                    <p class="text-gray-600 text-xs mt-1">Ex: USD/TRY OTC, EUR/USD OTC, GBP/USD OTC</p>
                </div>
                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Timeframes Ativos (separados por vírgula)</label>
                    <input type="text" name="timeframes_ativos" value="<?= htmlspecialchars($settings['timeframes_ativos'] ?? '') ?>"
                           class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                    <p class="text-gray-600 text-xs mt-1">Ex: 1m, 5m, 15m</p>
                </div>
            </div>
        </div>

        <!-- Filtros -->
        <div class="card rounded-xl p-6">
            <h3 class="text-white font-semibold mb-1">Filtros Anti-Loss</h3>
            <p class="text-gray-500 text-xs mb-5">Proteções automáticas contra sinais ruins</p>

            <div class="space-y-4">
                <label class="flex items-center justify-between cursor-pointer">
                    <div>
                        <div class="text-white text-sm">Filtro de Lateralização</div>
                        <div class="text-gray-500 text-xs">Bloquear sinais em mercado lateral</div>
                    </div>
                    <div class="relative">
                        <input type="hidden" name="filtro_lateralizacao" value="0">
                        <input type="checkbox" name="filtro_lateralizacao" value="1"
                               <?= ($settings['filtro_lateralizacao'] ?? '1') === '1' ? 'checked' : '' ?>
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-500"></div>
                    </div>
                </label>

                <label class="flex items-center justify-between cursor-pointer">
                    <div>
                        <div class="text-white text-sm">Filtro de Alta Volatilidade</div>
                        <div class="text-gray-500 text-xs">Bloquear sinais em volatilidade extrema</div>
                    </div>
                    <div class="relative">
                        <input type="hidden" name="filtro_volatilidade" value="0">
                        <input type="checkbox" name="filtro_volatilidade" value="1"
                               <?= ($settings['filtro_volatilidade'] ?? '1') === '1' ? 'checked' : '' ?>
                               class="sr-only peer">
                        <div class="w-11 h-6 bg-gray-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-500"></div>
                    </div>
                </label>
            </div>

            <!-- Score Guide -->
            <div class="mt-6 p-3 bg-gray-900 rounded-lg">
                <div class="text-gray-400 text-xs font-medium mb-2">Classificação de Score</div>
                <div class="space-y-1 text-xs">
                    <div class="flex justify-between"><span class="text-purple-400">90-100</span><span class="text-gray-500">SINAL MUITO FORTE</span></div>
                    <div class="flex justify-between"><span class="text-green-400">70-89</span><span class="text-gray-500">SINAL FORTE</span></div>
                    <div class="flex justify-between"><span class="text-yellow-400">50-69</span><span class="text-gray-500">SINAL MÉDIO</span></div>
                    <div class="flex justify-between"><span class="text-red-400">&lt;50</span><span class="text-gray-500">NÃO GERADO</span></div>
                </div>
            </div>
        </div>

        <!-- Feed Externo -->
        <div class="card rounded-xl p-6 lg:col-span-2">
            <h3 class="text-white font-semibold mb-1">Feed Externo de Candles</h3>
            <p class="text-gray-500 text-xs mb-5">Use um feed externo (ex.: TradingView UDF) para puxar preços reais para o gráfico e para o motor.</p>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Modo do Feed</label>
                    <select name="feed_mode" class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                        <?php $mode = $settings['feed_mode'] ?? 'internal'; ?>
                        <option value="internal" <?= $mode === 'internal' ? 'selected' : '' ?>>Interno (simulado)</option>
                        <option value="tv_udf" <?= $mode === 'tv_udf' ? 'selected' : '' ?>>TradingView UDF (recomendado)</option>
                        <option value="custom_rest" <?= $mode === 'custom_rest' ? 'selected' : '' ?>>REST Custom (URL template)</option>
                    </select>
                    <p class="text-gray-600 text-xs mt-1">Se o gráfico não estiver andando, ative um feed externo.</p>
                </div>

                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Timeout (segundos)</label>
                    <input type="number" name="feed_timeout_sec" value="<?= htmlspecialchars($settings['feed_timeout_sec'] ?? 8) ?>"
                           min="3" max="30" class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                    <p class="text-gray-600 text-xs mt-1">Evita travar o dashboard caso o feed esteja lento.</p>
                </div>

                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">TradingView: Base URL</label>
                    <input type="text" name="feed_tv_base_url" value="<?= htmlspecialchars($settings['feed_tv_base_url'] ?? 'https://trade.avalonbroker.com') ?>"
                           class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                    <p class="text-gray-600 text-xs mt-1">Ex: https://trade.avalonbroker.com</p>
                </div>

                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">TradingView: Path do UDF (opcional)</label>
                    <input type="text" name="feed_tv_path" value="<?= htmlspecialchars($settings['feed_tv_path'] ?? '') ?>"
                           class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                    <p class="text-gray-600 text-xs mt-1">Se o endpoint for /tv, preencha com <code class="text-gray-400">tv</code>.</p>
                </div>

                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Template do Símbolo</label>
                    <input type="text" name="feed_symbol_template" value="<?= htmlspecialchars($settings['feed_symbol_template'] ?? '{PAIR}') ?>"
                           class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                    <p class="text-gray-600 text-xs mt-1">Use <code class="text-gray-400">{PAIR}</code> (normalizado) ou <code class="text-gray-400">{PAIR_RAW}</code>.</p>
                </div>

                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">REST Custom: URL Template</label>
                    <input type="text" name="feed_rest_url_template" value="<?= htmlspecialchars($settings['feed_rest_url_template'] ?? '') ?>"
                           class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                    <p class="text-gray-600 text-xs mt-1">Placeholders: <code class="text-gray-400">{symbol}</code> <code class="text-gray-400">{timeframe}</code> <code class="text-gray-400">{from}</code> <code class="text-gray-400">{to}</code> <code class="text-gray-400">{limit}</code></p>
                </div>
            </div>

            <div class="mt-4 grid grid-cols-1 lg:grid-cols-2 gap-4">
                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Auth Token (Bearer) (opcional)</label>
                    <input type="text" name="feed_auth_token" value="<?= htmlspecialchars($settings['feed_auth_token'] ?? '') ?>"
                           class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                </div>
                <div>
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Cookie (opcional)</label>
                    <input type="text" name="feed_cookie" value="<?= htmlspecialchars($settings['feed_cookie'] ?? '') ?>"
                           class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500">
                </div>
                <div class="lg:col-span-2">
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Headers Extras (opcional)</label>
                    <textarea name="feed_extra_headers" rows="2"
                              class="w-full bg-gray-900 border border-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:outline-none focus:border-green-500 resize-none"><?= htmlspecialchars($settings['feed_extra_headers'] ?? '') ?></textarea>
                    <p class="text-gray-600 text-xs mt-1">Uma linha por header. Ex: <code class="text-gray-400">X-API-KEY: 123</code></p>
                </div>
            </div>

            <div class="mt-4 p-3 bg-gray-900 rounded-lg text-xs text-gray-500">
                <div class="text-gray-400 font-medium mb-1">Como descobrir o endpoint do feed no traderoom</div>
                <ol class="list-decimal ml-5 space-y-1">
                    <li>Abra o traderoom no navegador e pressione <strong>F12</strong> → aba <strong>Network</strong>.</li>
                    <li>Filtre por <strong>history</strong> ou <strong>candles</strong>. Muitas plataformas usam <strong>/history</strong> (TradingView UDF).</li>
                    <li>Copie o caminho base do request (ex.: <code class="text-gray-400">https://trade.avalonbroker.com/tv</code>) e cole em <strong>TradingView: Base URL</strong> + <strong>Path</strong>.</li>
                </ol>
            </div>
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <button type="submit"
                class="bg-green-500 hover:bg-green-600 text-white font-semibold px-8 py-3 rounded-xl transition-colors">
            Salvar Configurações
        </button>
    </div>
</form>

<?php
$content = ob_get_clean();
include VIEWS_PATH . '/layouts/main.php';
?>
