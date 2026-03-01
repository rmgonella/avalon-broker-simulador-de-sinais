<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class SettingsModel extends Model
{
    protected string $table = 'settings';

    public function get(string $chave, mixed $default = null): mixed
    {
        $row = Database::fetch("SELECT valor FROM settings WHERE chave = ?", [$chave]);
        return $row ? $row['valor'] : $default;
    }

    public function set(string $chave, string $valor): void
    {
        Database::execute(
            "INSERT INTO settings (chave, valor) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE valor = ?",
            [$chave, $valor, $valor]
        );
    }

    public function getAllAsArray(): array
    {
        $rows = Database::fetchAll("SELECT chave, valor FROM settings");
        $result = [];
        foreach ($rows as $row) {
            $result[$row['chave']] = $row['valor'];
        }
        return $result;
    }

    public function getAll(): array
    {
        return Database::fetchAll("SELECT * FROM settings ORDER BY chave");
    }

    public function saveMany(array $data): void
    {
        foreach ($data as $chave => $valor) {
            $this->set($chave, (string)$valor);
        }
    }
}
