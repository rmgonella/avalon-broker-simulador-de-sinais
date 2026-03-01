<!DOCTYPE html>
<html lang="pt-BR" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'AvalonBroker Signals') ?> | AvalonBroker</title>
    <meta name="description" content="Sistema Profissional de Sinais de Trade - AvalonBroker">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        'avalon': {
                            50:  '#f0fdf4',
                            100: '#dcfce7',
                            500: '#22c55e',
                            600: '#16a34a',
                            700: '#15803d',
                            900: '#14532d',
                        },
                        'dark': {
                            50:  '#f8fafc',
                            100: '#f1f5f9',
                            700: '#1e293b',
                            800: '#0f172a',
                            900: '#020617',
                            950: '#010409',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- Lightweight Charts (TradingView) -->
    <script src="https://unpkg.com/lightweight-charts@4.1.3/dist/lightweight-charts.standalone.production.js"></script>

    <style>
        :root {
            --bg-primary: #0a0e1a;
            --bg-secondary: #0d1117;
            --bg-card: #161b27;
            --bg-card-hover: #1c2333;
            --border: #21262d;
            --text-primary: #e6edf3;
            --text-secondary: #8b949e;
            --green: #22c55e;
            --red: #ef4444;
            --yellow: #f59e0b;
            --blue: #3b82f6;
            --purple: #a855f7;
        }
        * { box-sizing: border-box; }
        body {
            background: var(--bg-primary);
            color: var(--text-primary);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            min-height: 100vh;
        }
        .card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
        }
        .card-hover:hover {
            background: var(--bg-card-hover);
            border-color: #30363d;
            transition: all 0.2s;
        }
        .badge-compra {
            background: rgba(34,197,94,0.15);
            color: #22c55e;
            border: 1px solid rgba(34,197,94,0.3);
        }
        .badge-venda {
            background: rgba(239,68,68,0.15);
            color: #ef4444;
            border: 1px solid rgba(239,68,68,0.3);
        }
        .badge-pendente {
            background: rgba(245,158,11,0.15);
            color: #f59e0b;
            border: 1px solid rgba(245,158,11,0.3);
        }
        .badge-win {
            background: rgba(34,197,94,0.15);
            color: #22c55e;
            border: 1px solid rgba(34,197,94,0.3);
        }
        .badge-loss {
            background: rgba(239,68,68,0.15);
            color: #ef4444;
            border: 1px solid rgba(239,68,68,0.3);
        }
        .badge-forte {
            background: rgba(34,197,94,0.15);
            color: #22c55e;
        }
        .badge-muito-forte {
            background: rgba(168,85,247,0.15);
            color: #a855f7;
        }
        .badge-medio {
            background: rgba(245,158,11,0.15);
            color: #f59e0b;
        }
        .score-bar {
            height: 4px;
            border-radius: 2px;
            background: #21262d;
        }
        .score-fill {
            height: 100%;
            border-radius: 2px;
            transition: width 0.5s ease;
        }
        .pulse-green { animation: pulseGreen 2s infinite; }
        .pulse-red   { animation: pulseRed 2s infinite; }
        @keyframes pulseGreen {
            0%, 100% { box-shadow: 0 0 0 0 rgba(34,197,94,0.4); }
            50%       { box-shadow: 0 0 0 8px rgba(34,197,94,0); }
        }
        @keyframes pulseRed {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239,68,68,0.4); }
            50%       { box-shadow: 0 0 0 8px rgba(239,68,68,0); }
        }
        .nav-link {
            color: #8b949e;
            padding: 8px 16px;
            border-radius: 8px;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
        }
        .nav-link:hover, .nav-link.active {
            background: rgba(34,197,94,0.1);
            color: #22c55e;
        }
        .sidebar {
            background: var(--bg-secondary);
            border-right: 1px solid var(--border);
            width: 240px;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 40;
        }
        .main-content {
            margin-left: 240px;
            min-height: 100vh;
        }
        .topbar {
            background: var(--bg-secondary);
            border-bottom: 1px solid var(--border);
            height: 60px;
        }
        .signal-card {
            border-left: 3px solid transparent;
            transition: all 0.3s;
        }
        .signal-card.compra { border-left-color: #22c55e; }
        .signal-card.venda  { border-left-color: #ef4444; }
        .signal-new {
            animation: slideIn 0.4s ease-out;
        }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .engine-on  { color: #22c55e; }
        .engine-off { color: #ef4444; }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg-primary); }
        ::-webkit-scrollbar-thumb { background: #30363d; border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: #484f58; }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">
    <!-- Logo -->
    <div class="p-5 border-b border-gray-800">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-lg bg-green-500 flex items-center justify-center">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                </svg>
            </div>
            <div>
                <div class="text-white font-bold text-sm">AvalonBroker</div>
                <div class="text-gray-500 text-xs">Signal System</div>
            </div>
        </div>
    </div>

    <!-- Engine Status -->
    <div class="px-4 py-3 border-b border-gray-800">
        <div class="flex items-center justify-between">
            <span class="text-xs text-gray-500">Motor de Sinais</span>
            <div id="engine-status-badge" class="flex items-center gap-1">
                <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
                <span class="text-xs text-green-400">ATIVO</span>
            </div>
        </div>
    </div>

    <!-- Nav -->
    <nav class="p-3 space-y-1">
        <?php $isAdmin = isset($_SESSION['user_tipo']) && $_SESSION['user_tipo'] === 'admin'; ?>
        <?php $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); ?>

        <?php if ($isAdmin): ?>
        <div class="text-xs text-gray-600 uppercase tracking-wider px-3 py-2">Admin</div>
        <a href="/admin" class="nav-link <?= $uri === '/admin' ? 'active' : '' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            Painel Admin
        </a>
        <a href="/admin/signals" class="nav-link <?= $uri === '/admin/signals' ? 'active' : '' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
            Gerenciar Sinais
        </a>
        <a href="/admin/settings" class="nav-link <?= $uri === '/admin/settings' ? 'active' : '' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Configurações
        </a>
        <a href="/admin/users" class="nav-link <?= $uri === '/admin/users' ? 'active' : '' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
            Usuários
        </a>
        <a href="/admin/candles" class="nav-link <?= $uri === '/admin/candles' ? 'active' : '' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
            Candles
        </a>
        <div class="border-t border-gray-800 my-2"></div>
        <?php endif; ?>

        <div class="text-xs text-gray-600 uppercase tracking-wider px-3 py-2">Usuário</div>
        <a href="/dashboard" class="nav-link <?= $uri === '/dashboard' ? 'active' : '' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            Dashboard
        </a>
        <a href="/signals" class="nav-link <?= $uri === '/signals' ? 'active' : '' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            Sinais ao Vivo
        </a>
        <a href="/history" class="nav-link <?= $uri === '/history' ? 'active' : '' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Histórico
        </a>
        <a href="/stats" class="nav-link <?= $uri === '/stats' ? 'active' : '' ?>">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            Assertividade
        </a>
    </nav>

    <!-- User info -->
    <div class="absolute bottom-0 left-0 right-0 p-4 border-t border-gray-800">
        <div class="flex items-center gap-3">
            <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center text-white text-xs font-bold">
                <?= strtoupper(substr($_SESSION['user_nome'] ?? 'U', 0, 1)) ?>
            </div>
            <div class="flex-1 min-w-0">
                <div class="text-sm text-white truncate"><?= htmlspecialchars($_SESSION['user_nome'] ?? '') ?></div>
                <div class="text-xs text-gray-500"><?= ucfirst($_SESSION['user_tipo'] ?? 'user') ?></div>
            </div>
            <a href="/logout" title="Sair" class="text-gray-500 hover:text-red-400 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
            </a>
        </div>
    </div>
</aside>

<!-- Main Content -->
<div class="main-content">
    <!-- Topbar -->
    <header class="topbar flex items-center justify-between px-6">
        <div class="flex items-center gap-4">
            <button onclick="document.getElementById('sidebar').classList.toggle('open')" class="md:hidden text-gray-400 hover:text-white">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <h1 class="text-white font-semibold text-lg"><?= htmlspecialchars($pageTitle ?? '') ?></h1>
        </div>
        <div class="flex items-center gap-4">
            <!-- Horário ao vivo -->
            <div class="text-gray-400 text-sm font-mono" id="live-clock"></div>
            <!-- Indicador de conexão -->
            <div class="flex items-center gap-2 text-xs">
                <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse" id="connection-dot"></div>
                <span class="text-gray-500" id="connection-text">AO VIVO</span>
            </div>
        </div>
    </header>

    <!-- Page Content -->
    <main class="p-6">
        <?php echo $content ?? ''; ?>
    </main>
</div>

<script>
// Relógio ao vivo
function updateClock() {
    const now = new Date();
    const h = String(now.getHours()).padStart(2,'0');
    const m = String(now.getMinutes()).padStart(2,'0');
    const s = String(now.getSeconds()).padStart(2,'0');
    const el = document.getElementById('live-clock');
    if (el) el.textContent = `${h}:${m}:${s}`;
}
setInterval(updateClock, 1000);
updateClock();

// Status do engine via polling
let lastEngineCheck = 0;
async function checkEngineStatus() {
    try {
        const r = await fetch('/api/live-signals?limit=1');
        const d = await r.json();
        const badge = document.getElementById('engine-status-badge');
        if (badge) {
            badge.innerHTML = d.engine_ativo
                ? '<div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div><span class="text-xs text-green-400">ATIVO</span>'
                : '<div class="w-2 h-2 rounded-full bg-red-500"></div><span class="text-xs text-red-400">PAUSADO</span>';
        }
    } catch(e) {}
}
setInterval(checkEngineStatus, 10000);
</script>
</body>
</html>
