<?php
// ============================================================
// AVALONBROKER - ROTAS DO SISTEMA
// ============================================================

return [
    // Auth
    'GET'  => [
        '/'                     => ['AuthController', 'login'],
        '/login'                => ['AuthController', 'login'],
        '/logout'               => ['AuthController', 'logout'],
        '/register'             => ['AuthController', 'register'],

        // Dashboard usuário
        '/dashboard'            => ['DashboardController', 'index'],
        '/signals'              => ['DashboardController', 'signals'],
        '/history'              => ['DashboardController', 'history'],
        '/stats'                => ['DashboardController', 'stats'],

        // Admin
        '/admin'                => ['AdminController', 'index'],
        '/admin/signals'        => ['AdminController', 'signals'],
        '/admin/settings'       => ['AdminController', 'settings'],
        '/admin/users'          => ['AdminController', 'users'],
        '/admin/candles'        => ['AdminController', 'candles'],
        '/admin/stats'          => ['AdminController', 'stats'],
        '/admin/toggle-engine'  => ['AdminController', 'toggleEngine'],
        '/admin/clear-signals'  => ['AdminController', 'clearSignals'],

        // API
        '/api/signals'          => ['ApiController', 'signals'],
        '/api/candles'          => ['ApiController', 'candles'],
        '/api/stats'            => ['ApiController', 'stats'],
        '/api/live-signals'     => ['ApiController', 'liveSignals'],
        '/api/chart-data'       => ['ApiController', 'chartData'],
        '/api/run-engine'       => ['ApiController', 'runEngine'],
    ],
    'POST' => [
        '/login'                => ['AuthController', 'doLogin'],
        '/register'             => ['AuthController', 'doRegister'],
        '/logout'               => ['AuthController', 'logout'],

        // Admin
        '/admin/settings'       => ['AdminController', 'saveSettings'],
        '/admin/delete-signal'  => ['AdminController', 'deleteSignal'],
        '/admin/update-result'  => ['AdminController', 'updateResult'],
        '/admin/users/delete'   => ['AdminController', 'deleteUser'],

        // API
        '/api/candles'          => ['ApiController', 'storeCandles'],
        '/api/signal-result'    => ['ApiController', 'updateResult'],
    ],
];
