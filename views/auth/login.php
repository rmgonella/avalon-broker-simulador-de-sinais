<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | AvalonBroker Signals</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { background: #0a0e1a; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
        .card { background: #161b27; border: 1px solid #21262d; }
        .input-field {
            background: #0d1117;
            border: 1px solid #21262d;
            color: #e6edf3;
            border-radius: 8px;
            padding: 10px 14px;
            width: 100%;
            font-size: 14px;
            transition: border-color 0.2s;
        }
        .input-field:focus { outline: none; border-color: #22c55e; }
        .btn-primary {
            background: #22c55e;
            color: white;
            border: none;
            border-radius: 8px;
            padding: 11px;
            width: 100%;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-primary:hover { background: #16a34a; }
        .glow { box-shadow: 0 0 40px rgba(34,197,94,0.1); }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-sm">
        <!-- Logo -->
        <div class="text-center mb-8">
            <div class="w-16 h-16 rounded-2xl bg-green-500 flex items-center justify-center mx-auto mb-4 glow">
                <svg class="w-9 h-9 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
            </div>
            <h1 class="text-white text-2xl font-bold">AvalonBroker</h1>
            <p class="text-gray-500 text-sm mt-1">Sistema Profissional de Sinais</p>
        </div>

        <!-- Card -->
        <div class="card rounded-2xl p-8">
            <h2 class="text-white text-lg font-semibold mb-6">Entrar na plataforma</h2>

            <?php if ($error): ?>
            <div class="bg-red-500 bg-opacity-10 border border-red-500 border-opacity-30 rounded-lg p-3 mb-5 text-red-400 text-sm">
                <?= htmlspecialchars($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" action="/login">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">

                <div class="mb-4">
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">E-mail</label>
                    <input type="email" name="email" class="input-field" placeholder="seu@email.com" required autocomplete="email">
                </div>

                <div class="mb-6">
                    <label class="block text-gray-400 text-xs mb-2 uppercase tracking-wider">Senha</label>
                    <input type="password" name="senha" class="input-field" placeholder="••••••••" required autocomplete="current-password">
                </div>

                <button type="submit" class="btn-primary">
                    Entrar
                </button>
            </form>

            <p class="text-center text-gray-500 text-sm mt-5">
                Não tem conta?
                <a href="/register" class="text-green-400 hover:text-green-300">Cadastre-se</a>
            </p>
        </div>

        <!-- Demo credentials -->
        <div class="mt-4 card rounded-xl p-4">
            <p class="text-gray-500 text-xs text-center mb-2">Credenciais de demonstração</p>
            <div class="flex justify-between text-xs">
                <span class="text-gray-400">Admin: <span class="text-green-400">admin@avalonbroker.com</span></span>
                <span class="text-gray-400">Senha: <span class="text-green-400">password</span></span>
            </div>
        </div>
    </div>
</body>
</html>
