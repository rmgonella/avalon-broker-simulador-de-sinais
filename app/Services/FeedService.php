<?php
namespace App\Services;

use App\Models\SettingsModel;
use App\Models\CandleModel;

/**
 * FeedService
 *
 * Permite plugar feed externo de candles (REST genérico ou TradingView UDF),
 * mantendo compatibilidade com o modo interno (simulado).
 *
 * IMPORTANTE:
 * - Este serviço NÃO “opera” nem envia ordens. Ele apenas ingere candles.
 * - O endpoint externo precisa permitir acesso pelo servidor.
 */
class FeedService
{
    private array $settings;
    private CandleModel $candleModel;

    public function __construct()
    {
        $settingsModel = new SettingsModel();
        $this->settings = $settingsModel->getAllAsArray();
        $this->candleModel = new CandleModel();
    }

    public function mode(): string
    {
        return (string)($this->settings['feed_mode'] ?? 'internal');
    }

    /**
     * Sincroniza candles do feed externo para um par/timeframe.
     * Retorna quantidade inserida/atualizada (best-effort).
     */
    public function sync(string $par, string $timeframe, int $limit = 200): int
    {
        $mode = $this->mode();
        if ($mode === 'internal') return 0;

        try {
            $candles = [];
            if ($mode === 'tv_udf') {
                $candles = $this->fetchTradingViewUdf($par, $timeframe, $limit);
            } elseif ($mode === 'custom_rest') {
                $candles = $this->fetchCustomRest($par, $timeframe, $limit);
            }

            if (empty($candles)) return 0;
            return $this->candleModel->insertBatch($candles);
        } catch (\Throwable $e) {
            // Silencioso para não derrubar o dashboard/motor.
            return 0;
        }
    }

    public function syncMany(array $pares, array $timeframes, int $limit = 200): int
    {
        $total = 0;
        foreach ($pares as $par) {
            foreach ($timeframes as $tf) {
                $total += $this->sync((string)$par, (string)$tf, $limit);
            }
        }
        return $total;
    }

    // =========================================================
    // TradingView UDF (comum em várias plataformas)
    // Espera endpoints: /symbols e /history
    // =========================================================
    private function fetchTradingViewUdf(string $par, string $timeframe, int $limit): array
    {
        $base = rtrim((string)($this->settings['feed_tv_base_url'] ?? ''), '/');
        $path = trim((string)($this->settings['feed_tv_path'] ?? ''), '/');
        $endpoint = $base . ($path ? '/' . $path : '');

        if (!$base) return [];

        $resolution = $this->mapResolution($timeframe);
        $to = time();
        $from = $to - ($this->tfSeconds($timeframe) * $limit);

        $symbol = $this->applySymbolTemplate($par);

        $url = $endpoint . '/history?symbol=' . rawurlencode($symbol)
            . '&resolution=' . rawurlencode($resolution)
            . '&from=' . (int)$from
            . '&to=' . (int)$to;

        $json = $this->httpJson($url);
        if (!$json) return [];

        // Formato UDF: {s: 'ok', t:[], o:[], h:[], l:[], c:[], v:[]}
        if (($json['s'] ?? '') !== 'ok' || empty($json['t']) || empty($json['c'])) {
            return [];
        }

        $candles = [];
        $n = min(count($json['t']), count($json['c']));
        for ($i = 0; $i < $n; $i++) {
            $candles[] = [
                'par'       => $par,
                'timeframe' => $timeframe,
                'open'      => (string)($json['o'][$i] ?? $json['c'][$i]),
                'high'      => (string)($json['h'][$i] ?? $json['c'][$i]),
                'low'       => (string)($json['l'][$i] ?? $json['c'][$i]),
                'close'     => (string)($json['c'][$i] ?? 0),
                'volume'    => (string)($json['v'][$i] ?? 0),
                // TradingView costuma enviar segundos
                'timestamp' => (int)$json['t'][$i],
            ];
        }
        return $candles;
    }

    // =========================================================
    // REST custom (URL template)
    // Espera retorno: [{timestamp,open,high,low,close,volume}] OU {data:[...]}
    // =========================================================
    private function fetchCustomRest(string $par, string $timeframe, int $limit): array
    {
        $tpl = (string)($this->settings['feed_rest_url_template'] ?? '');
        if (!$tpl) return [];

        $to = time();
        $from = $to - ($this->tfSeconds($timeframe) * $limit);
        $symbol = $this->applySymbolTemplate($par);

        $url = str_replace(
            ['{symbol}', '{pair}', '{timeframe}', '{from}', '{to}', '{limit}'],
            [rawurlencode($symbol), rawurlencode($symbol), rawurlencode($timeframe), (string)$from, (string)$to, (string)$limit],
            $tpl
        );

        $json = $this->httpJson($url);
        if (!$json) return [];

        $rows = $json['data'] ?? $json;
        if (!is_array($rows)) return [];

        $candles = [];
        foreach ($rows as $r) {
            if (!is_array($r)) continue;
            if (!isset($r['timestamp']) || !isset($r['close'])) continue;
            $candles[] = [
                'par'       => $par,
                'timeframe' => $timeframe,
                'open'      => (string)($r['open'] ?? $r['close']),
                'high'      => (string)($r['high'] ?? $r['close']),
                'low'       => (string)($r['low'] ?? $r['close']),
                'close'     => (string)$r['close'],
                'volume'    => (string)($r['volume'] ?? 0),
                // aceita segundos ou ms
                'timestamp' => (int)((int)$r['timestamp'] > 2000000000 ? ((int)$r['timestamp'] / 1000) : (int)$r['timestamp']),
            ];
        }

        return $candles;
    }

    // =========================================================
    // Helpers
    // =========================================================
    private function httpJson(string $url): ?array
    {
        $timeout = (int)($this->settings['feed_timeout_sec'] ?? 8);
        $headers = [];

        $token = trim((string)($this->settings['feed_auth_token'] ?? ''));
        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $cookie = trim((string)($this->settings['feed_cookie'] ?? ''));
        if ($cookie) {
            $headers[] = 'Cookie: ' . $cookie;
        }

        $extra = trim((string)($this->settings['feed_extra_headers'] ?? ''));
        if ($extra) {
            // Uma linha por header, ex: X-API-KEY: 123
            foreach (preg_split('/\r\n|\r|\n/', $extra) as $line) {
                $line = trim($line);
                if ($line && str_contains($line, ':')) $headers[] = $line;
            }
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(5, $timeout));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        if (!empty($headers)) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $resp = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($resp === false || $code < 200 || $code >= 300) return null;
        $json = json_decode($resp, true);
        return is_array($json) ? $json : null;
    }

    private function tfSeconds(string $timeframe): int
    {
        return match($timeframe) {
            '30s' => 30,
            '1m'  => 60,
            '5m'  => 300,
            '15m' => 900,
            '1h'  => 3600,
            default => 60,
        };
    }

    private function mapResolution(string $timeframe): string
    {
        // TradingView: 1,5,15,60, etc. Ou "1S" em alguns.
        return match($timeframe) {
            '30s' => '30S',
            '1m'  => '1',
            '5m'  => '5',
            '15m' => '15',
            '1h'  => '60',
            default => '1',
        };
    }

    private function applySymbolTemplate(string $par): string
    {
        $tpl = (string)($this->settings['feed_symbol_template'] ?? '{PAIR}');
        $raw = $par;

        $normalized = strtoupper($par);
        $normalized = str_replace(' OTC', '', $normalized);
        $normalized = str_replace([' ', '/'], ['', ''], $normalized);

        return str_replace(
            ['{PAIR}', '{PAIR_RAW}'],
            [$normalized, $raw],
            $tpl
        );
    }
}
