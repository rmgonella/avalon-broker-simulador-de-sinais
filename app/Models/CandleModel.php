<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class CandleModel extends Model
{
    protected string $table = 'candles';

    public function getByParTimeframe(string $par, string $timeframe, int $limit = 100): array
    {
        // Importante: o motor precisa dos candles MAIS RECENTES.
        // Selecionamos em ordem DESC com LIMIT e depois reordenamos ASC.
        return Database::fetchAll(
            "SELECT * FROM (
                SELECT * FROM candles WHERE par = ? AND timeframe = ?
                ORDER BY timestamp DESC LIMIT ?
             ) sub ORDER BY timestamp ASC",
            [$par, $timeframe, $limit]
        );
    }

    public function getLatest(string $par, string $timeframe, int $limit = 50): array
    {
        return Database::fetchAll(
            "SELECT * FROM (
                SELECT * FROM candles WHERE par = ? AND timeframe = ?
                ORDER BY timestamp DESC LIMIT ?
             ) sub ORDER BY timestamp ASC",
            [$par, $timeframe, $limit]
        );
    }

    public function insertBatch(array $candles): int
    {
        $inserted = 0;
        foreach ($candles as $c) {
            try {
                Database::execute(
                    "INSERT IGNORE INTO candles (par, timeframe, open, high, low, close, volume, timestamp)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                    [
                        $c['par'], $c['timeframe'],
                        $c['open'], $c['high'], $c['low'], $c['close'],
                        $c['volume'] ?? 0, $c['timestamp']
                    ]
                );
                $inserted++;
            } catch (\Exception $e) {
                // Ignorar duplicatas
            }
        }
        return $inserted;
    }

    public function getPares(): array
    {
        return Database::fetchAll("SELECT DISTINCT par FROM candles ORDER BY par");
    }

    public function getTimeframes(): array
    {
        return Database::fetchAll("SELECT DISTINCT timeframe FROM candles ORDER BY timeframe");
    }

    public function countByPar(string $par): int
    {
        $row = Database::fetch("SELECT COUNT(*) as total FROM candles WHERE par = ?", [$par]);
        return (int)($row['total'] ?? 0);
    }

    public function deleteOld(int $daysOld = 30): int
    {
        return Database::execute(
            "DELETE FROM candles WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)",
            [$daysOld]
        );
    }

    public function getLast(string $par, string $timeframe): ?array
    {
        return Database::fetch(
            "SELECT * FROM candles WHERE par = ? AND timeframe = ? ORDER BY timestamp DESC LIMIT 1",
            [$par, $timeframe]
        );
    }

}
