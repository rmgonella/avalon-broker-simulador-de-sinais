<?php
// ============================================================
// AVALONBROKER SIGNAL SYSTEM - BOOTSTRAP
// ============================================================

// Configurações
require_once __DIR__ . '/config/config.php';

// Autoloader
require_once APP_PATH . '/Core/Autoloader.php';
\App\Core\Autoloader::register();

// Sessão segura
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
session_start();

// Regenerar ID de sessão periodicamente
if (!isset($_SESSION['_last_regenerate'])) {
    session_regenerate_id(true);
    $_SESSION['_last_regenerate'] = time();
} elseif (time() - $_SESSION['_last_regenerate'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['_last_regenerate'] = time();
}
