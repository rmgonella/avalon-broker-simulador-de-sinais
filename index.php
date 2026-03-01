<?php
// ============================================================
// AVALONBROKER SIGNAL SYSTEM - FRONT CONTROLLER
// ============================================================
//
// CONFIGURAÇÃO DO CAMINHO:
// Se o projeto estiver em public_html/ com as pastas app/, config/, views/
// na mesma pasta, use: define('APP_ROOT', __DIR__);
//
// Se as pastas app/, config/, views/ estiverem FORA de public_html/ (mais seguro):
// use: define('APP_ROOT', dirname(__DIR__));
// ou: define('APP_ROOT', '/home/usuario/avalonbroker');
//
// ============================================================

// Detectar automaticamente o caminho correto
if (file_exists(dirname(__DIR__) . '/bootstrap.php')) {
    // Estrutura padrão: public/ está dentro do projeto
    define('APP_ROOT', dirname(__DIR__));
} elseif (file_exists(__DIR__ . '/../bootstrap.php')) {
    define('APP_ROOT', realpath(__DIR__ . '/..'));
} else {
    // Fallback: tudo na mesma pasta (public_html)
    define('APP_ROOT', __DIR__);
}

// Bootstrap
require_once APP_ROOT . '/bootstrap.php';

// Roteador
$router = new \App\Core\Router();
$router->dispatch();
