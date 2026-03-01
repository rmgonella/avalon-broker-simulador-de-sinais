<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Erro <?= $code ?? 404 ?> | AvalonBroker</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>body { background: #0a0e1a; }</style>
</head>
<body class="min-h-screen flex items-center justify-center">
    <div class="text-center">
        <div class="text-8xl font-bold text-gray-800 mb-4"><?= $code ?? 404 ?></div>
        <div class="text-white text-xl mb-2"><?= htmlspecialchars($message ?? 'Erro') ?></div>
        <a href="/dashboard" class="text-green-400 hover:text-green-300 text-sm">← Voltar ao Dashboard</a>
    </div>
</body>
</html>
