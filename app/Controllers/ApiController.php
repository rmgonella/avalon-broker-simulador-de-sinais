<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Models\SignalModel;
use App\Models\CandleModel;
use App\Models\SettingsModel;
use App\Services\SignalEngine;
use App\Services\FeedService;

class ApiController extends Controller
{
    /**
     * Converte segundos em timeframe (string) usado no banco.
     * Ex.: 30 => 30s, 60 => 1m, 300 => 5m, 900 => 15m
     */
    private function secondsToTimeframe(int $seconds): ?string
    {
        return match ($seconds) {
            5 => '5s',
            10 => '10s',
            15 => '15s',
            30 => '30s',
            60 => '1m',
            120 => '2m',
            300 => '5m',
            600 => '10m',
            900 => '15m',
            1800 => '30m',
            3600 => '1h',
            14400 => '4h',
            86400 => '1d',
            default => null,
        };
    }

    /**
     * Normaliza payloads diferentes para o formato aceito pelo CandleModel::insertBatch.
     *
     * Suporta:
     * 1) Formato interno (já normalizado):
     *    {candles:[{symbol,timeframe,timestamp,open,high,low,close,volume}, ...]}
     * 2) Formato Avalon WebSocket (mensagem candle-generated):
     *    {symbol:"USDZAR", candles:[{name:"candle-generated", msg:{open,close,min,max,from,to,size,volume,active_id,...}}, ...]}
     *    Ou com active_map: {active_map:{"1867":"USDTRY"}, candles:[...]}.
     */
    private function normalizeCandlesPayload(array $input): array
    {
        $rawCandles = $input['candles'] ?? [];
        if (!is_array($rawCandles)) {
            return [];
        }

        $normalized = [];
        $defaultSymbol = $input['symbol'] ?? $input['pair'] ?? $input['par'] ?? null;
        $defaultTimeframe = $input['timeframe'] ?? null;
        $activeMap = $input['active_map'] ?? $input['activeIdMap'] ?? [];

        foreach ($rawCandles as $c) {
            if (!is_array($c)) {
                continue;
            }

            // Caso 1: já normalizado
            if (isset($c['symbol'], $c['timeframe'], $c['timestamp'], $c['open'], $c['high'], $c['low'], $c['close'])) {
                $normalized[] = [
                    'symbol'    => (string)$c['symbol'],
                    'timeframe' => (string)$c['timeframe'],
                    'timestamp' => (int)$c['timestamp'],
                    'open'      => (float)$c['open'],
                    'high'      => (float)$c['high'],
                    'low'       => (float)$c['low'],
                    'close'     => (float)$c['close'],
                    'volume'    => (int)($c['volume'] ?? 0),
                ];
                continue;
            }

            // Caso 2: mensagem Avalon WS
            $isAvalon = (
                ($c['name'] ?? null) === 'candle-generated'
                && isset($c['msg'])
                && is_array($c['msg'])
            );

            if ($isAvalon) {
                $msg = $c['msg'];

                $activeId = $msg['active_id'] ?? $msg['activeId'] ?? null;
                $symbol = $c['symbol'] ?? $defaultSymbol;
                if (!$symbol && $activeId !== null && is_array($activeMap)) {
                    // Permite mapear por active_id quando o frontend não envia o par
                    $symbol = $activeMap[(string)$activeId] ?? $activeMap[(int)$activeId] ?? null;
                }

                $size = (int)($msg['size'] ?? 0);
                $timeframe = $c['timeframe'] ?? $defaultTimeframe;
                if (!$timeframe && $size > 0) {
                    $timeframe = $this->secondsToTimeframe($size);
                }

                // Timestamps no WS aparecem em segundos (from/to). Usamos 'to' como fechamento.
                $timestamp = (int)($msg['to'] ?? $msg['from'] ?? 0);

                // OHLC: open/close/min/max
                $open  = $msg['open'] ?? null;
                $high  = $msg['max'] ?? null;
                $low   = $msg['min'] ?? null;
                $close = $msg['close'] ?? null;
                $volume = (int)($msg['volume'] ?? 0);

                if ($symbol && $timeframe && $timestamp && $open !== null && $high !== null && $low !== null && $close !== null) {
                    $normalized[] = [
                        'symbol'    => (string)$symbol,
                        'timeframe' => (string)$timeframe,
                        'timestamp' => (int)$timestamp,
                        'open'      => (float)$open,
                        'high'      => (float)$high,
                        'low'       => (float)$low,
                        'close'     => (float)$close,
                        'volume'    => $volume,
                    ];
                }
            }
        }

        return $normalized;
    }
    // Verificar autenticação por API Key ou sessão
    private function authCheck(): bool
    {
        if ($this->isLoggedIn()) return true;
        $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? $_GET['api_key'] ?? '';
        // Chave de API simples (pode ser expandida)
        return $apiKey === APP_KEY;
    }

    public function signals(): void
    {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');

        $signalModel = new SignalModel();
        $limit  = min(100, max(1, (int)($this->get('limit', 20))));
        $par    = $this->get('par', '');
        $result = $this->get('resultado', '');

        $signals = $signalModel->getHistory(1, $limit, $par, $result);
        $this->json(['success' => true, 'data' => $signals, 'total' => count($signals)]);
    }

    public function liveSignals(): void
    {
        header('Content-Type: application/json');
        header('Access-Control-Allow-Origin: *');
        header('Cache-Control: no-cache, no-store, must-revalidate');

        $signalModel = new SignalModel();
        $since = $this->get('since', 0);

        if ($since > 0) {
            $signals = \App\Core\Database::fetchAll(
                "SELECT * FROM signals WHERE UNIX_TIMESTAMP(horario) > ? ORDER BY horario DESC LIMIT 20",
                [$since]
            );
        } else {
            $signals = $signalModel->getLive(10);
        }

        $settingsModel = new SettingsModel();
        $engineAtivo = $settingsModel->get('engine_ativo', '1') === '1';

        $this->json([
            'success'      => true,
            'data'         => $signals,
            'engine_ativo' => $engineAtivo,
            'server_time'  => time(),
            'total'        => count($signals),
        ]);
    }

    public function candles(): void
    {
        header('Content-Type: application/json');

        $candleModel = new CandleModel();
        $par        = $this->get('par', 'USD/TRY OTC');
        $timeframe  = $this->get('timeframe', '1m');
        $limit      = min(200, max(10, (int)$this->get('limit', 100)));

        $feed = new FeedService();
        if ($feed->mode() !== 'internal') {
            $feed->sync($par, $timeframe, max(200, $limit));
        }

        $candles = $candleModel->getLatest($par, $timeframe, $limit);
        $this->json(['success' => true, 'data' => $candles, 'total' => count($candles)]);
    }

    public function chartData(): void
    {
        header('Content-Type: application/json');
        header('Cache-Control: no-cache');

        $candleModel = new CandleModel();
        $signalModel = new SignalModel();

        $par       = $this->get('par', 'USD/TRY OTC');
        $timeframe = $this->get('timeframe', '1m');
        $limit     = min(100, max(20, (int)$this->get('limit', 60)));

        $candles = $candleModel->getLatest($par, $timeframe, $limit);

        // Se tiver feed externo ativo, tenta sincronizar antes de responder
        $feed = new FeedService();
        if ($feed->mode() !== 'internal') {
            // Sincroniza uma janela maior para garantir indicadores/continuidade
            $feed->sync($par, $timeframe, max(200, $limit));
            $candles = $candleModel->getLatest($par, $timeframe, $limit);
        }

        // Se não há candles reais, gerar simulados (apenas no modo interno)
        if (empty($candles) && $feed->mode() === 'internal') {
            $simulated = SignalEngine::generateSimulatedCandles($par, $timeframe, $limit);
            $candleModel->insertBatch($simulated);
            $candles = $candleModel->getLatest($par, $timeframe, $limit);
        }

        // Garantir que o gráfico avance (gera candles incrementais quando o feed é interno e está parado)
        $tfSeconds = match($timeframe) {
            '30s' => 30,
            '1m'  => 60,
            '5m'  => 300,
            '15m' => 900,
            '1h'  => 3600,
            default => 60
        };

        $last   = end($candles) ?: null;
        $lastTs = $last ? (int)$last['timestamp'] : 0;
        $now    = time();

        if ($feed->mode() === 'internal' && $lastTs > 0 && ($now - $lastTs) >= $tfSeconds) {
            $missing = (int) floor(($now - $lastTs) / $tfSeconds);
            // Evita gerar em excesso caso fique muito tempo sem acesso
            $missing = max(0, min(10, $missing));

            if ($missing > 0) {
                $price = (float)($last['close'] ?? 1.0);
                $newCandles = [];

                for ($i = 1; $i <= $missing; $i++) {
                    $ts = $lastTs + ($i * $tfSeconds);

                    $vol   = max(0.00000001, $price * 0.002);
                    $open  = $price;
                    $close = $price + (mt_rand(-100, 100) / 100) * $vol;
                    $high  = max($open, $close) + (mt_rand(0, 50) / 100) * $vol;
                    $low   = min($open, $close) - (mt_rand(0, 50) / 100) * $vol;

                    $newCandles[] = [
                        'par'       => $par,
                        'timeframe' => $timeframe,
                        'open'      => round($open, 8),
                        'high'      => round($high, 8),
                        'low'       => round($low, 8),
                        'close'     => round($close, 8),
                        'volume'    => mt_rand(100, 10000),
                        'timestamp' => $ts,
                    ];

                    $price = $close;
                }

                $candleModel->insertBatch($newCandles);
                $candles = $candleModel->getLatest($par, $timeframe, $limit);
            }
        }

        // Buscar sinais recentes para marcar no gráfico
        $signals = \App\Core\Database::fetchAll(
            "SELECT * FROM signals WHERE par = ? AND timeframe = ?
             AND horario >= DATE_SUB(NOW(), INTERVAL 2 HOUR)
             ORDER BY horario DESC LIMIT 20",
            [$par, $timeframe]
        );

        // Calcular EMAs para o gráfico
        $closes = array_map(fn($c) => (float)$c['close'], $candles);
        $settingsModel = new SettingsModel();
        $settings = $settingsModel->getAllAsArray();

        $ema1Array = \App\Services\IndicatorService::emaArray($closes, (int)($settings['ema1'] ?? 5));
        $ema2Array = \App\Services\IndicatorService::emaArray($closes, (int)($settings['ema2'] ?? 9));
        $ema3Array = \App\Services\IndicatorService::emaArray($closes, (int)($settings['ema3'] ?? 21));

        // Suporte e Resistência
        $sr = \App\Services\IndicatorService::supportResistance($candles);

        $this->json([
            'success'     => true,
            'candles'     => $candles,
            'signals'     => $signals,
            'ema1'        => array_values($ema1Array),
            'ema2'        => array_values($ema2Array),
            'ema3'        => array_values($ema3Array),
            'suporte'     => $sr['suporte'],
            'resistencia' => $sr['resistencia'],
            'server_time' => time(),
        ]);
    }

    public function stats(): void
    {
        header('Content-Type: application/json');

        $signalModel = new SignalModel();
        $general     = $signalModel->getGeneralStats();
        $allStats    = $signalModel->getStats();
        $byTimeframe = $signalModel->getWinrateByTimeframe();

        $this->json([
            'success'     => true,
            'general'     => $general,
            'by_par'      => $allStats,
            'by_timeframe'=> $byTimeframe,
        ]);
    }

    public function storeCandles(): void
    {
        header('Content-Type: application/json');

        if (!$this->authCheck()) {
            $this->json(['success' => false, 'error' => 'Não autorizado'], 401);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input || !isset($input['candles'])) {
            // Tentar POST normal
            $input = ['candles' => $_POST['candles'] ?? null];
        }

        if (empty($input['candles'])) {
            $this->json(['success' => false, 'error' => 'Dados inválidos'], 400);
            return;
        }

        // Normalizar payload (suporta formato interno e formato Avalon WS)
        $normalizedCandles = $this->normalizeCandlesPayload($input);
        if (empty($normalizedCandles)) {
            $this->json([
                'success' => false,
                'error'   => 'Nenhum candle válido após normalização. Verifique symbol/timeframe e campos OHLC.',
            ], 400);
            return;
        }

        $candleModel = new CandleModel();
        $inserted = $candleModel->insertBatch($normalizedCandles);

        $this->json(['success' => true, 'inserted' => $inserted]);
    }

    public function updateResult(): void
    {
        header('Content-Type: application/json');

        if (!$this->authCheck()) {
            $this->json(['success' => false, 'error' => 'Não autorizado'], 401);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        $id        = (int)($input['id'] ?? 0);
        $resultado = $input['resultado'] ?? '';

        if (!$id || !in_array($resultado, ['WIN', 'LOSS'])) {
            $this->json(['success' => false, 'error' => 'Dados inválidos'], 400);
            return;
        }

        $signalModel = new SignalModel();
        $signalModel->updateResult($id, $resultado);

        $this->json(['success' => true]);
    }

    public function runEngine(): void
    {
        header('Content-Type: application/json');
        header('Cache-Control: no-cache');

        // Executar o motor de sinais (chamado via cron ou polling)
        $engine = new SignalEngine();
        $result = $engine->run();

        $this->json($result);
    }
}
