<?php
/**
 * AVALONBROKER - INSTALADOR DO SISTEMA
 * Acesse: https://seudominio.com/install.php
 * IMPORTANTE: Delete este arquivo após a instalação!
 */

define('APP_ROOT', dirname(__DIR__));
require_once APP_ROOT . '/config/config.php';

$step = $_GET['step'] ?? 1;
$errors = [];
$success = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step == 2) {
    // Instalar banco de dados
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";charset=utf8mb4",
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );

        $sql = file_get_contents(APP_ROOT . '/database/schema.sql');
        $statements = array_filter(array_map('trim', explode(';', $sql)));

        foreach ($statements as $stmt) {
            if (!empty($stmt)) {
                $pdo->exec($stmt);
            }
        }

        $success[] = 'Banco de dados instalado com sucesso!';
        $success[] = 'Tabelas criadas: users, candles, signals, stats, settings, signal_patterns';
        $success[] = 'Admin padrão criado: admin@avalonbroker.com / password';
        $step = 3;
    } catch (Exception $e) {
        $errors[] = 'Erro ao instalar banco: ' . $e->getMessage();
    }
}

// Verificar requisitos
$requirements = [
    'PHP 8.0+' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'PDO MySQL' => extension_loaded('pdo_mysql'),
    'JSON'      => extension_loaded('json'),
    'OpenSSL'   => extension_loaded('openssl'),
    'mbstring'  => extension_loaded('mbstring'),
    'mod_rewrite' => function_exists('apache_get_modules') ? in_array('mod_rewrite', apache_get_modules()) : true,
];

$allOk = !in_array(false, $requirements);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalação | AvalonBroker Signals</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { background: #0a0e1a; font-family: -apple-system, sans-serif; }</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-lg">
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl bg-green-500 flex items-center justify-center mx-auto mb-4">
                <svg class="w-9 h-9 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
            <h1 class="text-white text-2xl font-bold">AvalonBroker Signals</h1>
            <p class="text-gray-500 text-sm">Instalação do Sistema</p>
        </div>

        <div style="background:#161b27;border:1px solid #21262d;" class="rounded-2xl p-8">

            <?php if (!empty($errors)): ?>
            <div class="bg-red-500 bg-opacity-10 border border-red-500 border-opacity-30 rounded-lg p-4 mb-6">
                <?php foreach ($errors as $e): ?>
                <p class="text-red-400 text-sm">❌ <?= htmlspecialchars($e) ?></p>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if ($step == 1): ?>
            <!-- Passo 1: Verificar requisitos -->
            <h2 class="text-white font-semibold text-lg mb-5">Passo 1: Verificar Requisitos</h2>
            <div class="space-y-3 mb-6">
                <?php foreach ($requirements as $name => $ok): ?>
                <div class="flex items-center justify-between p-3 rounded-lg" style="background:#0d1117">
                    <span class="text-gray-300 text-sm"><?= $name ?></span>
                    <span class="text-sm font-medium <?= $ok ? 'text-green-400' : 'text-red-400' ?>">
                        <?= $ok ? '✅ OK' : '❌ Falhou' ?>
                    </span>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="mb-4 p-3 rounded-lg" style="background:#0d1117">
                <p class="text-gray-400 text-xs mb-1">Configuração atual:</p>
                <p class="text-gray-500 text-xs">Host: <?= DB_HOST ?> | DB: <?= DB_NAME ?> | User: <?= DB_USER ?></p>
                <p class="text-gray-500 text-xs mt-1">Edite <code class="text-green-400">config/config.php</code> antes de instalar.</p>
            </div>

            <?php if ($allOk): ?>
            <form method="POST" action="/install.php?step=2">
                <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white font-semibold py-3 rounded-xl transition-colors">
                    Instalar Banco de Dados →
                </button>
            </form>
            <?php else: ?>
            <p class="text-red-400 text-sm text-center">Corrija os requisitos antes de continuar.</p>
            <?php endif; ?>

            <?php elseif ($step == 3): ?>
            <!-- Passo 3: Sucesso -->
            <h2 class="text-white font-semibold text-lg mb-5">✅ Instalação Concluída!</h2>
            <div class="space-y-2 mb-6">
                <?php foreach ($success as $s): ?>
                <p class="text-green-400 text-sm">✅ <?= htmlspecialchars($s) ?></p>
                <?php endforeach; ?>
            </div>

            <div class="p-4 rounded-lg mb-6" style="background:#0d1117;border:1px solid #22c55e;border-opacity:0.3">
                <p class="text-yellow-400 text-sm font-medium mb-2">⚠️ IMPORTANTE:</p>
                <p class="text-gray-400 text-xs">1. Delete o arquivo <code class="text-red-400">public/install.php</code></p>
                <p class="text-gray-400 text-xs">2. Configure o cron job:</p>
                <code class="text-green-400 text-xs block mt-1">* * * * * php /home/user/public_html/cron/run_engine.php</code>
                <p class="text-gray-400 text-xs mt-2">3. Altere a senha do admin após o primeiro login.</p>
            </div>

            <a href="/login" class="block w-full text-center bg-green-500 hover:bg-green-600 text-white font-semibold py-3 rounded-xl transition-colors">
                Acessar o Sistema →
            </a>
            <?php endif; ?>
        </div>

        <p class="text-center text-gray-600 text-xs mt-4">AvalonBroker Signal System v<?= APP_VERSION ?></p>
    </div>
</body>
</html>
