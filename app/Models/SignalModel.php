<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class SignalModel extends Model
{
    protected string $table = 'signals';

    public function create(array $data): string
    {
        return Database::insert(
            "INSERT INTO signals (par, tipo, entrada, timeframe, score, probabilidade, forca, resultado, ema_alinhada, rsi_correto, tendencia, horario)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [
                $data['par'], $data['tipo'], $data['entrada'],
                $data['timeframe'], $data['score'], $data['probabilidade'],
                $data['forca'], $data['resultado'] ?? 'PENDENTE',
                $data['ema_alinhada'] ?? 0, $data['rsi_correto'] ?? 0,
                $data['tendencia'] ?? 'LATERAL', $data['horario'] ?? date('Y-m-d H:i:s')
            ]
        );
    }

    public function getLive(int $limit = 20): array
    {
        return Database::fetchAll(
            "SELECT * FROM signals ORDER BY horario DESC LIMIT ?",
            [$limit]
        );
    }

    public function getRecent(int $minutes = 60, int $limit = 50): array
    {
        return Database::fetchAll(
            "SELECT * FROM signals
             WHERE horario >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
             ORDER BY horario DESC LIMIT ?",
            [$minutes, $limit]
        );
    }

    public function getHistory(int $page = 1, int $perPage = 20, string $par = '', string $resultado = ''): array
    {
        $offset = ($page - 1) * $perPage;
        $where  = '1=1';
        $params = [];

        if ($par) { $where .= ' AND par = ?'; $params[] = $par; }
        if ($resultado) { $where .= ' AND resultado = ?'; $params[] = $resultado; }

        $params[] = $perPage;
        $params[] = $offset;

        return Database::fetchAll(
            "SELECT * FROM signals WHERE {$where} ORDER BY horario DESC LIMIT ? OFFSET ?",
            $params
        );
    }

    public function countHistory(string $par = '', string $resultado = ''): int
    {
        $where  = '1=1';
        $params = [];
        if ($par) { $where .= ' AND par = ?'; $params[] = $par; }
        if ($resultado) { $where .= ' AND resultado = ?'; $params[] = $resultado; }
        $row = Database::fetch("SELECT COUNT(*) as total FROM signals WHERE {$where}", $params);
        return (int)($row['total'] ?? 0);
    }

    public function hasRecentSignal(string $par, string $timeframe, string $tipo, int $seconds = 60): bool
    {
        $row = Database::fetch(
            "SELECT id FROM signals
             WHERE par = ? AND timeframe = ? AND tipo = ?
             AND horario >= DATE_SUB(NOW(), INTERVAL ? SECOND)
             LIMIT 1",
            [$par, $timeframe, $tipo, $seconds]
        );
        return (bool)$row;
    }

    public function countLastHour(): int
    {
        $row = Database::fetch(
            "SELECT COUNT(*) as total FROM signals WHERE horario >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        );
        return (int)($row['total'] ?? 0);
    }

    public function updateResult(int $id, string $resultado): void
    {
        Database::execute(
            "UPDATE signals SET resultado = ? WHERE id = ?",
            [$resultado, $id]
        );
        // Recalcular stats
        $this->recalculateStats();
    }

    public function recalculateStats(): void
    {
        // Stats gerais
        $row = Database::fetch(
            "SELECT
                SUM(resultado = 'WIN') as wins,
                SUM(resultado = 'LOSS') as losses,
                COUNT(*) as total
             FROM signals WHERE resultado IN ('WIN','LOSS')"
        );

        $wins   = (int)($row['wins'] ?? 0);
        $losses = (int)($row['losses'] ?? 0);
        $total  = $wins + $losses;
        $winrate = $total > 0 ? round(($wins / $total) * 100, 2) : 0;

        Database::execute(
            "INSERT INTO stats (par, wins, losses, total, winrate)
             VALUES ('GERAL', ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE wins=?, losses=?, total=?, winrate=?",
            [$wins, $losses, $total, $winrate, $wins, $losses, $total, $winrate]
        );

        // Stats por par
        $pares = Database::fetchAll(
            "SELECT par,
                SUM(resultado = 'WIN') as wins,
                SUM(resultado = 'LOSS') as losses,
                COUNT(*) as total
             FROM signals WHERE resultado IN ('WIN','LOSS')
             GROUP BY par"
        );

        foreach ($pares as $p) {
            $t = (int)$p['wins'] + (int)$p['losses'];
            $wr = $t > 0 ? round(((int)$p['wins'] / $t) * 100, 2) : 0;
            Database::execute(
                "INSERT INTO stats (par, wins, losses, total, winrate)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE wins=?, losses=?, total=?, winrate=?",
                [$p['par'], $p['wins'], $p['losses'], $t, $wr,
                 $p['wins'], $p['losses'], $t, $wr]
            );
        }
    }

    public function getStats(): array
    {
        return Database::fetchAll("SELECT * FROM stats ORDER BY winrate DESC");
    }

    public function getStatsByPar(string $par): ?array
    {
        return Database::fetch("SELECT * FROM stats WHERE par = ?", [$par]);
    }

    public function getGeneralStats(): ?array
    {
        return Database::fetch("SELECT * FROM stats WHERE par = 'GERAL'");
    }

    public function getBestPar(): ?array
    {
        return Database::fetch(
            "SELECT * FROM stats WHERE par != 'GERAL' AND total >= 5 ORDER BY winrate DESC LIMIT 1"
        );
    }

    public function getWorstPar(): ?array
    {
        return Database::fetch(
            "SELECT * FROM stats WHERE par != 'GERAL' AND total >= 5 ORDER BY winrate ASC LIMIT 1"
        );
    }

    public function deleteAll(): int
    {
        return Database::execute("DELETE FROM signals");
    }

    public function getSignalsByScore(int $minScore = 70, int $limit = 10): array
    {
        return Database::fetchAll(
            "SELECT * FROM signals WHERE score >= ? ORDER BY horario DESC LIMIT ?",
            [$minScore, $limit]
        );
    }

    public function getWinrateByTimeframe(): array
    {
        return Database::fetchAll(
            "SELECT timeframe,
                SUM(resultado = 'WIN') as wins,
                SUM(resultado = 'LOSS') as losses,
                COUNT(*) as total,
                ROUND(SUM(resultado = 'WIN') / COUNT(*) * 100, 2) as winrate
             FROM signals WHERE resultado IN ('WIN','LOSS')
             GROUP BY timeframe ORDER BY winrate DESC"
        );
    }
}
