<?php
// ============================================================
// AVALONBROKER SIGNAL SYSTEM - CONFIGURAÇÃO PRINCIPAL
// ============================================================

define('APP_NAME', 'AvalonBroker Signals');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://trade.techinnovationbr.com.br'); // Altere para seu domínio

// Ambiente: 'development' ou 'production'
define('APP_ENV', 'development');

// Chave secreta para sessões e CSRF
define('APP_KEY', 'avalonbroker_secret_key_change_in_production_2024');

// ============================================================
// BANCO DE DADOS
// ============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'u591057133_trade');
define('DB_USER', 'u591057133_trade');       // Altere para seu usuário MySQL
define('DB_PASS', '?3A:3Ip^BN@u');           // Altere para sua senha MySQL
define('DB_CHARSET', 'utf8mb4');

// ============================================================
// CAMINHOS
// ============================================================
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('CONFIG_PATH', ROOT_PATH . '/config');

// ============================================================
// CONFIGURAÇÕES DO MOTOR DE SINAIS (padrão, editável no admin)
// ============================================================
define('DEFAULT_EMA1', 5);
define('DEFAULT_EMA2', 9);
define('DEFAULT_EMA3', 21);
define('DEFAULT_EMA4', 50);
define('DEFAULT_RSI', 14);
define('DEFAULT_SCORE_MIN', 50);

// ============================================================
// SESSÃO
// ============================================================
define('SESSION_LIFETIME', 7200); // 2 horas

// ============================================================
// TIMEZONE
// ============================================================
date_default_timezone_set('America/Sao_Paulo');

// ============================================================
// ERROS (desative em produção)
// ============================================================
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
