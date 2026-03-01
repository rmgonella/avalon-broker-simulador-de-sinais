<?php
namespace App\Services;

/**
 * Serviço de cálculo de indicadores técnicos
 * EMA, RSI, Força de Candle, Suporte/Resistência
 */
class IndicatorService
{
    // ============================================================
    // EMA - Exponential Moving Average
    // ============================================================
    public static function ema(array $closes, int $period): float
    {
        if (count($closes) < $period) return 0.0;

        $k = 2 / ($period + 1);
        // SMA inicial
        $ema = array_sum(array_slice($closes, 0, $period)) / $period;

        for ($i = $period; $i < count($closes); $i++) {
            $ema = ($closes[$i] * $k) + ($ema * (1 - $k));
        }
        return $ema;
    }

    // Retorna array de EMAs para cada ponto
    public static function emaArray(array $closes, int $period): array
    {
        $result = [];
        if (count($closes) < $period) return $result;

        $k = 2 / ($period + 1);
        $ema = array_sum(array_slice($closes, 0, $period)) / $period;
        $result[$period - 1] = $ema;

        for ($i = $period; $i < count($closes); $i++) {
            $ema = ($closes[$i] * $k) + ($ema * (1 - $k));
            $result[$i] = $ema;
        }
        return $result;
    }

    // ============================================================
    // RSI - Relative Strength Index
    // ============================================================
    public static function rsi(array $closes, int $period = 14): float
    {
        if (count($closes) < $period + 1) return 50.0;

        $gains = [];
        $losses = [];

        for ($i = 1; $i < count($closes); $i++) {
            $change = $closes[$i] - $closes[$i - 1];
            $gains[] = max(0, $change);
            $losses[] = max(0, -$change);
        }

        if (count($gains) < $period) return 50.0;

        // Média inicial
        $avgGain = array_sum(array_slice($gains, 0, $period)) / $period;
        $avgLoss = array_sum(array_slice($losses, 0, $period)) / $period;

        // Wilder smoothing
        for ($i = $period; $i < count($gains); $i++) {
            $avgGain = ($avgGain * ($period - 1) + $gains[$i]) / $period;
            $avgLoss = ($avgLoss * ($period - 1) + $losses[$i]) / $period;
        }

        if ($avgLoss == 0) return 100.0;
        $rs = $avgGain / $avgLoss;
        return round(100 - (100 / (1 + $rs)), 2);
    }

    // RSI anterior (penúltimo cálculo) para detectar direção
    public static function rsiPrevious(array $closes, int $period = 14): float
    {
        if (count($closes) < $period + 2) return 50.0;
        return self::rsi(array_slice($closes, 0, -1), $period);
    }

    // ============================================================
    // FORÇA DO CANDLE
    // ============================================================
    public static function candleStrength(array $candle): array
    {
        $open  = (float)$candle['open'];
        $high  = (float)$candle['high'];
        $low   = (float)$candle['low'];
        $close = (float)$candle['close'];

        $totalRange = $high - $low;
        if ($totalRange == 0) {
            return ['corpo_pct' => 0, 'verde' => false, 'forte' => false];
        }

        $corpo = abs($close - $open);
        $corpoPct = ($corpo / $totalRange) * 100;
        $verde = $close > $open;

        return [
            'corpo_pct'    => round($corpoPct, 2),
            'verde'        => $verde,
            'forte'        => $corpoPct >= 60,
            'sombra_sup'   => round((($high - max($open, $close)) / $totalRange) * 100, 2),
            'sombra_inf'   => round(((min($open, $close) - $low) / $totalRange) * 100, 2),
            'total_range'  => $totalRange,
        ];
    }

    // ============================================================
    // DETECÇÃO DE TENDÊNCIA
    // ============================================================
    public static function detectTrend(array $candles, float $ema21, float $ema21Prev): string
    {
        if (count($candles) < 5) return 'LATERAL';

        $closes = array_column($candles, 'close');
        $lastClose = (float)end($closes);

        // Inclinação da EMA 21
        $inclinacao = $ema21 - $ema21Prev;
        $inclinacaoPct = $ema21Prev > 0 ? abs($inclinacao / $ema21Prev) * 100 : 0;

        // Sequência de velas (últimas 3)
        $ultimas = array_slice($candles, -3);
        $verdes = 0;
        $vermelhas = 0;
        foreach ($ultimas as $c) {
            if ((float)$c['close'] > (float)$c['open']) $verdes++;
            else $vermelhas++;
        }

        // Preço vs EMA 21
        $acimaDaEma = $lastClose > $ema21;

        // Lateralização: inclinação muito pequena
        if ($inclinacaoPct < 0.01) return 'LATERAL';

        if ($inclinacao > 0 && $acimaDaEma && $verdes >= 2) return 'ALTA';
        if ($inclinacao < 0 && !$acimaDaEma && $vermelhas >= 2) return 'BAIXA';

        return 'LATERAL';
    }

    // ============================================================
    // SUPORTE E RESISTÊNCIA
    // ============================================================
    public static function supportResistance(array $candles, int $lookback = 10): array
    {
        if (count($candles) < $lookback) {
            return ['suporte' => 0, 'resistencia' => 0, 'fundos' => [], 'topos' => []];
        }

        $recent = array_slice($candles, -$lookback);
        $highs  = array_map(fn($c) => (float)$c['high'], $recent);
        $lows   = array_map(fn($c) => (float)$c['low'], $recent);

        // Topos e fundos locais
        $topos  = [];
        $fundos = [];
        for ($i = 1; $i < count($recent) - 1; $i++) {
            if ($highs[$i] > $highs[$i-1] && $highs[$i] > $highs[$i+1]) {
                $topos[] = $highs[$i];
            }
            if ($lows[$i] < $lows[$i-1] && $lows[$i] < $lows[$i+1]) {
                $fundos[] = $lows[$i];
            }
        }

        $resistencia = !empty($topos) ? max($topos) : max($highs);
        $suporte     = !empty($fundos) ? min($fundos) : min($lows);

        return [
            'suporte'     => round($suporte, 8),
            'resistencia' => round($resistencia, 8),
            'fundos'      => $fundos,
            'topos'       => $topos,
        ];
    }

    // ============================================================
    // VOLATILIDADE
    // ============================================================
    public static function volatility(array $candles, int $lookback = 10): float
    {
        if (count($candles) < $lookback) return 0.0;

        $recent = array_slice($candles, -$lookback);
        $ranges = array_map(fn($c) => (float)$c['high'] - (float)$c['low'], $recent);
        return array_sum($ranges) / count($ranges);
    }

    // ============================================================
    // FILTRO ANTI-LOSS: candles pequenos consecutivos
    // ============================================================
    public static function hasSmallCandles(array $candles, int $count = 3, float $threshold = 0.3): bool
    {
        if (count($candles) < $count) return false;

        $recent = array_slice($candles, -$count);
        $avgVol = self::volatility($candles);
        if ($avgVol == 0) return false;

        $pequenos = 0;
        foreach ($recent as $c) {
            $range = (float)$c['high'] - (float)$c['low'];
            if ($range < $avgVol * $threshold) $pequenos++;
        }
        return $pequenos >= $count;
    }

    // ============================================================
    // FILTRO: sombras grandes
    // ============================================================
    public static function hasLargeShadows(array $candle, float $threshold = 40): bool
    {
        $strength = self::candleStrength($candle);
        return ($strength['sombra_sup'] > $threshold || $strength['sombra_inf'] > $threshold);
    }

    // ============================================================
    // FILTRO: alta volatilidade
    // ============================================================
    public static function isHighVolatility(array $candles, float $multiplier = 2.5): bool
    {
        if (count($candles) < 11) return false;

        $avgVol = self::volatility($candles, 10);
        $lastCandle = end($candles);
        $lastRange = (float)$lastCandle['high'] - (float)$lastCandle['low'];

        return $lastRange > $avgVol * $multiplier;
    }
}
