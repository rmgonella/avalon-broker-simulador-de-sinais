<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Model;

class UserModel extends Model
{
    protected string $table = 'users';

    public function findByEmail(string $email): ?array
    {
        return Database::fetch("SELECT * FROM users WHERE email = ? LIMIT 1", [$email]);
    }

    public function create(array $data): string
    {
        return Database::insert(
            "INSERT INTO users (nome, email, senha, tipo) VALUES (?, ?, ?, ?)",
            [$data['nome'], $data['email'], password_hash($data['senha'], PASSWORD_BCRYPT, ['cost' => 12]), $data['tipo'] ?? 'user']
        );
    }

    public function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public function getAllUsers(): array
    {
        return Database::fetchAll("SELECT id, nome, email, tipo, ativo, created_at FROM users ORDER BY created_at DESC");
    }

    public function toggleActive(int $id): void
    {
        Database::execute("UPDATE users SET ativo = NOT ativo WHERE id = ?", [$id]);
    }

    public function updateTipo(int $id, string $tipo): void
    {
        Database::execute("UPDATE users SET tipo = ? WHERE id = ?", [$tipo, $id]);
    }

    public function emailExists(string $email): bool
    {
        return (bool)Database::fetch("SELECT id FROM users WHERE email = ?", [$email]);
    }
}
