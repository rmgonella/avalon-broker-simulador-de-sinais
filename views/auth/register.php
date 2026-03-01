<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastro | AvalonBroker Signals</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: #0a0e1a; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .card { background: #161b27; border: 1px solid #21262d; }
        .input-field {
            background: #0d1117; border: 1px solid #21262d; color: #e6edf3;
            border-radius: 8px; padding: 10px 14px; width: 100%; font-size: 14px; transition: border-color 0.2s;
        }
        .input-field:focus { outline: none; border-color: #22c55e; }
        .btn-primary { background: #22c55e; color: white; border: none; border-radius: 8px; padding: 11px; width: 100%; font-weight: 600; font-size: 14px; cursor: pointer; transition: background 0.2s; }
        .btn-primary:hover { background: #16a34a; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-sm">
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl bg-green-500 flex items-center justify-center mx-auto mb-4">
                <svg class="w-9 h-9 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
            <h1 class="text-white text-2xl font-bold">AvalonBroker</h1>
            <p class="text-gray-500 text-sm mt-1">Criar nova conta</p>
        </div>

        <div class="card rounded-2xl p-8">
            <?php if ($error): ?>
            <div class="bg-<?= str_contains($error, 'sucesso') ? 'green' : 'red' ?>-500 bg-opacity-10 border border-<?= str_contains($error, 'sucesso') ? 'green' : 'red' ?>-500 border-opacity-30 rounded-lg p-3 mb-5 text-<?= str_contains($error, 'sucesso') ? 'green' : 'red' ?>-400 text-sm">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="/register">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                <div class="mb-4">
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Nome Completo</label>
                    <input type="text" name="nome" class="input-field" placeholder="Seu nome" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">E-mail</label>
                    <input type="email" name="email" class="input-field" placeholder="seu@email.com" required>
                </div>
                <div class="mb-4">
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Senha</label>
                    <input type="password" name="senha" class="input-field" placeholder="Mínimo 6 caracteres" required>
                </div>
                <div class="mb-6">
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Confirmar Senha</label>
                    <input type="password" name="confirmar_senha" class="input-field" placeholder="Repita a senha" required>
                </div>
                <button type="submit" class="btn-primary">Criar Conta</button>
            </form>
            <p class="text-center text-gray-500 text-sm mt-5">
                Já tem conta? <a href="/login" class="text-green-400 hover:text-green-300">Entrar</a>
            </p>
        </div>
    </div>
</body>
</html>
