<?php
/**
 * AVALONBROKER - CRON JOB: Motor de Sinais
 *
 * Configure no cPanel/Hostinger:
 * * * * * * php /home/usuario/public_html/cron/run_engine.php >> /dev/null 2>&1
 *
 * Executa a cada minuto (mínimo do cron).
 * Internamente faz múltiplas iterações para simular execução mais frequente.
 */

define('APP_ROOT', dirname(__DIR__));
define('CRON_MODE', true);

require_once APP_ROOT . '/bootstrap.php';

use App\Services\SignalEngine;
use App\Services\IndicatorService;
use App\Models\CandleModel;
use App\Models\SettingsModel;

// Evitar execução simultânea (lock file)
$lockFile = APP_ROOT . '/storage/cache/engine.lock';
if (file_exists($lockFile) && (time() - filemtime($lockFile)) < 55) {
    exit(0); // Já está rodando
}
file_put_contents($lockFile, time());

try {
    $settingsModel = new SettingsModel();
    $engineAtivo = $settingsModel->get('engine_ativo', '1');

    if ($engineAtivo !== '1') {
        unlink($lockFile);
        exit(0);
    }

    // Garantir que há candles simulados para demo
    $candleModel = new CandleModel();
    $pares = explode(',', $settingsModel->get('pares_ativos', 'USD/TRY OTC'));
    $timeframes = explode(',', $settingsModel->get('timeframes_ativos', '1m,5m'));

    foreach ($pares as $par) {
        $par = trim($par);
        foreach ($timeframes as $tf) {
            $tf = trim($tf);
            $count = $candleModel->countByPar($par);

            // Inserir candle simulado atual
            $lastCandles = $candleModel->getLatest($par, $tf, 1);
            $lastPrice = !empty($lastCandles) ? (float)$lastCandles[0]['close'] : 1.0;

            if ($lastPrice == 0) {
                $simulated = SignalEngine::generateSimulatedCandles($par, $tf, 100);
                $candleModel->insertBatch($simulated);
            } else {
                // Adicionar novo candle baseado no último
                $volatility = $lastPrice * 0.002;
                $open  = $lastPrice;
                $close = $lastPrice + (mt_rand(-100, 100) / 100) * $volatility;
                $high  = max($open, $close) + (mt_rand(0, 50) / 100) * $volatility;
                $low   = min($open, $close) - (mt_rand(0, 50) / 100) * $volatility;

                $tfSeconds = match($tf) {
                    '30s' => 30, '1m' => 60, '5m' => 300, '15m' => 900, default => 60
                };

                $candleModel->insertBatch([[
                    'par'       => $par,
                    'timeframe' => $tf,
                    'open'      => round($open, 8),
                    'high'      => round($high, 8),
                    'low'       => round($low, 8),
                    'close'     => round($close, 8),
                    'volume'    => mt_rand(100, 10000),
                    'timestamp' => time(),
                ]]);
            }
        }
    }

    // Executar o motor
    $engine = new SignalEngine();
    $result = $engine->run();

    // Log
    $logFile = APP_ROOT . '/storage/logs/engine.log';
    $logMsg = date('[Y-m-d H:i:s]') . ' Engine: ' . $result['status'] .
              ' | Sinais gerados: ' . count($result['signals']) . "\n";
    file_put_contents($logFile, $logMsg, FILE_APPEND | LOCK_EX);

    // Limpar candles antigos (manter últimos 30 dias)
    if (date('H:i') === '00:00') {
        $candleModel->deleteOld(30);
    }

} catch (\Exception $e) {
    $logFile = APP_ROOT . '/storage/logs/engine.log';
    file_put_contents($logFile, date('[Y-m-d H:i:s]') . ' ERRO: ' . $e->getMessage() . "\n", FILE_APPEND);
}

// Remover lock
if (file_exists($lockFile)) unlink($lockFile);
exit(0);
