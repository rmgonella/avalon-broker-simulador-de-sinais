<?php
namespace App\Services;

use App\Core\Database;
use App\Models\SettingsModel;
use App\Models\CandleModel;
use App\Models\SignalModel;
use App\Services\FeedService;

/**
 * Motor de Sinais AvalonBroker
 * Analisa candles, calcula indicadores e gera sinais automáticos
 */
class SignalEngine
{
    private array $settings;
    private int $ema1;
    private int $ema2;
    private int $ema3;
    private int $ema4;
    private int $rsiPeriod;
    private int $scoreMin;
    private array $pares;
    private array $timeframes;

    public function __construct()
    {
        $settingsModel   = new SettingsModel();
        $this->settings  = $settingsModel->getAllAsArray();

        $this->ema1      = (int)($this->settings['ema1'] ?? DEFAULT_EMA1);
        $this->ema2      = (int)($this->settings['ema2'] ?? DEFAULT_EMA2);
        $this->ema3      = (int)($this->settings['ema3'] ?? DEFAULT_EMA3);
        $this->ema4      = (int)($this->settings['ema4'] ?? DEFAULT_EMA4);
        $this->rsiPeriod = (int)($this->settings['rsi_periodo'] ?? DEFAULT_RSI);
        $this->scoreMin  = (int)($this->settings['score_minimo'] ?? DEFAULT_SCORE_MIN);

        $paresStr        = $this->settings['pares_ativos'] ?? 'USD/TRY OTC';
        $this->pares     = array_map('trim', explode(',', $paresStr));

        $tfStr           = $this->settings['timeframes_ativos'] ?? '1m,5m';
        $this->timeframes = array_map('trim', explode(',', $tfStr));
    }

    // ============================================================
    // PONTO DE ENTRADA PRINCIPAL
    // ============================================================
    public function run(): array
    {
        // Verificar se motor está ativo
        if (empty($this->settings['engine_ativo']) || $this->settings['engine_ativo'] != '1') {
            return ['status' => 'paused', 'signals' => []];
        }

        // Se existir feed externo, sincroniza candles antes de analisar
        $feed = new FeedService();
        if ($feed->mode() !== 'internal') {
            // Janela um pouco maior para indicadores
            $feed->syncMany($this->pares, $this->timeframes, 250);
        }

        $generated = [];

        foreach ($this->pares as $par) {
            foreach ($this->timeframes as $timeframe) {
                $signal = $this->analyzeAndGenerate($par, $timeframe);
                if ($signal) {
                    $generated[] = $signal;
                }
            }
        }

        // Auto-aprendizado: ajustar pesos com base no histórico
        $this->applyAutoLearning();

        return ['status' => 'running', 'signals' => $generated];
    }

    // ============================================================
    // ANÁLISE POR PAR/TIMEFRAME
    // ============================================================
    private function analyzeAndGenerate(string $par, string $timeframe): ?array
    {
        $candleModel = new CandleModel();

        // Buscar candles suficientes para os indicadores
        $minCandles = max($this->ema4, 60) + 10;
        $candles = $candleModel->getByParTimeframe($par, $timeframe, $minCandles);

        if (count($candles) < $this->ema4 + 5) {
            return null; // Dados insuficientes
        }

        $closes = array_map(fn($c) => (float)$c['close'], $candles);
        $lastCandle = end($candles);
        $prevCandles = array_slice($candles, 0, -1);
        $prevCloses  = array_map(fn($c) => (float)$c['close'], $prevCandles);

        // ---- Calcular EMAs ----
        $ema1Val  = IndicatorService::ema($closes, $this->ema1);
        $ema2Val  = IndicatorService::ema($closes, $this->ema2);
        $ema3Val  = IndicatorService::ema($closes, $this->ema3);
        $ema3Prev = IndicatorService::ema($prevCloses, $this->ema3);

        // ---- Calcular RSI ----
        $rsiCurrent  = IndicatorService::rsi($closes, $this->rsiPeriod);
        $rsiPrevious = IndicatorService::rsiPrevious($closes, $this->rsiPeriod);

        // ---- Tendência ----
        $tendencia = IndicatorService::detectTrend($candles, $ema3Val, $ema3Prev);

        // Não gerar sinais em lateralização (se filtro ativo)
        if ($tendencia === 'LATERAL' && ($this->settings['filtro_lateralizacao'] ?? '1') === '1') {
            return null;
        }

        // ---- Suporte e Resistência ----
        $sr = IndicatorService::supportResistance($candles);

        // ---- Volatilidade e Filtros Anti-Loss ----
        if (($this->settings['filtro_volatilidade'] ?? '1') === '1') {
            if (IndicatorService::isHighVolatility($candles)) return null;
            if (IndicatorService::hasSmallCandles($candles)) return null;
            if (IndicatorService::hasLargeShadows($lastCandle)) return null;
        }

        // ---- Força do Candle ----
        $candleStr = IndicatorService::candleStrength($lastCandle);
        $lastClose = (float)$lastCandle['close'];

        // ---- Determinar Direção do Sinal ----
        $direcao = $this->determineDirection(
            $ema1Val, $ema2Val, $ema3Val,
            $rsiCurrent, $rsiPrevious,
            $candleStr, $lastClose, $tendencia
        );

        if (!$direcao) return null;

        // ---- Calcular Score ----
        $scoreData = $this->calculateScore(
            $direcao, $tendencia,
            $ema1Val, $ema2Val, $ema3Val,
            $rsiCurrent, $rsiPrevious,
            $candleStr, $lastClose,
            $sr
        );

        if ($scoreData['score'] < $this->scoreMin) return null;

        // ---- Verificar duplicata recente (evitar spam) ----
        $signalModel = new SignalModel();
        if ($signalModel->hasRecentSignal($par, $timeframe, $direcao, 60)) {
            return null;
        }

        // ---- Verificar limite de sinais por hora ----
        $maxHora = (int)($this->settings['max_sinais_hora'] ?? 20);
        if ($signalModel->countLastHour() >= $maxHora) return null;

        // ---- Salvar Sinal ----
        $probabilidade = $this->scoreToProbability($scoreData['score']);
        $forca = $this->scoreToForca($scoreData['score']);

        $signalData = [
            'par'          => $par,
            'tipo'         => $direcao,
            'entrada'      => $lastClose,
            'timeframe'    => $timeframe,
            'score'        => $scoreData['score'],
            'probabilidade'=> $probabilidade,
            'forca'        => $forca,
            'resultado'    => 'PENDENTE',
            'ema_alinhada' => $scoreData['ema_alinhada'] ? 1 : 0,
            'rsi_correto'  => $scoreData['rsi_correto'] ? 1 : 0,
            'tendencia'    => $tendencia,
            'horario'      => date('Y-m-d H:i:s'),
        ];

        $id = $signalModel->create($signalData);
        $signalData['id'] = $id;

        return $signalData;
    }

    // ============================================================
    // DETERMINAR DIREÇÃO DO SINAL
    // ============================================================
    private function determineDirection(
        float $ema1, float $ema2, float $ema3,
        float $rsi, float $rsiPrev,
        array $candleStr, float $lastClose, string $tendencia
    ): ?string {
        $buySignals  = 0;
        $sellSignals = 0;

        // EMA alinhada para COMPRA: EMA1 > EMA2 > EMA3 e preço > EMA3
        if ($ema1 > $ema2 && $ema2 > $ema3 && $lastClose > $ema3) $buySignals++;
        // EMA alinhada para VENDA: EMA1 < EMA2 < EMA3 e preço < EMA3
        if ($ema1 < $ema2 && $ema2 < $ema3 && $lastClose < $ema3) $sellSignals++;

        // RSI para COMPRA: entre 45-65 e subindo
        if ($rsi >= 45 && $rsi <= 65 && $rsi > $rsiPrev) $buySignals++;
        // RSI para VENDA: entre 35-55 e caindo
        if ($rsi >= 35 && $rsi <= 55 && $rsi < $rsiPrev) $sellSignals++;

        // Candle forte para COMPRA: verde e corpo > 60%
        if ($candleStr['verde'] && $candleStr['forte']) $buySignals++;
        // Candle forte para VENDA: vermelho e corpo > 60%
        if (!$candleStr['verde'] && $candleStr['forte']) $sellSignals++;

        // Tendência confirma
        if ($tendencia === 'ALTA') $buySignals++;
        if ($tendencia === 'BAIXA') $sellSignals++;

        // Precisa de pelo menos 3 confirmações
        if ($buySignals >= 3 && $buySignals > $sellSignals) return 'COMPRA';
        if ($sellSignals >= 3 && $sellSignals > $buySignals) return 'VENDA';

        return null;
    }

    // ============================================================
    // CALCULAR SCORE (0-100)
    // ============================================================
    private function calculateScore(
        string $direcao, string $tendencia,
        float $ema1, float $ema2, float $ema3,
        float $rsi, float $rsiPrev,
        array $candleStr, float $lastClose,
        array $sr
    ): array {
        $score = 0;
        $emaAlinhada = false;
        $rsiCorreto  = false;

        // Tendência forte (+25)
        if (($direcao === 'COMPRA' && $tendencia === 'ALTA') ||
            ($direcao === 'VENDA' && $tendencia === 'BAIXA')) {
            $score += 25;
        }

        // EMA alinhada (+25)
        if ($direcao === 'COMPRA' && $ema1 > $ema2 && $ema2 > $ema3 && $lastClose > $ema3) {
            $score += 25;
            $emaAlinhada = true;
        }
        if ($direcao === 'VENDA' && $ema1 < $ema2 && $ema2 < $ema3 && $lastClose < $ema3) {
            $score += 25;
            $emaAlinhada = true;
        }

        // RSI correto (+20)
        if ($direcao === 'COMPRA' && $rsi >= 45 && $rsi <= 65 && $rsi > $rsiPrev) {
            $score += 20;
            $rsiCorreto = true;
        }
        if ($direcao === 'VENDA' && $rsi >= 35 && $rsi <= 55 && $rsi < $rsiPrev) {
            $score += 20;
            $rsiCorreto = true;
        }

        // Candle forte (+20)
        if ($candleStr['forte']) {
            $score += 20;
        } elseif ($candleStr['corpo_pct'] >= 40) {
            $score += 10;
        }

        // Distância ideal de S/R (+10)
        $distSR = $this->distanceFromSR($lastClose, $sr, $direcao);
        if ($distSR >= 0.3) {
            $score += 10;
        } elseif ($distSR >= 0.1) {
            $score += 5;
        }

        // Aplicar peso do auto-aprendizado
        $peso = $this->getPatternWeight($direcao, $tendencia);
        $score = (int)round($score * $peso);
        $score = min(100, max(0, $score));

        return [
            'score'       => $score,
            'ema_alinhada'=> $emaAlinhada,
            'rsi_correto' => $rsiCorreto,
        ];
    }

    // ============================================================
    // DISTÂNCIA DE SUPORTE/RESISTÊNCIA (em %)
    // ============================================================
    private function distanceFromSR(float $price, array $sr, string $direcao): float
    {
        if ($price <= 0) return 0;

        if ($direcao === 'COMPRA' && $sr['resistencia'] > 0) {
            return abs($sr['resistencia'] - $price) / $price * 100;
        }
        if ($direcao === 'VENDA' && $sr['suporte'] > 0) {
            return abs($price - $sr['suporte']) / $price * 100;
        }
        return 1.0;
    }

    // ============================================================
    // SCORE → PROBABILIDADE
    // ============================================================
    private function scoreToProbability(int $score): float
    {
        // Mapeia score 50-100 para probabilidade 60-95%
        return round(60 + ($score - 50) * 0.7, 1);
    }

    // ============================================================
    // SCORE → FORÇA
    // ============================================================
    private function scoreToForca(int $score): string
    {
        if ($score >= 90) return 'MUITO FORTE';
        if ($score >= 70) return 'FORTE';
        return 'MÉDIO';
    }

    // ============================================================
    // AUTO-APRENDIZADO: buscar peso do padrão
    // ============================================================
    private function getPatternWeight(string $direcao, string $tendencia): float
    {
        $row = Database::fetch(
            "SELECT peso FROM signal_patterns WHERE tendencia = ? AND ema_config = ? LIMIT 1",
            [$tendencia, $direcao]
        );
        return $row ? (float)$row['peso'] : 1.0;
    }

    // ============================================================
    // AUTO-APRENDIZADO: atualizar pesos com base no histórico
    // ============================================================
    public function applyAutoLearning(): void
    {
        // Buscar sinais resolvidos recentes
        $signals = Database::fetchAll(
            "SELECT par, timeframe, tendencia, tipo, resultado
             FROM signals
             WHERE resultado IN ('WIN','LOSS')
             AND horario >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"
        );

        if (empty($signals)) return;

        // Agrupar por padrão
        $patterns = [];
        foreach ($signals as $s) {
            $key = $s['tendencia'] . '|' . $s['tipo'];
            if (!isset($patterns[$key])) {
                $patterns[$key] = ['wins' => 0, 'losses' => 0, 'tendencia' => $s['tendencia'], 'tipo' => $s['tipo']];
            }
            if ($s['resultado'] === 'WIN') $patterns[$key]['wins']++;
            else $patterns[$key]['losses']++;
        }

        // Atualizar pesos
        foreach ($patterns as $p) {
            $total = $p['wins'] + $p['losses'];
            if ($total < 5) continue; // Mínimo de amostras

            $winrate = $p['wins'] / $total;
            // Peso entre 0.5 e 1.5 baseado no winrate
            $peso = round(0.5 + $winrate, 2);
            $peso = max(0.5, min(1.5, $peso));

            // A tabela possui UNIQUE(par, timeframe, tendencia, ema_config).
            // Gravamos um padrão "GERAL/GERAL" para que o peso seja reaproveitado
            // no motor sem depender de um par/timeframe específico.
            Database::execute(
                "INSERT INTO signal_patterns (par, timeframe, tendencia, ema_config, rsi_range, wins, losses, peso)
                 VALUES ('GERAL', 'GERAL', ?, ?, 'auto', ?, ?, ?)
                 ON DUPLICATE KEY UPDATE wins = VALUES(wins), losses = VALUES(losses), peso = VALUES(peso)",
                [
                    $p['tendencia'],
                    $p['tipo'],
                    $p['wins'],
                    $p['losses'],
                    $peso
                ]
            );
        }
    }

    // ============================================================
    // GERADOR DE CANDLES SIMULADOS (para demo/teste)
    // ============================================================
    public static function generateSimulatedCandles(string $par, string $timeframe, int $count = 100): array
    {
        $candles = [];
        $price = match(true) {
            str_contains($par, 'USD/TRY') => 32.50,
            str_contains($par, 'EUR/USD') => 1.085,
            str_contains($par, 'GBP/USD') => 1.265,
            str_contains($par, 'USD/JPY') => 149.50,
            str_contains($par, 'AUD/USD') => 0.652,
            default => 1.0
        };

        $tfSeconds = match($timeframe) {
            '30s' => 30, '1m' => 60, '5m' => 300, '15m' => 900, '1h' => 3600, default => 60
        };

        $timestamp = time() - ($count * $tfSeconds);

        for ($i = 0; $i < $count; $i++) {
            $volatility = $price * 0.002;
            $open  = $price;
            $close = $price + (mt_rand(-100, 100) / 100) * $volatility;
            $high  = max($open, $close) + (mt_rand(0, 50) / 100) * $volatility;
            $low   = min($open, $close) - (mt_rand(0, 50) / 100) * $volatility;

            $candles[] = [
                'par'       => $par,
                'timeframe' => $timeframe,
                'open'      => round($open, 8),
                'high'      => round($high, 8),
                'low'       => round($low, 8),
                'close'     => round($close, 8),
                'volume'    => mt_rand(100, 10000),
                'timestamp' => $timestamp + ($i * $tfSeconds),
            ];

            $price = $close;
        }

        return $candles;
    }
}
